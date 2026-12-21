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

    // ALL first, then PENDING, COMPLETED, CANCELLED, then anything else alphabetically
    $query = "SELECT * FROM transaction_status
              WHERE Business_Type = :businesstype
              ORDER BY FIELD(Trans_Status, 'ALL', 'PENDING', 'COMPLETED', 'CANCELLED') = 0,
                       FIELD(Trans_Status, 'ALL', 'PENDING', 'COMPLETED', 'CANCELLED'),
                       Trans_Status";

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