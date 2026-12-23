<?php
    function loadEnv(string $path): void
    {
        if (!file_exists($path)) {
            throw new RuntimeException('.env file not found');
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        foreach ($lines as $line) {
            // Skip comments
            if (str_starts_with(trim($line), '#')) {
                continue;
            }

            [$name, $value] = array_map('trim', explode('=', $line, 2));

            // Remove quotes
            $value = trim($value, "\"'");

            // Do not overwrite existing env vars
            if (getenv($name) !== false) {
                continue;
            }

            putenv("$name=$value");
            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
        }
    }
?>