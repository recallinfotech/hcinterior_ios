<?php
$conn = new mysqli('localhost', 'root', '', 'hcinterior_crm');
$r = $conn->query("SELECT id, proposal_id, item_name, unit_type, qty, rate, total_cost FROM proposal_items WHERE proposal_id = 21110 LIMIT 5");
while($row = $r->fetch_assoc()) {
    echo json_encode($row) . "\n";
}
