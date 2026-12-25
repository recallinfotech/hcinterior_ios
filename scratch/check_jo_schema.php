<?php
$conn = new mysqli('localhost', 'root', '', 'hcinterior_crm');
echo "=== JOB_ORDERS ===\n";
$r = $conn->query("DESCRIBE job_orders");
while($row = $r->fetch_assoc()) {
    echo "{$row['Field']} | {$row['Type']} | {$row['Null']} | {$row['Default']}\n";
}
echo "=== JOB_ORDER_ITEMS ===\n";
$r = $conn->query("DESCRIBE job_order_items");
while($row = $r->fetch_assoc()) {
    echo "{$row['Field']} | {$row['Type']} | {$row['Null']} | {$row['Default']}\n";
}
