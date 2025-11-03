<?php
require 'config.php';

$ch = curl_init("$supabase_url/rest/v1/users?select=id&limit=1");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "apikey: $supabase_anon_key",
    "Authorization: Bearer $supabase_anon_key",
    "Content-Type: application/json"
]);
$response = curl_exec($ch);
$error = curl_error($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($error || $httpCode !== 200) {
    echo "Connection failed: HTTP $httpCode - $error";
} else {
    echo "Connection successful: $response";
}
