<?php
session_start();
require 'config.php';

if (empty($_SESSION['email'])) {
    header("Location: login.php");
    exit;
}

$code = $_GET['code'] ?? '';
$user = null;
$verified = false;

if ($code) {
    list($ok, $res) = supabase_query("users?qr_code=eq." . urlencode($code));

    if ($ok && !empty($res)) {
        $user = $res[0];
        $verified = !empty($user['phone_verified']) && $user['phone_verified'] === true;

        if (!$verified) {
            $updateUrl = rtrim($supabase_url, '/') . '/rest/v1/users?id=eq.' . urlencode($user['id']);
            $updateData = json_encode([
                'phone_verified' => true,
                'verified_by' => $_SESSION['email'],
                'verified_at' => date('Y-m-d H:i:s')
            ]);

            $ch = curl_init($updateUrl);
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PATCH');
            curl_setopt($ch, CURLOPT_POSTFIELDS, $updateData);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                "apikey: $supabase_anon_key",
                "Authorization: Bearer $supabase_anon_key",
                "Content-Type: application/json",
                "Prefer: return=representation"
            ]);
            curl_exec($ch);
            curl_close($ch);

            $verified = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Verify | Rephil Christmas Party</title>
<style>
body {
  font-family: 'Segoe UI', sans-serif;
  background: linear-gradient(135deg, #ff4b2b, #00873e);
  color: #fff;
  display: flex;
  justify-content: center;
  align-items: center;
  min-height: 100vh;
  margin: 0;
}
.card {
  background: rgba(255,255,255,0.95);
  color: #222;
  padding: 25px;
  border-radius: 15px;
  width: 90%;
  max-width: 400px;
  text-align: center;
  box-shadow: 0 0 25px rgba(0,0,0,0.25);
}
h2 { color: #d32f2f; margin-bottom: 10px; }
.status {
  font-weight: bold;
  margin-top: 10px;
  padding: 8px;
  border-radius: 6px;
}
.status.verified {
  background: #28a745;
  color: #fff;
}
.status.failed {
  background: #dc3545;
  color: #fff;
}
.back-link {
  display: block;
  margin-top: 20px;
  color: #333;
  text-decoration: none;
  font-weight: bold;
}
</style>
</head>
<body>

<div class="card">
  <?php if ($user): ?>
    <h2><?= htmlspecialchars($user['name']) ?></h2>
    <p><strong>📞 Phone:</strong> <?= htmlspecialchars($user['phone']) ?></p>
    <p><strong>🏢 Department:</strong> <?= htmlspecialchars($user['department']) ?></p>

    <?php if ($verified): ?>
      <p class="status verified">✅ Verified Successfully</p>
    <?php else: ?>
      <p class="status failed">⚠️ Verification Failed</p>
    <?php endif; ?>

  <?php else: ?>
    <h2>❌ Invalid QR</h2>
    <p>No record found for this code.</p>
  <?php endif; ?>

  <a href="admin_scanner.php" class="back-link">← Scan Next</a>
</div>

</body>
</html>
