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

        // Read POST data
        $newdata = $_POST['newdata'] ?? "false";  // "true" or "false"
        $xvin    = $_POST['xvin'] ?? "";          // old vin no number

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
            'xcustno'      => $_POST['xcustno'] ?? ""      // old customer number
        ];

        if ($newdata === "true") {  
            // INSERT new record
            $insertVehicle = $conn->prepare("
                INSERT INTO vehicle_information 
                (   
                    VIN,
                    Make,
                    Model,
                    Model_Year,
                    Color,
                    Engine_No,
                    CS_No,
                    Plate_No,
                    SRP,
                    VSI_Date,
                    Released_Date,
                    Technical_Date,
                    Variant,
                    Body_Type,
                    Transmission,
                    Fuel_Type,
                    Seats,
                    Prod_Classify,
                    Owner_Type,
                    Owner_Name,
                    MP_Name,
                    Customer_No
                ) VALUES (
                    :vin,
                    :make,
                    :model,
                    :modelyear,
                    :color,
                    :engineno,
                    :csno,
                    :plateno,
                    :paidprice,
                    :vsidate,
                    :reldate,
                    :techdate,
                    :variant,
                    :bodytype,
                    :transmission,
                    :fueltype,
                    :seats,
                    :prodclass,
                    :owntype,
                    :voname,
                    :mpname,
                    :xcustno
                )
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
        } else {
            // UPDATE existing record
            $vehicle['xvin'] = $xvin;

            $updateVehicle = $conn->prepare("
                UPDATE vehicle_information SET
                    VIN              = :vin,
                    Make             = :make,
                    Model            = :model,
                    Model_Year       = :modelyear,
                    Color            = :color,
                    Engine_No        = :engineno,
                    CS_No            = :csno,
                    Plate_No         = :plateno,
                    SRP              = :paidprice,
                    VSI_Date         = :vsidate,
                    Released_Date    = :reldate,
                    Technical_Date   = :techdate,
                    Variant          = :variant,
                    Body_Type        = :bodytype,
                    Transmission     = :transmission,
                    Fuel_Type        = :fueltype,
                    Seats            = :seats,
                    Prod_Classify    = :prodclass,
                    Owner_Type       = :owntype,
                    Owner_Name       = :voname,
                    MP_Name          = :mpname,
                    Customer_No      = :xcustno
                WHERE VIN = :xvin
            ");
            
                    // Order_No         = :orderno,
                    // Order_Status     = :orderstatus,
                    // Model_Sales_Code = :msalecode,
                    // Unloaded_Weight  = :unloadweight,
                    // Max_Weight       = :maxweight,

            $updateVehicle->execute($vehicle);
        }

        $vin = $vehicle['vin'];

        $conn->commit(); // Commit transaction

        echo json_encode(['result' => 1, 'VIN' => $vin]);

    } catch (Exception $e) {
        $conn->rollBack();
        echo json_encode(['result' => 0, 'error' => $e->getMessage()]);
    }
?>