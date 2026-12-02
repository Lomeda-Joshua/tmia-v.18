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
        $query = "SELECT v.Customer_No,
                        c.Full_Name,
                        v.VIN,
                        v.Variant,
                        v.Released_Date,
                        DAY(v.Released_Date) AS Release_Day,
                        YEAR(CURDATE()) - YEAR(v.Released_Date) AS Years_owned
                FROM vehicle_information v
                LEFT JOIN vw_customer_information c ON c.Customer_No = v.Customer_No
                WHERE v.Released_Date IS NOT NULL
                    AND MONTH(v.Released_Date) = MONTH(CURDATE())
                ORDER BY DAY(v.Released_Date), c.Full_Name";

    $stmt = $conn->prepare($query);
    $stmt->execute();
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Process and enrich data
    $today = (int) date('j');

    foreach ($data as $i => $row) {
        $data[$i]['urutan']        = $i + 1;
        $data[$i]['Release_Label'] = date('M d Y', strtotime($row['Released_Date']));   // e.g. Dec 04
        $data[$i]['Years_owned']   = (int) $row['Years_owned'];
        $data[$i]['Is_Today']      = ((int) $row['Release_Day'] === $today);
    }

    // Output JSON response (an empty result is just [])
    echo json_encode(['data' => $data, 'total' => count($data)]);
?>