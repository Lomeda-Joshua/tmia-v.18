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

    $response = [
        'result' => 0,
        'fullname' => null
    ];

    try {

        if (!empty($_POST['custno'])) {

            $custno = trim($_POST['custno']);

            // Validate numeric (optional)
            if (!ctype_digit($custno)) {
                echo json_encode(['result' => 0, 'error' => 'Invalid format']);
                exit;
            }

            $db_handle = new DBController();
            $conn = $db_handle->openConnection();

            $stmt = $conn->prepare("
                SELECT Full_Name
                FROM customer_information
                WHERE Customer_No = :custno
                LIMIT 1
            ");

            $stmt->bindParam(':custno', $custno, PDO::PARAM_STR);
            $stmt->execute();

            $fullname = $stmt->fetchColumn();

            if ($fullname) {
                $response['result'] = 1;
                $response['fullname'] = $fullname;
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

    echo json_encode($response);
    exit;
?>