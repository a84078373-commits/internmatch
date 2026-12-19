<?php

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/MlBridge.php';

/**
 * Internship recommendation engine.
 * Prefers Python TF-IDF + skill NLP matching; falls back to PHP content-based scoring.
 */
class RecommendationEngine
{
    public static function generateForStudent(int $studentId): array
    {
        $pdo = Database::connection();

        $student = $pdo->prepare('SELECT * FROM students WHERE id = ?');
        $student->execute([$studentId]);
        $studentRow = $student->fetch();
        if (!$studentRow) {
            return [];
        }

        $skillStmt = $pdo->prepare(
            'SELECT sk.name, ss.proficiency
             FROM student_skills ss
             JOIN skills sk ON sk.id = ss.skill_id
             WHERE ss.student_id = ?'
        );
        $skillStmt->execute([$studentId]);
        $studentSkills = [];
        $skillNames = [];
        foreach ($skillStmt->fetchAll() as $row) {
            $weight = match ($row['proficiency']) {
                'advanced' => 1.0,
                'beginner' => 0.6,
                default => 0.85,
            };
            $studentSkills[mb_strtolower($row['name'])] = $weight;
            $skillNames[] = $row['name'];
        }

        $cvStmt = $pdo->prepare(
            'SELECT extracted_skills, extracted_text FROM cvs WHERE student_id = ? ORDER BY uploaded_at DESC LIMIT 1'
        );
        $cvStmt->execute([$studentId]);
        $cv = $cvStmt->fetch() ?: null;
        $cvText = '';
        if ($cv && $cv['extracted_skills']) {
            foreach (array_filter(array_map('trim', explode(',', $cv['extracted_skills']))) as $skill) {
                $key = mb_strtolower($skill);
                if (!isset($studentSkills[$key])) {
                    $studentSkills[$key] = 0.75;
                }
                if (!in_array($skill, $skillNames, true)) {
                    $skillNames[] = $skill;
                }
            }
        }
        if ($cv && !empty($cv['extracted_text'])) {
            $cvText = (string) $cv['extracted_text'];
        }

        $internships = $pdo->query(
            "SELECT i.*, c.company_name, c.logo_initials, c.is_verified
             FROM internships i
             JOIN companies c ON c.id = i.company_id
             WHERE i.status = 'active'"
        )->fetchAll();

        $jobsPayload = [];
        foreach ($internships as $job) {
            $reqStmt = $pdo->prepare(
                'SELECT sk.name FROM internship_skills isk
                 JOIN skills sk ON sk.id = isk.skill_id
                 WHERE isk.internship_id = ?'
            );
            $reqStmt->execute([(int) $job['id']]);
            $reqSkills = array_column($reqStmt->fetchAll(), 'name');
            $jobsPayload[] = [
                'id' => (int) $job['id'],
                'title' => self::safeText((string) $job['title']),
                'category' => self::safeText((string) $job['category']),
                'description' => self::safeText(mb_substr((string) $job['description'], 0, 2500)),
                'requirements' => self::safeText(mb_substr((string) ($job['requirements'] ?? ''), 0, 1200)),
                'skills' => $reqSkills,
            ];
        }

        $ml = MlBridge::recommend([
            'skills' => $skillNames,
            'major' => $studentRow['major'] ?? '',
            'interests' => $studentRow['interests'] ?? '',
            'gpa' => (float) ($studentRow['gpa'] ?? 0),
            'profile_completion' => (int) ($studentRow['profile_completion'] ?? 0),
            'cv_text' => self::safeText(mb_substr($cvText, 0, 8000)),
        ], $jobsPayload);

        if ($ml && !empty($ml['matches']) && is_array($ml['matches'])) {
            return self::persistMatches($pdo, $studentId, $ml['matches']);
        }

        return self::generatePhpFallback($pdo, $studentId, $studentRow, $studentSkills, $internships);
    }

