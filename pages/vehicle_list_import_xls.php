<?php
  ini_set('display_errors', 1);
  error_reporting(E_ALL);
  set_time_limit(0);                    // No execution time limit

  session_start();
  header('Content-Type: application/json');

  if (!isset($_SESSION['signin'])) {
    header('Location: 401-error');
    exit;
  }

  require_once("../config/newdbcontroller.php");
  $db_handle = new DBController();
  $conn = $db_handle->openConnection();

  require '../plugins/PHPOffice/vendor/autoload.php';
  use PhpOffice\PhpSpreadsheet\IOFactory;
  use PhpOffice\PhpSpreadsheet\Shared\Date;

  date_default_timezone_set('Asia/Manila');

  $allowedFileTypes = [
    'text/xls',
    'text/xlsx',
    'application/vnd.ms-excel',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
  ];

  $allowedExtensions = ['xls', 'xlsx'];

  $data = [];
  $good = $duplicate = $failed = 0;

  // Reset progress tracking
  $_SESSION['import_progress'] = ['total' => 0, 'processed' => 0];
  session_write_close();

  // Progress update helper
  function updateProgress(int $processed, int $total = null) {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    if (!isset($_SESSION['import_progress'])) {
        $_SESSION['import_progress'] = ['processed' => 0, 'total' => 0];
    }
    $_SESSION['import_progress']['processed'] = $processed;
    if ($total !== null) {
        $_SESSION['import_progress']['total'] = $total;
    }
    session_write_close();
  }

  // Helper: Parse Excel date formats
  function parseExcelDate($value) {
    if (is_numeric($value)) {
      return Date::excelToDateTimeObject($value)->format('Y-m-d');
    } elseif (!empty($value)) {
      return date('Y-m-d', strtotime($value));
    }
    return null;
  }

  // Helper: Status label HTML
  function label($color, $text) {
    return '<center><span class="label" style="background-color:' . $color . ';" data-toggle="tooltip" title="' . htmlspecialchars($text) . '">' . strtoupper($text) . '</span></center>';
  }

  // Row builder
  function buildRow($index, $status, $labelHtml, $rowData) {
      return array_merge(['urutan' => $index + 1], $rowData, [
          'Import_Status' => $labelHtml,
          'Status' => $status
      ]);
  }

  // Validate file upload
  if (isset($_FILES["file"])) {
    $fileType = $_FILES["file"]["type"];
    $fileExtension = strtolower(pathinfo($_FILES["file"]["name"], PATHINFO_EXTENSION));

    if (in_array($fileType, $allowedFileTypes) && in_array($fileExtension, $allowedExtensions)) {
      $importFile = $_FILES['file']['tmp_name'];

      try {
        $reader = IOFactory::createReaderForFile($importFile);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($importFile);
      } catch (\PhpOffice\PhpSpreadsheet\Reader\Exception $e) {
        echo json_encode(['error' => 'Excel read error: ' . $e->getMessage()]);
        exit;
      }

      $sheet = $spreadsheet->getActiveSheet();
      $rows = $sheet->toArray(null, true, false, false); 

      // Skip header, iterate data rows
      $bodyRows = array_slice($rows, 1);
      $totalRows = count($bodyRows);
      updateProgress(0, $totalRows);

      if($totalRows > 60000) {
          $skiprowno = 100;
      } else if($totalRows > 40000 && $totalRows <= 60000) {
          $skiprowno = 50;
      } else if($totalRows > 20000 && $totalRows <= 40000) {
          $skiprowno = 20;
      } else if($totalRows > 10000 && $totalRows <= 20000) {
          $skiprowno = 10;
      } else if($totalRows > 5000 && $totalRows <= 10000) {
        $skiprowno = 5;
      } else if($totalRows > 1000 && $totalRows <= 5000) {
        $skiprowno = 2;
      } else if($totalRows <= 1000) {
        $skiprowno = 1;
      }

      foreach ($bodyRows as $index => $row) {
        $row = array_map(function ($val) {
          return $val !== null ? trim($val) : '';
        }, $row);

        if (empty(array_filter($row))) {
          // Skip empty rows but update progress if needed
          if (($index + 1) % $skiprowno === 0 || ($index + 1) === $totalRows) {
              updateProgress($index + 1);
          }
          continue;
        }

        // Prepare data
        $rowData = [
          'Order_No' => strtoupper($row[0] ?? ''),
          'Doc_Date' => parseExcelDate($row[1] ?? ''),
          'Job_Type' => strtoupper($row[2] ?? ''),
          'Job_Description' => strtoupper($row[3] ?? ''),
          'Order_Type' => strtoupper($row[4] ?? ''),
          'SA_No' => strtoupper($row[5] ?? ''),
          'SA_Name' => strtoupper($row[6] ?? ''),
          'KM_Reading' => isset($row[7]) ? (int)str_replace(",", "", $row[7]) : 0,
          'Vehicle_Model' => strtoupper($row[8] ?? ''),
          'VIN' => strtoupper($row[9] ?? ''),
          'CS_No' => strtoupper($row[10] ?? ''),
          'Plate_No' => strtoupper($row[11] ?? ''),
          'Vehicle_Model_Descr' => strtoupper($row[12] ?? ''),
          'Cust_No' => strtoupper($row[13] ?? ''),
          'Cust_FirstName' => strtoupper($row[14] ?? ''),
          'Cust_MiddleName' => strtoupper($row[15] ?? ''),
          'Cust_LastName' => strtoupper($row[16] ?? ''),
          'Cust_SuffixName' => strtoupper($row[17] ?? ''),
        ];

        // Check if Order_Type exists
        $checkOrderTypeStmt = $conn->prepare("SELECT 1 FROM order_type WHERE Order_Type_Descr = :ordertype LIMIT 1");
        $checkOrderTypeStmt->bindValue(':ordertype', $rowData['Order_Type']);
        $checkOrderTypeStmt->execute();

        if ($checkOrderTypeStmt->rowCount() === 0) {
            $failed++;
            $data[] = buildRow($index, 'FAILED', label('red', 'FAILED'), $rowData);
            updateProgress($index + 1);
            continue;
        }

        try {

          // Check for existing Order_No
          $checkQuery = "SELECT Order_No FROM vehicle_list WHERE Order_No = :orderno";
          $checkStmt = $conn->prepare($checkQuery);
          $checkStmt->bindValue(':orderno', $rowData['Order_No']);
          $checkStmt->execute();

          if ($checkStmt->rowCount() > 0) {
            $duplicate++;
            $data[] = buildRow($index, 'DUPLICATE', label('orange', 'DUPLICATE'), $rowData);
          } else {
            // Insert into vehicle_list
            $insertQuery = "INSERT INTO vehicle_list (
                              Order_No, Doc_Date, Job_Type, Job_Description, Order_Type, SA_No,
                              SA_Name, KM_Reading, Vehicle_Model, VIN, CS_No, Plate_No, 
                              Vehicle_Model_Descr, Customer_No, Customer_FirstName, Customer_MiddleName,
                              Customer_LastName, Customer_SuffixName
                            ) VALUES (
                              :Order_No, :Doc_Date, :Job_Type, :Job_Description, :Order_Type, :SA_No,
                              :SA_Name, :KM_Reading, :Vehicle_Model, :VIN, :CS_No, :Plate_No, 
                              :Vehicle_Model_Descr, :Cust_No, :Cust_FirstName, :Cust_MiddleName, 
                              :Cust_LastName, :Cust_SuffixName
                            )";

            $insertStmt = $conn->prepare($insertQuery);
            $insertStmt->execute($rowData);
            $good++;
            $data[] = buildRow($index, 'GOOD', label('green', 'GOOD'), $rowData);
          }
        } catch (Exception $e) {
          error_log("DB Error: " . $e->getMessage());
          $failed++;
          $data[] = buildRow($index, 'FAILED', label('red', 'FAILED'), $rowData);
        }

        if (($index + 1) % $skiprowno === 0 || ($index + 1) === $totalRows) {
          updateProgress($index + 1);
        }

        // Update vehicle_releases
        $updateQuery = "UPDATE vehicle_releases SET
                          Plate_No = :plateno,
                          Active_Status = 1,
                          Inactive_date = null
                        WHERE VIN = :vin";

        $stmt1 = $conn->prepare($updateQuery);

        // Bind values
        $stmt1->bindValue(':plateno', $rowData['Plate_No']);
        $stmt1->bindValue(':vin', $rowData['VIN']);
        $stmt1->execute();
      }

      // Final output
      echo json_encode([
          'data' => $data,
          'counts' => [
              'good' => $good,
              'duplicate' => $duplicate,
              'failed' => $failed,
              'total' => $totalRows
          ]
      ]);
      exit;
    } else {
      // Invalid file type
      echo json_encode(['error' => 'Invalid file type or extension. Only .xls/.xlsx files are allowed.']);
      exit;
    }
  } else {
    // No file uploaded
    echo json_encode(['error' => 'No file uploaded.']);
    exit;
  }
?>