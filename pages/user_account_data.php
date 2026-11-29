<?php
  session_start();

  // Redirect if not signed in
  if (!isset($_SESSION['signin'])) {
      header('Location: 401-error');
      exit;
  }

  // Set content type
  header('Content-Type: application/json');

  require_once("../config/newdbcontroller.php");
  $db_handle = new DBController();
  $conn = $db_handle->openConnection();

  // Check DB connection
  if (!$conn) {
      echo json_encode(['error' => 'Database connection failed']);
      exit;
  }

  try {
    if (!isset($_SESSION['userid']) || empty($_SESSION['userid'])) {
        echo json_encode(['error' => 'Invalid or missing User ID']);
        exit;
    }

    $uid = $_SESSION['userid'];

    $query = "SELECT User_ID, Last_Name, First_Name, Middle_Name, Suffix_Name, Display_Name,
                Contact_No, Email_Address, User_Name, User_Level_Description, Active, 
                Enable2FA, Google2FAKey, ExpireDate
              FROM vw_users
              WHERE User_ID = :uid
              LIMIT 1";

    $stmt = $conn->prepare($query);
    $stmt->execute(['uid' => $uid]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$data) {
      echo json_encode(['error' => 'User not found']);
      exit;
    }

    if (ob_get_level()) {
      ob_clean();
    }

    echo json_encode($data);
    exit;

  } catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    echo json_encode(['error' => 'Database error occurred']);
    exit;
  } catch (Exception $e) {
    error_log("General error: " . $e->getMessage());
    echo json_encode(['error' => 'Unexpected error occurred']);
    exit;
  }
?>