<?php
include 'db.php';

function calculateEAN13CheckDigit($barcode) {
    if (strlen($barcode) !== 12) {
        return false; // EAN-13 requires exactly 12 digits for check digit calculation
    }
    $sum = 0;
    for ($i = 0; $i < 12; $i++) {
        $digit = (int)$barcode[$i];
        $sum += ($i % 2 === 0) ? $digit : $digit * 3; // Odd indices multiply by 1, even by 3
    }
    $checkDigit = (10 - ($sum % 10)) % 10; // Modulo 10 to get the check digit
    return $checkDigit;
}

$ean13Barcode = isset($_GET['ean13']) && preg_match('/^\d{13}$/', $_GET['ean13']) ? $_GET['ean13'] : null;

if (!$ean13Barcode) {
    echo "Invalid EAN-13 Barcode";
    exit;
}

$query = "SELECT * FROM Documents WHERE EAN13Barcode = :ean13Barcode";
$stmt = $pdo->prepare($query);
$stmt->bindParam(':ean13Barcode', $ean13Barcode);
$stmt->execute();
$document = $stmt->fetch(PDO::FETCH_ASSOC);

if ($document):
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document Details</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0-beta2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <h1 class="text-center">Document Details</h1>
        <div class="card">
            <div style="text-align: center;" class="card-header">
                <?php
                  $ean13Barcode = $document['EAN13Barcode'];
                  $baseBarcode = substr($ean13Barcode, 0, 12); // First 12 digits
                  $correctCheckDigit = calculateEAN13CheckDigit($baseBarcode);
                  $correctBarcode = $baseBarcode . $correctCheckDigit;
                   ?>
   
   <!--<h2>EAN-13 Barcode: <?= htmlspecialchars($correctBarcode); ?></h2>-->
   
    <img src="https://barcode.tec-it.com/barcode.ashx?data=<?= urlencode($correctBarcode); ?>&code=EAN13&translate-esc=false" alt="EAN-13 Barcode" />
</div>
            </div>
            <div class="card-body">
                <table class="table table-striped">
                    <?php foreach ($document as $key => $value): ?>
                        <tr>
                            <th><?= htmlspecialchars($key); ?></th>
                            <td><?= htmlspecialchars($value); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
                <a href="index.html" class="btn btn-primary">Back to Dashboard</a>
            </div>
        </div>
    </div>
</body>
</html>
<?php else: ?>
<div class="container mt-5">
    <div class="alert alert-danger">Document not found.</div>
</div>
<?php endif; ?>
