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

    if(isset($_POST['provcode'])) {
        $query = "SELECT * FROM city_municipal WHERE ProvCode = :provcode";

        // Prepare and execute the statement
        $stmt = $conn->prepare($query);
    
        // Execute the query
        $stmt->execute(['provcode' => $_POST['provcode']]);

        // Fetch results
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($data)) {
            foreach ($data as $cm) {
                echo '<option value="' . htmlspecialchars($cm["CMCode"]) . '">' . htmlspecialchars($cm["CityMunicipal"]) . '</option>';
            }
        }
    }
?>