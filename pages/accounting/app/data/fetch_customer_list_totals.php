<?php
	session_start();
	header('Content-Type: application/json');

		// If the user is not logged in redirect to the error 401 page...
	if (!isset($_SESSION['signin'])) {
		http_response_code(401);
		echo json_encode(["data" => [], "message" => "Unauthorized"]);
		exit;
	}

	require_once("../config/newdbcontroller.php");
	$db_handle = new DBController();
	$conn = $db_handle->openConnection();
  
	try {
      $query = "SELECT Full_name, Birth_Date from customer_information";

      $stmt = $conn->prepare($query);
      $stmt->execute();
      $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

      echo json_encode(["data" => $data]);

	} catch (PDOException $e) {
		http_response_code(500);
		echo json_encode(["data" => [], "message" => "Query failed"]);

	}

?>