<?php
// pages/check_renewal_vin.php
// AJAX endpoint to check if a VIN already exists in transactions_rb before registration.

session_start();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function json_out($payload, $status = 200)
{
    http_response_code($status);
    echo json_encode($payload);
    exit;
}

// 1. Auth check: JSON 401, never an HTML redirect.
if (empty($_SESSION['signin']) || empty($_SESSION['userid'])) {
    json_out(['error' => 'Unauthorized'], 401);
}

$vin = strtoupper(trim((string) ($_POST['vehicle_vin'] ?? $_GET['vehicle_vin'] ?? '')));

if ($vin === '') {
    json_out(['error' => 'VIN is required.'], 422);
}

try {
    require_once __DIR__ . '/../config/newdbcontroller.php';
    $db_handle = new DBController();
    $conn = $db_handle->openConnection();
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Check if VIN exists in renewal business transactions (transactions_rb).
    // If cancelled policies should not block re-registration, add: AND Trans_Status <> 'CANCELLED'
    $sql = "SELECT
                Insurance_No,
                Trans_Date,
                Trans_Status,
                VIN
            FROM transactions_rb
            WHERE UPPER(TRIM(VIN)) = :vin
            ORDER BY Trans_Date DESC
            LIMIT 1";

    $stmt = $conn->prepare($sql);
    $stmt->bindValue(':vin', $vin, PDO::PARAM_STR);
    $stmt->execute();

    $match = $stmt->fetch(PDO::FETCH_ASSOC);
    $exists = ($match !== false);

    json_out([
        'unique'   => !$exists,
        'exists'   => $exists,
        'vin'      => $vin,
        'existing' => $exists ? $match : null
    ]);
} catch (Throwable $e) {
    error_log('[check_renewal_vin] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    json_out(['error' => 'Unable to verify VIN uniqueness.'], 500);
}