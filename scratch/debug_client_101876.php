<?php
$conn = new mysqli('localhost', 'root', '', 'hcinterior_crm');
$cid = 616;

$cl = $conn->query("SELECT * FROM tbl_client WHERE client_id = '$cid'")->fetch_assoc();
echo "CLIENT 616:\n" . json_encode($cl, JSON_PRETTY_PRINT) . "\n\n";

$lead_id = $cl['lead_id'] ?? 0;
echo "LEAD ID: $lead_id\n";

echo "PROPOSALS BY client_id = 616:\n";
$r = $conn->query("SELECT id, ref_no, proposal_date, grand_total, status, client_id, lead_id FROM proposals WHERE client_id = '616'");
while ($row = $r->fetch_assoc()) {
    echo json_encode($row) . "\n";
}

if ($lead_id) {
    echo "\nPROPOSALS BY lead_id = $lead_id:\n";
    $r = $conn->query("SELECT id, ref_no, proposal_date, grand_total, status, client_id, lead_id FROM proposals WHERE lead_id = '$lead_id'");
    while ($row = $r->fetch_assoc()) {
        echo json_encode($row) . "\n";
    }
}

echo "\nJOB ORDERS FOR client_id = 616 OR client_id = 'HC101876':\n";
$r = $conn->query("SELECT * FROM job_orders WHERE client_id = '616' OR client_id = 'HC101876'");
while ($row = $r->fetch_assoc()) {
    echo json_encode($row) . "\n";
}
