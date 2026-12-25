<?php
$conn = new mysqli('localhost', 'root', '', 'hcinterior_crm');

// KPI
$kpi = $conn->query("
    SELECT 
        COUNT(job_order_id) as total_orders,
        COALESCE(SUM(total_amount), 0) as total_amount,
        COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) as pending_orders,
        COALESCE(SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END), 0) as completed_orders,
        COALESCE(SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END), 0) as cancelled_orders,
        COUNT(DISTINCT vendor_id) as distinct_vendors
    FROM job_orders
")->fetch_assoc();

print_r($kpi);

// Vendors
$vendors = [];
$vres = $conn->query("SELECT Id as id, vendor_name as name, phone FROM vendor ORDER BY vendor_name ASC");
while ($v = $vres->fetch_assoc()) {
    $vendors[] = $v;
}
echo "Vendors count: " . count($vendors) . "\n";

// Clients with orders
$clients = [];
$cres = $conn->query("
    SELECT DISTINCT c.client_id as id, c.client_sr_id, c.name
    FROM job_orders jo
    JOIN tbl_client c ON (c.client_id = jo.client_id OR c.client_sr_id = jo.client_id)
    ORDER BY c.name ASC
");
while ($c = $cres->fetch_assoc()) {
    $clients[] = $c;
}
echo "Clients count: " . count($clients) . "\n";
print_r($clients);