    private static function persistMatches(PDO $pdo, int $studentId, array $matches): array
    {
        $upsert = $pdo->prepare(
            'INSERT INTO recommendations
                (student_id, internship_id, match_score, skill_score, experience_score, interest_score, explanation, generated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
             ON DUPLICATE KEY UPDATE
                match_score = VALUES(match_score),
                skill_score = VALUES(skill_score),
                experience_score = VALUES(experience_score),
                interest_score = VALUES(interest_score),
                explanation = VALUES(explanation),
                generated_at = NOW()'
        );

        $results = [];
        foreach ($matches as $m) {
            $internshipId = (int) ($m['internship_id'] ?? 0);
            if ($internshipId <= 0) {
                continue;
            }
            $matchScore = (float) ($m['match_score'] ?? 0);
            $skillScore = (float) ($m['skill_score'] ?? 0);
            $experienceScore = (float) ($m['experience_score'] ?? 0);
            $interestScore = (float) ($m['interest_score'] ?? 0);
            $explanation = (string) ($m['explanation'] ?? 'ML recommendation');

            $upsert->execute([
                $studentId,
                $internshipId,
                $matchScore,
                $skillScore,
                $experienceScore,
                $interestScore,
                $explanation,
            ]);

            $results[] = [
                'internship_id' => $internshipId,
                'match_score' => $matchScore,
                'skill_score' => $skillScore,
                'experience_score' => $experienceScore,
                'interest_score' => $interestScore,
                'explanation' => $explanation,
            ];
        }

        usort($results, fn($a, $b) => $b['match_score'] <=> $a['match_score']);
        return $results;
    }

    private static function safeText(string $text): string
    {
        $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8');
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', ' ', $text) ?? $text;
        return trim($text);
    }

    private static function generatePhpFallback(
        PDO $pdo,
        int $studentId,
        array $studentRow,
        array $studentSkills,
        array $internships
    ): array {
        $interests = array_filter(array_map(
            fn($s) => mb_strtolower(trim($s)),
            preg_split('/[,;|]/', (string) ($studentRow['interests'] ?? '')) ?: []
        ));

        $results = [];
        $upsert = $pdo->prepare(
            'INSERT INTO recommendations
                (student_id, internship_id, match_score, skill_score, experience_score, interest_score, explanation, generated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
             ON DUPLICATE KEY UPDATE
                match_score = VALUES(match_score),
                skill_score = VALUES(skill_score),
                experience_score = VALUES(experience_score),
                interest_score = VALUES(interest_score),
                explanation = VALUES(explanation),
                generated_at = NOW()'
        );

        foreach ($internships as $job) {
            $reqStmt = $pdo->prepare(
                'SELECT sk.name FROM internship_skills isk
                 JOIN skills sk ON sk.id = isk.skill_id
                 WHERE isk.internship_id = ?'
            );
            $reqStmt->execute([(int) $job['id']]);
            $required = array_map(fn($r) => mb_strtolower($r['name']), $reqStmt->fetchAll());

            $matched = [];
            $skillPoints = 0.0;
            foreach ($required as $req) {
                if (isset($studentSkills[$req])) {
                    $matched[] = $req;
                    $skillPoints += $studentSkills[$req];
                }
            }

            $skillScore = count($required) > 0
                ? round(($skillPoints / count($required)) * 100, 2)
                : 55.0;

            $gpaBoost = min(15.0, ((float) ($studentRow['gpa'] ?? 0)) * 3.5);
            $completionBoost = ((int) $studentRow['profile_completion']) * 0.35;
            $experienceScore = min(100.0, round(40 + $gpaBoost + $completionBoost, 2));

            $haystack = mb_strtolower($job['category'] . ' ' . $job['title'] . ' ' . $job['description']);
            $interestHits = 0;
            foreach ($interests as $interest) {
                if ($interest !== '' && str_contains($haystack, $interest)) {
                    $interestHits++;
                }
            }
            $interestScore = min(100.0, round(50 + ($interestHits * 18) + (str_contains($haystack, mb_strtolower((string) $studentRow['major'])) ? 15 : 0), 2));

            $matchScore = round(($skillScore * 0.55) + ($experienceScore * 0.25) + ($interestScore * 0.20), 2);
            $matchScore = max(35.0, min(99.0, $matchScore));

            $explanation = count($matched)
                ? 'Strong overlap on: ' . implode(', ', array_map('ucwords', $matched))
                : 'Partial fit based on academic profile and interests.';

            $upsert->execute([
                $studentId,
                (int) $job['id'],
                $matchScore,
                $skillScore,
                $experienceScore,
                $interestScore,
                $explanation,
            ]);

            $results[] = [
                'internship_id' => (int) $job['id'],
                'match_score' => $matchScore,
                'skill_score' => $skillScore,
                'experience_score' => $experienceScore,
                'interest_score' => $interestScore,
                'explanation' => $explanation,
            ];
        }

        usort($results, fn($a, $b) => $b['match_score'] <=> $a['match_score']);
        return $results;
    }
}
