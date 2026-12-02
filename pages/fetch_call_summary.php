<?php
    session_start();
    header('Content-Type: application/json');

    // Not logged in: return 401 as JSON
    if (!isset($_SESSION['signin'])) {
        http_response_code(401);
        echo json_encode(['data' => []]);
        exit;
    }

    require_once("../config/newdbcontroller.php");
    $db_handle = new DBController();
    $conn = $db_handle->openConnection();

    $dpdateyear 	= $_POST['dpdateyear'] ?? '';
	$dpdatemonth 	= $_POST['dpdatemonth'] ?? '';
	$dpdatetoday 	= $_POST['dpdatetoday'] ?? '';
	$filterby 		= $_POST['filterby'] ?? '';

    function validateDate($date, $format = 'Y-m-d') {
		$d = DateTime::createFromFormat($format, $date);
		return $d && $d->format($format) === $date;
	}


    if(
		($filterby === 'MONTH' && (!validateDate($dpdatemonth) || !validateDate($dpdatetoday))) || ($filterby === 'YEAR' && (!validateDate($dpdateyear) || !validateDate($dpdatetoday)))
	){
		header('Content-Type: application/json');
		echo json_encode(['error' => 'Invalid date format']);
		exit;
	}

	$datax = [];

	if ($filterby === 'MONTH') {
		$startDate = $dpdatemonth;
		$endDate = date('Y-m-t', strtotime($startDate));
		$todayLimit = $dpdatetoday;

		$stmt = $pdo->prepare("
			SELECT 
				DATE(Last_Update) AS call_day,
				SUM(CASE WHEN Call_Status = 'PENDING' THEN 1 ELSE 0 END) AS PENDING,
				SUM(CASE WHEN Call_Status = 'SUCCESSFUL' THEN 1 ELSE 0 END) AS SUCCESSFUL,
				SUM(CASE WHEN Call_Status = 'UNSUCCESSFUL' THEN 1 ELSE 0 END) AS UNSUCCESSFUL
			FROM transactions_rb
			WHERE DATE(Last_Update) BETWEEN :start AND :end
			GROUP BY DATE(Last_Update)");

		$stmt->execute([
			':start' => $startDate,
			':end' => min($endDate, $todayLimit)
		]);

		$results = $stmt->fetchAll(PDO::FETCH_ASSOC);
		$resultMap = [];
		foreach ($results as $row) {
			$resultMap[$row['call_day']] = $row;
		}

		$currentDate = $startDate;
		$lastDate = min($endDate, $todayLimit);
		while (strtotime($currentDate) <= strtotime($lastDate)) {
			$row = $resultMap[$currentDate] ?? ['PENDING' => 0, 'SUCCESSFUL' => 0, 'UNSUCCESSFUL' => 0];

			$datax[] = [
				'DAILY' => date("M d", strtotime($currentDate)),
				'PENDING' => (int)$row['PENDING'],
				'SUCCESSFUL' => (int)$row['SUCCESSFUL'],
				'UNSUCCESSFUL' => (int)$row['UNSUCCESSFUL']
			];

			$currentDate = date("Y-m-d", strtotime("+1 day", strtotime($currentDate)));
		}
	} else if ($filterby === 'YEAR') {
		$startYear = date('Y', strtotime($dpdateyear));
		$startDate = $startYear . '-01-01';
		$endDate = $startYear . '-12-31';
		$todayLimit = $dpdatetoday;

		$stmt = $pdo->prepare("
			SELECT 
				DATE_FORMAT(Last_Update, '%Y-%m') AS call_month,
				SUM(CASE WHEN Call_Status = 'PENDING' THEN 1 ELSE 0 END) AS PENDING,
				SUM(CASE WHEN Call_Status = 'SUCCESSFUL' THEN 1 ELSE 0 END) AS SUCCESSFUL,
				SUM(CASE WHEN Call_Status = 'UNSUCCESSFUL' THEN 1 ELSE 0 END) AS UNSUCCESSFUL
			FROM transactions_rb
			WHERE DATE(Last_Update) BETWEEN :start AND :end
			GROUP BY call_month
		");

		$stmt->execute([
			':start' => $startDate,
			':end' => min($endDate, $todayLimit)
		]);

		$results = $stmt->fetchAll(PDO::FETCH_ASSOC);
		$resultMap = [];
		foreach ($results as $row) {
			$resultMap[$row['call_month']] = $row;
		}

		for ($month = 1; $month <= 12; $month++) {
			$monthPadded = str_pad($month, 2, '0', STR_PAD_LEFT);
			$currentMonth = "$startYear-$monthPadded";

			if ($currentMonth > date('Y-m', strtotime($todayLimit))) {
				break;
			}

			$row = $resultMap[$currentMonth] ?? ['PENDING' => 0, 'SUCCESSFUL' => 0, 'UNSUCCESSFUL' => 0];

			$datax[] = [
				'DAILY' => date("M", strtotime($currentMonth . '-01')),
				'PENDING' => (int)$row['PENDING'],
				'SUCCESSFUL' => (int)$row['SUCCESSFUL'],
				'UNSUCCESSFUL' => (int)$row['UNSUCCESSFUL']
			];
		}
	}

    header('Content-Type: application/json');
	echo json_encode($datax);
?>