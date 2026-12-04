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

  $data = [];

  if(isset($_POST['insuranceno'])) {
    $query ="SELECT * FROM transactions_nb WHERE Insurance_No = :insuranceno";

    // Prepare the statement
  	$stmt = $conn->prepare($query);

    // Execute the query
    $stmt->execute(['insuranceno' => $_POST['insuranceno']]);

    // Fetch the results
	  $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
  } 

  echo json_encode($data);
  
?>
