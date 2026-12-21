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
    header('Content-Type: application/json');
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

$userid   = (int) $_SESSION['userid'];
$userRole = isset($_SESSION['role']) ? strtoupper(trim((string) $_SESSION['role'])) : ''; // TODO: confirm key/values against fetch_insurance_expiry.php

// User 1 sees everything; everyone else only sees their own ISE_No records
$restrictByStaff = ($userid !== 1);

try {
    require_once __DIR__ . '/../config/newdbcontroller.php';
    // TODO: confirm exact DBController class/method returns a PDO instance in config/newdbcontroller.php
    $pdo = (new DBController())->openConnection();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Same SELECT for both tables (RB = renewal, NB = new business)
    $branch = function ($table, $src, $iseParam) use ($restrictByStaff) {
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
                c.Last_Name,
                c.First_Name,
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
            WHERE COALESCE(t.Trans_Status, '') NOT IN ('COMPLETED', 'PENDING')";

        if ($restrictByStaff) {
            $sql .= " AND t.ISE_No = {$iseParam}";
        }

        return $sql;
    };

    $sql = $branch('transactions_rb', 'RB', ':ise_rb')
         . "\nUNION ALL\n"
         . $branch('transactions_nb', 'NB', ':ise_nb')
         . "\nORDER BY Trans_Date DESC";

    $stmt = $pdo->prepare($sql);

    if ($restrictByStaff) {
        $stmt->bindValue(':ise_rb', $userid);
        $stmt->bindValue(':ise_nb', $userid);
    }

    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    json_out(['data' => $rows]);

} catch (Throwable $e) {
    error_log('[renewal_expiring_data] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    json_out(['error' => 'Unable to load data.'], 500);
}