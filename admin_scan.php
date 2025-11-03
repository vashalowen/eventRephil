<?php
session_start();

// Protect admin
if (empty($_SESSION['email'])) {
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin QR Scanner | Rephil Christmas Party</title>
<script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
<style>
body {
  font-family: 'Segoe UI', sans-serif;
  background: linear-gradient(135deg, #ff4b2b, #00873e);
  color: #fff;
  min-height: 100vh;
  display: flex;
  justify-content: center;
  align-items: center;
}
.scanner {
  background: rgba(255,255,255,0.95);
  color: #222;
  padding: 20px;
  border-radius: 15px;
  text-align: center;
  width: 90%;
  max-width: 400px;
  box-shadow: 0 0 25px rgba(0,0,0,0.2);
}
#reader {
  width: 100%;
  border-radius: 10px;
}
.alert {
  margin-top: 10px;
  font-size: 0.9em;
  color: #d32f2f;
}
button {
  margin-top: 15px;
  padding: 10px 18px;
  border-radius: 8px;
  border: none;
  background: #007bff;
  color: #fff;
  cursor: pointer;
}
button:hover { background: #0056b3; }
</style>
</head>
<body>
<div class="scanner">
  <h2>📸 Admin QR Scanner</h2>
  <p>Point your camera at an attendee's QR code.</p>
  <div id="reader"></div>
  <div id="message" class="alert"></div>
  <button id="stopBtn" style="display:none;">Stop</button>
  <a href="admin.php" style="display:block; margin-top:15px;">← Back to Dashboard</a>
</div>

<script>
const reader = new Html5Qrcode("reader");
const stopBtn = document.getElementById("stopBtn");
const message = document.getElementById("message");

function onScanSuccess(decodedText) {
  let code = decodedText;
  const match = decodedText.match(/code=([^&]+)/);
  if (match) code = match[1];
  reader.stop().then(() => {
    window.location.href = "admin_verify.php?code=" + encodeURIComponent(code);
  });
}

function startScanner() {
  if (location.protocol !== 'https:') {
    message.textContent = "⚠️ Please open this page using HTTPS to access the camera.";
    return;
  }
  Html5Qrcode.getCameras().then(devices => {
    if (!devices.length) {
      message.textContent = "No camera found or permission denied.";
      return;
    }
    const cameraId = devices[0].id;
    reader.start(cameraId, { fps: 10, qrbox: { width: 250, height: 250 } }, onScanSuccess)
      .then(() => stopBtn.style.display = 'block')
      .catch(err => message.textContent = "Camera start failed: " + err);
  }).catch(err => message.textContent = "Camera access error: " + err);
}

stopBtn.addEventListener('click', () => {
  reader.stop().then(() => stopBtn.style.display = 'none');
});

startScanner();
</script>
</body>
</html>
