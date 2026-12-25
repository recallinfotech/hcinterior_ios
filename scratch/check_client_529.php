<?php
$conn = new mysqli("localhost", "root", "", "hcinterior_crm");
$res = $conn->query("SELECT * FROM tbl_client WHERE client_id = 529");
print_r($res->fetch_assoc());
$prop = $conn->query("SELECT id, totalToBePaid, grand_total, ref_no FROM proposals WHERE client_id = 529 ORDER BY id DESC LIMIT 1");
print_r($prop->fetch_assoc());
$tasks = $conn->query("SELECT * FROM timeline_task_status WHERE client_id = 529");
while($t = $tasks->fetch_assoc()) { print_r($t); }
$paid = $conn->query("SELECT SUM(paid_amount) as total_paid FROM tbl_client_payment_record WHERE client_id = 529")->fetch_assoc();
print_r($paid);
