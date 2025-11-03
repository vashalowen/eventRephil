<?php
require 'config.php';

$email = trim($_GET['email'] ?? '');
$qr_code = trim($_GET['qr_code'] ?? '');
$user = null;

if ($email || $qr_code) {
    $queryStr = $email ? "email=eq.$email" : "qr_code=eq." . urlencode($qr_code);
    
    $ch = curl_init("$supabase_url/rest/v1/users?$queryStr&select=*");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "apikey: $supabase_anon_key",
        "Authorization: Bearer $supabase_anon_key"
    ]);
    $res = curl_exec($ch);
    curl_close($ch);

    $data = json_decode($res, true);
    if (!empty($data)) {
        $user = $data[0];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Registration Status | Christmas Party 2025</title>
<link rel="stylesheet" href="css/status.css">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body>
<div class="status-container">

    <h1>🎄 Check Your Registration Status</h1>

    <!-- Search form -->
    <form method="GET" class="status-form">
        <input type="email" name="email" placeholder="Enter your email" value="<?= htmlspecialchars($email) ?>">
        <span>or</span>
        <input type="text" name="qr_code" placeholder="Enter your QR code" value="<?= htmlspecialchars($qr_code) ?>">
        <button type="submit">Check Status</button>
    </form>

    <?php if ($email || $qr_code): ?>
        <div class="result-card <?= $user ? 'status-success' : 'status-error' ?>">
            <?php if ($user): ?>
                <h2>✅ Registered Successfully 🎅</h2>
                <p><strong>Name:</strong> <?= htmlspecialchars($user['name']) ?></p>
                <p><strong>Position:</strong> <?= htmlspecialchars($user['position']) ?></p>
                <p><strong>Department:</strong> <?= htmlspecialchars($user['department']) ?></p>
                <p><strong>Email:</strong> <?= htmlspecialchars($user['email']) ?></p>
                <img src="<?= htmlspecialchars($user['photo_url'] ?? 'images/default-avatar.png') ?>" alt="Photo" class="qr-code">
                <p><strong>QR Code:</strong><br> <a href="<?= htmlspecialchars($user['qr_code']) ?>" target="_blank">View / Download</a></p>			
            <?php else: ?>
                <h2>❌ Not Registered</h2>
                <p>No record found with this email or QR code.</p>
				
            <?php endif; ?>
            <a href="status.php" class="back-link">Check Another</a>
        </div>
    <?php endif; ?>
	
	

</div>
</body>
</html>
