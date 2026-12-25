<?php
$start = microtime(true);
$ch = curl_init('http://localhost/hc_interior_live/crm.hcinterior.in/mobileapi/Client/get_latest_boq_items_for_job_order');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['client_id' => 616]));
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'token: 6eb7fb5a92c8e4596611f02d33d2157afedeebf58b04a50c4af3528f8dab7029']);
$res = curl_exec($ch);
$time = microtime(true) - $start;
echo "Time: " . round($time * 1000) . "ms | Response: " . substr($res, 0, 150) . "\n";
