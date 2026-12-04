<?php
	session_start();

	if (!isset($_SESSION['signin'])) {
		header('Location: 401-error');
		exit;
	}

	require_once("../config/newdbcontroller.php");

	try {
		$db_handle = new DBController();
		$conn = $db_handle->openConnection();
		$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
	} catch (PDOException $e) {
		error_log("Connection failed: " . $e->getMessage());
		http_response_code(500); 
		echo json_encode(['error' => 'Database connection failed.']);
		exit;
	}

	$dpdateyear  = $_POST['dpdateyear']  ?? null;
	$dpdatemonth = $_POST['dpdatemonth'] ?? null;
	$filterby    = $_POST['filterby']    ?? null;

	if (!$dpdateyear || !$filterby) {
		http_response_code(400);
		echo json_encode(['error' => 'Missing or invalid parameters.']);
		exit;
	}

	$year  = date('Y', strtotime($dpdateyear));
	$month = $dpdatemonth ? date('m', strtotime($dpdatemonth)) : null;

	$whereClause = '';
	$params = [':year' => (int)$year];

	if ($filterby === 'MONTH') {
		if (!$month) {
			http_response_code(400);
			echo json_encode(['error' => 'Month is required when filterby is MONTH.']);
			exit;
		}
		$whereClause = "WHERE MONTH(Last_Update) = :month AND YEAR(Last_Update) = :year";
		$params[':month'] = (int)$month;
	} else if ($filterby === 'YEAR') {
		$whereClause = "WHERE YEAR(Last_Update) = :year";
	} else {
		http_response_code(400);
		echo json_encode(['error' => 'Invalid filterby value.']);
		exit;
	}

	$query = "SELECT
				cst.Call_Status,
				COALESCE(cr.Reason_Desc, 'NO REASON PROVIDED') AS Reason_Desc,
				COALESCE(sf_counts.Reason_Count, 0) AS Reason_Count
			FROM
				call_status_type cst
			LEFT JOIN
				call_reason cr ON cr.Call_SID = cst.Call_SID
			LEFT JOIN
			(
				SELECT
					Call_Status,
					COALESCE(Reason_ID, 0) AS Reason_ID,
					COUNT(*) AS Reason_Count
				FROM
					service_forecast
				$whereClause
				GROUP BY
					Call_Status, COALESCE(Reason_ID, 0)
			) sf_counts
			ON sf_counts.Call_Status = cst.Call_Status
			AND sf_counts.Reason_ID = COALESCE(cr.Reason_ID, 0)
			ORDER BY
				cst.Call_Status,
				cr.Reason_ID ASC
			";

	$stmt = $conn->prepare($query);
	foreach ($params as $key => $val) {
		$stmt->bindValue($key, $val, PDO::PARAM_INT);
	}
	$stmt->execute();
	$raw = $stmt->fetchAll(PDO::FETCH_ASSOC);

	$grouped = [];

	foreach ($raw as $row) {
		$reason = $row['Reason_Desc'];
		$status = $row['Call_Status'];
		$count = (int)$row['Reason_Count'];

		if (!isset($grouped[$reason])) {
			$grouped[$reason] = [
				'REASON' => $reason,
				'PENDING' => 0,
				'SUCCESSFUL' => 0,
				'UNSUCCESSFUL' => 0,
				'STATUS' => $status // Add status here
			];
		}

		if (in_array($status, ['PENDING', 'SUCCESSFUL', 'UNSUCCESSFUL'])) {
			$grouped[$reason][$status] = $count;
		}
	}

	header('Content-Type: application/json');
	echo json_encode(array_values($grouped));
?>
