<?php
  session_start();

  $userid = $_SESSION['userid'];
  
  require_once("../config/newdbcontroller.php");
  $db_handle = new DBController();
  $conn = $db_handle->openConnection();

  // Prepare our SQL, preparing the SQL statement will prevent SQL injection.
  $stmt = $conn->prepare("SELECT ExpireDate FROM user WHERE User_ID = :userid AND ExpireDate <= CURDATE()");
  $stmt->execute(['userid' => $userid]);
  
  $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
  $count = count($rows);

  if ($count > 0) {
    $data = 1;
  } else {  
    $data = 0;
  }

  $stmt = null;

  echo json_encode($data);
?>
