<?php
  session_start();

  require_once '../plugins/Google2FA/vendor/autoload.php';
  use Sonata\GoogleAuthenticator\GoogleAuthenticator;
  use Sonata\GoogleAuthenticator\GoogleQrUrl;

  $ga = new GoogleAuthenticator();
  $secret = $ga->generateSecret(); // In real apps, save this per user
  $qrCodeUrl = GoogleQrUrl::generate('Toyota Makati, Inc.', $secret, 'MRSCMF System');
  // $qrCodeUrl = GoogleQrUrl::generate('Toyota Bicutan Parañaque', $secret, 'MRSCMF System');

  $data['secret'] = $secret;
  $data['qrCodeUrl'] = $qrCodeUrl;

  echo json_encode($data);
?>
