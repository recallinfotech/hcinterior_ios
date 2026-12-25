<?php
$conn = new mysqli('localhost', 'root', '', 'hcinterior_crm');
$res = $conn->query("SELECT * FROM tbl_config WHERE config_key IN ('protocol', 'smtp_host', 'smtp_port', 'smtp_user', 'smtp_pass', 'smtp_encryption', 'company_email', 'company_name', 'use_postmark')");
while($r = $res->fetch_assoc()) {
    echo $r['config_key'] . ' => ' . $r['value'] . PHP_EOL;
}
