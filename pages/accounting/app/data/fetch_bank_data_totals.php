<?php
  session_start();
  header('Content-Type: application/json');

  // If the user is not logged in, stop (JSON response, so no redirect)
  if (!isset($_SESSION['signin'])) {
      http_response_code(401);
      echo json_encode(["data" => [], "message" => "Unauthorized"]);
      exit;
  }

  require_once("../config/newdbcontroller.php");
  $db_handle = new DBController();
  $conn = $db_handle->openConnection();

  try {
      $query = "SELECT Full_Name,
          FROM banks b
          LEFT JOIN transactions_nb t ON t.Mortgage = b.BankDesc
          GROUP BY b.BankDesc
          ORDER BY b.BankDesc";

      $stmt = $conn->prepare($query);
      $stmt->execute();
      $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

      echo json_encode(["data" => $data]);

  } catch (PDOException $e) {
      http_response_code(500);
      echo json_encode(["data" => [], "message" => "Query failed"]);

  }
?>