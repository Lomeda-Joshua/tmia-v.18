<?php
  session_start();
	// If the user is not logged in redirect to the error 401 page...
	if (!isset($_SESSION['signin'])) {
		header('Location: 401-error');
		exit;
	}
  
  require_once("../config/dbcontroller.php");
  $db_handle = new DBController();
  require '../plugins/PHPOffice/vendor/autoload.php';

  use PhpOffice\PhpSpreadsheet\Spreadsheet;
  use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

  $createsql = "DROP TEMPORARY TABLE IF EXISTS ro_template;";
  $db_handle->runQuery($createsql);

  //Create temporary table
  $createsql = "CREATE TEMPORARY TABLE ro_template (
                RO_Date date NOT NULL,
                RO_Number varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
                Customer_Name varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
                Customer_Type varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
                CS_Number varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
                Plate_Number varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
                Vehicle_Description varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
                Unit_Status varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
                Job_Type varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
                RO_Amount decimal(20,6) NOT NULL,
                RO_Status varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
                Service_Advisor varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
  $db_handle->runQuery($createsql);
  $query = "SELECT * FROM ro_template";
  $col = $db_handle->FetchFieldQuery($query);
  $row = $db_handle->FetchQuery($query);
  $numcol = $db_handle->numCols($query);
  
  //Create PhpExcel Object
  $spreadsheet = new Spreadsheet();
  // Set document properties
  $spreadsheet->getProperties()
              ->setCreator("Open Repair Order Monitoring System")
              ->setLastModifiedBy("Open Repair Order Monitoring System")
              ->setTitle("Open Repair Order Monitoring System Generated Document")
              ->setSubject("Open Repair Order Monitoring System Generated Document")
              ->setDescription("Template document for Office XLSX, generated from OROM System.")
              ->setKeywords("office 2007 openxml php")
              ->setCategory("Auto generated result file");
  //Get Active Sheet     
  $sheet = $spreadsheet->getActiveSheet();
  // Set Sheet Name
  $sheet->setTitle('RO Template');

  //Make table headers
  $getcol = array();
  for ($x = 65; $x <= 76; $x++) {
      $getcol[$x-65] = chr($x);
  }
  
  $i=0;
  if(!empty($col)){
    foreach ($col as $keycol) {
      //echo $col[$i]->name;
      $sheet->setCellValue($getcol[$i].'1', $col[$i]->name);
      //Set Collumn width
      $sheet->getColumnDimension($getcol[$i])->setAutoSize(true);
      //$sheet->getStyle($getcol[$i].'1')->getFont()->setBold(true)->getColor()->setARGB(\PhpOffice\PhpSpreadsheet\Style\Color::COLOR_WHITE);;

      // Set thin black border outline around column and row
      $styleThinBorderOutline = [
          'borders' => [
              'outline' => [
                  'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                  'color' => ['rgb' => '5E5E5E'],
              ],
              'vertical' => [
                  'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                  'color' => ['rgb' => '5E5E5E'],
              ],
          ],
      ];
      $sheet->getStyle('A1:L1')->applyFromArray($styleThinBorderOutline);

      $i++;
    }
  }

  $styleThickBrownBorderOutline = [
    'font' => [
      'bold' => true,
    ],
    'borders' => [
      'outline' => [
        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THICK,
        'color' => ['rgb' => '5E5E5E'],
      ],
    ],
    'fill' => [
      'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_GRADIENT_LINEAR,
      'rotation' => 90,
      'startColor' => ['rgb' => 'A8A8A5'],
      'endColor' => ['rgb' => 'FFFFFF'],
    ],
  ];

  $sheet->getStyle('A1:L1')->applyFromArray($styleThickBrownBorderOutline);

  $filename = "RO Template.xlsx";

  /*
  header('Cotent-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
  header('Content-Disposition: attachment; filename='.basename($filename));
  header('Cache-Control: max-age=0');
  */

  header('Content-Description: File Transfer');
  header('Content-Type: application/octet-stream');
  header("Content-Disposition: attachment; filename=".$filename);
  header('Content-Transfer-Encoding: binary');
  header('Connection: Keep-Alive');
  header('Expires: 0');
  header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
  header('Pragma: public');
  ob_clean();
  flush();

  $writer = new Xlsx($spreadsheet);
  $writer->save('php://output');
  exit;
?>
