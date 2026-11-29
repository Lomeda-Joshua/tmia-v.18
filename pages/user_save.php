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

  // Collect and sanitize input
  function getPost($key, $default = '') {
    return isset($_POST[$key]) ? trim($_POST[$key]) : $default;
  }

  $appmethod    = getPost('appmethod');
  $uid          = getPost('uid');
  $lname        = getPost('lname');
  $fname        = getPost('fname');
  $mname        = getPost('mname');
  $sname        = getPost('sname');
  $dname        = getPost('dname');
  $contactno    = getPost('contactno');
  $email        = getPost('email');
  $uname        = getPost('uname');
  $pword        = getPost('pword');
  $ulevel       = getPost('ulevel');
  $useractive   = getPost('useractive');
  $regdate      = getPost('regdate');
  $apprdate     = getPost('apprdate');
  $pwdexpdate   = getPost('pwdexpdate');
  $chk2fa       = getPost('chk2fa');

  // Handle NULL properly
  $pwdexpdate = !empty($pwdexpdate) ? $pwdexpdate : null;

  try {
    if ($appmethod === 'N') {
      // New user creation
      $hashedPassword = password_hash($pword, PASSWORD_DEFAULT);

      $query = "INSERT INTO user (
                  Last_Name, First_Name, Middle_Name, Suffix_Name, Display_Name,
                  User_Name, Encrypt_Password, Contact_No, Email_Address,
                  User_Level_ID, Register_Date, Approved_Date, Active, Enable2FA, ExpireDate
                ) VALUES (
                  :lname, :fname, :mname, :sname, :dname,
                  :uname, :hashedPassword, :contactno, :email,
                  :ulevel, :regdate, :apprdate, :useractive, :chk2fa, :pwdexpdate
                )";
      $stmt = $conn->prepare($query);

      $stmt->bindValue(':lname', $lname);
      $stmt->bindValue(':fname', $fname);
      $stmt->bindValue(':mname', $mname);
      $stmt->bindValue(':sname', $sname);
      $stmt->bindValue(':dname', $dname);
      $stmt->bindValue(':uname', $uname);
      $stmt->bindValue(':hashedPassword', $hashedPassword);
      $stmt->bindValue(':contactno', $contactno);
      $stmt->bindValue(':email', $email);
      $stmt->bindValue(':ulevel', $ulevel);
      $stmt->bindValue(':regdate', $regdate);
      $stmt->bindValue(':apprdate', $apprdate);
      $stmt->bindValue(':useractive', $useractive);
      $stmt->bindValue(':chk2fa', $chk2fa);
      $stmt->bindValue(':pwdexpdate', $pwdexpdate, $pwdexpdate === null ? PDO::PARAM_NULL : PDO::PARAM_STR);

    } else {
      // Update user (with or without password)
      if (!empty($pword)) {
        $hashedPassword = password_hash($pword, PASSWORD_DEFAULT);
        $query = "UPDATE user SET
                    Last_Name = :lname,
                    First_Name = :fname,
                    Middle_Name = :mname,
                    Suffix_Name = :sname,
                    Display_Name = :dname,
                    User_Name = :uname,
                    Encrypt_Password = :hashedPassword,
                    Contact_No = :contactno,
                    Email_Address = :email,
                    User_Level_ID = :ulevel,
                    Active = :useractive,
                    Enable2FA = :chk2fa,
                    ExpireDate = :pwdexpdate
                  WHERE User_ID = :uid";
      } else {
        $query = "UPDATE user SET
                    Last_Name = :lname,
                    First_Name = :fname,
                    Middle_Name = :mname,
                    Suffix_Name = :sname,
                    Display_Name = :dname,
                    User_Name = :uname,
                    Contact_No = :contactno,
                    Email_Address = :email,
                    User_Level_ID = :ulevel,
                    Active = :useractive,
                    Enable2FA = :chk2fa,
                    ExpireDate = :pwdexpdate
                  WHERE User_ID = :uid";
      }

      $stmt = $conn->prepare($query);

      $stmt->bindValue(':lname', $lname);
      $stmt->bindValue(':fname', $fname);
      $stmt->bindValue(':mname', $mname);
      $stmt->bindValue(':sname', $sname);
      $stmt->bindValue(':dname', $dname);
      $stmt->bindValue(':uname', $uname);
      $stmt->bindValue(':contactno', $contactno);
      $stmt->bindValue(':email', $email);
      $stmt->bindValue(':ulevel', $ulevel);
      $stmt->bindValue(':useractive', $useractive);
      $stmt->bindValue(':chk2fa', $chk2fa);
      $stmt->bindValue(':pwdexpdate', $pwdexpdate, $pwdexpdate === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
      $stmt->bindValue(':uid', $uid);

      if (!empty($pword)) {
        $stmt->bindValue(':hashedPassword', $hashedPassword);
      }
    }

    // Execute and respond
    $response = ['result' => 0];
    if ($stmt->execute()) {
        $response['result'] = 1;
    } else {
        $response['error'] = 'Database operation failed.';
    }

  } catch (PDOException $e) {
      $response['error'] = 'Database error: ' . $e->getMessage(); // Avoid in production
  }

  echo json_encode($response);
 ?>
