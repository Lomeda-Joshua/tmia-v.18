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

  // Optional filter sent by loadInsuranceCompanies(type)
  $insType = isset($_POST['insType']) ? trim($_POST['insType']) : '';

  $query = "SELECT * FROM insurance_co";
  $params = [];

  if ($insType !== '') {
      $query .= " WHERE insType = :instype";   // TODO: replace with the real column name
      $params[':instype'] = $insType;
  }

  $query .= " ORDER BY Insurance_Desc";

  // Prepare and execute the statement
  $stmt = $conn->prepare($query);
  $stmt->execute($params);

  // Fetch results
  $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

  // Output initial option
  echo '<option value="">PLEASE SELECT</option>';

  if (!empty($data)) {
    foreach ($data as $insco) {
      echo '<option value="' . htmlspecialchars($insco["Insurance_Desc"]) . '">' . htmlspecialchars($insco["Insurance_Desc"]) . '</option>';
    }
  }
?>