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

  // Get transaction ID from POST data
  $insuranceno = empty($_POST['insuranceno']) ? '' : $_POST['insuranceno'];
  $data = null;

  if (!empty($insuranceno)) {
      try {
          // Use prepared statement to prevent SQL injection
          $query = "SELECT * FROM file_nb_upload WHERE Insurance_No = :insuranceno ORDER BY Date_Time ASC";
          $stmt = $conn->prepare($query);
          $stmt->bindParam(':insuranceno', $insuranceno, PDO::PARAM_STR);
          $stmt->execute();

          // Fetch the result
          $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

          // Check if data was retrieved
          if (!empty($data)) {
              foreach ($data as $index => $row) {
                  $filepath = $uploadpath . '/INV/' . $insuranceno . '/' . $row['Name'];
                  
                  // Check if the file exists locally
                  if (file_exists($filepath)) {
                      $file_contents = @file_get_contents($filepath);
                      if ($file_contents !== false) {
                          // Base64 encode the file contents
                          $data[$index]['File'] = base64_encode($file_contents);
                      } else {
                          $data[$index]['File'] = null; // File read error
                      }
                  } else {
                      // Fallback to database blob data if the file is not in the local directory
                      $data[$index]['File'] = base64_encode($row['File']);
                  }
              }
          }
      } catch (PDOException $e) {
          // If an error occurs, log or display the error
          echo "Error: " . $e->getMessage();
          $data = null; // Return null in case of error
      }
  }

  echo json_encode($data);
?>
