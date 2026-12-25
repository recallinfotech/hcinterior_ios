<?php
$token = '6eb7fb5a92c8e4596611f02d33d2157afedeebf58b04a50c4af3528f8dab7029';
$ch = curl_init('http://localhost/hc_interior_live/crm.hcinterior.in/mobileapi/Client/get_latest_boq_items_for_job_order');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'token: ' . $token]);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['client_id' => 650]));
$res = curl_exec($ch);
curl_close($ch);
$d = json_decode($res, true);
echo "Status: " . ($d['status'] ? 'SUCCESS' : 'FAILED') . "\n";
echo "Proposal: " . ($d['proposal']['ref_no'] ?? 'N/A') . "\n";
echo "Items count: " . count($d['items'] ?? []) . "\n";
echo "Next Job Order No: " . ($d['next_job_order_no'] ?? 'N/A') . "\n";
if (!empty($d['items'])) {
    echo "First Item: " . json_encode($d['items'][0]) . "\n";
}
