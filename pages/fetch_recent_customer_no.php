<?php
session_start();

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['signin'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'You are not signed in.'
    ]);
    exit;
}

require_once("../config/newdbcontroller.php");

$db_handle = new DBController();
$conn = $db_handle->openConnection();

$year = date('Y');
$prefix = "TMIA-{$year}-%";

$stmt = $conn->prepare("
    SELECT Customer_No
    FROM customer_information
    WHERE Customer_No LIKE :prefix
    ORDER BY Customer_No DESC
    LIMIT 1
");
$stmt->execute([':prefix' => $prefix]);

$lastCustomerNo = $stmt->fetchColumn();
$lastSequence = 0;

if ($lastCustomerNo !== false) {
    $pattern = '/^TMIA-' . preg_quote($year, '/') . '-(\d{7})$/';

    if (preg_match($pattern, (string) $lastCustomerNo, $matches) !== 1) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'The latest customer number has an unexpected format.'
        ]);
        exit;
    }

    $lastSequence = (int) $matches[1];
}

$nextSequence = $lastSequence + 1;

if ($nextSequence > 9999999) {
    http_response_code(409);
    echo json_encode([
        'success' => false,
        'message' => 'No customer numbers remain for this year.'
    ]);
    exit;
}

echo json_encode([
    'success' => true,
    'last_customer_no' => $lastCustomerNo !== false ? $lastCustomerNo : null,
    'customer_no' => sprintf('TMIA-%s-%07d', $year, $nextSequence)
]);

?>