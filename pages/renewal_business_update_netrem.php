<?php
    session_start();

    if (!isset($_SESSION['signin'])) {
        header('Location: 401-error');
        exit;
    }

    require_once("../config/newdbcontroller.php");
    $db_handle = new DBController();
    $conn = $db_handle->openConnection();

    try {
        $conn->beginTransaction(); // start transaction

        $userid = $_SESSION['userid'];

        $netreminfo = [
            'insuranceno'       => $_POST['insuranceno'] ?? "",
            'insgpremium'       => $_POST['insgpremium'] ?? "",
            'netrem'            => $_POST['netrem'] ?? "",
            'inscommission'     => $_POST['inscommission'] ?? "",
            'userid'            => $userid
        ];


        // Set policy source table (whitelist; never trust raw POST for identifiers)
        $sourceMap = [
            'RB' => 'transactions_rb',
            'NB' => 'transactions_nb',
        ];

        $source = $_POST['policy_source'] ?? '';
        if (!isset($sourceMap[$source])) {
            throw new Exception('Invalid policy source.');
        }

        $policySource = $sourceMap[$source];
        
        /* ============================================================
        UPDATE EXISTING TRANSACTION STATUS
        ============================================================ */
        $updatenetrem = $conn->prepare("
            UPDATE {$policySource} SET
                Gross_Premium  = :insgpremium,
                Net_Rem        = :netrem,
                Net_Rem_Date   = NOW(),
                Commission     = :inscommission,
                User_ID        = :userid
            WHERE Insurance_No = :insuranceno
        ");

        $updatenetrem->execute($netreminfo);

        $conn->commit(); // Commit transaction

        echo json_encode([
            'result'       => 1,
            'Insurance_No' => $netreminfo['insuranceno']
        ]);

    } catch (Exception $e) {
        $conn->rollBack();
        echo json_encode([
            'result' => 0,
            'error'  => $e->getMessage()
        ]);
    }
?>
