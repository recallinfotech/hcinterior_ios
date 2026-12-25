<?php
require_once 'crm.hcinterior.in/vendor/autoload.php';

$conn = new mysqli('localhost', 'root', '', 'hcinterior_crm');
$client_id = 647;

$client_details = (object)$conn->query("SELECT * FROM tbl_client WHERE client_id = $client_id")->fetch_assoc();
$latest_proposal = (object)$conn->query("SELECT * FROM proposals WHERE client_id = $client_id ORDER BY id DESC LIMIT 1")->fetch_assoc();
$paid_row = $conn->query("SELECT SUM(paid_amount) as total_paid FROM tbl_client_payment_record WHERE client_id = $client_id")->fetch_assoc();

$total_amount = !empty($latest_proposal) ? (float)$latest_proposal->totalToBePaid : 0;
$total_paid = !empty($paid_row) ? (float)$paid_row['total_paid'] : 0;

$getTaskStatus = function($task_name) use ($conn, $client_id) {
    $row = $conn->query("SELECT status FROM timeline_task_status WHERE client_id = $client_id AND task_name = '$task_name'")->fetch_assoc();
    return $row['status'] ?? 'Pending';
};

$advanceStatus    = (!empty($client_details->amount_received) && $client_details->amount_received > 0) ? 'Done' : 'Pending';
$designerStatus   = $getTaskStatus('designer_site_visit_date');
$siteStartStatus  = $getTaskStatus('site_start_date');
$validationStatus = $getTaskStatus('site_validation');
$dispatchStatus   = $getTaskStatus('dispatch_date');

$plan = trim($client_details->payment_plan);

$milestones = [
    ['title' => 'Advance', 'percent' => 10, 'status' => $advanceStatus],
    ['title' => 'After designer visit', 'percent' => 10, 'status' => $designerStatus],
    ['title' => 'Before validation of site', 'percent' => 40, 'status' => $validationStatus],
    ['title' => 'Before start of site work', 'percent' => 20, 'status' => $siteStartStatus],
    ['title' => 'Before Dispatch', 'percent' => 20, 'status' => $dispatchStatus],
];

// Determine target stage index (first non-done)
$target_index = 0;
foreach ($milestones as $k => $m) {
    if ($m['status'] != 'Done') {
        $target_index = $k;
        break;
    }
}

$target_stage = $milestones[$target_index];

$prev_percent = 0;
for ($j = 0; $j < $target_index; $j++) {
    $prev_percent += (float)$milestones[$j]['percent'];
}
$prev_expected = round(($total_amount * $prev_percent) / 100, 2);
$diff_amount   = round($prev_expected - $total_paid, 2);
$stage_percent = (float)$target_stage['percent'];
$stage_amount  = round(($total_amount * $stage_percent) / 100, 2);
$demand_amount = round($stage_amount + $diff_amount, 2);
if ($demand_amount < 0) {
    $demand_amount = 0;
}

echo "=== CLIENT 647 DEMAND LETTER VERIFICATION ===\n";
echo "Active Stage Index: " . $target_index . "\n";
echo "Active Stage Title: " . $target_stage['title'] . " (" . $target_stage['percent'] . "%)\n";
echo "Total Proposal Value: ₹ " . number_format($total_amount, 2) . "\n";
echo "Stage Amount (10%): ₹ " . number_format($stage_amount, 2) . "\n";
echo "Expected Up to Previous Stage: ₹ " . number_format($prev_expected, 2) . "\n";
echo "Total Paid: ₹ " . number_format($total_paid, 2) . "\n";
echo "Difference (Expected - Paid): " . ($diff_amount < 0 ? "- ₹ " . number_format(abs($diff_amount), 2) : "+ ₹ " . number_format($diff_amount, 2)) . "\n";
echo "NET DEMAND AMOUNT: ₹ " . number_format($demand_amount, 2) . "\n";

ob_start();
include 'crm.hcinterior.in/application/views/admin/client/details/demand_letter_pdf.php';
$html = ob_get_clean();

$options = new \Dompdf\Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', true);

$dompdf = new \Dompdf\Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$pdf_content = $dompdf->output();
echo "Rendered PDF size: " . strlen($pdf_content) . " bytes\n";
echo "Rendered PDF page count: " . $dompdf->getCanvas()->get_page_count() . " page(s)\n";

if ($demand_amount == 113129.54 && $diff_amount == -35.23) {
    echo ">>> CALCULATION VERIFIED 100% MATCH WITH USER REQUEST! <<<\n";
} else {
    echo ">>> MISMATCH: check calculation! <<<\n";
}
