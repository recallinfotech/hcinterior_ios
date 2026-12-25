<?php
require_once 'crm.hcinterior.in/vendor/autoload.php';

$conn = new mysqli('localhost', 'root', '', 'hcinterior_crm');
$client_id = 647;
$client_details = (object)$conn->query("SELECT * FROM tbl_client WHERE client_id = $client_id")->fetch_assoc();
$latest_proposal = (object)$conn->query("SELECT * FROM proposals WHERE client_id = $client_id ORDER BY id DESC LIMIT 1")->fetch_assoc();
$paid_row = $conn->query("SELECT SUM(paid_amount) as total_paid FROM tbl_client_payment_record WHERE client_id = $client_id")->fetch_assoc();

$total_amount = (float)$latest_proposal->totalToBePaid;
$total_paid = (float)$paid_row['total_paid'];

$target_index = 1;
$milestones = [
    ['title' => 'Advance', 'percent' => 10, 'status' => 'Done'],
    ['title' => 'After designer visit', 'percent' => 10, 'status' => 'Pending'],
    ['title' => 'Before validation of site', 'percent' => 40, 'status' => 'Pending'],
    ['title' => 'Before start of site work', 'percent' => 20, 'status' => 'Pending'],
    ['title' => 'Before Dispatch', 'percent' => 20, 'status' => 'Pending'],
];
$target_stage = $milestones[$target_index];

$prev_percent = 10;
$prev_expected = round(($total_amount * $prev_percent) / 100, 2);
$diff_amount   = round($prev_expected - $total_paid, 2);
$stage_percent = (float)$target_stage['percent'];
$stage_amount  = round(($total_amount * $stage_percent) / 100, 2);
$demand_amount = round($stage_amount + $diff_amount, 2);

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

$pdf_output = $dompdf->output();
file_put_contents('scratch/test_dl_output.pdf', $pdf_output);
echo "SUCCESS! Rendered PDF size: " . strlen($pdf_output) . " bytes\n";
echo "PAGE COUNT: " . $dompdf->getCanvas()->get_page_count() . "\n";
