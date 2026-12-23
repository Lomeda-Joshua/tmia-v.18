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

  $custno = trim($_POST['custno'] ?? '');
  if (empty($custno)) {
    echo json_encode(['result' => 0, 'error' => 'Customer number is required']);
    exit;
  }

  try {
    $stmt = $conn->prepare("DELETE FROM customer_information WHERE Customer_No = :custno");
    $stmt->execute([':custno' => $custno]);

    if ($stmt->rowCount() > 0) {
      echo json_encode(['result' => 1]);
    } else {
      echo json_encode(['result' => 0, 'error' => 'No matching record found']);
    }
  } catch (PDOException $e) {
    // Log error internally
    error_log($e->getMessage());
    echo json_encode(['result' => 0, 'error' => 'Database error occurred']);
  }
?>
