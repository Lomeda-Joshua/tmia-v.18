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
        $conn->beginTransaction();

        $userid  = $_SESSION['userid'];
        $xvin    = $_POST['xvin'] ?? '';
        $xcustno = $_POST['xcustno'] ?? '';

        if ($xvin === '' || $xcustno === '') {
            throw new Exception('Missing VIN or Customer No');
        }

        $updatecust = $conn->prepare("
            UPDATE vehicle_information
            SET Customer_No = :xcustno
            WHERE VIN = :xvin
        ");

        $updatecust->execute([
            ':xcustno' => $xcustno,
            ':xvin'    => $xvin
        ]);

        $conn->commit();

        echo json_encode([
            'result'       => 1,
            'Customer_No'  => $xcustno
        ]);

    } catch (Exception $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }

        echo json_encode([
            'result' => 0,
            'error'  => $e->getMessage()
        ]);
    }
?>
