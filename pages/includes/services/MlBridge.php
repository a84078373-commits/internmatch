<?php

/**
 * Bridge from PHP pages to the Python ML/NLP engine (ml/engine.py).
 * If Python is unavailable, callers should fall back to PHP logic.
 */
class MlBridge
{
    public static ?string $lastError = null;

    public static function isAvailable(): bool
    {
        $cfg = self::config();
        if (empty($cfg['enabled'])) {
            return false;
        }
        return is_file($cfg['script']);
    }

    public static function analyzeCv(?string $text, ?string $filePath = null): ?array
    {
        $payload = ['action' => 'analyze'];
        if ($text !== null && $text !== '') {
            $payload['text'] = $text;
        }
        if ($filePath) {
            $payload['file'] = $filePath;
        }
        return self::run($payload);
    }

    public static function recommend(array $student, array $internships): ?array
    {
        return self::run([
            'action' => 'recommend',
            'student' => $student,
            'internships' => $internships,
        ]);
    }

    private static function config(): array
    {
        $app = function_exists('app_config') ? app_config() : (require __DIR__ . '/../config/app.php');
        $ml = $app['ml'] ?? [];
        $root = dirname(__DIR__, 3);
        return [
            'enabled' => (bool) ($ml['enabled'] ?? true),
            'python' => $ml['python'] ?? 'python',
            'script' => $ml['script'] ?? ($root . DIRECTORY_SEPARATOR . 'ml' . DIRECTORY_SEPARATOR . 'engine.py'),
            'timeout' => (int) ($ml['timeout'] ?? 60),
        ];
    }

    private static function run(array $payload): ?array
    {
        self::$lastError = null;

        if (!self::isAvailable()) {
            self::$lastError = 'ML engine unavailable';
            return null;
        }

        $cfg = self::config();
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            // Scrub invalid UTF-8 (common in scraped PDF text) then retry
            array_walk_recursive($payload, static function (&$v): void {
                if (is_string($v)) {
                    $v = mb_convert_encoding($v, 'UTF-8', 'UTF-8');
                    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', ' ', $v) ?? $v;
                }
            });
            $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        if ($json === false) {
            self::$lastError = 'Failed to encode payload: ' . json_last_error_msg();
            return null;
        }

        $tmpIn = tempnam(sys_get_temp_dir(), 'im_ml_in_');
        $tmpOut = tempnam(sys_get_temp_dir(), 'im_ml_out_');
        if ($tmpIn === false || $tmpOut === false) {
            self::$lastError = 'temp file failed';
            return null;
        }
        file_put_contents($tmpIn, $json);

        $python = $cfg['python'];
        $script = $cfg['script'];
        $cmd = escapeshellarg($python) . ' ' . escapeshellarg($script)
            . ' < ' . escapeshellarg($tmpIn)
            . ' > ' . escapeshellarg($tmpOut) . ' 2>&1';

        $output = [];
        $exit = 0;
        @exec($cmd, $output, $exit);

        $stdout = (string) @file_get_contents($tmpOut);
        @unlink($tmpIn);
        @unlink($tmpOut);

        // Engine prints one JSON object; if warnings prepended, find last JSON object
        $stdout = trim($stdout);
        if ($stdout === '') {
            self::$lastError = 'empty ML output exit=' . $exit . ' ' . implode(' ', $output);
            return null;
        }

        $data = json_decode($stdout, true);
        if (!is_array($data)) {
            if (preg_match('/\{.*\}\s*$/s', $stdout, $m)) {
                $data = json_decode($m[0], true);
            }
        }

        if (!is_array($data) || empty($data['ok'])) {
            self::$lastError = 'bad ML response: ' . mb_substr($stdout, 0, 400);
            return null;
        }

        return $data;
    }
}
