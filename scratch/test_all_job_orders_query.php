<?php
$conn = new mysqli('localhost', 'root', '', 'hcinterior_crm');

$res = $conn->query("
    SELECT 
        jo.*,
        v.vendor_name,
        v.phone as vendor_phone,
        p.ref_no as proposal_ref_no,
        c.client_id as tbl_c_id,
        c.client_sr_id,
        c.name as client_name,
        c.mobile as client_phone
    FROM job_orders jo
    LEFT JOIN tbl_client c ON (c.client_id = jo.client_id OR c.client_sr_id = jo.client_id)
    LEFT JOIN vendor v ON v.Id = jo.vendor_id
    LEFT JOIN proposals p ON p.id = jo.proposal_id
    ORDER BY jo.job_order_id DESC
");

echo "ALL JOB ORDERS IN DB:\n";
while ($row = $res->fetch_assoc()) {
    echo "- JO #" . $row['job_order_no'] . " | Client: " . $row['client_sr_id'] . " (" . $row['client_name'] . ") | Vendor: " . ($row['vendor_name'] ?? 'Unassigned') . " | Amount: " . $row['total_amount'] . "\n";
}

echo "\nVENDORS:\n";
$vres = $conn->query("SELECT Id, vendor_name, phone FROM vendor ORDER BY vendor_name ASC");
while ($v = $vres->fetch_assoc()) {
    echo "  Vendor #" . $v['Id'] . ": " . $v['vendor_name'] . "\n";
}
