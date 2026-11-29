<?php
    session_start();
    require_once("../config/newdbcontroller.php");
    $db_handle = new DBController();
    $conn = $db_handle->openConnection();
  
    // Now we check if the data from the login form was submitted, isset() will check if the data exists.
    if ( !isset($_POST['uname'], $_POST['pword']) ) {
        // Could not get the data that should have been sent.
        header('Location: ../index');
		exit;
    }

    // Prepare our SQL, preparing the SQL statement will prevent SQL injection.
    if ($stmt = $conn->prepare("SELECT User_ID,Display_Name,User_Name,Encrypt_Password,User_Level_Description,DATE_FORMAT(Register_Date,'%b. %d, %Y') AS Register_Date,Active,Dealer_ID FROM vw_users WHERE BINARY User_Name = :uname")) {
        $stmt->execute(['uname' => $_POST['uname']]);
        if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            // Account exists, now we verify the password.
            // Note: remember to use password_hash in your registration file to store the hashed passwords.
            if (password_verify($_POST['pword'], $row['Encrypt_Password'])) {
                // Verification User if status is active!
                if ($row['Active'] == 'YES') {
                    // Verification success! User has logged-in!
                    // Create sessions, so we know the user is logged in, they basically act like cookies but remember the data on the server.
                    session_regenerate_id();
                    $_SESSION['userid'] = $row['User_ID'];
                    $_SESSION['logname'] = $row['Display_Name'];
                    $_SESSION['uname'] = $row['User_Name'];
                    $_SESSION['ulevel'] = $row['User_Level_Description'];
                    $_SESSION['regdate'] = $row['Register_Date'];
                    $_SESSION['dealercode'] = $row['Dealer_ID'];
                    $_SESSION['signin'] = true;
                    $_SESSION['signout'] = false;
                    
                    $arr['result'] = 1;
                    $arr['uid'] = $row['User_ID'];
                    
                    $datenow = date('Y-m-d');
                    $timenow = date('H:i:s');
                    
                    $stmt1 = $conn->prepare("UPDATE user SET Log_Date = :logdate, Log_Time = :logtime WHERE User_ID = :userid");
                    $stmt1->execute([
                        'logdate' => $datenow,
                        'logtime' => $timenow,
                        'userid'  => $row['User_ID']
                    ]);
                    $stmt1 = null;
                } else {
                    // Inactive User
                    $arr['result'] = 2;
                }
            } else {
                // Incorrect password
                $arr['result'] = 3;
            }
        } else {
            // Incorrect username
            $arr['result'] = 4;
        }

        $stmt = null;
    }
    echo json_encode($arr);
?>