<?php
    session_start();

    if (!isset($_SESSION['signin'])) {
        header('Location: 401-error');
        exit;
    }

    require_once("../config/newdbcontroller.php");
    $db_handle = new DBController();
    $conn = $db_handle->openConnection();

    $userid = $_SESSION['userid'];

    /* =============================
    PREPARED STATEMENTS
    ============================= */
    // Get latest record for this Insurance_No
    $checkLatest = $conn->prepare("
        SELECT Communication_ID, Call_SID, Reason_ID, User_ID
        FROM transactions_rb_call_logs
        WHERE Insurance_No = :Insurance_No
        ORDER BY Call_Log_Date DESC
        LIMIT 1
    ");

    $insertCall = $conn->prepare(
        "INSERT INTO transactions_rb_call_logs
        (Insurance_No, Communication_ID, Call_SID, Reason_ID, Promised_Pay_Date, Call_Remarks, Call_Log_Date, User_ID)
        VALUES
        (:Insurance_No, :Communication_ID, :Call_SID, :Reason_ID, :Promised_Pay_Date, :Call_Remarks, NOW(), :User_ID)"
    );

    // Update latest record (only non-key fields)
    $updateCall = $conn->prepare("
        UPDATE transactions_rb_call_logs SET
            Promised_Pay_Date = :Promised_Pay_Date,
            Call_Remarks = :Call_Remarks,
            Call_Log_Date = NOW()
        WHERE Insurance_No = :Insurance_No
        ORDER BY Call_Log_Date DESC
        LIMIT 1
    ");

    /* =============================
    INPUT DATA
    ============================= */
    $call = [
        'Insurance_No'      => $_POST['insuranceno'] ?? "",
        'Communication_ID'  => $_POST['commid'] ?? "",
        'Call_SID'          => $_POST['callsid'] ?? "",
        'Reason_ID'         => $_POST['callreasonid'] ?? "",
        'Promised_Pay_Date' => !empty($_POST['promisedpaydate']) ? $_POST['promisedpaydate'] : null,
        'Call_Remarks'      => $_POST['callremarks'] ?? "",
        'User_ID'           => $userid
    ];

    /* =============================
    VALIDATION
    ============================= */
    if (empty($call['Insurance_No'])) {
        echo json_encode([
            'result' => 0,
            'error' => 'Insurance number is required'
        ]);
        exit;
    }

    try {
        $conn->beginTransaction();

        // Check latest record
        $checkLatest->execute([
            'Insurance_No' => $call['Insurance_No']
        ]);

        $existing = $checkLatest->fetch(PDO::FETCH_ASSOC);

        if ($existing) {

            // Compare key fields
            $hasChanges =
                $existing['Communication_ID'] != $call['Communication_ID'] ||
                $existing['Call_SID'] != $call['Call_SID'] ||
                $existing['Reason_ID'] != $call['Reason_ID'] ||
                $existing['User_ID'] != $call['User_ID'];

            if ($hasChanges) {
                // 🔥 Insert new record (history)
                $insertCall->execute($call);
            } else {
                // ✏️ Update only remarks/date
                // $updateCall->execute($call);
                $updateCall->execute([
                    'Insurance_No'      => $call['Insurance_No'],
                    'Promised_Pay_Date' => $call['Promised_Pay_Date'],
                    'Call_Remarks'      => $call['Call_Remarks']
                ]);
            }

        } else {
            $insertCall->execute($call);
        }

        $conn->commit();

        echo json_encode([
            'result' => 1,
            'Insurance_No' => $call['Insurance_No']
        ]);

    } catch (Exception $e) {
        // $conn->rollBack();

        // // Don't expose raw DB error in production
        // echo json_encode([
        //     'result' => 0,
        //     'error' => 'Something went wrong. Please try again.'
        // ]);

        // // Optional: log actual error
        // // error_log($e->getMessage());

            // Roll back only if a transaction is still open
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            $log = date('Y-m-d H:i:s')
                . ' | Save failed: ' . $e->getMessage()
                . ' | ' . $e->getFile() . ' line ' . $e->getLine()
                . ' | POST: ' . json_encode($_POST)
                . PHP_EOL;

                error_log($log, 3, __DIR__ . '/call_save_errors.log');

            // Log the real error on the server (never send it to the browser)
            // error_log('Save failed: ' . $e->getMessage());

            // Send a 500 status so the AJAX error callback runs
            http_response_code(500);
            echo json_encode([
                'result'  => 0,
                'message' => 'Something went wrong. Please try again.',
                 'error'   => $e->getMessage() . ' (line ' . $e->getLine() . ')'
            ]);
            exit;
    }

    
?>