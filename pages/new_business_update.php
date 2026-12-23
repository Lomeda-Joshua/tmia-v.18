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
        $modifyinfo = $_POST['modifyinfo'] ?? "";
        $insuranceno = $_SESSION['insuranceno'];

        $customer = [];
        $vehicle = [];
        $insurancecalc = [];
        $insurer = [];

        if ($modifyinfo == 'CUSTOMER INFO') {
            // ----------------------------
            // 1) CUSTOMER INFO
            // ----------------------------
            $customer = [
                'xcustno'    => $_POST['xcustno'] ?? "",
                'custno'    => $_POST['custno'] ?? "",
                'group'     => $_POST['group'] ?? "",
                'custname'  => $_POST['custname'] ?? "",
                'custfname' => $_POST['custfname'] ?? "",
                'custmname' => $_POST['custmname'] ?? "",
                'custlname' => $_POST['custlname'] ?? "",
                'custsname' => $_POST['custsname'] ?? "",
                'birthdate' => $_POST['birthdate'] ?? null,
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
            ];
        } else if ($modifyinfo == 'VEHICLE INFO') {
            // ----------------------------
            // 2) VEHICLE INFO
            // ----------------------------
            $vehicle = [
                'xvin'          => $_POST['xvin'] ?? "",
                'vin'          => $_POST['vin'] ?? "",
                'make'         => $_POST['make'] ?? "",
                'model'        => $_POST['model'] ?? "",
                'modelyear'    => $_POST['modelyear'] ?? "",
                'color'        => $_POST['color'] ?? "",
                'engineno'     => $_POST['engineno'] ?? "",
                'csno'         => $_POST['csno'] ?? "",
                'plateno'      => $_POST['plateno'] ?? "",
                // 'orderno'      => $_POST['orderno'] ?? "",
                // 'orderstatus'  => $_POST['orderstatus'] ?? "",
                'paidprice'    => floatval($_POST['paidprice'] ?? 0),
                'vsidate'      => $_POST['vsidate'] ?? null,
                'reldate'      => $_POST['reldate'] ?? null,
                'techdate'     => $_POST['techdate'] ?? null,
                // 'msalecode'    => $_POST['msalecode'] ?? "",
                'variant'      => $_POST['variant'] ?? "",
                'bodytype'     => $_POST['bodytype'] ?? "",
                'transmission' => $_POST['transmission'] ?? "",
                'fueltype'     => $_POST['fueltype'] ?? "",
                'seats'        => $_POST['seats'] ?? "",
                // 'unloadweight' => floatval($_POST['unloadweight'] ?? 0),
                // 'maxweight'    => floatval($_POST['maxweight'] ?? 0),
                'prodclass'    => $_POST['prodclass'] ?? "",
                'owntype'      => $_POST['owntype'] ?? "",
                'voname'       => $_POST['voname'] ?? "",
                'mpname'       => $_POST['mpname'] ?? "",
            ];
        } else if ($modifyinfo == 'INSURANCE CALC') {
            // ----------------------------
            // 3) INSURANCE CALC
            // ----------------------------
            $insurancecalc = [
                'grosspremium' => floatval($_POST['grosspremium'] ?? 0),
                'netremittance' => floatval($_POST['netremittance'] ?? 0),
                'commission' => floatval($_POST['commission'] ?? 0),
                'optiontype' => $_POST['optiontype'] ?? "FREE",
                'chkpayment' => intval($_POST['chkpayment'] ?? 0),
                'terms' => $_POST['terms'] ?? "",
                'monthpay' => floatval($_POST['monthpay'] ?? 0)
            ];

        } else if ($modifyinfo == 'INSURER INFO') {
            // ----------------------------
            // 4) INSURER INFO
            // ----------------------------
            $insurer = [
                'instype' => $_POST['instype'] ?? "",
                'insco' => $_POST['insco'] ?? "",
                'startdate' => $_POST['startdate'] ?? null,
                'policyno' => $_POST['policyno'] ?? "",
                'issuedate' => $_POST['issuedate'] ?? null,
                'pexpiredate' => $_POST['pexpiredate'] ?? null,
                'mortgage' => $_POST['mortgage'] ?? ""
            ];
        }

        /* ============================================================
           5) INFORMATION UPDATE
           ============================================================ */
        if ($modifyinfo == 'CUSTOMER INFO') {
            // UPDATE existing customer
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
                    Country = :country
                WHERE Customer_No = :xcustno
            ");
            $updateCustomer->execute($customer);
        } else if ($modifyinfo == 'VEHICLE INFO') {
            // UPDATE existing vehicle
            $updateVehicle = $conn->prepare("
                UPDATE vehicle_information SET
                    VIN = :vin,
                    Make = :make,
                    Model = :model,
                    Model_Year = :modelyear,
                    Color = :color,
                    Engine_No = :engineno,
                    CS_No = :csno,
                    Plate_No = :plateno,
                    SRP = :paidprice,
                    VSI_Date = :vsidate,
                    Released_Date = :reldate,
                    Technical_Date = :techdate,
                    Variant = :variant,
                    Body_Type = :bodytype,
                    Transmission = :transmission,
                    Fuel_Type = :fueltype,
                    Seats = :seats,
                    Prod_Classify = :prodclass,
                    Owner_Type = :owntype,
                    Owner_Name = :voname,
                    MP_Name = :mpname
                WHERE VIN = :xvin
            ");
                
                    // Order_No = :orderno,
                    // Order_Status = :orderstatus,
                    // Model_Sales_Code = :msalecode,
                    // Unloaded_Weight = :unloadweight,
                    // Max_Weight = :maxweight,

            $updateVehicle->execute($vehicle);
        } else if ($modifyinfo == 'INSURANCE CALC') {
            // UPDATE existing insurance calc
            $insurancecalc['insuranceno'] = $insuranceno;
            $insurancecalc['userid'] = $userid;

            // Prepare the update statement
            $updateInsuranceCalc = $conn->prepare("
                UPDATE transactions_nb SET
                    Gross_Premium = :grosspremium,
                    Net_Rem = :netremittance,
                    Commission = :commission,
                    Option_Type = :optiontype,
                    Install_Pay = :chkpayment,
                    Month_Terms = :terms,
                    Month_Pay = :monthpay,
                    Trans_Date = NOW(),
                    User_ID = :userid
                WHERE Insurance_No = :insuranceno
            ");

            $updateInsuranceCalc->execute($insurancecalc);
        } else if ($modifyinfo == 'INSURER INFO') {
            // UPDATE existing insurer
            $insurer['insuranceno'] = $insuranceno;
            $insurer['userid'] = $userid;

            $updateInsurer = $conn->prepare("
                UPDATE transactions_nb SET
                    Insurance_Type = :instype,
                    Insurance_Company = :insco,
                    Start_Date = :startdate,
                    Policy_No = :policyno,
                    Issue_Date = :issuedate,
                    Policy_Expiration = :pexpiredate,
                    Mortgage = :mortgage,
                    Trans_Date = NOW(),
                    User_ID = :userid
                WHERE Insurance_No = :insuranceno
            ");

            $updateInsurer->execute($insurer);
        }

        $conn->commit(); // Commit transaction

        echo json_encode(['result' => 1, 'Insurance_No' => $insuranceno]);

    } catch (Exception $e) {
        $conn->rollBack();
        echo json_encode(['result' => 0, 'error' => $e->getMessage()]);
    }
?>