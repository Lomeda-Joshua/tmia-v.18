<?php
  session_start();
	// If the user is not logged in redirect to the error 401 page...
	if (!isset($_SESSION['signin'])) {
		header('Location: 401-error');
		exit;
	}
  
  use PHPMailer\PHPMailer\PHPMailer;
  use PHPMailer\PHPMailer\SMTP;
  use PHPMailer\PHPMailer\Exception;
  
  //Load Composer's autoloader
  require '../plugins/PHPMailer/vendor/autoload.php';

  $mail = new PHPMailer(true);                              // Passing `true` enables exceptions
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
  
      //Recipients
      $mail->setFrom('system.autosend@toyotamakati.com.ph', 'DOCTRACK System');
      $mail->addAddress('jsmarquez@toyotamakati.com.ph', 'Juan Marquez');     // Add a recipient
      //$mail->addAddress('ellen@example.com');                               // Name is optional
      //$mail->addReplyTo('info@example.com', 'Information');
      //$mail->addCC('cc@example.com');
      //$mail->addBCC('bcc@example.com');
  
      //Attachments
      //$mail->addAttachment('/var/tmp/file.tar.gz');         // Add attachments
      //$mail->addAttachment('/tmp/image.jpg', 'new.jpg');    // Optional name
  
      //Content
      $mail->isHTML(true);                                  // Set email format to HTML
      $mail->Subject = 'Here is the subject';
      $mail->Body    = 'This is the HTML message body <b>in bold!</b>';
      $mail->AltBody = 'This is the body in plain text for non-HTML mail clients';
  
      $mail->send();
      echo 'Message has been sent';
  } catch (Exception $e) {
      echo "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
  }
?>
