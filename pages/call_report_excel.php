<?php
require 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

// [header text, column width]
$columns = [
    ["Expiry Date*\n(MM/DD/YYYY)",                 14],
    ["Plate Number*",                              14],
    ["BANK",                                       12],
    ["YEAR",                                        8],
    ["VARIANT",                                    35],
    ["Notification Date\n(90 Days before Expiry)", 22],
    ["1st Follow Up Date\n(5 Days after Notification)", 24],
    ["1st Follow up Remarks*",                     18],
    ["2nd Follow up Date*\n(MM/DD/YYYY)",          18],
    ["Follow up Remarks*",                         32],
    ["3rd Follow up Date\n(if necessary)",         18],
    ["Follow up Remarks",                          32],
    ["Medium used by client to renew",             20],
    ["Result",                                     12],
    ["Month",                                      10],
    ["Date",                                        8],
    ["Year",                                        8],
    ["Reason for Lost Customers",                  20],
    ["Remarks (If Others)",                        22],
];

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Renewals');

foreach ($columns as $i => [$label, $width]) {
    $col = Coordinate::stringFromColumnIndex($i + 1);
    $sheet->setCellValue($col . '1', $label);
    $sheet->getColumnDimension($col)->setWidth($width);
}

$lastCol = Coordinate::stringFromColumnIndex(count($columns));
$range   = "A1:{$lastCol}1";

$sheet->getStyle($range)->applyFromArray([
    'font' => ['bold' => true, 'size' => 10],
    'fill' => [
        'fillType'   => Fill::FILL_SOLID,
        'startColor' => ['rgb' => 'FFD966'],   // yellow header
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER,
        'vertical'   => Alignment::VERTICAL_CENTER,
        'wrapText'   => true,
    ],
    'borders' => [
        'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']],
    ],
]);

$sheet->getRowDimension(1)->setRowHeight(42);
$sheet->freezePane('A2');                      // keep header visible when scrolling

// Optional: borders on 100 blank data rows
$sheet->getStyle("A2:{$lastCol}101")->getBorders()->getAllBorders()
      ->setBorderStyle(Border::BORDER_THIN);

// Send as download
$filename = 'Renewal_Followup_' . date('Ymd') . '.xlsx';
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');

(new Xlsx($spreadsheet))->save('php://output');
exit;