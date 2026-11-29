<?php
    session_start();

    if (!isset($_SESSION['signin'])) {
        header('Location: 401-error');
        exit;
    }

    require '../plugins/PHPOffice/vendor/autoload.php';

    use PhpOffice\PhpSpreadsheet\IOFactory;
    use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
    use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;

    date_default_timezone_set('Asia/Manila');

    // Default response
    $result = ['result' => -2]; // Unknown error

    // Allowed MIME types
    $allowedFileTypes = [
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'text/xls',
        'text/xlsx'
    ];

    // Validate uploaded file
    if (!isset($_FILES["file"]) || $_FILES["file"]["error"] !== UPLOAD_ERR_OK) {
        $result['result'] = -1; // No file or upload error
        echo json_encode($result);
        exit;
    }

    $fileType = $_FILES["file"]["type"];
    $importFile = $_FILES['file']['tmp_name'];

    if (!in_array($fileType, $allowedFileTypes)) {
        $result['result'] = -4; // Invalid file type
        echo json_encode($result);
        exit;
    }

    // Custom read filter: only load first 2 rows
    class FirstTwoRowsFilter implements IReadFilter {
        public function readCell($column, $row, $worksheetName = ''): bool {
            return $row <= 2;
        }
    }

    try {
        $reader = IOFactory::createReaderForFile($importFile);
        $reader->setReadDataOnly(true);
        $reader->setReadFilter(new FirstTwoRowsFilter());

        $spreadsheet = $reader->load($importFile);
        $sheet = $spreadsheet->getActiveSheet();

        // Validate column count
        $highestColumnIndex = Coordinate::columnIndexFromString($sheet->getHighestColumn());
        if ($highestColumnIndex !== 38) {
            $result['result'] = 0; // Column count mismatch
            echo json_encode($result);
            exit;
        }

        // Check if at least one data row exists (row 2)
        $hasData = false;
        for ($col = 1; $col <= 38; $col++) {
            $value = $sheet->getCellByColumnAndRow($col, 2)->getValue();
            if (!empty($value)) {
                $hasData = true;
                break;
            }
        }

        $result['result'] = $hasData ? 1 : 2; // 1 = valid, 2 = no data rows

    } catch (Exception $e) {
        $result['result'] = -3; // Excel read error
        $result['error'] = 'Excel read error: ' . $e->getMessage();
    }

    echo json_encode($result);
    exit;
?>
