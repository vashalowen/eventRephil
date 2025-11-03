<?php
require __DIR__ . '/vendor/autoload.php';

use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;

$qr_code_text = "https://example.com/user/123"; // Example data

$qr = QrCode::create($qr_code_text);
$writer = new PngWriter();

$result = $writer->write($qr);
$save_path = __DIR__ . "/user_photos/test_qr.png";
$result->saveToFile($save_path);

echo "✅ QR code saved at: " . $save_path;
?>
