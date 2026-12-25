<?php
$conn = new mysqli('localhost', 'root', '', 'hcinterior_crm');
$jo = $conn->query("SELECT * FROM job_orders WHERE job_order_id = 5")->fetch_assoc();
echo "Job Order: " . json_encode($jo) . "\n";
$items = $conn->query("SELECT * FROM job_order_items WHERE job_order_id = 5");
while($item = $items->fetch_assoc()) {
    echo "Item: " . json_encode($item) . "\n";
}
