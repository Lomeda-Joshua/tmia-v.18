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

	// Session values
	$dealercode = $_SESSION['dealercode'];
	$ulevel     = $_SESSION['ulevel'];
	$userid     = $_SESSION['userid'];

	// Input values
	$searchFilterValue      = $_POST['dpfilterval'] ?? '';
	$datefrom     			= $_POST['datefrom'] ?? '';
	$dateto       			= $_POST['dateto'] ?? '';

	// Base query
	$query = "
			SELECT 
			t.Insurance_No, 
			t.Trans_Date,
			t.Trans_Status,
			t.Issue_Date,
			t.Policy_Expiration,
			t.Start_Date,
			v.Order_No,
			t.Customer_No,
			c.Full_Name,
			c.Contact_No,
			t.VIN,
			v.CS_No,
			v.Plate_No,
			v.Model,
			v.Variant,
			t.Insurance_Company,
			i.ISE_Name,
			v.MP_Name,
			COALESCE(a.Call_Attempts, 0) AS Call_Attempts,
			t.Option_Type
		FROM transactions_rb t
		LEFT JOIN customer_information c ON t.Customer_No = c.Customer_No
		LEFT JOIN vehicle_information v ON t.VIN = v.VIN
		LEFT JOIN vw_insurance_staff i ON t.ISE_No = i.ISE_No
		LEFT JOIN vw_call_attempts_rb a ON t.Insurance_No = a.Insurance_No
	";

	$conditions = [];
	$params     = [];

	// Parse a d-m-Y date; returns null if invalid (e.g. 31-02-2026)
	function parseDate($value) {
		// d-F-Y = 28-October-2026, j-F-Y = 5-November-2026
		foreach (['d-F-Y', 'j-F-Y', 'd-m-Y', 'Y-m-d'] as $format) {
			$date = DateTime::createFromFormat('!' . $format, $value);
			if ($date && $date->format($format) === $value) {
				return $date;
			}
		}
		return null;
	}

	$from = parseDate($datefrom);
	$to   = parseDate($dateto);

	// Allowed date filters: dropdown value => column
	$dateColumns = [
		'trans_date' => 't.Trans_Date',
		'issue_date' => 't.Issue_Date',
		'incep_date' => 't.Start_Date',
		'polexpire_date' => 't.Policy_Expiration',
	];

	// Build dynamic WHERE conditions
	if (isset($dateColumns[$searchFilterValue]) && $from && $to) {
		$column              = $dateColumns[$searchFilterValue];
		$conditions[]        = "$column BETWEEN :datefrom AND :dateto";
		$params[':datefrom'] = $from->setTime(0, 0, 0)->format('Y-m-d H:i:s');
		$params[':dateto']   = $to->setTime(23, 59, 59)->format('Y-m-d H:i:s');
	}
	
	// Apply WHERE if needed
	if (!empty($conditions)) {
		$query .= " WHERE " . implode(" AND ", $conditions);
	}

	// Prepare
	$stmt = $conn->prepare($query);

	// Execute
	$stmt->execute($params);
	$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

	// Return JSON
	header('Content-Type: application/json');
	echo json_encode(['data' => $data]);
?>