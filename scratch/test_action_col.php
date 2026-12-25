<?php
$conn = new mysqli('localhost', 'root', '', 'hcinterior_crm');
$payment = $conn->query("SELECT * FROM tbl_client_payment_record WHERE client_id = 529 LIMIT 1")->fetch_object();
$client_id = 529;
$client_details = (object)['client_id' => 529, 'name' => 'Test'];
$user_type = 1;
function base_url($path = '') { return 'http://localhost/hc_interior_live/crm.hcinterior.in/' . $path; }
function check_permission($p) { return true; }
function config_item($k) { return 'Y-m-d'; }

ob_start();
?>
<td style="white-space: nowrap; min-width: 180px; text-align: right; vertical-align: middle;">
    <div style="display: inline-flex; align-items: center; justify-content: flex-end; gap: 6px;">
        <?php if($user_type == 1  || check_permission('payment_records_edit')) { ?>
            <a href="<?= base_url('admin/client/details/' . $client_details->client_id . '/payment_record/' . $payment->id) ?>" 
               class="btn btn-xs btn-primary" 
               title="Edit Payment"
               style="border-radius: 4px; padding: 4px 8px; font-weight: 600;">
                <i class="fa fa-pencil-square-o"></i> Edit
            </a>
        <?php } ?>
        <a href="<?= base_url('admin/client/payment_receipt_pdf/' . $payment->id) ?>" 
           target="_blank" 
           class="btn btn-xs btn-success" 
           style="border-radius: 4px; padding: 4px 10px; font-weight: 600; white-space: nowrap; background-color: #10b981; border-color: #059669;" 
           title="Generate Payment Receipt PDF">
            <i class="fa fa-file-text-o"></i> Generate Receipt
        </a>
    </div>
</td>
<?php
$html = ob_get_clean();
echo $html . PHP_EOL;
