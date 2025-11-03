<?php
/**
 * ==========================================
 *  Supabase Configuration (Credential Table)
 * ==========================================
 *
 * For production, DO NOT hardcode keys.
 * Use environment variables or .env files.
 */

$supabase_url = getenv('SUPABASE_URL') ?: 'https://odkojjgidfswmsaalany.supabase.co';
$supabase_service_key = getenv('SUPABASE_SERVICE_KEY') ?: 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6Im9ka29qamdpZGZzd21zYWFsYW55Iiwicm9sZSI6InNlcnZpY2Vfcm9sZSIsImlhdCI6MTc2MDQ2Mzg4OCwiZXhwIjoyMDc2MDM5ODg4fQ.z31B-Pa4Zk4ATmpoZKeSlNe5164n-nxGSN25aMt5y2k';

$DEBUG_MODE = false;

/**
 * Supabase REST API Request Function
 */
function supabase_request_credential($endpoint, $method = 'GET', $data = null) {
    global $supabase_url, $supabase_service_key, $DEBUG_MODE;

    $url = rtrim($supabase_url, '/') . '/rest/v1/' . ltrim($endpoint, '/');

    $headers = [
        "apikey: $supabase_service_key",
        "Authorization: Bearer $supabase_service_key",
        "Content-Type: application/json",
        "Prefer: return=representation"
    ];

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_CUSTOMREQUEST => strtoupper($method)
    ]);

    if (!empty($data)) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }

    $response = curl_exec($ch);
    $error = curl_error($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($error) return [false, "cURL Error: $error"];

    $decoded = json_decode($response, true);
    if (json_last_error() !== JSON_ERROR_NONE)
        return [false, "JSON Decode Error: " . json_last_error_msg()];

    if ($DEBUG_MODE) {
        echo "<pre>DEBUG MODE:\nURL: $url\nMethod: $method\nStatus: $status\nResponse:\n";
        print_r($decoded);
        echo "</pre>";
    }

    if ($status >= 200 && $status < 300) return [true, $decoded];
    return [false, "HTTP $status: " . json_encode($decoded)];
}

/**
 * Shortcut for selecting data
 */
function supabase_select_credential($columns = ['*'], $query = '') {
    $cols = implode(',', $columns);
    $endpoint = "credential?select=$cols";
    if (!empty($query)) $endpoint .= "&$query";
    return supabase_request_credential($endpoint, 'GET');
}
?>
