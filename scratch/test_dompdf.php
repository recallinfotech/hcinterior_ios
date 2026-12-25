<?php
require_once 'crm.hcinterior.in/vendor/autoload.php';

$options = new \Dompdf\Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', true);

$dompdf = new \Dompdf\Dompdf($options);
$dompdf->loadHtml('<h1>Test Demand Letter</h1>');
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$output = $dompdf->output();
echo "PDF rendered successfully! Length: " . strlen($output) . " bytes\n";
