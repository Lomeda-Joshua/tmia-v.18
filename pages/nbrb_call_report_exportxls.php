<?php
    session_start();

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
    use PhpOffice\PhpSpreadsheet\Cell\DataType;
    use PhpOffice\PhpSpreadsheet\Shared\Date;
    use PhpOffice\PhpSpreadsheet\Style\Alignment;

    date_default_timezone_set('Asia/Manila');
    ini_set('memory_limit','1024M');
    set_time_limit(0);

    /* ---------------- INPUTS (same keys the JS puts in the URL) ---------------- */
    $category     = $_GET['category']     ?? '';
    $bustype      = strtoupper(trim($_GET['bustype'] ?? ''));
    $transtatus   = $_GET['transtatus']   ?? '';   // received, not used: call log views have no Trans_Status
    $datefrom     = $_GET['datefrom']     ?? '';
    $dateto       = $_GET['dateto']       ?? '';
    $dateCategory = strtoupper(trim($_GET['dateCategory'] ?? ''));

    /* ---------------- DATE CATEGORY -> COLUMN (whitelist) ---------------- */
    $dateColumns = [
        'CALL LOG DATE'     => 'Call_Log_Date',
        'PROMISED PAY DATE' => 'Promised_Pay_Date',
    ];
    $dateLabel  = array_key_exists($dateCategory, $dateColumns) ? $dateCategory : 'CALL LOG DATE';
    $dateColumn = $dateColumns[$dateLabel];

    /* ---------------- DATE FILTER ---------------- */
    $params   = [];
    $hasDates = false;
    $dateInfo = "All dates";

    if ($datefrom !== '' && $dateto !== '') {
        $from = date_create($datefrom);
        $to   = date_create($dateto);

        if ($from && $to) {
            $fromDisplay = $from->format('F d, Y');
            $toDisplay   = $to->format('F d, Y');

            $datefrom = $from->format('Y-m-d');
            $dateto   = (clone $to)->modify('+1 day')->format('Y-m-d');   // exclusive end
            $hasDates = true;

            $dateInfo = ($fromDisplay === $toDisplay)
                ? "Report as of $fromDisplay"
                : "Report from $fromDisplay to $toDisplay";
            $dateInfo .= " (by " . $dateLabel . ")";
        }
    }

    /* ---------------- SQL COLUMNS (what the query selects) ---------------- */
    $columns = "
            Call_LogID,
            Insurance_No,
            Customer_No,
            Customer_Name,
            Contact_No,
            VIN,
            Communication_ID,
            Communication_Type,
            Call_SID,
            Call_Status,
            Reason_ID,
            Reason_Desc,
            Promised_Pay_Date,
            Call_Remarks,
            Call_Log_Date,
            User_ID,
            User_Name
    ";

    /* ---------------- EXCEL HEADER MAP ----------------
       db column => header text shown in the Excel file.
       The ORDER here is the column order in Excel.
       Comment a line out to leave that column out of the file. */
    $headers = [
        'Log_Source'         => 'Source',
        // 'Call_LogID'      => 'Call Log ID',
        'Insurance_No'       => 'Insurance No',
        'Customer_No'        => 'Customer No',
        'Customer_Name'      => 'Customer Name',
        'Contact_No'         => 'Contact No',
        'VIN'                => 'VIN',
        // 'Communication_ID' => 'Communication ID',
        'Communication_Type' => 'Communication',
        // 'Call_SID'        => 'Call SID',
        'Call_Status'        => 'Call Status',
        // 'Reason_ID'       => 'Reason ID',
        'Reason_Desc'        => 'Reason',
        'Promised_Pay_Date'  => 'Promised Pay Date',
        'Call_Remarks'       => 'Call Remarks',
        'Call_Log_Date'      => 'Call Log Date',
        // 'User_ID'         => 'User ID',
        'User_Name'          => 'User',
    ];

    // how each date column is formatted in Excel
    $dateFormats = [
        'Promised_Pay_Date' => 'yyyy-mm-dd',
        'Call_Log_Date'     => 'yyyy-mm-dd hh:mm:ss',
    ];

    /* ---------------- SQL QUERY BUILD ---------------- */
    $branch = function ($src, $view, $suffix) use ($columns, $hasDates, $datefrom, $dateto, $dateColumn, &$params) {
        $sql = "SELECT '{$src}' AS Log_Source, $columns FROM {$view}";

        if ($hasDates) {
            $sql .= " WHERE {$dateColumn} >= :datefrom_{$suffix}
                        AND {$dateColumn} <  :dateto_{$suffix}";
            $params[":datefrom_{$suffix}"] = $datefrom;
            $params[":dateto_{$suffix}"]   = $dateto;
        }
        return $sql;
    };

    $parts = [];
    if ($bustype === 'NEW BUSINESS') {
        $parts[] = $branch('NB', 'vw_call_logs_nb', 'nb');
    } elseif ($bustype === 'RENEWAL BUSINESS') {
        $parts[] = $branch('RB', 'vw_call_logs_rb', 'rb');
    } else {                                   // ALL or anything else: both
        $parts[] = $branch('NB', 'vw_call_logs_nb', 'nb');
        $parts[] = $branch('RB', 'vw_call_logs_rb', 'rb');
    }

    $sql = implode(" UNION ALL ", $parts) . " ORDER BY Call_Log_Date DESC";

    /* ---------------- EXECUTE QUERY ---------------- */
    $stmt = $conn->prepare($sql);
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->execute();

    /* ---------------- CREATE EXCEL ---------------- */
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Call Log Report');

    // last column letter = "No" column + one per header
    $lastCol = Coordinate::stringFromColumnIndex(count($headers) + 1);

    /* TITLE BLOCK */
    $sheet->mergeCells("A1:{$lastCol}1");
    $sheet->setCellValue('A1', 'TMI INSURANCE AGENCY INC.');
    $sheet->mergeCells("A2:{$lastCol}2");
    $sheet->setCellValue('A2', 'Call Log Report');
    $sheet->mergeCells("A3:{$lastCol}3");
    $sheet->setCellValue('A3', $dateInfo);

    $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
    $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(12);
    $sheet->getStyle('A3')->getFont()->setBold(true)->setSize(11);
    $sheet->getStyle('A1:A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

    /* TABLE HEADER (written before the data, so it also appears when there are no rows) */
    $headerRow = 5;
    $sheet->setCellValue('A' . $headerRow, 'No');
    $colIndex = 2;
    foreach ($headers as $dbCol => $label) {
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($colIndex) . $headerRow, $label);
        $colIndex++;
    }
    $sheet->getStyle("A{$headerRow}:{$lastCol}{$headerRow}")->getFont()->setBold(true);

    /* DATA */
    $rowIndex = $headerRow + 1;
    $counter  = 1;

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {

        $sheet->setCellValue('A' . $rowIndex, $counter);
        $colIndex = 2;

        foreach ($headers as $dbCol => $label) {
            $addr = Coordinate::stringFromColumnIndex($colIndex) . $rowIndex;
            $val  = $row[$dbCol] ?? null;

            if (isset($dateFormats[$dbCol]) && !empty($val) && strpos((string)$val, '0000-00-00') !== 0) {
                $sheet->setCellValue($addr, Date::PHPToExcel(strtotime($val)));
                $sheet->getStyle($addr)->getNumberFormat()->setFormatCode($dateFormats[$dbCol]);
            }
            elseif ($val === null || $val === '') {
                // leave the cell empty
            }
            else {
                // explicit string: stops remarks starting with "=" from being read as a formula
                // and keeps leading zeros in contact numbers
                $sheet->setCellValueExplicit($addr, (string)$val, DataType::TYPE_STRING);
            }

            $colIndex++;
        }

        $rowIndex++;
        $counter++;
    }

    /* FREEZE PANES AND AUTO SIZE */
    $sheet->freezePane('A' . ($headerRow + 1));
    foreach ($sheet->getColumnIterator() as $column) {
        $sheet->getColumnDimension($column->getColumnIndex())->setAutoSize(true);
    }

    /* ---------------- OUTPUT ---------------- */
    $filename = "TMIA_Call_Log_Report_" . date('Ymd_His') . ".xlsx";
    if (ob_get_length()) ob_end_clean();

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');

    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
?>