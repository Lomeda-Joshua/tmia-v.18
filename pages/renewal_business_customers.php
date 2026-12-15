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
	$searchval = isset($_POST['searchval']) ? trim($_POST['searchval']) : '';
	$btnselect = isset($_POST['btnselect']) ? trim($_POST['btnselect']) : '';

	// Base WHERE clause
	$whereClause = "WHERE Full_Name IS NOT NULL ";
	$params = [];

	// Dynamic search conditions
	if (!empty($searchval)) {
		$whereClause .= " AND (Customer_No LIKE :s1 OR Full_Name LIKE :s2 OR v.CS_No LIKE :s3 OR v.Plate_No LIKE :s4)";
		$like = "%$searchval%";
		$params = [':s1' => $like, ':s2' => $like, ':s3' => $like, ':s4' => $like];
	} elseif (strlen($btnselect) === 1 && ctype_alpha($btnselect)) {
		$whereClause .= " AND TRIM(Full_Name) LIKE :alpha";
		$params[':alpha'] = $btnselect . '%';
	} elseif ($btnselect === '[0-9]') {
		$whereClause .= " AND TRIM(Full_Name) REGEXP '^[0-9]'";
	} elseif ($btnselect === '[SPECIAL CHAR]') {
		$whereClause .= " AND TRIM(Full_Name) REGEXP '^[^a-zA-Z0-9]'";
	}

	// Prepare SQL query
	/* $query = "SELECT c.*, v.VIN, v.CS_No, v.Plate_No, v.Variant FROM vw_customer_information c 
			  LEFT JOIN vehicle_information v ON c.Customer_No = v.Customer_No 
			  $whereClause"; */

	$query = "SELECT c.*, v.VIN, v.CS_No, v.Plate_No, v.Variant FROM vw_customer_information c 
	LEFT JOIN vehicle_information v ON c.Customer_No = v.Customer_No 
	$whereClause";

	$stmt = $conn->prepare($query);

	
	// Bind parameters
	foreach ($params as $placeholder => $value) {
		$stmt->bindValue($placeholder, $value, PDO::PARAM_STR);
	}

	// Execute the query
	$stmt->execute();

	// Fetch the results
	$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

	// Process and enrich data
	if (!empty($data)) {
		foreach ($data as $i => $row) {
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