<?php
$conn = new mysqli('localhost', 'root', '', 'hcinterior_crm');
$t_res = $conn->query("SELECT api_token, user_id FROM tbl_users WHERE api_token IS NOT NULL AND api_token != '' LIMIT 1");
$tok = $t_res->fetch_assoc();
$token = $tok['api_token'] ?? '';
echo "Using Token: $token (User: " . ($tok['user_id'] ?? 'none') . ")\n";

function call_api($endpoint, $payload, $token) {
    $url = "http://localhost/hc_interior_live/crm.hcinterior.in/mobileapi/Client/" . $endpoint;
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $token,
        'token: ' . $token,
        'X-Api-Token: ' . $token
    ]);
    $res = curl_exec($ch);
    $info = curl_getinfo($ch);
    curl_close($ch);
    return ['code' => $info['http_code'], 'body' => $res];
}

echo "\n--- TEST 1: client_id = 616 ---\n";
$r1 = call_api('get_client_job_orders', ['client_id' => 616], $token);
echo "HTTP " . $r1['code'] . ": " . $r1['body'] . "\n";

echo "\n--- TEST 2: client_id = 'HC101876' ---\n";
$r2 = call_api('get_client_job_orders', ['client_id' => 'HC101876'], $token);
echo "HTTP " . $r2['code'] . ": " . $r2['body'] . "\n";

echo "\n--- TEST 3: client_id = 101876 ---\n";
$r3 = call_api('get_client_job_orders', ['client_id' => 101876], $token);
echo "HTTP " . $r3['code'] . ": " . $r3['body'] . "\n";

echo "\n--- TEST 4: get_latest_boq_items_for_job_order (client_id = 616) ---\n";
$r4 = call_api('get_latest_boq_items_for_job_order', ['client_id' => 616], $token);
echo "HTTP " . $r4['code'] . ": " . substr($r4['body'], 0, 300) . "\n";

echo "\n--- TEST 5: get_latest_boq_items_for_job_order (client_id = 'HC101876') ---\n";
$r5 = call_api('get_latest_boq_items_for_job_order', ['client_id' => 'HC101876'], $token);
echo "HTTP " . $r5['code'] . ": " . $r5['body'] . "\n";

echo "\n--- TEST 6: boq_list (client_id = 616) ---\n";
$r6 = call_api('boq_list', ['client_id' => 616], $token);
echo "HTTP " . $r6['code'] . ": " . substr($r6['body'], 0, 300) . "\n";

echo "\n--- TEST 7: boq_list (client_id = 'HC101876') ---\n";
$r7 = call_api('boq_list', ['client_id' => 'HC101876'], $token);
echo "HTTP " . $r7['code'] . ": " . substr($r7['body'], 0, 300) . "\n";
