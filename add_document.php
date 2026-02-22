<?php
include 'db.php';
include 'email.php';

// Include the necessary barcode library for generating EAN-13 (e.g., picqer/php-barcode-generator)
require 'vendor/autoload.php';  // Assuming you are using Composer for the barcode library, or you can include the library manually.

function sanitizeInput($data) {
    return htmlspecialchars(trim($data));
}

$documentName = sanitizeInput($_POST['documentName']);
$documentDescription = sanitizeInput($_POST['documentDescription']);
$senderName = sanitizeInput($_POST['senderName']);
$senderPhone = sanitizeInput($_POST['senderPhone']);
$senderEmail = sanitizeInput($_POST['senderEmail']);
$senderLocation = sanitizeInput($_POST['senderLocation']);
$recipientName = sanitizeInput($_POST['recipientName']);
$recipientPhone = sanitizeInput($_POST['recipientPhone']);
$recipientEmail = sanitizeInput($_POST['recipientEmail']);
$recipientLocation = sanitizeInput($_POST['recipientLocation']);

if (empty($documentName) || empty($senderName) || empty($senderEmail) || empty($recipientName) || empty($recipientEmail)) {
    echo json_encode(['message' => 'Required fields are missing']);
    exit;
}

try {
    // Start transaction
    $pdo->beginTransaction();

    // Generate a new EAN-13 Barcode
    $barcodeGenerator = new \Picqer\Barcode\BarcodeGeneratorHTML();
    $randomNumericId = random_int(100000000000, 999999999999); // Generate a 12-digit random numeric ID
    $checksumDigit = (10 - array_sum(str_split($randomNumericId, 1)) % 10) % 10; // Calculate the EAN-13 checksum
    $ean13Barcode = $randomNumericId . $checksumDigit;

    // Insert document details into the table
    $query = "INSERT INTO Documents (EAN13Barcode, DocumentName, DocumentDescription, SenderName, SenderPhone, SenderEmail, SenderLocation, RecipientName, RecipientPhone, RecipientEmail, RecipientLocation) 
              VALUES (:ean13Barcode, :documentName, :documentDescription, :senderName, :senderPhone, :senderEmail, :senderLocation, :recipientName, :recipientPhone, :recipientEmail, :recipientLocation)";
    $stmt = $pdo->prepare($query);

    $params = [
        ':ean13Barcode' => $ean13Barcode,
        ':documentName' => $documentName,
        ':documentDescription' => $documentDescription,
        ':senderName' => $senderName,
        ':senderPhone' => $senderPhone,
        ':senderEmail' => $senderEmail,
        ':senderLocation' => $senderLocation,
        ':recipientName' => $recipientName,
        ':recipientPhone' => $recipientPhone,
        ':recipientEmail' => $recipientEmail,
        ':recipientLocation' => $recipientLocation,
    ];

    if ($stmt->execute($params)) {
        // Commit transaction
        $pdo->commit();

        // Send email notification
        $subject = 'New Document Sent: ' . $documentName;
        $message = "Document Details:\n\n" . 
                   "Document Name: $documentName\nSender: $senderName\n" . 
                   "Recipient: $recipientName\nPlease check the system for more updates.\n\n" . 
                   "Your Document ID (EAN-13): $ean13Barcode";

        sendEmail($senderEmail, $recipientEmail, $subject, $message);

        // Redirect to the document page with the EAN-13 barcode in the URL
        header("Location: document.php?ean13=$ean13Barcode");
        exit;
    } else {
        $pdo->rollBack();
        echo json_encode(['message' => 'Failed to add document']);
    }
} catch (PDOException $e) {
    $pdo->rollBack();
    echo json_encode(['message' => 'Database error: ' . $e->getMessage()]);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['message' => 'Error: ' . $e->getMessage()]);
}
?>
