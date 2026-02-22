<?php
include 'db.php'; // Include the database connection

if (isset($_GET['ean13'])) {
    $ean13Barcode = $_GET['ean13'];

    // Validate if the document exists
    $checkQuery = "SELECT * FROM Documents WHERE EAN13Barcode = :ean13Barcode";
    $checkStmt = $pdo->prepare($checkQuery);
    $checkStmt->bindParam(':ean13Barcode', $ean13Barcode);
    $checkStmt->execute();

    if ($checkStmt->rowCount() == 0) {
        echo json_encode(['error' => 'EAN-13 Barcode does not exist']);
        exit;
    }

    // Fetch tracking data
    $query = "SELECT CurrentPosition, CurrentLocation, Timestamp 
              FROM Tracking 
              WHERE EAN13Barcode = :ean13Barcode 
              ORDER BY Timestamp ASC";
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':ean13Barcode', $ean13Barcode);
    $stmt->execute();
    $trackingData = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch the sender details, current status, and recipient details if delivered
    $detailsQuery = "SELECT SenderName, SenderLocation, CreatedDate, 
                            Status, RecipientName, RecipientLocation, UpdatedDate 
                     FROM Documents 
                     WHERE EAN13Barcode = :ean13Barcode";
    $detailsStmt = $pdo->prepare($detailsQuery);
    $detailsStmt->bindParam(':ean13Barcode', $ean13Barcode);
    $detailsStmt->execute();
    $documentDetails = $detailsStmt->fetch(PDO::FETCH_ASSOC);

    // Combine tracking data and status
    $response = [
        'sender' => [
            'name' => $documentDetails['SenderName'],
            'location' => $documentDetails['SenderLocation'],
            'timestamp' => $documentDetails['CreatedDate']
        ],
        'trackingData' => $trackingData,
        'status' => $documentDetails['Status'],
        'recipient' => $documentDetails['Status'] === 'Delivered' ? [
            'name' => $documentDetails['RecipientName'],
            'location' => $documentDetails['RecipientLocation'],
            'timestamp' => $documentDetails['UpdatedDate']
        ] : null
    ];

    echo json_encode($response);
} else {
    echo json_encode(['error' => 'EAN-13 Barcode is required']);
}
?>
