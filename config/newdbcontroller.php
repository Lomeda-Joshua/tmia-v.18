<?php
    class DBController {
        private $pdo;

        public function openConnection() {
            // ✅ Load .env variables (call a helper function)
            $this->loadEnv(__DIR__ . '/../.env');

            // Set database properties from env
            $db_host = getenv('DB_HOST');
            $db_user = getenv('DB_USER');
            $db_pass = getenv('DB_PASS');
            $db_name = getenv('DB_NAME');
            $db_port = getenv('DB_PORT');

            // ✅ Construct the DSN (Data Source Name) including the port
            $dsn = "mysql:host=$db_host;port=$db_port;dbname=$db_name;charset=utf8mb4";

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // throw exceptions
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // fetch assoc arrays
                PDO::ATTR_EMULATE_PREPARES   => false,                  // use real prepares
            ];

            try {
                $this->pdo = new PDO($dsn, $db_user, $db_pass, $options);
            } catch (PDOException $e) {
                die("Database connection failed: " . $e->getMessage());
            }

            return $this->pdo;
        }

        // ✅ This is a helper method, outside any other function
        private function loadEnv($path) {
            if (!file_exists($path)) {
                throw new Exception(".env file not found at: $path");
            }

            $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

            foreach ($lines as $line) {
                if (strpos(trim($line), '#') === 0 || !str_contains($line, '=')) {
                    continue;
                }

                list($key, $value) = explode('=', $line, 2);
                $key = trim($key);
                $value = trim($value, "\"' ");

                // Prevent overwrite
                if (!array_key_exists($key, $_ENV)) {
                    putenv("$key=$value");
                    $_ENV[$key] = $value;
                    $_SERVER[$key] = $value;
                }
            }
        }
    }
?>
    