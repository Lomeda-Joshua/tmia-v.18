<?php
  session_start();
  header('Content-Type: application/json; charset=utf-8');

  // AJAX endpoint: return JSON 401 instead of redirecting to an HTML page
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
      // Same visibility rule as fetch_insurance_expiry.php
      $userRole = isset($_SESSION['role']) ? strtoupper(trim($_SESSION['role'])) : '';   // TODO: confirm session key
      $restrict = ($userRole === 'INSURANCE STAFF');

      $rbWhere = "Trans_Status = 'PENDING' AND CURDATE() 
                    BETWEEN DATE_SUB(Policy_Expiration, 
                    INTERVAL 90 DAY) AND Policy_Expiration";
                    
      $nbWhere = $rbWhere;

      if ($restrict) {
          $rbWhere .= " AND ISE_No = :ise_rb";
          $nbWhere .= " AND ISE_No = :ise_nb";
      }

      $sql = "SELECT COUNT(*) FROM (
                  SELECT Insurance_No FROM transactions_rb WHERE $rbWhere
                  UNION ALL
                  SELECT Insurance_No FROM transactions_nb WHERE $nbWhere
              ) AS expiring_transactions";

      $stmt = $conn->prepare($sql);
      if ($restrict) {
          $stmt->bindValue(':ise_rb', $current_user);
          $stmt->bindValue(':ise_nb', $current_user);
      }
      $stmt->execute();
      echo json_encode(['Expiring_Counts' => (int) $stmt->fetchColumn()]);

  } catch (Throwable $e) {
      error_log('[expiring_transaction_count] ' . $e->getMessage());
      http_response_code(500);
      echo json_encode(['error' => 'Unable to load count.']);
  }
?>