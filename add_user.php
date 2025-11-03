<?php
session_start();
require 'config.php';

// Redirect to login if not logged in
if (empty($_SESSION['email'])) {
    header("Location: login.php");
    exit;
}

// Check if logged-in user is admin
$isAdmin = !empty($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;

require 'phpqrcode/qrlib.php'; // ensure phpqrcode is installed

$uploadDir = __DIR__ . '/user_photos';
$qrDir = __DIR__ . '/qr_codes';
if (!file_exists($uploadDir)) mkdir($uploadDir, 0777, true);
if (!file_exists($qrDir)) mkdir($qrDir, 0777, true);

function testSupabase() {
    global $supabase_url, $supabase_anon_key;
    $ch = curl_init("$supabase_url/rest/v1/users?select=id&limit=1");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "apikey: $supabase_anon_key",
        "Authorization: Bearer $supabase_anon_key"
    ]);
    $res = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);
    return $err ? [false, $err] : [true, $res];
}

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

list($dbOk, $dbRes) = testSupabase();
if (!$dbOk) die("❌ Database not reachable: $dbRes");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
	$position = trim($_POST['position'] ?? '');
	$email = trim($_POST['email'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $photo_url = null;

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

    $qr_code = strtoupper(bin2hex(random_bytes(4)));
    $qr_text = "http://rus.rephil.ph/event2025/verify.php?code=";

    $qr_img_path = $qrDir . '/' . $qr_code . '.png';
    if (!file_exists($qr_img_path)) {
        QRcode::png($qr_text, $qr_img_path, QR_ECLEVEL_H, 6);
    }

    $payload = [
        "name" => $name,
        "phone" => $phone,
		"position" => $position,
		"email" => $email,	
        "department" => $department,
        "photo_url" => $photo_url,
        "qr_code" => $qr_text . $qr_code
    ];

    list($httpCode, $resp, $err) = addUser($payload);

    if ($err || $httpCode >= 400) {
        die("❌ Failed to add user. HTTP code: $httpCode, Error: $err, Response: $resp");
    } else {
        header("Location: admin.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Add User | Christmas Party 2025</title>
<link rel="stylesheet" href="css/add_user.css">
</head>
<body>
<div class="add-container">
    <div class="form-card">
        <h1>🎅 Add New Attendee</h1>
        <p>Fill in the details to generate a unique QR code for check-in.</p>

        <form method="POST" enctype="multipart/form-data">
            <label>Full Name</label>
            <input type="text" name="name" placeholder="Full Name" required>
			
			<label>Position</label>
            <input type="text" name="position" placeholder="Your Position" required>
			
			<label>Email</label>
            <input type="text" name="email" placeholder="email@company.com" required>

            <label>Phone Number</label>
            <input type="text" name="phone" placeholder="09xxxxxxxxx" required>

            <label>Department</label>
            <input type="text" name="department" placeholder="Department" required>
			

            <label>📸 Upload Photo</label>
            <input type="file" name="photo" accept="image/*" capture="environment">

            <p class="or">or</p>
            <input type="text" name="photo_url" placeholder="Paste Image URL (optional)">

            <button type="submit" class="btn">➕ Add User</button>
        </form>

        <a href="admin.php" class="back-link">⬅ Back to Admin Page</a>
    </div>
</div>

<!-- Snowflake effect -->
<div class="snowflakes" aria-hidden="true">
  <div class="snowflake">❅</div>
  <div class="snowflake">❆</div>
  <div class="snowflake">❅</div>
  <div class="snowflake">❆</div>
</div>
</body>
</html>
