<?php
$token = '6eb7fb5a92c8e4596611f02d33d2157afedeebf58b04a50c4af3528f8dab7029';
$payload = [
    'client_id' => 650,
    'proposal_id' => 21110,
    'selected_items' => [791891], // First item ID
    'order_title' => 'Test App Order',
    'notes' => 'Testing mobile app creation'
];
$ch = curl_init('http://localhost/hc_interior_live/crm.hcinterior.in/mobileapi/Client/create_job_order');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'token: ' . $token]);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
$res = curl_exec($ch);
curl_close($ch);
echo "Result: " . $res . "\n";
