<?php
    session_start();
    if (!isset($_SESSION['signin'])) {
        http_response_code(401);
        exit;
    }

    header('Content-Type: application/json');
    require_once("../config/newdbcontroller.php");
    $db_handle = new DBController();
    $conn = $db_handle->openConnection();

    if(isset($_GET['id'])){
        $id = intval($_GET['id']);
        try {
            $stmt = $conn->prepare("UPDATE notifications SET status = 'read' WHERE id = :id");
            $stmt->execute(['id' => $id]);
            echo json_encode(['success' => true]);
        } catch(PDOException $e){
            echo json_encode(['error' => $e->getMessage()]);
        }
    } else {
        echo json_encode(['error' => 'No ID provided']);
    }
?>
