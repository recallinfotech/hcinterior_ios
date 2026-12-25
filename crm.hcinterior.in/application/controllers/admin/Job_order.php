<?php

if (!defined('BASEPATH'))
    exit('No direct script access allowed');

class Job_order extends Admin_Controller
{
    private $menu_id;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('job_order_model');
        $this->load->model('vendor_model');
        $this->menu_id = get_any_field('tbl_menu', array('link' => 'admin/job_order'), 'menu_id');
        if (empty($this->menu_id)) {
            $this->menu_id = 226;
        }
    }

    public function index()
    {
        redirect('admin/client/job_order_list');
    }

    public function jobOrderList()
    {
        if ($this->input->is_ajax_request()) {
            $this->load->model('datatables');
            $this->datatables->table = 'job_orders';

            $this->datatables->join_table = array('vendor', 'proposals', 'tbl_client');
            $this->datatables->join_where = array(
                'vendor.Id = job_orders.vendor_id',
                'proposals.id = job_orders.proposal_id',
                'tbl_client.client_id = job_orders.client_id'
            );

            $this->datatables->select = array(
                'job_orders.*',
                'vendor.vendor_name',
                'vendor.phone as vendor_phone',
                'proposals.ref_no as proposal_ref_no',
                'tbl_client.client_id',
                'tbl_client.client_sr_id',
                'tbl_client.name as client_name'
            );

            $main_column = array(
                'job_orders.job_order_no',
                'tbl_client.name',
                'proposals.ref_no',
                'vendor.vendor_name',
                'job_orders.total_items',
                'job_orders.total_amount',
                'job_orders.order_date',
                'job_orders.delivery_date',
                'job_orders.status'
            );

            $action_array = array('job_orders.job_order_id');
            $result = array_merge($main_column, $action_array);
            $this->datatables->column_order = $result;
            $this->datatables->column_search = array(
                'job_orders.job_order_no',
                'tbl_client.name',
                'tbl_client.client_sr_id',
                'proposals.ref_no',
                'vendor.vendor_name',
                'job_orders.status'
            );

            $this->datatables->order = array('job_orders.job_order_id' => 'desc');

            $fetch_data = make_datatables();

            $data = array();

            $edited = can_action($this->menu_id, 'edited');
            $deleted = can_action($this->menu_id, 'deleted');

            foreach ($fetch_data as $_key => $v_items) {
                $sub_array = array();

                // Job Order No
                $is_add = (strpos($v_items->job_order_no, '/A') !== false);
                $jo_link = '<a href="' . base_url('admin/job_order/view_order/' . $v_items->job_order_id) . '" class="text-bold text-info" title="' . lang('view') . '">' . htmlspecialchars($v_items->job_order_no) . '</a>';
                if ($is_add) {
                    $jo_link .= '<br><span class="label" style="background:#7c3aed; color:#fff; font-size:10px; font-weight:700;"><i class="fa fa-plus-circle"></i> Additional</span>';
                }
                $sub_array[] = $jo_link;

                // Client & Proposal (Only Client ID & Name, NO phone, NO address)
                $cid = !empty($v_items->client_sr_id) ? $v_items->client_sr_id : (!empty($v_items->client_id) ? '#' . $v_items->client_id : '');
                $client_info = '';
                if (!empty($cid)) {
                    $client_info .= '<span class="label label-default" style="font-size:11px;">' . htmlspecialchars($cid) . '</span> ';
                }
                $client_info .= '<span class="text-bold">' . htmlspecialchars($v_items->client_name) . '</span>';
                if (!empty($v_items->proposal_ref_no)) {
                    $client_info .= '<br><small class="text-muted"><i class="fa fa-file-text-o"></i> ' . htmlspecialchars($v_items->proposal_ref_no) . '</small>';
                }
                $sub_array[] = $client_info;

                // Vendor
                $vendor_info = '<span class="text-bold">' . htmlspecialchars($v_items->vendor_name) . '</span>';
                if (!empty($v_items->vendor_phone)) {
                    $vendor_info .= '<br><small class="text-muted"><i class="fa fa-phone"></i> ' . htmlspecialchars($v_items->vendor_phone) . '</small>';
                }
                $sub_array[] = $vendor_info;

                // Total Items
                $sub_array[] = '<span style="display:inline-block; padding:4px 10px; font-size:11px; font-weight:700; border-radius:12px; background-color:#e0f2fe; color:#0369a1; border:1px solid #bae6fd;">' . intval($v_items->total_items) . ' items</span>';

                // Total Amount
                $sub_array[] = '₹ ' . number_format($v_items->total_amount, 2);

                // Order Date & Delivery Date
                $sub_array[] = !empty($v_items->order_date) ? display_date($v_items->order_date) : '-';
                $sub_array[] = !empty($v_items->delivery_date) ? display_date($v_items->delivery_date) : '-';

                // Status: Pending, Completed, Cancelled
                $st = strtolower($v_items->status);
                if ($st == 'completed') {
                    $badge = 'label-success';
                } elseif ($st == 'cancelled') {
                    $badge = 'label-danger';
                } else {
                    $badge = 'label-warning';
                }
                $sub_array[] = '<span class="label ' . $badge . '">' . ucfirst(str_replace('_', ' ', $v_items->status)) . '</span>';

                // Action
                $action = '<a href="' . base_url('admin/job_order/view_order/' . $v_items->job_order_id) . '" class="btn btn-info btn-xs mr-xs" title="' . lang('view') . ' / ' . lang('print') . '"><i class="fa fa-print"></i></a> ';

                if (!empty($edited)) {
                    $action .= '<a href="javascript:void(0)" class="btn btn-primary btn-xs mr-xs open-status-modal" data-id="' . $v_items->job_order_id . '" data-status="' . $v_items->status . '" title="Change Status"><i class="fa fa-pencil"></i></a> ';
                }

                $can_update_jo = ($user_type == 1 || check_permission('update_qty_and_assign_vendor') || check_permission('job_order_create'));
                if (!empty($can_update_jo)) {
                    $action .= '<a href="' . base_url('admin/job_order/edit_order/' . $v_items->job_order_id) . '" class="btn btn-warning btn-xs mr-xs" title="Update Qty and Assign Vendor"><i class="fa fa-edit"></i></a> ';
                }

                if (!empty($deleted)) {
                    $action .= ajax_anchor(base_url("admin/job_order/delete_order/$v_items->job_order_id"), "<i class='btn btn-xs btn-danger fa fa-trash-o'></i>", array("class" => "", "title" => lang('delete'), "data-fade-out-on-success" => "#table_" . $_key, "data-closest-target" => "tr")) . ' ';
                }

                $sub_array[] = $action;
                $data[] = $sub_array;
            }
            render_table($data);
        } else {
            redirect('admin/dashboard');
        }
    }

    public function select_boq()
    {
        $data['title'] = lang('select_boq');
        $data['active'] = 2;

        // Fetch ONLY the latest proposals per client (older quotations excluded)
        $sql = "SELECT p.id as proposal_id, p.ref_no, p.proposal_date, p.grand_total, p.totalToBePaid, p.status, c.client_id, c.client_sr_id, c.name as client_name
                FROM (
                    SELECT MAX(id) as max_id
                    FROM proposals
                    WHERE client_id IS NOT NULL AND client_id > 0
                    GROUP BY client_id
                ) latest
                JOIN proposals p ON p.id = latest.max_id
                JOIN tbl_client c ON c.client_id = p.client_id
                ORDER BY p.id DESC";
        $data['proposals'] = $this->db->query($sql)->result();

        $data['subview'] = $this->load->view('admin/job_order/select_boq', $data, TRUE);
        $this->load->view('admin/_layout_main', $data);
    }

    public function create($proposal_id = NULL)
    {
        $user_type = $this->session->userdata('user_type');
        if ($user_type != 1 && !check_permission('job_order_create')) {
            set_message('error', 'You do not have permission to create Job Orders.');
            redirect('admin/client/job_order_list');
            return;
        }

        if (empty($proposal_id) || !is_numeric($proposal_id)) {
            redirect('admin/job_order/select_boq');
        }

        $proposal_data = $this->job_order_model->get_proposal_with_items($proposal_id);
        if (empty($proposal_data) || empty($proposal_data['proposal'])) {
            set_message('error', 'Proposal not found');
            redirect('admin/job_order');
        }

        // Enforce rule: Job Orders can ONLY be created on the LATEST proposal/quotation!
        $is_latest = $this->job_order_model->is_latest_proposal($proposal_id);
        if ($is_latest !== true && !empty($is_latest)) {
            set_message('warning', 'Job Orders cannot be created on an old quotation. Redirected to the latest quotation (' . $is_latest->ref_no . ').');
            redirect('admin/job_order/create/' . $is_latest->id);
            return;
        }

        $data['title'] = lang('create_job_order');
        $data['proposal'] = $proposal_data['proposal'];
        $data['client'] = $proposal_data['client'];
        $data['items'] = $proposal_data['items'];
        $data['ordered_map'] = $proposal_data['ordered_map'];

        // Vendors list
        $data['vendors'] = $this->db->order_by('vendor_name', 'asc')->get('vendor')->result();

        // Upcoming Job Order Number preview
        $preview_client_id = !empty($proposal_data['client']->client_id) ? $proposal_data['client']->client_id : $proposal_data['proposal']->client_id;
        $data['next_job_order_no'] = $this->job_order_model->generate_job_order_no($preview_client_id);

        // Previous job orders for this proposal
        $data['existing_orders'] = $this->db->select('jo.*, v.vendor_name')
            ->from('job_orders jo')
            ->join('vendor v', 'v.Id = jo.vendor_id', 'left')
            ->where('jo.proposal_id', $proposal_id)
            ->order_by('jo.job_order_id', 'desc')
            ->get()
            ->result();

        $data['subview'] = $this->load->view('admin/job_order/create_job_order', $data, TRUE);
        $this->load->view('admin/_layout_main', $data);
    }

    public function get_next_order_no_ajax()
    {
        $proposal_id = $this->input->post('proposal_id', TRUE);
        $client_id   = $this->input->post('client_id', TRUE);
        $vendor_id   = $this->input->post('vendor_id', TRUE);

        $info = $this->job_order_model->check_additional_order_info($proposal_id, $vendor_id, $client_id);

        echo json_encode(array(
            'status' => 'success',
            'is_additional' => !empty($info['is_additional']),
            'job_order_no' => $info['job_order_no'],
            'base_job_order_no' => $info['base_job_order_no'],
            'additional_seq' => $info['additional_seq']
        ));
        exit();
    }

    public function save_job_order()
    {
        $user_type = $this->session->userdata('user_type');
        if ($user_type != 1 && !check_permission('job_order_create')) {
            set_message('error', 'You do not have permission to create Job Orders.');
            redirect('admin/client/job_order_list');
            return;
        }

        $proposal_id = $this->input->post('proposal_id', TRUE);
        $client_id = $this->input->post('client_id', TRUE);
        $vendor_id = $this->input->post('vendor_id', TRUE);
        $order_title = $this->input->post('order_title', TRUE);
        $order_date = $this->input->post('order_date', TRUE);
        $delivery_date = $this->input->post('delivery_date', TRUE);
        $notes = $this->input->post('notes', TRUE);
        $items_post = $this->input->post('items', TRUE);

        if (empty($proposal_id)) {
            set_message('error', 'Invalid Proposal');
            redirect('admin/job_order');
        }

        // Enforce rule: Job Orders can ONLY be created on the LATEST proposal/quotation!
        $is_latest = $this->job_order_model->is_latest_proposal($proposal_id);
        if ($is_latest !== true && !empty($is_latest)) {
            set_message('error', 'Job Orders cannot be created on an old quotation. Please use the latest quotation (' . $is_latest->ref_no . ').');
            redirect('admin/job_order/create/' . $is_latest->id);
            return;
        }

        if (empty($vendor_id)) {
            set_message('error', 'Please select a vendor');
            redirect('admin/job_order/create/' . $proposal_id);
        }

        // 1. Process selected BOQ items
        $selected_items = array();
        $total_amount = 0;
        if (!empty($items_post) && is_array($items_post)) {
            foreach ($items_post as $pi_id => $item) {
                if (!empty($item['selected']) && $item['selected'] == 1) {
                    $qty = !empty($item['qty']) ? floatval($item['qty']) : 0;
                    $rate = !empty($item['rate']) ? floatval($item['rate']) : 0;
                    $item_total = $qty * $rate;
                    $item['computed_total'] = $item_total;
                    $selected_items[] = $item;
                    $total_amount += $item_total;
                }
            }
        }

        // 2. Process Custom / Additional items (optional)
        $custom_items_post = $this->input->post('custom_items', TRUE);
        $valid_custom_items = array();
        if (!empty($custom_items_post) && is_array($custom_items_post)) {
            foreach ($custom_items_post as $c_item) {
                $item_name = !empty($c_item['item_name']) ? trim($c_item['item_name']) : '';
                $qty = !empty($c_item['qty']) ? floatval($c_item['qty']) : 0;
                $rate = !empty($c_item['rate']) ? floatval($c_item['rate']) : 0;
                if (!empty($item_name) && $qty > 0) {
                    $c_total = $qty * $rate;
                    $c_item['computed_total'] = $c_total;
                    $valid_custom_items[] = $c_item;
                    $total_amount += $c_total;
                }
            }
        }

        $total_items_count = count($selected_items) + count($valid_custom_items);

        if ($total_items_count === 0) {
            set_message('error', 'Please select at least one item from the BOQ or add a custom item');
            redirect('admin/job_order/create/' . $proposal_id);
            return;
        }

        // Generate Job Order No (regular or additional e.g. JO/HC101908/3/A1)
        $job_order_no = $this->job_order_model->generate_job_order_no($client_id, $proposal_id, $vendor_id);
        $is_additional = (strpos($job_order_no, '/A') !== false);
        $order_type_label = $is_additional ? 'Additional Job Order' : 'Job Order';

        // Insert job_orders
        $order_data = array(
            'job_order_no' => $job_order_no,
            'proposal_id' => $proposal_id,
            'client_id' => $client_id,
            'vendor_id' => $vendor_id,
            'order_title' => $order_title,
            'order_date' => !empty($order_date) ? $order_date : date('Y-m-d'),
            'delivery_date' => !empty($delivery_date) ? $delivery_date : NULL,
            'total_items' => $total_items_count,
            'total_amount' => $total_amount,
            'status' => 'pending',
            'notes' => $notes,
            'created_by' => $this->session->userdata('user_id'),
            'created_at' => date('Y-m-d H:i:s')
        );

        $this->db->insert('job_orders', $order_data);
        $job_order_id = $this->db->insert_id();

        // Insert BOQ items
        foreach ($selected_items as $s_item) {
            $jo_desc = !empty($s_item['jo_description']) ? $s_item['jo_description'] : NULL;
            if (empty($jo_desc)) {
                if (!empty($s_item['item_id'])) {
                    $matched_si = $this->db->where('saved_items_id', $s_item['item_id'])->get('tbl_saved_items')->row();
                    if (!empty($matched_si) && !empty($matched_si->jo_description)) {
                        $jo_desc = $matched_si->jo_description;
                    }
                }
                if (empty($jo_desc) && !empty($s_item['item_name'])) {
                    $matched_si = $this->db->where('item_name', trim($s_item['item_name']))->get('tbl_saved_items')->row();
                    if (!empty($matched_si) && !empty($matched_si->jo_description)) {
                        $jo_desc = $matched_si->jo_description;
                    }
                }
            }

            $item_data = array(
                'job_order_id' => $job_order_id,
                'proposal_id' => $proposal_id,
                'proposal_item_id' => $s_item['proposal_item_id'],
                'location_name' => $s_item['location_name'] ?? NULL,
                'floor_id' => !empty($s_item['floor_id']) ? $s_item['floor_id'] : NULL,
                'item_id' => !empty($s_item['item_id']) ? $s_item['item_id'] : NULL,
                'item_name' => $s_item['item_name'],
                'description' => !empty($jo_desc) ? $jo_desc : ($s_item['description'] ?? NULL),
                'jo_description' => $jo_desc,
                'unit_type' => $s_item['unit_type'] ?? NULL,
                'boq_qty' => !empty($s_item['boq_qty']) ? floatval($s_item['boq_qty']) : 0,
                'qty' => !empty($s_item['qty']) ? floatval($s_item['qty']) : 0,
                'rate' => !empty($s_item['rate']) ? floatval($s_item['rate']) : 0,
                'total_amount' => $s_item['computed_total'],
                'created_at' => date('Y-m-d H:i:s')
            );
            $this->db->insert('job_order_items', $item_data);
        }

        // Insert Custom items
        foreach ($valid_custom_items as $c_item) {
            $custom_desc = !empty($c_item['description']) ? trim($c_item['description']) : NULL;
            $custom_data = array(
                'job_order_id' => $job_order_id,
                'proposal_id' => $proposal_id,
                'proposal_item_id' => 0,
                'location_name' => !empty($c_item['location_name']) ? trim($c_item['location_name']) : 'Custom',
                'floor_id' => NULL,
                'item_id' => NULL,
                'item_name' => trim($c_item['item_name']),
                'description' => $custom_desc,
                'jo_description' => $custom_desc,
                'unit_type' => !empty($c_item['unit_type']) ? trim($c_item['unit_type']) : 'Nos',
                'boq_qty' => 0.00,
                'qty' => floatval($c_item['qty']),
                'rate' => floatval($c_item['rate']),
                'total_amount' => $c_item['computed_total'],
                'created_at' => date('Y-m-d H:i:s')
            );
            $this->db->insert('job_order_items', $custom_data);
        }

        // Log Activity
        $activity = array(
            'user' => $this->session->userdata('user_id'),
            'module' => 'job_order',
            'module_field_id' => $job_order_id,
            'activity' => $is_additional ? 'save_additional_job_order' : 'save_job_order',
            'icon' => 'fa-cogs',
            'value1' => $job_order_no
        );
        $this->job_order_model->_table_name = 'tbl_activities';
        $this->job_order_model->_primary_key = 'activities_id';
        $this->job_order_model->save($activity);

        set_message('success', $order_type_label . ' ' . $job_order_no . ' created successfully!');
        redirect('admin/job_order/view_order/' . $job_order_id);
    }

    public function view_order($job_order_id = NULL)
    {
        if (empty($job_order_id) || !is_numeric($job_order_id)) {
            redirect('admin/job_order');
        }

        $order = $this->job_order_model->get_job_order_details($job_order_id);
        if (empty($order)) {
            set_message('error', 'Job Order not found');
            redirect('admin/job_order');
        }

        $data['title'] = 'Job Order #' . $order->job_order_no;
        $data['order'] = $order;
        $data['subview'] = $this->load->view('admin/job_order/view_job_order', $data, TRUE);
        $this->load->view('admin/_layout_main', $data);
    }

    public function proposal_orders($proposal_id = NULL)
    {
        if (empty($proposal_id) || !is_numeric($proposal_id)) {
            redirect('admin/job_order');
        }

        $proposal = $this->db->where('id', $proposal_id)->get('proposals')->row();
        if (empty($proposal)) {
            set_message('error', 'Proposal not found');
            redirect('admin/job_order');
        }

        $orders = $this->db->select('jo.*, v.vendor_name, v.phone as vendor_phone')
            ->from('job_orders jo')
            ->join('vendor v', 'v.Id = jo.vendor_id', 'left')
            ->where('jo.proposal_id', $proposal_id)
            ->order_by('jo.job_order_id', 'desc')
            ->get()
            ->result();

        $data['title'] = 'Job Orders for Proposal #' . $proposal->ref_no;
        $data['proposal'] = $proposal;
        $data['orders'] = $orders;
        $data['subview'] = $this->load->view('admin/job_order/proposal_orders', $data, TRUE);
        $this->load->view('admin/_layout_main', $data);
    }

    public function update_status()
    {
        $user_type = $this->session->userdata('user_type');
        if ($user_type != 1 && !check_permission('job_order_status') && !check_permission('job_order_create')) {
            set_message('error', 'You do not have permission to update Job Order status.');
            if (!empty($_SERVER['HTTP_REFERER'])) {
                redirect($_SERVER['HTTP_REFERER']);
            } else {
                redirect('admin/client/job_order_list');
            }
            return;
        }

        $id = $this->input->post('job_order_id', TRUE);
        $status = $this->input->post('status', TRUE);

        if (!empty($id) && !empty($status)) {
            $this->db->where('job_order_id', $id)->update('job_orders', array('status' => $status));
            set_message('success', 'Job Order status updated to ' . ucfirst($status));
        }
        if (!empty($_SERVER['HTTP_REFERER'])) {
            redirect($_SERVER['HTTP_REFERER']);
        } else {
            redirect('admin/client/job_order_list');
        }
    }

    public function delete_order($id = NULL)
    {
        $user_type = $this->session->userdata('user_type');
        $can_delete = ($user_type == 1 || check_permission('job_order_delete') || can_action($this->menu_id, 'deleted'));
        if (!empty($can_delete) && !empty($id)) {
            $order = $this->db->where('job_order_id', $id)->get('job_orders')->row();
            if (!empty($order)) {
                $this->db->where('job_order_id', $id)->delete('job_order_items');
                $this->db->where('job_order_id', $id)->delete('job_orders');

                $activity = array(
                    'user' => $this->session->userdata('user_id'),
                    'module' => 'job_order',
                    'module_field_id' => $id,
                    'activity' => 'delete_job_order',
                    'icon' => 'fa-cogs',
                    'value1' => $order->job_order_no
                );
                $this->job_order_model->_table_name = 'tbl_activities';
                $this->job_order_model->_primary_key = 'activities_id';
                $this->job_order_model->save($activity);

                $type = 'success';
                $message = 'Job order deleted successfully';
            } else {
                $type = 'error';
                $message = 'Job order not found';
            }
        } else {
            $type = 'error';
            $message = 'You do not have permission to delete this Job Order';
        }
        if ($this->input->is_ajax_request()) {
            echo json_encode(array("status" => $type, 'message' => $message));
            exit();
        } else {
            set_message($type, $message);
            if (!empty($_SERVER['HTTP_REFERER'])) {
                redirect($_SERVER['HTTP_REFERER']);
            } else {
                redirect('admin/client/job_order_list');
            }
        }
    }

    public function edit_order($id = NULL)
    {
        $this->load->helper('permission_helper');
        $user_type = $this->session->userdata('user_type');
        $can_edit = ($user_type == 1 || check_permission('update_qty_and_assign_vendor') || check_permission('job_order_create'));
        if (!$can_edit) {
            set_message('error', 'Access Denied: You do not have permission to edit Job Orders (Update Qty and Assign Vendor).');
            if (!empty($_SERVER['HTTP_REFERER'])) {
                redirect($_SERVER['HTTP_REFERER']);
            } else {
                redirect('admin/client/job_order_list');
            }
            return;
        }

        if (empty($id) || !is_numeric($id)) {
            set_message('error', 'Invalid Job Order ID');
            redirect('admin/client/job_order_list');
            return;
        }

        $order = $this->db->where('job_order_id', $id)->get('job_orders')->row();
        if (empty($order)) {
            set_message('error', 'Job Order not found');
            redirect('admin/client/job_order_list');
            return;
        }

        $data['order'] = $order;
        $data['client'] = $this->db->where('client_id', $order->client_id)->get('tbl_client')->row();
        $data['proposal'] = $this->db->where('id', $order->proposal_id)->get('proposals')->row();

        // Current items in this Job Order
        $data['order_items'] = $this->db->where('job_order_id', $id)->order_by('job_order_item_id', 'asc')->get('job_order_items')->result();

        // All Vendors
        $data['vendors'] = $this->db->order_by('vendor_name', 'asc')->get('vendor')->result();

        // Return URL & client id for redirection back
        $data['return_url'] = $this->input->get('return_url', TRUE);
        $data['return_client_id'] = $this->input->get('return_client_id', TRUE);
        if (empty($data['return_client_id']) && !empty($order->client_id)) {
            $data['return_client_id'] = $order->client_id;
        }

        $data['title'] = 'Edit Job Order - ' . $order->job_order_no;
        $data['subview'] = $this->load->view('admin/job_order/edit_job_order', $data, TRUE);
        $this->load->view('admin/_layout_main', $data);
    }

    public function update_job_order()
    {
        $this->load->helper('permission_helper');
        $user_type = $this->session->userdata('user_type');
        $can_edit = ($user_type == 1 || check_permission('update_qty_and_assign_vendor') || check_permission('job_order_create'));
        if (!$can_edit) {
            set_message('error', 'Access Denied: You do not have permission to edit Job Orders (Update Qty and Assign Vendor).');
            redirect('admin/client/job_order_list');
            return;
        }

        $job_order_id = $this->input->post('job_order_id', TRUE);
        $vendor_id = $this->input->post('vendor_id', TRUE);
        $delivery_date = $this->input->post('delivery_date', TRUE);
        $notes = $this->input->post('notes', TRUE);
        $items_post = $this->input->post('items', TRUE);
        $return_client_id = $this->input->post('return_client_id', TRUE);
        $return_url = $this->input->post('return_url', TRUE);

        $order = $this->db->where('job_order_id', $job_order_id)->get('job_orders')->row();
        if (empty($order)) {
            set_message('error', 'Job Order not found');
            redirect('admin/client/job_order_list');
            return;
        }

        if (empty($vendor_id)) {
            set_message('error', 'Please select a vendor');
            redirect('admin/job_order/edit_order/' . $job_order_id . (!empty($return_client_id) ? '?return_client_id=' . $return_client_id : ''));
            return;
        }

        $total_amount = 0;
        $valid_items_count = 0;

        if (!empty($items_post) && is_array($items_post)) {
            foreach ($items_post as $joi_id => $item) {
                // If item is marked as removed, delete it
                if (!empty($item['remove']) && $item['remove'] == 1) {
                    $this->db->where('job_order_item_id', $joi_id)->where('job_order_id', $job_order_id)->delete('job_order_items');
                    continue;
                }

                $qty = !empty($item['qty']) ? floatval($item['qty']) : 0;
                $rate = !empty($item['rate']) ? floatval($item['rate']) : 0;
                $item_total = round($qty * $rate, 2);

                if ($qty > 0) {
                    $update_data = [
                        'qty' => $qty,
                        'rate' => $rate,
                        'total_amount' => $item_total
                    ];
                    if (isset($item['description'])) {
                        $update_data['description'] = $item['description'];
                    }
                    if (isset($item['jo_description'])) {
                        $update_data['jo_description'] = $item['jo_description'];
                    }

                    $this->db->where('job_order_item_id', $joi_id)->where('job_order_id', $job_order_id)->update('job_order_items', $update_data);

                    $total_amount += $item_total;
                    $valid_items_count++;
                }
            }
        }

        // Process any new custom items
        $custom_items_post = $this->input->post('custom_items', TRUE);
        if (!empty($custom_items_post) && is_array($custom_items_post)) {
            foreach ($custom_items_post as $c_item) {
                $item_name = !empty($c_item['item_name']) ? trim($c_item['item_name']) : '';
                $qty = !empty($c_item['qty']) ? floatval($c_item['qty']) : 0;
                $rate = !empty($c_item['rate']) ? floatval($c_item['rate']) : 0;
                if (!empty($item_name) && $qty > 0) {
                    $c_total = round($qty * $rate, 2);
                    $custom_desc = !empty($c_item['description']) ? trim($c_item['description']) : NULL;
                    $custom_data = array(
                        'job_order_id' => $job_order_id,
                        'proposal_id' => $order->proposal_id,
                        'proposal_item_id' => 0,
                        'location_name' => !empty($c_item['location_name']) ? trim($c_item['location_name']) : 'Custom',
                        'floor_id' => NULL,
                        'item_id' => NULL,
                        'item_name' => $item_name,
                        'description' => $custom_desc,
                        'jo_description' => $custom_desc,
                        'unit_type' => !empty($c_item['unit_type']) ? trim($c_item['unit_type']) : 'Nos',
                        'boq_qty' => 0.00,
                        'qty' => $qty,
                        'rate' => $rate,
                        'total_amount' => $c_total,
                        'created_at' => date('Y-m-d H:i:s')
                    );
                    $this->db->insert('job_order_items', $custom_data);
                    $total_amount += $c_total;
                    $valid_items_count++;
                }
            }
        }

        if ($valid_items_count === 0) {
            set_message('error', 'Job Order must contain at least one item with valid quantity.');
            redirect('admin/job_order/edit_order/' . $job_order_id . (!empty($return_client_id) ? '?return_client_id=' . $return_client_id : ''));
            return;
        }

        // Update Job Order Master Record
        $this->db->where('job_order_id', $job_order_id)->update('job_orders', [
            'vendor_id' => $vendor_id,
            'delivery_date' => !empty($delivery_date) ? $delivery_date : NULL,
            'notes' => $notes,
            'total_items' => $valid_items_count,
            'total_amount' => $total_amount,
            'updated_at' => date('Y-m-d H:i:s')
        ]);

        // Log Activity
        $activity = array(
            'user' => $this->session->userdata('user_id'),
            'module' => 'job_order',
            'module_field_id' => $job_order_id,
            'activity' => 'update_job_order',
            'icon' => 'fa-pencil',
            'value1' => $order->job_order_no
        );
        $this->job_order_model->_table_name = 'tbl_activities';
        $this->job_order_model->_primary_key = 'activities_id';
        $this->job_order_model->save($activity);

        set_message('success', 'Job Order ' . $order->job_order_no . ' updated successfully!');

        if (!empty($return_url)) {
            redirect($return_url);
        } elseif (!empty($return_client_id)) {
            redirect('admin/client/details/' . $return_client_id . '/job_order');
        } else {
            redirect('admin/job_order/view_order/' . $job_order_id);
        }
    }

    /**
     * Upload multi-row invoices for a client/job order
     */
    public function upload_invoices()
    {
        $user_id = $this->session->userdata('user_id');
        if (empty($user_id)) {
            redirect('login');
            return;
        }

        $client_id = (int)$this->input->post('client_id', TRUE);
        if (empty($client_id)) {
            set_message('error', 'Client ID is missing.');
            redirect('admin/client/job_order_list');
            return;
        }

        $upload_path = 'uploads/job_order_invoices/';
        if (!is_dir($upload_path)) {
            @mkdir($upload_path, 0777, true);
        }

        $uploaded_count = 0;
        $allowed_exts = array('jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'webp', 'zip');

        if (!empty($_FILES['invoice_file']['name']) && is_array($_FILES['invoice_file']['name'])) {
            $amounts = $this->input->post('amount', TRUE);
            $post_jo_id = $this->input->post('job_order_id', TRUE);
            $invoice_nos = $this->input->post('invoice_no', TRUE);
            $notes = $this->input->post('notes', TRUE);
            $last_jo_id = NULL;

            $total_files = count($_FILES['invoice_file']['name']);
            for ($i = 0; $i < $total_files; $i++) {
                if (!empty($_FILES['invoice_file']['name'][$i]) && $_FILES['invoice_file']['error'][$i] === UPLOAD_ERR_OK) {
                    $orig_name = $_FILES['invoice_file']['name'][$i];
                    $tmp_path = $_FILES['invoice_file']['tmp_name'][$i];
                    $ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));

                    if (!in_array($ext, $allowed_exts)) {
                        continue;
                    }

                    $amount = isset($amounts[$i]) ? floatval($amounts[$i]) : 0;
                    if (is_array($post_jo_id)) {
                        $job_order_id = !empty($post_jo_id[$i]) && is_numeric($post_jo_id[$i]) ? intval($post_jo_id[$i]) : NULL;
                    } elseif (!empty($post_jo_id) && is_numeric($post_jo_id)) {
                        $job_order_id = intval($post_jo_id);
                    } else {
                        $job_order_id = NULL;
                    }

                    if (!empty($job_order_id)) {
                        $last_jo_id = $job_order_id;
                    }

                    $invoice_no = !empty($invoice_nos[$i]) ? trim($invoice_nos[$i]) : NULL;
                    $note = !empty($notes[$i]) ? trim($notes[$i]) : NULL;

                    // Generate unique safe file name
                    $new_filename = 'inv_' . date('Ymd_His') . '_' . rand(1000, 9999) . '.' . $ext;
                    $dest_path = $upload_path . $new_filename;

                    if (move_uploaded_file($tmp_path, $dest_path)) {
                        $insert_data = array(
                            'client_id' => $client_id,
                            'job_order_id' => $job_order_id,
                            'invoice_no' => $invoice_no,
                            'amount' => $amount,
                            'invoice_file' => $dest_path,
                            'file_name' => $orig_name,
                            'notes' => $note,
                            'status' => 'Pending',
                            'user_id' => $user_id,
                            'created_at' => date('Y-m-d H:i:s'),
                            'updated_at' => date('Y-m-d H:i:s')
                        );
                        $this->db->insert('tbl_job_order_invoices', $insert_data);
                        $uploaded_count++;
                    }
                }
            }
        }

        if ($uploaded_count > 0) {
            set_message('success', $uploaded_count . ' invoice(s) uploaded successfully!');
        } else {
            set_message('warning', 'No valid invoice file was uploaded. Please make sure file and amount are provided.');
        }

        $return_url = $this->input->post('return_url', TRUE);
        if (!empty($return_url)) {
            $redirect_url = $return_url . (strpos($return_url, '?') !== false ? '&' : '?');
            if (!empty($last_jo_id)) {
                $redirect_url .= 'open_jo_invoice=' . $last_jo_id;
            }
            redirect($redirect_url);
            return;
        }

        $redirect_url = 'admin/client/details/' . $client_id . '/job_order';
        if (!empty($last_jo_id)) {
            $redirect_url .= '?open_jo_invoice=' . $last_jo_id;
        }
        redirect($redirect_url);
    }

    /**
     * Verify or update status of an invoice
     */
    public function update_invoice_status()
    {
        $user_id = $this->session->userdata('user_id');
        $is_ajax = $this->input->is_ajax_request() || !empty($this->input->post('is_ajax'));
        if (empty($user_id)) {
            if ($is_ajax) {
                echo json_encode(['success' => false, 'message' => 'Session expired. Please log in again.']);
                return;
            }
            redirect('login');
            return;
        }

        $invoice_id = (int)$this->input->post('invoice_id', TRUE);
        $status = trim($this->input->post('status', TRUE));
        $verification_notes = trim($this->input->post('verification_notes', TRUE));
        $client_id = (int)$this->input->post('client_id', TRUE);
        $post_jo_id = (int)$this->input->post('job_order_id', TRUE);
        $return_url = $this->input->post('return_url', TRUE);

        if (!empty($invoice_id) && !empty($status)) {
            $inv = $this->db->where('id', $invoice_id)->get('tbl_job_order_invoices')->row();
            $allowed_statuses = array('Pending', 'Verified', 'Rejected');
            if (!in_array($status, $allowed_statuses)) {
                $status = 'Pending';
            }

            $now = date('Y-m-d H:i:s');
            $update_data = array(
                'status' => $status,
                'verified_by' => $user_id,
                'verified_at' => $now,
                'verification_notes' => !empty($verification_notes) ? $verification_notes : NULL,
                'updated_at' => $now
            );

            $this->db->where('id', $invoice_id)->update('tbl_job_order_invoices', $update_data);

            $c_id = !empty($client_id) ? $client_id : (!empty($inv->client_id) ? $inv->client_id : 0);
            $jo_id = !empty($post_jo_id) ? $post_jo_id : (!empty($inv->job_order_id) ? $inv->job_order_id : 0);

            if ($is_ajax) {
                $verifier = $this->db->where('user_id', $user_id)->get('tbl_account_details')->row();
                $verifier_name = !empty($verifier->fullname) ? $verifier->fullname : 'User #' . $user_id;
                echo json_encode([
                    'success' => true,
                    'message' => 'Invoice status updated to "' . $status . '" successfully!',
                    'data' => [
                        'invoice_id' => $invoice_id,
                        'job_order_id' => $jo_id,
                        'client_id' => $c_id,
                        'status' => ucfirst(strtolower($status)),
                        'verification_notes' => $verification_notes,
                        'verifier_name' => $verifier_name,
                        'verified_at' => date('d M Y, h:i A', strtotime($now))
                    ]
                ]);
                return;
            }

            set_message('success', 'Invoice status updated to "' . $status . '" successfully!');

            if (!empty($return_url)) {
                $redirect_url = $return_url . (strpos($return_url, '?') !== false ? '&' : '?');
                if (!empty($jo_id)) {
                    $redirect_url .= 'open_jo_invoice=' . $jo_id;
                }
                redirect($redirect_url);
                return;
            }

            if (!empty($c_id)) {
                $redirect_url = 'admin/client/details/' . $c_id . '/job_order';
                if (!empty($jo_id)) {
                    $redirect_url .= '?open_jo_invoice=' . $jo_id;
                }
                redirect($redirect_url);
                return;
            }
        } else {
            if ($is_ajax) {
                echo json_encode(['success' => false, 'message' => 'Invalid invoice or status parameters.']);
                return;
            }
            set_message('error', 'Invalid invoice or status parameters.');
        }

        if (!empty($_SERVER['HTTP_REFERER'])) {
            redirect($_SERVER['HTTP_REFERER']);
        } else {
            redirect('admin/client/job_order_list');
        }
    }

    /**
     * Delete an invoice
     */
    public function delete_invoice($id = NULL)
    {
        $user_id = $this->session->userdata('user_id');
        if (empty($user_id)) {
            redirect('login');
            return;
        }

        $return_url = $this->input->get('return_url', TRUE);

        if (!empty($id) && is_numeric($id)) {
            $inv = $this->db->where('id', $id)->get('tbl_job_order_invoices')->row();
            if (!empty($inv)) {
                if (!empty($inv->invoice_file) && file_exists(FCPATH . $inv->invoice_file)) {
                    @unlink(FCPATH . $inv->invoice_file);
                }
                $this->db->where('id', $id)->delete('tbl_job_order_invoices');
                set_message('success', 'Invoice entry deleted successfully.');

                if (!empty($return_url)) {
                    $redirect_url = $return_url . (strpos($return_url, '?') !== false ? '&' : '?');
                    if (!empty($inv->job_order_id)) {
                        $redirect_url .= 'open_jo_invoice=' . $inv->job_order_id;
                    }
                    redirect($redirect_url);
                    return;
                }

                if (!empty($inv->client_id)) {
                    $redirect_url = 'admin/client/details/' . $inv->client_id . '/job_order';
                    if (!empty($inv->job_order_id)) {
                        $redirect_url .= '?open_jo_invoice=' . $inv->job_order_id;
                    }
                    redirect($redirect_url);
                    return;
                }
            }
        }

        if (!empty($_SERVER['HTTP_REFERER'])) {
            redirect($_SERVER['HTTP_REFERER']);
        } else {
            redirect('admin/client/job_order_list');
        }
    }
}

