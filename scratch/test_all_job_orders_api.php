<?php
$conn = new mysqli('localhost', 'root', '', 'hcinterior_crm');
$t_res = $conn->query("SELECT api_token FROM tbl_users WHERE api_token IS NOT NULL AND api_token != '' LIMIT 1");
$tok = $t_res->fetch_assoc();
$token = $tok['api_token'] ?? '';

function call_api($payload, $token) {
    $url = "http://localhost/hc_interior_live/crm.hcinterior.in/mobileapi/Client/get_client_job_orders";
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'token: ' . $token]);
    $res = curl_exec($ch);
    curl_close($ch);
    return json_decode($res, true);
}

echo "--- 1. ALL ORDERS ---\n";
$r1 = call_api([], $token);
echo "Status: " . ($r1['status'] ? 'TRUE' : 'FALSE') . " | Total: " . $r1['total'] . "\n";
echo "KPI: Total " . $r1['kpi']['total_orders'] . " orders, ₹" . $r1['kpi']['total_amount'] . ", Vendors: " . count($r1['vendors']) . ", Clients: " . count($r1['clients']) . "\n";
foreach ($r1['data'] as $d) {
    echo "  - JO: " . $d['job_order_no'] . " | Client: " . $d['client_sr_id'] . " (" . $d['client_name'] . ") | Vendor: " . $d['vendor_name'] . " | ₹" . $d['total_amount'] . "\n";
}

echo "\n--- 2. CLIENT HC101876 FILTER ---\n";
$r2 = call_api(['client_id' => 'HC101876'], $token);
echo "Total for HC101876: " . $r2['total'] . "\n";

echo "\n--- 3. VENDOR MADAN (ID 4) FILTER ---\n";
$r3 = call_api(['vendor_id' => 4], $token);
echo "Total for Vendor 4: " . $r3['total'] . "\n";
foreach ($r3['data'] as $d) {
    echo "  - JO: " . $d['job_order_no'] . " | Vendor: " . $d['vendor_name'] . "\n";
}
