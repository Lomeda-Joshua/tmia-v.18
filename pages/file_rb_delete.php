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

  $success = false;
  $array1 = [];
  $array2 = [];

  $key = empty($_POST['key']) ? '' : $_POST['key'];

  if (!empty($key)) {
      try {
          // Query to check if the file exists in the database
          $queryp = "SELECT * FROM file_rb_upload WHERE ID = :key";
          $stmt = $conn->prepare($queryp);
          $stmt->bindParam(':key', $key, PDO::PARAM_INT);
          $stmt->execute();
          $datap = $stmt->fetchAll(PDO::FETCH_ASSOC);

          if (!empty($datap)) {
              foreach ($datap as $pkey) {
                  $insuranceno = $pkey['Insurance_No'];
                  $filename = $pkey['Name'];
              }

              // LOCAL DIRECTORY FILE IF EXISTS
              $imageDeletePath = $uploadpath . '/INR/' . $insuranceno . '/' . $filename;
              if (file_exists($imageDeletePath)) {
                  unlink($imageDeletePath);
              }

              // Delete file record from the database
              $query = "DELETE FROM file_rb_upload WHERE ID = :key";
              $stmt = $conn->prepare($query);
              $stmt->bindParam(':key', $key, PDO::PARAM_INT);
              $stmt->execute();

              if ($stmt->rowCount() > 0) {
                  $success = true;
              }
          }

      } catch (PDOException $e) {
          // Handle any errors related to database operations
          $output = ['error' => 'Database error: ' . $e->getMessage()];
          echo json_encode($output);
          exit;
      }
  }

  // Check the success flag and return the result
  if ($success) {
      $output = ['success' => 'File successfully deleted.'];
  } else {
      $output = ['error' => 'No files were processed or file not found.'];
  }

  echo json_encode($output); // Return JSON response
?>
