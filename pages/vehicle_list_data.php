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

	// Session values
	$dealercode = $_SESSION['dealercode'];
	$ulevel = $_SESSION['ulevel'];
	$userid = $_SESSION['userid'];

	// Input values (with null coalescing to avoid undefined index errors)
	$searchval = $_POST['searchval'] ?? '';
	$datefrom = $_POST['datefrom'] ?? '';
	$dateto = $_POST['dateto'] ?? '';
	$chkall = $_POST['chkall'] ?? 0;

	// Helper: Validate date format (YYYY-MM-DD)
	function isValidDate($date) {
		$d = DateTime::createFromFormat('Y-m-d', $date);
		return $d && $d->format('Y-m-d') === $date;
	}

	// Start the SQL query
	$query = "SELECT 
				v.VIN,
				v.Model,
				v.Model_Year,
				v.Variant,
				v.Color,
				v.Engine_No,
				v.CS_No,
				v.Plate_No,
				v.VSI_Date,
				v.SRP,
				v.Customer_No,
				c.Full_Name
				FROM vehicle_information v
				LEFT JOIN customer_information c ON v.Customer_No = c.Customer_No
			";

	// Initialize an array to hold the conditions
	$conditions = [];

	// Build dynamic WHERE conditions
	if (!empty($searchval)) {
		$conditions[] = "(v.VIN LIKE :vin OR v.Order_No LIKE :orderno OR v.CS_No LIKE :csno OR v.Plate_No LIKE :plateno OR v.Customer_No LIKE :custno OR c.Full_Name LIKE :fullname)";
	} elseif ($chkall == 0 && isValidDate($datefrom) && isValidDate($dateto)) {
		$conditions[] = "(v.VSI_Date BETWEEN :datefrom AND :dateto)";
	}

	// Append conditions to query if any
	if (!empty($conditions)) {
		$query .= " WHERE " . implode(" AND ", $conditions);
	}

	// Add ORDER BY clause
	$query .= " ORDER BY v.VSI_Date DESC;";

	// Prepare the statement
	$stmt = $conn->prepare($query);

	// Bind parameters safely
	if (!empty($searchval)) {
		$like = '%' . $searchval . '%';
		$stmt->bindValue(':vin', $like);
		$stmt->bindValue(':orderno', $like);
		$stmt->bindValue(':csno', $like);
		$stmt->bindValue(':plateno', $like);
		$stmt->bindValue(':custno', $like);
		$stmt->bindValue(':fullname', $like);
	} elseif ($chkall == 0 && isValidDate($datefrom) && isValidDate($dateto)) {
		$stmt->bindValue(':datefrom', $datefrom);
		$stmt->bindValue(':dateto', $dateto);
	}

	// Execute the query
	$stmt->execute();

	// Fetch the results
	$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

	// Prepare the response
	if (!empty($data)) {
		foreach ($data as $i => $row) {
			$button = '';
			$data[$i]['urutan'] = $i + 1;

			$VINEscaped     = htmlspecialchars($row['VIN'], ENT_QUOTES, 'UTF-8');

			// Build action buttons
			if ($ulevel === 'ADMINISTRATOR' || $ulevel === 'INSURANCE STAFF') {
				$button .= '<label vin="' . $VINEscaped . '" class="btn btn-success btn-action btntag" data-toggle="tooltip" data-placement="top" title="Assign Vehicle"><i class="fa-solid fa-user-tag"></i></label>';
			}
			$button .= '<label vin="' . $VINEscaped . '" class="btn btn-success btn-action btnedit" data-toggle="tooltip" data-placement="top" title="View & Modify"><i class="fa fa-edit"></i></label>';
			if ($ulevel === 'ADMINISTRATOR' || $ulevel === 'INSURANCE STAFF') {
				$button .= '<label vin="' . $VINEscaped . '" class="btn btn-success btn-action btndelete" data-toggle="tooltip" data-placement="top" title="Delete Vehicle"><i class="fa fa-remove"></i></label>';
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
		$data = "";  // Return an empty array if no results found
	}

	// Output JSON response
	$datax = array('data' => $data);
	header('Content-Type: application/json');
	echo json_encode($datax);
?>
