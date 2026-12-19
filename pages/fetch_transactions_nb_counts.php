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

$query = "SELECT 
              COUNT(CASE WHEN Trans_Status = 'PENDING' THEN 1 END) AS Pending_Counts,
              COUNT(CASE WHEN Policy_Expiration BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 90 DAY)
                      AND (Trans_Status IS NULL OR Trans_Status <> 'RENEWED') THEN 1 END) AS Expiring_Counts
           FROM transactions_nb";

  // Prepare the statement 
  $stmt = $conn->prepare($query);

  // Execute the query
  $stmt->execute();

  // Fetch the results
  $result  = $stmt->fetch(PDO::FETCH_ASSOC);

  echo json_encode($result);
?>
