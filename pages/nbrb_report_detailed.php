<?php
  session_start();

  // Only allow signed-in users
  if (!isset($_SESSION['signin'])) {
      header('Location: 401-error');
      exit;
  }

  require_once("../config/newdbcontroller.php");
  $db_handle = new DBController();
  $conn = $db_handle->openConnection();

  /* ---------------------- INPUTS ---------------------- */
  $bustype    = $_POST['bustype'] ?? '';
  $transtatus = $_POST['transtatus'] ?? '';
  $datefrom   = $_POST['datefrom'] ?? '';
  $dateto     = $_POST['dateto'] ?? '';

  /* ---------------------- COLUMNS ---------------------- */
  $columns = "
            Insurance_No,
            Trans_Date,
            Trans_Status,
            Customer_No,
            Full_Name,
            Contact_No,
            VIN,
            CS_No,
            Plate_No,
            Model,
            Variant,
            Insurance_Company,
            ISE_Name,
            User_Full_Name
            ";

  /* ---------------------- DATE HANDLING ---------------------- */

  $params = [];
  $dateFilter = '';
  if(!empty($datefrom) && !empty($dateto)){
      $datefrom_parsed = date_create($datefrom);
      $dateto_parsed   = date_create($dateto);

      if($datefrom_parsed && $dateto_parsed){
          $datefrom = $datefrom_parsed->format('Y-m-d');
          $dateto   = $dateto_parsed->modify('+1 day')->format('Y-m-d'); // exclusive
      } else {
          $datefrom = '';
          $dateto = '';
      }
  }

  /* ---------------------- QUERY BUILDING ---------------------- */
  $sqlParts = [];
$allStatuses = empty($transtatus)
    || strtoupper(trim($transtatus)) === 'ALL';

