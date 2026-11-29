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

  $data = "";
  
  if (isset($_POST['insuranceno'])) {
    $insuranceno = $_POST['insuranceno']; 
    $query = "SELECT cl.Insurance_No, cl.Communication_ID, cm.Communication_Type, cl.Call_SID, cs.Call_Status, cl.Reason_ID, cr.Reason_Desc, cl.Promised_Pay_Date, cl.Call_Remarks 
              FROM transactions_rb_call_logs cl 
              LEFT JOIN communication_type cm ON cl.Communication_ID = cm.Communication_ID
              LEFT JOIN call_status_type cs ON cl.Call_SID = cs.Call_SID
              LEFT JOIN call_reason cr ON cl.Reason_ID = cr.Reason_ID 
              WHERE cl.Insurance_No = :insuranceno 
              ORDER BY cl.Call_logID Desc LIMIT 1";

    // Prepare the statement
  	$stmt = $conn->prepare($query);

    // Execute the query
    $stmt->execute(['insuranceno' => $insuranceno]);

    // Fetch the results
	  $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
  } 

  echo json_encode($data);
?>
