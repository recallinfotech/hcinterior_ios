<?php
$conn = new mysqli('localhost', 'root', '', 'hcinterior_crm');
$res = $conn->query("ALTER TABLE job_orders MODIFY COLUMN vendor_id INT(11) NULL DEFAULT 0");
echo "Alter result: " . ($res ? "SUCCESS" : $conn->error) . "\n";
