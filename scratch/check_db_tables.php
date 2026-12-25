<?php
$conn = new mysqli('localhost', 'root', '', 'hcinterior_crm');
$res = $conn->query("SHOW TABLES LIKE '%demand%'");
while($r = $res->fetch_row()) { echo $r[0] . "\n"; }
$res2 = $conn->query("SHOW TABLES LIKE '%letter%'");
while($r = $res2->fetch_row()) { echo $r[0] . "\n"; }
