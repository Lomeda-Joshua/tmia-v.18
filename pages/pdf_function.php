<?php
// 1. Require Composer's autoloader so PHP knows where mPDF lives
require_once __DIR__ . '/../vendor/autoload.php';

/**
 * Procedural helper function to generate and display a PDF
 */
function make_pdf($htmlContent, $filename = 'document.pdf') {
    // Instantiate the mPDF class
    $mpdf = new \Mpdf\Mpdf();

    // Pass the HTML string into mPDF
    $mpdf->WriteHTML($htmlContent);

    // Output the PDF to the browser ('I' means Inline display)
    $mpdf->Output($filename, 'I');
    exit;
}