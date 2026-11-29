<?php
  session_start();

  // If the user is not logged in, redirect to the error 401 page
  if (!isset($_SESSION['signin'])) {
      header('Location: 401-error');
      exit;
  }

  require __DIR__ . '/env.php';
  loadEnv(__DIR__ . '/../.env');
  require_once("../config/newdbcontroller.php");
  $db_handle = new DBController();
  $conn = $db_handle->openConnection();

  $uploadpath = getenv('UPLOAD_PATH');

  // Repair Order Details
  $insuranceno = $_SESSION['insuranceno'];

  try {
      // Fetch files from database using PDO
      $query = "SELECT * FROM file_rb_upload WHERE Insurance_No = :insuranceno";
      $stmt = $conn->prepare($query);
      $stmt->bindParam(':insuranceno', $insuranceno, PDO::PARAM_STR);
      $stmt->execute();
      $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
  } catch (PDOException $e) {
      die("Database error: " . $e->getMessage());
  }

  // Prepare ZIP file
  $zip = new ZipArchive();
  $zipFileName = "../downloads/" . $insuranceno . ".zip";

  if ($zip->open($zipFileName, ZIPARCHIVE::CREATE | ZIPARCHIVE::OVERWRITE) !== true) {
      die("Cannot open ZIP file for writing.");
  }

  // Target directory for local files
  $targetDir = $uploadpath . '/INR/' . $insuranceno;

  // Add files to ZIP
  foreach ($data as $f) {
      $zipPath = $insuranceno . '/' . $f['Name'];

      if (is_dir($targetDir)) {
          $filePath = $targetDir . '/' . $f['Name'];
          if (file_exists($filePath)) {
              $fileContents = file_get_contents($filePath);
              $zip->addFromString($zipPath, $fileContents);
          } elseif (!empty($f['File'])) {
              // Fallback to database BLOB
              $zip->addFromString($zipPath, $f['File']);
          }
      } elseif (!empty($f['File'])) {
          // Directory does not exist, use BLOB from database
          $zip->addFromString($zipPath, $f['File']);
      }
  }

  $zip->close();

  // Send ZIP file to browser
  if (file_exists($zipFileName)) {
      header('Content-Description: File Transfer');
      header('Content-Type: application/zip');
      header('Content-Disposition: attachment; filename=' . basename($zipFileName));
      header('Content-Transfer-Encoding: binary');
      header('Expires: 0');
      header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
      header('Pragma: public');
      header('Content-Length: ' . filesize($zipFileName));
      ob_clean();
      flush();
      readfile($zipFileName);
      unlink($zipFileName); // Remove temporary ZIP file
      exit;
  } else {
      die("Error: ZIP file could not be created.");
  }
?>
