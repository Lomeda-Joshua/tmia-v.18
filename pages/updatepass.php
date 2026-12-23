<?php
    session_start();
	// If the user is not logged in redirect to the error 401 page...
	if (!isset($_SESSION['signin'])) {
		header('Location: 401-error');
		exit;
	}

    require_once("../config/dbcontroller.php");
    $db_handle = new DBController();

    $query ="SELECT * FROM user";
	$data = $db_handle->FetchQuery($query);


    if(!empty($data)){
        foreach($data as $userdata) {
            $userid = $userdata["User_ID"]; 
            $password = $userdata["Password"];
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $query1 ="UPDATE USER SET Encrypt_Password = '".$hashedPassword."' WHERE User_ID = '".$userid."';";
            $db_handle->runQuery($query1);
            

        }
    }

?>
