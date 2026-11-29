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

  if(isset($_POST['custno']) && !empty($_POST['custno'])) {

    $custno = trim($_POST['custno']);

    // Check in vw_customer_information first
    $stmt = $conn->prepare("
        SELECT * 
        FROM vw_customer_information 
        WHERE Upload_Cust_No = :custno
    ");
    $stmt->execute(['custno' => $custno]);

    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!empty($data)) {

      foreach ($data as &$row) {
        $row['Cust_Exist'] = true;
      }

    } else {

      // Not found, get from upload_customer_data
      $stmt = $conn->prepare("
          SELECT * 
          FROM upload_customer_data 
          WHERE Customer_No = :custno
      ");
      $stmt->execute(['custno' => $custno]);

      $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

      foreach ($data as &$row) {
        $row['Cust_Exist'] = false;
      }
    } 
  } 

  echo json_encode($data);
?>
