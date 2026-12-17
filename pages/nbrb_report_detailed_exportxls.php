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
    use PhpOffice\PhpSpreadsheet\Shared\Date;
    use PhpOffice\PhpSpreadsheet\Style\Alignment;

    date_default_timezone_set('Asia/Manila');
    ini_set('memory_limit','1024M');
    set_time_limit(0);

    /* ---------------- INPUTS ---------------- */
    $category   = $_GET['category'] ?? '';
    $bustype    = $_GET['bustype'] ?? '';
    $transtatus = $_GET['transtatus'] ?? '';
    $datefrom   = $_GET['datefrom'] ?? '';
    $dateto     = $_GET['dateto'] ?? '';

    /* ---------------- DATE FILTER ---------------- */
    $params = [];
    if(!empty($datefrom) && !empty($dateto)){
        $datefrom = date('Y-m-d', strtotime($datefrom));
        $dateto   = date('Y-m-d', strtotime($dateto.' +1 day')); // exclusive
    }

    /* ---------------- SQL QUERY BUILD ---------------- */
    $sqlParts = [];

    switch(strtoupper($bustype)){
        case "NEW BUSINESS":
            $filters=[];
            if(!empty($transtatus) && $transtatus!="ALL"){
                $filters[]="Trans_Status=:transtatus";
                $params[':transtatus']=$transtatus;
            }
            if(!empty($datefrom)){
                $filters[]="Trans_Date>=:datefrom AND Trans_Date<:dateto";
                $params[':datefrom']=$datefrom;
                $params[':dateto']=$dateto;
            }
            $filterSql = count($filters) ? "WHERE ".implode(" AND ",$filters) : "";
            $sqlParts[] = "SELECT * FROM vw_transactions_nb $filterSql";
        break;

        case "RENEWAL BUSINESS":
            $filters=[];
            if(!empty($transtatus) && $transtatus!="ALL"){
                $filters[]="Trans_Status=:transtatus";
                $params[':transtatus']=$transtatus;
            }
            if(!empty($datefrom)){
                $filters[]="Trans_Date>=:datefrom AND Trans_Date<:dateto";
                $params[':datefrom']=$datefrom;
                $params[':dateto']=$dateto;
            }
            $filterSql = count($filters) ? "WHERE ".implode(" AND ",$filters) : "";
            $sqlParts[] = "SELECT * FROM vw_transactions_rb $filterSql";
        break;

        case "ALL":
            $filters_nb = [];
            $filters_rb = [];

            if(!empty($transtatus) && $transtatus!="ALL"){
                $filters_nb[] = "Trans_Status=:transtatus_nb";
                $filters_rb[] = "Trans_Status=:transtatus_rb";
                $params[':transtatus_nb']=$transtatus;
                $params[':transtatus_rb']=$transtatus;
            }
            if(!empty($datefrom)){
                $filters_nb[] = "Trans_Date>=:datefrom_nb AND Trans_Date<:dateto_nb";
                $filters_rb[] = "Trans_Date>=:datefrom_rb AND Trans_Date<:dateto_rb";
                $params[':datefrom_nb']=$datefrom;
                $params[':dateto_nb']=$dateto;
                $params[':datefrom_rb']=$datefrom;
                $params[':dateto_rb']=$dateto;
            }

            $filter_nb = count($filters_nb) ? "WHERE ".implode(" AND ",$filters_nb) : "";
            $filter_rb = count($filters_rb) ? "WHERE ".implode(" AND ",$filters_rb) : "";

            $sqlParts[] = "SELECT * FROM vw_transactions_nb $filter_nb";
            $sqlParts[] = "SELECT * FROM vw_transactions_rb $filter_rb";
        break;
    }

    if(empty($sqlParts)){
        $sqlParts[] = "SELECT * FROM vw_transactions_nb";
    }

    $sql = implode(" UNION ALL ", $sqlParts);

    /* ---------------- EXECUTE QUERY ---------------- */
    $stmt = $conn->prepare($sql);
    foreach($params as $k=>$v){
        $stmt->bindValue($k,$v);
    }
    $stmt->execute();

    /* ---------------- CREATE EXCEL ---------------- */
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Detailed Report');

    /* HEADER */
    $sheet->mergeCells('A1:AX1');
    $sheet->setCellValue('A1','TMI INSURANCE AGENCY INC.');
    $sheet->mergeCells('A2:AX2');
    $sheet->setCellValue('A2','Detailed Insurance Transaction Report');
    $sheet->mergeCells('A3:AX3');

    if(!empty($datefrom) && !empty($dateto)){
        // Remove the +1 day added earlier for exclusive filtering
        $dateto_display = date('Y-m-d', strtotime($dateto . ' -1 day')); 

        if($datefrom === $dateto_display){
            $dateInfo = "Report as of " . date('F d, Y', strtotime($datefrom));
        } else {
            $dateInfo = "Report from " . date('F d, Y', strtotime($datefrom)) . " to " . date('F d, Y', strtotime($dateto_display));
        } 
    }

    $sheet->setCellValue('A3', $dateInfo);

    $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
    $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(12);
    $sheet->getStyle('A3')->getFont()->setBold(true)->setSize(11);
    $sheet->getStyle('A1:A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

    /* DATA & TABLE HEADER */
    $rowIndex = 5;
    $headerWritten = false;
    $currencyCols = ['SRP','Gross_Premium','Net_Rem','Commission','Month_Pay'];
    $headerLabels = ['Mortgage' => 'Mortgagee'];        
    $hiddenCols = ['ISE_No', 'ISE_Name', 'User_ID', 'User_Full_Name']; // columns to leave out of the Excel

    while($row = $stmt->fetch(PDO::FETCH_ASSOC)){

        if(!$headerWritten){
            $columns = array_keys($row);
            $headerLabels = ['Mortgage' => 'Mortgagee']; // rename headers here
            $sheet->setCellValue('A'.$rowIndex,'No');
            $colIndex = 1;
            foreach($columns as $col){
                if(in_array($col, $hiddenCols)) continue; 
                $colLetter = Coordinate::stringFromColumnIndex($colIndex+1);
                $sheet->setCellValue($colLetter.$rowIndex, $headerLabels[$col] ?? ucwords(str_replace("_"," ",$col)));
                $colIndex++;
            }
            $sheet->getStyle('A'.$rowIndex.':'.$colLetter.$rowIndex)->getFont()->setBold(true);
            $headerWritten = true;
            $rowIndex++;
        }

        /* FILL ROW DATA */
        $sheet->setCellValue('A'.$rowIndex, $rowIndex-4);
        $colIndex = 1;

        foreach($row as $col => $val){
            if(in_array($col, $hiddenCols)) continue; // skip hidden columns
            $colLetter = Coordinate::stringFromColumnIndex($colIndex+1);

            if($col=="Trans_Date" && !empty($val)){
                $excelDate = Date::PHPToExcel(strtotime($val));
                $sheet->setCellValue($colLetter.$rowIndex, $excelDate);
                $sheet->getStyle($colLetter.$rowIndex)
                    ->getNumberFormat()
                    ->setFormatCode('yyyy-mm-dd hh:mm:ss');
            }
            elseif(in_array($col,$currencyCols) && is_numeric($val)){
                $sheet->setCellValue($colLetter.$rowIndex, (float)$val);
                $sheet->getStyle($colLetter.$rowIndex)
                    ->getNumberFormat()
                    ->setFormatCode('#,##0.00;[Red]-#,##0.00');
                    // ->setFormatCode('"₱"#,##0.00;[Red]-"₱"#,##0.00');

            }
            else{
                $sheet->setCellValue($colLetter.$rowIndex, $val);
            }

            $colIndex++;
        }
        $rowIndex++;
    }

    /* FREEZE PANES AND AUTO SIZE */
    $sheet->freezePane('A6');
    foreach($sheet->getColumnIterator() as $column){
        $sheet->getColumnDimension($column->getColumnIndex())->setAutoSize(true);
    }

    /* ---------------- OUTPUT ---------------- */
    $filename="TMIA_Detailed_Report_".date('Ymd_His').".xlsx";
    if(ob_get_length()) ob_end_clean();

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="'.$filename.'"');
    header('Cache-Control: max-age=0');

    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
?>