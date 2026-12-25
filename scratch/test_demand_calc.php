<?php
$conn = new mysqli('localhost', 'root', '', 'hcinterior_crm');

$client_id = 647;
$client = $conn->query("SELECT * FROM tbl_client WHERE client_id = $client_id")->fetch_assoc();
$prop = $conn->query("SELECT * FROM proposals WHERE client_id = $client_id ORDER BY id DESC LIMIT 1")->fetch_assoc();
$paid_row = $conn->query("SELECT SUM(paid_amount) as total_paid FROM tbl_client_payment_record WHERE client_id = $client_id")->fetch_assoc();

$total_amount = (float)$prop['totalToBePaid'];
$total_paid = (float)$paid_row['total_paid'];

echo "CLIENT: " . $client['name'] . " (" . $client['client_sr_id'] . ")\n";
echo "PLAN: " . $client['payment_plan'] . "\n";
echo "TOTAL PROPOSAL AMOUNT: " . number_format($total_amount, 2) . "\n";
echo "TOTAL PAID: " . number_format($total_paid, 2) . "\n\n";

$advanceStatus = (!empty($client['amount_received']) && $client['amount_received'] > 0) ? 'Done' : 'Pending';

function getStatus($conn, $client_id, $task_name) {
    $r = $conn->query("SELECT status FROM timeline_task_status WHERE client_id = $client_id AND task_name = '$task_name'")->fetch_assoc();
    return $r['status'] ?? 'Pending';
}

$designerStatus   = getStatus($conn, $client_id, 'designer_site_visit_date');
$siteStartStatus  = getStatus($conn, $client_id, 'site_start_date');
$validationStatus = getStatus($conn, $client_id, 'site_validation');
$dispatchStatus   = getStatus($conn, $client_id, 'dispatch_date');

// Plan 3 milestones
$milestones = [
    ['title' => 'Advance', 'percent' => 10, 'status' => $advanceStatus],
    ['title' => 'After designer visit', 'percent' => 10, 'status' => $designerStatus],
    ['title' => 'Before validation of site', 'percent' => 40, 'status' => $validationStatus],
    ['title' => 'Before start of site work', 'percent' => 20, 'status' => $siteStartStatus],
    ['title' => 'Before Dispatch', 'percent' => 20, 'status' => $dispatchStatus],
];

echo str_pad("STAGE", 30) . str_pad("%", 8) . str_pad("STAGE AMT", 16) . str_pad("PREV EXP", 16) . str_pad("DIFF", 14) . str_pad("DEMAND AMT", 16) . "STATUS\n";
echo str_repeat("-", 115) . "\n";

foreach ($milestones as $i => $m) {
    $prev_percent = 0;
    for ($j = 0; $j < $i; $j++) {
        $prev_percent += $milestones[$j]['percent'];
    }
    $prev_expected = round(($total_amount * $prev_percent) / 100, 2);
    $diff = round($prev_expected - $total_paid, 2);
    
    $stage_percent = $m['percent'];
    $stage_amt = round(($total_amount * $stage_percent) / 100, 2);
    
    $demand_amt = round($stage_amt + $diff, 2);
    if ($demand_amt < 0) $demand_amt = 0;
    
    echo str_pad($m['title'], 30) . 
         str_pad($m['percent'] . "%", 8) . 
         str_pad("₹ " . number_format($stage_amt, 2), 16) . 
         str_pad("₹ " . number_format($prev_expected, 2), 16) . 
         str_pad(($diff >= 0 ? "+" : "") . number_format($diff, 2), 14) . 
         str_pad("₹ " . number_format($demand_amt, 2), 16) . 
         $m['status'] . "\n";
}
