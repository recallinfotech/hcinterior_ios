<?php
define('BASEPATH', 'dummy');
function base_url($path = '') { return 'http://localhost/hc_interior_live/crm.hcinterior.in/' . $path; }
function lang($key) { return $key; }
function config_item($key) { return 'd M Y'; }
function message_box($type) { return ''; }

$conn = new mysqli('localhost', 'root', '', 'hcinterior_crm');
$payments_query = $conn->query("
    SELECT 
        p.*,
        l.lead_name,
        l.mobile,
        l.city,
        ls.lead_status,
        u_cr.username AS created_by_username,
        u_ap.username AS approved_by_username,
        u_rj.username AS rejected_by_username,
        prop.ref_no AS boq_ref_no,
        prop.grand_total AS boq_grand_total
    FROM tbl_client_lead_payment p
    LEFT JOIN tbl_leads l ON l.leads_id = p.lead_id
    LEFT JOIN tbl_lead_status ls ON ls.lead_status_id = l.lead_status_id
    LEFT JOIN tbl_users u_cr ON u_cr.user_id = p.created_by
    LEFT JOIN tbl_users u_ap ON u_ap.user_id = p.approved_by
    LEFT JOIN tbl_users u_rj ON u_rj.user_id = p.rejected_by
    LEFT JOIN proposals prop ON prop.id = p.proposal_id
    ORDER BY p.id DESC
");
$payments = [];
if ($payments_query) {
    while ($row = $payments_query->fetch_object()) {
        $payments[] = $row;
    }
}
$leads_with_payments = [];
$stats = (object)[
    'total_count' => count($payments),
    'pending_count' => 0,
    'approved_count' => 0,
    'rejected_count' => 0,
    'total_amount' => 0,
    'unique_leads' => 0
];
$selected_lead_id = '';
$selected_status = '';
$search_query = '';

ob_start();
include 'crm.hcinterior.in/application/views/admin/lead_payments/manage_lead_payments.php';
$html = ob_get_clean();
echo 'Length of rendered HTML: ' . strlen($html) . PHP_EOL;
echo 'Has PAYMENT DETAILS in table header: ' . (strpos($html, '>PAYMENT DETAILS<') !== false || strpos($html, '>Payment Details<') !== false ? 'YES' : 'NO') . PHP_EOL;
echo 'Has QUOTATION REF in table header: ' . (strpos($html, '>QUOTATION REF<') !== false || strpos($html, '>Quotation Ref<') !== false ? 'YES' : 'NO') . PHP_EOL;
echo 'Has Action column: ' . (strpos($html, 'Actions') !== false ? 'YES' : 'NO') . PHP_EOL;
echo 'Has Reject modal: ' . (strpos($html, 'rejectPaymentModal') !== false ? 'YES' : 'NO') . PHP_EOL;
echo 'Has View modal: ' . (strpos($html, 'viewPaymentModal') !== false ? 'YES' : 'NO') . PHP_EOL;
