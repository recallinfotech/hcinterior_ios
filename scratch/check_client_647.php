<?php
$conn = new mysqli('localhost', 'root', '', 'hcinterior_crm');

$client = $conn->query('SELECT client_id, client_sr_id, name, mobile, email, payment_plan, amount_received FROM tbl_client WHERE client_id = 647')->fetch_assoc();
echo "CLIENT:\n" . json_encode($client, JSON_PRETTY_PRINT) . "\n\n";

$prop = $conn->query('SELECT id, ref_no, totalToBePaid, status FROM proposals WHERE client_id = 647 ORDER BY id DESC LIMIT 1')->fetch_assoc();
echo "PROPOSAL:\n" . json_encode($prop, JSON_PRETTY_PRINT) . "\n\n";

$payments = $conn->query('SELECT * FROM tbl_client_payment_record WHERE client_id = 647')->fetch_all(MYSQLI_ASSOC);
echo "PAYMENTS:\n" . json_encode($payments, JSON_PRETTY_PRINT) . "\n\n";

$tasks = $conn->query('SELECT * FROM timeline_task_status WHERE client_id = 647')->fetch_all(MYSQLI_ASSOC);
echo "TASKS:\n" . json_encode($tasks, JSON_PRETTY_PRINT) . "\n\n";
