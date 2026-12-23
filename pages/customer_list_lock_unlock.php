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

    $userid = $_SESSION['userid'];

    // Get POST data
    $custno        = $_POST['custno'];

    // Check if a record already exists
    $query = "SELECT Active_Status FROM customer_info WHERE Cust_No = :custno";
    $stmt = $conn->prepare($query);
    $stmt->bindValue(':custno', $custno);
    $stmt->execute();

    // Prepare either UPDATE or INSERT query
    if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        // Update existing record
        if ($row['Active_Status'] == '1' || $row['Active_Status'] === null) {
            $query1 = "UPDATE customer_info SET
                        Active_Status = '0',
                        Inactive_Date = NOW()
                        WHERE Cust_No = :custno";
        } else {
            $query1 = "UPDATE customer_info SET
                        Active_Status = '1',
                        Inactive_Date = null
                        WHERE Cust_No = :custno";
        }
    }
    // Bind all parameters
    $stmt1 = $conn->prepare($query1);

    $stmt1->bindValue(':custno', $custno);
    
    // Execute and respond
    $result = ['result' => 0];

    if ($stmt1->execute()) {
        $result['result'] = 1;
    }

    echo json_encode($result);
    exit;
?>
