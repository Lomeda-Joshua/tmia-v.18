<?php
  session_start();
	// If the user is not logged in redirect to the error 401 page...
	if (!isset($_SESSION['signin'])) {
		header('Location: 401-error');
		exit;
	}
  
  require_once("../config/dbcontroller.php");
  $db_handle = new DBController();
  
  // Include the main TCPDF library (search for installation path).
  require_once('../plugins/tcpdf/examples/tcpdf_include.php');
  require_once('../plugins/phpqrcode/qrlib.php');

  //====================== TABLE AUTHORIZATON ==================
  $transid = $_SESSION['transid'];
  $query ="SELECT * FROM vw_customer_list WHERE Trans_ID = '$transid';";
	$result = $db_handle->FetchQuery($query);
	if(!empty($result)){
		foreach ($result as $key) {
      $dpdateentry = !empty($key['Date_Entry']) ? strtoupper(date_format(new DateTime($key['Date_Entry']), 'd-M-Y')) : '';
      $cbodealer = !empty($key['Dealer_Name']) ? $key['Dealer_Name'] : '';
      $txtlname = !empty($key['Last_Name']) ? $key['Last_Name'] : '';
      $txtfname = !empty($key['First_Name']) ? $key['First_Name'] : '';
      $txtmname = !empty($key['Middle_Name']) ? $key['Middle_Name'] : '';
      $txtsname = !empty($key['Suffix_Name']) ? $key['Suffix_Name'] : '';
      $txtposition = !empty($key['Position']) ? $key['Position'] : '';
      $dpdatehire = !empty($key['Date_Hired']) ? strtoupper(date_format(new DateTime($key['Date_Hired']), 'd-M-Y')) : '';
      $dpdateseparate = !empty($key['Date_Separation']) ? strtoupper(date_format(new DateTime($key['Date_Separation']), 'd-M-Y')) : '';
      $cboreason = !empty($key['Reason_Desc']) ? $key['Reason_Desc'] : '';
      $txtremarks = !empty($key['Remarks']) ? $key['Remarks'] : '';
    }
  }

  $avatarpreview = '';
  $querya = "SELECT * FROM photo WHERE Trans_ID = '$transid';";
  $avatar = $db_handle->FetchQuery($querya);
  if(!empty($avatar)){
    foreach ($avatar as $keya) {
      //$avatarpreview = '<img src="data:'.$keya['Photo_Type'].';base64,'.base64_encode($keya['Photo_File']).'" height="auto" width="120" align="middle"/>Photo';
      $avatarpreview = '<img src="D:/SystemUploadDocs/TDAPS/'.$keya['Photo_Name'].'" height="auto" width="120" align="middle"/>Photo';
    }
  }


  $data = "www.toyota.com.ph";
  $dealername = "TMI INSURANCE AGENCY SYSTEM";

  // Extend the TCPDF class to create custom Header and Footer
  class MYPDF extends TCPDF {
        //Page header
        public function Header() {
          $data = $GLOBALS['data'];
          $dealername = $GLOBALS['dealername'];
          $imgname = "../assets/images/qr.png";
          $logo = "../assets/images/toyota.png";
          QRcode::png($data,$imgname,QR_ECLEVEL_H,24,0);
        
          // === Adding image to qrcode
          $QR = @imagecreatefrompng($imgname);
          if($logo !== FALSE){
              $logopng = @imagecreatefrompng($logo);
              $QR_width = imagesx($QR);
              $QR_height = imagesy($QR);
              $logo_width = imagesx($logopng);
              $logo_height = imagesy($logopng);
            
              list($newwidth, $newheight) = getimagesize($logo);
              $out = imagecreatetruecolor($QR_width, $QR_width);
              imagecopyresampled($out, $QR, 0, 0, 0, 0, $QR_width, $QR_height, $QR_width, $QR_height);
              imagecopyresampled($out, $logopng, $QR_width/4, $QR_height/4, 0, 0, $QR_width/2, $QR_height/2, $newwidth, $newheight);
            
          }
          imagepng($out,$imgname);
          imagedestroy($out);
        
          // === Change image color
          $im = @imagecreatefrompng($imgname);
          $r = 44;$g = 62;$b = 80;
          for($x=0;$x<imagesx($im);++$x){
              for($y=0;$y<imagesy($im);++$y){
                  $index     = imagecolorat($im, $x, $y);
                  $c       = imagecolorsforindex($im, $index);
                  if(($c['red'] < 100) && ($c['green'] < 100) && ($c['blue'] < 100)) { // dark colors
                      // here we use the new color, but the original alpha channel
                      $colorB = imagecolorallocatealpha($im, 30, 30, 30, $c['alpha']);
                      imagesetpixel($im, $x, $y, $colorB);
                  }
              }
          }
          imagepng($im,$imgname);
          imagedestroy($im);
        
          // The '@' character is used to indicate that follows an image data stream and not an image file name
          $this->Image($imgname, 260, 5, 20, '', '', '', '', false, 300);

          // Logo
          $image_file = '../images/logo.png';
          $this->Image($image_file, 15, 5, 25, '', '', '', 'T', false, 300, '', false, false, 0, false, false, false);
          // Set font
          $this->SetFont('helvetica', 'B', 12);

          $datenow = strtoupper(date_format(new DateTime(), 'F d, Y'));

          // Title
          $tbl = '&nbsp;&nbsp;
          <table>
            <tr>
                <td>'.$dealername.'</td>
            </tr>
            <tr>
                <td>DETAILS INFORMATION PER RECORD</td>
            </tr>
            <tr style="font-size:9.5; font-weight:bold;">
                <td>AS OF '.$datenow.'</td>
            </tr>
          </table>';

          $this->writeHTML($tbl, true, false, false, false, '');
          $this->Ln(1);
          $this->writeHTML("<hr>", true, false, false, false, '');
        }

      // Page footer
      public function Footer() {
          // Position at 15 mm from bottom
          $this->SetY(-15);
          // Set font
          $this->SetFont('helvetica', 'I', 8);
          // Page number
          $this->Cell(0, 10, 'Page '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
      }
  }

  // create new PDF document
  $pdf = new MYPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

  // set document information
  $pdf->SetCreator(PDF_CREATOR);
  $pdf->SetAuthor('BPM System');
  $pdf->SetTitle('Personnel Information');
  $pdf->SetSubject('PDF Output');
  $pdf->SetKeywords('TCPDF, PDF');

  // set default header data
  $pdf->SetHeaderData(PDF_HEADER_LOGO, PDF_HEADER_LOGO_WIDTH, PDF_HEADER_TITLE, PDF_HEADER_STRING);

  // set header and footer fonts
  $pdf->setHeaderFont(Array(PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN));
  $pdf->setFooterFont(Array(PDF_FONT_NAME_DATA, '', PDF_FONT_SIZE_DATA));

  // set default monospaced font
  $pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);

  // set margins
  $pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
  $pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
  $pdf->SetFooterMargin(PDF_MARGIN_FOOTER);

  // set auto page breaks
  $pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);

  // set image scale factor
  $pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);

  // set some language-dependent strings (optional)
  if (@file_exists(dirname(__FILE__).'/lang/eng.php')) {
      require_once(dirname(__FILE__).'/lang/eng.php');
      $pdf->setLanguageArray($l);
  }

  // ---------------------------------------------------------

  // set font
  $pdf->SetFont('courier', 'B', 12);

  // add a page
  $pdf->AddPage('L', 'A4');
  $pdf->Ln(2);
  $pdf->Write(0, 'Transaction ID: '.$transid, '', 0, 'R', true, 0, false, false, 0);

  $pdf->Image($avatarpreview, 260, 5, 20, '', '', '', '', false, 300);
  
  // Table with rowspans and THEAD
  $tbl = '<table border="0" cellpadding="4" cellspacing="0">
    <thead>
      <tr style="background-color:#AAAAAA;color:#000;font-size:12;font-weight:bold;">
        <td align="center"><b>Personnel Information</b></td>
      </tr>
    </thead>
    <tbody>
      <tr style="font-size:11;font-weight:bold;">
        <td width="100">Entry Date:</td>
        <td width="280" style="font-size:10;font-weight:normal;">'.$dpdateentry.'</td>
        <td width="108">Dealer Name:</td>
        <td width="320" style="font-size:10;font-weight:normal;">'.$cbodealer.'</td>
        <td colspan="2" rowspan="5" style="text-align: center;">'.$avatarpreview.'</td>
      </tr>
      <tr style="font-size:11;font-weight:bold;">
        <td width="92">Last Name:</td>
        <td width="288" style="font-size:10;font-weight:normal;">'.$txtlname.'</td>
        <td width="100">First Name:</td>
        <td width="328" style="font-size:10;font-weight:normal;">'.$txtfname.'</td>
        <td style="text-align: center;"></td>
      </tr>
      <tr style="font-size:11;font-weight:bold;">
        <td width="108">Middle Name:</td>
        <td width="272" style="font-size:10;font-weight:normal;">'.$txtmname.'</td>
        <td width="108">Suffix Name:</td>
        <td width="320" style="font-size:10;font-weight:normal;">'.$txtsname.'</td>
      </tr>
      <tr style="font-size:11;font-weight:bold;">
        <td width="83">Position:</td>
        <td width="297" style="font-size:10;font-weight:normal;">'.$txtposition.'</td>
        <td width="100">Date Hired:</td>
        <td width="328" style="font-size:10;font-weight:normal;">'.$dpdatehire.'</td>
      </tr>
      <tr style="font-size:11;font-weight:bold;">
        <td width="165">Date Of Separation:</td>
        <td width="215" style="font-size:10;font-weight:normal;">'.$dpdateseparate.'</td>
        <td width="165">Reason For Leaving:</td>
        <td width="263" style="font-size:10;font-weight:normal;">'.$cboreason.'</td>
      </tr>
      <tr style="font-size:11;font-weight:bold;">
        <td width="75">Remarks:</td>
        <td width="871" colspan="4" style="font-size:10;font-weight:normal;">'.$txtremarks.'</td>
      </tr>
    </tbody>
  </table>';

  $pdf->writeHTML($tbl, true, false, false, false, '');
  // ---------------------------------------------------------
  
  // set font
  $pdf->SetFont('courier', 'N', 9);

  $pdf->Write(0, 'Printed Date: '.date_format(new DateTime(), 'F d, Y'), '', 0, 'L', true, 0, false, false, 0);
  // ---------------------------------------------------------

  //Close and output PDF document\
  ob_end_clean();
  $pdf->Output('preview.pdf', 'I');

  //============================================================+
  // END OF FILE
  //============================================================+

?>