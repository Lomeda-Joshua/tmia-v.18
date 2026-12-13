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

        $statusinfo = [
            'insuranceno'  => $_POST['insuranceno'] ?? "",
            'transstatus'  => $_POST['transstatus'] ?? "",
            'transsremarks'=> $_POST['transsremarks'] ?? "",
            'userid'       => $userid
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
        $updateStatus = $conn->prepare("
            UPDATE {$policySource} SET
                Trans_Status = :transstatus,
                Trans_Status_Remarks = :transsremarks,
                Trans_Status_Date = NOW(),
                User_ID = :userid
            WHERE Insurance_No = :insuranceno
        ");

        $updateStatus->execute($statusinfo);

        // SET approval status url link
        $sourceApprovalMap = [
            'RB' => 'approval_rb_status',
            'NB' => 'approval_nb_status',
        ];

        $approvalStatusUrl = $sourceApprovalMap[$source];

        /* ============================================================
        INSERT INTO APPROVAL STATUS LOG
        ============================================================ */
        $insertStatus = $conn->prepare("
            INSERT INTO $approvalStatusUrl (
                Insurance_No, User_ID, Trans_Status, Trans_Status_Remarks, Trans_Status_Date
            ) VALUES (
                :Insurance_No, :User_ID, :Trans_Status, :Trans_Status_Remarks, NOW()
            )
        ");


        $insertStatus->execute([
            'Insurance_No'        => $statusinfo['insuranceno'],
            'User_ID'             => $statusinfo['userid'],
            'Trans_Status'        => $statusinfo['transstatus'],
            'Trans_Status_Remarks'=> $statusinfo['transsremarks']
        ]);

        /* ============================================================
           NOTIFICATION 
           ============================================================ */
        $notifications = [
        'insuranceno' => $statusinfo['insuranceno'],
        'transstatus'      => $statusinfo['transstatus'],
        'title'       => '['.$statusinfo['transstatus'].' - '.$statusinfo['insuranceno'].']',
        'message'     => 'The status of the request has been updated.',
        'userid'      => $userid
        ];

        $insertNotify = $conn->prepare("
            INSERT INTO notifications
            (Insurance_No, Business_Type, Insurance_Status, Title, Message, Info_Type,
            URL, Status, Created_Date, User_ID)
            VALUES
            (:insuranceno, 'RENEWAL BUSINESS', :transstatus, :title, :message, 'info',
            'renewal_business_modify', 'unread', NOW(), :userid)
        ");

        $insertNotify->execute($notifications);

        $conn->commit(); // Commit transaction

        echo json_encode([
            'result' => 1,
            'Insurance_No' => $statusinfo['insuranceno']
        ]);

    } catch (Exception $e) {
        $conn->rollBack();
        echo json_encode([
            'result' => 0,
            'error' => $e->getMessage()
        ]);
    }
?>
