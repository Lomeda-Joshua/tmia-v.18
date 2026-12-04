<?php
    session_start();

    if (!isset($_SESSION['signin'])) {
        header('Location: 401-error');
        exit;
    }

    require_once("../config/newdbcontroller.php");
    date_default_timezone_set('Asia/Manila');
    header('Content-Type: application/json');

    $filterby = $_POST['filterby'] ?? '';
    $week = (int)($_POST['week'] ?? 0);   // 0 = all weeks

    if (!in_array($filterby, ['WEEK', 'MONTH'], true)) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid filter.']);
        exit;
    }

    // same date range as the chart
    if ($filterby === 'WEEK') {
        $start = new DateTime('first day of this month midnight');
        $end   = (clone $start)->modify('+1 month');

        if ($week >= 1 && $week <= 4) {
            $start->modify('+' . (($week - 1) * 7) . ' days');

            // weeks 1-3 are 7 days; week 4 runs to the end of the month
            if ($week < 4) {
                $end = (clone $start)->modify('+7 days');
            }
        }
    } else {
        $start = new DateTime(date('Y') . '-01-01');
        $end   = (clone $start)->modify('+1 year');
    }

    $from = $start->format('Y-m-d');
    $to   = $end->format('Y-m-d');

    try {
        $db_handle = new DBController();
        $pdo = $db_handle->openConnection();
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $stmt = $pdo->prepare("
            SELECT
                Insurance_No, Trans_Date, Trans_Status, Customer_No, VIN, Insurance_Company
            FROM transactions_nb
            WHERE (Start_Date >= ? AND Start_Date < ?)
               OR (Issue_Date >= ? AND Issue_Date < ?)
               OR (Policy_Expiration >= ? AND Policy_Expiration < ?)
            ORDER BY Trans_Date DESC
        ");
        $stmt->execute([$from, $to, $from, $to, $from, $to]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Chart table query failed: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);  // temporary, change to 'Database error.' after testing
        exit;
    }

    echo json_encode(['data' => $rows]);
?>