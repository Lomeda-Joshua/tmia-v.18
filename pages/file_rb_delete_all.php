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

  // Get Insurance Number from POST
  $insuranceno = empty($_POST['insuranceno']) ? '' : $_POST['insuranceno'];

  $result = ['result' => 0];

  if (!empty($insuranceno)) {
      try {
          // Delete records from the database using prepared statement
          $query = "DELETE FROM file_rb_upload WHERE Insurance_No = :insuranceno";
          $stmt = $conn->prepare($query);
          $stmt->bindParam(':insuranceno', $insuranceno, PDO::PARAM_STR);
          $stmt->execute();

          // Delete local directory recursively
          $dirPath = $uploadpath . '/INR/' . $insuranceno;
          rrmdir($dirPath);

          // If database rows were affected, set success
          if ($stmt->rowCount() > 0) {
              $result['result'] = 1;
          }

      } catch (PDOException $e) {
          $result['error'] = 'Database error: ' . $e->getMessage();
      }
  }

  // Return JSON response
  echo json_encode($result);


  // Recursive directory removal function
  function rrmdir($dir) {
      if (is_dir($dir)) {
          $objects = scandir($dir);
          foreach ($objects as $object) {
              if ($object != "." && $object != "..") {
                  $path = $dir . "/" . $object;
                  if (is_dir($path)) {
                      rrmdir($path);
                  } else {
                      @unlink($path);
                  }
              }
          }
          @rmdir($dir);
      }
  }
?>
