<?php
  session_start();
  // If the user is not logged in redirect to the error 401 page...
  if (!isset($_SESSION['signin'])) {
      header('Location: 401-error');
      exit;
  }

  echo '<option value="" selected disabled>PLEASE SELECT</option>';

  $currentMonth = date('n'); // Numeric representation of current month without leading zero (1-12)

  for ($m = 1; $m <= 12; $m++) {
    $value = str_pad($m, 2, '0', STR_PAD_LEFT);
    $monthName = strtoupper(date('F', mktime(0, 0, 0, $m, 1)));

    $selected = ($m == $currentMonth) ? ' selected' : '';
    echo '<option value="' . $value . '"' . $selected . '>' . $monthName . '</option>';
  }
?>