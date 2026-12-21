<?php
  session_start();

  // Check user authentication
  if (!isset($_SESSION['signin'])) {
      header('Location: 401-error');
      exit;
  }

  require_once("../config/newdbcontroller.php");
  $db_handle = new DBController();
  $conn = $db_handle->openConnection();
  $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

  // Collect POST data
  $dpdateyear   = $_POST['dpdateyear']   ?? null;
  $dpdatemonth  = $_POST['dpdatemonth']  ?? null;
  $dpdatetoday  = $_POST['dpdatetoday']  ?? null;
  $filterby     = $_POST['filterby']     ?? null;

  // Validate date inputs
  if (!$dpdateyear || !$dpdatemonth || !$dpdatetoday) {
      http_response_code(400);
      echo json_encode(['error' => 'Missing or invalid date parameters.']);
      exit;
  }

  try {
        // Base query
        $query = "SELECT 
                    s.Call_Status,
                        COALESCE(SUM(CASE WHEN t.Call_Log_Date >= CURDATE() THEN 1 ELSE 0 END), 0) AS TODAY,
                        COALESCE(SUM(CASE WHEN t.Call_Log_Date >= DATE_FORMAT(CURDATE(), '%Y-%m-01') THEN 1 ELSE 0 END), 0) AS MTD,
                        COUNT(t.Call_Status) AS YTD
                    FROM (
                        SELECT 'PENDING' AS Call_Status
                        UNION ALL SELECT 'SUCCESSFUL'
                        UNION ALL SELECT 'UNSUCCESSFUL'
                    ) s
                    LEFT JOIN (
                        SELECT r.Call_Status, r.Call_Log_Date
                        FROM vw_call_logs_rb r
                        UNION ALL
                        SELECT u.Call_Status, u.Call_Log_Date
                        FROM vw_call_logs_nb u
                    ) t
                            ON t.Call_Status = s.Call_Status
                            AND t.Call_Log_Date >= DATE_FORMAT(CURDATE(), '%Y-01-01')
                            AND t.Call_Log_Date <  CURDATE() + INTERVAL 1 DAY
                    GROUP BY s.Call_Status";

    //   $params = [
    //       ':today' => $dpdatetoday,
    //       ':year1' => $dpdateyear,
    //       ':year2' => $dpdateyear,
    //       ':month' => $dpdatemonth
    //   ];

      // Optional filter (if used)
      // if (!empty($filterby)) {
      //     $query .= " WHERE Some_Column = :filterby"; // Replace Some_Column with real column
      //     $params[':filterby'] = $filterby;
      // }

      $stmt = $conn->prepare($query);
    //   foreach ($params as $key => $val) {
    //       $stmt->bindValue($key, $val);
    //   }

      $stmt->execute();
      $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
      header('Content-Type: application/json');
      echo json_encode(['data' => $data]);

  } catch (PDOException $e) {
      error_log("DB Error: " . $e->getMessage()); // Log it
      http_response_code(500);
      echo json_encode(['error' => 'Internal Server Error.']);

  }
?>