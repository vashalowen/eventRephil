<?php
session_start();
require 'config.php';
require 'phpqrcode/qrlib.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

$uploadDir = __DIR__ . '/user_photos';
$qrDir = __DIR__ . '/qr_codes';
if (!file_exists($uploadDir)) mkdir($uploadDir, 0777, true);
if (!file_exists($qrDir)) mkdir($qrDir, 0777, true);

function addUser($data) {
    global $supabase_url, $supabase_anon_key;
    $ch = curl_init("$supabase_url/rest/v1/users");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Content-Type: application/json",
        "apikey: $supabase_anon_key",
        "Authorization: Bearer $supabase_anon_key",
        "Prefer: return=representation"
    ]);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    $response = curl_exec($ch);
    $error = curl_error($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$httpCode, $response, $error];
}

function emailExists($email) {
    global $supabase_url, $supabase_anon_key;
    $ch = curl_init("$supabase_url/rest/v1/users?email=eq.$email");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "apikey: $supabase_anon_key",
        "Authorization: Bearer $supabase_anon_key"
    ]);
    $response = curl_exec($ch);
    $error = curl_error($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($error || $httpCode >= 400) return false;
    $data = json_decode($response, true);
    return !empty($data);
}

// Initialize error message
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $position = trim($_POST['position'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $photo_url = null;

    // Validation
    if (!$name || !$email || !$phone || !$position || !$department) {
        $errorMessage = "Please fill in all fields.";
    } elseif (emailExists($email)) {
        $errorMessage = "This email is already registered.";
    } else {
        // Handle photo upload
        if (!empty($_FILES['photo']['name'])) {
            $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
            $fileName = uniqid('photo_') . '.' . strtolower($ext);
            $targetFile = $uploadDir . '/' . $fileName;
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $targetFile)) {
                $photo_url = 'user_photos/' . $fileName;
            }
        } elseif (!empty($_POST['photo_url'])) {
            $photo_url = $_POST['photo_url'];
        }

        // Generate QR code
$qr_code = strtoupper(bin2hex(random_bytes(4)));
$verify_url = "http://rus.rephil.ph/event2025/verify.php?code=$qr_code";
$qr_img_path = "$qrDir/$qr_code.png";

// Generate the actual QR image that links to verify.php
QRcode::png($verify_url, $qr_img_path, QR_ECLEVEL_H, 6);

// This will be the public-facing path to display in HTML or email
$qr_img_public = "http://rus.rephil.ph/event2025/qr_codes/$qr_code.png";

        // Insert into Supabase
        $payload = [
            "name" => $name,
            "email" => $email,
            "phone" => $phone,
            "position" => $position,
            "department" => $department,
            "photo_url" => $photo_url,
            "qr_code" => $verify_url
        ];

        list($httpCode, $resp, $err) = addUser($payload);

        if ($err || $httpCode >= 400) {
            $errorMessage = "Database error: $err";
        } else {
            // Send email
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = 'administrator@rephil.ph';
                $mail->Password = 'azus obvf ntjj tqkv';
                $mail->SMTPSecure = 'tls';
                $mail->Port = 587;

                $mail->setFrom('administrator@rephil.ph', 'Rephil Christmas Party 2025');
                $mail->addAddress($email, $name);
                $mail->isHTML(true);
                $mail->Subject = '🎄 Rephil Christmas Party 2025 – Your QR Code 🎅';
$mail->Body = "
    <h2>Hi $name!</h2>
    <p>You are registered for <b>Rephil Christmas Party 2025</b>!</p>
    <p><b>Position:</b> $position<br><b>Department:</b> $department</p>
    <p>Your QR Code (show this during check-in):</p>
    <img src='$qr_img_public' width='200'><br>
    <p><a href='$verify_url'>View Your QR Code Online</a></p>
    <p>Thank you! – Rephil Team</p>";

                $mail->addAttachment($qr_img_path, 'qr_code.png');
                $mail->send();

                // Success redirect
header("Location: " . $verify_url);
exit;


            } catch (Exception $e) {
                // Redirect even if email fails
header("Location: " . $verify_url);
exit;

            }
        }
    }
}





?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Into the K-Verse Year-End Party 2025 – Signup</title>
<link rel="stylesheet" href="css/signup_user.css">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
.error-msg { color: red; font-weight: bold; margin-bottom: 10px; }
</style>
</head>
<body>
<div class="add-container">
    <div class="form-card">
        <h1>🎄 Into the K-Verse Year-End Party 2025 🎅</h1>
        <p>Register here to receive your unique QR code for check-in.</p>

        <?php if (!empty($errorMessage)): ?>
            <p class="error-msg"><?= htmlspecialchars($errorMessage) ?></p>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <label>Full Name</label>
            <input type="text" name="name" placeholder="Full Name" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>

            <label>Email</label>
            <input type="email" name="email" placeholder="you@example.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>

            <label>Phone Number</label>
            <input type="tel" name="phone" inputmode="numeric" pattern="[0-9]*" placeholder="09xxxxxxxxx" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" required>

            <label>Position</label>
            <input type="text" name="position" placeholder="Your Position" value="<?= htmlspecialchars($_POST['position'] ?? '') ?>" required>

            <label>Department</label>
            <div class="select-wrapper">
                <select name="department" required>
                    <option value="" disabled <?= empty($_POST['department']) ? 'selected' : '' ?>>Select your department</option>
                    <?php
                    $departments = ["Accounting","Admin","Audit","Autocare","Engineering","Executive Office","HR","IT","Logistic","Operation","Permits","Purchasing","Sales","Site department","Station Management","Treasury","Transportation Equipment Maintenance"];
                    foreach($departments as $dept) {
                        $selected = (($_POST['department'] ?? '') === $dept) ? 'selected' : '';
                        echo "<option value=\"$dept\" $selected>$dept</option>";
                    }
                    ?>
                </select>
            </div>

            <label>📸 Upload Photo</label>
            <input type="file" name="photo" accept="image/*" capture="environment">
            <p class="or">
            <!-- or</p><input type="text" name="photo_url" placeholder="Paste Image URL (optional)" value="<? //= htmlspecialchars($_POST['photo_url'] ?? '') ?>"> -->

            <button type="submit" class="btn">🎁 Register</button>
        </form>
    </div>
</div>
</body>
</html>
