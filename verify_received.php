<?php
include 'db.php';
include 'email.php';

$responseMessage = 'Failed to verify received document';
$responseClass = 'alert-danger';

if (isset($_POST['EAN13Barcode'])) {
    // Validate EAN13Barcode to ensure it's numeric
    $ean13Barcode = $_POST['EAN13Barcode'];
    if (!is_numeric($ean13Barcode) || strlen($ean13Barcode) != 13) {
        $responseMessage = 'Invalid EAN13 Barcode';
        $responseClass = 'alert-danger';
    } else {
        // Update the status of the document to "Delivered"
        $query = "UPDATE Documents SET Status = 'Delivered' WHERE EAN13Barcode = :ean13Barcode";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':ean13Barcode', $ean13Barcode);

        try {
            if ($stmt->execute()) {
                // Fetch sender and recipient email addresses
                $query = "SELECT SenderEmail, RecipientEmail FROM Documents WHERE EAN13Barcode = :ean13Barcode";
                $stmt = $pdo->prepare($query);
                $stmt->bindParam(':ean13Barcode', $ean13Barcode);
                $stmt->execute();
                $result = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($result) {
                    // Send the email notification
                    $subject = 'Document Delivered';
                    $message = 'The document has been delivered and verified.';
                    $sendSuccess = sendEmail($result['SenderEmail'], $result['RecipientEmail'], $subject, $message);
                    
                    if ($sendSuccess) {
                        $responseMessage = 'Document received and verified successfully';
                        $responseClass = 'alert-success';
                    } else {
                        $responseMessage = 'Document verified, but email notification failed';
                        $responseClass = 'alert-warning';
                    }
                } else {
                    $responseMessage = 'Document details not found';
                    $responseClass = 'alert-warning';
                }
            } else {
                $responseMessage = 'Failed to update document status';
            }
        } catch (PDOException $e) {
            $responseMessage = 'Error: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document Receipt Verified</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0-beta2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>
    <div class="container mt-5">
        <div class="alert <?= $responseClass; ?> text-center">
            <h4><?= $responseClass == 'alert-success' ? 'Success!' : 'Error'; ?></h4>
            <p><?= $responseMessage; ?></p>
            <a href="index.html" class="btn btn-primary">Back to Dashboard</a>
        </div>
    </div>
</body>

</html>
