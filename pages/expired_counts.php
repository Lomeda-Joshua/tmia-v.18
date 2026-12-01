<?php
  session_start();
  header('Content-Type: application/json; charset=utf-8');
  header('Cache-Control: no-store');

  if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
      http_response_code(405);
      header('Allow: GET');
      echo json_encode(['error' => 'Method not allowed']);
      exit;
  }

  if (!isset($_SESSION['signin'])) {
      http_response_code(401);
      echo json_encode(['error' => 'Unauthorized']);
      exit;
  }

  require_once("../config/newdbcontroller.php");

  try {
      $db_handle = new DBController();
      $conn = $db_handle->openConnection();
      $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

      $current_user = $_SESSION['userid'];
      $userRole = isset($_SESSION['role']) ? strtoupper(trim($_SESSION['role'])) : '';   // TODO: confirm session key
      $restrict = ($userRole === 'INSURANCE STAFF');

      $rbWhere = "Policy_Expiration <= CURDATE()
            AND (Trans_Status IS NULL OR Trans_Status NOT IN ('RENEWED','COMPLETED'))";
      $nbWhere = $rbWhere;


      if ($restrict) {
          $rbWhere .= " AND ISE_No = :ise_rb";
          $nbWhere .= " AND ISE_No = :ise_nb";
      }

      $sql = "SELECT COUNT(*) FROM (
                  SELECT Insurance_No FROM transactions_rb WHERE $rbWhere
                  UNION ALL
                  SELECT Insurance_No FROM transactions_nb WHERE $nbWhere
              ) AS expired_transactions";

      $stmt = $conn->prepare($sql);
      if ($restrict) {
          $stmt->bindValue(':ise_rb', $current_user);
          $stmt->bindValue(':ise_nb', $current_user);
      }
      $stmt->execute();

      echo json_encode(['Expired_Counts' => (int) $stmt->fetchColumn()]);
  } catch (Throwable $e) {
      error_log('[expired_transaction_count] ' . $e->getMessage());
      http_response_code(500);
      echo json_encode(['error' => 'Unable to load count.']);
  }
?>