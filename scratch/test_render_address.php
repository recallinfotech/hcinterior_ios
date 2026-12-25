<?php
$conn = new mysqli('localhost', 'root', '', 'hcinterior_crm');
$order = $conn->query('
    SELECT jo.*, c.site_address, c.site_city, c.site_zipcode, c.address as client_address, c.city as client_city
    FROM job_orders jo
    LEFT JOIN tbl_client c ON c.client_id = jo.client_id
    WHERE jo.job_order_id = 4
')->fetch_object();

$site_addr = !empty($order->site_address) ? trim($order->site_address) : (!empty($order->client_address) ? trim($order->client_address) : '');
echo "RENDERED SITE ADDRESS IN VIEW:\n";
if (!empty($site_addr)) {
    echo nl2br(htmlspecialchars($site_addr)) . "\n";
    $extra_geo = [];
    if (!empty($order->site_city) && stripos($site_addr, trim($order->site_city)) === false) {
        $extra_geo[] = trim($order->site_city);
    }
    if (!empty($order->site_zipcode) && stripos($site_addr, trim($order->site_zipcode)) === false) {
        $extra_geo[] = trim($order->site_zipcode);
    }
    if (!empty($extra_geo)) {
        echo implode(' - ', $extra_geo) . "\n";
    }
}
