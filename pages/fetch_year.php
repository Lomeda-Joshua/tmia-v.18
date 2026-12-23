<?php
  session_start();
  // If the user is not logged in redirect to the error 401 page...
  if (!isset($_SESSION['signin'])) {
      header('Location: 401-error');
      exit;
  }
  
  echo '<option value="" selected disabled>PLEASE SELECT</option>';

  $startYear = 2000;
  $currentYear = date('Y');

  for ($year = $currentYear; $year >= $startYear; $year--) {
    $selected = ($year == $currentYear) ? ' selected' : '';
    echo '<option value="' . $year . '"' . $selected . '>' . $year . '</option>';
  }
?>