<?php

/**
 * Description of client
 *
 * @author NaYeM
 */
require_once(APPPATH . 'third_party/elfinder/autoload.php');

class Client extends Admin_Controller
{

    public function __construct()
    {
        parent::__construct();
        $this->load->model('client_model');
        $this->load->model('invoice_model');
        $this->load->model('estimates_model');
        $this->load->library('notification_lib');
    }


    // public function notification_test {

    // $user_id = $this->session->userdata('user');
    // print_r($user_id );
    // exit();
    // $response = $this->notification_lib->send_app_notification(
    // "New Lead Assigned",
    // "Hi {$user_info->fullname}, a new lead '{$data['lead_name']}' has been assigned to you.",
    // "https://hcinterior.in/images/new_hc_logo.png",
    // $user_id->fcm_token
    // );
    // }  

    public function manage_client($id = NULL)
    {

        // $user_id = $this->session->userdata('user_id');

        // $this->db->select('fcm_token');
        // $this->db->from('tbl_users');
        // $this->db->where('user_id', $user_id);
        // $user = $this->db->get()->row();




        // $response = $this->notification_lib->send_app_notification(
        // "New Lead Assigned",
        // "Hi, a new lead has been assigned to you.",
        // "https://hcinterior.in/images/new_hc_logo.png",
        // $user->fcm_token
        // );
        $user_id = $this->session->userdata('user_id');
        $user_type          = $this->session->userdata('user_type');
        $designation_id     = $this->session->userdata('designations_id');

        if ($designation_id == 112 ||  $designation_id == 113 ||  $designation_id == 114 ||  $designation_id == 116 ||  $designation_id == 111) {
            redirect('admin/client/manage_client_factory');
        }

        $data['title'] = lang('manage_client'); //Page title
        $data['page'] = lang('client');
        $data['active'] = 1;
        // get all language

        // Canonical CRM regions list (Faridabad, Gurugram, Noida)
        $all_regions = function_exists('get_crm_canonical_regions')
            ? get_crm_canonical_regions()
            : ['Faridabad', 'Gurugram', 'Noida'];

        $this->load->helper('permission_helper');
        if ($user_type != 1 && !check_permission('all_client_list', $user_id) && check_permission('region_wise_client', $user_id)) {
            $user_acc_row = $this->db->select('user_region')->where('user_id', $user_id)->get('tbl_account_details')->row();
            if (!empty($user_acc_row->user_region)) {
                $assigned_regs = array_filter(array_map('trim', explode(',', $user_acc_row->user_region)));
                if (!empty($assigned_regs)) {
                    $all_regions = array_values(array_intersect($all_regions, $assigned_regs));
                }
            } else {
                $all_regions = [];
            }
        }
        $data['all_regions'] = $all_regions;

        $can_view_kpi = ($user_type == 1 || check_permission('client_dashboard_kpi', $user_id));
        $can_view_filters = ($user_type == 1 || check_permission('client_filters', $user_id));
        $data['can_view_kpi'] = $can_view_kpi;
        $data['can_view_filters'] = $can_view_filters;

        $is_finance_manager = is_finance_manager($user_id);
        $data['is_finance_manager'] = $is_finance_manager;
        $data['can_export_client'] = can_export_client_data($user_id);

        if ($can_view_kpi) {
            $data['client_stats'] = $this->get_client_summary_stats();
        } else {
            $data['client_stats'] = [];
        }

        $data['subview'] = $this->load->view('admin/client/manage_client', $data, TRUE);
        $this->load->view('admin/_layout_main', $data); //page load
    }

    public function ajax_client_summary_stats()
    {
        $user_id = $this->session->userdata('user_id');
        $user_type = $this->session->userdata('user_type');
        $this->load->helper('permission_helper');
        if ($user_type != 1 && !check_permission('client_dashboard_kpi', $user_id)) {
            echo json_encode([]);
            exit;
        }
        $stats = $this->get_client_summary_stats();
        echo json_encode($stats);
        exit;
    }

    public function get_client_summary_stats()
    {
        $user_id = $this->session->userdata('user_id');
        $user_type = $this->session->userdata('user_type');
        $designation_id = $this->session->userdata('designations_id');
        $this->load->helper('permission_helper');
        $has_all_client_perm = check_permission('all_client_list', $user_id);
        $has_region_client_perm = check_permission('region_wise_client', $user_id);
        $has_only_assigned_perm = check_permission('only_assigned_client', $user_id);

        $user_assigned_regions = [];
        $assigned_client_ids = [];
        $permission_lead_ids = [];

        // Prerequisite Lookups executed BEFORE initializing the main query
        if ($user_type == 1 || $has_all_client_perm) {
            // Admin or all_client_list -> all clients
        } elseif ($has_region_client_perm) {
            $user_acc_row = $this->db->select('user_region')->where('user_id', $user_id)->get('tbl_account_details')->row();
            if (!empty($user_acc_row->user_region)) {
                $raw_parts = explode(',', $user_acc_row->user_region);
                foreach ($raw_parts as $rp) {
                    $rp = trim($rp);
                    if ($rp !== '') $user_assigned_regions[] = $rp;
                }
            }
        } elseif ($has_only_assigned_perm || !in_array($designation_id, [45, 39, 76, 71, 72, 77, 128, 150, 153])) {
            $assign_team = $this->db->select('client_id')->where('user_id', $user_id)->get('tbl_client_assign_team')->result();
            if (!empty($assign_team)) {
                foreach ($assign_team as $row) {
                    $assigned_client_ids[] = $row->client_id;
                }
            }
            $perm_leads = $this->db->select('leads_id')->like('permission', '"' . $user_id . '"')->get('tbl_leads')->result_array();
            if (!empty($perm_leads)) {
                $permission_lead_ids = array_column($perm_leads, 'leads_id');
            }
        }

        $this->db->select("
            COUNT(*) as total_clients,
            SUM(CASE WHEN (operation_status IS NULL OR operation_status = '' OR operation_status = 'Unhold' OR operation_status = 'Active') AND (client_hold IS NULL OR client_hold = 0) THEN 1 ELSE 0 END) as active_clients,
            SUM(CASE WHEN (operation_status = 'Hold' OR client_hold = 1) THEN 1 ELSE 0 END) as hold_clients,
            SUM(CASE WHEN (operation_status IN ('Completed', 'Closed')) THEN 1 ELSE 0 END) as closed_clients,
            SUM(CASE WHEN DATE(date_added) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) as week_clients,
            SUM(CASE WHEN YEAR(date_added) = YEAR(CURDATE()) AND MONTH(date_added) = MONTH(CURDATE()) THEN 1 ELSE 0 END) as month_clients,
            SUM(CASE WHEN DATE(date_added) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as last_30_days_clients
        ");
        $this->db->from('tbl_client');

        if ($user_type == 1 || $has_all_client_perm) {
            // Admin or all_client_list -> all clients
        } elseif ($has_region_client_perm) {
            if (!empty($user_assigned_regions)) {
                $this->db->join('tbl_leads', 'tbl_leads.leads_id = tbl_client.leads_id', 'left');
                $this->db->group_start();
                $this->db->where_in('tbl_leads.region', $user_assigned_regions);
                $this->db->or_where_in('tbl_client.lead_region', $user_assigned_regions);
                $this->db->group_end();
            } else {
                $this->db->where('tbl_client.client_id', 0);
            }
        } elseif ($has_only_assigned_perm || !in_array($designation_id, [45, 39, 76, 71, 72, 77, 128, 150, 153])) {
            $this->db->group_start();
            $has_cond = false;
            if (!empty($assigned_client_ids)) {
                $this->db->where_in('tbl_client.client_id', $assigned_client_ids);
                $has_cond = true;
            }
            if (!empty($permission_lead_ids)) {
                if ($has_cond) {
                    $this->db->or_where_in('tbl_client.leads_id', $permission_lead_ids);
                } else {
                    $this->db->where_in('tbl_client.leads_id', $permission_lead_ids);
                    $has_cond = true;
                }
            }
            if (!$has_cond) {
                $this->db->where('tbl_client.client_id', 0);
            }
            $this->db->group_end();
        }

        $row = $this->db->get()->row_array();
        return [
            'total_clients'         => intval($row['total_clients'] ?? 0),
            'active_clients'        => intval($row['active_clients'] ?? 0),
            'hold_clients'          => intval($row['hold_clients'] ?? 0),
            'closed_clients'        => intval($row['closed_clients'] ?? 0),
            'week_clients'          => intval($row['week_clients'] ?? 0),
            'month_clients'         => intval($row['month_clients'] ?? 0),
            'last_30_days_clients'  => intval($row['last_30_days_clients'] ?? 0),
        ];
    }

    public function manage_client_factory($id = NULL)
    {
        $this->load->helper('permission_helper');
        $data['title'] = lang('manage_client'); //Page title
        $data['page'] = lang('client');
        $data['active'] = 1;
        // get all language

        $data['subview'] = $this->load->view('admin/client/manage_client_factory', $data, TRUE);
        $this->load->view('admin/_layout_main', $data); //page load
    }


    public function get_role_users()
    {
        $role_name = $this->input->post('role_name');

        $users = $this->db
            ->select('tbl_account_details.user_id, tbl_account_details.fullname')
            ->from('tbl_client_assign_team')
            ->join(
                'tbl_account_details',
                'tbl_account_details.user_id = tbl_client_assign_team.user_id',
                'left'
            )
            ->where('tbl_client_assign_team.member_profile', $role_name)
            ->group_by('tbl_client_assign_team.user_id')
            ->order_by('tbl_account_details.fullname', 'ASC')
            ->get()
            ->result();

        echo '<option value="">Select User</option>';

        foreach ($users as $user) {

            echo '<option value="' . $user->user_id . '">'
                . $user->fullname .
                '</option>';
        }
    }

    public function create_client($id = NULL)
    {
        if (!empty($id)) {
            if (is_numeric($id)) {
                $data['active'] = 2;
                // get all Client info by client id
                $this->client_model->_table_name = "tbl_client"; //table name
                $this->client_model->_order_by = "client_id";
                $data['client_info'] = $this->client_model->get_by(array('client_id' => $id), TRUE);
                $edited = can_action('4', 'edited');
                if (empty($data['client_info']) || empty($edited)) {
                    $type = "error";
                    $message = "No Record Found";
                    set_message($type, $message);
                    redirect('admin/client/manage_client');
                }
            } else if ($id == 'new') {
                $data['active'] = 2;
            }
        } else {
            $data['active'] = 2;
        }
        $data['title'] = lang('manage_client'); //Page title
        $data['page'] = lang('client');

        // get all country
        $this->client_model->_table_name = "tbl_countries"; //table name
        $this->client_model->_order_by = "id";
        $data['countries'] = $this->client_model->get();

        // get all currencies
        $this->client_model->_table_name = 'tbl_currencies';
        $this->client_model->_order_by = 'name';
        $data['currencies'] = $this->client_model->get();

        $data['assign_user'] = $this->client_model->allowed_user('4');
        if (!empty(staff())) {
            $data['showing_created'] = true;
        }
        // get all language
        $data['languages'] = $this->db->where('active', 1)->order_by('name', 'ASC')->get('tbl_languages')->result();

        $data['subview'] = $this->load->view('admin/client/create_client', $data, TRUE);
        $this->load->view('admin/_layout_main', $data); //page load
    }

    public function get_user_by_id()
    {
        $user_id = $this->input->post('user_id');

        $user = $this->db
            ->select('user_id, fullname')
            ->where('user_id', $user_id)
            ->get('tbl_account_details')
            ->row();

        if ($user) {
            echo '<option value="' . $user->user_id . '" selected>'
                . $user->fullname .
                '</option>';
        }
    }



    public function clientList($type = null)
    {
        $kt_meeting_from = $this->input->get_post('kt_meeting_from');
        $kt_meeting_to   = $this->input->get_post('kt_meeting_to');

        $site_validation_from = $this->input->get_post('site_validation_from');
        $site_validation_to   = $this->input->get_post('site_validation_to');

        $dispatch_date_from = $this->input->get_post('dispatch_date_from');
        $dispatch_date_to   = $this->input->get_post('dispatch_date_to');

        $site_start_date_from = $this->input->get_post('site_start_date_from');
        $site_start_date_to   = $this->input->get_post('site_start_date_to');

        $hand_over_request_date_from = $this->input->get_post('hand_over_request_date_from');
        $hand_over_request_date_to   = $this->input->get_post('hand_over_request_date_to');

        $onboard_date_from = $this->input->get_post('onboard_date_from');
        $onboard_date_to   = $this->input->get_post('onboard_date_to');
        $onboard_preset    = $this->input->get_post('onboard_preset');

        if ($onboard_preset == '1_week' || $onboard_preset == '7_days') {
            $onboard_date_from = date('Y-m-d', strtotime('-7 days'));
            $onboard_date_to   = date('Y-m-d');
        } elseif ($onboard_preset == 'this_month') {
            $onboard_date_from = date('Y-m-01');
            $onboard_date_to   = date('Y-m-d');
        } elseif ($onboard_preset == '1_month' || $onboard_preset == '30_days') {
            $onboard_date_from = date('Y-m-d', strtotime('-30 days'));
            $onboard_date_to   = date('Y-m-d');
        }

        $operation_status_filter = $this->input->get_post('operation_status_filter');
        $region_filter           = $this->input->get_post('region_filter');

        $assign_user_id = $this->input->get_post('assign_user_id');
        $user_id        = $this->session->userdata('user_id');
        $user_type      = $this->session->userdata('user_type'); // admin = 1
        $designation_id = $this->session->userdata('designations_id'); // project coordinator = 45

        if ($this->input->is_ajax_request()) {
            $this->load->model('datatables');
            $this->datatables->table = 'tbl_client';
            $this->datatables->select = 'tbl_client.*, tbl_customer_group.customer_group, tbl_account_details.fullname';
            $this->datatables->join_table = array('tbl_customer_group', 'tbl_account_details');
            $this->datatables->join_where = array('tbl_customer_group.customer_group_id=tbl_client.customer_group_id', 'tbl_account_details.user_id=tbl_client.primary_contact');
            $custom_field = custom_form_table_search(12);
            $main_column = array('tbl_client.name', 'tbl_client.email', 'tbl_client.client_sr_id', 'tbl_account_details.fullname', 'short_note', 'website', 'tbl_customer_group.customer_group');
            $action_array = array('tbl_client.client_id');
            $result = array_merge($main_column, $custom_field, $action_array);
            $this->datatables->column_order = $result;
            $this->datatables->column_search = $result;
            $this->datatables->order = array('client_id' => 'desc');

            $permission_lead_ids = [];
            if ($user_type != 1 && !in_array($designation_id, [45, 39, 76, 71, 72, 77, 128, 150, 153])) {
                $perm_leads = $this->db->select('leads_id')
                    ->like('permission', '"' . $user_id . '"')
                    ->get('tbl_leads')
                    ->result_array();
                if (!empty($perm_leads)) {
                    $permission_lead_ids = array_column($perm_leads, 'leads_id');
                }
            }

            $assign_team = $this->db
                ->select('client_id')
                ->where('user_id', $user_id)
                ->get('tbl_client_assign_team')
                ->result();

            $assigned_client_ids = [];
            if (!empty($assign_team)) {
                foreach ($assign_team as $row) {
                    $assigned_client_ids[] = $row->client_id;
                }
            }
            $assigned_client_ids = array_values(array_unique(array_filter($assigned_client_ids)));
            $permission_lead_ids = array_values(array_unique(array_filter($permission_lead_ids)));

            $base_custom_where = [];

            // Check Operation Role permissions
            $this->load->helper('permission_helper');
            $has_all_client_perm     = check_permission('all_client_list', $user_id);
            $has_region_client_perm  = check_permission('region_wise_client', $user_id);
            $has_only_assigned_perm  = check_permission('only_assigned_client', $user_id);
            $can_view_invoice        = ($user_type == 1) || check_permission('client_invoice_view', $user_id);
            $can_upload_invoice      = ($user_type == 1) || check_permission('client_invoice_upload', $user_id);
            $has_invoice_access      = $can_view_invoice || $can_upload_invoice;
            $is_finance_manager      = is_finance_manager($user_id);

            // Fetch user's assigned regions from tbl_account_details
            $user_acc_row = $this->db->select('user_region')
                ->where('user_id', $user_id)
                ->get('tbl_account_details')
                ->row();
            $user_region_str = !empty($user_acc_row->user_region) ? trim($user_acc_row->user_region) : '';
            $user_assigned_regions = [];
            if (!empty($user_region_str)) {
                $raw_parts = explode(',', $user_region_str);
                foreach ($raw_parts as $rp) {
                    $rp = trim($rp);
                    if ($rp !== '') {
                        $user_assigned_regions[] = $rp;
                    }
                }
            }

            if ($user_type == 1 || $has_all_client_perm) {
                // Admin or 'all_client_list' permission -> all clients visible
            } elseif ($has_region_client_perm) {
                // 'region_wise_client' permission -> ONLY clients belonging to user's assigned region(s)
                if (!empty($user_assigned_regions)) {
                    $this->db->select('tbl_client.client_id');
                    $this->db->from('tbl_client');
                    $this->db->join('tbl_leads', 'tbl_leads.leads_id = tbl_client.leads_id', 'left');
                    $this->db->group_start();
                    $this->db->where_in('tbl_leads.region', $user_assigned_regions);
                    $this->db->or_where_in('tbl_client.lead_region', $user_assigned_regions);
                    $this->db->group_end();
                    $region_clients = $this->db->get()->result_array();
                    $region_cids = !empty($region_clients) ? array_unique(array_column($region_clients, 'client_id')) : [0];

                    $base_custom_where[] = [
                        'type'  => 'where_in',
                        'field' => 'tbl_client.client_id',
                        'value' => !empty($region_cids) ? $region_cids : [0]
                    ];
                } else {
                    // No region assigned to user -> show nothing
                    $base_custom_where[] = [
                        'type'  => 'where_in',
                        'field' => 'tbl_client.client_id',
                        'value' => [0]
                    ];
                }
            } elseif ($has_only_assigned_perm || !in_array($designation_id, [45, 39, 76, 71, 72, 77, 128, 150, 153])) {
                // NORMAL USER -> only assigned clients or permitted leads
                if (!empty($assigned_client_ids) && empty($permission_lead_ids)) {
                    $base_custom_where[] = [
                        'type'  => 'where_in',
                        'field' => 'tbl_client.client_id',
                        'value' => array_values(array_unique(array_map('intval', $assigned_client_ids)))
                    ];
                } elseif (empty($assigned_client_ids) && !empty($permission_lead_ids)) {
                    $base_custom_where[] = [
                        'type'  => 'where_in',
                        'field' => 'tbl_client.leads_id',
                        'value' => array_values(array_unique(array_map('intval', $permission_lead_ids)))
                    ];
                } else {
                    $or_conds = [];
                    if (!empty($assigned_client_ids)) {
                        $or_conds[] = "tbl_client.client_id IN (" . implode(',', array_map('intval', $assigned_client_ids)) . ")";
                    }
                    if (!empty($permission_lead_ids)) {
                        $or_conds[] = "tbl_client.leads_id IN (" . implode(',', array_map('intval', $permission_lead_ids)) . ")";
                    }
                    if (!empty($or_conds)) {
                        $base_custom_where[] = [
                            'type'      => 'where_raw',
                            'condition' => '(' . implode(' OR ', $or_conds) . ')'
                        ];
                    } else {
                        $base_custom_where[] = [
                            'type'  => 'where',
                            'field' => 'tbl_client.client_id',
                            'value' => 0
                        ];
                    }
                }
            } else {
                // Legacy designation bypass
            }

            $custom_where = $base_custom_where;

            // Helper closure for timeline ranges
            $filter_timeline_range_fn = function ($table_field, $from, $to, $db) {
                if (empty($from) || empty($to)) {
                    return [];
                }
                $rows = $db
                    ->select('client_id, ' . $table_field)
                    ->get('timeline_manual_dates')
                    ->result();

                $client_ids = [];
                foreach ($rows as $row) {
                    $value = $row->$table_field;
                    if (empty($value)) {
                        continue;
                    }
                    if (strpos($value, ' - ') !== false) {
                        $dates = explode(' - ', $value);
                    } else {
                        $dates = [$value];
                    }
                    foreach ($dates as $single_date) {
                        $single_date = trim($single_date);
                        $date = DateTime::createFromFormat('d-m-Y', $single_date);
                        if (!$date) {
                            continue;
                        }
                        $current = $date->format('Y-m-d');
                        if ($current >= $from && $current <= $to) {
                            $client_ids[] = $row->client_id;
                            break;
                        }
                    }
                }
                return array_unique($client_ids);
            };

            // Site validation filter
            if (!empty($site_validation_from) && !empty($site_validation_to)) {
                $filtered_cids = $filter_timeline_range_fn('site_validation', $site_validation_from, $site_validation_to, $this->db);
                $custom_where[] = [
                    'type'  => 'where_in',
                    'field' => 'tbl_client.client_id',
                    'value' => !empty($filtered_cids) ? $filtered_cids : [0]
                ];
            }

            // Dispatch date filter
            if (!empty($dispatch_date_from) && !empty($dispatch_date_to)) {
                $filtered_cids = $this->db
                    ->select('client_id')
                    ->where('request_type', 'dispatch')
                    ->where('DATE(request_date) >=', $dispatch_date_from)
                    ->where('DATE(request_date) <=', $dispatch_date_to)
                    ->get('tbl_client_service_request')
                    ->result_array();
                $filtered_cids = array_unique(array_column($filtered_cids, 'client_id'));
                $custom_where[] = [
                    'type'  => 'where_in',
                    'field' => 'tbl_client.client_id',
                    'value' => !empty($filtered_cids) ? $filtered_cids : [0]
                ];
            }

            // Site start filter
            if (!empty($site_start_date_from) && !empty($site_start_date_to)) {
                $filtered_cids = $filter_timeline_range_fn('site_start_date', $site_start_date_from, $site_start_date_to, $this->db);
                $custom_where[] = [
                    'type'  => 'where_in',
                    'field' => 'tbl_client.client_id',
                    'value' => !empty($filtered_cids) ? $filtered_cids : [0]
                ];
            }

            // Handover date filter
            if (!empty($hand_over_request_date_from)) {
                $custom_where[] = [
                    'type'  => 'where',
                    'field' => 'tbl_client.hand_over_request_date >=',
                    'value' => $hand_over_request_date_from
                ];
            }
            if (!empty($hand_over_request_date_to)) {
                $custom_where[] = [
                    'type'  => 'where',
                    'field' => 'tbl_client.hand_over_request_date <=',
                    'value' => $hand_over_request_date_to
                ];
            }

            // KT meeting filter
            if (!empty($kt_meeting_from) && !empty($kt_meeting_to)) {
                $filtered_cids = $this->db
                    ->select('client_id')
                    ->where('task_name', 'KT meetings done')
                    ->where('start_date >=', $kt_meeting_from)
                    ->where('start_date <=', $kt_meeting_to)
                    ->get('tbl_client_timeline')
                    ->result_array();
                $filtered_cids = array_unique(array_column($filtered_cids, 'client_id'));
                $custom_where[] = [
                    'type'  => 'where_in',
                    'field' => 'tbl_client.client_id',
                    'value' => !empty($filtered_cids) ? $filtered_cids : [0]
                ];
            }

            // Assign user filter
            if (!empty($assign_user_id)) {
                $filtered_cids = $this->db
                    ->select('client_id')
                    ->where('user_id', $assign_user_id)
                    ->get('tbl_client_assign_team')
                    ->result_array();
                $filtered_cids = array_unique(array_column($filtered_cids, 'client_id'));
                $custom_where[] = [
                    'type'  => 'where_in',
                    'field' => 'tbl_client.client_id',
                    'value' => !empty($filtered_cids) ? $filtered_cids : [0]
                ];
            }

            // Payment filter
            $payment_filter = $this->input->get_post('payment_filter');
            if (in_array($payment_filter, ['red', 'green'])) {
                $all_clients = $this->db->select('client_id, leads_id, amount_received, payment_plan')->get('tbl_client')->result();
                $all_cids = array_column($all_clients, 'client_id');
                $all_lids = array_filter(array_column($all_clients, 'leads_id'));

                $all_payments = [];
                if (!empty($all_cids)) {
                    $pr = $this->db->select('client_id, SUM(paid_amount) as total_paid')->where_in('client_id', $all_cids)->group_by('client_id')->get('tbl_client_payment_record')->result();
                    foreach ($pr as $row) {
                        $all_payments[$row->client_id] = $row->total_paid;
                    }
                }

                $all_proposals = [];
                if (!empty($all_lids)) {
                    $prp = $this->db->select('id, lead_id, totalToBePaid')->where_in('lead_id', $all_lids)->order_by('id', 'ASC')->get('proposals')->result();
                    foreach ($prp as $row) {
                        $all_proposals[$row->lead_id] = $row->totalToBePaid;
                    }
                }

                $all_tasks = [];
                if (!empty($all_cids)) {
                    $tsks = $this->db->select('client_id, task_name, status')->where_in('client_id', $all_cids)->where_in('task_name', ['designer_site_visit_date', 'site_start_date', 'site_validation', 'dispatch_date'])->get('timeline_task_status')->result();
                    foreach ($tsks as $row) {
                        $all_tasks[$row->client_id][$row->task_name] = ($row->status == 'Done');
                    }
                }

                $matching_client_ids = [];
                foreach ($all_clients as $cl) {
                    $cid = $cl->client_id;
                    $lid = $cl->leads_id;
                    $total_paid = isset($all_payments[$cid]) && $all_payments[$cid] > 0 ? $all_payments[$cid] : (!empty($cl->amount_received) ? $cl->amount_received : 0);
                    $freeze_boq_amt = isset($all_proposals[$lid]) ? $all_proposals[$lid] : 0;
                    $payment_pct = ($freeze_boq_amt > 0) ? min(100, round(($total_paid / $freeze_boq_amt) * 100, 2)) : 0;

                    $advStatus = (!empty($cl->amount_received) && $cl->amount_received > 0) ? 'Done' : 'Pending';
                    $dsgStatus = !empty($all_tasks[$cid]['designer_site_visit_date']) ? 'Done' : 'Pending';
                    $stStatus  = !empty($all_tasks[$cid]['site_start_date']) ? 'Done' : 'Pending';
                    $valStatus = !empty($all_tasks[$cid]['site_validation']) ? 'Done' : 'Pending';
                    $dspStatus = !empty($all_tasks[$cid]['dispatch_date']) ? 'Done' : 'Pending';

                    $plan = trim($cl->payment_plan ?? '');
                    $reqPercent = 0;
                    if (in_array($plan, ['Plan 1', 'Plan 3'])) {
                        if ($advStatus == 'Done') $reqPercent = 10;
                        if ($dsgStatus == 'Done') $reqPercent = 20;
                        if ($stStatus == 'Done') $reqPercent = 40;
                        if ($valStatus == 'Done') $reqPercent = 80;
                        if ($dspStatus == 'Done') $reqPercent = 100;
                    } elseif ($plan == 'Plan 2') {
                        if ($advStatus == 'Done') $reqPercent = 10;
                        if ($dsgStatus == 'Done') $reqPercent = 20;
                        if ($valStatus == 'Done') $reqPercent = 60;
                        if ($dspStatus == 'Done') $reqPercent = 100;
                    }

                    if ($this->_get_payment_color_status($payment_pct, $reqPercent) === $payment_filter) {
                        $matching_client_ids[] = $cid;
                    }
                }

                $custom_where[] = [
                    'type'  => 'where_in',
                    'field' => 'tbl_client.client_id',
                    'value' => !empty($matching_client_ids) ? $matching_client_ids : [0]
                ];
            }

            // Onboard date filters (date_added)
            if (!empty($onboard_date_from)) {
                $custom_where[] = [
                    'type'  => 'where',
                    'field' => 'DATE(tbl_client.date_added) >=',
                    'value' => $onboard_date_from
                ];
            }
            if (!empty($onboard_date_to)) {
                $custom_where[] = [
                    'type'  => 'where',
                    'field' => 'DATE(tbl_client.date_added) <=',
                    'value' => $onboard_date_to
                ];
            }

            // Operation status filter
            if (!empty($operation_status_filter)) {
                if (strcasecmp($operation_status_filter, 'Active') === 0) {
                    $custom_where[] = [
                        'type'      => 'where_raw',
                        'condition' => "((tbl_client.operation_status IS NULL OR tbl_client.operation_status = '' OR tbl_client.operation_status = 'Unhold' OR tbl_client.operation_status = 'Active') AND (tbl_client.client_hold IS NULL OR tbl_client.client_hold = 0))"
                    ];
                } elseif (strcasecmp($operation_status_filter, 'Hold') === 0) {
                    $custom_where[] = [
                        'type'      => 'where_raw',
                        'condition' => "(tbl_client.operation_status = 'Hold' OR tbl_client.client_hold = 1)"
                    ];
                } elseif (strcasecmp($operation_status_filter, 'Closed') === 0 || strcasecmp($operation_status_filter, 'Completed') === 0) {
                    $custom_where[] = [
                        'type'  => 'where_in',
                        'field' => 'tbl_client.operation_status',
                        'value' => ['Completed', 'Closed']
                    ];
                } else {
                    $custom_where[] = [
                        'type'  => 'where',
                        'field' => 'tbl_client.operation_status',
                        'value' => $operation_status_filter
                    ];
                }
            }

            // Region filter
            if (!empty($region_filter)) {
                $this->db->select('tbl_client.client_id');
                $this->db->from('tbl_client');
                $this->db->join('tbl_leads', 'tbl_leads.leads_id = tbl_client.leads_id', 'left');
                $this->db->group_start();
                $this->db->where('tbl_leads.region', $region_filter);
                $this->db->or_where('tbl_client.lead_region', $region_filter);
                $this->db->group_end();
                $matching_clients = $this->db->get()->result_array();
                $matching_cids = !empty($matching_clients) ? array_unique(array_column($matching_clients, 'client_id')) : [0];

                $custom_where[] = [
                    'type'  => 'where_in',
                    'field' => 'tbl_client.client_id',
                    'value' => !empty($matching_cids) ? $matching_cids : [0]
                ];
            }

            $fetch_data = $this->datatables->get_datatable_permission_filter(
                $where,
                null,
                $custom_where
            );

            // =========================================================================
            // HIGH PERFORMANCE BATCH PRELOADING FOR DISPLAYED CLIENTS
            // =========================================================================
            $batch_client_ids = [];
            $batch_leads_ids  = [];
            foreach ($fetch_data as $row) {
                $batch_client_ids[] = $row->client_id;
                if (!empty($row->leads_id)) {
                    $batch_leads_ids[] = $row->leads_id;
                }
            }
            $batch_client_ids = array_unique($batch_client_ids);
            $batch_leads_ids  = array_unique($batch_leads_ids);

            // 1. User Fullnames Map
            $user_map = [];
            $users_res = $this->db->select('user_id, fullname')->get('tbl_account_details')->result();
            foreach ($users_res as $u) {
                $user_map[$u->user_id] = $u->fullname;
            }

            // 2. Leads Permission Map & Region Map
            $leads_permission_map = [];
            $leads_region_map     = [];
            if (!empty($batch_leads_ids)) {
                $lp_res = $this->db->select('leads_id, permission, region')->where_in('leads_id', $batch_leads_ids)->get('tbl_leads')->result();
                foreach ($lp_res as $lp) {
                    $leads_permission_map[$lp->leads_id] = $lp->permission;
                    $leads_region_map[$lp->leads_id]     = $lp->region;
                }
            }

            // 3. Proposals Map & Proposal Floor Categories Map
            $proposals_map = [];
            $proposal_ids = [];
            if (!empty($batch_leads_ids)) {
                $pr_res = $this->db->select('id, lead_id, totalToBePaid, grand_total')->where_in('lead_id', $batch_leads_ids)->order_by('id', 'ASC')->get('proposals')->result();
                foreach ($pr_res as $pr) {
                    $proposals_map[$pr->lead_id] = $pr;
                    $proposal_ids[] = $pr->id;
                }
            }

            $categories_map = [];
            if (!empty($proposal_ids)) {
                $cat_res = $this->db->select('proposal_id, category_name, discount')->where_in('proposal_id', $proposal_ids)->get('proposal_floor_categories')->result();
                foreach ($cat_res as $cat) {
                    $categories_map[$cat->proposal_id][] = $cat;
                }
            }

            // 4. KT Meetings Map
            $kt_meeting_map = [];
            if (!empty($batch_client_ids)) {
                $kt_res = $this->db->select('client_id, start_date')->where_in('client_id', $batch_client_ids)->where('task_name', 'KT meetings done')->order_by('id', 'ASC')->get('tbl_client_timeline')->result();
                foreach ($kt_res as $kt) {
                    $kt_meeting_map[$kt->client_id] = $kt->start_date;
                }
            }

            // 5. Timeline Manual Dates Map
            $timeline_dates_map = [];
            if (!empty($batch_client_ids)) {
                $tmd_res = $this->db->where_in('client_id', $batch_client_ids)->get('timeline_manual_dates')->result();
                foreach ($tmd_res as $tmd) {
                    $timeline_dates_map[$tmd->client_id] = $tmd;
                }
            }

            // 6. Payments Map
            $payments_map = [];
            if (!empty($batch_client_ids)) {
                $pay_res = $this->db->select('client_id, SUM(paid_amount) as total_paid')->where_in('client_id', $batch_client_ids)->group_by('client_id')->get('tbl_client_payment_record')->result();
                foreach ($pay_res as $pay) {
                    $payments_map[$pay->client_id] = $pay->total_paid;
                }
            }

            // 7. Task Statuses Map
            $task_status_map = [];
            $task_status_full_map = [];
            if (!empty($batch_client_ids)) {
                $tsk_res = $this->db->select('client_id, task_name, status, task_date, delay_days, completed_at')->where_in('client_id', $batch_client_ids)->get('timeline_task_status')->result();
                foreach ($tsk_res as $tsk) {
                    $task_status_map[$tsk->client_id][$tsk->task_name] = ($tsk->status == 'Done') ? 1 : 0;
                    $task_status_full_map[$tsk->client_id][$tsk->task_name] = $tsk;
                }
            }

            $timeline_task_columns = [
                'designer_site_visit_date',
                'site_start_date',
                'factory_start_date',
                'design_presentation',
                'design_finalization',
                'wall_design',
                'material_selection',
                'three_d_design',
                'site_validation',
                'washroom_plumbing',
                'correction_drawing',
                'production_drawing',
                'dispatch_date',
                'mom_checklist',
                'wall_electrical_drawing',
            ];

            // 8. Assign Team Map
            $assign_team_map = [];
            if (!empty($batch_client_ids)) {
                $atm_res = $this->db->select('client_id, member_profile, user_id')->where_in('client_id', $batch_client_ids)->where_in('member_profile', ['Designer', 'Project Manager', 'Supervisor'])->get('tbl_client_assign_team')->result();
                foreach ($atm_res as $atm) {
                    $assign_team_map[$atm->client_id][] = $atm;
                }
            }

            // 9. Escalations Map
            $escalation_map = [];
            if (!empty($batch_client_ids)) {
                $esc_res = $this->db->select('client_id, status')->where_in('client_id', $batch_client_ids)->order_by('id', 'ASC')->get('tbl_client_escalation')->result();
                foreach ($esc_res as $esc) {
                    $escalation_map[$esc->client_id] = $esc->status;
                }
            }

            // 10. 2D Designs Map & Counts
            $two_d_design_map = [];
            $two_d_counts = [];
            if (!empty($batch_client_ids)) {
                $d2_res = $this->db->select('client_id, design_type, is_final, status')->where_in('client_id', $batch_client_ids)->get('tbl_client_two_d_design')->result();
                foreach ($d2_res as $d2) {
                    $cid = $d2->client_id;
                    $two_d_counts[$cid] = ($two_d_counts[$cid] ?? 0) + 1;
                    if ($d2->design_type == 'Modular Design' && $d2->is_final == 1 && $d2->status == 'Approved') {
                        $two_d_design_map[$cid] = true;
                    }
                }
            }

            // 11. Validation Files Map
            $validation_map = [];
            if (!empty($batch_client_ids)) {
                $vf_res = $this->db->select('client_id, validation_checklist, manual_correction_file')->where_in('client_id', $batch_client_ids)->order_by('id', 'ASC')->get('tbl_client_validation_files')->result();
                foreach ($vf_res as $vf) {
                    $validation_map[$vf->client_id] = $vf;
                }
            }

            // 12. Service Requests Map
            $service_req_map = [];
            if (!empty($batch_client_ids)) {
                $sr_res = $this->db->select('client_id, request_type')->where_in('client_id', $batch_client_ids)->where_in('request_type', ['3d Design', 'bom'])->get('tbl_client_service_request')->result();
                foreach ($sr_res as $sr) {
                    $service_req_map[$sr->client_id][$sr->request_type] = true;
                }
            }

            $data = array();
            $edited = can_action('4', 'edited');
            $deleted = can_action('4', 'deleted');

            $logged_user_assign_team = $this->db->where('user_id', $user_id)->get('tbl_client_assign_team')->row();

            // =========================================================================
            // IN-MEMORY FAST ROW PROCESSING (ZERO DB QUERIES IN LOOP)
            // =========================================================================
            foreach ($fetch_data as $_key => $client_details) {
                $cid = $client_details->client_id;
                $lid = $client_details->leads_id;

                $action = '';
                $permission_ids = '';
                if (!empty($lid) && !empty($leads_permission_map[$lid])) {
                    $permission_array = json_decode($leads_permission_map[$lid], true);
                    if (!empty($permission_array)) {
                        $permission_ids = implode(',', array_keys($permission_array));
                    }
                }

                $freeze_boq_amount = 0;
                $wd_boq_amount = 0;
                $discount_modular = 0;
                $discount_civil = 0;

                if (!empty($lid) && isset($proposals_map[$lid])) {
                    $latest_proposal = $proposals_map[$lid];
                    $freeze_boq_amount = $latest_proposal->totalToBePaid;
                    $wd_boq_amount     = $latest_proposal->grand_total;

                    $p_id = $latest_proposal->id;
                    if (isset($categories_map[$p_id])) {
                        foreach ($categories_map[$p_id] as $cat) {
                            if (stripos($cat->category_name, 'Wooden') !== false) {
                                $discount_modular += isset($cat->discount) ? floatval($cat->discount) : 0;
                            }
                            if (stripos($cat->category_name, 'Electrical') !== false || stripos($cat->category_name, 'Civil') !== false) {
                                $discount_civil += isset($cat->discount) ? floatval($cat->discount) : 0;
                            }
                        }
                    }
                }

                $sub_array = array();
                if (!empty($deleted)) {
                    $sub_array[] = '<div class="checkbox c-checkbox" ><label class="needsclick"> <input value="' . $client_details->client_id . '" type="checkbox"><span class="fa fa-check"></span></label></div>';
                }

                $client_name = (!empty($client_details->name) ? $client_details->name : '-');
                $name = '<a class="text-info" href="' . base_url() . 'admin/client/details/' . $client_details->client_id . '">' . $client_name . '</a>';

                $op_status = !empty($client_details->operation_status) ? trim($client_details->operation_status) : '';
                $op_badge = '';
                if (!empty($op_status)) {
                    $status_class = 'label-info';
                    if (strcasecmp($op_status, 'Hold') == 0) {
                        $status_class = 'label-danger';
                    } elseif (strcasecmp($op_status, 'Cancelled') == 0) {
                        $status_class = 'label-warning';
                    } elseif (strcasecmp($op_status, 'Completed') == 0) {
                        $status_class = 'label-success';
                    } elseif (strcasecmp($op_status, 'Unhold') == 0) {
                        $status_class = 'label-primary';
                    }
                    $op_badge = ' <span class="label ' . $status_class . '">' . html_escape($op_status) . '</span>';
                }

                // Region from tbl_leads by leads_id, fallback to tbl_client.lead_region
                $client_region = '';
                if (!empty($lid) && !empty($leads_region_map[$lid])) {
                    $client_region = trim($leads_region_map[$lid]);
                } elseif (!empty($client_details->lead_region)) {
                    $client_region = trim($client_details->lead_region);
                }

                $region_badge = '';
                if (!empty($client_region)) {
                    $region_badge = '<br><span class="label label-default" style="display:inline-block; margin-top:3px; font-size:10px; font-weight:600; background-color:#edf2f7; color:#334155; border:1px solid #cbd5e1;"><i class="fa fa-map-marker text-danger" style="margin-right:2px;"></i> ' . html_escape($client_region) . '</span>';
                }

                $sub_array[] = $client_details->client_sr_id;
                $sub_array[] = $name . $op_badge . $region_badge;
                $sub_array[] = $client_details->date_added;

                if (empty($logged_user_assign_team) || $logged_user_assign_team->member_profile != 'Operation Team') {
                    if ($user_type == 1 || $designation_id == 72 || $designation_id == 45 || $designation_id == 48 || $designation_id == 49 || $designation_id == 50 || $designation_id == 54 || $designation_id == 126 || $designation_id == 152 || $designation_id == 153) {
                        $sub_array[] = $freeze_boq_amount;
                    }
                    if ($user_type == 1 || $designation_id == 72 || $designation_id == 45 || $designation_id == 48 || $designation_id == 49 || $designation_id == 50 || $designation_id == 152 || $designation_id == 153) {
                        $raw_amount_received = !empty($client_details->amount_received) ? str_replace(',', '', (string)$client_details->amount_received) : 0;
                        $clean_amount_received = floatval($raw_amount_received);

                        $total_paid = isset($payments_map[$cid]) && $payments_map[$cid] > 0
                            ? floatval($payments_map[$cid])
                            : $clean_amount_received;

                        $freeze_boq_calc = !empty($freeze_boq_amount) ? floatval(str_replace(',', '', (string)$freeze_boq_amount)) : 0;
                        $payment_percentage = ($freeze_boq_calc > 0)
                            ? min(100, round(($total_paid / $freeze_boq_calc) * 100, 2))
                            : 0;

                        $balance_amount = ($freeze_boq_calc > $total_paid) ? ($freeze_boq_calc - $total_paid) : 0;

                        $advanceStatus    = ($clean_amount_received > 0) ? 'Done' : 'Pending';
                        $designerStatus   = !empty($task_status_map[$cid]['designer_site_visit_date']) ? 'Done' : 'Pending';
                        $siteStartStatus  = !empty($task_status_map[$cid]['site_start_date']) ? 'Done' : 'Pending';
                        $validationStatus = !empty($task_status_map[$cid]['site_validation']) ? 'Done' : 'Pending';
                        $dispatchStatus   = !empty($task_status_map[$cid]['dispatch_date']) ? 'Done' : 'Pending';

                        $plan = trim($client_details->payment_plan ?? '');
                        $requiredPercent = 0;

                        if (in_array($plan, ['Plan 1', 'Plan 3'])) {
                            if ($advanceStatus == 'Done') {
                                $requiredPercent = 10;
                            }
                            if ($designerStatus == 'Done') {
                                $requiredPercent = 20;
                            }
                            if ($siteStartStatus == 'Done') {
                                $requiredPercent = 40;
                            }
                            if ($validationStatus == 'Done') {
                                $requiredPercent = 80;
                            }
                            if ($dispatchStatus == 'Done') {
                                $requiredPercent = 100;
                            }
                        } elseif ($plan == 'Plan 2') {
                            if ($advanceStatus == 'Done') {
                                $requiredPercent = 10;
                            }
                            if ($designerStatus == 'Done') {
                                $requiredPercent = 20;
                            }
                            if ($validationStatus == 'Done') {
                                $requiredPercent = 60;
                            }
                            if ($dispatchStatus == 'Done') {
                                $requiredPercent = 100;
                            }
                        }

                        $color_status = $this->_get_payment_color_status($payment_percentage, $requiredPercent);
                        if ($color_status === 'green') {
                            $barClass = 'progress-bar-success';
                            $textClass = 'text-success';
                        } else {
                            $barClass = 'progress-bar-danger';
                            $textClass = 'text-danger';
                        }

                        $inv_btn_cell = '';
                        if ($has_invoice_access) {
                            $inv_btn_cell = '
<button type="button" class="btn btn-xs btn-default client_invoice_modal_btn" 
    data-client-id="' . $cid . '" 
    data-client-name="' . html_escape($client_name) . '" 
    data-client-sr-id="' . html_escape($client_details->client_sr_id) . '" 
    title="Invoices" 
    style="margin-top:3px; padding:1px 6px; font-size:10px; border-color:#cbd5e1; color:#0284c7; background:#f8fafc; border-radius:3px; display:inline-block;">
    <i class="fa fa-file-text-o"></i> Invoices
</button>';
                        }

                        $balClass = ($balance_amount <= 0 && $total_paid > 0) ? 'text-success' : 'text-danger';
                        $sub_array[] = '
<b class="' . $textClass . '">₹' . number_format($total_paid, 0) . '</b>
<br>
<div class="progress" style="margin-bottom:0;height:8px;">
    <div class="progress-bar ' . $barClass . '"
         role="progressbar"
         style="width:' . $payment_percentage . '%">
    </div>
</div>
<small>' . $payment_percentage . '% Paid</small>
<div style="margin-top:2px; font-size:11px; line-height:1.2;">
    <span style="color:#64748b; font-weight:600;">Bal:</span> <b class="' . $balClass . '" style="font-size:11px;">₹' . number_format($balance_amount, 0) . '</b>
</div>' . $inv_btn_cell;
                    }
                }

                if (empty($is_finance_manager)) {
                    $sub_array[] = $client_details->sales_person_name;
                }

                // Assigned Team HTML
                $assign_team_html = '';
                if (!empty($assign_team_map[$cid])) {
                    $grouped_team = [];
                    foreach ($assign_team_map[$cid] as $member) {
                        $u_fname = $user_map[$member->user_id] ?? null;
                        if (!empty($u_fname)) {
                            $grouped_team[$member->member_profile][] = $u_fname;
                        }
                    }
                    if (!empty($grouped_team)) {
                        foreach ($grouped_team as $role => $names) {
                            $assign_team_html .= '<strong>' . $role . '</strong>: ' . implode(', ', array_unique($names)) . '<br>';
                        }
                    } else {
                        $assign_team_html = '-';
                    }
                } else {
                    $assign_team_html = '-';
                }
                if (empty($is_finance_manager)) {
                    $sub_array[] = $assign_team_html;
                }

                // Hand Over Request Status
                $status = $client_details->hand_over_request_status;
                $remark = $client_details->hand_over_remark;
                $hand_date = $client_details->hand_over_request_date;
                $approved_at = $client_details->approved_at;

                if ($status == 'Approved') {
                    $class = 'label label-success';
                } elseif ($status == 'Reject') {
                    $class = 'label label-danger';
                } else {
                    $class = 'label label-warning';
                }

                $status_html = '<span class="' . $class . '">' . $status . '</span>';
                if (!empty($remark)) {
                    $status_html .= '<br>Remark : ' . $remark;
                }

                if (!empty($hand_date) && $hand_date != '0000-00-00' && strtotime($hand_date)) {
                    $formatted_date = date('d M Y', strtotime($hand_date));
                } else {
                    $formatted_date = 'NA';
                }

                if (empty($is_finance_manager)) {
                    $sub_array[] = $status_html . '<br> Date : ' . $formatted_date;
                }

                // Actions
                $action .= btn_view('admin/client/details/' . $client_details->client_id) . ' ';
                $ho_status = trim($client_details->hand_over_request_status ?? '');

                $latest_escalation_status = $escalation_map[$cid] ?? null;
                $btn_class = 'btn-success';
                if (!empty($latest_escalation_status)) {
                    if (in_array($latest_escalation_status, ['Open', 'Replied'])) {
                        $btn_class = 'btn-warning';
                    } elseif ($latest_escalation_status == 'Closed') {
                        $btn_class = 'btn-info';
                    }
                }

                $action .= '
<button
    type="button"
    class="btn btn-xs ' . $btn_class . ' escalation_btn"
    data-toggle="modal"
    data-target="#escalationModal"
    data-client-id="' . $client_details->client_id . '"
    title="Escalation">
    <i class="fa fa-exclamation-triangle"></i>
</button>';

                if ($has_invoice_access) {
                    $action .= '
<button
    type="button"
    class="btn btn-xs btn-warning client_invoice_modal_btn"
    data-client-id="' . $client_details->client_id . '"
    data-client-name="' . html_escape($client_name) . '"
    data-client-sr-id="' . html_escape($client_details->client_sr_id) . '"
    title="Invoices">
    <i class="fa fa-file-text-o"></i>
</button> ';
                }

                if (empty($ho_status) || $ho_status == 'Reject') {
                    $action .= '
                <button 
                    type="button"
                    class="btn btn-xs btn-primary bulk_assign_btn"
                    title="Hand Over Request"
                    data-toggle="modal"
                    data-target="#bulkAssignModal"
                    data-client-id="' . $client_details->client_id . '"
                    data-sales-manage-name="' . $client_details->sales_manage_name . '"
                    data-sales_manager_id="' . $client_details->sales_manager_id . '"
                    >
                    <span class="fa fa-paper-plane"></span>
                </button>';
                } elseif ($ho_status == 'Pending') {
                    if ($user_type == 1 || check_permission('handover_accept_reject')) {
                        $action .= '
    <button 
        type="button"
        class="btn btn-xs btn-success approve_request_btn"
        title="Approve Hand Over"
        data-toggle="modal"
        data-target="#approveHandOverModal"
        data-leads_id="' . $client_details->leads_id . '"
        data-praposal_id="' . $client_details->praposal_id . '"
        data-client-id="' . $client_details->client_id . '"
        data-sales-manage-name="' . $client_details->sales_manage_name . '"
        >
        <span class="fa fa-check"></span>
    </button>';
                    }
                }

                if ($user_type == 1 || $designation_id == 45) {
                    if ($client_details->go_ahead != 'Done') {
                        if (!empty($final_design)) {
                            $action .= '
<button 
    type="button"
    class="btn btn-xs btn-primary bulk_assign_btn"
    title="Go Ahead"
    data-toggle="modal"
    data-target="#go_ahead_Modal"
    data-client-id="' . $client_details->client_id . '"
    data-sales-manage-name="' . $client_details->sales_manage_name . '"
    >
   Go Ahead
</button>';
                        }
                    } else {
                        $action .= '<i class="fa fa-handshake-o" style="color: green; font-size:20px"></i>';
                    }
                }

                // Phase Tracker
                $validation_checklist_status = (
                    !empty($validation_map[$cid]) &&
                    !empty($validation_map[$cid]->validation_checklist) &&
                    !empty($validation_map[$cid]->manual_correction_file)
                ) ? 1 : 0;

                $handover_status = ($client_details->go_ahead == 'Done') ? 1 : 0;

                $tracker = [
                    'Civil Drawing'       => !empty($two_d_counts[$cid]) ? 1 : 0,
                    'Design Finalization' => !empty($task_status_map[$cid]['design_finalization']) ? 1 : 0,
                    'Material Selection'  => !empty($task_status_map[$cid]['material_selection']) ? 1 : 0,
                    '3D'                  => !empty($service_req_map[$cid]['3d Design']) ? 1 : 0,
                    'Validation'          => $validation_checklist_status,
                    'Wall Electrical'     => !empty($task_status_map[$cid]['wall_electrical_drawing']) ? 1 : 0,
                    'Production File'     => !empty($two_d_design_map[$cid]) ? 1 : 0,
                    'Site Start'          => !empty($task_status_map[$cid]['site_start_date']) ? 1 : 0,
                    'BOM'                 => !empty($service_req_map[$cid]['bom']) ? 1 : 0,
                    'Dispatch'            => !empty($task_status_map[$cid]['dispatch_date']) ? 1 : 0,
                    'Handover'            => $handover_status,
                ];

                $phases = [
                    1 => ['Civil Drawing', 'Design Finalization', 'Material Selection', '3D', 'Validation', 'Wall Electrical', 'Production File'],
                    2 => ['Site Start'],
                    3 => ['BOM', 'Dispatch'],
                    4 => ['Handover']
                ];

                $currentPhase = 1;
                foreach ($phases as $phaseNo => $items) {
                    $complete = true;
                    foreach ($items as $item) {
                        if (empty($tracker[$item])) {
                            $complete = false;
                            $currentPhase = $phaseNo;
                            break;
                        }
                    }
                    if (!$complete) {
                        break;
                    }
                    $currentPhase = 4;
                }

                // Calculate Total Delay for this client
                $client_total_delay_days = 0;
                $t_manual = $timeline_dates_map[$cid] ?? null;
                $c_tasks = $task_status_full_map[$cid] ?? [];

                $all_c_keys = array_unique(array_merge($timeline_task_columns, array_keys($c_tasks)));

                foreach ($all_c_keys as $col_key) {
                    $raw_task_date = (!empty($t_manual) && isset($t_manual->$col_key) && !empty($t_manual->$col_key))
                        ? trim($t_manual->$col_key)
                        : (!empty($c_tasks[$col_key]->task_date) ? trim($c_tasks[$col_key]->task_date) : '');

                    $is_valid_date = false;
                    $target_date_str = '';
                    if (!empty($raw_task_date)) {
                        if (preg_match_all('/\b\d{1,4}[-\/]\d{1,2}[-\/]\d{1,4}\b/', $raw_task_date, $matches) && !empty($matches[0])) {
                            $target_date_str = end($matches[0]);
                        } else {
                            $target_date_str = trim($raw_task_date);
                        }
                        $ts_target = strtotime($target_date_str);
                        if ($ts_target !== false && $ts_target > 0 && (int)date('Y', $ts_target) > 2000) {
                            $is_valid_date = true;
                        }
                    }

                    $status_row = $c_tasks[$col_key] ?? null;
                    $is_done = (!empty($status_row) && $status_row->status == 'Done');
                    $completed_at = ($is_done && !empty($status_row->completed_at) && $status_row->completed_at != '0000-00-00 00:00:00') ? $status_row->completed_at : null;

                    if ($is_done) {
                        $delay_days = null;
                        if ($status_row->delay_days !== null && $status_row->delay_days !== '') {
                            $delay_days = (int)$status_row->delay_days;
                        } elseif ($is_valid_date && !empty($completed_at)) {
                            $date_target = new DateTime(date('Y-m-d', strtotime($target_date_str)));
                            $date_completed = new DateTime(date('Y-m-d', strtotime($completed_at)));
                            $diff = $date_target->diff($date_completed);
                            $delay_days = (int)$diff->format('%r%a');
                        }

                        if ($delay_days !== null && $delay_days > 0) {
                            $client_total_delay_days += $delay_days;
                        }
                    } else {
                        // Pending task: check running delay
                        if ($is_valid_date) {
                            $date_target = new DateTime(date('Y-m-d', strtotime($target_date_str)));
                            $date_today = new DateTime(date('Y-m-d'));
                            $diff = $date_target->diff($date_today);
                            $running_days = (int)$diff->format('%r%a');

                            if ($running_days > 0) {
                                $client_total_delay_days += $running_days;
                            }
                        }
                    }
                }

                $phase_html = '<span class="label label-info">Phase ' . $currentPhase . '</span>';
                if ($client_total_delay_days > 0) {
                    $phase_html .= '<br><span class="label label-danger" style="margin-top:4px; display:inline-block; font-size:10px; padding:3px 6px;"><i class="fa fa-clock-o"></i> Delay: ' . $client_total_delay_days . ' ' . (($client_total_delay_days == 1) ? 'Day' : 'Days') . '</span>';
                }

                if (empty($is_finance_manager)) {
                    $sub_array[] = $phase_html;
                }
                $sub_array[] = $action;
                $data[] = $sub_array;
            }

            $records_total = !empty($base_custom_where)
                ? $this->datatables->count_filtered_custom($where, null, $base_custom_where)
                : $this->datatables->get_all_data($where);

            $output = array(
                "draw" => intval($_POST["draw"] ?? 1),
                "recordsTotal" => $records_total,
                "recordsFiltered" => $this->datatables
                    ->count_filtered_custom($where, null, $custom_where),
                "data" => $data,
                "stats" => $this->get_client_summary_stats()
            );

            echo json_encode($output);
            exit;
        } else {
            redirect('admin/dashboard');
        }
    }

    /**
     * Fetch filtered clients data without pagination limit for Excel and PDF exports
     */
    private function get_filtered_clients_data()
    {
        $kt_meeting_from = $this->input->get_post('kt_meeting_from');
        $kt_meeting_to   = $this->input->get_post('kt_meeting_to');

        $site_validation_from = $this->input->get_post('site_validation_from');
        $site_validation_to   = $this->input->get_post('site_validation_to');

        $dispatch_date_from = $this->input->get_post('dispatch_date_from');
        $dispatch_date_to   = $this->input->get_post('dispatch_date_to');

        $site_start_date_from = $this->input->get_post('site_start_date_from');
        $site_start_date_to   = $this->input->get_post('site_start_date_to');

        $hand_over_request_date_from = $this->input->get_post('hand_over_request_date_from');
        $hand_over_request_date_to   = $this->input->get_post('hand_over_request_date_to');

        $onboard_date_from = $this->input->get_post('onboard_date_from');
        $onboard_date_to   = $this->input->get_post('onboard_date_to');
        $onboard_preset    = $this->input->get_post('onboard_preset');

        if ($onboard_preset == '1_week' || $onboard_preset == '7_days') {
            $onboard_date_from = date('Y-m-d', strtotime('-7 days'));
            $onboard_date_to   = date('Y-m-d');
        } elseif ($onboard_preset == 'this_month') {
            $onboard_date_from = date('Y-m-01');
            $onboard_date_to   = date('Y-m-d');
        } elseif ($onboard_preset == '1_month' || $onboard_preset == '30_days') {
            $onboard_date_from = date('Y-m-d', strtotime('-30 days'));
            $onboard_date_to   = date('Y-m-d');
        }

        $operation_status_filter = $this->input->get_post('operation_status_filter');
        $region_filter           = $this->input->get_post('region_filter');
        $assign_user_id          = $this->input->get_post('assign_user_id');
        $payment_filter          = $this->input->get_post('payment_filter');
        $search                  = trim($this->input->get_post('search') ?? '');

        $user_id        = $this->session->userdata('user_id');
        $user_type      = $this->session->userdata('user_type');
        $designation_id = $this->session->userdata('designations_id');

        $this->load->helper('permission_helper');
        $has_all_client_perm     = check_permission('all_client_list', $user_id);
        $has_region_client_perm  = check_permission('region_wise_client', $user_id);
        $has_only_assigned_perm  = check_permission('only_assigned_client', $user_id);

        $filter_descriptions = [];

        // 1. Resolve Permissions Lookups
        $user_assigned_regions = [];
        $assigned_client_ids = [];
        $permission_lead_ids = [];

        if ($user_type == 1 || $has_all_client_perm) {
            // Admin or all_client_list
        } elseif ($has_region_client_perm) {
            $user_acc_row = $this->db->select('user_region')->where('user_id', $user_id)->get('tbl_account_details')->row();
            if (!empty($user_acc_row->user_region)) {
                $raw_parts = explode(',', $user_acc_row->user_region);
                foreach ($raw_parts as $rp) {
                    $rp = trim($rp);
                    if ($rp !== '') $user_assigned_regions[] = $rp;
                }
            }
        } elseif ($has_only_assigned_perm || !in_array($designation_id, [45, 39, 76, 71, 72, 77, 128, 150, 153])) {
            $assign_team = $this->db->select('client_id')->where('user_id', $user_id)->get('tbl_client_assign_team')->result();
            if (!empty($assign_team)) {
                foreach ($assign_team as $row) {
                    $assigned_client_ids[] = $row->client_id;
                }
            }
            $perm_leads = $this->db->select('leads_id')->like('permission', '"' . $user_id . '"')->get('tbl_leads')->result_array();
            if (!empty($perm_leads)) {
                $permission_lead_ids = array_column($perm_leads, 'leads_id');
            }
        }

        // 2. Assign user filter lookup
        $filtered_assign_user_cids = null;
        if (!empty($assign_user_id)) {
            $u_row = $this->db->select('fullname')->where('user_id', $assign_user_id)->get('tbl_account_details')->row();
            if ($u_row) $filter_descriptions[] = 'Assigned User: ' . $u_row->fullname;
            $filtered_cids = $this->db->select('client_id')->where('user_id', $assign_user_id)->get('tbl_client_assign_team')->result_array();
            $filtered_assign_user_cids = !empty($filtered_cids) ? array_unique(array_column($filtered_cids, 'client_id')) : [0];
        }

        // 3. Helper closure for timeline ranges
        $filter_timeline_range_fn = function ($table_field, $from, $to, $db) {
            if (empty($from) || empty($to)) return [];
            $rows = $db->select('client_id, ' . $table_field)->get('timeline_manual_dates')->result();
            $client_ids = [];
            foreach ($rows as $row) {
                $value = $row->$table_field;
                if (empty($value)) continue;
                $dates = (strpos($value, ' - ') !== false) ? explode(' - ', $value) : [$value];
                foreach ($dates as $single_date) {
                    $single_date = trim($single_date);
                    $date = DateTime::createFromFormat('d-m-Y', $single_date);
                    if (!$date) continue;
                    $current = $date->format('Y-m-d');
                    if ($current >= $from && $current <= $to) {
                        $client_ids[] = $row->client_id;
                        break;
                    }
                }
            }
            return array_unique($client_ids);
        };

        // Site validation filter lookup
        $filtered_site_val_cids = null;
        if (!empty($site_validation_from) && !empty($site_validation_to)) {
            $cids = $filter_timeline_range_fn('site_validation', $site_validation_from, $site_validation_to, $this->db);
            $filtered_site_val_cids = !empty($cids) ? $cids : [0];
            $filter_descriptions[] = 'Site Validation: ' . $site_validation_from . ' to ' . $site_validation_to;
        }

        // Dispatch date filter lookup
        $filtered_dispatch_cids = null;
        if (!empty($dispatch_date_from) && !empty($dispatch_date_to)) {
            $filtered_cids = $this->db->select('client_id')->where('request_type', 'dispatch')->where('DATE(request_date) >=', $dispatch_date_from)->where('DATE(request_date) <=', $dispatch_date_to)->get('tbl_client_service_request')->result_array();
            $cids = array_unique(array_column($filtered_cids, 'client_id'));
            $filtered_dispatch_cids = !empty($cids) ? $cids : [0];
            $filter_descriptions[] = 'Dispatch: ' . $dispatch_date_from . ' to ' . $dispatch_date_to;
        }

        // Site start filter lookup
        $filtered_site_start_cids = null;
        if (!empty($site_start_date_from) && !empty($site_start_date_to)) {
            $cids = $filter_timeline_range_fn('site_start_date', $site_start_date_from, $site_start_date_to, $this->db);
            $filtered_site_start_cids = !empty($cids) ? $cids : [0];
            $filter_descriptions[] = 'Site Start: ' . $site_start_date_from . ' to ' . $site_start_date_to;
        }

        // KT meeting filter lookup
        $filtered_kt_cids = null;
        if (!empty($kt_meeting_from) && !empty($kt_meeting_to)) {
            $filtered_cids = $this->db->select('client_id')->where('task_name', 'KT meetings done')->where('start_date >=', $kt_meeting_from)->where('start_date <=', $kt_meeting_to)->get('tbl_client_timeline')->result_array();
            $cids = array_unique(array_column($filtered_cids, 'client_id'));
            $filtered_kt_cids = !empty($cids) ? $cids : [0];
            $filter_descriptions[] = 'KT Meeting: ' . $kt_meeting_from . ' to ' . $kt_meeting_to;
        }

        // Payment filter lookup
        $filtered_payment_cids = null;
        if (in_array($payment_filter, ['red', 'green'])) {
            $filter_descriptions[] = 'Payment: ' . ucfirst($payment_filter);
            $all_clients = $this->db->select('client_id, leads_id, amount_received, payment_plan')->get('tbl_client')->result();
            $all_cids = array_column($all_clients, 'client_id');
            $all_lids = array_filter(array_column($all_clients, 'leads_id'));

            $all_payments = [];
            if (!empty($all_cids)) {
                $pr = $this->db->select('client_id, SUM(paid_amount) as total_paid')->where_in('client_id', $all_cids)->group_by('client_id')->get('tbl_client_payment_record')->result();
                foreach ($pr as $row) {
                    $all_payments[$row->client_id] = $row->total_paid;
                }
            }

            $all_proposals = [];
            if (!empty($all_lids)) {
                $prp = $this->db->select('id, lead_id, totalToBePaid')->where_in('lead_id', $all_lids)->order_by('id', 'ASC')->get('proposals')->result();
                foreach ($prp as $row) {
                    $all_proposals[$row->lead_id] = $row->totalToBePaid;
                }
            }

            $all_tasks = [];
            if (!empty($all_cids)) {
                $tsks = $this->db->select('client_id, task_name, status')->where_in('client_id', $all_cids)->where_in('task_name', ['designer_site_visit_date', 'site_start_date', 'site_validation', 'dispatch_date'])->get('timeline_task_status')->result();
                foreach ($tsks as $row) {
                    $all_tasks[$row->client_id][$row->task_name] = ($row->status == 'Done');
                }
            }

            $matching_client_ids = [];
            foreach ($all_clients as $cl) {
                $cid = $cl->client_id;
                $lid = $cl->leads_id;
                $total_paid = isset($all_payments[$cid]) && $all_payments[$cid] > 0 ? $all_payments[$cid] : (!empty($cl->amount_received) ? $cl->amount_received : 0);
                $freeze_boq_amt = isset($all_proposals[$lid]) ? $all_proposals[$lid] : 0;
                $payment_pct = ($freeze_boq_amt > 0) ? min(100, round(($total_paid / $freeze_boq_amt) * 100, 2)) : 0;

                $advStatus = (!empty($cl->amount_received) && $cl->amount_received > 0) ? 'Done' : 'Pending';
                $dsgStatus = !empty($all_tasks[$cid]['designer_site_visit_date']) ? 'Done' : 'Pending';
                $stStatus  = !empty($all_tasks[$cid]['site_start_date']) ? 'Done' : 'Pending';
                $valStatus = !empty($all_tasks[$cid]['site_validation']) ? 'Done' : 'Pending';
                $dspStatus = !empty($all_tasks[$cid]['dispatch_date']) ? 'Done' : 'Pending';

                $plan = trim($cl->payment_plan ?? '');
                $reqPercent = 0;
                if (in_array($plan, ['Plan 1', 'Plan 3'])) {
                    if ($advStatus == 'Done') $reqPercent = 10;
                    if ($dsgStatus == 'Done') $reqPercent = 20;
                    if ($stStatus == 'Done') $reqPercent = 40;
                    if ($valStatus == 'Done') $reqPercent = 80;
                    if ($dspStatus == 'Done') $reqPercent = 100;
                } elseif ($plan == 'Plan 2') {
                    if ($advStatus == 'Done') $reqPercent = 10;
                    if ($dsgStatus == 'Done') $reqPercent = 20;
                    if ($valStatus == 'Done') $reqPercent = 60;
                    if ($dspStatus == 'Done') $reqPercent = 100;
                }

                if ($this->_get_payment_color_status($payment_pct, $reqPercent) === $payment_filter) {
                    $matching_client_ids[] = $cid;
                }
            }

            $filtered_payment_cids = !empty($matching_client_ids) ? $matching_client_ids : [0];
        }

        // =========================================================================
        // NOW BUILD AND EXECUTE THE MAIN EXPORT QUERY
        // =========================================================================
        $this->db->select('
            tbl_client.*,
            tbl_customer_group.customer_group,
            tbl_account_details.fullname as primary_contact_name,
            tbl_leads.region as lead_region_from_leads
        ');
        $this->db->from('tbl_client');
        $this->db->join('tbl_customer_group', 'tbl_customer_group.customer_group_id = tbl_client.customer_group_id', 'left');
        $this->db->join('tbl_account_details', 'tbl_account_details.user_id = tbl_client.primary_contact', 'left');
        $this->db->join('tbl_leads', 'tbl_leads.leads_id = tbl_client.leads_id', 'left');

        // Apply Permissions
        if ($user_type == 1 || $has_all_client_perm) {
            // Admin or all_client_list
        } elseif ($has_region_client_perm) {
            if (!empty($user_assigned_regions)) {
                $this->db->group_start();
                $this->db->where_in('tbl_leads.region', $user_assigned_regions);
                $this->db->or_where_in('tbl_client.lead_region', $user_assigned_regions);
                $this->db->group_end();
            } else {
                $this->db->where('tbl_client.client_id', 0);
            }
        } elseif ($has_only_assigned_perm || !in_array($designation_id, [45, 39, 76, 71, 72, 77, 128, 150, 153])) {
            $this->db->group_start();
            $has_cond = false;
            if (!empty($assigned_client_ids)) {
                $this->db->where_in('tbl_client.client_id', $assigned_client_ids);
                $has_cond = true;
            }
            if (!empty($permission_lead_ids)) {
                if ($has_cond) {
                    $this->db->or_where_in('tbl_client.leads_id', $permission_lead_ids);
                } else {
                    $this->db->where_in('tbl_client.leads_id', $permission_lead_ids);
                    $has_cond = true;
                }
            }
            if (!$has_cond) {
                $this->db->where('tbl_client.client_id', 0);
            }
            $this->db->group_end();
        }

        // Onboard date filters
        if (!empty($onboard_date_from)) {
            $this->db->where('DATE(tbl_client.date_added) >=', $onboard_date_from);
            $filter_descriptions[] = 'From: ' . date('d-m-Y', strtotime($onboard_date_from));
        }
        if (!empty($onboard_date_to)) {
            $this->db->where('DATE(tbl_client.date_added) <=', $onboard_date_to);
            $filter_descriptions[] = 'To: ' . date('d-m-Y', strtotime($onboard_date_to));
        }

        // Operation status filter
        if (!empty($operation_status_filter)) {
            $filter_descriptions[] = 'Status: ' . $operation_status_filter;
            if (strcasecmp($operation_status_filter, 'Active') === 0) {
                $this->db->where("((tbl_client.operation_status IS NULL OR tbl_client.operation_status = '' OR tbl_client.operation_status = 'Unhold' OR tbl_client.operation_status = 'Active') AND (tbl_client.client_hold IS NULL OR tbl_client.client_hold = 0))", null, false);
            } elseif (strcasecmp($operation_status_filter, 'Hold') === 0) {
                $this->db->where("(tbl_client.operation_status = 'Hold' OR tbl_client.client_hold = 1)", null, false);
            } elseif (strcasecmp($operation_status_filter, 'Closed') === 0 || strcasecmp($operation_status_filter, 'Completed') === 0) {
                $this->db->where_in('tbl_client.operation_status', ['Completed', 'Closed']);
            } else {
                $this->db->where('tbl_client.operation_status', $operation_status_filter);
            }
        }

        // Region filter
        if (!empty($region_filter)) {
            $filter_descriptions[] = 'Region: ' . $region_filter;
            $this->db->group_start();
            $this->db->where('tbl_leads.region', $region_filter);
            $this->db->or_where('tbl_client.lead_region', $region_filter);
            $this->db->group_end();
        }

        // Assign user filter
        if ($filtered_assign_user_cids !== null) {
            $this->db->where_in('tbl_client.client_id', $filtered_assign_user_cids);
        }

        // Site validation filter
        if ($filtered_site_val_cids !== null) {
            $this->db->where_in('tbl_client.client_id', $filtered_site_val_cids);
        }

        // Dispatch date filter
        if ($filtered_dispatch_cids !== null) {
            $this->db->where_in('tbl_client.client_id', $filtered_dispatch_cids);
        }

        // Site start filter
        if ($filtered_site_start_cids !== null) {
            $this->db->where_in('tbl_client.client_id', $filtered_site_start_cids);
        }

        // Handover date filter
        if (!empty($hand_over_request_date_from)) {
            $this->db->where('tbl_client.hand_over_request_date >=', $hand_over_request_date_from);
            $filter_descriptions[] = 'Handover From: ' . $hand_over_request_date_from;
        }
        if (!empty($hand_over_request_date_to)) {
            $this->db->where('tbl_client.hand_over_request_date <=', $hand_over_request_date_to);
            $filter_descriptions[] = 'Handover To: ' . $hand_over_request_date_to;
        }

        // KT meeting filter
        if ($filtered_kt_cids !== null) {
            $this->db->where_in('tbl_client.client_id', $filtered_kt_cids);
        }

        // Payment filter
        if ($filtered_payment_cids !== null) {
            $this->db->where_in('tbl_client.client_id', $filtered_payment_cids);
        }

        // Search term
        if (!empty($search)) {
            $filter_descriptions[] = 'Search: "' . $search . '"';
            $this->db->group_start();
            $this->db->like('tbl_client.name', $search);
            $this->db->or_like('tbl_client.client_sr_id', $search);
            $this->db->or_like('tbl_client.mobile', $search);
            $this->db->or_like('tbl_client.email', $search);
            $this->db->or_like('tbl_client.sales_manage_name', $search);
            $this->db->group_end();
        }

        $this->db->order_by('tbl_client.client_id', 'DESC');
        $fetch_data = $this->db->get()->result();

        // High performance batch preloading
        $batch_client_ids = [];
        $batch_leads_ids  = [];
        foreach ($fetch_data as $row) {
            $batch_client_ids[] = $row->client_id;
            if (!empty($row->leads_id)) {
                $batch_leads_ids[] = $row->leads_id;
            }
        }
        $batch_client_ids = array_unique($batch_client_ids);
        $batch_leads_ids  = array_unique($batch_leads_ids);

        // 1. Proposals Map
        $proposals_map = [];
        if (!empty($batch_leads_ids)) {
            $pr_res = $this->db->select('id, lead_id, totalToBePaid, grand_total')->where_in('lead_id', $batch_leads_ids)->order_by('id', 'ASC')->get('proposals')->result();
            foreach ($pr_res as $pr) {
                $proposals_map[$pr->lead_id] = $pr;
            }
        }

        // 2. Payments Map
        $payments_map = [];
        if (!empty($batch_client_ids)) {
            $pay_res = $this->db->select('client_id, SUM(paid_amount) as total_paid')->where_in('client_id', $batch_client_ids)->group_by('client_id')->get('tbl_client_payment_record')->result();
            foreach ($pay_res as $pay) {
                $payments_map[$pay->client_id] = $pay->total_paid;
            }
        }

        // 3. Assign Team Map
        $assign_team_map = [];
        if (!empty($batch_client_ids)) {
            $atm_res = $this->db
                ->select('tbl_client_assign_team.client_id, tbl_client_assign_team.member_profile, tbl_account_details.fullname')
                ->join('tbl_account_details', 'tbl_account_details.user_id = tbl_client_assign_team.user_id', 'left')
                ->where_in('tbl_client_assign_team.client_id', $batch_client_ids)
                ->where_in('tbl_client_assign_team.member_profile', ['Designer', 'Project Manager', 'Supervisor'])
                ->get('tbl_client_assign_team')
                ->result();
            foreach ($atm_res as $atm) {
                if (!empty($atm->fullname)) {
                    $assign_team_map[$atm->client_id][$atm->member_profile][] = $atm->fullname;
                }
            }
        }

        // 4. Task Statuses Map
        $task_status_map = [];
        $task_status_full_map = [];
        if (!empty($batch_client_ids)) {
            $tsk_res = $this->db->select('client_id, task_name, status, task_date, delay_days, completed_at')->where_in('client_id', $batch_client_ids)->get('timeline_task_status')->result();
            foreach ($tsk_res as $tsk) {
                $task_status_map[$tsk->client_id][$tsk->task_name] = ($tsk->status == 'Done') ? 1 : 0;
                $task_status_full_map[$tsk->client_id][$tsk->task_name] = $tsk;
            }
        }

        $timeline_task_columns = [
            'designer_site_visit_date',
            'site_start_date',
            'factory_start_date',
            'design_presentation',
            'design_finalization',
            'wall_design',
            'material_selection',
            'three_d_design',
            'site_validation',
            'washroom_plumbing',
            'correction_drawing',
            'production_drawing',
            'dispatch_date',
            'mom_checklist',
            'wall_electrical_drawing'
        ];

        // 5. Timeline Manual Dates Map
        $timeline_dates_map = [];
        if (!empty($batch_client_ids)) {
            $tmd_res = $this->db->where_in('client_id', $batch_client_ids)->get('timeline_manual_dates')->result();
            foreach ($tmd_res as $tmd) {
                $timeline_dates_map[$tmd->client_id] = $tmd;
            }
        }

        // 6. 2D Designs Map & Counts
        $two_d_design_map = [];
        $two_d_counts = [];
        if (!empty($batch_client_ids)) {
            $d2_res = $this->db->select('client_id, design_type, is_final, status')->where_in('client_id', $batch_client_ids)->get('tbl_client_two_d_design')->result();
            foreach ($d2_res as $d2) {
                $two_d_counts[$d2->client_id] = ($two_d_counts[$d2->client_id] ?? 0) + 1;
                if ($d2->design_type == 'Modular Design' && $d2->is_final == 1 && $d2->status == 'Approved') {
                    $two_d_design_map[$d2->client_id] = true;
                }
            }
        }

        // 7. Validation Files Map
        $validation_map = [];
        if (!empty($batch_client_ids)) {
            $vf_res = $this->db->select('client_id, validation_checklist, manual_correction_file')->where_in('client_id', $batch_client_ids)->get('tbl_client_validation_files')->result();
            foreach ($vf_res as $vf) {
                $validation_map[$vf->client_id] = $vf;
            }
        }

        // 8. Service Requests Map
        $service_req_map = [];
        if (!empty($batch_client_ids)) {
            $sr_res = $this->db->select('client_id, request_type')->where_in('client_id', $batch_client_ids)->where_in('request_type', ['3d Design', 'bom'])->get('tbl_client_service_request')->result();
            foreach ($sr_res as $sr) {
                $service_req_map[$sr->client_id][$sr->request_type] = true;
            }
        }

        // Process formatted rows
        $processed_clients = [];
        foreach ($fetch_data as $client) {
            $cid = $client->client_id;
            $lid = $client->leads_id;

            // Freeze BOQ Amount
            $freeze_boq = 0;
            if (!empty($lid) && isset($proposals_map[$lid])) {
                $freeze_boq = $proposals_map[$lid]->totalToBePaid;
            } elseif (!empty($client->freeze_boq_amount)) {
                $freeze_boq = $client->freeze_boq_amount;
            }

            // Amount Received
            $raw_amt = !empty($client->amount_received) ? str_replace(',', '', (string)$client->amount_received) : 0;
            $total_paid = isset($payments_map[$cid]) && $payments_map[$cid] > 0 ? $payments_map[$cid] : floatval($raw_amt);

            // Region
            $region = !empty($client->lead_region_from_leads) ? trim($client->lead_region_from_leads) : (!empty($client->lead_region) ? trim($client->lead_region) : '-');

            // Operation Status
            $op_status = !empty($client->operation_status) ? trim($client->operation_status) : ((!empty($client->client_hold) && $client->client_hold == 1) ? 'Hold' : 'Active');

            // Assign Team
            $designer = isset($assign_team_map[$cid]['Designer']) ? implode(', ', array_unique($assign_team_map[$cid]['Designer'])) : '-';
            $pm       = isset($assign_team_map[$cid]['Project Manager']) ? implode(', ', array_unique($assign_team_map[$cid]['Project Manager'])) : '-';
            $sup      = isset($assign_team_map[$cid]['Supervisor']) ? implode(', ', array_unique($assign_team_map[$cid]['Supervisor'])) : '-';

            // Phase calculation
            $validation_checklist_status = (
                !empty($validation_map[$cid]) &&
                !empty($validation_map[$cid]->validation_checklist) &&
                !empty($validation_map[$cid]->manual_correction_file)
            ) ? 1 : 0;

            $handover_status = ($client->go_ahead == 'Done') ? 1 : 0;

            $tracker = [
                'Civil Drawing'       => !empty($two_d_counts[$cid]) ? 1 : 0,
                'Design Finalization' => !empty($task_status_map[$cid]['design_finalization']) ? 1 : 0,
                'Material Selection'  => !empty($task_status_map[$cid]['material_selection']) ? 1 : 0,
                '3D'                  => !empty($service_req_map[$cid]['3d Design']) ? 1 : 0,
                'Validation'          => $validation_checklist_status,
                'Wall Electrical'     => !empty($task_status_map[$cid]['wall_electrical_drawing']) ? 1 : 0,
                'Production File'     => !empty($two_d_design_map[$cid]) ? 1 : 0,
                'Site Start'          => !empty($task_status_map[$cid]['site_start_date']) ? 1 : 0,
                'BOM'                 => !empty($service_req_map[$cid]['bom']) ? 1 : 0,
                'Dispatch'            => !empty($task_status_map[$cid]['dispatch_date']) ? 1 : 0,
                'Handover'            => $handover_status,
            ];

            $phases = [
                1 => ['Civil Drawing', 'Design Finalization', 'Material Selection', '3D', 'Validation', 'Wall Electrical', 'Production File'],
                2 => ['Site Start'],
                3 => ['BOM', 'Dispatch'],
                4 => ['Handover']
            ];

            $currentPhase = 1;
            foreach ($phases as $phaseNo => $items) {
                $complete = true;
                foreach ($items as $item) {
                    if (empty($tracker[$item])) {
                        $complete = false;
                        $currentPhase = $phaseNo;
                        break;
                    }
                }
                if (!$complete) break;
                $currentPhase = 4;
            }

            // Total delay
            $client_total_delay_days = 0;
            $t_manual = $timeline_dates_map[$cid] ?? null;
            $c_tasks = $task_status_full_map[$cid] ?? [];
            $all_c_keys = array_unique(array_merge($timeline_task_columns, array_keys($c_tasks)));

            foreach ($all_c_keys as $col_key) {
                $raw_task_date = (!empty($t_manual) && isset($t_manual->$col_key) && !empty($t_manual->$col_key))
                    ? trim($t_manual->$col_key)
                    : (!empty($c_tasks[$col_key]->task_date) ? trim($c_tasks[$col_key]->task_date) : '');

                $is_valid_date = false;
                $target_date_str = '';
                if (!empty($raw_task_date)) {
                    if (preg_match_all('/\b\d{1,4}[-\/]\d{1,2}[-\/]\d{1,4}\b/', $raw_task_date, $matches) && !empty($matches[0])) {
                        $target_date_str = end($matches[0]);
                    } else {
                        $target_date_str = trim($raw_task_date);
                    }
                    $ts_target = strtotime($target_date_str);
                    if ($ts_target !== false && $ts_target > 0 && (int)date('Y', $ts_target) > 2000) {
                        $is_valid_date = true;
                    }
                }

                $status_row = $c_tasks[$col_key] ?? null;
                $is_done = (!empty($status_row) && $status_row->status == 'Done');
                $completed_at = ($is_done && !empty($status_row->completed_at) && $status_row->completed_at != '0000-00-00 00:00:00') ? $status_row->completed_at : null;

                if ($is_done) {
                    $delay_days = null;
                    if ($status_row->delay_days !== null && $status_row->delay_days !== '') {
                        $delay_days = (int)$status_row->delay_days;
                    } elseif ($is_valid_date && !empty($completed_at)) {
                        $date_target = new DateTime(date('Y-m-d', strtotime($target_date_str)));
                        $date_completed = new DateTime(date('Y-m-d', strtotime($completed_at)));
                        $diff = $date_target->diff($date_completed);
                        $delay_days = (int)$diff->format('%r%a');
                    }
                    if ($delay_days !== null && $delay_days > 0) {
                        $client_total_delay_days += $delay_days;
                    }
                } else {
                    if ($is_valid_date) {
                        $date_target = new DateTime(date('Y-m-d', strtotime($target_date_str)));
                        $date_today = new DateTime(date('Y-m-d'));
                        $diff = $date_target->diff($date_today);
                        $running_days = (int)$diff->format('%r%a');
                        if ($running_days > 0) {
                            $client_total_delay_days += $running_days;
                        }
                    }
                }
            }

            $processed_clients[] = [
                'client_id'          => $cid,
                'client_sr_id'       => $client->client_sr_id,
                'name'               => $client->name,
                'mobile'             => !empty($client->mobile) ? $client->mobile : (!empty($client->phone) ? $client->phone : '-'),
                'email'              => !empty($client->email) ? $client->email : '-',
                'region'             => $region,
                'date_added'         => !empty($client->date_added) ? date('d-m-Y', strtotime($client->date_added)) : '-',
                'operation_status'   => $op_status,
                'freeze_boq_amount'  => is_numeric($freeze_boq) ? number_format((float)$freeze_boq, 2) : $freeze_boq,
                'amount_received'    => is_numeric($total_paid) ? number_format((float)$total_paid, 2) : $total_paid,
                'payment_plan'       => !empty($client->payment_plan) ? $client->payment_plan : '-',
                'sales_manager'      => !empty($client->sales_manage_name) ? $client->sales_manage_name : (!empty($client->sales_person_name) ? $client->sales_person_name : '-'),
                'designer'           => $designer,
                'project_manager'    => $pm,
                'supervisor'         => $sup,
                'hand_over_status'   => !empty($client->hand_over_request_status) ? $client->hand_over_request_status : '-',
                'hand_over_date'     => !empty($client->hand_over_request_date) ? date('d-m-Y', strtotime($client->hand_over_request_date)) : '-',
                'phase'              => 'Phase ' . $currentPhase,
                'total_delay'        => $client_total_delay_days
            ];
        }

        $filter_desc_text = !empty($filter_descriptions) ? implode(' | ', $filter_descriptions) : 'All Clients (No Active Filter)';

        return [
            'clients'     => $processed_clients,
            'filter_desc' => $filter_desc_text
        ];
    }

    /**
     * Download Filtered Client List as Excel (CSV with UTF-8 BOM for MS Excel)
     */
    public function export_excel()
    {
        $user_id   = $this->session->userdata('user_id');
        $this->load->helper('permission_helper');

        if (!can_export_client_data($user_id)) {
            set_alert('error', 'Access Denied: Only Admin and Finance Manager can export data.');
            redirect('admin/client/manage_client');
            return;
        }

        $export_data = $this->get_filtered_clients_data();
        $clients = $export_data['clients'];

        $filename = 'Client_List_' . date('Y-m-d_His') . '.csv';

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $output = fopen('php://output', 'w');
        // UTF-8 BOM so Microsoft Excel opens Unicode cleanly
        fputs($output, "\xEF\xBB\xBF");

        // CSV Header
        fputcsv($output, [
            '#',
            'Client ID',
            'Client Name',
            'Mobile',
            'Email',
            'Region',
            'Onboarded Date',
            'Operation Status',
            'Freeze BOQ Amount',
            'Amount Received',
            'Payment Plan',
            'Sales Manager',
            'Designer',
            'Project Manager',
            'Supervisor',
            'Handover Request Status',
            'Handover Request Date',
            'Phase',
            'Total Delay (Days)'
        ]);

        $i = 1;
        foreach ($clients as $c) {
            fputcsv($output, [
                $i++,
                $c['client_sr_id'],
                $c['name'],
                $c['mobile'],
                $c['email'],
                $c['region'],
                $c['date_added'],
                $c['operation_status'],
                $c['freeze_boq_amount'],
                $c['amount_received'],
                $c['payment_plan'],
                $c['sales_manager'],
                $c['designer'],
                $c['project_manager'],
                $c['supervisor'],
                $c['hand_over_status'],
                $c['hand_over_date'],
                $c['phase'],
                $c['total_delay']
            ]);
        }

        fclose($output);
        exit;
    }

    /**
     * Download Filtered Client List as PDF
     */
    public function export_pdf()
    {
        $user_id   = $this->session->userdata('user_id');
        $this->load->helper('permission_helper');

        if (!can_export_client_data($user_id)) {
            set_alert('error', 'Access Denied: Only Admin and Finance Manager can export data.');
            redirect('admin/client/manage_client');
            return;
        }

        $export_data = $this->get_filtered_clients_data();
        $clients = $export_data['clients'];
        $filter_desc = $export_data['filter_desc'];

        $prev_error_level = error_reporting(0);
        $prev_display_errors = ini_get('display_errors');
        ini_set('display_errors', '0');

        $html = '<!DOCTYPE html>
<html>
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
<title>Client List Report</title>
<style>
    @page { margin: 15px 20px; }
    body { font-family: "DejaVu Sans", sans-serif; font-size: 8px; color: #1e293b; margin: 0; padding: 0; }
    .header { margin-bottom: 10px; border-bottom: 2px solid #2563eb; padding-bottom: 6px; }
    .header-table { width: 100%; border-collapse: collapse; }
    .title { font-size: 15px; font-weight: bold; color: #1e3a8a; }
    .subtitle { font-size: 8px; color: #64748b; margin-top: 2px; }
    .filter-summary { background: #f8fafc; border-left: 3px solid #2563eb; padding: 5px 8px; font-size: 8px; margin-bottom: 10px; color: #334155; }
    table.data-table { width: 100%; border-collapse: collapse; margin-top: 4px; }
    table.data-table th { background: #1e293b; color: #ffffff; font-weight: bold; font-size: 8px; text-transform: uppercase; padding: 5px 4px; text-align: left; border: 1px solid #0f172a; }
    table.data-table td { padding: 4px; border: 1px solid #cbd5e1; font-size: 8px; vertical-align: middle; }
    table.data-table tr:nth-child(even) { background-color: #f8fafc; }
    .badge { display: inline-block; padding: 2px 4px; border-radius: 3px; font-size: 7.5px; font-weight: bold; text-align: center; }
    .badge-active { background-color: #dcfce7; color: #15803d; }
    .badge-hold { background-color: #fef3c7; color: #b45309; }
    .badge-closed { background-color: #ede9fe; color: #6d28d9; }
    .badge-other { background-color: #e2e8f0; color: #475569; }
    .text-right { text-align: right; }
    .text-center { text-align: center; }
    .footer { position: fixed; bottom: 0; width: 100%; text-align: center; font-size: 7.5px; color: #94a3b8; border-top: 1px solid #e2e8f0; padding-top: 3px; }
</style>
</head>
<body>
<div class="header">
    <table class="header-table">
        <tr>
            <td>
                <div class="title">HC INTERIOR - CLIENT LIST REPORT</div>
                <div class="subtitle">Generated on: ' . date('d-m-Y H:i:s') . '</div>
            </td>
            <td style="text-align: right;">
                <div style="font-size: 11px; font-weight: bold; color: #2563eb;">TOTAL RECORDS: ' . count($clients) . '</div>
            </td>
        </tr>
    </table>
</div>

<div class="filter-summary">
    <strong>Active Filter:</strong> ' . htmlspecialchars($filter_desc) . ' &nbsp;|&nbsp; <strong>Total:</strong> ' . count($clients) . ' Clients
</div>

<table class="data-table">
    <thead>
        <tr>
            <th style="width: 18px;" class="text-center">#</th>
            <th style="width: 58px;">Client ID</th>
            <th>Client Name</th>
            <th style="width: 70px;">Phone</th>
            <th style="width: 60px;">Region</th>
            <th style="width: 65px;">Onboard Date</th>
            <th style="width: 52px;" class="text-center">Status</th>
            <th style="width: 65px;" class="text-right">Freeze BOQ</th>
            <th style="width: 65px;" class="text-right">Received</th>
            <th style="width: 80px;">Sales Manager</th>
            <th style="width: 50px;" class="text-center">Phase</th>
            <th style="width: 45px;" class="text-center">Delay</th>
        </tr>
    </thead>
    <tbody>';

        $i = 1;
        foreach ($clients as $c) {
            $status_class = 'badge-other';
            if ($c['operation_status'] == 'Active') $status_class = 'badge-active';
            elseif ($c['operation_status'] == 'Hold') $status_class = 'badge-hold';
            elseif ($c['operation_status'] == 'Closed' || $c['operation_status'] == 'Completed') $status_class = 'badge-closed';

            $delay_str = ($c['total_delay'] > 0) ? $c['total_delay'] . 'd' : '-';

            $html .= '<tr>
                <td class="text-center">' . $i++ . '</td>
                <td><strong>' . htmlspecialchars($c['client_sr_id']) . '</strong></td>
                <td>' . htmlspecialchars($c['name']) . '</td>
                <td>' . htmlspecialchars($c['mobile']) . '</td>
                <td>' . htmlspecialchars($c['region']) . '</td>
                <td>' . htmlspecialchars($c['date_added']) . '</td>
                <td class="text-center"><span class="badge ' . $status_class . '">' . htmlspecialchars($c['operation_status']) . '</span></td>
                <td class="text-right">' . htmlspecialchars($c['freeze_boq_amount']) . '</td>
                <td class="text-right">' . htmlspecialchars($c['amount_received']) . '</td>
                <td>' . htmlspecialchars($c['sales_manager']) . '</td>
                <td class="text-center">' . htmlspecialchars($c['phase']) . '</td>
                <td class="text-center">' . htmlspecialchars($delay_str) . '</td>
            </tr>';
        }

        if (empty($clients)) {
            $html .= '<tr><td colspan="12" class="text-center" style="padding:20px; color:#64748b;">No matching clients found for current filter criteria.</td></tr>';
        }

        $html .= '</tbody>
</table>

<div class="footer">
    HC Interior CRM &bull; Client List Report
</div>
</body>
</html>';

        try {
            @ini_set('memory_limit', '512M');
            @set_time_limit(120);
            require_once APPPATH . 'helpers/dompdf/autoload.inc.php';
            $options = new Dompdf\Options();
            $options->set('defaultFont', 'dejavusans');
            $options->setIsRemoteEnabled(true);
            $options->setIsHtml5ParserEnabled(true);

            $dompdf = new Dompdf\Dompdf($options);
            $dompdf->loadHtml($html);
            $dompdf->setPaper('a4', 'landscape');
            $dompdf->render();

            $filename = 'Client_List_' . date('Y-m-d_His') . '.pdf';
            $dompdf->stream($filename, ['Attachment' => 1]);
        } catch (\Throwable $e) {
            error_reporting($prev_error_level);
            ini_set('display_errors', $prev_display_errors);
            show_error('PDF Generation Failed: ' . $e->getMessage());
        }

        error_reporting($prev_error_level);
        ini_set('display_errors', $prev_display_errors);
        exit;
    }




    private function getTaskStatus_list($client_id, $task_name)
    {
        $row = $this->db
            ->select('status')
            ->where('client_id', $client_id)
            ->where('task_name', $task_name)
            ->get('timeline_task_status')
            ->row();

        return (!empty($row) && $row->status == 'Done') ? 1 : 0;
    }


    public function get_client_assign_users()
    {
        $client_id = $this->input->post('client_id');

        $login_user_id = $this->session->userdata('user_id');

        $users = $this->db
            ->select('tbl_account_details.user_id, tbl_account_details.fullname')
            ->from('tbl_client_assign_team')
            ->join(
                'tbl_account_details',
                'tbl_account_details.user_id = tbl_client_assign_team.user_id'
            )
            ->where('tbl_client_assign_team.client_id', $client_id)
            ->where('tbl_client_assign_team.user_id !=', $login_user_id)
            ->order_by('tbl_account_details.fullname', 'ASC')
            ->get()
            ->result();

        echo '<option value="">Select User</option>';

        foreach ($users as $user) {

            echo '<option value="' . $user->user_id . '">'
                . $user->fullname .
                '</option>';
        }
    }

    public function save_escalation()
    {
        $data = [
            'client_id'   => $this->input->post('client_id'),
            'raised_by'   => $this->session->userdata('user_id'),
            'assigned_to' => $this->input->post('assigned_to'),
            'remark'      => $this->input->post('remark'),
            'status'      => 'Open',
            'created_at'  => date('Y-m-d H:i:s')
        ];

        $exists = $this->db
            ->where('client_id', $this->input->post('client_id'))
            ->where('assigned_to', $this->input->post('assigned_to'))
            ->where_in('status', ['Open', 'Replied', 'Reopened'])
            ->get('tbl_client_escalation')
            ->row();

        if ($exists) {

            set_message(
                'error',
                'Active escalation already exists. Please reply on it.'
            );

            redirect($_SERVER['HTTP_REFERER']);
        }

        $this->db->insert('tbl_client_escalation', $data);

        set_message('success', 'Escalation created successfully');

        redirect($_SERVER['HTTP_REFERER']);
    }

    public function save_escalation_reply()
    {
        $escalation_id = $this->input->post('escalation_id');

        $this->db->insert(
            'tbl_client_escalation_comments',
            [
                'escalation_id' => $escalation_id,
                'user_id'       => $this->session->userdata('user_id'),
                'comment'       => $this->input->post('comment'),
                'created_at'    => date('Y-m-d H:i:s')
            ]
        );

        $this->db
            ->where('id', $escalation_id)
            ->update(
                'tbl_client_escalation',
                [
                    'status' => 'Replied'
                ]
            );

        echo 1;
    }


    public function get_escalation_history()
    {
        $client_id = $this->input->post('client_id');

        $active = $this->db
            ->where('client_id', $client_id)
            ->where_in('status', ['Open', 'Replied', 'Reopened'])
            ->order_by('id', 'DESC')
            ->get('tbl_client_escalation')
            ->row();



        $current_user = $this->session->userdata('user_id');
        $user_type    = $this->session->userdata('user_type');

        $this->db->where('client_id', $client_id);

        /*
        |--------------------------------------------------------------------------
        | ADMIN -> SAB DEKHEGA
        |--------------------------------------------------------------------------
        */

        if ($user_type != 1) {

            /*
            |--------------------------------------------------------------------------
            | NORMAL USER
            |--------------------------------------------------------------------------
            | Sirf:
            | Raised By Me
            | Assigned To Me
            */

            $this->db->group_start();

            $this->db->where('raised_by', $current_user);

            $this->db->or_where('assigned_to', $current_user);

            $this->db->group_end();
        }

        $rows = $this->db
            ->order_by('id', 'DESC')
            ->get('tbl_client_escalation')
            ->result();


        $html = '';

        if (empty($rows)) {

            $html .= '
                <div class="alert alert-info">
                    No escalation found
                </div>';
        } else {

            $html .= '
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Assigned To</th>
                            <th>Remark</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th width="180">Action</th>
                        </tr>
                    </thead>
                    <tbody>';

            foreach ($rows as $row) {

                $user = $this->db
                    ->select('fullname')
                    ->where('user_id', $row->assigned_to)
                    ->get('tbl_account_details')
                    ->row();

                // status badge
                $status_badge = '';

                if ($row->status == 'Open') {
                    $status_badge = '<span class="label label-warning">Open</span>';
                } elseif ($row->status == 'Replied') {
                    $status_badge = '<span class="label label-info">Replied</span>';
                } elseif ($row->status == 'Reopened') {
                    $status_badge = '<span class="label label-danger">Reopened</span>';
                } elseif ($row->status == 'Closed') {
                    $status_badge = '<span class="label label-success">Closed</span>';
                }

                $html .= '<tr>';

                $html .= '<td>' . $row->id . '</td>';

                $html .= '<td>'
                    . (!empty($user) ? $user->fullname : '-')
                    . '</td>';

                $html .= '<td>' . $row->remark . '</td>';

                $html .= '<td>' . $status_badge . '</td>';

                $html .= '<td>'
                    . date('d M Y h:i A', strtotime($row->created_at))
                    . '</td>';

                $html .= '<td>';

                /*
                    |--------------------------------------------------------------------------
                    | ASSIGNED USER CAN REPLY
                    |--------------------------------------------------------------------------
                    */

                if (
                    $row->assigned_to == $current_user &&
                    ($row->status == 'Open' || $row->status == 'Reopened')
                ) {

                    $html .= '
                        <button
                            type="button"
                            class="btn btn-xs btn-info reply_escalation_btn"
                            data-id="' . $row->id . '">

                            <i class="fa fa-reply"></i> Reply

                        </button> ';
                }

                /*
                    |--------------------------------------------------------------------------
                    | RAISED USER CAN APPROVE / REOPEN
                    |--------------------------------------------------------------------------
                    */


                $html .= '
                        <button
                            type="button"
                            class="btn btn-xs btn-warning approve_escalation_btn"
                            data-id="' . $row->id . '">

                            <i class="fa fa-check"></i>

                        </button>

                        <button
                            type="button"
                            class="btn btn-xs btn-danger reopen_escalation_btn"
                            data-id="' . $row->id . '">

                            <i class="fa fa-refresh"></i>

                        </button>';




                if (
                    $row->raised_by == $this->session->userdata('user_id')
                    && $row->status != 'Closed'
                ) {
                    $html .= '
            <button
                type="button"
                class="btn btn-success btn-xs close_escalation_btn"
                data-id="' . $row->id . '">

                <i class="fa fa-check"></i>   Close

            </button>';
                }

                /*
                    |--------------------------------------------------------------------------
                    | VIEW COMMENTS
                    |--------------------------------------------------------------------------
                    */

                $html .= '
                    <button
                        type="button"
                        class="btn btn-xs btn-primary view_escalation_btn"
                        data-id="' . $row->id . '">

                        <i class="fa fa-eye"></i>

                    </button>';

                $html .= '</td>';

                $html .= '</tr>';
            }

            $html .= '
                    </tbody>
                </table>';
        }


        echo json_encode([
            'html' => $html,
            'active_escalation_id' => !empty($active)
                ? $active->id
                : 0
        ]);
    }



    public function close_escalation()
    {
        $escalation_id = $this->input->post('escalation_id');

        $this->db
            ->where('id', $escalation_id)
            ->update(
                'tbl_client_escalation',
                [
                    'status' => 'Closed',
                    'updated_at' => date('Y-m-d H:i:s')
                ]
            );

        echo json_encode([
            'status' => true
        ]);
    }


    public function get_escalation_comments()
    {
        $escalation_id = $this->input->post('escalation_id');

        $comments = $this->db
            ->where('escalation_id', $escalation_id)
            ->order_by('id', 'ASC')
            ->get('tbl_client_escalation_comments')
            ->result();

        $html = '';

        if (empty($comments)) {

            $html .= '
        <div class="alert alert-info">
            No replies yet
        </div>';
        } else {

            foreach ($comments as $comment) {

                $user = $this->db
                    ->select('fullname')
                    ->where('user_id', $comment->user_id)
                    ->get('tbl_account_details')
                    ->row();

                $html .= '
            <div class="panel panel-default" style="margin-bottom:10px;">
                <div class="panel-body">

                    <strong>'
                    . ($user->fullname ?? 'User') .
                    '</strong>

                    <br>

                    ' . $comment->comment . '

                    <hr style="margin:8px 0">

                    <small>'
                    . date(
                        'd M Y h:i A',
                        strtotime($comment->created_at)
                    ) .
                    '</small>

                </div>
            </div>';
            }
        }

        echo $html;
    }


    private function _require_client_op_permission($permission_key, $denied_message)
    {
        $user_type = $this->session->userdata('user_type');
        if ($user_type == 1 || (function_exists('check_permission') && check_permission($permission_key))) {
            return true;
        }
        echo json_encode([
            'status' => 'error',
            'message' => $denied_message
        ]);
        return false;
    }

    public function update_operation_status()
    {
        if (!$this->_require_client_op_permission('client_update_status', 'Permission denied. You do not have permission to update status.')) {
            return;
        }

        $client_id = $this->input->post('client_id');
        $operation_status = $this->input->post('operation_status');

        $allowed_status = ['Hold', 'Unhold', 'Cancelled', 'Completed'];

        if (empty($client_id) || !in_array($operation_status, $allowed_status)) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Invalid status'
            ]);
            return;
        }

        $client_info = $this->db->where('client_id', $client_id)->get('tbl_client')->row();

        $updated = $this->db
            ->where('client_id', $client_id)
            ->update('tbl_client', [
                'operation_status' => $operation_status
            ]);

        if ($updated) {
            // Get all assigned team members for this client from tbl_client_assign_team
            $assigned_team = $this->db
                ->where('client_id', $client_id)
                ->get('tbl_client_assign_team')
                ->result();

            if (!empty($assigned_team)) {
                $client_name = !empty($client_info->name) ? $client_info->name : 'Client';
                $client_sr_id = !empty($client_info->client_sr_id) ? $client_info->client_sr_id : '';

                $subject = "Operation Status Updated to " . $operation_status . " for Client: " . $client_sr_id . " (" . $client_name . ")";
                $message = "Client " . $client_sr_id . " (" . $client_name . ") operation status has been updated to: " . $operation_status . ".";

                $notified_users = [];

                foreach ($assigned_team as $member) {
                    if (!empty($member->user_id) && !in_array($member->user_id, $notified_users)) {
                        $notified_users[] = $member->user_id;

                        // System Notification
                        add_notification([
                            'to_user_id'   => $member->user_id,
                            'from_user_id' => $this->session->userdata('user_id'),
                            'description'  => $message,
                            'link'         => 'admin/client/details/' . $client_id,
                            'value'        => $message,
                        ]);

                        // Email
                        $this->sendMailCommon([
                            'user_id' => $member->user_id,
                            'subject' => $subject,
                            'message' => $message
                        ]);
                    }
                }
            }

            echo json_encode([
                'status' => 'success',
                'message' => 'Operation status updated successfully'
            ]);
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => 'Status update failed'
            ]);
        }
    }


    public function update_client_region()
    {
        if (!$this->_require_client_op_permission('client_update_region', 'Permission denied. You do not have permission to update region.')) {
            return;
        }

        $client_id = $this->input->post('client_id');
        $region = trim($this->input->post('region'));
        $leads_id = $this->input->post('leads_id');

        if (empty($client_id) || empty($region)) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Please select a valid region'
            ]);
            return;
        }

        $client_info = $this->db->where('client_id', $client_id)->get('tbl_client')->row();
        if (empty($client_info)) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Client not found'
            ]);
            return;
        }

        if (empty($leads_id) && !empty($client_info->leads_id)) {
            $leads_id = $client_info->leads_id;
        }

        // Update tbl_client lead_region
        $this->db->where('client_id', $client_id)->update('tbl_client', [
            'lead_region' => $region
        ]);

        // Update tbl_leads region (as requested: Change client region in lead table)
        if (!empty($leads_id)) {
            $this->db->where('leads_id', $leads_id)->update('tbl_leads', [
                'region' => $region
            ]);
        }

        // Log activity
        $user_id = $this->session->userdata('user_id');
        if (!empty($user_id)) {
            $activity = array(
                'user' => $user_id,
                'module' => 'client',
                'module_field_id' => $client_id,
                'activity' => 'activity_updated_client_region',
                'icon' => 'fa-map-marker',
                'value1' => !empty($client_info->name) ? $client_info->name : 'Client',
                'value2' => $region
            );
            $this->client_model->_table_name = 'tbl_activities';
            $this->client_model->_primary_key = 'activities_id';
            $this->client_model->save($activity);
        }

        echo json_encode([
            'status' => 'success',
            'message' => 'Client region updated successfully in lead table'
        ]);
    }


    public function esclation()
    {
        $data['title'] = 'Escalation List';

        $user_id   = $this->session->userdata('user_id');
        $user_type = $this->session->userdata('user_type');

        $this->db
            ->select('
            e.*,
            c.name as client_name,
            c.client_sr_id as client_sr_id,
            c.mobile as client_phone,
            r.fullname as raised_by_name,
            a.fullname as assigned_to_name
        ')
            ->from('tbl_client_escalation e')
            ->join('tbl_client c', 'c.client_id = e.client_id', 'left')
            ->join('tbl_account_details r', 'r.user_id = e.raised_by', 'left')
            ->join('tbl_account_details a', 'a.user_id = e.assigned_to', 'left');

        // Admin ko sab dikhega
        if ($user_type != 1) {

            $this->db->group_start();

            $this->db->where('e.raised_by', $user_id);

            $this->db->or_where('e.assigned_to', $user_id);

            $this->db->group_end();
        }

        $data['escalations'] = $this->db
            ->order_by('e.id', 'DESC')
            ->get()
            ->result();

        $data['subview'] = $this->load->view(
            'admin/client/esclation',
            $data,
            TRUE
        );

        $this->load->view('admin/_layout_main', $data);
    }

    public function esclation_pending()
    {
        $data['title'] = 'Escalation List';

        $user_id   = $this->session->userdata('user_id');
        $user_type = $this->session->userdata('user_type');

        $this->db
            ->select('
            e.*,
            c.name as client_name,
             c.client_sr_id as client_sr_id,
            c.mobile as client_phone,
            r.fullname as raised_by_name,
            a.fullname as assigned_to_name
        ')
            ->from('tbl_client_escalation e')
            ->join('tbl_client c', 'c.client_id = e.client_id', 'left')
            ->join('tbl_account_details r', 'r.user_id = e.raised_by', 'left')
            ->join('tbl_account_details a', 'a.user_id = e.assigned_to', 'left')
            ->where('e.status !=', 'Closed');

        // Admin ko sab dikhega
        if ($user_type != 1) {

            $this->db->group_start();

            $this->db->where('e.raised_by', $user_id);

            $this->db->or_where('e.assigned_to', $user_id);

            $this->db->group_end();
        }

        $data['escalations'] = $this->db
            ->order_by('e.id', 'DESC')
            ->get()
            ->result();

        $data['subview'] = $this->load->view(
            'admin/client/esclation_pending',
            $data,
            TRUE
        );

        $this->load->view('admin/_layout_main', $data);
    }


    public function final_validation_design()
    {
        $data['title'] = 'QC Design';

        $user_id   = $this->session->userdata('user_id');
        $user_type = $this->session->userdata('user_type');

        /*
    -----------------------------------
    GET FILTERS (From URL / GET Request)
    -----------------------------------
    */
        $design_style = $this->input->get('design_style', true);
        $is_final     = $this->input->get('is_final', true);
        $status       = $this->input->get('status', true); // Added Status Filter

        /*
    -----------------------------------
    DESIGNS QUERY WITH FILTERS
    -----------------------------------
    */
        $query = $this->db
            ->select('
            d.*,
            a.fullname,
            c.name as client_name,
            c.client_sr_id as client_sr_id,

        ')
            ->from('tbl_client_two_d_design d')
            ->join('tbl_account_details a', 'a.user_id = d.uploaded_by', 'left')
            ->join('tbl_client c', 'c.client_id = d.client_id', 'left')
            ->where('d.is_final', 1)
            ->where('d.design_type', 'Modular Design');

        // 1. Design Style Filter
        if (!empty($design_style)) {
            $query->where('d.design_style', $design_style);
        } else {
            $query->where_in('d.design_style', [
                'Pre Validation Design',
                'Post Validation Design'
            ]);
        }

        // 2. Is Final Filter
        if ($is_final !== '' && $is_final !== null && $is_final !== 'All') {
            $query->where('d.is_final', $is_final);
        }

        // 3. Status Filter
        if (!empty($status)) {
            $query->where('d.status', $status);
        }

        // Execute & Get Result
        $two_d_design = $query
            ->order_by('d.id', 'DESC')
            ->get()
            ->result();

        $pre_validation_design = [];
        $post_validation_design = [];

        if (!empty($two_d_design)) {
            foreach ($two_d_design as $design) {
                if ($design->design_style == 'Pre Validation Design') {
                    $pre_validation_design[] = $design;
                } elseif ($design->design_style == 'Post Validation Design') {
                    $post_validation_design[] = $design;
                }
            }
        }

        $data['two_d_design']            = $two_d_design;
        $data['pre_validation_design']  = $pre_validation_design;
        $data['post_validation_design'] = $post_validation_design;

        /*
    -----------------------------------
    LOAD VIEW
    -----------------------------------
    */
        $data['subview'] = $this->load->view('admin/client/tab/final_validation_design', $data, TRUE);
        $this->load->view('admin/_layout_main', $data);
    }


    public function qc_design()
    {
        $data['title'] = 'QC Design';

        $user_id   = $this->session->userdata('user_id');
        $user_type = $this->session->userdata('user_type');

        /*
        -----------------------------------
        GET FILTERS (From URL / GET Request)
        -----------------------------------
        */
        $tab    = $this->input->get('tab', true);
        $search = trim($this->input->get('search', true));
        $status = $this->input->get('status', true);

        // Backward compatibility if design_style or is_final passed directly
        $design_style = $this->input->get('design_style', true);
        $is_final     = $this->input->get('is_final', true);

        if (empty($tab)) {
            if ($design_style === 'Post Validation Design') {
                $tab = 'post_validation';
            } elseif ($is_final == '1') {
                $tab = 'push_to_production';
            } else {
                $tab = 'pre_validation';
            }
        }

        /*
        -----------------------------------
        1. KPI STATS: Single Fast Aggregate Query
        -----------------------------------
        */
        $kpi_subquery = $this->db
            ->select('MAX(id) as max_id')
            ->from('tbl_client_two_d_design')
            ->where('design_type', 'Modular Design')
            ->where_in('design_style', ['Pre Validation Design', 'Post Validation Design'])
            ->group_by('client_id')
            ->get_compiled_select();

        $kpi_row = $this->db
            ->select("
                SUM(CASE WHEN d.design_style = 'Pre Validation Design' AND d.status = 'Pending' THEN 1 ELSE 0 END) as pre_pending_count,
                SUM(CASE WHEN d.design_style = 'Post Validation Design' AND d.status = 'Pending' THEN 1 ELSE 0 END) as post_pending_count,
                SUM(CASE WHEN d.is_final = 1 THEN 1 ELSE 0 END) as push_to_prod_count,
                SUM(CASE WHEN d.design_style = 'Pre Validation Design' THEN 1 ELSE 0 END) as pre_total_count,
                SUM(CASE WHEN d.design_style = 'Post Validation Design' THEN 1 ELSE 0 END) as post_total_count,
                COUNT(*) as total_active_clients
            ")
            ->from('tbl_client_two_d_design d')
            ->join("($kpi_subquery) latest", 'd.id = latest.max_id', 'inner')
            ->get()
            ->row();

        $data['pre_pending_count']          = !empty($kpi_row->pre_pending_count) ? (int)$kpi_row->pre_pending_count : 0;
        $data['post_pending_count']         = !empty($kpi_row->post_pending_count) ? (int)$kpi_row->post_pending_count : 0;
        $data['push_to_prod_count']         = !empty($kpi_row->push_to_prod_count) ? (int)$kpi_row->push_to_prod_count : 0;
        $data['pre_total_count']            = !empty($kpi_row->pre_total_count) ? (int)$kpi_row->pre_total_count : 0;
        $data['post_total_count']           = !empty($kpi_row->post_total_count) ? (int)$kpi_row->post_total_count : 0;
        $data['total_active_clients_count'] = !empty($kpi_row->total_active_clients) ? (int)$kpi_row->total_active_clients : 0;

        /*
        -----------------------------------
        2. SUBQUERY FOR CURRENT TAB
        -----------------------------------
        */
        $this->db->select('MAX(id) as max_id')
            ->from('tbl_client_two_d_design')
            ->where('design_type', 'Modular Design');

        if ($tab == 'pre_validation') {
            $this->db->where('design_style', 'Pre Validation Design');
        } elseif ($tab == 'post_validation') {
            $this->db->where('design_style', 'Post Validation Design');
        } elseif ($tab == 'push_to_production') {
            $this->db->where('is_final', 1);
        } else {
            $this->db->where_in('design_style', ['Pre Validation Design', 'Post Validation Design']);
        }

        $subquery = $this->db->group_by('client_id')->get_compiled_select();

        /*
        -----------------------------------
        3. MAIN QUERY: Latest IDs Ke Matching Details Fetch Karo
        -----------------------------------
        */
        $this->db->select('
                d.*,
                a.fullname,
                c.name as client_name,
                c.client_sr_id as client_sr_id
            ')
            ->from('tbl_client_two_d_design d')
            ->join("($subquery) latest", 'd.id = latest.max_id', 'inner')
            ->join('tbl_account_details a', 'a.user_id = d.uploaded_by', 'left')
            ->join('tbl_client c', 'c.client_id = d.client_id', 'left');

        // Status Filter
        if ($tab == 'pre_validation' || $tab == 'post_validation') {
            $status_filter = (!empty($status) && $status !== 'All') ? $status : 'Pending';
            if ($status !== 'All') {
                $this->db->where('d.status', $status_filter);
            }
        } else {
            $status_filter = $status;
            if (!empty($status) && $status !== 'All') {
                $this->db->where('d.status', $status);
            }
        }

        // Search Filter (Client Name, Client SR ID, or File Name)
        if (!empty($search)) {
            $this->db->group_start()
                ->like('c.name', $search)
                ->or_like('c.client_sr_id', $search)
                ->or_like('d.file_name', $search)
                ->group_end();
        }

        // Execute & Get Result
        $data['two_d_design']  = $this->db->order_by('d.id', 'DESC')->get()->result();
        $data['active_tab']    = $tab;
        $data['search_term']   = $search;
        $data['status_filter'] = $status_filter;

        /*
        -----------------------------------
        LOAD VIEW
        -----------------------------------
        */
        $data['subview'] = $this->load->view('admin/client/tab/qc_design', $data, TRUE);
        $this->load->view('admin/_layout_main', $data);
    }

    public function mom_checklist()
    {
        $data['title'] = 'MOM / Checklist List';

        /*
    -----------------------------------
    GET FILTERS (From URL Query)
    -----------------------------------
    */
        $client_id  = $this->input->get('client_id', true);
        $status     = $this->input->get('status', true);
        $start_date = $this->input->get('start_date', true);
        $end_date   = $this->input->get('end_date', true);

        /*
    -----------------------------------
    FETCH MOM LIST
    -----------------------------------
    */
        $this->db
            ->select('m.*, c.name as client_name, c.client_sr_id as client_sr_id')
            ->from('tbl_client_mom m')
            ->join('tbl_client c', 'c.client_id = m.client_id');



        // 1. Filter by Client ID
        if (!empty($client_id)) {
            $this->db->where('m.client_id', $client_id);
        }

        // 2. Filter by Status
        if (!empty($status)) {
            $this->db->where('m.status', $status);
        }

        // 3. Filter by Date Range
        if (!empty($start_date) && !empty($end_date)) {
            $this->db->where('DATE(m.created_date) >=', $start_date);
            $this->db->where('DATE(m.created_date) <=', $end_date);
        } elseif (!empty($start_date)) {
            $this->db->where('DATE(m.created_date) >=', $start_date);
        } elseif (!empty($end_date)) {
            $this->db->where('DATE(m.created_date) <=', $end_date);
        }

        $data['mom_list'] = $this->db
            ->order_by('m.id', 'DESC')
            ->get()
            ->result();

        /*
    -----------------------------------
    LOAD VIEW
    -----------------------------------
    */
        $data['subview'] = $this->load->view('admin/client/tab/mom_checklist_view', $data, TRUE);
        $this->load->view('admin/_layout_main', $data);
    }



    public function civil_drawing_list()
    {
        $data['title'] = 'Civil Drawing List';

        /*
    -----------------------------------
    GET FILTERS (From URL Query)
    -----------------------------------
    */
        $client_id  = $this->input->get('client_id', true);
        $status     = $this->input->get('status', true);
        $start_date = $this->input->get('start_date', true);
        $end_date   = $this->input->get('end_date', true);

        /*
    -----------------------------------
    FETCH CIVIL DRAWINGS
    -----------------------------------
    */
        $this->db
            ->select('d.*, a.fullname, c.name as client_name,  c.client_sr_id as client_sr_id')
            ->from('tbl_client_two_d_design d')
            ->join('tbl_account_details a', 'a.user_id = d.uploaded_by', 'left')
            ->join('tbl_client c', 'c.client_id = d.client_id')
            ->where('d.design_type', 'Civil Design');

        // 1. Filter by Client ID
        if (!empty($client_id)) {
            $this->db->where('d.client_id', $client_id);
        }

        // 2. Filter by Status
        if (!empty($status)) {
            $this->db->where('d.status', $status);
        }

        // 3. Filter by Date Range
        if (!empty($start_date) && !empty($end_date)) {
            $this->db->where('DATE(d.created_date) >=', $start_date);
            $this->db->where('DATE(d.created_date) <=', $end_date);
        } elseif (!empty($start_date)) {
            $this->db->where('DATE(d.created_date) >=', $start_date);
        } elseif (!empty($end_date)) {
            $this->db->where('DATE(d.created_date) <=', $end_date);
        }

        $data['civil_designs'] = $this->db
            ->order_by('d.id', 'DESC')
            ->get()
            ->result();

        /*
    -----------------------------------
    LOAD VIEW
    -----------------------------------
    */
        $data['subview'] = $this->load->view('admin/client/tab/civil_drawing_view', $data, TRUE);
        $this->load->view('admin/_layout_main', $data);
    }

    public function job_order_list()
    {
        $data['title'] = 'Job Orders Dashboard';
        $user_id   = $this->session->userdata('user_id');
        $user_type = $this->session->userdata('user_type');

        // Permissions check
        if ($user_type != 1 && !check_permission('job_order_view') && !check_permission('tab_job_order')) {
            set_message('error', 'You do not have permission to view Job Orders.');
            redirect('admin/client/manage_client');
            return;
        }

        // Filters from GET query
        $vendor_id  = $this->input->get('vendor_id', true);
        $status     = $this->input->get('status', true);
        $client_kw  = $this->input->get('client_kw', true);
        $start_date = $this->input->get('start_date', true);
        $end_date   = $this->input->get('end_date', true);

        // Fetch vendors for filter dropdown
        $data['vendors'] = $this->db->order_by('vendor_name', 'ASC')->get('vendor')->result();

        // 1. Calculate KPI summary
        $kpi_query = $this->db->select('
            COUNT(jo.job_order_id) as total_orders,
            COALESCE(SUM(jo.total_amount), 0) as total_value,
            COALESCE(SUM(CASE WHEN jo.status = "pending" THEN 1 ELSE 0 END), 0) as pending_orders,
            COALESCE(SUM(CASE WHEN jo.status = "pending" THEN jo.total_amount ELSE 0 END), 0) as pending_value,
            COALESCE(SUM(CASE WHEN jo.status = "completed" THEN 1 ELSE 0 END), 0) as completed_orders,
            COALESCE(SUM(CASE WHEN jo.status = "completed" THEN jo.total_amount ELSE 0 END), 0) as completed_value,
            COALESCE(SUM(CASE WHEN jo.status = "cancelled" THEN 1 ELSE 0 END), 0) as cancelled_orders,
            COUNT(DISTINCT jo.vendor_id) as distinct_vendors
        ')->from('job_orders jo')->get()->row();

        $data['kpi'] = $kpi_query;

        // 2. Fetch Job Orders with Filters
        $this->db->select('
            jo.*,
            c.client_id,
            c.client_sr_id,
            c.name as client_name,
            v.vendor_name,
            v.phone as vendor_phone,
            p.ref_no as proposal_ref_no
        ')
            ->from('job_orders jo')
            ->join('tbl_client c', 'c.client_id = jo.client_id', 'left')
            ->join('vendor v', 'v.Id = jo.vendor_id', 'left')
            ->join('proposals p', 'p.id = jo.proposal_id', 'left');

        if (!empty($vendor_id)) {
            $this->db->where('jo.vendor_id', $vendor_id);
        }

        if (!empty($status)) {
            $this->db->where('jo.status', strtolower($status));
        }

        if (!empty($client_kw)) {
            $this->db->group_start();
            $this->db->like('c.client_sr_id', $client_kw);
            $this->db->or_like('c.name', $client_kw);
            $this->db->or_like('jo.job_order_no', $client_kw);
            $this->db->or_like('p.ref_no', $client_kw);
            $this->db->group_end();
        }

        if (!empty($start_date) && !empty($end_date)) {
            $this->db->where('jo.order_date >=', $start_date);
            $this->db->where('jo.order_date <=', $end_date);
        } elseif (!empty($start_date)) {
            $this->db->where('jo.order_date >=', $start_date);
        } elseif (!empty($end_date)) {
            $this->db->where('jo.order_date <=', $end_date);
        }

        $data['job_orders'] = $this->db->order_by('jo.job_order_id', 'DESC')->get()->result();

        $data['filter_vendor_id'] = $vendor_id;
        $data['filter_status'] = $status;
        $data['filter_client_kw'] = $client_kw;
        $data['filter_start_date'] = $start_date;
        $data['filter_end_date'] = $end_date;

        $data['subview'] = $this->load->view('admin/client/tab/job_order_view', $data, TRUE);
        $this->load->view('admin/_layout_main', $data);
    }


    public function kt_request_list()
    {
        $data['title'] = 'KT Request List';

        /*
    -----------------------------------
    GET FILTERS (From URL Query)
    -----------------------------------
    */
        $client_id    = $this->input->get('client_id', true);
        $status       = $this->input->get('status', true);
        $request_done = $this->input->get('request_done', true);
        $start_date   = $this->input->get('start_date', true);
        $end_date     = $this->input->get('end_date', true);

        /*
    -----------------------------------
    FETCH KT REQUESTS
    -----------------------------------
    */
        $this->db
            ->select('s.*, c.name as client_name, c.client_sr_id as client_sr_id')
            ->from('tbl_client_service_request s')
            ->join('tbl_client c', 'c.client_id = s.client_id')
            ->where('s.request_type', 'KT1');

        // 1. Filter by Client ID
        if (!empty($client_id)) {
            $this->db->where('s.client_id', $client_id);
        }

        // 2. Filter by Approval Status
        if (!empty($status)) {
            $this->db->where('s.status', $status);
        }

        // 3. Filter by KT Check Status
        if (!empty($request_done)) {
            $this->db->where('s.request_done', $request_done);
        }

        // 4. Filter by Date Range (Request Date)
        if (!empty($start_date) && !empty($end_date)) {
            $this->db->where('DATE(s.request_date) >=', $start_date);
            $this->db->where('DATE(s.request_date) <=', $end_date);
        } elseif (!empty($start_date)) {
            $this->db->where('DATE(s.request_date) >=', $start_date);
        } elseif (!empty($end_date)) {
            $this->db->where('DATE(s.request_date) <=', $end_date);
        }

        $data['kt_requests'] = $this->db
            ->order_by('s.id', 'DESC')
            ->get()
            ->result();

        /*
    -----------------------------------
    LOAD VIEW
    -----------------------------------
    */
        $data['subview'] = $this->load->view('admin/client/tab/kt_request_view', $data, TRUE);
        $this->load->view('admin/_layout_main', $data);
    }



    public function three_d_design_list()
    {
        $data['title'] = '3D Design List';

        /*
    -----------------------------------
    GET FILTERS (From URL Query)
    -----------------------------------
    */
        $client_id  = $this->input->get('client_id', true);
        $status     = $this->input->get('status', true);
        $start_date = $this->input->get('start_date', true);
        $end_date   = $this->input->get('end_date', true);

        /*
    -----------------------------------
    FETCH 3D DESIGNS
    -----------------------------------
    */
        $this->db
            ->select('d.*, c.name as client_name, c.client_sr_id as client_sr_id')
            ->from('tbl_client_three_d_design d')
            ->join('tbl_client c', 'c.client_id = d.client_id');

        // 1. Filter by Client ID
        if (!empty($client_id)) {
            $this->db->where('d.client_id', $client_id);
        }

        // 2. Filter by Status
        if (!empty($status)) {
            $this->db->where('d.status', $status);
        }

        // 3. Filter by Date Range
        if (!empty($start_date) && !empty($end_date)) {
            $this->db->where('DATE(d.created_date) >=', $start_date);
            $this->db->where('DATE(d.created_date) <=', $end_date);
        } elseif (!empty($start_date)) {
            $this->db->where('DATE(d.created_date) >=', $start_date);
        } elseif (!empty($end_date)) {
            $this->db->where('DATE(d.created_date) <=', $end_date);
        }

        $data['three_d_designs'] = $this->db
            ->order_by('d.id', 'DESC')
            ->get()
            ->result();

        /*
    -----------------------------------
    LOAD VIEW
    -----------------------------------
    */
        $data['subview'] = $this->load->view('admin/client/tab/three_d_design_view', $data, TRUE);
        $this->load->view('admin/_layout_main', $data);
    }


    public function bom_list()
    {
        $data['title'] = 'BOM / Cutting List';

        /*
    -----------------------------------
    GET FILTERS (From URL Query)
    -----------------------------------
    */
        $client_id  = $this->input->get('client_id', true);
        $category   = $this->input->get('category', true);
        $type       = $this->input->get('type', true);
        $status     = $this->input->get('status', true);
        $start_date = $this->input->get('start_date', true);
        $end_date   = $this->input->get('end_date', true);

        /*
    -----------------------------------
    FETCH PARENT BOMS WITH FILTERS
    -----------------------------------
    */
        $this->db
            ->select('b.*, c.name as client_name, c.client_sr_id as client_sr_id')
            ->from('tbl_client_bom b')
            ->join('tbl_client c', 'c.client_id = b.client_id')
            ->where('b.parent_bom_id IS NULL', null, false);

        // 1. Filter by Client ID
        if (!empty($client_id)) {
            $this->db->where('b.client_id', $client_id);
        }

        // 2. Filter by Category
        if (!empty($category)) {
            $this->db->where('b.category', $category);
        }

        // 3. Filter by Type
        if (!empty($type)) {
            $this->db->where('b.type', $type);
        }

        // 4. Filter by Status
        if (!empty($status)) {
            $this->db->where('b.status', $status);
        }

        // 5. Filter by Date Range
        if (!empty($start_date) && !empty($end_date)) {
            $this->db->where('DATE(b.created_date) >=', $start_date);
            $this->db->where('DATE(b.created_date) <=', $end_date);
        } elseif (!empty($start_date)) {
            $this->db->where('DATE(b.created_date) >=', $start_date);
        } elseif (!empty($end_date)) {
            $this->db->where('DATE(b.created_date) <=', $end_date);
        }

        $parent_boms = $this->db
            ->order_by('b.id', 'DESC')
            ->get()
            ->result();

        /*
    -----------------------------------
    ATTACH CHILD BOMS TO PARENT
    -----------------------------------
    */
        $bom_items = [];
        $cutting_list_items = [];

        if (!empty($parent_boms)) {
            foreach ($parent_boms as $parent) {
                $parent->children = $this->db
                    ->where('parent_bom_id', $parent->id)
                    ->order_by('id', 'ASC')
                    ->get('tbl_client_bom')
                    ->result();

                if (!empty($parent->type) && strpos($parent->type, 'Cutting List') !== false) {
                    $cutting_list_items[] = $parent;
                } else {
                    $bom_items[] = $parent;
                }
            }
        }

        $data['parent_boms']        = $parent_boms;
        $data['bom_items']          = $bom_items;
        $data['cutting_list_items'] = $cutting_list_items;

        /*
    -----------------------------------
    LOAD VIEW
    -----------------------------------
    */
        $data['subview'] = $this->load->view('admin/client/tab/bom_view', $data, TRUE);
        $this->load->view('admin/_layout_main', $data);
    }


    public function purchase_request_list()
    {
        $data['title'] = 'Purchase Request List';

        /*
    -----------------------------------
    GET FILTERS (From URL Query)
    -----------------------------------
    */
        $client_id  = $this->input->get('client_id', true);
        $status     = $this->input->get('status', true);
        $start_date = $this->input->get('start_date', true);
        $end_date   = $this->input->get('end_date', true);

        /*
    -----------------------------------
    FETCH PURCHASE REQUESTS WITH JOINS
    -----------------------------------
    */
        $this->db
            ->select('p.*, c.name as client_name, b.file_name as bom_file_name, c.client_sr_id as client_sr_id')
            ->from('tbl_client_purchase p')
            ->join('tbl_client c', 'c.client_id = p.client_id')
            ->join('tbl_client_bom b', 'b.id = p.bom_id', 'left');

        // 1. Filter by Client ID
        if (!empty($client_id)) {
            $this->db->where('p.client_id', $client_id);
        }

        // 2. Filter by Status
        if (!empty($status)) {
            $this->db->where('p.status', $status);
        }

        // 3. Filter by Date Range
        if (!empty($start_date) && !empty($end_date)) {
            $this->db->where('DATE(p.created_date) >=', $start_date);
            $this->db->where('DATE(p.created_date) <=', $end_date);
        } elseif (!empty($start_date)) {
            $this->db->where('DATE(p.created_date) >=', $start_date);
        } elseif (!empty($end_date)) {
            $this->db->where('DATE(p.created_date) <=', $end_date);
        }

        $data['purchase_list'] = $this->db
            ->order_by('p.id', 'DESC')
            ->get()
            ->result();

        /*
    -----------------------------------
    LOAD VIEW
    -----------------------------------
    */
        $data['subview'] = $this->load->view('admin/client/tab/purchase_request_view', $data, TRUE);
        $this->load->view('admin/_layout_main', $data);
    }


    private function _resolve_dispatcher_role()
    {
        $this->load->helper('permission_helper');
        $user_type = $this->session->userdata('user_type');
        if ($user_type == 1 || check_permission('onsite_purchase_request_edit')) {
            return null;
        }

        $user_id    = $this->session->userdata('user_id');
        $op_role_id = $this->session->userdata('operation_role_id');

        if (empty($op_role_id) && !empty($user_id)) {
            $u_row = $this->db->select('operation_role_id')->where('user_id', $user_id)->get('tbl_users')->row();
            if (!empty($u_row->operation_role_id)) {
                $op_role_id = $u_row->operation_role_id;
            }
        }

        if (empty($op_role_id)) {
            $desig_id = $this->session->userdata('designations_id');
            if (!empty($desig_id) && function_exists('resolve_operation_role_from_designation')) {
                $op_role_id = resolve_operation_role_from_designation($desig_id);
            }
        }

        if (!empty($op_role_id)) {
            $role_row = $this->db->select('id, role_slug, role_name')->where('id', $op_role_id)->get('hc_roles')->row();
            if (!empty($role_row)) {
                $slug = strtolower(trim($role_row->role_slug ?? ''));
                $name = strtolower(trim($role_row->role_name ?? ''));
                if ((int)$role_row->id === 18 || $slug === 'site_dispatcher' || $name === 'site dispatcher') {
                    return 'site_dispatcher';
                }
                if ((int)$role_row->id === 17 || $slug === 'field_dispatcher' || $name === 'field dispatcher') {
                    return 'field_dispatcher';
                }
            }
        }

        $has_site  = check_permission('site_dispatch');
        $has_field = check_permission('field_dispatch');
        if ($has_site && !$has_field) {
            return 'site_dispatcher';
        }
        if ($has_field && !$has_site) {
            return 'field_dispatcher';
        }

        return null;
    }

    public function on_site_purchase_list()
    {
        $data['title'] = 'On Site Purchase Request List';

        $dispatcher_role = $this->_resolve_dispatcher_role();

        /*
        -----------------------------------
        GET FILTERS & PAGINATION PARAMS
        -----------------------------------
        */
        $client_id     = trim($this->input->get('client_id', true) ?? '');
        $status_manual = trim($this->input->get('status_manual', true) ?? '');
        if (isset($_GET['status'])) {
            $status = trim($this->input->get('status', true) ?? '');
            if ($status === '') {
                $status = 'all';
            }
            if ($client_id !== '' && $status_manual !== '1') {
                $status = 'all';
            }
        } else {
            if ($client_id !== '' || !empty($dispatcher_role)) {
                $status = 'all';
            } else {
                $status = 'Accepted';
            }
        }
        $start_date = $this->input->get('start_date', true);
        $end_date   = $this->input->get('end_date', true);

        $limit      = (int)$this->input->get('limit', true);
        if ($limit <= 0) {
            $limit = 20;
        }

        $page       = (int)$this->input->get('page', true);
        if ($page < 1) {
            $page = 1;
        }

        /*
        -----------------------------------
        BUILD QUERY & COUNT TOTAL ROWS
        -----------------------------------
        */
        $this->db
            ->from('tbl_client_on_site_purchase p')
            ->join('tbl_client c', 'c.client_id = p.client_id', 'left')
            ->join(
                '(SELECT d1.purchase_id, d1.overall_status FROM tbl_client_on_site_purchase_dispatch d1 INNER JOIN (SELECT purchase_id, MAX(id) AS max_id FROM tbl_client_on_site_purchase_dispatch GROUP BY purchase_id) d2 ON d1.id = d2.max_id) disp',
                'disp.purchase_id = p.id',
                'left',
                FALSE
            );

        // Role-specific Dispatch Status filtering
        if ($dispatcher_role === 'site_dispatcher') {
            $this->db->where("COALESCE(NULLIF(disp.overall_status, ''), NULLIF(p.dispatch_status, ''), 'Not Dispatched') = 'Dispatched'", NULL, FALSE);
        } elseif ($dispatcher_role === 'field_dispatcher') {
            $this->db->where("COALESCE(NULLIF(disp.overall_status, ''), NULLIF(p.dispatch_status, ''), 'Not Dispatched') = 'Processed to Field Dispatcher'", NULL, FALSE);
        }

        // 1. Filter by Search (Name / Client ID / Req No)
        if ($client_id !== '') {
            $like_val     = '%' . $this->db->escape_like_str($client_id) . '%';
            $escaped_like = $this->db->escape($like_val);

            $this->db->group_start();
            $this->db->like('c.name', $client_id);
            $this->db->or_like('c.client_sr_id', $client_id);
            $this->db->or_like('p.purchase_no', $client_id);
            $this->db->or_where("CONCAT('OSPR-', COALESCE(NULLIF(TRIM(c.client_sr_id), ''), CONCAT('HC', p.client_id)), '-', LPAD(p.id, 4, '0')) LIKE " . $escaped_like . " ESCAPE '!'", NULL, FALSE);
            if (ctype_digit($client_id)) {
                $this->db->or_where('p.client_id', (int)$client_id);
                $this->db->or_where('p.id', (int)$client_id);
            }
            $this->db->group_end();
        }

        // 2. Filter by Status (Default: Accepted on initial load; All Status when searching unless manually selected)
        if (!empty($status) && $status !== 'all') {
            $this->db->group_start();
            if ($status === 'Accepted' || $status === 'Approved') {
                $this->db->where('p.status', 'Approved')
                    ->or_where('p.request_status', 'Accepted');
            } elseif ($status === 'Reject' || $status === 'Rejected') {
                $this->db->where_in('p.status', ['Reject', 'Rejected'])
                    ->or_where_in('p.request_status', ['Reject', 'Rejected']);
            } elseif ($status === 'Partial') {
                $this->db->where_in('p.status', ['Partial', 'Partially Approved', 'Partially Received'])
                    ->or_where_in('p.request_status', ['Partial', 'Partially Approved'])
                    ->or_where('p.delivery_status', 'Partial');
            } elseif ($status === 'Completed') {
                $this->db->where_in('p.status', ['Completed', 'Recieved', 'Received'])
                    ->or_where('p.request_status', 'Completed')
                    ->or_where('p.delivery_status', 'Completed');
            } else {
                $this->db->where('p.status', $status)
                    ->or_where('p.request_status', $status);
            }
            $this->db->group_end();
        }

        // 3. Filter by Date Range
        if (!empty($start_date) && !empty($end_date)) {
            $this->db->where('DATE(p.created_date) >=', $start_date);
            $this->db->where('DATE(p.created_date) <=', $end_date);
        } elseif (!empty($start_date)) {
            $this->db->where('DATE(p.created_date) >=', $start_date);
        } elseif (!empty($end_date)) {
            $this->db->where('DATE(p.created_date) <=', $end_date);
        }

        $total_rows = $this->db->count_all_results('', false);

        /*
        -----------------------------------
        PAGINATION CALCULATIONS & FETCH
        -----------------------------------
        */
        $total_pages = ($total_rows > 0) ? ceil($total_rows / $limit) : 1;
        if ($page > $total_pages) {
            $page = $total_pages;
        }
        $offset = ($page - 1) * $limit;
        if ($offset < 0) {
            $offset = 0;
        }

        $this->db->select('p.*, c.name as client_name, c.client_sr_id as client_sr_id');
        $this->db->order_by('p.id', 'DESC');
        $this->db->limit($limit, $offset);

        $data['purchase_list']   = $this->db->get()->result();
        $data['total_rows']      = $total_rows;
        $data['total_pages']     = $total_pages;
        $data['current_page']    = $page;
        $data['limit']           = $limit;
        $data['offset']          = $offset;
        $data['get_status']      = $status;
        $data['dispatcher_role'] = $dispatcher_role;

        /*
        -----------------------------------
        LOAD VIEW
        -----------------------------------
        */
        $data['subview'] = $this->load->view('admin/client/tab/on_site_purchase_view', $data, TRUE);
        $this->load->view('admin/_layout_main', $data);
    }



    public function dispatch_list()
    {
        $data['title'] = 'Dispatch List';

        /*
    -----------------------------------
    GET FILTERS (From URL Query)
    -----------------------------------
    */
        $client_id   = $this->input->get('client_id', true);
        $status      = $this->input->get('status', true);
        $is_recived  = $this->input->get('is_recived', true);
        $start_date  = $this->input->get('start_date', true);
        $end_date    = $this->input->get('end_date', true);

        /*
    -----------------------------------
    FETCH DISPATCH ITEMS
    -----------------------------------
    */
        $this->_ensure_dispatch_item_workflow_columns();
        $this->db
            ->select('d.*, c.name as client_name, c.client_sr_id as client_sr_id, c.address as client_address, c.city as client_city, c.state as client_state, c.zipcode as client_zipcode, c.site_address as client_site_address, c.site_city as client_site_city, c.site_state as client_site_state, c.site_zipcode as client_site_zipcode')
            ->from('tbl_client_dispatch d')
            ->join('tbl_client c', 'c.client_id = d.client_id');

        // 1. Filter by Client ID
        if (!empty($client_id)) {
            $this->db->where('d.client_id', $client_id);
        }

        // 2. Filter by Status
        if (!empty($status)) {
            $this->db->where('d.status', $status);
        }

        // 3. Filter by Received Status
        if ($is_recived !== '' && $is_recived !== null) {
            $this->db->where('d.is_recived', $is_recived);
        }

        // 4. Filter by Date Range
        if (!empty($start_date) && !empty($end_date)) {
            $this->db->where('DATE(d.created_date) >=', $start_date);
            $this->db->where('DATE(d.created_date) <=', $end_date);
        } elseif (!empty($start_date)) {
            $this->db->where('DATE(d.created_date) >=', $start_date);
        } elseif (!empty($end_date)) {
            $this->db->where('DATE(d.created_date) <=', $end_date);
        }

        $dispatch_items = $this->db
            ->order_by('d.id', 'DESC')
            ->get()
            ->result();

        /*
    -----------------------------------
    ATTACH QUERIES TO DISPATCH ITEMS
    -----------------------------------
    */
        if (!empty($dispatch_items)) {
            $this->_ensure_dispatch_query_columns();
            $team_map = get_clients_assigned_pm_supervisor_map(array_column($dispatch_items, 'client_id'));
            foreach ($dispatch_items as $item) {
                $item->queries = $this->db
                    ->select('q.*, a.fullname, ru.fullname as resolved_by_name')
                    ->from('tbl_client_dispatch_item_query q')
                    ->join('tbl_account_details a', 'a.user_id = q.uploaded_by', 'left')
                    ->join('tbl_account_details ru', 'ru.user_id = q.resolved_by', 'left')
                    ->where('q.dispatch_id', $item->id)
                    ->order_by('q.id', 'DESC')
                    ->get()
                    ->result();
                $item->assigned_pm         = $team_map[(int)$item->client_id]['project_manager'] ?? '';
                $item->assigned_supervisor = $team_map[(int)$item->client_id]['supervisor'] ?? '';
            }
        }

        $data['dispatch_list'] = $dispatch_items;

        /*
    -----------------------------------
    LOAD VIEW
    -----------------------------------
    */
        $data['subview'] = $this->load->view('admin/client/tab/dispatch_view', $data, TRUE);
        $this->load->view('admin/_layout_main', $data);
    }

    /**
     * Pre-resolve current user's client visibility constraints before initializing main queries
     * so lookup queries never reset CodeIgniter's active query builder state.
     *
     * @param bool $allow_unrestricted_when_not_assigned When true, users who explicitly passed a tab/feature
     *        permission (e.g. tab_bom3_dispatch_list) and are NOT restricted to region_wise_client or
     *        only_assigned_client are allowed to view all matching records without requiring all_client_list.
     */
    private function _resolve_client_visibility_scope($allow_unrestricted_when_not_assigned = false)
    {
        $user_id        = $this->session->userdata('user_id');
        $user_type      = $this->session->userdata('user_type');
        $designation_id = $this->session->userdata('designations_id');
        $this->load->helper('permission_helper');

        $has_all_client_perm    = check_permission('all_client_list', $user_id);
        $has_region_client_perm = check_permission('region_wise_client', $user_id);
        $has_only_assigned_perm = check_permission('only_assigned_client', $user_id);

        if ($user_type == 1 || $has_all_client_perm) {
            return ['mode' => 'all'];
        }

        if ($has_region_client_perm) {
            $user_acc_row = $this->db->select('user_region')->where('user_id', $user_id)->get('tbl_account_details')->row();
            $user_assigned_regions = [];
            if (!empty($user_acc_row->user_region)) {
                foreach (explode(',', $user_acc_row->user_region) as $rp) {
                    $rp = trim($rp);
                    if ($rp !== '') {
                        $user_assigned_regions[] = $rp;
                    }
                }
            }
            return [
                'mode'    => !empty($user_assigned_regions) ? 'region' : 'none',
                'regions' => $user_assigned_regions,
            ];
        }

        if ($allow_unrestricted_when_not_assigned && !$has_only_assigned_perm) {
            return ['mode' => 'all'];
        }

        if ($has_only_assigned_perm || !in_array($designation_id, [45, 39, 76, 71, 72, 77, 128, 150, 153])) {
            $assign_team = $this->db->select('client_id')->where('user_id', $user_id)->get('tbl_client_assign_team')->result();
            $assigned_client_ids = [];
            if (!empty($assign_team)) {
                foreach ($assign_team as $row) {
                    $assigned_client_ids[] = $row->client_id;
                }
            }
            $perm_leads = $this->db->select('leads_id')->like('permission', '"' . $user_id . '"')->get('tbl_leads')->result_array();
            $permission_lead_ids = !empty($perm_leads) ? array_column($perm_leads, 'leads_id') : [];

            $assigned_client_ids = array_values(array_unique(array_filter($assigned_client_ids)));
            $permission_lead_ids = array_values(array_unique(array_filter($permission_lead_ids)));

            return [
                'mode'       => (!empty($assigned_client_ids) || !empty($permission_lead_ids)) ? 'assigned' : 'none',
                'client_ids' => $assigned_client_ids,
                'lead_ids'   => $permission_lead_ids,
            ];
        }

        return ['mode' => 'all'];
    }

    /**
     * Return canonical CRM regions intersected with current user's region scope (if restricted).
     */
    private function _get_scoped_canonical_regions(array $scope)
    {
        $regions = function_exists('get_crm_canonical_regions')
            ? get_crm_canonical_regions()
            : ['Faridabad', 'Gurugram', 'Noida'];

        if (($scope['mode'] ?? 'all') === 'region') {
            $allowed = $scope['regions'] ?? [];
            $regions = array_values(array_intersect($regions, $allowed));
        } elseif (($scope['mode'] ?? 'all') === 'none') {
            $regions = [];
        }
        return $regions;
    }

    /**
     * Apply region WHERE condition matching canonical region & spelling aliases (e.g. Gurgaon -> Gurugram).
     */
    private function _apply_region_filter_where($region_input, $lead_alias = 'l', $client_alias = 'c')
    {
        $aliases = function_exists('get_crm_region_sql_aliases')
            ? get_crm_region_sql_aliases($region_input)
            : [trim((string)$region_input)];
        if (empty($aliases)) {
            return;
        }
        $esc_list = implode(',', array_map(function ($v) {
            return $this->db->escape($v);
        }, $aliases));
        $this->db->where("(
            (TRIM(COALESCE({$lead_alias}.region, '')) != '' AND TRIM({$lead_alias}.region) IN ({$esc_list}))
            OR
            (TRIM(COALESCE({$lead_alias}.region, '')) = '' AND TRIM(COALESCE({$client_alias}.lead_region, '')) IN ({$esc_list}))
        )", null, false);
    }

    /**
     * Apply pre-resolved visibility constraints using only pure WHERE conditions.
     */
    private function _apply_client_visibility_scope(array $scope, $client_alias = 'c')
    {
        $mode = $scope['mode'] ?? 'all';
        if ($mode === 'all') {
            return;
        }
        if ($mode === 'none') {
            $this->db->where($client_alias . '.client_id', 0);
            return;
        }
        if ($mode === 'region') {
            $this->db->group_start();
            $this->db->where_in('l.region', $scope['regions']);
            $this->db->or_where_in($client_alias . '.lead_region', $scope['regions']);
            $this->db->group_end();
            return;
        }
        if ($mode === 'assigned') {
            $this->db->group_start();
            $has_cond = false;
            if (!empty($scope['client_ids'])) {
                $this->db->where_in($client_alias . '.client_id', $scope['client_ids']);
                $has_cond = true;
            }
            if (!empty($scope['lead_ids'])) {
                if ($has_cond) {
                    $this->db->or_where_in($client_alias . '.leads_id', $scope['lead_ids']);
                } else {
                    $this->db->where_in($client_alias . '.leads_id', $scope['lead_ids']);
                }
            }
            $this->db->group_end();
        }
    }

    /**
     * Dispatch Tab in Client List Page:
     * Displays only clients whose latest Modular Dispatch Request status is Approved.
     */
    public function modular_dispatch_list()
    {
        $user_id   = $this->session->userdata('user_id');
        $user_type = $this->session->userdata('user_type');
        $this->load->helper('permission_helper');

        if ($user_type != 1 && !(function_exists('check_permission') && check_permission('tab_dispatch'))) {
            set_message('error', 'You do not have permission to view Dispatch List.');
            redirect('admin/client/manage_client');
            return;
        }

        $this->_ensure_dispatch_item_workflow_columns();
        $data['title'] = 'Dispatch (Modular Approved Clients)';

        $filters = [
            'search'        => trim($this->input->get('search', true) ?? ''),
            'dispatch_type' => trim($this->input->get('dispatch_type', true) ?? ''),
            'region'        => trim($this->input->get('region', true) ?? ''),
            'start_date'    => trim($this->input->get('start_date', true) ?? ''),
            'end_date'      => trim($this->input->get('end_date', true) ?? ''),
        ];
        $data['filters'] = $filters;

        // Pre-resolve client scope BEFORE initializing any query builder chains
        $client_scope = $this->_resolve_client_visibility_scope();

        // Latest dispatch service request ID per client
        $latest_dispatch_sub = $this->db
            ->select('MAX(id) as max_id')
            ->from('tbl_client_service_request')
            ->where('request_type', 'dispatch')
            ->group_by('client_id')
            ->get_compiled_select();

        // 1. KPI Summary across all Approved Modular Dispatch clients visible to current user
        $this->db->select("
            COUNT(*) as total_approved,
            SUM(CASE WHEN sr.dispatch_type = 'Full' THEN 1 ELSE 0 END) as full_count,
            SUM(CASE WHEN sr.dispatch_type = 'Partial' THEN 1 ELSE 0 END) as partial_count,
            SUM(CASE WHEN YEAR(COALESCE(sr.status_approve_date, sr.request_date)) = YEAR(CURDATE()) AND MONTH(COALESCE(sr.status_approve_date, sr.request_date)) = MONTH(CURDATE()) THEN 1 ELSE 0 END) as this_month_count
        ")
            ->from('tbl_client_service_request sr')
            ->join("($latest_dispatch_sub) latest_dr", 'sr.id = latest_dr.max_id', 'inner')
            ->join('tbl_client c', 'c.client_id = sr.client_id', 'inner')
            ->join('tbl_leads l', 'l.leads_id = c.leads_id', 'left')
            ->where('sr.request_type', 'dispatch')
            ->where('sr.status', 'Approved');
        $this->_apply_client_visibility_scope($client_scope, 'c');
        $data['kpi'] = $this->db->get()->row();

        // 2. Canonical CRM regions list (scoped when user is region-restricted)
        $regions_list = $this->_get_scoped_canonical_regions($client_scope);
        $data['regions_list'] = $regions_list;

        // 3. Main list query: ONLY clients with Modular Dispatch Status = Approved
        $this->db->select("
            sr.id as request_id,
            sr.client_id,
            sr.dispatch_type,
            sr.status as modular_dispatch_status,
            sr.request_date,
            sr.status_approve_date,
            sr.status_approve_by,
            sr.requested_by,
            c.client_sr_id,
            c.name as client_name,
            c.email as client_email,
            c.phone as client_phone,
            c.mobile as client_mobile,
            c.address as client_address,
            c.city as client_city,
            c.state as client_state,
            c.zipcode as client_zipcode,
            c.site_address as client_site_address,
            c.site_city as client_site_city,
            c.site_state as client_site_state,
            c.site_zipcode as client_site_zipcode,
            c.operation_status,
            c.freeze_boq_amount,
            c.leads_id,
            COALESCE(NULLIF(TRIM(l.region), ''), NULLIF(TRIM(c.lead_region), ''), '-') as client_region,
            tmd.dispatch_date as scheduled_dispatch_date,
            req_u.fullname as requested_by_name,
            app_u.fullname as approved_by_name
        ", false)
            ->from('tbl_client_service_request sr')
            ->join("($latest_dispatch_sub) latest_dr", 'sr.id = latest_dr.max_id', 'inner')
            ->join('tbl_client c', 'c.client_id = sr.client_id', 'inner')
            ->join('tbl_leads l', 'l.leads_id = c.leads_id', 'left')
            ->join('timeline_manual_dates tmd', 'tmd.client_id = c.client_id', 'left')
            ->join('tbl_account_details req_u', 'req_u.user_id = sr.requested_by', 'left')
            ->join('tbl_account_details app_u', 'app_u.user_id = sr.status_approve_by', 'left')
            ->where('sr.request_type', 'dispatch')
            ->where('sr.status', 'Approved');

        $this->_apply_client_visibility_scope($client_scope, 'c');

        if (!empty($filters['dispatch_type'])) {
            $this->db->where('sr.dispatch_type', $filters['dispatch_type']);
        }

        if (!empty($filters['region'])) {
            $this->_apply_region_filter_where($filters['region']);
        }

        if (!empty($filters['start_date']) && !empty($filters['end_date'])) {
            $this->db->where('DATE(COALESCE(sr.status_approve_date, sr.request_date)) >=', $filters['start_date']);
            $this->db->where('DATE(COALESCE(sr.status_approve_date, sr.request_date)) <=', $filters['end_date']);
        } elseif (!empty($filters['start_date'])) {
            $this->db->where('DATE(COALESCE(sr.status_approve_date, sr.request_date)) >=', $filters['start_date']);
        } elseif (!empty($filters['end_date'])) {
            $this->db->where('DATE(COALESCE(sr.status_approve_date, sr.request_date)) <=', $filters['end_date']);
        }

        if (!empty($filters['search'])) {
            $kw = $filters['search'];
            $this->db->group_start();
            $this->db->like('c.client_sr_id', $kw);
            $this->db->or_like('c.name', $kw);
            $this->db->or_like('c.phone', $kw);
            $this->db->or_like('c.mobile', $kw);
            $this->db->or_like('c.city', $kw);
            $this->db->or_like('c.address', $kw);
            $this->db->or_like('c.site_address', $kw);
            $this->db->or_like('c.site_city', $kw);
            $this->db->or_like('c.lead_region', $kw);
            $this->db->or_like('l.region', $kw);
            $this->db->or_like('sr.dispatch_type', $kw);
            $this->db->group_end();
        }

        $clients = $this->db
            ->order_by('COALESCE(sr.status_approve_date, sr.request_date) DESC, sr.id DESC', '', false)
            ->get()
            ->result();

        // Batch-fetch payment & BOQ totals without N+1 queries
        $paid_map = [];
        $boq_map = [];
        if (!empty($clients)) {
            $cids = array_values(array_unique(array_column($clients, 'client_id')));
            $lids = array_values(array_unique(array_filter(array_column($clients, 'leads_id'))));

            $paid_rows = $this->db->select('client_id, COALESCE(SUM(paid_amount), 0) as total_paid')
                ->where_in('client_id', $cids)
                ->group_by('client_id')
                ->get('tbl_client_payment_record')
                ->result();
            foreach ($paid_rows as $pr) {
                $paid_map[$pr->client_id] = (float)$pr->total_paid;
            }

            $prop_rows = $this->db->select('id, client_id, lead_id, totalToBePaid')
                ->where_in('client_id', $cids)
                ->order_by('id', 'DESC')
                ->get('proposals')
                ->result();
            foreach ($prop_rows as $p) {
                if (!empty($p->client_id) && !isset($boq_map[$p->client_id])) {
                    $boq_map[$p->client_id] = (float)$p->totalToBePaid;
                }
            }
            if (!empty($lids)) {
                $lead_prop_rows = $this->db->select('id, client_id, lead_id, totalToBePaid')
                    ->where_in('lead_id', $lids)
                    ->order_by('id', 'DESC')
                    ->get('proposals')
                    ->result();
                $lead_boq = [];
                foreach ($lead_prop_rows as $lp) {
                    if (!empty($lp->lead_id) && !isset($lead_boq[$lp->lead_id])) {
                        $lead_boq[$lp->lead_id] = (float)$lp->totalToBePaid;
                    }
                }
                foreach ($clients as $cl) {
                    if (empty($boq_map[$cl->client_id]) && !empty($cl->leads_id) && !empty($lead_boq[$cl->leads_id])) {
                        $boq_map[$cl->client_id] = $lead_boq[$cl->leads_id];
                    }
                }
            }

            $dispatch_items_map = [];
            $dispatch_item_rows = $this->db->select('d.*, up_u.fullname as uploaded_by_name')
                ->from('tbl_client_dispatch d')
                ->join('tbl_account_details up_u', 'up_u.user_id = d.uploaded_by', 'left')
                ->where_in('d.client_id', $cids)
                ->order_by('d.id', 'DESC')
                ->get()
                ->result();

            $queries_map = [];
            if (!empty($dispatch_item_rows)) {
                $dids = array_values(array_unique(array_column($dispatch_item_rows, 'id')));
                $query_rows = $this->db->select('q.*, a.fullname')
                    ->from('tbl_client_dispatch_item_query q')
                    ->join('tbl_account_details a', 'a.user_id = q.uploaded_by', 'left')
                    ->where_in('q.dispatch_id', $dids)
                    ->order_by('q.id', 'DESC')
                    ->get()
                    ->result();
                foreach ($query_rows as $qr) {
                    $queries_map[$qr->dispatch_id][] = $qr;
                }
                foreach ($dispatch_item_rows as $di) {
                    $di->queries = $queries_map[$di->id] ?? [];
                    $dispatch_items_map[$di->client_id][] = $di;
                }
            }

            $team_map = get_clients_assigned_pm_supervisor_map($cids);

            foreach ($clients as $cl) {
                $total_amt = !empty($boq_map[$cl->client_id]) ? $boq_map[$cl->client_id] : (float)($cl->freeze_boq_amount ?? 0);
                $total_pd  = $paid_map[$cl->client_id] ?? 0.0;
                $cl->total_boq_amount = $total_amt;
                $cl->total_paid_amount = $total_pd;
                $cl->balance_amount = $total_amt - $total_pd;
                $cl->dispatch_items = $dispatch_items_map[$cl->client_id] ?? [];
                $cl->assigned_pm         = $team_map[(int)$cl->client_id]['project_manager'] ?? '';
                $cl->assigned_supervisor = $team_map[(int)$cl->client_id]['supervisor'] ?? '';
            }
        }

        $data['dispatch_clients'] = $clients;

        $data['subview'] = $this->load->view('admin/client/tab/modular_dispatch_view', $data, TRUE);
        $this->load->view('admin/_layout_main', $data);
    }


    public function loose_furniture_list()
    {








        $user_id = $this->session->userdata('user_id');

        $this->db->select('fcm_token');
        $this->db->from('tbl_users');
        $this->db->where('user_id', $user_id);
        $user = $this->db->get()->row();


        $response = $this->notification_lib->send_app_notification_target(
            "Follow Up Reminder",
            "You have a schedule call with lead",
            "https://hcinterior.in/images/new_hc_logo.png",
            $user->fcm_token,
            null, // device_type
            [
                'client_id' => 27321,             // 👈 Client ID (e.g. 529 ya HC101806)
                'section'   => '',  // 👈 Section ('onSitePurchase', 'escalation', 'boq', 'finalValidation')
                'type'      => 'client_detail'
            ]
        );

        // print_r($response);
        // exit();

        // $response = $this->notification_lib->send_app_notification(
        // "i Just open Loose Furniture",
        // "This is Dummy data",
        // "https://hcinterior.in/images/new_hc_logo.png",
        // $user->fcm_token
        // );


        $data['title'] = 'Loose Furniture Purchase List';

        /*
    -----------------------------------
    GET FILTERS (From URL Query)
    -----------------------------------
    */
        $client_id  = $this->input->get('client_id', true);
        $status     = $this->input->get('status', true);
        $start_date = $this->input->get('start_date', true);
        $end_date   = $this->input->get('end_date', true);

        /*
    -----------------------------------
    FETCH LOOSE FURNITURE ITEMS WITH CLIENT
    -----------------------------------
    */
        $this->db
            ->select('f.*, c.name as client_name, c.client_sr_id as client_sr_id')
            ->from('tbl_client_loose_furniture f')
            ->join('tbl_client c', 'c.client_id = f.client_id');

        // 1. Filter by Client ID
        if (!empty($client_id)) {
            $this->db->where('f.client_id', $client_id);
        }

        // 2. Filter by Status
        if (!empty($status)) {
            $this->db->where('f.status', $status);
        }

        // 3. Filter by Date Range
        if (!empty($start_date) && !empty($end_date)) {
            $this->db->where('DATE(f.created_date) >=', $start_date);
            $this->db->where('DATE(f.created_date) <=', $end_date);
        } elseif (!empty($start_date)) {
            $this->db->where('DATE(f.created_date) >=', $start_date);
        } elseif (!empty($end_date)) {
            $this->db->where('DATE(f.created_date) <=', $end_date);
        }

        $data['furniture_list'] = $this->db
            ->order_by('f.id', 'DESC')
            ->get()
            ->result();

        /*
    -----------------------------------
    LOAD VIEW
    -----------------------------------
    */
        $data['subview'] = $this->load->view('admin/client/tab/loose_furniture_view', $data, TRUE);
        $this->load->view('admin/_layout_main', $data);
    }

    public function monthly_payment_plan()
    {
        $data['title'] = 'Monthly Payment Plan';
        $data['active'] = 15;

        /*
        -----------------------------------
        GET FILTERS (From URL Query)
        -----------------------------------
        */
        $search_client = $this->input->get('client_id', true);
        $search_plan   = $this->input->get('payment_plan', true);
        $start_month   = $this->input->get('start_month', true);
        $num_months    = (int)$this->input->get('num_months', true);

        if ($num_months < 1 || $num_months > 12) {
            $num_months = 4; // Default to 4 months view
        }

        if (empty($start_month)) {
            $start_month = date('Y-m'); // Default current month
        }

        /*
        -----------------------------------
        GENERATE MONTH BUCKETS
        -----------------------------------
        */
        $months = [];
        $start_dt = new DateTime($start_month . '-01');
        for ($i = 0; $i < $num_months; $i++) {
            $m_key = $start_dt->format('Y-m');
            $m_label = 'MONTH-' . $start_dt->format('M- y');
            $months[$m_key] = [
                'label' => $m_label,
                'year'  => $start_dt->format('Y'),
                'month' => $start_dt->format('m'),
                'days_in_month' => $start_dt->format('t')
            ];
            $start_dt->modify('+1 month');
        }

        /*
        -----------------------------------
        FETCH CLIENTS
        -----------------------------------
        */
        $this->db->select('client_id, name, client_sr_id, mobile, payment_plan, hand_over_request_date, freeze_boq_amount')
            ->from('tbl_client');

        if (!empty($search_client)) {
            $this->db->group_start();
            $this->db->where('client_id', $search_client);
            $this->db->or_like('name', $search_client);
            $this->db->or_like('client_sr_id', $search_client);
            $this->db->group_end();
        }

        if (!empty($search_plan)) {
            $this->db->where('payment_plan', $search_plan);
        }

        $clients = $this->db->order_by('client_id', 'DESC')->get()->result();

        /*
        -----------------------------------
        BUILD CLIENT PAYMENT SCHEDULES
        -----------------------------------
        */
        $client_schedules = [];

        foreach ($clients as $client) {
            $cid = $client->client_id;

            // 1. Fetch latest proposal totalToBePaid
            $latestProposal = $this->db
                ->select('totalToBePaid')
                ->from('proposals')
                ->where('client_id', $cid)
                ->order_by('id', 'DESC')
                ->limit(1)
                ->get()
                ->row();

            // Skip clients who do not exist in proposals table
            if (empty($latestProposal)) {
                continue;
            }

            $total_amount = (float)$latestProposal->totalToBePaid;

            // Skip clients with 0 amount
            if ($total_amount <= 0) {
                continue;
            }

            // 2. Fetch manual timeline dates
            $manual_dates = $this->db
                ->where('client_id', $cid)
                ->get('timeline_manual_dates')
                ->row();

            // 3. Fetch timeline task status
            $task_status_rows = $this->db
                ->where('client_id', $cid)
                ->get('timeline_task_status')
                ->result();

            $task_status_map = [];
            if (!empty($task_status_rows)) {
                foreach ($task_status_rows as $ts) {
                    $task_status_map[$ts->task_name] = $ts;
                }
            }

            // Base date for fallback calculation
            $base_date = !empty($client->hand_over_request_date) ? $client->hand_over_request_date : null;

            // Determine project tier for fallback dates
            if ($total_amount >= 500000 && $total_amount <= 1000000) {
                $site_start_offset = 15;
                $site_val_offset   = 30;
            } elseif ($total_amount > 1000000 && $total_amount <= 2000000) {
                $site_start_offset = 20;
                $site_val_offset   = 45;
            } else {
                $site_start_offset = 25;
                $site_val_offset   = 60;
            }

            // Helper function to extract valid Y-m-d date
            $get_task_date = function ($task_key, $fallback_offset = null) use ($manual_dates, $task_status_map, $base_date) {
                // Manual date
                if (!empty($manual_dates->$task_key)) {
                    $d = trim($manual_dates->$task_key);
                    $ts = strtotime($d);
                    if ($ts !== false && $ts > 0 && (int)date('Y', $ts) > 2000) return date('Y-m-d', $ts);
                }
                // Task status date
                if (!empty($task_status_map[$task_key])) {
                    $ts_row = $task_status_map[$task_key];
                    if (!empty($ts_row->task_date)) {
                        $ts = strtotime(trim($ts_row->task_date));
                        if ($ts !== false && $ts > 0 && (int)date('Y', $ts) > 2000) return date('Y-m-d', $ts);
                    }
                    if (!empty($ts_row->updated_at)) {
                        $ts = strtotime(trim($ts_row->updated_at));
                        if ($ts !== false && $ts > 0 && (int)date('Y', $ts) > 2000) return date('Y-m-d', $ts);
                    }
                }
                // Fallback offset from base_date
                if (!empty($base_date) && $fallback_offset !== null) {
                    $ts = strtotime("+$fallback_offset days", strtotime($base_date));
                    if ($ts !== false && $ts > 0 && (int)date('Y', $ts) > 2000) return date('Y-m-d', $ts);
                }
                return null;
            };

            $designer_date   = $get_task_date('designer_site_visit_date', 0);
            $site_start_date = $get_task_date('site_start_date', $site_start_offset);
            $site_val_date   = $get_task_date('site_validation', $site_val_offset);
            $dispatch_date   = $get_task_date('dispatch_date', $site_val_offset + 15);

            // Determine milestones based on Payment Plan
            $plan = trim($client->payment_plan);
            if (empty($plan)) $plan = 'Plan 1';

            $milestones = [];
            if ($plan == 'Plan 1') {
                $milestones = [
                    ['stage' => 'After designer visit',     'percent' => 10, 'date' => $designer_date],
                    ['stage' => 'Before start of site work', 'percent' => 40, 'date' => $site_start_date],
                    ['stage' => 'Before validation of site', 'percent' => 20, 'date' => $site_val_date],
                    ['stage' => 'Before Dispatch',           'percent' => 20, 'date' => $dispatch_date],
                ];
            } elseif ($plan == 'Plan 2') {
                $milestones = [
                    ['stage' => 'After designer visit',     'percent' => 10, 'date' => $designer_date],
                    ['stage' => 'Before validation of site', 'percent' => 40, 'date' => $site_val_date],
                    ['stage' => 'Before Dispatch',           'percent' => 40, 'date' => $dispatch_date],
                ];
            } elseif ($plan == 'Plan 3') {
                $milestones = [
                    ['stage' => 'After designer visit',     'percent' => 10, 'date' => $designer_date],
                    ['stage' => 'Before validation of site', 'percent' => 40, 'date' => $site_val_date],
                    ['stage' => 'Before start of site work', 'percent' => 20, 'date' => $site_start_date],
                    ['stage' => 'Before Dispatch',           'percent' => 20, 'date' => $dispatch_date],
                ];
            }

            // Map stage amounts to month-bucket slots
            $schedule = [];
            foreach ($milestones as $m) {
                if (empty($m['date'])) continue;
                $ts = strtotime($m['date']);
                if (!$ts) continue;

                $m_key = date('Y-m', $ts);
                $day = (int)date('d', $ts);

                // Bucket 1: 1-10, Bucket 2: 11-20, Bucket 3: 21-31
                if ($day <= 10) {
                    $b_idx = 1;
                } elseif ($day <= 20) {
                    $b_idx = 2;
                } else {
                    $b_idx = 3;
                }

                $stage_amt = ($total_amount * $m['percent']) / 100;

                if (!isset($schedule[$m_key][$b_idx])) {
                    $schedule[$m_key][$b_idx] = [
                        'amount'  => 0,
                        'details' => []
                    ];
                }
                $schedule[$m_key][$b_idx]['amount'] += $stage_amt;
                $schedule[$m_key][$b_idx]['details'][] = [
                    'stage'   => $m['stage'],
                    'percent' => $m['percent'],
                    'amount'  => $stage_amt,
                    'date'    => $m['date']
                ];
            }

            $client_schedules[] = [
                'client_id'    => $cid,
                'name'         => $client->name,
                'client_sr_id' => $client->client_sr_id,
                'total_amount' => $total_amount,
                'payment_plan' => $plan,
                'schedule'     => $schedule
            ];
        }

        $data['months']           = $months;
        $data['client_schedules'] = $client_schedules;
        $data['search_client']    = $search_client;
        $data['search_plan']      = $search_plan;
        $data['start_month']      = $start_month;
        $data['num_months']       = $num_months;

        /*
        -----------------------------------
        LOAD VIEW
        -----------------------------------
        */
        $data['subview'] = $this->load->view('admin/client/tab/monthly_payment_plan_view', $data, TRUE);
        $this->load->view('admin/_layout_main', $data);
    }

    /**
     * Check whether current user is allowed to view/export Payment Section.
     */
    private function _can_access_payment_section()
    {
        $user_type = $this->session->userdata('user_type');
        $this->load->helper('permission_helper');
        return ($user_type == 1 || (function_exists('check_permission') && check_permission('tab_payment_section')));
    }

    /**
     * Gather grouped client payment records (only clients with received payments > 0),
     * ordered by latest payment date DESC, with multi-payment grouping and filter metadata.
     */
    private function _get_payment_section_data()
    {
        $filters = [
            'search'         => trim($this->input->get('search', true) ?? ''),
            'from_date'      => trim($this->input->get('from_date', true) ?? ''),
            'to_date'        => trim($this->input->get('to_date', true) ?? ''),
            'payment_mode'   => trim($this->input->get('payment_mode', true) ?? ''),
            'region'         => trim($this->input->get('region', true) ?? ''),
            'payment_status' => trim($this->input->get('payment_status', true) ?? ''),
        ];

        foreach (['from_date', 'to_date'] as $dk) {
            if (!empty($filters[$dk]) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters[$dk])) {
                $filters[$dk] = '';
            }
        }

        // Resolve visibility scope before running lookup or main queries
        $client_scope = $this->_resolve_client_visibility_scope();

        // 1. Canonical CRM regions for filter dropdown (scoped when region-restricted)
        $regions_list = $this->_get_scoped_canonical_regions($client_scope);

        // 2. Lookup available payment modes
        $this->db->select('DISTINCT TRIM(pr.payment_mode) as mode_name', false)
            ->from('tbl_client_payment_record pr')
            ->join('tbl_client c', 'c.client_id = pr.client_id', 'inner')
            ->join('tbl_leads l', 'l.leads_id = c.leads_id', 'left')
            ->where('CAST(pr.paid_amount AS DECIMAL(12,2)) >', 0, false)
            ->where("TRIM(COALESCE(pr.payment_mode, '')) != ''", null, false);
        $this->_apply_client_visibility_scope($client_scope, 'c');
        $mode_res = $this->db->get()->result();

        $modes_list = [];
        foreach ($mode_res as $mr) {
            if (!empty($mr->mode_name)) {
                $modes_list[] = $mr->mode_name;
            }
        }
        sort($modes_list);

        // 3. Fetch individual received payment rows sorted by payment date DESC
        $eff_date_expr = "COALESCE(CASE WHEN pr.payment_date IS NOT NULL AND pr.payment_date > '1900-01-01' THEN pr.payment_date ELSE NULL END, DATE(pr.created_date))";

        $this->db->select("
            pr.id as payment_id,
            pr.client_id,
            CAST(pr.paid_amount AS DECIMAL(12,2)) as paid_amount_num,
            pr.payment_mode,
            pr.payment_date,
            pr.transaction_detail,
            pr.payment_screenshot,
            pr.status as payment_row_status,
            pr.created_date,
            {$eff_date_expr} as effective_payment_date,
            u.fullname as recorded_by_name,
            c.client_sr_id,
            c.name as client_name,
            c.freeze_boq_amount,
            c.mobile,
            c.phone,
            c.email,
            c.city,
            c.leads_id,
            c.payment_plan,
            c.operation_status,
            COALESCE(NULLIF(TRIM(l.region), ''), NULLIF(TRIM(c.lead_region), ''), '-') as client_region
        ", false)
            ->from('tbl_client_payment_record pr')
            ->join('tbl_client c', 'c.client_id = pr.client_id', 'inner')
            ->join('tbl_leads l', 'l.leads_id = c.leads_id', 'left')
            ->join('tbl_account_details u', 'u.user_id = pr.user_id', 'left')
            ->where('CAST(pr.paid_amount AS DECIMAL(12,2)) >', 0, false);

        $this->_apply_client_visibility_scope($client_scope, 'c');

        if (!empty($filters['search'])) {
            $kw = $filters['search'];
            $this->db->group_start();
            $this->db->like('c.name', $kw);
            $this->db->or_like('c.client_sr_id', $kw);
            $this->db->or_like('c.mobile', $kw);
            $this->db->or_like('c.phone', $kw);
            $this->db->or_like('c.email', $kw);
            $this->db->or_like('pr.transaction_detail', $kw);
            $this->db->or_like('pr.payment_mode', $kw);
            $this->db->group_end();
        }

        if (!empty($filters['from_date'])) {
            $this->db->where($eff_date_expr . ' >= ' . $this->db->escape($filters['from_date']), null, false);
        }

        if (!empty($filters['to_date'])) {
            $this->db->where($eff_date_expr . ' <= ' . $this->db->escape($filters['to_date']), null, false);
        }

        if (!empty($filters['payment_mode'])) {
            $this->db->where('TRIM(pr.payment_mode) = ' . $this->db->escape($filters['payment_mode']), null, false);
        }

        if (!empty($filters['region'])) {
            $aliases = function_exists('get_crm_region_sql_aliases') ? get_crm_region_sql_aliases($filters['region']) : [$filters['region']];
            $esc_list = implode(',', array_map(function ($v) { return $this->db->escape($v); }, $aliases));
            $this->db->where("(
                (TRIM(COALESCE(l.region, '')) != '' AND TRIM(l.region) IN ({$esc_list}))
                OR
                (TRIM(COALESCE(l.region, '')) = '' AND TRIM(COALESCE(c.lead_region, '')) IN ({$esc_list}))
            )", null, false);
        }

        $payment_rows = $this->db
            ->order_by($eff_date_expr . ' DESC, pr.id DESC', '', false)
            ->get()
            ->result();

        // 4. Group payments under each client (preserving latest-payment-date-DESC client order)
        $grouped = [];
        $cids_map = [];
        $lids_map = [];

        foreach ($payment_rows as $row) {
            $cid = (int) $row->client_id;
            $cids_map[$cid] = $cid;
            if (!empty($row->leads_id)) {
                $lids_map[(int) $row->leads_id] = (int) $row->leads_id;
            }

            if (!isset($grouped[$cid])) {
                $grouped[$cid] = (object) [
                    'client_id'          => $cid,
                    'client_sr_id'       => $row->client_sr_id,
                    'name'               => $row->client_name,
                    'freeze_boq_amount'  => $row->freeze_boq_amount,
                    'mobile'             => !empty($row->mobile) ? $row->mobile : ($row->phone ?? ''),
                    'email'              => $row->email,
                    'city'               => $row->city,
                    'leads_id'           => $row->leads_id,
                    'payment_plan'       => $row->payment_plan,
                    'operation_status'   => $row->operation_status,
                    'client_region'      => $row->client_region,
                    'payments'           => [],
                    'filtered_paid'      => 0.0,
                    'last_payment_date'  => $row->effective_payment_date,
                    'first_payment_date' => $row->effective_payment_date,
                    'total_paid'         => 0.0,
                    'overall_count'      => 0,
                    'freeze_numeric'     => 0.0,
                    'balance_amount'     => 0.0,
                    'payment_percentage' => 0.0,
                ];
            }

            $amt = (float) $row->paid_amount_num;
            $grouped[$cid]->filtered_paid += $amt;
            $grouped[$cid]->first_payment_date = $row->effective_payment_date;
            $grouped[$cid]->payments[] = (object) [
                'id'                     => (int) $row->payment_id,
                'paid_amount'            => $amt,
                'payment_mode'           => !empty($row->payment_mode) ? trim($row->payment_mode) : '-',
                'payment_date'           => $row->effective_payment_date,
                'transaction_detail'     => !empty($row->transaction_detail) ? trim($row->transaction_detail) : '-',
                'payment_screenshot'     => $row->payment_screenshot,
                'status'                 => !empty($row->payment_row_status) ? $row->payment_row_status : 'Paid',
                'created_date'           => $row->created_date,
                'recorded_by_name'       => !empty($row->recorded_by_name) ? $row->recorded_by_name : '-',
            ];
        }

        // 5. Batch-fetch overall client payment totals & proposal fallback BOQ values
        if (!empty($grouped)) {
            $cids = array_values($cids_map);
            $lids = array_values($lids_map);

            $overall_rows = $this->db
                ->select('client_id, COUNT(*) as total_cnt, SUM(CAST(paid_amount AS DECIMAL(12,2))) as total_amt', false)
                ->from('tbl_client_payment_record')
                ->where_in('client_id', $cids)
                ->where('CAST(paid_amount AS DECIMAL(12,2)) >', 0, false)
                ->group_by('client_id')
                ->get()
                ->result();

            $overall_map = [];
            foreach ($overall_rows as $orow) {
                $overall_map[(int) $orow->client_id] = [
                    'amt' => (float) $orow->total_amt,
                    'cnt' => (int) $orow->total_cnt,
                ];
            }

            // Latest proposal amounts for clients missing freeze_boq_amount
            $boq_prop_map = [];
            $prop_rows = $this->db->select('client_id, totalToBePaid')
                ->where_in('client_id', $cids)
                ->order_by('id', 'DESC')
                ->get('proposals')
                ->result();
            foreach ($prop_rows as $pr) {
                if (!empty($pr->client_id) && !isset($boq_prop_map[(int) $pr->client_id])) {
                    $boq_prop_map[(int) $pr->client_id] = (float) $pr->totalToBePaid;
                }
            }
            if (!empty($lids)) {
                $lead_prop_rows = $this->db->select('lead_id, totalToBePaid')
                    ->where_in('lead_id', $lids)
                    ->order_by('id', 'DESC')
                    ->get('proposals')
                    ->result();
                $lead_boq = [];
                foreach ($lead_prop_rows as $lpr) {
                    if (!empty($lpr->lead_id) && !isset($lead_boq[(int) $lpr->lead_id])) {
                        $lead_boq[(int) $lpr->lead_id] = (float) $lpr->totalToBePaid;
                    }
                }
                foreach ($grouped as $cid => $c) {
                    if (empty($boq_prop_map[$cid]) && !empty($c->leads_id) && !empty($lead_boq[(int) $c->leads_id])) {
                        $boq_prop_map[$cid] = $lead_boq[(int) $c->leads_id];
                    }
                }
            }

            foreach ($grouped as $cid => $c) {
                $c->total_paid    = isset($overall_map[$cid]) ? $overall_map[$cid]['amt'] : $c->filtered_paid;
                $c->overall_count = isset($overall_map[$cid]) ? $overall_map[$cid]['cnt'] : count($c->payments);

                $freeze_numeric = (float) preg_replace('/[^0-9.]/', '', $c->freeze_boq_amount ?? '');
                if ($freeze_numeric <= 0 && !empty($boq_prop_map[$cid])) {
                    $freeze_numeric = (float) $boq_prop_map[$cid];
                }
                $c->freeze_numeric = $freeze_numeric;
                $c->balance_amount = max(0.0, $freeze_numeric - $c->total_paid);

                if ($freeze_numeric > 0) {
                    $c->payment_percentage = round(($c->total_paid / $freeze_numeric) * 100, 2);
                } else {
                    $c->payment_percentage = 0.00;
                }
            }
        }

        // 6. Apply client-level payment status filter & build KPI summary
        $clients = [];
        $status_counts = [
            'all'     => 0,
            'multi'   => 0,
            'full'    => 0,
            'partial' => 0,
        ];
        $kpi = [
            'total_clients'         => 0,
            'total_payments'        => 0,
            'multi_payment_clients' => 0,
            'total_received'        => 0.0,
            'total_boq'             => 0.0,
        ];

        foreach ($grouped as $c) {
            $is_full  = ($c->freeze_numeric > 0 && ($c->freeze_numeric - $c->total_paid) <= 1.0);
            $is_multi = (count($c->payments) > 1);

            $status_counts['all']++;
            if ($is_multi) {
                $status_counts['multi']++;
            }
            if ($is_full) {
                $status_counts['full']++;
            } else {
                $status_counts['partial']++;
            }

            if ($filters['payment_status'] === 'full' && !$is_full) {
                continue;
            }
            if ($filters['payment_status'] === 'partial' && $is_full) {
                continue;
            }
            if ($filters['payment_status'] === 'multi' && !$is_multi) {
                continue;
            }

            $c->is_full_paid = $is_full;
            $c->is_multi     = $is_multi;
            $clients[]       = $c;

            $kpi['total_clients']++;
            $kpi['total_payments'] += count($c->payments);
            if ($is_multi) {
                $kpi['multi_payment_clients']++;
            }
            $kpi['total_received'] += $c->filtered_paid;
            $kpi['total_boq']      += $c->freeze_numeric;
        }

        // Human-readable active filter description for exports
        $desc_parts = [];
        if (!empty($filters['search'])) {
            $desc_parts[] = 'Search: "' . $filters['search'] . '"';
        }
        if (!empty($filters['from_date']) || !empty($filters['to_date'])) {
            $desc_parts[] = 'Payment Date: ' . ($filters['from_date'] ?: 'Start') . ' to ' . ($filters['to_date'] ?: 'Latest');
        }
        if (!empty($filters['payment_mode'])) {
            $desc_parts[] = 'Mode: ' . $filters['payment_mode'];
        }
        if (!empty($filters['region'])) {
            $desc_parts[] = 'Region: ' . $filters['region'];
        }
        if (!empty($filters['payment_status'])) {
            $status_labels = ['full' => '100% Paid', 'partial' => 'Partial Paid', 'multi' => 'Multiple Payments'];
            $desc_parts[] = 'Status: ' . ($status_labels[$filters['payment_status']] ?? $filters['payment_status']);
        }
        $filter_desc = !empty($desc_parts) ? implode(' | ', $desc_parts) : 'All Received Payments (Sorted Latest Payment Date First)';

        return [
            'clients'        => $clients,
            'filters'        => $filters,
            'regions_list'   => $regions_list,
            'modes_list'     => $modes_list,
            'kpi'            => $kpi,
            'status_counts'  => $status_counts,
            'filter_desc'    => $filter_desc,
            'has_txn_filter' => (!empty($filters['from_date']) || !empty($filters['to_date']) || !empty($filters['payment_mode'])),
        ];
    }

    public function payment_section()
    {
        if (!$this->_can_access_payment_section()) {
            set_message('error', 'You do not have permission to view Payment Section.');
            redirect('admin/client/manage_client');
            return;
        }

        $result = $this->_get_payment_section_data();

        $allowed_per_page = [10, 20, 50, 100];
        $per_page = (int) ($this->input->get('per_page', true) ?? 20);
        if (!in_array($per_page, $allowed_per_page, true)) {
            $per_page = 20;
        }

        $all_clients   = $result['clients'];
        $total_clients = count($all_clients);
        $total_pages   = max(1, (int) ceil($total_clients / $per_page));

        $page = (int) ($this->input->get('page', true) ?? 1);
        $current_page = max(1, min($page, $total_pages));
        $offset = ($current_page - 1) * $per_page;

        $paged_clients = array_slice($all_clients, $offset, $per_page);
        $from_record   = $total_clients > 0 ? ($offset + 1) : 0;
        $to_record     = $total_clients > 0 ? min($offset + count($paged_clients), $total_clients) : 0;

        $data['title']          = 'Payment Section';
        $data['active']         = 16;
        $data['clients']        = $paged_clients;
        $data['filters']        = $result['filters'];
        $data['search']         = $result['filters']['search'];
        $data['regions_list']   = $result['regions_list'];
        $data['modes_list']     = $result['modes_list'];
        $data['kpi']            = $result['kpi'];
        $data['status_counts']  = $result['status_counts'];
        $data['has_txn_filter'] = $result['has_txn_filter'];
        $data['pagination']     = [
            'current_page'  => $current_page,
            'per_page'      => $per_page,
            'total_clients' => $total_clients,
            'total_pages'   => $total_pages,
            'offset'        => $offset,
            'from_record'   => $from_record,
            'to_record'     => $to_record,
        ];

        $data['subview'] = $this->load->view('admin/client/tab/payment_section_view', $data, TRUE);
        $this->load->view('admin/_layout_main', $data);
    }

    /**
     * Export filtered Payment Section records (grouped client-wise & payment-date-wise) to Excel (CSV).
     */
    public function export_payment_section_excel()
    {
        if (!$this->_can_access_payment_section()) {
            set_message('error', 'You do not have permission to export Payment Section.');
            redirect('admin/client/manage_client');
            return;
        }

        $result  = $this->_get_payment_section_data();
        $clients = $result['clients'];
        $kpi     = $result['kpi'];

        $filename = 'Payment_Section_' . date('Y-m-d_His') . '.csv';

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $output = fopen('php://output', 'w');
        fputs($output, "\xEF\xBB\xBF");

        fputcsv($output, ['HC INTERIOR - PAYMENT SECTION REPORT']);
        fputcsv($output, ['Generated On', date('d-m-Y H:i:s'), 'Filter', $result['filter_desc']]);
        fputcsv($output, [
            'Total Paid Clients',
            $kpi['total_clients'],
            'Total Payments',
            $kpi['total_payments'],
            'Total Received (Filtered)',
            number_format($kpi['total_received'], 2, '.', ''),
        ]);
        fputcsv($output, []);

        fputcsv($output, [
            'Client #',
            'Client ID',
            'Client Name',
            'Region',
            'Freeze BOQ Amount',
            'Client Overall Paid',
            'Filtered Paid',
            'Balance Amount',
            'Paid %',
            'Payments Count',
            'Payment Date',
            'Paid Amount',
            'Payment Mode',
            'Transaction Detail',
            'Status',
            'Recorded By',
        ]);

        $c_idx = 1;
        foreach ($clients as $c) {
            $p_count = count($c->payments);
            foreach ($c->payments as $p_idx => $p) {
                fputcsv($output, [
                    ($p_idx === 0) ? $c_idx : '',
                    ($p_idx === 0) ? ($c->client_sr_id ?: '#' . $c->client_id) : '',
                    ($p_idx === 0) ? $c->name : '',
                    ($p_idx === 0) ? $c->client_region : '',
                    ($p_idx === 0) ? number_format($c->freeze_numeric, 2, '.', '') : '',
                    ($p_idx === 0) ? number_format($c->total_paid, 2, '.', '') : '',
                    ($p_idx === 0) ? number_format($c->filtered_paid, 2, '.', '') : '',
                    ($p_idx === 0) ? number_format($c->balance_amount, 2, '.', '') : '',
                    ($p_idx === 0) ? number_format($c->payment_percentage, 2, '.', '') . '%' : '',
                    ($p_idx === 0) ? $p_count : '',
                    !empty($p->payment_date) ? date('d-m-Y', strtotime($p->payment_date)) : '-',
                    number_format($p->paid_amount, 2, '.', ''),
                    $p->payment_mode,
                    $p->transaction_detail,
                    $p->status,
                    $p->recorded_by_name,
                ]);
            }
            $c_idx++;
        }

        if (!empty($clients)) {
            fputcsv($output, []);
            fputcsv($output, [
                'GRAND TOTAL',
                '',
                $kpi['total_clients'] . ' Clients',
                '',
                number_format($kpi['total_boq'], 2, '.', ''),
                '',
                number_format($kpi['total_received'], 2, '.', ''),
                '',
                '',
                $kpi['total_payments'],
                '',
                number_format($kpi['total_received'], 2, '.', ''),
                '',
                '',
                '',
                '',
            ]);
        }

        fclose($output);
        exit;
    }

    /**
     * Export filtered Payment Section records (grouped client-wise & payment-date-wise) to PDF.
     */
    public function export_payment_section_pdf()
    {
        if (!$this->_can_access_payment_section()) {
            set_message('error', 'You do not have permission to export Payment Section.');
            redirect('admin/client/manage_client');
            return;
        }

        $result  = $this->_get_payment_section_data();
        $clients = $result['clients'];
        $kpi     = $result['kpi'];

        $prev_error_level = error_reporting(0);
        $prev_display_errors = ini_get('display_errors');
        ini_set('display_errors', '0');

        $html = '<!DOCTYPE html>
<html>
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
<title>Payment Section Report</title>
<style>
    @page { margin: 14px 18px; }
    body { font-family: "DejaVu Sans", sans-serif; font-size: 8px; color: #1e293b; margin: 0; padding: 0; }
    .header { border-bottom: 2px solid #0f172a; padding-bottom: 6px; margin-bottom: 8px; }
    .header-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
    .title { font-size: 14px; font-weight: bold; color: #0f172a; }
    .subtitle { font-size: 8px; color: #64748b; margin-top: 2px; }
    .filter-bar { background: #f8fafc; border-left: 3px solid #2563eb; padding: 5px 8px; margin-bottom: 8px; font-size: 8px; }
    .client-card { border: 1px solid #cbd5e1; margin-bottom: 7px; page-break-inside: avoid; }
    .client-head { background: #eff6ff; color: #1e3a8a; font-weight: bold; padding: 5px 6px; border-bottom: 1px solid #bfdbfe; font-size: 8px; }
    table.txn-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
    table.txn-table th { background: #f1f5f9; color: #334155; padding: 3px 5px; font-size: 7.5px; text-transform: uppercase; border-bottom: 1px solid #cbd5e1; text-align: left; }
    table.txn-table td { padding: 3px 5px; border-top: 1px solid #e2e8f0; font-size: 8px; vertical-align: middle; word-wrap: break-word; }
    .grand-total-box { background: #dcfce7; color: #14532d; font-weight: bold; font-size: 8.5px; border: 1.5px solid #16a34a; padding: 6px 8px; margin-top: 8px; }
    .text-right { text-align: right; }
    .text-center { text-align: center; }
    .badge-paid { background: #dcfce7; color: #166534; padding: 1px 4px; border-radius: 3px; font-size: 7px; font-weight: bold; }
    .badge-multi { background: #fef3c7; color: #92400e; padding: 1px 4px; border-radius: 3px; font-size: 7px; font-weight: bold; }
</style>
</head>
<body>
<div class="header">
    <table class="header-table">
        <tr>
            <td>
                <div class="title">HC INTERIOR - PAYMENT SECTION REPORT</div>
                <div class="subtitle">Generated on: ' . date('d-m-Y h:i A') . '</div>
            </td>
            <td style="text-align: right;">
                <div style="font-size: 10px; font-weight: bold; color: #15803d;">TOTAL RECEIVED: &#8377; ' . number_format($kpi['total_received'], 2) . '</div>
                <div style="font-size: 8px; color: #475569;">Clients: ' . $kpi['total_clients'] . ' | Payments: ' . $kpi['total_payments'] . ' | Multi-Payment Clients: ' . $kpi['multi_payment_clients'] . '</div>
            </td>
        </tr>
    </table>
</div>

<div class="filter-bar">
    <strong>Filter:</strong> ' . htmlspecialchars($result['filter_desc']) . '
</div>';

        $c_idx = 1;
        foreach ($clients as $c) {
            $client_code = !empty($c->client_sr_id) ? $c->client_sr_id : ('#' . $c->client_id);
            $cnt = count($c->payments);
            $multi_tag = ($cnt > 1) ? ' <span class="badge-multi">' . $cnt . ' Payments</span>' : ' <span class="badge-paid">1 Payment</span>';
            $bal_label = ($c->freeze_numeric > 0 && $c->balance_amount <= 1.0)
                ? '<span class="badge-paid">100% Paid</span>'
                : 'Bal: &#8377; ' . number_format($c->balance_amount, 2);

            $html .= '<div class="client-card">
                <div class="client-head">' .
                $c_idx++ . '. ' . htmlspecialchars($client_code . ' - ' . $c->name) .
                (!empty($c->client_region) && $c->client_region !== '-' ? ' (' . htmlspecialchars($c->client_region) . ')' : '') .
                $multi_tag .
                ' &nbsp;&bull;&nbsp; Freeze BOQ: &#8377; ' . number_format($c->freeze_numeric, 2) .
                ' &nbsp;&bull;&nbsp; Client Total Paid: &#8377; ' . number_format($c->total_paid, 2) . ' (' . number_format($c->payment_percentage, 2) . '%)' .
                (!empty($result['has_txn_filter']) && abs((float) $c->filtered_paid - (float) $c->total_paid) > 0.01 ? ' &nbsp;&bull;&nbsp; Filtered: &#8377; ' . number_format($c->filtered_paid, 2) : '') .
                ' &nbsp;&bull;&nbsp; ' . $bal_label .
                '</div>
                <table class="txn-table">
                    <thead>
                        <tr>
                            <th style="width: 28px;" class="text-center">#</th>
                            <th style="width: 82px;">Payment Date</th>
                            <th style="width: 92px;" class="text-right">Paid Amount</th>
                            <th style="width: 88px;">Payment Mode</th>
                            <th>Transaction / Reference Detail</th>
                            <th style="width: 56px;" class="text-center">Status</th>
                            <th style="width: 100px;">Recorded By</th>
                        </tr>
                    </thead>
                    <tbody>';

            foreach ($c->payments as $p_idx => $p) {
                $p_date = !empty($p->payment_date) ? date('d M Y', strtotime($p->payment_date)) : '-';
                $html .= '<tr>
                    <td class="text-center">' . ($p_idx + 1) . '</td>
                    <td><strong>' . htmlspecialchars($p_date) . '</strong></td>
                    <td class="text-right" style="color:#15803d; font-weight:bold;">&#8377; ' . number_format($p->paid_amount, 2) . '</td>
                    <td>' . htmlspecialchars($p->payment_mode) . '</td>
                    <td>' . htmlspecialchars($p->transaction_detail) . '</td>
                    <td class="text-center"><span class="badge-paid">' . htmlspecialchars($p->status) . '</span></td>
                    <td>' . htmlspecialchars($p->recorded_by_name) . '</td>
                </tr>';
            }

            $html .= '</tbody></table></div>';
        }

        if (empty($clients)) {
            $html .= '<div style="text-align:center; padding:18px; color:#64748b; border:1px dashed #cbd5e1;">No received payment records found for current filter criteria.</div>';
        } else {
            $html .= '<div class="grand-total-box">
                GRAND TOTAL: ' . $kpi['total_clients'] . ' Clients &nbsp;|&nbsp; ' .
                $kpi['total_payments'] . ' Payments &nbsp;|&nbsp; ' .
                'Total Received: &#8377; ' . number_format($kpi['total_received'], 2) . ' &nbsp;|&nbsp; ' .
                'Freeze BOQ Total: &#8377; ' . number_format($kpi['total_boq'], 2) . '
            </div>';
        }

        $html .= '</body></html>';

        try {
            @ini_set('memory_limit', '512M');
            @set_time_limit(300);
            require_once APPPATH . 'helpers/dompdf/autoload.inc.php';
            $options = new Dompdf\Options();
            $options->set('defaultFont', 'dejavusans');
            $options->setIsRemoteEnabled(true);
            $options->setIsHtml5ParserEnabled(true);

            $dompdf = new Dompdf\Dompdf($options);
            $dompdf->loadHtml($html);
            $dompdf->setPaper('a4', 'landscape');
            $dompdf->render();

            $filename = 'Payment_Section_' . date('Y-m-d_His') . '.pdf';
            $dompdf->stream($filename, ['Attachment' => 1]);
        } catch (\Throwable $e) {
            error_reporting($prev_error_level);
            ini_set('display_errors', $prev_display_errors);
            show_error('PDF Generation Failed: ' . $e->getMessage());
        }

        error_reporting($prev_error_level);
        ini_set('display_errors', $prev_display_errors);
        exit;
    }

    // =========================================================================
    // ADMIN-ONLY BOQ COMPARISON (Closed vs Current BOQ Amount & Ratio)
    // =========================================================================

    /**
     * Redirect legacy Client List BOQ Comparison routes cleanly into Reports section.
     */
    private function _redirect_to_report_boq($method = 'boq_comparison')
    {
        $qs = !empty($_SERVER['QUERY_STRING']) ? ('?' . $_SERVER['QUERY_STRING']) : '';
        redirect('admin/report/' . $method . $qs);
    }

    public function boq_comparison()
    {
        $this->_redirect_to_report_boq('boq_comparison');
    }

    public function export_boq_comparison_excel()
    {
        $this->_redirect_to_report_boq('export_boq_comparison_excel');
    }

    public function export_boq_comparison_pdf()
    {
        $this->_redirect_to_report_boq('export_boq_comparison_pdf');
    }

    public function go_ahead()
    {
        // Security check
        if (!$this->input->post('client_id')) {
            set_message('error', 'Invalid Client');
            redirect('admin/client/manage_client');
        }

        $client_id = $this->input->post('client_id', true);

        // Prepare update data
        $data = array(
            'go_ahead' => 'Done',
            'go_ahead_by' => $this->session->userdata('user_id'),
            'go_ahead_date' => date('Y-m-d H:i:s')
        );

        // Remove empty values
        foreach ($data as $key => $value) {
            if ($value === '' || $value === null) {
                unset($data[$key]);
            }
        }

        // Update query
        $this->db->where('client_id', $client_id);
        $update = $this->db->update('tbl_client', $data);

        if ($update) {

            // ========================================
            // 🔥 ASSIGN TEAM BASED ON DESIGNATION
            // ========================================




            $designation_role_permission_map = [

                111 => [
                    'role' => 'QC Factory',
                    'permissions' => [
                        'boq_without_price',
                        'boq',
                        'bom',
                        'dispatch',
                        'purchase_request',
                        'on_site_purchase_request',
                        'project_timeline',
                        'timelines',
                    ]
                ],

                112 => [
                    'role' => 'Factory Production Team',
                    'permissions' => [
                        'boq_without_price',
                        'boq',
                        'bom',
                        'dispatch',
                        'purchase_request',
                        'on_site_purchase_request',
                        'project_timeline',
                        'timelines',
                    ]
                ],


                113 => [
                    'role' => 'Factory Planning Team',
                    'permissions' => [
                        'boq_without_price',
                        'boq',
                        'bom',
                        'dispatch',
                        'purchase_request',
                        'on_site_purchase_request',
                        'project_timeline',
                        'timelines',
                    ]
                ],

                114 => [
                    'role' => 'Factory Purchase Team',
                    'permissions' => [
                        'boq_without_price',
                        'boq',
                        'bom',
                        'dispatch',
                        'purchase_request',
                        'on_site_purchase_request',
                        'project_timeline',
                        'timelines',

                    ]
                ],

                116 => [
                    'role' => 'Factory Store',
                    'permissions' => [
                        'boq_without_price',
                        'boq',
                        'bom',
                        'dispatch',
                        'purchase_request',
                        'on_site_purchase_request',
                        'project_timeline',
                        'timelines',
                    ]
                ],


            ];

            foreach ($designation_role_permission_map as $designation_id => $config) {

                $role_name = $config['role'];
                $permission_list = $config['permissions'];

                // 1️⃣ Get all users of that designation
                $users = $this->db
                    ->select('user_id')
                    ->where('designations_id', $designation_id)
                    ->get('tbl_account_details')
                    ->result();

                foreach ($users as $user) {

                    $user_id = $user->user_id;

                    // 2️⃣ Insert team
                    $this->db->insert('tbl_client_assign_team', [
                        'client_id'      => $client_id,
                        'user_id'        => $user_id,
                        'member_profile' => $role_name,
                        'created_date'   => date('Y-m-d H:i:s'),
                        'updated_date'   => date('Y-m-d H:i:s'),
                        'added_by'       => $this->session->userdata('user_id')
                    ]);

                    // 3️⃣ Insert permissions
                    foreach ($permission_list as $perm) {

                        $this->db->insert('operation_permissions', [
                            'client_id'     => $client_id,
                            'user_id'       => $user_id,
                            'permission_key' => $perm,
                            'created_at'    => date('Y-m-d H:i:s')
                        ]);
                    }
                }
            }


            set_message('success', 'Go Ahead successfully');
        } else {
            set_message('error', 'Something went wrong, please try again');
        }

        redirect('admin/client/manage_client');
    }



    public function save_validation_files()
    {
        $client_id = $this->input->post('client_id');

        if (empty($client_id)) {
            redirect($_SERVER['HTTP_REFERER']);
        }

        // 🔥 OLD DATA FETCH
        $existing = $this->db
            ->where('client_id', $client_id)
            ->order_by('id', 'desc')
            ->get('tbl_client_validation_files')
            ->row();

        $data = [
            'client_id'   => $client_id,
            'uploaded_by' => $this->session->userdata('user_id'),
            'updated_date' => date('Y-m-d H:i:s')
        ];

        $target_path = getcwd() . "/uploads/";

        // =========================
        // Validation Checklist
        // =========================
        if (!empty($_FILES['validation_checklist']['name'])) {

            $ext = pathinfo($_FILES['validation_checklist']['name'], PATHINFO_EXTENSION);
            $new_name = time() . '_checklist.' . $ext;

            move_uploaded_file($_FILES['validation_checklist']['tmp_name'], $target_path . $new_name);

            $data['validation_checklist'] = 'uploads/' . $new_name;
        } else {
            // 🔥 OLD VALUE PRESERVE
            $data['validation_checklist'] = $existing->validation_checklist ?? null;
        }

        // =========================
        // Manual Correction
        // =========================
        if (!empty($_FILES['manual_correction_file']['name'])) {

            $ext = pathinfo($_FILES['manual_correction_file']['name'], PATHINFO_EXTENSION);
            $new_name = time() . '_manual.' . $ext;

            move_uploaded_file($_FILES['manual_correction_file']['tmp_name'], $target_path . $new_name);

            $data['manual_correction_file'] = 'uploads/' . $new_name;
        } else {
            // 🔥 OLD VALUE PRESERVE
            $data['manual_correction_file'] = $existing->manual_correction_file ?? null;
        }

        // =========================
        // Masking Photo
        // =========================
        if (!empty($_FILES['masking_photo']['name'])) {

            $ext = pathinfo($_FILES['masking_photo']['name'], PATHINFO_EXTENSION);
            $new_name = time() . '_masking.' . $ext;

            move_uploaded_file($_FILES['masking_photo']['tmp_name'], $target_path . $new_name);

            $data['masking_photo'] = 'uploads/' . $new_name;
        } else {
            // 🔥 OLD VALUE PRESERVE
            $data['masking_photo'] = $existing->masking_photo ?? null;
        }

        // =========================
        // INSERT OR UPDATE
        // =========================
        if (!empty($existing)) {

            $this->db->where('id', $existing->id);
            $this->db->update('tbl_client_validation_files', $data);
        } else {

            $data['created_date'] = date('Y-m-d H:i:s');
            $this->db->insert('tbl_client_validation_files', $data);
        }




        $team_members = get_client_team_members($client_id);
        $allowed_roles = ['Project Coordinator', 'SPM', 'Project Manager', 'Supervisor'];

        foreach ($team_members as $member) {

            $role = $member->member_profile;
            $user_id = $member->user_id;


            if (!in_array($role, $allowed_roles)) {
                continue;
            }


            if ($user_id == $this->session->userdata('user_id')) {
                continue;
            }


            $client = $this->db
                ->where('client_id', $client_id)
                ->get('tbl_client')
                ->row();

            $clientName = $client->name ?? 'N/A';
            $userName = $_SESSION['user_name'] ?? 'User';
            $subject =  $clientName . ' validation checklist has been updated';
            $message =  $clientName . ' validation checklist has been updated';



            add_notification([
                'to_user_id'   => $user_id,
                'from_user_id' => $this->session->userdata('user_id'),
                'description' =>  $message,
                'link' => 'admin/client/details/' . $client_id . '/validation',
                'value' => $message,
            ]);

            show_notification([$user_id]);
        }



        set_message('success', 'Files updated successfully');
        redirect('admin/client/details/' . $client_id . '/validation');
    }





    public function hand_over_request_update()
    {
        // Security check
        if (!$this->input->post('client_id')) {
            set_message('error', 'Invalid Client');
            redirect('admin/client/manage_client');
        }

        $client_id = $this->input->post('client_id', true);
        $sales_manager_id = $this->input->post('sales_manager_id', true);

        $data = array(
            'sales_manage_name'        => $this->input->post('sales_manage_name', true),
            'sales_manager_id'        => $this->input->post('sales_manager_id', true),
            'hand_over_request_date'   => $this->input->post('hand_over_request_date', true),
            'hand_over_request_status' => 'Pending',
            'requested_by'             => $this->session->userdata('user_id'),
            'updated_at'               => date('Y-m-d H:i:s')
        );

        // Remove empty values
        foreach ($data as $key => $value) {
            if ($value === '' || $value === null) {
                unset($data[$key]);
            }
        }

        // Update query
        $this->db->where('client_id', $client_id);
        $update = $this->db->update('tbl_client', $data);
        print_r($_SESSION['user_name']);
        $client = $this->db
            ->where('client_id', $client_id)
            ->get('tbl_client')
            ->row();

        // exit();
        if ($update) {
            set_message('success', 'Hand Over Request submitted successfully');

            $subject = 'Hand Over Request for ' . ($client->name ?? 'N/A');
            $message = $_SESSION['user_name'] .
                ' has requested for handover  on ' . ($client->hand_over_request_date ?? 'N/A') . ' for client ' .
                ($client->name ?? 'N/A');

            $this->sendMailCommon([
                'user_id' => $sales_manager_id,
                'subject' => $subject,
                'message' => $message
            ]);

            //  $this->sendMailCommon([
            // 'user_id' => 122,
            // 'subject' => $subject,
            // 'message' => $message
            // ]);

            //  $this->sendMailCommon([
            // 'user_id' => 86,
            // 'subject' => $subject,
            // 'message' => $message
            // ]);


            add_notification(array(
                'to_user_id' => $sales_manager_id,
                'from_user_id' => $this->session->userdata('user_id'),
                'description' =>  $message,
                'link' => 'admin/client/manage_client',
                'value' => $message,
            ));

            show_notification([$sales_manager_id]);

            $user_ids = [86, 122];

            foreach ($user_ids as $user_id) {

                // khud ko skip (optional)
                if ($user_id == $this->session->userdata('user_id')) {
                    continue;
                }

                add_notification([
                    'to_user_id'   => $user_id,
                    'from_user_id' => $this->session->userdata('user_id'),
                    'description' =>  $message,
                    'link' => 'admin/client/manage_client',
                    'value' => $message,
                ]);
            }

            // ek hi baar call karo
            show_notification($user_ids);
        } else {
            set_message('error', 'Something went wrong, please try again');
        }

        redirect('admin/client/manage_client');
    }

    public function hand_over_request_approve()
    {
        $client_id = $this->input->post('client_id', true);

        if (empty($client_id)) {
            set_message('error', 'Invalid Request');
            redirect('admin/client/manage_client');
        }

        if ($this->input->post('hand_over_request_status') == 'Reject') {
            if (empty($this->input->post('hand_over_remark'))) {
                set_message('error', 'Remark is required when rejecting');
                redirect('admin/client/manage_client');
            }
        }

        // 1️⃣ Update client handover status
        $updateData = array(
            'hand_over_request_status' => $this->input->post('hand_over_request_status', true),
            'hand_over_remark'         =>  $this->input->post('hand_over_remark', true),
            'approved_by'              => $this->session->userdata('user_id'),
            'approved_at'              => date('Y-m-d H:i:s')
        );


        $this->db->where('client_id', $client_id);
        $update = $this->db->update('tbl_client', $updateData);



        if ($update) {

            $client = $this->db
                ->where('client_id', $client_id)
                ->get('tbl_client')
                ->row();

            $user_detail = $this->db
                ->where('user_id', $client->requested_by)
                ->get('tbl_account_details')
                ->row();

            $status = $this->input->post('hand_over_request_status');
            $clientName = $client->name ?? 'N/A';
            $userName = $_SESSION['user_name'] ?? 'User';

            if ($status === 'Reject') {

                $subject = $clientName . ' handover request has been rejected';

                $message = $userName .
                    ' Your handover request has been rejected for client ' .
                    $clientName . '<br>Remark: ' .
                    ($client->hand_over_remark ?? 'N/A');
            } else {

                $subject = $clientName . ' handover request has been accepted';

                $message = $userName . ' Your handover request has been accepted for client ' .
                    $clientName;
            }

            add_notification(array(
                'to_user_id' => $client->requested_by,
                'from_user_id' => $this->session->userdata('user_id'),
                'description' =>  $message,
                'link' => 'admin/client/manage_client',
                'value' => $message,
            ));

            show_notification([$client->requested_by]);


            add_notification(array(
                'to_user_id' => $user_detail->team_leader_id,
                'from_user_id' => $this->session->userdata('user_id'),
                'description' =>  $subject,
                'link' => 'admin/client/manage_client',
                'value' => $message,
            ));

            show_notification([$client->requested_by]);
        }

        if (!$update) {
            set_message('error', 'Approval Failed');
            redirect('admin/client/manage_client');
        }

        // 2️⃣ Fetch client details
        $client_details = get_row('tbl_client', array('client_id' => $client_id));
        if (empty($client_details)) {
            set_message('error', 'Client not found');
            redirect('admin/client/manage_client');
        }

        // 3️⃣ Amount logic (convert to number)
        $amount = (float) $client_details->freeze_boq_amount;
        $today  = date('Y-m-d');

        // Default values
        $designer_site_visit_date = date('Y-m-d', strtotime('+2 days'));
        $site_work_start_date     = null;

        if ($amount > 2500000) { // > 25 Lakhs
            $site_work_start_date = date('Y-m-d', strtotime('+25 days'));
        } elseif ($amount >= 1000000 && $amount <= 2000000) { // 10–20 Lakhs
            $site_work_start_date = date('Y-m-d', strtotime('+20 days'));
        } elseif ($amount > 1000000) { // > 10 Lakhs
            $site_work_start_date = date('Y-m-d', strtotime('+15 days'));
        }

        // 4️⃣ Timeline insert data
        $timelineData = array(
            'lead_id'                    => $client_details->leads_id,
            'client_id'                  => $client_details->client_id,
            'praposal_id'                => $client_details->client_id,
            'site_name'                  => $client_details->address,
            'project_manager_name'       => '',
            'desginer_name'              => '',
            'client_name'                => $client_details->name,
            'project_value'              => $client_details->freeze_boq_amount,
            'customer_id'                => $client_details->client_id,
            'desginer_site_visit_date'   => $designer_site_visit_date,
            'site_work_start_date'       => $site_work_start_date,
            'created_date'               => $today,
            'updated_date'               => $today
        );


        // 5️⃣ Insert into timelines table
        $this->db->insert('timelines', $timelineData);
        $timeline_id = $this->db->insert_id();

        $site_start_date     = null;
        $layout_finalization     = null;

        if ($amount > 2500000) { // > 25 Lakhs
            $site_start_date = '25';
            $other = '15,20';
        } elseif ($amount >= 1000000 && $amount <= 2000000) { // 10–20 Lakhs
            $site_start_date = '20';
            $other = '10,15';
        } elseif ($amount > 1000000) { // > 10 Lakhs
            $site_start_date = '15';
            $other = '7,10';
        }


        $timelines_civil_work_data = array(
            'timelines_id'              => $timeline_id,
            'site_start_date'           => $site_start_date,
            'layout_finalization'       => $other,
            'dismantling_drawings'      => $other,
            'brick_work_drawing'        => $other,
            'washroom_plumbing_electrical_drawings'                 => $other,
            'false_ceiling_drawings_lights_and_looping'             => $other,
            'washroom_and_full_house_tiles_finalization'            => $other,
            'created_date'              => $today,
            'updated_date'               => $today
        );
        $this->db->insert('timelines_civil_work', $timelines_civil_work_data);


        if ($amount > 2500000) { // > 25 Lakhs
            $design_presentation = '4,5';
            $design_finalization = '11,14';
            $wall_designs_modular_2d_working_drawings = '14,23';
            $material_selection_handle_and_paint = '23,25';
            $three_d_design_file_to_be_submitted = '15';
        } elseif ($amount >= 1000000 && $amount <= 2000000) { // 10–20 Lakhs
            $design_presentation = '4,5';
            $design_finalization = '11,13';
            $wall_designs_modular_2d_working_drawings = '13,19';
            $material_selection_handle_and_paint = '20,22';
            $three_d_design_file_to_be_submitted = '15';
        } elseif ($amount > 1000000) { // > 10 Lakhs
            $design_presentation = '4';
            $design_finalization = '11,12';
            $wall_designs_modular_2d_working_drawings = '12,16';
            $material_selection_handle_and_paint = '17,18';
            $three_d_design_file_to_be_submitted = '15';
        }

        $timelines_modular_work_data = array(
            'timelines_id'              => $timeline_id,
            'design_presentation'           => $design_presentation,
            'design_finalization'       => $design_finalization,
            'wall_designs_modular_2d_working_drawings'      => $wall_designs_modular_2d_working_drawings,
            'material_selection_handle_and_paint'        => $material_selection_handle_and_paint,
            'three_d_design_file_to_be_submitted'                 =>  $three_d_design_file_to_be_submitted,
            'wall_electrical_drawings'             => 'Before Validation',
            'created_date'              => $today,
            'updated_date'               => $today
        );
        $this->db->insert('timelines_modular_work', $timelines_modular_work_data);


        if ($amount > 2500000) { // > 25 Lakhs
            $correction_drawings = '5';
            $production_drawings_for_approval = '9';
            $dispatch_date = '';
            $hand_over_date = '45,75';
        } elseif ($amount >= 1000000 && $amount <= 2000000) { // 10–20 Lakhs
            $correction_drawings = '4';
            $production_drawings_for_approval = '8';
            $dispatch_date = '';
            $hand_over_date = '45,75';
        } elseif ($amount > 1000000) { // > 10 Lakhs
            $correction_drawings = '3';
            $production_drawings_for_approval = '7';
            $dispatch_date = '';
            $hand_over_date = '45,75';
        }

        $timelines_production_and_dispatch_data = array(
            'timelines_id'              => $timeline_id,
            'correction_drawings'           => $correction_drawings,
            'production_drawings_for_approval' => $production_drawings_for_approval,
            'dispatch_date'      => $dispatch_date,
            'hand_over_date'        => $hand_over_date,
            'created_date'              => $today,
            'updated_date'               => $today
        );
        $this->db->insert('timelines_production_and_dispatch', $timelines_production_and_dispatch_data);


        if ($amount > 2500000) { // > 25 Lakhs
            $site_validation = '60';
            $mom_checklist = '';
            $wall_electrical_drawings = '2';
        } elseif ($amount >= 1000000 && $amount <= 2000000) { // 10–20 Lakhs
            $site_validation = '45';
            $mom_checklist = '';
            $wall_electrical_drawings = '2';
        } elseif ($amount > 1000000) { // > 10 Lakhs
            $site_validation = '30';
            $mom_checklist = '';
            $wall_electrical_drawings = '2';
        }

        $timelines_site_validation_data = array(
            'timelines_id'              => $timeline_id,
            'site_validation'           => $site_validation,
            'mom_checklist' => $mom_checklist,
            'wall_electrical_drawings'      => $wall_electrical_drawings,
            'created_date'              => $today,
            'updated_date'               => $today
        );
        $this->db->insert('timelines_site_validation', $timelines_site_validation_data);


        // ========================================
        // 🔥 FORCE ASSIGN TEAM & PERMISSIONS
        // ========================================

        // $default_users = [
        //     86  => 'Project Coordinator',
        //     119 => 'Project Manager',
        //    // 119 => 'Designer',

        // ];

        // $permission_list = [
        //     'designing_timeline',
        //     'execution_timeline',
        //     'kt',
        //     'drawing',
        //     '3d',
        //     'assigned_team'
        // ];

        // foreach ($default_users as $user_id => $role_name) {

        //     // 1️⃣ Direct Insert into Team (NO CHECK)
        //     $this->db->insert('tbl_client_assign_team', [
        //         'client_id'      => $client_id,
        //         'user_id'        => $user_id,
        //         'member_profile' => $role_name,
        //         'created_date'   => date('Y-m-d H:i:s'),
        //         'updated_date'   => date('Y-m-d H:i:s'),
        //         'added_by'       => $this->session->userdata('user_id')
        //     ]);



        //     // 2️⃣ Direct Insert Permissions (NO DELETE)
        //     foreach ($permission_list as $perm) {

        //         $this->db->insert('operation_permissions', [
        //             'client_id'     => $client_id,
        //             'user_id'       => $user_id,
        //             'permission_key'=> $perm,
        //             'created_at'    => date('Y-m-d H:i:s')
        //         ]);
        //     }
        // }

        set_message('success', 'Hand Over Request Approved & Timeline Created Successfully');
        redirect('admin/client/manage_client');
    }


    public function update_timeline()
    {
        $tasks = $this->input->post('tasks');
        $client_id = $this->input->post('client_id');

        if (!empty($tasks)) {

            foreach ($tasks as $task) {

                $start = !empty($task['start_date']) ? $task['start_date'] : NULL;
                $end   = !empty($task['end_date'])   ? $task['end_date']   : NULL;

                $duration = NULL;

                if (!empty($start) && !empty($end)) {
                    $start_date = new DateTime($start);
                    $end_date   = new DateTime($end);
                    $diff       = $start_date->diff($end_date);
                    $duration   = $diff->days;
                }

                $this->db->where('id', $task['id']);
                $this->db->update('tbl_client_timeline', [
                    'start_date' => $start,
                    'end_date'   => $end,
                    'duration'   => $duration
                ]);
            }


            $team_members = get_client_team_members($client_id);
            $allowed_roles = ['Designer', 'Project Coordinator', 'SPM', 'Operation Manager'];

            foreach ($team_members as $member) {

                $role = $member->member_profile;
                $user_id = $member->user_id;


                if (!in_array($role, $allowed_roles)) {
                    continue;
                }


                if ($user_id == $this->session->userdata('user_id')) {
                    continue;
                }


                $client = $this->db
                    ->where('client_id', $client_id)
                    ->get('tbl_client')
                    ->row();

                $clientName = $client->name ?? 'N/A';
                $userName = $_SESSION['user_name'] ?? 'User';
                $subject = 'Execution timeline for ' . $clientName . 'is updated';

                $message =  'Execution timeline for ' . $clientName . 'is updated';



                add_notification([
                    'to_user_id'   => $user_id,
                    'from_user_id' => $this->session->userdata('user_id'),
                    'description' =>  $message,
                    'link' => 'admin/client/details/' . $client_id . '/project_timeline',
                    'value' => $message,
                ]);

                show_notification([$user_id]);
            }
        }



        set_message('success', 'Timeline Updated Successfully');
        redirect($_SERVER['HTTP_REFERER']);
    }



    public function assign_default_user_permissions($client_id, $user_id, $profile, $permissions = [])
    {
        // 1️⃣ Check if already assigned in team
        $exists = $this->db->where([
            'client_id' => $client_id,
            'user_id'   => $user_id,
            'member_profile' => $profile
        ])->get('tbl_client_assign_team')->row();

        if (empty($exists)) {

            $this->db->insert('tbl_client_assign_team', [
                'client_id'     => $client_id,
                'user_id'       => $user_id,
                'member_profile' => $profile,
                'created_date'  => date('Y-m-d H:i:s'),
                'updated_date'  => date('Y-m-d H:i:s'),
                'added_by'      => $this->session->userdata('user_id')
            ]);
        }

        // 2️⃣ Delete old permissions (optional safe reset)
        $this->db->where([
            'client_id' => $client_id,
            'user_id'   => $user_id
        ])->delete('operation_permissions');

        // 3️⃣ Insert default permissions
        if (!empty($permissions)) {
            foreach ($permissions as $perm) {

                $this->db->insert('operation_permissions', [
                    'client_id'     => $client_id,
                    'user_id'       => $user_id,
                    'profile'       => $profile,
                    'permission_key' => $perm,
                    'created_at'    => date('Y-m-d H:i:s')
                ]);
            }
        }

        return true;
    }



    public function change_client_status($id = null)
    {
        $edited = can_action('4', 'edited');
        if (empty($edited)) {
            $type = "error";
            $message = "No Record Found";
            echo json_encode(array("status" => $type, "message" => $message));
            exit();
        }
        $data['active'] = $this->input->post('active', true);
        $this->client_model->_table_name = 'tbl_client';
        $this->client_model->_primary_key = "client_id";
        $this->client_model->save($data, $id);
        // save into activities
        $activities = array(
            'user' => $this->session->userdata('user_id'),
            'module' => 'client',
            'module_field_id' => $id,
            'activity' => 'activity_change_status',
            'icon' => 'fa-ticket',
            'value1' => $data['active'],
        );
        // Update into tbl_project
        $this->client_model->_table_name = "tbl_activities"; //table name
        $this->client_model->_primary_key = "activities_id";
        $this->client_model->save($activities);
        $type = "success";
        $message = lang('update_client_status');
        echo json_encode(array("status" => $type, "message" => $message));
        exit();
    }

    public function searchByGroup($id = NULL)
    {
        $data['active'] = 1;
        $data['title'] = lang('manage_client'); //Page title
        $data['page'] = lang('client');

        // get all country
        $this->client_model->_table_name = "tbl_countries"; //table name
        $this->client_model->_order_by = "id";
        $data['countries'] = $this->client_model->get();

        // get all currencies
        $this->client_model->_table_name = 'tbl_currencies';
        $this->client_model->_order_by = 'name';
        $data['currencies'] = $this->client_model->get();
        // get all language
        $data['languages'] = $this->db->where('active', 1)->order_by('name', 'ASC')->get('tbl_languages')->result();

        $data['all_client_info'] = $this->db->where('customer_group_id', $id)->get('tbl_client')->result();

        $data['subview'] = $this->load->view('admin/client/manage_client', $data, TRUE);
        $this->load->view('admin/_layout_main', $data); //page load
    }

    public function import()
    {
        $data['title'] = lang('import') . ' ' . lang('client');
        // get all country
        $this->client_model->_table_name = "tbl_countries"; //table name
        $this->client_model->_order_by = "id";
        $data['countries'] = $this->client_model->get();

        // get all currencies
        $this->client_model->_table_name = 'tbl_currencies';
        $this->client_model->_order_by = 'name';
        $data['currencies'] = $this->client_model->get();
        // get all language
        $data['languages'] = $this->db->where('active', 1)->order_by('name', 'ASC')->get('tbl_languages')->result();

        $data['assign_user'] = $this->client_model->allowed_user('4');
        if (!empty(staff())) {
            $data['showing_created'] = true;
        }

        $data['subview'] = $this->load->view('admin/client/import_client', $data, TRUE);
        $this->load->view('admin/_layout_main', $data); //page load
    }

    public function save_imported()
    {
        $created = can_action('4', 'created');
        if (!empty($created)) {
            //load the excel library
            $this->load->library('excel');
            ob_start();
            $file = $_FILES["upload_file"]["tmp_name"];
            if (!empty($file)) {
                $valid = false;
                $types = array('Excel2007', 'Excel5', 'CSV');
                foreach ($types as $type) {
                    $reader = PHPExcel_IOFactory::createReader($type);
                    if ($reader->canRead($file)) {
                        $valid = true;
                    }
                }
                if (!empty($valid)) {
                    try {
                        $objPHPExcel = PHPExcel_IOFactory::load($file);
                    } catch (Exception $e) {
                        die("Error loading file :" . $e->getMessage());
                    }
                    //All data from excel
                    $sheetData = $objPHPExcel->getActiveSheet()->toArray(null, true, true, true);
                    $permission = $this->input->post('permission', true);
                    if (!empty($permission)) {
                        if ($permission == 'everyone') {
                            $assigned = 'all';
                        } else {
                            $assigned_to = $this->client_model->array_from_post(array('assigned_to'));
                            if (!empty($assigned_to['assigned_to'])) {
                                foreach ($assigned_to['assigned_to'] as $assign_user) {
                                    $assigned[$assign_user] = $this->input->post('action_' . $assign_user, true);
                                }
                            }
                        }
                        if (!empty($assigned)) {
                            if ($assigned != 'all') {
                                $assigned = json_encode($assigned);
                            }
                        } else {
                            $assigned = 'all';
                        }
                    } else {
                        $assigned = 'all';
                    }
                    $data = $this->client_model->array_from_post(array('customer_group_id', 'vat', 'language', 'currency', 'country'));

                    for ($x = 2; $x <= count($sheetData); $x++) {

                        $data['name'] = trim($sheetData[$x]["A"]);
                        $data['email'] = trim($sheetData[$x]["B"]);
                        $data['short_note'] = trim($sheetData[$x]["C"]);
                        $data['phone'] = trim($sheetData[$x]["D"]);
                        $data['mobile'] = trim($sheetData[$x]["E"]);
                        $data['fax'] = trim($sheetData[$x]["F"]);
                        $data['city'] = trim($sheetData[$x]["G"]);
                        $data['zipcode'] = trim($sheetData[$x]["H"]);
                        $data['address'] = trim($sheetData[$x]["I"]);
                        $data['skype_id'] = trim($sheetData[$x]["J"]);
                        $data['twitter'] = trim($sheetData[$x]["K"]);
                        $data['facebook'] = trim($sheetData[$x]["L"]);
                        $data['linkedin'] = trim($sheetData[$x]["M"]);
                        $data['hosting_company'] = trim($sheetData[$x]["N"]);
                        $data['hostname'] = trim($sheetData[$x]["O"]);
                        $data['username'] = trim($sheetData[$x]["P"]);
                        $data['password'] = trim($sheetData[$x]["Q"]);
                        $data['port'] = trim($sheetData[$x]["R"]);
                        $data['permission'] = $assigned;
                        $my_data[] = $data;
                    }


                    if (!empty($my_data)) {
                        $this->db->insert_batch('tbl_client', $my_data);


                        $action = ('activity_import_client');
                        $activities = array(
                            'user' => $this->session->userdata('user_id'),
                            'module' => 'client',
                            'module_field_id' => '',
                            'activity' => $action,
                            'icon' => 'fa-user',
                            'value1' => 'import_client' . $_FILES["upload_file"]['name']
                        );
                        $this->client_model->_table_name = 'tbl_activities';
                        $this->client_model->_primary_key = "activities_id";
                        $this->client_model->save($activities);
                        $type = 'success';
                        $message = "Client Information Successfully imported ";
                    }
                } else {
                    $type = 'error';
                    $message = "Sorry your uploaded file type not allowed ! please upload XLS/CSV File ";
                }
            } else {
                $type = 'error';
                $message = "You did not Select File! please upload XLS/CSV File ";
            }
        } else {
            $type = 'error';
            $message = "You is no permission to access it ";
        }
        set_message($type, $message);
        redirect('admin/client/manage_client');
    }


    public function save_client($id = NULL)
    {


        $created = can_action('4', 'created');
        $edited = can_action('4', 'edited');
        if (!empty($created) || !empty($edited) && !empty($id)) {
            // $data = $this->client_model->array_from_post(array(
            //     'name', 'email', 'short_note', 'website', 'phone', 'mobile', 'fax', 'address', 'city', 'zipcode', 'currency', 'sms_notification',
            //     'skype_id', 'linkedin', 'facebook', 'twitter', 'language', 'country', 'vat', 'hosting_company', 'hostname', 'port', 'username', 'latitude', 'longitude', 'customer_group_id'
            // ));

            $data = $this->items_model->array_from_post([
                'name',
                'email',
                'mobile',
                'short_note',
                'address',
                'city',
                'state',
                'zipcode',
                'country',
                'client_sr_id',

                // Sales Person details
                'sales_person_name',
                'sales_person_phone',
                'sales_person_email',
                'sales_manage_name',

                // Handover section
                'hand_over_request_date',
                'freeze_boq_amount',
                'wd_boq_amount',
                'discount_modular',
                'discount_civil',
                'amount_received',
                'payment_mode',
                'payment_screenshot',
                'lead_city',
                'lead_region',
                'proposal_id',

                // KYC Fields
                'aadhaar_number',
                'pan_card_number'
            ]);

            $permission = $this->input->post('permission', true);
            // if (!empty($permission)) {
            // if ($permission == 'everyone') {
            //     $assigned = 'all';
            // } else {
            //     $assigned_to = $this->client_model->array_from_post(array('assigned_to'));
            //     if (!empty($assigned_to['assigned_to'])) {
            //         foreach ($assigned_to['assigned_to'] as $assign_user) {
            //             $assigned[$assign_user] = $this->input->post('action_' . $assign_user, true);
            //         }
            //     }
            // }
            // if (!empty($assigned)) {
            //     if ($assigned != 'all') {
            //         $assigned = json_encode($assigned);
            //     }
            // } else {
            //     $assigned = 'all';
            // }
            //       $assigned = 'all';
            //     $data['permission'] = $assigned;
            // } else {
            //     set_message('error', lang('assigned_to') . ' Field is required');
            //     if (empty($_SERVER['HTTP_REFERER'])) {
            //         redirect('admin/client/manage_client');
            //     } else {
            //         redirect($_SERVER['HTTP_REFERER']);
            //     }
            // }

            $assigned = 'all';
            $data['permission'] = $assigned;
            $password = $this->input->post('password', true);
            if (!empty($password)) {
                $data['password'] = encrypt($password);
            }

            // if (!empty($_FILES['profile_photo']['name'])) {
            //     $val = $this->client_model->uploadImage('profile_photo');
            //     $val == TRUE || redirect('admin/client/manage_client');
            //     $data['profile_photo'] = $val['path'];
            // }
            $this->load->helper('file_upload');

            $allowed_ext = ['jpg', 'jpeg', 'png', 'pdf'];

            /* Payment Screenshot */
            $payment = upload_single_file('payment_screenshot', $allowed_ext);
            if ($payment) {
                $data['payment_screenshot'] = json_encode($payment);
            }

            /* Aadhaar Front */
            $aadhaar_front = upload_single_file('aadhaar_card_front', $allowed_ext);
            if ($aadhaar_front) {
                $data['aadhaar_card_front'] = json_encode($aadhaar_front);
            }

            /* Aadhaar Back */
            $aadhaar_back = upload_single_file('aadhaar_card_back', $allowed_ext);
            if ($aadhaar_back) {
                $data['aadhaar_card_back'] = json_encode($aadhaar_back);
            }

            /* PAN Card */
            $pan_file = upload_single_file('pan_card_file', $allowed_ext);
            if ($pan_file) {
                $data['pan_card_file'] = json_encode($pan_file);
            }


            $this->client_model->_table_name = 'tbl_client';
            $this->client_model->_primary_key = "client_id";
            $return_id = $this->client_model->save($data, $id);
            if (!empty($id)) {
                $id = $id;
                $action = ('activity_added_new_company');
            } else {
                $id = $return_id;
                $action = ('activity_update_company');
            }
            save_custom_field(12, $id);

            $activities = array(
                'user' => $this->session->userdata('user_id'),
                'module' => 'client',
                'module_field_id' => $id,
                'activity' => $action,
                'icon' => 'fa-user',
                'value1' => $data['name']
            );
            $this->client_model->_table_name = 'tbl_activities';
            $this->client_model->_primary_key = "activities_id";
            $this->client_model->save($activities);
            // messages for user
            $type = "success";
            $message = lang('client_updated');
            set_message($type, $message);
        }
        $save_and_create_contact = $this->input->post('save_and_create_contact', true);
        if (!empty($save_and_create_contact)) {
            redirect('admin/client/details/' . $id . '/contacts');
        } else {
            redirect('admin/client/manage_client');
        }
    }

    public function see_password($type = null)
    {
        $data['title'] = lang('see_password');
        $data['ids'] = null;
        $data['password'] = null;
        if (!empty($type) && !is_numeric($type)) {
            $ex = explode('_', $type);
            if ($ex[0] == 'c') {
                $data['password'] = get_row('tbl_client', array('client_id' => $ex[1]), 'password');
            } elseif ($ex[0] == 'smtp') {
                $data['password'] = config_item('smtp_pass');
            } elseif ($ex[0] == 'emin') {
                $data['password'] = config_item('config_password');
            } elseif ($ex[0] == 'timap') {
                $data['password'] = get_row('tbl_departments', array('departments_id' => $ex[1]), 'password');
                $data['ids'] = $ex[1];
            } elseif ($ex[0] == 'paypalpassword') {
                $data['password'] = config_item('paypal_api_password');
            } else {
                $data['password'] = config_item($type);
            }
        }
        $data['subview'] = $this->load->view('admin/settings/see_password', $data, FALSE);
        $this->load->view('admin/_layout_modal', $data);
    }

    public function customer_group()
    {
        $data['title'] = lang('customer_group');
        $data['subview'] = $this->load->view('admin/client/customer_group', $data, FALSE);
        $this->load->view('admin/_layout_modal', $data);
    }

    public function update_customer_group($id = null)
    {
        if (!$this->input->is_ajax_request()) {
            redirect('admin/dashboard');
        }
        $this->client_model->_table_name = 'tbl_customer_group';
        $this->client_model->_primary_key = 'customer_group_id';

        $cate_data['customer_group'] = $this->input->post('customer_group', TRUE);
        $cate_data['description'] = $this->input->post('description', TRUE);
        $type = $this->input->post('type', TRUE);
        if (!empty($type)) {
            $cate_data['type'] = $type;
        } else {
            $cate_data['type'] = 'client';
        }
        // update root category
        $where = array('type' => $cate_data['type'], 'customer_group' => $cate_data['customer_group']);
        // duplicate value check in DB
        if (!empty($id)) { // if id exist in db update data
            $customer_group_id = array('customer_group_id !=' => $id);
        } else { // if id is not exist then set id as null
            $customer_group_id = null;
        }
        // check whether this input data already exist or not
        $check_category = $this->client_model->check_update('tbl_customer_group', $where, $customer_group_id);
        if (!empty($check_category)) { // if input data already exist show error alert
            // massage for user
            $type = 'error';
            $msg = "<strong style='color:#000'>" . $cate_data['customer_group'] . '</strong>  ' . lang('already_exist');
        } else { // save and update query
            $id = $this->client_model->save($cate_data, $id);
            $activity = array(
                'user' => $this->session->userdata('user_id'),
                'module' => 'settings',
                'module_field_id' => $id,
                'activity' => ('customer_group_added'),
                'value1' => $cate_data['customer_group']
            );
            $this->client_model->_table_name = 'tbl_activities';
            $this->client_model->_primary_key = 'activities_id';
            $this->client_model->save($activity);

            // messages for user
            $type = "success";
            $msg = lang('customer_group_added');
        }
        if (!empty($id)) {
            $result = array(
                'id' => $id,
                'group' => $cate_data['customer_group'],
                'status' => $type,
                'message' => $msg,
            );
        } else {
            $result = array(
                'status' => $type,
                'message' => $msg,
            );
        }
        echo json_encode($result);
        exit();
    }


    public function details($id, $action = null)
    {
        if (empty($action)) {
            $data['active'] = 'details';
        } else {
            $data['active'] = $action;
        }
        if ($data['active'] === 'dispatch') {
            $this->_ensure_dispatch_item_workflow_columns();
            $this->_ensure_dispatch_query_columns();
        } elseif ($data['active'] === 'bom3_dispatch') {
            $this->_ensure_bom3_tables();
        }
        $data['all_tabs'] = client_details_tabs($id);

        $data['dataTables'] = true;
        $data['connector'] = base_url('admin/client/elfinder_init/' . $id);
        $data['title'] = "View Client Details"; //Page title
        // get all client details


        $data['client_details'] = get_row('tbl_client', array('client_id' => $id));
        // print_r( $data['client_details']);
        // exit();
        $data['is_hold'] = (!empty($data['client_details']->client_hold) && $data['client_details']->client_hold == 1);

        $data['dropzone'] = true;
        $data['subview'] = $this->load->view('admin/client/client_details', $data, TRUE);
        $this->load->view('admin/_layout_main', $data); //page load
    }


    public function contactList($id)
    {
        if ($this->input->is_ajax_request()) {
            $this->load->model('datatables');
            $this->datatables->table = 'tbl_account_details';
            $this->datatables->column_order = array('fullname', 'email', 'phone', 'mobile', 'address', 'city', 'zipcode');
            $this->datatables->column_search = array('fullname', 'email', 'phone', 'mobile', 'address', 'city', 'zipcode');
            $this->datatables->order = array('user_id' => 'desc');
            // get all invoice
            $fetch_data = $this->client_model->get_client_contacts($id);

            $client_details = get_row('tbl_client', array('client_id' => $id));

            $data = array();
            foreach ($fetch_data as $_key => $contact) {
                $action = null;
                $sub_array = array();
                $name = null;
                $name .= '<a class="text-info" href="' . base_url() . 'admin/user/user_details/' . $contact->user_id . '">' . $contact->fullname . '</a>';
                $sub_array[] = $name;

                $sub_array[] = $contact->email;
                $sub_array[] = '<a href="tel:' . $contact->phone . '">' . $contact->phone . '</a>';
                $sub_array[] = '<a href="tel:' . $contact->mobile . '">' . $contact->mobile . '</a>';
                $sub_array[] = '<a href="skype:' . $contact->skype . '?call">' . $contact->skype . '</a>';

                if (!empty($contact->online_time)) {
                    $login_time = time_ago($contact->online_time);
                } else {
                    $login_time = lang('never');
                }
                $sub_array[] = $login_time;

                $action .= '<a href="' . base_url() . 'admin/client/make_primary/' . $contact->user_id . '/' . $id . '" data-toggle="tooltip" class="btn ' . (($client_details->primary_contact == $contact->user_id) ? "btn-success" : "btn-default") . ' btn-xs " title="' . lang('primary_contact') . '"><i class="fa fa-chain"></i> </a>' . ' ';
                $action .= btn_edit('admin/client/details/' . $client_details->client_id . '/contacts/' . $contact->user_id) . ' ';
                $action .= ajax_anchor(base_url("admin/client/delete_contacts/$client_details->client_id . '/' . $contact->user_id"), "<i class='btn btn-xs btn-danger fa fa-trash-o'></i>", array("class" => "", "title" => lang('delete'), "data-fade-out-on-success" => "#table_" . $_key)) . ' ';

                $sub_array[] = $action;
                $data[] = $sub_array;
            }

            render_table($data);
        } else {
            redirect('admin/dashboard');
        }
    }

    public function invoiceList($id)
    {
        if ($this->input->is_ajax_request()) {
            $this->load->model('datatables');
            $this->datatables->table = 'tbl_invoices';
            $this->datatables->column_order = array('reference_no', 'date_saved', 'due_date');
            $this->datatables->column_search = array('reference_no', 'date_saved', 'due_date');
            $this->datatables->order = array('user_id' => 'desc');
            // get all invoice
            $fetch_data = get_result('tbl_invoices', array('client_id' => $id));

            $data = array();
            foreach ($fetch_data as $_key => $invoice) {
                $action = null;
                $sub_array = array();
                $name = null;
                $name .= '<a class="text-info" href="' . base_url() . 'admin/invoice/manage_invoice/invoice_details/' . $invoice->invoices_id . '">' . $invoice->reference_no . '</a>';
                $sub_array[] = $name;

                $sub_array[] = display_date($invoice->date_saved);
                $sub_array[] = display_date($invoice->due_date);

                $sub_array[] = display_money($this->invoice_model->invoice_payable($invoice->invoices_id), client_currency($id));
                $data[] = $sub_array;
            }
            render_table($data);
        } else {
            redirect('admin/dashboard');
        }
    }

    public function notesList($id)
    {
        if ($this->input->is_ajax_request()) {
            $this->load->model('datatables');
            $this->datatables->table = 'tbl_notes';
            $this->datatables->column_order = array('notes', 'added_by', 'added_date');
            $this->datatables->column_search = array('notes', 'added_by', 'added_date');
            $this->datatables->order = array('notes_id' => 'desc');
            // get all invoice
            $fetch_data = $this->db->where(array('user_id' => $id, 'is_client' => 'Yes'))->get('tbl_notes')->result();

            $data = array();
            foreach ($fetch_data as $_key => $v_notes) {
                $n_user = $this->db->where('user_id', $v_notes->added_by)->get('tbl_users')->row();
                if (empty($n_user)) {
                    $n_user->fullname = '-';
                    $n_url = '#';
                } else {
                    $n_url = base_url() . 'admin/user/user_details/' . $n_user->user_id;
                }

                $action = null;
                $sub_array = array();
                $name = null;
                $name .= '<a class="text-info" href="' . base_url() . 'admin/client/details/' . $id . '/notes/' . $v_notes->notes_id . '">' . $v_notes->notes . '</a>';
                $sub_array[] = $name;

                $sub_array[] = '<a href="' . $n_url . '">' . $n_user->username . '</a>';
                $sub_array[] = strftime(config_item('date_format'), strtotime($v_notes->added_date)) . ' ' . display_time($v_notes->added_date);

                $action .= btn_edit('admin/client/details/' . $id . '/notes/' . $v_notes->notes_id) . ' ';
                $action .= ajax_anchor(base_url("admin/client/delete_notes/$v_notes->notes_id . '/' . $id"), "<i class='btn btn-xs btn-danger fa fa-trash-o'></i>", array("class" => "", "title" => lang('delete'), "data-fade-out-on-success" => "#table_" . $_key)) . ' ';
                $sub_array[] = $action;
                $data[] = $sub_array;
            }

            render_table($data);
        } else {
            redirect('admin/dashboard');
        }
    }

    public function paymentsList($id)
    {
        if ($this->input->is_ajax_request()) {
            $this->load->model('datatables');
            $this->datatables->table = 'tbl_payments';
            $this->datatables->column_order = array('payment_date', 'invoices_id', 'amount');
            $this->datatables->column_search = array('payment_date', 'invoices_id', 'amount');
            $this->datatables->order = array('payments_id' => 'desc');
            // get all invoice
            $fetch_data = $this->db
                ->where('paid_by', $id)
                ->order_by('created_date', 'desc')
                ->get('tbl_payments')
                ->result();;

            $data = array();
            foreach ($fetch_data as $_key => $v_paid) {

                $invoice_info = $this->db->where(array('invoices_id' => $v_paid->invoices_id))->get('tbl_invoices')->row();
                if (is_numeric($v_paid->payment_method)) {
                    $payment_methods = get_row('tbl_payment_methods', array('payment_methods_id' => $v_paid->payment_method));
                } else {
                    $payment_methods->method_name = $v_paid->payment_method;
                }

                if ($v_paid->payment_method == '1') {
                    $label = 'success';
                } elseif ($v_paid->payment_method == '2') {
                    $label = 'danger';
                } else {
                    $label = 'dark';
                }
                $action = null;
                $sub_array = array();
                $name = null;
                $name .= '<a class="text-info" href="' . base_url() . 'admin/invoice/manage_invoice/payments_details/' . $v_paid->payments_id . '">' . display_date($v_paid->payment_date) . '</a>';
                $sub_array[] = $name;

                $sub_array[] = display_date($invoice_info->date_saved);
                $invoice = null;
                $invoice .= '<a class="text-info" href="' . base_url() . 'admin/invoice/manage_invoice/invoice_details/' . $v_paid->invoices_id . '">' . $invoice_info->reference_no . '</a>';
                $sub_array[] = $invoice;

                $sub_array[] = display_money($v_paid->amount, client_currency($id));
                $sub_array[] = '<span class="label label-' . $label . '">' . !empty($payment_methods->method_name) ? $payment_methods->method_name : '-' . '</span>';

                $action .= btn_edit('admin/invoice/all_payments/' . $v_paid->payments_id) . ' ';
                $action .= btn_view('admin/invoice/manage_invoice/payments_details/' . $v_paid->payments_id) . ' ';
                $action .= ajax_anchor(base_url("admin/invoice/delete/delete_payment/$v_paid->payments_id"), "<i class='btn btn-xs btn-danger fa fa-trash-o'></i>", array("class" => "", "title" => lang('delete'), "data-fade-out-on-success" => "#table_" . $_key)) . ' ';
                $action .= '<a data-toggle="tooltip" data-placement="top"
                                                   href="' . base_url() . 'admin/invoice/send_payment/' . $v_paid->payments_id . '/' . $v_paid->amount . '"
                                                   title="' . lang('send_email') . '"
                                                   class="btn btn-xs btn-success">
                                                    <i class="fa fa-envelope"></i> </a>' . ' ';

                $sub_array[] = $action;
                $data[] = $sub_array;
            }

            render_table($data);
        } else {
            redirect('admin/dashboard');
        }
    }

    public function elfinder_init($client_id)
    {
        $this->load->helper('path');
        $_allowed_files = explode('|', config_item('allowed_files'));
        $config_allowed_files = array();
        if (is_array($_allowed_files)) {
            foreach ($_allowed_files as $v_extension) {
                array_push($config_allowed_files, '.' . $v_extension);
            }
        }
        $allowed_files = array();
        if (is_array($config_allowed_files)) {
            foreach ($config_allowed_files as $extension) {
                $_mime = get_mime_by_extension($extension);
                if ($_mime == 'application/x-zip') {
                    array_push($allowed_files, 'application/zip');
                }
                if ($extension == '.exe') {
                    array_push($allowed_files, 'application/x-executable');
                    array_push($allowed_files, 'application/x-msdownload');
                    array_push($allowed_files, 'application/x-ms-dos-executable');
                }
                array_push($allowed_files, $_mime);
            }
        }
        $client_info = $this->db->where('client_id', $client_id)->get('tbl_client')->row();
        $c_slug = slug_it($client_info->name);
        $path = set_realpath('filemanager/' . $c_slug);
        $root_options = array(
            'driver' => 'LocalFileSystem',
            //            'path' => $path,
            //            'URL' => site_url('filemanager') . '/' . $c_slug . '/',
            'uploadMaxSize' => config_item('max_file_size') . 'M',
            'accessControl' => 'access',
            'uploadAllow' => $allowed_files,
            'uploadDeny' => [
                'application/x-httpd-php',
                'application/php',
                'application/x-php',
                'text/php',
                'text/x-php',
                'application/x-httpd-php-source',
                'application/perl',
                'application/x-perl',
                'application/x-python',
                'application/python',
                'application/x-bytecode.python',
                'application/x-python-bytecode',
                'application/x-python-code',
                'wwwserver/shellcgi', // CGI
            ],
            'uploadOrder' => array(
                'allow',
                'deny'
            ),
            'attributes' => array(
                array(
                    'pattern' => '/.tmb/',
                    'hidden' => true
                ),
                array(
                    'pattern' => '/.quarantine/',
                    'hidden' => true
                )
            )
        );

        $client_contacts = $this->client_model->get_client_contacts($client_id);
        if (!empty($client_contacts)) {
            foreach ($client_contacts as $contact) {

                $c_slug = slug_it($client_info->name);
                $path = set_realpath('filemanager/' . $c_slug);
                if (!is_dir($path)) {
                    mkdir($path);
                }
                $c_path = set_realpath('filemanager/' . $c_slug . '/' . $contact->media_path_slug);
                if (empty($contact->media_path_slug)) {
                    $this->db->where('user_id', $contact->user_id);
                    $slug = slug_it($contact->username);
                    $this->db->update('tbl_users', array(
                        'media_path_slug' => $slug
                    ));
                    $contact->media_path_slug = $slug;
                    $c_path = set_realpath('filemanager/' . $c_slug . '/' . $contact->media_path_slug);
                }

                if (!is_dir($c_path)) {
                    mkdir($c_path);
                }
                if (!file_exists($c_path . '/index.html')) {
                    fopen($c_path . '/index.html', 'w');
                }
                array_push($root_options['attributes'], array(
                    'pattern' => '/.(' . $contact->media_path_slug . '+)/', // Prevent deleting/renaming folder
                    'read' => true,
                    'write' => true,
                ));
                $root_options['path'] = $path;
                $root_options['URL'] = site_url('filemanager/' . $c_slug . '/' . $contact->media_path_slug) . '/';
                $opts = array(
                    'roots' => array(
                        $root_options
                    )
                );

                $this->load->library('elfinder_lib', $opts);
            }
        } else {

            $c_slug = slug_it($client_info->name);
            $path = set_realpath('filemanager/' . $c_slug);
            if (!is_dir($path)) {
                mkdir($path);
            }
            if (!file_exists($path . '/index.html')) {
                fopen($path . '/index.html', 'w');
            }
            array_push($root_options['attributes'], array(
                'pattern' => '/.(' . $path . '+)/', // Prevent deleting/renaming folder
                'read' => true,
                'write' => true,
            ));
            $root_options['path'] = $path;
            $root_options['URL'] = site_url('filemanager/' . $c_slug) . '/';
            $opts = array(
                'roots' => array(
                    $root_options
                )
            );

            $this->load->library('elfinder_lib', $opts);
        }
    }

    public function save_contact($id = NULL)
    {
        $data = $this->client_model->array_from_post(array('fullname', 'company', 'phone', 'mobile', 'skype', 'language', 'locale', 'direction'));
        if (!empty($id)) {
            $u_data['email'] = $this->input->post('email', TRUE);
            $u_data['last_ip'] = $this->input->ip_address();
            $this->client_model->_table_name = 'tbl_users';
            $this->client_model->_primary_key = 'user_id';
            $user_id = $this->client_model->save($u_data, $id);
            $data['user_id'] = $user_id;
            $acount_info = $this->client_model->check_by(array('user_id' => $id), 'tbl_account_details');

            $this->client_model->_table_name = 'tbl_account_details';
            $this->client_model->_primary_key = 'account_details_id';
            $return_id = $this->client_model->save($data, $acount_info->account_details_id);

            $activities = array(
                'user' => $this->session->userdata('user_id'),
                'module' => 'client',
                'module_field_id' => $id,
                'activity' => ('activity_update_contact'),
                'icon' => 'fa-user',
                'value1' => $data['fullname']
            );
            $this->client_model->_table_name = 'tbl_activities';
            $this->client_model->_primary_key = "activities_id";
            $this->client_model->save($activities);
        } else {
            $user_data = $this->client_model->array_from_post(array('email', 'username', 'password'));
            $u_data['last_ip'] = $this->input->ip_address();
            $check_email = $this->client_model->check_by(array('email' => $user_data['email']), 'tbl_users');
            $check_username = $this->client_model->check_by(array('username' => $user_data['username']), 'tbl_users');

            if ($user_data['password'] == $this->input->post('confirm_password', TRUE)) {
                $u_data['password'] = $this->hash($user_data['password']);

                if (!empty($check_username)) {
                    $message['error'][] = lang('this_username_already_exist');
                } else {
                    $u_data['username'] = $user_data['username'];
                }
                if (!empty($check_email)) {
                    $message['error'][] = lang('this_email_already_exist');
                } else {
                    $u_data['email'] = $user_data['email'];
                }
            } else {
                $message['error'][] = lang('password_does_not_macth');
            }

            if (!empty($u_data['password']) && !empty($u_data['username']) && !empty($u_data['email'])) {
                $u_data['role_id'] = $this->input->post('role_id', true);
                $u_data['activated'] = '1';

                $this->client_model->_table_name = 'tbl_users';
                $this->client_model->_primary_key = 'user_id';
                $user_id = $this->client_model->save($u_data, $id);

                $data['user_id'] = $user_id;

                $this->client_model->_table_name = 'tbl_account_details';
                $this->client_model->_primary_key = 'account_details_id';
                $return_id = $this->client_model->save($data, $id);
                // check primary contact
                $primary_contact = $this->client_model->check_by(array('client_id' => $data['company']), 'tbl_client');

                if ($primary_contact->primary_contact == 0) {
                    $c_data['primary_contact'] = $user_id;
                    $this->client_model->_table_name = 'tbl_client';
                    $this->client_model->_primary_key = 'client_id';
                    $this->client_model->save($c_data, $data['company']);
                }
                if ($this->input->post('send_email_password', true) == 'on') {
                    $this->send_confirmation_email($u_data, $user_data['password']); //send thank you email
                }
                //                $send_email_password = $this->input->post('send_email_password', true);
                //                if (!empty($send_email_password)) {
                //
                //                    $email_template = $this->client_model->check_by(array('email_group' => 'registration'), 'tbl_email_templates');
                //                    $SITE_URL = str_replace("{SITE_URL}", base_url(), $email_template->template_body);
                //                    $username = str_replace("{USERNAME}", $u_data['username'], $SITE_URL);
                //                    $user_email = str_replace("{EMAIL}", $u_data['email'], $username);
                //
                //                    $user_password = str_replace("{PASSWORD}", $user_data['password'], $user_email);
                //                    $message = str_replace("{SITE_NAME}", config_item('company_name'), $user_password);
                //
                //                    $params['recipient'] = $u_data['email'];
                //                    $params['subject'] = '[ ' . config_item('company_name') . ' ]' . ' ' . $email_template->subject;
                //                    $params['message'] = $message;
                //                    $params['resourceed_file'] = '';
                //
                //                    $this->client_model->send_email($params);
                //                }
                $activities = array(
                    'user' => $this->session->userdata('user_id'),
                    'module' => 'client',
                    'module_field_id' => $id,
                    'activity' => ('activity_added_new_contact'),
                    'icon' => 'fa-user',
                    'value1' => $data['fullname']
                );
                $this->client_model->_table_name = 'tbl_activities';
                $this->client_model->_primary_key = "activities_id";
                $this->client_model->save($activities);
            }
        }
        if (!empty($user_id)) {
            $this->client_model->_table_name = 'tbl_client_role'; //table name
            $this->client_model->delete_multiple(array('user_id' => $user_id));

            $all_client_menu = $this->db->get('tbl_client_menu')->result();

            foreach ($all_client_menu as $v_client_menu) {
                $client_role_data['menu_id'] = $this->input->post($v_client_menu->label, true);
                if (!empty($client_role_data['menu_id'])) {
                    $client_role_data['user_id'] = $user_id;
                    $this->client_model->_table_name = 'tbl_client_role';
                    $this->client_model->_primary_key = 'client_role_id';
                    $this->client_model->save($client_role_data);
                }
            }
        }
        // messages for user
        $message['success'] = lang('contact_information_successfully_update');
        if (!empty($message['error'])) {
            $this->session->set_userdata($message);
        } else {
            set_message('success', lang('contact_information_successfully_update'));
        }
        if (!empty($data['company'])) {
            redirect('admin/client/details/' . $data['company'] . '/contacts');
        } else {
            if (empty($_SERVER['HTTP_REFERER'])) {
                redirect('admin/client/manage_client');
            } else {
                redirect($_SERVER['HTTP_REFERER']);
            }
        }
    }

    public function update_latitude($id)
    {
        $data = $this->client_model->array_from_post(array('latitude', 'longitude'));
        $this->client_model->_table_name = 'tbl_client';
        $this->client_model->_primary_key = "client_id";
        $this->client_model->save($data, $id);
        redirect('admin/client/details/' . $id . '/map');
    }

    function send_confirmation_email($u_data, $password)
    {
        $email_template = email_templates(array('email_group' => 'registration'));
        $SITE_URL = str_replace("{SITE_URL}", base_url(), $email_template->template_body);
        $username = str_replace("{USERNAME}", $u_data['username'], $SITE_URL);
        $user_email = str_replace("{EMAIL}", $u_data['email'], $username);

        $user_password = str_replace("{PASSWORD}", $password, $user_email);
        $message = str_replace("{SITE_NAME}", config_item('company_name'), $user_password);

        $params['recipient'] = $u_data['email'];
        $params['subject'] = '[ ' . config_item('company_name') . ' ]' . ' ' . $email_template->subject;
        $params['message'] = $message;
        $params['resourceed_file'] = '';

        $this->client_model->send_email($params);
    }

    public function make_primary($user_id, $client_id)
    {
        $user_info = $this->client_model->check_by(array('user_id' => $user_id), 'tbl_account_details');

        $this->db->set('primary_contact', $user_id);
        $this->db->where('client_id', $client_id)->update('tbl_client');
        $activities = array(
            'user' => $this->session->userdata('user_id'),
            'module' => 'client',
            'module_field_id' => $client_id,
            'activity' => ('activity_primary_contact'),
            'icon' => 'fa-user',
            'value1' => $user_info->fullname
        );
        $this->client_model->_table_name = 'tbl_activities';
        $this->client_model->_primary_key = "activities_id";
        $this->client_model->save($activities);

        // messages for user
        $type = "success";
        $message = lang('primary_contact_set');
        set_message($type, $message);
        redirect('admin/client/details/' . $client_id);
    }

    public function bulk_delete()
    {
        $selected_id = $this->input->post('ids', true);
        if (!empty($selected_id)) {
            foreach ($selected_id as $client_id) {
                $result[] = $this->delete_client($client_id, true, true);
            }
            echo json_encode($result);
            exit();
        } else {
            $type = "error";
            $message = lang('you_need_select_to_delete');
            echo json_encode(array("status" => $type, 'message' => $message));
            exit();
        }
    }

    public function delete_contacts($client_id, $id)
    {
        $sbtn = $this->input->post('submit', true);
        if (!empty($sbtn)) {
            // delete into user table by user id
            $this->client_model->_table_name = 'tbl_client';
            $this->client_model->_order_by = 'primary_contact';
            $primary_contact = $this->client_model->get_by(array('primary_contact' => $id), TRUE);
            if (!empty($primary_contact)) {
                // delete into user table by user id
                $this->client_model->_table_name = 'tbl_account_details';
                $this->client_model->_order_by = 'company';
                $client_info = $this->client_model->get_by(array('company' => $client_id), FALSE);
                $result = count(array($client_info));
                if ($result != '1') {
                    $data['primary_contact'] = $client_info[1]->account_details_id;
                } else {
                    $data['primary_contact'] = 0;
                }
                $this->client_model->_table_name = 'tbl_client';
                $this->client_model->_primary_key = 'primary_contact';
                $this->client_model->save($data, $client_id);
            }
            $user_info = $this->client_model->check_by(array('user_id' => $id), 'tbl_account_details');
            $activities = array(
                'user' => $this->session->userdata('user_id'),
                'module' => 'client',
                'module_field_id' => $id,
                'activity' => ('activity_deleted_contact'),
                'icon' => 'fa-user',
                'value1' => $user_info->fullname
            );
            $this->client_model->_table_name = 'tbl_account_details';
            $this->client_model->delete_multiple(array('user_id' => $id));

            $this->client_model->_table_name = 'tbl_activities';
            $this->client_model->delete_multiple(array('user' => $id));

            // delete all tbl_quotations by id
            $this->client_model->_table_name = 'tbl_quotations';
            $this->client_model->_order_by = 'user_id';
            $quotations_info = $this->client_model->get_by(array('user_id' => $id), FALSE);

            if (!empty($quotations_info)) {
                foreach ($quotations_info as $v_quotations) {
                    $this->client_model->_table_name = 'tbl_quotation_details';
                    $this->client_model->delete_multiple(array('quotations_id' => $v_quotations->quotations_id));
                }
            }
            $this->client_model->_table_name = 'tbl_quotations';
            $this->client_model->delete_multiple(array('user_id' => $id));

            $this->client_model->_table_name = 'tbl_quotationforms';
            $this->client_model->delete_multiple(array('quotations_created_by_id' => $id));
            $this->client_model->_table_name = 'tbl_users';
            $this->client_model->delete_multiple(array('user_id' => $id));


            $this->client_model->_table_name = 'tbl_inbox';
            $this->client_model->delete_multiple(array('user_id' => $id));

            $this->client_model->_table_name = 'tbl_sent';
            $this->client_model->delete_multiple(array('user_id' => $id));

            $this->client_model->_table_name = 'tbl_draft';
            $this->client_model->delete_multiple(array('user_id' => $id));

            $this->client_model->_table_name = 'tbl_tickets';
            $this->client_model->delete_multiple(array('reporter' => $id));

            $this->client_model->_table_name = 'tbl_tickets_replies';
            $this->client_model->delete_multiple(array('replierid' => $id));

            // messages for user
            $type = "success";
            $message = lang('delete_contact');
            set_message($type, $message);
            redirect('admin/client/details/' . $client_id);
        } else {
            $data['title'] = "Delete Client Contact"; //Page title
            $data['user_info'] = $this->db->where('user_id', $id)->get('tbl_account_details')->row();
            $data['client_id'] = $client_id;
            $data['subview'] = $this->load->view('admin/user/delete_user', $data, TRUE);
            $this->load->view('admin/_layout_main', $data); //page load
        }
    }

    public
    function delete_client($client_id, $yes = null, $bulk = null)
    {
        $deleted = can_action('4', 'deleted');
        $sbtn = $this->input->post('submit', true);
        if (!empty($bulk)) {
            $sbtn = true;
        }
        if (!empty($sbtn) && !empty($yes)) {
            if (!empty($deleted)) {
                // delete into user table by user id
                $this->client_model->_table_name = 'tbl_account_details';
                $this->client_model->_order_by = 'company';
                $client_info = $this->client_model->get_by(array('company' => $client_id), FALSE);
                if (!empty($client_info)) {
                    foreach ($client_info as $v_client) {
                        $cwhere = array('user_id' => $v_client->user_id);
                        if ($this->db->table_exists('tbl_private_chat')) {
                            $this->client_model->_table_name = 'tbl_private_chat';
                            $this->client_model->delete_multiple($cwhere);
                        }

                        $this->client_model->_table_name = 'tbl_private_chat_users';
                        $this->client_model->delete_multiple($cwhere);

                        $this->client_model->_table_name = 'tbl_private_chat_messages';
                        $this->client_model->delete_multiple($cwhere);

                        $this->client_model->_table_name = 'tbl_activities';
                        $this->client_model->delete_multiple(array('user' => $v_client->user_id));

                        $this->client_model->_table_name = 'tbl_inbox';
                        $this->client_model->delete_multiple(array('user_id' => $v_client->user_id));

                        $this->client_model->_table_name = 'tbl_sent';
                        $this->client_model->delete_multiple(array('user_id' => $v_client->user_id));

                        $this->client_model->_table_name = 'tbl_draft';
                        $this->client_model->delete_multiple(array('user_id' => $v_client->user_id));


                        $account_info = get_row('tbl_account_details', array('user_id' => $v_client->user_id));
                        if (!empty($account_info)) {

                            $this->client_model->_table_name = 'tbl_client_role';
                            $this->client_model->delete_multiple(array('user_id' => $v_client->user_id));
                            //delete user roll id
                            $this->client_model->_table_name = 'tbl_account_details';
                            $this->client_model->delete_multiple(array('user_id' => $v_client->user_id)); //delete user roll id
                        }
                        $this->client_model->_table_name = 'tbl_users';
                        $this->client_model->delete_multiple(array('user_id' => $v_client->user_id));
                    }
                }

                // project
                // delete all leads by id
                $this->client_model->_table_name = 'tbl_project';
                $this->client_model->_order_by = 'client_id';
                $project_info = $this->client_model->get_by(array('client_id' => $client_id), FALSE);
                if (!empty($project_info)) {
                    foreach ($project_info as $v_project) {
                        //delete data into table.
                        $this->client_model->_table_name = "tbl_task_comment"; // table name
                        $this->client_model->delete_multiple(array('project_id' => $v_project->project_id));

                        $this->client_model->_table_name = "tbl_attachments"; //table name
                        $this->client_model->_order_by = "task_id";
                        $files_info = $this->client_model->get_by(array('project_id' => $v_project->project_id), FALSE);
                        if (!empty($files_info)) {
                            foreach ($files_info as $v_files) {
                                //save data into table.
                                $this->client_model->_table_name = "tbl_attachments_files"; // table name
                                $this->client_model->delete_multiple(array('attachments_id' => $v_files->attachments_id));
                            }
                        }
                        //save data into table.
                        $this->client_model->_table_name = "tbl_attachments"; // table name
                        $this->client_model->delete_multiple(array('project_id' => $v_project->project_id));

                        //save data into table.
                        $this->client_model->_table_name = "tbl_milestones"; // table name
                        $this->client_model->delete_multiple(array('project_id' => $v_project->project_id));

                        // tasks
                        $taskss_info = $this->db->where('project_id', $v_project->project_id)->get('tbl_task')->result();
                        if (!empty($taskss_info)) {
                            foreach ($taskss_info as $v_taskss) {

                                $this->client_model->_table_name = "tbl_attachments"; //table name
                                $this->client_model->_order_by = "task_id";
                                $files_info = $this->client_model->get_by(array('task_id' => $v_taskss->task_id), FALSE);
                                foreach ($files_info as $v_files) {
                                    $this->client_model->_table_name = "tbl_attachments_files"; //table name
                                    $this->client_model->delete_multiple(array('attachments_id' => $v_files->attachments_id));
                                }
                                //delete into table.
                                $this->client_model->_table_name = "tbl_attachments"; // table name
                                $this->client_model->delete_multiple(array('task_id' => $v_taskss->task_id));

                                //delete data into table.
                                $this->client_model->_table_name = "tbl_task_comment"; // table name
                                $this->client_model->delete_multiple(array('task_id' => $v_taskss->task_id));

                                $this->client_model->_table_name = "tbl_task"; // table name
                                $this->client_model->_primary_key = "task_id"; // $id
                                $this->client_model->delete($v_taskss->task_id);
                            }
                        }

                        // Bugs
                        $bugs_info = $this->db->where('project_id', $v_project->project_id)->get('tbl_bug')->result();
                        if (!empty($bugs_info)) {
                            foreach ($bugs_info as $v_bugs) {


                                $this->client_model->_table_name = "tbl_attachments"; //table name
                                $this->client_model->_order_by = "bug_id";
                                $files_info = $this->client_model->get_by(array('bug_id' => $v_bugs->bug_id), FALSE);
                                foreach ($files_info as $v_files) {
                                    $this->client_model->_table_name = "tbl_attachments_files"; //table name
                                    $this->client_model->delete_multiple(array('attachments_id' => $v_files->attachments_id));
                                }
                                //delete into table.
                                $this->client_model->_table_name = "tbl_attachments"; // table name
                                $this->client_model->delete_multiple(array('bug_id' => $v_bugs->bug_id));

                                //delete data into table.
                                $this->client_model->_table_name = "tbl_task_comment"; // table name
                                $this->client_model->delete_multiple(array('bug_id' => $v_bugs->bug_id));

                                //delete data into table.
                                $this->client_model->_table_name = "tbl_task"; // table name
                                $this->client_model->delete_multiple(array('bug_id' => $v_bugs->bug_id));

                                $this->client_model->_table_name = "tbl_bug"; // table name
                                $this->client_model->_primary_key = "bug_id"; // $id
                                $this->client_model->delete($v_bugs->bug_id);
                            }
                        }

                        $this->client_model->_table_name = 'tbl_project';
                        $this->client_model->_primary_key = 'project_id';
                        $this->client_model->delete($v_project->project_id);
                    }
                }

                // delete all invoice by id
                $invoice_info = $this->db->where('client_id', $client_id)->get('tbl_invoices')->result();
                if (!empty($invoice_info)) {
                    foreach ($invoice_info as $v_invoice) {
                        // delete all payment info by id
                        $this->client_model->_table_name = 'tbl_payments';
                        $this->client_model->delete_multiple(array('invoices_id' => $v_invoice->invoices_id));
                    }
                }
                $this->client_model->_table_name = 'tbl_invoices';
                $this->client_model->delete_multiple(array('client_id' => $client_id));

                // delete all project by id
                $this->client_model->_table_name = 'tbl_estimates';
                $this->client_model->_order_by = 'client_id';
                $estimates_info = $this->client_model->get_by(array('client_id' => $client_id), FALSE);
                if (!empty($estimates_info)) {
                    foreach ($estimates_info as $v_estimates) {
                        $this->client_model->_table_name = 'tbl_estimate_items';
                        $this->client_model->delete_multiple(array('estimates_id' => $v_estimates->estimates_id));
                    }
                }
                $this->client_model->_table_name = 'tbl_estimates';
                $this->client_model->delete_multiple(array('client_id' => $client_id));
                // delete all tbl_quotations by id
                $this->client_model->_table_name = 'tbl_quotations';
                $this->client_model->_order_by = 'client_id';
                $quotations_info = $this->client_model->get_by(array('client_id' => $client_id), FALSE);

                if (!empty($quotations_info)) {
                    foreach ($quotations_info as $v_quotations) {
                        $this->client_model->_table_name = 'tbl_quotation_details';
                        $this->client_model->delete_multiple(array('quotations_id' => $v_quotations->quotations_id));
                    }
                }
                $this->client_model->_table_name = 'tbl_quotations';
                $this->client_model->delete_multiple(array('client_id' => $client_id));

                $this->client_model->_table_name = 'tbl_transactions';
                $this->client_model->delete_multiple(array('paid_by' => $client_id));

                $this->client_model->_table_name = 'tbl_reminders';
                $this->client_model->delete_multiple(array('module' => 'client', 'module_id' => $client_id));

                $user_info = $this->client_model->check_by(array('client_id' => $client_id), 'tbl_client');
                $activities = array(
                    'user' => $this->session->userdata('user_id'),
                    'module' => 'client',
                    'module_field_id' => $this->session->userdata('user_id'),
                    'activity' => ('activity_deleted_client'),
                    'icon' => 'fa-user',
                    'value1' => $user_info->name
                );
                $this->client_model->_table_name = 'tbl_activities';
                $this->client_model->_primary_key = "activities_id";
                $this->client_model->save($activities);

                // deletre into tbl_account details by user id
                $this->client_model->_table_name = 'tbl_client';
                $this->client_model->_primary_key = 'client_id';
                $this->client_model->delete($client_id);
                // messages for user
                $type = "success";
                $message = lang('delete_client');
            } else {
                $type = "error";
                $message = client_name($client_id) . ' ' . lang('no_permission');
            }
            if (!empty($bulk)) {
                return (array("status" => $type, 'message' => $message));
            } else {
                set_message($type, $message);
                redirect('admin/client/manage_client');
            }
        } else {
            $data['title'] = "Delete Client "; //Page title
            $data['client_info'] = $this->db->where('client_id', $client_id)->get('tbl_client')->row();
            $data['subview'] = $this->load->view('admin/client/delete_client', $data, TRUE);
            $this->load->view('admin/_layout_main', $data); //page load
        }
    }

    function hash($string)
    {
        return hash('sha512', $string . config_item('encryption_key'));
    }


    public function new_team_assgin($id = NULL)
    {
        $data['title'] = lang('give_award');

        $user_id = $this->input->post('user_id', true);
        $client_id = $this->input->post('client_id', true);
        $active_tab = $this->input->post('active_tab', true);
        $member_profile = trim($this->input->post('member_profile', true));

        if (!empty($active_tab) && strpos($active_tab, '#') === 0) {
            $active_tab = substr($active_tab, 1);
        }

        if (empty($active_tab) || $active_tab == 'Project') {
            if (!empty($member_profile)) {
                $role_row = $this->db->where('role_name', $member_profile)->get('roles')->row();
                $active_tab = !empty($role_row) ? 'role_' . $role_row->id : 'role_1';
            } else {
                $active_tab = 'role_1';
            }
        }

        if (!empty($user_id)) {
            // Check for duplicate assignment (same client, same user, same role)
            $this->db->where([
                'client_id' => $client_id,
                'user_id' => $user_id,
                'member_profile' => $member_profile
            ]);
            if (!empty($id)) {
                $this->db->where('id !=', $id);
            }
            $exists = $this->db->get('tbl_client_assign_team')->row();

            if (!empty($exists)) {
                set_message('warning', 'This team member is already assigned to ' . $member_profile);
                redirect('admin/client/details/' . $client_id . '/assigned_team#' . $active_tab);
                return;
            }

            $n_data['client_id'] = $client_id;
            $n_data['user_id'] = $user_id;
            $n_data['designation'] = $this->input->post('designation', true);
            $n_data['user_name'] = $this->input->post('user_name', true);
            $n_data['member_profile'] = $member_profile;
            $n_data['added_by'] = $this->session->userdata('user_id');
            $n_data['created_date'] = date('Y-m-d H:i:s');
            $n_data['updated_date'] = date('Y-m-d H:i:s');

            $this->client_model->_table_name = 'tbl_client_assign_team';
            $this->client_model->_primary_key = 'id';
            $saved =  $this->client_model->save($n_data, $id);
            // =====================================
            // 🔥 DEFAULT PERMISSION BASED ON ROLE
            // =====================================

            if ($saved) {

                $client = $this->db
                    ->where('client_id', $client_id)
                    ->get('tbl_client')
                    ->row();

                $user_detail = $this->db
                    ->where('user_id', $user_id)
                    ->get('tbl_account_details')
                    ->row();

                $user_account = $this->db
                    ->where('user_id', $user_id)
                    ->get('tbl_users')
                    ->row();

                $clientName = $client->name ?? 'N/A';
                $client_sr_id = !empty($client->client_sr_id) ? trim($client->client_sr_id) : ('HC' . $client_id);
                $userName = $_SESSION['user_name'] ?? 'User';

                $notification_message = $clientName . ' has been assigned to you as a new client';

                add_notification(array(
                    'to_user_id' => $user_id,
                    'from_user_id' => $this->session->userdata('user_id'),
                    'description' =>  $notification_message,
                    'link' => 'admin/client/details/' . $client_id,
                    'value' => $notification_message,
                ));

                show_notification([$user_id]);

                // Send automated project assigned email to newly assigned team member
                $assigned_person_name = !empty($user_detail->fullname) ? trim($user_detail->fullname) : (!empty($user_account->username) ? trim($user_account->username) : 'Team Member');
                $assigned_person_email = !empty($user_account->email) ? trim($user_account->email) : '';

                if (!empty($assigned_person_email)) {
                    // 1. Assigned Designer Name
                    if (in_array($member_profile, ['Designer', 'Interior Designer']) || stripos($member_profile, 'Designer') !== false) {
                        $designer_name = $assigned_person_name;
                    } else {
                        $des_row = $this->db
                            ->select('a.fullname')
                            ->from('tbl_client_assign_team t')
                            ->join('tbl_account_details a', 'a.user_id = t.user_id', 'left')
                            ->where('t.client_id', $client_id)
                            ->group_start()
                            ->where('t.member_profile', 'Designer')
                            ->or_where('t.member_profile', 'Interior Designer')
                            ->or_like('t.member_profile', 'Designer')
                            ->group_end()
                            ->get()
                            ->row();

                        if (empty($des_row)) {
                            $des_row = $this->db
                                ->select('a.fullname')
                                ->from('tbl_client_assign_team t')
                                ->join('tbl_account_details a', 'a.user_id = t.user_id', 'left')
                                ->where('t.client_id', $client_id)
                                ->where('t.member_profile', 'Design Manager')
                                ->get()
                                ->row();
                        }
                        $designer_name = !empty($des_row->fullname) ? trim($des_row->fullname) : 'Not Assigned Yet';
                    }

                    // 2. Project Manager Name
                    if (in_array($member_profile, ['Project Manager', 'SPM'])) {
                        $pm_name = $assigned_person_name;
                    } else {
                        $pm_row = $this->db
                            ->select('a.fullname')
                            ->from('tbl_client_assign_team t')
                            ->join('tbl_account_details a', 'a.user_id = t.user_id', 'left')
                            ->where('t.client_id', $client_id)
                            ->where('t.member_profile', 'Project Manager')
                            ->get()
                            ->row();

                        if (empty($pm_row)) {
                            $pm_row = $this->db
                                ->select('a.fullname')
                                ->from('tbl_client_assign_team t')
                                ->join('tbl_account_details a', 'a.user_id = t.user_id', 'left')
                                ->where('t.client_id', $client_id)
                                ->where('t.member_profile', 'SPM')
                                ->get()
                                ->row();
                        }
                        $pm_name = !empty($pm_row->fullname) ? trim($pm_row->fullname) : 'Not Assigned Yet';
                    }

                    // 3. Sales Person Name
                    $sales_person = !empty($client->sales_person_name) ? trim($client->sales_person_name) : 'Not Assigned';

                    // 4. Handover scheduled for (dispatch date from timeline_manual_dates)
                    $handover_date = 'Not Scheduled Yet';
                    $manual_timeline = $this->db->where('client_id', $client_id)->get('timeline_manual_dates')->row();
                    if (!empty($manual_timeline->dispatch_date)) {
                        $raw_dispatch = trim($manual_timeline->dispatch_date);
                        if (strtotime($raw_dispatch) !== false && strtotime($raw_dispatch) > 0) {
                            $handover_date = date('d-m-Y', strtotime($raw_dispatch));
                        } else {
                            $handover_date = $raw_dispatch;
                        }
                    }

                    $mail_subject = "New Project Assigned | " . $clientName . " – " . $client_sr_id;

                    $mail_body = "Dear " . html_escape($assigned_person_name) . ",<br><br>"
                        . "This is to inform you that the following project has been assigned to you on CRM.<br><br>"
                        . "<strong>Project Details:</strong><br><br>"
                        . "<strong>Client Name:</strong> " . html_escape($clientName) . "<br><br>"
                        . "<strong>Project ID:</strong> " . html_escape($client_sr_id) . "<br><br>"
                        . "<strong>Assigned Designer:</strong> " . html_escape($designer_name) . "<br><br>"
                        . "<strong>Project Manager:</strong> " . html_escape($pm_name) . "<br>"
                        . "<strong>Sales Person :</strong> " . html_escape($sales_person) . "<br>"
                        . "<strong>Handover scheduled for :</strong> " . html_escape($handover_date) . "<br><br>"
                        . "You are requested to review the project details on CRM and coordinate with the assigned team<br><br>"
                        . "Regards,";

                    $this->load->model('settings_model');
                    $params = [
                        'recipient'       => $assigned_person_email,
                        'subject'         => $mail_subject,
                        'message'         => $mail_body,
                        'resourceed_file' => ''
                    ];
                    try {
                        $this->settings_model->send_email($params);
                    } catch (Exception $e) {
                        // Suppress mail error to ensure response completes
                    }
                }
            }

            $role = $n_data['member_profile'];

            $role_permissions = [

                'Designer' => [
                    'designing_timeline',
                    'execution_timeline',
                    'kt',
                    'drawing',
                    '3d',
                    'boq',
                    'mom',
                    'kt_request_design',
                    'validation',
                    'three_d',
                    'boq_with_price',

                ],

                'Project Manager' => [
                    'designing_timeline',
                    'execution_timeline',
                    'drawing',
                    'boq',
                    'without_price',
                    'check_list',

                ],

                'Supervisor' => [
                    'boq',
                    'without_price',
                    'check_list',

                ]

            ];

            // Assign default permissions for assigned profile
            $permissions = [];
            if (isset($role_permissions[$role])) {
                $permissions = $role_permissions[$role];
            } else {
                $role_obj = $this->db->where('role_name', $role)->get('roles')->row();
                if (!empty($role_obj)) {
                    $db_perms = $this->db->where('role_id', $role_obj->id)->get('permissions')->result();
                    if (!empty($db_perms)) {
                        $permissions = array_column($db_perms, 'permission_key');
                    }
                }
            }

            if (!empty($permissions)) {
                foreach ($permissions as $perm) {
                    $has_perm = $this->db->where([
                        'client_id' => $client_id,
                        'user_id' => $user_id,
                        'profile' => $role,
                        'permission_key' => $perm
                    ])->get('operation_permissions')->row();

                    if (!$has_perm) {
                        $this->db->insert('operation_permissions', [
                            'client_id' => $client_id,
                            'user_id' => $user_id,
                            'profile' => $role,
                            'permission_key' => $perm,
                            'created_at' => date('Y-m-d H:i:s')
                        ]);
                    }
                }
            }

            set_message('success', 'Team member assigned successfully to ' . $member_profile);
        }

        redirect('admin/client/details/' . $client_id . '/assigned_team#' . $active_tab);
    }


    public function get_users_by_designation()
    {
        if ($this->input->is_ajax_request()) {

            $designation_id = $this->input->post('designation_id');

            $users = $this->db
                ->select('user_id, fullname')
                ->from('tbl_account_details')
                ->where('designations_id', $designation_id)
                ->get()
                ->result();

            echo json_encode($users);
        }
    }


    public function get_designations_by_department()
    {
        if ($this->input->is_ajax_request()) {

            $department_id = $this->input->post('department_id');

            $designations = $this->db
                ->select('designations_id, designations')
                ->from('tbl_designations')
                ->where('departments_id', $department_id)
                ->get()
                ->result();

            echo json_encode($designations);
        }
    }


    public function get_role_permissions()
    {
        if ($this->input->is_ajax_request()) {

            $role_id   = $this->input->post('role_id');
            $client_id = $this->input->post('client_id');
            $user_id   = $this->input->post('user_id');

            // Role wise all permissions
            $permissions = $this->db
                ->where('role_id', $role_id)
                ->get('permissions')
                ->result();

            // Already assigned permissions for this user + client
            $assigned = $this->db
                ->select('permission_key')
                ->where([
                    'client_id' => $client_id,
                    'user_id'   => $user_id
                ])
                ->get('operation_permissions')
                ->result_array();

            $assigned_keys = array_column($assigned, 'permission_key');

            if (!empty($permissions)) {
                foreach ($permissions as $perm) {

                    $checked = in_array($perm->permission_key, $assigned_keys)
                        ? 'checked'
                        : '';

                    echo '
                <div class="col-md-6">
                    <div class="checkbox">
                        <label>
                            <input type="checkbox" name="permissions[]" 
                                   value="' . $perm->permission_key . '" ' . $checked . '>
                            ' . $perm->permission_label . '
                        </label>
                    </div>
                </div>';
                }
            }
        }
    }


    public function save_client_permissions()
    {


        $client_id   = $this->input->post('client_id');
        $user_id     = $this->input->post('user_id');
        $profile     = $this->input->post('profile');
        $permissions = $this->input->post('permissions');

        // Remove old permissions
        $this->db->where([
            'client_id' => $client_id,
            'user_id'   => $user_id
        ])->delete('operation_permissions');   // ✅ table name fixed

        if (!empty($permissions)) {

            foreach ($permissions as $perm) {
                print_r($perm);
                // exit();
                $this->db->insert('operation_permissions', [  // ✅ fixed
                    'client_id'     => $client_id,
                    'user_id'       => $user_id,
                    'profile'       => $profile,
                    'permission_key' => $perm,
                    'created_at'    => date('Y-m-d H:i:s') // optional but recommended
                ]);
            }
        }

        set_message('success', 'Permissions updated successfully');
        redirect($_SERVER['HTTP_REFERER']);
    }


    public function delete_team_member($id, $client_id)
    {
        $team_info = $this->db
            ->where('id', $id)
            ->get('tbl_client_assign_team')
            ->row();

        if (empty($team_info)) {
            set_message("error", "No Record Found");
            redirect('admin/client/details/' . $client_id . '/assigned_team');
        }

        $active_tab = '';
        if (!empty($team_info->member_profile)) {
            $role_row = $this->db->where('role_name', trim($team_info->member_profile))->get('roles')->row();
            if (!empty($role_row)) {
                $active_tab = '#role_' . $role_row->id;
            }
        }

        // Log Activity
        $activities = array(
            'user' => $this->session->userdata('user_id'),
            'module' => 'client',
            'module_field_id' => $client_id,
            'activity' => 'Deleted Team Member',
            'icon' => 'fa-user',
            'value1' => $team_info->designation
        );

        $this->client_model->_table_name = 'tbl_activities';
        $this->client_model->_primary_key = "activities_id";
        $this->client_model->save($activities);

        // ✅ Delete Permissions First
        $this->db->where([
            'client_id' => $client_id,
            'user_id'   => $team_info->user_id,
            'profile'   => $team_info->member_profile
        ])->delete('operation_permissions');

        // ✅ Delete Team Member
        $this->client_model->_table_name = 'tbl_client_assign_team';
        $this->client_model->_primary_key = 'id';
        $this->client_model->delete($id);

        set_message("success", "Team member removed successfully");

        redirect('admin/client/details/' . $client_id . '/assigned_team' . $active_tab);
    }


    // public function new_two_d_design($id = NULL)
    // {

    // // echo '<pre>';
    // // print_r($_FILES);
    // // exit;
    //     $url = $this->input->post('url', true);
    //     $client_id = $this->input->post('client_id', true);
    //     $design_type = $this->input->post('design_type', true);
    //     $design_style = $this->input->post('design_style', true);

    //     if (empty($client_id)) {
    //         redirect($_SERVER['HTTP_REFERER']);
    //     }

    //     $n_data['client_id']     = $client_id;
    //     $n_data['file_name']     = $this->input->post('file_name', true);
    //     if($design_type == 'Civil Design') {
    //     $n_data['status']     = 'Approved';
    //     } else {
    //         $n_data['status']     = 'Pending';
    //     }

    //     $n_data['uploaded_by']     =  $this->session->userdata('user_id');
    //     $n_data['design_type']     = $this->input->post('design_type', true);
    //     $n_data['design_style']     = $this->input->post('design_style', true);
    //     $n_data['created_date']  = date('Y-m-d H:i:s');
    //     $n_data['updated_date']  = date('Y-m-d H:i:s');
    //     $n_data['upload_url']  = $this->input->post('upload_url', true);


    //     $upload_file = [];
    // $target_path = getcwd() . "/uploads/";

    // if (!empty($_FILES['design_files']['name'][0])) {

    //     $files = $_FILES['design_files'];

    //     for ($i = 0; $i < count($files['name']); $i++) {

    //         if ($files['error'][$i] == 0) {

    //             $original_name = $files['name'][$i];
    //             $tmp_name      = $files['tmp_name'][$i];
    //             $ext           = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));

    //             $allowed_ext = ['jpg','jpeg','png','pdf','dwg','ppt','pptx'];

    //             if (!in_array($ext, $allowed_ext)) {
    //                 continue;
    //             }

    //             $new_name = time() . '_' . uniqid() . '.' . $ext;
    //             move_uploaded_file($tmp_name, $target_path . $new_name);

    //             $upload_file[] = [
    //                 'fileName' => $new_name,
    //                 'path'     => 'uploads/' . $new_name,
    //                 'fullPath' => $target_path . $new_name,
    //                 'size'     => round($files['size'][$i] / 1024, 2),
    //                 'is_image' => in_array($ext, ['jpg','jpeg','png']) ? 1 : 0,
    //             ];
    //         }
    //     }
    // }


    //     // Existing files (Edit mode)
    //     $fileName  = $this->input->post('fileName', true);
    //     $path      = $this->input->post('path', true);
    //     $fullPath  = $this->input->post('fullPath', true);
    //     $size      = $this->input->post('size', true);
    //     $is_image  = $this->input->post('is_image', true);

    //     if (!empty($fileName)) {
    //         foreach ($fileName as $key => $name) {
    //             $upload_file[] = array(
    //                 'fileName' => $name,
    //                 'path'     => $path[$key],
    //                 'fullPath' => $fullPath[$key],
    //                 'size'     => $size[$key],
    //                 'is_image' => $is_image[$key],
    //             );
    //         }
    //     }


    //   $n_data['upload_file'] = !empty($upload_file)
    //     ? json_encode($upload_file)
    //     : NULL;

    //     /* ===============================
    //        SAVE DATA
    //        =============================== */

    //     $this->client_model->_table_name  = 'tbl_client_two_d_design';
    //     $this->client_model->_primary_key = 'id';

    //     $this->client_model->save($n_data, $id);

    //     set_message('success', 'Design uploaded successfully');
    //     if($url == 'validation') {
    //             redirect('admin/client/details/' . $client_id . '/validation');

    //     } else {
    //     redirect('admin/client/details/' . $client_id . '/2ddesign');

    //     }
    // }


    public function new_two_d_design($id = NULL)
    {
        $url          = $this->input->post('url', true);
        $client_id    = $this->input->post('client_id', true);
        $design_type  = $this->input->post('design_type', true);

        if (empty($client_id)) {
            set_message('error', 'Invalid Client.');
            redirect($_SERVER['HTTP_REFERER']);
        }

        $n_data = [];
        $n_data['client_id']    = $client_id;
        $n_data['file_name']    = $this->input->post('file_name', true);
        $n_data['status']       = ($design_type == 'Civil Design')
            ? 'Approved'
            : 'Pending';

        $n_data['uploaded_by']  = $this->session->userdata('user_id');
        $n_data['design_type']  = $design_type;
        $n_data['design_style'] = $this->input->post('design_style', true);
        $n_data['upload_url']   = $this->input->post('upload_url', true);

        $is_loose_furniture = $this->input->post('is_loose_furniture', true);
        if ($is_loose_furniture !== null) {
            $n_data['is_loose_furniture'] = ($is_loose_furniture === 'Yes') ? 'Yes' : 'No';
        }

        // 🔥 Condition: Jab tak Pre validation file upload na ho or approve na ho tb tk Post validation file upload nahi hogi
        if ($n_data['design_style'] == 'Post Validation Design') {
            $latest_pre_val = $this->db
                ->where('client_id', $client_id)
                ->where('design_style', 'Pre Validation Design')
                ->order_by('id', 'DESC')
                ->limit(1)
                ->get('tbl_client_two_d_design')
                ->row();

            $is_edit_existing_post = false;
            if (!empty($id)) {
                $existing_design = $this->db->where('id', $id)->get('tbl_client_two_d_design')->row();
                if (!empty($existing_design) && $existing_design->design_style == 'Post Validation Design') {
                    $is_edit_existing_post = true;
                }
            }

            if (!$is_edit_existing_post) {
                if (empty($latest_pre_val)) {
                    set_message('error', 'Pre validation file has not been uploaded yet. Please upload and approve the Pre validation file first.');
                    redirect($_SERVER['HTTP_REFERER']);
                } elseif ($latest_pre_val->status != 'Approved') {
                    set_message('error', 'Pre validation file is not approved yet (Current Status: ' . $latest_pre_val->status . '). Post validation drawing can only be uploaded after Pre validation is approved.');
                    redirect($_SERVER['HTTP_REFERER']);
                }
            }
        }

        if (empty($id)) {
            $n_data['created_date'] = date('Y-m-d H:i:s');
        }

        $n_data['updated_date'] = date('Y-m-d H:i:s');

        $upload_file = [];

        /*
    ------------------------------------
    UPLOAD DIRECTORY CHECK
    ------------------------------------
    */

        $target_path = FCPATH . 'uploads/';

        if (!is_dir($target_path)) {
            mkdir($target_path, 0777, true);
        }

        if (!is_writable($target_path)) {

            set_message(
                'error',
                'Upload folder is not writable.'
            );

            redirect($_SERVER['HTTP_REFERER']);
        }

        /*
    ------------------------------------
    NEW FILES
    ------------------------------------
    */

        $max_size = 40 * 1024 * 1024; //20 MB

        if (!empty($_FILES['design_files']['name'][0])) {

            $files = $_FILES['design_files'];

            for ($i = 0; $i < count($files['name']); $i++) {

                if ($files['error'][$i] != 0) {

                    set_message(
                        'error',
                        'Error uploading file : '
                            . $files['name'][$i]
                    );

                    redirect($_SERVER['HTTP_REFERER']);
                }

                // Size Validation
                if ($files['size'][$i] > $max_size) {

                    set_message(
                        'error',
                        $files['name'][$i] .
                            ' exceeds 40 MB size limit.'
                    );

                    redirect($_SERVER['HTTP_REFERER']);
                }

                $original_name = $files['name'][$i];

                $ext = strtolower(
                    pathinfo(
                        $original_name,
                        PATHINFO_EXTENSION
                    )
                );

                $allowed_ext = [
                    'jpg',
                    'jpeg',
                    'png',
                    'pdf',
                    'dwg',
                    'ppt',
                    'pptx'
                ];

                if (!in_array($ext, $allowed_ext)) {

                    set_message(
                        'error',
                        $original_name .
                            ' is not a valid file type.'
                    );

                    redirect($_SERVER['HTTP_REFERER']);
                }

                $new_name = time()
                    . '_'
                    . uniqid()
                    . '.'
                    . $ext;

                $uploaded = move_uploaded_file(
                    $files['tmp_name'][$i],
                    $target_path . $new_name
                );

                if (!$uploaded) {

                    set_message(
                        'error',
                        'Unable to upload : '
                            . $original_name
                    );

                    redirect($_SERVER['HTTP_REFERER']);
                }

                $upload_file[] = [
                    'fileName' => $new_name,
                    'path'     => 'uploads/' . $new_name,
                    'fullPath' => $target_path . $new_name,
                    'size'     => round(
                        $files['size'][$i] / 1024,
                        2
                    ),
                    'is_image' => in_array(
                        $ext,
                        ['jpg', 'jpeg', 'png']
                    ) ? 1 : 0
                ];
            }
        }

        /*
    ------------------------------------
    EXISTING FILES (EDIT MODE)
    ------------------------------------
    */

        $fileName = $this->input->post('fileName');
        $path     = $this->input->post('path');
        $fullPath = $this->input->post('fullPath');
        $size     = $this->input->post('size');
        $is_image = $this->input->post('is_image');

        if (!empty($fileName)) {

            foreach ($fileName as $key => $name) {

                $upload_file[] = [
                    'fileName' => $name,
                    'path'     => $path[$key],
                    'fullPath' => $fullPath[$key],
                    'size'     => $size[$key],
                    'is_image' => $is_image[$key]
                ];
            }
        }

        /*
    ------------------------------------
    FILE REQUIRED CHECK
    ------------------------------------
    */

        if (empty($upload_file) && !empty($id)) {
            $existing_design = $this->db->where('id', $id)->get('tbl_client_two_d_design')->row();
            if (!empty($existing_design->upload_file)) {
                $upload_file = json_decode($existing_design->upload_file, true);
            }
        }

        if (empty($upload_file)) {

            set_message(
                'error',
                'Please upload at least one file.'
            );

            redirect($_SERVER['HTTP_REFERER']);
        }

        $n_data['upload_file'] = json_encode($upload_file);

        /*
    ------------------------------------
    LOOSE FURNITURE FILES (OPTIONAL)
    ------------------------------------
    */

        $loose_furniture_file = [];

        if ($is_loose_furniture !== 'No' && !empty($_FILES['loose_furniture_files']['name'][0])) {

            $l_files = $_FILES['loose_furniture_files'];

            for ($i = 0; $i < count($l_files['name']); $i++) {

                if ($l_files['error'][$i] != 0) {
                    continue;
                }

                // Size Validation
                if ($l_files['size'][$i] > $max_size) {

                    set_message(
                        'error',
                        $l_files['name'][$i] .
                            ' exceeds 40 MB size limit.'
                    );

                    redirect($_SERVER['HTTP_REFERER']);
                }

                $original_name = $l_files['name'][$i];

                $ext = strtolower(
                    pathinfo(
                        $original_name,
                        PATHINFO_EXTENSION
                    )
                );

                $allowed_ext = [
                    'jpg',
                    'jpeg',
                    'png',
                    'pdf',
                    'dwg',
                    'ppt',
                    'pptx'
                ];

                if (!in_array($ext, $allowed_ext)) {

                    set_message(
                        'error',
                        $original_name .
                            ' is not a valid file type.'
                    );

                    redirect($_SERVER['HTTP_REFERER']);
                }

                $new_name = time()
                    . '_'
                    . uniqid()
                    . '.'
                    . $ext;

                $uploaded = move_uploaded_file(
                    $l_files['tmp_name'][$i],
                    $target_path . $new_name
                );

                if (!$uploaded) {

                    set_message(
                        'error',
                        'Unable to upload : '
                            . $original_name
                    );

                    redirect($_SERVER['HTTP_REFERER']);
                }

                $loose_furniture_file[] = [
                    'fileName' => $new_name,
                    'path'     => 'uploads/' . $new_name,
                    'fullPath' => $target_path . $new_name,
                    'size'     => round(
                        $l_files['size'][$i] / 1024,
                        2
                    ),
                    'is_image' => in_array(
                        $ext,
                        ['jpg', 'jpeg', 'png']
                    ) ? 1 : 0
                ];
            }
        }

        /*
    ------------------------------------
    EXISTING LOOSE FURNITURE FILES (EDIT MODE)
    ------------------------------------
    */

        $loose_fileName = $this->input->post('loose_fileName');
        $loose_path     = $this->input->post('loose_path');
        $loose_fullPath = $this->input->post('loose_fullPath');
        $loose_size     = $this->input->post('loose_size');
        $loose_is_image = $this->input->post('loose_is_image');

        if (!empty($loose_fileName)) {

            foreach ($loose_fileName as $key => $name) {

                $loose_furniture_file[] = [
                    'fileName' => $name,
                    'path'     => $loose_path[$key],
                    'fullPath' => $loose_fullPath[$key],
                    'size'     => $loose_size[$key],
                    'is_image' => $loose_is_image[$key]
                ];
            }
        }

        if ($is_loose_furniture === 'No') {
            $n_data['loose_furniture_file'] = null;
        } else {
            if (empty($loose_furniture_file) && !empty($id)) {
                $existing_design = $this->db->where('id', $id)->get('tbl_client_two_d_design')->row();
                if (!empty($existing_design->loose_furniture_file)) {
                    $loose_furniture_file = json_decode($existing_design->loose_furniture_file, true);
                }
            }

            if (!empty($loose_furniture_file)) {
                $n_data['loose_furniture_file'] = json_encode($loose_furniture_file);
            }
        }

        /*
    ------------------------------------
    SAVE DATA
    ------------------------------------
    */

        $this->client_model->_table_name =
            'tbl_client_two_d_design';

        $this->client_model->_primary_key =
            'id';

        $result = $this->client_model->save(
            $n_data,
            $id
        );

        if (!$result) {

            set_message(
                'error',
                'Unable to save data.'
            );

            redirect($_SERVER['HTTP_REFERER']);
        }

        /*
    ------------------------------------
    SUCCESS
    ------------------------------------
    */

        set_message(
            'success',
            'Design uploaded successfully.'
        );

        if ($url == 'validation') {

            redirect(
                'admin/client/details/'
                    . $client_id .
                    '/validation'
            );
        } else {

            redirect(
                'admin/client/details/'
                    . $client_id .
                    '/2ddesign'
            );
        }
    }



    public function twoddesign_status()
    {
        if (!$this->input->post('design_id')) {
            set_message('error', 'Invalid Client');
            redirect('admin/client/manage_client');
        }
        $url   = $this->input->post('url');
        $design_id   = $this->input->post('design_id', true);
        $client_id   = $this->input->post('client_id', true);
        $uploaded_by = $this->input->post('uploaded_by', true);
        $remarks     = $this->input->post('remark');
        $status      = $this->input->post('status', true);

        $data = array(
            'status'              => $status,
            'status_approve_by'   => $this->session->userdata('user_id'),
            'status_approve_date' => date('Y-m-d H:i:s')
        );

        // =========================
        // 🔥 REMARK FILE UPLOAD
        // =========================
        if ($status == 'Reject') {

            $data['remark'] = $remarks;

            if (!empty($_FILES['remark_file']['name'])) {

                $target_path = getcwd() . "/uploads/";
                $file = $_FILES['remark_file'];

                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $allowed_ext = ['jpg', 'jpeg', 'png', 'pdf', 'dwg', 'ppt', 'pptx'];

                if (in_array($ext, $allowed_ext)) {

                    $new_name = time() . '_' . uniqid() . '.' . $ext;

                    if (move_uploaded_file($file['tmp_name'], $target_path . $new_name)) {

                        $data['remark_file'] = 'uploads/' . $new_name;
                    }
                }
            }
        } else {
            $data['remark'] = null;
            $data['remark_file'] = null;
        }

        // Clean empty
        foreach ($data as $key => $value) {
            if ($value === '' || $value === null) {
                unset($data[$key]);
            }
        }

        $this->db->where('id', $design_id);
        $update = $this->db->update('tbl_client_two_d_design', $data);

        if ($update) {

            $this->assign_permissions_to_users(
                $client_id,
                [$uploaded_by],
                'Designer',
                ['kt']
            );

            $this->assign_permissions_to_users(
                $client_id,
                [$uploaded_by],
                'Designer',
                ['kt_request_design']
            );

            // Send email to assigned Designer on QC observations / rejection in Pre or Post Validation Drawing
            $design = $this->db->where('id', $design_id)->get('tbl_client_two_d_design')->row();
            $is_validation_drawing = ($url == 'validation' || (!empty($design->design_style) && in_array($design->design_style, ['Pre Validation Design', 'Post Validation Design'])));

            if ($status == 'Reject' && $is_validation_drawing) {
                // 1. Fetch assigned designers for this client/project
                $assigned_designers = $this->db
                    ->select('t.user_id, a.fullname, u.email, t.member_profile')
                    ->from('tbl_client_assign_team t')
                    ->join('tbl_account_details a', 'a.user_id = t.user_id', 'left')
                    ->join('tbl_users u', 'u.user_id = t.user_id', 'left')
                    ->where('t.client_id', $client_id)
                    ->group_start()
                    ->where('t.member_profile', 'Designer')
                    ->or_where('t.member_profile', 'Interior Designer')
                    ->or_like('t.member_profile', 'Designer')
                    ->group_end()
                    ->get()
                    ->result();

                // 2. Fallback: check if member has designation matching 'Designer' (excluding Manager)
                if (empty($assigned_designers)) {
                    $assigned_designers = $this->db
                        ->select('t.user_id, a.fullname, u.email, t.member_profile')
                        ->from('tbl_client_assign_team t')
                        ->join('tbl_account_details a', 'a.user_id = t.user_id', 'left')
                        ->join('tbl_designations d', 'd.designations_id = a.designations_id', 'left')
                        ->join('tbl_users u', 'u.user_id = t.user_id', 'left')
                        ->where('t.client_id', $client_id)
                        ->like('d.designations', 'Designer')
                        ->not_like('d.designations', 'Manager')
                        ->get()
                        ->result();
                }

                // 3. Fallback: Design Manager assigned to project
                if (empty($assigned_designers)) {
                    $assigned_designers = $this->db
                        ->select('t.user_id, a.fullname, u.email, t.member_profile')
                        ->from('tbl_client_assign_team t')
                        ->join('tbl_account_details a', 'a.user_id = t.user_id', 'left')
                        ->join('tbl_users u', 'u.user_id = t.user_id', 'left')
                        ->where('t.client_id', $client_id)
                        ->where('t.member_profile', 'Design Manager')
                        ->get()
                        ->result();
                }

                // 4. Fallback: uploaded_by user if no team assignment exists
                if (empty($assigned_designers) && !empty($uploaded_by)) {
                    $uploader = $this->db
                        ->select('u.user_id, a.fullname, u.email')
                        ->from('tbl_users u')
                        ->join('tbl_account_details a', 'a.user_id = u.user_id', 'left')
                        ->where('u.user_id', $uploaded_by)
                        ->get()
                        ->row();
                    if (!empty($uploader)) {
                        $assigned_designers = [$uploader];
                    }
                }

                $client = $this->db
                    ->where('client_id', $client_id)
                    ->get('tbl_client')
                    ->row();

                $client_name = !empty($client->name) ? trim($client->name) : 'Client';
                $project_id  = !empty($client->client_sr_id) ? trim($client->client_sr_id) : ('HC' . $client_id);
                $mail_subject = "QC Observations Raised | " . $client_name . " – " . $project_id;

                $this->load->model('settings_model');

                $sent_emails = [];
                if (!empty($assigned_designers)) {
                    foreach ($assigned_designers as $designer_row) {
                        $designer_email = trim($designer_row->email ?? '');
                        if (empty($designer_email) || in_array($designer_email, $sent_emails)) {
                            continue;
                        }
                        $sent_emails[] = $designer_email;
                        $designer_name = !empty($designer_row->fullname) ? trim($designer_row->fullname) : 'Designer';

                        $mail_body = "Dear " . html_escape($designer_name) . ",<br><br>"
                            . "This is to inform you that the QC Team has reviewed the production file for " . html_escape($client_name) . " – " . html_escape($project_id) . " and has raised QC observations.<br><br>";

                        if (!empty($remarks)) {
                            $mail_body .= "<strong>QC Observations / Remarks:</strong> " . nl2br(html_escape($remarks)) . "<br><br>";
                        }

                        $mail_body .= "You are requested to review the QC points and acknowledge the same on CRM to proceed with the necessary corrections.<br><br>"
                            . "Action Required: Review and acknowledge QC observations on CRM.<br><br>"
                            . "Regards,";

                        $params = [
                            'recipient'       => $designer_email,
                            'subject'         => $mail_subject,
                            'message'         => $mail_body,
                            'resourceed_file' => (!empty($data['remark_file']) && file_exists(FCPATH . $data['remark_file'])) ? FCPATH . $data['remark_file'] : ''
                        ];
                        try {
                            $this->settings_model->send_email($params);
                        } catch (Exception $e) {
                            // Suppress mail error to ensure response completes
                        }

                        if (!empty($designer_row->user_id)) {
                            add_notification([
                                'to_user_id'   => $designer_row->user_id,
                                'from_user_id' => $this->session->userdata('user_id'),
                                'description'  => 'QC Team has raised observations for ' . $client_name . ' (' . $project_id . ').',
                                'link'         => 'admin/client/details/' . $client_id . '/validation',
                                'value'        => $mail_subject,
                            ]);
                        }
                    }
                }
            }

            set_message('success', 'Design Request submitted successfully');
        } else {
            set_message('error', 'Something went wrong, please try again');
        }

        if ($url == 'validation') {
            redirect('admin/client/details/' . $client_id . '/validation');
        } else {
            redirect('admin/client/details/' . $client_id . '/2ddesign');
        }
    }

    public function new_civil_drawing_after_kt($id = NULL)
    {
        $client_id   = $this->input->post('client_id', true);
        $design_type = $this->input->post('design_type', true) ?: 'Civil Design';

        if (empty($client_id)) {
            set_message('error', 'Invalid Client.');
            redirect($_SERVER['HTTP_REFERER']);
        }

        $n_data = [];
        $n_data['client_id']   = $client_id;
        $n_data['file_name']   = $this->input->post('file_name', true);
        $n_data['status']      = ($design_type == 'Civil Design') ? 'Approved' : 'Pending';
        $n_data['uploaded_by'] = $this->session->userdata('user_id');
        $n_data['design_type'] = $design_type;
        $n_data['upload_url']  = $this->input->post('upload_url', true);

        if (empty($id)) {
            $n_data['created_date'] = date('Y-m-d H:i:s');
        }
        $n_data['updated_date'] = date('Y-m-d H:i:s');

        $upload_file = [];
        $target_path = FCPATH . 'uploads/';

        if (!is_dir($target_path)) {
            mkdir($target_path, 0777, true);
        }

        if (!is_writable($target_path)) {
            set_message('error', 'Upload folder is not writable.');
            redirect($_SERVER['HTTP_REFERER']);
        }

        $max_size = 40 * 1024 * 1024; // 40 MB

        if (!empty($_FILES['design_files']['name'][0])) {
            $files = $_FILES['design_files'];
            for ($i = 0; $i < count($files['name']); $i++) {
                if ($files['error'][$i] != 0) {
                    set_message('error', 'Error uploading file : ' . $files['name'][$i]);
                    redirect($_SERVER['HTTP_REFERER']);
                }
                if ($files['size'][$i] > $max_size) {
                    set_message('error', $files['name'][$i] . ' exceeds 40 MB size limit.');
                    redirect($_SERVER['HTTP_REFERER']);
                }
                $original_name = $files['name'][$i];
                $ext = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
                $allowed_ext = ['jpg', 'jpeg', 'png', 'pdf', 'dwg', 'ppt', 'pptx'];
                if (!in_array($ext, $allowed_ext)) {
                    set_message('error', $original_name . ' is not a valid file type.');
                    redirect($_SERVER['HTTP_REFERER']);
                }
                $new_name = time() . '_' . uniqid() . '.' . $ext;
                $uploaded = move_uploaded_file($files['tmp_name'][$i], $target_path . $new_name);
                if (!$uploaded) {
                    set_message('error', 'Unable to upload : ' . $original_name);
                    redirect($_SERVER['HTTP_REFERER']);
                }
                $upload_file[] = [
                    'fileName' => $new_name,
                    'path'     => 'uploads/' . $new_name,
                    'fullPath' => $target_path . $new_name,
                    'size'     => round($files['size'][$i] / 1024, 2),
                    'is_image' => in_array($ext, ['jpg', 'jpeg', 'png']) ? 1 : 0
                ];
            }
        }

        // Existing files (edit mode)
        $fileName = $this->input->post('fileName');
        $path     = $this->input->post('path');
        $fullPath = $this->input->post('fullPath');
        $size     = $this->input->post('size');
        $is_image = $this->input->post('is_image');

        if (!empty($fileName)) {
            foreach ($fileName as $key => $name) {
                $upload_file[] = [
                    'fileName' => $name,
                    'path'     => $path[$key],
                    'fullPath' => $fullPath[$key],
                    'size'     => $size[$key],
                    'is_image' => $is_image[$key]
                ];
            }
        }

        if (empty($upload_file) && !empty($id)) {
            $existing_design = $this->db->where('id', $id)->get('tbl_client_civil_drawing_after_kt')->row();
            if (!empty($existing_design->upload_file)) {
                $upload_file = json_decode($existing_design->upload_file, true);
            }
        }

        if (empty($upload_file)) {
            set_message('error', 'Please upload at least one file.');
            redirect($_SERVER['HTTP_REFERER']);
        }

        $n_data['upload_file'] = json_encode($upload_file);

        $this->client_model->_table_name = 'tbl_client_civil_drawing_after_kt';
        $this->client_model->_primary_key = 'id';
        $result = $this->client_model->save($n_data, $id);

        if (!$result) {
            set_message('error', 'Unable to save data.');
            redirect($_SERVER['HTTP_REFERER']);
        }

        set_message('success', 'Civil Drawing after KT saved successfully.');
        redirect('admin/client/details/' . $client_id . '/2ddesign');
    }

    public function civil_drawing_after_kt_status()
    {
        if (!$this->input->post('design_id')) {
            set_message('error', 'Invalid Design');
            redirect('admin/client/manage_client');
        }
        $design_id   = $this->input->post('design_id', true);
        $client_id   = $this->input->post('client_id', true);
        $remarks     = $this->input->post('remark');
        $status      = $this->input->post('status', true);

        $data = array(
            'status'              => $status,
            'status_approve_by'   => $this->session->userdata('user_id'),
            'status_approve_date' => date('Y-m-d H:i:s')
        );

        if ($status == 'Reject') {
            $data['remark'] = $remarks;
            if (!empty($_FILES['remark_file']['name'])) {
                $target_path = getcwd() . "/uploads/";
                $file = $_FILES['remark_file'];
                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $allowed_ext = ['jpg', 'jpeg', 'png', 'pdf', 'dwg', 'ppt', 'pptx'];
                if (in_array($ext, $allowed_ext)) {
                    $new_name = time() . '_' . uniqid() . '.' . $ext;
                    if (move_uploaded_file($file['tmp_name'], $target_path . $new_name)) {
                        $data['remark_file'] = 'uploads/' . $new_name;
                    }
                }
            }
        } else {
            $data['remark'] = null;
            $data['remark_file'] = null;
        }

        foreach ($data as $key => $value) {
            if ($value === '' || $value === null) {
                unset($data[$key]);
            }
        }

        $this->db->where('id', $design_id);
        $update = $this->db->update('tbl_client_civil_drawing_after_kt', $data);

        if ($update) {
            set_message('success', 'Status updated successfully');
        } else {
            set_message('error', 'Something went wrong, please try again');
        }

        redirect('admin/client/details/' . $client_id . '/2ddesign');
    }



    public function assign_permissions_to_users($client_id, $user_ids = [], $profile = '', $permissions = [])
    {
        foreach ($user_ids as $user_id) {

            // team assign
            // $this->db->insert('tbl_client_assign_team', [
            //     'client_id'      => $client_id,
            //     'user_id'        => $user_id,
            //     'member_profile' => $profile,
            //     'created_date'   => date('Y-m-d H:i:s'),
            //     'updated_date'   => date('Y-m-d H:i:s'),
            //     'added_by'       => $this->session->userdata('user_id')
            // ]);

            // permissions
            foreach ($permissions as $perm) {

                $this->db->insert('operation_permissions', [
                    'client_id'     => $client_id,
                    'user_id'       => $user_id,
                    'profile'       => $profile,
                    'permission_key' => $perm,
                    'created_at'    => date('Y-m-d H:i:s')
                ]);
            }
        }

        return true;
    }


    public function three_ddesign_status()
    {
        // Security check
        if (!$this->input->post('design_id')) {
            set_message('error', 'Invalid Client');
            redirect('admin/client/manage_client');
        }

        $design_id = $this->input->post('design_id', true);
        $client_id = $this->input->post('client_id', true);
        $status    = $this->input->post('status');
        $remarks   = $this->input->post('remark');
        // Prepare update data
        $data = array(
            'status'                     => $this->input->post('status', true),
            'status_approve_by'               => $this->session->userdata('user_id'),
            'status_approve_date'               => date('Y-m-d H:i:s')
        );

        if ($status == 'Reject') {
            $data['remark'] = $remarks;
        } else {
            $data['remark'] = null;
        }


        // Remove empty values
        foreach ($data as $key => $value) {
            if ($value === '' || $value === null) {
                unset($data[$key]);
            }
        }

        // Update query
        $this->db->where('id', $design_id);
        $update = $this->db->update('tbl_client_three_d_design', $data);

        if ($update) {
            set_message('success', 'Design Request submitted successfully');
        } else {
            set_message('error', 'Something went wrong, please try again');
        }

        redirect($_SERVER['HTTP_REFERER']);
        //   redirect('admin/client/details/' . $client_id . '/2ddesign');

    }





    public function bom_status()
    {
        // Security check
        if (!$this->input->post('design_id')) {
            set_message('error', 'Invalid Client');
            redirect('admin/client/manage_client');
        }

        $design_id = $this->input->post('design_id', true);
        $client_id = $this->input->post('client_id', true);
        $status    = $this->input->post('status');
        $remarks   = $this->input->post('remark');

        // 👇 GET BOM DATA (IMPORTANT)
        $bom = $this->db->where('id', $design_id)->get('tbl_client_bom')->row();

        // 👇 CHECK CHILD OR PARENT
        if (!empty($bom->parent_bom_id)) {
            $status = 'Order Placed'; // Child
        } else {
            $status = 'Accepted'; // Parent
        }


        // Prepare update data
        $data = array(
            'status'                     => $this->input->post('status', true),
            'status_approve_by'               => $this->session->userdata('user_id'),
            'status_approve_date'               => date('Y-m-d H:i:s')
        );

        if ($status == 'Reject') {
            $data['remark'] = $remarks;
        } else {
            $data['remark'] = null;
        }


        // Remove empty values
        foreach ($data as $key => $value) {
            if ($value === '' || $value === null) {
                unset($data[$key]);
            }
        }

        // Update query
        $this->db->where('id', $design_id);
        $update = $this->db->update('tbl_client_bom', $data);

        if ($update) {


            $team_members = get_client_team_members($client_id);
            $allowed_roles = ['Project Coordinator', 'SPM', 'Factory Production Team'];

            foreach ($team_members as $member) {
                $role = $member->member_profile;
                $user_id = $member->user_id;
                if (!in_array($role, $allowed_roles)) {
                    continue;
                }
                if ($user_id == $this->session->userdata('user_id')) {
                    continue;
                }
                $client = $this->db
                    ->where('client_id', $client_id)
                    ->get('tbl_client')
                    ->row();


                $clientName = $client->name ?? 'N/A';
                $userName = $_SESSION['user_name'] ?? 'User';

                $subject =  $clientName . ' s' . $n_data['type'] . ' has been ' . $status;
                $message = 'Additional BOM for ' . $clientName . ' has been ' . $status;



                add_notification([
                    'to_user_id'   => $user_id,
                    'from_user_id' => $this->session->userdata('user_id'),
                    'description' =>  $message,
                    'link' => 'admin/client/details/' . $client_id . '/bom',
                    'value' => $message,
                ]);
                show_notification([$user_id]);
            }



            set_message('success', 'BOM Request submitted successfully');
        } else {
            set_message('error', 'Something went wrong, please try again');
        }

        redirect($_SERVER['HTTP_REFERER']);
        //   redirect('admin/client/details/' . $client_id . '/2ddesign');

    }



    public function purchase_request_status()
    {
        // Security check
        if (!$this->input->post('design_id')) {
            set_message('error', 'Invalid Client');
            redirect('admin/client/manage_client');
        }

        $design_id = $this->input->post('design_id', true);
        $client_id = $this->input->post('client_id', true);
        $status    = $this->input->post('status');
        $remarks   = $this->input->post('remark');
        // Prepare update data
        $data = array(
            'status'                  => $this->input->post('status', true),
            'status_approve_by'               => $this->session->userdata('user_id'),
            'status_approve_date'               => date('Y-m-d H:i:s')
        );

        if ($status == 'Reject') {
            $data['remark'] = $remarks;
        } else {
            $data['remark'] = null;
        }


        // Remove empty values
        foreach ($data as $key => $value) {
            if ($value === '' || $value === null) {
                unset($data[$key]);
            }
        }

        // Update query
        $this->db->where('id', $design_id);
        $update = $this->db->update('tbl_client_purchase', $data);

        // print_r($update);
        // exit();
        if ($update) {



            $team_members = get_client_team_members($client_id);
            $allowed_roles = ['Factory Store', 'Factory Production Team'];

            foreach ($team_members as $member) {
                $role = $member->member_profile;
                $user_id = $member->user_id;
                if (!in_array($role, $allowed_roles)) {
                    continue;
                }
                if ($user_id == $this->session->userdata('user_id')) {
                    continue;
                }
                $client = $this->db
                    ->where('client_id', $client_id)
                    ->get('tbl_client')
                    ->row();


                $clientName = $client->name ?? 'N/A';
                $userName = $_SESSION['user_name'] ?? 'User';
                $subject =  ' Order for ' . $clientName . ' has been placed for BOM';

                if ($status == 'Order Placed') {
                    $message = ' Order for ' . $clientName . ' has been placed for BOM';
                } else {
                    $message = 'Your on site purchase request for ' . $clientName . ' has been ' . $status;
                }



                add_notification([
                    'to_user_id'   => $user_id,
                    'from_user_id' => $this->session->userdata('user_id'),
                    'description' =>  $message,
                    'link' => 'admin/client/details/' . $client_id . '/on_site_purchase_request',
                    'value' => $message,
                ]);
                show_notification([$user_id]);
            }


            set_message('success', 'Purchase Request submitted successfully');
        } else {
            set_message('error', 'Something went wrong, please try again');
        }

        redirect($_SERVER['HTTP_REFERER']);
        //   redirect('admin/client/details/' . $client_id . '/2ddesign');

    }





    public function on_site_purchase_request_status_ajax()
    {
        $request_id = $this->input->post('request_id', true);
        $status     = $this->input->post('status', true);
        $remarks    = $this->input->post('approval_remarks', true);

        if (empty($request_id) || empty($status)) {
            echo json_encode(['success' => false, 'message' => 'Invalid Parameters']);
            return;
        }

        // Mandatory check: photos must be uploaded before receiving items
        if ($status == 'Recieved' || $status == 'Received') {
            $item_info = $this->db->where('id', $request_id)->get('tbl_client_on_site_purchase_request')->row();
            if (!empty($item_info->purchase_id)) {
                $purchase_chk = $this->db->where('id', $item_info->purchase_id)->get('tbl_client_on_site_purchase')->row();
                $chk_photos = (!empty($purchase_chk) && !empty($purchase_chk->upload_file)) ? json_decode($purchase_chk->upload_file, true) : [];
                if (empty($chk_photos) || !is_array($chk_photos) || count($chk_photos) === 0) {
                    echo json_encode([
                        'success' => false,
                        'message' => 'Uploading photos is mandatory! Please upload site photos first.'
                    ]);
                    return;
                }
            }
        }

        $user_id = $this->session->userdata('user_id');
        $approver_name = get_any_field('tbl_account_details', array('user_id' => $user_id), 'fullname');
        $approve_date_fmt = date('d M Y, h:i A');

        $data = array(
            'status'              => $status,
            'status_approve_by'   => $user_id,
            'status_approve_date' => date('Y-m-d H:i:s'),
            'approval_remarks'    => $remarks
        );

        $this->db->where('id', $request_id);
        $update = $this->db->update('tbl_client_on_site_purchase_request', $data);

        if ($update) {
            $parent_status = 'Pending';
            $item_info = $this->db->where('id', $request_id)->get('tbl_client_on_site_purchase_request')->row();

            if (!empty($item_info->purchase_id)) {
                $all_items = $this->db->where('purchase_id', $item_info->purchase_id)->get('tbl_client_on_site_purchase_request')->result();
                $received_count = 0;
                $reject_count = 0;
                $total_items = count($all_items);

                foreach ($all_items as $ai) {
                    if ($ai->status == 'Recieved' || $ai->status == 'Received') {
                        $received_count++;
                    } else if ($ai->status == 'Reject' || $ai->status == 'Rejected') {
                        $reject_count++;
                    }
                }

                if ($received_count == $total_items) {
                    $parent_status = 'Recieved';
                } else if ($reject_count == $total_items) {
                    $parent_status = 'Reject';
                } else if ($received_count > 0) {
                    $parent_status = 'Partially Received';
                }

                $this->db->where('id', $item_info->purchase_id)->update('tbl_client_on_site_purchase', array(
                    'status'              => $parent_status,
                    'status_approve_by'   => $user_id,
                    'status_approve_date' => date('Y-m-d H:i:s')
                ));
            }

            echo json_encode([
                'success'        => true,
                'status'         => true,
                'message'        => 'Item status updated successfully',
                'item_status'    => $status,
                'approver_name'  => $approver_name ?: 'User',
                'approve_date'   => $approve_date_fmt,
                'remarks'        => $remarks,
                'purchase_id'    => $item_info->purchase_id ?? 0,
                'parent_status'  => $parent_status
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Database update failed']);
        }
    }

    public function update_on_site_purchase_parent_status_ajax()
    {
        $purchase_id     = $this->input->post('purchase_id', true);
        $delivery_status = $this->input->post('delivery_status', true);
        if (empty($delivery_status)) {
            $delivery_status = $this->input->post('request_status', true);
        }

        if (empty($purchase_id) || empty($delivery_status)) {
            echo json_encode(['success' => false, 'message' => 'Invalid Parameters']);
            return;
        }

        // Mandatory check: photos must be uploaded before saving delivery status
        $purchase_chk = $this->db->where('id', $purchase_id)->get('tbl_client_on_site_purchase')->row();
        $chk_photos = (!empty($purchase_chk) && !empty($purchase_chk->upload_file)) ? json_decode($purchase_chk->upload_file, true) : [];
        if (empty($chk_photos) || !is_array($chk_photos) || count($chk_photos) === 0) {
            echo json_encode([
                'success' => false,
                'status'  => false,
                'message' => 'Uploading photos is mandatory! Please upload site photos before saving delivery status.'
            ]);
            return;
        }

        $user_id = $this->session->userdata('user_id');
        $approver_name = get_any_field('tbl_account_details', array('user_id' => $user_id), 'fullname');
        $approve_date_fmt = date('d M Y, h:i A');

        if ($delivery_status == 'Completed' || $delivery_status == 'Accept Full') {
            $this->db->where('id', $purchase_id)->update('tbl_client_on_site_purchase', array(
                'delivery_status'     => 'Completed',
                'status_approve_by'   => $user_id,
                'status_approve_date' => date('Y-m-d H:i:s')
            ));

            $this->db->where('purchase_id', $purchase_id)->update('tbl_client_on_site_purchase_request', array(
                'delivery_status'     => 'Completed'
            ));
        } else if ($delivery_status == 'Partial' || $delivery_status == 'Approve Partial') {
            $this->db->where('id', $purchase_id)->update('tbl_client_on_site_purchase', array(
                'delivery_status'     => 'Partial',
                'status_approve_by'   => $user_id,
                'status_approve_date' => date('Y-m-d H:i:s')
            ));

            $this->db->where('purchase_id', $purchase_id)->update('tbl_client_on_site_purchase_request', array(
                'delivery_status'     => 'Partial'
            ));
        } else if ($delivery_status == 'Accepted') {
            $this->db->where('id', $purchase_id)->update('tbl_client_on_site_purchase', array(
                'delivery_status'     => 'Accepted',
                'status_approve_by'   => $user_id,
                'status_approve_date' => date('Y-m-d H:i:s')
            ));

            $this->db->where('purchase_id', $purchase_id)->update('tbl_client_on_site_purchase_request', array(
                'delivery_status'     => 'Accepted'
            ));
        } else {
            $this->db->where('id', $purchase_id)->update('tbl_client_on_site_purchase', array(
                'delivery_status'     => 'Pending',
                'status_approve_by'   => $user_id,
                'status_approve_date' => date('Y-m-d H:i:s')
            ));

            $this->db->where('purchase_id', $purchase_id)->update('tbl_client_on_site_purchase_request', array(
                'delivery_status'     => 'Pending'
            ));
        }

        $purchase = $this->db->where('id', $purchase_id)->get('tbl_client_on_site_purchase')->row();
        $parent_approver_name = !empty($purchase->status_approve_by) ? get_any_field('tbl_account_details', array('user_id' => $purchase->status_approve_by), 'fullname') : '';
        $parent_approve_date = !empty($purchase->status_approve_date) ? date('d M Y, h:i A', strtotime($purchase->status_approve_date)) : '';

        $items = $this->db->where('purchase_id', $purchase_id)->order_by('id', 'ASC')->get('tbl_client_on_site_purchase_request')->result_array();
        foreach ($items as &$item_row) {
            $item_row['approver_name'] = !empty($item_row['status_approve_by']) ? get_any_field('tbl_account_details', array('user_id' => $item_row['status_approve_by']), 'fullname') : '';
        }

        $photos = !empty($purchase->upload_file) ? json_decode($purchase->upload_file, true) : [];

        $out_req_status = !empty($purchase->request_status) ? $purchase->request_status : $delivery_status;
        $out_del_status = !empty($purchase->delivery_status) ? $purchase->delivery_status : $delivery_status;

        echo json_encode([
            'success'            => true,
            'status'             => true,
            'message'            => 'Delivery status updated successfully',
            'delivery_status'    => $out_del_status,
            'request_status'     => $out_req_status,
            'purchase_id'        => $purchase_id,
            'items'              => $items,
            'photos'             => $photos,
            'status_approve_by'  => $purchase->status_approve_by ?? null,
            'approver_name'      => $parent_approver_name ?: $approver_name,
            'approve_date'       => $parent_approve_date ?: $approve_date_fmt
        ]);
    }

    public function on_site_purchase_item_order_ajax()
    {
        $item_id    = $this->input->post('item_id', true);
        $is_ordered = $this->input->post('is_ordered', true);

        if (empty($item_id)) {
            echo json_encode(['success' => false, 'message' => 'Invalid Parameters']);
            return;
        }

        $new_status = ($is_ordered == 1 || $is_ordered == '1' || $is_ordered == 'Ordered') ? 'Ordered' : 'Pending';

        // Mandatory check: photos must be uploaded before marking material as ordered/sent
        if ($new_status == 'Ordered') {
            $item_info = $this->db->where('id', $item_id)->get('tbl_client_on_site_purchase_request')->row();
            if (!empty($item_info->purchase_id)) {
                $purchase_chk = $this->db->where('id', $item_info->purchase_id)->get('tbl_client_on_site_purchase')->row();
                $chk_photos = (!empty($purchase_chk) && !empty($purchase_chk->upload_file)) ? json_decode($purchase_chk->upload_file, true) : [];
                if (empty($chk_photos) || !is_array($chk_photos) || count($chk_photos) === 0) {
                    echo json_encode([
                        'success' => false,
                        'message' => 'Uploading photos is mandatory! Please upload site photos before sending items.'
                    ]);
                    return;
                }
            }
        }

        $this->db->where('id', $item_id)->update('tbl_client_on_site_purchase_request', array(
            'status' => $new_status
        ));

        $item_info = $this->db->where('id', $item_id)->get('tbl_client_on_site_purchase_request')->row();
        $purchase_id = $item_info->purchase_id ?? 0;

        $calc_del_status = 'Pending';
        $items = [];
        if (!empty($purchase_id)) {
            $items = $this->db->where('purchase_id', $purchase_id)->order_by('id', 'ASC')->get('tbl_client_on_site_purchase_request')->result_array();
            $all_sent = !empty($items);
            $any_sent = false;
            foreach ($items as &$item_row) {
                $item_row['approver_name'] = !empty($item_row['status_approve_by']) ? get_any_field('tbl_account_details', array('user_id' => $item_row['status_approve_by']), 'fullname') : '';
                if (in_array($item_row['status'], ['Ordered', 'Recieved', 'Received'])) {
                    $any_sent = true;
                } else {
                    $all_sent = false;
                }
            }

            if ($all_sent) {
                $calc_del_status = 'Completed';
            } else if ($any_sent) {
                $calc_del_status = 'Partial';
            }

            $user_id = $this->session->userdata('user_id');
            $this->db->where('id', $purchase_id)->update('tbl_client_on_site_purchase', array(
                'delivery_status'     => $calc_del_status,
                'status_approve_by'   => $user_id,
                'status_approve_date' => date('Y-m-d H:i:s')
            ));

            $this->db->where('purchase_id', $purchase_id)->update('tbl_client_on_site_purchase_request', array(
                'delivery_status' => $calc_del_status
            ));
        }

        echo json_encode([
            'success'         => true,
            'item_id'         => $item_id,
            'status'          => $new_status,
            'purchase_id'     => $purchase_id,
            'delivery_status' => $calc_del_status,
            'items'           => $items
        ]);
    }

    public function accept_reject_purchase_request_ajax()
    {
        $purchase_id = $this->input->post('purchase_id', true);
        $action      = $this->input->post('action', true);
        $remark      = $this->input->post('remark', true);

        if (empty($purchase_id) || empty($action)) {
            echo json_encode(['success' => false, 'message' => 'Invalid Parameters']);
            return;
        }

        $user_id = $this->session->userdata('user_id');
        $approver_name = get_any_field('tbl_account_details', array('user_id' => $user_id), 'fullname');
        $approve_date_fmt = date('d M Y, h:i A');

        if ($action == 'accept' || $action == 'Accepted') {
            $this->db->where('id', $purchase_id)->update('tbl_client_on_site_purchase', array(
                'request_status'      => 'Accepted',
                'status'              => 'Approved',
                'status_approve_by'   => $user_id,
                'status_approve_date' => date('Y-m-d H:i:s'),
                'remark'              => $remark
            ));
            $req_status = 'Accepted';
        } else if ($action == 'accept_partial' || $action == 'Partial' || $action == 'approve_partial') {
            $this->db->where('id', $purchase_id)->update('tbl_client_on_site_purchase', array(
                'request_status'      => 'Partial',
                'status'              => 'Partially Approved',
                'status_approve_by'   => $user_id,
                'status_approve_date' => date('Y-m-d H:i:s'),
                'remark'              => $remark
            ));
            $req_status = 'Partial';
        } else if ($action == 'reject' || $action == 'Rejected') {
            $this->db->where('id', $purchase_id)->update('tbl_client_on_site_purchase', array(
                'request_status'      => 'Rejected',
                'status'              => 'Reject',
                'status_approve_by'   => $user_id,
                'status_approve_date' => date('Y-m-d H:i:s'),
                'remark'              => $remark
            ));

            $this->db->where('purchase_id', $purchase_id)->update('tbl_client_on_site_purchase_request', array(
                'status'              => 'Reject',
                'status_approve_by'   => $user_id,
                'status_approve_date' => date('Y-m-d H:i:s'),
                'approval_remarks'    => $remark
            ));
            $req_status = 'Rejected';
        }

        $purchase = $this->db->where('id', $purchase_id)->get('tbl_client_on_site_purchase')->row();
        $items = $this->db->where('purchase_id', $purchase_id)->order_by('id', 'ASC')->get('tbl_client_on_site_purchase_request')->result_array();
        foreach ($items as &$item_row) {
            $item_row['approver_name'] = !empty($item_row['status_approve_by']) ? get_any_field('tbl_account_details', array('user_id' => $item_row['status_approve_by']), 'fullname') : '';
        }
        $photos = !empty($purchase->upload_file) ? json_decode($purchase->upload_file, true) : [];

        echo json_encode([
            'success'        => true,
            'status'         => true,
            'message'        => 'Request updated successfully',
            'request_status' => $req_status,
            'purchase_id'    => $purchase_id,
            'remark'         => $remark,
            'approver_name'  => $approver_name ?: 'User',
            'approve_date'   => $approve_date_fmt,
            'items'          => $items,
            'photos'         => $photos
        ]);
    }

    public function upload_on_site_purchase_photos_ajax()
    {
        $purchase_id = $this->input->post('purchase_id', true);

        if (empty($purchase_id)) {
            echo json_encode(['success' => false, 'message' => 'Invalid Purchase ID']);
            return;
        }

        $purchase = $this->db->where('id', $purchase_id)->get('tbl_client_on_site_purchase')->row();
        if (!$purchase) {
            echo json_encode(['success' => false, 'message' => 'Purchase Request not found']);
            return;
        }

        $existing_files = [];
        if (!empty($purchase->upload_file)) {
            $decoded = json_decode($purchase->upload_file, true);
            if (is_array($decoded)) {
                $existing_files = $decoded;
            }
        }

        $uploaded_count = 0;
        $target_dir = getcwd() . "/uploads/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        if (!empty($_FILES['photos']['name'])) {
            $files_count = is_array($_FILES['photos']['name']) ? count($_FILES['photos']['name']) : 1;

            if (is_array($_FILES['photos']['name'])) {
                for ($i = 0; $i < $files_count; $i++) {
                    if ($_FILES['photos']['error'][$i] == 0) {
                        $tmp_name = $_FILES['photos']['tmp_name'][$i];
                        $orig_name = $_FILES['photos']['name'][$i];
                        $file_ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));

                        $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf'];
                        if (!in_array($file_ext, $allowed_exts)) {
                            continue;
                        }

                        $new_filename = 'ospr_' . $purchase_id . '_' . time() . '_' . rand(100, 999) . '.' . $file_ext;
                        $dest_path = $target_dir . $new_filename;

                        if (move_uploaded_file($tmp_name, $dest_path)) {
                            $is_image = in_array($file_ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                            $existing_files[] = [
                                'fileName' => $new_filename,
                                'path'     => 'uploads/' . $new_filename,
                                'fullPath' => $dest_path,
                                'ext'      => '.' . $file_ext,
                                'is_image' => $is_image,
                                'date'     => date('d M Y, h:i A')
                            ];
                            $uploaded_count++;
                        }
                    }
                }
            } else {
                if ($_FILES['photos']['error'] == 0) {
                    $tmp_name = $_FILES['photos']['tmp_name'];
                    $orig_name = $_FILES['photos']['name'];
                    $file_ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));

                    $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf'];
                    if (in_array($file_ext, $allowed_exts)) {
                        $new_filename = 'ospr_' . $purchase_id . '_' . time() . '_' . rand(100, 999) . '.' . $file_ext;
                        $dest_path = $target_dir . $new_filename;

                        if (move_uploaded_file($tmp_name, $dest_path)) {
                            $is_image = in_array($file_ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                            $existing_files[] = [
                                'fileName' => $new_filename,
                                'path'     => 'uploads/' . $new_filename,
                                'fullPath' => $dest_path,
                                'ext'      => '.' . $file_ext,
                                'is_image' => $is_image,
                                'date'     => date('d M Y, h:i A')
                            ];
                            $uploaded_count++;
                        }
                    }
                }
            }
        }

        if ($uploaded_count > 0) {
            $this->db->where('id', $purchase_id)->update('tbl_client_on_site_purchase', [
                'upload_file'  => json_encode($existing_files),
                'updated_date' => date('Y-m-d H:i:s')
            ]);

            echo json_encode([
                'success'        => true,
                'status'         => true,
                'message'        => $uploaded_count . ' photo(s) uploaded successfully',
                'uploaded_count' => $uploaded_count,
                'photos'         => $existing_files,
                'purchase_id'    => $purchase_id
            ]);
        } else {
            echo json_encode([
                'success'        => false,
                'status'         => false,
                'message'        => 'No valid photos were uploaded. Allowed formats: jpg, jpeg, png, gif, webp, pdf.',
                'uploaded_count' => 0,
                'photos'         => $existing_files,
                'purchase_id'    => $purchase_id
            ]);
        }
    }

    public function delete_on_site_purchase_photo_ajax()
    {
        $purchase_id = $this->input->post('purchase_id', true);
        $file_name   = $this->input->post('file_name', true);

        if (empty($purchase_id) || empty($file_name)) {
            echo json_encode(['success' => false, 'message' => 'Invalid Parameters']);
            return;
        }

        $purchase = $this->db->where('id', $purchase_id)->get('tbl_client_on_site_purchase')->row();
        if (!$purchase || empty($purchase->upload_file)) {
            echo json_encode(['success' => false, 'message' => 'Purchase Request or files not found']);
            return;
        }

        $files = json_decode($purchase->upload_file, true);
        $updated_files = [];

        if (is_array($files)) {
            foreach ($files as $f) {
                if ($f['fileName'] === $file_name) {
                    if (!empty($f['fullPath']) && file_exists($f['fullPath'])) {
                        @unlink($f['fullPath']);
                    }
                } else {
                    $updated_files[] = $f;
                }
            }
        }

        $this->db->where('id', $purchase_id)->update('tbl_client_on_site_purchase', [
            'upload_file' => !empty($updated_files) ? json_encode($updated_files) : NULL
        ]);

        echo json_encode([
            'success'     => true,
            'status'      => true,
            'message'     => 'Photo deleted successfully',
            'photos'      => $updated_files,
            'purchase_id' => $purchase_id
        ]);
    }

    public function get_on_site_purchase_dispatch_ajax()
    {
        $purchase_id = $this->input->post('purchase_id', true);
        if (empty($purchase_id)) {
            echo json_encode(['success' => false, 'message' => 'Invalid Purchase ID']);
            return;
        }

        $purchase = $this->db->where('id', $purchase_id)->get('tbl_client_on_site_purchase')->row();
        if (!$purchase) {
            echo json_encode(['success' => false, 'message' => 'Purchase request not found']);
            return;
        }

        $dispatch = $this->db->where('purchase_id', $purchase_id)->order_by('id', 'DESC')->get('tbl_client_on_site_purchase_dispatch')->row();

        $this->load->helper('permission_helper');
        $user_type = $this->session->userdata('user_type');
        $disp_role = $this->_resolve_dispatcher_role();
        $can_site_dispatch = ($user_type == 1 || $disp_role === 'site_dispatcher' || (empty($disp_role) && check_permission('site_dispatch')));
        $can_field_dispatch = ($user_type == 1 || $disp_role === 'field_dispatcher' || (empty($disp_role) && (check_permission('field_dispatch') || check_permission('site_dispatch'))));

        $dispatch_data = null;
        if ($dispatch) {
            $dispatched_by_name = !empty($dispatch->dispatched_by) ? get_any_field('tbl_account_details', array('user_id' => $dispatch->dispatched_by), 'fullname') : '';
            $site_by_name       = !empty($dispatch->site_dispatch_by) ? get_any_field('tbl_account_details', array('user_id' => $dispatch->site_dispatch_by), 'fullname') : '';
            $field_by_name      = !empty($dispatch->field_dispatch_by) ? get_any_field('tbl_account_details', array('user_id' => $dispatch->field_dispatch_by), 'fullname') : '';

            $dispatch_photos = !empty($dispatch->dispatch_photos) ? json_decode($dispatch->dispatch_photos, true) : [];
            $field_photos    = !empty($dispatch->field_dispatch_photos) ? json_decode($dispatch->field_dispatch_photos, true) : [];

            $dispatch_data = [
                'id'                     => $dispatch->id,
                'purchase_id'            => $dispatch->purchase_id,
                'no_of_boxes'            => $dispatch->no_of_boxes,
                'dispatch_photos'        => is_array($dispatch_photos) ? $dispatch_photos : [],
                'dispatch_remarks'       => $dispatch->dispatch_remarks,
                'dispatched_by'          => $dispatch->dispatched_by,
                'dispatched_by_name'     => $dispatched_by_name,
                'dispatched_date'        => !empty($dispatch->dispatched_date) ? date('d M Y, h:i A', strtotime($dispatch->dispatched_date)) : '',
                'site_dispatch_status'   => $dispatch->site_dispatch_status ?: 'Pending',
                'site_dispatch_by'       => $dispatch->site_dispatch_by,
                'site_dispatch_by_name'  => $site_by_name,
                'site_dispatch_date'     => !empty($dispatch->site_dispatch_date) ? date('d M Y, h:i A', strtotime($dispatch->site_dispatch_date)) : '',
                'site_dispatch_remark'   => $dispatch->site_dispatch_remark,
                'field_dispatch_status'  => $dispatch->field_dispatch_status ?: 'Pending',
                'field_dispatch_by'      => $dispatch->field_dispatch_by,
                'field_dispatch_by_name' => $field_by_name,
                'field_dispatch_date'    => !empty($dispatch->field_dispatch_date) ? date('d M Y, h:i A', strtotime($dispatch->field_dispatch_date)) : '',
                'field_dispatch_remark'  => $dispatch->field_dispatch_remark,
                'field_dispatch_photos'  => is_array($field_photos) ? $field_photos : [],
                'overall_status'         => $dispatch->overall_status ?: 'Dispatched'
            ];
        }

        echo json_encode([
            'success'            => true,
            'purchase_id'        => $purchase_id,
            'purchase_no'        => !empty($purchase->purchase_no) ? $purchase->purchase_no : 'OSPR-' . sprintf('%04d', $purchase_id),
            'has_dispatch'       => !empty($dispatch_data),
            'dispatch'           => $dispatch_data,
            'can_site_dispatch'  => $can_site_dispatch,
            'can_field_dispatch' => $can_field_dispatch
        ]);
    }

    public function save_on_site_purchase_dispatch_ajax()
    {
        $purchase_id = $this->input->post('purchase_id', true);
        $no_of_boxes = intval($this->input->post('no_of_boxes', true));
        $remarks     = $this->input->post('dispatch_remarks', true);

        if (empty($purchase_id)) {
            echo json_encode(['success' => false, 'message' => 'Invalid Purchase ID']);
            return;
        }

        if ($no_of_boxes <= 0) {
            echo json_encode(['success' => false, 'message' => 'Please enter a valid number of boxes (minimum 1).']);
            return;
        }

        $purchase = $this->db->where('id', $purchase_id)->get('tbl_client_on_site_purchase')->row();
        if (!$purchase) {
            echo json_encode(['success' => false, 'message' => 'Purchase request not found']);
            return;
        }

        $user_id = $this->session->userdata('user_id');

        // Check if existing record exists
        $existing = $this->db->where('purchase_id', $purchase_id)->get('tbl_client_on_site_purchase_dispatch')->row();
        $uploaded_files = [];
        if ($existing && !empty($existing->dispatch_photos)) {
            $decoded = json_decode($existing->dispatch_photos, true);
            if (is_array($decoded)) {
                $uploaded_files = $decoded;
            }
        }

        // Upload any attached photos
        $target_dir = getcwd() . "/uploads/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        if (!empty($_FILES['dispatch_photos']['name'])) {
            $files_count = is_array($_FILES['dispatch_photos']['name']) ? count($_FILES['dispatch_photos']['name']) : 1;
            if (is_array($_FILES['dispatch_photos']['name'])) {
                for ($i = 0; $i < $files_count; $i++) {
                    if ($_FILES['dispatch_photos']['error'][$i] == 0) {
                        $tmp_name = $_FILES['dispatch_photos']['tmp_name'][$i];
                        $orig_name = $_FILES['dispatch_photos']['name'][$i];
                        $file_ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));

                        $allowed_exts = $this->_get_dispatch_media_extensions(true);
                        if (!in_array($file_ext, $allowed_exts, true)) continue;

                        $new_filename = 'osp_disp_' . $purchase_id . '_' . time() . '_' . rand(100, 999) . '.' . $file_ext;
                        $dest_path = $target_dir . $new_filename;

                        if (move_uploaded_file($tmp_name, $dest_path)) {
                            $uploaded_files[] = [
                                'fileName' => $new_filename,
                                'path'     => 'uploads/' . $new_filename,
                                'ext'      => '.' . $file_ext,
                                'is_image' => $this->_is_dispatch_image_ext($file_ext) ? 1 : 0,
                                'is_video' => $this->_is_dispatch_video_ext($file_ext) ? 1 : 0,
                                'date'     => date('d M Y, h:i A')
                            ];
                        }
                    }
                }
            } else if ($_FILES['dispatch_photos']['error'] == 0) {
                $tmp_name = $_FILES['dispatch_photos']['tmp_name'];
                $orig_name = $_FILES['dispatch_photos']['name'];
                $file_ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
                $allowed_exts = $this->_get_dispatch_media_extensions(true);
                if (in_array($file_ext, $allowed_exts, true)) {
                    $new_filename = 'osp_disp_' . $purchase_id . '_' . time() . '_' . rand(100, 999) . '.' . $file_ext;
                    $dest_path = $target_dir . $new_filename;
                    if (move_uploaded_file($tmp_name, $dest_path)) {
                        $uploaded_files[] = [
                            'fileName' => $new_filename,
                            'path'     => 'uploads/' . $new_filename,
                            'ext'      => '.' . $file_ext,
                            'is_image' => $this->_is_dispatch_image_ext($file_ext) ? 1 : 0,
                            'is_video' => $this->_is_dispatch_video_ext($file_ext) ? 1 : 0,
                            'date'     => date('d M Y, h:i A')
                        ];
                    }
                }
            }
        }

        $dispatch_record = [
            'purchase_id'          => $purchase_id,
            'client_id'            => $purchase->client_id,
            'no_of_boxes'          => $no_of_boxes,
            'dispatch_photos'      => json_encode($uploaded_files),
            'dispatch_remarks'     => $remarks,
            'dispatched_by'        => $user_id,
            'dispatched_date'      => date('Y-m-d H:i:s'),
            'site_dispatch_status' => 'Pending',
            'overall_status'       => 'Dispatched'
        ];

        if ($existing) {
            $this->db->where('id', $existing->id)->update('tbl_client_on_site_purchase_dispatch', $dispatch_record);
        } else {
            $this->db->insert('tbl_client_on_site_purchase_dispatch', $dispatch_record);
        }

        $this->db->where('id', $purchase_id)->update('tbl_client_on_site_purchase', [
            'dispatch_status' => 'Dispatched'
        ]);

        echo json_encode([
            'success'        => true,
            'message'        => 'Dispatch initiated successfully!',
            'purchase_id'    => $purchase_id,
            'overall_status' => 'Dispatched'
        ]);
    }

    public function site_dispatch_action_ajax()
    {
        $this->load->helper('permission_helper');
        $user_type = $this->session->userdata('user_type');
        $disp_role = $this->_resolve_dispatcher_role();
        if ($user_type != 1 && $disp_role !== 'site_dispatcher' && !(empty($disp_role) && check_permission('site_dispatch'))) {
            echo json_encode(['success' => false, 'message' => 'Permission Denied: Site Dispatch permission required.']);
            return;
        }

        $purchase_id = $this->input->post('purchase_id', true);
        $action      = $this->input->post('action', true); // 'accept' or 'reject'
        $remark      = trim($this->input->post('remark', true));

        if (empty($purchase_id) || empty($action)) {
            echo json_encode(['success' => false, 'message' => 'Invalid Parameters']);
            return;
        }

        if ($action == 'reject' && empty($remark)) {
            echo json_encode(['success' => false, 'message' => 'Remark is required in case of rejection.']);
            return;
        }

        $dispatch = $this->db->where('purchase_id', $purchase_id)->get('tbl_client_on_site_purchase_dispatch')->row();
        if (!$dispatch) {
            echo json_encode(['success' => false, 'message' => 'Dispatch record not found. Please initiate dispatch first.']);
            return;
        }

        $user_id = $this->session->userdata('user_id');
        $approver_name = get_any_field('tbl_account_details', array('user_id' => $user_id), 'fullname');

        if ($action == 'accept') {
            $site_status = 'Accepted';
            $overall_status = 'Processed to Field Dispatcher';
            $field_status = 'Pending';
        } else {
            $site_status = 'Rejected';
            $overall_status = 'Site Dispatch Rejected';
            $field_status = 'Rejected';
        }

        $update_data = [
            'site_dispatch_status'  => $site_status,
            'site_dispatch_by'      => $user_id,
            'site_dispatch_date'    => date('Y-m-d H:i:s'),
            'site_dispatch_remark'  => $remark,
            'field_dispatch_status' => $field_status,
            'overall_status'        => $overall_status
        ];

        $this->db->where('id', $dispatch->id)->update('tbl_client_on_site_purchase_dispatch', $update_data);
        $this->db->where('id', $purchase_id)->update('tbl_client_on_site_purchase', [
            'dispatch_status' => $overall_status
        ]);

        echo json_encode([
            'success'              => true,
            'message'              => ($action == 'accept') ? 'Dispatch processed to Field Dispatcher successfully!' : 'Dispatch rejected successfully.',
            'site_dispatch_status' => $site_status,
            'overall_status'       => $overall_status,
            'approver_name'        => $approver_name,
            'approve_date'         => date('d M Y, h:i A'),
            'remark'               => $remark
        ]);
    }

    public function field_dispatch_action_ajax()
    {
        $this->load->helper('permission_helper');
        $user_type = $this->session->userdata('user_type');
        $disp_role = $this->_resolve_dispatcher_role();
        if ($user_type != 1 && $disp_role !== 'field_dispatcher' && !(empty($disp_role) && (check_permission('field_dispatch') || check_permission('site_dispatch')))) {
            echo json_encode(['success' => false, 'message' => 'Permission Denied: Field Dispatch permission required.']);
            return;
        }

        $purchase_id = $this->input->post('purchase_id', true);
        $action      = $this->input->post('action', true); // 'accept', 'reject', or 'received'
        $remark      = trim($this->input->post('remark', true));

        if (empty($purchase_id) || empty($action)) {
            echo json_encode(['success' => false, 'message' => 'Invalid Parameters']);
            return;
        }

        if ($action == 'reject' && empty($remark)) {
            echo json_encode(['success' => false, 'message' => 'Remark is required in case of rejection.']);
            return;
        }

        $dispatch = $this->db->where('purchase_id', $purchase_id)->get('tbl_client_on_site_purchase_dispatch')->row();
        if (!$dispatch) {
            echo json_encode(['success' => false, 'message' => 'Dispatch record not found.']);
            return;
        }

        $user_id = $this->session->userdata('user_id');
        $approver_name = get_any_field('tbl_account_details', array('user_id' => $user_id), 'fullname');

        // Handle field photo uploads if any
        $field_photos = !empty($dispatch->field_dispatch_photos) ? json_decode($dispatch->field_dispatch_photos, true) : [];
        if (!is_array($field_photos)) $field_photos = [];

        $target_dir = getcwd() . "/uploads/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        if (!empty($_FILES['field_photos']['name'])) {
            $files_count = is_array($_FILES['field_photos']['name']) ? count($_FILES['field_photos']['name']) : 1;
            if (is_array($_FILES['field_photos']['name'])) {
                for ($i = 0; $i < $files_count; $i++) {
                    if ($_FILES['field_photos']['error'][$i] == 0) {
                        $tmp_name = $_FILES['field_photos']['tmp_name'][$i];
                        $orig_name = $_FILES['field_photos']['name'][$i];
                        $file_ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));

                        $allowed_exts = $this->_get_dispatch_media_extensions(true);
                        if (!in_array($file_ext, $allowed_exts, true)) continue;

                        $new_filename = 'osp_field_' . $purchase_id . '_' . time() . '_' . rand(100, 999) . '.' . $file_ext;
                        $dest_path = $target_dir . $new_filename;

                        if (move_uploaded_file($tmp_name, $dest_path)) {
                            $field_photos[] = [
                                'fileName' => $new_filename,
                                'path'     => 'uploads/' . $new_filename,
                                'ext'      => '.' . $file_ext,
                                'is_image' => $this->_is_dispatch_image_ext($file_ext) ? 1 : 0,
                                'is_video' => $this->_is_dispatch_video_ext($file_ext) ? 1 : 0,
                                'date'     => date('d M Y, h:i A')
                            ];
                        }
                    }
                }
            } else if ($_FILES['field_photos']['error'] == 0) {
                $tmp_name = $_FILES['field_photos']['tmp_name'];
                $orig_name = $_FILES['field_photos']['name'];
                $file_ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
                $allowed_exts = $this->_get_dispatch_media_extensions(true);
                if (in_array($file_ext, $allowed_exts, true)) {
                    $new_filename = 'osp_field_' . $purchase_id . '_' . time() . '_' . rand(100, 999) . '.' . $file_ext;
                    $dest_path = $target_dir . $new_filename;
                    if (move_uploaded_file($tmp_name, $dest_path)) {
                        $field_photos[] = [
                            'fileName' => $new_filename,
                            'path'     => 'uploads/' . $new_filename,
                            'ext'      => '.' . $file_ext,
                            'is_image' => $this->_is_dispatch_image_ext($file_ext) ? 1 : 0,
                            'is_video' => $this->_is_dispatch_video_ext($file_ext) ? 1 : 0,
                            'date'     => date('d M Y, h:i A')
                        ];
                    }
                }
            }
        }

        if ($action == 'accept') {
            $field_status = 'Accepted';
            $overall_status = 'Field Dispatch Accepted';
        } else if ($action == 'received') {
            $field_status = 'Received';
            $overall_status = 'Received';
        } else {
            $field_status = 'Rejected';
            $overall_status = 'Field Dispatch Rejected';
        }

        $update_data = [
            'field_dispatch_status' => $field_status,
            'field_dispatch_by'     => $user_id,
            'field_dispatch_date'   => date('Y-m-d H:i:s'),
            'field_dispatch_remark' => $remark,
            'field_dispatch_photos' => json_encode($field_photos),
            'overall_status'        => $overall_status
        ];

        $this->db->where('id', $dispatch->id)->update('tbl_client_on_site_purchase_dispatch', $update_data);

        $main_update = ['dispatch_status' => $overall_status];
        if ($action == 'received') {
            $main_update['delivery_status'] = 'Completed';
        }
        $this->db->where('id', $purchase_id)->update('tbl_client_on_site_purchase', $main_update);

        echo json_encode([
            'success'               => true,
            'message'               => 'Field dispatch request updated successfully!',
            'field_dispatch_status' => $field_status,
            'overall_status'        => $overall_status,
            'approver_name'         => $approver_name,
            'approve_date'          => date('d M Y, h:i A'),
            'remark'                => $remark,
            'field_photos'          => $field_photos
        ]);
    }

    public function on_site_purchase_request_status()
    {
        // Security check
        if (!$this->input->post('design_id')) {
            set_message('error', 'Invalid Client');
            redirect('admin/client/manage_client');
        }

        $design_id = $this->input->post('design_id', true);
        $client_id = $this->input->post('client_id', true);
        $status    = $this->input->post('status', true);
        $remarks   = $this->input->post('remark', true);

        // Prepare update data
        $data = array(
            'status'              => $status,
            'status_approve_by'   => $this->session->userdata('user_id'),
            'status_approve_date' => date('Y-m-d H:i:s')
        );

        if ($status == 'Reject') {
            $data['remark'] = $remarks;
        } else {
            $data['remark'] = null;
        }

        // Remove empty values
        foreach ($data as $key => $value) {
            if ($value === '' || $value === null) {
                unset($data[$key]);
            }
        }

        // Update query
        $this->db->where('id', $design_id);
        $update = $this->db->update('tbl_client_on_site_purchase', $data);

        if ($update) {
            $team_members = get_client_team_members($client_id);
            $allowed_roles = ['SPM', 'Project Manager', 'Supervisor'];

            foreach ($team_members as $member) {
                $role = $member->member_profile;
                $user_id = $member->user_id;
                if (!in_array($role, $allowed_roles)) {
                    continue;
                }
                if ($user_id == $this->session->userdata('user_id')) {
                    continue;
                }
                $client = $this->db->where('client_id', $client_id)->get('tbl_client')->row();
                $clientName = $client->name ?? 'N/A';

                if (!empty($remarks)) {
                    $message = 'Your on site purchase request for ' . $clientName . ' has been ' . $status . ' (Remarks: ' . $remarks . ')';
                } else {
                    $message = 'Your on site purchase request for ' . $clientName . ' has been ' . $status;
                }

                add_notification([
                    'to_user_id'   => $user_id,
                    'from_user_id' => $this->session->userdata('user_id'),
                    'description'  => $message,
                    'link'         => 'admin/client/details/' . $client_id . '/on_site_purchase_request',
                    'value'        => $message,
                ]);
                show_notification([$user_id]);
            }

            set_message('success', 'Purchase Request status updated successfully');
        } else {
            set_message('error', 'Something went wrong, please try again');
        }

        redirect($_SERVER['HTTP_REFERER']);
    }





    /**
     * Ensure media proof and Field Dispatcher Check workflow columns exist on tbl_client_dispatch.
     */
    private function _ensure_dispatch_item_workflow_columns()
    {
        if (!$this->db->table_exists('tbl_client_dispatch')) {
            return;
        }
        if ($this->db->table_exists('tbl_client') && !$this->db->field_exists('allow_extended_dispatch_lots', 'tbl_client')) {
            $this->db->query("ALTER TABLE `tbl_client` ADD COLUMN `allow_extended_dispatch_lots` TINYINT(1) NOT NULL DEFAULT 0");
        }
        $columns = [
            'modular_type'          => "ALTER TABLE `tbl_client_dispatch` ADD COLUMN `modular_type` varchar(20) DEFAULT NULL AFTER `file_name`",
            'parent_query_id'       => "ALTER TABLE `tbl_client_dispatch` ADD COLUMN `parent_query_id` int DEFAULT NULL AFTER `modular_type`",
            'approve_media'         => "ALTER TABLE `tbl_client_dispatch` ADD COLUMN `approve_media` longtext DEFAULT NULL AFTER `remark`",
            'field_dispatch_status' => "ALTER TABLE `tbl_client_dispatch` ADD COLUMN `field_dispatch_status` varchar(50) DEFAULT 'Pending' AFTER `approve_media`",
            'field_dispatch_remark' => "ALTER TABLE `tbl_client_dispatch` ADD COLUMN `field_dispatch_remark` text DEFAULT NULL AFTER `field_dispatch_status`",
            'field_dispatch_media'  => "ALTER TABLE `tbl_client_dispatch` ADD COLUMN `field_dispatch_media` longtext DEFAULT NULL AFTER `field_dispatch_remark`",
            'field_dispatch_by'     => "ALTER TABLE `tbl_client_dispatch` ADD COLUMN `field_dispatch_by` int DEFAULT NULL AFTER `field_dispatch_media`",
            'field_dispatch_at'     => "ALTER TABLE `tbl_client_dispatch` ADD COLUMN `field_dispatch_at` datetime DEFAULT NULL AFTER `field_dispatch_by`",
            'received_media'        => "ALTER TABLE `tbl_client_dispatch` ADD COLUMN `received_media` longtext DEFAULT NULL AFTER `recived_date`",
        ];
        foreach ($columns as $col => $sql) {
            if (!$this->db->field_exists($col, 'tbl_client_dispatch')) {
                $this->db->query($sql);
            }
        }
    }

    /**
     * Async AJAX endpoint to upload proof photo/video for Dispatch Item workflow steps with upload progress.
     */
    public function upload_dispatch_item_step_media()
    {
        header('Content-Type: application/json');
        $this->load->helper('permission_helper');
        $user_type = $this->session->userdata('user_type');

        $client_id = (int)$this->input->post('client_id', true);
        $design_id = (int)$this->input->post('design_id', true);
        $step      = trim((string)$this->input->post('step', true));

        $step_perms = [
            'approve'     => 'dispatch_item_approve_request',
            'field_check' => 'dispatch_item_field_check',
            'status'      => 'dispatch_item_status',
        ];
        if (!isset($step_perms[$step])) {
            $this->output->set_status_header(400);
            echo json_encode(['status' => 'error', 'message' => 'Invalid workflow step specified.']);
            return;
        }
        if ($user_type != 1 && !(function_exists('check_permission') && check_permission($step_perms[$step]))) {
            $this->output->set_status_header(403);
            echo json_encode(['status' => 'error', 'message' => 'Permission denied for media upload in this step.']);
            return;
        }
        if ($client_id <= 0 || $design_id <= 0) {
            $this->output->set_status_header(400);
            echo json_encode(['status' => 'error', 'message' => 'Invalid client or dispatch item ID.']);
            return;
        }

        $this->_ensure_dispatch_item_workflow_columns();
        $row = $this->db->where('id', $design_id)->where('client_id', $client_id)->get('tbl_client_dispatch')->row();
        if (empty($row)) {
            $this->output->set_status_header(404);
            echo json_encode(['status' => 'error', 'message' => 'Dispatch item not found.']);
            return;
        }
        if ($step === 'approve' && !empty($row->status) && in_array($row->status, ['Approved', 'Reject'], true)) {
            $this->output->set_status_header(400);
            echo json_encode(['status' => 'error', 'message' => 'Accept / Reject action has already been performed and is locked.']);
            return;
        }
        if ($step === 'field_check' && $row->status !== 'Approved') {
            $this->output->set_status_header(400);
            echo json_encode(['status' => 'error', 'message' => 'Dispatch item must be Accepted before Field Dispatcher Check.']);
            return;
        }
        if ($step === 'field_check' && !empty($row->field_dispatch_status) && $row->field_dispatch_status === 'Field Dispatched') {
            $this->output->set_status_header(400);
            echo json_encode(['status' => 'error', 'message' => 'Field Dispatcher Check has already been completed and is locked.']);
            return;
        }
        if ($step === 'status') {
            $field_status = !empty($row->field_dispatch_status) ? $row->field_dispatch_status : 'Pending';
            if ($row->status !== 'Approved' || $field_status !== 'Field Dispatched') {
                $this->output->set_status_header(400);
                echo json_encode(['status' => 'error', 'message' => 'Please complete Accept Request and Field Dispatcher Check first.']);
                return;
            }
            if (!empty($row->is_recived) && (int)$row->is_recived === 1) {
                $this->output->set_status_header(400);
                echo json_encode(['status' => 'error', 'message' => 'Dispatch Status is already marked Received and is locked.']);
                return;
            }
        }

        $allowed_exts  = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'];
        $invalid_files = [];
        $uploaded = $this->_upload_dir_media_files('step_media', 'dispatch_items', 'disp_step', $allowed_exts, $invalid_files);
        if (!empty($invalid_files)) {
            $this->output->set_status_header(400);
            echo json_encode(['status' => 'error', 'message' => 'Invalid file type or upload error: ' . implode(', ', $invalid_files)]);
            return;
        }
        if (empty($uploaded)) {
            $this->output->set_status_header(400);
            echo json_encode(['status' => 'error', 'message' => 'Please select at least one image or video file to upload.']);
            return;
        }

        echo json_encode([
            'status'  => 'success',
            'files'   => $uploaded,
            'message' => count($uploaded) . ' file(s) uploaded successfully.',
        ]);
    }

    /**
     * Field Dispatcher Check for Dispatch Items (Permission: dispatch_item_field_check).
     * Requires remarks + photo/video proof before advancing item to Dispatch Status (Item Received).
     */
    public function dispatch_item_field_check()
    {
        $design_id = (int)$this->input->post('design_id', true);
        $client_id = (int)$this->input->post('client_id', true);
        $fallback_url = $client_id > 0
            ? base_url('admin/client/details/' . $client_id . '/dispatch')
            : (!empty($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : base_url('admin/client/manage_client'));

        if ($design_id <= 0 || $client_id <= 0) {
            set_message('error', 'Invalid dispatch item or client.');
            redirect($fallback_url);
            return;
        }

        $user_type = $this->session->userdata('user_type');
        $this->load->helper('permission_helper');
        if ($user_type != 1 && !(function_exists('check_permission') && check_permission('dispatch_item_field_check'))) {
            set_message('error', 'Permission denied. You do not have Field Dispatcher Check permission.');
            redirect($fallback_url);
            return;
        }

        $this->_ensure_dispatch_item_workflow_columns();
        $row = $this->db->where('id', $design_id)->where('client_id', $client_id)->get('tbl_client_dispatch')->row();
        if (empty($row) || $row->status !== 'Approved') {
            set_message('error', 'Dispatch item must be Accepted before Field Dispatcher Check.');
            redirect($fallback_url);
            return;
        }
        if (!empty($row->field_dispatch_status) && $row->field_dispatch_status === 'Field Dispatched') {
            set_message('error', 'Field Dispatcher Check has already been completed and is locked.');
            redirect($fallback_url);
            return;
        }

        $remark = trim((string)$this->input->post('field_dispatch_remark', true));
        if ($remark === '') {
            set_message('error', 'Please enter Field Dispatcher Check remarks.');
            redirect($fallback_url);
            return;
        }

        $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'];
        $media_clean = $this->_validate_dir_media_json($this->input->post('field_dispatch_media', false), 'dispatch_items');
        if (empty($media_clean) && !empty($_FILES['field_dispatch_media']['name'])) {
            $invalid_files = [];
            $media_clean = $this->_upload_dir_media_files('field_dispatch_media', 'dispatch_items', 'disp_step', $allowed_exts, $invalid_files);
            if (!empty($invalid_files)) {
                set_message('error', 'Invalid Field Check media file: ' . implode(', ', $invalid_files));
                redirect($fallback_url);
                return;
            }
        }
        if (empty($media_clean)) {
            set_message('error', 'Please upload at least one photo or video and wait for upload to complete.');
            redirect($fallback_url);
            return;
        }

        $now = date('Y-m-d H:i:s');
        $update = $this->db->where('id', $design_id)->update('tbl_client_dispatch', [
            'field_dispatch_status' => 'Field Dispatched',
            'field_dispatch_remark' => $remark,
            'field_dispatch_media'  => json_encode($media_clean),
            'field_dispatch_by'     => (int)$this->session->userdata('user_id'),
            'field_dispatch_at'     => $now,
            'updated_date'          => $now,
        ]);

        if ($update) {
            if (!empty($row->parent_query_id)) {
                $this->_ensure_dispatch_query_columns();
                $this->_log_dispatch_query_comment(
                    (int)$row->parent_query_id,
                    $client_id,
                    'Re-Dispatch passed Field Dispatcher Check: ' . $remark,
                    'Field Dispatched',
                    $media_clean,
                    (int)$this->session->userdata('user_id')
                );
            }
            $c_row_fc = $this->db->select('client_sr_id, name')->where('client_id', $client_id)->get('tbl_client')->row();
            $c_label_fc = trim((string)($c_row_fc->name ?? 'Client')) . (!empty($c_row_fc->client_sr_id) ? ' (' . $c_row_fc->client_sr_id . ')' : '');
            $this->_send_dispatch_module_notifications(
                $client_id,
                'Modular Field Dispatch Completed',
                ($row->file_name ?? 'Dispatch Item') . ' passed Field Dispatcher Check for ' . $c_label_fc . ': ' . $remark,
                'dispatch',
                ['dispatch_item_status'],
                !empty($row->uploaded_by) ? [(int)$row->uploaded_by] : [],
                (int)$this->session->userdata('user_id')
            );
            set_message('success', 'Field Dispatcher Check completed. Item moved forward to Dispatch Status.');
        } else {
            set_message('error', 'Something went wrong while saving Field Dispatcher Check.');
        }
        redirect($fallback_url);
    }

    public function dispatch_request_status()
    {
        if (!$this->input->post('design_id')) {
            set_message('error', 'Invalid Client');
            redirect('admin/client/manage_client');
        }

        $design_id  = (int)$this->input->post('design_id', true);
        $client_id  = (int)$this->input->post('client_id', true);
        $status     = $this->input->post('status', true);
        $remarks    = $this->input->post('remark', true);

        $is_return      = $this->input->post('is_return', true);
        $return_remark  = $this->input->post('return_remark', true);
        $is_recived     = $this->input->post('is_recived', true);
        $recived_date   = $this->input->post('recived_date', true);

        $user_type = $this->session->userdata('user_type');
        $this->load->helper('permission_helper');
        $fallback_url = !empty($client_id)
            ? base_url('admin/client/details/' . $client_id . '/dispatch')
            : (!empty($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : base_url('admin/client/manage_client'));

        if (!empty($status) && $user_type != 1 && !(function_exists('check_permission') && check_permission('dispatch_item_approve_request'))) {
            set_message('error', 'Permission denied. You do not have Accept Request permission.');
            redirect($fallback_url);
            return;
        }
        if (($is_recived !== null || $is_return !== null) && $user_type != 1 && !(function_exists('check_permission') && check_permission('dispatch_item_status'))) {
            set_message('error', 'Permission denied. You do not have Dispatch Status permission.');
            redirect($fallback_url);
            return;
        }

        $this->_ensure_dispatch_item_workflow_columns();
        $row = $this->db->where('id', $design_id)->get('tbl_client_dispatch')->row();
        if (empty($row) || ($client_id > 0 && (int)$row->client_id !== $client_id)) {
            set_message('error', 'Dispatch item record not found.');
            redirect($fallback_url);
            return;
        }
        if ($client_id <= 0) {
            $client_id = (int)$row->client_id;
            $fallback_url = base_url('admin/client/details/' . $client_id . '/dispatch');
        }

        $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'];
        $data = array();

        // -------- ACCEPT / REJECT --------
        if (!empty($status)) {
            if (!empty($row->status) && in_array($row->status, ['Approved', 'Reject'], true)) {
                set_message('error', 'Accept / Reject action has already been performed for this item and is locked.');
                redirect($fallback_url);
                return;
            }
            $approve_media_clean = $this->_validate_dir_media_json($this->input->post('approve_media', false), 'dispatch_items');
            if (empty($approve_media_clean) && !empty($_FILES['approve_media']['name'])) {
                $invalid_files = [];
                $approve_media_clean = $this->_upload_dir_media_files('approve_media', 'dispatch_items', 'disp_step', $allowed_exts, $invalid_files);
                if (!empty($invalid_files)) {
                    set_message('error', 'Invalid approval media file: ' . implode(', ', $invalid_files));
                    redirect($fallback_url);
                    return;
                }
            }

            if ($status === 'Approved' && empty($approve_media_clean)) {
                set_message('error', 'Please upload at least one photo or video and wait for upload to complete before accepting.');
                redirect($fallback_url);
                return;
            }
            $remarks_clean = trim((string)$remarks);
            if ($status === 'Reject' && $remarks_clean === '') {
                set_message('error', 'Please enter rejection remark.');
                redirect($fallback_url);
                return;
            }

            $data['status']              = $status;
            $data['status_approve_by']   = $this->session->userdata('user_id');
            $data['status_approve_date'] = date('Y-m-d H:i:s');
            $data['remark']              = ($status === 'Reject') ? $remarks_clean : null;
            if (!empty($approve_media_clean)) {
                $data['approve_media'] = json_encode($approve_media_clean);
            }
        }

        // -------- RETURN --------
        if ($is_return !== null && $is_return !== '') {
            $data['is_return']     = $is_return;
            $data['return_remark'] = $return_remark;
        }

        // -------- RECEIVE --------
        if ($is_recived !== null && $is_recived !== '') {
            if (!empty($row->is_recived) && (int)$row->is_recived === 1) {
                set_message('error', 'Dispatch Status is already marked Received and is locked.');
                redirect($fallback_url);
                return;
            }
            $field_status = !empty($row->field_dispatch_status) ? $row->field_dispatch_status : 'Pending';
            if ($row->status !== 'Approved' || $field_status !== 'Field Dispatched') {
                set_message('error', 'Please complete Accept Request and Field Dispatcher Check before updating Dispatch Status.');
                redirect($fallback_url);
                return;
            }

            $received_media_clean = $this->_validate_dir_media_json($this->input->post('received_media', false), 'dispatch_items');
            if (empty($received_media_clean) && !empty($_FILES['received_media']['name'])) {
                $invalid_files = [];
                $received_media_clean = $this->_upload_dir_media_files('received_media', 'dispatch_items', 'disp_step', $allowed_exts, $invalid_files);
                if (!empty($invalid_files)) {
                    set_message('error', 'Invalid received media file: ' . implode(', ', $invalid_files));
                    redirect($fallback_url);
                    return;
                }
            }

            if ((string)$is_recived === '1' && empty($received_media_clean)) {
                set_message('error', 'Please upload at least one photo or video and wait for upload to complete before marking item as Received.');
                redirect($fallback_url);
                return;
            }

            $data['is_recived'] = $is_recived;
            if ((string)$is_recived === '1') {
                $data['recived_date'] = !empty($recived_date) ? $recived_date : date('Y-m-d');
            }
            if (!empty($received_media_clean)) {
                $data['received_media'] = json_encode($received_media_clean);
            }
        }

        if (empty($data)) {
            set_message('error', 'Nothing to update.');
            redirect($fallback_url);
            return;
        }

        $data['updated_date'] = date('Y-m-d H:i:s');
        $this->db->where('id', $design_id);
        $update = $this->db->update('tbl_client_dispatch', $data);

        if ($update) {
            if (!empty($row->parent_query_id)) {
                $this->_ensure_dispatch_query_columns();
                $pq_id = (int)$row->parent_query_id;
                $pq_row = $this->db->where('id', $pq_id)->get('tbl_client_dispatch_item_query')->row();
                $uid_act = (int)$this->session->userdata('user_id');
                $qcode_lbl = !empty($pq_row->query_code) ? $pq_row->query_code : $this->_format_dispatch_query_code($pq_id);

                if ($status === 'Reject') {
                    $this->_log_dispatch_query_comment(
                        $pq_id,
                        $client_id,
                        'Re-Dispatch rejected at Step 2: ' . trim((string)$remarks) . '. Please upload a new Re-Dispatch in Step 1.',
                        'Comment',
                        [],
                        $uid_act
                    );
                    if (!empty($pq_row) && $pq_row->status !== 'Resolved') {
                        $this->db->where('id', $pq_id)->update('tbl_client_dispatch_item_query', [
                            'status'               => 'Re-Dispatch Required',
                            'active_redispatch_id' => null,
                            'updated_date'         => date('Y-m-d H:i:s'),
                        ]);
                    }
                } elseif ($status === 'Approved') {
                    $this->_log_dispatch_query_comment(
                        $pq_id,
                        $client_id,
                        'Re-Dispatch accepted at Step 2 and ready for Field Dispatcher Check.',
                        'Comment',
                        !empty($approve_media_clean) ? $approve_media_clean : [],
                        $uid_act
                    );
                }

                if ((string)$is_recived === '1') {
                    if (!empty($pq_row) && $pq_row->status !== 'Resolved') {
                        $this->db->where('id', $pq_id)->update('tbl_client_dispatch_item_query', [
                            'status'               => 'Re-Dispatch Received',
                            'active_redispatch_id' => $design_id,
                            'updated_date'         => date('Y-m-d H:i:s'),
                        ]);
                    }
                    $this->_log_dispatch_query_comment(
                        $pq_id,
                        $client_id,
                        'Re-Dispatch marked Received at site (' . ($data['recived_date'] ?? date('Y-m-d')) . '). Ready for Final Resolve with comments.',
                        'Re-Dispatch Received',
                        !empty($received_media_clean) ? $received_media_clean : [],
                        $uid_act
                    );
                    if (!empty($pq_row)) {
                        $client_r = $this->db->select('name')->where('client_id', $client_id)->get('tbl_client')->row();
                        $cname = $client_r->name ?? 'Client';
                        $this->_notify_dispatch_query_event(
                            $client_id,
                            $pq_row,
                            '[' . $qcode_lbl . '] Re-Dispatch received at site for ' . $cname . '. Please review and mark Final Resolved with comments.',
                            $uid_act
                        );
                    }
                }
            }
            $c_row_dr = $this->db->select('client_sr_id, name')->where('client_id', $client_id)->get('tbl_client')->row();
            $c_label_dr = trim((string)($c_row_dr->name ?? 'Client')) . (!empty($c_row_dr->client_sr_id) ? ' (' . $c_row_dr->client_sr_id . ')' : '');
            $act_uid_dr = (int)$this->session->userdata('user_id');
            if ($status === 'Approved') {
                $this->_send_dispatch_module_notifications(
                    $client_id,
                    'Modular Dispatch Accepted',
                    ($row->file_name ?? 'Dispatch Item') . ' was Accepted at Step 2 for ' . $c_label_dr . '.',
                    'dispatch',
                    ['dispatch_item_field_check'],
                    !empty($row->uploaded_by) ? [(int)$row->uploaded_by] : [],
                    $act_uid_dr
                );
            } elseif ($status === 'Reject') {
                $this->_send_dispatch_module_notifications(
                    $client_id,
                    'Modular Dispatch Rejected',
                    ($row->file_name ?? 'Dispatch Item') . ' was Rejected at Step 2 for ' . $c_label_dr . ': ' . $remarks,
                    'dispatch',
                    ['dispatch_item_photos_add_edit'],
                    !empty($row->uploaded_by) ? [(int)$row->uploaded_by] : [],
                    $act_uid_dr
                );
            }
            if ((string)$is_recived === '1' && empty($row->parent_query_id)) {
                $this->_send_dispatch_module_notifications(
                    $client_id,
                    'Modular Dispatch Received',
                    ($row->file_name ?? 'Dispatch Item') . ' marked Received at site for ' . $c_label_dr . '.',
                    'dispatch',
                    ['dispatch_item_query_add'],
                    !empty($row->uploaded_by) ? [(int)$row->uploaded_by] : [],
                    $act_uid_dr
                );
            }
            set_message('success', 'Dispatch updated successfully');
        } else {
            set_message('error', 'Something went wrong, please try again');
        }

        redirect($fallback_url);
    }


    public function new_mom($id = NULL)
    {



        $client_id = $this->input->post('client_id', true);
        if (empty($client_id)) {
            redirect($_SERVER['HTTP_REFERER']);
        }

        $n_data['client_id']     = $client_id;
        $n_data['file_name']     = $this->input->post('file_name', true);
        $n_data['status']     = 'Pending';
        $n_data['design_type']     = $this->input->post('design_type', true);
        $n_data['created_date']  = date('Y-m-d H:i:s');
        $n_data['updated_date']  = date('Y-m-d H:i:s');






        $upload_file = [];
        $target_path = getcwd() . "/uploads/";

        if (!empty($_FILES['design_files']['name'][0])) {

            $files = $_FILES['design_files'];

            for ($i = 0; $i < count($files['name']); $i++) {

                if ($files['error'][$i] == 0) {

                    $original_name = $files['name'][$i];
                    $tmp_name      = $files['tmp_name'][$i];
                    $ext           = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));

                    $allowed_ext = ['jpg', 'jpeg', 'png', 'pdf', 'dwg', 'ppt', 'pptx'];

                    if (!in_array($ext, $allowed_ext)) {
                        continue;
                    }

                    $new_name = time() . '_' . uniqid() . '.' . $ext;
                    move_uploaded_file($tmp_name, $target_path . $new_name);

                    $upload_file[] = [
                        'fileName' => $new_name,
                        'path'     => 'uploads/' . $new_name,
                        'fullPath' => $target_path . $new_name,
                        'size'     => round($files['size'][$i] / 1024, 2),
                        'is_image' => in_array($ext, ['jpg', 'jpeg', 'png']) ? 1 : 0,
                    ];
                }
            }
        }


        // Existing files (Edit mode)
        $fileName  = $this->input->post('fileName', true);
        $path      = $this->input->post('path', true);
        $fullPath  = $this->input->post('fullPath', true);
        $size      = $this->input->post('size', true);
        $is_image  = $this->input->post('is_image', true);

        if (!empty($fileName)) {
            foreach ($fileName as $key => $name) {
                $upload_file[] = array(
                    'fileName' => $name,
                    'path'     => $path[$key],
                    'fullPath' => $fullPath[$key],
                    'size'     => $size[$key],
                    'is_image' => $is_image[$key],
                );
            }
        }

        //  $n_data['upload_file'] = !empty($upload_file) ? json_encode($upload_file) : NULL;

        $n_data['upload_file'] = !empty($upload_file)
            ? json_encode($upload_file)
            : NULL;

        /* ===============================
       SAVE DATA
       =============================== */

        $this->client_model->_table_name  = 'tbl_client_mom';
        $this->client_model->_primary_key = 'id';

        $save =  $this->client_model->save($n_data, $id);



        if ($save) {


            $role_permission_map = [

                'SPM' => ['kt_accept'],

                //'Design Manager' => ['execution_timeline'],

                'Project Manager' => ['validation_accept', 'kt_ack'],

                'Supervisor' => ['store_purchase_request', 'purchase_request'],

                'QC' => ['final_drawing', 'three_d', 'drawing', 'validation']

            ];





            $team_members = get_client_team_members($client_id);

            // print_r($team_members);
            // exit();
            $allowed_roles = ['SPM', 'Project Manager', 'Project Coordinator'];

            foreach ($team_members as $member) {

                $role = $member->member_profile;
                $user_id = $member->user_id;

                if (!in_array($role, $allowed_roles)) {
                    continue;
                }


                if ($user_id == $this->session->userdata('user_id')) {
                    continue;
                }


                $client = $this->db
                    ->where('client_id', $client_id)
                    ->get('tbl_client')
                    ->row();

                $clientName = $client->name ?? 'N/A';

                $subject = 'MOM/Checklist has been successfully uploaded for Mr.  ' . $clientName;

                $message = 'MOM/Checklist has been successfully uploaded for Mr.  ' . $clientName;


                add_notification([
                    'to_user_id'   => $user_id,
                    'from_user_id' => $this->session->userdata('user_id'),
                    'description' =>  $message,
                    'link' => 'admin/client/details/' . $client_id . '/mom',
                    'value' => $message,
                ]);


                show_notification($user_ids);




                $this->db->select('fcm_token');
                $this->db->from('tbl_users');
                $this->db->where('user_id', $user_id);
                $mobileuser = $this->db->get()->row();




                $response = $this->notification_lib->send_app_notification_target(
                    $subject,
                    "",
                    "https://hcinterior.in/images/new_hc_logo.png",
                    $mobileuser->fcm_token,
                    null, // device_type
                    [
                        'client_id' => $client_id,             // 👈 Client ID (e.g. 529 ya HC101806)
                        'section'   => '',  // 👈 Section ('onSitePurchase', 'escalation', 'boq', 'finalValidation')
                        'type'      => 'client_detail'
                    ]
                );


                if (isset($role_permission_map[$role])) {

                    $permissions = $role_permission_map[$role];

                    foreach ($permissions as $perm) {

                        $perm_exists = $this->db
                            ->where('client_id', $client_id)
                            ->where('user_id', $user_id)
                            ->where('permission_key', $perm)
                            ->get('operation_permissions')
                            ->row();

                        if (!$perm_exists) {

                            $this->db->insert('operation_permissions', [
                                'client_id'     => $client_id,
                                'user_id'       => $user_id,
                                'permission_key' => $perm,
                                'created_at'    => date('Y-m-d H:i:s')
                            ]);
                        }
                    }
                }
            }
        }




        set_message('success', 'MOM uploaded successfully');

        redirect('admin/client/details/' . $client_id . '/mom');
    }



    public function mom_status()
    {
        // Security check
        if (!$this->input->post('design_id')) {
            set_message('error', 'Invalid Client');
            redirect('admin/client/manage_client');
        }

        $design_id = $this->input->post('design_id', true);
        $client_id = $this->input->post('client_id', true);

        // Prepare update data
        $data = array(
            'status'                     => $this->input->post('status', true),
            'status_approve_by'               => $this->session->userdata('user_id'),
            'status_approve_date'               => date('Y-m-d H:i:s')
        );

        // Remove empty values
        foreach ($data as $key => $value) {
            if ($value === '' || $value === null) {
                unset($data[$key]);
            }
        }

        // Update query
        $this->db->where('id', $design_id);
        $update = $this->db->update('tbl_client_mom', $data);

        if ($update) {
            set_message('success', 'MOMy Request submitted successfully');
        } else {
            set_message('error', 'Something went wrong, please try again');
        }


        redirect('admin/client/details/' . $client_id . '/mom');
    }




    public function new_check_list($id = NULL)
    {


        $client_id = $this->input->post('client_id', true);

        if (empty($client_id)) {
            redirect($_SERVER['HTTP_REFERER']);
        }

        $n_data['client_id']     = $client_id;
        $n_data['file_name']     = $this->input->post('file_name', true);
        $n_data['status']     = 'Pending';
        $n_data['design_type']     = $this->input->post('design_type', true);
        $n_data['created_date']  = date('Y-m-d H:i:s');
        $n_data['updated_date']  = date('Y-m-d H:i:s');



        $upload_file = [];
        $target_path = getcwd() . "/uploads/";

        if (!empty($_FILES['design_files']['name'][0])) {

            $files = $_FILES['design_files'];

            for ($i = 0; $i < count($files['name']); $i++) {

                if ($files['error'][$i] == 0) {

                    $original_name = $files['name'][$i];
                    $tmp_name      = $files['tmp_name'][$i];
                    $ext           = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));

                    $allowed_ext = ['jpg', 'jpeg', 'png', 'pdf', 'dwg', 'ppt', 'pptx'];

                    if (!in_array($ext, $allowed_ext)) {
                        continue;
                    }

                    $new_name = time() . '_' . uniqid() . '.' . $ext;
                    move_uploaded_file($tmp_name, $target_path . $new_name);

                    $upload_file[] = [
                        'fileName' => $new_name,
                        'path'     => 'uploads/' . $new_name,
                        'fullPath' => $target_path . $new_name,
                        'size'     => round($files['size'][$i] / 1024, 2),
                        'is_image' => in_array($ext, ['jpg', 'jpeg', 'png']) ? 1 : 0,
                    ];
                }
            }
        }


        // Existing files (Edit mode)
        $fileName  = $this->input->post('fileName', true);
        $path      = $this->input->post('path', true);
        $fullPath  = $this->input->post('fullPath', true);
        $size      = $this->input->post('size', true);
        $is_image  = $this->input->post('is_image', true);

        if (!empty($fileName)) {
            foreach ($fileName as $key => $name) {
                $upload_file[] = array(
                    'fileName' => $name,
                    'path'     => $path[$key],
                    'fullPath' => $fullPath[$key],
                    'size'     => $size[$key],
                    'is_image' => $is_image[$key],
                );
            }
        }

        //  $n_data['upload_file'] = !empty($upload_file) ? json_encode($upload_file) : NULL;

        $n_data['upload_file'] = !empty($upload_file)
            ? json_encode($upload_file)
            : NULL;

        /* ===============================
       SAVE DATA
       =============================== */

        $this->client_model->_table_name  = 'tbl_client_check_list';
        $this->client_model->_primary_key = 'id';

        $this->client_model->save($n_data, $id);

        set_message('success', 'File Upload successfully');

        redirect('admin/client/details/' . $client_id . '/check_list');
    }


    public function check_list_status()
    {
        // Security check
        if (!$this->input->post('design_id')) {
            set_message('error', 'Invalid Client');
            redirect('admin/client/manage_client');
        }

        $design_id = $this->input->post('design_id', true);
        $client_id = $this->input->post('client_id', true);

        // Prepare update data
        $data = array(
            'status'                     => $this->input->post('status', true),
            'status_approve_by'               => $this->session->userdata('user_id'),
            'status_approve_date'               => date('Y-m-d H:i:s')
        );

        // Remove empty values
        foreach ($data as $key => $value) {
            if ($value === '' || $value === null) {
                unset($data[$key]);
            }
        }

        // Update query
        $this->db->where('id', $design_id);
        $update = $this->db->update('tbl_client_check_list', $data);

        if ($update) {
            set_message('success', 'Request submitted successfully');
        } else {
            set_message('error', 'Something went wrong, please try again');
        }


        redirect('admin/client/details/' . $client_id . '/check_list');
    }


    public function loose_furniture_status()
    {
        // Security check
        if (!$this->input->post('design_id')) {
            set_message('error', 'Invalid Client');
            redirect('admin/client/manage_client');
        }

        $design_id = $this->input->post('design_id', true);
        $client_id = $this->input->post('client_id', true);

        // Prepare update data
        $data = array(
            'status'                     => $this->input->post('status', true),
            'status_approve_by'               => $this->session->userdata('user_id'),
            'status_approve_date'               => date('Y-m-d H:i:s')
        );

        // Remove empty values
        foreach ($data as $key => $value) {
            if ($value === '' || $value === null) {
                unset($data[$key]);
            }
        }

        // Update query
        $this->db->where('id', $design_id);
        $update = $this->db->update('tbl_client_loose_furniture', $data);

        if ($update) {
            set_message('success', 'MOMy Request submitted successfully');
        } else {
            set_message('error', 'Something went wrong, please try again');
        }


        redirect('admin/client/details/' . $client_id . '/mom');
    }






    public function new_client_request($id = NULL)
    {

        $request_type =  $this->input->post('request_type', true);
        $client_id = $this->input->post('client_id', true);


        if (empty($client_id)) {
            redirect($_SERVER['HTTP_REFERER']);
        }

        if ($request_type === 'dispatch' && $this->session->userdata('user_type') != 1 && !check_permission('ready_for_dispatch')) {
            set_message('error', 'You do not have permission to submit Ready for Dispatch.');
            redirect('admin/client/details/' . (int)$client_id . '/dispatch');
            return;
        }

        $n_data['client_id']     = $client_id;
        $n_data['status']     = 'Pending';

        if ($request_type == 'KT1') {
            $n_data['status']     = 'Approved';
        }

        $n_data['request_type']     = $request_type;
        $posted_date = $this->input->post('request_date', true);
        $n_data['request_date']     = !empty($posted_date) ? date('Y-m-d H:i:s', strtotime($posted_date)) : date('Y-m-d H:i:s');
        $n_data['dispatch_type']    = $this->input->post('dispatch_type', true);
        $n_data['drive_link']       = $this->input->post('drive_link', true);
        $n_data['design_type']      = $this->input->post('design_type', true);
        $n_data['created_date']     = date('Y-m-d H:i:s');
        $n_data['updated_date']     = date('Y-m-d H:i:s');
        $n_data['requested_by']     = $this->session->userdata('user_id');

        /* ====================================================
           REFERENCE FILES UPLOAD HANDLING
        ==================================================== */
        $reference_file_list = array();

        // 1. Multiple files via $_FILES['reference_files']
        if (!empty($_FILES['reference_files']['name'])) {
            $target_dir = getcwd() . '/uploads/';
            if (!is_dir($target_dir)) {
                @mkdir($target_dir, 0777, true);
            }

            $names = is_array($_FILES['reference_files']['name']) ? $_FILES['reference_files']['name'] : [$_FILES['reference_files']['name']];
            $tmp_names = is_array($_FILES['reference_files']['tmp_name']) ? $_FILES['reference_files']['tmp_name'] : [$_FILES['reference_files']['tmp_name']];
            $errors = is_array($_FILES['reference_files']['error']) ? $_FILES['reference_files']['error'] : [$_FILES['reference_files']['error']];
            $sizes = is_array($_FILES['reference_files']['size']) ? $_FILES['reference_files']['size'] : [$_FILES['reference_files']['size']];

            foreach ($names as $idx => $orig_name) {
                if (!empty($orig_name) && isset($errors[$idx]) && $errors[$idx] === UPLOAD_ERR_OK) {
                    $ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
                    $clean_name = preg_replace('/[^a-zA-Z0-9_\.-]/', '_', pathinfo($orig_name, PATHINFO_FILENAME));
                    $new_file_name = time() . '_' . rand(1000, 9999) . '_' . $clean_name . '.' . $ext;
                    $dest = $target_dir . $new_file_name;

                    if (move_uploaded_file($tmp_names[$idx], $dest)) {
                        $is_img = check_image_extension($new_file_name);
                        $file_kb = isset($sizes[$idx]) ? ($sizes[$idx] / 1024) : 0;
                        $reference_file_list[] = array(
                            'fileName'  => $orig_name,
                            'savedName' => $new_file_name,
                            'path'      => 'uploads/' . $new_file_name,
                            'fullPath'  => $dest,
                            'ext'       => '.' . $ext,
                            'size'      => round($file_kb, 2),
                            'is_image'  => $is_img,
                        );
                    }
                }
            }
        }

        // 2. Single file via $_FILES['reference_file']
        if (!empty($_FILES['reference_file']['name']) && $_FILES['reference_file']['error'] === UPLOAD_ERR_OK) {
            $target_dir = getcwd() . '/uploads/';
            if (!is_dir($target_dir)) {
                @mkdir($target_dir, 0777, true);
            }
            $orig_name = $_FILES['reference_file']['name'];
            $ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
            $clean_name = preg_replace('/[^a-zA-Z0-9_\.-]/', '_', pathinfo($orig_name, PATHINFO_FILENAME));
            $new_file_name = time() . '_' . rand(1000, 9999) . '_' . $clean_name . '.' . $ext;
            $dest = $target_dir . $new_file_name;

            if (move_uploaded_file($_FILES['reference_file']['tmp_name'], $dest)) {
                $is_img = check_image_extension($new_file_name);
                $file_kb = $_FILES['reference_file']['size'] / 1024;
                $reference_file_list[] = array(
                    'fileName'  => $orig_name,
                    'savedName' => $new_file_name,
                    'path'      => 'uploads/' . $new_file_name,
                    'fullPath'  => $dest,
                    'ext'       => '.' . $ext,
                    'size'      => round($file_kb, 2),
                    'is_image'  => $is_img,
                );
            }
        }

        if (!empty($reference_file_list)) {
            $n_data['reference_file'] = json_encode($reference_file_list);
        }



        $this->client_model->_table_name  = 'tbl_client_service_request';
        $this->client_model->_primary_key = 'id';

        // $this->client_model->save($n_data, $id);

        $save = $this->client_model->save($n_data, $id);

        // 🔥 Permission assign after request create
        if ($save) {

            $this->assign_permissions_to_users(
                $client_id,
                [122],     // user id
                'SPM',     // role
                ['kt_accept'] // permission
            );




            $team_members = get_client_team_members($client_id);

            // print_r($team_members); 
            // exit();
            $allowed_roles = ['SPM', 'Project Manager', 'Project Coordinator'];

            if ($n_data['request_type'] == 'KT1') {

                $allowed_roles = ['SPM', 'Project Manager', 'Project Coordinator'];
            }

            if ($n_data['request_type'] == '3d Design') {
                $allowed_roles = ['SPM', 'Designer', 'Project Coordinator'];
            }

            if ($n_data['request_type'] == 'dispatch') {
                $allowed_roles = ['SPM', 'Designer', 'Project Coordinator', 'Project Manager', 'Supervisor'];
            }

            if ($n_data['request_type'] == 'Loose Furniture') {
                $allowed_roles = ['SPM', 'Designer', 'Project Coordinator', 'Project Manager', 'Factory Production Team'];
            }


            foreach ($team_members as $member) {

                $role = $member->member_profile;
                $user_id = $member->user_id;

                if (!in_array($role, $allowed_roles)) {
                    continue;
                }


                if ($user_id == $this->session->userdata('user_id')) {
                    continue;
                }


                $client = $this->db
                    ->where('client_id', $client_id)
                    ->get('tbl_client')
                    ->row();

                $clientName = $client->name ?? 'N/A';
                $userName = $_SESSION['user_name'] ?? 'User';
                $subject =  $userName . ' has requested KT for ' . $clientName;
                $message =  $userName . ' has requested KT for ' . $clientName;

                if ($n_data['request_type'] == '3d Design') {
                    $message =  $userName . ' has requested 3D Design for ' . $clientName;
                }

                if ($n_data['request_type'] == 'dispatch') {
                    $message =  ' Modular for ' . $clientName . ' is ready to dispatch';
                }

                if ($n_data['request_type'] == 'Loose Furniture') {
                    $message =  ' Request for ' . $clientName . ' s loose furniture is on ' . $n_data['request_date'];
                }

                add_notification([
                    'to_user_id'   => $user_id,
                    'from_user_id' => $this->session->userdata('user_id'),
                    'description' =>  $message,
                    'link' => 'admin/client/details/' . $client_id,
                    'value' => $message,
                ]);

                show_notification([$user_id]);
            }






            if ($n_data['request_type'] == 'dispatch') {


                $role_permission_map = [

                    'SPM' => ['loose_furniture'],
                    'Design Manager' => ['loose_furniture'],
                    'Project Manager' => ['loose_furniture'],
                    'Supervisor' => ['loose_furniture'],
                    'QC Factory' => ['loose_furniture'],
                    'Factory Production Team' => ['loose_furniture'],
                    'Factory Planning Team' => ['loose_furniture'],
                    'Factory Purchase Team' => ['loose_furniture'],
                    'Factory Store' => ['loose_furniture'],
                    'Project Coordinator' => ['loose_furniture'],
                    'Operation Manager' => ['loose_furniture'],


                ];





                foreach ($team_members as $member) {

                    $role = $member->member_profile;
                    $user_id = $member->user_id;



                    if (isset($role_permission_map[$role])) {

                        $permissions = $role_permission_map[$role];

                        foreach ($permissions as $perm) {

                            $perm_exists = $this->db
                                ->where('client_id', $client_id)
                                ->where('user_id', $user_id)
                                ->where('permission_key', $perm)
                                ->get('operation_permissions')
                                ->row();

                            if (!$perm_exists) {

                                $this->db->insert('operation_permissions', [
                                    'client_id'     => $client_id,
                                    'user_id'       => $user_id,
                                    'permission_key' => $perm,
                                    'created_at'    => date('Y-m-d H:i:s')
                                ]);
                            }
                        }
                    }
                }
            }
        }



        if (!empty($n_data['request_type']) && $n_data['request_type'] == '3d Design') {
            set_message('success', '3D Design Request sent successfully');
        } else {
            set_message('success', 'Client KT Request successfully');
        }

        // redirect('admin/client/details/' . $client_id . '/kt');
        redirect($_SERVER['HTTP_REFERER']);
    }



    /**
     * Ensure structured query columns exist on tbl_client_dispatch_item_query.
     */
    private function _ensure_dispatch_query_columns()
    {
        if (!$this->db->table_exists('tbl_client_dispatch_item_query')) {
            return;
        }
        $columns = [
            'query_code'            => "ALTER TABLE `tbl_client_dispatch_item_query` ADD COLUMN `query_code` VARCHAR(30) NULL AFTER `id`",
            'query_type'            => "ALTER TABLE `tbl_client_dispatch_item_query` ADD COLUMN `query_type` VARCHAR(120) NULL AFTER `dispatch_id`",
            'box_no'                => "ALTER TABLE `tbl_client_dispatch_item_query` ADD COLUMN `box_no` VARCHAR(150) NULL AFTER `query_type`",
            'received_size'         => "ALTER TABLE `tbl_client_dispatch_item_query` ADD COLUMN `received_size` VARCHAR(150) NULL AFTER `box_no`",
            'required_size'         => "ALTER TABLE `tbl_client_dispatch_item_query` ADD COLUMN `required_size` VARCHAR(150) NULL AFTER `received_size`",
            'reason_of_requirement' => "ALTER TABLE `tbl_client_dispatch_item_query` ADD COLUMN `reason_of_requirement` TEXT NULL AFTER `required_size`",
            'status'                => "ALTER TABLE `tbl_client_dispatch_item_query` ADD COLUMN `status` VARCHAR(30) NOT NULL DEFAULT 'Pending' AFTER `remarks`",
            'resolve_remarks'       => "ALTER TABLE `tbl_client_dispatch_item_query` ADD COLUMN `resolve_remarks` TEXT NULL AFTER `status`",
            'resolve_media'         => "ALTER TABLE `tbl_client_dispatch_item_query` ADD COLUMN `resolve_media` TEXT NULL AFTER `resolve_remarks`",
            'resolved_by'           => "ALTER TABLE `tbl_client_dispatch_item_query` ADD COLUMN `resolved_by` INT NULL AFTER `resolve_media`",
            'resolved_at'           => "ALTER TABLE `tbl_client_dispatch_item_query` ADD COLUMN `resolved_at` DATETIME NULL AFTER `resolved_by`",
            'active_redispatch_id'  => "ALTER TABLE `tbl_client_dispatch_item_query` ADD COLUMN `active_redispatch_id` INT NULL DEFAULT NULL AFTER `resolved_at`",
        ];
        foreach ($columns as $col => $ddl) {
            if (!$this->db->field_exists($col, 'tbl_client_dispatch_item_query')) {
                $this->db->query($ddl);
            }
        }
        $this->db->query("UPDATE `tbl_client_dispatch_item_query` SET `query_code` = CONCAT('MOD-QRY-', LPAD(`id`, 5, '0')) WHERE `query_code` IS NULL OR `query_code` = '' OR `query_code` LIKE 'QRY-%'");
        if ($this->db->table_exists('tbl_client_dispatch')) {
            $this->db->query("UPDATE `tbl_client_dispatch` SET `file_name` = REPLACE(`file_name`, 'Re-Dispatch (QRY-', 'Re-Dispatch (MOD-QRY-') WHERE `file_name` LIKE 'Re-Dispatch (QRY-%'");
        }

        if (!$this->db->table_exists('tbl_client_dispatch_query_comments')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `tbl_client_dispatch_query_comments` (
                    `id` INT NOT NULL AUTO_INCREMENT,
                    `query_id` INT NOT NULL,
                    `client_id` INT NOT NULL,
                    `comment_text` TEXT NOT NULL,
                    `action_type` VARCHAR(40) NOT NULL DEFAULT 'Comment',
                    `media` LONGTEXT NULL,
                    `created_by` INT NOT NULL DEFAULT 0,
                    `created_at` DATETIME NOT NULL,
                    PRIMARY KEY (`id`),
                    KEY `idx_query_id` (`query_id`),
                    KEY `idx_client_id` (`client_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }
    }

    private function _format_dispatch_query_code($query_id)
    {
        return 'MOD-QRY-' . str_pad((string)((int)$query_id), 5, '0', STR_PAD_LEFT);
    }

    private function _log_dispatch_query_comment($query_id, $client_id, $comment_text, $action_type = 'Comment', array $media = [], $user_id = 0)
    {
        $query_id  = (int)$query_id;
        $client_id = (int)$client_id;
        $comment   = trim((string)$comment_text);
        if ($query_id <= 0 || $comment === '') {
            return 0;
        }
        if (!$this->db->table_exists('tbl_client_dispatch_query_comments')) {
            $this->_ensure_dispatch_query_columns();
        }
        $this->db->insert('tbl_client_dispatch_query_comments', [
            'query_id'     => $query_id,
            'client_id'    => $client_id,
            'comment_text' => $comment,
            'action_type'  => trim((string)$action_type) ?: 'Comment',
            'media'        => !empty($media) ? json_encode($media) : null,
            'created_by'   => $user_id > 0 ? $user_id : (int)$this->session->userdata('user_id'),
            'created_at'   => date('Y-m-d H:i:s'),
        ]);
        return (int)$this->db->insert_id();
    }

    private function _resolve_dispatch_notification_recipients($client_id, array $perm_keys = [], array $extra_user_ids = [], $exclude_user_id = 0)
    {
        $client_id       = (int)$client_id;
        $exclude_user_id = (int)$exclude_user_id;
        $candidate_ids   = [];

        foreach ($extra_user_ids as $euid) {
            $euid = (int)$euid;
            if ($euid > 0 && $euid !== $exclude_user_id) {
                $candidate_ids[] = $euid;
            }
        }

        if ($client_id > 0 && function_exists('get_client_team_members')) {
            $team_members = get_client_team_members($client_id);
            $team_profiles = [
                'Project Manager', 'PM', 'SPM', 'Supervisor',
                'Project Coordinator', 'Sub Project Coordinator',
                'Operation Manager', 'Operation Team',
                'Design Manager', 'Designer', 'Interior Designer',
                'Factory Production Team', 'Factory Planning Team',
                'Factory Store', 'Factory Purchase Team',
                'QC', 'QC Factory', 'QC Validation Manager',
            ];
            if (!empty($team_members)) {
                foreach ($team_members as $member) {
                    $uid  = (int)($member->user_id ?? 0);
                    $prof = trim((string)($member->member_profile ?? ''));
                    if ($uid > 0 && $uid !== $exclude_user_id && ($prof === '' || in_array($prof, $team_profiles, true))) {
                        $candidate_ids[] = $uid;
                    }
                }
            }
        }

        $admin_rows = $this->db->select('user_id')
            ->from('tbl_users')
            ->where('role_id', 1)
            ->where('activated', 1)
            ->where('banned', 0)
            ->get()
            ->result();
        foreach ($admin_rows as $ar) {
            $auid = (int)($ar->user_id ?? 0);
            if ($auid > 0 && $auid !== $exclude_user_id) {
                $candidate_ids[] = $auid;
            }
        }

        if (!empty($perm_keys) && $this->db->table_exists('hc_role_permissions') && $this->db->table_exists('hc_permissions')) {
            $role_rows = $this->db->distinct()
                ->select('rp.operation_role_id')
                ->from('hc_role_permissions rp')
                ->join('hc_permissions p', 'p.id = rp.permission_id', 'inner')
                ->where_in('p.permission_key', $perm_keys)
                ->get()
                ->result();
            $role_ids = [];
            foreach ($role_rows as $rr) {
                if (!empty($rr->operation_role_id)) {
                    $role_ids[] = (int)$rr->operation_role_id;
                }
            }
            if (!empty($role_ids)) {
                $scope_rows = $this->db->select('rp.operation_role_id, p.permission_key')
                    ->from('hc_role_permissions rp')
                    ->join('hc_permissions p', 'p.id = rp.permission_id', 'inner')
                    ->where_in('rp.operation_role_id', $role_ids)
                    ->where_in('p.permission_key', ['all_client_list', 'region_wise_client', 'only_assigned_client'])
                    ->get()
                    ->result();
                $role_flags = [];
                foreach ($scope_rows as $sr) {
                    $role_flags[(int)$sr->operation_role_id][$sr->permission_key] = true;
                }
                $client_region = '';
                if ($client_id > 0) {
                    $cr = $this->db->select("COALESCE(NULLIF(TRIM(l.region), ''), NULLIF(TRIM(c.lead_region), ''), '') AS reg", false)
                        ->from('tbl_client c')
                        ->join('tbl_leads l', 'l.leads_id = c.leads_id', 'left')
                        ->where('c.client_id', $client_id)
                        ->get()
                        ->row();
                    $client_region = strtolower(trim((string)($cr->reg ?? '')));
                }

                $perm_users = $this->db->select('u.user_id, u.operation_role_id, a.user_region')
                    ->from('tbl_users u')
                    ->join('tbl_account_details a', 'a.user_id = u.user_id', 'left')
                    ->where('u.activated', 1)
                    ->where('u.banned', 0)
                    ->where_in('u.operation_role_id', $role_ids)
                    ->get()
                    ->result();

                foreach ($perm_users as $pu) {
                    $puid = (int)($pu->user_id ?? 0);
                    $orid = (int)($pu->operation_role_id ?? 0);
                    if ($puid <= 0 || $puid === $exclude_user_id) {
                        continue;
                    }
                    $flags = $role_flags[$orid] ?? [];
                    if (!empty($flags['only_assigned_client']) && empty($flags['all_client_list']) && empty($flags['region_wise_client'])) {
                        continue;
                    }
                    if (!empty($flags['region_wise_client']) && empty($flags['all_client_list'])) {
                        $u_regs = array_filter(array_map(function ($v) {
                            return strtolower(trim($v));
                        }, explode(',', (string)($pu->user_region ?? ''))));
                        if ($client_region === '' || empty($u_regs) || !in_array($client_region, $u_regs, true)) {
                            continue;
                        }
                    }
                    $candidate_ids[] = $puid;
                }
            }
        }

        return array_values(array_unique(array_filter($candidate_ids)));
    }

    private function _send_dispatch_module_notifications($client_id, $title, $message, $module = 'bom3', array $perm_keys = [], array $extra_user_ids = [], $exclude_user_id = 0)
    {
        $client_id       = (int)$client_id;
        $exclude_user_id = (int)$exclude_user_id;
        if ($client_id <= 0 || trim((string)$message) === '') {
            return [];
        }

        $target_uids = $this->_resolve_dispatch_notification_recipients($client_id, $perm_keys, $extra_user_ids, $exclude_user_id);
        if (empty($target_uids)) {
            return [];
        }

        $link = ($module === 'bom3')
            ? ('admin/client/details/' . $client_id . '/bom3_dispatch')
            : ('admin/client/details/' . $client_id . '/dispatch');
        $mobile_section = ($module === 'bom3') ? 'bom3Dispatch' : 'dispatch';

        $notified_ids = [];
        if (function_exists('add_notification')) {
            foreach ($target_uids as $tuid) {
                $ok = add_notification([
                    'to_user_id'   => $tuid,
                    'from_user_id' => $exclude_user_id,
                    'description'  => $message,
                    'link'         => $link,
                    'value'        => $message,
                ]);
                if ($ok) {
                    $notified_ids[] = $tuid;
                }
            }
        }
        if (!empty($notified_ids) && function_exists('show_notification')) {
            show_notification($notified_ids);
        }

        try {
            if (!isset($this->notification_lib)) {
                $this->load->library('notification_lib');
            }
            $push_users = $this->db->select('user_id, fcm_token, device_type')
                ->from('tbl_users')
                ->where_in('user_id', $target_uids)
                ->where('activated', 1)
                ->where('banned', 0)
                ->where('fcm_token IS NOT NULL', null, false)
                ->where("TRIM(fcm_token) <> ''", null, false)
                ->get()
                ->result();

            if (!empty($push_users)) {
                $sent_tokens = [];
                foreach ($push_users as $pu) {
                    $tok = trim((string)($pu->fcm_token ?? ''));
                    if ($tok === '' || isset($sent_tokens[$tok])) {
                        continue;
                    }
                    $sent_tokens[$tok] = true;
                    $dtype = !empty($pu->device_type) ? strtolower(trim((string)$pu->device_type)) : null;
                    $this->notification_lib->send_app_notification_target(
                        $title,
                        $message,
                        'https://hcinterior.in/images/new_hc_logo.png',
                        $tok,
                        in_array($dtype, ['android', 'ios'], true) ? $dtype : null,
                        [
                            'client_id' => (string)$client_id,
                            'section'   => $mobile_section,
                            'type'      => 'client_detail',
                        ]
                    );
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'Dispatch mobile push notification error: ' . $e->getMessage());
        }

        return $notified_ids;
    }

    private function _notify_dispatch_query_event($client_id, $query_row, $message, $exclude_user_id = 0, $title = 'Modular Dispatch Query Update')
    {
        $extra = !empty($query_row->uploaded_by) ? [(int)$query_row->uploaded_by] : [];
        $this->_send_dispatch_module_notifications(
            $client_id,
            $title,
            $message,
            'dispatch',
            ['dispatch_item_photos_add_edit', 'dispatch_item_approve_request', 'dispatch_item_field_check', 'dispatch_item_status', 'dispatch_item_query_resolve'],
            $extra,
            $exclude_user_id
        );
    }

    /**
     * Upload single image, video, or PDF file for Dispatch Item Query into uploads/.
     */
    private function _upload_dispatch_query_file($field_name = 'file', &$error_msg = '')
    {
        $error_msg = '';
        if (empty($_FILES[$field_name]) || empty($_FILES[$field_name]['name'])) {
            $error_msg = 'Please select a file to upload.';
            return null;
        }

        $orig_name = trim((string)$_FILES[$field_name]['name']);
        $tmp_name  = (string)($_FILES[$field_name]['tmp_name'] ?? '');
        $err_code  = (int)($_FILES[$field_name]['error'] ?? UPLOAD_ERR_NO_FILE);
        $size      = (float)($_FILES[$field_name]['size'] ?? 0);

        if ($err_code !== UPLOAD_ERR_OK || $orig_name === '' || $tmp_name === '') {
            $error_msg = 'File upload failed (error code ' . $err_code . ').';
            return null;
        }

        $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'];
        $ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed_exts, true)) {
            $error_msg = 'Invalid file type. Allowed: Images (JPG, PNG, WEBP, GIF), Video (MP4, MOV, WEBM, AVI, MKV), or PDF.';
            return null;
        }

        $upload_path = FCPATH . 'uploads/';
        if (!is_dir($upload_path)) {
            @mkdir($upload_path, 0777, true);
        }

        $clean_base = preg_replace('/[^a-zA-Z0-9_\.-]/', '_', pathinfo($orig_name, PATHINFO_FILENAME));
        $saved_name = 'dq_' . time() . '_' . mt_rand(1000, 9999) . '_' . substr($clean_base, 0, 50) . '.' . $ext;
        $dest_path  = $upload_path . $saved_name;

        if (!@move_uploaded_file($tmp_name, $dest_path)) {
            $error_msg = 'Failed to save uploaded file on server.';
            return null;
        }

        return [
            'file_name' => $saved_name,
            'orig_name' => $orig_name,
            'file_url'  => base_url('uploads/' . $saved_name),
            'ext'       => $ext,
            'size'      => round($size / 1024, 2),
            'is_image'  => in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true),
            'is_video'  => in_array($ext, ['mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'], true),
            'is_pdf'    => ($ext === 'pdf'),
        ];
    }

    /**
     * Async AJAX endpoint to upload Dispatch Item Query file/video with progress feedback.
     */
    public function upload_dispatch_query_media()
    {
        header('Content-Type: application/json');
        $user_type = $this->session->userdata('user_type');
        $this->load->helper('permission_helper');
        if ($user_type != 1 && !(function_exists('check_permission') && check_permission('dispatch_item_query_add'))) {
            $this->output->set_status_header(403);
            echo json_encode([
                'status'  => 'error',
                'message' => 'Permission denied. You do not have permission to Add / Raise Item Query.',
            ]);
            return;
        }

        $error_msg = '';
        $uploaded = $this->_upload_dispatch_query_file('file', $error_msg);
        if (empty($uploaded)) {
            $this->output->set_status_header(400);
            echo json_encode([
                'status'  => 'error',
                'message' => $error_msg !== '' ? $error_msg : 'Upload failed.',
            ]);
            return;
        }

        echo json_encode(array_merge([
            'status'  => 'success',
            'message' => 'File uploaded & processed successfully.',
        ], $uploaded));
    }

    /**
     * Validate and normalize a single Modular Dispatch Item Query entry.
     */
    private function _prepare_dispatch_query_entry(array $entry, $allow_direct_file = false, &$error_msg = '')
    {
        $query_type         = trim((string)($entry['query_type'] ?? ''));
        $remarks            = trim((string)($entry['remarks'] ?? ''));
        $box_no             = trim((string)($entry['box_no'] ?? ''));
        $box_no_or_area     = trim((string)($entry['box_no_or_area'] ?? ''));
        $received_size      = trim((string)($entry['received_size'] ?? ''));
        $required_size      = trim((string)($entry['required_size'] ?? ''));
        $reason_req         = trim((string)($entry['reason_of_requirement'] ?? ''));
        $uploaded_file_name = trim((string)($entry['uploaded_file_name'] ?? ''));

        $allowed_types = [
            'Size Issue — Cut list Error',
            'Validation Error / Additional Requirement',
            'Material missing / damaged',
            'Scratch Issue',
        ];
        if (!in_array($query_type, $allowed_types, true)) {
            $error_msg = 'Please select a valid Query Type.';
            return null;
        }
        if ($remarks === '') {
            $error_msg = 'Please enter Remarks.';
            return null;
        }

        $save_box_no        = null;
        $save_received_size = null;
        $save_required_size = null;
        $save_reason        = null;

        if ($query_type === 'Size Issue — Cut list Error') {
            if ($box_no === '' || $received_size === '' || $required_size === '') {
                $error_msg = 'Please fill Box No, Received Size, and Required Size.';
                return null;
            }
            $save_box_no        = $box_no;
            $save_received_size = $received_size;
            $save_required_size = $required_size;
        } elseif ($query_type === 'Validation Error / Additional Requirement') {
            $area_val = $box_no_or_area !== '' ? $box_no_or_area : $box_no;
            if ($area_val === '' || $reason_req === '' || $required_size === '') {
                $error_msg = 'Please fill Box No or Area, Reason of Requirement, and Required Size.';
                return null;
            }
            $save_box_no        = $area_val;
            $save_reason        = $reason_req;
            $save_required_size = $required_size;
        }

        $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'];
        $file_name = null;

        if ($uploaded_file_name !== '') {
            $safe_name = basename($uploaded_file_name);
            $ext = strtolower(pathinfo($safe_name, PATHINFO_EXTENSION));
            if (preg_match('/^[a-zA-Z0-9_\.\-]+$/', $safe_name) && in_array($ext, $allowed_exts, true) && is_file(FCPATH . 'uploads/' . $safe_name)) {
                $file_name = $safe_name;
            }
        }

        if ($allow_direct_file && empty($file_name) && !empty($_FILES['file']['name'])) {
            $upload_err = '';
            $uploaded = $this->_upload_dispatch_query_file('file', $upload_err);
            if (!empty($uploaded['file_name'])) {
                $file_name = $uploaded['file_name'];
            } else {
                $error_msg = $upload_err !== '' ? $upload_err : 'File upload failed.';
                return null;
            }
        }

        if (empty($file_name)) {
            $error_msg = 'Upload File is mandatory. Please upload an image, video, or PDF and wait for upload to complete.';
            return null;
        }

        return [
            'query_type'            => $query_type,
            'box_no'                => $save_box_no,
            'received_size'         => $save_received_size,
            'required_size'         => $save_required_size,
            'reason_of_requirement' => $save_reason,
            'remarks'               => $remarks,
            'file_name'             => $file_name,
        ];
    }

    /**
     * Raise one or multiple structured Modular Dispatch Item Queries with mandatory Photo/Video/PDF proof.
     */
    public function add_dispatch_query()
    {
        $dispatch_id = (int)$this->input->post('dispatch_id', true);
        $client_id   = (int)$this->input->post('client_id', true);

        $referer = !empty($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : base_url('admin/client/details/' . $client_id . '/dispatch');

        $user_type = $this->session->userdata('user_type');
        $this->load->helper('permission_helper');
        if ($user_type != 1 && !(function_exists('check_permission') && check_permission('dispatch_item_query_add'))) {
            set_message('error', 'Permission denied. You do not have permission to Add / Raise Item Query.');
            redirect($referer);
            return;
        }

        $dispatch_row = $this->db->where('id', $dispatch_id)->where('client_id', $client_id)->get('tbl_client_dispatch')->row();
        if (empty($dispatch_row) || $dispatch_row->status !== 'Approved' || empty($dispatch_row->is_recived) || (int)$dispatch_row->is_recived !== 1) {
            set_message('error', 'Item Query can only be raised after the item is Accepted, Field Dispatched, and marked Received in Dispatch Status.');
            redirect($referer);
            return;
        }

        $raw_queries_json = trim((string)$this->input->post('queries_json', false));
        $prepared_rows = [];

        if ($raw_queries_json !== '') {
            $decoded_list = json_decode($raw_queries_json, true);
            if (!is_array($decoded_list) || empty($decoded_list)) {
                set_message('error', 'Please add and save at least one valid query before submitting.');
                redirect($referer);
                return;
            }
            foreach ($decoded_list as $idx => $entry) {
                if (!is_array($entry)) {
                    set_message('error', 'Invalid query payload at item #' . ($idx + 1) . '.');
                    redirect($referer);
                    return;
                }
                $err = '';
                $clean = $this->_prepare_dispatch_query_entry($entry, false, $err);
                if (empty($clean)) {
                    set_message('error', 'Query #' . ($idx + 1) . ': ' . $err);
                    redirect($referer);
                    return;
                }
                $prepared_rows[] = $clean;
            }
        } else {
            $single_entry = [
                'query_type'            => $this->input->post('query_type', true),
                'remarks'               => $this->input->post('remarks', true),
                'box_no'                => $this->input->post('box_no', true),
                'box_no_or_area'        => $this->input->post('box_no_or_area', true),
                'received_size'         => $this->input->post('received_size', true),
                'required_size'         => $this->input->post('required_size', true),
                'reason_of_requirement' => $this->input->post('reason_of_requirement', true),
                'uploaded_file_name'    => $this->input->post('uploaded_file_name', true),
            ];
            $err = '';
            $clean = $this->_prepare_dispatch_query_entry($single_entry, true, $err);
            if (empty($clean)) {
                set_message('error', $err);
                redirect($referer);
                return;
            }
            $prepared_rows[] = $clean;
        }

        $this->_ensure_dispatch_query_columns();

        $now = date('Y-m-d H:i:s');
        $uid = (int)$this->session->userdata('user_id');

        $inserted_codes = [];
        $this->db->trans_start();
        foreach ($prepared_rows as $row_data) {
            $this->db->insert('tbl_client_dispatch_item_query', array_merge($row_data, [
                'client_id'    => $client_id,
                'dispatch_id'  => $dispatch_id,
                'status'       => 'Pending',
                'uploaded_by'  => $uid,
                'created_date' => $now,
                'updated_date' => $now,
            ]));
            $new_qid = (int)$this->db->insert_id();
            if ($new_qid > 0) {
                $qcode = $this->_format_dispatch_query_code($new_qid);
                $this->db->where('id', $new_qid)->update('tbl_client_dispatch_item_query', ['query_code' => $qcode]);
                $inserted_codes[] = $qcode;
            }
        }
        $this->db->trans_complete();

        if ($this->db->trans_status() === FALSE) {
            set_message('error', 'Something went wrong while saving queries.');
            redirect($referer);
            return;
        }

        $inserted_count = count($prepared_rows);
        $codes_summary  = !empty($inserted_codes) ? ('[' . implode(', ', $inserted_codes) . '] ') : '';
        $client = $this->db->select('client_sr_id, name')->where('client_id', $client_id)->get('tbl_client')->row();
        $clientName = trim((string)($client->name ?? 'Client')) . (!empty($client->client_sr_id) ? ' (' . $client->client_sr_id . ')' : '');
        $dispatchFileName = !empty($dispatch_row->lot_type) ? $dispatch_row->lot_type : ($dispatch_row->file_name ?? 'Dispatch Item');
        $types_summary = implode(', ', array_unique(array_column($prepared_rows, 'query_type')));
        $message = ($inserted_count > 1)
            ? ($codes_summary . $inserted_count . ' Queries [' . $types_summary . '] for ' . $clientName . ' (' . $dispatchFileName . ') have been raised')
            : ($codes_summary . '[' . $types_summary . '] Query for ' . $clientName . ' (' . $dispatchFileName . ') has been raised');

        $this->_send_dispatch_module_notifications(
            $client_id,
            'Modular Dispatch Query Raised',
            $message,
            'dispatch',
            ['dispatch_item_query_resolve'],
            !empty($dispatch_row->uploaded_by) ? [(int)$dispatch_row->uploaded_by] : [],
            $uid
        );

        set_message('success', $inserted_count > 1 ? ($inserted_count . ' Queries added successfully') : 'Query added successfully');
        redirect($referer);
    }

    /**
     * Async AJAX endpoint to upload resolution proof (image/video/PDF) for Dispatch Item Query.
     */
    public function upload_dispatch_query_resolve_media()
    {
        header('Content-Type: application/json');
        $this->load->helper('permission_helper');
        $user_type = $this->session->userdata('user_type');

        $has_q_perm = ($user_type == 1) || (function_exists('check_permission') && (check_permission('dispatch_item_query_resolve') || check_permission('dispatch_item_query_add')));
        if (!$has_q_perm) {
            $this->output->set_status_header(403);
            echo json_encode([
                'status'  => 'error',
                'message' => 'Permission denied. You do not have permission to upload Query Comment / Resolution proof.',
            ]);
            return;
        }

        $client_id = (int)$this->input->post('client_id', true);
        $query_id  = (int)$this->input->post('query_id', true);
        if ($client_id <= 0 || $query_id <= 0) {
            $this->output->set_status_header(400);
            echo json_encode(['status' => 'error', 'message' => 'Invalid client or query ID.']);
            return;
        }

        $this->_ensure_dispatch_query_columns();
        $row = $this->db->where('id', $query_id)->where('client_id', $client_id)->get('tbl_client_dispatch_item_query')->row();
        if (empty($row)) {
            $this->output->set_status_header(404);
            echo json_encode(['status' => 'error', 'message' => 'Dispatch item query not found.']);
            return;
        }
        if (!empty($row->status) && $row->status === 'Resolved') {
            $this->output->set_status_header(400);
            echo json_encode(['status' => 'error', 'message' => 'This item query is already Resolved and is locked.']);
            return;
        }

        $allowed_exts  = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'];
        $invalid_files = [];
        $uploaded = $this->_upload_dir_media_files('step_media', 'dispatch_items', 'disp_resolve', $allowed_exts, $invalid_files);
        if (!empty($invalid_files)) {
            $this->output->set_status_header(400);
            echo json_encode(['status' => 'error', 'message' => 'Invalid file type or upload error: ' . implode(', ', $invalid_files)]);
            return;
        }
        if (empty($uploaded)) {
            $this->output->set_status_header(400);
            echo json_encode(['status' => 'error', 'message' => 'Please select at least one image, video, or PDF file to upload.']);
            return;
        }

        echo json_encode([
            'status'  => 'success',
            'files'   => $uploaded,
            'message' => count($uploaded) . ' resolution file(s) uploaded successfully.',
        ]);
    }

    /**
     * Add an intermediate comment (+ optional proof media) on a Dispatch Item Query.
     */
    public function add_dispatch_query_comment()
    {
        $query_id     = (int)$this->input->post('query_id', true);
        $client_id    = (int)$this->input->post('client_id', true);
        $comment_text = trim((string)$this->input->post('comment_text', true));
        $is_ajax      = $this->input->is_ajax_request();

        $fallback_url = $client_id > 0
            ? base_url('admin/client/details/' . $client_id . '/dispatch')
            : (!empty($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : base_url('admin/client/manage_client'));
        $redirect_url = !empty($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : $fallback_url;

        $user_type = $this->session->userdata('user_type');
        $this->load->helper('permission_helper');
        $can_comment = ($user_type == 1) || (function_exists('check_permission') && (check_permission('dispatch_item_query_add') || check_permission('dispatch_item_query_resolve')));
        if (!$can_comment) {
            if ($is_ajax) {
                header('Content-Type: application/json');
                $this->output->set_status_header(403);
                echo json_encode(['status' => 'error', 'message' => 'Permission denied to comment on this query.']);
                return;
            }
            set_message('error', 'Permission denied to comment on this query.');
            redirect($redirect_url);
            return;
        }

        if ($query_id <= 0 || $client_id <= 0 || $comment_text === '') {
            $msg = 'Please enter a comment before submitting.';
            if ($is_ajax) {
                header('Content-Type: application/json');
                $this->output->set_status_header(400);
                echo json_encode(['status' => 'error', 'message' => $msg]);
                return;
            }
            set_message('error', $msg);
            redirect($redirect_url);
            return;
        }

        $this->_ensure_dispatch_query_columns();
        $query_row = $this->db->where('id', $query_id)->where('client_id', $client_id)->get('tbl_client_dispatch_item_query')->row();
        if (empty($query_row)) {
            $msg = 'Dispatch item query record not found.';
            if ($is_ajax) {
                header('Content-Type: application/json');
                $this->output->set_status_header(404);
                echo json_encode(['status' => 'error', 'message' => $msg]);
                return;
            }
            set_message('error', $msg);
            redirect($redirect_url);
            return;
        }
        if (!empty($query_row->status) && $query_row->status === 'Resolved') {
            $msg = 'This query is already Final Resolved and locked.';
            if ($is_ajax) {
                header('Content-Type: application/json');
                $this->output->set_status_header(400);
                echo json_encode(['status' => 'error', 'message' => $msg]);
                return;
            }
            set_message('error', $msg);
            redirect($redirect_url);
            return;
        }

        $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'];
        $media_clean  = $this->_validate_dir_media_json($this->input->post('comment_media', false), 'dispatch_items');
        if (empty($media_clean) && !empty($_FILES['comment_media_files']['name'])) {
            $invalid_files = [];
            $media_clean = $this->_upload_dir_media_files('comment_media_files', 'dispatch_items', 'disp_qcmt', $allowed_exts, $invalid_files);
            if (!empty($invalid_files)) {
                $msg = 'Invalid comment media file: ' . implode(', ', $invalid_files);
                if ($is_ajax) {
                    header('Content-Type: application/json');
                    $this->output->set_status_header(400);
                    echo json_encode(['status' => 'error', 'message' => $msg]);
                    return;
                }
                set_message('error', $msg);
                redirect($redirect_url);
                return;
            }
        }

        $user_id = (int)$this->session->userdata('user_id');
        $cmt_id  = $this->_log_dispatch_query_comment($query_id, $client_id, $comment_text, 'Comment', $media_clean, $user_id);
        $this->db->where('id', $query_id)->update('tbl_client_dispatch_item_query', ['updated_date' => date('Y-m-d H:i:s')]);

        $qcode        = !empty($query_row->query_code) ? $query_row->query_code : $this->_format_dispatch_query_code($query_id);
        $client_row   = $this->db->select('name')->where('client_id', $client_id)->get('tbl_client')->row();
        $client_name  = $client_row->name ?? 'Client';
        $notify_msg   = '[' . $qcode . '] Comment added for ' . $client_name . ': ' . $comment_text;
        $this->_notify_dispatch_query_event($client_id, $query_row, $notify_msg, $user_id);

        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'success', 'comment_id' => $cmt_id, 'query_code' => $qcode, 'message' => 'Comment added successfully.']);
            return;
        }
        set_message('success', 'Comment added to ' . $qcode . ' successfully.');
        redirect($redirect_url);
    }

    /**
     * Step 6 Query Action: Either Final Resolve (with comment) OR Initiate Re-Dispatch against this Query ID
     * (Permission: dispatch_item_query_resolve).
     */
    public function resolve_dispatch_query()
    {
        $query_id          = (int)$this->input->post('query_id', true);
        $client_id         = (int)$this->input->post('client_id', true);
        $resolve_remarks   = trim((string)$this->input->post('resolve_remarks', true));
        $resolution_action = trim((string)$this->input->post('resolution_action', true));
        if (!in_array($resolution_action, ['resolve', 'redispatch'], true)) {
            $resolution_action = 'resolve';
        }

        $fallback_url = $client_id > 0
            ? base_url('admin/client/details/' . $client_id . '/dispatch')
            : (!empty($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : base_url('admin/client/manage_client'));
        $redirect_url = !empty($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : $fallback_url;

        $user_type = $this->session->userdata('user_type');
        $this->load->helper('permission_helper');
        if ($user_type != 1 && !(function_exists('check_permission') && check_permission('dispatch_item_query_resolve'))) {
            set_message('error', 'Permission denied. You do not have Resolve Item Query permission.');
            redirect($redirect_url);
            return;
        }

        if ($query_id <= 0 || $client_id <= 0) {
            set_message('error', 'Invalid Dispatch Query or Client ID.');
            redirect($redirect_url);
            return;
        }

        if ($resolve_remarks === '') {
            set_message('error', 'Please enter Resolution Comment / Remarks.');
            redirect($redirect_url);
            return;
        }

        $this->_ensure_dispatch_item_workflow_columns();
        $this->_ensure_dispatch_query_columns();
        $query_row = $this->db->where('id', $query_id)->where('client_id', $client_id)->get('tbl_client_dispatch_item_query')->row();
        if (empty($query_row)) {
            set_message('error', 'Dispatch item query record not found.');
            redirect($redirect_url);
            return;
        }
        if (!empty($query_row->status) && $query_row->status === 'Resolved') {
            set_message('error', 'This item query is already Resolved and is locked.');
            redirect($redirect_url);
            return;
        }

        $qcode = !empty($query_row->query_code) ? $query_row->query_code : $this->_format_dispatch_query_code($query_id);

        $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'];
        $media_clean  = $this->_validate_dir_media_json($this->input->post('resolve_media', false), 'dispatch_items');
        if (empty($media_clean) && !empty($_FILES['resolve_media_files']['name'])) {
            $invalid_files = [];
            $media_clean = $this->_upload_dir_media_files('resolve_media_files', 'dispatch_items', 'disp_resolve', $allowed_exts, $invalid_files);
            if (!empty($invalid_files)) {
                set_message('error', 'Invalid resolution media file: ' . implode(', ', $invalid_files));
                redirect($redirect_url);
                return;
            }
        }

        $now     = date('Y-m-d H:i:s');
        $user_id = (int)$this->session->userdata('user_id');

        $client_row   = $this->db->select('name')->where('client_id', $client_id)->get('tbl_client')->row();
        $dispatch_row = $this->db->select('file_name')->where('id', $query_row->dispatch_id)->get('tbl_client_dispatch')->row();
        $client_name  = $client_row->name ?? 'Client';
        $item_name    = $dispatch_row->file_name ?? 'Dispatch Item';
        $q_label      = !empty($query_row->query_type) ? '[' . $query_row->query_type . '] ' : '';

        if ($resolution_action === 'redispatch') {
            // Ensure there isn't already an active un-rejected & un-received re-dispatch for this query
            $in_progress = $this->db
                ->where('parent_query_id', $query_id)
                ->where('client_id', $client_id)
                ->group_start()
                    ->where('status IS NULL', null, false)
                    ->or_where('status !=', 'Reject')
                ->group_end()
                ->group_start()
                    ->where('is_recived IS NULL', null, false)
                    ->or_where('is_recived !=', 1)
                ->group_end()
                ->get('tbl_client_dispatch')
                ->row();
            if (!empty($in_progress)) {
                set_message('error', 'A Re-Dispatch (' . $in_progress->file_name . ') for ' . $qcode . ' is already in progress. Complete Step 4 Received or Reject it before initiating another.');
                redirect($redirect_url);
                return;
            }

            $saved = $this->db->where('id', $query_id)->update('tbl_client_dispatch_item_query', [
                'status'               => 'Re-Dispatch Required',
                'active_redispatch_id' => null,
                'updated_date'         => $now,
            ]);
            if (!$saved) {
                set_message('error', 'Failed to initiate re-dispatch. Please try again.');
                redirect($redirect_url);
                return;
            }

            $this->_log_dispatch_query_comment($query_id, $client_id, $resolve_remarks, 'Re-Dispatch Required', $media_clean, $user_id);
            $notify_msg = '[' . $qcode . '] ' . $q_label . 'Re-Dispatch required for ' . $client_name . ' (' . $item_name . '): ' . $resolve_remarks;
            $this->_notify_dispatch_query_event($client_id, $query_row, $notify_msg, $user_id);
            set_message('success', 'Re-Dispatch initiated for ' . $qcode . '. Upload replacement dispatch photos in Step 1 against ' . $qcode . '.');
            redirect($redirect_url);
            return;
        }

        // Final Resolve (with comment + optional proof)
        $update_data = [
            'status'          => 'Resolved',
            'resolve_remarks' => $resolve_remarks,
            'resolve_media'   => !empty($media_clean) ? json_encode($media_clean) : null,
            'resolved_by'     => $user_id,
            'resolved_at'     => $now,
            'updated_date'    => $now,
        ];

        $saved = $this->db->where('id', $query_id)->update('tbl_client_dispatch_item_query', $update_data);
        if (!$saved) {
            set_message('error', 'Failed to resolve item query. Please try again.');
            redirect($redirect_url);
            return;
        }

        $this->_log_dispatch_query_comment($query_id, $client_id, $resolve_remarks, 'Resolved', $media_clean, $user_id);
        $notify_msg = '[' . $qcode . '] ' . $q_label . 'Query resolved for ' . $client_name . ' (' . $item_name . '): ' . $resolve_remarks;
        $this->_notify_dispatch_query_event($client_id, $query_row, $notify_msg, $user_id);

        set_message('success', 'Item query ' . $qcode . ' resolved successfully.');
        redirect($redirect_url);
    }


    /**
     * Reset a dispatch request status back to Pending (Permission: dispatch_date_approval).
     */
    public function reset_dispatch_request_status($design_id = null, $client_id = null)
    {
        $design_id = (int)$design_id;
        $client_id = (int)$client_id;

        if ($design_id <= 0) {
            set_message('error', 'Invalid Dispatch Request ID.');
            redirect($client_id > 0 ? ('admin/client/details/' . $client_id . '/dispatch') : 'admin/client/manage_client');
            return;
        }

        $row = $this->db->where('id', $design_id)->get('tbl_client_service_request')->row();
        if (empty($row)) {
            set_message('error', 'Dispatch request not found.');
            redirect($client_id > 0 ? ('admin/client/details/' . $client_id . '/dispatch') : 'admin/client/manage_client');
            return;
        }

        $target_cid = ($client_id > 0) ? $client_id : (int)$row->client_id;

        $user_type = $this->session->userdata('user_type');
        if ($user_type != 1) {
            set_message('error', 'Permission denied. Only Admin can reset Dispatch Request status.');
            redirect('admin/client/details/' . $target_cid . '/dispatch');
            return;
        }

        $this->db->where('id', $design_id)->update('tbl_client_service_request', [
            'status'              => 'Pending',
            'remark'              => null,
            'status_approve_by'   => null,
            'status_approve_date' => null,
            'updated_date'        => date('Y-m-d H:i:s'),
        ]);

        set_message('success', 'Dispatch request status reset to Pending.');
        redirect('admin/client/details/' . $target_cid . '/dispatch');
    }

    public function client_request_status()
    {

        // print_r($_POST);
        // exit();
        // Security check
        if (!$this->input->post('design_id')) {
            set_message('error', 'Invalid Client');
            redirect('admin/client/manage_client');
        }

        $design_id = $this->input->post('design_id', true);
        $client_id = $this->input->post('client_id', true);
        $status    = $this->input->post('status');
        $remarks   = $this->input->post('remark');
        $request_done   = $this->input->post('request_done');
        $request_type   = $this->input->post('request_type');

        $is_reset = ($status === 'Reset');

        if ($is_reset) {
            if ($this->session->userdata('user_type') != 1) {
                set_message('error', 'Permission denied. Only Admin can reset Dispatch Request status.');
                redirect(!empty($client_id) ? ('admin/client/details/' . (int)$client_id . '/dispatch') : 'admin/client/manage_client');
                return;
            }
            $status = 'Pending';
            $this->db->where('id', $design_id);
            $update = $this->db->update('tbl_client_service_request', [
                'status'              => 'Pending',
                'remark'              => null,
                'status_approve_by'   => null,
                'status_approve_date' => null,
                'updated_date'        => date('Y-m-d H:i:s'),
            ]);
        } else {
            if ($request_done == 'Done' && $request_type == 'KT1') {

                $data = array(
                    'status' => 'Approved',
                    'request_done' => $request_done,
                    'status_approve_by' => $this->session->userdata('user_id'),
                    'status_approve_date' => date('Y-m-d H:i:s'),
                );
            } else if ($request_done == 'Reject' && $request_type == 'KT1') {

                $data = array(
                    'status' => 'Approved',
                    'request_done' => $request_done,
                    'status_approve_by' => $this->session->userdata('user_id'),
                    'status_approve_date' => date('Y-m-d H:i:s'),
                );
            } else if ($request_done == 'Reject') {

                $data = array(
                    'status' => 'Pending',
                    'status_approve_by' => $this->session->userdata('user_id'),
                    'status_approve_date' => date('Y-m-d H:i:s'),
                );
            } else {

                $data = array(
                    'status' => $this->input->post('status', true),
                    'loose_furniture_dispatch_date' => $this->input->post('loose_furniture_dispatch_date', true),
                    'status_approve_by' => $this->session->userdata('user_id'),
                    'status_approve_date' => date('Y-m-d H:i:s'),
                );
            }
            if ($status == 'Reject' || $request_done == 'Reject') {
                $data['remark'] = $remarks;
            } else {
                $data['remark'] = null;
            }


            // Remove empty values
            foreach ($data as $key => $value) {
                if ($value === '' || $value === null) {
                    unset($data[$key]);
                }
            }

            // Update query
            $this->db->where('id', $design_id);
            $update = $this->db->update('tbl_client_service_request', $data);
        }



        if ($update) {


            $request = $this->db
                ->where('id', $design_id)
                ->get('tbl_client_service_request')
                ->row();



            $team_members = get_client_team_members($client_id);




            $allowed_roles = ['Designer', 'Project Coordinator'];

            if ($request->request_type == 'dispatch') {
                $allowed_roles = ['Designer', 'Project Coordinator', 'SPM', 'Project Manager', 'Supervisor'];
            }


            foreach ($team_members as $member) {

                $role = $member->member_profile;
                $user_id = $member->user_id;


                if (!in_array($role, $allowed_roles)) {
                    continue;
                }


                if ($user_id == $this->session->userdata('user_id')) {
                    continue;
                }


                $client = $this->db
                    ->where('client_id', $client_id)
                    ->get('tbl_client')
                    ->row();

                $clientName = $client->name ?? 'N/A';
                $userName = $_SESSION['user_name'] ?? 'User';
                $subject = 'Your ' . $request->request_type . ' request has been ' . ($status ?? $request_done) . ' for ' . $clientName . ' for ' . $request->request_date;

                $message =  'Your ' . $request->request_type . ' request has been ' . ($status ?? $request_done) . ' for ' . $clientName . ' for ' . $request->request_date;

                if ($request->request_type == 'dispatch') {
                    $dispatch_status_lbl = ($status === 'Approved') ? 'Accepted' : $status;
                    $message =  'Dispatch for ' . $clientName . ' has been ' . $dispatch_status_lbl;
                }

                add_notification([
                    'to_user_id'   => $user_id,
                    'from_user_id' => $this->session->userdata('user_id'),
                    'description' =>  $message,
                    'link' => 'admin/client/details/' . $client_id . '/kt',
                    'value' => $message,
                ]);

                show_notification([$user_id]);
            }



            if ($status == 'Approved' && $request->request_type == 'KT1') {


                $role_permission_map = [

                    'SPM' => ['execution_timeline', 'kt_accept'],

                    'Design Manager' => ['execution_timeline'],

                    'Project Manager' => ['execution_timeline', 'validation_accept', 'kt_ack'],

                    'Supervisor' => ['execution_timeline', 'store_purchase_request', 'purchase_request'],

                    'QC' => ['execution_timeline', 'final_drawing', 'bom', 'three_d', 'drawing', 'validation']

                ];


                $team_members = get_client_team_members($client_id);
                $allowed_roles = ['Designer', 'Project Coordinator'];

                foreach ($team_members as $member) {

                    $role = $member->member_profile;
                    $user_id = $member->user_id;


                    //  if (!in_array($role, $allowed_roles)) {
                    //     continue;
                    // }


                    //  if ($user_id == $this->session->userdata('user_id')) {
                    //     continue;
                    // }


                    //      $client = $this->db
                    //         ->where('client_id', $client_id)
                    //         ->get('tbl_client')
                    //         ->row();

                    //     $clientName = $client->name ?? 'N/A';
                    //      $userName = $_SESSION['user_name'] ?? 'User';
                    //     $subject =  ' Your KT request for '.$clientName.' has been accepted';
                    //    $message =  $userName. ' has requested KT for '.$clientName;



                    // add_notification([
                    //     'to_user_id'   => $user_id,
                    //     'from_user_id' => $this->session->userdata('user_id'),
                    //     'description' =>  $message,
                    //     'link' => 'admin/client/details/'.$client_id.'/kt',
                    //     'value' => $message,
                    // ]);

                    // show_notification([$user_id]);




                    if (isset($role_permission_map[$role])) {

                        $permissions = $role_permission_map[$role];

                        foreach ($permissions as $perm) {

                            $perm_exists = $this->db
                                ->where('client_id', $client_id)
                                ->where('user_id', $user_id)
                                ->where('permission_key', $perm)
                                ->get('operation_permissions')
                                ->row();

                            if (!$perm_exists) {

                                $this->db->insert('operation_permissions', [
                                    'client_id'     => $client_id,
                                    'user_id'       => $user_id,
                                    'permission_key' => $perm,
                                    'created_at'    => date('Y-m-d H:i:s')
                                ]);
                            }
                        }
                    }
                }
            }



            if ($status == 'Approved' && $request->request_type == 'purchase') {






                $role_permission_map = [

                    'Factory Store' => ['dispatch'],

                    'Factory Planning Team' => ['dispatch'],

                    'Factory Production Team' => ['dispatch'],

                    'QC Factory' => ['dispatch']

                ];


                $team_members = get_client_team_members($client_id);
                foreach ($team_members as $member) {

                    $role = $member->member_profile;
                    $user_id = $member->user_id;

                    if (isset($role_permission_map[$role])) {

                        $permissions = $role_permission_map[$role];

                        foreach ($permissions as $perm) {

                            $perm_exists = $this->db
                                ->where('client_id', $client_id)
                                ->where('user_id', $user_id)
                                ->where('permission_key', $perm)
                                ->get('operation_permissions')
                                ->row();

                            if (!$perm_exists) {

                                $this->db->insert('operation_permissions', [
                                    'client_id'     => $client_id,
                                    'user_id'       => $user_id,
                                    'permission_key' => $perm,
                                    'created_at'    => date('Y-m-d H:i:s')
                                ]);
                            }
                        }
                    }
                }
            }

            // Send email notification to assigned Designer on KT Accepted (Done) or KT Rejected
            $is_kt_request = ($request_type == 'KT1' || (isset($request->request_type) && in_array($request->request_type, ['KT', 'KT1'])));
            if ($is_kt_request && ($request_done == 'Done' || $request_done == 'Reject' || $status == 'Reject')) {
                // 1. Fetch assigned designers for this client/project
                $assigned_designers = $this->db
                    ->select('t.user_id, a.fullname, u.email, t.member_profile')
                    ->from('tbl_client_assign_team t')
                    ->join('tbl_account_details a', 'a.user_id = t.user_id', 'left')
                    ->join('tbl_users u', 'u.user_id = t.user_id', 'left')
                    ->where('t.client_id', $client_id)
                    ->group_start()
                    ->where('t.member_profile', 'Designer')
                    ->or_where('t.member_profile', 'Interior Designer')
                    ->or_like('t.member_profile', 'Designer')
                    ->group_end()
                    ->get()
                    ->result();

                // 2. Fallback: check if member has designation matching 'Designer' (excluding Manager)
                if (empty($assigned_designers)) {
                    $assigned_designers = $this->db
                        ->select('t.user_id, a.fullname, u.email, t.member_profile')
                        ->from('tbl_client_assign_team t')
                        ->join('tbl_account_details a', 'a.user_id = t.user_id', 'left')
                        ->join('tbl_designations d', 'd.designations_id = a.designations_id', 'left')
                        ->join('tbl_users u', 'u.user_id = t.user_id', 'left')
                        ->where('t.client_id', $client_id)
                        ->like('d.designations', 'Designer')
                        ->not_like('d.designations', 'Manager')
                        ->get()
                        ->result();
                }

                // 3. Fallback: Design Manager assigned to project
                if (empty($assigned_designers)) {
                    $assigned_designers = $this->db
                        ->select('t.user_id, a.fullname, u.email, t.member_profile')
                        ->from('tbl_client_assign_team t')
                        ->join('tbl_account_details a', 'a.user_id = t.user_id', 'left')
                        ->join('tbl_users u', 'u.user_id = t.user_id', 'left')
                        ->where('t.client_id', $client_id)
                        ->where('t.member_profile', 'Design Manager')
                        ->get()
                        ->result();
                }

                // 4. Fallback: requested_by user from KT request
                if (empty($assigned_designers) && !empty($request->requested_by)) {
                    $requester = $this->db
                        ->select('u.user_id, a.fullname, u.email')
                        ->from('tbl_users u')
                        ->join('tbl_account_details a', 'a.user_id = u.user_id', 'left')
                        ->where('u.user_id', $request->requested_by)
                        ->get()
                        ->row();
                    if (!empty($requester)) {
                        $assigned_designers = [$requester];
                    }
                }

                $client = $this->db
                    ->where('client_id', $client_id)
                    ->get('tbl_client')
                    ->row();

                $client_name = !empty($client->name) ? trim($client->name) : 'Client';
                $project_id  = !empty($client->client_sr_id) ? trim($client->client_sr_id) : ('HC' . $client_id);

                $this->load->model('settings_model');

                $sent_emails = [];
                if (!empty($assigned_designers)) {
                    foreach ($assigned_designers as $designer_row) {
                        $designer_email = trim($designer_row->email ?? '');
                        if (empty($designer_email) || in_array($designer_email, $sent_emails)) {
                            continue;
                        }
                        $sent_emails[] = $designer_email;
                        $designer_name = !empty($designer_row->fullname) ? trim($designer_row->fullname) : 'Designer';

                        if ($request_done == 'Done') {
                            // KT Accepted
                            $mail_subject = "KT Accepted | " . $client_name . " – " . $project_id;
                            $mail_body = "Dear " . html_escape($designer_name) . ",<br><br>"
                                . "This is to inform you that the Knowledge Transfer (KT) for " . html_escape($client_name) . " – " . html_escape($project_id) . " has been successfully accepted on CRM.<br><br>"
                                . "KT Status: Accepted<br><br>"
                                . "Kindly proceed with the next stage of the project as per the defined workflow.<br><br>"
                                . "Regards,";
                            $notif_desc = "Knowledge Transfer (KT) for " . $client_name . " (" . $project_id . ") has been accepted.";
                        } else {
                            // KT Rejected
                            $rejection_reason = !empty($remarks) ? trim($remarks) : (!empty($request->remark) ? trim($request->remark) : 'N/A');
                            $mail_subject = "KT Rejected | " . $client_name . " – " . $project_id;
                            $mail_body = "Dear " . html_escape($designer_name) . ",<br><br>"
                                . "This is to inform you that the Knowledge Transfer (KT) for " . html_escape($client_name) . " – " . html_escape($project_id) . " has been rejected on CRM.<br><br>"
                                . "KT Status: Rejected<br>"
                                . "Reason for Rejection: " . nl2br(html_escape($rejection_reason)) . "<br><br>"
                                . "You are requested to review the rejection remarks, make the necessary corrections, and resubmit the KT on CRM for approval.<br><br>"
                                . "Regards,";
                            $notif_desc = "Knowledge Transfer (KT) for " . $client_name . " (" . $project_id . ") has been rejected. Reason: " . $rejection_reason;
                        }

                        $params = [
                            'recipient'       => $designer_email,
                            'subject'         => $mail_subject,
                            'message'         => $mail_body,
                            'resourceed_file' => ''
                        ];
                        try {
                            $this->settings_model->send_email($params);
                        } catch (Exception $e) {
                            // Suppress mail error to ensure response completes
                        }

                        if (!empty($designer_row->user_id)) {
                            add_notification([
                                'to_user_id'   => $designer_row->user_id,
                                'from_user_id' => $this->session->userdata('user_id'),
                                'description'  => $notif_desc,
                                'link'         => 'admin/client/details/' . $client_id . '/kt',
                                'value'        => $mail_subject,
                            ]);
                        }
                    }
                }
            }

            set_message('success', 'Client Request Approved successfully');
        } else {
            set_message('error', 'Something went wrong, please try again');
        }


        //redirect('admin/client/details/' . $client_id . '/kt');
        redirect($_SERVER['HTTP_REFERER']);
    }



    public function set_final_design()
    {
        $design_id = $this->input->post('design_id');
        $client_id = $this->input->post('client_id');

        // first remove old final
        $this->db->where('client_id', $client_id);
        $this->db->update('tbl_client_two_d_design', ['is_final' => 0]);

        // set new final
        $this->db->where('id', $design_id);
        // $update = $this->db->update('tbl_client_two_d_design',['is_final'=>1]);
        $update = $this->db->update('tbl_client_two_d_design', [
            'is_final'      => 1,
            'set_final_date' => date('Y-m-d H:i:s')
        ]);

        $this->db->where('client_id', $client_id);
        $timeline_update = $this->db->update('timeline_manual_dates', [
            'dispatch_date' => date('Y-m-d', strtotime('+20 days'))
        ]);


        $client = $this->db
            ->where('client_id', $client_id)
            ->get('tbl_client')
            ->row();

        $design = $this->db
            ->where('id', $design_id)
            ->get('tbl_client_two_d_design')
            ->row();

        if ($update) {
            set_message('success', 'Validation Drawing has been final');
            // $subject = 'New Client (HC101855 - Mr {Name}) P2P file is Assigned to you'.($client->name ?? 'N/A');
            // $subject = 'Product File for Client '.($client->name ?? 'N/A');
            $subject = 'New Client (' . ($client->client_sr_id ?? 'N/A') . ' - Mr ' . ($client->name ?? 'N/A') . ') P2P file is Assigned to you';

            $message = 'New Client (' . ($client->client_sr_id ?? 'N/A') . ' - Mr ' . ($client->name ?? 'N/A') . ') P2P file is assigned to factory team.';

            if (!empty($design)) {
                if (!empty($design->upload_url)) {
                    $raw_url = trim($design->upload_url);
                    $full_url = (preg_match('/^https?:\/\//i', $raw_url)) ? $raw_url : 'http://' . $raw_url;
                    $message .= '<br><br><strong>Dwg cad file:</strong> <a href="' . $full_url . '" target="_blank">' . $raw_url . '</a>';
                }

                if (!empty($design->upload_file)) {
                    $files = json_decode($design->upload_file, true);
                    if (!empty($files) && is_array($files)) {
                        $message .= '<br><br><strong>Dwg pdf:</strong><br>';
                        foreach ($files as $file) {
                            if (is_array($file) && !empty($file['path'])) {
                                $file_url = base_url($file['path']);
                                $file_name = !empty($file['fileName']) ? $file['fileName'] : basename($file['path']);
                                $message .= '<a href="' . $file_url . '" target="_blank">' . $file_name . '</a>: ' . $file_url . '<br>';
                            } elseif (is_string($file)) {
                                $file_url = base_url($file);
                                $message .= '<a href="' . $file_url . '" target="_blank">' . $file_url . '</a><br>';
                            }
                        }
                    } elseif (is_string($design->upload_file)) {
                        $file_url = base_url($design->upload_file);
                        $message .= '<br><br><strong>Dwg pdf:</strong> <a href="' . $file_url . '" target="_blank">' . $file_url . '</a>';
                    }
                }
            }

            // $this->sendMailCommon([
            // 'user_id' => 240,
            // 'subject' => $subject,
            // 'message' => $message
            // ]);

            $this->sendMailCommonCC([
                'user_id' => 166,
                'subject' => $subject,
                'message' => $message
            ]);


            // $this->sendMailCommon([
            // 'user_id' => 239,
            // 'subject' => $subject,
            // 'message' => $message
            // ]);

            // $this->sendMailCommon([
            // 'user_id' => 167,
            // 'subject' => $subject,
            // 'message' => $message
            // ]);

            // $this->sendMailCommon([
            // 'user_id' => 56,
            // 'subject' => $subject,
            // 'message' => $message
            // ]);


            add_notification(array(
                'to_user_id' => 13,
                'from_user_id' => $this->session->userdata('user_id'),
                'description' =>  $message,
                'link' => 'admin/client/manage_client',
                'value' => $message,
            ));

            // Send email to assigned Designer(s) when Post Validation file is marked final
            if (!empty($design) && ($design->design_style == 'Post Validation Design' || empty($design->design_style))) {
                // 1. Fetch assigned designers for this client/project
                $assigned_designers = $this->db
                    ->select('t.user_id, a.fullname, u.email, t.member_profile')
                    ->from('tbl_client_assign_team t')
                    ->join('tbl_account_details a', 'a.user_id = t.user_id', 'left')
                    ->join('tbl_users u', 'u.user_id = t.user_id', 'left')
                    ->where('t.client_id', $client_id)
                    ->group_start()
                    ->where('t.member_profile', 'Designer')
                    ->or_where('t.member_profile', 'Interior Designer')
                    ->or_like('t.member_profile', 'Designer')
                    ->group_end()
                    ->get()
                    ->result();

                // 2. Fallback: check if member has designation matching 'Designer' (excluding Manager)
                if (empty($assigned_designers)) {
                    $assigned_designers = $this->db
                        ->select('t.user_id, a.fullname, u.email, t.member_profile')
                        ->from('tbl_client_assign_team t')
                        ->join('tbl_account_details a', 'a.user_id = t.user_id', 'left')
                        ->join('tbl_designations d', 'd.designations_id = a.designations_id', 'left')
                        ->join('tbl_users u', 'u.user_id = t.user_id', 'left')
                        ->where('t.client_id', $client_id)
                        ->like('d.designations', 'Designer')
                        ->not_like('d.designations', 'Manager')
                        ->get()
                        ->result();
                }

                // 3. Fallback: Design Manager assigned to project
                if (empty($assigned_designers)) {
                    $assigned_designers = $this->db
                        ->select('t.user_id, a.fullname, u.email, t.member_profile')
                        ->from('tbl_client_assign_team t')
                        ->join('tbl_account_details a', 'a.user_id = t.user_id', 'left')
                        ->join('tbl_users u', 'u.user_id = t.user_id', 'left')
                        ->where('t.client_id', $client_id)
                        ->where('t.member_profile', 'Design Manager')
                        ->get()
                        ->result();
                }

                // 4. Fallback: uploaded_by user if no team assignment exists
                if (empty($assigned_designers) && !empty($design->uploaded_by)) {
                    $uploader = $this->db
                        ->select('u.user_id, a.fullname, u.email')
                        ->from('tbl_users u')
                        ->join('tbl_account_details a', 'a.user_id = u.user_id', 'left')
                        ->where('u.user_id', $design->uploaded_by)
                        ->get()
                        ->row();
                    if (!empty($uploader)) {
                        $assigned_designers = [$uploader];
                    }
                }

                $client_name = !empty($client->name) ? trim($client->name) : 'Client';
                $project_id  = !empty($client->client_sr_id) ? trim($client->client_sr_id) : ('HC' . $client_id);
                $mail_subject = "Production File Submitted | Acknowledgement Required – " . $client_name;

                $this->load->model('settings_model');

                $sent_emails = [];
                if (!empty($assigned_designers)) {
                    foreach ($assigned_designers as $designer_row) {
                        $designer_email = trim($designer_row->email ?? '');
                        if (empty($designer_email) || in_array($designer_email, $sent_emails)) {
                            continue;
                        }
                        $sent_emails[] = $designer_email;
                        $designer_name = !empty($designer_row->fullname) ? trim($designer_row->fullname) : 'Designer';

                        $designer_message = "Dear " . html_escape($designer_name) . ",<br><br>"
                            . "This is to inform you that the production file for " . html_escape($client_name) . " – " . html_escape($project_id) . " has been pushed to production on CRM.<br><br>"
                            . "You are requested to review the production submission details and acknowledge the same on CRM.<br><br>"
                            . "Action Required: Production File Acknowledgement<br><br>"
                            . "Regards,";

                        $params = [
                            'recipient'       => $designer_email,
                            'subject'         => $mail_subject,
                            'message'         => $designer_message,
                            'resourceed_file' => ''
                        ];
                        try {
                            $this->settings_model->send_email($params);
                        } catch (Exception $e) {
                            // Suppress mail error to ensure response completes
                        }

                        if (!empty($designer_row->user_id)) {
                            add_notification([
                                'to_user_id'   => $designer_row->user_id,
                                'from_user_id' => $this->session->userdata('user_id'),
                                'description'  => 'Production file for ' . $client_name . ' (' . $project_id . ') has been pushed to production.',
                                'link'         => 'admin/client/details/' . $client_id . '/validation',
                                'value'        => 'Production File Submitted | Acknowledgement Required',
                            ]);
                        }
                    }
                }
            }
        }

        echo "success";
    }


    public function new_three_d_design($id = NULL)
    {
        $client_id = $this->input->post('client_id', true);

        if (empty($client_id)) {
            redirect($_SERVER['HTTP_REFERER']);
        }

        $n_data['client_id']     = $client_id;
        $n_data['file_name']     = $this->input->post('file_name', true);
        $n_data['created_date']  = date('Y-m-d H:i:s');
        $n_data['updated_date']  = date('Y-m-d H:i:s');
        $n_data['upload_url']  = $this->input->post('upload_url', true);

        /* ===============================
       FILE UPLOAD LOGIC (FROM TICKETS)
       =============================== */

        $upload_file = array();
        $files = $this->input->post("files", true);
        $target_path = getcwd() . "/uploads/";

        // Dropzone uploaded files
        if (!empty($files) && is_array($files)) {
            foreach ($files as $key => $file) {
                if (!empty($file)) {

                    $file_name = $this->input->post('file_name_' . $file, true);
                    $new_file_name = move_temp_file($file_name, $target_path);

                    $file_ext_str = strtolower(pathinfo((string)$new_file_name, PATHINFO_EXTENSION));
                    $is_image = $this->_is_dispatch_image_ext($file_ext_str) ? 1 : 0;
                    $is_video = $this->_is_dispatch_video_ext($file_ext_str) ? 1 : 0;
                    $size = $this->input->post('file_size_' . $file, true) / 1000;

                    if ($new_file_name) {
                        $upload_file[] = array(
                            "fileName"  => $new_file_name,
                            "path"      => "uploads/" . $new_file_name,
                            "fullPath"  => getcwd() . "/uploads/" . $new_file_name,
                            "ext"       => '.' . $file_ext_str,
                            "size"      => round($size, 2),
                            "is_image"  => $is_image,
                            "is_video"  => $is_video,
                        );
                    }
                }
            }
        }

        // Manual fallback files (when Dropzone fallback is used)
        if (!empty($_FILES['manualFiles']['name']) && is_array($_FILES['manualFiles']['name'])) {
            foreach ($_FILES['manualFiles']['name'] as $idx => $raw_manual_name) {
                if (($_FILES['manualFiles']['error'][$idx] ?? 1) !== UPLOAD_ERR_OK || empty($_FILES['manualFiles']['tmp_name'][$idx])) {
                    continue;
                }
                if (!$this->_is_valid_dispatch_step1_filename($raw_manual_name)) {
                    continue;
                }
                $new_file_name = unique_filename($target_path, basename($raw_manual_name));
                if (@move_uploaded_file($_FILES['manualFiles']['tmp_name'][$idx], $target_path . $new_file_name)) {
                    $file_ext_str = strtolower(pathinfo((string)$new_file_name, PATHINFO_EXTENSION));
                    $upload_file[] = array(
                        "fileName"  => $new_file_name,
                        "path"      => "uploads/" . $new_file_name,
                        "fullPath"  => getcwd() . "/uploads/" . $new_file_name,
                        "ext"       => '.' . $file_ext_str,
                        "size"      => round(((float)($_FILES['manualFiles']['size'][$idx] ?? 0)) / 1000, 2),
                        "is_image"  => $this->_is_dispatch_image_ext($file_ext_str) ? 1 : 0,
                        "is_video"  => $this->_is_dispatch_video_ext($file_ext_str) ? 1 : 0,
                    );
                }
            }
        }

        // Existing files (Edit mode)
        $fileName       = $this->input->post('fileName', true);
        $path           = $this->input->post('path', true);
        $fullPath       = $this->input->post('fullPath', true);
        $size           = $this->input->post('size', true);
        $is_image       = $this->input->post('is_image', true);
        $is_video_post  = $this->input->post('is_video', true);

        if (!empty($fileName)) {
            foreach ($fileName as $key => $name) {
                $existing_ext = strtolower(pathinfo((string)$name, PATHINFO_EXTENSION));
                $upload_file[] = array(
                    'fileName' => $name,
                    'path'     => $path[$key],
                    'fullPath' => $fullPath[$key],
                    'size'     => $size[$key],
                    'is_image' => !empty($is_image[$key]) ? 1 : ($this->_is_dispatch_image_ext($existing_ext) ? 1 : 0),
                    'is_video' => (is_array($is_video_post) && isset($is_video_post[$key]))
                        ? (!empty($is_video_post[$key]) ? 1 : 0)
                        : ($this->_is_dispatch_video_ext($existing_ext) ? 1 : 0),
                );
            }
        }

        $n_data['upload_file'] = !empty($upload_file) ? json_encode($upload_file) : NULL;

        /* ===============================
       SAVE DATA
       =============================== */

        $this->client_model->_table_name  = 'tbl_client_three_d_design';
        $this->client_model->_primary_key = 'id';

        $this->client_model->save($n_data, $id);

        set_message('success', '3D Design uploaded successfully');

        redirect('admin/client/details/' . $client_id . '/3ddesign');
    }





    public function save_production_tracker()
    {
        $client_id = $this->input->post('client_id', true);
        if (empty($client_id)) {
            redirect($_SERVER['HTTP_REFERER']);
        }

        $fields = [
            'lam_paste_shutter',
            'shutter_alteration',
            'veneer_or_manual_shutter',
            'pu_shutter',
            'main_door',
            'mandir_back_jali',
            'mandir_shutter',
            'partition_manual_work',
            'wooden_handles',
            'loose_furniture',
            'in_house_cnc',
            'on_site_cnc',
            'outsource_order_metal_work',
            'chair',
            'bom_1',
            'bom_2',
            'bom_3',
            'bom_4',
            'status_planning',
            'submission_date_completed',
            'bom_check',
            'details_if_bom_issue',
            'pasting_list_check',
            'details_if_pasting_issue',
            'pasting_vs_bom',
            'reason_for_not_ok',
            'assigned_to',
            'start_date',
            'laminate_pasting_completed',
            'actual_comp_laminate_pasting',
            'cutting_completed',
            'actual_comp_cutting',
            'edge_bending_complete',
            'actual_comp_edge_bending',
            'multiboring_done',
            'actual_comp_multiboring',
            'qc_done',
            'actual_comp_qc_done',
            'status_dispatch',
            'date_ready_for_dispatch',
        ];

        $data = [];
        foreach ($fields as $field) {
            $data[$field] = $this->input->post($field, true);
        }

        $user_id = $this->session->userdata('user_id');
        $existing = $this->db->where('client_id', $client_id)->get('production_tracker')->row();

        if (!empty($existing)) {
            $data['updated_by'] = $user_id;
            $data['updated_at'] = date('Y-m-d H:i:s');
            $this->db->where('client_id', $client_id)->update('production_tracker', $data);
            set_message('success', 'Production Tracker updated successfully');
        } else {
            $data['client_id'] = $client_id;
            $data['created_by'] = $user_id;
            $data['created_at'] = date('Y-m-d H:i:s');
            $data['updated_at'] = date('Y-m-d H:i:s');
            $this->db->insert('production_tracker', $data);
            set_message('success', 'Production Tracker saved successfully');
        }

        redirect('admin/client/details/' . $client_id . '/production_tracker');
    }

    public function new_bom($id = NULL)
    {
        $client_id = $this->input->post('client_id', true);

        if (empty($client_id)) {
            redirect($_SERVER['HTTP_REFERER']);
        }

        $n_data['client_id']     = $client_id;
        // $n_data['parent_bom_id'] = $this->input->post('parent_bom_id', true);



        $parent_id = $this->input->post('parent_bom_id', true);
        if ($parent_id === '' || $parent_id == 0) {
            $parent_id = NULL;
        }

        if ($id && empty($parent_id)) {
            // edit mode me agar empty aaya to existing value le lo
            $existing = $this->db->where('id', $id)->get('tbl_client_bom')->row();
            $parent_id = $existing->parent_bom_id;
        }

        $n_data['parent_bom_id'] = $parent_id;

        // ✅ STATUS LOGIC
        if (empty($parent_id)) {
            // Parent BOM
            $n_data['status'] = 'Accepted';
        } else {
            // Child BOM
            $n_data['status'] = 'Pending'; // ya NULL bhi rakh sakte ho
        }


        // ✅ CHILD CASE
        if (!empty($parent_id)) {

            // parent ka data uthao
            $parent = $this->db->where('id', $parent_id)->get('tbl_client_bom')->row();

            if ($parent) {
                $n_data['category'] = $parent->category;
                $n_data['type']     = $parent->type;
            }
        } else {
            // ✅ PARENT CASE
            $n_data['category'] = $this->input->post('category', true);
            $n_data['type']     = $this->input->post('type', true);
        }

        $n_data['file_name']     = $this->input->post('file_name', true);

        $n_data['created_date']  = date('Y-m-d H:i:s');
        $n_data['updated_date']  = date('Y-m-d H:i:s');
        $n_data['upload_url']  = $this->input->post('upload_url', true);

        /* ===============================
       FILE UPLOAD LOGIC (FROM TICKETS)
       =============================== */

        $upload_file = array();
        $files = $this->input->post("files", true);
        $target_path = getcwd() . "/uploads/";

        // Dropzone uploaded files
        if (!empty($files) && is_array($files)) {
            foreach ($files as $key => $file) {
                if (!empty($file)) {

                    $file_name = $this->input->post('file_name_' . $file, true);
                    $new_file_name = move_temp_file($file_name, $target_path);

                    $file_ext_str = strtolower(pathinfo((string)$new_file_name, PATHINFO_EXTENSION));
                    $is_image = $this->_is_dispatch_image_ext($file_ext_str) ? 1 : 0;
                    $is_video = $this->_is_dispatch_video_ext($file_ext_str) ? 1 : 0;
                    $size = $this->input->post('file_size_' . $file, true) / 1000;

                    if ($new_file_name) {
                        $upload_file[] = array(
                            "fileName"  => $new_file_name,
                            "path"      => "uploads/" . $new_file_name,
                            "fullPath"  => getcwd() . "/uploads/" . $new_file_name,
                            "ext"       => '.' . $file_ext_str,
                            "size"      => round($size, 2),
                            "is_image"  => $is_image,
                            "is_video"  => $is_video,
                        );
                    }
                }
            }
        }

        // Manual fallback files (when Dropzone fallback is used)
        if (!empty($_FILES['manualFiles']['name']) && is_array($_FILES['manualFiles']['name'])) {
            foreach ($_FILES['manualFiles']['name'] as $idx => $raw_manual_name) {
                if (($_FILES['manualFiles']['error'][$idx] ?? 1) !== UPLOAD_ERR_OK || empty($_FILES['manualFiles']['tmp_name'][$idx])) {
                    continue;
                }
                if (!$this->_is_valid_dispatch_step1_filename($raw_manual_name)) {
                    continue;
                }
                $new_file_name = unique_filename($target_path, basename($raw_manual_name));
                if (@move_uploaded_file($_FILES['manualFiles']['tmp_name'][$idx], $target_path . $new_file_name)) {
                    $file_ext_str = strtolower(pathinfo((string)$new_file_name, PATHINFO_EXTENSION));
                    $upload_file[] = array(
                        "fileName"  => $new_file_name,
                        "path"      => "uploads/" . $new_file_name,
                        "fullPath"  => getcwd() . "/uploads/" . $new_file_name,
                        "ext"       => '.' . $file_ext_str,
                        "size"      => round(((float)($_FILES['manualFiles']['size'][$idx] ?? 0)) / 1000, 2),
                        "is_image"  => $this->_is_dispatch_image_ext($file_ext_str) ? 1 : 0,
                        "is_video"  => $this->_is_dispatch_video_ext($file_ext_str) ? 1 : 0,
                    );
                }
            }
        }

        // Existing files (Edit mode)
        $fileName       = $this->input->post('fileName', true);
        $path           = $this->input->post('path', true);
        $fullPath       = $this->input->post('fullPath', true);
        $size           = $this->input->post('size', true);
        $is_image       = $this->input->post('is_image', true);
        $is_video_post  = $this->input->post('is_video', true);

        if (!empty($fileName)) {
            foreach ($fileName as $key => $name) {
                $existing_ext = strtolower(pathinfo((string)$name, PATHINFO_EXTENSION));
                $upload_file[] = array(
                    'fileName' => $name,
                    'path'     => $path[$key],
                    'fullPath' => $fullPath[$key],
                    'size'     => $size[$key],
                    'is_image' => !empty($is_image[$key]) ? 1 : ($this->_is_dispatch_image_ext($existing_ext) ? 1 : 0),
                    'is_video' => (is_array($is_video_post) && isset($is_video_post[$key]))
                        ? (!empty($is_video_post[$key]) ? 1 : 0)
                        : ($this->_is_dispatch_video_ext($existing_ext) ? 1 : 0),
                );
            }
        }

        $n_data['upload_file'] = !empty($upload_file) ? json_encode($upload_file) : NULL;

        /* ===============================
       SAVE DATA
       =============================== */

        $this->client_model->_table_name  = 'tbl_client_bom';
        $this->client_model->_primary_key = 'id';

        $this->client_model->save($n_data, $id);




        $team_members = get_client_team_members($client_id);
        $allowed_roles = ['Project Coordinator', 'SPM', 'Factory Production Team'];

        foreach ($team_members as $member) {
            $role = $member->member_profile;
            $user_id = $member->user_id;
            if (!in_array($role, $allowed_roles)) {
                continue;
            }
            if ($user_id == $this->session->userdata('user_id')) {
                continue;
            }
            $client = $this->db
                ->where('client_id', $client_id)
                ->get('tbl_client')
                ->row();


            $clientName = $client->name ?? 'N/A';
            $userName = $_SESSION['user_name'] ?? 'User';

            $subject =  $clientName . ' s' . $n_data['type'] . ' has been created';
            $message =  $clientName . ' s' . $n_data['type'] . '  has been created';
            if ($parent) {
                $message =  $clientName . ' s' . $n_data['file_name'] . ' BOM has been created against ' . $n_data['type'];
            }

            add_notification([
                'to_user_id'   => $user_id,
                'from_user_id' => $this->session->userdata('user_id'),
                'description'  => $message,
                'link' => 'admin/client/details/' . $client_id . '/bom',
                'value' => $message,
            ]);
            show_notification([$user_id]);
        }


        set_message('success', 'BOM uploaded successfully');

        redirect('admin/client/details/' . $client_id . '/bom');
    }

    public function get_child_count()
    {
        $parent_id = $this->input->post('parent_id');

        $count = $this->db
            ->where('parent_bom_id', $parent_id)
            ->count_all_results('tbl_client_bom');

        echo $count;
    }

    public function update_dispatch_full()
    {
        $id = $this->input->post('id');

        $this->db->where('id', $id);
        $this->db->update('tbl_client_service_request', [
            'dispatch_type' => 'Full',
            'updated_date'  => date('Y-m-d H:i:s')
        ]);

        set_message('success', 'Dispatch updated to Full');

        redirect($_SERVER['HTTP_REFERER']);
    }

    public function new_purchase($id = NULL)
    {
        $client_id = $this->input->post('client_id', true);

        if (empty($client_id)) {
            redirect($_SERVER['HTTP_REFERER']);
        }

        $n_data['client_id']     = $client_id;
        $n_data['file_name']     = $this->input->post('file_name', true);
        $n_data['created_date']  = date('Y-m-d H:i:s');
        $n_data['updated_date']  = date('Y-m-d H:i:s');
        $n_data['upload_url']  = $this->input->post('upload_url', true);
        $n_data['bom_id'] = $this->input->post('bom_id', true);
        $n_data['vendor'] = $this->input->post('vendor', true);
        /* ===============================
       FILE UPLOAD LOGIC (FROM TICKETS)
       =============================== */

        $upload_file = array();
        $files = $this->input->post("files", true);
        $target_path = getcwd() . "/uploads/";

        // Dropzone uploaded files
        if (!empty($files) && is_array($files)) {
            foreach ($files as $key => $file) {
                if (!empty($file)) {

                    $file_name = $this->input->post('file_name_' . $file, true);
                    $new_file_name = move_temp_file($file_name, $target_path);

                    $file_ext_str = strtolower(pathinfo((string)$new_file_name, PATHINFO_EXTENSION));
                    $is_image = $this->_is_dispatch_image_ext($file_ext_str) ? 1 : 0;
                    $is_video = $this->_is_dispatch_video_ext($file_ext_str) ? 1 : 0;
                    $size = $this->input->post('file_size_' . $file, true) / 1000;

                    if ($new_file_name) {
                        $upload_file[] = array(
                            "fileName"  => $new_file_name,
                            "path"      => "uploads/" . $new_file_name,
                            "fullPath"  => getcwd() . "/uploads/" . $new_file_name,
                            "ext"       => '.' . $file_ext_str,
                            "size"      => round($size, 2),
                            "is_image"  => $is_image,
                            "is_video"  => $is_video,
                        );
                    }
                }
            }
        }

        // Manual fallback files (when Dropzone fallback is used)
        if (!empty($_FILES['manualFiles']['name']) && is_array($_FILES['manualFiles']['name'])) {
            foreach ($_FILES['manualFiles']['name'] as $idx => $raw_manual_name) {
                if (($_FILES['manualFiles']['error'][$idx] ?? 1) !== UPLOAD_ERR_OK || empty($_FILES['manualFiles']['tmp_name'][$idx])) {
                    continue;
                }
                if (!$this->_is_valid_dispatch_step1_filename($raw_manual_name)) {
                    continue;
                }
                $new_file_name = unique_filename($target_path, basename($raw_manual_name));
                if (@move_uploaded_file($_FILES['manualFiles']['tmp_name'][$idx], $target_path . $new_file_name)) {
                    $file_ext_str = strtolower(pathinfo((string)$new_file_name, PATHINFO_EXTENSION));
                    $upload_file[] = array(
                        "fileName"  => $new_file_name,
                        "path"      => "uploads/" . $new_file_name,
                        "fullPath"  => getcwd() . "/uploads/" . $new_file_name,
                        "ext"       => '.' . $file_ext_str,
                        "size"      => round(((float)($_FILES['manualFiles']['size'][$idx] ?? 0)) / 1000, 2),
                        "is_image"  => $this->_is_dispatch_image_ext($file_ext_str) ? 1 : 0,
                        "is_video"  => $this->_is_dispatch_video_ext($file_ext_str) ? 1 : 0,
                    );
                }
            }
        }

        // Existing files (Edit mode)
        $fileName       = $this->input->post('fileName', true);
        $path           = $this->input->post('path', true);
        $fullPath       = $this->input->post('fullPath', true);
        $size           = $this->input->post('size', true);
        $is_image       = $this->input->post('is_image', true);
        $is_video_post  = $this->input->post('is_video', true);

        if (!empty($fileName)) {
            foreach ($fileName as $key => $name) {
                $existing_ext = strtolower(pathinfo((string)$name, PATHINFO_EXTENSION));
                $upload_file[] = array(
                    'fileName' => $name,
                    'path'     => $path[$key],
                    'fullPath' => $fullPath[$key],
                    'size'     => $size[$key],
                    'is_image' => !empty($is_image[$key]) ? 1 : ($this->_is_dispatch_image_ext($existing_ext) ? 1 : 0),
                    'is_video' => (is_array($is_video_post) && isset($is_video_post[$key]))
                        ? (!empty($is_video_post[$key]) ? 1 : 0)
                        : ($this->_is_dispatch_video_ext($existing_ext) ? 1 : 0),
                );
            }
        }

        $n_data['upload_file'] = !empty($upload_file) ? json_encode($upload_file) : NULL;

        /* ===============================
       SAVE DATA
       =============================== */

        $this->client_model->_table_name  = 'tbl_client_purchase';
        $this->client_model->_primary_key = 'id';

        $save = $this->client_model->save($n_data, $id);



        if ($save) {



            $team_members = get_client_team_members($client_id);
            $allowed_roles = ['Factory Purchase Team', 'Factory Production Team'];

            foreach ($team_members as $member) {
                $role = $member->member_profile;
                $user_id = $member->user_id;
                if (!in_array($role, $allowed_roles)) {
                    continue;
                }
                if ($user_id == $this->session->userdata('user_id')) {
                    continue;
                }
                $client = $this->db
                    ->where('client_id', $client_id)
                    ->get('tbl_client')
                    ->row();


                $clientName = $client->name ?? 'N/A';
                $userName = $_SESSION['user_name'] ?? 'User';
                $subject =  ' Purchase request for ' . $clientName . 'BOM';
                $message = ' Purchase request for ' . $clientName . 'BOM';



                add_notification([
                    'to_user_id'   => $user_id,
                    'from_user_id' => $this->session->userdata('user_id'),
                    'description' =>  $message,
                    'link' => 'admin/client/details/' . $client_id . '/purchase_request',
                    'value' => $message,
                ]);
                show_notification([$user_id]);
            }
        }

        set_message('success', 'Purchase uploaded successfully');

        redirect('admin/client/details/' . $client_id . '/purchase_request');
    }




    private function _is_dispatch_item_action_performed($design)
    {
        if (empty($design)) {
            return false;
        }
        if (!empty($design->status) && in_array($design->status, ['Approved', 'Reject'], true)) {
            return true;
        }
        if (!empty($design->field_dispatch_status) && $design->field_dispatch_status === 'Field Dispatched') {
            return true;
        }
        if (!empty($design->is_recived) && (int)$design->is_recived === 1) {
            return true;
        }
        $q_count = $this->db->where('dispatch_id', (int)$design->id)->count_all_results('tbl_client_dispatch_item_query');
        return ($q_count > 0);
    }

    private function _get_dispatch_media_extensions($include_pdf = false)
    {
        $exts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'];
        if ($include_pdf) {
            $exts[] = 'pdf';
        }
        return $exts;
    }

    private function _is_dispatch_image_ext($ext)
    {
        return in_array(strtolower((string)$ext), ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'], true);
    }

    private function _is_dispatch_video_ext($ext)
    {
        return in_array(strtolower((string)$ext), ['mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp', 'ogv', 'ogg', 'flv'], true);
    }

    private function _is_valid_dispatch_step1_filename($file_name)
    {
        $file_name = trim((string)$file_name);
        if ($file_name === '') {
            return false;
        }
        if (is_valid_file_to_upload($file_name)) {
            return true;
        }
        $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        return in_array($ext, array_merge($this->_get_dispatch_media_extensions(true), ['bmp', 'ogv', 'ogg', 'flv']), true);
    }

    public function validate_dispatch_step1_file()
    {
        header('Content-Type: application/json');
        $file_name = $this->input->post('file_name', true);
        if ($this->_is_valid_dispatch_step1_filename($file_name)) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => lang('invalid_file_type') . " ($file_name)"]);
        }
        exit();
    }

    public function upload_dispatch_step1_file()
    {
        if (empty($_FILES['file']['name']) || empty($_FILES['file']['tmp_name'])) {
            return false;
        }
        $file_name = $_FILES['file']['name'];
        $temp_file = $_FILES['file']['tmp_name'];
        if (!$this->_is_valid_dispatch_step1_filename($file_name)) {
            $this->output->set_status_header(400);
            echo json_encode(['success' => false, 'message' => lang('invalid_file_type') . " ($file_name)"]);
            return false;
        }
        $target_path = getcwd() . '/uploads/temp/';
        if (!is_dir($target_path) && !mkdir($target_path, 0777, true)) {
            show_error('Failed to create temp upload directory.');
            return false;
        }
        $target_file = $target_path . $file_name;
        copy($temp_file, $target_file);
        echo json_encode(['success' => true]);
        return true;
    }

    public function new_dispatch($id = NULL)
    {
        $client_id = $this->input->post('client_id', true);

        if (empty($client_id)) {
            redirect($_SERVER['HTTP_REFERER']);
        }

        $user_type = $this->session->userdata('user_type');
        $this->load->helper('permission_helper');
        if ($user_type != 1 && !(function_exists('check_permission') && check_permission('dispatch_item_photos_add_edit'))) {
            set_message('error', 'Permission denied. You do not have permission to Add / Edit Dispatch Item Photos.');
            redirect('admin/client/details/' . (int)$client_id . '/dispatch');
            return;
        }

        if (!empty($id)) {
            $this->_ensure_dispatch_item_workflow_columns();
            $existing = $this->db->where('id', (int)$id)->where('client_id', (int)$client_id)->get('tbl_client_dispatch')->row();
            if (empty($existing)) {
                set_message('error', 'Dispatch item not found.');
                redirect('admin/client/details/' . (int)$client_id . '/dispatch');
                return;
            }
            if ($this->_is_dispatch_item_action_performed($existing)) {
                set_message('error', 'Action already performed on this dispatch item. Editing is locked.');
                redirect('admin/client/details/' . (int)$client_id . '/dispatch');
                return;
            }
        }

        $this->_ensure_dispatch_item_workflow_columns();
        $this->_ensure_dispatch_query_columns();
        $lot_type = trim((string) $this->input->post('file_name', true));
        $modular_type_raw = trim((string) $this->input->post('modular_type', true));

        $allowed_lots = ['Lot 1', 'Lot 2', 'Lot 3', 'Lot 4', 'Lot 5'];
        $existing_row = !empty($id)
            ? $this->db->where('id', (int)$id)->where('client_id', (int)$client_id)->get('tbl_client_dispatch')->row()
            : null;

        $parent_query_id = (int)$this->input->post('parent_query_id', true);
        if ($parent_query_id <= 0 && !empty($existing_row->parent_query_id)) {
            $parent_query_id = (int)$existing_row->parent_query_id;
        }
        $parent_query_row = null;
        $parent_qcode     = '';

        if ($parent_query_id > 0) {
            $parent_query_row = $this->db
                ->where('id', $parent_query_id)
                ->where('client_id', (int)$client_id)
                ->get('tbl_client_dispatch_item_query')
                ->row();
            if (empty($parent_query_row)) {
                set_message('error', 'Referenced query record was not found for this client.');
                redirect('admin/client/details/' . $client_id . '/dispatch');
                return;
            }
            if (!empty($parent_query_row->status) && $parent_query_row->status === 'Resolved') {
                set_message('error', 'This query is already Resolved. Cannot create Re-Dispatch.');
                redirect('admin/client/details/' . $client_id . '/dispatch');
                return;
            }
            if (empty($id) && !in_array($parent_query_row->status, ['Re-Dispatch Required', 'Re-Dispatch Received'], true)) {
                set_message('error', 'Please initiate Re-Dispatch from Step 6 (Resolve Item Query) first.');
                redirect('admin/client/details/' . $client_id . '/dispatch');
                return;
            }
            $dup_rd = $this->db
                ->where('parent_query_id', $parent_query_id)
                ->where('client_id', (int)$client_id)
                ->group_start()
                    ->where('status IS NULL', null, false)
                    ->or_where('status !=', 'Reject')
                ->group_end()
                ->group_start()
                    ->where('is_recived IS NULL', null, false)
                    ->or_where('is_recived !=', 1)
                ->group_end();
            if (!empty($id)) {
                $this->db->where('id !=', (int)$id);
            }
            if ($this->db->get('tbl_client_dispatch')->row()) {
                set_message('error', 'An active Re-Dispatch for this query is already in progress.');
                redirect('admin/client/details/' . $client_id . '/dispatch');
                return;
            }
            $parent_qcode     = !empty($parent_query_row->query_code) ? $parent_query_row->query_code : $this->_format_dispatch_query_code($parent_query_id);
            $lot_type         = 'Re-Dispatch (' . $parent_qcode . ')';
            $modular_type_raw = 'Re-Dispatch';
        } else {
            if (!in_array($modular_type_raw, ['Partial', 'Full'], true)) {
                set_message('error', 'Please select Modular Type (Partial or Full).');
                redirect('admin/client/details/' . $client_id . '/dispatch');
                return;
            }

            // Check if another non-rejected Full modular dispatch already locks this client
            $this->db->from('tbl_client_dispatch')
                ->where('client_id', (int)$client_id)
                ->where('modular_type', 'Full')
                ->group_start()
                    ->where('status IS NULL', null, false)
                    ->or_where('status !=', 'Reject')
                ->group_end();
            if (!empty($id)) {
                $this->db->where('id !=', (int)$id);
            }
            if ($this->db->count_all_results() > 0) {
                set_message('error', 'Full modular dispatch has already been completed for this client. Additional lots are locked.');
                redirect('admin/client/details/' . $client_id . '/dispatch');
                return;
            }

            $is_legacy_unchanged = !empty($existing_row)
                && !in_array(trim((string)$existing_row->file_name), $allowed_lots, true)
                && trim((string)$existing_row->file_name) === $lot_type
                && $lot_type !== '';

            if (!$is_legacy_unchanged) {
                if (!in_array($lot_type, $allowed_lots, true)) {
                    set_message('error', 'Please select a valid Lot Type (Lot 1 to Lot 5).');
                    redirect('admin/client/details/' . $client_id . '/dispatch');
                    return;
                }

                // Collect non-rejected standard lots already created for this client (excluding current row when editing)
                $this->db->select('id, file_name')
                    ->from('tbl_client_dispatch')
                    ->where('client_id', (int)$client_id)
                    ->where_in('file_name', $allowed_lots)
                    ->group_start()
                        ->where('parent_query_id IS NULL', null, false)
                        ->or_where('parent_query_id', 0)
                    ->group_end()
                    ->group_start()
                        ->where('status IS NULL', null, false)
                        ->or_where('status !=', 'Reject')
                    ->group_end();
                if (!empty($id)) {
                    $this->db->where('id !=', (int)$id);
                }
                $lot_rows = $this->db->get()->result();

                $used_lots = [];
                foreach ($lot_rows as $lr) {
                    $lname = trim((string)($lr->file_name ?? ''));
                    if ($lname !== '') {
                        $used_lots[$lname] = true;
                    }
                }

                $expected_next_lot = null;
                foreach ($allowed_lots as $candidate_lot) {
                    if (!isset($used_lots[$candidate_lot])) {
                        $expected_next_lot = $candidate_lot;
                        break;
                    }
                }

                $is_editing_same_lot = !empty($existing_row) && trim((string)$existing_row->file_name) === $lot_type;

                if (isset($used_lots[$lot_type])) {
                    $next_hint = $expected_next_lot ? (' Next allowed lot is ' . $expected_next_lot . '.') : '';
                    set_message('error', $lot_type . ' has already been created for this client.' . $next_hint);
                    redirect('admin/client/details/' . $client_id . '/dispatch');
                    return;
                }

                if (!$is_editing_same_lot) {
                    if ($expected_next_lot === null) {
                        set_message('error', 'All 5 dispatch lots (Lot 1 to Lot 5) have already been created for this client.');
                        redirect('admin/client/details/' . $client_id . '/dispatch');
                        return;
                    }
                    if ($lot_type !== $expected_next_lot) {
                        set_message('error', 'Dispatch lots must be created sequentially. Please create ' . $expected_next_lot . ' before ' . $lot_type . '.');
                        redirect('admin/client/details/' . $client_id . '/dispatch');
                        return;
                    }
                }

                if (in_array($lot_type, ['Lot 4', 'Lot 5'], true)) {
                    $client_lot_row = $this->db->select('allow_extended_dispatch_lots')
                        ->where('client_id', (int)$client_id)
                        ->get('tbl_client')
                        ->row();
                    $is_extended_allowed = !empty($client_lot_row) && (int)$client_lot_row->allow_extended_dispatch_lots === 1;
                    if (!$is_extended_allowed && !$is_editing_same_lot) {
                        set_message('error', 'Lot 4 and Lot 5 require Admin approval for this client.');
                        redirect('admin/client/details/' . $client_id . '/dispatch');
                        return;
                    }
                }
            }
        }

        $n_data['client_id']       = $client_id;
        $n_data['file_name']       = $lot_type;
        $n_data['modular_type']    = $modular_type_raw;
        $n_data['parent_query_id'] = $parent_query_id > 0 ? $parent_query_id : null;
        if (empty($id)) {
            $n_data['created_date'] = date('Y-m-d H:i:s');
        }
        $n_data['updated_date']  = date('Y-m-d H:i:s');
        $n_data['upload_url']  = $this->input->post('upload_url', true);

        /* ===============================
       FILE UPLOAD LOGIC (FROM TICKETS)
       =============================== */

        $upload_file = array();
        $files = $this->input->post("files", true);
        $target_path = getcwd() . "/uploads/";

        // Dropzone uploaded files
        if (!empty($files) && is_array($files)) {
            foreach ($files as $key => $file) {
                if (!empty($file)) {

                    $file_name = $this->input->post('file_name_' . $file, true);
                    $new_file_name = move_temp_file($file_name, $target_path);

                    $file_ext_str = strtolower(pathinfo((string)$new_file_name, PATHINFO_EXTENSION));
                    $is_image = $this->_is_dispatch_image_ext($file_ext_str) ? 1 : 0;
                    $is_video = $this->_is_dispatch_video_ext($file_ext_str) ? 1 : 0;
                    $size = $this->input->post('file_size_' . $file, true) / 1000;

                    if ($new_file_name) {
                        $upload_file[] = array(
                            "fileName"  => $new_file_name,
                            "path"      => "uploads/" . $new_file_name,
                            "fullPath"  => getcwd() . "/uploads/" . $new_file_name,
                            "ext"       => '.' . $file_ext_str,
                            "size"      => round($size, 2),
                            "is_image"  => $is_image,
                            "is_video"  => $is_video,
                        );
                    }
                }
            }
        }

        // Manual fallback files (when Dropzone fallback is used)
        if (!empty($_FILES['manualFiles']['name']) && is_array($_FILES['manualFiles']['name'])) {
            foreach ($_FILES['manualFiles']['name'] as $idx => $raw_manual_name) {
                if (($_FILES['manualFiles']['error'][$idx] ?? 1) !== UPLOAD_ERR_OK || empty($_FILES['manualFiles']['tmp_name'][$idx])) {
                    continue;
                }
                if (!$this->_is_valid_dispatch_step1_filename($raw_manual_name)) {
                    continue;
                }
                $new_file_name = unique_filename($target_path, basename($raw_manual_name));
                if (@move_uploaded_file($_FILES['manualFiles']['tmp_name'][$idx], $target_path . $new_file_name)) {
                    $file_ext_str = strtolower(pathinfo((string)$new_file_name, PATHINFO_EXTENSION));
                    $upload_file[] = array(
                        "fileName"  => $new_file_name,
                        "path"      => "uploads/" . $new_file_name,
                        "fullPath"  => getcwd() . "/uploads/" . $new_file_name,
                        "ext"       => '.' . $file_ext_str,
                        "size"      => round(((float)($_FILES['manualFiles']['size'][$idx] ?? 0)) / 1000, 2),
                        "is_image"  => $this->_is_dispatch_image_ext($file_ext_str) ? 1 : 0,
                        "is_video"  => $this->_is_dispatch_video_ext($file_ext_str) ? 1 : 0,
                    );
                }
            }
        }

        // Existing files (Edit mode)
        $fileName       = $this->input->post('fileName', true);
        $path           = $this->input->post('path', true);
        $fullPath       = $this->input->post('fullPath', true);
        $size           = $this->input->post('size', true);
        $is_image       = $this->input->post('is_image', true);
        $is_video_post  = $this->input->post('is_video', true);

        if (!empty($fileName)) {
            foreach ($fileName as $key => $name) {
                $existing_ext = strtolower(pathinfo((string)$name, PATHINFO_EXTENSION));
                $upload_file[] = array(
                    'fileName' => $name,
                    'path'     => $path[$key],
                    'fullPath' => $fullPath[$key],
                    'size'     => $size[$key],
                    'is_image' => !empty($is_image[$key]) ? 1 : ($this->_is_dispatch_image_ext($existing_ext) ? 1 : 0),
                    'is_video' => (is_array($is_video_post) && isset($is_video_post[$key]))
                        ? (!empty($is_video_post[$key]) ? 1 : 0)
                        : ($this->_is_dispatch_video_ext($existing_ext) ? 1 : 0),
                );
            }
        }

        $n_data['upload_file'] = !empty($upload_file) ? json_encode($upload_file) : NULL;

        /* ===============================
       SAVE DATA
       =============================== */

        $this->client_model->_table_name  = 'tbl_client_dispatch';
        $this->client_model->_primary_key = 'id';

        $saved_id = (int)$this->client_model->save($n_data, $id);

        if ($parent_query_id > 0 && $saved_id > 0) {
            $this->db->where('id', $parent_query_id)->update('tbl_client_dispatch_item_query', [
                'status'               => 'Re-Dispatch Required',
                'active_redispatch_id' => $saved_id,
                'updated_date'         => date('Y-m-d H:i:s'),
            ]);
            if (empty($id)) {
                $this->_log_dispatch_query_comment(
                    $parent_query_id,
                    (int)$client_id,
                    'Re-Dispatch (' . $parent_qcode . ') photos uploaded in Step 1 and queued for Step 2 Acceptance.',
                    'Re-Dispatch Created',
                    $upload_file,
                    (int)$this->session->userdata('user_id')
                );
                if (!empty($parent_query_row)) {
                    $c_row = $this->db->select('name')->where('client_id', (int)$client_id)->get('tbl_client')->row();
                    $cname = $c_row->name ?? 'Client';
                    $this->_notify_dispatch_query_event(
                        (int)$client_id,
                        $parent_query_row,
                        '[' . $parent_qcode . '] Re-Dispatch created for ' . $cname . ' (Step 1 completed).',
                        (int)$this->session->userdata('user_id')
                    );
                }
            }
            set_message('success', 'Re-Dispatch for ' . $parent_qcode . ' saved successfully.');
        } else {
            if ($saved_id > 0) {
                $c_row_nd = $this->db->select('client_sr_id, name')->where('client_id', (int)$client_id)->get('tbl_client')->row();
                $c_label_nd = trim((string)($c_row_nd->name ?? 'Client')) . (!empty($c_row_nd->client_sr_id) ? ' (' . $c_row_nd->client_sr_id . ')' : '');
                $this->_send_dispatch_module_notifications(
                    (int)$client_id,
                    'Modular Dispatch Uploaded',
                    $lot_type . ' (' . $modular_type_raw . ') uploaded for ' . $c_label_nd . '.',
                    'dispatch',
                    ['dispatch_item_approve_request'],
                    [],
                    (int)$this->session->userdata('user_id')
                );
            }
            set_message('success', 'Purchase uploaded successfully');
        }

        redirect('admin/client/details/' . $client_id . '/dispatch');
    }





    public function new_on_site_purchase($id = NULL)
    {
        $client_id = $this->input->post('client_id', true);

        if (empty($client_id)) {
            redirect($_SERVER['HTTP_REFERER']);
        }

        $n_data['client_id']     = $client_id;
        $n_data['file_name']     = $this->input->post('file_name', true);
        $n_data['created_date']  = date('Y-m-d H:i:s');
        $n_data['updated_date']  = date('Y-m-d H:i:s');
        $n_data['upload_url']    = $this->input->post('upload_url', true);
        $n_data['brand']         = $this->input->post('brand', true);
        $n_data['message']       = $this->input->post('message', true);

        /* ===============================
       FILE UPLOAD LOGIC
       =============================== */

        $upload_file = array();
        $files = $this->input->post("files", true);
        $target_path = getcwd() . "/uploads/";

        // Dropzone uploaded files
        if (!empty($files) && is_array($files)) {
            foreach ($files as $key => $file) {
                if (!empty($file)) {

                    $file_name = $this->input->post('file_name_' . $file, true);
                    $new_file_name = move_temp_file($file_name, $target_path);

                    $file_ext_str = strtolower(pathinfo((string)$new_file_name, PATHINFO_EXTENSION));
                    $is_image = $this->_is_dispatch_image_ext($file_ext_str) ? 1 : 0;
                    $is_video = $this->_is_dispatch_video_ext($file_ext_str) ? 1 : 0;
                    $size = $this->input->post('file_size_' . $file, true) / 1000;

                    if ($new_file_name) {
                        $upload_file[] = array(
                            "fileName"  => $new_file_name,
                            "path"      => "uploads/" . $new_file_name,
                            "fullPath"  => getcwd() . "/uploads/" . $new_file_name,
                            "ext"       => '.' . $file_ext_str,
                            "size"      => round($size, 2),
                            "is_image"  => $is_image,
                            "is_video"  => $is_video,
                        );
                    }
                }
            }
        }

        // Manual fallback files (when Dropzone fallback is used)
        if (!empty($_FILES['manualFiles']['name']) && is_array($_FILES['manualFiles']['name'])) {
            foreach ($_FILES['manualFiles']['name'] as $idx => $raw_manual_name) {
                if (($_FILES['manualFiles']['error'][$idx] ?? 1) !== UPLOAD_ERR_OK || empty($_FILES['manualFiles']['tmp_name'][$idx])) {
                    continue;
                }
                if (!$this->_is_valid_dispatch_step1_filename($raw_manual_name)) {
                    continue;
                }
                $new_file_name = unique_filename($target_path, basename($raw_manual_name));
                if (@move_uploaded_file($_FILES['manualFiles']['tmp_name'][$idx], $target_path . $new_file_name)) {
                    $file_ext_str = strtolower(pathinfo((string)$new_file_name, PATHINFO_EXTENSION));
                    $upload_file[] = array(
                        "fileName"  => $new_file_name,
                        "path"      => "uploads/" . $new_file_name,
                        "fullPath"  => getcwd() . "/uploads/" . $new_file_name,
                        "ext"       => '.' . $file_ext_str,
                        "size"      => round(((float)($_FILES['manualFiles']['size'][$idx] ?? 0)) / 1000, 2),
                        "is_image"  => $this->_is_dispatch_image_ext($file_ext_str) ? 1 : 0,
                        "is_video"  => $this->_is_dispatch_video_ext($file_ext_str) ? 1 : 0,
                    );
                }
            }
        }

        // Existing files (Edit mode)
        $fileName       = $this->input->post('fileName', true);
        $path           = $this->input->post('path', true);
        $fullPath       = $this->input->post('fullPath', true);
        $size           = $this->input->post('size', true);
        $is_image       = $this->input->post('is_image', true);
        $is_video_post  = $this->input->post('is_video', true);

        if (!empty($fileName)) {
            foreach ($fileName as $key => $name) {
                $existing_ext = strtolower(pathinfo((string)$name, PATHINFO_EXTENSION));
                $upload_file[] = array(
                    'fileName' => $name,
                    'path'     => $path[$key],
                    'fullPath' => $fullPath[$key],
                    'size'     => $size[$key],
                    'is_image' => !empty($is_image[$key]) ? 1 : ($this->_is_dispatch_image_ext($existing_ext) ? 1 : 0),
                    'is_video' => (is_array($is_video_post) && isset($is_video_post[$key]))
                        ? (!empty($is_video_post[$key]) ? 1 : 0)
                        : ($this->_is_dispatch_video_ext($existing_ext) ? 1 : 0),
                );
            }
        }

        $n_data['upload_file'] = !empty($upload_file) ? json_encode($upload_file) : NULL;

        $this->client_model->_table_name  = 'tbl_client_on_site_purchase';
        $this->client_model->_primary_key = 'id';

        $save = $this->client_model->save($n_data, $id);

        if ($save) {
            $team_members = get_client_team_members($client_id);
            $allowed_roles = ['SPM', 'Factory Purchase Team', 'Project Manager', 'Factory Store'];

            foreach ($team_members as $member) {
                $role = $member->member_profile;
                $user_id = $member->user_id;
                if (!in_array($role, $allowed_roles)) {
                    continue;
                }
                if ($user_id == $this->session->userdata('user_id')) {
                    continue;
                }
                $client = $this->db
                    ->where('client_id', $client_id)
                    ->get('tbl_client')
                    ->row();

                $clientName = $client->name ?? 'N/A';
                $message = 'On site purchase request has been issued for ' . $clientName;

                add_notification([
                    'to_user_id'   => $user_id,
                    'from_user_id' => $this->session->userdata('user_id'),
                    'description'  => $message,
                    'link'         => 'admin/client/details/' . $client_id . '/on_site_purchase_request',
                    'value'        => $message,
                ]);
                show_notification([$user_id]);
            }
        }
        set_message('success', 'Purchase uploaded successfully');

        redirect('admin/client/details/' . $client_id . '/on_site_purchase_request');
    }

    public function new_on_site_purchase_new($id = NULL)
    {
        $client_id = $this->input->post('client_id', true);

        if (empty($client_id)) {
            redirect($_SERVER['HTTP_REFERER']);
        }

        $item_category = $this->input->post('item_category', true);
        $item          = $this->input->post('item', true);
        $qty           = $this->input->post('qty', true);
        $unit          = $this->input->post('unit', true);
        $brand         = $this->input->post('brand', true);
        $other_brand   = $this->input->post('other_brand', true);
        $remarks       = $this->input->post('remarks', true);

        $inserted_count = 0;

        if (!empty($item) && is_array($item)) {

            // 1. Create Parent Purchase Request
            $p_data = array(
                'client_id'      => $client_id,
                'status'         => 'Pending',
                'request_status' => 'Pending',
                'uploaded_by'    => $this->session->userdata('user_id'),
                'created_date'   => date('Y-m-d H:i:s'),
                'updated_date'   => date('Y-m-d H:i:s')
            );
            $this->db->insert('tbl_client_on_site_purchase', $p_data);
            $purchase_id = $this->db->insert_id();

            // Set Purchase Number (e.g. OSPR-0001)
            $purchase_no = 'OSPR-' . sprintf('%04d', $purchase_id);
            $this->db->where('id', $purchase_id)->update('tbl_client_on_site_purchase', array('purchase_no' => $purchase_no));

            // 2. Insert Items for this Purchase Request
            foreach ($item as $key => $val) {
                $cat_val     = isset($item_category[$key]) ? trim($item_category[$key]) : '';
                $item_val    = trim($val);
                $qty_val     = isset($qty[$key]) ? trim($qty[$key]) : '';
                $unit_val    = isset($unit[$key]) ? trim($unit[$key]) : '';
                $brand_val   = isset($brand[$key]) ? trim($brand[$key]) : '';
                if ($brand_val === 'Other' && !empty($other_brand[$key])) {
                    $brand_val = trim($other_brand[$key]);
                }
                $remarks_val = isset($remarks[$key]) ? trim($remarks[$key]) : '';

                if ($item_val != '' || $cat_val != '') {
                    $n_data = array(
                        'client_id'     => $client_id,
                        'purchase_id'   => $purchase_id,
                        'item_category' => $cat_val,
                        'item'          => $item_val,
                        'qty'           => $qty_val,
                        'unit'          => $unit_val,
                        'brand'         => $brand_val,
                        'remarks'       => $remarks_val,
                        'status'        => 'Pending',
                        'created_by'    => $this->session->userdata('user_id'),
                        'created_date'  => date('Y-m-d H:i:s')
                    );
                    $this->db->insert('tbl_client_on_site_purchase_request', $n_data);
                    $inserted_count++;
                }
            }
        }

        if ($inserted_count > 0) {
            $team_members = get_client_team_members($client_id);
            $allowed_roles = ['SPM', 'Factory Purchase Team', 'Project Manager', 'Factory Store', 'Operation Team'];

            foreach ($team_members as $member) {
                $role = $member->member_profile;
                $user_id = $member->user_id;
                if (!in_array($role, $allowed_roles)) {
                    continue;
                }
                if ($user_id == $this->session->userdata('user_id')) {
                    continue;
                }
                $client = $this->db->where('client_id', $client_id)->get('tbl_client')->row();
                $clientName = $client->name ?? 'N/A';
                $message = 'New On Site Purchase Request ' . $purchase_no . ' (' . $inserted_count . ' items) created for ' . $clientName;

                add_notification([
                    'to_user_id'   => $user_id,
                    'from_user_id' => $this->session->userdata('user_id'),
                    'description'  => $message,
                    'link'         => 'admin/client/details/' . $client_id . '/on_site_purchase_request',
                    'value'        => $message,
                ]);
                show_notification([$user_id]);
            }
            set_message('success', 'Purchase Request ' . $purchase_no . ' (' . $inserted_count . ' items) created successfully');
        } else {
            set_message('error', 'No valid items provided to save');
        }

        redirect('admin/client/details/' . $client_id . '/on_site_purchase_request');
    }

    public function delete_on_site_purchase_request($purchase_id, $client_id)
    {
        $this->db->where('id', $purchase_id)->delete('tbl_client_on_site_purchase');
        set_message('success', 'Purchase Request deleted successfully');
        redirect('admin/client/details/' . $client_id . '/on_site_purchase_request');
    }

    public function delete_on_site_purchase_request_new($purchase_id, $client_id)
    {
        $this->db->where('id', $purchase_id)->delete('tbl_client_on_site_purchase');
        $this->db->where('purchase_id', $purchase_id)->delete('tbl_client_on_site_purchase_request');
        set_message('success', 'Purchase Request deleted successfully');
        redirect('admin/client/details/' . $client_id . '/on_site_purchase_request');
    }

    public function on_site_purchase_pdf($purchase_id, $download = 0)
    {
        $purchase_info = $this->db->where('id', $purchase_id)->get('tbl_client_on_site_purchase')->row();
        if (empty($purchase_info)) {
            set_message('error', 'Purchase Request not found');
            redirect($_SERVER['HTTP_REFERER']);
        }

        $data['purchase_info']  = $purchase_info;
        $data['client_details'] = $this->db->where('client_id', $purchase_info->client_id)->get('tbl_client')->row();
        $data['purchase_items'] = $this->db->where('purchase_id', $purchase_id)->order_by('id', 'ASC')->get('tbl_client_on_site_purchase_request')->result();
        $data['creator_name']   = !empty($purchase_info->uploaded_by) ? get_any_field('tbl_account_details', array('user_id' => $purchase_info->uploaded_by), 'fullname') : 'System';

        $this->load->helper('dompdf');
        $viewfile = $this->load->view('admin/client/on_site_purchase_pdf', $data, TRUE);
        $attachment = (!empty($download) && $download == '1') ? 1 : 0;
        pdf_create($viewfile, slug_it('On_Site_Purchase_Request_' . $purchase_info->purchase_no), TRUE, '', null, null, null, $attachment);
    }

    public function delete_on_site_purchase_item($id, $client_id)
    {
        $this->db->where('id', $id);
        $this->db->delete('tbl_client_on_site_purchase_request');
        set_message('success', 'Item deleted successfully');
        redirect('admin/client/details/' . $client_id . '/on_site_purchase_request');
    }





    public function new_loose_furniture($id = NULL)
    {
        $client_id = $this->input->post('client_id', true);

        if (empty($client_id)) {
            redirect($_SERVER['HTTP_REFERER']);
        }

        $n_data['client_id']     = $client_id;
        $n_data['file_name']     = $this->input->post('file_name', true);
        $n_data['created_date']  = date('Y-m-d H:i:s');
        $n_data['updated_date']  = date('Y-m-d H:i:s');
        $n_data['upload_url']  = $this->input->post('upload_url', true);

        /* ===============================
       FILE UPLOAD LOGIC (FROM TICKETS)
       =============================== */

        $upload_file = array();
        $files = $this->input->post("files", true);
        $target_path = getcwd() . "/uploads/";

        // Dropzone uploaded files
        if (!empty($files) && is_array($files)) {
            foreach ($files as $key => $file) {
                if (!empty($file)) {

                    $file_name = $this->input->post('file_name_' . $file, true);
                    $new_file_name = move_temp_file($file_name, $target_path);

                    $file_ext_str = strtolower(pathinfo((string)$new_file_name, PATHINFO_EXTENSION));
                    $is_image = $this->_is_dispatch_image_ext($file_ext_str) ? 1 : 0;
                    $is_video = $this->_is_dispatch_video_ext($file_ext_str) ? 1 : 0;
                    $size = $this->input->post('file_size_' . $file, true) / 1000;

                    if ($new_file_name) {
                        $upload_file[] = array(
                            "fileName"  => $new_file_name,
                            "path"      => "uploads/" . $new_file_name,
                            "fullPath"  => getcwd() . "/uploads/" . $new_file_name,
                            "ext"       => '.' . $file_ext_str,
                            "size"      => round($size, 2),
                            "is_image"  => $is_image,
                            "is_video"  => $is_video,
                        );
                    }
                }
            }
        }

        // Manual fallback files (when Dropzone fallback is used)
        if (!empty($_FILES['manualFiles']['name']) && is_array($_FILES['manualFiles']['name'])) {
            foreach ($_FILES['manualFiles']['name'] as $idx => $raw_manual_name) {
                if (($_FILES['manualFiles']['error'][$idx] ?? 1) !== UPLOAD_ERR_OK || empty($_FILES['manualFiles']['tmp_name'][$idx])) {
                    continue;
                }
                if (!$this->_is_valid_dispatch_step1_filename($raw_manual_name)) {
                    continue;
                }
                $new_file_name = unique_filename($target_path, basename($raw_manual_name));
                if (@move_uploaded_file($_FILES['manualFiles']['tmp_name'][$idx], $target_path . $new_file_name)) {
                    $file_ext_str = strtolower(pathinfo((string)$new_file_name, PATHINFO_EXTENSION));
                    $upload_file[] = array(
                        "fileName"  => $new_file_name,
                        "path"      => "uploads/" . $new_file_name,
                        "fullPath"  => getcwd() . "/uploads/" . $new_file_name,
                        "ext"       => '.' . $file_ext_str,
                        "size"      => round(((float)($_FILES['manualFiles']['size'][$idx] ?? 0)) / 1000, 2),
                        "is_image"  => $this->_is_dispatch_image_ext($file_ext_str) ? 1 : 0,
                        "is_video"  => $this->_is_dispatch_video_ext($file_ext_str) ? 1 : 0,
                    );
                }
            }
        }

        // Existing files (Edit mode)
        $fileName       = $this->input->post('fileName', true);
        $path           = $this->input->post('path', true);
        $fullPath       = $this->input->post('fullPath', true);
        $size           = $this->input->post('size', true);
        $is_image       = $this->input->post('is_image', true);
        $is_video_post  = $this->input->post('is_video', true);

        if (!empty($fileName)) {
            foreach ($fileName as $key => $name) {
                $existing_ext = strtolower(pathinfo((string)$name, PATHINFO_EXTENSION));
                $upload_file[] = array(
                    'fileName' => $name,
                    'path'     => $path[$key],
                    'fullPath' => $fullPath[$key],
                    'size'     => $size[$key],
                    'is_image' => !empty($is_image[$key]) ? 1 : ($this->_is_dispatch_image_ext($existing_ext) ? 1 : 0),
                    'is_video' => (is_array($is_video_post) && isset($is_video_post[$key]))
                        ? (!empty($is_video_post[$key]) ? 1 : 0)
                        : ($this->_is_dispatch_video_ext($existing_ext) ? 1 : 0),
                );
            }
        }

        $n_data['upload_file'] = !empty($upload_file) ? json_encode($upload_file) : NULL;

        /* ===============================
       SAVE DATA
       =============================== */

        $this->client_model->_table_name  = 'tbl_client_loose_furniture';
        $this->client_model->_primary_key = 'id';

        $this->client_model->save($n_data, $id);

        set_message('success', 'Purchase uploaded successfully');

        redirect('admin/client/details/' . $client_id . '/loose_furniture');
    }

    public function new_completion_file($id = NULL)
    {
        $client_id = $this->input->post('client_id', true);

        if (empty($client_id)) {
            redirect($_SERVER['HTTP_REFERER']);
        }

        $n_data['client_id']    = $client_id;
        $n_data['file_name']    = $this->input->post('file_name', true);
        $n_data['status']       = $this->input->post('status', true) ? $this->input->post('status', true) : 'Approved';
        $n_data['uploaded_by']  = $this->session->userdata('user_id');
        $n_data['updated_date'] = date('Y-m-d H:i:s');

        if (empty($id)) {
            $n_data['created_date'] = date('Y-m-d H:i:s');
        }

        $upload_file = array();
        $target_path = getcwd() . "/uploads/";
        if (!is_dir($target_path)) {
            @mkdir($target_path, 0777, true);
        }

        $allowed_images = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'];
        $allowed_all    = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'pdf'];

        /* ===============================
        1. DIRECT FILE UPLOAD ($_FILES)
        =============================== */
        if (!empty($_FILES['completion_files']['name'][0])) {
            $count = count($_FILES['completion_files']['name']);
            for ($i = 0; $i < $count; $i++) {
                if ($_FILES['completion_files']['error'][$i] === 0 && !empty($_FILES['completion_files']['tmp_name'][$i])) {
                    $orig_name = $_FILES['completion_files']['name'][$i];
                    $ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));

                    if (in_array($ext, $allowed_all)) {
                        $clean_name = time() . '_' . uniqid() . '.' . $ext;
                        if (move_uploaded_file($_FILES['completion_files']['tmp_name'][$i], $target_path . $clean_name)) {
                            $is_img = in_array($ext, $allowed_images) ? 1 : 0;
                            $upload_file[] = array(
                                "fileName"  => $clean_name,
                                "path"      => "uploads/" . $clean_name,
                                "fullPath"  => $target_path . $clean_name,
                                "ext"       => '.' . $ext,
                                "size"      => round($_FILES['completion_files']['size'][$i] / 1024, 2),
                                "is_image"  => $is_img,
                            );
                        }
                    }
                }
            }
        }

        if (!empty($_FILES['manualFiles']['name'][0])) {
            $count = count($_FILES['manualFiles']['name']);
            for ($i = 0; $i < $count; $i++) {
                if ($_FILES['manualFiles']['error'][$i] === 0 && !empty($_FILES['manualFiles']['tmp_name'][$i])) {
                    $orig_name = $_FILES['manualFiles']['name'][$i];
                    $ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));

                    if (in_array($ext, $allowed_all)) {
                        $clean_name = time() . '_' . uniqid() . '.' . $ext;
                        if (move_uploaded_file($_FILES['manualFiles']['tmp_name'][$i], $target_path . $clean_name)) {
                            $is_img = in_array($ext, $allowed_images) ? 1 : 0;
                            $upload_file[] = array(
                                "fileName"  => $clean_name,
                                "path"      => "uploads/" . $clean_name,
                                "fullPath"  => $target_path . $clean_name,
                                "ext"       => '.' . $ext,
                                "size"      => round($_FILES['manualFiles']['size'][$i] / 1024, 2),
                                "is_image"  => $is_img,
                            );
                        }
                    }
                }
            }
        }

        /* ===============================
        2. DROPZONE UPLOADED FILES
        =============================== */
        $files = $this->input->post("files", true);
        if (!empty($files) && is_array($files)) {
            foreach ($files as $key => $file) {
                if (!empty($file)) {
                    $file_name = $this->input->post('file_name_' . $file, true);
                    if (!empty($file_name)) {
                        $new_file_name = move_temp_file($file_name, $target_path);

                        // Robust fallback if file_exists check in move_temp_file failed
                        if (!$new_file_name) {
                            $temp_dir = getcwd() . "/uploads/temp/";
                            $possible_paths = [
                                $temp_dir . $file_name,
                                $temp_dir . urldecode($file_name),
                                $temp_dir . rawurldecode($file_name),
                                $temp_dir . sanitize_file_name($file_name),
                            ];
                            foreach ($possible_paths as $p_path) {
                                if (file_exists($p_path)) {
                                    $new_file_name = unique_filename($target_path, $file_name);
                                    if (copy($p_path, $target_path . $new_file_name)) {
                                        @unlink($p_path);
                                        break;
                                    }
                                }
                            }
                        }

                        if ($new_file_name) {
                            $ext = strtolower(pathinfo($new_file_name, PATHINFO_EXTENSION));
                            $is_img = in_array($ext, $allowed_images) ? 1 : 0;
                            $size_val = $this->input->post('file_size_' . $file, true);
                            $size_kb = !empty($size_val) ? round($size_val / 1000, 2) : 0;

                            $upload_file[] = array(
                                "fileName"  => $new_file_name,
                                "path"      => "uploads/" . $new_file_name,
                                "fullPath"  => $target_path . $new_file_name,
                                "ext"       => '.' . $ext,
                                "size"      => $size_kb,
                                "is_image"  => $is_img,
                            );
                        }
                    }
                }
            }
        }

        /* ===============================
        3. EXISTING FILES (Edit mode)
        =============================== */
        $fileName  = $this->input->post('fileName', true);
        $path      = $this->input->post('path', true);
        $fullPath  = $this->input->post('fullPath', true);
        $size      = $this->input->post('size', true);
        $is_image  = $this->input->post('is_image', true);

        if (!empty($fileName)) {
            foreach ($fileName as $key => $name) {
                $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                $is_img = in_array($ext, $allowed_images) ? 1 : 0;
                $upload_file[] = array(
                    'fileName' => $name,
                    'path'     => $path[$key],
                    'fullPath' => $fullPath[$key],
                    'size'     => $size[$key],
                    'is_image' => isset($is_image[$key]) ? $is_image[$key] : $is_img,
                );
            }
        }

        $n_data['upload_file'] = !empty($upload_file) ? json_encode($upload_file) : NULL;

        /* ===============================
        4. SAVE DATA
        =============================== */
        $this->client_model->_table_name  = 'tbl_client_completion_file';
        $this->client_model->_primary_key = 'id';

        $this->client_model->save($n_data, $id);

        set_message('success', 'Completion file uploaded successfully');

        redirect('admin/client/details/' . $client_id . '/completion_file');
    }

    public function delete_completion_file($id, $client_id)
    {
        $file_info = $this->db->where('id', $id)->get('tbl_client_completion_file')->row();
        if (!empty($file_info)) {
            if (!empty($file_info->upload_file)) {
                $uploaded_files = json_decode($file_info->upload_file);
                if (!empty($uploaded_files) && is_array($uploaded_files)) {
                    foreach ($uploaded_files as $file) {
                        if (!empty($file->path) && file_exists(FCPATH . $file->path)) {
                            @unlink(FCPATH . $file->path);
                        }
                    }
                }
            }
            $this->db->where('id', $id)->delete('tbl_client_completion_file');
            set_message('success', 'Completion file deleted successfully');
        } else {
            set_message('error', 'Record not found');
        }
        redirect('admin/client/details/' . $client_id . '/completion_file');
    }





    public function loose_furniture_request_status()
    {
        // Security check

        print_r($_POST);
        // exit();
        if (!$this->input->post('design_id')) {
            set_message('error', 'Invalid Client');
            redirect('admin/client/manage_client');
        }

        $design_id = $this->input->post('design_id', true);
        $client_id = $this->input->post('client_id', true);
        $status    = $this->input->post('status');
        $remarks   = $this->input->post('remark');
        // Prepare update data
        $data = array(
            'status'                  => $this->input->post('status', true),
            'status_approve_by'               => $this->session->userdata('user_id'),
            'status_approve_date'               => date('Y-m-d H:i:s')
        );

        if ($status == 'Reject') {
            $data['remark'] = $remarks;
        } else {
            $data['remark'] = null;
        }


        // Remove empty values
        foreach ($data as $key => $value) {
            if ($value === '' || $value === null) {
                unset($data[$key]);
            }
        }

        // Update query
        $this->db->where('id', $design_id);
        $update = $this->db->update('tbl_client_loose_furniture', $data);

        // print_r($update);
        // exit();
        if ($update) {



            $team_members = get_client_team_members($client_id);
            $allowed_roles = ['Factory Store', 'Factory Production Team'];

            foreach ($team_members as $member) {
                $role = $member->member_profile;
                $user_id = $member->user_id;
                if (!in_array($role, $allowed_roles)) {
                    continue;
                }
                if ($user_id == $this->session->userdata('user_id')) {
                    continue;
                }
                $client = $this->db
                    ->where('client_id', $client_id)
                    ->get('tbl_client')
                    ->row();


                $clientName = $client->name ?? 'N/A';
                $userName = $_SESSION['user_name'] ?? 'User';
                $subject =  ' Order for ' . $clientName . ' has been placed for BOM';

                if ($status == 'Order Placed') {
                    $message = ' Order for ' . $clientName . ' has been placed for BOM';
                } else {
                    $message = 'Your on site purchase request for ' . $clientName . ' has been ' . $status;
                }



                add_notification([
                    'to_user_id'   => $user_id,
                    'from_user_id' => $this->session->userdata('user_id'),
                    'description' =>  $message,
                    'link' => 'admin/client/details/' . $client_id . '/on_site_purchase_request',
                    'value' => $message,
                ]);
                show_notification([$user_id]);
            }


            set_message('success', 'Loose Furniture Request submitted successfully');
        } else {
            set_message('error', 'Something went wrong, please try again');
        }

        redirect($_SERVER['HTTP_REFERER']);
        //   redirect('admin/client/details/' . $client_id . '/2ddesign');

    }


    public function save_remark()
    {
        $data = [
            'client_id' => $this->input->post('client_id'),
            'module'    => $this->input->post('module'),
            'module_id' => $this->input->post('module_id'),
            'user_id'   => $this->session->userdata('user_id'),
            'remarks'   => $this->input->post('remarks'),
            'created_at' => date('Y-m-d H:i:s')
        ];

        $this->db->insert('tbl_client_remarks', $data);

        echo json_encode(['status' => 'success']);
    }


    public function new_notes($id = NULL)
    {
        $data['title'] = lang('give_award');
        $notes = $this->input->post('notes', true);
        $n_data['user_id'] = $this->input->post('client_id', true);
        if (!empty($notes)) {
            $n_data['notes'] = $notes;
            $n_data['is_client'] = 'Yes';
            $n_data['added_by'] = $this->session->userdata('user_id');
            // deletre into tbl_account details by user id
            $this->client_model->_table_name = 'tbl_notes';
            $this->client_model->_primary_key = 'notes_id';
            $this->client_model->save($n_data, $id);
        }
        redirect('admin/client/details/' . $n_data['user_id'] . '/notes');
    }

    public function delete_notes($id, $client_id)
    {
        $notes_info = $this->db->where('notes_id', $id)->get('tbl_notes')->row();
        if (empty($notes_info)) {
            $type = "error";
            $message = "No Record Found";
            set_message($type, $message);
            redirect('admin/client/details/' . $client_id . '/notes');
        }
        $activities = array(
            'user' => $this->session->userdata('user_id'),
            'module' => 'client',
            'module_field_id' => $this->session->userdata('user_id'),
            'activity' => ('activity_deleted_notes'),
            'icon' => 'fa-user',
            'value1' => $notes_info->notes
        );
        $this->client_model->_table_name = 'tbl_activities';
        $this->client_model->_primary_key = "activities_id";
        $this->client_model->save($activities);

        $this->client_model->_table_name = 'tbl_notes';
        $this->client_model->_primary_key = 'notes_id';
        $this->client_model->delete($id);
        redirect('admin/client/details/' . $client_id . '/notes');
    }


    public function new_client()
    {
        $data['title'] = lang('new_client');
        $data['languages'] = $this->db->where('active', 1)->order_by('name', 'ASC')->get('tbl_languages')->result();
        // get all currencies
        $this->client_model->_table_name = 'tbl_currencies';
        $this->client_model->_order_by = 'name';
        $data['currencies'] = $this->client_model->get();
        $data['subview'] = $this->load->view('admin/client/new_client', $data, FALSE);
        $this->load->view('admin/_layout_modal', $data);
    }

    public function update_client()
    {
        $created = can_action('4', 'created');
        if (!empty($created)) {
            $data = $this->client_model->array_from_post(array(
                'name',
                'email',
                'short_note',
                'website',
                'phone',
                'mobile',
                'fax',
                'address',
                'city',
                'zipcode',
                'currency',
                'skype_id',
                'linkedin',
                'facebook',
                'twitter',
                'language',
                'country',
                'vat',
                'hosting_company',
                'hostname',
                'port',
                'username',
                'latitude',
                'longitude',
                'customer_group_id'
            ));

            $password = $this->input->post('password', true);
            if (!empty($password)) {
                $data['password'] = encrypt($password);
            }

            if (!empty($_FILES['profile_photo']['name'])) {
                $val = $this->client_model->uploadImage('profile_photo');
                $val == TRUE || redirect('admin/client/manage_client');
                $data['profile_photo'] = $val['path'];
            }

            $this->client_model->_table_name = 'tbl_client';
            $this->client_model->_primary_key = "client_id";
            $id = $this->client_model->save($data);
            $action = ('activity_update_company');
            save_custom_field(12, $id);

            $activities = array(
                'user' => $this->session->userdata('user_id'),
                'module' => 'client',
                'module_field_id' => $id,
                'activity' => $action,
                'icon' => 'fa-user',
                'value1' => $data['name']
            );
            $this->client_model->_table_name = 'tbl_activities';
            $this->client_model->_primary_key = "activities_id";
            $this->client_model->save($activities);
            //            messages for user
            $type = "success";
            $message = lang('client_updated');
            set_message($type, $message);
        }
        if (!empty($id)) {
            $result = array(
                'id' => $id,
                'name' => $data['name'],
                'status' => $type,
                'message' => $message,
            );
        } else {
            $result = array(
                'status' => 'error',
                'message' => lang('there_in_no_value'),
            );
        }
        echo json_encode($result);
        exit();
    }




    public function sendMailCommon($data = [])
    {
        $this->load->model('settings_model');
        $this->load->database();

        $emails = [];

        // 🔹 Case 1: Single User
        if (!empty($data['user_id'])) {
            $this->db->select('email');
            $this->db->from('tbl_users');
            $this->db->where('user_id', $data['user_id']);
            $user = $this->db->get()->row();

            if (!empty($user->email)) {
                $emails[] = $user->email;
            }
        }

        // 🔹 Case 2: Designation Users
        if (!empty($data['designation_id'])) {
            $this->db->select('u.email');
            $this->db->from('tbl_users u');
            $this->db->join('tbl_account_details ad', 'ad.user_id = u.user_id', 'left');
            $this->db->where('ad.designations_id', $data['designation_id']);
            $users = $this->db->get()->result();

            foreach ($users as $u) {
                if (!empty($u->email)) {
                    $emails[] = $u->email;
                }
            }
        }

        // 🔹 Duplicate हटाओ
        $emails = array_unique($emails);

        // 🔹 Mail भेजो
        foreach ($emails as $email) {

            $params['subject'] = $data['subject'];
            $params['message'] = $data['message'];
            $params['resourceed_file'] = '';
            $params['recipient'] = $email;

            $this->settings_model->send_email($params, true);

            // echo $email . "<br>";
        }

        //  echo "Mail Sent";
    }



    public function sendMailCommonCC($data = [])
    {
        $this->load->model('settings_model');
        $this->load->database();

        $emails = [];

        // 🔹 Case 1: Single User (Primary Recipient nikalne ke liye)
        if (!empty($data['user_id'])) {
            $this->db->select('email');
            $this->db->from('tbl_users');
            $this->db->where('user_id', $data['user_id']);
            $user = $this->db->get()->row();

            if (!empty($user->email)) {
                $emails[] = $user->email;
            }
        }

        // 🔹 Case 2: Designation Users
        if (!empty($data['designation_id'])) {
            $this->db->select('u.email');
            $this->db->from('tbl_users u');
            $this->db->join('tbl_account_details ad', 'ad.user_id = u.user_id', 'left');
            $this->db->where('ad.designations_id', $data['designation_id']);
            $users = $this->db->get()->result();

            foreach ($users as $u) {
                if (!empty($u->email)) {
                    $emails[] = $u->email;
                }
            }
        }

        // Duplicate remove karo
        $emails = array_unique(array_filter($emails));

        // 🔒 Manual / Fixed CC emails list (Yaha apne fixed email IDs daal do)
        $manual_cc = 'sudhakar@hcinterior.in, production@hcinterior.in, anurag@hcinterior.in';

        // Sabhi recipients ko ek-ek karke mail bhejo jisme manual CC hamesha attach rahega
        if (!empty($emails)) {
            foreach ($emails as $email) {
                $params = [
                    'recipient'       => $email,
                    'cc'              => $manual_cc, // 👈 Fixed Manual CC
                    'subject'         => $data['subject'],
                    'message'         => $data['message'],
                    'resourceed_file' => !empty($data['resourceed_file']) ? $data['resourceed_file'] : ''
                ];

                $this->settings_model->send_email_cc($params, true);

                echo "Mail sent to: " . $email . " | CC: " . $manual_cc . "<br>";
            }
            echo "All Mails Sent Successfully!";
        } else {
            echo "No recipient found.";
        }
    }



    public function add_payment_record($id = null)
    {
        $data = array(
            'client_id'          => $this->input->post('client_id'),
            'paid_amount'        => $this->input->post('paid_amount'),
            'payment_mode'       => $this->input->post('payment_mode'),
            'payment_date'       => $this->input->post('payment_date'),
            'transaction_detail' => $this->input->post('transaction_detail'),
            'status'             => $this->input->post('status'),
            'updated_date'       => date('Y-m-d H:i:s')
        );

        if (empty($id)) {

            $data['created_date'] = date('Y-m-d H:i:s');

            $this->db->insert(
                'tbl_client_payment_record',
                $data
            );

            set_message('success', 'Payment record added successfully');
        } else {

            $this->db
                ->where('id', $id)
                ->update(
                    'tbl_client_payment_record',
                    $data
                );

            set_message('success', 'Payment record updated successfully');
        }

        redirect($_SERVER['HTTP_REFERER']);
    }

    public function update_payment_plan()
    {
        if (!$this->_require_client_op_permission('client_payment_plan', 'Permission denied. You do not have permission to update payment plan.')) {
            exit;
        }

        $client_id = $this->input->post('client_id');
        $payment_plan = $this->input->post('payment_plan');

        if (empty($client_id) || empty($payment_plan)) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Invalid Request'
            ]);
            exit;
        }

        $this->db->where('client_id', $client_id);
        $update = $this->db->update('tbl_client', [
            'payment_plan' => $payment_plan
        ]);

        if ($update) {
            echo json_encode([
                'status' => 'success'
            ]);
        } else {
            echo json_encode([
                'status' => 'error'
            ]);
        }

        exit;
    }


    public function payment_schedule_pdf($client_id)
    {
        $data['client_details'] = $this->db
            ->where('client_id', $client_id)
            ->get('tbl_client')
            ->row();

        $data['payments'] = get_result(
            'tbl_client_payment_record',
            [
                'client_id' => $client_id
            ]
        );

        $html = $this->load->view(
            'admin/client/details/payment_schedule_pdf',
            $data,
            true
        );

        // Dompdf
        $options = new \Dompdf\Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);

        $dompdf = new \Dompdf\Dompdf($options);

        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $dompdf->stream(
            'payment_schedule_' . $client_id . '.pdf',
            [
                'Attachment' => false
            ]
        );
    }




    /**
     * Check whether the current user has permission to generate, download, or email demand letters.
     */
    private function _can_generate_demand()
    {
        if ($this->session->userdata('user_type') == 1) {
            return true;
        }
        $this->load->helper('permission_helper');
        return function_exists('check_permission') && check_permission('generate_demand_action', $this->session->userdata('user_id'));
    }

    /**
     * Mark a client payment demand milestone stage as Done and advance active demand stage.
     */
    public function mark_demand_milestone_done()
    {
        header('Content-Type: application/json');

        if (!$this->_can_generate_demand()) {
            echo json_encode([
                'status'  => 'error',
                'message' => 'You do not have permission to update demand milestone status.'
            ]);
            return;
        }

        $client_id = (int)$this->input->post('client_id');
        $stage_index_raw = $this->input->post('stage_index');

        if ($client_id <= 0 || $stage_index_raw === null || $stage_index_raw === '') {
            echo json_encode([
                'status'  => 'error',
                'message' => 'Invalid client or milestone stage.'
            ]);
            return;
        }

        $client_details = $this->db
            ->where('client_id', $client_id)
            ->get('tbl_client')
            ->row();

        if (empty($client_details)) {
            echo json_encode([
                'status'  => 'error',
                'message' => 'Client record not found.'
            ]);
            return;
        }

        $demand_data = get_client_demand_milestones_data($client_details, false);
        $plan        = $demand_data['plan'];
        $milestones  = $demand_data['milestones'];
        $stage_index = (int)$stage_index_raw;

        if (empty($milestones) || !isset($milestones[$stage_index])) {
            echo json_encode([
                'status'  => 'error',
                'message' => 'Invalid milestone stage for selected payment plan.'
            ]);
            return;
        }

        ensure_client_demand_milestone_table();

        $user_id     = (int)$this->session->userdata('user_id');
        $now         = date('Y-m-d H:i:s');
        $stage_title = $milestones[$stage_index]['title'];

        $existing = $this->db
            ->where('client_id', $client_id)
            ->where('payment_plan', $plan)
            ->where('stage_index', $stage_index)
            ->get('tbl_client_demand_milestone_status')
            ->row();

        if ($existing) {
            $ok = $this->db
                ->where('id', (int)$existing->id)
                ->update('tbl_client_demand_milestone_status', [
                    'stage_title'  => $stage_title,
                    'status'       => 'Done',
                    'completed_by' => $user_id > 0 ? $user_id : null,
                    'completed_at' => $now,
                ]);
        } else {
            $ok = $this->db->insert('tbl_client_demand_milestone_status', [
                'client_id'    => $client_id,
                'payment_plan' => $plan,
                'stage_index'  => $stage_index,
                'stage_title'  => $stage_title,
                'status'       => 'Done',
                'completed_by' => $user_id > 0 ? $user_id : null,
                'completed_at' => $now,
                'created_at'   => $now,
            ]);
        }

        if (!$ok) {
            echo json_encode([
                'status'  => 'error',
                'message' => 'Database error while saving milestone status.'
            ]);
            return;
        }

        $updated_data = get_client_demand_milestones_data($client_details, false);
        $next_idx     = $updated_data['first_pending_index'];
        $next_stage   = ($next_idx >= 0 && isset($updated_data['milestones'][$next_idx]))
            ? $updated_data['milestones'][$next_idx]['title']
            : null;

        echo json_encode([
            'status'     => 'success',
            'message'    => $next_stage
                ? ('"' . $stage_title . '" marked Done. Demand Letter moved to "' . $next_stage . '".')
                : ('"' . $stage_title . '" marked Done. All payment milestones completed.'),
            'next_stage' => $next_stage,
        ]);
    }

    public function demand_letter_pdf($client_id, $stage_index = null)
    {
        if (!$this->_can_generate_demand()) {
            set_message('error', 'You do not have permission to generate demand letters.');
            redirect('admin/client/details/' . (int)$client_id . '/payment_record');
            return;
        }
        $client_details = $this->db
            ->where('client_id', $client_id)
            ->get('tbl_client')
            ->row();

        if (empty($client_details)) {
            set_message('error', 'Client not found');
            redirect('admin/client/manage_client');
        }

        $latest_proposal = $this->db
            ->where('client_id', $client_id)
            ->order_by('id', 'DESC')
            ->limit(1)
            ->get('proposals')
            ->row();

        $total_amount = !empty($latest_proposal) ? (float)$latest_proposal->totalToBePaid : 0;

        $paid_row = $this->db
            ->select_sum('paid_amount')
            ->where('client_id', $client_id)
            ->get('tbl_client_payment_record')
            ->row();

        $total_paid = !empty($paid_row) ? (float)$paid_row->paid_amount : 0;

        $demand_data = get_client_demand_milestones_data($client_details, true);
        $milestones  = $demand_data['milestones'];
        $first_pending = $demand_data['first_pending_index'];

        // Target milestone index
        if ($stage_index === null || !isset($milestones[(int)$stage_index])) {
            $target_index = ($first_pending >= 0) ? $first_pending : 0;
        } else {
            $target_index = (int)$stage_index;
        }

        $target_stage = $milestones[$target_index];

        // Cumulative prior calculation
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

        $html = $this->load->view(
            'admin/client/details/demand_letter_pdf',
            $data,
            true
        );

        $options = new \Dompdf\Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);

        $dompdf = new \Dompdf\Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $safe_title = preg_replace('/[^a-zA-Z0-9_-]/', '_', $target_stage['title']);
        $filename = 'Demand_Letter_' . ($client_details->client_sr_id ?: $client_id) . '_' . $safe_title . '.pdf';

        $dompdf->stream(
            $filename,
            [
                'Attachment' => false
            ]
        );
    }

    public function send_demand_letter_email($client_id, $stage_index = null)
    {
        if (!$this->_can_generate_demand()) {
            if ($this->input->is_ajax_request()) {
                echo json_encode(['status' => 'error', 'message' => 'You do not have permission to send demand letter email.']);
                return;
            }
            set_message('error', 'You do not have permission to send demand letter email.');
            redirect('admin/client/details/' . (int)$client_id . '/payment_record');
            return;
        }
        $client_details = $this->db
            ->where('client_id', $client_id)
            ->get('tbl_client')
            ->row();

        if (empty($client_details)) {
            if ($this->input->is_ajax_request()) {
                echo json_encode(['status' => 'error', 'message' => 'Client record not found.']);
                return;
            }
            set_message('error', 'Client not found');
            redirect('admin/client/manage_client');
        }

        $posted_email = trim($this->input->post('recipient_email', true));
        $recipient_email = !empty($posted_email) ? $posted_email : trim($client_details->email);

        if (empty($recipient_email) || !filter_var($recipient_email, FILTER_VALIDATE_EMAIL)) {
            if ($this->input->is_ajax_request()) {
                echo json_encode(['status' => 'error', 'message' => 'A valid recipient email address is required. Please check client email.']);
                return;
            }
            set_message('error', 'Valid client email address not found.');
            redirect('admin/client/details/' . $client_id . '/payment_record');
        }

        $latest_proposal = $this->db
            ->where('client_id', $client_id)
            ->order_by('id', 'DESC')
            ->limit(1)
            ->get('proposals')
            ->row();

        $total_amount = !empty($latest_proposal) ? (float)$latest_proposal->totalToBePaid : 0;

        $paid_row = $this->db
            ->select_sum('paid_amount')
            ->where('client_id', $client_id)
            ->get('tbl_client_payment_record')
            ->row();

        $total_paid = !empty($paid_row) ? (float)$paid_row->paid_amount : 0;

        $demand_data = get_client_demand_milestones_data($client_details, true);
        $milestones  = $demand_data['milestones'];
        $first_pending = $demand_data['first_pending_index'];

        // Target milestone index
        if ($stage_index === null || !isset($milestones[(int)$stage_index])) {
            $target_index = ($first_pending >= 0) ? $first_pending : 0;
        } else {
            $target_index = (int)$stage_index;
        }

        $target_stage = $milestones[$target_index];

        // Cumulative prior calculation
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

        // Render PDF
        $html = $this->load->view('admin/client/details/demand_letter_pdf', $data, true);

        $options = new \Dompdf\Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);

        $dompdf = new \Dompdf\Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $pdf_content = $dompdf->output();

        // Save PDF to uploads folder
        $pdf_dir = FCPATH . 'uploads/demand_letters/';
        if (!is_dir($pdf_dir)) {
            @mkdir($pdf_dir, 0777, true);
        }

        $safe_title = preg_replace('/[^a-zA-Z0-9_-]/', '_', $target_stage['title']);
        $safe_customer_id = preg_replace('/[^a-zA-Z0-9_-]/', '_', $client_details->client_sr_id ?: ('HC' . $client_id));
        $pdf_filename = 'Demand_Notice_' . $safe_customer_id . '_' . $safe_title . '_' . date('Ymd_His') . '.pdf';
        $pdf_path = $pdf_dir . $pdf_filename;

        file_put_contents($pdf_path, $pdf_content);

        // Format email parameters
        $client_name = $client_details->name;
        $customer_id = !empty($client_details->client_sr_id) ? $client_details->client_sr_id : ('HC' . str_pad($client_details->client_id, 6, '0', STR_PAD_LEFT));
        $formatted_amount = number_format($demand_amount, 2);
        $current_date_formatted = date('jS F Y');

        $subject = 'Payment Demand Notice - ' . $client_name . ' (' . $customer_id . ')';

        $message = '
        <div style="font-family: \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif; font-size: 14px; color: #1e293b; line-height: 1.7; max-width: 600px; margin: 0 auto; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; background: #ffffff;">
            <div style="background: linear-gradient(135deg, #0f172a, #1e3a8a); padding: 22px 28px; color: #ffffff;">
                <h3 style="margin: 0; font-size: 18px; font-weight: 700; letter-spacing: 0.5px;">HIGH CREATION INTERIOR</h3>
                <p style="margin: 4px 0 0; font-size: 12px; opacity: 0.85;">Official Payment Demand Notice</p>
            </div>
            <div style="padding: 26px 28px;">
                <p style="margin-top: 0;">Dear Mr. <strong>' . htmlspecialchars($client_name) . '</strong>,</p>

                <p>Greetings from High Creation Interior.</p>

                <p>This is to inform you that an installment amount of <strong style="color: #1e3a8a; font-size: 16px;">₹' . $formatted_amount . '</strong> is currently outstanding against your project (Customer ID: <strong>' . htmlspecialchars($customer_id) . '</strong>).</p>

                <p>Please find attached the Payment Demand Notice dated <strong>' . $current_date_formatted . '</strong> for your reference.</p>

                <div style="margin: 20px 0; padding: 14px 18px; background: #f8fafc; border-left: 4px solid #2563eb; border-radius: 0 6px 6px 0; font-size: 13px;">
                    <strong>Milestone Stage:</strong> ' . htmlspecialchars($target_stage['title']) . ' (' . $target_stage['percent'] . '%)<br>
                    <strong>Outstanding Demand Amount:</strong> ₹' . $formatted_amount . '<br>
                    <strong>Beneficiary:</strong> HIGH CREATION INTERIOR PROJECTS PVT LTD | <strong>Bank:</strong> DEUTSCHE BANK | <strong>A/c:</strong> 100041280710028 | <strong>IFSC:</strong> DEUT0784PBC
                </div>

                <p>We appreciate your cooperation and look forward to your prompt response.</p>

                <p style="margin-bottom: 0; margin-top: 24px;">
                    Best regards,<br>
                    <strong>Team HC</strong><br>
                    <span style="font-size: 12px; color: #64748b;">High Creation Interior</span>
                </p>
            </div>
            <div style="background: #f8fafc; padding: 12px 28px; border-top: 1px solid #e2e8f0; font-size: 11px; color: #64748b; text-align: center;">
                High Creation Interior &bull; support@hcinterior.in
            </div>
        </div>';

        $this->load->model('settings_model');

        $params = [
            'recipient'       => $recipient_email,
            'subject'         => $subject,
            'message'         => $message,
            'resourceed_file' => $pdf_path
        ];

        $sent = $this->settings_model->send_email($params, true);

        if ($sent) {
            $activity = [
                'user'            => $this->session->userdata('user_id'),
                'module'          => 'client',
                'module_field_id' => $client_id,
                'activity'        => 'activity_demand_letter_email_sent',
                'icon'            => 'fa-envelope',
                'value1'          => $target_stage['title'] . ' (₹' . $formatted_amount . ')',
                'value2'          => $recipient_email
            ];
            $this->client_model->_table_name = 'tbl_activities';
            $this->client_model->_primary_key = 'activities_id';
            $this->client_model->save($activity);

            if ($this->input->is_ajax_request()) {
                echo json_encode([
                    'status'  => 'success',
                    'message' => 'Demand Notice email has been sent successfully to ' . $recipient_email . ' with attached PDF notice.'
                ]);
                return;
            }

            set_message('success', 'Demand Notice email has been sent successfully to ' . $recipient_email . '.');
            redirect('admin/client/details/' . $client_id . '/payment_record');
        } else {
            if ($this->input->is_ajax_request()) {
                echo json_encode([
                    'status'  => 'error',
                    'message' => 'Email could not be delivered. Please verify SMTP settings.'
                ]);
                return;
            }

            set_message('error', 'Email could not be delivered.');
            redirect('admin/client/details/' . $client_id . '/payment_record');
        }
    }

    public function payment_receipt_pdf($payment_id = null)
    {
        if (empty($payment_id) || !is_numeric($payment_id)) {
            set_message('error', 'Invalid payment record');
            redirect('admin/client/manage_client');
        }

        $payment = $this->db
            ->where('id', $payment_id)
            ->get('tbl_client_payment_record')
            ->row();

        if (empty($payment)) {
            set_message('error', 'Payment record not found');
            redirect('admin/client/manage_client');
        }

        $client_id = $payment->client_id;
        $client_details = $this->db
            ->where('client_id', $client_id)
            ->get('tbl_client')
            ->row();

        $latest_proposal = $this->db
            ->where('client_id', $client_id)
            ->order_by('id', 'DESC')
            ->limit(1)
            ->get('proposals')
            ->row();

        $paid_row = $this->db
            ->select_sum('paid_amount')
            ->where('client_id', $client_id)
            ->get('tbl_client_payment_record')
            ->row();

        $total_amount = !empty($latest_proposal) ? (float)$latest_proposal->totalToBePaid : 0;
        $total_paid = !empty($paid_row) ? (float)$paid_row->paid_amount : 0;
        $balance_amount = $total_amount - $total_paid;

        $data = [
            'payment'         => $payment,
            'client_details'  => $client_details,
            'latest_proposal' => $latest_proposal,
            'total_amount'    => $total_amount,
            'total_paid'      => $total_paid,
            'balance_amount'  => $balance_amount
        ];

        $html = $this->load->view(
            'admin/client/details/payment_receipt_pdf',
            $data,
            true
        );

        $options = new \Dompdf\Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);

        $dompdf = new \Dompdf\Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $receipt_no = 'HCI-REC-' . str_pad($payment->id, 5, '0', STR_PAD_LEFT);
        $filename = 'Payment_Receipt_' . $receipt_no . '.pdf';

        $dompdf->stream(
            $filename,
            [
                'Attachment' => false
            ]
        );
    }



    public function clientListFactory_not_working($type = null)
    {
        if (!$this->input->is_ajax_request()) {
            redirect('admin/dashboard');
        }

        $user_id = $this->session->userdata('user_id');

        // 1. Fetch strictly assigned client IDs for the logged-in user
        $assign_team = $this->db
            ->select('client_id')
            ->where('user_id', $user_id)
            ->get('tbl_client_assign_team')
            ->result_array();

        $assigned_client_ids = array_unique(array_column($assign_team, 'client_id'));

        // Datatables Configuration
        $this->load->model('datatables');
        $this->datatables->table = 'tbl_client';
        $this->datatables->join_table = array('tbl_customer_group', 'tbl_account_details');
        $this->datatables->join_where = array(
            'tbl_customer_group.customer_group_id=tbl_client.customer_group_id',
            'tbl_account_details.user_id=tbl_client.primary_contact'
        );

        $custom_field = custom_form_table_search(12);
        $main_column = array(
            'tbl_client.name',
            'tbl_client.email',
            'tbl_client.client_sr_id',
            'tbl_account_details.fullname',
            'short_note',
            'website',
            'tbl_customer_group.customer_group'
        );
        $action_array = array('tbl_client.client_id');
        $result = array_merge($main_column, $custom_field, $action_array);

        $this->datatables->column_order = $result;
        $this->datatables->column_search = $result;
        $this->datatables->order = array('tbl_client.client_id' => 'desc');

        // 2. Strict Filter Injection (Only Assigned Clients)
        $custom_where = [];

        if (!empty($assigned_client_ids)) {
            $custom_where[] = [
                'type'  => 'where_in',
                'field' => 'tbl_client.client_id',
                'value' => $assigned_client_ids
            ];
        } else {
            // Force empty result set if no clients are assigned
            $custom_where[] = [
                'type'  => 'where',
                'field' => 'tbl_client.client_id',
                'value' => 0
            ];
        }

        // Fetch filtered DataTables dataset
        $fetch_data = $this->datatables->get_datatable_permission_filter(
            null,
            null,
            $custom_where
        );

        $data = array();
        $deleted = can_action('4', 'deleted');

        foreach ($fetch_data as $client_details) {
            $sub_array = array();

            if (!empty($deleted)) {
                $sub_array[] = '<div class="checkbox c-checkbox"><label class="needsclick"><input value="' . $client_details->client_id . '" type="checkbox"><span class="fa fa-check"></span></label></div>';
            }

            $client_name = !empty($client_details->name) ? $client_details->name : '-';
            $name = '<a class="text-info" href="' . base_url() . 'admin/client/details/' . $client_details->client_id . '">' . $client_name . '</a>';

            $sub_array[] = $client_details->client_sr_id;
            $sub_array[] = $name;
            $sub_array[] = $client_details->date_added;

            // Fetch Assigned Team Details (Designer, Project Manager, Supervisor)
            $allowed_roles = ['Designer', 'Project Manager', 'Supervisor'];
            $team_members = $this->db
                ->select('member_profile, user_id')
                ->where('client_id', $client_details->client_id)
                ->where_in('member_profile', $allowed_roles)
                ->get('tbl_client_assign_team')
                ->result();

            $grouped_team = [];
            foreach ($team_members as $member) {
                $user = $this->db
                    ->select('fullname')
                    ->where('user_id', $member->user_id)
                    ->get('tbl_account_details')
                    ->row();

                if (!empty($user)) {
                    $grouped_team[$member->member_profile][] = $user->fullname;
                }
            }

            $assign_team_html = '';
            if (!empty($grouped_team)) {
                foreach ($grouped_team as $role => $names) {
                    $assign_team_html .= '<strong>' . $role . '</strong>: ' . implode(', ', array_unique($names)) . '<br>';
                }
            } else {
                $assign_team_html = '-';
            }

            $sub_array[] = $assign_team_html;

            // Action Buttons
            $action = btn_view('admin/client/details/' . $client_details->client_id) . ' ';
            $sub_array[] = $action;

            $data[] = $sub_array;
        }

        $output = array(
            "draw"            => intval($this->input->post("draw")),
            "recordsTotal"    => $this->datatables->get_all_data(null),
            "recordsFiltered" => $this->datatables->count_filtered_custom(null, null, $custom_where),
            "data"            => $data
        );

        echo json_encode($output);
        exit;
    }




    public function clientListFactory($type = null)
    {

        $kt_meeting_from = $this->input->get_post('kt_meeting_from');
        $kt_meeting_to   = $this->input->get_post('kt_meeting_to');


        $site_validation_from = $this->input->get_post('site_validation_from');
        $site_validation_to   = $this->input->get_post('site_validation_to');

        $dispatch_date_from = $this->input->get_post('dispatch_date_from');
        $dispatch_date_to   = $this->input->get_post('dispatch_date_to');

        $site_start_date_from = $this->input->get_post('site_start_date_from');
        $site_start_date_to   = $this->input->get_post('site_start_date_to');

        $hand_over_request_date_from = $this->input->get_post('hand_over_request_date_from');
        $hand_over_request_date_to   = $this->input->get_post('hand_over_request_date_to');

        $assign_user_id = $this->input->get_post('assign_user_id');
        $user_id            = $this->session->userdata('user_id');
        $user_type          = $this->session->userdata('user_type'); // admin = 1
        $designation_id     = $this->session->userdata('designations_id'); // project coordinator = 45



        $user_id = $this->session->userdata('user_id');

        // Get assigned clients for logged-in user
        $assign_team = $this->db
            ->select('client_id')
            ->where('user_id', $user_id)
            ->get('tbl_client_assign_team')
            ->result();

        // Extract client_ids into array
        $assigned_client_ids = [];
        if (!empty($assign_team)) {
            foreach ($assign_team as $row) {
                $assigned_client_ids[] = $row->client_id;
            }
        }

        if ($this->input->is_ajax_request()) {
            $this->load->model('datatables');
            $this->datatables->table = 'tbl_client';
            $this->datatables->select = 'tbl_client.*, tbl_client_two_d_design.set_final_date';
            $this->datatables->join_table = array('tbl_customer_group', 'tbl_account_details', 'tbl_client_two_d_design');
            $this->datatables->join_where = array(
                'tbl_customer_group.customer_group_id=tbl_client.customer_group_id',
                'tbl_account_details.user_id=tbl_client.primary_contact',
                "tbl_client_two_d_design.client_id=tbl_client.client_id AND tbl_client_two_d_design.design_type='Modular Design' AND tbl_client_two_d_design.is_final=1"
            );
            $this->datatables->groupBy = 'tbl_client.client_id';

            $deleted = can_action('4', 'deleted');
            if (!empty($deleted)) {
                $column_order = array(
                    'tbl_client.client_id',
                    'tbl_client.client_sr_id',
                    'tbl_client.name',
                    'tbl_client_two_d_design.set_final_date',
                    'tbl_client.client_id',
                    'tbl_client.client_id',
                    'tbl_client.client_id',
                    'tbl_client.client_id'
                );
            } else {
                $column_order = array(
                    'tbl_client.client_sr_id',
                    'tbl_client.name',
                    'tbl_client_two_d_design.set_final_date',
                    'tbl_client.client_id',
                    'tbl_client.client_id',
                    'tbl_client.client_id',
                    'tbl_client.client_id'
                );
            }
            $this->datatables->column_order = $column_order;
            $this->datatables->column_search = array('tbl_client.name', 'tbl_client.email', 'tbl_client.client_sr_id', 'tbl_account_details.fullname');

            $this->datatables->order = array('tbl_client_two_d_design.set_final_date' => 'desc');


            $user_id = $this->session->userdata('user_id');

            $permission_lead_ids = [];

            $leads = $this->db->select('leads_id, permission')->get('tbl_leads')->result();

            foreach ($leads as $lead) {
                if (!empty($lead->permission)) {
                    $perm = json_decode($lead->permission, true);

                    if (!empty($perm) && array_key_exists($user_id, $perm)) {
                        $permission_lead_ids[] = $lead->leads_id;
                    }
                }
            }

            $assign_team = $this->db
                ->select('client_id')
                ->where('user_id', $user_id)
                ->get('tbl_client_assign_team')
                ->result();

            $assigned_client_ids = [];
            foreach ($assign_team as $row) {
                $assigned_client_ids[] = $row->client_id;
            }

            $has_all_client_perm     = check_permission('all_client_list', $user_id);
            $has_region_client_perm  = check_permission('region_wise_client', $user_id);
            $has_only_assigned_perm  = check_permission('only_assigned_client', $user_id);

            $base_custom_where = [];

            if ($user_type == 1 || $has_all_client_perm) {
                // no where condition -> all data visible
            } elseif ($has_region_client_perm) {
                $user_acc_row = $this->db->select('user_region')
                    ->where('user_id', $user_id)
                    ->get('tbl_account_details')
                    ->row();
                $user_region_str = !empty($user_acc_row->user_region) ? trim($user_acc_row->user_region) : '';
                $user_assigned_regions = [];
                if (!empty($user_region_str)) {
                    $raw_parts = explode(',', $user_region_str);
                    foreach ($raw_parts as $rp) {
                        $rp = trim($rp);
                        if ($rp !== '') {
                            $user_assigned_regions[] = $rp;
                        }
                    }
                }

                if (!empty($user_assigned_regions)) {
                    $this->db->select('tbl_client.client_id');
                    $this->db->from('tbl_client');
                    $this->db->join('tbl_leads', 'tbl_leads.leads_id = tbl_client.leads_id', 'left');
                    $this->db->group_start();
                    $this->db->where_in('tbl_leads.region', $user_assigned_regions);
                    $this->db->or_where_in('tbl_client.lead_region', $user_assigned_regions);
                    $this->db->group_end();
                    $region_clients = $this->db->get()->result_array();
                    $region_cids = !empty($region_clients) ? array_unique(array_column($region_clients, 'client_id')) : [0];

                    $base_custom_where[] = [
                        'type'  => 'where_in',
                        'field' => 'tbl_client.client_id',
                        'value' => !empty($region_cids) ? $region_cids : [0]
                    ];
                } else {
                    $base_custom_where[] = [
                        'type'  => 'where_in',
                        'field' => 'tbl_client.client_id',
                        'value' => [0]
                    ];
                }
            } elseif ($has_only_assigned_perm) {
                // NORMAL USER -> only assigned clients or permitted leads
                $or_conds = [];
                if (!empty($assigned_client_ids)) {
                    $or_conds[] = "tbl_client.client_id IN (" . implode(',', array_map('intval', $assigned_client_ids)) . ")";
                }
                if (!empty($permission_lead_ids)) {
                    $or_conds[] = "tbl_client.leads_id IN (" . implode(',', array_map('intval', $permission_lead_ids)) . ")";
                }
                if (!empty($or_conds)) {
                    $base_custom_where[] = [
                        'type'      => 'where_raw',
                        'condition' => '(' . implode(' OR ', $or_conds) . ')'
                    ];
                } else {
                    $base_custom_where[] = [
                        'type'  => 'where',
                        'field' => 'tbl_client.client_id',
                        'value' => 0
                    ];
                }
            } else {
                $base_custom_where[] = [
                    'type'  => 'where',
                    'field' => 'tbl_client.client_id',
                    'value' => 0
                ];
            }

            $custom_where = $base_custom_where;

            /*
|--------------------------------------------------------------------------
| COMMON FUNCTION
|--------------------------------------------------------------------------
*/

            function filter_timeline_range($table_field, $from, $to, $db)
            {
                if (empty($from) || empty($to)) {
                    return [];
                }

                $rows = $db
                    ->select('client_id, ' . $table_field)
                    ->get('timeline_manual_dates')
                    ->result();

                $client_ids = [];

                foreach ($rows as $row) {

                    $value = $row->$table_field;

                    if (empty($value)) {
                        continue;
                    }

                    /*
        |--------------------------------------------------------------------------
        | HANDLE RANGE
        |--------------------------------------------------------------------------
        | Example:
        | 30-05-2026 - 04-06-2026
        */

                    if (strpos($value, ' - ') !== false) {

                        $dates = explode(' - ', $value);
                    } else {

                        $dates = [$value];
                    }

                    foreach ($dates as $single_date) {

                        $single_date = trim($single_date);

                        $date = DateTime::createFromFormat('d-m-Y', $single_date);

                        if (!$date) {
                            continue;
                        }

                        $current = $date->format('Y-m-d');

                        if ($current >= $from && $current <= $to) {

                            $client_ids[] = $row->client_id;
                            break;
                        }
                    }
                }

                return array_unique($client_ids);
            }

            /*
|--------------------------------------------------------------------------
| SITE VALIDATION FILTER
|--------------------------------------------------------------------------
*/

            if (!empty($site_validation_from) && !empty($site_validation_to)) {

                $client_ids = filter_timeline_range(
                    'site_validation',
                    $site_validation_from,
                    $site_validation_to,
                    $this->db
                );

                if (!empty($client_ids)) {

                    $custom_where[] = [
                        'type'  => 'where_in',
                        'field' => 'client_id',
                        'value' => $client_ids
                    ];
                } else {

                    $custom_where[] = [
                        'type'  => 'where',
                        'field' => 'client_id',
                        'value' => 0
                    ];
                }
            }

            /*
|--------------------------------------------------------------------------
| DISPATCH DATE FILTER
|--------------------------------------------------------------------------
*/

            if (!empty($dispatch_date_from) && !empty($dispatch_date_to)) {

                $client_ids = $this->db
                    ->select('client_id')
                    ->where('request_type', 'dispatch')
                    ->where('DATE(request_date) >=', $dispatch_date_from)
                    ->where('DATE(request_date) <=', $dispatch_date_to)
                    ->get('tbl_client_service_request')
                    ->result_array();

                $client_ids = array_unique(array_column($client_ids, 'client_id'));

                if (!empty($client_ids)) {

                    $custom_where[] = [
                        'type'  => 'where_in',
                        'field' => 'client_id',
                        'value' => $client_ids
                    ];
                } else {

                    $custom_where[] = [
                        'type'  => 'where',
                        'field' => 'client_id',
                        'value' => 0
                    ];
                }
            }

            /*
|--------------------------------------------------------------------------
| SITE START FILTER
|--------------------------------------------------------------------------
*/

            if (!empty($site_start_date_from) && !empty($site_start_date_to)) {

                $client_ids = filter_timeline_range(
                    'site_start_date',
                    $site_start_date_from,
                    $site_start_date_to,
                    $this->db
                );

                if (!empty($client_ids)) {

                    $custom_where[] = [
                        'type'  => 'where_in',
                        'field' => 'client_id',
                        'value' => $client_ids
                    ];
                } else {

                    $custom_where[] = [
                        'type'  => 'where',
                        'field' => 'client_id',
                        'value' => 0
                    ];
                }
            }

            /*
|--------------------------------------------------------------------------
| HANDOVER DATE FILTER
|--------------------------------------------------------------------------
*/

            /*
|--------------------------------------------------------------------------
| HANDOVER DATE FILTER
|--------------------------------------------------------------------------
*/

            if (!empty($hand_over_request_date_from) || !empty($hand_over_request_date_to)) {

                $this->db->reset_query();

                if (!empty($hand_over_request_date_from)) {
                    $this->db->where(
                        'hand_over_request_date >=',
                        $hand_over_request_date_from
                    );
                }

                if (!empty($hand_over_request_date_to)) {
                    $this->db->where(
                        'hand_over_request_date <=',
                        $hand_over_request_date_to
                    );
                }

                $client_ids = $this->db
                    ->select('client_id')
                    ->get('tbl_client')
                    ->result_array();

                $client_ids = array_column($client_ids, 'client_id');

                if (!empty($client_ids)) {

                    $custom_where[] = [
                        'type'  => 'where_in',
                        'field' => 'client_id',
                        'value' => $client_ids
                    ];
                } else {

                    $custom_where[] = [
                        'type'  => 'where',
                        'field' => 'client_id',
                        'value' => 0
                    ];
                }
            }


            if (!empty($kt_meeting_from) && !empty($kt_meeting_to)) {

                $client_ids = $this->db
                    ->select('client_id')
                    ->where('task_name', 'KT meetings done')
                    ->where('start_date >=', $kt_meeting_from)
                    ->where('start_date <=', $kt_meeting_to)
                    ->get('tbl_client_timeline')
                    ->result_array();

                $client_ids = array_column($client_ids, 'client_id');

                if (!empty($client_ids)) {

                    $custom_where[] = [
                        'type'  => 'where_in',
                        'field' => 'client_id',
                        'value' => $client_ids
                    ];
                } else {

                    $custom_where[] = [
                        'type'  => 'where',
                        'field' => 'client_id',
                        'value' => 0
                    ];
                }
            }

            /*
|--------------------------------------------------------------------------
| ASSIGN USER FILTER
|--------------------------------------------------------------------------
*/

            if (!empty($assign_user_id)) {

                $this->db->reset_query();

                $client_ids = $this->db
                    ->select('client_id')
                    ->where('user_id', $assign_user_id)
                    ->get('tbl_client_assign_team')
                    ->result_array();

                $client_ids = array_column($client_ids, 'client_id');

                if (!empty($client_ids)) {

                    $custom_where[] = [
                        'type'  => 'where_in',
                        'field' => 'client_id',
                        'value' => $client_ids
                    ];
                } else {

                    $custom_where[] = [
                        'type'  => 'where',
                        'field' => 'client_id',
                        'value' => 0
                    ];
                }
            }


            if (!empty($assign_user_id)) {
                $this->db->reset_query();
                $client_ids = $this->db
                    ->select('client_id')
                    ->where('user_id', $assign_user_id)
                    ->get('tbl_client_assign_team')
                    ->result_array();

                $client_ids = array_column($client_ids, 'client_id');

                if (!empty($client_ids)) {

                    $custom_where[] = [
                        'type'  => 'where_in',
                        'field' => 'client_id',
                        'value' => $client_ids
                    ];
                } else {

                    $custom_where[] = [
                        'type'  => 'where',
                        'field' => 'client_id',
                        'value' => 0
                    ];
                }
            }

            $payment_filter = $this->input->get_post('payment_filter');

            if (in_array($payment_filter, ['red', 'green'])) {

                $client_ids = [];

                $clients = $this->db->get('tbl_client')->result();

                foreach ($clients as $client) {

                    // same logic jo table me use kar rahe ho

                    $paidData = $this->db
                        ->select_sum('paid_amount')
                        ->where('client_id', $client->client_id)
                        ->get('tbl_client_payment_record')
                        ->row();

                    $total_paid = !empty($paidData->paid_amount)
                        ? $paidData->paid_amount
                        : $client->amount_received;

                    $proposal = $this->db
                        ->where('lead_id', $client->leads_id)
                        ->order_by('id', 'DESC')
                        ->limit(1)
                        ->get('proposals')
                        ->row();

                    $freeze_boq_amount = !empty($proposal)
                        ? $proposal->totalToBePaid
                        : 0;

                    $payment_percentage = ($freeze_boq_amount > 0)
                        ? min(100, round(($total_paid / $freeze_boq_amount) * 100, 2))
                        : 0;

                    // required percent ka wahi logic jo niche use ho raha hai
                    // advanceStatus, designerStatus, validationStatus etc calculate karna padega

                    if (
                        ($payment_filter == 'red' && $payment_percentage > $requiredPercent)
                        ||
                        ($payment_filter == 'green' && $payment_percentage <= $requiredPercent)
                    ) {
                        $client_ids[] = $client->client_id;
                    }
                }

                $custom_where[] = [
                    'type'  => 'where_in',
                    'field' => 'client_id',
                    'value' => !empty($client_ids) ? $client_ids : [0]
                ];
            }


            $final_design_clients = $this->db
                ->select('client_id')
                ->where('design_type', 'Modular Design')
                ->where('is_final', 1)
                ->get('tbl_client_two_d_design')
                ->result_array();


            $final_design_client_ids = array_column(
                $final_design_clients,
                'client_id'
            );


            if (!empty($final_design_client_ids)) {

                $custom_where[] = [
                    'type'  => 'where_in',
                    'field' => 'tbl_client.client_id',
                    'value' => $final_design_client_ids
                ];
            } else {

                $custom_where[] = [
                    'type'  => 'where',
                    'field' => 'tbl_client.client_id',
                    'value' => 0
                ];
            }

            $fetch_data = $this->datatables
                ->get_datatable_permission_filter(
                    $where,
                    null,
                    $custom_where
                );


            $data = array();
            $edited = can_action('4', 'edited');
            $deleted = can_action('4', 'deleted');



            foreach ($fetch_data as $_key => $client_details) {






                $lead = $this->db
                    ->select('permission')
                    ->where('leads_id', $client_details->leads_id)
                    ->get('tbl_leads')
                    ->row();

                $permission_ids = '';

                if (!empty($lead) && !empty($lead->permission)) {
                    $permission_array = json_decode($lead->permission, true);

                    if (!empty($permission_array)) {
                        $permission_ids = implode(',', array_keys($permission_array));
                    }
                }


                $latest_proposal = $this->db
                    ->where('lead_id', $client_details->leads_id)
                    ->order_by('id', 'DESC')
                    ->limit(1)
                    ->get('proposals')
                    ->row();


                $freeze_boq_amount = 0;
                $wd_boq_amount = 0;
                $discount_modular = 0;
                $discount_civil = 0;
                $freeze_boq_amount = $latest_proposal->totalToBePaid;
                $wd_boq_amount = $latest_proposal->grand_total;

                if (!empty($latest_proposal)) {

                    // proposal amount


                    // ===== GET DISCOUNT FROM FLOOR CATEGORY =====
                    $proposal_categories = $this->db
                        ->where('proposal_id', $latest_proposal->id)
                        ->get('proposal_floor_categories')
                        ->result();

                    foreach ($proposal_categories as $cat) {

                        if (stripos($cat->category_name, 'Wooden') !== false) {
                            $discount_modular += $c2at->discount;
                        }

                        if (stripos($cat->category_name, 'Electrical') !== false || stripos($cat->category_name, 'Civil') !== false) {
                            $discount_civil += $cat->discount;
                        }
                    }
                }


                $final_design = $this->db
                    ->where('client_id', $client_details->client_id)
                    ->where('is_final', 1)
                    ->get('tbl_client_two_d_design')
                    ->num_rows();


                $action = null;
                $client_transactions = $this->db->select_sum('amount')->where(array('type' => 'Expense', 'paid_by' => $client_details->client_id))->get('tbl_transactions')->result();
                $customer_group = $this->db->where('customer_group_id', $client_details->customer_group_id)->get('tbl_customer_group')->row();

                $client_outstanding = $this->invoice_model->client_outstanding($client_details->client_id);

                $sub_array = array();
                if (!empty($deleted)) {
                    $sub_array[] = '<div class="checkbox c-checkbox" ><label class="needsclick"> <input value="' . $client_details->client_id . '" type="checkbox"><span class="fa fa-check"></span></label></div>';
                }
                $name = null;

                $client_name = (!empty($client_details->name) ? $client_details->name  : '-');

                // if (!empty($permission_ids)) {
                //     $client_name .= ' (' . $permission_ids . ')';
                // }

                // if (!empty($client_details->mobile)) {
                //     $client_name .= ' (' . $client_details->mobile . ')';
                // }

                // final print
                $name .= '<a class="text-info" href="' . base_url() . 'admin/client/details/' . $client_details->client_id . '">'
                    . $client_name .
                    '</a>';

                $op_status = !empty($client_details->operation_status)
                    ? $client_details->operation_status
                    : $this->db->select('operation_status')->where('client_id', $client_details->client_id)->get('tbl_client')->row('operation_status');

                if (!empty($op_status)) {
                    $op_status = trim($op_status);
                    $status_class = 'label-info';
                    if (strcasecmp($op_status, 'Hold') == 0) {
                        $status_class = 'label-danger';
                    } elseif (strcasecmp($op_status, 'Cancelled') == 0) {
                        $status_class = 'label-warning';
                    } elseif (strcasecmp($op_status, 'Completed') == 0) {
                        $status_class = 'label-success';
                    } elseif (strcasecmp($op_status, 'Unhold') == 0) {
                        $status_class = 'label-primary';
                    }
                    $name .= ' <span class="label ' . $status_class . '">' . html_escape($op_status) . '</span>';
                }

                // $name .= '<a class="text-info" href="' . base_url() . 'admin/client/details/' . $client_details->client_id . '">'
                //         . (!empty($client_details->name) 
                //             ? $client_details->name . ' (' . $client_details->mobile . ')' 
                //             : '-') 
                //         . '</a>';
                $sub_array[] = $client_details->client_sr_id;
                $sub_array[] = $name;

                $contacts = null;
                $contacts .= '<span class="label label-success" data-toggle="tooltip" data-palcement="top" title="' . lang('contacts') . '" >' . $this->client_model->count_rows('tbl_account_details', array('company' => $client_details->client_id)) . '</a>';
                //$sub_array[] = $contacts;

                $ktMeeting = $this->db
                    ->select('start_date')
                    ->where('client_id', $client_details->client_id)
                    ->where('task_name', 'KT meetings done')
                    ->order_by('id', 'DESC')
                    ->limit(1)
                    ->get('tbl_client_timeline')
                    ->row();

                $kt_meeting_date = '-';

                if (!empty($ktMeeting->start_date) && $ktMeeting->start_date != '0000-00-00') {
                    $kt_meeting_date = date('d M Y', strtotime($ktMeeting->start_date));
                }


                $timeline = $this->db
                    ->select('site_start_date, site_validation')
                    ->where('client_id', $client_details->client_id)
                    ->order_by('id', 'DESC')
                    ->limit(1)
                    ->get('timeline_manual_dates')
                    ->row();

                $site_start_date = '-';
                $site_validation = '-';

                if (!empty($timeline)) {

                    if (!empty($timeline->site_start_date)) {
                        $site_start_date = $timeline->site_start_date;
                    }

                    if (!empty($timeline->site_validation)) {
                        $site_validation = $timeline->site_validation;
                    }
                }



                // $dispatchRequest = $this->db
                //     ->select('request_date')
                //     ->where('client_id', $client_details->client_id)
                //     ->where('request_type', 'dispatch')
                //     ->order_by('id', 'DESC')
                //     ->limit(1)
                //     ->get('tbl_client_service_request')
                //     ->row();

                // $dispatch_request_date = '-';

                // if (!empty($dispatchRequest->request_date) && $dispatchRequest->request_date != '0000-00-00 00:00:00') {
                //     $dispatch_request_date = date('d M Y', strtotime($dispatchRequest->request_date));
                // }


                $set_final_date = !empty($client_details->set_final_date) ? $client_details->set_final_date : null;

                if (empty($set_final_date)) {
                    $push_to_productio_date = $this->db
                        ->select('set_final_date')
                        ->where('client_id', $client_details->client_id)
                        ->where('design_type', 'Modular Design')
                        ->where('is_final', 1)
                        ->limit(1)
                        ->get('tbl_client_two_d_design')
                        ->row();

                    if (!empty($push_to_productio_date->set_final_date)) {
                        $set_final_date = $push_to_productio_date->set_final_date;
                    }
                }

                $push_to_production_date = '-';

                if (
                    !empty($set_final_date) &&
                    $set_final_date != '00-00-0000' &&
                    $set_final_date != '0000-00-00'
                ) {
                    $push_to_production_date = date(
                        'd-m-Y',
                        strtotime($set_final_date)
                    );
                }



                $dispatchRequest = $this->db
                    ->select('dispatch_date')
                    ->where('client_id', $client_details->client_id)
                    ->limit(1)
                    ->get('timeline_manual_dates')
                    ->row();

                $dispatch_request_date = '-';

                if (
                    !empty($dispatchRequest->dispatch_date) &&
                    $dispatchRequest->dispatch_date != '00-00-0000' &&
                    $dispatchRequest->dispatch_date != '0000-00-00'
                ) {
                    $dispatch_request_date = date(
                        'd-m-Y',
                        strtotime($dispatchRequest->dispatch_date)
                    );
                }




                $sub_array[] = $push_to_production_date;
                //  $sub_array[] = $client_details->date_added;
                //'<br><b>KT Meeting :</b> ' . $kt_meeting_date .
                // '<br><b>Site Start :</b> ' . $site_start_date .
                // '<br><b>Site Validation :</b> ' . $site_validation .
                // '<br><b>hand_over_request_date :</b> ' . $client_details->hand_over_request_date .
                // '<br><b>Dispatch Request :</b> ' . $dispatch_request_date
                // ;

                $sub_array[] = $dispatch_request_date;

                // ===== BOM STATUS (BOM 1, BOM 2, BOM 3, BOM 4) =====
                $client_boms = $this->db
                    ->select('type, status, file_name')
                    ->where('client_id', $client_details->client_id)
                    ->get('tbl_client_bom')
                    ->result();

                $bom_status_map = [];
                if (!empty($client_boms)) {
                    foreach ($client_boms as $bom_row) {
                        $b_type = trim($bom_row->type);
                        $matched_key = null;
                        if (strpos($b_type, 'BOM 1') !== false) {
                            $matched_key = 'BOM 1';
                        } elseif (strpos($b_type, 'BOM 2') !== false) {
                            $matched_key = 'BOM 2';
                        } elseif (strpos($b_type, 'BOM 3') !== false) {
                            $matched_key = 'BOM 3';
                        } elseif (strpos($b_type, 'BOM 4') !== false) {
                            $matched_key = 'BOM 4';
                        }

                        if ($matched_key) {
                            if (!isset($bom_status_map[$matched_key])) {
                                $bom_status_map[$matched_key] = $bom_row;
                            } else {
                                $existing_status = strtolower(trim($bom_status_map[$matched_key]->status));
                                $new_status = strtolower(trim($bom_row->status));
                                if (in_array($new_status, ['approved', 'accepted']) && !in_array($existing_status, ['approved', 'accepted'])) {
                                    $bom_status_map[$matched_key] = $bom_row;
                                }
                            }
                        }
                    }
                }

                $bom_types = [
                    'BOM 1' => 'Kitchen',
                    'BOM 2' => 'Wordrobe',
                    'BOM 3' => 'On Site Handover',
                    'BOM 4' => 'Loose Furniture'
                ];

                $bom_badges = [];
                foreach ($bom_types as $b_key => $b_label) {
                    if (isset($bom_status_map[$b_key])) {
                        $b_item = $bom_status_map[$b_key];
                        $st = !empty($b_item->status) ? trim($b_item->status) : 'Uploaded';
                        $badge_class = 'label-info';
                        if (strcasecmp($st, 'Approved') == 0 || strcasecmp($st, 'Accepted') == 0) {
                            $badge_class = 'label-success';
                        } elseif (strcasecmp($st, 'Order Placed') == 0) {
                            $badge_class = 'label-primary';
                        } elseif (strcasecmp($st, 'Pending') == 0) {
                            $badge_class = 'label-warning';
                        } elseif (strcasecmp($st, 'Rejected') == 0 || strcasecmp($st, 'Reject') == 0) {
                            $badge_class = 'label-danger';
                        }
                        $bom_badges[] = '<span class="label ' . $badge_class . '" data-toggle="tooltip" data-placement="top" title="' . $b_key . ' (' . $b_label . '): ' . html_escape($st) . '">' . $b_key . ': ' . html_escape($st) . '</span>';
                    } else {
                        $bom_badges[] = '<span class="label label-danger" data-toggle="tooltip" data-placement="top" title="' . $b_key . ' (' . $b_label . '): Not Available">' . $b_key . ': NA</span>';
                    }
                }

                $bom_html = '<div style="white-space:nowrap; display:flex; gap:4px; align-items:center;">' . $bom_badges[0] . $bom_badges[1] . '</div><div style="white-space:nowrap; display:flex; gap:4px; align-items:center; margin-top:4px;">' . $bom_badges[2] . $bom_badges[3] . '</div>';

                $sub_array[] = $bom_html;


                $user_id = $this->session->userdata('user_id');
                $assign_team = $this->db->where('user_id', $user_id)->get('tbl_client_assign_team')->row();
                if ($assign_team->member_profile != 'Operation Team') {

                    if ($user_type == 1 || $designation_id  == 72 || $designation_id  == 45 || $designation_id  == 48  || $designation_id  == 49 || $designation_id  == 50 || $designation_id  == 54 || $designation_id  == 126 || $designation_id  == 152) {

                        // $sub_array[] = $freeze_boq_amount;

                    }
                    if ($user_type == 1 || $designation_id  == 72 || $designation_id  == 45 || $designation_id  == 48  || $designation_id  == 49 || $designation_id  == 50 || $designation_id  == 152) {



                        //   $sub_array[] = number_format($discount_modular,2);
                        //  $sub_array[] =   number_format($discount_civil,2);

                        $paidData = $this->db
                            ->select_sum('paid_amount')
                            ->where('client_id', $client_details->client_id)
                            ->get('tbl_client_payment_record')
                            ->row();

                        if (!empty($paidData) && $paidData->paid_amount > 0) {
                            $total_paid = $paidData->paid_amount;
                        } else {
                            $total_paid = $client_details->amount_received;
                        }



                        $total_paid = !empty($total_paid) ? $total_paid : 0;
                        $freeze_boq_amount = !empty($freeze_boq_amount) ? $freeze_boq_amount : 0;

                        $payment_percentage = ($freeze_boq_amount > 0)
                            ? min(100, round(($total_paid / $freeze_boq_amount) * 100, 2))
                            : 0;




                        $barClass = 'progress-bar-success';

                        /*
|--------------------------------------------------------------------------
| PAYMENT ALERT CHECK
|--------------------------------------------------------------------------
*/



                        $advanceStatus   = (!empty($client_details->amount_received) && $client_details->amount_received > 0) ? 'Done' : 'Pending';

                        $designerStatus  = $this->getTaskStatus_list($client_details->client_id, 'designer_site_visit_date', $this);
                        $siteStartStatus = $this->getTaskStatus_list($client_details->client_id, 'site_start_date', $this);
                        $validationStatus = $this->getTaskStatus_list($client_details->client_id, 'site_validation', $this);
                        $dispatchStatus  = $this->getTaskStatus_list($client_details->client_id, 'dispatch_date', $this);


                        $plan = trim($client_details->payment_plan);

                        $requiredPercent = 0;

                        if (in_array($plan, ['Plan 1', 'Plan 3'])) {

                            if ($advanceStatus == 'Done') {
                                $requiredPercent = 10;
                            }

                            if ($designerStatus == 'Done') {
                                $requiredPercent = 20;
                            }

                            if ($siteStartStatus == 'Done') {
                                $requiredPercent = 40;
                            }

                            if ($validationStatus == 'Done') {
                                $requiredPercent = 80;
                            }

                            if ($dispatchStatus == 'Done') {
                                $requiredPercent = 100;
                            }
                        } elseif ($plan == 'Plan 2') {

                            if ($advanceStatus == 'Done') {
                                $requiredPercent = 10;
                            }

                            if ($designerStatus == 'Done') {
                                $requiredPercent = 20;
                            }

                            // Plan 2 me Site Start milestone nahi hai

                            if ($validationStatus == 'Done') {
                                $requiredPercent = 60; // 10 + 10 + 40
                            }

                            if ($dispatchStatus == 'Done') {
                                $requiredPercent = 100; // 10 + 10 + 40 + 40
                            }
                        }


                        /* Payment Alert */
                        if ($payment_percentage > $requiredPercent) {
                            $barClass = 'progress-bar-danger';
                            $textClass = 'text-danger';
                        } else {
                            $barClass = 'progress-bar-success';
                            $textClass = 'text-success';
                        }


                        // $sub_array[] = '<b class="'.$textClass.'">₹' . number_format($total_paid, 0) . '</b>
                        // <br>
                        // <div class="progress" style="margin-bottom:0;height:8px;">
                        //     <div class="progress-bar '.$barClass.'"
                        //          role="progressbar"
                        //          style="width:' . $payment_percentage . '%">
                        //     </div>
                        // </div>
                        // <small>' . $payment_percentage . '% Paid</small>';

                    }
                }
                //   $sub_array[] = $client_details->sales_person_name;

                $assign_team_html = '';

                $allowed_roles = ['Designer', 'Project Manager', 'Supervisor'];

                $team_members = $this->db
                    ->select('member_profile, user_id')
                    ->where('client_id', $client_details->client_id)
                    ->where_in('member_profile', $allowed_roles)
                    ->get('tbl_client_assign_team')
                    ->result();

                $grouped_team = [];

                foreach ($team_members as $member) {

                    $user = $this->db
                        ->select('fullname')
                        ->where('user_id', $member->user_id)
                        ->get('tbl_account_details')
                        ->row();

                    if (!empty($user)) {

                        $grouped_team[$member->member_profile][] = $user->fullname;
                    }
                }

                if (!empty($grouped_team)) {

                    foreach ($grouped_team as $role => $names) {

                        $assign_team_html .=
                            '<strong>' . $role . '</strong>: '
                            . implode(', ', array_unique($names))
                            . '<br>';
                    }
                } else {

                    $assign_team_html = '-';
                }

                $sub_array[] = $assign_team_html;


                $status = $client_details->hand_over_request_status;
                $remark = $client_details->hand_over_remark;
                $hand_date = $client_details->hand_over_request_date;
                $approved_at = $client_details->approved_at;

                // status color set
                if ($status == 'Approved') {
                    $class = 'label label-success';
                } elseif ($status == 'Reject') {
                    $class = 'label label-danger';
                } else {
                    $class = 'label label-warning'; // Pending ya others
                }

                // status html
                $status_html = '<span class="' . $class . '">' . $status . '</span>';

                // remark only if exists
                if (!empty($remark)) {
                    $status_html .= '<br>Remark : ' . $remark;
                }

                // date fix
                if (!empty($hand_date) && $hand_date != '0000-00-00' && strtotime($hand_date)) {
                    $formatted_date = date('d M Y', strtotime($hand_date));
                } else {
                    $formatted_date = 'NA';
                }

                //$sub_array[] = $status_html.'<br> Date : '.$formatted_date;





                //  $sub_array[] = $client_details->hand_over_request_status. '<br>'.'Remark : '. $client_details->hand_over_remark;



                $action .= btn_view('admin/client/details/' . $client_details->client_id) . ' ';


                $status = trim($client_details->hand_over_request_status);

                $latest_escalation = $this->db
                    ->where('client_id', $client_details->client_id)
                    ->order_by('id', 'DESC')
                    ->limit(1)
                    ->get('tbl_client_escalation')
                    ->row();

                $btn_class = 'btn-success'; // default green

                if (!empty($latest_escalation)) {

                    if (in_array($latest_escalation->status, ['Open', 'Replied'])) {
                        $btn_class = 'btn-warning'; // orange
                    } elseif ($latest_escalation->status == 'Closed') {
                        $btn_class = 'btn-info'; // blue
                    }
                }

                $action .= '
<button
    type="button"
    class="btn btn-xs ' . $btn_class . ' escalation_btn"
    data-toggle="modal"
    data-target="#escalationModal"
    data-client-id="' . $client_details->client_id . '"
    title="Escalation">
    <i class="fa fa-exclamation-triangle"></i>
</button>';
                if (empty($status) ||  $status == 'Reject') {

                    $action .= '
                <button 
                    type="button"
                    class="btn btn-xs btn-primary bulk_assign_btn"
                    title="Hand Over Request"
                    data-toggle="modal"
                    data-target="#bulkAssignModal"
                    data-client-id="' . $client_details->client_id . '"
                    data-sales-manage-name="' . $client_details->sales_manage_name . '"
                    data-sales_manager_id="' . $client_details->sales_manager_id . '"
                    >
                    <span class="fa fa-paper-plane"></span>
                </button>';
                }

                // CASE 2: Status = Pending → show APPROVE button only
                elseif ($status == 'Pending') {

                    // if ($user_type == 1 || $designation_id == 45) {
                    if ($user_type == 1 || check_permission('handover_accept_reject')) {
                        $action .= '
    <button 
        type="button"
        class="btn btn-xs btn-success approve_request_btn"
        title="Approve Hand Over"
        data-toggle="modal"
        data-target="#approveHandOverModal"
        data-leads_id="' . $client_details->leads_id . '"
        data-praposal_id="' . $client_details->praposal_id . '"
        data-client-id="' . $client_details->client_id . '"
        data-sales-manage-name="' . $client_details->sales_manage_name . '"
        
        >
        <span class="fa fa-check"></span>
    </button>';
                    }
                }


                if ($user_type == 1 || $designation_id == 45) {

                    if ($client_details->go_ahead != 'Done') {

                        if (!empty($final_design)) {

                            $action .= '
<button 
    type="button"
    class="btn btn-xs btn-primary bulk_assign_btn"
    title="Go Ahead"
    data-toggle="modal"
    data-target="#go_ahead_Modal"
    data-client-id="' . $client_details->client_id . '"
    data-sales-manage-name="' . $client_details->sales_manage_name . '"
    >
   Go Ahead
</button>';
                        }
                    } else {
                        $action .= '<i class="fa fa-handshake-o" style="color: green; font-size:20px"></i>';
                    }
                }




                // ===== TRACKER =====

                $design_finalization  = $this->getTaskStatus_list($client_details->client_id, 'design_finalization', $this);
                $material_selection   = $this->getTaskStatus_list($client_details->client_id, 'material_selection', $this);
                $wall_electrical      = $this->getTaskStatus_list($client_details->client_id, 'wall_electrical_drawing', $this);
                $site_start           = $this->getTaskStatus_list($client_details->client_id, 'site_start_date', $this);
                $dispatch             = $this->getTaskStatus_list($client_details->client_id, 'dispatch_date', $this);

                $modularDrawing = $this->db
                    ->where('client_id', $client_details->client_id)
                    ->where('design_type', 'Modular Design')
                    ->where('is_final', 1)
                    ->where('status', 'Approved')
                    ->get('tbl_client_two_d_design')
                    ->row();

                $validation = $this->db
                    ->where('client_id', $client_details->client_id)
                    ->order_by('id', 'DESC')
                    ->limit(1)
                    ->get('tbl_client_validation_files')
                    ->row();

                $validation_status = (
                    !empty($validation) &&
                    !empty($validation->validation_checklist) &&
                    !empty($validation->manual_correction_file)
                ) ? 1 : 0;

                $handover_status = $this->db
                    ->where('client_id', $client_details->client_id)
                    ->where('go_ahead', 'Done')
                    ->count_all_results('tbl_client') > 0 ? 1 : 0;

                $tracker = [
                    'Civil Drawing'       => $this->db->where('client_id', $client_details->client_id)->count_all_results('tbl_client_two_d_design') > 0 ? 1 : 0,
                    'Design Finalization' => $design_finalization,
                    'Material Selection'  => $material_selection,
                    '3D'                  => $this->db->where('client_id', $client_details->client_id)->where('request_type', '3d Design')->count_all_results('tbl_client_service_request') > 0 ? 1 : 0,
                    'Validation'          => $validation_status,
                    'Wall Electrical'     => $wall_electrical,
                    'Production File'     => !empty($modularDrawing) ? 1 : 0,
                    'Site Start'          => $site_start,
                    'BOM'                 => $this->db->where('client_id', $client_details->client_id)->where('request_type', 'bom')->count_all_results('tbl_client_service_request') > 0 ? 1 : 0,
                    'Dispatch'            => $dispatch,
                    'Handover'            => $handover_status,
                ];

                $phases = [
                    1 => ['Civil Drawing', 'Design Finalization', 'Material Selection', '3D', 'Validation', 'Wall Electrical', 'Production File'],
                    2 => ['Site Start'],
                    3 => ['BOM', 'Dispatch'],
                    4 => ['Handover']
                ];

                $currentPhase = 1;

                foreach ($phases as $phaseNo => $items) {

                    $complete = true;

                    foreach ($items as $item) {

                        if (empty($tracker[$item])) {
                            $complete = false;
                            $currentPhase = $phaseNo;
                            break;
                        }
                    }

                    if (!$complete) {
                        break;
                    }

                    $currentPhase = 4;
                }

                $sub_array[] = '<span class="label label-info">Phase ' . $currentPhase . '</span>';

                $sub_array[] = $action;
                $data[] = $sub_array;
            }

            $output = array(
                "draw" => intval($_POST["draw"]),
                "recordsTotal" => $this->datatables->get_all_data($where),
                "recordsFiltered" => $this->datatables
                    ->count_filtered_custom($where, null, $custom_where),
                "data" => $data
            );

            echo json_encode($output);
            exit;
        } else {
            redirect('admin/dashboard');
        }
    }

    /*
    |--------------------------------------------------------------------------
    | CLIENT INVOICES AJAX ENDPOINTS (SEPARATE DB: tbl_client_invoices)
    |--------------------------------------------------------------------------
    */

    public function get_client_invoices_ajax()
    {
        $user_id = $this->session->userdata('user_id');
        $user_type = $this->session->userdata('user_type');
        $this->load->helper('permission_helper');
        $can_view = ($user_type == 1) || check_permission('client_invoice_view', $user_id);
        $can_upload = ($user_type == 1) || check_permission('client_invoice_upload', $user_id);

        if (!$can_view && !$can_upload) {
            echo json_encode(['success' => false, 'message' => 'Permission Denied! You do not have permission to view invoices.']);
            exit;
        }

        $client_id = (int)$this->input->post('client_id');
        if (empty($client_id)) {
            echo json_encode(['success' => false, 'message' => 'Invalid Client ID']);
            exit;
        }

        $client = $this->db->where('client_id', $client_id)->get('tbl_client')->row();
        if (empty($client)) {
            echo json_encode(['success' => false, 'message' => 'Client not found']);
            exit;
        }

        $invoices = $this->db->where('client_id', $client_id)->order_by('id', 'DESC')->get('tbl_client_invoices')->result();
        $invoice_list = [];
        $total_invoiced = 0;

        foreach ($invoices as $inv) {
            $amt = floatval($inv->amount);
            $total_invoiced += $amt;

            $uploader_name = '-';
            if (!empty($inv->user_id)) {
                $u_acc = $this->db->select('fullname')->where('user_id', $inv->user_id)->get('tbl_account_details')->row();
                if (!empty($u_acc) && !empty($u_acc->fullname)) {
                    $uploader_name = $u_acc->fullname;
                }
            }

            $invoice_list[] = [
                'id' => (int)$inv->id,
                'amount' => $amt,
                'amount_formatted' => number_format($amt, 2),
                'invoice_file' => $inv->invoice_file,
                'file_url' => base_url($inv->invoice_file),
                'original_name' => !empty($inv->original_name) ? $inv->original_name : basename($inv->invoice_file),
                'file_ext' => strtolower(pathinfo($inv->invoice_file, PATHINFO_EXTENSION)),
                'uploader' => $uploader_name,
                'created_at' => !empty($inv->created_at) ? date('d M Y, h:i A', strtotime($inv->created_at)) : '-'
            ];
        }

        echo json_encode([
            'success' => true,
            'permissions' => [
                'can_view' => $can_view,
                'can_upload' => $can_upload
            ],
            'client' => [
                'client_id' => $client_id,
                'name' => !empty($client->name) ? $client->name : '-',
                'client_sr_id' => !empty($client->client_sr_id) ? $client->client_sr_id : '-',
                'total_invoiced' => $total_invoiced,
                'total_invoiced_formatted' => number_format($total_invoiced, 2)
            ],
            'invoices' => $invoice_list
        ]);
        exit;
    }

    public function save_client_invoices_ajax()
    {
        $user_id = $this->session->userdata('user_id');
        $user_type = $this->session->userdata('user_type');
        $this->load->helper('permission_helper');
        $can_upload = ($user_type == 1) || check_permission('client_invoice_upload', $user_id);

        if (!$can_upload) {
            echo json_encode(['success' => false, 'message' => 'Permission Denied! You do not have permission to upload invoices.']);
            exit;
        }

        $client_id = (int)$this->input->post('client_id');
        if (empty($client_id)) {
            echo json_encode(['success' => false, 'message' => 'Client ID is missing']);
            exit;
        }

        $amounts = $this->input->post('amounts');
        if (empty($amounts) || !is_array($amounts)) {
            echo json_encode(['success' => false, 'message' => 'Please add at least one row with an amount and invoice file.']);
            exit;
        }

        $upload_dir = FCPATH . 'uploads/client_invoices/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $saved_count = 0;
        $files = $_FILES['invoice_files'] ?? null;

        foreach ($amounts as $index => $raw_amount) {
            $amt = floatval(str_replace(',', '', (string)$raw_amount));
            if ($amt <= 0) {
                continue;
            }

            if (!empty($files['name'][$index]) && $files['error'][$index] === UPLOAD_ERR_OK) {
                $orig_name = $files['name'][$index];
                $tmp_name = $files['tmp_name'][$index];
                $file_size = $files['size'][$index];

                $ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
                $allowed = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'doc', 'docx', 'xls', 'xlsx'];
                if (!in_array($ext, $allowed)) {
                    continue;
                }

                $clean_orig = preg_replace('/[^a-zA-Z0-9_\.-]/', '_', pathinfo($orig_name, PATHINFO_FILENAME));
                $new_filename = 'inv_' . $client_id . '_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
                $target_path = $upload_dir . $new_filename;

                if (move_uploaded_file($tmp_name, $target_path)) {
                    $insert_data = [
                        'client_id' => $client_id,
                        'amount' => $amt,
                        'invoice_file' => 'uploads/client_invoices/' . $new_filename,
                        'original_name' => $orig_name,
                        'file_size' => $file_size,
                        'user_id' => $user_id,
                        'created_at' => date('Y-m-d H:i:s'),
                        'updated_at' => date('Y-m-d H:i:s')
                    ];
                    $this->db->insert('tbl_client_invoices', $insert_data);
                    $saved_count++;
                }
            }
        }

        if ($saved_count > 0) {
            echo json_encode([
                'success' => true,
                'message' => $saved_count . ' invoice' . ($saved_count > 1 ? 's' : '') . ' uploaded successfully!'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'No valid rows found to upload. Please enter an amount and select an invoice file for each row.'
            ]);
        }
        exit;
    }

    public function delete_client_invoice_ajax()
    {
        $user_id = $this->session->userdata('user_id');
        $user_type = $this->session->userdata('user_type');
        $this->load->helper('permission_helper');
        $can_upload = ($user_type == 1) || check_permission('client_invoice_upload', $user_id);

        if (!$can_upload) {
            echo json_encode(['success' => false, 'message' => 'Permission Denied! You do not have permission to delete invoices.']);
            exit;
        }

        $invoice_id = (int)$this->input->post('invoice_id');
        if (empty($invoice_id)) {
            echo json_encode(['success' => false, 'message' => 'Invalid invoice ID']);
            exit;
        }

        $inv = $this->db->where('id', $invoice_id)->get('tbl_client_invoices')->row();
        if (empty($inv)) {
            echo json_encode(['success' => false, 'message' => 'Invoice not found']);
            exit;
        }

        if (!empty($inv->invoice_file)) {
            $file_path = FCPATH . $inv->invoice_file;
            if (file_exists($file_path)) {
                @unlink($file_path);
            }
        }

        $this->db->where('id', $invoice_id)->delete('tbl_client_invoices');

        echo json_encode([
            'success' => true,
            'message' => 'Invoice deleted successfully'
        ]);
        exit;
    }

    /**
     * Ensure BOM 3 Dispatch workflow tables exist before queries run.
     */
    private function _ensure_bom3_tables()
    {
        if (!$this->db->table_exists('tbl_bom3_dispatch')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `tbl_bom3_dispatch` (
                `id` int NOT NULL AUTO_INCREMENT,
                `client_id` int NOT NULL,
                `bom_id` int DEFAULT NULL,
                `file_name` varchar(255) NOT NULL,
                `pdf_file` text DEFAULT NULL,
                `file_url` text DEFAULT NULL,
                `no_of_box` varchar(100) NOT NULL,
                `box_photos` longtext DEFAULT NULL,
                `status` varchar(50) NOT NULL DEFAULT 'Pending',
                `uploaded_by` int DEFAULT NULL,
                `created_at` datetime DEFAULT NULL,
                `updated_at` datetime DEFAULT NULL,
                `factory_verified_by` int DEFAULT NULL,
                `factory_verified_at` datetime DEFAULT NULL,
                `factory_remark` text DEFAULT NULL,
                `factory_reject_media` longtext DEFAULT NULL,
                `field_photos` longtext DEFAULT NULL,
                `field_remark` text DEFAULT NULL,
                `field_dispatched_by` int DEFAULT NULL,
                `field_dispatched_at` datetime DEFAULT NULL,
                `received_by` int DEFAULT NULL,
                `received_at` datetime DEFAULT NULL,
                `received_remark` text DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_client_status` (`client_id`, `status`),
                KEY `idx_bom_id` (`bom_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        }
        if ($this->db->table_exists('tbl_bom3_dispatch')) {
            if (!$this->db->field_exists('bom_id', 'tbl_bom3_dispatch')) {
                $this->db->query("ALTER TABLE `tbl_bom3_dispatch` ADD COLUMN `bom_id` int DEFAULT NULL AFTER `client_id`, ADD KEY `idx_bom_id` (`bom_id`)");
            }
            if (!$this->db->field_exists('parent_query_id', 'tbl_bom3_dispatch')) {
                $this->db->query("ALTER TABLE `tbl_bom3_dispatch` ADD COLUMN `parent_query_id` int DEFAULT NULL AFTER `bom_id`, ADD KEY `idx_bom3_parent_query_id` (`parent_query_id`)");
            }
            if (!$this->db->field_exists('factory_reject_media', 'tbl_bom3_dispatch')) {
                $this->db->query("ALTER TABLE `tbl_bom3_dispatch` ADD COLUMN `factory_reject_media` longtext DEFAULT NULL AFTER `factory_remark`");
            }
        }

        if (!$this->db->table_exists('tbl_bom3_pendency_items')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `tbl_bom3_pendency_items` (
                `id` int NOT NULL AUTO_INCREMENT,
                `bom3_dispatch_id` int NOT NULL,
                `client_id` int NOT NULL,
                `item_name` varchar(255) NOT NULL,
                `qty` varchar(100) NOT NULL,
                `remark` text DEFAULT NULL,
                `media_files` longtext DEFAULT NULL,
                `status` varchar(30) NOT NULL DEFAULT 'Pending',
                `reported_by` int DEFAULT NULL,
                `reported_at` datetime DEFAULT NULL,
                `resolved_by` int DEFAULT NULL,
                `resolved_at` datetime DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_bom3_dispatch_id` (`bom3_dispatch_id`),
                KEY `idx_client_pendency` (`client_id`, `status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        }
        if ($this->db->table_exists('tbl_bom3_pendency_items') && !$this->db->field_exists('media_files', 'tbl_bom3_pendency_items')) {
            $this->db->query("ALTER TABLE `tbl_bom3_pendency_items` ADD COLUMN `media_files` longtext DEFAULT NULL AFTER `remark`");
        }

        if (!$this->db->table_exists('tbl_bom3_dispatch_item_query')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `tbl_bom3_dispatch_item_query` (
                `id` int NOT NULL AUTO_INCREMENT,
                `bom3_dispatch_id` int NOT NULL,
                `client_id` int NOT NULL,
                `query_type` varchar(120) DEFAULT NULL,
                `box_no` varchar(150) DEFAULT NULL,
                `received_size` varchar(150) DEFAULT NULL,
                `required_size` varchar(150) DEFAULT NULL,
                `reason_of_requirement` text DEFAULT NULL,
                `remarks` text NOT NULL,
                `file_name` varchar(255) NOT NULL,
                `uploaded_by` int DEFAULT NULL,
                `status` varchar(30) NOT NULL DEFAULT 'Pending',
                `resolve_remarks` text DEFAULT NULL,
                `resolve_media` longtext DEFAULT NULL,
                `resolved_by` int DEFAULT NULL,
                `resolved_at` datetime DEFAULT NULL,
                `created_date` datetime DEFAULT NULL,
                `updated_date` datetime DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_bom3_query_dispatch` (`bom3_dispatch_id`),
                KEY `idx_bom3_query_client` (`client_id`, `status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        }
        if ($this->db->table_exists('tbl_bom3_dispatch_item_query')) {
            if (!$this->db->field_exists('query_code', 'tbl_bom3_dispatch_item_query')) {
                $this->db->query("ALTER TABLE `tbl_bom3_dispatch_item_query` ADD COLUMN `query_code` varchar(30) DEFAULT NULL AFTER `id`");
            }
            if (!$this->db->field_exists('active_redispatch_id', 'tbl_bom3_dispatch_item_query')) {
                $this->db->query("ALTER TABLE `tbl_bom3_dispatch_item_query` ADD COLUMN `active_redispatch_id` int DEFAULT NULL AFTER `resolved_at`");
            }
            $this->db->query("UPDATE `tbl_bom3_dispatch_item_query` SET `query_code` = CONCAT('BOM3-QRY-', LPAD(`id`, 5, '0')) WHERE `query_code` IS NULL OR `query_code` = '' OR `query_code` LIKE 'BQRY-%'");
            if ($this->db->table_exists('tbl_bom3_dispatch')) {
                $this->db->query("UPDATE `tbl_bom3_dispatch` SET `file_name` = REPLACE(`file_name`, 'Re-Dispatch (BQRY-', 'Re-Dispatch (BOM3-QRY-') WHERE `file_name` LIKE 'Re-Dispatch (BQRY-%'");
            }
        }
        if (!$this->db->table_exists('tbl_bom3_dispatch_query_comments')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `tbl_bom3_dispatch_query_comments` (
                `id` int NOT NULL AUTO_INCREMENT,
                `query_id` int NOT NULL,
                `client_id` int NOT NULL,
                `comment_text` text NOT NULL,
                `action_type` varchar(40) NOT NULL DEFAULT 'Comment',
                `media` longtext DEFAULT NULL,
                `created_by` int NOT NULL DEFAULT 0,
                `created_at` datetime NOT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_bom3_query_id` (`query_id`),
                KEY `idx_bom3_comment_client` (`client_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        }
    }

    private function _format_bom3_query_code($query_id)
    {
        return 'BOM3-QRY-' . str_pad((string)((int)$query_id), 5, '0', STR_PAD_LEFT);
    }

    private function _log_bom3_query_comment($query_id, $client_id, $comment_text, $action_type = 'Comment', array $media = [], $user_id = 0)
    {
        $query_id  = (int)$query_id;
        $client_id = (int)$client_id;
        $comment   = trim((string)$comment_text);
        if ($query_id <= 0 || $comment === '') {
            return 0;
        }
        if (!$this->db->table_exists('tbl_bom3_dispatch_query_comments')) {
            $this->_ensure_bom3_tables();
        }
        $this->db->insert('tbl_bom3_dispatch_query_comments', [
            'query_id'     => $query_id,
            'client_id'    => $client_id,
            'comment_text' => $comment,
            'action_type'  => trim((string)$action_type) ?: 'Comment',
            'media'        => !empty($media) ? json_encode($media) : null,
            'created_by'   => $user_id > 0 ? $user_id : (int)$this->session->userdata('user_id'),
            'created_at'   => date('Y-m-d H:i:s'),
        ]);
        return (int)$this->db->insert_id();
    }

    /**
     * Check whether current user has admin role or any of the given BOM 3 permission keys.
     */
    private function _has_bom3_permission($perm_keys)
    {
        if ($this->session->userdata('user_type') == 1) {
            return true;
        }
        $keys = is_array($perm_keys) ? $perm_keys : [$perm_keys];
        foreach ($keys as $k) {
            if (check_permission($k)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Authorize BOM 3 Dispatch action by one or more permission keys; redirect on failure.
     */
    private function _require_bom3_permission($perm_keys, $client_id, $error_msg)
    {
        if ($this->_has_bom3_permission($perm_keys)) {
            return true;
        }
        set_message('error', $error_msg);
        redirect('admin/client/details/' . (int)$client_id . '/bom3_dispatch');
        return false;
    }

    /**
     * Upload single or multi-file $_FILES field into uploads/{$subdir}/ with extension validation.
     */
    private function _upload_dir_media_files($field_name, $subdir, $prefix, array $allowed_exts, &$invalid_files = [])
    {
        $uploaded = [];
        $invalid_files = [];

        if (empty($_FILES[$field_name]) || empty($_FILES[$field_name]['name'])) {
            return $uploaded;
        }

        $subdir = trim((string)$subdir, '/');
        $upload_dir = FCPATH . 'uploads/' . $subdir . '/';
        if (!is_dir($upload_dir)) {
            @mkdir($upload_dir, 0777, true);
        }

        $is_multi = is_array($_FILES[$field_name]['name']);
        $names    = $is_multi ? $_FILES[$field_name]['name']     : [$_FILES[$field_name]['name']];
        $tmps     = $is_multi ? $_FILES[$field_name]['tmp_name'] : [$_FILES[$field_name]['tmp_name']];
        $errors   = $is_multi ? $_FILES[$field_name]['error']    : [$_FILES[$field_name]['error']];
        $sizes    = $is_multi ? $_FILES[$field_name]['size']     : [$_FILES[$field_name]['size']];

        foreach ($names as $idx => $orig_name) {
            $orig_name = trim((string)$orig_name);
            if ($orig_name === '' || !isset($errors[$idx]) || $errors[$idx] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if ($errors[$idx] !== UPLOAD_ERR_OK) {
                $invalid_files[] = $orig_name . ' (upload error)';
                continue;
            }

            $ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed_exts, true)) {
                $invalid_files[] = $orig_name;
                continue;
            }

            $clean_base = preg_replace('/[^a-zA-Z0-9_\.-]/', '_', pathinfo($orig_name, PATHINFO_FILENAME));
            $saved_name = $prefix . '_' . time() . '_' . mt_rand(1000, 9999) . '_' . $clean_base . '.' . $ext;
            $dest_path  = $upload_dir . $saved_name;

            if (@move_uploaded_file($tmps[$idx], $dest_path)) {
                $uploaded[] = [
                    'fileName'  => $orig_name,
                    'savedName' => $saved_name,
                    'path'      => 'uploads/' . $subdir . '/' . $saved_name,
                    'ext'       => '.' . $ext,
                    'size'      => round(((float)$sizes[$idx]) / 1024, 2),
                    'is_image'  => in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true),
                    'is_video'  => in_array($ext, ['mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'], true),
                ];
            }
        }

        return $uploaded;
    }

    /**
     * Upload single or multi-file $_FILES field for BOM 3 Dispatch with extension validation.
     */
    private function _upload_bom3_files($field_name, array $allowed_exts, &$invalid_files = [])
    {
        return $this->_upload_dir_media_files($field_name, 'bom3_dispatch', 'bom3', $allowed_exts, $invalid_files);
    }

    /**
     * Save initial BOM 3 Dispatch file upload record (Permission: dispatch_bom3).
     */
    public function save_bom3_dispatch()
    {
        $client_id = (int)$this->input->post('client_id', true);
        if ($client_id <= 0) {
            redirect(!empty($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'admin/client/manage_client');
            return;
        }
        if (!$this->_require_bom3_permission('dispatch_bom3', $client_id, 'Permission denied for Dispatch BOM 3 upload.')) {
            return;
        }
        $this->_ensure_bom3_tables();

        $parent_query_id  = (int)$this->input->post('parent_query_id', true);
        $parent_query_row = null;
        $parent_qcode     = '';
        $bom_id           = (int)$this->input->post('bom_id', true);
        $file_name        = trim((string)$this->input->post('file_name', true));
        $no_of_box        = trim((string)$this->input->post('no_of_box', true));

        if ($parent_query_id > 0) {
            $parent_query_row = $this->db
                ->where('id', $parent_query_id)
                ->where('client_id', $client_id)
                ->get('tbl_bom3_dispatch_item_query')
                ->row();
            if (empty($parent_query_row)) {
                set_message('error', 'Referenced BOM 3 query record was not found for this client.');
                redirect('admin/client/details/' . $client_id . '/bom3_dispatch');
                return;
            }
            if (!empty($parent_query_row->status) && $parent_query_row->status === 'Resolved') {
                set_message('error', 'This BOM 3 query is already Resolved. Cannot create Re-Dispatch.');
                redirect('admin/client/details/' . $client_id . '/bom3_dispatch');
                return;
            }
            if (!in_array($parent_query_row->status, ['Re-Dispatch Required', 'Re-Dispatch Received'], true)) {
                set_message('error', 'Please initiate Re-Dispatch from Step 7 (Resolve BOM 3 Item Query) first.');
                redirect('admin/client/details/' . $client_id . '/bom3_dispatch');
                return;
            }
            $dup_rd = $this->db
                ->where('parent_query_id', $parent_query_id)
                ->where('client_id', $client_id)
                ->where_not_in('status', ['Rejected', 'Reject', 'Received'])
                ->get('tbl_bom3_dispatch')
                ->row();
            if (!empty($dup_rd)) {
                set_message('error', 'An active Re-Dispatch for this BOM 3 query is already in progress.');
                redirect('admin/client/details/' . $client_id . '/bom3_dispatch');
                return;
            }
            if ($bom_id <= 0 && !empty($parent_query_row->bom3_dispatch_id)) {
                $orig_bom3 = $this->db->select('bom_id')->where('id', (int)$parent_query_row->bom3_dispatch_id)->get('tbl_bom3_dispatch')->row();
                if (!empty($orig_bom3->bom_id)) {
                    $bom_id = (int)$orig_bom3->bom_id;
                }
            }
            $parent_qcode = !empty($parent_query_row->query_code) ? $parent_query_row->query_code : $this->_format_bom3_query_code($parent_query_id);
        } else {
            $payment_summary = get_client_dispatch_payment_summary($client_id);
            if (empty($payment_summary['is_full_payment_received'])) {
                set_message('error', 'Upload Locked: Payment is pending. Full payment is required before uploading BOM 3 Dispatch file.');
                redirect('admin/client/details/' . $client_id . '/bom3_dispatch');
                return;
            }
        }

        $bom_row = null;
        if ($bom_id > 0) {
            $bom_row = $this->db
                ->where('id', $bom_id)
                ->where('client_id', $client_id)
                ->where('type', 'BOM 3')
                ->where('(status IS NULL OR status NOT IN (\'Reject\', \'Rejected\'))', null, false)
                ->get('tbl_client_bom')
                ->row();
        }
        if ($parent_query_id <= 0) {
            if ($bom_id <= 0) {
                set_message('error', 'Please select a BOM 3 File from Bill Of Material (BOM).');
                redirect('admin/client/details/' . $client_id . '/bom3_dispatch');
                return;
            }
            if (!$bom_row) {
                set_message('error', 'Selected BOM 3 File is invalid or does not belong to this client.');
                redirect('admin/client/details/' . $client_id . '/bom3_dispatch');
                return;
            }
        }

        if ($no_of_box === '') {
            set_message('error', 'Please enter No of Packets.');
            redirect('admin/client/details/' . $client_id . '/bom3_dispatch');
            return;
        }

        $invalid_pdfs = [];
        $pdfs = $this->_upload_bom3_files('bom3_pdf_file', ['pdf', 'jpg', 'jpeg', 'png'], $invalid_pdfs);
        if (!empty($invalid_pdfs)) {
            set_message('error', 'Only PDF, JPG, JPEG, or PNG files are allowed for BOM 3 Dispatch upload.');
            redirect('admin/client/details/' . $client_id . '/bom3_dispatch');
            return;
        }

        if (empty($pdfs)) {
            set_message('error', 'Please upload a PDF, JPG, JPEG, or PNG file.');
            redirect('admin/client/details/' . $client_id . '/bom3_dispatch');
            return;
        }

        $invalid_photos = [];
        $box_photos = $this->_upload_bom3_files('box_photos', $this->_get_dispatch_media_extensions(false), $invalid_photos);
        if (!empty($invalid_photos)) {
            set_message('error', 'Invalid BOM 3 Dispatch photo/video file type: ' . implode(', ', $invalid_photos));
            redirect('admin/client/details/' . $client_id . '/bom3_dispatch');
            return;
        }

        if ($parent_query_id > 0) {
            $file_name = 'Re-Dispatch (' . $parent_qcode . ')';
        } elseif ($file_name === '') {
            if (!empty($pdfs[0]['fileName'])) {
                $file_name = pathinfo($pdfs[0]['fileName'], PATHINFO_FILENAME);
            } elseif (!empty($bom_row->file_name)) {
                $file_name = $bom_row->file_name;
            } else {
                $file_name = 'BOM 3 Dispatch File';
            }
        }

        $now = date('Y-m-d H:i:s');
        $uid = (int)$this->session->userdata('user_id');
        $this->db->insert('tbl_bom3_dispatch', [
            'client_id'       => $client_id,
            'bom_id'          => $bom_id > 0 ? $bom_id : null,
            'parent_query_id' => $parent_query_id > 0 ? $parent_query_id : null,
            'file_name'       => $file_name,
            'pdf_file'        => !empty($pdfs[0]['path']) ? $pdfs[0]['path'] : null,
            'file_url'        => null,
            'no_of_box'       => $no_of_box,
            'box_photos'      => !empty($box_photos) ? json_encode($box_photos) : null,
            'status'          => 'Pending',
            'uploaded_by'     => $uid,
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);
        $new_bom3_id = (int)$this->db->insert_id();

        $c_row = $this->db->select('client_sr_id, name')->where('client_id', $client_id)->get('tbl_client')->row();
        $c_label = trim((string)($c_row->name ?? 'Client')) . (!empty($c_row->client_sr_id) ? ' (' . $c_row->client_sr_id . ')' : '');

        if ($parent_query_id > 0 && $new_bom3_id > 0) {
            $this->db->where('id', $parent_query_id)->update('tbl_bom3_dispatch_item_query', [
                'status'               => 'Re-Dispatch Required',
                'active_redispatch_id' => $new_bom3_id,
                'updated_date'         => $now,
            ]);
            $cmt_media = !empty($box_photos) ? $box_photos : [];
            $this->_log_bom3_query_comment(
                $parent_query_id,
                $client_id,
                'Re-Dispatch (' . $parent_qcode . ') uploaded in Step 1 (' . $no_of_box . ' packets) and queued for Factory Verification.',
                'Re-Dispatch Created',
                $cmt_media,
                $uid
            );
            $this->_send_dispatch_module_notifications(
                $client_id,
                'BOM 3 Re-Dispatch Uploaded',
                '[' . $parent_qcode . '] BOM 3 Re-Dispatch uploaded for ' . $c_label . ' (' . $file_name . ').',
                'bom3',
                ['dispatch_bom3_accept_verify'],
                !empty($parent_query_row->uploaded_by) ? [(int)$parent_query_row->uploaded_by] : [],
                $uid
            );
            set_message('success', 'BOM 3 Re-Dispatch for ' . $parent_qcode . ' uploaded successfully.');
        } else {
            $this->_send_dispatch_module_notifications(
                $client_id,
                'BOM 3 Dispatch Uploaded',
                'BOM 3 Dispatch file "' . $file_name . '" (' . $no_of_box . ' packets) uploaded for ' . $c_label . '.',
                'bom3',
                ['dispatch_bom3_accept_verify'],
                [],
                $uid
            );
            set_message('success', 'BOM 3 Dispatch file uploaded successfully.');
        }
        redirect('admin/client/details/' . $client_id . '/bom3_dispatch');
    }

    /**
     * Validate JSON metadata array of pre-uploaded media files within uploads/{$subdir}/.
     */
    private function _validate_dir_media_json($raw_json, $subdir)
    {
        $decoded = json_decode((string)$raw_json, true);
        if (!is_array($decoded) || empty($decoded)) {
            return [];
        }
        $subdir_clean = preg_quote(trim((string)$subdir, '/'), '#');
        $clean = [];
        foreach ($decoded as $item) {
            if (!is_array($item) || empty($item['path']) || strpos($item['path'], '..') !== false) {
                continue;
            }
            $path = ltrim((string)$item['path'], '/');
            if (!preg_match('#^uploads/' . $subdir_clean . '/[a-zA-Z0-9_\.\-]+$#', $path) || !is_file(FCPATH . $path)) {
                continue;
            }
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            $clean[] = [
                'fileName'  => !empty($item['fileName']) ? basename((string)$item['fileName']) : basename($path),
                'savedName' => basename($path),
                'path'      => $path,
                'ext'       => '.' . $ext,
                'size'      => isset($item['size']) ? (float)$item['size'] : round(@filesize(FCPATH . $path) / 1024, 2),
                'is_image'  => in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true),
                'is_video'  => in_array($ext, ['mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'], true),
            ];
        }
        return $clean;
    }

    /**
     * Validate JSON metadata array of pre-uploaded BOM 3 media files within uploads/bom3_dispatch/.
     */
    private function _validate_bom3_uploaded_media_json($raw_json)
    {
        return $this->_validate_dir_media_json($raw_json, 'bom3_dispatch');
    }

    /**
     * Async AJAX endpoint to upload Factory Rejection proof (image/video) with real-time progress.
     */
    public function bom3_upload_reject_media()
    {
        header('Content-Type: application/json');
        if (!$this->_has_bom3_permission('dispatch_bom3_accept_verify')) {
            $this->output->set_status_header(403);
            echo json_encode(['status' => 'error', 'message' => 'Permission denied for BOM 3 Reject media upload.']);
            return;
        }

        $client_id   = (int)$this->input->post('client_id', true);
        $dispatch_id = (int)$this->input->post('dispatch_id', true);
        if ($client_id <= 0 || $dispatch_id <= 0) {
            $this->output->set_status_header(400);
            echo json_encode(['status' => 'error', 'message' => 'Invalid client or dispatch record.']);
            return;
        }

        $this->_ensure_bom3_tables();
        $row = $this->db->where('id', $dispatch_id)->where('client_id', $client_id)->get('tbl_bom3_dispatch')->row();
        if (empty($row) || $row->status !== 'Pending') {
            $this->output->set_status_header(400);
            echo json_encode(['status' => 'error', 'message' => 'Only Pending files can be rejected. Please upload a new dispatch file.']);
            return;
        }

        $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'];
        $invalid_files = [];
        $uploaded = $this->_upload_bom3_files('reject_media', $allowed_exts, $invalid_files);
        if (!empty($invalid_files)) {
            $this->output->set_status_header(400);
            echo json_encode(['status' => 'error', 'message' => 'Invalid file type or upload error: ' . implode(', ', $invalid_files)]);
            return;
        }
        if (empty($uploaded)) {
            $this->output->set_status_header(400);
            echo json_encode(['status' => 'error', 'message' => 'Please select at least one image or video file to upload.']);
            return;
        }

        echo json_encode([
            'status'  => 'success',
            'files'   => $uploaded,
            'message' => count($uploaded) . ' file(s) uploaded successfully.',
        ]);
    }

    /**
     * Factory Dispatcher verification: Accept -> Factory Dispatched, or Reject with remark & media proof.
     */
    public function bom3_factory_verify()
    {
        $client_id   = (int)$this->input->post('client_id', true);
        $dispatch_id = (int)$this->input->post('dispatch_id', true);
        if ($client_id <= 0 || $dispatch_id <= 0) {
            redirect('admin/client/manage_client');
            return;
        }
        if (!$this->_require_bom3_permission('dispatch_bom3_accept_verify', $client_id, 'Permission denied for BOM 3 Accept / Verify.')) {
            return;
        }
        $this->_ensure_bom3_tables();

        $row = $this->db->where('id', $dispatch_id)->where('client_id', $client_id)->get('tbl_bom3_dispatch')->row();
        if (empty($row) || $row->status !== 'Pending') {
            set_message('error', 'Rejected files cannot be accepted or re-verified. Please upload a new dispatch file.');
            redirect('admin/client/details/' . $client_id . '/bom3_dispatch');
            return;
        }

        $action_type = $this->input->post('action_type', true);
        $remark      = trim((string)$this->input->post('factory_remark', true));
        $reject_media_clean = [];

        if ($action_type === 'accept') {
            $new_status = 'Factory Dispatched';
        } elseif ($action_type === 'reject') {
            if ($remark === '') {
                set_message('error', 'Please enter rejection remark.');
                redirect('admin/client/details/' . $client_id . '/bom3_dispatch');
                return;
            }
            $reject_media_clean = $this->_validate_bom3_uploaded_media_json($this->input->post('factory_reject_media', false));
            if (empty($reject_media_clean) && !empty($_FILES['reject_media']['name'])) {
                $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'];
                $invalid_files = [];
                $reject_media_clean = $this->_upload_bom3_files('reject_media', $allowed_exts, $invalid_files);
                if (!empty($invalid_files)) {
                    set_message('error', 'Invalid rejection media file: ' . implode(', ', $invalid_files));
                    redirect('admin/client/details/' . $client_id . '/bom3_dispatch');
                    return;
                }
            }
            if (empty($reject_media_clean)) {
                set_message('error', 'Please upload at least one image or video file and wait for upload to complete before rejecting.');
                redirect('admin/client/details/' . $client_id . '/bom3_dispatch');
                return;
            }
            $new_status = 'Rejected';
        } else {
            set_message('error', 'Invalid action.');
            redirect('admin/client/details/' . $client_id . '/bom3_dispatch');
            return;
        }

        $now = date('Y-m-d H:i:s');
        $uid = (int)$this->session->userdata('user_id');
        $this->db->where('id', $dispatch_id)->update('tbl_bom3_dispatch', [
            'status'               => $new_status,
            'factory_verified_by'  => $uid,
            'factory_verified_at'  => $now,
            'factory_remark'       => $remark !== '' ? $remark : null,
            'factory_reject_media' => ($action_type === 'reject') ? json_encode($reject_media_clean) : null,
            'updated_at'           => $now,
        ]);

        $extra_notify = !empty($row->uploaded_by) ? [(int)$row->uploaded_by] : [];
        if (!empty($row->parent_query_id)) {
            $pq_id  = (int)$row->parent_query_id;
            $pq_row = $this->db->where('id', $pq_id)->get('tbl_bom3_dispatch_item_query')->row();
            if (!empty($pq_row->uploaded_by)) {
                $extra_notify[] = (int)$pq_row->uploaded_by;
            }
            if ($action_type === 'reject') {
                $this->_log_bom3_query_comment(
                    $pq_id,
                    $client_id,
                    'Re-Dispatch rejected at Step 2 (Factory Verify): ' . $remark . '. Please upload a new Re-Dispatch in Step 1.',
                    'Rejected',
                    $reject_media_clean,
                    $uid
                );
                if (!empty($pq_row) && $pq_row->status !== 'Resolved') {
                    $this->db->where('id', $pq_id)->update('tbl_bom3_dispatch_item_query', [
                        'status'               => 'Re-Dispatch Required',
                        'active_redispatch_id' => null,
                        'updated_date'         => $now,
                    ]);
                }
            } else {
                $this->_log_bom3_query_comment(
                    $pq_id,
                    $client_id,
                    'Re-Dispatch accepted at Step 2 (Factory Dispatched)' . ($remark !== '' ? ': ' . $remark : '.') . ' Ready for Field Dispatch check.',
                    'Factory Dispatched',
                    [],
                    $uid
                );
            }
        }

        $c_row = $this->db->select('client_sr_id, name')->where('client_id', $client_id)->get('tbl_client')->row();
        $c_label = trim((string)($c_row->name ?? 'Client')) . (!empty($c_row->client_sr_id) ? ' (' . $c_row->client_sr_id . ')' : '');
        if ($action_type === 'accept') {
            $this->_send_dispatch_module_notifications(
                $client_id,
                'BOM 3 Factory Dispatched',
                'BOM 3 Dispatch "' . ($row->file_name ?? 'File') . '" marked Factory Dispatched for ' . $c_label . '.',
                'bom3',
                ['dispatch_bom3_field_dispatch'],
                $extra_notify,
                $uid
            );
        } else {
            $this->_send_dispatch_module_notifications(
                $client_id,
                'BOM 3 Dispatch Rejected',
                'BOM 3 Dispatch "' . ($row->file_name ?? 'File') . '" rejected by Factory for ' . $c_label . ': ' . $remark,
                'bom3',
                ['dispatch_bom3'],
                $extra_notify,
                $uid
            );
        }

        set_message('success', 'BOM 3 Dispatch status updated to ' . $new_status . '.');
        redirect('admin/client/details/' . $client_id . '/bom3_dispatch');
    }

    /**
     * Field Dispatch verification check: requires photo + remarks -> Field Dispatched.
     */
    public function bom3_field_dispatch()
    {
        $client_id   = (int)$this->input->post('client_id', true);
        $dispatch_id = (int)$this->input->post('dispatch_id', true);
        if ($client_id <= 0 || $dispatch_id <= 0) {
            redirect('admin/client/manage_client');
            return;
        }
        if (!$this->_require_bom3_permission('dispatch_bom3_field_dispatch', $client_id, 'Permission denied for BOM 3 Field Dispatch.')) {
            return;
        }
        $this->_ensure_bom3_tables();

        $row = $this->db->where('id', $dispatch_id)->where('client_id', $client_id)->get('tbl_bom3_dispatch')->row();
        if (empty($row) || $row->status !== 'Factory Dispatched') {
            set_message('error', 'Record must be Factory Dispatched before Field Dispatch check.');
            redirect('admin/client/details/' . $client_id . '/bom3_dispatch');
            return;
        }

        $field_remark = trim((string)$this->input->post('field_remark', true));
        $invalid_photos = [];
        $field_photos = $this->_upload_bom3_files('field_photos', $this->_get_dispatch_media_extensions(false), $invalid_photos);

        if (!empty($invalid_photos)) {
            set_message('error', 'Invalid field photo/video file type: ' . implode(', ', $invalid_photos));
            redirect('admin/client/details/' . $client_id . '/bom3_dispatch');
            return;
        }
        if (empty($field_photos)) {
            set_message('error', 'Please upload at least one Field Dispatch photo or video.');
            redirect('admin/client/details/' . $client_id . '/bom3_dispatch');
            return;
        }
        if ($field_remark === '') {
            set_message('error', 'Please enter Field Dispatch remarks.');
            redirect('admin/client/details/' . $client_id . '/bom3_dispatch');
            return;
        }

        $now = date('Y-m-d H:i:s');
        $uid = (int)$this->session->userdata('user_id');
        $this->db->where('id', $dispatch_id)->update('tbl_bom3_dispatch', [
            'field_photos'        => json_encode($field_photos),
            'field_remark'        => $field_remark,
            'field_dispatched_by' => $uid,
            'field_dispatched_at' => $now,
            'status'              => 'Field Dispatched',
            'updated_at'          => $now,
        ]);

        $extra_notify = !empty($row->uploaded_by) ? [(int)$row->uploaded_by] : [];
        if (!empty($row->parent_query_id)) {
            $pq_id  = (int)$row->parent_query_id;
            $pq_row = $this->db->where('id', $pq_id)->get('tbl_bom3_dispatch_item_query')->row();
            if (!empty($pq_row->uploaded_by)) {
                $extra_notify[] = (int)$pq_row->uploaded_by;
            }
            $this->_log_bom3_query_comment(
                $pq_id,
                $client_id,
                'Re-Dispatch passed Step 3 (Field Dispatch Check): ' . $field_remark,
                'Field Dispatched',
                $field_photos,
                $uid
            );
        }

        $c_row = $this->db->select('client_sr_id, name')->where('client_id', $client_id)->get('tbl_client')->row();
        $c_label = trim((string)($c_row->name ?? 'Client')) . (!empty($c_row->client_sr_id) ? ' (' . $c_row->client_sr_id . ')' : '');
        $this->_send_dispatch_module_notifications(
            $client_id,
            'BOM 3 Field Dispatched',
            'BOM 3 Dispatch "' . ($row->file_name ?? 'File') . '" marked Field Dispatched for ' . $c_label . ': ' . $field_remark,
            'bom3',
            ['bom3_report_pendency'],
            $extra_notify,
            $uid
        );

        set_message('success', 'BOM 3 Field Dispatch check completed (Status: Field Dispatched).');
        redirect('admin/client/details/' . $client_id . '/bom3_dispatch');
    }

    /**
     * Mark a Field Dispatched BOM 3 batch as Received cleanly.
     */
    public function bom3_mark_received()
    {
        $client_id   = (int)$this->input->post('client_id', true);
        $dispatch_id = (int)$this->input->post('dispatch_id', true);
        if ($client_id <= 0 || $dispatch_id <= 0) {
            redirect('admin/client/manage_client');
            return;
        }
        if (!$this->_require_bom3_permission('bom3_report_pendency', $client_id, 'Permission denied for BOM 3 Site Receiving / Short Material Request.')) {
            return;
        }
        $this->_ensure_bom3_tables();

        $row = $this->db->where('id', $dispatch_id)->where('client_id', $client_id)->get('tbl_bom3_dispatch')->row();
        if (empty($row) || $row->status !== 'Field Dispatched') {
            set_message('error', 'Record must be Field Dispatched before marking Received.');
            redirect('admin/client/details/' . $client_id . '/bom3_dispatch');
            return;
        }

        $remark = trim((string)$this->input->post('received_remark', true));
        $now = date('Y-m-d H:i:s');
        $uid = (int)$this->session->userdata('user_id');
        $this->db->where('id', $dispatch_id)->update('tbl_bom3_dispatch', [
            'status'          => 'Received',
            'received_by'     => $uid,
            'received_at'     => $now,
            'received_remark' => $remark !== '' ? $remark : null,
            'updated_at'      => $now,
        ]);

        $c_row = $this->db->select('client_sr_id, name')->where('client_id', $client_id)->get('tbl_client')->row();
        $c_label = trim((string)($c_row->name ?? 'Client')) . (!empty($c_row->client_sr_id) ? ' (' . $c_row->client_sr_id . ')' : '');
        $extra_notify = !empty($row->uploaded_by) ? [(int)$row->uploaded_by] : [];
        $next_perms = ['bom3_dispatch_query_add'];
        $push_title = 'BOM 3 Material Received';
        $push_msg   = 'BOM 3 Dispatch "' . ($row->file_name ?? 'File') . '" marked Received at site for ' . $c_label . '.';

        if (!empty($row->parent_query_id)) {
            $pq_id  = (int)$row->parent_query_id;
            $pq_row = $this->db->where('id', $pq_id)->get('tbl_bom3_dispatch_item_query')->row();
            $qcode  = !empty($pq_row->query_code) ? $pq_row->query_code : $this->_format_bom3_query_code($pq_id);
            if (!empty($pq_row) && $pq_row->status !== 'Resolved') {
                $this->db->where('id', $pq_id)->update('tbl_bom3_dispatch_item_query', [
                    'status'               => 'Re-Dispatch Received',
                    'active_redispatch_id' => $dispatch_id,
                    'updated_date'         => $now,
                ]);
            }
            if (!empty($pq_row->uploaded_by)) {
                $extra_notify[] = (int)$pq_row->uploaded_by;
            }
            $this->_log_bom3_query_comment(
                $pq_id,
                $client_id,
                'Re-Dispatch marked Received at site' . ($remark !== '' ? ' (' . $remark . ')' : '') . '. Ready for Final Resolve with comments.',
                'Re-Dispatch Received',
                [],
                $uid
            );
            $next_perms = ['bom3_dispatch_query_resolve'];
            $push_title = 'BOM 3 Re-Dispatch Received';
            $push_msg   = '[' . $qcode . '] BOM 3 Re-Dispatch received at site for ' . $c_label . '. Please review and mark Final Resolved with comments.';
        }

        $this->_send_dispatch_module_notifications(
            $client_id,
            $push_title,
            $push_msg,
            'bom3',
            $next_perms,
            $extra_notify,
            $uid
        );

        set_message('success', 'BOM 3 Dispatch marked as Received.');
        redirect('admin/client/details/' . $client_id . '/bom3_dispatch');
    }

    /**
     * Async AJAX endpoint to upload Short Material Request proof (photos/videos) with real-time progress.
     */
    public function bom3_upload_pendency_media()
    {
        header('Content-Type: application/json');
        if (!$this->_has_bom3_permission('bom3_report_pendency')) {
            $this->output->set_status_header(403);
            echo json_encode(['status' => 'error', 'message' => 'Permission denied for Short Material Request media upload.']);
            return;
        }

        $client_id   = (int)$this->input->post('client_id', true);
        $dispatch_id = (int)$this->input->post('dispatch_id', true);
        if ($client_id <= 0 || $dispatch_id <= 0) {
            $this->output->set_status_header(400);
            echo json_encode(['status' => 'error', 'message' => 'Invalid client or dispatch record.']);
            return;
        }

        $this->_ensure_bom3_tables();
        $row = $this->db->where('id', $dispatch_id)->where('client_id', $client_id)->get('tbl_bom3_dispatch')->row();
        if (empty($row) || !in_array($row->status, ['Field Dispatched', 'Received', 'Short Material Request', 'Pendency Reported'], true)) {
            $this->output->set_status_header(400);
            echo json_encode(['status' => 'error', 'message' => 'Short Material Request is available after Field Dispatch.']);
            return;
        }

        $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'];
        $invalid_files = [];
        $uploaded = $this->_upload_bom3_files('pendency_media', $allowed_exts, $invalid_files);
        if (!empty($invalid_files)) {
            $this->output->set_status_header(400);
            echo json_encode(['status' => 'error', 'message' => 'Invalid file type or upload error: ' . implode(', ', $invalid_files)]);
            return;
        }
        if (empty($uploaded)) {
            $this->output->set_status_header(400);
            echo json_encode(['status' => 'error', 'message' => 'Please select at least one photo or video file to upload.']);
            return;
        }

        echo json_encode([
            'status'  => 'success',
            'files'   => $uploaded,
            'message' => count($uploaded) . ' file(s) uploaded successfully.',
        ]);
    }

    /**
     * Report multiple missing items (Item Name + Qty) against a BOM 3 Dispatch file.
     */
    public function bom3_report_pendency()
    {
        $client_id   = (int)$this->input->post('client_id', true);
        $dispatch_id = (int)$this->input->post('dispatch_id', true);
        if ($client_id <= 0 || $dispatch_id <= 0) {
            redirect('admin/client/manage_client');
            return;
        }
        if (!$this->_require_bom3_permission('bom3_report_pendency', $client_id, 'Permission denied for Short Material Request.')) {
            return;
        }
        $this->_ensure_bom3_tables();

        $row = $this->db->where('id', $dispatch_id)->where('client_id', $client_id)->get('tbl_bom3_dispatch')->row();
        if (empty($row) || !in_array($row->status, ['Field Dispatched', 'Received', 'Short Material Request', 'Pendency Reported'], true)) {
            set_message('error', 'Short Material Request is available after Field Dispatch.');
            redirect('admin/client/details/' . $client_id . '/bom3_dispatch');
            return;
        }

        $item_names      = $this->input->post('item_name', true);
        $qtys            = $this->input->post('qty', true);
        $pendency_remark = trim((string)$this->input->post('pendency_remark', true));

        $pendency_media_clean = $this->_validate_bom3_uploaded_media_json($this->input->post('pendency_media', false));
        if (empty($pendency_media_clean) && !empty($_FILES['pendency_media']['name'])) {
            $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'];
            $invalid_files = [];
            $pendency_media_clean = $this->_upload_bom3_files('pendency_media', $allowed_exts, $invalid_files);
            if (!empty($invalid_files)) {
                set_message('error', 'Invalid Short Material media file: ' . implode(', ', $invalid_files));
                redirect('admin/client/details/' . $client_id . '/bom3_dispatch');
                return;
            }
        }
        $media_json = !empty($pendency_media_clean) ? json_encode($pendency_media_clean) : null;

        $rows_to_insert = [];
        $now = date('Y-m-d H:i:s');
        $uid = (int)$this->session->userdata('user_id');

        if (is_array($item_names)) {
            foreach ($item_names as $idx => $raw_item) {
                $item = trim((string)$raw_item);
                $qty  = isset($qtys[$idx]) ? trim((string)$qtys[$idx]) : '';
                if ($item === '' && $qty === '') {
                    continue;
                }
                if ($item === '' || $qty === '') {
                    set_message('error', 'Each row must include both Short Material Item and Qty.');
                    redirect('admin/client/details/' . $client_id . '/bom3_dispatch');
                    return;
                }
                $rows_to_insert[] = [
                    'bom3_dispatch_id' => $dispatch_id,
                    'client_id'        => $client_id,
                    'item_name'        => $item,
                    'qty'              => $qty,
                    'remark'           => $pendency_remark !== '' ? $pendency_remark : null,
                    'media_files'      => $media_json,
                    'status'           => 'Pending',
                    'reported_by'      => $uid,
                    'reported_at'      => $now,
                ];
            }
        }

        if (empty($rows_to_insert)) {
            set_message('error', 'Please add at least one Short Material Item and Qty to submit Short Material Request.');
            redirect('admin/client/details/' . $client_id . '/bom3_dispatch');
            return;
        }

        $this->db->insert_batch('tbl_bom3_pendency_items', $rows_to_insert);
        $this->db->where('id', $dispatch_id)->update('tbl_bom3_dispatch', [
            'status'          => 'Short Material Request',
            'received_by'     => $uid,
            'received_at'     => $now,
            'received_remark' => $pendency_remark !== '' ? $pendency_remark : $row->received_remark,
            'updated_at'      => $now,
        ]);

        $extra_notify = !empty($row->uploaded_by) ? [(int)$row->uploaded_by] : [];
        if (!empty($row->parent_query_id)) {
            $pq_id  = (int)$row->parent_query_id;
            $pq_row = $this->db->where('id', $pq_id)->get('tbl_bom3_dispatch_item_query')->row();
            if (!empty($pq_row->uploaded_by)) {
                $extra_notify[] = (int)$pq_row->uploaded_by;
            }
            $this->_log_bom3_query_comment(
                $pq_id,
                $client_id,
                'Short Material Request submitted on Re-Dispatch (' . count($rows_to_insert) . ' item(s)).' . ($pendency_remark !== '' ? ' Note: ' . $pendency_remark : ''),
                'Comment',
                $pendency_media_clean,
                $uid
            );
        }

        $c_row = $this->db->select('client_sr_id, name')->where('client_id', $client_id)->get('tbl_client')->row();
        $c_label = trim((string)($c_row->name ?? 'Client')) . (!empty($c_row->client_sr_id) ? ' (' . $c_row->client_sr_id . ')' : '');
        $items_preview = implode(', ', array_slice(array_column($rows_to_insert, 'item_name'), 0, 3));
        $this->_send_dispatch_module_notifications(
            $client_id,
            'BOM 3 Short Material Request',
            count($rows_to_insert) . ' Short Material item(s) [' . $items_preview . '] requested for ' . $c_label . ' (' . ($row->file_name ?? 'BOM 3 File') . ').',
            'bom3',
            ['dispatch_bom3', 'bom3_display_pendency_list'],
            $extra_notify,
            $uid
        );

        set_message('success', count($rows_to_insert) . ' short material item(s) requested successfully.');
        redirect('admin/client/details/' . $client_id . '/bom3_dispatch');
    }

    /**
     * Resolve a reported BOM 3 pendency item and restore parent status if all items resolved.
     */
    public function bom3_resolve_pendency($pendency_id, $client_id)
    {
        $pendency_id = (int)$pendency_id;
        $client_id   = (int)$client_id;
        if ($pendency_id <= 0 || $client_id <= 0) {
            redirect('admin/client/manage_client');
            return;
        }
        if (!$this->_require_bom3_permission(['bom3_report_pendency', 'dispatch_bom3'], $client_id, 'Permission denied to resolve short material item.')) {
            return;
        }
        $this->_ensure_bom3_tables();

        $item = $this->db->where('id', $pendency_id)->where('client_id', $client_id)->get('tbl_bom3_pendency_items')->row();
        if (empty($item)) {
            set_message('error', 'Short material item not found.');
            redirect('admin/client/details/' . $client_id . '/bom3_dispatch');
            return;
        }

        $now = date('Y-m-d H:i:s');
        $uid = (int)$this->session->userdata('user_id');
        $this->db->where('id', $pendency_id)->update('tbl_bom3_pendency_items', [
            'status'      => 'Resolved',
            'resolved_by' => $uid,
            'resolved_at' => $now,
        ]);

        $open_count = (int)$this->db
            ->where('bom3_dispatch_id', $item->bom3_dispatch_id)
            ->where('status', 'Pending')
            ->count_all_results('tbl_bom3_pendency_items');
        $parent_dispatch = $this->db->where('id', (int)$item->bom3_dispatch_id)->get('tbl_bom3_dispatch')->row();
        if ($open_count === 0) {
            $this->db->where('id', $item->bom3_dispatch_id)
                ->where_in('status', ['Short Material Request', 'Pendency Reported'])
                ->update('tbl_bom3_dispatch', [
                    'status'     => 'Received',
                    'updated_at' => $now,
                ]);
            if (!empty($parent_dispatch->parent_query_id)) {
                $pq_id  = (int)$parent_dispatch->parent_query_id;
                $pq_row = $this->db->where('id', $pq_id)->get('tbl_bom3_dispatch_item_query')->row();
                if (!empty($pq_row) && $pq_row->status !== 'Resolved') {
                    $this->db->where('id', $pq_id)->update('tbl_bom3_dispatch_item_query', [
                        'status'               => 'Re-Dispatch Received',
                        'active_redispatch_id' => (int)$parent_dispatch->id,
                        'updated_date'         => $now,
                    ]);
                }
                $this->_log_bom3_query_comment(
                    $pq_id,
                    $client_id,
                    'All Short Material items resolved on Re-Dispatch (marked Received). Ready for Final Resolve with comments.',
                    'Re-Dispatch Received',
                    [],
                    $uid
                );
            }
        }

        $extra_notify = !empty($item->reported_by) ? [(int)$item->reported_by] : [];
        if (!empty($parent_dispatch->uploaded_by)) {
            $extra_notify[] = (int)$parent_dispatch->uploaded_by;
        }
        $c_row = $this->db->select('client_sr_id, name')->where('client_id', $client_id)->get('tbl_client')->row();
        $c_label = trim((string)($c_row->name ?? 'Client')) . (!empty($c_row->client_sr_id) ? ' (' . $c_row->client_sr_id . ')' : '');
        $this->_send_dispatch_module_notifications(
            $client_id,
            'BOM 3 Short Material Resolved',
            'Short Material item "' . ($item->item_name ?? 'Item') . '" marked Resolved for ' . $c_label . ' (' . ($parent_dispatch->file_name ?? 'BOM 3 File') . ').',
            'bom3',
            ['bom3_report_pendency'],
            $extra_notify,
            $uid
        );

        set_message('success', 'Short material item marked as Resolved.');
        redirect('admin/client/details/' . $client_id . '/bom3_dispatch');
    }

    /**
     * Async AJAX endpoint to upload image/video/PDF for BOM 3 Dispatch Item Query.
     */
    public function upload_bom3_query_media()
    {
        header('Content-Type: application/json');
        if (!$this->_has_bom3_permission('bom3_dispatch_query_add')) {
            $this->output->set_status_header(403);
            echo json_encode([
                'status'  => 'error',
                'message' => 'Permission denied. You do not have permission to Add / Raise BOM 3 Item Query.',
            ]);
            return;
        }

        $error_msg = '';
        $uploaded = $this->_upload_dispatch_query_file('file', $error_msg);
        if (empty($uploaded)) {
            $this->output->set_status_header(400);
            echo json_encode([
                'status'  => 'error',
                'message' => $error_msg !== '' ? $error_msg : 'Upload failed.',
            ]);
            return;
        }

        echo json_encode(array_merge([
            'status'  => 'success',
            'message' => 'File uploaded & processed successfully.',
        ], $uploaded));
    }

    /**
     * Validate and normalize a single BOM 3 Dispatch Item Query entry.
     */
    private function _prepare_bom3_query_entry(array $entry, $allow_direct_file = false, &$error_msg = '')
    {
        $query_type         = trim((string)($entry['query_type'] ?? ''));
        $remarks            = trim((string)($entry['remarks'] ?? ''));
        $box_no             = trim((string)($entry['box_no'] ?? ''));
        $box_no_or_area     = trim((string)($entry['box_no_or_area'] ?? ''));
        $received_size      = trim((string)($entry['received_size'] ?? ''));
        $required_size      = trim((string)($entry['required_size'] ?? ''));
        $reason_req         = trim((string)($entry['reason_of_requirement'] ?? ''));
        $uploaded_file_name = trim((string)($entry['uploaded_file_name'] ?? ''));

        $allowed_types = [
            'Size Issue — Cut list Error',
            'Validation Error / Additional Requirement',
            'Material missing / damaged',
            'Scratch Issue',
        ];
        if (!in_array($query_type, $allowed_types, true)) {
            $error_msg = 'Please select a valid Query Type.';
            return null;
        }
        if ($remarks === '') {
            $error_msg = 'Please enter Remarks.';
            return null;
        }

        $save_box_no        = null;
        $save_received_size = null;
        $save_required_size = null;
        $save_reason        = null;

        if ($query_type === 'Size Issue — Cut list Error') {
            if ($box_no === '' || $received_size === '' || $required_size === '') {
                $error_msg = 'Please fill Box No, Received Size, and Required Size.';
                return null;
            }
            $save_box_no        = $box_no;
            $save_received_size = $received_size;
            $save_required_size = $required_size;
        } elseif ($query_type === 'Validation Error / Additional Requirement') {
            if ($box_no_or_area === '' || $reason_req === '' || $required_size === '') {
                $error_msg = 'Please fill Box No or Area, Reason of Requirement, and Required Size.';
                return null;
            }
            $save_box_no        = $box_no_or_area;
            $save_reason        = $reason_req;
            $save_required_size = $required_size;
        }

        $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'];
        $file_name = null;

        if ($uploaded_file_name !== '') {
            $safe_name = basename($uploaded_file_name);
            $ext = strtolower(pathinfo($safe_name, PATHINFO_EXTENSION));
            if (preg_match('/^[a-zA-Z0-9_\.\-]+$/', $safe_name) && in_array($ext, $allowed_exts, true) && is_file(FCPATH . 'uploads/' . $safe_name)) {
                $file_name = $safe_name;
            }
        }

        if ($allow_direct_file && empty($file_name) && !empty($_FILES['file']['name'])) {
            $upload_err = '';
            $uploaded = $this->_upload_dispatch_query_file('file', $upload_err);
            if (!empty($uploaded['file_name'])) {
                $file_name = $uploaded['file_name'];
            } else {
                $error_msg = $upload_err !== '' ? $upload_err : 'File upload failed.';
                return null;
            }
        }

        if (empty($file_name)) {
            $error_msg = 'Upload File is mandatory. Please upload an image, video, or PDF and wait for upload to complete.';
            return null;
        }

        return [
            'query_type'            => $query_type,
            'box_no'                => $save_box_no,
            'received_size'         => $save_received_size,
            'required_size'         => $save_required_size,
            'reason_of_requirement' => $save_reason,
            'remarks'               => $remarks,
            'file_name'             => $file_name,
        ];
    }

    /**
     * Raise one or multiple structured BOM 3 Dispatch Item Queries with mandatory Photo/Video/PDF proof.
     */
    public function add_bom3_query()
    {
        $dispatch_id = (int)$this->input->post('bom3_dispatch_id', true);
        if ($dispatch_id <= 0) {
            $dispatch_id = (int)$this->input->post('dispatch_id', true);
        }
        $client_id = (int)$this->input->post('client_id', true);

        $referer = !empty($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : base_url('admin/client/details/' . $client_id . '/bom3_dispatch');

        if (!$this->_require_bom3_permission('bom3_dispatch_query_add', $client_id, 'Permission denied. You do not have permission to Add / Raise BOM 3 Item Query.')) {
            return;
        }

        $this->_ensure_bom3_tables();

        $dispatch_row = $this->db->where('id', $dispatch_id)->where('client_id', $client_id)->get('tbl_bom3_dispatch')->row();
        if (empty($dispatch_row) || !in_array($dispatch_row->status, ['Field Dispatched', 'Received', 'Short Material Request', 'Pendency Reported'], true)) {
            set_message('error', 'Item Query can only be raised after Field Dispatch.');
            redirect($referer);
            return;
        }

        $raw_queries_json = trim((string)$this->input->post('queries_json', false));
        $prepared_rows = [];

        if ($raw_queries_json !== '') {
            $decoded_list = json_decode($raw_queries_json, true);
            if (!is_array($decoded_list) || empty($decoded_list)) {
                set_message('error', 'Please add and save at least one valid query before submitting.');
                redirect($referer);
                return;
            }
            foreach ($decoded_list as $idx => $entry) {
                if (!is_array($entry)) {
                    set_message('error', 'Invalid query payload at item #' . ($idx + 1) . '.');
                    redirect($referer);
                    return;
                }
                $err = '';
                $clean = $this->_prepare_bom3_query_entry($entry, false, $err);
                if (empty($clean)) {
                    set_message('error', 'Query #' . ($idx + 1) . ': ' . $err);
                    redirect($referer);
                    return;
                }
                $prepared_rows[] = $clean;
            }
        } else {
            $single_entry = [
                'query_type'            => $this->input->post('query_type', true),
                'remarks'               => $this->input->post('remarks', true),
                'box_no'                => $this->input->post('box_no', true),
                'box_no_or_area'        => $this->input->post('box_no_or_area', true),
                'received_size'         => $this->input->post('received_size', true),
                'required_size'         => $this->input->post('required_size', true),
                'reason_of_requirement' => $this->input->post('reason_of_requirement', true),
                'uploaded_file_name'    => $this->input->post('uploaded_file_name', true),
            ];
            $err = '';
            $clean = $this->_prepare_bom3_query_entry($single_entry, true, $err);
            if (empty($clean)) {
                set_message('error', $err);
                redirect($referer);
                return;
            }
            $prepared_rows[] = $clean;
        }

        $now = date('Y-m-d H:i:s');
        $uid = (int)$this->session->userdata('user_id');

        $created_codes = [];
        $this->db->trans_start();
        foreach ($prepared_rows as $row_data) {
            $this->db->insert('tbl_bom3_dispatch_item_query', array_merge($row_data, [
                'bom3_dispatch_id' => $dispatch_id,
                'client_id'        => $client_id,
                'uploaded_by'      => $uid,
                'status'           => 'Pending',
                'created_date'     => $now,
                'updated_date'     => $now,
            ]));
            $qid = (int)$this->db->insert_id();
            if ($qid > 0) {
                $qcode = $this->_format_bom3_query_code($qid);
                $this->db->where('id', $qid)->update('tbl_bom3_dispatch_item_query', ['query_code' => $qcode]);
                $created_codes[] = $qcode;
            }
        }
        $this->db->trans_complete();

        if ($this->db->trans_status() === FALSE) {
            set_message('error', 'Something went wrong while saving queries.');
            redirect($referer);
            return;
        }

        $inserted_count = count($prepared_rows);
        $client_row = $this->db->select('client_sr_id, name')->where('client_id', $client_id)->get('tbl_client')->row();
        $clientName = trim((string)($client_row->name ?? 'Client')) . (!empty($client_row->client_sr_id) ? ' (' . $client_row->client_sr_id . ')' : '');
        $types_summary = implode(', ', array_unique(array_column($prepared_rows, 'query_type')));
        $codes_summary = implode(', ', $created_codes);
        $message = ($inserted_count > 1)
            ? ($inserted_count . ' BOM 3 Queries [' . $codes_summary . '] (' . $types_summary . ') for ' . $clientName . ' (' . ($dispatch_row->file_name ?? 'BOM 3 File') . ') have been raised')
            : ('[' . $codes_summary . '] ' . $types_summary . ' BOM 3 Query for ' . $clientName . ' (' . ($dispatch_row->file_name ?? 'BOM 3 File') . ') has been raised');

        $this->_send_dispatch_module_notifications(
            $client_id,
            'BOM 3 Item Query Raised',
            $message,
            'bom3',
            ['bom3_dispatch_query_resolve'],
            !empty($dispatch_row->uploaded_by) ? [(int)$dispatch_row->uploaded_by] : [],
            $uid
        );

        set_message('success', $inserted_count > 1 ? ($inserted_count . ' BOM 3 Queries added successfully.') : 'BOM 3 Query added successfully.');
        redirect($referer);
    }

    /**
     * Async AJAX endpoint to upload resolution proof (image/video/PDF) for BOM 3 Item Query.
     */
    public function upload_bom3_query_resolve_media()
    {
        header('Content-Type: application/json');
        if (!$this->_has_bom3_permission(['bom3_dispatch_query_add', 'bom3_dispatch_query_resolve'])) {
            $this->output->set_status_header(403);
            echo json_encode([
                'status'  => 'error',
                'message' => 'Permission denied to upload BOM 3 Query / Resolution media.',
            ]);
            return;
        }

        $client_id = (int)$this->input->post('client_id', true);
        $query_id  = (int)$this->input->post('query_id', true);
        if ($client_id <= 0 || $query_id <= 0) {
            $this->output->set_status_header(400);
            echo json_encode(['status' => 'error', 'message' => 'Invalid client or query ID.']);
            return;
        }

        $this->_ensure_bom3_tables();
        $row = $this->db->where('id', $query_id)->where('client_id', $client_id)->get('tbl_bom3_dispatch_item_query')->row();
        if (empty($row)) {
            $this->output->set_status_header(404);
            echo json_encode(['status' => 'error', 'message' => 'BOM 3 item query not found.']);
            return;
        }
        if (!empty($row->status) && $row->status === 'Resolved') {
            $this->output->set_status_header(400);
            echo json_encode(['status' => 'error', 'message' => 'This query is already Resolved and is locked.']);
            return;
        }

        $allowed_exts  = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'];
        $invalid_files = [];
        $uploaded = $this->_upload_dir_media_files('step_media', 'bom3_dispatch', 'bom3_qresolve', $allowed_exts, $invalid_files);
        if (!empty($invalid_files)) {
            $this->output->set_status_header(400);
            echo json_encode(['status' => 'error', 'message' => 'Invalid file type or upload error: ' . implode(', ', $invalid_files)]);
            return;
        }
        if (empty($uploaded)) {
            $this->output->set_status_header(400);
            echo json_encode(['status' => 'error', 'message' => 'Please select at least one image, video, or PDF file to upload.']);
            return;
        }

        echo json_encode([
            'status'  => 'success',
            'files'   => $uploaded,
            'message' => count($uploaded) . ' resolution file(s) uploaded successfully.',
        ]);
    }

    /**
     * Resolve a raised BOM 3 Item Query with remarks and optional proof media.
     */
    public function add_bom3_query_comment()
    {
        $is_ajax      = $this->input->is_ajax_request();
        $query_id     = (int)$this->input->post('query_id', true);
        $client_id    = (int)$this->input->post('client_id', true);
        $comment_text = trim((string)$this->input->post('comment_text', true));
        $redirect_url = !empty($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : ($client_id > 0 ? base_url('admin/client/details/' . $client_id . '/bom3_dispatch') : base_url('admin/client/manage_client'));

        $fail = function ($msg, $code = 400) use ($is_ajax, $redirect_url) {
            if ($is_ajax) {
                header('Content-Type: application/json');
                $this->output->set_status_header($code);
                echo json_encode(['status' => 'error', 'message' => $msg]);
                return;
            }
            set_message('error', $msg);
            redirect($redirect_url);
        };

        if (!$this->_has_bom3_permission(['bom3_dispatch_query_add', 'bom3_dispatch_query_resolve'])) {
            $fail('Permission denied to comment on BOM 3 item queries.', 403);
            return;
        }
        if ($query_id <= 0 || $client_id <= 0) {
            $fail('Invalid BOM 3 query or client ID.');
            return;
        }
        if ($comment_text === '') {
            $fail('Please enter a comment.');
            return;
        }

        $this->_ensure_bom3_tables();
        $query_row = $this->db->where('id', $query_id)->where('client_id', $client_id)->get('tbl_bom3_dispatch_item_query')->row();
        if (empty($query_row)) {
            $fail('BOM 3 item query record not found.', 404);
            return;
        }
        if (!empty($query_row->status) && $query_row->status === 'Resolved') {
            $fail('This BOM 3 query is already Final Resolved and locked.');
            return;
        }

        $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'];
        $media_clean  = $this->_validate_bom3_uploaded_media_json($this->input->post('comment_media', false));
        if (empty($media_clean) && !empty($_FILES['comment_media_files']['name'])) {
            $invalid_files = [];
            $media_clean = $this->_upload_dir_media_files('comment_media_files', 'bom3_dispatch', 'bom3_qcmt', $allowed_exts, $invalid_files);
            if (!empty($invalid_files)) {
                $fail('Invalid comment attachment: ' . implode(', ', $invalid_files));
                return;
            }
        }

        $user_id    = (int)$this->session->userdata('user_id');
        $comment_id = $this->_log_bom3_query_comment($query_id, $client_id, $comment_text, 'Comment', $media_clean, $user_id);
        $this->db->where('id', $query_id)->update('tbl_bom3_dispatch_item_query', ['updated_date' => date('Y-m-d H:i:s')]);

        $qcode = !empty($query_row->query_code) ? $query_row->query_code : $this->_format_bom3_query_code($query_id);
        $c_row = $this->db->select('client_sr_id, name')->where('client_id', $client_id)->get('tbl_client')->row();
        $c_label = trim((string)($c_row->name ?? 'Client')) . (!empty($c_row->client_sr_id) ? ' (' . $c_row->client_sr_id . ')' : '');
        $this->_send_dispatch_module_notifications(
            $client_id,
            'Comment on BOM 3 Query [' . $qcode . ']',
            'New comment on ' . $qcode . ' for ' . $c_label . ': ' . $comment_text,
            'bom3',
            ['bom3_dispatch_query_resolve', 'bom3_dispatch_query_add'],
            !empty($query_row->uploaded_by) ? [(int)$query_row->uploaded_by] : [],
            $user_id
        );

        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'success', 'comment_id' => $comment_id, 'message' => 'Comment added successfully.']);
            return;
        }
        set_message('success', 'Comment added to ' . $qcode . ' successfully.');
        redirect($redirect_url);
    }

    /**
     * Resolve a raised BOM 3 Item Query: Final Resolve (with mandatory comment) OR Initiate Re-Dispatch.
     */
    public function resolve_bom3_query()
    {
        $query_id          = (int)$this->input->post('query_id', true);
        $client_id         = (int)$this->input->post('client_id', true);
        $resolve_remarks   = trim((string)$this->input->post('resolve_remarks', true));
        $resolution_action = trim((string)($this->input->post('resolution_action', true) ?? 'resolve'));
        if (!in_array($resolution_action, ['resolve', 'redispatch'], true)) {
            $resolution_action = 'resolve';
        }

        $fallback_url = $client_id > 0
            ? base_url('admin/client/details/' . $client_id . '/bom3_dispatch')
            : (!empty($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : base_url('admin/client/manage_client'));
        $redirect_url = !empty($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : $fallback_url;

        if (!$this->_has_bom3_permission('bom3_dispatch_query_resolve')) {
            set_message('error', 'Permission denied. You do not have Resolve BOM 3 Item Query permission.');
            redirect($redirect_url);
            return;
        }

        if ($query_id <= 0 || $client_id <= 0) {
            set_message('error', 'Invalid BOM 3 Query or Client ID.');
            redirect($redirect_url);
            return;
        }

        if ($resolve_remarks === '') {
            set_message('error', 'Please enter Resolution Comment / Remarks.');
            redirect($redirect_url);
            return;
        }

        $this->_ensure_bom3_tables();
        $query_row = $this->db->where('id', $query_id)->where('client_id', $client_id)->get('tbl_bom3_dispatch_item_query')->row();
        if (empty($query_row)) {
            set_message('error', 'BOM 3 item query record not found.');
            redirect($redirect_url);
            return;
        }
        if (!empty($query_row->status) && $query_row->status === 'Resolved') {
            set_message('error', 'This query is already Resolved and is locked.');
            redirect($redirect_url);
            return;
        }

        $qcode = !empty($query_row->query_code) ? $query_row->query_code : $this->_format_bom3_query_code($query_id);

        $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'];
        $media_clean  = $this->_validate_bom3_uploaded_media_json($this->input->post('resolve_media', false));
        if (empty($media_clean) && !empty($_FILES['resolve_media_files']['name'])) {
            $invalid_files = [];
            $media_clean = $this->_upload_dir_media_files('resolve_media_files', 'bom3_dispatch', 'bom3_qresolve', $allowed_exts, $invalid_files);
            if (!empty($invalid_files)) {
                set_message('error', 'Invalid resolution media file: ' . implode(', ', $invalid_files));
                redirect($redirect_url);
                return;
            }
        }

        $now     = date('Y-m-d H:i:s');
        $user_id = (int)$this->session->userdata('user_id');
        $client_row   = $this->db->select('client_sr_id, name')->where('client_id', $client_id)->get('tbl_client')->row();
        $dispatch_row = $this->db->select('file_name')->where('id', $query_row->bom3_dispatch_id)->get('tbl_bom3_dispatch')->row();
        $client_name  = trim((string)($client_row->name ?? 'Client')) . (!empty($client_row->client_sr_id) ? ' (' . $client_row->client_sr_id . ')' : '');
        $item_name    = $dispatch_row->file_name ?? 'BOM 3 File';
        $q_label      = !empty($query_row->query_type) ? '[' . $query_row->query_type . '] ' : '';

        if ($resolution_action === 'redispatch') {
            $in_progress = $this->db
                ->where('parent_query_id', $query_id)
                ->where('client_id', $client_id)
                ->where_not_in('status', ['Rejected', 'Reject', 'Received'])
                ->get('tbl_bom3_dispatch')
                ->row();
            if (!empty($in_progress)) {
                set_message('error', 'A Re-Dispatch for ' . $qcode . ' is already in progress.');
                redirect($redirect_url);
                return;
            }

            $saved = $this->db->where('id', $query_id)->update('tbl_bom3_dispatch_item_query', [
                'status'               => 'Re-Dispatch Required',
                'active_redispatch_id' => null,
                'updated_date'         => $now,
            ]);
            if (!$saved) {
                set_message('error', 'Failed to initiate Re-Dispatch for ' . $qcode . '.');
                redirect($redirect_url);
                return;
            }

            $this->_log_bom3_query_comment($query_id, $client_id, $resolve_remarks, 'Re-Dispatch Required', $media_clean, $user_id);
            $this->_send_dispatch_module_notifications(
                $client_id,
                'BOM 3 Re-Dispatch Required [' . $qcode . ']',
                '[' . $qcode . '] ' . $q_label . 'Re-Dispatch Required for ' . $client_name . ' (' . $item_name . '): ' . $resolve_remarks,
                'bom3',
                ['dispatch_bom3'],
                !empty($query_row->uploaded_by) ? [(int)$query_row->uploaded_by] : [],
                $user_id
            );
            set_message('success', 'Re-Dispatch initiated for ' . $qcode . '. Upload replacement dispatch file in Step 1 against ' . $qcode . '.');
            redirect($redirect_url);
            return;
        }

        $saved = $this->db->where('id', $query_id)->update('tbl_bom3_dispatch_item_query', [
            'status'          => 'Resolved',
            'resolve_remarks' => $resolve_remarks,
            'resolve_media'   => !empty($media_clean) ? json_encode($media_clean) : null,
            'resolved_by'     => $user_id,
            'resolved_at'     => $now,
            'updated_date'    => $now,
        ]);

        if (!$saved) {
            set_message('error', 'Failed to resolve BOM 3 item query. Please try again.');
            redirect($redirect_url);
            return;
        }

        $this->_log_bom3_query_comment($query_id, $client_id, $resolve_remarks, 'Resolved', $media_clean, $user_id);
        $this->_send_dispatch_module_notifications(
            $client_id,
            'BOM 3 Query Resolved [' . $qcode . ']',
            '[' . $qcode . '] ' . $q_label . 'BOM 3 Query resolved for ' . $client_name . ' (' . $item_name . '): ' . $resolve_remarks,
            'bom3',
            ['bom3_dispatch_query_add'],
            !empty($query_row->uploaded_by) ? [(int)$query_row->uploaded_by] : [],
            $user_id
        );

        set_message('success', 'BOM 3 item query ' . $qcode . ' marked as Resolved.');
        redirect($redirect_url);
    }

    /**
     * Delete a Pending or Rejected BOM 3 Dispatch upload (or Admin override).
     */
    public function delete_bom3_dispatch($dispatch_id, $client_id)
    {
        $dispatch_id = (int)$dispatch_id;
        $client_id   = (int)$client_id;
        if ($dispatch_id <= 0 || $client_id <= 0) {
            redirect('admin/client/manage_client');
            return;
        }
        if (!$this->_require_bom3_permission('dispatch_bom3', $client_id, 'Permission denied to delete BOM 3 Dispatch file.')) {
            return;
        }
        $this->_ensure_bom3_tables();

        $row = $this->db->where('id', $dispatch_id)->where('client_id', $client_id)->get('tbl_bom3_dispatch')->row();
        if (empty($row)) {
            set_message('error', 'Record not found.');
            redirect('admin/client/details/' . $client_id . '/bom3_dispatch');
            return;
        }
        if ($this->session->userdata('user_type') != 1 && !in_array($row->status, ['Pending', 'Rejected'], true)) {
            set_message('error', 'Verified or dispatched records cannot be deleted.');
            redirect('admin/client/details/' . $client_id . '/bom3_dispatch');
            return;
        }

        if (!empty($row->pdf_file) && file_exists(FCPATH . $row->pdf_file)) {
            @unlink(FCPATH . $row->pdf_file);
        }
        foreach ([$row->box_photos, $row->field_photos] as $json_col) {
            $list = !empty($json_col) ? json_decode($json_col, true) : [];
            if (is_array($list)) {
                foreach ($list as $f) {
                    if (!empty($f['path']) && file_exists(FCPATH . $f['path'])) {
                        @unlink(FCPATH . $f['path']);
                    }
                }
            }
        }

        if (!empty($row->parent_query_id)) {
            $this->db->where('id', (int)$row->parent_query_id)
                ->where('active_redispatch_id', $dispatch_id)
                ->update('tbl_bom3_dispatch_item_query', [
                    'active_redispatch_id' => null,
                    'updated_date'         => date('Y-m-d H:i:s'),
                ]);
        }
        $this->db->where('bom3_dispatch_id', $dispatch_id)->delete('tbl_bom3_pendency_items');
        $this->db->where('bom3_dispatch_id', $dispatch_id)->delete('tbl_bom3_dispatch_item_query');
        $this->db->where('id', $dispatch_id)->delete('tbl_bom3_dispatch');

        set_message('success', 'BOM 3 Dispatch record deleted.');
        redirect('admin/client/details/' . $client_id . '/bom3_dispatch');
    }

    /**
     * Read-only client-wise BOM 3 Dispatch File listing tab on manage_client.
     */
    public function bom3_dispatch_list()
    {
        $user_type = $this->session->userdata('user_type');
        $this->load->helper('permission_helper');

        if ($user_type != 1 && !(function_exists('check_permission') && check_permission('tab_bom3_dispatch_list'))) {
            set_message('error', 'You do not have permission to view BOM 3 Dispatch File list.');
            redirect('admin/client/manage_client');
            return;
        }

        $this->_ensure_bom3_tables();
        $data['title'] = 'BOM 3 Dispatch File';

        $filters = [
            'search'        => trim((string)($this->input->get('search', true) ?? '')),
            'status'        => trim((string)($this->input->get('status', true) ?? '')),
            'region'        => trim((string)($this->input->get('region', true) ?? '')),
            'pendency_only' => trim((string)($this->input->get('pendency_only', true) ?? '')),
        ];
        $data['filters'] = $filters;

        $client_scope = $this->_resolve_client_visibility_scope(true);

        // Canonical CRM regions for filter dropdown
        $regions_list = $this->_get_scoped_canonical_regions($client_scope);
        $data['regions_list'] = $regions_list;

        // Fetch BOM 3 dispatch rows with client & user metadata
        $has_bom_id_col = $this->db->field_exists('bom_id', 'tbl_bom3_dispatch');
        $bom_select = $has_bom_id_col ? 'bm.file_name as bom_file_name,' : "'' as bom_file_name,";

        $this->db->select("
            b.*,
            {$bom_select}
            c.client_sr_id,
            c.name as client_name,
            c.address as client_address,
            c.city as client_city,
            c.state as client_state,
            c.zipcode as client_zipcode,
            c.site_address as client_site_address,
            c.site_city as client_site_city,
            c.site_state as client_site_state,
            c.site_zipcode as client_site_zipcode,
            COALESCE(NULLIF(TRIM(l.region), ''), NULLIF(TRIM(c.lead_region), ''), '-') as client_region,
            u1.fullname as uploaded_by_name,
            u2.fullname as factory_verified_by_name,
            u3.fullname as field_dispatched_by_name,
            u4.fullname as received_by_name
        ", false)
            ->from('tbl_bom3_dispatch b')
            ->join('tbl_client c', 'c.client_id = b.client_id', 'inner')
            ->join('tbl_leads l', 'l.leads_id = c.leads_id', 'left')
            ->join('tbl_account_details u1', 'u1.user_id = b.uploaded_by', 'left')
            ->join('tbl_account_details u2', 'u2.user_id = b.factory_verified_by', 'left')
            ->join('tbl_account_details u3', 'u3.user_id = b.field_dispatched_by', 'left')
            ->join('tbl_account_details u4', 'u4.user_id = b.received_by', 'left');
        if ($has_bom_id_col) {
            $this->db->join('tbl_client_bom bm', 'bm.id = b.bom_id', 'left');
        }

        $this->_apply_client_visibility_scope($client_scope, 'c');

        if ($filters['status'] !== '') {
            if ($filters['status'] === 'Short Material Request') {
                $this->db->where_in('b.status', ['Short Material Request', 'Pendency Reported']);
            } else {
                $this->db->where('b.status', $filters['status']);
            }
        }
        if ($filters['region'] !== '') {
            $this->_apply_region_filter_where($filters['region']);
        }
        if ($filters['pendency_only'] === '1') {
            $this->db->group_start()
                ->where_in('b.status', ['Short Material Request', 'Pendency Reported'])
                ->or_where('EXISTS (SELECT 1 FROM tbl_bom3_pendency_items pi WHERE pi.bom3_dispatch_id = b.id AND pi.status = "Pending")', null, false)
                ->group_end();
        }
        if ($filters['search'] !== '') {
            $kw = $filters['search'];
            $this->db->group_start();
            $this->db->like('c.client_sr_id', $kw);
            $this->db->or_like('c.name', $kw);
            $this->db->or_like('c.city', $kw);
            $this->db->or_like('c.address', $kw);
            $this->db->or_like('c.site_address', $kw);
            $this->db->or_like('c.site_city', $kw);
            $this->db->or_like('c.lead_region', $kw);
            $this->db->or_like('l.region', $kw);
            $this->db->or_like('b.file_name', $kw);
            if ($has_bom_id_col) {
                $this->db->or_like('bm.file_name', $kw);
            }
            $this->db->or_like('b.no_of_box', $kw);
            $this->db->group_end();
        }

        $rows = $this->db->order_by('b.id', 'DESC')->get()->result();

        $pendency_by_dispatch = [];
        if (!empty($rows)) {
            $dispatch_ids = array_values(array_unique(array_column($rows, 'id')));
            $p_items = $this->db
                ->select('p.*, ur.fullname as reported_by_name, us.fullname as resolved_by_name')
                ->from('tbl_bom3_pendency_items p')
                ->join('tbl_account_details ur', 'ur.user_id = p.reported_by', 'left')
                ->join('tbl_account_details us', 'us.user_id = p.resolved_by', 'left')
                ->where_in('p.bom3_dispatch_id', $dispatch_ids)
                ->order_by('p.id', 'DESC')
                ->get()
                ->result();
            foreach ($p_items as $pi) {
                $pendency_by_dispatch[$pi->bom3_dispatch_id][] = $pi;
            }
        }

        $kpi = [
            'total_clients'       => 0,
            'total_files'         => count($rows),
            'factory_dispatched'  => 0,
            'field_dispatched'    => 0,
            'received'            => 0,
            'pendency_files'      => 0,
            'open_pendency_items' => 0,
        ];

        $team_map = !empty($rows)
            ? get_clients_assigned_pm_supervisor_map(array_column($rows, 'client_id'))
            : [];

        $clients_grouped = [];
        foreach ($rows as $row) {
            $items = isset($pendency_by_dispatch[$row->id]) ? $pendency_by_dispatch[$row->id] : [];
            $open_cnt = 0;
            foreach ($items as $it) {
                if ($it->status === 'Pending') {
                    $open_cnt++;
                }
            }
            $row->pendency_items      = $items;
            $row->open_pendency_count = $open_cnt;
            $row->total_pendency_count = count($items);
            $row->has_open_pendency   = ($open_cnt > 0 || in_array($row->status, ['Short Material Request', 'Pendency Reported'], true));

            if ($row->status === 'Factory Dispatched') {
                $kpi['factory_dispatched']++;
            } elseif ($row->status === 'Field Dispatched') {
                $kpi['field_dispatched']++;
            } elseif ($row->status === 'Received') {
                $kpi['received']++;
            }
            if ($row->has_open_pendency) {
                $kpi['pendency_files']++;
            }
            $kpi['open_pendency_items'] += $open_cnt;

            $cid = (int)$row->client_id;
            if (!isset($clients_grouped[$cid])) {
                $clients_grouped[$cid] = (object)[
                    'client_id'           => $cid,
                    'client_sr_id'        => $row->client_sr_id,
                    'client_name'         => $row->client_name,
                    'client_region'       => $row->client_region,
                    'client_city'         => $row->client_city,
                    'client_full_address' => format_client_full_address($row, 'client_'),
                    'assigned_pm'         => $team_map[$cid]['project_manager'] ?? '',
                    'assigned_supervisor' => $team_map[$cid]['supervisor'] ?? '',
                    'open_pendency_count' => 0,
                    'files'               => [],
                ];
            }
            $clients_grouped[$cid]->open_pendency_count += $open_cnt;
            $clients_grouped[$cid]->files[] = $row;
        }

        $kpi['total_clients'] = count($clients_grouped);
        $data['kpi'] = $kpi;
        $data['bom3_clients'] = array_values($clients_grouped);

        $data['subview'] = $this->load->view('admin/client/tab/bom3_dispatch_view', $data, TRUE);
        $this->load->view('admin/_layout_main', $data);
    }

    /**
     * Toggle client-level BOQ edit override (Admin only) after Modular Drawing finalization.
     */
    public function toggle_boq_edit($client_id = null)
    {
        $client_id = (int) ($client_id ?: $this->input->post('client_id', true));
        if ($client_id <= 0) {
            redirect('admin/client/manage_client');
            return;
        }

        if ($this->session->userdata('user_type') != 1) {
            set_message('error', 'Only Admin can change BOQ edit lock status for this client.');
            redirect('admin/client/details/' . $client_id . '/boq');
            return;
        }

        if (!$this->db->field_exists('allow_boq_edit', 'tbl_client')) {
            $this->db->query("ALTER TABLE `tbl_client` ADD COLUMN `allow_boq_edit` TINYINT(1) NOT NULL DEFAULT 0");
        }
        if (!$this->db->field_exists('boq_edit_toggled_by', 'tbl_client')) {
            $this->db->query("ALTER TABLE `tbl_client` ADD COLUMN `boq_edit_toggled_by` INT DEFAULT NULL");
        }
        if (!$this->db->field_exists('boq_edit_toggled_at', 'tbl_client')) {
            $this->db->query("ALTER TABLE `tbl_client` ADD COLUMN `boq_edit_toggled_at` DATETIME DEFAULT NULL");
        }

        $client_row = $this->db->select('client_id, allow_boq_edit')->where('client_id', $client_id)->get('tbl_client')->row();
        if (empty($client_row)) {
            set_message('error', 'Client not found.');
            redirect('admin/client/manage_client');
            return;
        }

        $posted_val = $this->input->post('allow_boq_edit', true);
        if ($posted_val !== null && $posted_val !== '') {
            $new_state = ((int) $posted_val === 1) ? 1 : 0;
        } else {
            $new_state = ((int) $client_row->allow_boq_edit === 1) ? 0 : 1;
        }

        $this->db->where('client_id', $client_id)->update('tbl_client', [
            'allow_boq_edit'      => $new_state,
            'boq_edit_toggled_by' => (int) $this->session->userdata('user_id'),
            'boq_edit_toggled_at' => date('Y-m-d H:i:s'),
        ]);

        if ($new_state === 1) {
            set_message('success', 'BOQ Edit unlocked for this client. Permitted users (boq_with_price_edit) can now edit BOQ.');
        } else {
            set_message('success', 'BOQ Edit locked again for this client. Only Admin can modify BOQ now.');
        }

        redirect('admin/client/details/' . $client_id . '/boq');
    }

    /**
     * Site Challenge & Response tab on manage_client:
     * Shows only clients with at least one Dispatch Item Query, grouped in client -> dispatch item -> queries accordion.
     */
    /**
     * Admin-only toggle to allow or lock Lot 4 & Lot 5 in Modular Dispatch for a client.
     */
    public function toggle_dispatch_extended_lots($client_id = null)
    {
        $user_type = (int) $this->session->userdata('user_type');
        $client_id = (int) $client_id;

        if ($client_id <= 0) {
            $client_id = (int) $this->input->post('client_id', true);
        }

        if ($user_type !== 1) {
            set_message('error', 'Only Admin can allow or lock Lot 4 & Lot 5.');
            redirect($client_id > 0 ? 'admin/client/details/' . $client_id . '/dispatch' : 'admin/client/manage_client');
            return;
        }

        if ($client_id <= 0) {
            set_message('error', 'Invalid client ID.');
            redirect('admin/client/manage_client');
            return;
        }

        $this->_ensure_dispatch_item_workflow_columns();

        $client_row = $this->db->select('client_id, allow_extended_dispatch_lots')
            ->where('client_id', $client_id)
            ->get('tbl_client')
            ->row();

        if (!$client_row) {
            set_message('error', 'Client not found.');
            redirect('admin/client/manage_client');
            return;
        }

        $posted_val = $this->input->post('allow_extended_dispatch_lots', true);
        if ($posted_val !== null && $posted_val !== '') {
            $new_state = ((int) $posted_val === 1) ? 1 : 0;
        } else {
            $new_state = ((int) $client_row->allow_extended_dispatch_lots === 1) ? 0 : 1;
        }

        $this->db->where('client_id', $client_id)->update('tbl_client', [
            'allow_extended_dispatch_lots' => $new_state,
        ]);

        set_message(
            'success',
            $new_state === 1
                ? 'Lot 4 & Lot 5 enabled for this client.'
                : 'Lot 4 & Lot 5 locked for this client (only Lot 1 to Lot 3 allowed).'
        );
        redirect('admin/client/details/' . $client_id . '/dispatch');
    }

    public function site_challenge_response()
    {
        $user_type = $this->session->userdata('user_type');
        $this->load->helper('permission_helper');

        if ($user_type != 1 && !(function_exists('check_permission') && check_permission('tab_site_challenge_response'))) {
            set_message('error', 'You do not have permission to view Site Challenge & Response.');
            redirect('admin/client/manage_client');
            return;
        }

        $this->_ensure_dispatch_item_workflow_columns();
        $this->_ensure_dispatch_query_columns();
        $this->_ensure_bom3_tables();
        $data['title'] = 'Site Challenge & Response';

        $requested_module = strtolower(trim((string)($this->input->get('module', true) ?? 'modular')));
        if (!in_array($requested_module, ['modular', 'bom3'], true)) {
            $requested_module = 'modular';
        }

        $filters = [
            'module'     => $requested_module,
            'search'     => trim((string)($this->input->get('search', true) ?? '')),
            'query_type' => trim((string)($this->input->get('query_type', true) ?? '')),
            'status'     => trim((string)($this->input->get('status', true) ?? '')),
            'region'     => trim((string)($this->input->get('region', true) ?? '')),
        ];
        $data['filters']       = $filters;
        $data['active_module'] = $requested_module;

        $client_scope = $this->_resolve_client_visibility_scope();
        $has_bom_id   = $this->db->field_exists('bom_id', 'tbl_bom3_dispatch');

        $module_configs = [
            'modular' => [
                'key'         => 'modular',
                'label'       => 'Modular Dispatch',
                'query_table' => 'tbl_client_dispatch_item_query',
                'item_table'  => 'tbl_client_dispatch',
                'item_fk'     => 'dispatch_id',
                'details_tab' => 'dispatch',
                'has_bom'     => false,
                'item_select' => "
                    d.file_name as dispatch_file_name,
                    d.modular_type as dispatch_modular_type,
                    d.upload_file as dispatch_upload_file,
                    d.upload_url as dispatch_upload_url,
                    '' as dispatch_pdf_file,
                    '' as dispatch_no_of_box,
                    '' as dispatch_bom_file_name,
                    d.design_type as dispatch_design_type,
                    d.status as dispatch_status,
                    d.remark as dispatch_status_remark,
                    d.is_recived as dispatch_is_recived,
                    d.recived_date as dispatch_recived_date,
                    d.created_date as dispatch_created_date
                ",
            ],
            'bom3' => [
                'key'         => 'bom3',
                'label'       => 'BOM 3 Dispatch',
                'query_table' => 'tbl_bom3_dispatch_item_query',
                'item_table'  => 'tbl_bom3_dispatch',
                'item_fk'     => 'bom3_dispatch_id',
                'details_tab' => 'bom3_dispatch',
                'has_bom'     => $has_bom_id,
                'item_select' => "
                    d.file_name as dispatch_file_name,
                    '' as dispatch_modular_type,
                    '' as dispatch_upload_file,
                    d.file_url as dispatch_upload_url,
                    d.pdf_file as dispatch_pdf_file,
                    d.no_of_box as dispatch_no_of_box,
                    " . ($has_bom_id ? "bm.file_name" : "''") . " as dispatch_bom_file_name,
                    '' as dispatch_design_type,
                    d.status as dispatch_status,
                    '' as dispatch_status_remark,
                    0 as dispatch_is_recived,
                    '' as dispatch_recived_date,
                    d.created_at as dispatch_created_date
                ",
            ],
        ];

        $modules_data = [];
        foreach ($module_configs as $m_key => $m_cfg) {
            $modules_data[$m_key] = $this->_fetch_site_challenge_module_data($m_cfg, $filters, $client_scope);
        }

        $data['regions_list'] = $this->_get_scoped_canonical_regions($client_scope);
        $data['modules_data'] = $modules_data;

        $active_res = $modules_data[$requested_module];
        $data['challenge_clients'] = $active_res['clients'];
        $data['kpi']               = $active_res['kpi'];

        $data['subview'] = $this->load->view('admin/client/tab/site_challenge_response_view', $data, TRUE);
        $this->load->view('admin/_layout_main', $data);
    }

    /**
     * Fetch grouped raise-query data, KPI metrics, and region options for one module
     * inside Site Challenge & Response (Modular Dispatch, BOM 3 Dispatch, etc.).
     */
    private function _fetch_site_challenge_module_data(array $cfg, array $filters, array $client_scope)
    {
        $query_table = $cfg['query_table'];
        $item_table  = $cfg['item_table'];
        $item_fk     = $cfg['item_fk'];
        $has_bom     = !empty($cfg['has_bom']);

        $empty_types = [
            'Size Issue — Cut list Error'                => 0,
            'Validation Error / Additional Requirement'  => 0,
            'Material missing / damaged'                 => 0,
            'Scratch Issue'                              => 0,
        ];

        if (!$this->db->table_exists($query_table) || !$this->db->table_exists($item_table)) {
            return [
                'key'         => $cfg['key'],
                'label'       => $cfg['label'],
                'details_tab' => $cfg['details_tab'],
                'regions'     => [],
                'clients'     => [],
                'kpi'         => [
                    'total_clients'    => 0,
                    'total_items'      => 0,
                    'total_queries'    => 0,
                    'pending_queries'  => 0,
                    'resolved_queries' => 0,
                    'type_counts'      => $empty_types,
                ],
            ];
        }

        $regions = $this->_get_scoped_canonical_regions($client_scope);

        $this->db->select("
            q.*,
            q.{$item_fk} as parent_item_id,
            {$cfg['item_select']},
            du.fullname as dispatch_uploaded_by_name,
            c.client_sr_id,
            c.name as client_name,
            c.address as client_address,
            c.city as client_city,
            c.state as client_state,
            c.zipcode as client_zipcode,
            c.site_address as client_site_address,
            c.site_city as client_site_city,
            c.site_state as client_site_state,
            c.site_zipcode as client_site_zipcode,
            COALESCE(NULLIF(TRIM(l.region), ''), NULLIF(TRIM(c.lead_region), ''), '-') as client_region,
            qu.fullname as query_user_name,
            ru.fullname as resolved_by_name
        ", false)
            ->from($query_table . ' q')
            ->join($item_table . ' d', 'd.id = q.' . $item_fk, 'inner')
            ->join('tbl_client c', 'c.client_id = q.client_id', 'inner')
            ->join('tbl_leads l', 'l.leads_id = c.leads_id', 'left')
            ->join('tbl_account_details qu', 'qu.user_id = q.uploaded_by', 'left')
            ->join('tbl_account_details ru', 'ru.user_id = q.resolved_by', 'left')
            ->join('tbl_account_details du', 'du.user_id = d.uploaded_by', 'left');

        if ($has_bom) {
            $this->db->join('tbl_client_bom bm', 'bm.id = d.bom_id', 'left');
        }

        $this->_apply_client_visibility_scope($client_scope, 'c');

        if (!empty($filters['query_type'])) {
            $this->db->where('q.query_type', $filters['query_type']);
        }
        if (!empty($filters['status'])) {
            $st_low = strtolower($filters['status']);
            if ($st_low === 'resolved') {
                $this->db->where("LOWER(COALESCE(q.status, '')) =", 'resolved');
            } elseif ($st_low === 're-dispatch required') {
                $this->db->where("LOWER(COALESCE(q.status, '')) =", 're-dispatch required');
            } elseif ($st_low === 're-dispatch received') {
                $this->db->where("LOWER(COALESCE(q.status, '')) =", 're-dispatch received');
            } elseif ($st_low === 'pending') {
                $this->db->where("LOWER(COALESCE(q.status, 'pending')) !=", 'resolved');
            }
        }
        if (!empty($filters['region'])) {
            $this->_apply_region_filter_where($filters['region']);
        }
        if (!empty($filters['search'])) {
            $kw = $filters['search'];
            $this->db->group_start();
            $this->db->like('c.client_sr_id', $kw);
            $this->db->or_like('c.name', $kw);
            $this->db->or_like('c.city', $kw);
            $this->db->or_like('c.address', $kw);
            $this->db->or_like('c.site_address', $kw);
            $this->db->or_like('c.site_city', $kw);
            $this->db->or_like('c.lead_region', $kw);
            $this->db->or_like('l.region', $kw);
            $this->db->or_like('d.file_name', $kw);
            if ($has_bom) {
                $this->db->or_like('bm.file_name', $kw);
            }
            if ($this->db->field_exists('query_code', $query_table)) {
                $this->db->or_like('q.query_code', $kw);
            }
            $this->db->or_like('q.query_type', $kw);
            $this->db->or_like('q.box_no', $kw);
            $this->db->or_like('q.received_size', $kw);
            $this->db->or_like('q.required_size', $kw);
            $this->db->or_like('q.reason_of_requirement', $kw);
            $this->db->or_like('q.remarks', $kw);
            $this->db->group_end();
        }

        $rows = $this->db->order_by('q.id', 'DESC')->get()->result();

        $clients_grouped = [];
        $unique_item_ids = [];
        $type_counts     = $empty_types;
        $pending_total   = 0;
        $resolved_total  = 0;

        foreach ($rows as $row) {
            $cid   = (int)$row->client_id;
            $iid   = (int)$row->parent_item_id;
            $qType = trim((string)($row->query_type ?? ''));
            $is_resolved = (strtolower(trim((string)($row->status ?? ''))) === 'resolved');

            if (isset($type_counts[$qType])) {
                $type_counts[$qType]++;
            }
            if ($is_resolved) {
                $resolved_total++;
            } else {
                $pending_total++;
            }

            $unique_item_ids[$iid] = true;

            if (!isset($clients_grouped[$cid])) {
                $clients_grouped[$cid] = [
                    'client_id'        => $cid,
                    'client_sr_id'     => $row->client_sr_id ?: ('#' . $cid),
                    'client_name'      => $row->client_name ?: 'Client',
                    'client_city'      => $row->client_city ?: '',
                    'client_region'    => $row->client_region ?: '-',
                    'latest_at'        => $row->created_date,
                    'latest_type'      => $qType !== '' ? $qType : 'General Query',
                    'total_queries'    => 0,
                    'pending_queries'  => 0,
                    'resolved_queries' => 0,
                    'items'            => [],
                ];
            }

            if (!isset($clients_grouped[$cid]['items'][$iid])) {
                $clients_grouped[$cid]['items'][$iid] = [
                    'item_id'          => $iid,
                    'file_name'        => $row->dispatch_file_name ?: ($cfg['label'] . ' #' . $iid),
                    'bom_file_name'    => $row->dispatch_bom_file_name ?? '',
                    'no_of_box'        => $row->dispatch_no_of_box ?? '',
                    'modular_type'     => $row->dispatch_modular_type ?? '',
                    'upload_file'      => $row->dispatch_upload_file ?? '',
                    'pdf_file'         => $row->dispatch_pdf_file ?? '',
                    'upload_url'       => $row->dispatch_upload_url ?? '',
                    'design_type'      => $row->dispatch_design_type ?? '',
                    'status'           => $row->dispatch_status ?: 'Pending',
                    'status_remark'    => $row->dispatch_status_remark ?? '',
                    'is_recived'       => (int)($row->dispatch_is_recived ?? 0),
                    'recived_date'     => $row->dispatch_recived_date ?? '',
                    'created_date'     => $row->dispatch_created_date ?? '',
                    'uploaded_by_name' => $row->dispatch_uploaded_by_name ?: 'User',
                    'queries'          => [],
                ];
            }

            $clients_grouped[$cid]['items'][$iid]['queries'][] = $row;
            $clients_grouped[$cid]['total_queries']++;
            if ($is_resolved) {
                $clients_grouped[$cid]['resolved_queries']++;
            } else {
                $clients_grouped[$cid]['pending_queries']++;
            }
        }

        foreach ($clients_grouped as &$cg) {
            $cg['items']      = array_values($cg['items']);
            $cg['item_count'] = count($cg['items']);
            // Legacy compatibility alias
            $cg['dispatch_items'] = $cg['items'];
            $cg['dispatch_count'] = $cg['item_count'];
        }
        unset($cg);

        return [
            'key'         => $cfg['key'],
            'label'       => $cfg['label'],
            'details_tab' => $cfg['details_tab'],
            'regions'     => $regions,
            'clients'     => array_values($clients_grouped),
            'kpi'         => [
                'total_clients'    => count($clients_grouped),
                'total_items'      => count($unique_item_ids),
                'total_queries'    => count($rows),
                'pending_queries'  => $pending_total,
                'resolved_queries' => $resolved_total,
                'type_counts'      => $type_counts,
            ],
        ];
    }

    /**
     * Determine Amount Received indicator color on Manage Client list:
     * - < 10% paid -> red
     * - >= 10% paid (including 100%) -> green
     */
    private function _get_payment_color_status($payment_pct, $required_pct = 0)
    {
        $payment_pct = (float) $payment_pct;

        return ($payment_pct < 10) ? 'red' : 'green';
    }
}
