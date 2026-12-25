<?php
$conn = new mysqli('localhost', 'root', '', 'hcinterior_crm');
$r = $conn->query("SELECT joi.*, jo.job_order_no FROM job_order_items joi JOIN job_orders jo ON jo.job_order_id = joi.job_order_id LIMIT 10");
while($row = $r->fetch_assoc()) {
    echo json_encode($row) . "\n";
}
