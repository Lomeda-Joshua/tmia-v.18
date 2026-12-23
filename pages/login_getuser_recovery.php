<?php
  require_once("../config/newdbcontroller.php");
  $db_handle = new DBController();
  $conn = $db_handle->openConnection();
    
  $password = password_hash('Tmi@12345',PASSWORD_DEFAULT); // Default Password Encrypted.

  $stmt1 = $conn->prepare("UPDATE user SET Encrypt_Password = :epwd WHERE Email_Address = :email");
  $stmt1->execute([
    'epwd'  => $password,
    'email' => $_POST['emailaddress']
  ]);
  $stmt1 = null;

  $arr = [];
  $stmt = $conn->prepare("SELECT User_Name, Encrypt_Password FROM vw_users WHERE Email_Address = :email");
  $stmt->execute(['email' => $_POST['emailaddress']]);

  while($row = $stmt->fetch()) {
    $arr[] = $row;
  }
  
  if(!$arr) {
    $arr[0]['Result'] = 0;
  } else {
    $arr[0]['Password'] = 'Tmi@12345'; // Default Password.
    $arr[0]['Result'] = 1;
  }

  $stmt = null;

  echo json_encode($arr);
?>
