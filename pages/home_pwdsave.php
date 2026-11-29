<?php
    session_start();
  
    require_once("../config/newdbcontroller.php");
    $db_handle = new DBController();
    $conn = $db_handle->openConnection();

    require_once '../plugins/Google2FA/vendor/autoload.php';
    use Sonata\GoogleAuthenticator\GoogleAuthenticator;

  	$userid = $_SESSION['userid'];
    $pword = str_replace("'","\'",$_POST['pword']);

    $expiredate = date('Y-m-d', strtotime('+90 days'));

    if (isset($userid)) {
        // Prepare our SQL, preparing the SQL statement will prevent SQL injection.
        $stmt = $conn->prepare("SELECT Encrypt_Password FROM user WHERE User_ID = :userid");
        $stmt->execute(['userid' => $userid]);

        if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if (password_verify($pword, $row['Encrypt_Password'])) {
              $data = 2;
            } else {
              $hashedPassword = password_hash($pword, PASSWORD_DEFAULT);

              $stmt1 = $conn->prepare("UPDATE user SET Encrypt_Password = :epwd, ExpireDate = :expiredate WHERE User_ID = :userid");
              $stmt1->execute([
                'epwd'       => $hashedPassword,
                'expiredate' => $expiredate,
                'userid'     => $userid
              ]);
              $stmt1 = null;

              $data = 1;
            }
        } 
        $stmt = null;
    } else {
      $data = 0;
    } 

  echo json_encode($data);
?>
