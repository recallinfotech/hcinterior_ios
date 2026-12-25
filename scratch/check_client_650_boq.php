<?php
$conn = new mysqli("localhost", "root", "", "hcinterior_crm");
$res = $conn->query("DESCRIBE proposals");
while($r = $res->fetch_assoc()) {
    if (in_array($r["Field"], ["proposal_date", "updated_at", "created_at", "date", "created_date"])) {
        print_r($r);
    }
}
$row = $conn->query("SELECT id, ref_no, proposal_date, updated_at FROM proposals WHERE client_id = 650 ORDER BY id DESC LIMIT 5");
if ($row) {
    while($p = $row->fetch_assoc()) {
        print_r($p);
    }
}
$client = $conn->query("SELECT client_id, leads_id, proposal_id FROM tbl_client WHERE client_id = 650")->fetch_assoc();
print_r($client);
