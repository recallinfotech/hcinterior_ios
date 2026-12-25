<?php
$conn = new mysqli('localhost', 'root', '', 'hcinterior_crm');
$r = $conn->query("
    SELECT jo.*, v.vendor_name, v.phone as vendor_phone, v.email as vendor_email, v.gst as vendor_gst, v.city as vendor_city, v.address as vendor_address, p.ref_no as proposal_ref_no, p.proposal_date, c.client_id, c.client_sr_id, c.name as client_name, c.site_address, c.site_city, c.site_zipcode, c.address as client_address, c.city as client_city
    FROM job_orders jo
    LEFT JOIN vendor v ON v.Id = jo.vendor_id
    LEFT JOIN proposals p ON p.id = jo.proposal_id
    LEFT JOIN tbl_client c ON c.client_id = jo.client_id
    WHERE jo.job_order_id = 4
");
echo json_encode($r->fetch_assoc(), JSON_PRETTY_PRINT);
