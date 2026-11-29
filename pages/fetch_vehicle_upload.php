<?php
	session_start();
	// If the user is not logged in redirect to the error 401 page...
	if (!isset($_SESSION['signin'])) {
		header('Location: 401-error');
		exit;
	}

	require_once("../config/newdbcontroller.php");
    $db_handle = new DBController();
    $conn = $db_handle->openConnection();
	
	// Get user level from session safely
	$ulevel = isset($_SESSION['ulevel']) ? strtoupper(trim($_SESSION['ulevel'])) : '';

	// Get POST data safely
	$custno = isset($_POST['custno']) ? trim($_POST['custno']) : '';

	// Prepare SQL query
	$query = "SELECT * FROM upload_customer_data WHERE Customer_No = :custno ORDER BY Full_Name ASC";
	
	// Prepare and execute the statement
	$stmt = $conn->prepare($query);
	$stmt->execute(['custno' => $custno]);

	// Fetch data
	$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

	// Process and enrich data
	if (!empty($data)) {
		foreach ($data as $i => $row) {
			// Reset button for each row
        	$button = '';
			$data[$i]['urutan'] = $i + 1;
		}
	} else {
		$data = [];  // Return an empty array if no results found
	}

	// Output JSON response
	$datax = array('data' => $data);
	header('Content-Type: application/json');
	echo json_encode($datax);
?>