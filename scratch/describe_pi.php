<?php
$conn = new mysqli('localhost', 'root', '', 'hcinterior_crm');
$r = $conn->query("DESCRIBE proposal_items");
while($row = $r->fetch_assoc()) {
    echo "{$row['Field']} | {$row['Type']}\n";
}
