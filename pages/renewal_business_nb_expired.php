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

	// Base query
	$query = "
		SELECT 
			t.Insurance_No, 
			t.Trans_Date,
			t.Trans_Status,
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
			t.Option_Type,
            t.Policy_Expiration
		FROM transactions_nb t
		LEFT JOIN customer_information c ON t.Customer_No = c.Customer_No
		LEFT JOIN vehicle_information v ON t.VIN = v.VIN
		LEFT JOIN vw_insurance_staff i ON t.ISE_No = i.ISE_No
	";

	$conditions = [];

	// Build dynamic WHERE conditions
	$conditions[] = "(t.Policy_Expiration BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 90 DAY) OR t.Policy_Expiration <= CURDATE())";
	

	// Apply WHERE if needed
	if (!empty($conditions)) {
		$query .= " WHERE " . implode(" AND ", $conditions);
	}

	// Order by latest
	$query .= " ORDER BY t.Policy_Expiration ASC;";

	// Prepare
	$stmt = $conn->prepare($query);

	// Execute
	$stmt->execute();
	$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

	// Process rows
	if (!empty($data)) {
		// --------------------------------------------
		// STATUS LABELS (AdminLTE v2 / Bootstrap 3)
		// --------------------------------------------
		$statusColors = [
			'PENDING'             => 'label label-default',     // gray
			'IN PROCESS'          => 'label label-primary',     // blue
			'COMPLETED'           => 'label label-success',     // green
			'PAYMENT PROCESSING'  => 'label label-warning',     // yellow
			'PAYMENT CONFIRMED'   => 'label label-success',     // green
			'CANCELLED'           => 'label label-danger',      // red
			'PARTIALLY PAID'      => 'label bg-purple',         // purple
			'FAILED TO ASSIGN'    => 'label bg-navy'            // navy
		];

		foreach ($data as $i => $row) {
			$insuranceno = htmlspecialchars($row['Insurance_No'], ENT_QUOTES, 'UTF-8');

			// --- Normalize status ---
			$statusRaw = $row['Trans_Status'] ?? '';
			$status = strtoupper(trim($statusRaw));
			$status = preg_replace('/\s+/u', ' ', $status); // collapse multiple spaces
			$status = str_replace("\xC2\xA0", " ", $status); // remove non-breaking spaces

			// --- Assign label class ---
			$labelClass = $statusColors[$status] ?? 'label label-default';

			// --- Output status label ---
			$data[$i]['Trans_Status'] = '<span insuranceno="' . $insuranceno . '" class="badge ' . $labelClass . '">' . htmlspecialchars($statusRaw) . '</span>';

			// // --- Action buttons ---
			// $buttons  = '';
			// if ($row['Option_Type'] == 'PAID') {
			// 	$buttons .= '<label insuranceno="' . $insuranceno . '" class="btn btn-success btn-action btnpay" data-toggle="tooltip" title="Payment"><i class="fa-solid fa-peso-sign"></i></label>';
			// }
			// $buttons .= '<label insuranceno="' . $insuranceno . '" class="btn btn-success btn-action btnnetrem" data-toggle="tooltip" title="Net Rem"><i class="fa-solid fa-money-bill-transfer"></i></label>';
			// $buttons .= '<label insuranceno="' . $insuranceno . '" class="btn btn-success btn-action btnsoa" data-toggle="tooltip" title="View SOA"><i class="fa-solid fa-file-invoice"></i></label>';
			// $buttons .= '<label insuranceno="' . $insuranceno . '" class="btn btn-success btn-action btnstatus" data-toggle="tooltip" title="Change Status"><i class="fa-solid fa-chart-bar"></i></label>';
			// $buttons .= '<label insuranceno="' . $insuranceno . '" class="btn btn-success btn-action btncall" data-toggle="tooltip" title="View & Call"><i class="fa-solid fa-phone"></i></label>';
			// $buttons .= '<label insuranceno="' . $insuranceno . '" class="btn btn-success btn-action btncalllog" data-toggle="tooltip" title="View Call Logs"><i class="fa-solid fa-volume-control-phone"></i></label>';
			// $buttons .= '<label insuranceno="' . $insuranceno . '" class="btn btn-success btn-action btnedit" data-toggle="tooltip" title="View & Modify"><i class="fa fa-edit"></i></label>';
			// $buttons .= '<label insuranceno="' . $insuranceno . '" class="btn btn-success btn-action btndelete" data-toggle="tooltip" title="Delete"><i class="fa-regular fa-trash-can"></i></label>';

			$data[$i]['urutan'] = $i + 1;
			// $data[$i]['button'] = $buttons;
		}
	} else {
		$data = [];
	}

	// Return JSON
	header('Content-Type: application/json');
	echo json_encode(['data' => $data]);
?>