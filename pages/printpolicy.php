<?php
session_start();

// 1. Session Protection
if (!isset($_SESSION['signin'])) {
    header('Location: 401-error');
    exit;
}

// 2. Load dependencies and database connection
require_once __DIR__ . '/pdf_function.php';
require_once __DIR__ . '/../config/newdbcontroller.php';

$db_handle = new DBController();
$conn = $db_handle->openConnection();

// 3. Get and validate Insurance Number (handles both GET and POST)
$insuranceno = $_POST['insuranceno'] ?? $_GET['insuranceno'] ?? '';
$insuranceno = filter_var($insuranceno, FILTER_SANITIZE_SPECIAL_CHARS);

if (empty($insuranceno)) {
    die("Error: Missing or invalid Insurance Number.");
}

// 4. Query Policy, Customer, and Vehicle Information
$queryPolicy = "
    SELECT 
        t.Insurance_No, 
        t.Trans_Date,
        t.Trans_Status,
        t.Customer_No,
        t.VIN,
        t.Insurance_Company,
        t.Option_Type,
        t.Policy_Expiration,
        c.Full_Name,
        c.Contact_No,
        v.CS_No,
        v.Plate_No,
        v.Model,
        v.Variant,
        v.MP_Name,
        i.ISE_Name
    FROM transactions_nb t
    LEFT JOIN customer_information c ON t.Customer_No = c.Customer_No
    LEFT JOIN vehicle_information v ON t.VIN = v.VIN
    LEFT JOIN vw_insurance_staff i ON t.ISE_No = i.ISE_No
    WHERE t.Insurance_No = :insuranceno
    LIMIT 1
";

$stmtPolicy = $conn->prepare($queryPolicy);
$stmtPolicy->bindValue(':insuranceno', $insuranceno);
$stmtPolicy->execute();
$data = $stmtPolicy->fetch(PDO::FETCH_ASSOC);

if (!$data) {
    die("Error: No record found for Insurance No: " . htmlspecialchars($insuranceno));
}

// 5. Query Payment History
$queryPayment = "SELECT * FROM transactions_nb_payment WHERE Insurance_No = :insuranceno ORDER BY Payment_Date DESC";
$stmtPayment = $conn->prepare($queryPayment);
$stmtPayment->execute(['insuranceno' => $insuranceno]);
$payments = $stmtPayment->fetchAll(PDO::FETCH_ASSOC);

// 6. Build Payment History HTML Rows Dynamically
$paymentRows = '';
$totalPaid = 0;

if (!empty($payments)) {
    foreach ($payments as $pay) {
        $amount = (float)($pay['Amount'] ?? $pay['Payment_Amount'] ?? 0);
        $totalPaid += $amount;

        $paymentRows .= '
            <tr>
                <td style="text-align: center;">' . htmlspecialchars($pay['OR_No'] ?? $pay['Reference_No'] ?? 'N/A') . '</td>
                <td style="text-align: center;">' . htmlspecialchars($pay['Payment_Date'] ?? $pay['Trans_Date'] ?? 'N/A') . '</td>
                <td style="text-align: center;">' . htmlspecialchars($pay['Payment_Mode'] ?? $pay['Payment_Type'] ?? 'N/A') . '</td>
                <td style="text-align: right;">' . number_format($amount, 2) . '</td>
            </tr>';
    }

    // Add Total Row
    $paymentRows .= '
        <tr style="background-color: #f9f9f9; font-weight: bold;">
            <td colspan="3" style="text-align: right;">Total Amount Paid:</td>
            <td style="text-align: right; color: #040607;">₱ ' . number_format($totalPaid, 2) . '</td>
        </tr>';
} else {
    $paymentRows = '
        <tr>
            <td colspan="4" style="text-align: center; color: #777777; padding: 6px;">No payment records found for this policy.</td>
        </tr>';
}

