<?php
	session_start();

	if (empty($_SESSION['signin'])) {
		header('Location: 401-error');
		exit;
	}

	require_once "../config/newdbcontroller.php";

	$db_handle = new DBController();
	$conn = $db_handle->openConnection();

	if (empty($_POST['insuranceno'])) {
		http_response_code(400);
		echo json_encode(['error'=>'Missing insurance number']);
		exit;
	}

	$insuranceNo = $_POST['insuranceno'];

	$sql = "
	SELECT
		t.Insurance_No,
		s.User_ID,
		u.Display_Name,
		s.Trans_Status,
		s.Trans_Status_Remarks,
		s.Trans_Status_Date
	FROM transactions_rb t
	LEFT JOIN approval_rb_status s ON t.Insurance_No = s.Insurance_No
	LEFT JOIN `user` u ON s.User_ID = u.User_ID
	WHERE t.Insurance_No = :insuranceno
	ORDER BY s.Trans_Status_Date DESC
	LIMIT 1
	";

	$stmt = $conn->prepare($sql);
	$stmt->execute(['insuranceno'=>$insuranceNo]);
	$record = $stmt->fetch(PDO::FETCH_ASSOC);

	if (!$record) {
		http_response_code(404);
		echo json_encode(['error'=>'Record not found']);
		exit;
	}

	$statusColors = [
		'PENDING'            => 'label label-default',
		'IN PROCESS'         => 'label label-primary',
		'COMPLETED'          => 'label label-success',
		'PAYMENT PROCESSING' => 'label label-warning',
		'PAYMENT CONFIRMED'  => 'label label-success',
		'CANCELLED'          => 'label label-danger',
		'PARTIALLY PAID'     => 'label bg-purple',
		'FAILED TO ASSIGN'   => 'label bg-navy'
	];

	$statusRaw = trim($record['Trans_Status'] ?? 'PENDING');
	$statusKey = strtoupper($statusRaw);
	$labelClass = $statusColors[$statusKey] ?? 'label label-default';

	$statusDate = '';
	if (!empty($record['Trans_Status_Date'])) {
		$statusDate = date('d M Y h:i:s A', strtotime($record['Trans_Status_Date']));
	}

	$output = [
		'status'      => $statusRaw,
		'labelClass'  => $labelClass,
		'userId'      => $record['User_ID'] ?? '-',
		'displayName' => $record['Display_Name'] ?? '-',
		'statusDate'  => $statusDate,
		'remarks'     => $record['Trans_Status_Remarks'] ?? 'No remarks'
	];

	header('Content-Type: application/json');
	echo json_encode($output);
?>