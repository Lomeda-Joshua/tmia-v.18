<?php
    declare(strict_types=1);

    ini_set('display_errors', '1');
    error_reporting(E_ALL);
    set_time_limit(0);
    ini_set('memory_limit', '1024M');

    session_start();
    header('Content-Type: application/json');

    if (!isset($_SESSION['signin'])) {
      header('Location: 401-error');
      exit;
    }

    require_once "../config/newdbcontroller.php";
    require "../plugins/PHPOffice/vendor/autoload.php";

    use PhpOffice\PhpSpreadsheet\IOFactory;
    use PhpOffice\PhpSpreadsheet\Shared\Date;

    date_default_timezone_set('Asia/Manila');

    /* ===================== Progress Tracking ===================== */
    $_SESSION['import_progress'] = ['processed' => 0, 'total' => 0];
    session_write_close();

    function updateProgress(int $processed, ?int $total = null): void {
        session_start();
        $_SESSION['import_progress']['processed'] = $processed;
        if ($total !== null) $_SESSION['import_progress']['total'] = $total;
        session_write_close();
    }

    /* ===================== Helpers ===================== */
    function clean($v): string { return strtoupper(trim((string)$v)); }

    function parseDate($v): ?string {
        if (!$v) return null;
        if (is_numeric($v)) return Date::excelToDateTimeObject($v)->format('Y-m-d');
        $t = strtotime($v);
        return $t ? date('Y-m-d', $t) : null;
    }

    function money($v): float { 
        return is_numeric($v) ? (float)$v : (float)preg_replace('/[^\d.]/', '', (string)$v); 
    }

    function label($color, $text) {
        return '<center><span class="label" style="background-color:' . $color . ';" data-toggle="tooltip" title="' . htmlspecialchars($text) . '">' . strtoupper($text) . '</span></center>';
    }

    function buildRow($index, $status, $labelHtml, $rowData) {
        return array_merge(['urutan' => $index + 1], $rowData, [
            'Import_Status' => $labelHtml,
            'Status' => $status
        ]);
    }

    /* ===================== File Validation ===================== */
    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        exit(json_encode(['error' => 'Upload failed']));
    }

    $ext = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['xls', 'xlsx'], true)) {
        exit(json_encode(['error' => 'Invalid file type']));
    }

    /* ===================== Load Excel ===================== */
    try {
        $reader = IOFactory::createReaderForFile($_FILES['file']['tmp_name']);
        $reader->setReadDataOnly(true);
        $sheet = $reader->load($_FILES['file']['tmp_name'])->getActiveSheet();
        $rows = $sheet->toArray(null, true, false, false);
    } catch (Throwable $e) {
        exit(json_encode(['error' => $e->getMessage()]));
    }

    if (count($rows) < 2) exit(json_encode(['error' => 'Empty file']));
    if (trim($rows[0][0]) !== 'Customer_No') exit(json_encode(['error' => 'Invalid template, missing Customer_No column']));

    $rows = array_slice($rows, 1);
    $totalRows = count($rows);
    updateProgress(0, $totalRows);

    /* ===================== DB Connection ===================== */
    $db = new DBController();
    $conn = $db->openConnection();
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    /* ===================== Prepared Statements ===================== */
    $checkCustomerStmt = $conn->prepare("SELECT 1 FROM customer_information WHERE Customer_No = :Customer_No LIMIT 1");
    $checkVehicleStmt  = $conn->prepare("SELECT 1 FROM vehicle_information WHERE VIN = :VIN LIMIT 1");

    $customerStmt = $conn->prepare("
        INSERT INTO customer_information (
            Customer_No, `Group`, Full_Name, First_Name, Middle_Name,
            Last_Name, Suffix_Name, Birth_Date, TIN,
            Contact_No, Email_Address, Address,
            RegCode, ProvCode, CMCode, BrgyCode,
            Zip_Code, Country, Remarks, Active_Status, Inactive_Date
        )
        VALUES (
            :Customer_No, :Group, :Full_Name, :First_Name, :Middle_Name,
            :Last_Name, :Suffix_Name, :Birth_Date, :TIN,
            :Contact_No, :Email_Address, :Address,
            :RegCode, :ProvCode, :CMCode, :BrgyCode,
            :Zip_Code, :Country, NULL, 1, NULL
        )
        ON DUPLICATE KEY UPDATE
            `Group`=VALUES(`Group`),
            Full_Name=VALUES(Full_Name),
            First_Name=VALUES(First_Name),
            Middle_Name=VALUES(Middle_Name),
            Last_Name=VALUES(Last_Name),
            Suffix_Name=VALUES(Suffix_Name),
            Birth_Date=VALUES(Birth_Date),
            TIN=VALUES(TIN),
            Contact_No=VALUES(Contact_No),
            Email_Address=VALUES(Email_Address),
            Address=VALUES(Address),
            RegCode=VALUES(RegCode),
            ProvCode=VALUES(ProvCode),
            CMCode=VALUES(CMCode),
            BrgyCode=VALUES(BrgyCode),
            Zip_Code=VALUES(Zip_Code),
            Country=VALUES(Country)
    ");

    $vehicleStmt = $conn->prepare("
        INSERT INTO vehicle_information (
            VIN, Make, Model, Model_Year, Color,
            Engine_No, CS_No, Plate_No, SRP,
            VSI_Date, Released_Date, Technical_Date, Variant,
            Body_Type, Transmission, Fuel_Type, Seats,
            Prod_Classify, Owner_Type,
            Owner_Name, MP_Name, Customer_No
        )
        VALUES (
            :VIN, :Make, :Model, :Model_Year, :Color,
            :Engine_No, :CS_No, :Plate_No, :SRP,
            :VSI_Date, :Released_Date, :Technical_Date, :Variant,
            :Body_Type, :Transmission, :Fuel_Type, :Seats,
            :Prod_Classify, :Owner_Type,
            :Owner_Name, :MP_Name, :Customer_No
        )
        ON DUPLICATE KEY UPDATE
            Make=VALUES(Make),
            Model=VALUES(Model),
            Model_Year=VALUES(Model_Year),
            Color=VALUES(Color),
            Engine_No=VALUES(Engine_No),
            CS_No=VALUES(CS_No),
            Plate_No=VALUES(Plate_No),
            SRP=VALUES(SRP),
            VSI_Date=VALUES(VSI_Date),
            Released_Date=VALUES(Released_Date),
            Technical_Date=VALUES(Technical_Date),
            Variant=VALUES(Variant),
            Body_Type=VALUES(Body_Type),
            Transmission=VALUES(Transmission),
            Fuel_Type=VALUES(Fuel_Type),
            Seats=VALUES(Seats),
            Prod_Classify=VALUES(Prod_Classify),
            Owner_Type=VALUES(Owner_Type),
            Owner_Name=VALUES(Owner_Name),
            MP_Name=VALUES(MP_Name),
            Customer_No=VALUES(Customer_No)
    ");

    /* ===================== Expected Columns for DataTables ===================== */
    $allColumns = [
        'Customer_No','Group','Full_Name','First_Name','Middle_Name','Last_Name','Suffix_Name','Birth_Date','TIN',
        'Contact_No','Email_Address','Address','RegCode','ProvCode','CMCode','BrgyCode','Zip_Code','Country',
        'VIN','Make','Model','Model_Year','Color','Engine_No','CS_No','Plate_No','SRP',
        'VSI_Date','Released_Date','Technical_Date','Variant','Body_Type','Transmission','Fuel_Type','Seats','Prod_Classify','Owner_Type',
        'Owner_Name','MP_Name'
    ];

    /* ===================== Process Import ===================== */
    $data = [];
    $good = $updated = $failed = 0;

    $conn->beginTransaction();

    foreach ($rows as $i => $row) {
        if (!array_filter($row)) continue;

        $customerNo = clean($row[0] ?? '');
        $vin        = clean($row[18] ?? '');

        // Initialize rowData with all columns
        $rowData = array_fill_keys($allColumns, '');

        try {
            // Prepare Customer + Vehicle data
            $customerData = [
                'Customer_No' => $customerNo,
                'Group' => clean($row[1] ?? ''),
                'Full_Name' => clean($row[2] ?? ''),
                'First_Name' => clean($row[3] ?? ''),
                'Middle_Name' => clean($row[4] ?? ''),
                'Last_Name' => clean($row[5] ?? ''),
                'Suffix_Name' => clean($row[6] ?? ''),
                'Birth_Date' => parseDate($row[7] ?? null),
                'TIN' => clean($row[8] ?? ''),
                'Contact_No' => clean($row[9] ?? ''),
                'Email_Address' => trim((string)($row[10] ?? '')),
                'Address' => clean($row[11] ?? ''),
                'RegCode' => clean($row[12] ?? ''),
                'ProvCode' => clean($row[13] ?? ''),
                'CMCode' => clean($row[14] ?? ''),
                'BrgyCode' => clean($row[15] ?? ''),
                'Zip_Code' => clean($row[16] ?? ''),
                'Country' => clean($row[17] ?? '')
            ];

            $vehicleData = [
                'VIN' => $vin,
                'Make' => clean($row[19] ?? ''),
                'Model' => clean($row[20] ?? ''),
                'Model_Year' => clean($row[21] ?? ''),
                'Color' => clean($row[22] ?? ''),
                'Engine_No' => clean($row[23] ?? ''),
                'CS_No' => clean($row[24] ?? ''),
                'Plate_No' => clean($row[25] ?? ''),
                'SRP' => money($row[26] ?? 0),
                'VSI_Date' => parseDate($row[27] ?? null),
                'Released_Date' => parseDate($row[28] ?? null),
                'Technical_Date' => parseDate($row[29] ?? null),
                'Variant' => clean($row[30] ?? ''),
                'Body_Type' => clean($row[31] ?? ''),
                'Transmission' => clean($row[32] ?? ''),
                'Fuel_Type' => clean($row[33] ?? ''),
                'Seats' => clean($row[34] ?? ''),
                'Prod_Classify' => clean($row[35] ?? ''),
                'Owner_Type' => clean($row[36] ?? ''),
                'Owner_Name' => clean($row[37] ?? ''),
                'MP_Name' => clean($row[38] ?? ''),
                'Customer_No' => $customerNo
            ];

            // Execute inserts/updates
            $customerStmt->execute($customerData);
            $vehicleStmt->execute($vehicleData);

            // Determine status
            $status = ($vehicleStmt->rowCount() === 2) ? 'UPDATED' : 'GOOD';
            $color  = ($status === 'UPDATED') ? 'blue' : 'green';

            // Fill rowData for DataTable
            foreach ($allColumns as $col) {
                $rowData[$col] = $customerData[$col] ?? $vehicleData[$col] ?? '';
            }

            $data[] = buildRow($i, $status, label($color, $status), $rowData);
            $status === 'UPDATED' ? $updated++ : $good++;

        } catch (Throwable $e) {
            $failed++;
            $rowData['error'] = $e->getMessage();
            $data[] = buildRow($i, 'FAILED', label('red', 'FAILED'), $rowData);
        }

        if (($i + 1) % 500 === 0) { $conn->commit(); $conn->beginTransaction(); }
        if (($i + 1) % 20 === 0) updateProgress($i + 1);
    }

    $conn->commit();
    updateProgress($totalRows);

    /* ===================== Final Response ===================== */
    echo json_encode([
        'data' => $data,
        'counts' => [
            'good' => $good,
            'updated' => $updated,
            'failed' => $failed,
            'total' => $totalRows
        ]
    ]);
?>