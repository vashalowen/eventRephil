<?php
require 'config.php';

$scanned = $_GET['code'] ?? '';
$user = null;
$verified = false;
$verifyMessage = '';
$invalidPassword = false;

/* ✅ Lookup user by QR code */
if ($scanned) {
    $qrValue = "http://rus.rephil.ph/event2025/verify.php?code=$scanned";
    list($ok, $res) = supabase_query("users?qr_code=eq." . urlencode($qrValue));

    if ($ok && !empty($res)) {
        $user = $res[0];
        if (!empty($user['phone_verified']) && $user['phone_verified'] === true) {
            $verified = true;
        }
    }
}

/* ✅ Mark verified (admin password required) */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify_now'])) {
    $adminPass = $_POST['admin_pass'] ?? '';
    $userId = $_POST['verify_id'] ?? '';

    $adminSecret = '1206';

    if ($adminPass === $adminSecret && !empty($userId)) {
        $url = rtrim($supabase_url, '/') . '/rest/v1/users?id=eq.' . urlencode($userId);
        $updateData = json_encode(['phone_verified' => true]);

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PATCH');
        curl_setopt($ch, CURLOPT_POSTFIELDS, $updateData);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "apikey: $supabase_anon_key",
            "Authorization: Bearer $supabase_anon_key",
            "Content-Type: application/json",
            "Prefer: return=representation"
        ]);

        $updateRes = curl_exec($ch);
        $updateErr = curl_error($ch);
        curl_close($ch);

        if ($updateErr) {
            $verifyMessage = "⚠️ Error updating record.";
        } else {
            $verifyMessage = "✅ Successfully verified!";
            $verified = true;
        }
    } else {
        $verifyMessage = "❌ Invalid admin password.";
    }
}

/* ✅ Redirect to update.php for admin */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_login'])) {
    $adminPass = trim($_POST['admin_pass'] ?? '');
    $userId = $_POST['user_id'] ?? '';
    $adminSecret = '12062025';

    if ($adminPass === $adminSecret && !empty($userId)) {
        header("Location: update.php?id=" . urlencode($userId));
        exit;
    } else {
        $invalidPassword = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>QR Verification | Christmas Party 2025</title>
<link rel="stylesheet" href="css/verify.css">
<script src="https://davidshimjs.github.io/qrcodejs/qrcode.min.js"></script>
<style>
.modal {
  display: none;
  position: fixed;
  z-index: 999;
  left: 0; top: 0;
  width: 100%; height: 100%;
  background: rgba(0,0,0,0.6);
  backdrop-filter: blur(3px);
}
.modal-content {
  background: #fff;
  color: #222;
  margin: 20vh auto;
  padding: 25px 30px;
  border-radius: 12px;
  width: 90%;
  max-width: 340px;
  text-align: center;
  box-shadow: 0 8px 25px rgba(0,0,0,0.3);
}
.modal-content h3 {
  margin-top: 0;
  color: #d62828;
}
.close {
  position: absolute;
  right: 15px;
  top: 10px;
  font-size: 22px;
  cursor: pointer;
  color: #666;
}
input[type="password"] {
  width: 100%;
  padding: 10px;
  border: 1px solid #ccc;
  border-radius: 8px;
  margin-top: 10px;
  font-size: 15px;
}
.verify-btn {
  margin-top: 15px;
  background: #6a0dad;
  color: #fff;
  padding: 10px 14px;
  border: none;
  border-radius: 8px;
  font-size: 15px;
  cursor: pointer;
}
.verify-btn:hover {
  background: #520b8a;
}
.error-msg {
  color: red;
  font-size: 0.9em;
  margin-top: 5px;
}
</style>
</head>
<body>

<div class="verify-wrapper">
  <div class="verify-header">
    <img src="logo.png" alt="Rephil Group Logo" class="logo">
    <div class="header">
      <h3>🎄 Into the K-Verse Year-End Party 2025 🎅</h3>
    </div>
  </div>

  <div class="card <?= $verified ? 'verified' : 'invalid' ?>">
    <?php if ($user): ?>
      <?php if ($verified): ?>
        <div class="checkmark">✅</div>
        <img src="<?= htmlspecialchars($user['photo_url'] ?? '') ?>" alt="Photo" class="photo">
        <h2><?= htmlspecialchars($user['name'] ?? '') ?></h2>
        <p><strong>📞 Phone:</strong> <?= htmlspecialchars($user['phone'] ?? '') ?></p>
        <p><strong>🏢 Department:</strong> <?= htmlspecialchars($user['department'] ?? '') ?></p>
        <p><strong>🔗 QR Code:</strong></p>
        <div class="qr-wrapper"><div id="qrcode"></div></div>
        <p class="status">✅ QR Verified Successfully</p>
      <?php else: ?>
        <div class="xmark">⚠️</div>
        <p><strong>🔗 QR Code:</strong></p>
        <div class="qr-wrapper"><div id="qrcode"></div></div>
        <p class="status invalid-text">⚠️ Present this QR Code to confirm your attendance</p>
      <?php endif; ?>
    <?php else: ?>
      <div class="xmark">❌</div>
      <h2>No record found</h2>
      <p>This QR code is not registered or invalid.</p>
      <p class="status invalid-text">❌ Verification Failed</p>
    <?php endif; ?>
  </div>

  <?php if ($user): ?>
  <button type="button" class="verify-link" onclick="openPasswordModal()">🔒 Admin Only</button>
  <?php endif; ?>
</div>

<!-- Admin Password Modal -->
<div id="passwordModal" class="modal">
  <div class="modal-content">
    <span class="close" onclick="closePasswordModal()">&times;</span>
    <h3>Admin Authentication</h3>
    <p>Enter admin password to continue:</p>
    <form id="adminForm" method="POST">
      <input type="hidden" name="user_id" value="<?= htmlspecialchars($user['id'] ?? '') ?>">
      <input type="password" name="admin_pass" id="adminPass" placeholder="Enter Password" required>
      <button type="submit" name="admin_login" class="verify-btn">Confirm</button>
      <p id="errorMsg" class="error-msg"></p>
    </form>
  </div>
</div>

<!-- Snow Effect -->
<div class="snowflakes" aria-hidden="true">
  <div class="snowflake">❅</div>
  <div class="snowflake">❆</div>
  <div class="snowflake">❅</div>
  <div class="snowflake">❆</div>
</div>

<script>
function openPasswordModal() {
  document.getElementById("passwordModal").style.display = "block";
  document.getElementById("adminPass").focus();
}
function closePasswordModal() {
  document.getElementById("passwordModal").style.display = "none";
}
window.onclick = function(e) {
  const modal = document.getElementById("passwordModal");
  if (e.target === modal) closePasswordModal();
};
<?php if (!empty($invalidPassword)): ?>
document.addEventListener('DOMContentLoaded', () => {
  openPasswordModal();
  document.getElementById('errorMsg').textContent = "❌ Invalid admin password";
});
<?php endif; ?>

// Generate QR dynamically
const qrValue = "<?= htmlspecialchars($user['qr_code'] ?? '') ?>";
if (qrValue) {
  new QRCode(document.getElementById("qrcode"), {
    text: qrValue,
    width: 160,
    height: 160,
    colorDark: "#000",
    colorLight: "#fff",
    correctLevel: QRCode.CorrectLevel.H
  });
}
</script>
</body>
</html>
