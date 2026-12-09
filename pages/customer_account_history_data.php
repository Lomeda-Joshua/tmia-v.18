<?php
session_start();

// If the user is not logged in redirect to the error 401 page...
if (!isset($_SESSION['signin'])) {
    header('Location: 401-error');
    exit;
}

header('Content-Type: application/json');

require_once("../config/newdbcontroller.php");
$db_handle = new DBController();
$conn = $db_handle->openConnection();

// Input
$customer_no = $_POST['custno'] ?? '';

if ($customer_no === '') {
    echo json_encode(['data' => []]);
    exit;
}

// Query
$query = "
    SELECT
        'RB' AS Source,
        Insurance_No,
        Trans_Date,
        Trans_Status,
        Issue_Date,
        Start_Date,
        Policy_Expiration,
        Customer_No,
        Mortgage,
        VIN,
        Insurance_Company,
        Option_Type,
        Gross_Premium
    FROM transactions_rb
    WHERE Customer_No = :custno_rb

    UNION ALL

    SELECT
        'NB' AS Source,
        Insurance_No,
        Trans_Date,
        Trans_Status,
        Issue_Date,
        Start_Date,
        Policy_Expiration,
        Customer_No,
        Mortgage,
        VIN,
        Insurance_Company,
        Option_Type,
        Gross_Premium
    FROM transactions_nb
    WHERE Customer_No = :custno_nb

    ORDER BY Trans_Date DESC
";

$stmt = $conn->prepare($query);
$stmt->bindValue(':custno_rb', $customer_no, PDO::PARAM_STR);
$stmt->bindValue(':custno_nb', $customer_no, PDO::PARAM_STR);
$stmt->execute();

$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Row numbers
foreach ($data as $i => $row) {
    $data[$i]['urutan'] = $i + 1;
}

// Output
echo json_encode(['data' => $data]);
?>