<?php
$conn = new mysqli('localhost', 'root', '', 'hcinterior_crm');
$r = $conn->query("SELECT job_order_id, job_order_no, total_items, total_amount FROM job_orders");
while($row = $r->fetch_assoc()) {
    echo json_encode($row) . "\n";
}
