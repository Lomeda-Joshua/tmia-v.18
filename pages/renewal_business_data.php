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
	$viewpending  = filter_var($_POST['viewpending'] ?? false, FILTER_VALIDATE_BOOLEAN);
	$viewexpiring = filter_var($_POST['viewexpiring'] ?? false, FILTER_VALIDATE_BOOLEAN);
	$searchval    = trim($_POST['searchval'] ?? '');
	$datefrom     = $_POST['datefrom'] ?? '';
	$dateto       = $_POST['dateto'] ?? '';
	$chkall       = (int)($_POST['chkall'] ?? 0);

	// Validate date
	function isValidDate($date) {
		$d = DateTime::createFromFormat('Y-m-d', $date);
		return $d && $d->format('Y-m-d') === $date;
	}

	// Base query: renewal + new business records, excluding RENEWED
    $columns = "
            t.Insurance_No,
            t.Trans_Date,
            t.Trans_Status,
            t.Policy_Expiration,
            v.Order_No,
            t.Customer_No,
			DATEDIFF(t.Policy_Expiration, CURDATE()) AS Days_To_Expiry,
            v.Customer_No AS Vehicle_Customer_No,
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
            t.Option_Type";

    $joins = "
        LEFT JOIN customer_information c ON t.Customer_No = c.Customer_No
        LEFT JOIN vehicle_information v ON t.VIN = v.VIN
        LEFT JOIN vw_insurance_staff i ON t.ISE_No = i.ISE_No";

    $query = "
        SELECT t.*
        FROM (
            SELECT 'RB' AS Source, {$columns},
                COALESCE(a.Call_Attempts, 0) AS Call_Attempts
            FROM transactions_rb t
            {$joins}
            LEFT JOIN vw_call_attempts_rb a ON t.Insurance_No = a.Insurance_No
            WHERE COALESCE(t.Trans_Status, '') <> 'RENEWED'

            UNION ALL

            SELECT 'NB' AS Source, {$columns},
                0 AS Call_Attempts
            FROM transactions_nb t
            {$joins}
            WHERE COALESCE(t.Trans_Status, '') <> 'RENEWED'
        ) t
    ";

    $conditions = [];

    // Build dynamic WHERE conditions
    if ($viewpending == true) {
        $conditions[] = "t.Trans_Status = :status";
    } elseif ($viewexpiring == true) {
        $conditions[] = "t.Policy_Expiration BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 90 DAY)";
    } elseif (!empty($searchval)) {
        $conditions[] = "(
            t.Insurance_No LIKE :isuranceno OR
            t.VIN LIKE :vin OR 
            t.Order_No LIKE :orderno OR 
            t.CS_No LIKE :csno OR 
            t.Plate_No LIKE :plateno OR 
            t.Vehicle_Customer_No LIKE :custno OR 
            t.Full_Name LIKE :fullname
        )";
    } elseif ($chkall == 0 && isValidDate($datefrom) && isValidDate($dateto)) {
        $conditions[] = "(
            DATE(t.Trans_Date) BETWEEN :datefrom AND :dateto
            OR t.Policy_Expiration BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 90 DAY)
        )";
    }

	// Apply WHERE if needed
	if (!empty($conditions)) {
		$query .= " WHERE " . implode(" AND ", $conditions);
	}

	// Order by latest
	$query .= " ORDER BY t.Trans_Date DESC;";

	// Prepare
	$stmt = $conn->prepare($query);

	// Bind parameters
	if ($viewpending == true) {
		$stmt->bindValue(':status', 'PENDING');
	} elseif ($viewexpiring == true) {
		// Nothing
	} elseif (!empty($searchval)) {
		$like = '%' . $searchval . '%';
		$stmt->bindValue(':isuranceno', $like);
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
			// 'IN PROCESS'          => 'label label-primary',     // blue
			'RENEWED'             => 'label label-primary',     // green
			// 'COMPLETED'           => 'label label-success',     // green
			// 'PAYMENT PROCESSING'  => 'label label-warning',     // yellow
			// 'PAYMENT CONFIRMED'   => 'label label-success',     // green
			'CANCELLED'           => 'label label-danger',      // red
			// 'PARTIALLY PAID'      => 'label bg-purple',         // purple
			// 'FAILED TO ASSIGN'    => 'label bg-navy'            // navy
		];

		foreach ($data as $i => $row) {
			$insuranceno = htmlspecialchars($row['Insurance_No'], ENT_QUOTES, 'UTF-8');

			// --- Normalize status ---
			$statusRaw   = $row['Trans_Status'] ?? '';
			$status      = strtoupper(trim($statusRaw));
			$status      = preg_replace('/\s+/u', ' ', $status); // collapse multiple spaces
			$status      = str_replace("\xC2\xA0", " ", $status); // remove non-breaking spaces

			// --- Assign label class ---
			$labelClass  = $statusColors[$status] ?? 'label label-default';

			// --- Output status label ---
			$data[$i]['Trans_Status'] = '<span insuranceno="' . $insuranceno . '" class="badge ' . $labelClass . '">' . htmlspecialchars($statusRaw) . '</span>';

			// --- Action buttons ---
			$buttons  = '';
			if ($row['Option_Type'] == 'PAID') {
				$buttons .= '<label insuranceno="' . $insuranceno . '" class="btn btn-success btn-action btnpay" data-toggle="tooltip" title="Payment"><i class="fa-solid fa-peso-sign"></i></label>';
			}
			$buttons .= '<label insuranceno="' . $insuranceno . '" class="btn btn-success btn-action btnnetrem" data-toggle="tooltip" title="Gross Premium / Net Rem"><i class="fa-solid fa-money-bill-transfer"></i></label>';
			// $buttons .= '<label insuranceno="' . $insuranceno . '" class="btn btn-success btn-action btnsoa" data-toggle="tooltip" title="View SOA"><i class="fa-solid fa-file-invoice"></i></label>';
			$buttons .= '<label insuranceno="' . $insuranceno . '" class="btn btn-success btn-action btnstatus" data-toggle="tooltip" title="Change Status"><i class="fa-solid fa-chart-bar"></i></label>';
			$buttons .= '<label insuranceno="' . $insuranceno . '" class="btn btn-success btn-action btncall" data-toggle="tooltip" title="View & Call"><i class="fa-solid fa-phone"></i></label>';
			$buttons .= '<label insuranceno="' . $insuranceno . '" class="btn btn-success btn-action btncalllog" data-toggle="tooltip" title="View Call Logs"><i class="fa-solid fa-volume-control-phone"></i></label>';
			$buttons .= '<label insuranceno="' . $insuranceno . '" class="btn btn-success btn-action btnedit" data-toggle="tooltip" title="View & Modify"><i class="fa fa-edit"></i></label>';
			$buttons .= '<label insuranceno="' . $insuranceno . '" class="btn btn-success btn-action btndelete" data-toggle="tooltip" title="Delete"><i class="fa-regular fa-trash-can"></i></label>';

			$data[$i]['urutan'] = $i + 1;
			// Renewal actions are for RB records only
			$data[$i]['button'] = $row['Source'] === 'NB'
                ? '<span class="label label-info" style="display: inline-block; font-size: 13px; font-weight: 600; padding: 6px 12px;">New Business</span>'
                : $buttons;
		}
	} else {
		$data = [];
	}

	// Return JSON
	header('Content-Type: application/json');
	echo json_encode(['data' => $data]);
?>