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
        t.Gross_Premium,
        t.Net_Rem,
        t.Insurance_Company,
        t.Option_Type,
        t.Mortgage,
        t.Start_Date,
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

// var_dump($data);

// return;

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
    <meta charset="utf-8">
    <title>Renewal Business | Policy Summary - ' . htmlspecialchars($data['Insurance_No']) . '</title>

    <style>
        /* A4 Page setup for printing/PDF engines */
        @page {
            margin: 15mm;
        }
        body {
            font-family: Arial, sans-serif;
            color: #333;
            background-color: #ffffff;
            margin: 0;
            padding: 0;
        }
        .quotation-container {
            width: 100%;
            max-width: 100%; /* Stretches fully across the A4 width */
            margin: 0 auto;
            background: #fff;
            box-sizing: border-box;
        }
        /* Header */
        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        .header-table td {
            vertical-align: top;
        }
        .quotation-title {
            font-size: 15px;
            color: #666;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }
        .meta-box {
            background-color: #172134;
            width:10px !important; 
            text-align: right;
        }
        .quotation-no {
            font-size: 16px;
            text-align: left;
            font-weight: bold;
            color: white;
        }
        .meta-text {
            font-size: 11px;
            text-align: left;
            color: #666;
        }
        .badge {
            display: inline-block;
            background: #fff3cd;
            color: #856404;
            padding: 3px 10px;
            font-size: 11px;
            font-weight: bold;
            border-radius: 3px;
            margin-top: 5px;
            border: 1px solid #ffeeba;
        }

        /* Intro Section */
        .proposal-heading {
            font-size: 18px;
            font-weight: bold;
            color: #222;
            margin-bottom: 5px;
        }
        .proposal-sub {
            font-size: 12px;
            color: #666;
            margin-bottom: 15px;
        }
        .greeting {
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 8px;
        }
        .proposal-desc {
            font-size: 12px;
            color: #441;
            line-height: 1.5;
            margin-bottom: 20px;
            width: 65%;
            float: left;
        }
        .inception-right {
            text-align: right;
            font-size: 11px;
            color: #555;
        }

        /* Info Grid Boxes */
        .info-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
        }
        .info-grid td {
            width: 50%;
            background: #f4f6f8;
            padding: 12px 18px;
            vertical-align: top;
            border: 6px solid #fff; /* creates visual padding/spacing between grid items */
        }
        .info-label {
            font-size: 10px;
            font-weight: bold;
            color: #777;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }
        .info-value {
            font-size: 13px;
            font-weight: bold;
            color: #222;
        }
        .info-subvalue {
            font-size: 11px;
            color: #555;
            margin-top: 2px;
        }

        /* Section Title */
        .section-heading {
            font-size: 12px;
            font-weight: bold;
            color: #333;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
            text-transform: uppercase;
        }

        /* Summary Table */
        .summary-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        .summary-table th {
            background-color: #1a253a;
            color: #fff;
            font-size: 11px;
            text-transform: uppercase;
            padding: 9px 12px;
            text-align: left;
            letter-spacing: 0.5px;
        }
        .summary-table th:nth-child(2),
        .summary-table th:nth-child(3) {
            text-align: right;
        }
        .summary-table td {
            padding: 9px 12px;
            font-size: 12px;
            border-bottom: 1px solid #e5e5e5;
            color: #333;
        }
        .summary-table td:nth-child(2),
        .summary-table td:nth-child(3) {
            text-align: right;
        }

        /* Totals section */
        .totals-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .totals-table td {
            padding: 5px 12px;
            font-size: 12px;
        }
        .totals-table td:first-child {
            text-align: right;
            color: #555;
        }
        .totals-table td:last-child {
            text-align: right;
            font-weight: bold;
            width: 180px;
            color: #222;
        }
        .grand-total-row td {
            border-top: 2px solid #ccc;
            border-bottom: 2px solid #ccc;
            padding: 9px 12px !important;
            font-size: 13px !important;
            font-weight: bold;
            color: #000;
        }

        /* Footer Notes */
        .deductible-box {
            background-color: #d9ff00;
            padding: 10px 14px;
            font-size: 11px;
            color: #555;
            margin-bottom: 25px;
            border-left: 3px solid #1a253a;
        }
        .footer-grid {
            width: 100%;
            border-collapse: collapse;
        }
        .footer-grid td {
            width: 50%;
            vertical-align: top;
            padding: 0 15px;
        }
        .footer-grid td:first-child {
            padding-left: 0;
        }
        .footer-grid td:last-child {
            padding-right: 0;
        }
        .footer-box-title {
            font-size: 11px;
            font-weight: bold;
            color: #333;
            margin-bottom: 6px;
        }
        .footer-box-content {
            font-size: 10px;
            color: #666;
            line-height: 1.4;
        }
        .footer-box-content ul {
            margin: 0;
            padding-left: 15px;
            list-style-type: none;
        }

        /* Added css for table information November 11, 2026 */
        .vehicleInfoRowTitle {
            text-transform: uppercase;
            text-align: right;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="quotation-container">

        <!-- Top Header -->
        <table class="header-table">
            <tr>
                <td style="width: 60%;">
                    <img src="../assets/images/logo.png" style="width:200px;" />
                </td>
                <td style="width: 100%; display: flex; flex-direction: column; align-items: flex-end; text-align: right;">
                    <img src="../assets/images/Toyota Makati.png" style="width:160px;" />
                </td>
            </tr>
        </table>

        <!-- Proposal Intro -->
        <br>
        <div class="quotation-title" style="margin-top: 4px; text-align:center; font-weight:980;"><b>Insurance Renewal Quotation</b></div>
        <br>

        <div class="proposal-desc">
            <div class="greeting" style="margin-bottom: 6px;">Dear '. $data['Full_Name'] .',</div>
            We are pleased to submit our motor car insurance renewal quotation for your unit detailed below:
        </div>

        <div style="clear: both; margin-bottom: 15px;"></div>

        <table class="header-table" style="width: 100%; margin-bottom:-8px; margin-left:-2px; border-collapse: separate;">
            <tr>
                <td class="meta-box" style="text-align: left;  padding: 9px;">
                    <div class="quotation-no">' . htmlspecialchars($data['Insurance_No']) . '</div>
                </td>

                <td style="width: 10%;"></td> <!-- gutter -->

                <td class="inception-box" style="width: 45%; text-align: right; vertical-align: top;">
                    <div class="inception-right">
                        Inception date:<br>
                        <strong>' . date('F j, Y', strtotime($data['Start_Date'])) . '</strong>
                    </div>
                </td>
            </tr>
        </table>

        <table class="summary-table">
            <thead>
                <tr>
                    <th colspan="3" style="width: 50%; text-align:center">vehicle information</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="vehicleInfoRowTitle">insured property</td>
                    <td colspan="2"> ' . $data['Variant'] . '</td>
                </tr>
                <tr>
                    <td class="vehicleInfoRowTitle">CS No. / Plate number</td>
                    <td colspan="2"> ' . $data['CS_No'] . ' </td>
                </tr>
                <tr>
                    <td class="vehicleInfoRowTitle">insurance company</td>
                    <td colspan="2">' . $data['Insurance_Company'] . '</td>
                </tr>
                 <tr>
                    <td class="vehicleInfoRowTitle">mortgagee</td>
                    <td colspan="2">' . $data['Mortgage'] .'</td>
                </tr>
            </tbody>
        </table>

        <table class="summary-table">
            <thead>
                <tr>
                    <th style="width: 50%;">Coverage</th>
                    <th style="width: 25%;">Sum Insured</th>
                    <th style="width: 25%;">Premium (Php)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Own Damage & Theft</td>
                    <td>500,000.00</td>
                    <td>8,008.45</td>
                </tr>
                <tr>
                    <td>Excess Bodily Injury</td>
                    <td>500,000.00</td>
                    <td>2,355.43</td>
                </tr>
                <tr>
                    <td>Property Damage</td>
                    <td>As per policy</td>
                    <td>420.00</td>
                </tr>
                <tr>
                    <td>Auto Personal</td>
                    <td>As per policy</td>
                    <td>1,245.00</td>
                </tr>
                <tr>
                    <td>Auto Personal Accident</td>
                    <td>As per policy</td>
                    <td>0.00</td>
                </tr>
            </tbody>
        </table>

        <!-- Totals Table -->
        <table class="totals-table">
            <tr>
                <td>Premium</td>
                <td>' . $data['Gross_Premium'] . '</td>
            </tr>
            <tr>
                <td>VAT</td>
                <td>1,443.46</td>
            </tr>
            <tr>
                <td>Documentary stamp tax</td>
                <td>1,503.61</td>
            </tr>
            <tr>
                <td>Local tax</td>
                <td>24.06</td>
            </tr>
            <tr class="grand-total-row">
                <td>Total Premium (inclusive of taxes)</td>
                <td>14,500</td>
            </tr>
        </table>

        <div class="meta-text" style="font-size:14px;">Prepared by <span>' . $data['ISE_Name'] . '</span></div><br>

        <!-- Footer Options & Reminders -->
        <table class="footer-grid">
            <tr>
                <td>
                    <div class="footer-box-title">For further inquiries, feel free to call our Insurance Sales Executive at the following numbers:</div>
                    <div class="footer-box-content">
                        <ul>
                            <li>' . $data['ISE_Name'] . '</li>
                            <li>Trunkline: 8897-3333 Local 230 (Ferl) 229 (Kim) 235 (Angie)</li>
                            <li>CEL #: 0995-1564945/0917-5401743 (Ferl) 0916-2298017 (Kim) 0967-0499665 (Angie) ALL VIBER READY</li>
                        </ul>
                    </div>
                </td>
            </tr>
        </table>

    </div>
</body>
</html>
';

// 8. Output PDF
make_pdf($html, 'Policy_Summary_' . $data['Insurance_No'] . '.pdf');