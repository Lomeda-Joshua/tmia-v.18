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

    // Output initial option
    echo '<option value="">PLEASE SELECT</option>';

    if(isset($_POST['cmcode'])) {
        $query = "SELECT * FROM barangay WHERE CMCode = :cmcode";

        // Prepare and execute the statement
        $stmt = $conn->prepare($query);
    
        // Execute the query
        $stmt->execute(['cmcode' => $_POST['cmcode']]);

        // Fetch results
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($data)) {
            foreach ($data as $brgy) {
                echo '<option value="' . htmlspecialchars($brgy["BrgyCode"]) . '">' . htmlspecialchars($brgy["Barangay"]) . '</option>';
            }
        }
    }
?>