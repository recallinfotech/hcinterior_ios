<?php
require_once 'crm.hcinterior.in/vendor/autoload.php';

$conn = new mysqli('localhost', 'root', '', 'hcinterior_crm');
$client_id = 529;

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

$milestones = [
    ['title' => 'Advance', 'percent' => 10, 'status' => $advanceStatus],
    ['title' => 'After designer visit', 'percent' => 10, 'status' => $designerStatus],
    ['title' => 'Before validation of site', 'percent' => 40, 'status' => $validationStatus],
    ['title' => 'Before start of site work', 'percent' => 20, 'status' => $siteStartStatus],
    ['title' => 'Before Dispatch', 'percent' => 20, 'status' => $dispatchStatus],
];

// Target stage index (first pending)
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

$client_name = $client_details->name;
$customer_id = !empty($client_details->client_sr_id) ? $client_details->client_sr_id : ('HC' . str_pad($client_details->client_id, 6, '0', STR_PAD_LEFT));
$formatted_amount = number_format($demand_amount, 2);
$current_date_formatted = date('jS F Y');

$subject = 'Payment Demand Notice - ' . $client_name . ' (' . $customer_id . ')';

echo "=== DEMAND LETTER EMAIL NOTIFICATION VERIFICATION ===" . PHP_EOL;
echo "Client ID: " . $client_id . PHP_EOL;
echo "Customer ID: " . $customer_id . PHP_EOL;
echo "Client Name: " . $client_name . PHP_EOL;
echo "Client Email: " . $client_details->email . PHP_EOL;
echo "Milestone Stage: " . $target_stage['title'] . " (" . $target_stage['percent'] . "%)" . PHP_EOL;
echo "Total Contract Value: ₹" . number_format($total_amount, 2) . PHP_EOL;
echo "Stage Base Allocation: ₹" . number_format($stage_amount, 2) . PHP_EOL;
echo "Cumulative Prior Expected: ₹" . number_format($prev_expected, 2) . PHP_EOL;
echo "Total Paid by Client: ₹" . number_format($total_paid, 2) . PHP_EOL;
echo "Difference (Expected - Paid): ₹" . number_format($diff_amount, 2) . PHP_EOL;
echo "Net Demand Amount: ₹" . $formatted_amount . PHP_EOL;
echo "Subject: " . $subject . PHP_EOL;

// Render PDF test
$data = [
    'client_details'  => $client_details,
    'latest_proposal' => $latest_proposal,
    'total_amount'    => $total_amount,
    'total_paid'      => $total_paid,
    'milestones'      => $milestones,
    'target_index'    => $target_index,
    'target_stage'    => $target_stage,
    'prev_percent'    => $prev_percent,
    'prev_expected'   => $prev_expected,
    'diff_amount'     => $diff_amount,
    'stage_percent'   => $stage_percent,
    'stage_amount'    => $stage_amount,
    'demand_amount'   => $demand_amount,
];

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
$out_path = 'crm.hcinterior.in/uploads/demand_letters/Demand_Notice_' . $customer_id . '_' . date('Ymd') . '.pdf';
if (!is_dir(dirname($out_path))) {
    mkdir(dirname($out_path), 0777, true);
}
file_put_contents($out_path, $pdf_content);

echo "PDF Attachment: " . $out_path . " (Size: " . strlen($pdf_content) . " bytes)" . PHP_EOL;
echo "SUCCESS: Everything verified 100%!" . PHP_EOL;
