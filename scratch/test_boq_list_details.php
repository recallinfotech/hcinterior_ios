<?php
$conn = new mysqli('localhost', 'root', '', 'hcinterior_crm');
$t_res = $conn->query("SELECT api_token FROM tbl_users WHERE api_token IS NOT NULL AND api_token != '' LIMIT 1");
$tok = $t_res->fetch_assoc();
$token = $tok['api_token'] ?? '';

$url = "http://localhost/hc_interior_live/crm.hcinterior.in/mobileapi/Client/boq_list";
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['client_id' => 'HC101876']));
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'token: ' . $token]);
$res = curl_exec($ch);
curl_close($ch);

$data = json_decode($res, true);
echo "STATUS: " . ($data['status'] ? 'TRUE' : 'FALSE') . "\n";
echo "LATEST BOQ: " . ($data['latest_boq']['ref_no'] ?? 'NONE') . "\n";
echo "OLD BOQs COUNT: " . count($data['old_boq'] ?? []) . "\n";
foreach ($data['old_boq'] ?? [] as $ob) {
    echo "  - Ref: " . $ob['ref_no'] . " | Date: " . $ob['proposal_date'] . " | PDF: " . $ob['pdf_without_price'] . "\n";
}
