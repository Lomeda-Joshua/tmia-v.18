<?php
  session_start();

  header('Content-Type: application/json');

  // If the user is not logged in redirect to the error 401 page...
  if (!isset($_SESSION['signin'])) {
    header('Location: 401-error');
    exit;
  }

  require_once("../config/newdbcontroller.php");
  $db_handle = new DBController();
  $conn = $db_handle->openConnection();

  $insuranceno = trim($_POST['insuranceno'] ?? '');
  if (empty($insuranceno)) {
    echo json_encode(['result' => 0, 'error' => 'Insurance number is required']);
    exit;
  }

  try {
    $stmt = $conn->prepare("DELETE FROM transactions_nb WHERE Insurance_No = :insuranceno");
    $stmt->execute([':insuranceno' => $insuranceno]);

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
