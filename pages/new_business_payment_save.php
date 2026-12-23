<?php
    session_start();

    // ----------------------------
    // 1️⃣ Session Validation
    // ----------------------------
    // If the user is not logged in redirect to the error 401 page...
	if (!isset($_SESSION['signin'])) {
		header('Location: 401-error');
		exit;
	}

    require_once("../config/newdbcontroller.php");
    $db_handle = new DBController();
    $conn = $db_handle->openConnection(); // PDO connection

    $userid = $_SESSION['userid'];
    // $insuranceno = $_SESSION['insuranceno'];

    // ----------------------------
    // 2️⃣ JSON POST Validation
    // ----------------------------
    
    $insuranceno  = $_POST['insuranceno'];

    if (!isset($_POST['payments'])) {
        echo json_encode(['status' => 'error', 'message' => 'No payments received']);
        exit;
    }

    $payments = json_decode($_POST['payments'], true);
    if (!is_array($payments)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid JSON data']);
        exit;
    }

    // ----------------------------
    // 3️⃣ Helper Function: Detect Changes
    // ----------------------------
    function hasChanges($old, $new)
    {
        $fields = [
            'Payment_Type',
            'EWallet_Type',
            'PDC_No',
            'PDC_Account_Name',
            'PDC_Bank_Name',
            'PDC_Date',
            'Payment_Terms',
            'Payment_Amount'
        ];

        foreach ($fields as $f) {
            $oldVal = $old[$f] ?? null;
            $newVal = $new[$f] ?? null;

            // Normalize dates
            if ($f === 'PDC_Date') {
                $oldVal = !empty($oldVal) ? date('Y-m-d', strtotime($oldVal)) : null;
                $newVal = !empty($newVal) ? date('Y-m-d', strtotime($newVal)) : null;
            }

            // Normalize amounts
            if ($f === 'Payment_Amount') {
                $oldVal = $oldVal !== null ? floatval($oldVal) : null;
                $newVal = $newVal !== null ? floatval($newVal) : null;
            }

            if ($oldVal !== $newVal) {
                return true;
            }
        }
        return false;
    }

    // ----------------------------
    // 4️⃣ Optional Logging Function
    // ----------------------------
    function logError($message) {
        $logFile = __DIR__ . '/payment_errors.log';
        error_log(date('[Y-m-d H:i:s] ') . $message . PHP_EOL, 3, $logFile);
    }

    // ----------------------------
    // 5️⃣ Main Transaction
    // ----------------------------
    try {
        $conn->beginTransaction();

        // 5a️⃣ Get existing payments for this insurance number
        $stmtExisting = $conn->prepare("
            SELECT Payment_ID FROM transactions_nb_payment 
            WHERE Insurance_No = :Insurance_No
        ");
        $stmtExisting->execute([':Insurance_No' => $insuranceno]);
        $existingRows = $stmtExisting->fetchAll(PDO::FETCH_COLUMN);

        $receivedIDs = []; // Track received or newly inserted payments

        // 5b️⃣ Loop through each payment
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

            // 5b-i) Update existing payment
            if (!empty($p['Payment_ID'])) {
                $paymentID = $p['Payment_ID'];
                $receivedIDs[] = $paymentID;

                $stmtFetch = $conn->prepare("
                    SELECT * FROM transactions_nb_payment
                    WHERE Payment_ID = :Payment_ID AND Insurance_No = :Insurance_No
                ");
                $stmtFetch->execute([
                    ':Payment_ID' => $paymentID,
                    ':Insurance_No' => $insuranceno
                ]);
                $existing = $stmtFetch->fetch(PDO::FETCH_ASSOC);
                if (!$existing) continue;

                $changed = hasChanges($existing, $p);

                $sqlUpdate = $changed 
                    ? "UPDATE transactions_nb_payment SET 
                            Payment_Type = :Payment_Type,
                            EWallet_Type = :EWallet_Type,
                            PDC_No = :PDC_No,
                            PDC_Account_Name = :PDC_Account_Name,
                            PDC_Bank_Name = :PDC_Bank_Name,
                            PDC_Date = :PDC_Date,
                            Payment_Terms = :Payment_Terms,
                            Payment_Amount = :Payment_Amount,
                            User_ID = :User_ID,
                            Payment_Date = NOW()
                    WHERE Payment_ID = :Payment_ID AND Insurance_No = :Insurance_No"
                    : "UPDATE transactions_nb_payment SET 
                            Payment_Type = :Payment_Type,
                            EWallet_Type = :EWallet_Type,
                            PDC_No = :PDC_No,
                            PDC_Account_Name = :PDC_Account_Name,
                            PDC_Bank_Name = :PDC_Bank_Name,
                            PDC_Date = :PDC_Date,
                            Payment_Terms = :Payment_Terms,
                            Payment_Amount = :Payment_Amount,
                            User_ID = :User_ID
                    WHERE Payment_ID = :Payment_ID AND Insurance_No = :Insurance_No";

                $stmtUpdate = $conn->prepare($sqlUpdate);
                $stmtUpdate->execute(array_merge($paymentData, [':Payment_ID' => $paymentID]));

            } else {
                // 5b-ii) Insert new payment
                $sqlInsert = "
                    INSERT INTO transactions_nb_payment (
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

                $newID = $conn->lastInsertId();
                $receivedIDs[] = $newID;
            }
        }

        // 5c️⃣ Delete payments not received from client
        if (!empty($existingRows)) {
            $idsToDelete = array_diff($existingRows, $receivedIDs);
            if (!empty($idsToDelete)) {
                $placeholders = implode(',', array_fill(0, count($idsToDelete), '?'));
                $sqlDelete = "DELETE FROM transactions_nb_payment WHERE Payment_ID IN ($placeholders) AND Insurance_No = ?";
                $stmtDelete = $conn->prepare($sqlDelete);
                $stmtDelete->execute([...$idsToDelete, $insuranceno]); // Positional parameters
            }
        }

        // 5d️⃣ Commit
        $conn->commit();
        echo json_encode(['result' => 1, 'Insurance_No' => $insuranceno]);

    } catch (Exception $e) {
        $conn->rollBack();
        logError($e->getMessage());
        echo json_encode(['result' => 0, 'error' => 'An internal error occurred.']);
    }
?>
