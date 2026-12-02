<?php
    session_start();
    header('Content-Type: application/json');

    // Not logged in: return 401 as JSON (a redirect would return HTML to AJAX)
    if (!isset($_SESSION['signin'])) {
        http_response_code(401);
        echo json_encode(['data' => []]);
        exit;
    }

    require_once("../config/newdbcontroller.php");
    $db_handle = new DBController();
    $conn = $db_handle->openConnection();

    // Prepare SQL query: this month's birthdays only
    $query = "SELECT Customer_No,
                     Full_Name,
                     Birth_Date,
                     DAY(Birth_Date) AS Birth_Day,
                     YEAR(CURDATE()) - YEAR(Birth_Date) AS Turning_Age
              FROM vw_customer_information
              WHERE Birth_Date IS NOT NULL
                AND MONTH(Birth_Date) = MONTH(CURDATE())
              ORDER BY DAY(Birth_Date), Full_Name";

    $stmt = $conn->prepare($query);
    $stmt->execute();
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Process and enrich data
    $today = (int) date('j');

    foreach ($data as $i => $row) {
        $data[$i]['urutan']      = $i + 1;
        $data[$i]['Customer_No'] = htmlspecialchars($row['Customer_No'], ENT_QUOTES, 'UTF-8');
        $data[$i]['Full_Name']   = htmlspecialchars($row['Full_Name'], ENT_QUOTES, 'UTF-8');
        $data[$i]['Birth_Label'] = date('M d', strtotime($row['Birth_Date']));
        $data[$i]['Turning_Age'] = (int) $row['Turning_Age'];
        $data[$i]['Is_Today']    = ((int) $row['Birth_Day'] === $today);
    }

    // Output JSON response (an empty result is just [])
    echo json_encode(['data' => $data, 'total' => count($data)]);
?>