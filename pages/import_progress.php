<?php
    // Ensure sessions are enabled
    ini_set('display_errors', 1);
    error_reporting(E_ALL);

    session_start();

    header('Content-Type: application/json');

    $response = [
        'processing_percent' => null
    ];

    if (isset($_SESSION['import_progress'])) {
        $progress = $_SESSION['import_progress'];

        if (!empty($progress['total']) && $progress['total'] > 0) {
            $percent = round(($progress['processed'] / $progress['total']) * 100);
            $response['processing_percent'] = $percent;
        } else {
            $response['processing_percent'] = 0;
        }

        // Optional: log to debug file
        // file_put_contents('progress_debug.log', date('Y-m-d H:i:s') . " | PROGRESS CHECK: {$progress['processed']} / {$progress['total']} ({$response['processing_percent']}%)\n", FILE_APPEND);
    } else {
        $response['processing_percent'] = 0;
    }

    echo json_encode($response);
?>