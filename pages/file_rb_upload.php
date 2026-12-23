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

  $insuranceno = empty($_POST['insuranceno']) ? '' : $_POST['insuranceno'];

  // Check if files are uploaded
  if (empty($_FILES['file'])) {
      echo json_encode(['error' => 'No files found for upload.']);
      return; // terminate
  }

  // Initialize variables for success, and arrays to store preview data
  $success = false;
  $array1 = [];
  $array2 = [];

  // Loop through the files
  for ($i = 0; $i < count($_FILES['file']['name']); $i++) {

      $filecontent = addslashes(file_get_contents($_FILES['file']['tmp_name'][$i])); // get file content
      $filename = $_FILES['file']['name'][$i]; // get file name
      $file_size = $_FILES['file']['size'][$i]; // get file size
      $new_size = (($file_size / 1024) + 1);  // new file size in KB
      $file_type = $_FILES['file']['type'][$i]; // get file type
      $file_ext[$i] = strtolower(pathinfo($filename, PATHINFO_EXTENSION)); // get file extension

      // Move the file to the target directory
      $file_loc = $_FILES['file']['tmp_name'][$i];
      $target = $uploadpath . '/INR/' . $insuranceno;
      if (!is_dir($target)) {
          mkdir($target, 0777, true);  // Create directory if not exists
      }
      $target .= '/' . $filename;
      move_uploaded_file($file_loc, $target);

      try {
          // Use prepared statement to insert file data into the database (no blob storage in this case)
          $query = "INSERT INTO file_rb_upload (Name, Type, Size, Date_Time, Insurance_No) VALUES (:filename, :file_type, :new_size, NOW(), :insuranceno)";
          $stmt = $conn->prepare($query);
          $stmt->bindParam(':filename', $filename, PDO::PARAM_STR);
          $stmt->bindParam(':file_type', $file_type, PDO::PARAM_STR);
          $stmt->bindParam(':new_size', $new_size, PDO::PARAM_INT);
          $stmt->bindParam(':insuranceno', $insuranceno, PDO::PARAM_STR);
          $stmt->execute();
          
          // Fetch the last inserted file's ID
          $file_id = $conn->lastInsertId();

          // Prepare preview data
          $file_data = [
              'caption' => $filename,
              'filename' => $filename,
              'size' => ($new_size * 1024), // convert to bytes
              'key' => $file_id
          ];

          switch ($file_ext[$i]) {
              case "jpg":
              case "jpeg":
              case "png":
              case "webp":
                  // Image file
                  array_push($array2, $file_data);
                  array_push($array1, 'data:image/' . $file_ext[$i] . ';base64,' . base64_encode(file_get_contents($target)));
                  break;
              case "pdf":
                  // PDF file
                  $file_data['type'] = 'pdf';
                  array_push($array2, $file_data);
                  break;
              case "doc":
              case "docx":
              case "xls":
              case "xlsx":
              case "ppt":
              case "pptx":
                  // Document/Spreadsheet/Presentation file
                  $file_data['type'] = 'object';
                  array_push($array2, $file_data);
                  break;
              default:
                  // Unknown file type
                  array_push($array2, $file_data);
                  break;
          }

          $success = true; // Set success flag if file insertion is successful
      } catch (PDOException $e) {
          // Handle any database errors
          echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
          exit;
      }
  }

  // Check the success flag and return the result
  if ($success) {
      $output = [
          'initialPreview' => $array1,
          'initialPreviewConfig' => $array2,
          'initialPreviewAsData' => true
      ];
  } else {
      $output = ['error' => 'No files were processed.'];
  }

  echo json_encode($output); // Return the JSON data for the front-end to process
?>