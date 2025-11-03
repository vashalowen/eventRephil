<?php
// Supabase Configuration
//$supabase_url = "https://odkojjgidfswmsaalany.supabase.co";
//$supabase_anon_key = "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6Im9ka29qamdpZGZzd21zYWFsYW55Iiwicm9sZSI6ImFub24iLCJpYXQiOjE3NjA0NjM4ODgsImV4cCI6MjA3NjAzOTg4OH0.sElDaNmeJLHJf1_z-24U_z1mv4ctUqRT6DMzyn0LvCI";

//$supabase_service_key = "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6Im9ka29qamdpZGZzd21zYWFsYW55Iiwicm9sZSI6InNlcnZpY2Vfcm9sZSIsImlhdCI6MTc2MDQ2Mzg4OCwiZXhwIjoyMDc2MDM5ODg4fQ.z31B-Pa4Zk4ATmpoZKeSlNe5164n-nxGSN25aMt5y2k"; // <--- add this


/**
 * Supabase Configuration
 * 
 * NOTE: For security, store keys in environment variables on your server.
 * Example: in Apache/Nginx `.env` or in your server config.
 * 
 * putenv("SUPABASE_URL=https://your-project.supabase.co");
 * putenv("SUPABASE_ANON_KEY=xxx");
 * putenv("SUPABASE_SERVICE_KEY=xxx");
 */

$supabase_url = getenv('SUPABASE_URL') ?: 'https://odkojjgidfswmsaalany.supabase.co';
$supabase_anon_key = getenv('SUPABASE_ANON_KEY') ?: 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6Im9ka29qamdpZGZzd21zYWFsYW55Iiwicm9sZSI6ImFub24iLCJpYXQiOjE3NjA0NjM4ODgsImV4cCI6MjA3NjAzOTg4OH0.sElDaNmeJLHJf1_z-24U_z1mv4ctUqRT6DMzyn0LvCI';
$supabase_service_key = getenv('SUPABASE_SERVICE_KEY') ?: 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6Im9ka29qamdpZGZzd21zYWFsYW55Iiwicm9sZSI6InNlcnZpY2Vfcm9sZSIsImlhdCI6MTc2MDQ2Mzg4OCwiZXhwIjoyMDc2MDM5ODg4fQ.z31B-Pa4Zk4ATmpoZKeSlNe5164n-nxGSN25aMt5y2k';

/**
 * Query Supabase REST API
 * 
 * @param string $endpoint - Table endpoint e.g. "users?select=*"
 * @param string $method   - HTTP method: GET, POST, PATCH, DELETE
 * @param array|null $data - Optional data for POST/PATCH
 * @param bool $use_service - Whether to use service key (admin operations)
 * 
 * @return array [success(bool), data(array|string)]
 */
function supabase_query($endpoint, $method = 'GET', $data = null, $use_service = false) {
    global $supabase_url, $supabase_anon_key, $supabase_service_key;

    $key = $use_service ? $supabase_service_key : $supabase_anon_key;
    $url = rtrim($supabase_url, '/') . '/rest/v1/' . $endpoint;

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "apikey: $key",
        "Authorization: Bearer $key",
        "Content-Type: application/json",
        "Prefer: return=representation"
    ]);

    if ($method !== 'GET') {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, strtoupper($method));
        if ($data !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
    }

    $res = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);

    if ($err) {
        return [false, "cURL Error: $err"];
    }

    $decoded = json_decode($res, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        return [false, "JSON Decode Error: " . json_last_error_msg()];
    }

    return [true, $decoded];
}

/**
 * Helper function: Safe select from table
 * Example: list($ok, $users) = supabase_select("users", ["id", "name"], "order=created_at.desc");
 */
function supabase_select($table, $columns = ['*'], $query = "", $use_service = false) {
    $cols = implode(',', $columns);
    $endpoint = "$table?select=$cols";
    if (!empty($query)) $endpoint .= "&$query";
    return supabase_query($endpoint, 'GET', null, $use_service);
}
?>




