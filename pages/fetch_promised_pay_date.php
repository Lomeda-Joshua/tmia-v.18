<?php
    session_start();

    /**
     * 1. Strong session validation
     */
    if (!isset($_SESSION['signin'], $_SESSION['ulevel'], $_SESSION['userid'])) {
        header('Location: 401-error');
        exit;
    }

    require_once("../config/newdbcontroller.php");
    $db_handle = new DBController();
    $conn = $db_handle->openConnection();

    $ulevel = $_SESSION['ulevel'];
    $userid = $_SESSION['userid'];

    header('Content-Type: application/json');

    try {

        /**
         * 2. Insurance Staff
         * - Promised renewal payments within 7 days
         * - Only assigned Insurance staff records
         * - No duplicates
         */
        if ($ulevel === 'INSURANCE STAFF') {

            $sql = "
                SELECT DISTINCT
                    t.Insurance_No,
                    l.Promised_Pay_Date,
                    c.Full_Name
                FROM (
                    SELECT Insurance_No, Promised_Pay_Date
                    FROM transactions_nb_call_logs
                    WHERE Promised_Pay_Date 
                        BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)

                    UNION

                    SELECT Insurance_No, Promised_Pay_Date
                    FROM transactions_rb_call_logs
                    WHERE Promised_Pay_Date 
                        BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
                ) l
                INNER JOIN (
                    SELECT Insurance_No, Customer_No
                    FROM transactions_nb
                    WHERE ISE_No = :userid1

                    UNION

                    SELECT Insurance_No, Customer_No
                    FROM transactions_rb
                    WHERE ISE_No = :userid2
                ) t ON t.Insurance_No = l.Insurance_No
                LEFT JOIN customer_information c
                    ON t.Customer_No = c.Customer_No
                ORDER BY l.Promised_Pay_Date ASC
            ";

            $stmt = $conn->prepare($sql);
            $stmt->bindValue(':userid1', $userid, PDO::PARAM_STR);
            $stmt->bindValue(':userid2', $userid, PDO::PARAM_STR);

        } 
        /**
         * 3. Other users
         * - All promised payments within 7 days
         */
        else {

            $sql = "
                SELECT DISTINCT
                    t.Insurance_No,
                    l.Promised_Pay_Date,
                    c.Full_Name
                FROM (
                    SELECT Insurance_No, Promised_Pay_Date
                    FROM transactions_nb_call_logs
                    WHERE Promised_Pay_Date 
                        BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)

                    UNION

                    SELECT Insurance_No, Promised_Pay_Date
                    FROM transactions_rb_call_logs
                    WHERE Promised_Pay_Date 
                        BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
                ) l
                INNER JOIN (
                    SELECT Insurance_No, Customer_No
                    FROM transactions_nb

                    UNION

                    SELECT Insurance_No, Customer_No
                    FROM transactions_rb
                ) t ON t.Insurance_No = l.Insurance_No
                LEFT JOIN customer_information c
                    ON t.Customer_No = c.Customer_No
                ORDER BY l.Promised_Pay_Date ASC
            ";

            $stmt = $conn->prepare($sql);
        }

        /**
         * 4. Execute & return JSON
         */
        $stmt->execute();
        echo json_encode([
            'promises' => $stmt->fetchAll(PDO::FETCH_ASSOC)
        ]);

    } catch (PDOException $e) {

        http_response_code(500);
        echo json_encode([
            'error' => 'Database error',
            'message' => $e->getMessage()
        ]);
    }
?>
