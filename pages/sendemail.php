<?php
  session_start();
	// If the user is not logged in redirect to the error 401 page...
	if (!isset($_SESSION['signin'])) {
		header('Location: 401-error');
		exit;
	}
  
  //Import PHPMailer classes into the global namespace
  //These must be at the top of your script, not inside a function
  use PHPMailer\PHPMailer\PHPMailer;
  use PHPMailer\PHPMailer\SMTP;
  use PHPMailer\PHPMailer\Exception;
   
  //Load Composer's autoloader
  require '../plugins/PHPMailer/vendor/autoload.php';

  //Post Data
  $sendto =  $_POST['emailadd'];
  $subject = $_POST['subject'];
  $message = $_POST['message'];
  $date = date('M. d, Y');

  //Get IP of User
  if (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
   $ClientIP = $_SERVER['HTTP_X_FORWARDED_FOR'];
  } else {
   $ClientIP = $_SERVER['REMOTE_ADDR'];
  }

  //Messages body
  $message = $message . "\r\n" .
             "Browser Type : " . $_SERVER["HTTP_USER_AGENT"] . "\r\n" .
             "IP Address : " . $ClientIP . "\r\n" .
             "Date : ". $date;

  //Create an instance; passing `true` enables exceptions
  $mail = new PHPMailer(true);

  try {
      //Server settings
      $mail->SMTPDebug  = SMTP::DEBUG_SERVER;                      // Enable verbose debug output
      $mail->isSMTP();                                             // Set mailer to use SMTP
      $mail->Host       = 'mail.toyotamakati.com.ph';              // Specify main and backup SMTP servers
      $mail->SMTPAuth   = true;                                    // Enable SMTP authentication
      $mail->Username   = 'system.autosend@toyotamakati.com.ph';   // SMTP username
      $mail->Password   = 'Tmi@auto01';                            // SMTP password
      $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;             //Enable implicit TLS encryption
      $mail->Port       = 465;                                     // TCP port to connect to
      
      //Sender
      $mail->setFrom('system.autosend@toyotamakati.com.ph', 'Online TDAP System'); // Send Email FROM);
      
      //Recipients
      $mail->addAddress($sendto);                                                      // Send Email To);
      
      //Content
      $mail->isHTML(false);                                                            // Set email format to HTML
      $mail->Subject = $subject;
      $mail->Body    = $message;
  
      $mail->send();
      echo 'Message has been sent';
  } catch (Exception $e) {
      echo "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
  }
?>
