<?php
	session_start();

	// Redirect to 401 error page if not logged in
	if (!isset($_SESSION['signin'])) {
		header('Location: 401-error');
		exit;
	}

	require_once("../config/newdbcontroller.php");

	$db_handle = new DBController();
	$conn = $db_handle->openConnection();

	$query = "SELECT User_ID, Full_Name, User_Name, User_Level_Description, Active, Enable2FA,
			  DATE_FORMAT(ExpireDate,'%M %d, %Y') AS ExpireDate
			  FROM vw_users
			  WHERE User_ID IS NOT NULL
			  ORDER BY User_ID+0 ASC";

	$stmt = $conn->prepare($query);
	$stmt->execute();
	$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

	if (!empty($data)) {
		foreach ($data as $i => $row) {
			$uid = htmlspecialchars($row['User_ID'], ENT_QUOTES, 'UTF-8');
			$fullname = htmlspecialchars($row['Full_Name'], ENT_QUOTES, 'UTF-8');

			$data[$i]['urutan'] = $i + 1;
			$data[$i]['button'] = '<label type="submit" data-uid="' . $uid . '" data-toggle="tooltip" title="Edit" class="btn btn-success btn-action btnedit"><i class="fa fa-edit"></i></label>
								<label type="submit" data-uid="' . $uid . '" data-fullname="' . $fullname . '" data-toggle="tooltip" title="Delete" class="btn btn-success btn-action btndelete"><i class="fa fa-remove"></i></label>';
		}
	} else {
		$data = "";
	}

	$datax = array('data' => $data);
	echo json_encode($datax);
?>
