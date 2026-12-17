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
	$page         = $_POST['page'] ?? '';

	// Validate date
	function isValidDate($date) {
		$d = DateTime::createFromFormat('Y-m-d', $date);
		return $d && $d->format('Y-m-d') === $date;
	}

	// Base query
	$query = "
		SELECT 
			t.Insurance_No,
			t.Trans_Date,
			t.Trans_Status,
			t.Start_Date,
			t.Policy_Expiration,
			t.Policy_No,
			t.Issue_Date,
			t.Customer_No,
			t.Accounting_status,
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
			t.Option_Type
		FROM transactions_nb t
		LEFT JOIN customer_information c ON t.Customer_No = c.Customer_No
		LEFT JOIN vehicle_information v ON t.VIN = v.VIN
		LEFT JOIN vw_insurance_staff i ON t.ISE_No = i.ISE_No
	";

	$conditions = [];

	if ((int)$userid !== 1) {
        $conditions[] = "t.ISE_No = :userid";
    }

    
	// Build dynamic WHERE conditions
	if ($viewpending == true) {
		$conditions[] = "t.Accounting_status = :status";
	} elseif ($viewexpiring == true) {
		$conditions[] = "t.Policy_Expiration BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 90 DAY)";
	} elseif (!empty($searchval)) {
		$conditions[] = "(
			t.Insurance_No LIKE :isuranceno OR
			t.VIN LIKE :vin OR 
			v.Order_No LIKE :orderno OR 
			v.CS_No LIKE :csno OR 
			v.Plate_No LIKE :plateno OR 
			v.Customer_No LIKE :custno OR 
			c.Full_Name LIKE :fullname
		)";
	} elseif ($chkall == 0 && isValidDate($datefrom) && isValidDate($dateto)) {
		$conditions[] = "(DATE(t.Trans_Date) BETWEEN :datefrom AND :dateto)";
	}

	// Exclude renewed transactions
	$conditions[] = "(t.Accounting_status IS NULL OR UPPER(TRIM(t.Accounting_status)) <> 'RENEWED')";

	// Exclude policies within 90 days of expiration (and already expired),
	// except on the new_business page and when viewing the expiring list
	if ($viewexpiring != true && $page !== 'new_business') {
		$conditions[] = "(
			t.Policy_Expiration IS NULL OR
			t.Policy_Expiration > DATE_ADD(CURDATE(), INTERVAL 90 DAY)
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

	// Bind the user ID only when the query includes its placeholder
    if ((int)$userid !== 1) {
        $stmt->bindValue(':userid', $userid);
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
			'COMPLETED'           => 'label label-success',     // green
			'CANCELLED'           => 'label label-danger',      // red
		];

		foreach ($data as $i => $row) {
			$insuranceno = htmlspecialchars($row['Insurance_No'], ENT_QUOTES, 'UTF-8');

			// --- Normalize status ---
			$statusRaw   = $row['Accounting_status'] ?? '';
			$status      = strtoupper(trim($statusRaw));
			$status      = preg_replace('/\s+/u', ' ', $status); // collapse multiple spaces
			$status      = str_replace("\xC2\xA0", " ", $status); // remove non-breaking spaces

			// --- Assign label class ---
			$labelClass  = $statusColors[$status] ?? 'label label-default';

			// --- Output status label ---
			$data[$i]['Accounting_status'] = '<span insuranceno="' . $insuranceno . '" class="badge ' . $labelClass . '">' . htmlspecialchars($statusRaw) . '</span>';

			// --- Action buttons ---
			$buttons  = '';

			if ($row['Option_Type'] == 'PAID') {
				$buttons .= '<label insuranceno="' . $insuranceno . '" class="btn btn-success btn-action btnpay" data-toggle="tooltip" title="Payment"><i class="fa-solid fa-peso-sign"></i></label>';
			}
			$buttons .= '<a href="insurance_quotation_page.php?insuranceno=' . urlencode($insuranceno) . '" class="btn btn-success btn-action btnprint" data-toggle="tooltip" title="Print PDF" target="_blank"><i class="fa-solid fa-print"></i></a>';
			$buttons .= '<label insuranceno="' . $insuranceno . '" class="btn btn-success btn-action btnnetrem" data-toggle="tooltip" title="Gross Premium / Net Rem"><i class="fa-solid fa-money-bill-transfer"></i></label>';
			$buttons .= '<label insuranceno="' . $insuranceno . '" class="btn btn-success btn-action btnCoverage" data-toggle="tooltip" title="Insurance coverage"><i class="fa fa-list"></i></label>';
			// $buttons .= '<label insuranceno="' . $insuranceno . '" class="btn btn-success btn-action btnsoa" data-toggle="tooltip" title="View SOA"><i class="fa-solid fa-file-invoice"></i></label>';
			$buttons .= '<label insuranceno="' . $insuranceno . '" class="btn btn-success btn-action btnstatus" data-toggle="tooltip" title="Change Status"><i class="fa-solid fa-chart-bar"></i></label>';
			// $buttons .= '<label insuranceno="' . $insuranceno . '" class="btn btn-success btn-action btncall" data-toggle="tooltip" title="View & Call"><i class="fa-solid fa-phone"></i></label>';
			// $buttons .= '<label insuranceno="' . $insuranceno . '" class="btn btn-success btn-action btncalllog" data-toggle="tooltip" title="View Call Logs"><i class="fa-solid fa-volume-control-phone"></i></label>';
			$buttons .= '<label insuranceno="' . $insuranceno . '" class="btn btn-success btn-action btnedit" data-toggle="tooltip" title="View & Modify"><i class="fa fa-edit"></i></label>';
			$buttons .= '<label insuranceno="' . $insuranceno . '" class="btn btn-success btn-action btndelete" data-toggle="tooltip" title="Delete"><i class="fa-regular fa-trash-can"></i></label>';

			$data[$i]['urutan'] = $i + 1;
			$data[$i]['button'] = $buttons;
		}
	} else {
		$data = [];
	}

	// Return JSON
	header('Content-Type: application/json');
	echo json_encode(['data' => $data]);

?>