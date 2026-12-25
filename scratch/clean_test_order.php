<?php
$conn = new mysqli('localhost', 'root', '', 'hcinterior_crm');
$conn->query("DELETE FROM job_order_items WHERE job_order_id = 5");
$conn->query("DELETE FROM job_orders WHERE job_order_id = 5");
echo "Cleaned test order 5.\n";
