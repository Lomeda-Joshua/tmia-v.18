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
	$query = "SELECT * FROM vehicle_information WHERE Customer_No = :custno";
	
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

			$VINEscaped     = htmlspecialchars($row['VIN'], ENT_QUOTES, 'UTF-8');

			// Build action buttons
			$button .= '<label vin="' . $VINEscaped . '" class="btn btn-success btn-action btneditveh" data-toggle="tooltip" data-placement="top" title="View & Modify"><i class="fa fa-edit"></i></label>';
			if ($ulevel === 'ADMINISTRATOR' || $ulevel === 'INSURANCE STAFF') {
				$button .= '<label vin="' . $VINEscaped . '" class="btn btn-success btn-action btndeleteveh" data-toggle="tooltip" data-placement="top" title="Delete Vehicle"><i class="fa fa-remove"></i></label>';
			}
			// // Actions for Admin or Staff
			// if (in_array(strtoupper($ulevel), ['ADMINISTRATOR', 'INSURANCE STAFF'])) {
			// 	// Lock/Unlock based on Active_Status
			// 	$activeStatus = (string) $row['Active_Status'];
			// 	if ($activeStatus === '1' || $row['Active_Status'] === null) {
			// 		$button .= '<label custno="' . $CustNoEscaped . '" class="btn btn-success btn-action btnunlock" title="Active Customer"><i class="fa-solid fa-lock-open"></i></label>';
			// 	} else {
			// 		$button .= '<label custno="' . $CustNoEscaped . '" class="btn btn-success btn-action btnlock" title="Inactive Customer"><i class="fa-solid fa-lock"></i></label>';
			// 	}
			// }

			$data[$i]['button'] = $button;
		}
	} else {
		$data = [];  // Return an empty array if no results found
	}

	// Output JSON response
	$datax = array('data' => $data);
	header('Content-Type: application/json');
	echo json_encode($datax);
?>