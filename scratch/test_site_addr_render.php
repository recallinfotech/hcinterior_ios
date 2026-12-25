<?php
$conn = new mysqli('localhost', 'root', '', 'hcinterior_crm');
$r = $conn->query("
    SELECT jo.*, v.vendor_name, c.client_id, c.client_sr_id, c.name as client_name, c.site_address, c.site_city, c.site_zipcode
    FROM job_orders jo
    LEFT JOIN vendor v ON v.Id = jo.vendor_id
    LEFT JOIN tbl_client c ON c.client_id = jo.client_id
    WHERE jo.job_order_id = 4
")->fetch_assoc();

$site_addr = !empty($r['site_address']) ? trim($r['site_address']) : '';
echo "JOB ORDER 4 SITE ADDRESS:\n" . $site_addr . "\n";
echo "SITE CITY: " . $r['site_city'] . "\n";
echo "SITE ZIP: " . $r['site_zipcode'] . "\n";
