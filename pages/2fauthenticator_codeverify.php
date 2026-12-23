<?php
    session_start();
    
    require_once("../config/newdbcontroller.php");
    $db_handle = new DBController();
    $conn = $db_handle->openConnection();

    require_once '../plugins/Google2FA/vendor/autoload.php';
    use Sonata\GoogleAuthenticator\GoogleAuthenticator;

  	$userid = $_SESSION['userid'];
    $code = $_POST['code'];

    if (isset($userid)) {
      // Prepare our SQL, preparing the SQL statement will prevent SQL injection.
      $stmt = $conn->prepare("SELECT Google2FAKey FROM user WHERE User_ID = :userid");
      $stmt->execute(['userid' => $userid]);

      // Account exists, now we verify the google 2FA.
      if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
          $secret = $row['Google2FAKey'];
      } 
      $stmt = null;
      
      // Check code if verified.
      $ga = new GoogleAuthenticator();
      $result = $ga->checkCode($secret, $code);

      if ($result) {
      // If the code is correct, the TOTP code will be save.
        $stmt1 = $conn->prepare("UPDATE user SET Google2FAKey = :google2fakey WHERE User_ID = :userid");
        $stmt1->execute([
          'google2fakey' => $secret,
          'userid'       => $userid
        ]);
        $stmt1 = null;

        $data = 1;
        $_SESSION['signin'] = true;
      } else {
      // If the code is not correct, we display an error message.
        $data = 0;
      }
    } 

  echo json_encode($data);
?>
