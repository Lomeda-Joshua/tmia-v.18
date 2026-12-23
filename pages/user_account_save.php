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

    $uid = $_POST['uid'];
    $lname = $_POST['lname'];
    $fname = $_POST['fname'];
    $mname = $_POST['mname'];
    $sname = $_POST['sname'];
    $dname = $_POST['dname'];
    $contactno = $_POST['contactno'];
    $email = $_POST['email'];
    $uname = $_POST['uname'];
    $pword = $_POST['pword'];
    $pwdexpdate = !empty($_POST['pwdexpdate']) ? $_POST['pwdexpdate'] : null;
    $chk2fa = $_POST['chk2fa'] ?? 0;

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
    $stmt->bindValue(':chk2fa', $chk2fa, PDO::PARAM_INT);
    $stmt->bindValue(':pwdexpdate', $pwdexpdate, $pwdexpdate === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
    $stmt->bindValue(':uid', $uid);

    if (!empty($pword)) {
        $stmt->bindValue(':hashedPassword', $hashedPassword);
    }

    // Execute and respond
    $response = ['result' => 0];
    if ($stmt->execute()) {
        $response['result'] = 1;
    } else {
        $response['error'] = 'Database operation failed.';
    }

    echo json_encode($response);
 ?>