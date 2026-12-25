<?php
$token = '6eb7fb5a92c8e4596611f02d33d2157afedeebf58b04a50c4af3528f8dab7029';
$ch = curl_init('http://localhost/hc_interior_live/crm.hcinterior.in/mobileapi/Client/boq_list');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'token: ' . $token]);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['client_id' => 650]));
$res = curl_exec($ch);
curl_close($ch);
echo substr($res, 0, 500) . "\n";
