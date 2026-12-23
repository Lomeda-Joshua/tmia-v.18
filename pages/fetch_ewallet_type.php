<?php
    session_start();
    // If the user is not logged in redirect to the error 401 page...
    if (!isset($_SESSION['signin'])) {
        header('Location: 401-error');
        exit;
    }

    require_once("../config/newdbcontroller.php");
    $db_handle = new DBController();
    $conn = $db_handle->openConnection();

    $query = "SELECT * FROM ewallet_type";

    // Prepare and execute the statement
    $stmt = $conn->prepare($query);
    $stmt->execute();

    // Fetch results
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Output initial option
    echo '<option value="">PLEASE SELECT</option>';

    if (!empty($data)) {
        foreach ($data as $ewtype) {
            echo '<option value="' . htmlspecialchars($ewtype["EWType"]) . '">' . htmlspecialchars($ewtype["EWType"]) . '</option>';
        }
    }
?>