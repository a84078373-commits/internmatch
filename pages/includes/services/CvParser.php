<?php

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/MlBridge.php';

/**
 * CV text + skill extraction.
 * Prefers Python NLP engine; falls back to PHP keyword matching.
 */
class CvParser
{
    private static array $knownSkills = [
        'javascript', 'react', 'node.js', 'nodejs', 'php', 'python', 'sql',
        'power bi', 'excel', 'data analysis', 'data visualization', 'ui design',
        'figma', 'user research', 'prototyping', 'apis', 'api', 'git', 'aws',
        'agile', 'communication', 'problem solving', 'html', 'css', 'laravel',
        'java', 'c++', 'c#', 'typescript', 'vue', 'angular', 'mongodb',
        'mysql', 'postgresql', 'docker', 'linux', 'machine learning', 'nlp',
    ];

    /** Last ML meta for UI (method/summary) */
    public static ?array $lastAnalysisMeta = null;

    public static function extractText(string $path, string $mime, string $originalName): string
    {
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        // Prefer Python PDF text extraction when available
        if (MlBridge::isAvailable() && in_array($ext, ['pdf', 'txt', 'doc', 'docx'], true)) {
            $ml = MlBridge::analyzeCv('', $path);
            if ($ml && !empty($ml['text_preview']) && ($ml['char_count'] ?? 0) > 40) {
                // Full text may be truncated in preview — re-read via analyze with file only for skills later
                // For storage, also do local read if txt
                if ($ext === 'txt') {
                    return (string) file_get_contents($path);
                }
                // Use ML preview + local scrape merge
                $local = self::localExtract($path, $mime, $ext);
                return mb_strlen($local) > mb_strlen((string) $ml['text_preview'])
                    ? $local
                    : (string) $ml['text_preview'];
            }
        }

        return self::localExtract($path, $mime, $ext);
    }

    private static function localExtract(string $path, string $mime, string $ext): string
    {
        if ($mime === 'text/plain' || $ext === 'txt') {
            return (string) file_get_contents($path);
        }
        $raw = (string) @file_get_contents($path);
        $raw = preg_replace('/[^\x09\x0A\x0D\x20-\x7E\xA0-\x{024F}]/u', ' ', $raw) ?? $raw;
        $raw = preg_replace('/\s+/', ' ', $raw) ?? $raw;
        return trim($raw);
    }

    public static function extractSkills(string $text, ?string $filePath = null): array
    {
        self::$lastAnalysisMeta = null;

        $ml = MlBridge::analyzeCv($text, $filePath);
        if ($ml && !empty($ml['skills']) && is_array($ml['skills'])) {
            self::$lastAnalysisMeta = [
                'method' => $ml['method'] ?? 'python-nlp',
                'summary' => $ml['summary'] ?? '',
                'keywords' => $ml['keywords'] ?? [],
            ];
            $skills = array_values(array_unique(array_filter(array_map('strval', $ml['skills']))));
            // Merge PHP fallback skills so we never lose known hits
            foreach (self::extractSkillsPhp($text) as $s) {
                if (!in_array($s, $skills, true)) {
                    $skills[] = $s;
                }
            }
            return $skills;
        }

        $skills = self::extractSkillsPhp($text);
        self::$lastAnalysisMeta = [
            'method' => 'php-fallback',
            'summary' => $skills ? ('Skills: ' . implode(', ', $skills)) : 'No skills detected',
            'keywords' => [],
        ];
        return $skills;
    }

    private static function extractSkillsPhp(string $text): array
    {
        $lower = mb_strtolower($text);
        $found = [];

        foreach (self::$knownSkills as $skill) {
            if (str_contains($lower, $skill)) {
                $normalized = match ($skill) {
                    'nodejs' => 'Node.js',
                    'api' => 'APIs',
                    'apis' => 'APIs',
                    'power bi' => 'Power BI',
                    'ui design' => 'UI Design',
                    'user research' => 'User Research',
                    'data analysis' => 'Data Analysis',
                    'data visualization' => 'Data Visualization',
                    'problem solving' => 'Problem Solving',
                    'machine learning' => 'Machine Learning',
                    'c++' => 'C++',
                    'c#' => 'C#',
                    default => ucwords($skill),
                };
                $found[$normalized] = true;
            }
        }

        return array_keys($found);
    }

    public static function syncSkillsToStudent(int $studentId, array $skills): void
    {
        if (!$skills) {
            return;
        }

        $pdo = Database::connection();
        $find = $pdo->prepare('SELECT id FROM skills WHERE LOWER(name) = LOWER(?)');
        $insertSkill = $pdo->prepare('INSERT INTO skills (name, category) VALUES (?, ?)');
        $link = $pdo->prepare(
            'INSERT IGNORE INTO student_skills (student_id, skill_id, proficiency) VALUES (?, ?, ?)'
        );

        foreach ($skills as $skill) {
            $find->execute([$skill]);
            $row = $find->fetch();
            if (!$row) {
                $category = self::guessCategory($skill);
                $insertSkill->execute([$skill, $category]);
                $skillId = (int) $pdo->lastInsertId();
            } else {
                $skillId = (int) $row['id'];
            }
            $link->execute([$studentId, $skillId, 'intermediate']);
        }
    }

    private static function guessCategory(string $skill): string
    {
        $s = mb_strtolower($skill);
        if (str_contains($s, 'design') || in_array($s, ['figma', 'prototyping', 'user research', 'ux'], true)) {
            return 'design';
        }
        if (str_contains($s, 'data') || in_array($s, ['sql', 'excel', 'power bi', 'python', 'nlp', 'machine learning'], true)) {
            return 'data';
        }
        if (in_array($s, ['aws', 'docker', 'linux', 'azure', 'gcp', 'kubernetes'], true)) {
            return 'cloud';
        }
        if (in_array($s, ['agile', 'communication', 'problem solving', 'scrum'], true)) {
            return 'soft';
        }
        return 'software';
    }
}
