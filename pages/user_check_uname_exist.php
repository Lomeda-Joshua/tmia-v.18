<?php
  session_start();

  if (!isset($_SESSION['signin'])) {
      header('Location: 401-error');
      exit;
  }

  require_once("../config/newdbcontroller.php");
  $db_handle = new DBController();
  $conn = $db_handle->openConnection();

  // Sanitize and validate input
  $uid = filter_input(INPUT_POST, 'uid', FILTER_SANITIZE_NUMBER_INT);
  $uname = filter_input(INPUT_POST, 'uname', FILTER_SANITIZE_STRING);

  $result = ['result' => 0];

  if (empty($uname)) {
    $result['error'] = 'Username is required.';
    echo json_encode($result);
    exit;
  }

  try {
      if (empty($uid)) {
          $query = "SELECT COUNT(*) as cnt FROM user WHERE User_Name = :uname";
          $stmt = $conn->prepare($query);
      } else {
          $query = "SELECT COUNT(*) as cnt FROM user WHERE User_Name = :uname AND User_ID != :uid";
          $stmt = $conn->prepare($query);
          $stmt->bindValue(':uid', $uid, PDO::PARAM_INT);
      }

      $stmt->bindValue(':uname', $uname, PDO::PARAM_STR);
      $stmt->execute();

      $count = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
      $result['result'] = ($count >= 1) ? 1 : 0;

  } catch (PDOException $e) {
      $result['error'] = 'Database error: ' . $e->getMessage(); // Remove this in production
  }

  echo json_encode($result);
?>