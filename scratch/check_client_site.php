<?php
$conn = new mysqli('localhost', 'root', '', 'hcinterior_crm');
$r = $conn->query("SELECT client_id, client_sr_id, name, site_address, site_city, site_zipcode, address, city FROM tbl_client WHERE client_id = 650");
echo json_encode($r->fetch_assoc(), JSON_PRETTY_PRINT);
