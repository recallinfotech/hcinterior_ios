<?php
$conn = new mysqli('localhost', 'root', '', 'hcinterior_crm');
$r = $conn->query("SELECT user_id, username, role_id, api_token FROM tbl_users WHERE api_token IS NOT NULL AND api_token != '' LIMIT 5");
while($row = $r->fetch_assoc()) {
    echo json_encode($row) . "\n";
}
