<?php
    session_start();

    // Redirect to 401 if not logged in
    if (!isset($_SESSION['signin'])) {
        header('Location: 401-error');
        exit;
    }

    header('Content-Type: application/json');

    require_once("../config/newdbcontroller.php");
    $db_handle = new DBController();
    $conn = $db_handle->openConnection();
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $insuranceno = trim($_POST['insuranceno'] ?? '');
    $data = [];

    try {
        if ($insuranceno !== '') {
            $query = "
                SELECT 'NB' AS source, nb.* FROM vw_call_logs_nb nb WHERE nb.Insurance_No = :insuranceno_nb
                UNION ALL
                SELECT 'RB' AS source, rb.* FROM vw_call_logs_rb rb WHERE rb.Insurance_No = :insuranceno_rb
                ORDER BY Call_LogID DESC
            ";

            $stmt = $conn->prepare($query);
            $stmt->execute([
                ':insuranceno_nb' => $insuranceno,
                ':insuranceno_rb' => $insuranceno
            ]);

            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($data as $i => $row) {
                $data[$i]['urutan'] = $i + 1;
            }
        }

        echo json_encode(['data' => $data]);
    } catch (Throwable $e) {
        error_log('Load call logs failed: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode([
            'data'  => [],
            'error' => $e->getMessage()   // debugging only, use a generic message when live
        ]);
    }