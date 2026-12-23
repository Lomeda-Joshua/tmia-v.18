<?php
    session_start();

    /**
     * 1. Strong session validation
     */
    if (!isset($_SESSION['signin'], $_SESSION['ulevel'], $_SESSION['userid'])) {
        header('Location: 401-error');
        exit;
    }

    header('Content-Type: application/json');

    require_once("../config/newdbcontroller.php");
    $db_handle = new DBController();
    $conn = $db_handle->openConnection();

    $ulevel = $_SESSION['ulevel'];
    $userid = $_SESSION['userid'];

    try {

        /**
         * 2. Insurance Staff logic
         * - Unread notifications (any date)
         * - OR read notifications created today
         * - No duplicates
         */
        if ($ulevel === 'INSURANCE STAFF') {

            $sql = "
                SELECT DISTINCT 
                    n.ID,
                    n.Insurance_No,
                    n.Title,
                    n.Message,
                    n.Status,
                    n.URL,
                    n.Created_Date
                FROM notifications n
                INNER JOIN (
                    SELECT Insurance_No 
                    FROM transactions_nb 
                    WHERE ISE_No = :userid1

                    UNION

                    SELECT Insurance_No 
                    FROM transactions_rb 
                    WHERE ISE_No = :userid2
                ) t ON n.Insurance_No = t.Insurance_No
                WHERE 
                    n.Status = 'unread'
                    OR (n.Status = 'read' AND n.Created_Date >= CURRENT_DATE)
                ORDER BY n.Created_Date DESC
            ";

            $stmt = $conn->prepare($sql);
            $stmt->bindValue(':userid1', $userid, PDO::PARAM_STR);
            $stmt->bindValue(':userid2', $userid, PDO::PARAM_STR);

        } 
        /**
         * 3. Non-insurance staff logic
         */
        else {

            $sql = "
                SELECT 
                    ID,
                    Insurance_No,
                    Title,
                    Message,
                    Status,
                    URL,
                    Created_Date
                FROM notifications
                WHERE 
                    Status = 'unread'
                    OR (Status = 'read' AND Created_Date >= CURRENT_DATE)
                ORDER BY Created_Date DESC
            ";

            $stmt = $conn->prepare($sql);
        }

        /**
         * 4. Execute & return JSON
         */
        $stmt->execute();
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));

    } catch (PDOException $e) {

        http_response_code(500);
        echo json_encode([
            'error' => 'Database error',
            'message' => $e->getMessage()
        ]);
    }
?>