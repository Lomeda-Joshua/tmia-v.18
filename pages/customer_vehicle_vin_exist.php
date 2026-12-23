<?php
    session_start();
    header('Content-Type: application/json');

    // Allow only POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['result' => 0, 'error' => 'Invalid request method']);
        exit;
    }

    // Check login
    if (!isset($_SESSION['signin'])) {
      header('Location: 401-error');
      exit;
    }

    require_once("../config/newdbcontroller.php");

    // Default response
    $response = [
        'result' => 0,
        'fullname' => null,
        'model' => null
    ];

    try {

        if (!empty($_POST['vin'])) {

            $vin = trim($_POST['vin']);

            // Optional: validate VIN format (alphanumeric, 17 chars)
            if (!preg_match('/^[A-Za-z0-9]{17}$/', $vin)) {
                echo json_encode(['result' => 0, 'error' => 'Invalid VIN format']);
                exit;
            }

            $db_handle = new DBController();
            $conn = $db_handle->openConnection();

            $stmt = $conn->prepare("
                SELECT c.Customer_No, c.Full_Name, v.Model
                FROM vehicle_information v
                LEFT JOIN customer_information c ON c.Customer_No = v.Customer_No
                WHERE v.VIN = :vin
                LIMIT 1
            ");
            $stmt->bindParam(':vin', $vin, PDO::PARAM_STR);
            $stmt->execute();

            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($row) {
                $response['result'] = 1;
                $response['customerno'] = $row['Customer_No'];
                $response['fullname'] = $row['Full_Name'];
                $response['model'] = $row['Model'];
            }

            $conn = null;
        }

    } catch (PDOException $e) {
        http_response_code(500);
        $response = [
            'result' => 0,
            'error' => 'Database error'
        ];
    }

    // Return JSON
    echo json_encode($response);
    exit;
?>
