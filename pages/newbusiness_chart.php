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
    $dpdate   = $_POST['dpdate'] ?? date('Y-m-d');   // Y-m-d, defaults to today

    $date = DateTime::createFromFormat('!Y-m-d', $dpdate);

    if (!$date || $date->format('Y-m-d') !== $dpdate || !in_array($filterby, ['WEEK', 'MONTH'], true)) {
        http_response_code(400);
        echo json_encode(['error' => 'Missing or invalid parameters.']);
        exit;
    }

    if ($filterby === 'WEEK') {
        // weeks of the selected month: days 1-7, 8-14, 15-21, 22-28, 29+
        $start = (clone $date)->modify('first day of this month');
        $end   = (clone $start)->modify('+1 month');
        $periodSql = "FLOOR((DAYOFMONTH(%s) - 1) / 7) + 1";
        $periods = (int)ceil((int)$start->format('t') / 7);
    } else {
        // months of the selected year
        $start = new DateTime($date->format('Y') . '-01-01');
        $end   = (clone $start)->modify('+1 year');
        $periodSql = "MONTH(%s)";
        $periods = 12;
    }

    // result key => column name
    $columns = [
        // 'START'      => 'Start_Date',
        // 'ISSUE'      => 'Issue_Date',
        // 'EXPIRATION' => 'Policy_Expiration',
        'TRANS_DATE' => 'Trans_Date'
    ];

    $selects = [];
    $params = [];

    foreach ($columns as $key => $column) {
        $period = sprintf($periodSql, $column);
        $selects[] = "SELECT '$key' AS date_type, $period AS period, COUNT(*) AS total
                        FROM transactions_nb
                        WHERE $column >= ? AND $column < ?
                        GROUP BY period";
        $params[] = $start->format('Y-m-d');
        $params[] = $end->format('Y-m-d');
    }

    try {
        $db_handle = new DBController();
        $pdo = $db_handle->openConnection();
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $stmt = $pdo->prepare(implode(' UNION ALL ', $selects));
        $stmt->execute($params);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Chart2 query failed: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['error' => 'Database error.']);
        exit;
    }

    // fill every week or month with zeros first
    $datax = [];
    for ($i = 1; $i <= $periods; $i++) {
        $label = $filterby === 'WEEK' ? "Week $i" : date('M', mktime(0, 0, 0, $i, 1));
        // $datax[$i] = ['DAILY' => $label, 'START' => 0, 'ISSUE' => 0, 'EXPIRATION' => 0];
        $datax[$i] = ['DAILY' => $label, 'TRANS_DATE' => 0];
    }
    // }

    foreach ($results as $row) {
        $datax[(int)$row['period']][$row['date_type']] = (int)$row['total'];
    }

    echo json_encode(array_values($datax));

?>