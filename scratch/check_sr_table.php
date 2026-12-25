<?php
$conn = new mysqli('localhost', 'root', '', 'hcinterior_crm');
$res = $conn->query("SELECT * FROM tbl_client WHERE client_id = 651");
$client = $res->fetch_assoc();
echo "Client 651:\n";
print_r($client);

$res2 = $conn->query("SELECT * FROM tbl_client_service_request WHERE client_id = 651");
echo "\nService requests for 651:\n";
while ($r = $res2->fetch_assoc()) {
    print_r($r);
}

$res3 = $conn->query("SELECT * FROM tbl_client_three_d_design WHERE client_id = 651");
echo "\n3D designs for 651:\n";
while ($r = $res3->fetch_assoc()) {
    print_r($r);
}
