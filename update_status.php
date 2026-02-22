<?php
include 'db.php';
include 'email.php';

header('Content-Type: application/json');

//var_dump($_POST);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate input
    $ean13Barcode = $_POST['EAN13Barcode'] ?? null;
    $currentPosition = $_POST['currentPosition'] ?? null;
    $currentLocation = $_POST['currentLocation'] ?? null;

    if (!$ean13Barcode || !$currentPosition || !$currentLocation) {
        echo json_encode(['message' => 'All fields are required']);
        exit;
    }

    // Prepare and execute insert statement for tracking status
    $query = "INSERT INTO Tracking (EAN13Barcode, CurrentPosition, CurrentLocation) 
              VALUES (:ean13Barcode, :currentPosition, :currentLocation)";
    $stmt = $pdo->prepare($query);
    $params = [
        ':ean13Barcode' => $ean13Barcode,
        ':currentPosition' => $currentPosition,
        ':currentLocation' => $currentLocation,
    ];

    try {
        // Execute the query and check if successful
        if ($stmt->execute($params)) {
            // Fetch sender and recipient emails for notification
            $query = "SELECT SenderEmail, RecipientEmail FROM Documents WHERE EAN13Barcode = :ean13Barcode";
            $stmt = $pdo->prepare($query);
            $stmt->bindParam(':ean13Barcode', $ean13Barcode);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($result) {
                // Send an email notification about the document status update
                $subject = 'Document Status Updated';
                $message = "The document with barcode $ean13Barcode is now at: $currentPosition, $currentLocation.";
                if (sendEmail($result['SenderEmail'], $result['RecipientEmail'], $subject, $message)) {
                    echo json_encode(['message' => 'Status updated successfully and email sent']);
                } else {
                    echo json_encode(['message' => 'Status updated but failed to send email']);
                }
            } else {
                echo json_encode(['message' => 'Sender and recipient not found']);
            }
        } else {
            echo json_encode(['message' => 'Failed to update status']);
        }
    } catch (PDOException $e) {
        echo json_encode(['message' => 'Error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['message' => 'Invalid request method']);
}
?>