// 7. Scaled HTML Layout with Payment History
$html = '
<!DOCTYPE html>
<html>
<head>
    <style>
        body {
            font-family: Arial, sans-serif;
            color: #222222;
            font-size: 8px;
            line-height: 1.1;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        .section-title {
            background-color: #040505;
            color: #ffffff;
            padding: 3px 6px;
            font-weight: bold;
            font-size: 8.5px;
            margin-top: 8px;
            margin-bottom: 4px;
        }
        .section-title-sub {
            color: #040505;
            padding: 3px 6px;
            font-weight: bold;
            font-size: 8.5px;
            margin-top: 8px;
            margin-bottom: 4px;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 4px;
        }
        .data-table th {
            background-color: #f2f2f2;
            border: 0.5px solid #cccccc;
            padding: 3px 5px;
            text-align: left;
            font-size: 8px;
        }
        .data-table td {
            border: 0.5px solid #cccccc;
            padding: 3px 5px;
            font-size: 8px;
        }
        .data-table th.col-25 { width: 25%; }
        .data-table td.col-25 { width: 25%; }
    </style>
</head>
<body>

    <!-- Scaled Header Logos -->
    <table class="header-table">
        <tr>
            <td style="text-align: left; width: 60%;">
                <img src="' . __DIR__ . '/../assets/images/logo.png" style="width: 120px;">
            </td>
            <td style="text-align: right; width: 40%;">
                <img src="' . __DIR__ . '/../assets/images/toyota logo.png" style="width: 50px;">
            </td>
        </tr>
    </table>

    <div style="text-align: center; margin-bottom: 8px;">
        <h3 style="margin: 0; padding: 0; font-size: 11px;">INSURANCE POLICY & PAYMENT SUMMARY</h3>
        <span style="font-size: 7.5px; color: #555555;">Transaction Reference: ' . htmlspecialchars($data['Insurance_No']) . '</span>
    </div>

    <!-- Customer Information -->
    <div class="section-title">CUSTOMER INFORMATION</div>
    <table class="data-table">
        <tr>
            <th class="col-25">Customer No:</th>
            <td class="col-25">' . htmlspecialchars($data['Customer_No'] ?? 'N/A') . '</td>
            <th class="col-25">Full Name:</th>
            <td class="col-25">' . htmlspecialchars($data['Full_Name'] ?? 'N/A') . '</td>
        </tr>
        <tr>
            <th class="col-25">Contact No:</th>
            <td class="col-25">' . htmlspecialchars($data['Contact_No'] ?? 'N/A') . '</td>
            <th class="col-25">Transaction Date:</th>
            <td class="col-25">' . htmlspecialchars($data['Trans_Date'] ?? 'N/A') . '</td>
        </tr>
    </table>

    <!-- Vehicle Details -->
    <div class="section-title">VEHICLE DETAILS</div>
    <table class="data-table">
        <tr>
            <th class="col-25">VIN:</th>
            <td class="col-25">' . htmlspecialchars($data['VIN'] ?? 'N/A') . '</td>
            <th class="col-25">CS No:</th>
            <td class="col-25">' . htmlspecialchars($data['CS_No'] ?? 'N/A') . '</td>
        </tr>
        <tr>
            <th class="col-25">Plate No:</th>
            <td class="col-25">' . htmlspecialchars($data['Plate_No'] ?? 'N/A') . '</td>
            <th class="col-25">Model / Variant:</th>
            <td class="col-25">' . htmlspecialchars(($data['Model'] ?? '') . ' ' . ($data['Variant'] ?? '')) . '</td>
        </tr>
    </table>

    <!-- Policy & Staff Details -->
    <div class="section-title">POLICY DETAILS</div>
    <table class="data-table">
        <tr>
            <th class="col-25">Insurance Company:</th>
            <td class="col-25">' . htmlspecialchars($data['Insurance_Company'] ?? 'N/A') . '</td>
            <th class="col-25">Status:</th>
            <td class="col-25">' . htmlspecialchars($data['Trans_Status'] ?? 'N/A') . '</td>
        </tr>
        <tr>
            <th class="col-25">Expiration Date:</th>
            <td class="col-25">' . htmlspecialchars($data['Policy_Expiration'] ?? 'N/A') . '</td>
            <th class="col-25">Staff (ISE):</th>
            <td class="col-25">' . htmlspecialchars($data['ISE_Name'] ?? 'N/A') . '</td>
        </tr>
    </table>

    <!-- Payment History -->
    <div class="section-title-sub">PAYMENT HISTORY</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 25%; text-align: center;">Transaction No.</th>
                <th style="width: 25%; text-align: center;">Payment Date</th>
                <th style="width: 25%; text-align: center;">Payment Mode</th>
                <th style="width: 25%; text-align: right;">Amount</th>
            </tr>
        </thead>
        <tbody>
            ' . $paymentRows . '
        </tbody>
    </table>

</body>
</html>
';

// 8. Output PDF
make_pdf($html, 'Policy_Summary_' . $data['Insurance_No'] . '.pdf');