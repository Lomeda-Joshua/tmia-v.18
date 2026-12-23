<?php
	session_start();

	/**
	 * 1. Strong session validation
	 */
	if (!isset($_SESSION['signin'], $_SESSION['ulevel'], $_SESSION['userid'])) {
		header('Location: 401-error');
		exit;
	}

	require_once("../config/newdbcontroller.php");
	$db_handle = new DBController();
	$conn = $db_handle->openConnection();

	$ulevel = $_SESSION['ulevel'];
	$userid = $_SESSION['userid'];

	header('Content-Type: application/json');

	try {

		/**
		 * 2. Insurance Staff
		 * - Fetch policies expiring within 90 days
		 * - Only policies assigned to the logged-in staff
		 * - No duplicates
		 */
		if ($ulevel === 'INSURANCE STAFF') {

			$sql = "
				SELECT DISTINCT
					t.Insurance_No,
					t.Policy_Expiration,
					c.Full_Name
				FROM (
					SELECT Insurance_No, Policy_Expiration, Customer_No
					FROM transactions_nb
					WHERE ISE_No = :userid1

					UNION

					SELECT Insurance_No, Policy_Expiration, Customer_No
					FROM transactions_rb
					WHERE ISE_No = :userid2
				) t
				LEFT JOIN customer_information c
					ON t.Customer_No = c.Customer_No
				WHERE t.Policy_Expiration 
					BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 90 DAY)
				ORDER BY t.Policy_Expiration ASC
			";

			$stmt = $conn->prepare($sql);
            $stmt->bindValue(':userid1', $userid, PDO::PARAM_STR);
            $stmt->bindValue(':userid2', $userid, PDO::PARAM_STR);

		} 
		/**
		 * 3. Other users
		 * - Fetch all expiring policies within 90 days
		 */
		else {

			$sql = "
				SELECT DISTINCT
					t.Insurance_No,
					t.Policy_Expiration,
					c.Full_Name
				FROM (
					SELECT Insurance_No, Policy_Expiration, Customer_No
					FROM transactions_nb

					UNION

					SELECT Insurance_No, Policy_Expiration, Customer_No
					FROM transactions_rb
				) t
				LEFT JOIN customer_information c
					ON t.Customer_No = c.Customer_No
				WHERE t.Policy_Expiration 
					BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 90 DAY)
				ORDER BY t.Policy_Expiration ASC
			";

			$stmt = $conn->prepare($sql);
		}

		/**
		 * 4. Execute & return JSON
		 */
		$stmt->execute();
		echo json_encode([
			'subscriptions' => $stmt->fetchAll(PDO::FETCH_ASSOC)
		]);

	} catch (PDOException $e) {

		http_response_code(500);
		echo json_encode([
			'error' => 'Database error',
			'message' => $e->getMessage()
		]);
	}
?>