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

  // Sanitize and validate UID
  $uid = filter_input(INPUT_POST, 'uid', FILTER_VALIDATE_INT);

  if (!$uid) {
      $response['error'] = 'Invalid User ID.';
      echo json_encode($response);
      exit;
  }

  try {
      $query = "DELETE FROM user WHERE User_ID = :uid";
      $stmt = $conn->prepare($query);
      
      $response = ['result' => 0];
      if ($stmt->execute(['uid' => $uid])) {
          $response['result'] = 1;
      } else {
          $response['error'] = 'Delete failed.';
      }

  } catch (PDOException $e) {
      $response['error'] = 'Database error: ' . $e->getMessage(); // Log this in production
  }

  echo json_encode($response);
?>
