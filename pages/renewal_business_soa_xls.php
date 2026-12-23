<?php
    session_start();

    // If the user is not logged in redirect to the error 401 page...
    if (!isset($_SESSION['signin'])) {
        header('Location: 401-error');
        exit;
    }

    require_once("../config/newdbcontroller.php");
    $db_handle = new DBController();
    $conn = $db_handle->openConnection();

    require '../plugins/PHPOffice/vendor/autoload.php';

    use PhpOffice\PhpSpreadsheet\Spreadsheet;
    use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
    use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
    use PhpOffice\PhpSpreadsheet\Style\Alignment;
    use PhpOffice\PhpSpreadsheet\Style\Border;
    use PhpOffice\PhpSpreadsheet\Style\Fill;

    date_default_timezone_set('Asia/Manila');

    // Session variables
    $ulevel = $_SESSION['ulevel'];
    $userid = $_SESSION['userid'];

    // GET parameter
    $insuranceno = $_GET['insuranceno'] ?? '';

    // Create Spreadsheet
    $spreadsheet = new Spreadsheet();
    $spreadsheet->getProperties()
        ->setCreator("TMI INSURANCE AGENCY SYSTEM")
        ->setLastModifiedBy("TMI INSURANCE AGENCY SYSTEM")
        ->setTitle("Generated Document")
        ->setSubject("Statement of Account")
        ->setDescription("Exported SOA data.")
        ->setKeywords("SOA Excel")
        ->setCategory("Export");

    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('SOA');

    /* ===========================
    SQL QUERY
    =========================== */
    $query = "
        SELECT 
            t.Insurance_No AS `INSURANCE NO`,
            c.Full_Name AS `CLIENT NAME`,
            u.Display_Name AS `I.S.E`,
            UPPER(DATE_FORMAT(t.Start_Date, '%M')) AS `PRODUCTION MONTH`,
            UPPER(DATE_FORMAT(t.Start_Date, '%d-%b-%Y')) AS `INCEPTION DATE`,
            v.Model_Year AS YEAR,
            v.Prod_Classify AS TYPE,
            v.Variant AS `UNIT / VARIANT`,
            v.CS_No AS `CS NO`,
            v.Plate_No AS `PLATE NO`,
            t.Insurance_Company AS `INSURANCE COMPANY`,
            t.Policy_No AS `POLICY NO`,
            ROUND(t.Total_Premium, 2) AS PREMIUM,
            ROUND(t.Net_Rem, 2) AS `NET REM`,
            ROUND(t.Total_Premium - t.Net_Rem, 2) AS `COMMISSION`,
            ROUND((t.Total_Premium - t.Net_Rem) * 0.12, 2) AS `12% VAT`,
            ROUND((t.Total_Premium - t.Net_Rem) - ((t.Total_Premium - t.Net_Rem) * 0.12), 2) AS `TOTAL COMMISSION LESS VAT`
        FROM transactions_rb t
        LEFT JOIN customer_information c ON t.Customer_No = c.Customer_No
        LEFT JOIN vehicle_information v ON t.VIN = v.VIN
        LEFT JOIN `user` u ON t.User_ID = u.User_ID
        WHERE t.Insurance_No = :insuranceno
    ";

    $stmt = $conn->prepare($query);
    $stmt->execute([
        'insuranceno' => $insuranceno
    ]);

    $dataRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    /* ===========================
    NO DATA HANDLER
    =========================== */
    if (empty($dataRows)) {
        $sheet->setCellValue('A1', 'TOYOTA MAKATI, INC.');
        $sheet->setCellValue('A2', 'STATEMENT OF ACCOUNT');
        $sheet->setCellValue('A3', 'AS OF ' . date("F j, Y"));

        $writer = new Xlsx($spreadsheet);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="TMIA_SOA.xlsx"');
        $writer->save('php://output');
        exit;
    }

    /* ===========================
    EXCEL SETUP
    =========================== */
    $columns = array_keys($dataRows[0]);
    $columnCount = count($columns);
    $excelColCount = $columnCount + 1;

    // Generate column letters
    $colLetters = [];
    for ($i = 1; $i <= $excelColCount; $i++) {
        $colLetters[] = Coordinate::stringFromColumnIndex($i);
    }
    $lastCol = end($colLetters);

    // Titles
    $sheet->mergeCells('A1:' . $lastCol . '1');
    $sheet->mergeCells('A2:' . $lastCol . '2');
    $sheet->mergeCells('A3:' . $lastCol . '3');

    $sheet->setCellValue('A1', 'TOYOTA MAKATI, INC.');
    $sheet->setCellValue('A2', 'STATEMENT OF ACCOUNT');
    $sheet->setCellValue('A3', 'AS OF ' . date("F j, Y"));

    $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->setName('Tahoma');
    $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11)->setName('Tahoma');
    $sheet->getStyle('A3')->getFont()->setBold(true)->setSize(11)->setName('Tahoma');

    // Headers
    $sheet->setCellValue('A5', 'NO');
    for ($i = 0; $i < $columnCount; $i++) {
        $sheet->setCellValue($colLetters[$i + 1] . '5', $columns[$i]);
    }

    // Data
    $rowIndex = 6;
    foreach ($dataRows as $index => $row) {
        $sheet->setCellValue('A' . $rowIndex, $index + 1);
        for ($j = 0; $j < $columnCount; $j++) {
            $sheet->setCellValue($colLetters[$j + 1] . $rowIndex, $row[$columns[$j]]);
        }
        $rowIndex++;
    }

    /* ===========================
    STYLES
    =========================== */
    $headerRange = 'A5:' . $lastCol . '5';
    $dataRange   = 'A5:' . $lastCol . ($rowIndex - 1);

    $sheet->getStyle($headerRange)->applyFromArray([
        'font' => ['bold' => true],
        'alignment' => [
            'horizontal' => Alignment::HORIZONTAL_CENTER,
            'vertical'   => Alignment::VERTICAL_CENTER,
        ],
        'fill' => [
            'fillType' => Fill::FILL_GRADIENT_LINEAR,
            'rotation' => 90,
            'startColor' => ['rgb' => 'A8A8A5'],
            'endColor'   => ['rgb' => 'FFFFFF'],
        ],
        'borders' => [
            'allBorders' => [
                'borderStyle' => Border::BORDER_THICK,
                'color' => ['rgb' => '5E5E5E'],
            ],
        ],
    ]);

    $sheet->getStyle($dataRange)->applyFromArray([
        'borders' => [
            'allBorders' => [
                'borderStyle' => Border::BORDER_THIN,
                'color' => ['rgb' => '5E5E5E'],
            ],
        ],
    ]);

    $sheet->freezePane('A6');

    // Auto size columns
    foreach ($sheet->getColumnIterator() as $column) {
        $sheet->getColumnDimension($column->getColumnIndex())->setAutoSize(true);
    }

    // Output
    $spreadsheet->setActiveSheetIndex(0);
    $filename = 'TMIA_SOA_' . date('Y-m-d_H-i-s') . '.xlsx';

    if (ob_get_length()) {
        ob_end_clean();
    }

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    header('Expires: 0');
    header('Pragma: public');

    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
exit;
