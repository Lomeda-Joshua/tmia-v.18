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
	
	$data = [];
	
	if(isset($_POST['insuranceno'])) {
		$query ="SELECT * FROM transactions_nb_payment WHERE Insurance_No = :insuranceno";

		// Prepare the statement
		$stmt = $conn->prepare($query);

		// Execute the query
		$stmt->execute(['insuranceno' => $_POST['insuranceno']]);

		// Fetch the results
		$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

		// Process and enrich data
		if (!empty($data)) {
			foreach ($data as $i => $row) {
				$data[$i]['urutan'] = $i + 1;
				$payid = htmlspecialchars($row['Payment_ID'], ENT_QUOTES, 'UTF-8');

				$buttons = '';

				// View & Modify
				// $buttons .= '<label payid="' . $payid . '" class="btn btn-success btn-action btnedit" title="View & Modify">
				// 				<i class="fa fa-edit"></i>
				// 			</label>';
				$buttons .= '<label payid="' . $payid . '" class="btn btn-success btn-action btnremovepaysave" data-toggle="tooltip" data-placement="top" title="Remove">
								<i class="fa-regular fa-trash-can"></i>
							</label>';
				
				$data[$i]['button'] = $buttons;
			}
		} else {
			$data = [];  // Return an empty array if no results found
		}
	}

	// Output JSON response
	$datax = array('data' => $data);
	header('Content-Type: application/json');
	echo json_encode($datax);
?>