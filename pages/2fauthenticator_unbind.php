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

  	$userid = $_SESSION['uid2fa'];
    $secret = null;

    if (isset($userid)) {
        $stmt = $conn->prepare("UPDATE user SET Google2FAKey = :google2fakey WHERE User_ID = :userid");
        $stmt->execute([
          'google2fakey' => $secret,
          'userid'       => $userid
        ]);
        $stmt = null;

        $data = 1;
    } 

  echo json_encode($data);
?>
