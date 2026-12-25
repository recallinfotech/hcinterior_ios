<?php
require_once 'crm.hcinterior.in/vendor/autoload.php';

$conn = new mysqli('localhost', 'root', '', 'hcinterior_crm');
$payment_id = 1045;
$payment = (object)$conn->query("SELECT * FROM tbl_client_payment_record WHERE id = $payment_id")->fetch_assoc();
$client_id = $payment->client_id;
$client_details = (object)$conn->query("SELECT * FROM tbl_client WHERE client_id = $client_id")->fetch_assoc();
$latest_proposal = (object)$conn->query("SELECT * FROM proposals WHERE client_id = $client_id ORDER BY id DESC LIMIT 1")->fetch_assoc();
$paid_row = $conn->query("SELECT SUM(paid_amount) as total_paid FROM tbl_client_payment_record WHERE client_id = $client_id")->fetch_assoc();

$total_amount = !empty($latest_proposal) ? (float)$latest_proposal->totalToBePaid : 0;
$total_paid = !empty($paid_row) ? (float)$paid_row['total_paid'] : 0;
$balance_amount = $total_amount - $total_paid;

ob_start();
include 'crm.hcinterior.in/application/views/admin/client/details/payment_receipt_pdf.php';
$html = ob_get_clean();

$options = new \Dompdf\Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', true);

$dompdf = new \Dompdf\Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$pdf_output = $dompdf->output();
file_put_contents('scratch/test_receipt_output.pdf', $pdf_output);
echo "SUCCESS! Rendered Receipt PDF size: " . strlen($pdf_output) . " bytes\n";
echo "PAGE COUNT: " . $dompdf->getCanvas()->get_page_count() . "\n";
