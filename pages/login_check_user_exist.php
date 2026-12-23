<?php
  require_once("../config/newdbcontroller.php");
  $db_handle = new DBController();
  $conn = $db_handle->openConnection();

  $ExistUser = false;
  $num_rows = 0;

  if(isset($_POST['emailaddress'])) {
   
    $stmt = $conn->prepare("SELECT * FROM vw_users WHERE Email_Address = :email");
    $stmt->execute(['email' => $_POST['emailaddress']]);

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $count = count($rows);

    if ($count >= 1) {
        $ExistUser = true;
    }
  }

  if ($ExistUser == false) {
      $result['result']=0;
  } else {
      $result['result']=1;
  }

  $stmt = null;

  echo json_encode($result);
?>
