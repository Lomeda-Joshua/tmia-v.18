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

        $ulevel = $_SESSION['ulevel'];
        $userid = $_SESSION['userid'];

        $policyType = strtoupper(trim((string) ($_POST['policy_type'] ?? '')));
        $sourceInsuranceNo = trim((string) ($_POST['source_insurance_no'] ?? ''));

        // ----------------------------
        // 1) CUSTOMER INFO
        // ----------------------------
        $customer = [
            'custno'    => $_POST['custno'] ?? "",
            'custnoupload' => $_POST['custnoupload'] ?? "",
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

        // ----------------------------
        // 2) VEHICLE INFO
        // ----------------------------
        $vehicle = [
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
            'vsidate'      => trim((string) ($_POST['vsidate'] ?? '')),
            'reldate'      => $_POST['reldate'] ?? null,
            'techdate'      => trim((string) ($_POST['techdate'] ?? '')),
            // 'msalecode'    => $_POST['msalecode'] ?? "",
            'variant'      => $_POST['variant'] ?? "",
            'bodytype'     => $_POST['bodytype'] ?? "",
            'transmission' => $_POST['transmission'] ?? "",
            'fueltype'     => $_POST['fueltype'] ?? "",
            'seats'        => trim((string) ($_POST['seats'] ?? '')),
            // 'unloadweight' => floatval($_POST['unloadweight'] ?? 0),
            // 'maxweight'    => floatval($_POST['maxweight'] ?? 0),
            'prodclass'    => $_POST['prodclass'] ?? "",
            'owntype'      => $_POST['owntype'] ?? "",
            'voname'       => $_POST['voname'] ?? "",
            'mpname'       => $_POST['mpname'] ?? "",
        ];

        // ----------------------------
        // 3) INSURANCE CALC
        // ----------------------------
        $insurance = [
            'grosspremium' => floatval($_POST['grosspremium'] ?? 0),
            'netremittance' => floatval($_POST['netremittance'] ?? 0),
            'commission' => floatval($_POST['commission'] ?? 0),
            'optiontype' => $_POST['optiontype'] ?? "PAID",
            'chkpayment' => intval($_POST['chkpayment'] ?? 0),
            'terms' => $_POST['terms'] ?? "",
            'monthpay' => floatval($_POST['monthpay'] ?? 0),
            // 'chknonvat' => intval($_POST['chknonvat'] ?? 0),

            /*-------- INSURANER INFO --------*/
            'instype' => $_POST['instype'] ?? "",
            'insco' => $_POST['insco'] ?? "",
            'startdate' => $_POST['startdate'] ?? null,
            'policyno' => $_POST['policyno'] ?? "",
            'issuedate' => $_POST['issuedate'] ?? null,
            'pexpiredate' => $_POST['pexpiredate'] ?? null,
            'mortgage' => $_POST['mortgage'] ?? ""
            
            /*---------- ISE -----------*/
            // 'iseno' => !empty($_POST['iseno']) ? $_POST['iseno'] : $userid
        ];
        
        /*---------- ISE -----------*/
        if ($ulevel === 'INSURANCE STAFF') {
            $insurance['iseno'] = $userid;
        } else {
            $insurance['iseno'] = !empty($_POST['iseno']) ? $_POST['iseno'] : null;
        }

        /*---------- Payments -----------*/
        $payments = json_decode($_POST['payments'], true);
        if (!is_array($payments)) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid JSON data']);
            exit;
        }

        /* ============================================================
           4) CUSTOMER INSERT OR UPDATE
           ============================================================ */

        $check = $conn->prepare("SELECT 1 FROM customer_information WHERE Customer_No = :custno");
        $check->execute([':custno' => $customer['custno']]);

        if ($check->fetch()) {

            // UPDATE existing customer
            $updateCustomer = $conn->prepare("
                UPDATE customer_information SET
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
                    Upload_Cust_No = :custnoupload
                WHERE Customer_No = :custno
            ");
            $updateCustomer->execute($customer);

        } else {

            $yearc = date("Y");
            $prefixc = "TMIA-{$yearc}-";

            $stmtc = $conn->prepare("
                SELECT Customer_No 
                FROM customer_information 
                WHERE Customer_No LIKE :prefixc
                ORDER BY Customer_No DESC 
                LIMIT 1 FOR UPDATE
            ");
            $stmtc->execute([':prefixc' => $prefixc . '%']);
            $lastc = $stmtc->fetch(PDO::FETCH_ASSOC);

            $seqc = "0000001";
            if ($lastc && preg_match('/^TMIA-(\d{4})-(\d{7})$/', $lastc['Customer_No'], $mc)) {
                if ($mc[1] == $yearc) {
                    $seqc = str_pad(intval($mc[2]) + 1, 7, "0", STR_PAD_LEFT);
                }
            }

            $customer['custno'] = "TMIA-{$yearc}-{$seqc}";

            // INSERT new customer
            $insertCustomer = $conn->prepare("
                INSERT INTO customer_information
                (Customer_No, `Group`, Full_Name, First_Name, Middle_Name, Last_Name, Suffix_Name, TIN,
                Birth_Date, Contact_No, Email_Address, Address, RegCode, ProvCode, CMCode, BrgyCode,
                Zip_Code, Country, Upload_Cust_No, Active_Status)
                VALUES
                (:custno, :group, :custname, :custfname, :custmname, :custlname, :custsname, :tin,
                :birthdate, :contactno, :emailadd, :address, :region, :province, :city, :brgy,
                :zipcode, :country, :custnoupload, 1)
            ");
            $insertCustomer->execute($customer);
        }

        /* ============================================================
         5) VEHICLE INSERT OR UPDATE
           ============================================================ */
        $checkV = $conn->prepare("SELECT 1 FROM vehicle_information WHERE VIN = :vin");
        $checkV->execute([':vin' => $vehicle['vin']]);

        $vehicle['custno'] = $customer['custno'];

        if ($checkV->fetch()) {

            $updateVehicle = $conn->prepare("
                UPDATE vehicle_information SET
                    Make = :make,
                    Model = :model,
                    Model_Year = :modelyear,
                    Color = :color,
                    Engine_No = :engineno,
                    CS_No = :csno,
                    Plate_No = :plateno,
                    SRP = :paidprice,
                    VSI_Date = COALESCE(NULLIF(:vsidate, ''), VSI_Date),
                    Released_Date = :reldate,                     
                    Technical_Date = COALESCE(NULLIF(:techdate, ''), Technical_Date),
                    Variant = :variant,
                    Body_Type = :bodytype,
                    Transmission = :transmission,
                    Fuel_Type = :fueltype,
                    Seats = COALESCE(NULLIF(:seats, ''), Seats),
                    Prod_Classify = :prodclass,
                    Owner_Type = :owntype,
                    Owner_Name = :voname,
                    MP_Name = :mpname,
                    Customer_No = :custno
                WHERE VIN = :vin
            ");
            
                    // Order_No = :orderno,
                    // Order_Status = :orderstatus,
                    // Model_Sales_Code = :msalecode,
                    // Unloaded_Weight = :unloadweight,
                    // Max_Weight = :maxweight,

            $updateVehicle->execute($vehicle);

        } else {

            $insertVehicle = $conn->prepare("
                INSERT INTO vehicle_information
                (VIN, Make, Model, Model_Year, Color, Engine_No, CS_No, Plate_No, 
                SRP, VSI_Date, Released_Date, Technical_Date, Variant, Body_Type, Transmission,
                Fuel_Type, Seats, Prod_Classify, Owner_Type,
                Owner_Name, MP_Name, Customer_No)
                VALUES
                (:vin, :make, :model, :modelyear, :color, :engineno, :csno, :plateno, 
                :paidprice, NULLIF(:vsidate, ''), :reldate, NULLIF(:vsidate, ''), :variant, :bodytype, :transmission,
                :fueltype, NULLIF(:seats, ''), :prodclass, :owntype,
                :voname, :mpname, :custno)
            ");

                // Order_No,
                // Order_Status, 
                // Model_Sales_Code, 
                // Unloaded_Weight, 
                // Max_Weight, 

                // :orderno,
                // :orderstatus, 
                // :msalecode, 
                // :unloadweight, 
                // :maxweight, 

            $insertVehicle->execute($vehicle);
        }

        /* ============================================================
           6) GENERATE INSURANCE NUMBER (SAFE)
           ============================================================ */

        $year = date("Y");
        $prefix = "RB-{$year}-";

        $stmt = $conn->prepare("
            SELECT Insurance_No 
            FROM transactions_rb 
            WHERE Insurance_No LIKE :prefix
            ORDER BY Insurance_No DESC 
            LIMIT 1 FOR UPDATE
        ");
        $stmt->execute([':prefix' => $prefix . '%']);
        $last = $stmt->fetch(PDO::FETCH_ASSOC);

        $seq = "0000001";
        if ($last && preg_match('/^RB-(\d{4})-(\d{7})$/', $last['Insurance_No'], $m)) {
            if ($m[1] == $year) {
                $seq = str_pad(intval($m[2]) + 1, 7, "0", STR_PAD_LEFT);
            }
        }

        $insuranceno = "RB-{$year}-{$seq}";

        if ($policyType !== '' || $sourceInsuranceNo !== '') {
            if ($sourceInsuranceNo === '') {
                throw new RuntimeException('The selected source policy number is missing.');
            }

            if ($policyType === 'NB') {
                $updateSource = $conn->prepare("
                    UPDATE transactions_nb
                    SET Trans_Status = 'COMPLETED'
                    WHERE Insurance_No = :insurance_no
                ");
            } elseif ($policyType === 'RB') {
                $updateSource = $conn->prepare("
                    UPDATE transactions_rb
                    SET Trans_Status = 'RENEWED'
                    WHERE Insurance_No = :insurance_no
                ");
            } else {
                throw new RuntimeException('Invalid source policy type.');
            }

            $updateSource->execute([':insurance_no' => $sourceInsuranceNo]);
        }


        /* ============================================================
           7) INSERT NEW INSURANCE RECORD
           ============================================================ */

        $insurance['insuranceno'] = $insuranceno;
        $insurance['custno'] = $customer['custno'];
        $insurance['vin'] = $vehicle['vin'];
        $insurance['userid'] = $userid;

        $insertInsurance = $conn->prepare("
            INSERT INTO transactions_rb
            (Insurance_No, Gross_Premium, Net_Rem, Commission, Option_Type, Install_Pay,
            Month_Terms, Month_Pay, Insurance_Type, Insurance_Company, Start_Date, Policy_No,
            Issue_Date, Policy_Expiration, Mortgage, Customer_No, VIN, Trans_Date, ISE_No, User_ID)
            VALUES
            (:insuranceno, :grosspremium, :netremittance, :commission, :optiontype,
            :chkpayment, :terms, :monthpay, :instype, :insco, :startdate, :policyno,
            :issuedate, :pexpiredate, :mortgage, :custno, :vin, NOW(), :iseno, :userid)
        ");
            
        $insertInsurance->execute($insurance);

        /* ============================================================
           8) PAYMENTS 
           ============================================================ */
        // Loop through each payment
        foreach ($payments as $p) {
            // Normalize PDC_Date
            $pdcDate = (!empty($p['PDC_Date']) && strtotime($p['PDC_Date']) !== false) 
                ? date('Y-m-d', strtotime($p['PDC_Date'])) 
                : null;
            
            // Prepare common data array
            $paymentData = [
                ':Insurance_No'      => $insuranceno,
                ':User_ID'           => $userid,
                ':Payment_Type'      => $p['Payment_Type'] ?? null,
                ':EWallet_Type'      => $p['EWallet_Type'] ?? null,
                ':PDC_No'            => $p['PDC_No'] ?? null,
                ':PDC_Account_Name'  => $p['PDC_Account_Name'] ?? null,
                ':PDC_Bank_Name'     => $p['PDC_Bank_Name'] ?? null,
                ':PDC_Date'          => $pdcDate,
                ':Payment_Terms'     => $p['Payment_Terms'] ?? null,
                ':Payment_Amount'    => isset($p['Payment_Amount']) ? floatval($p['Payment_Amount']) : null
            ];

            $sqlInsert = "
                INSERT INTO transactions_rb_payment (
                    Insurance_No, User_ID, Payment_Type, EWallet_Type, PDC_No,
                    PDC_Account_Name, PDC_Bank_Name, PDC_Date, Payment_Terms,
                    Payment_Amount, Payment_Date
                ) VALUES (
                    :Insurance_No, :User_ID, :Payment_Type, :EWallet_Type, :PDC_No,
                    :PDC_Account_Name, :PDC_Bank_Name, :PDC_Date, :Payment_Terms,
                    :Payment_Amount, NOW()
                )
            ";
            $stmtInsert = $conn->prepare($sqlInsert);
            $stmtInsert->execute($paymentData);
        }

        /* ============================================================
           9) NOTIFICATION 
           ============================================================ */
        $custname = $customer['custname'];
        $notifications = [
        'insuranceno' => $insuranceno,
        'title'       => '[Renewal Business Insurance - '.$insuranceno.']',
        'message'     => $custname.' created a new request',
        'userid'      => $userid
        ];

        $insertNotify = $conn->prepare("
            INSERT INTO notifications
            (Insurance_No, Business_Type, Insurance_Status, Title, Message, Info_Type,
            URL, Status, Created_Date, User_ID)
            VALUES
            (:insuranceno, 'RENEWAL BUSINESS', 'PENDING', :title, :message, 'info',
            'renewal_business_modify', 'unread', NOW(), :userid)
        ");

        $insertNotify->execute($notifications);

        $conn->commit(); // Commit transaction

        echo json_encode(['result' => 1, 'Insurance_No' => $insuranceno]);

    } catch (Exception $e) {
        $conn->rollBack();
        echo json_encode(['result' => 0, 'error' => $e->getMessage()]);
    }
?>
