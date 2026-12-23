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

  $vin     = !empty($_POST['vin']) ? trim($_POST['vin']) : null;
  $csno    = !empty($_POST['csno']) ? trim($_POST['csno']) : null;
  $plateno = !empty($_POST['plateno']) ? trim($_POST['plateno']) : null;

  // Priority 1: VIN
  if ($vin) {
    $stmt = $conn->prepare("
      SELECT *
      FROM upload_customer_data
      WHERE VIN = :vin
    ");

    $stmt->execute([
      'vin' => $vin
    ]);

    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  // Priority 2: CS_No if VIN not found
  if (empty($data) && $csno) {
    $stmt = $conn->prepare("
      SELECT *
      FROM upload_customer_data
      WHERE CS_No = :csno
    ");

    $stmt->execute([
      'csno' => $csno
    ]);

    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  // Priority 3: Plate_No if VIN and CS_No not found
  if (empty($data) && $plateno) {
    $stmt = $conn->prepare("
      SELECT *
      FROM upload_customer_data
      WHERE Plate_No = :plateno
    ");

    $stmt->execute([
      'plateno' => $plateno
    ]);

    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  echo json_encode($data);
?>
