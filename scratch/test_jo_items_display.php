<?php
$conn = new mysqli('localhost', 'root', '', 'hcinterior_crm');
$res = $conn->query("
    SELECT jo.*, c.client_id, c.client_sr_id, c.name as client_name, v.vendor_name, v.phone as vendor_phone, p.ref_no as proposal_ref_no
    FROM job_orders jo
    LEFT JOIN tbl_client c ON c.client_id = jo.client_id
    LEFT JOIN vendor v ON v.Id = jo.vendor_id
    LEFT JOIN proposals p ON p.id = jo.proposal_id
    ORDER BY jo.job_order_id DESC
");
$job_orders = [];
while ($row = $res->fetch_object()) {
    $job_orders[] = $row;
}
if (!empty($job_orders)) {
    $jo_ids = array_map(function($o) { return $o->job_order_id; }, $job_orders);
    $in_str = implode(',', $jo_ids);
    $items_res = $conn->query("SELECT job_order_id, item_name, qty, unit_type FROM job_order_items WHERE job_order_id IN ($in_str)");
    $jo_items_map = [];
    while ($it = $items_res->fetch_object()) {
        $jo_items_map[$it->job_order_id][] = $it;
    }
    foreach ($job_orders as $ord) {
        $ord->items_list = isset($jo_items_map[$ord->job_order_id]) ? $jo_items_map[$ord->job_order_id] : [];
    }
}

foreach ($job_orders as $ord) {
    echo "JO #" . $ord->job_order_no . " (" . intval($ord->total_items) . " items):\n";
    foreach ($ord->items_list as $it) {
        echo "  - " . $it->item_name . " (" . $it->qty . " " . $it->unit_type . ")\n";
    }
}
