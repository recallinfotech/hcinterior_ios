<?php
$mysqli = new mysqli('localhost', 'root', '', 'hcinterior_crm');
$res = $mysqli->query("DESCRIBE tbl_lead_status");
if ($res) {
    while ($r = $res->fetch_assoc()) {
        echo "{$r['Field']} | {$r['Type']}\n";
    }
    $res2 = $mysqli->query("SELECT * FROM tbl_lead_status");
    while ($r = $res2->fetch_assoc()) {
        print_r($r);
    }
} else {
    echo "tbl_lead_status not found: " . $mysqli->error . "\n";
}
