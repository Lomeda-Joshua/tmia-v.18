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

  if (isset($_POST['businesstype'])) {

    $query = "SELECT * FROM transaction_status WHERE Business_Type = :businesstype";

    // Prepare and execute the statement
    $stmt = $conn->prepare($query);

     // Execute the query
    $stmt->execute(['businesstype' => $_POST['businesstype']]);

    // Fetch results
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Output initial option
    echo '<option value="">PLEASE SELECT</option>';

    if (!empty($data)) {
      foreach ($data as $status) {
        echo '<option value="' . htmlspecialchars($status["Trans_Status"]) . '">' . htmlspecialchars($status["Trans_Status"]) . '</option>';
      }
    }
    
  }
?>