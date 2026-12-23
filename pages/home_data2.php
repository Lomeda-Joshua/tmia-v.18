<?php
    session_start();

    // Check user authentication
    if (!isset($_SESSION['signin'])) {
        header('Location: 401-error');
        exit;
    }

    require_once("../config/newdbcontroller.php");

    try {
        $db_handle = new DBController();
        $conn = $db_handle->openConnection();
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    } catch (PDOException $e) {
        error_log("Connection failed: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['error' => 'Database connection failed.']);
        exit;
    }

    // Collect POST data
    $dpdateyear   = $_POST['dpdateyear']   ?? null;
    $dpdatemonth  = $_POST['dpdatemonth']  ?? null;
    $filterby     = $_POST['filterby']     ?? null;

    // Validate date inputs
    if (!$dpdateyear || !$filterby) {
        http_response_code(400);
        echo json_encode(['error' => 'Missing or invalid parameters.']);
        exit;
    }

    try {
        // Build WHERE clause based on filter
        $whereClause = '';
        $params = [':year' => $dpdateyear];

        if ($filterby === 'MONTH') {
            if (!$dpdatemonth) {
                http_response_code(400);
                echo json_encode(['error' => 'Month is required when filterby is MONTH.']);
                exit;
            }
            $whereClause = "WHERE MONTH(Last_Update) = :month AND YEAR(Last_Update) = :year";
            $params[':month'] = $dpdatemonth;
        } else if ($filterby === 'YEAR') {
            $whereClause = "WHERE YEAR(Last_Update) = :year";
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid filterby value.']);
            exit;
        }

        // Final query
        $query = "SELECT
                    cst.Call_Status,
                    COALESCE(cr.Reason_Desc, 'NO REASON PROVIDED') AS Reason_Desc,
                    COALESCE(sf_counts.Reason_Count, 0) AS Reason_Count
                FROM
                    call_status_type cst
                LEFT JOIN
                    call_reason cr ON cr.Call_SID = cst.Call_SID
                LEFT JOIN
                (
                    SELECT
                        Call_Status,
                        COALESCE(Reason_ID, 0) AS Reason_ID,
                        COUNT(*) AS Reason_Count
                    FROM
                        service_forecast
                    $whereClause
                    GROUP BY
                        Call_Status, COALESCE(Reason_ID, 0)
                ) sf_counts
                ON sf_counts.Call_Status = cst.Call_Status
                AND sf_counts.Reason_ID = COALESCE(cr.Reason_ID, 0)
                ORDER BY
                    cst.Call_Status,
                    cr.Reason_ID ASC
                ";

        $stmt = $conn->prepare($query);

        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val, PDO::PARAM_INT);
        }

        $stmt->execute();
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Suppress repeated Call_Status in output
        $lastStatus = null;
        $totalCount = 0;

        foreach ($data as &$row) {
            $totalCount += (int)$row['Reason_Count'];
            if ($row['Call_Status'] === $lastStatus) {
                $row['Call_Status'] = '';
            } else {
                $lastStatus = $row['Call_Status'];
            }
        }
        unset($row); // best practice

        // Return JSON response with total count
        header('Content-Type: application/json');
        echo json_encode([
            'data' => $data,
            'total' => $totalCount
        ]);

    } catch (PDOException $e) {
        error_log("DB Error: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['error' => 'Internal Server Error.']);
    }
?>
