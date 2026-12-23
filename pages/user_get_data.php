<?php
    session_start();

    if (!isset($_SESSION['signin'])) {
        header('Location: 401-error');
        exit;
    }

    header('Content-Type: application/json');

    require_once("../config/newdbcontroller.php");
    $db_handle = new DBController();
    $conn = $db_handle->openConnection();

    try {
        $uid = filter_input(INPUT_POST, 'uid', FILTER_VALIDATE_INT);
        if (!$uid) {
            echo json_encode(['error' => 'Invalid or missing User ID']);
            exit;
        }

        $query = "SELECT User_ID, Last_Name, First_Name, Middle_Name, Suffix_Name, Display_Name,
                    Contact_No, Email_Address, User_Name, User_Level_ID, Active, Dealer_ID, Enable2FA,
                    Google2FAKey, ExpireDate FROM vw_users WHERE User_ID = :uid";

        $stmt = $conn->prepare($query);
        $stmt->execute(['uid' => $uid]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$data) {
            echo json_encode(['error' => 'No user found for the provided ID.']);
            exit;
        }

        ob_clean();
        echo json_encode([$data]); // wrap in array to match JS expectations
        exit;

    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
        echo json_encode(['error' => 'Database error occurred']);
        exit;
    } catch (Exception $e) {
        error_log("General error: " . $e->getMessage());
        echo json_encode(['error' => 'Unexpected error occurred']);
        exit;
    }
?>
