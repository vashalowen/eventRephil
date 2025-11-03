<?php
require 'config.php';

if (!isset($_GET['id'])) {
  die('Missing ID.');
}

$id = $_GET['id'];

$url = rtrim($supabase_url, '/') . '/rest/v1/users?id=eq.' . urlencode($id);

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "DELETE");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
  "apikey: $supabase_anon_key",
  "Authorization: Bearer $supabase_anon_key",
  "Content-Type: application/json"
]);

$res = curl_exec($ch);
$err = curl_error($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($err) {
  die("Error: $err");
}

if ($code >= 200 && $code < 300) {
  header("Location: admin.php?msg=deleted");
  exit;
} else {
  echo "Failed to delete user. HTTP Code: $code<br>Response: $res";
}
?>
