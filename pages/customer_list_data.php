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
	$requestPath = $_SERVER['REQUEST_URI'] ?? '';

	// Base WHERE clause
	$whereClause = "WHERE customer_information.Last_Name IS NOT NULL ";
	$params = [];

	// Dynamic search conditions
	if (!empty($searchval)) {

		$whereClause .= " AND (
			vw_customer_information.Customer_No LIKE :s1
			OR vw_customer_information.Full_Name LIKE :s2
			OR EXISTS (
				SELECT 1
				FROM vehicle_information
				WHERE vehicle_information.Customer_No = vw_customer_information.Customer_No
				AND (
					vehicle_information.VIN LIKE :s3
					OR vehicle_information.CS_No LIKE :s4
					OR vehicle_information.Plate_No LIKE :s5
				)
			)
		)";

		$like = "%$searchval%";

		$params = [
			':s1' => $like,
			':s2' => $like,
			':s3' => $like,
			':s4' => $like,
			':s5' => $like
		];

	} elseif (strlen($btnselect) === 1 && ctype_alpha($btnselect)) {
		$whereClause .= " AND TRIM(customer_information.Last_Name) LIKE :alpha";
		$params[':alpha'] = $btnselect . '%';

	} elseif ($btnselect === '[0-9]') {
		$whereClause .= " AND TRIM(customer_information.Last_Name) REGEXP '^[0-9]'";

	} elseif ($btnselect === '[SPECIAL CHAR]') {
		$whereClause .= " AND TRIM(customer_information.Last_Name) REGEXP '^[^a-zA-Z0-9]'";

	}


	// Prepare SQL query
	    $query = "
        SELECT vw_customer_information.*,
               customer_information.Last_Name,
               customer_information.First_Name
        FROM vw_customer_information
        LEFT JOIN customer_information
               ON customer_information.Customer_No = vw_customer_information.Customer_No
        $whereClause
    ";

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
			$button = '';

			$CustNoEscaped = htmlspecialchars($row['Customer_No'], ENT_QUOTES, 'UTF-8');

			// Common action: View Vehicle List
			// $button .= '<label custno="' . $CustNoEscaped . '" class="btn btn-success btn-action btnhistory" title="View Vehicle List"><i class="fa fa-file-text"></i></label>';

			
			$button .= '<label custno="' . $CustNoEscaped . '" class="btn btn-success btn-action btnAccountHistory" data-toggle="tooltip" data-placement="top" title="View account history"><i class="fa fa-clock"></i></label>';
			$button .= '<label custno="' . $CustNoEscaped . '" class="btn btn-success btn-action btnvehicle" data-toggle="tooltip" data-placement="top" title="View Vehicle"><i class="fa fa-car"></i></label>';
			$button .= '<label custno="' . $CustNoEscaped . '" class="btn btn-success btn-action btnedit" data-toggle="tooltip" data-placement="top" title="View & Modify"><i class="fa fa-edit"></i></label>';
			if ($ulevel === 'ADMINISTRATOR' || $ulevel === 'INSURANCE STAFF') {
				$nb = (int)$row['NBCount'];
				$rb = (int)$row['RBCount'];

				if ($nb === 0 && $rb === 0) {
					$button .= '<label custno="' . $CustNoEscaped . '" class="btn btn-success btn-action btndelete" data-toggle="tooltip" data-placement="top" title="Delete Customer"><i class="fa fa-remove"></i></label>';
				}
			}
			
			// Actions for Admin or Staff
			// if (in_array(strtoupper($ulevel), ['ADMINISTRATOR', 'INSURANCE STAFF'])) {
			// 	// Lock/Unlock based on Active_Status
			// 	$activeStatus = (string) $row['Active_Status'];
			// 	if ($activeStatus === '1' || $row['Active_Status'] === null) {
			// 		$button .= '<label custno="' . $CustNoEscaped . '" class="btn btn-success btn-action btnunlock" data-toggle="tooltip" data-placement="top" title="Active Customer"><i class="fa-solid fa-lock-open"></i></label>';
			// 	} else {
			// 		$button .= '<label custno="' . $CustNoEscaped . '" class="btn btn-success btn-action btnlock" data-toggle="tooltip" data-placement="top" title="Inactive Customer"><i class="fa-solid fa-lock"></i></label>';
			// 	}
			// }

			$data[$i]['button'] = $button;
		}
	} else {
		$data = "";  // Return an empty array if no results found
	}

	// Output JSON response
	$datax = array('data' => $data);
	header('Content-Type: application/json');
	echo json_encode($datax);
?>