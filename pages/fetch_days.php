<?php
  session_start();
  // If the user is not logged in redirect to the error 401 page...
  if (!isset($_SESSION['signin'])) {
      header('Location: 401-error');
      exit;
  }


  $month = $_POST['month'] ?? date('n');  // Use posted month or current month
  $year = $_POST['year'] ?? date('Y');    // Use posted year or current year
  $selectedDay = $_POST['day'] ?? date('j');  // Use posted day or current day

  $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $month, $year);

echo $selectedDay;

  echo '<option value="" disabled>PLEASE SELECT</option>';

  for ($day = 1; $day <= $daysInMonth; $day++) {
    $selected = ($day == $selectedDay) ? ' selected' : '';
    echo '<option value="' . $day . '"' . $selected . '>' . $day . '</option>';
  }
?>