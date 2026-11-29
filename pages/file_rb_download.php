<?php
  session_start();

  // If the user is not logged in redirect to the error 401 page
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

  // Get the file ID from GET parameter
  $key = empty($_GET['key']) ? '' : $_GET['key'];

  if (!empty($key)) {
      try {
          // Use PDO prepared statement to safely fetch the file
          $query = "SELECT * FROM file_rb_upload WHERE ID = :id";
          $stmt = $conn->prepare($query);
          $stmt->bindParam(':id', $key, PDO::PARAM_INT);
          $stmt->execute();
          $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

          if (!empty($data)) {
              $fileData = $data[0];
              $name = $fileData['Name'];
              $file = $fileData['File']; // Database BLOB
              $insuranceno = $fileData['Insurance_No'];

              // Local file path
              $filepath = $uploadpath . "/INR/{$insuranceno}/{$name}";

              // Set headers for file download
              header("Content-Disposition: attachment; filename={$name}");
              header("Content-Type: application/octet-stream");
              header("Content-Length: " . (file_exists($filepath) ? filesize($filepath) : strlen($file)));
              ob_clean();
              flush();

              // Output file contents
              if (file_exists($filepath)) {
                  readfile($filepath); // Send file from local directory
              } else {
                  echo $file; // Send file from database BLOB
              }
              exit;
          } else {
              // File not found
              http_response_code(404);
              echo "File not found.";
              exit;
          }
      } catch (PDOException $e) {
          http_response_code(500);
          echo "Database error: " . $e->getMessage();
          exit;
      }
  } else {
      http_response_code(400);
      echo "Invalid request.";
      exit;
  }
?>