switch (strtoupper($bustype)) {
    case "NEW BUSINESS":
        $filters = [];

        if (!$allStatuses) {
            $filters[] = "Trans_Status = :transtatus";
            $params[':transtatus'] = $transtatus;
        }

        if (!empty($datefrom) && !empty($dateto)) {
            $filters[] = "Trans_Date >= :datefrom AND Trans_Date < :dateto";
            $params[':datefrom'] = $datefrom;
            $params[':dateto'] = $dateto;
        }

        $filterSql = count($filters)
            ? "WHERE " . implode(" AND ", $filters)
            : "";

        $sqlParts[] = "SELECT $columns FROM vw_transactions_nb $filterSql";
        break;

    case "RENEWAL BUSINESS":
    if ($allStatuses) {
        $filters_nb = [];
        $filters_rb = [];

        if (!empty($datefrom) && !empty($dateto)) {
            $filters_nb[] = "Trans_Date >= :datefrom_nb AND Trans_Date < :dateto_nb";
            $filters_rb[] = "Trans_Date >= :datefrom_rb AND Trans_Date < :dateto_rb";

            $params[':datefrom_nb'] = $datefrom;
            $params[':dateto_nb'] = $dateto;
            $params[':datefrom_rb'] = $datefrom;
            $params[':dateto_rb'] = $dateto;
        }

        $filter_nb = count($filters_nb)
            ? "WHERE " . implode(" AND ", $filters_nb)
            : "";

        $filter_rb = count($filters_rb)
            ? "WHERE " . implode(" AND ", $filters_rb)
            : "";

        $sqlParts[] = "SELECT $columns FROM vw_transactions_nb $filter_nb";
        $sqlParts[] = "SELECT $columns FROM vw_transactions_rb $filter_rb";
    } elseif (strtoupper(trim($transtatus)) === 'RENEWED') {
        $filters_nb = ["Trans_Status = :transtatus_nb"];
        $filters_rb = ["Trans_Status = :transtatus_rb"];

        $params[':transtatus_nb'] = 'RENEWED';
        $params[':transtatus_rb'] = 'RENEWED';

        if (!empty($datefrom) && !empty($dateto)) {
            $filters_nb[] = "Trans_Date >= :datefrom_nb AND Trans_Date < :dateto_nb";
            $filters_rb[] = "Trans_Date >= :datefrom_rb AND Trans_Date < :dateto_rb";

            $params[':datefrom_nb'] = $datefrom;
            $params[':dateto_nb'] = $dateto;
            $params[':datefrom_rb'] = $datefrom;
            $params[':dateto_rb'] = $dateto;
        }

        $filter_nb = "WHERE " . implode(" AND ", $filters_nb);
        $filter_rb = "WHERE " . implode(" AND ", $filters_rb);

        $sqlParts[] = "SELECT $columns FROM vw_transactions_nb $filter_nb";
        $sqlParts[] = "SELECT $columns FROM vw_transactions_rb $filter_rb";
    } else {
        $filters = ["Trans_Status = :transtatus"];
        $params[':transtatus'] = $transtatus;

        if (!empty($datefrom) && !empty($dateto)) {
            $filters[] = "Trans_Date >= :datefrom AND Trans_Date < :dateto";
            $params[':datefrom'] = $datefrom;
            $params[':dateto'] = $dateto;
        }

        $filterSql = "WHERE " . implode(" AND ", $filters);
        $sqlParts[] = "SELECT $columns FROM vw_transactions_rb $filterSql";
    }
    break;

    case "ALL":
        $filters_nb = [];
        $filters_rb = [];

        // If transtatus is ALL or blank, leave out the status filter
        // so every status is included in both views.
        if (!$allStatuses) {
            $filters_nb[] = "Trans_Status = :transtatus_nb";
            $filters_rb[] = "Trans_Status = :transtatus_rb";
            $params[':transtatus_nb'] = $transtatus;
            $params[':transtatus_rb'] = $transtatus;
        }

        if (!empty($datefrom) && !empty($dateto)) {
            $filters_nb[] = "Trans_Date >= :datefrom_nb AND Trans_Date < :dateto_nb";
            $filters_rb[] = "Trans_Date >= :datefrom_rb AND Trans_Date < :dateto_rb";

            $params[':datefrom_nb'] = $datefrom;
            $params[':dateto_nb'] = $dateto;
            $params[':datefrom_rb'] = $datefrom;
            $params[':dateto_rb'] = $dateto;
        }

        $filter_nb = count($filters_nb)
            ? "WHERE " . implode(" AND ", $filters_nb)
            : "";

        $filter_rb = count($filters_rb)
            ? "WHERE " . implode(" AND ", $filters_rb)
            : "";

        $sqlParts[] = "SELECT $columns FROM vw_transactions_nb $filter_nb";
        $sqlParts[] = "SELECT $columns FROM vw_transactions_rb $filter_rb";
        break;

    default:
        // Default to new business
        $filters = [];

        if (!$allStatuses) {
            $filters[] = "Trans_Status = :transtatus";
            $params[':transtatus'] = $transtatus;
        }

        if (!empty($datefrom) && !empty($dateto)) {
            $filters[] = "Trans_Date >= :datefrom AND Trans_Date < :dateto";
            $params[':datefrom'] = $datefrom;
            $params[':dateto'] = $dateto;
        }

        $filterSql = count($filters)
            ? "WHERE " . implode(" AND ", $filters)
            : "";

        $sqlParts[] = "SELECT $columns FROM vw_transactions_nb $filterSql";
        break;
}

  // Combine SQL
  $source = implode(" UNION ALL ", $sqlParts);

  /* ---------------------- EXECUTE QUERY ---------------------- */
  try {
      $stmt = $conn->prepare($source);

      foreach($params as $key => $val){
          $stmt->bindValue($key, $val);
      }

      $stmt->execute();
      $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

      // Add row number
      foreach($data as $i => $row){
          $data[$i]['urutan'] = $i + 1;
      }

      // Return JSON
      header('Content-Type: application/json');
      echo json_encode($data, JSON_UNESCAPED_UNICODE);

  } catch (PDOException $e) {
      http_response_code(500);
      echo json_encode([
          'error' => 'Database error',
          'message' => $e->getMessage()
      ]);
  }
?>