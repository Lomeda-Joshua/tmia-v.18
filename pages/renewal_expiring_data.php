<?php
// pages/renewal_expiring_data.php
// AJAX endpoint for #table_before_expiration_list (DataTables, serverSide:false).
// Returns {"data":[...]} with raw values (no HTML badges).

session_start();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function json_out($payload, $status = 200)
{
    http_response_code($status);
    echo json_encode($payload);
    exit;
}

// 1. Session check (JSON 401, never an HTML redirect).
// TODO: confirm the session keys against fetch_insurance_expiry.php.
if (
    empty($_SESSION['signin']) ||
    empty($_SESSION['userid']) ||
    empty($_SESSION['ulevel'])
) {
    json_out(['error' => 'Unauthorized'], 401);
}

$userId   = $_SESSION['userid'];
$userRole = isset($_SESSION['role']) ? strtoupper(trim($_SESSION['role'])) : ''; // TODO: confirm key/name
$isInsuranceStaff = ($userRole === 'INSURANCE STAFF');

try {
    // 2. DB connection.
    // TODO: adapt to the real API of config/newdbcontroller.php (class/method name).
    require_once __DIR__ . '/../config/newdbcontroller.php';
    $pdo = (new DBController())->openConnection(); // must return a PDO instance
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $cols = "
        {SRC} AS Source,
        t.Insurance_No,
        t.Trans_Date,
        DATEDIFF(t.Policy_Expiration, CURDATE()) AS Days_To_Expiry,
        t.Start_Date,
        t.Policy_Expiration,
        t.Issue_Date,
        t.Trans_Status,
        t.Customer_No,
        c.Full_Name,
        c.Contact_No,
        t.VIN,
        v.CS_No,
        v.Plate_No,
        v.Model,
        v.Variant,
        t.Insurance_Company,
        i.ISE_Name";

    $branch = function ($table, $src, $iseParam) use ($cols, $isInsuranceStaff) {
        $sql = "SELECT " . str_replace('{SRC}', "'" . $src . "'", $cols) . "
            FROM {$table} t
            LEFT JOIN customer_information c ON c.Customer_No = t.Customer_No
            LEFT JOIN vehicle_information v ON v.VIN = t.VIN
            LEFT JOIN vw_insurance_staff i ON i.ISE_No = t.ISE_No
            WHERE t.Trans_Status = 'PENDING'
              AND t.Policy_Expiration BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 90 DAY)";
        if ($isInsuranceStaff) {
            $sql .= " AND t.ISE_No = {$iseParam}";
        }
        return $sql;
    };

    $sql = $branch('transactions_nb', 'NB', ':ise_nb')
         . "\nUNION ALL\n"
         . $branch('transactions_rb', 'RB', ':ise_rb')
         . "\nORDER BY Policy_Expiration ASC";

    $stmt = $pdo->prepare($sql);
    if ($isInsuranceStaff) {
        $stmt->bindValue(':ise_nb', $userId);
        $stmt->bindValue(':ise_rb', $userId);
    }
    $stmt->execute();

    json_out(['data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
} catch (Throwable $e) {
    error_log('[renewal_expiring_data] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    json_out(['error' => 'Unable to load expiring policies.'], 500);
}