<?php
	session_start();

	// Redirect to 401 if not logged in
	if (!isset($_SESSION['signin'])) {
		header('Location: 401-error');
		exit;
	}

	require_once("../config/newdbcontroller.php");
	$db_handle = new DBController();
	$conn = $db_handle->openConnection();

	// Input values (with null coalescing to avoid undefined index errors)
	$insuranceno = $_POST['insuranceno'] ?? '';

	$data = "";
	if(isset($insuranceno)) {
		// Start the SQL query
		$query = "SELECT * FROM vw_call_logs_rb WHERE Insurance_No = :insuranceno ORDER BY Call_Log_Date DESC;";

		// Prepare the statement
		$stmt = $conn->prepare($query);

		// Execute the query
		$stmt->execute(['insuranceno' => $insuranceno]);

		// Fetch the results
		$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

		// Prepare the response
		if (!empty($data)) {
			foreach ($data as $i => $row) {
				$data[$i]['urutan'] = $i + 1;
			}
		} else {
			$data = "";  // Return an empty array if no results found
		}
	}
	// Output JSON response
	$datax = array('data' => $data);
	header('Content-Type: application/json');
	echo json_encode($datax);
?>