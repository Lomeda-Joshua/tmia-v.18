<?php
    session_start();
  
    require_once("../config/newdbcontroller.php");
    $db_handle = new DBController();
    $conn = $db_handle->openConnection();

    require_once '../plugins/Google2FA/vendor/autoload.php';
    use Sonata\GoogleAuthenticator\GoogleAuthenticator;

  	$userid = $_SESSION['uid2fa'];
    $secret = $_POST['secret'];
    $code = $_POST['code'];

    if (isset($userid)) {
      // Check code if verified.
      $ga = new GoogleAuthenticator();
      $result = $ga->checkCode($secret, $code);

      if ($result) {
      // If the code is correct, the TOTP code will be save.
        $stmt = $conn->prepare("UPDATE user SET Google2FAKey = :google2fakey, Enable2FA = 'YES'  WHERE User_ID = :userid");
        $stmt->execute([
          'google2fakey' => $secret,
          'userid'       => $userid
        ]);
        $stmt = null;

        $data = 1;
        $_SESSION['signin'] = true;
      } else {
      // If the code is not correct, we display an error message.
        $data = 0;
      }
    } 

  echo json_encode($data);
?>
