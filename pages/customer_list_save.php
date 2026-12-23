<?php
    session_start();

    if (!isset($_SESSION['signin'])) {
        header('Location: 401-error');
        exit;
    }

    require_once("../config/newdbcontroller.php");
    $db_handle = new DBController();
    $conn = $db_handle->openConnection();

    try {
        $conn->beginTransaction(); // start transaction

        $userid = $_SESSION['userid'];

        // Read POST data safely
        $newdata = $_POST['newdata'] ?? "false";  // "true" or "false"
        $xcustno = $_POST['xcustno'] ?? "";      // old customer number

        $customer = [
            'custno'    => $_POST['custno'] ?? "",
            'group'     => $_POST['group'] ?? "",
            'custname'  => $_POST['custname'] ?? "",
            'custfname' => $_POST['custfname'] ?? "",
            'custmname' => $_POST['custmname'] ?? "",
            'custlname' => $_POST['custlname'] ?? "",
            'custsname' => $_POST['custsname'] ?? "",
            'birthdate' => !empty($_POST['birthdate']) ? $_POST['birthdate'] : null,
            'tin'       => $_POST['tin'] ?? "",
            'contactno' => $_POST['contactno'] ?? "",
            'emailadd'  => $_POST['emailadd'] ?? "",
            'address'   => $_POST['address'] ?? "",
            'region'    => $_POST['region'] ?? "",
            'province'  => $_POST['province'] ?? "",
            'city'      => $_POST['city'] ?? "",
            'brgy'      => $_POST['brgy'] ?? "",
            'zipcode'   => $_POST['zipcode'] ?? "",
            'country'   => $_POST['country'] ?? "",
            'remarks'   => $_POST['remarks'] ?? ""
        ];

        if ($newdata === "true") {
            // INSERT new record
            $insertCustomer = $conn->prepare("
                INSERT INTO customer_information 
                (
                    Customer_No, 
                    `Group`, 
                    Full_Name, 
                    First_Name, 
                    Middle_Name, 
                    Last_Name, 
                    Suffix_Name,
                    Birth_Date, 
                    TIN, 
                    Contact_No, 
                    Email_Address, 
                    Address, 
                    RegCode, 
                    ProvCode, 
                    CMCode, 
                    BrgyCode,
                    Zip_Code, 
                    Country,
                    Remarks,
                    Active_Status
                ) VALUES (
                    :custno, 
                    :group, 
                    :custname, 
                    :custfname, 
                    :custmname, 
                    :custlname, 
                    :custsname,
                    :birthdate, 
                    :tin, 
                    :contactno, 
                    :emailadd, 
                    :address, 
                    :region, 
                    :province, 
                    :city, 
                    :brgy,
                    :zipcode, 
                    :country,
                    :remarks,
                    '1'
                )
            ");
            $insertCustomer->execute($customer);
        } else {
            // UPDATE existing record
            $customer['xcustno'] = $xcustno;

            $updateCustomer = $conn->prepare("
                UPDATE customer_information SET
                    Customer_No = :custno, 
                    `Group` = :group,
                    Full_Name = :custname,
                    First_Name = :custfname,
                    Middle_Name = :custmname,
                    Last_Name = :custlname,
                    Suffix_Name = :custsname,
                    Birth_Date = :birthdate,
                    TIN = :tin,
                    Contact_No = :contactno,
                    Email_Address = :emailadd,
                    Address = :address,
                    RegCode = :region,
                    ProvCode = :province,
                    CMCode = :city,
                    BrgyCode = :brgy,
                    Zip_Code = :zipcode,
                    Country = :country,
                    Remarks = :remarks
                WHERE Customer_No = :xcustno
            ");
            $updateCustomer->execute($customer);
        }

        $customerNo = $customer['custno'];

        $conn->commit(); // Commit transaction

        echo json_encode(['result' => 1, 'Customer_No' => $customerNo]);

    } catch (Exception $e) {
        $conn->rollBack();
        echo json_encode(['result' => 0, 'error' => $e->getMessage()]);
    }
?>
