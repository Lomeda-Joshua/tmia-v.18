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

  $result = ['result' => 0]; // default

  if (isset($_POST['vin'])) {

    $query = "DELETE FROM vehicle_information WHERE VIN = :vin";

    $stmt = $conn->prepare($query);

    $stmt->execute([
    ':vin'     => $_POST['vin']
    ]);

    // Check if any row was deleted
    if ($stmt->rowCount() > 0) {
        $result['result'] = 1;
    }
  }

  echo json_encode($result);
?>
