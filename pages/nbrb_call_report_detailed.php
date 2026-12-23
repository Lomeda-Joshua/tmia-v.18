<?php
session_start();

    // Only allow signed-in users
    if (!isset($_SESSION['signin'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }

    require_once("../config/newdbcontroller.php");
    $db_handle = new DBController();
    $conn = $db_handle->openConnection();
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    header('Content-Type: application/json');


    // Keys must match exactly what the JS sends (case-sensitive)
    $category     = $_POST['category']     ?? '';
    $bustype      = strtoupper(trim($_POST['bustype'] ?? ''));
    $transtatus   = $_POST['transtatus']   ?? '';   // received, but the call log views have no Trans_Status
    $dateFrom     = $_POST['datefrom']     ?? '';
    $dateTo       = $_POST['dateto']       ?? '';
    $dateCategory = strtoupper(trim($_POST['dateCategory'] ?? ''));   // received, not used yet

    // dropdown text => real column in the call log views (whitelist, never use raw POST in SQL)
    $dateColumns = [
        'CALL LOG DATE'     => 'Call_Log_Date',
        'PROMISED PAY DATE' => 'Promised_Pay_Date',
    ];
    $dateColumn = $dateColumns[$dateCategory] ?? 'Call_Log_Date';   // default

    /* ---------------------- DATE HANDLING ---------------------- */
    $params   = [];
    $hasDates = false;

    if ($dateFrom !== '' && $dateTo !== '') {
        $from = date_create($dateFrom);
        $to   = date_create($dateTo);

        if ($from && $to) {
            $dateFrom = $from->format('Y-m-d');
            $dateTo   = $to->modify('+1 day')->format('Y-m-d');   // exclusive end, so the whole last day counts
            $hasDates = true;
        }
    }

    /* ---------------------- COLUMNS ---------------------- */
    $columns = "
            Call_LogID,
            Insurance_No,
            Customer_No,
            Customer_Name,
            Contact_No,
            VIN,
            Communication_ID,
            Communication_Type,
            Call_SID,
            Call_Status,
            Reason_ID,
            Reason_Desc,
            Promised_Pay_Date,
            Call_Remarks,
            Call_Log_Date,
            User_ID,
            User_Name
    ";


    /* ---------------------- QUERY ---------------------- */
    $branch = function ($src, $view, $suffix) use ($columns, $hasDates, $dateFrom, $dateTo, $dateColumn, &$params) {
        $sql = "SELECT '{$src}' AS Log_Source, $columns FROM {$view}";

        if ($hasDates) {
            $sql .= " WHERE {$dateColumn} >= :datefrom_{$suffix}
                        AND {$dateColumn} <  :dateto_{$suffix}";
            $params[":datefrom_{$suffix}"] = $dateFrom;
            $params[":dateto_{$suffix}"]   = $dateTo;
        }
        return $sql;
    };


    $parts = [];
    if ($bustype === 'NEW BUSINESS') {
        $parts[] = $branch('NB', 'vw_call_logs_nb', 'nb');
    } elseif ($bustype === 'RENEWAL BUSINESS') {
        $parts[] = $branch('RB', 'vw_call_logs_rb', 'rb');
    } else {                                   // ALL or anything else: both
        $parts[] = $branch('NB', 'vw_call_logs_nb', 'nb');
        $parts[] = $branch('RB', 'vw_call_logs_rb', 'rb');
    }
    

    $sql = implode("\nUNION ALL\n", $parts) . "\nORDER BY Call_Log_Date DESC";

    try {

        $stmt = $conn->prepare($sql);

        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }

        $stmt->execute();
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($data as $i => $row) {
            $data[$i]['urutan'] = $i + 1;
        }

        echo json_encode($data, JSON_UNESCAPED_UNICODE);

    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Database error', 'message' => $e->getMessage()]);
    }

    
?>