<?php
class DBController {

	private $db_host;
	private $db_user;
	private $db_pass;
	private $db_name;
	private $db_port;
	private $conn;

	function __construct() {
		// Load environment variables
        $this->loadEnv(__DIR__ . '/../.env');

        // Set database properties from env
        $this->db_host = getenv('DB_HOST');
        $this->db_user = getenv('DB_USER');
        $this->db_pass = getenv('DB_PASS');
        $this->db_name = getenv('DB_NAME');
		$this->db_port = getenv('DB_PORT');

		$this->conn = $this->connectDB();
	}

	private function loadEnv($path)
    {
        if (!file_exists($path)) {
            throw new \Exception(".env file not found at: $path");
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        foreach ($lines as $line) {
            if (strpos(trim($line), '#') === 0) {
                continue;
            }

            if (!str_contains($line, '=')) {
                continue;
            }

            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value, "\"' ");

            if (!array_key_exists($key, $_ENV)) {
                putenv("$key=$value");
                $_ENV[$key] = $value;
                $_SERVER[$key] = $value;
            }
        }
    }

	function connectDB() {
		$conn = mysqli_connect($this->db_host,$this->db_user,$this->db_pass,$this->db_name,$this->db_port);
		$conn->query("SET NAMES utf8mb4");
		return $conn;
	}

	function FetchQuery($query) {
		$result = mysqli_query($this->conn,$query);
		while($row=mysqli_fetch_assoc($result)) {
			$resultset[] = $row;
		}
		if(!empty($resultset))
			return $resultset;
	}

	function numRows($query) {
		$result  = mysqli_query($this->conn,$query);
		$rowcount = mysqli_num_rows($result);
		return $rowcount;
	}

	function runQuery($query) {
		$resultset = mysqli_query($this->conn,$query);
		if(!empty($resultset))
			return $resultset;
	}

	function FetchFieldQuery($query) {
		$result = mysqli_query($this->conn,$query);
		while($col=mysqli_fetch_field($result)) {
			$resultset[] = $col;
		}
		if(!empty($resultset))
			return $resultset;
	}

	function numCols($query) {
		$result  = mysqli_query($this->conn,$query);
		$colcount = mysqli_num_fields($result);
		return $colcount;
	}
}
?>
