<?php
// pages/renewal_expiring_data.php
// AJAX endpoint for DataTables (serverSide: false).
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
// TODO: confirm session keys against pages/fetch_insurance_expiry.php.
if (
    empty($_SESSION['signin']) ||
    empty($_SESSION['userid']) ||
    empty($_SESSION['ulevel'])
) {
    json_out(['error' => 'Unauthorized'], 401);
}

$userId = $_SESSION['userid'];
$userRole = isset($_SESSION['role']) ? strtoupper(trim((string) $_SESSION['role'])) : ''; // TODO: confirm key/values against fetch_insurance_expiry.php
$restrictByStaff = !empty($userId) && $userRole === 'INSURANCE STAFF';

try {
    require_once __DIR__ . '/../config/newdbcontroller.php';
    // TODO: confirm exact DBController class/method returns a PDO instance in config/newdbcontroller.php
    $pdo = (new DBController())->openConnection();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Same SELECT for both tables (RB = renewal, NB = new business)
    $branch = function ($table, $src, $statusParam, $iseParam) use ($restrictByStaff) {
        $sql = "SELECT
                '{$src}' AS Source,
                t.Insurance_No,
                t.Start_Date,
                t.Issue_Date,
                t.Trans_Date,
                t.Trans_Status,
                t.Customer_No,
                t.VIN,
                t.Insurance_Company,
                t.Option_Type,
                t.Policy_Expiration,
                t.ISE_No,
                c.Full_Name,
                c.Contact_No,
                v.CS_No,
                v.Plate_No,
                v.Model,
                v.Variant,
                i.ISE_Name
            FROM {$table} t
            LEFT JOIN customer_information c ON c.Customer_No = t.Customer_No
            LEFT JOIN vehicle_information v ON v.VIN = t.VIN
            LEFT JOIN vw_insurance_staff i ON i.ISE_No = t.ISE_No
            WHERE t.Trans_Status = {$statusParam}";

        if ($restrictByStaff) {
            $sql .= " AND t.ISE_No = {$iseParam}";
        }

        return $sql;
    };

    $sql = $branch('transactions_rb', 'RB', ':status_rb', ':ise_rb')
         . "\nUNION ALL\n"
         . $branch('transactions_nb', 'NB', ':status_nb', ':ise_nb')
         . "\nORDER BY Trans_Date DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':status_rb', 'RENEWED', PDO::PARAM_STR);
    $stmt->bindValue(':status_nb', 'RENEWED', PDO::PARAM_STR);

    if ($restrictByStaff) {
        $stmt->bindValue(':ise_rb', $userId);
        $stmt->bindValue(':ise_nb', $userId);
    }

    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    json_out(['data' => $rows]);
} catch (Throwable $e) {
    error_log('[renewal_expiring_data] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    json_out(['error' => 'Unable to load data.'], 500);
}