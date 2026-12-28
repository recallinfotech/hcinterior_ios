<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
date_default_timezone_set('Asia/Kolkata');

use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Description of client
 *
 * @author NaYeM
 */
require_once(APPPATH . 'third_party/elfinder/autoload.php');

class Client extends CI_Controller
{

    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Kolkata');

        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS, PUT, DELETE');

        // Browser ke OPTIONS (Preflight) Request ko handle karne ke liye
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            header('HTTP/1.1 200 OK');
            exit();
        }


        $this->load->model('client_model');
        $this->load->model('invoice_model');
        $this->load->model('estimates_model');
        $this->load->model('proposal_model');
        $this->load->library('gst');
    }



    public function clientList()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');

        /*
    |--------------------------------------------------------------------------
    | VALIDATE TOKEN
    |--------------------------------------------------------------------------
    */

        $user = validate_api_token();

        if (empty($user) || empty($user->user_id)) {
            echo json_encode([
                'status'  => false,
                'message' => 'Invalid API token'
            ]);
            return;
        }

        $user_id = (int)$user->user_id;


        /*
    |--------------------------------------------------------------------------
    | GET USER ROLE + DESIGNATION
    |--------------------------------------------------------------------------
    */

        $user_info = $this->db
            ->where('user_id', $user_id)
            ->get('tbl_users')
            ->row();

        $account_details = $this->db
            ->where('user_id', $user_id)
            ->get('tbl_account_details')
            ->row();


        $user_type = !empty($user_info)
            ? (int)$user_info->role_id
            : 0;

        $designation_id = !empty($account_details)
            ? (int)$account_details->designations_id
            : 0;


        /*
    |--------------------------------------------------------------------------
    | READ JSON / GET / POST
    |--------------------------------------------------------------------------
    */

        $json = json_decode(
            file_get_contents('php://input'),
            true
        );

        if (!is_array($json)) {
            $json = [];
        }


        /*
    |--------------------------------------------------------------------------
    | FILTERS
    |--------------------------------------------------------------------------
    */

        $client_id = $json['client_id']
            ?? $this->input->get_post('client_id', true);

        $search = $json['search']
            ?? $this->input->get_post('search', true);

        $payment_filter = $json['payment_filter']
            ?? $this->input->get_post('payment_filter', true);

        $customer_group = $json['customer_group']
            ?? $this->input->get_post('customer_group', true);

        $page = $json['page']
            ?? $this->input->get_post('page', true)
            ?? 1;

        $limit = $json['limit']
            ?? $this->input->get_post('limit', true)
            ?? 20;


        /*
    |--------------------------------------------------------------------------
    | PAGINATION
    |--------------------------------------------------------------------------
    */

        $page = (
            is_numeric($page) &&
            (int)$page > 0
        ) ? (int)$page : 1;


        $limit = (
            is_numeric($limit) &&
            (int)$limit > 0
        ) ? (int)$limit : 20;


        if ($limit > 100) {
            $limit = 100;
        }


        $offset = ($page - 1) * $limit;


        /*
    |--------------------------------------------------------------------------
    | CLIENT VISIBILITY PERMISSION
    |--------------------------------------------------------------------------
    */

        $all_client_designations = [
            45,
            39,
            76,
            71,
            72,
            77,
            128
        ];


        // 🔒 CHECK MOBILE CLIENT ACCESS PERMISSION
        $client_access = 1;
        $acc_check = $this->db->select('client_access')->where('user_id', $user_id)->get('tbl_account_details')->row();
        if (isset($acc_check->client_access)) {
            $client_access = (int)$acc_check->client_access;
        } else {
            $u_check = $this->db->select('client_access')->where('user_id', $user_id)->get('tbl_users')->row();
            if (isset($u_check->client_access)) {
                $client_access = (int)$u_check->client_access;
            }
        }
        if ($client_access === 0 && (int)$user_type !== 1) {
            echo json_encode([
                'status'  => true,
                'data'    => [],
                'total'   => 0,
                'message' => 'Attendance & Leave user - Client list disabled'
            ]);
            exit();
        }

        $this->load->helper('permission_helper');
        $has_all_client_perm    = check_permission('all_client_list', $user_id);
        $has_region_client_perm = check_permission('region_wise_client', $user_id);
        $has_only_assigned_perm = check_permission('only_assigned_client', $user_id);

        $can_view_all_clients = (
            $user_type === 1 ||
            $has_all_client_perm ||
            (!$has_region_client_perm && !$has_only_assigned_perm && in_array(
                $designation_id,
                $all_client_designations,
                true
            ))
        );

        $user_region_client_ids = [];
        if (!$can_view_all_clients && $has_region_client_perm) {
            $user_acc_row = $this->db->select('user_region')->where('user_id', $user_id)->get('tbl_account_details')->row();
            $user_region_str = !empty($user_acc_row->user_region) ? trim($user_acc_row->user_region) : '';
            $u_regs = array_filter(array_map('trim', explode(',', $user_region_str)));
            if (!empty($u_regs)) {
                $r_leads = $this->db->select('leads_id')->where_in('region', $u_regs)->get('tbl_leads')->result_array();
                $r_lids = !empty($r_leads) ? array_column($r_leads, 'leads_id') : [];

                $this->db->select('client_id');
                $this->db->group_start();
                if (!empty($r_lids)) {
                    $this->db->where_in('leads_id', $r_lids);
                    $this->db->or_group_start();
                        $this->db->group_start();
                            $this->db->where('leads_id IS NULL', null, false);
                            $this->db->or_where('leads_id', 0);
                        $this->db->group_end();
                        $this->db->where_in('lead_region', $u_regs);
                    $this->db->group_end();
                } else {
                    $this->db->group_start();
                        $this->db->where('leads_id IS NULL', null, false);
                        $this->db->or_where('leads_id', 0);
                    $this->db->group_end();
                    $this->db->where_in('lead_region', $u_regs);
                }
                $this->db->group_end();
                $r_clients = $this->db->get('tbl_client')->result_array();
                $user_region_client_ids = !empty($r_clients) ? array_values(array_unique(array_column($r_clients, 'client_id'))) : [0];
            } else {
                $user_region_client_ids = [0];
            }
        }


        /*
    |--------------------------------------------------------------------------
    | GET ASSIGNED CLIENT IDS FOR NORMAL USER
    |--------------------------------------------------------------------------
    */

        $assigned_client_ids = [];


        if (!$can_view_all_clients && !$has_region_client_perm) {

            $assign_query = $this->db
                ->select('client_id')
                ->from('tbl_client_assign_team')
                ->where('user_id', $user_id)
                ->get();


            if (!$assign_query) {

                echo json_encode([
                    'status'  => false,
                    'message' => 'Assigned client query failed',
                    'error'   => $this->db->error()
                ]);

                return;
            }


            foreach ($assign_query->result() as $row) {

                if (!empty($row->client_id)) {

                    $assigned_client_ids[] =
                        (int)$row->client_id;
                }
            }


            $assigned_client_ids = array_values(
                array_unique(
                    $assigned_client_ids
                )
            );
        }


        /*
    |--------------------------------------------------------------------------
    | COMMON CLIENT FILTER
    |--------------------------------------------------------------------------
    */

        $apply_client_filters = function () use (
            $can_view_all_clients,
            $has_region_client_perm,
            $user_region_client_ids,
            $assigned_client_ids,
            $client_id,
            $search,
            $customer_group
        ) {

            /*
        |--------------------------------------------------------------------------
        | NORMAL USER => ASSIGNED CLIENTS ONLY / REGION CLIENTS
        |--------------------------------------------------------------------------
        */

            if (!$can_view_all_clients) {

                if ($has_region_client_perm) {
                    $this->db->where_in(
                        'c.client_id',
                        !empty($user_region_client_ids) ? $user_region_client_ids : [0]
                    );
                } elseif (!empty($assigned_client_ids)) {

                    $this->db->where_in(
                        'c.client_id',
                        $assigned_client_ids
                    );
                } else {

                    /*
                | User has no assigned clients
                | => return nothing
                */

                    $this->db->where(
                        'c.client_id',
                        0
                    );
                }
            }


            /*
        |--------------------------------------------------------------------------
        | SPECIFIC CLIENT
        |--------------------------------------------------------------------------
        */

            if (
                $client_id !== '' &&
                $client_id !== null &&
                is_numeric($client_id) &&
                (int)$client_id > 0
            ) {

                $this->db->where(
                    'c.client_id',
                    (int)$client_id
                );
            }


            /*
        |--------------------------------------------------------------------------
        | SEARCH
        |--------------------------------------------------------------------------
        */

            if (!empty($search)) {

                $this->db->group_start();

                $this->db->like(
                    'c.name',
                    $search
                );

                $this->db->or_like(
                    'c.client_sr_id',
                    $search
                );

                $this->db->or_like(
                    'c.mobile',
                    $search
                );

                $this->db->or_like(
                    'c.email',
                    $search
                );

                $this->db->group_end();
            }


            /*
        |--------------------------------------------------------------------------
        | CUSTOMER GROUP
        |--------------------------------------------------------------------------
        */

            if (!empty($customer_group)) {

                $this->db->where(
                    'c.customer_group',
                    $customer_group
                );
            }
        };


        /*
    |--------------------------------------------------------------------------
    | TOTAL RECORDS
    |--------------------------------------------------------------------------
    |
    | NOTE:
    | Payment filter RED/GREEN is calculated later because payment percentage
    | depends on multiple tables.
    |--------------------------------------------------------------------------
    */

        $this->db
            ->from('tbl_client c');

        $apply_client_filters();


        $totalRecords =
            $this->db->count_all_results();


        /*
    |--------------------------------------------------------------------------
    | MAIN CLIENT QUERY
    |--------------------------------------------------------------------------
    */

        $this->db->select('
        c.*
    ');

        $this->db->from(
            'tbl_client c'
        );


        $apply_client_filters();


        /*
    |--------------------------------------------------------------------------
    | ORDER
    |--------------------------------------------------------------------------
    */

        $this->db->order_by(
            'c.client_id',
            'DESC'
        );


        /*
    |--------------------------------------------------------------------------
    | IMPORTANT
    |--------------------------------------------------------------------------
    |
    | If payment_filter is used, pagination is applied after calculating
    | RED/GREEN so matching clients are not skipped.
    |
    */

        if (empty($payment_filter)) {

            $this->db->limit(
                $limit,
                $offset
            );
        }


        $client_query =
            $this->db->get();


        if (!$client_query) {

            echo json_encode([
                'status'  => false,
                'message' => 'Client query failed',
                'error'   => $this->db->error()
            ]);

            return;
        }


        $clients =
            $client_query->result();


        /*
    |--------------------------------------------------------------------------
    | FINAL DATA
    |--------------------------------------------------------------------------
    */

        $data_output = [];


        foreach ($clients as $client) {

            /*
        |--------------------------------------------------------------------------
        | GET FREEZE BOQ / LATEST PROPOSAL
        |--------------------------------------------------------------------------
        |
        | IMPORTANT:
        | Apne proposal table ka actual naam yahan use karein.
        |
        | Agar aapke existing code me $latest_proposal pehle se kisi helper
        | ya dusri table se aa raha hai, to wahi existing query yahan rakhein.
        |--------------------------------------------------------------------------
        */

            $latest_proposal = null;

            /*
        | Example:
        |
        | $latest_proposal = $this->db
        |     ->where('client_id', $client->client_id)
        |     ->order_by('id', 'DESC')
        |     ->limit(1)
        |     ->get('YOUR_PROPOSAL_TABLE')
        |     ->row();
        |
        */


            /*
        |--------------------------------------------------------------------------
        | FREEZE BOQ AMOUNT
        |--------------------------------------------------------------------------
        |
        | Aapke existing variable ke according.
        |--------------------------------------------------------------------------
        */

            $freeze_boq_amount = 0;


            if (!empty($latest_proposal)) {

                $freeze_boq_amount =
                    (float)$latest_proposal->totalToBePaid;
            }


            /*
        |--------------------------------------------------------------------------
        | PAYMENTS CALCULATION
        |--------------------------------------------------------------------------
        */

            $paidData = $this->db
                ->select_sum('paid_amount')
                ->where(
                    'client_id',
                    $client->client_id
                )
                ->get(
                    'tbl_client_payment_record'
                )
                ->row();


            $total_paid = (
                !empty($paidData) &&
                $paidData->paid_amount > 0
            )
                ? $paidData->paid_amount
                : $client->amount_received;


            $total_paid = (float)(
                !empty($total_paid)
                ? $total_paid
                : 0
            );


            /*
        |--------------------------------------------------------------------------
        | PAYMENT PERCENTAGE
        |--------------------------------------------------------------------------
        */

            $payment_percentage =
                ($freeze_boq_amount > 0)
                ? min(
                    100,
                    round(
                        (
                            $total_paid /
                            $freeze_boq_amount
                        ) * 100,
                        2
                    )
                )
                : 0;


            /*
        |--------------------------------------------------------------------------
        | REQUIRED PAYMENT PERCENTAGE
        |--------------------------------------------------------------------------
        */

            $advanceStatus = (
                !empty($client->amount_received) &&
                $client->amount_received > 0
            )
                ? 'Done'
                : 'Pending';


            $designerStatus =
                $this->getTaskStatus_list(
                    $client->client_id,
                    'designer_site_visit_date'
                );


            $siteStartStatus =
                $this->getTaskStatus_list(
                    $client->client_id,
                    'site_start_date'
                );


            $validationStatus =
                $this->getTaskStatus_list(
                    $client->client_id,
                    'site_validation'
                );


            $dispatchStatus =
                $this->getTaskStatus_list(
                    $client->client_id,
                    'dispatch_date'
                );


            $plan = trim(
                $client->payment_plan ?? ''
            );


            $requiredPercent = 0;


            /*
        |--------------------------------------------------------------------------
        | PLAN 1 / PLAN 3
        |--------------------------------------------------------------------------
        */

            if ($advanceStatus == 'Done') {
                $requiredPercent = 10;
            }

            if ($designerStatus == 'Done') {
                $requiredPercent = 20;
            }

            if ($plan == 'Plan 1') {
                if ($siteStartStatus == 'Done') {
                    $requiredPercent = 60;
                }
                if ($validationStatus == 'Done') {
                    $requiredPercent = 80;
                }
                if ($dispatchStatus == 'Done') {
                    $requiredPercent = 100;
                }
            } elseif ($plan == 'Plan 2') {
                if ($validationStatus == 'Done') {
                    $requiredPercent = 60;
                }
                if ($dispatchStatus == 'Done') {
                    $requiredPercent = 100;
                }
            } elseif ($plan == 'Plan 3') {
                if ($validationStatus == 'Done') {
                    $requiredPercent = 60;
                }
                if ($siteStartStatus == 'Done') {
                    $requiredPercent = 80;
                }
                if ($dispatchStatus == 'Done') {
                    $requiredPercent = 100;
                }
            }

            /*
        |--------------------------------------------------------------------------
        | PAYMENT ALERT
        |--------------------------------------------------------------------------
        */

            $is_paid_full = ($payment_percentage >= 100);
            $payment_alert = (!$is_paid_full && $requiredPercent > 0 && $payment_percentage < $requiredPercent)
                ? 'RED'
                : 'GREEN';


            /*
        |--------------------------------------------------------------------------
        | PAYMENT FILTER
        |--------------------------------------------------------------------------
        */

            if (!empty($payment_filter)) {

                if (
                    strtolower($payment_filter) === 'red' &&
                    $payment_alert !== 'RED'
                ) {
                    continue;
                }


                if (
                    strtolower($payment_filter) === 'green' &&
                    $payment_alert !== 'GREEN'
                ) {
                    continue;
                }
            }


            /*
        |--------------------------------------------------------------------------
        | ASSIGNED TEAM
        |--------------------------------------------------------------------------
        */

            $allowed_team_roles = [
                'Designer',
                'Project Manager',
                'Supervisor'
            ];


            $team_members = $this->db
                ->select(
                    'member_profile, user_id'
                )
                ->where(
                    'client_id',
                    $client->client_id
                )
                ->where_in(
                    'member_profile',
                    $allowed_team_roles
                )
                ->get(
                    'tbl_client_assign_team'
                )
                ->result();


            $assigned_team = [];


            foreach ($team_members as $member) {

                $u_info = $this->db
                    ->select('fullname')
                    ->where(
                        'user_id',
                        $member->user_id
                    )
                    ->get(
                        'tbl_account_details'
                    )
                    ->row();


                if ($u_info) {

                    $assigned_team[] = [

                        'user_id' =>
                        (int)$member->user_id,

                        'role' =>
                        $member->member_profile,

                        'name' =>
                        $u_info->fullname
                    ];
                }
            }


            /*
        |--------------------------------------------------------------------------
        | LATEST ESCALATION
        |--------------------------------------------------------------------------
        */

            $latest_escalation = $this->db
                ->where(
                    'client_id',
                    $client->client_id
                )
                ->order_by(
                    'id',
                    'DESC'
                )
                ->limit(1)
                ->get(
                    'tbl_client_escalation'
                )
                ->row();


            $escalation_status =
                !empty($latest_escalation)
                ? $latest_escalation->status
                : 'None';


            /*
        |--------------------------------------------------------------------------
        | CURRENT PHASE
        |--------------------------------------------------------------------------
        */

            $design_finalization =
                $this->getTaskStatus_list(
                    $client->client_id,
                    'design_finalization'
                );


            $material_selection =
                $this->getTaskStatus_list(
                    $client->client_id,
                    'material_selection'
                );


            $wall_electrical =
                $this->getTaskStatus_list(
                    $client->client_id,
                    'wall_electrical_drawing'
                );


            $site_start =
                $this->getTaskStatus_list(
                    $client->client_id,
                    'site_start_date'
                );


            $dispatch =
                $this->getTaskStatus_list(
                    $client->client_id,
                    'dispatch_date'
                );


            /*
        |--------------------------------------------------------------------------
        | FINAL MODULAR DRAWING
        |--------------------------------------------------------------------------
        */

            $modularDrawing = $this->db
                ->where(
                    'client_id',
                    $client->client_id
                )
                ->where(
                    'design_type',
                    'Modular Design'
                )
                ->where(
                    'is_final',
                    1
                )
                ->where(
                    'status',
                    'Approved'
                )
                ->get(
                    'tbl_client_two_d_design'
                )
                ->row();


            /*
        |--------------------------------------------------------------------------
        | VALIDATION
        |--------------------------------------------------------------------------
        */

            $validation = $this->db
                ->where(
                    'client_id',
                    $client->client_id
                )
                ->order_by(
                    'id',
                    'DESC'
                )
                ->limit(1)
                ->get(
                    'tbl_client_validation_files'
                )
                ->row();


            $validation_status = (
                !empty($validation) &&
                !empty($validation->validation_checklist) &&
                !empty($validation->manual_correction_file)
            )
                ? 1
                : 0;


            /*
        |--------------------------------------------------------------------------
        | HANDOVER
        |--------------------------------------------------------------------------
        */

            $handover_status = (
                $this->db
                ->where(
                    'client_id',
                    $client->client_id
                )
                ->where(
                    'go_ahead',
                    'Done'
                )
                ->count_all_results(
                    'tbl_client'
                ) > 0
            )
                ? 1
                : 0;


            /*
        |--------------------------------------------------------------------------
        | TRACKER
        |--------------------------------------------------------------------------
        */

            $tracker = [

                'Civil Drawing' => (
                    $this->db
                    ->where(
                        'client_id',
                        $client->client_id
                    )
                    ->count_all_results(
                        'tbl_client_two_d_design'
                    ) > 0
                ) ? 1 : 0,


                'Design Finalization' =>
                $design_finalization,


                'Material Selection' =>
                $material_selection,


                '3D' => (
                    $this->db
                    ->where(
                        'client_id',
                        $client->client_id
                    )
                    ->where(
                        'request_type',
                        '3d Design'
                    )
                    ->count_all_results(
                        'tbl_client_service_request'
                    ) > 0
                ) ? 1 : 0,


                'Validation' =>
                $validation_status,


                'Wall Electrical' =>
                $wall_electrical,


                'Production File' =>
                !empty($modularDrawing)
                    ? 1
                    : 0,


                'Site Start' =>
                $site_start,


                'BOM' => (
                    $this->db
                    ->where(
                        'client_id',
                        $client->client_id
                    )
                    ->where(
                        'request_type',
                        'bom'
                    )
                    ->count_all_results(
                        'tbl_client_service_request'
                    ) > 0
                ) ? 1 : 0,


                'Dispatch' =>
                $dispatch,


                'Handover' =>
                $handover_status
            ];


            /*
        |--------------------------------------------------------------------------
        | PHASE STRUCTURE
        |--------------------------------------------------------------------------
        */

            $phases = [

                1 => [
                    'Civil Drawing',
                    'Design Finalization',
                    'Material Selection',
                    '3D',
                    'Validation',
                    'Wall Electrical',
                    'Production File'
                ],

                2 => [
                    'Site Start'
                ],

                3 => [
                    'BOM',
                    'Dispatch'
                ],

                4 => [
                    'Handover'
                ]
            ];


            /*
        |--------------------------------------------------------------------------
        | CALCULATE CURRENT PHASE
        |--------------------------------------------------------------------------
        */

            $currentPhase = 1;


            foreach ($phases as $phaseNo => $items) {

                $complete = true;


                foreach ($items as $item) {

                    /*
                | getTaskStatus_list() returns Done/Pending
                | Other tracker fields return 1/0
                */

                    $value = $tracker[$item];


                    $itemComplete = (
                        $value === 1 ||
                        $value === '1' ||
                        $value === 'Done'
                    );


                    if (!$itemComplete) {

                        $complete = false;

                        $currentPhase =
                            $phaseNo;

                        break;
                    }
                }


                if (!$complete) {
                    break;
                }


                /*
            | All phases completed
            */

                $currentPhase = 4;
            }


            /*
        |--------------------------------------------------------------------------
        | VALIDATION DATE (timeline_manual_dates -> timeline_task_status)
        |--------------------------------------------------------------------------
        */

            $raw_val_date = '';
            $tmd_val_row = $this->db
                ->select('site_validation')
                ->where('client_id', $client->client_id)
                ->order_by('id', 'DESC')
                ->limit(1)
                ->get('timeline_manual_dates')
                ->row();
            if (!empty($tmd_val_row->site_validation)) {
                $raw_val_date = trim((string)$tmd_val_row->site_validation);
            } else {
                $tts_val_row = $this->db
                    ->select('task_date, completed_at')
                    ->where('client_id', $client->client_id)
                    ->where('task_name', 'site_validation')
                    ->order_by('id', 'DESC')
                    ->limit(1)
                    ->get('timeline_task_status')
                    ->row();
                if (!empty($tts_val_row->task_date)) {
                    $raw_val_date = trim((string)$tts_val_row->task_date);
                } elseif (!empty($tts_val_row->completed_at)) {
                    $raw_val_date = trim((string)$tts_val_row->completed_at);
                }
            }
            $site_validation_date = null;
            if ($raw_val_date !== '' && $raw_val_date !== '0000-00-00') {
                $ts_v = strtotime($raw_val_date);
                if ($ts_v !== false && $ts_v > 0 && (int)date('Y', $ts_v) > 2000) {
                    $site_validation_date = date('Y-m-d', $ts_v);
                } else {
                    $site_validation_date = $raw_val_date;
                }
            }


            /*
        |--------------------------------------------------------------------------
        | OUTPUT
        |--------------------------------------------------------------------------
        */

            $data_output[] = [

                'client_id' =>
                (int)$client->client_id,

                'client_sr_id' =>
                $client->client_sr_id ?? '-',

                'name' =>
                !empty($client->name)
                    ? $client->name
                    : '-',

                'email' =>
                $client->email ?? '',

                'mobile' =>
                $client->mobile ?? '',

                'sales_person_name' =>
                $client->sales_person_name ?? '',

                'customer_group' =>
                $client->customer_group ?? '',

                'date_added' =>
                $client->date_added ?? null,

                'freeze_boq_amount' =>
                $freeze_boq_amount,

                'total_paid' =>
                $total_paid,

                'payment_percentage' =>
                $payment_percentage,

                'required_percentage' =>
                $requiredPercent,

                'payment_alert' =>
                $payment_alert,

                'handover_status' =>
                $client->hand_over_request_status ?? null,

                'handover_remark' =>
                $client->hand_over_remark ?? null,

                'handover_request_date' => (
                    !empty($client->hand_over_request_date) &&
                    $client->hand_over_request_date !=
                    '0000-00-00'
                )
                    ? date(
                        'Y-m-d',
                        strtotime(
                            $client->hand_over_request_date
                        )
                    )
                    : null,

                'validation_date' =>
                $site_validation_date,

                'current_phase' =>
                $currentPhase,

                'escalation_status' =>
                $escalation_status,

                'assigned_team' =>
                $assigned_team
            ];
        }


        /*
    |--------------------------------------------------------------------------
    | PAYMENT FILTER PAGINATION
    |--------------------------------------------------------------------------
    */

        if (!empty($payment_filter)) {

            /*
        | Since payment filter happens after calculations,
        | paginate filtered result here.
        */

            $totalRecords =
                count($data_output);


            $data_output =
                array_slice(
                    $data_output,
                    $offset,
                    $limit
                );
        }


        /*
    |--------------------------------------------------------------------------
    | TOTAL PAGES
    |--------------------------------------------------------------------------
    */

        $total_pages =
            $limit > 0
            ? (int)ceil(
                $totalRecords / $limit
            )
            : 0;


        /*
    |--------------------------------------------------------------------------
    | RESPONSE
    |--------------------------------------------------------------------------
    */

        echo json_encode([

            'status' =>
            true,

            'message' =>
            'Client list fetched successfully',

            'page' =>
            $page,

            'limit' =>
            $limit,

            'total' =>
            (int)$totalRecords,

            'total_pages' =>
            $total_pages,

            'has_next_page' =>
            $page < $total_pages,

            'has_previous_page' =>
            $page > 1,

            'data' =>
            $data_output
        ]);
    }


/*
|--------------------------------------------------------------------------
| HELPER: TIMELINE STATUS
|--------------------------------------------------------------------------
*/


    /**
     * Helper for timeline status
     */
    private function getTaskStatus_list($client_id, $task_field)
    {
        $timeline = $this->db
            ->select($task_field)
            ->where('client_id', $client_id)
            ->order_by('id', 'DESC')
            ->limit(1)
            ->get('timeline_manual_dates')
            ->row();

        return (!empty($timeline) && !empty($timeline->$task_field)) ? 'Done' : 'Pending';
    }


    /**
     * API: Get Single Client Details with Phases & Workflow Tracker
     * Endpoint: POST client/clientDetail
     */
    public function clientDetail($client_id = null)
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');

        // ✅ Validate Token
        $user = validate_api_token();

        // ✅ Get client_id from URL or JSON payload body
        if (empty($client_id)) {
            $json = file_get_contents('php://input');
            $data = json_decode($json, true);
            $client_id = $data['client_id'] ?? null;
        }

        if (empty($client_id) || !is_numeric($client_id)) {
            echo json_encode([
                'status'  => false,
                'message' => 'Client ID is required'
            ]);
            return;
        }

        // ✅ Fetch Client Details
        $client_details = $this->db->where('client_id', $client_id)->get('tbl_client')->row();
        if (!$client_details) {
            echo json_encode([
                'status'  => false,
                'message' => 'Client not found'
            ]);
            return;
        }

        // ✅ Get Latest Proposal Amount (Freeze BOQ)
        $latest_proposal = $this->db
            ->where('lead_id', $client_details->leads_id)
            ->order_by('id', 'DESC')
            ->limit(1)
            ->get('proposals')
            ->row();

        $total_amount = !empty($latest_proposal) ? (float)$latest_proposal->totalToBePaid : 0;

        // ✅ Get Paid Amount
        $paidData = $this->db
            ->select_sum('paid_amount')
            ->where('client_id', $client_details->client_id)
            ->get('tbl_client_payment_record')
            ->row();

        $total_paid = (!empty($paidData) && $paidData->paid_amount > 0) ? $paidData->paid_amount : $client_details->amount_received;
        $total_paid = (float)(!empty($total_paid) ? $total_paid : 0);

        // ✅ Task Status Helpers (Mirroring View Logic)
        $getTaskStatus = function ($client_id, $task_name) {
            $row = $this->db
                ->select('status')
                ->where('client_id', $client_id)
                ->where('task_name', $task_name)
                ->get('timeline_task_status')
                ->row();
            return (!empty($row) && $row->status == 'Done') ? 1 : 0;
        };

        $getTaskStatusStr = function ($client_id, $task_name) {
            $row = $this->db
                ->select('status')
                ->where('client_id', $client_id)
                ->where('task_name', $task_name)
                ->get('timeline_task_status')
                ->row();
            return $row->status ?? 'Pending';
        };

        // Task Checks
        $design_finalization     = $getTaskStatus($client_id, 'design_finalization');
        $material_selection      = $getTaskStatus($client_id, 'material_selection');
        $wall_electrical_drawing = $getTaskStatus($client_id, 'wall_electrical_drawing');
        $site_start_date         = $getTaskStatus($client_id, 'site_start_date');
        $dispatch_date           = $getTaskStatus($client_id, 'dispatch_date');

        $advanceStatus   = (!empty($client_details->amount_received) && $client_details->amount_received > 0) ? 'Done' : 'Pending';
        $designerStatus  = $getTaskStatusStr($client_id, 'designer_site_visit_date');
        $siteStartStatus = $getTaskStatusStr($client_id, 'site_start_date');
        $validationStatus = $getTaskStatusStr($client_id, 'site_validation');
        $dispatchStatus  = $getTaskStatusStr($client_id, 'dispatch_date');

        // Modular Drawing Check
        $modularDrawing = $this->db
            ->select('id')
            ->where('client_id', $client_id)
            ->where('design_type', 'Modular Design')
            ->where('is_final', 1)
            ->where('status', 'Approved')
            ->order_by('id', 'DESC')
            ->limit(1)
            ->get('tbl_client_two_d_design')
            ->row();

        // Validation Checklist Check
        $validation_checklist = $this->db
            ->where('client_id', $client_id)
            ->order_by('id', 'DESC')
            ->limit(1)
            ->get('tbl_client_validation_files')
            ->row();

        $validation_status = (!empty($validation_checklist) && !empty($validation_checklist->validation_checklist) && !empty($validation_checklist->manual_correction_file)) ? 1 : 0;

        // Handover Check
        $handover = $this->db
            ->where('client_id', $client_id)
            ->order_by('client_id', 'DESC')
            ->where('go_ahead', 'Done')
            ->limit(1)
            ->get('tbl_client')
            ->row();
        $handover_status = (!empty($handover)) ? 1 : 0;

        // ✅ Workflow Tracker Array
        $tracker = [
            'Design Finalization' => $design_finalization,
            'Material Selection'  => $material_selection,
            'Wall Electrical'     => $wall_electrical_drawing,
            'Site Start'          => $site_start_date,
            'Production File'     => !empty($modularDrawing) ? 1 : 0,
            'Civil Drawing'       => $this->db->where('client_id', $client_id)->count_all_results('tbl_client_two_d_design') > 0 ? 1 : 0,
            '3D'                  => $this->db->where('client_id', $client_id)->where('request_type', '3d Design')->count_all_results('tbl_client_service_request') > 0 ? 1 : 0,
            'Validation'          => $validation_status,
            'BOM'                 => $this->db->where('client_id', $client_id)->where('request_type', 'bom')->count_all_results('tbl_client_service_request') > 0 ? 1 : 0,
            'Ready for Dispatch'  => $this->db->where('client_id', $client_id)->where('request_type', 'dispatch')->count_all_results('tbl_client_service_request') > 0 ? 1 : 0,
            'KT Request'          => $this->db->where('client_id', $client_id)->where('request_type', 'KT1')->where('request_done', 'Done')->count_all_results('tbl_client_service_request') > 0 ? 1 : 0,
            'Dispatch'            => $dispatch_date,
            'Handover'            => $handover_status,
        ];

        // ✅ Phases Setup (Matching View Logic)
        $phasesDef = [
            1 => [
                'subtitle' => 'Phase 1',
                'items' => ['Civil Drawing', 'Design Finalization', 'Material Selection', '3D', 'Validation', 'Wall Electrical', 'Production File']
            ],
            2 => [
                'subtitle' => 'Phase 2',
                'items' => ['Site Start', 'Validation', 'Ready for Dispatch', 'KT Request']
            ],
            3 => [
                'subtitle' => 'Phase 3',
                'items' => ['BOM', 'Dispatch']
            ],
            4 => [
                'subtitle' => 'Phase 4',
                'items' => ['Dispatch', 'Handover']
            ]
        ];

        // Calculate Current Active Phase
        $currentPhaseCalc = 1;
        foreach ($phasesDef as $phaseNo => $phaseInfo) {
            $complete = true;
            foreach ($phaseInfo['items'] as $item) {
                if (empty($tracker[$item])) {
                    $complete = false;
                    $currentPhaseCalc = $phaseNo;
                    break;
                }
            }
            if (!$complete) {
                break;
            }
            $currentPhaseCalc = 4;
        }

        // Build Phases Structured Output for App
        $phases_output = [];
        foreach ($phasesDef as $phaseNo => $phaseInfo) {
            $phaseComplete = true;
            $items_status = [];

            foreach ($phaseInfo['items'] as $item) {
                $isDone = !empty($tracker[$item]) ? true : false;
                if (!$isDone) $phaseComplete = false;

                $items_status[] = [
                    'name'   => $item,
                    'status' => $isDone ? 'Done' : 'Pending'
                ];
            }

            $phaseStatusStr = 'Pending';
            if ($phaseComplete) {
                $phaseStatusStr = 'Completed';
            } elseif ($currentPhaseCalc == $phaseNo) {
                $phaseStatusStr = 'In Progress';
            }

            $phases_output[] = [
                'phase_number' => $phaseNo,
                'title'        => $phaseInfo['subtitle'],
                'status'       => $phaseStatusStr,
                'items'        => $items_status
            ];
        }

        // Progress Percentage Calculation
        $total_tracker_items = count($tracker);
        $done_tracker_items = count(array_filter($tracker));
        $progress_percentage = $total_tracker_items > 0 ? round(($done_tracker_items / $total_tracker_items) * 100) : 0;

        // ✅ Payment Plan Milestones Setup
        $plan = trim($client_details->payment_plan);
        $milestones = [];
        if (in_array($plan, ['Plan 1', 'Plan 3'])) {
            $milestones = [
                ['title' => 'Advance', 'percent' => 10, 'status' => $advanceStatus],
                ['title' => 'Designer Site Visit', 'percent' => 10, 'status' => $designerStatus],
                ['title' => 'Before Site Start', 'percent' => 40, 'status' => $siteStartStatus],
                ['title' => 'Before Site Validation', 'percent' => 40, 'status' => $validationStatus],
                ['title' => 'Before Dispatch', 'percent' => 20, 'status' => $dispatchStatus],
            ];
        } elseif ($plan == 'Plan 2') {
            $milestones = [
                ['title' => 'Advance', 'percent' => 10, 'status' => $advanceStatus],
                ['title' => 'Designer Site Visit', 'percent' => 10, 'status' => $designerStatus],
                ['title' => 'Before Site Validation', 'percent' => 40, 'status' => $validationStatus],
                ['title' => 'Before Dispatch', 'percent' => 40, 'status' => $dispatchStatus],
            ];
        }

        $milestones_output = [];
        $boqAmount = (float)$total_amount;
        foreach ($milestones as $m) {
            $amt = ($boqAmount * $m['percent']) / 100;
            $milestones_output[] = [
                'stage'      => $m['title'],
                'percentage' => $m['percent'],
                'amount'     => $amt,
                'status'     => $m['status']
            ];
        }

        // ✅ Documents Parsing (Aadhaar, PAN, Payment Screenshot)
        $aadhaar_front_url = null;
        if (!empty($client_details->aadhaar_card_front)) {
            $af = json_decode($client_details->aadhaar_card_front);
            if (!empty($af->path)) $aadhaar_front_url = base_url($af->path);
        }

        $aadhaar_back_url = null;
        if (!empty($client_details->aadhaar_card_back)) {
            $ab = json_decode($client_details->aadhaar_card_back);
            if (!empty($ab->path)) $aadhaar_back_url = base_url($ab->path);
        }

        $pan_card_data = null;
        if (!empty($client_details->pan_card_file)) {
            $pan = json_decode($client_details->pan_card_file);
            $pan_card_data = [
                'is_image' => isset($pan->is_image) ? (int)$pan->is_image : 0,
                'url'      => !empty($pan->path) ? base_url($pan->path) : null
            ];
        }

        $payment_screenshot_url = null;
        if (!empty($client_details->payment_screenshot)) {
            $ps = json_decode($client_details->payment_screenshot);
            if (!empty($ps->path)) $payment_screenshot_url = base_url($ps->path);
        }

        // ✅ Final Response Payload Structure
        $data_output = [
            'client_id'             => (int)$client_details->client_id,
            'client_sr_id'          => $client_details->client_sr_id,
            'name'                  => !empty($client_details->name) ? $client_details->name : '-',
            'email'                 => $client_details->email,
            'mobile'                => $client_details->mobile,
            'address'               => $client_details->address,
            'city'                  => $client_details->city,
            'site_address'          => $client_details->site_address,
            'site_city'             => $client_details->site_city,
            'site_zipcode'          => $client_details->site_zipcode,
            'client_hold'           => (int)$client_details->client_hold,
            'freeze_boq_amount'     => $total_amount,
            'wd_boq_amount'         => (float)$client_details->wd_boq_amount,
            'discount_modular'      => (float)$client_details->discount_modular,
            'discount_civil'        => (float)$client_details->discount_civil,
            'amount_received'       => $total_paid,
            'payment_mode'          => $client_details->payment_mode,
            'payment_plan'          => !empty($client_details->payment_plan) ? $client_details->payment_plan : 'Not Selected',
            'payment_screenshot'    => $payment_screenshot_url,
            'documents'             => [
                'aadhaar_front' => $aadhaar_front_url,
                'aadhaar_back'  => $aadhaar_back_url,
                'pan_card'      => $pan_card_data
            ],
            'sales_person'          => [
                'name'         => $client_details->sales_person_name,
                'phone'        => $client_details->sales_person_phone,
                'email'        => $client_details->sales_person_email,
                'manager_name' => $client_details->sales_manage_name
            ],
            'workflow'              => [
                'current_active_phase' => $currentPhaseCalc,
                'progress_percentage'  => $progress_percentage,
                'phases'               => $phases_output,
                'milestones'           => $milestones_output
            ]
        ];

        echo json_encode([
            'status'  => true,
            'message' => 'Client details fetched successfully',
            'data'    => $data_output
        ]);
    }



    /**
     * API: Get QC Design List
     * Endpoint: POST client/qc_design
     *
     * Optional Payload:
     * {
     *     "client_id": 123,
     *     "design_style": "Pre Validation Design",
     *     "is_final": 1,
     *     "status": "Approved",
     *     "page": 1,
     *     "limit": 20
     * }
     */
    /**
     * API: Get QC Design List
     * Endpoint: POST client/qc_design
     *
     * Optional Payload:
     * {
     *     "client_id": 123,
     *     "design_style": "Pre Validation Design",
     *     "is_final": 1,
     *     "status": "Approved",
     *     "page": 1,
     *     "limit": 20
     * }
     */
    public function qc_design()
    {
        header('Content-Type: application/json');

        $this->load->helper('api_helper');


        /*
    |--------------------------------------------------------------------------
    | 1. VALIDATE API TOKEN
    |--------------------------------------------------------------------------
    */

        $user = validate_api_token();

        if (empty($user) || empty($user->user_id)) {

            echo json_encode([
                'status'  => false,
                'message' => 'Invalid API token'
            ]);

            return;
        }

        $user_id = (int)$user->user_id;


        /*
    |--------------------------------------------------------------------------
    | 2. GET USER ROLE & DESIGNATION
    |--------------------------------------------------------------------------
    */

        $user_info = $this->db
            ->where('user_id', $user_id)
            ->get('tbl_users')
            ->row();


        $account_details = $this->db
            ->where('user_id', $user_id)
            ->get('tbl_account_details')
            ->row();


        $user_type = !empty($user_info)
            ? (int)$user_info->role_id
            : 0;


        $designation_id = !empty($account_details)
            ? (int)$account_details->designations_id
            : 0;


        /*
    |--------------------------------------------------------------------------
    | 3. READ INPUT
    |--------------------------------------------------------------------------
    | Supports JSON / GET / POST
    |--------------------------------------------------------------------------
    */

        $json = json_decode(
            file_get_contents('php://input'),
            true
        );

        if (!is_array($json)) {
            $json = [];
        }


        /*
    | Client ID
    */

        $client_id = $json['client_id']
            ?? $this->input->get_post('client_id', true);


        /*
    | Design Style
    */

        $design_style = $json['design_style']
            ?? $this->input->get_post('design_style', true);


        /*
    | Is Final
    */

        $is_final = $json['is_final']
            ?? $this->input->get_post('is_final', true);


        /*
    | Status
    */

        $status = $json['status']
            ?? $this->input->get_post('status', true);


        /*
    | Pagination
    */

        $page = $json['page']
            ?? $this->input->get_post('page', true)
            ?? 1;


        $limit = $json['limit']
            ?? $this->input->get_post('limit', true)
            ?? 20;


        /*
    |--------------------------------------------------------------------------
    | 4. PAGINATION SETUP
    |--------------------------------------------------------------------------
    */

        $page = (
            is_numeric($page) &&
            $page > 0
        )
            ? (int)$page
            : 1;


        $limit = (
            is_numeric($limit) &&
            $limit > 0
        )
            ? (int)$limit
            : 20;


        /*
    | Maximum 100 records
    */

        if ($limit > 100) {
            $limit = 100;
        }


        $offset = ($page - 1) * $limit;


        /*
    |--------------------------------------------------------------------------
    | 5. USER VISIBILITY
    |--------------------------------------------------------------------------
    |
    | Admin:
    | role_id = 1
    |
    | OR Special Designations:
    | 45, 39, 76, 71, 72, 77, 128
    |
    | => ALL CLIENTS
    |
    | Other Users:
    | => Assigned Clients Only
    |
    |--------------------------------------------------------------------------
    */

        $all_client_designations = [
            45,
            39,
            76,
            71,
            72,
            77,
            128
        ];


        $can_view_all_clients = (
            $user_type === 1 ||
            in_array(
                $designation_id,
                $all_client_designations,
                true
            )
        );


        /*
    |--------------------------------------------------------------------------
    | 6. GET ASSIGNED CLIENTS
    |--------------------------------------------------------------------------
    */

        $assigned_client_ids = [];


        if (!$can_view_all_clients) {

            $assign_query = $this->db
                ->select('client_id')
                ->from('tbl_client_assign_team')
                ->where('user_id', $user_id)
                ->get();


            /*
        | Query Error
        */

            if (!$has_region_client_perm) {
                if (!$assign_query) {
                    echo json_encode([
                        'status'  => false,
                        'message' => 'Assigned client query failed',
                        'error'   => $this->db->error()
                    ]);
                    return;
                }

                $assign_team = $assign_query->result();
                if (!empty($assign_team)) {
                    foreach ($assign_team as $row) {
                        if (!empty($row->client_id)) {
                            $assigned_client_ids[] = (int)$row->client_id;
                        }
                    }
                }
            }


            /*
        | Remove Duplicate IDs
        */

            $assigned_client_ids = array_values(
                array_unique($assigned_client_ids)
            );
        }


        /*
    |--------------------------------------------------------------------------
    | 7. COMMON FILTER FUNCTION
    |--------------------------------------------------------------------------
    */

        $apply_filters = function () use (
            $can_view_all_clients,
            $assigned_client_ids,
            $client_id,
            $design_style,
            $is_final,
            $status
        ) {


            /*
        |--------------------------------------------------------------------------
        | MODULAR DESIGN ONLY
        |--------------------------------------------------------------------------
        */

            $this->db->where(
                'd.design_type',
                'Modular Design'
            );


            /*
        |--------------------------------------------------------------------------
        | CLIENT VISIBILITY
        |--------------------------------------------------------------------------
        */

            if (!$can_view_all_clients) {

                /*
            | Normal User
            | Assigned Clients Only
            */

                if (!empty($assigned_client_ids)) {

                    $this->db->where_in(
                        'd.client_id',
                        $assigned_client_ids
                    );
                } else {

                    /*
                | No Assigned Clients
                | Force Empty Result
                */

                    $this->db->where(
                        'd.client_id',
                        0
                    );
                }
            }


            /*
        |--------------------------------------------------------------------------
        | SPECIFIC CLIENT FILTER
        |--------------------------------------------------------------------------
        |
        | client_id diya hai:
        | Sirf us client ka data
        |
        */

            if (
                $client_id !== '' &&
                $client_id !== null &&
                is_numeric($client_id) &&
                (int)$client_id > 0
            ) {

                $this->db->where(
                    'd.client_id',
                    (int)$client_id
                );
            }


            /*
        |--------------------------------------------------------------------------
        | DESIGN STYLE FILTER
        |--------------------------------------------------------------------------
        */

            if (!empty($design_style)) {

                $this->db->where(
                    'd.design_style',
                    $design_style
                );
            } else {

                /*
            | Default Design Styles
            */

                $this->db->where_in(
                    'd.design_style',
                    [
                        'Pre Validation Design',
                        'Post Validation Design'
                    ]
                );
            }


            /*
        |--------------------------------------------------------------------------
        | IS FINAL FILTER
        |--------------------------------------------------------------------------
        */

            if (
                $is_final !== '' &&
                $is_final !== null &&
                $is_final !== 'All'
            ) {

                $this->db->where(
                    'd.is_final',
                    $is_final
                );
            }


            /*
        |--------------------------------------------------------------------------
        | STATUS FILTER
        |--------------------------------------------------------------------------
        */

            if (!empty($status)) {

                $this->db->where(
                    'd.status',
                    $status
                );
            }
        };


        /*
    |--------------------------------------------------------------------------
    | 8. TOTAL RECORD COUNT
    |--------------------------------------------------------------------------
    */

        $this->db
            ->from('tbl_client_two_d_design d');


        $apply_filters();


        $totalRecords = $this->db
            ->count_all_results();


        /*
    |--------------------------------------------------------------------------
    | 9. MAIN QC DESIGN QUERY
    |--------------------------------------------------------------------------
    */

        $this->db->select('
        d.id as design_id,
        d.client_id,
        d.design_type,
        d.design_style,
        d.is_final,
        d.status,
        d.remark,
        d.created_date,
        d.uploaded_by,
        d.upload_file,
        d.upload_url,
        a.fullname as uploaded_by_name,
        c.name as client_name,
        c.client_sr_id
    ');


        $this->db
            ->from('tbl_client_two_d_design d')
            ->join(
                'tbl_account_details a',
                'a.user_id = d.uploaded_by',
                'left'
            )
            ->join(
                'tbl_client c',
                'c.client_id = d.client_id',
                'left'
            );


        /*
    |--------------------------------------------------------------------------
    | 10. APPLY FILTERS
    |--------------------------------------------------------------------------
    */

        $apply_filters();


        /*
    |--------------------------------------------------------------------------
    | 11. ORDER & PAGINATION
    |--------------------------------------------------------------------------
    */

        $this->db->order_by(
            'd.id',
            'DESC'
        );


        $this->db->limit(
            $limit,
            $offset
        );


        /*
    |--------------------------------------------------------------------------
    | 12. EXECUTE QUERY
    |--------------------------------------------------------------------------
    */

        $query = $this->db->get();


        /*
    | SQL Error Handling
    */

        if (!$query) {

            echo json_encode([
                'status'  => false,
                'message' => 'QC Design query failed',
                'error'   => $this->db->error()
            ]);

            return;
        }


        $results = $query->result();


        /*
    |--------------------------------------------------------------------------
    | 13. FORMAT RESPONSE DATA
    |--------------------------------------------------------------------------
    */

        $data_output = [];


        /*
    |--------------------------------------------------------------------------
    | PUBLIC UPLOAD BASE URL
    |--------------------------------------------------------------------------
    |
    | fileName is appended to this URL.
    |
    | Example:
    |
    | fileName:
    | 1783409478_6a4cab464cf9e.pdf
    |
    | Result:
    | https://crm.hcinterior.in/uploads/1783409478_6a4cab464cf9e.pdf
    |
    |--------------------------------------------------------------------------
    */

        $upload_base_url = 'https://crm.hcinterior.in/uploads/';


        if (!empty($results)) {

            foreach ($results as $row) {


                /*
            |--------------------------------------------------------------------------
            | PROCESS UPLOAD FILE
            |--------------------------------------------------------------------------
            |
            | DB Example:
            |
            | [
            |   {
            |     "fileName": "1783409478_6a4cab464cf9e.pdf",
            |     "path": "uploads/1783409478_6a4cab464cf9e.pdf",
            |     "fullPath": "/home/crm.hcinterior.in/public_html/uploads/...",
            |     "size": 897.39,
            |     "is_image": 0
            |   }
            | ]
            |
            | IMPORTANT:
            | fullPath aur path ko ignore kar rahe hain.
            |
            | ONLY fileName use hoga.
            |
            |--------------------------------------------------------------------------
            */

                $upload_files = [];


                if (!empty($row->upload_file)) {

                    $decoded_files = json_decode(
                        $row->upload_file,
                        true
                    );


                    if (is_array($decoded_files)) {

                        foreach ($decoded_files as $file) {


                            /*
                        | Check fileName
                        */

                            if (
                                is_array($file) &&
                                !empty($file['fileName'])
                            ) {


                                /*
                            | Get Safe File Name
                            */

                                $file_name = basename(
                                    $file['fileName']
                                );


                                /*
                            | Generate Public URL
                            */

                                $upload_files[] =
                                    $upload_base_url .
                                    rawurlencode($file_name);
                            }
                        }
                    }
                }


                /*
            |--------------------------------------------------------------------------
            | BUILD RESPONSE RECORD
            |--------------------------------------------------------------------------
            */

                $data_output[] = [


                    /*
                | Design ID
                */

                    'design_id' =>
                    (int)$row->design_id,


                    /*
                | Client
                */

                    'client_id' =>
                    (int)$row->client_id,


                    'client_sr_id' =>
                    !empty($row->client_sr_id)
                        ? $row->client_sr_id
                        : '-',


                    'client_name' =>
                    !empty($row->client_name)
                        ? $row->client_name
                        : '-',


                    /*
                | Design
                */

                    'design_type' =>
                    $row->design_type,


                    'design_style' =>
                    $row->design_style,


                    'is_final' =>
                    (int)$row->is_final,


                    /*
                | Status
                */

                    'status' =>
                    $row->status,


                    /*
                | Remark
                */

                    'remark' =>
                    !empty($row->remark)
                        ? $row->remark
                        : '',


                    /*
                | Uploaded By
                */

                    'uploaded_by' =>
                    (int)$row->uploaded_by,


                    'uploaded_by_name' =>
                    !empty($row->uploaded_by_name)
                        ? $row->uploaded_by_name
                        : '-',


                    /*
                | Created Date
                */

                    'created_at' =>
                    $row->created_date,


                    /*
                |--------------------------------------------------------------------------
                | UPLOAD FILE
                |--------------------------------------------------------------------------
                |
                | Public URLs generated from fileName
                |
                */

                    'upload_file' =>
                    $upload_files,


                    /*
                |--------------------------------------------------------------------------
                | UPLOAD URL
                |--------------------------------------------------------------------------
                |
                | Google Drive / External URL
                | Same as stored in DB
                |
                */

                    'upload_url' =>
                    !empty($row->upload_url)
                        ? $row->upload_url
                        : ''
                ];
            }
        }


        /*
    |--------------------------------------------------------------------------
    | 14. PAGINATION
    |--------------------------------------------------------------------------
    */

        $total_pages = (
            $limit > 0
        )
            ? ceil($totalRecords / $limit)
            : 0;


        /*
    |--------------------------------------------------------------------------
    | 15. FINAL RESPONSE
    |--------------------------------------------------------------------------
    */

        echo json_encode([

            /*
        | API Status
        */

            'status' =>
            true,


            'message' =>
            'QC Design list fetched successfully',


            /*
        |--------------------------------------------------------------------------
        | CURRENT FILTERS
        |--------------------------------------------------------------------------
        */

            'filters' => [

                'client_id' =>
                !empty($client_id)
                    ? (int)$client_id
                    : null,


                'design_style' =>
                !empty($design_style)
                    ? $design_style
                    : null,


                'is_final' => ($is_final !== '' && $is_final !== null)
                    ? $is_final
                    : null,


                'status' =>
                !empty($status)
                    ? $status
                    : null
            ],


            /*
        |--------------------------------------------------------------------------
        | USER DEBUG
        |--------------------------------------------------------------------------
        | Production me baad me remove kar sakte ho.
        */

            'user_debug' => [

                'user_id' =>
                $user_id,


                'role_id' =>
                $user_type,


                'designation_id' =>
                $designation_id,


                'can_view_all_clients' =>
                $can_view_all_clients,


                'assigned_client_ids' =>
                $can_view_all_clients
                    ? []
                    : $assigned_client_ids
            ],


            /*
        |--------------------------------------------------------------------------
        | PAGINATION
        |--------------------------------------------------------------------------
        */

            'page' =>
            $page,


            'limit' =>
            $limit,


            'total' =>
            (int)$totalRecords,


            'total_pages' =>
            (int)$total_pages,


            'has_next_page' =>
            $page < $total_pages,


            'has_previous_page' =>
            $page > 1,


            /*
        |--------------------------------------------------------------------------
        | DATA
        |--------------------------------------------------------------------------
        */

            'data' =>
            $data_output
        ]);
    }



    /**
     * API: Get Loose Furniture Purchase List
     * Endpoint: POST client/loose_furniture_list
     *
     * Optional Payload:
     * {
     *     "client_id": 125,
     *     "status": "Approved",
     *     "start_date": "2026-08-01",
     *     "end_date": "2026-08-31",
     *     "page": 1,
     *     "limit": 20
     * }
     */
    public function loose_furniture_list()
    {
        header('Content-Type: application/json');

        $this->load->helper('api_helper');


        /*
    |--------------------------------------------------------------------------
    | 1. VALIDATE API TOKEN
    |--------------------------------------------------------------------------
    */

        $user = validate_api_token();

        if (empty($user) || empty($user->user_id)) {

            echo json_encode([
                'status'  => false,
                'message' => 'Invalid API token'
            ]);

            return;
        }

        $user_id = (int)$user->user_id;


        /*
    |--------------------------------------------------------------------------
    | 2. GET USER ROLE & DESIGNATION
    |--------------------------------------------------------------------------
    */

        $user_info = $this->db
            ->where('user_id', $user_id)
            ->get('tbl_users')
            ->row();

        $account_details = $this->db
            ->where('user_id', $user_id)
            ->get('tbl_account_details')
            ->row();


        $user_type = !empty($user_info)
            ? (int)$user_info->role_id
            : 0;

        $designation_id = !empty($account_details)
            ? (int)$account_details->designations_id
            : 0;


        /*
    |--------------------------------------------------------------------------
    | 3. READ INPUT
    |--------------------------------------------------------------------------
    | Supports JSON / GET / POST
    |--------------------------------------------------------------------------
    */

        $json = json_decode(
            file_get_contents('php://input'),
            true
        );

        if (!is_array($json)) {
            $json = [];
        }


        $client_id = $json['client_id']
            ?? $this->input->get_post('client_id', true);

        $status = $json['status']
            ?? $this->input->get_post('status', true);

        $start_date = $json['start_date']
            ?? $this->input->get_post('start_date', true);

        $end_date = $json['end_date']
            ?? $this->input->get_post('end_date', true);

        $page = $json['page']
            ?? $this->input->get_post('page', true)
            ?? 1;

        $limit = $json['limit']
            ?? $this->input->get_post('limit', true)
            ?? 20;


        /*
    |--------------------------------------------------------------------------
    | 4. PAGINATION
    |--------------------------------------------------------------------------
    */

        $page = (
            is_numeric($page) &&
            (int)$page > 0
        )
            ? (int)$page
            : 1;


        $limit = (
            is_numeric($limit) &&
            (int)$limit > 0
        )
            ? (int)$limit
            : 20;


        /*
    | Maximum records per request
    */

        if ($limit > 100) {
            $limit = 100;
        }


        $offset = ($page - 1) * $limit;


        /*
    |--------------------------------------------------------------------------
    | 5. USER VISIBILITY
    |--------------------------------------------------------------------------
    |
    | Admin:
    | role_id = 1
    |
    | Special Designations:
    | 45, 39, 76, 71, 72, 77, 128
    |
    | Admin / Special Designations:
    | => ALL CLIENTS
    |
    | Normal User:
    | => ASSIGNED CLIENTS ONLY
    |
    |--------------------------------------------------------------------------
    */

        $all_client_designations = [
            45,
            39,
            76,
            71,
            72,
            77,
            128
        ];


        $can_view_all_clients = (
            $user_type === 1 ||
            in_array(
                $designation_id,
                $all_client_designations,
                true
            )
        );


        /*
    |--------------------------------------------------------------------------
    | 6. GET ASSIGNED CLIENTS
    |--------------------------------------------------------------------------
    */

        $assigned_client_ids = [];


        if (!$can_view_all_clients) {

            $assign_query = $this->db
                ->select('client_id')
                ->from('tbl_client_assign_team')
                ->where('user_id', $user_id)
                ->get();


            if (!$has_region_client_perm) {
                if (!$assign_query) {
                    echo json_encode([
                        'status'  => false,
                        'message' => 'Assigned client query failed',
                        'error'   => $this->db->error()
                    ]);
                    return;
                }

                $assign_team = $assign_query->result();
                if (!empty($assign_team)) {
                    foreach ($assign_team as $row) {
                        if (!empty($row->client_id)) {
                            $assigned_client_ids[] = (int)$row->client_id;
                        }
                    }
                }
            }


            /*
        | Remove duplicates
        */

            $assigned_client_ids = array_values(
                array_unique($assigned_client_ids)
            );
        }


        /*
    |--------------------------------------------------------------------------
    | 7. COMMON FILTER FUNCTION
    |--------------------------------------------------------------------------
    */

        $apply_filters = function () use (
            $can_view_all_clients,
            $assigned_client_ids,
            $client_id,
            $status,
            $start_date,
            $end_date
        ) {


            /*
        |--------------------------------------------------------------------------
        | CLIENT PERMISSION
        |--------------------------------------------------------------------------
        */

            if (!$can_view_all_clients) {

                if (!empty($assigned_client_ids)) {

                    /*
                | Normal User:
                | Only Assigned Clients
                */

                    $this->db->where_in(
                        'f.client_id',
                        $assigned_client_ids
                    );
                } else {

                    /*
                | No Client Assigned
                | Show Nothing
                */

                    $this->db->where(
                        'f.client_id',
                        0
                    );
                }
            }


            /*
        |--------------------------------------------------------------------------
        | SPECIFIC CLIENT FILTER
        |--------------------------------------------------------------------------
        */

            if (
                $client_id !== '' &&
                $client_id !== null &&
                is_numeric($client_id) &&
                (int)$client_id > 0
            ) {

                $this->db->where(
                    'f.client_id',
                    (int)$client_id
                );
            }


            /*
        |--------------------------------------------------------------------------
        | STATUS FILTER
        |--------------------------------------------------------------------------
        */

            if (!empty($status)) {

                $this->db->where(
                    'f.status',
                    $status
                );
            }


            /*
        |--------------------------------------------------------------------------
        | DATE RANGE FILTER
        |--------------------------------------------------------------------------
        */

            if (
                !empty($start_date) &&
                !empty($end_date)
            ) {

                $this->db->where(
                    'DATE(f.created_date) >=',
                    $start_date
                );

                $this->db->where(
                    'DATE(f.created_date) <=',
                    $end_date
                );
            } elseif (!empty($start_date)) {

                $this->db->where(
                    'DATE(f.created_date) >=',
                    $start_date
                );
            } elseif (!empty($end_date)) {

                $this->db->where(
                    'DATE(f.created_date) <=',
                    $end_date
                );
            }
        };


        /*
    |--------------------------------------------------------------------------
    | 8. TOTAL RECORD COUNT
    |--------------------------------------------------------------------------
    */

        $this->db->from(
            'tbl_client_loose_furniture f'
        );


        $apply_filters();


        $totalRecords = $this->db
            ->count_all_results();


        /*
    |--------------------------------------------------------------------------
    | 9. MAIN QUERY
    |--------------------------------------------------------------------------
    */

        $this->db
            ->select('
            f.*,
            c.name as client_name,
            c.client_sr_id as client_sr_id
        ')
            ->from(
                'tbl_client_loose_furniture f'
            )
            ->join(
                'tbl_client c',
                'c.client_id = f.client_id',
                'left'
            );


        /*
    |--------------------------------------------------------------------------
    | 10. APPLY FILTERS
    |--------------------------------------------------------------------------
    */

        $apply_filters();


        /*
    |--------------------------------------------------------------------------
    | 11. ORDER + PAGINATION
    |--------------------------------------------------------------------------
    */

        $this->db->order_by(
            'f.id',
            'DESC'
        );


        $this->db->limit(
            $limit,
            $offset
        );


        /*
    |--------------------------------------------------------------------------
    | 12. EXECUTE QUERY
    |--------------------------------------------------------------------------
    */

        $query = $this->db->get();


        if (!$query) {

            echo json_encode([
                'status'  => false,
                'message' => 'Loose Furniture query failed',
                'error'   => $this->db->error()
            ]);

            return;
        }


        $results = $query->result();


        /*
    |--------------------------------------------------------------------------
    | 13. FORMAT RESPONSE
    |--------------------------------------------------------------------------
    */

        $data_output = [];


        /*
    |--------------------------------------------------------------------------
    | UPLOAD BASE URL
    |--------------------------------------------------------------------------
    */

        $upload_base_url =
            'https://crm.hcinterior.in/uploads/';


        if (!empty($results)) {

            foreach ($results as $row) {


                /*
            |--------------------------------------------------------------------------
            | CONVERT OBJECT TO ARRAY
            |--------------------------------------------------------------------------
            */

                $record = (array)$row;


                /*
            |--------------------------------------------------------------------------
            | FORMAT ID
            |--------------------------------------------------------------------------
            */

                if (isset($record['id'])) {

                    $record['id'] =
                        (int)$record['id'];
                }


                /*
            |--------------------------------------------------------------------------
            | FORMAT CLIENT ID
            |--------------------------------------------------------------------------
            */

                if (isset($record['client_id'])) {

                    $record['client_id'] =
                        (int)$record['client_id'];
                }


                /*
            |--------------------------------------------------------------------------
            | CLIENT DETAILS
            |--------------------------------------------------------------------------
            */

                $record['client_name'] =
                    !empty($row->client_name)
                    ? $row->client_name
                    : '-';


                $record['client_sr_id'] =
                    !empty($row->client_sr_id)
                    ? $row->client_sr_id
                    : '-';


                /*
            |--------------------------------------------------------------------------
            | PROCESS upload_file
            |--------------------------------------------------------------------------
            |
            | DB Value Example:
            |
            | [
            |   {
            |       "fileName": "chair.jpg",
            |       "path": "uploads/chair.jpg",
            |       "fullPath": "/home/crm.../uploads/chair.jpg",
            |       "ext": ".jpg",
            |       "size": 5.74,
            |       "is_image": 1
            |   }
            | ]
            |
            | API Output:
            |
            | "upload_file": [
            |    "https://crm.hcinterior.in/uploads/chair.jpg"
            | ]
            |
            | ONLY fileName use hoga.
            |
            |--------------------------------------------------------------------------
            */

                $upload_files = [];


                if (
                    isset($row->upload_file) &&
                    !empty($row->upload_file)
                ) {

                    /*
                | Decode stored JSON
                */

                    $decoded_files = json_decode(
                        $row->upload_file,
                        true
                    );


                    /*
                |--------------------------------------------------------------------------
                | JSON ARRAY FORMAT
                |--------------------------------------------------------------------------
                */

                    if (is_array($decoded_files)) {

                        foreach ($decoded_files as $file) {


                            /*
                        | Standard uploaded file format
                        */

                            if (
                                is_array($file) &&
                                !empty($file['fileName'])
                            ) {

                                /*
                            | ONLY fileName
                            */

                                $file_name = basename(
                                    $file['fileName']
                                );


                                /*
                            | Generate Full Public URL
                            */

                                $upload_files[] =
                                    $upload_base_url .
                                    rawurlencode($file_name);
                            }


                            /*
                        | Fallback:
                        | Simple string array
                        */ elseif (
                                is_string($file) &&
                                trim($file) !== ''
                            ) {

                                $file_name = basename(
                                    trim($file)
                                );


                                $upload_files[] =
                                    $upload_base_url .
                                    rawurlencode($file_name);
                            }
                        }
                    }


                    /*
                |--------------------------------------------------------------------------
                | FALLBACK: DIRECT FILE NAME
                |--------------------------------------------------------------------------
                |
                | If database contains:
                |
                | chair.jpg
                |
                |--------------------------------------------------------------------------
                */ elseif (
                        is_string($row->upload_file) &&
                        trim($row->upload_file) !== ''
                    ) {

                        $file_name = basename(
                            trim($row->upload_file)
                        );


                        $upload_files[] =
                            $upload_base_url .
                            rawurlencode($file_name);
                    }
                }


                /*
            |--------------------------------------------------------------------------
            | REPLACE RAW upload_file
            |--------------------------------------------------------------------------
            */

                $record['upload_file'] =
                    $upload_files;


                /*
            |--------------------------------------------------------------------------
            | ADD RECORD
            |--------------------------------------------------------------------------
            */

                $data_output[] =
                    $record;
            }
        }


        /*
    |--------------------------------------------------------------------------
    | 14. PAGINATION INFO
    |--------------------------------------------------------------------------
    */

        $total_pages = (
            $limit > 0
        )
            ? (int)ceil(
                $totalRecords / $limit
            )
            : 0;


        /*
    |--------------------------------------------------------------------------
    | 15. FINAL RESPONSE
    |--------------------------------------------------------------------------
    */

        echo json_encode([

            'status' =>
            true,


            'message' =>
            'Loose Furniture list fetched successfully',


            /*
        |--------------------------------------------------------------------------
        | FILTERS
        |--------------------------------------------------------------------------
        */

            'filters' => [

                'client_id' => (
                    $client_id !== '' &&
                    $client_id !== null &&
                    is_numeric($client_id)
                )
                    ? (int)$client_id
                    : null,


                'status' =>
                !empty($status)
                    ? $status
                    : null,


                'start_date' =>
                !empty($start_date)
                    ? $start_date
                    : null,


                'end_date' =>
                !empty($end_date)
                    ? $end_date
                    : null
            ],


            /*
        |--------------------------------------------------------------------------
        | USER DEBUG
        |--------------------------------------------------------------------------
        | Production me remove kar sakte ho.
        |--------------------------------------------------------------------------
        */

            'user_debug' => [

                'user_id' =>
                $user_id,


                'role_id' =>
                $user_type,


                'designation_id' =>
                $designation_id,


                'can_view_all_clients' =>
                $can_view_all_clients,


                'assigned_client_ids' =>
                $can_view_all_clients
                    ? []
                    : $assigned_client_ids
            ],


            /*
        |--------------------------------------------------------------------------
        | PAGINATION
        |--------------------------------------------------------------------------
        */

            'page' =>
            $page,


            'limit' =>
            $limit,


            'total' =>
            (int)$totalRecords,


            'total_pages' =>
            $total_pages,


            'has_next_page' =>
            $page < $total_pages,


            'has_previous_page' =>
            $page > 1,


            /*
        |--------------------------------------------------------------------------
        | DATA
        |--------------------------------------------------------------------------
        */

            'data' =>
            $data_output
        ]);
    }

    /**
     * API: Get Escalation List
     * Endpoint: POST client/esclation
     *
     * Optional Payload:
     * {
     *     "client_id": 123,
     *     "status": "Open",
     *     "page": 1,
     *     "limit": 20
     * }
     */



    //  * Optional Payload:
    //  * {
    //  *     "client_id": 123,
    //  *     "status": "Open",
    //  *     "page": 1,
    //  *     "limit": 20
    //  * }

    public function esclation()
    {
        header('Content-Type: application/json');

        $this->load->helper('api_helper');


        /*
    |--------------------------------------------------------------------------
    | 1. VALIDATE API TOKEN
    |--------------------------------------------------------------------------
    */

        $user = validate_api_token();

        if (empty($user) || empty($user->user_id)) {

            echo json_encode([
                'status'  => false,
                'message' => 'Invalid API token'
            ]);

            return;
        }

        $user_id = (int)$user->user_id;


        /*
    |--------------------------------------------------------------------------
    | 2. GET USER ROLE & DESIGNATION
    |--------------------------------------------------------------------------
    */

        $user_info = $this->db
            ->where('user_id', $user_id)
            ->get('tbl_users')
            ->row();


        $account_details = $this->db
            ->where('user_id', $user_id)
            ->get('tbl_account_details')
            ->row();


        $user_type = !empty($user_info)
            ? (int)$user_info->role_id
            : 0;


        $designation_id = !empty($account_details)
            ? (int)$account_details->designations_id
            : 0;


        /*
    |--------------------------------------------------------------------------
    | 3. READ INPUT
    |--------------------------------------------------------------------------
    | Supports JSON / GET / POST
    |--------------------------------------------------------------------------
    */

        $json = json_decode(
            file_get_contents('php://input'),
            true
        );

        if (!is_array($json)) {
            $json = [];
        }


        /*
    | Specific Client
    */

        $client_id = $json['client_id']
            ?? $this->input->get_post('client_id', true);


        /*
    | Escalation Status
    */

        $status = $json['status']
            ?? $this->input->get_post('status', true);


        /*
    | Pagination
    */

        $page = $json['page']
            ?? $this->input->get_post('page', true)
            ?? 1;


        $limit = $json['limit']
            ?? $this->input->get_post('limit', true)
            ?? 20;


        /*
    |--------------------------------------------------------------------------
    | 4. PAGINATION SETUP
    |--------------------------------------------------------------------------
    */

        $page = (
            is_numeric($page) &&
            $page > 0
        )
            ? (int)$page
            : 1;


        $limit = (
            is_numeric($limit) &&
            $limit > 0
        )
            ? (int)$limit
            : 20;


        /*
    | Maximum 100 records per page
    */

        if ($limit > 100) {
            $limit = 100;
        }


        $offset = ($page - 1) * $limit;


        /*
    |--------------------------------------------------------------------------
    | 5. USER VISIBILITY
    |--------------------------------------------------------------------------
    |
    | Admin:
    | role_id = 1
    |
    | Special Designations:
    | 45, 39, 76, 71, 72, 77, 128
    |
    | => ALL CLIENTS
    |
    | Other Users:
    | => Assigned Clients Only
    |
    |--------------------------------------------------------------------------
    */

        $all_client_designations = [
            45,
            39,
            76,
            71,
            72,
            77,
            128
        ];


        $can_view_all_clients = (
            $user_type === 1 ||
            in_array(
                $designation_id,
                $all_client_designations,
                true
            )
        );


        /*
    |--------------------------------------------------------------------------
    | 6. GET ASSIGNED CLIENTS FOR NORMAL USER
    |--------------------------------------------------------------------------
    */

        $assigned_client_ids = [];


        if (!$can_view_all_clients) {

            $assign_query = $this->db
                ->select('client_id')
                ->from('tbl_client_assign_team')
                ->where('user_id', $user_id)
                ->get();


            if (!$has_region_client_perm) {
                if (!$assign_query) {
                    echo json_encode([
                        'status'  => false,
                        'message' => 'Assigned client query failed',
                        'error'   => $this->db->error()
                    ]);
                    return;
                }

                $assign_team = $assign_query->result();
                if (!empty($assign_team)) {
                    foreach ($assign_team as $row) {
                        if (!empty($row->client_id)) {
                            $assigned_client_ids[] = (int)$row->client_id;
                        }
                    }
                }
            }


            /*
        | Remove duplicate client IDs
        */

            $assigned_client_ids = array_values(
                array_unique($assigned_client_ids)
            );
        }


        /*
    |--------------------------------------------------------------------------
    | 7. COMMON FILTER FUNCTION
    |--------------------------------------------------------------------------
    */

        $apply_filters = function () use (
            $can_view_all_clients,
            $assigned_client_ids,
            $client_id,
            $status
        ) {


            /*
        |--------------------------------------------------------------------------
        | CLIENT VISIBILITY
        |--------------------------------------------------------------------------
        */

            if (!$can_view_all_clients) {

                if (!empty($assigned_client_ids)) {

                    $this->db->where_in(
                        'e.client_id',
                        $assigned_client_ids
                    );
                } else {

                    /*
                | No assigned client
                | Force empty result
                */

                    $this->db->where(
                        'e.client_id',
                        0
                    );
                }
            }


            /*
        |--------------------------------------------------------------------------
        | SPECIFIC CLIENT FILTER
        |--------------------------------------------------------------------------
        */

            if (
                $client_id !== '' &&
                $client_id !== null &&
                is_numeric($client_id) &&
                (int)$client_id > 0
            ) {

                $this->db->where(
                    'e.client_id',
                    (int)$client_id
                );
            }


            /*
        |--------------------------------------------------------------------------
        | STATUS FILTER
        |--------------------------------------------------------------------------
        */

            if (!empty($status)) {

                $this->db->where(
                    'e.status',
                    $status
                );
            }
        };


        /*
    |--------------------------------------------------------------------------
    | 8. GET TOTAL RECORD COUNT
    |--------------------------------------------------------------------------
    */

        $this->db
            ->from('tbl_client_escalation e');


        $apply_filters();


        $totalRecords = $this->db
            ->count_all_results();


        /*
    |--------------------------------------------------------------------------
    | 9. MAIN ESCALATION QUERY
    |--------------------------------------------------------------------------
    */

        $this->db->select('
        e.*,
        c.name as client_name,
        c.client_sr_id as client_sr_id,
        c.mobile as client_phone,
        r.fullname as raised_by_name,
        a.fullname as assigned_to_name
    ');


        $this->db
            ->from('tbl_client_escalation e')
            ->join(
                'tbl_client c',
                'c.client_id = e.client_id',
                'left'
            )
            ->join(
                'tbl_account_details r',
                'r.user_id = e.raised_by',
                'left'
            )
            ->join(
                'tbl_account_details a',
                'a.user_id = e.assigned_to',
                'left'
            );


        /*
    |--------------------------------------------------------------------------
    | 10. APPLY FILTERS
    |--------------------------------------------------------------------------
    */

        $apply_filters();


        /*
    |--------------------------------------------------------------------------
    | 11. ORDER & PAGINATION
    |--------------------------------------------------------------------------
    */

        $this->db->order_by(
            'e.id',
            'DESC'
        );


        $this->db->limit(
            $limit,
            $offset
        );


        /*
    |--------------------------------------------------------------------------
    | 12. EXECUTE ESCALATION QUERY
    |--------------------------------------------------------------------------
    */

        $query = $this->db->get();


        if (!$query) {

            echo json_encode([
                'status'  => false,
                'message' => 'Escalation query failed',
                'error'   => $this->db->error()
            ]);

            return;
        }


        $results = $query->result();


        /*
    |--------------------------------------------------------------------------
    | 13. FETCH COMMENTS FOR ALL ESCALATIONS
    |--------------------------------------------------------------------------
    |
    | Ek-ek escalation par separate query nahi chalayenge.
    |
    | Current page ke saare escalation IDs collect karke
    | comments ek hi query me fetch honge.
    |
    |--------------------------------------------------------------------------
    */

        $comments_by_escalation = [];


        if (!empty($results)) {

            $escalation_ids = [];


            foreach ($results as $row) {

                if (!empty($row->id)) {

                    $escalation_ids[] =
                        (int)$row->id;
                }
            }


            /*
        | Remove duplicate IDs
        */

            $escalation_ids = array_values(
                array_unique($escalation_ids)
            );


            /*
        |--------------------------------------------------------------------------
        | COMMENTS QUERY
        |--------------------------------------------------------------------------
        */

            if (!empty($escalation_ids)) {

                $comments_query = $this->db
                    ->select('
                    ec.id,
                    ec.escalation_id,
                    ec.user_id,
                    ec.comment,
                    ec.created_at,
                    ad.fullname as user_name
                ')
                    ->from('tbl_client_escalation_comments ec')
                    ->join(
                        'tbl_account_details ad',
                        'ad.user_id = ec.user_id',
                        'left'
                    )
                    ->where_in(
                        'ec.escalation_id',
                        $escalation_ids
                    )
                    ->order_by(
                        'ec.id',
                        'ASC'
                    )
                    ->get();


                /*
            | Comments Query Error
            */

                if (!$comments_query) {

                    echo json_encode([
                        'status'  => false,
                        'message' => 'Escalation comments query failed',
                        'error'   => $this->db->error()
                    ]);

                    return;
                }


                $comment_results =
                    $comments_query->result();


                /*
            |--------------------------------------------------------------------------
            | GROUP COMMENTS BY ESCALATION ID
            |--------------------------------------------------------------------------
            */

                if (!empty($comment_results)) {

                    foreach ($comment_results as $comment) {

                        $escalation_id =
                            (int)$comment->escalation_id;


                        /*
                    | Create array if not exists
                    */

                        if (
                            !isset(
                                $comments_by_escalation[$escalation_id]
                            )
                        ) {

                            $comments_by_escalation[$escalation_id] = [];
                        }


                        /*
                    | Add Comment
                    */

                        $comments_by_escalation[$escalation_id][] = [

                            'id' =>
                            (int)$comment->id,


                            'escalation_id' =>
                            $escalation_id,


                            'user_id' =>
                            (int)$comment->user_id,


                            'user_name' =>
                            !empty($comment->user_name)
                                ? $comment->user_name
                                : '-',


                            'comment' =>
                            $comment->comment,


                            'created_at' =>
                            $comment->created_at
                        ];
                    }
                }
            }
        }


        /*
    |--------------------------------------------------------------------------
    | 14. FORMAT ESCALATION DATA
    |--------------------------------------------------------------------------
    */

        $data_output = [];


        if (!empty($results)) {

            foreach ($results as $row) {

                /*
            |--------------------------------------------------------------------------
            | CONVERT ESCALATION OBJECT TO ARRAY
            |--------------------------------------------------------------------------
            */

                $record = (array)$row;


                /*
            |--------------------------------------------------------------------------
            | FORMAT IDS
            |--------------------------------------------------------------------------
            */

                if (isset($record['id'])) {

                    $record['id'] =
                        (int)$record['id'];
                }


                if (isset($record['client_id'])) {

                    $record['client_id'] =
                        (int)$record['client_id'];
                }


                if (isset($record['raised_by'])) {

                    $record['raised_by'] =
                        (int)$record['raised_by'];
                }


                if (isset($record['assigned_to'])) {

                    $record['assigned_to'] =
                        (int)$record['assigned_to'];
                }


                /*
            |--------------------------------------------------------------------------
            | CLIENT DETAILS
            |--------------------------------------------------------------------------
            */

                $record['client_name'] =
                    !empty($row->client_name)
                    ? $row->client_name
                    : '-';


                $record['client_sr_id'] =
                    !empty($row->client_sr_id)
                    ? $row->client_sr_id
                    : '-';


                $record['client_phone'] =
                    !empty($row->client_phone)
                    ? $row->client_phone
                    : '';


                /*
            |--------------------------------------------------------------------------
            | RAISED BY USER
            |--------------------------------------------------------------------------
            */

                $record['raised_by_name'] =
                    !empty($row->raised_by_name)
                    ? $row->raised_by_name
                    : '-';


                /*
            |--------------------------------------------------------------------------
            | ASSIGNED TO USER
            |--------------------------------------------------------------------------
            */

                $record['assigned_to_name'] =
                    !empty($row->assigned_to_name)
                    ? $row->assigned_to_name
                    : '-';


                /*
            |--------------------------------------------------------------------------
            | GET COMMENTS FOR THIS ESCALATION
            |--------------------------------------------------------------------------
            */

                $current_escalation_id =
                    (int)$row->id;


                $comments = isset(
                    $comments_by_escalation[$current_escalation_id]
                )
                    ? $comments_by_escalation[$current_escalation_id]
                    : [];


                /*
            |--------------------------------------------------------------------------
            | ADD COMMENTS
            |--------------------------------------------------------------------------
            */

                $record['comments'] =
                    $comments;


                /*
            |--------------------------------------------------------------------------
            | TOTAL COMMENTS
            |--------------------------------------------------------------------------
            */

                $record['total_comments'] =
                    count($comments);


                /*
            |--------------------------------------------------------------------------
            | ADD RECORD
            |--------------------------------------------------------------------------
            */

                $data_output[] =
                    $record;
            }
        }


        /*
    |--------------------------------------------------------------------------
    | 15. PAGINATION
    |--------------------------------------------------------------------------
    */

        $total_pages = (
            $limit > 0
        )
            ? (int)ceil(
                $totalRecords / $limit
            )
            : 0;


        /*
    |--------------------------------------------------------------------------
    | 16. FINAL RESPONSE
    |--------------------------------------------------------------------------
    */

        echo json_encode([

            /*
        | Status
        */

            'status' =>
            true,


            'message' =>
            'Escalation list fetched successfully',


            /*
        |--------------------------------------------------------------------------
        | FILTERS
        |--------------------------------------------------------------------------
        */

            'filters' => [

                'client_id' => (
                    $client_id !== '' &&
                    $client_id !== null &&
                    is_numeric($client_id)
                )
                    ? (int)$client_id
                    : null,


                'status' =>
                !empty($status)
                    ? $status
                    : null
            ],


            /*
        |--------------------------------------------------------------------------
        | USER DEBUG
        |--------------------------------------------------------------------------
        | Production me remove kar sakte ho.
        */

            'user_debug' => [

                'user_id' =>
                $user_id,


                'role_id' =>
                $user_type,


                'designation_id' =>
                $designation_id,


                'can_view_all_clients' =>
                $can_view_all_clients,


                'assigned_client_ids' =>
                $can_view_all_clients
                    ? []
                    : $assigned_client_ids
            ],


            /*
        |--------------------------------------------------------------------------
        | PAGINATION
        |--------------------------------------------------------------------------
        */

            'page' =>
            $page,


            'limit' =>
            $limit,


            'total' =>
            (int)$totalRecords,


            'total_pages' =>
            $total_pages,


            'has_next_page' =>
            $page < $total_pages,


            'has_previous_page' =>
            $page > 1,


            /*
        |--------------------------------------------------------------------------
        | DATA
        |--------------------------------------------------------------------------
        */

            'data' =>
            $data_output
        ]);
    }


    /**
     * API: Save Escalation Reply
     * Endpoint: POST client/save_escalation_reply
     *
     * Payload:
     * {
     *     "escalation_id": 13,
     *     "comment": "Test Reply"
     * }
     */
    public function save_escalation_reply()
    {
        header('Content-Type: application/json');

        $this->load->helper('api_helper');


        /*
    |--------------------------------------------------------------------------
    | 1. VALIDATE API TOKEN
    |--------------------------------------------------------------------------
    */

        $user = validate_api_token();

        if (empty($user) || empty($user->user_id)) {

            echo json_encode([
                'status'  => false,
                'message' => 'Invalid API token'
            ]);

            return;
        }

        $user_id = (int)$user->user_id;


        /*
    |--------------------------------------------------------------------------
    | 2. READ INPUT
    |--------------------------------------------------------------------------
    | Supports JSON + normal POST
    |--------------------------------------------------------------------------
    */

        $json = json_decode(
            file_get_contents('php://input'),
            true
        );

        if (!is_array($json)) {
            $json = [];
        }


        $escalation_id = $json['escalation_id']
            ?? $this->input->post('escalation_id', true);


        $comment = $json['comment']
            ?? $this->input->post('comment', true);


        /*
    |--------------------------------------------------------------------------
    | 3. VALIDATE ESCALATION ID
    |--------------------------------------------------------------------------
    */

        if (
            empty($escalation_id) ||
            !is_numeric($escalation_id) ||
            (int)$escalation_id <= 0
        ) {

            echo json_encode([
                'status'  => false,
                'message' => 'Valid escalation_id is required'
            ]);

            return;
        }

        $escalation_id = (int)$escalation_id;


        /*
    |--------------------------------------------------------------------------
    | 4. VALIDATE COMMENT
    |--------------------------------------------------------------------------
    */

        $comment = trim((string)$comment);

        if ($comment === '') {

            echo json_encode([
                'status'  => false,
                'message' => 'Comment is required'
            ]);

            return;
        }


        /*
    |--------------------------------------------------------------------------
    | 5. GET USER ROLE & DESIGNATION
    |--------------------------------------------------------------------------
    */

        $user_info = $this->db
            ->where('user_id', $user_id)
            ->get('tbl_users')
            ->row();


        $account_details = $this->db
            ->where('user_id', $user_id)
            ->get('tbl_account_details')
            ->row();


        $user_type = !empty($user_info)
            ? (int)$user_info->role_id
            : 0;


        $designation_id = !empty($account_details)
            ? (int)$account_details->designations_id
            : 0;


        /*
    |--------------------------------------------------------------------------
    | 6. CHECK ESCALATION EXISTS
    |--------------------------------------------------------------------------
    */

        $escalation = $this->db
            ->where('id', $escalation_id)
            ->get('tbl_client_escalation')
            ->row();


        if (empty($escalation)) {

            echo json_encode([
                'status'  => false,
                'message' => 'Escalation not found'
            ]);

            return;
        }


        /*
    |--------------------------------------------------------------------------
    | 7. USER PERMISSION
    |--------------------------------------------------------------------------
    |
    | Admin / Special Designations:
    | Can access all clients
    |
    | Normal User:
    | Can reply only if escalation belongs to an assigned client
    |
    |--------------------------------------------------------------------------
    */

        $all_client_designations = [
            45,
            39,
            76,
            71,
            72,
            77,
            128
        ];


        $can_view_all_clients = (
            $user_type === 1 ||
            in_array(
                $designation_id,
                $all_client_designations,
                true
            )
        );


        /*
    |--------------------------------------------------------------------------
    | 8. CHECK CLIENT ASSIGNMENT FOR NORMAL USER
    |--------------------------------------------------------------------------
    */

        if (!$can_view_all_clients) {

            $client_assigned = $this->db
                ->where(
                    'client_id',
                    $escalation->client_id
                )
                ->where(
                    'user_id',
                    $user_id
                )
                ->get(
                    'tbl_client_assign_team'
                )
                ->row();


            if (empty($client_assigned)) {

                echo json_encode([
                    'status'  => false,
                    'message' => 'You do not have permission to reply to this escalation'
                ]);

                return;
            }
        }


        /*
    |--------------------------------------------------------------------------
    | 9. START TRANSACTION
    |--------------------------------------------------------------------------
    */

        $this->db->trans_begin();


        /*
    |--------------------------------------------------------------------------
    | 10. INSERT COMMENT / REPLY
    |--------------------------------------------------------------------------
    */

        $comment_data = [

            'escalation_id' =>
            $escalation_id,

            'user_id' =>
            $user_id,

            'comment' =>
            $comment,

            'created_at' =>
            date('Y-m-d H:i:s')
        ];


        $insert = $this->db->insert(
            'tbl_client_escalation_comments',
            $comment_data
        );


        if (!$insert) {

            $error = $this->db->error();

            $this->db->trans_rollback();

            echo json_encode([
                'status'  => false,
                'message' => 'Failed to save escalation reply',
                'error'   => $error
            ]);

            return;
        }


        /*
    |--------------------------------------------------------------------------
    | GET COMMENT ID
    |--------------------------------------------------------------------------
    */

        $comment_id =
            (int)$this->db->insert_id();


        /*
    |--------------------------------------------------------------------------
    | 11. UPDATE ESCALATION STATUS
    |--------------------------------------------------------------------------
    */

        $update = $this->db
            ->where(
                'id',
                $escalation_id
            )
            ->update(
                'tbl_client_escalation',
                [
                    'status' => 'Replied'
                ]
            );


        if (!$update) {

            $error = $this->db->error();

            $this->db->trans_rollback();

            echo json_encode([
                'status'  => false,
                'message' => 'Reply saved but escalation status update failed',
                'error'   => $error
            ]);

            return;
        }


        /*
    |--------------------------------------------------------------------------
    | 12. CHECK TRANSACTION
    |--------------------------------------------------------------------------
    */

        if ($this->db->trans_status() === false) {

            $this->db->trans_rollback();

            echo json_encode([
                'status'  => false,
                'message' => 'Failed to save escalation reply'
            ]);

            return;
        }


        $this->db->trans_commit();


        /*
    |--------------------------------------------------------------------------
    | 13. GET USER NAME
    |--------------------------------------------------------------------------
    */

        $reply_user = $this->db
            ->select('fullname')
            ->where(
                'user_id',
                $user_id
            )
            ->get(
                'tbl_account_details'
            )
            ->row();


        $user_name = !empty($reply_user->fullname)
            ? $reply_user->fullname
            : '-';


        /*
    |--------------------------------------------------------------------------
    | 14. SUCCESS RESPONSE
    |--------------------------------------------------------------------------
    */

        echo json_encode([

            'status' =>
            true,

            'message' =>
            'Escalation reply saved successfully',

            'data' => [

                'id' =>
                $comment_id,

                'escalation_id' =>
                $escalation_id,

                'user_id' =>
                $user_id,

                'user_name' =>
                $user_name,

                'comment' =>
                $comment,

                'escalation_status' =>
                'Replied',

                'created_at' =>
                $comment_data['created_at']
            ]
        ]);
    }



    /**
     * API: Get Final Validation Design List
     * Endpoint: POST client/final_validation_design
     *
     * Optional Payload:
     * {
     *     "client_id": 123,
     *     "design_style": "Post Validation Design",
     *     "status": "Approved",
     *     "page": 1,
     *     "limit": 20
     * }
     */
    public function final_validation_design()
    {
        header('Content-Type: application/json');

        $this->load->helper('api_helper');


        /*
    |--------------------------------------------------------------------------
    | 1. VALIDATE API TOKEN
    |--------------------------------------------------------------------------
    */

        $user = validate_api_token();

        if (empty($user) || empty($user->user_id)) {

            echo json_encode([
                'status'  => false,
                'message' => 'Invalid API token'
            ]);

            return;
        }

        $user_id = (int)$user->user_id;


        /*
    |--------------------------------------------------------------------------
    | 2. GET USER ROLE & DESIGNATION
    |--------------------------------------------------------------------------
    */

        $user_info = $this->db
            ->where('user_id', $user_id)
            ->get('tbl_users')
            ->row();


        $account_details = $this->db
            ->where('user_id', $user_id)
            ->get('tbl_account_details')
            ->row();


        $user_type = !empty($user_info)
            ? (int)$user_info->role_id
            : 0;


        $designation_id = !empty($account_details)
            ? (int)$account_details->designations_id
            : 0;


        /*
    |--------------------------------------------------------------------------
    | 3. READ INPUT
    |--------------------------------------------------------------------------
    | Supports JSON / GET / POST
    |--------------------------------------------------------------------------
    */

        $json = json_decode(
            file_get_contents('php://input'),
            true
        );

        if (!is_array($json)) {
            $json = [];
        }


        /*
    | Client Filter
    */

        $client_id = $json['client_id']
            ?? $this->input->get_post('client_id', true);


        /*
    | Design Style Filter
    */

        $design_style = $json['design_style']
            ?? $this->input->get_post('design_style', true);


        /*
    | Status Filter
    */

        $status = $json['status']
            ?? $this->input->get_post('status', true);


        /*
    | Pagination
    */

        $page = $json['page']
            ?? $this->input->get_post('page', true)
            ?? 1;


        $limit = $json['limit']
            ?? $this->input->get_post('limit', true)
            ?? 20;


        /*
    |--------------------------------------------------------------------------
    | 4. PAGINATION SETUP
    |--------------------------------------------------------------------------
    */

        $page = (
            is_numeric($page) &&
            $page > 0
        )
            ? (int)$page
            : 1;


        $limit = (
            is_numeric($limit) &&
            $limit > 0
        )
            ? (int)$limit
            : 20;


        /*
    | Maximum 100 records per request
    */

        if ($limit > 100) {
            $limit = 100;
        }


        $offset = ($page - 1) * $limit;


        /*
    |--------------------------------------------------------------------------
    | 5. USER VISIBILITY
    |--------------------------------------------------------------------------
    |
    | Admin:
    | role_id = 1
    |
    | Special Designations:
    | 45, 39, 76, 71, 72, 77, 128
    |
    | => ALL CLIENTS
    |
    | Normal Users:
    | => Assigned Clients Only
    |--------------------------------------------------------------------------
    */

        $all_client_designations = [
            45,
            39,
            76,
            71,
            72,
            77,
            128
        ];


        $can_view_all_clients = (
            $user_type === 1 ||
            in_array(
                $designation_id,
                $all_client_designations,
                true
            )
        );


        /*
    |--------------------------------------------------------------------------
    | 6. GET ASSIGNED CLIENTS FOR NORMAL USER
    |--------------------------------------------------------------------------
    */

        $assigned_client_ids = [];


        if (!$can_view_all_clients) {

            $assign_query = $this->db
                ->select('client_id')
                ->from('tbl_client_assign_team')
                ->where('user_id', $user_id)
                ->get();


            if (!$has_region_client_perm) {
                if (!$assign_query) {
                    echo json_encode([
                        'status'  => false,
                        'message' => 'Assigned client query failed',
                        'error'   => $this->db->error()
                    ]);
                    return;
                }

                $assign_team = $assign_query->result();
                if (!empty($assign_team)) {
                    foreach ($assign_team as $row) {
                        if (!empty($row->client_id)) {
                            $assigned_client_ids[] = (int)$row->client_id;
                        }
                    }
                }
            }


            $assigned_client_ids = array_values(
                array_unique($assigned_client_ids)
            );
        }


        /*
    |--------------------------------------------------------------------------
    | 7. COMMON FILTER FUNCTION
    |--------------------------------------------------------------------------
    */

        $apply_filters = function () use (
            $can_view_all_clients,
            $assigned_client_ids,
            $client_id,
            $design_style,
            $status
        ) {


            /*
        |--------------------------------------------------------------------------
        | FINAL DESIGN ONLY
        |--------------------------------------------------------------------------
        */

            $this->db->where(
                'd.is_final',
                1
            );


            /*
        |--------------------------------------------------------------------------
        | MODULAR DESIGN ONLY
        |--------------------------------------------------------------------------
        */

            $this->db->where(
                'd.design_type',
                'Modular Design'
            );


            /*
        |--------------------------------------------------------------------------
        | CLIENT VISIBILITY
        |--------------------------------------------------------------------------
        */

            if (!$can_view_all_clients) {

                /*
            | Normal user:
            | Assigned clients only
            */

                if (!empty($assigned_client_ids)) {

                    $this->db->where_in(
                        'd.client_id',
                        $assigned_client_ids
                    );
                } else {

                    /*
                | No assigned client
                | Force empty result
                */

                    $this->db->where(
                        'd.client_id',
                        0
                    );
                }
            }


            /*
        |--------------------------------------------------------------------------
        | SPECIFIC CLIENT FILTER
        |--------------------------------------------------------------------------
        |
        | client_id diya hai:
        | Sirf us client ka Final Validation Design
        |
        */

            if (
                $client_id !== '' &&
                $client_id !== null &&
                is_numeric($client_id) &&
                (int)$client_id > 0
            ) {

                $this->db->where(
                    'd.client_id',
                    (int)$client_id
                );
            }


            /*
        |--------------------------------------------------------------------------
        | DESIGN STYLE FILTER
        |--------------------------------------------------------------------------
        */

            if (!empty($design_style)) {

                $this->db->where(
                    'd.design_style',
                    $design_style
                );
            } else {

                /*
            | Same as existing function
            */

                $this->db->where_in(
                    'd.design_style',
                    [
                        'Pre Validation Design',
                        'Post Validation Design'
                    ]
                );
            }


            /*
        |--------------------------------------------------------------------------
        | STATUS FILTER
        |--------------------------------------------------------------------------
        */

            if (!empty($status)) {

                $this->db->where(
                    'd.status',
                    $status
                );
            }
        };


        /*
    |--------------------------------------------------------------------------
    | 8. TOTAL RECORD COUNT
    |--------------------------------------------------------------------------
    */

        $this->db
            ->from('tbl_client_two_d_design d');


        $apply_filters();


        $totalRecords = $this->db
            ->count_all_results();


        /*
    |--------------------------------------------------------------------------
    | 9. MAIN FINAL VALIDATION DESIGN QUERY
    |--------------------------------------------------------------------------
    */

        $this->db->select('
        d.id as design_id,
        d.client_id,
        d.design_type,
        d.design_style,
        d.is_final,
        d.status,
        d.remark,
        d.created_date,
        d.uploaded_by,
        d.upload_file,
        d.upload_url,
        a.fullname as uploaded_by_name,
        c.name as client_name,
        c.client_sr_id
    ');


        $this->db
            ->from('tbl_client_two_d_design d')
            ->join(
                'tbl_account_details a',
                'a.user_id = d.uploaded_by',
                'left'
            )
            ->join(
                'tbl_client c',
                'c.client_id = d.client_id',
                'left'
            );


        /*
    |--------------------------------------------------------------------------
    | 10. APPLY FILTERS
    |--------------------------------------------------------------------------
    */

        $apply_filters();


        /*
    |--------------------------------------------------------------------------
    | 11. ORDER & PAGINATION
    |--------------------------------------------------------------------------
    */

        $this->db->order_by(
            'd.id',
            'DESC'
        );


        $this->db->limit(
            $limit,
            $offset
        );


        /*
    |--------------------------------------------------------------------------
    | 12. EXECUTE QUERY
    |--------------------------------------------------------------------------
    */

        $query = $this->db->get();


        if (!$query) {

            echo json_encode([
                'status'  => false,
                'message' => 'Final Validation Design query failed',
                'error'   => $this->db->error()
            ]);

            return;
        }


        $results = $query->result();


        /*
    |--------------------------------------------------------------------------
    | 13. FORMAT RESPONSE DATA
    |--------------------------------------------------------------------------
    */

        $data_output = [];


        /*
    |--------------------------------------------------------------------------
    | PUBLIC UPLOAD URL
    |--------------------------------------------------------------------------
    |
    | DB upload_file:
    |
    | [
    |   {
    |      "fileName": "1783409478_6a4cab464cf9e.pdf",
    |      ...
    |   }
    | ]
    |
    | API:
    |
    | https://crm.hcinterior.in/uploads/1783409478_6a4cab464cf9e.pdf
    |--------------------------------------------------------------------------
    */

        $upload_base_url =
            'https://crm.hcinterior.in/uploads/';


        if (!empty($results)) {

            foreach ($results as $row) {


                /*
            |--------------------------------------------------------------------------
            | PROCESS UPLOAD FILE
            |--------------------------------------------------------------------------
            |
            | IMPORTANT:
            | path / fullPath use nahi hoga.
            | ONLY fileName use hoga.
            |
            |--------------------------------------------------------------------------
            */

                $upload_files = [];


                if (!empty($row->upload_file)) {

                    $decoded_files = json_decode(
                        $row->upload_file,
                        true
                    );


                    if (is_array($decoded_files)) {

                        foreach ($decoded_files as $file) {

                            if (
                                is_array($file) &&
                                !empty($file['fileName'])
                            ) {

                                $file_name = basename(
                                    $file['fileName']
                                );


                                $upload_files[] =
                                    $upload_base_url .
                                    rawurlencode($file_name);
                            }
                        }
                    }
                }


                /*
            |--------------------------------------------------------------------------
            | BUILD RESPONSE
            |--------------------------------------------------------------------------
            */

                $data_output[] = [

                    'design_id' =>
                    (int)$row->design_id,


                    'client_id' =>
                    (int)$row->client_id,


                    'client_sr_id' =>
                    !empty($row->client_sr_id)
                        ? $row->client_sr_id
                        : '-',


                    'client_name' =>
                    !empty($row->client_name)
                        ? $row->client_name
                        : '-',


                    'design_type' =>
                    $row->design_type,


                    'design_style' =>
                    $row->design_style,


                    /*
                | Always 1 for this API
                */

                    'is_final' =>
                    (int)$row->is_final,


                    'status' =>
                    $row->status,


                    'remark' =>
                    !empty($row->remark)
                        ? $row->remark
                        : '',


                    'uploaded_by' =>
                    (int)$row->uploaded_by,


                    'uploaded_by_name' =>
                    !empty($row->uploaded_by_name)
                        ? $row->uploaded_by_name
                        : '-',


                    'created_at' =>
                    $row->created_date,


                    /*
                |--------------------------------------------------------------------------
                | UPLOADED FILES
                |--------------------------------------------------------------------------
                */

                    'upload_file' =>
                    $upload_files,


                    /*
                |--------------------------------------------------------------------------
                | GOOGLE DRIVE / EXTERNAL URL
                |--------------------------------------------------------------------------
                */

                    'upload_url' =>
                    !empty($row->upload_url)
                        ? $row->upload_url
                        : ''
                ];
            }
        }


        /*
    |--------------------------------------------------------------------------
    | 14. PAGINATION
    |--------------------------------------------------------------------------
    */

        $total_pages = (
            $limit > 0
        )
            ? (int)ceil(
                $totalRecords / $limit
            )
            : 0;


        /*
    |--------------------------------------------------------------------------
    | 15. FINAL RESPONSE
    |--------------------------------------------------------------------------
    */

        echo json_encode([

            'status' =>
            true,


            'message' =>
            'Final Validation Design list fetched successfully',


            /*
        |--------------------------------------------------------------------------
        | FILTERS
        |--------------------------------------------------------------------------
        */

            'filters' => [

                'client_id' => (
                    $client_id !== '' &&
                    $client_id !== null &&
                    is_numeric($client_id)
                )
                    ? (int)$client_id
                    : null,


                'design_style' =>
                !empty($design_style)
                    ? $design_style
                    : null,


                /*
            | This API always returns final designs
            */

                'is_final' =>
                1,


                'status' =>
                !empty($status)
                    ? $status
                    : null
            ],


            /*
        |--------------------------------------------------------------------------
        | USER DEBUG
        |--------------------------------------------------------------------------
        | Production me remove kar sakte ho.
        */

            'user_debug' => [

                'user_id' =>
                $user_id,


                'role_id' =>
                $user_type,


                'designation_id' =>
                $designation_id,


                'can_view_all_clients' =>
                $can_view_all_clients,


                'assigned_client_ids' =>
                $can_view_all_clients
                    ? []
                    : $assigned_client_ids
            ],


            /*
        |--------------------------------------------------------------------------
        | PAGINATION
        |--------------------------------------------------------------------------
        */

            'page' =>
            $page,


            'limit' =>
            $limit,


            'total' =>
            (int)$totalRecords,


            'total_pages' =>
            $total_pages,


            'has_next_page' =>
            $page < $total_pages,


            'has_previous_page' =>
            $page > 1,


            /*
        |--------------------------------------------------------------------------
        | DATA
        |--------------------------------------------------------------------------
        */

            'data' =>
            $data_output
        ]);
    }


    /**
     * API: Get MOM / Checklist List
     * Endpoint: POST client/mom_checklist
     *
     * Optional Payload:
     * {
     *     "client_id": 123,
     *     "status": "Approved",
     *     "start_date": "2026-08-01",
     *     "end_date": "2026-08-31",
     *     "page": 1,
     *     "limit": 20
     * }
     */
    public function mom_checklist()
    {
        header('Content-Type: application/json');

        $this->load->helper('api_helper');


        /*
    |--------------------------------------------------------------------------
    | 1. VALIDATE API TOKEN
    |--------------------------------------------------------------------------
    */

        $user = validate_api_token();

        if (empty($user) || empty($user->user_id)) {

            echo json_encode([
                'status'  => false,
                'message' => 'Invalid API token'
            ]);

            return;
        }

        $user_id = (int)$user->user_id;


        /*
    |--------------------------------------------------------------------------
    | 2. GET USER ROLE & DESIGNATION
    |--------------------------------------------------------------------------
    */

        $user_info = $this->db
            ->where('user_id', $user_id)
            ->get('tbl_users')
            ->row();


        $account_details = $this->db
            ->where('user_id', $user_id)
            ->get('tbl_account_details')
            ->row();


        $user_type = !empty($user_info)
            ? (int)$user_info->role_id
            : 0;


        $designation_id = !empty($account_details)
            ? (int)$account_details->designations_id
            : 0;


        /*
    |--------------------------------------------------------------------------
    | 3. READ INPUT
    |--------------------------------------------------------------------------
    | Supports:
    | JSON
    | POST
    | GET
    |--------------------------------------------------------------------------
    */

        $json = json_decode(
            file_get_contents('php://input'),
            true
        );

        if (!is_array($json)) {
            $json = [];
        }


        /*
    | Client Filter
    */

        $client_id = $json['client_id']
            ?? $this->input->get_post('client_id', true);


        /*
    | Status Filter
    */

        $status = $json['status']
            ?? $this->input->get_post('status', true);


        /*
    | Start Date
    */

        $start_date = $json['start_date']
            ?? $this->input->get_post('start_date', true);


        /*
    | End Date
    */

        $end_date = $json['end_date']
            ?? $this->input->get_post('end_date', true);


        /*
    | Pagination
    */

        $page = $json['page']
            ?? $this->input->get_post('page', true)
            ?? 1;


        $limit = $json['limit']
            ?? $this->input->get_post('limit', true)
            ?? 20;


        /*
    |--------------------------------------------------------------------------
    | 4. PAGINATION SETUP
    |--------------------------------------------------------------------------
    */

        $page = (
            is_numeric($page) &&
            $page > 0
        )
            ? (int)$page
            : 1;


        $limit = (
            is_numeric($limit) &&
            $limit > 0
        )
            ? (int)$limit
            : 20;


        /*
    | Maximum 100 records per request
    */

        if ($limit > 100) {
            $limit = 100;
        }


        $offset = ($page - 1) * $limit;


        /*
    |--------------------------------------------------------------------------
    | 5. OPERATION PERMISSION & CLIENT SCOPE
    |--------------------------------------------------------------------------
    */

        $this->load->helper('permission_helper');
        $has_mom_perm = (
            $user_type === 1 ||
            check_permission('tab_mom_checklist_list', $user_id) ||
            check_permission('mom_only_view', $user_id) ||
            check_permission('mom_edit', $user_id)
        );
        if (!$has_mom_perm) {
            echo json_encode([
                'status'  => false,
                'message' => 'Permission denied for MoM / Checklist.'
            ]);
            return;
        }

        $all_client_designations = [
            45,
            39,
            76,
            71,
            72,
            77,
            128
        ];

        $has_all_client_perm    = check_permission('all_client_list', $user_id);
        $has_region_client_perm = check_permission('region_wise_client', $user_id);
        $has_only_assigned_perm = check_permission('only_assigned_client', $user_id);

        $can_view_all_clients = (
            $user_type === 1 ||
            $has_all_client_perm ||
            (!$has_region_client_perm && !$has_only_assigned_perm && in_array(
                $designation_id,
                $all_client_designations,
                true
            ))
        );


        /*
    |--------------------------------------------------------------------------
    | 6. GET ACCESSIBLE CLIENTS FOR SCOPED USER
    |--------------------------------------------------------------------------
    */

        $assigned_client_ids = [];


        if (!$can_view_all_clients) {

            if ($has_region_client_perm) {
                $user_acc_row = $this->db->select('user_region')->where('user_id', $user_id)->get('tbl_account_details')->row();
                $user_region_str = !empty($user_acc_row->user_region) ? trim($user_acc_row->user_region) : '';
                $u_regs = array_filter(array_map('trim', explode(',', $user_region_str)));
                if (!empty($u_regs)) {
                    $r_leads = $this->db->select('leads_id')->where_in('region', $u_regs)->get('tbl_leads')->result_array();
                    $r_lids = !empty($r_leads) ? array_column($r_leads, 'leads_id') : [];
                    $this->db->select('client_id')->from('tbl_client')->group_start();
                    if (!empty($r_lids)) {
                        $this->db->where_in('leads_id', $r_lids);
                        $this->db->or_group_start()
                            ->group_start()->where('leads_id IS NULL', null, false)->or_where('leads_id', 0)->group_end()
                            ->where_in('lead_region', $u_regs)
                            ->group_end();
                    } else {
                        $this->db->group_start()->where('leads_id IS NULL', null, false)->or_where('leads_id', 0)->group_end()
                            ->where_in('lead_region', $u_regs);
                    }
                    $this->db->group_end();
                    $r_clients = $this->db->get()->result_array();
                    $assigned_client_ids = !empty($r_clients) ? array_values(array_unique(array_map('intval', array_column($r_clients, 'client_id')))) : [0];
                } else {
                    $assigned_client_ids = [0];
                }
                $assign_query = null;
            } else {
                $assign_query = $this->db
                    ->select('client_id')
                    ->from('tbl_client_assign_team')
                    ->where('user_id', $user_id)
                    ->get();
            }


            /*
        | Assignment Query Error
        */

            if (!$has_region_client_perm) {
                if (!$assign_query) {
                    echo json_encode([
                        'status'  => false,
                        'message' => 'Assigned client query failed',
                        'error'   => $this->db->error()
                    ]);
                    return;
                }

                $assign_team = $assign_query->result();
                if (!empty($assign_team)) {
                    foreach ($assign_team as $row) {
                        if (!empty($row->client_id)) {
                            $assigned_client_ids[] = (int)$row->client_id;
                        }
                    }
                }
            }


            /*
        | Remove duplicate client IDs
        */

            $assigned_client_ids = array_values(
                array_unique($assigned_client_ids)
            );
        }


        /*
    |--------------------------------------------------------------------------
    | 7. COMMON FILTER FUNCTION
    |--------------------------------------------------------------------------
    */

        $apply_filters = function () use (
            $can_view_all_clients,
            $assigned_client_ids,
            $client_id,
            $status,
            $start_date,
            $end_date
        ) {


            /*
        |--------------------------------------------------------------------------
        | CLIENT VISIBILITY
        |--------------------------------------------------------------------------
        */

            if (!$can_view_all_clients) {

                /*
            | Normal user
            | Assigned clients only
            */

                if (!empty($assigned_client_ids)) {

                    $this->db->where_in(
                        'm.client_id',
                        $assigned_client_ids
                    );
                } else {

                    /*
                | User has no assigned client
                | Force empty result
                */

                    $this->db->where(
                        'm.client_id',
                        0
                    );
                }
            }


            /*
        |--------------------------------------------------------------------------
        | SPECIFIC CLIENT FILTER
        |--------------------------------------------------------------------------
        |
        | client_id diya hai:
        | Sirf us client ka MOM data
        |
        | Normal user ke case me assignment restriction
        | bhi automatically apply rahegi.
        |
        */

            if (
                $client_id !== '' &&
                $client_id !== null &&
                is_numeric($client_id) &&
                (int)$client_id > 0
            ) {

                $this->db->where(
                    'm.client_id',
                    (int)$client_id
                );
            }


            /*
        |--------------------------------------------------------------------------
        | STATUS FILTER
        |--------------------------------------------------------------------------
        */

            if (!empty($status)) {

                $this->db->where(
                    'm.status',
                    $status
                );
            }


            /*
        |--------------------------------------------------------------------------
        | DATE RANGE FILTER
        |--------------------------------------------------------------------------
        */

            if (
                !empty($start_date) &&
                !empty($end_date)
            ) {

                $this->db->where(
                    'DATE(m.created_date) >=',
                    $start_date
                );

                $this->db->where(
                    'DATE(m.created_date) <=',
                    $end_date
                );
            } elseif (!empty($start_date)) {

                /*
            | Start Date Only
            */

                $this->db->where(
                    'DATE(m.created_date) >=',
                    $start_date
                );
            } elseif (!empty($end_date)) {

                /*
            | End Date Only
            */

                $this->db->where(
                    'DATE(m.created_date) <=',
                    $end_date
                );
            }
        };


        /*
    |--------------------------------------------------------------------------
    | 8. GET TOTAL RECORD COUNT
    |--------------------------------------------------------------------------
    */

        $this->db
            ->from('tbl_client_mom m');


        $apply_filters();


        $totalRecords = $this->db
            ->count_all_results();


        /*
    |--------------------------------------------------------------------------
    | 9. MAIN MOM / CHECKLIST QUERY
    |--------------------------------------------------------------------------
    */

        $this->db->select('
        m.*,
        c.name as client_name,
        c.client_sr_id as client_sr_id
    ');


        $this->db
            ->from('tbl_client_mom m')
            ->join(
                'tbl_client c',
                'c.client_id = m.client_id',
                'left'
            );


        /*
    |--------------------------------------------------------------------------
    | 10. APPLY FILTERS
    |--------------------------------------------------------------------------
    */

        $apply_filters();


        /*
    |--------------------------------------------------------------------------
    | 11. ORDER & PAGINATION
    |--------------------------------------------------------------------------
    */

        $this->db->order_by(
            'm.id',
            'DESC'
        );


        $this->db->limit(
            $limit,
            $offset
        );


        /*
    |--------------------------------------------------------------------------
    | 12. EXECUTE QUERY
    |--------------------------------------------------------------------------
    */

        $query = $this->db->get();


        if (!$query) {

            echo json_encode([
                'status'  => false,
                'message' => 'MOM / Checklist query failed',
                'error'   => $this->db->error()
            ]);

            return;
        }


        $results = $query->result();


        /*
    |--------------------------------------------------------------------------
    | 13. FORMAT RESPONSE DATA
    |--------------------------------------------------------------------------
    |
    | m.* return kar rahe hain because MOM table ke saare
    | existing columns API me available rahenge.
    |
    |--------------------------------------------------------------------------
    */

        $data_output = [];


        if (!empty($results)) {

            foreach ($results as $row) {

                /*
            | Convert object into array
            */

                $record = (array)$row;


                /*
            |--------------------------------------------------------------------------
            | FORMAT IDS
            |--------------------------------------------------------------------------
            */

                if (isset($record['id'])) {

                    $record['id'] =
                        (int)$record['id'];
                }


                if (isset($record['client_id'])) {

                    $record['client_id'] =
                        (int)$record['client_id'];
                }


                /*
            |--------------------------------------------------------------------------
            | CLIENT DETAILS
            |--------------------------------------------------------------------------
            */

                $record['client_name'] =
                    !empty($row->client_name)
                    ? $row->client_name
                    : '-';


                $record['client_sr_id'] =
                    !empty($row->client_sr_id)
                    ? $row->client_sr_id
                    : '-';

                $parsed_files = [];
                $file_urls = [];
                if (!empty($row->upload_file)) {
                    $decoded = json_decode($row->upload_file, true);
                    if (is_array($decoded)) {
                        foreach ($decoded as $f) {
                            if (is_array($f) && !empty($f['path'])) {
                                $fullUrl = base_url(ltrim((string)$f['path'], '/'));
                                $parsed_files[] = [
                                    'fileName' => (string)($f['fileName'] ?? basename((string)$f['path'])),
                                    'url'      => $fullUrl,
                                    'is_image' => !empty($f['is_image']) ? 1 : 0,
                                    'size'     => $f['size'] ?? null,
                                ];
                                $file_urls[] = $fullUrl;
                            }
                        }
                    }
                }
                $record['files'] = $parsed_files;
                $record['file_urls'] = $file_urls;


                /*
            |--------------------------------------------------------------------------
            | ADD RECORD
            |--------------------------------------------------------------------------
            */

                $data_output[] =
                    $record;
            }
        }


        /*
    |--------------------------------------------------------------------------
    | 14. PAGINATION
    |--------------------------------------------------------------------------
    */

        $total_pages = (
            $limit > 0
        )
            ? (int)ceil(
                $totalRecords / $limit
            )
            : 0;


        /*
    |--------------------------------------------------------------------------
    | 15. FINAL RESPONSE
    |--------------------------------------------------------------------------
    */

        echo json_encode([

            /*
        | API Status
        */

            'status' =>
            true,


            'message' =>
            'MOM / Checklist list fetched successfully',


            /*
        |--------------------------------------------------------------------------
        | APPLIED FILTERS
        |--------------------------------------------------------------------------
        */

            'filters' => [

                'client_id' => (
                    $client_id !== '' &&
                    $client_id !== null &&
                    is_numeric($client_id)
                )
                    ? (int)$client_id
                    : null,


                'status' =>
                !empty($status)
                    ? $status
                    : null,


                'start_date' =>
                !empty($start_date)
                    ? $start_date
                    : null,


                'end_date' =>
                !empty($end_date)
                    ? $end_date
                    : null
            ],


            /*
        |--------------------------------------------------------------------------
        | USER DEBUG
        |--------------------------------------------------------------------------
        | Production me remove kar sakte ho.
        */

            'user_debug' => [

                'user_id' =>
                $user_id,


                'role_id' =>
                $user_type,


                'designation_id' =>
                $designation_id,


                'can_view_all_clients' =>
                $can_view_all_clients,


                'assigned_client_ids' =>
                $can_view_all_clients
                    ? []
                    : $assigned_client_ids
            ],


            /*
        |--------------------------------------------------------------------------
        | PAGINATION
        |--------------------------------------------------------------------------
        */

            'page' =>
            $page,


            'limit' =>
            $limit,


            'total' =>
            (int)$totalRecords,


            'total_pages' =>
            $total_pages,


            'has_next_page' =>
            $page < $total_pages,


            'has_previous_page' =>
            $page > 1,


            /*
        |--------------------------------------------------------------------------
        | MOM DATA
        |--------------------------------------------------------------------------
        */

            'data' =>
            $data_output
        ]);
    }


    /**
     * API: Get On Site Purchase Request List
     * Endpoint: POST client/on_site_purchase_list
     *
     * Optional Payload:
     * {
     *     "client_id": 123,
     *     "status": "Approved",
     *     "start_date": "2026-08-01",
     *     "end_date": "2026-08-31",
     *     "page": 1,
     *     "limit": 20
     * }
     */
    public function on_site_purchase_list()
    {
        header('Content-Type: application/json');

        $this->load->helper('api_helper');


        /*
    |--------------------------------------------------------------------------
    | 1. VALIDATE API TOKEN
    |--------------------------------------------------------------------------
    */

        $user = validate_api_token();

        if (empty($user) || empty($user->user_id)) {

            echo json_encode([
                'status'  => false,
                'message' => 'Invalid API token'
            ]);

            return;
        }

        $user_id = (int)$user->user_id;


        /*
    |--------------------------------------------------------------------------
    | 2. GET USER ROLE & DESIGNATION
    |--------------------------------------------------------------------------
    */

        $user_info = $this->db
            ->where('user_id', $user_id)
            ->get('tbl_users')
            ->row();

        $account_details = $this->db
            ->where('user_id', $user_id)
            ->get('tbl_account_details')
            ->row();


        $user_type = !empty($user_info)
            ? (int)$user_info->role_id
            : 0;

        $designation_id = !empty($account_details)
            ? (int)$account_details->designations_id
            : 0;


        /*
    |--------------------------------------------------------------------------
    | 3. READ INPUT
    |--------------------------------------------------------------------------
    | Supports JSON / GET / POST
    |--------------------------------------------------------------------------
    */

        $json = json_decode(
            file_get_contents('php://input'),
            true
        );

        if (!is_array($json)) {
            $json = [];
        }


        $client_id = $json['client_id']
            ?? $this->input->get_post('client_id', true);

        $status = $json['status']
            ?? $this->input->get_post('status', true);

        $start_date = $json['start_date']
            ?? $this->input->get_post('start_date', true);

        $end_date = $json['end_date']
            ?? $this->input->get_post('end_date', true);

        $page = $json['page']
            ?? $this->input->get_post('page', true)
            ?? 1;

        $limit = $json['limit']
            ?? $this->input->get_post('limit', true)
            ?? 20;


        /*
    |--------------------------------------------------------------------------
    | 4. PAGINATION SETUP
    |--------------------------------------------------------------------------
    */

        $page = (
            is_numeric($page) &&
            (int)$page > 0
        )
            ? (int)$page
            : 1;


        $limit = (
            is_numeric($limit) &&
            (int)$limit > 0
        )
            ? (int)$limit
            : 20;


        /*
    | Maximum 100 records per request
    */

        if ($limit > 100) {
            $limit = 100;
        }


        $offset = ($page - 1) * $limit;


        /*
    |--------------------------------------------------------------------------
    | 5. USER VISIBILITY
    |--------------------------------------------------------------------------
    |
    | Admin:
    | role_id = 1
    |
    | Special Designations:
    | 45, 39, 76, 71, 72, 77, 128
    |
    | Admin / Special Designations:
    | => ALL CLIENTS
    |
    | Normal User:
    | => Assigned Clients Only
    |--------------------------------------------------------------------------
    */

        $all_client_designations = [
            45,
            39,
            76,
            71,
            72,
            77,
            128
        ];


        $can_view_all_clients = (
            $user_type === 1 ||
            in_array(
                $designation_id,
                $all_client_designations,
                true
            )
        );


        /*
    |--------------------------------------------------------------------------
    | 6. GET ASSIGNED CLIENTS FOR NORMAL USER
    |--------------------------------------------------------------------------
    */

        $assigned_client_ids = [];


        if (!$can_view_all_clients) {

            $assign_query = $this->db
                ->select('client_id')
                ->from('tbl_client_assign_team')
                ->where('user_id', $user_id)
                ->get();


            if (!$has_region_client_perm) {
                if (!$assign_query) {
                    echo json_encode([
                        'status'  => false,
                        'message' => 'Assigned client query failed',
                        'error'   => $this->db->error()
                    ]);
                    return;
                }

                $assign_team = $assign_query->result();
                if (!empty($assign_team)) {
                    foreach ($assign_team as $row) {
                        if (!empty($row->client_id)) {
                            $assigned_client_ids[] = (int)$row->client_id;
                        }
                    }
                }
            }


            /*
        | Remove duplicate client IDs
        */

            $assigned_client_ids = array_values(
                array_unique($assigned_client_ids)
            );
        }


        /*
    |--------------------------------------------------------------------------
    | 7. COMMON FILTER FUNCTION
    |--------------------------------------------------------------------------
    */

        $apply_filters = function () use (
            $can_view_all_clients,
            $assigned_client_ids,
            $client_id,
            $status,
            $start_date,
            $end_date
        ) {

            /*
        |--------------------------------------------------------------------------
        | CLIENT PERMISSION FILTER
        |--------------------------------------------------------------------------
        */

            if (!$can_view_all_clients) {

                /*
            | Normal user:
            | Assigned clients only
            */

                if (!empty($assigned_client_ids)) {

                    $this->db->where_in(
                        'p.client_id',
                        $assigned_client_ids
                    );
                } else {

                    /*
                | No assigned clients
                | Force empty result
                */

                    $this->db->where(
                        'p.client_id',
                        0
                    );
                }
            }


            /*
        |--------------------------------------------------------------------------
        | SPECIFIC CLIENT FILTER
        |--------------------------------------------------------------------------
        */

            if (
                $client_id !== '' &&
                $client_id !== null &&
                is_numeric($client_id) &&
                (int)$client_id > 0
            ) {

                $this->db->where(
                    'p.client_id',
                    (int)$client_id
                );
            }


            /*
        |--------------------------------------------------------------------------
        | STATUS FILTER
        |--------------------------------------------------------------------------
        */

            if (!empty($status)) {

                $this->db->where(
                    'p.status',
                    $status
                );
            }


            /*
        |--------------------------------------------------------------------------
        | DATE RANGE FILTER
        |--------------------------------------------------------------------------
        */

            if (
                !empty($start_date) &&
                !empty($end_date)
            ) {

                $this->db->where(
                    'DATE(p.created_date) >=',
                    $start_date
                );

                $this->db->where(
                    'DATE(p.created_date) <=',
                    $end_date
                );
            } elseif (!empty($start_date)) {

                $this->db->where(
                    'DATE(p.created_date) >=',
                    $start_date
                );
            } elseif (!empty($end_date)) {

                $this->db->where(
                    'DATE(p.created_date) <=',
                    $end_date
                );
            }
        };


        /*
    |--------------------------------------------------------------------------
    | 8. GET TOTAL RECORD COUNT
    |--------------------------------------------------------------------------
    */

        $this->db->from(
            'tbl_client_on_site_purchase p'
        );


        $apply_filters();


        $totalRecords = $this->db
            ->count_all_results();


        /*
    |--------------------------------------------------------------------------
    | 9. MAIN QUERY
    |--------------------------------------------------------------------------
    */

        $this->db
            ->select('
            p.*,
            c.name as client_name,
            c.client_sr_id as client_sr_id
        ')
            ->from(
                'tbl_client_on_site_purchase p'
            )
            ->join(
                'tbl_client c',
                'c.client_id = p.client_id',
                'left'
            );


        /*
    |--------------------------------------------------------------------------
    | 10. APPLY FILTERS
    |--------------------------------------------------------------------------
    */

        $apply_filters();


        /*
    |--------------------------------------------------------------------------
    | 11. ORDER & PAGINATION
    |--------------------------------------------------------------------------
    */

        $this->db->order_by(
            'p.id',
            'DESC'
        );


        $this->db->limit(
            $limit,
            $offset
        );


        /*
    |--------------------------------------------------------------------------
    | 12. EXECUTE QUERY
    |--------------------------------------------------------------------------
    */

        $query = $this->db->get();


        if (!$query) {

            echo json_encode([
                'status'  => false,
                'message' => 'On Site Purchase query failed',
                'error'   => $this->db->error()
            ]);

            return;
        }


        $results = $query->result();


        /*
    |--------------------------------------------------------------------------
    | 13. FORMAT RESPONSE
    |--------------------------------------------------------------------------
    */

        $data_output = [];


        /*
    |--------------------------------------------------------------------------
    | UPLOAD BASE URL
    |--------------------------------------------------------------------------
    |
    | Example:
    |
    | fileName:
    | PV5K-307.pdf
    |
    | Output:
    | https://crm.hcinterior.in/uploads/PV5K-307.pdf
    |
    |--------------------------------------------------------------------------
    */

        $upload_base_url =
            'https://crm.hcinterior.in/uploads/';


        if (!empty($results)) {

            foreach ($results as $row) {


                /*
            |--------------------------------------------------------------------------
            | CONVERT OBJECT TO ARRAY
            |--------------------------------------------------------------------------
            */

                $record = (array)$row;


                /*
            |--------------------------------------------------------------------------
            | FORMAT IDS
            |--------------------------------------------------------------------------
            */

                if (isset($record['id'])) {

                    $record['id'] =
                        (int)$record['id'];
                }


                if (isset($record['client_id'])) {

                    $record['client_id'] =
                        (int)$record['client_id'];
                }


                /*
            |--------------------------------------------------------------------------
            | CLIENT DETAILS
            |--------------------------------------------------------------------------
            */

                $record['client_name'] =
                    !empty($row->client_name)
                    ? $row->client_name
                    : '-';


                $record['client_sr_id'] =
                    !empty($row->client_sr_id)
                    ? $row->client_sr_id
                    : '-';


                /*
            |--------------------------------------------------------------------------
            | PROCESS UPLOAD FILE
            |--------------------------------------------------------------------------
            |
            | Database Value:
            |
            | [
            |   {
            |       "fileName": "PV5K-307.pdf",
            |       "path": "uploads/PV5K-307.pdf",
            |       "fullPath": "/home/crm.../uploads/PV5K-307.pdf",
            |       "ext": ".pdf",
            |       "size": 51.5,
            |       "is_image": 0
            |   }
            | ]
            |
            | IMPORTANT:
            |
            | path     => IGNORE
            | fullPath => IGNORE
            |
            | ONLY fileName use hoga.
            |
            |--------------------------------------------------------------------------
            */

                $upload_files = [];


                if (!empty($row->upload_file)) {

                    $decoded_files = json_decode(
                        $row->upload_file,
                        true
                    );


                    /*
                |--------------------------------------------------------------------------
                | JSON ARRAY
                |--------------------------------------------------------------------------
                */

                    if (is_array($decoded_files)) {

                        foreach ($decoded_files as $file) {


                            /*
                        | Normal format:
                        |
                        | [
                        |   {
                        |      "fileName": "abc.pdf"
                        |   }
                        | ]
                        */

                            if (
                                is_array($file) &&
                                !empty($file['fileName'])
                            ) {

                                /*
                            | basename security ke liye
                            */

                                $file_name = basename(
                                    $file['fileName']
                                );


                                /*
                            | Create Public URL
                            */

                                $upload_files[] =
                                    $upload_base_url .
                                    rawurlencode($file_name);
                            }


                            /*
                        | Fallback:
                        | Agar simple filename array hua
                        */ elseif (
                                is_string($file) &&
                                !empty($file)
                            ) {

                                $file_name = basename(
                                    $file
                                );


                                $upload_files[] =
                                    $upload_base_url .
                                    rawurlencode($file_name);
                            }
                        }
                    }


                    /*
                |--------------------------------------------------------------------------
                | FALLBACK FOR NON JSON VALUE
                |--------------------------------------------------------------------------
                |
                | Agar database me directly:
                |
                | PV5K-307.pdf
                |
                | save hua ho.
                |
                |--------------------------------------------------------------------------
                */ elseif (
                        is_string($row->upload_file) &&
                        trim($row->upload_file) !== ''
                    ) {

                        $file_name = basename(
                            trim($row->upload_file)
                        );


                        $upload_files[] =
                            $upload_base_url .
                            rawurlencode($file_name);
                    }
                }


                /*
            |--------------------------------------------------------------------------
            | REPLACE ORIGINAL upload_file
            |--------------------------------------------------------------------------
            |
            | Old:
            |
            | "upload_file":
            | "[{\"fileName\":\"PV5K-307.pdf\", ...}]"
            |
            | New:
            |
            | "upload_file": [
            |   "https://crm.hcinterior.in/uploads/PV5K-307.pdf"
            | ]
            |
            |--------------------------------------------------------------------------
            */

                $record['upload_file'] =
                    $upload_files;


                /*
            |--------------------------------------------------------------------------
            | ADD RECORD
            |--------------------------------------------------------------------------
            */

                $data_output[] =
                    $record;
            }
        }


        /*
    |--------------------------------------------------------------------------
    | 14. PAGINATION
    |--------------------------------------------------------------------------
    */

        $total_pages = (
            $limit > 0
        )
            ? (int)ceil(
                $totalRecords / $limit
            )
            : 0;


        /*
    |--------------------------------------------------------------------------
    | 15. FINAL RESPONSE
    |--------------------------------------------------------------------------
    */

        echo json_encode([

            'status' =>
            true,


            'message' =>
            'On Site Purchase list fetched successfully',


            /*
        |--------------------------------------------------------------------------
        | FILTERS
        |--------------------------------------------------------------------------
        */

            'filters' => [

                'client_id' => (
                    $client_id !== '' &&
                    $client_id !== null &&
                    is_numeric($client_id)
                )
                    ? (int)$client_id
                    : null,


                'status' =>
                !empty($status)
                    ? $status
                    : null,


                'start_date' =>
                !empty($start_date)
                    ? $start_date
                    : null,


                'end_date' =>
                !empty($end_date)
                    ? $end_date
                    : null
            ],


            /*
        |--------------------------------------------------------------------------
        | USER DEBUG
        |--------------------------------------------------------------------------
        | Production me isko remove kar sakte ho.
        |--------------------------------------------------------------------------
        */

            'user_debug' => [

                'user_id' =>
                $user_id,


                'role_id' =>
                $user_type,


                'designation_id' =>
                $designation_id,


                'can_view_all_clients' =>
                $can_view_all_clients,


                'assigned_client_ids' =>
                $can_view_all_clients
                    ? []
                    : $assigned_client_ids
            ],


            /*
        |--------------------------------------------------------------------------
        | PAGINATION
        |--------------------------------------------------------------------------
        */

            'page' =>
            $page,


            'limit' =>
            $limit,


            'total' =>
            (int)$totalRecords,


            'total_pages' =>
            $total_pages,


            'has_next_page' =>
            $page < $total_pages,


            'has_previous_page' =>
            $page > 1,


            /*
        |--------------------------------------------------------------------------
        | DATA
        |--------------------------------------------------------------------------
        */

            'data' =>
            $data_output
        ]);
    }



    /**
     * API: Get Dispatch List
     * Endpoint: POST client/dispatch_list
     *
     * Optional Payload:
     * {
     *     "client_id": 125,
     *     "status": "Approved",
     *     "is_recived": 1,
     *     "start_date": "2026-08-01",
     *     "end_date": "2026-08-31",
     *     "page": 1,
     *     "limit": 20
     * }
     */

    /**
     * API: Get Dispatch List
     * Endpoint: POST client/dispatch_list
     */
    public function dispatch_list()
    {
        header('Content-Type: application/json');

        $this->load->helper('api_helper');


        /*
    |--------------------------------------------------------------------------
    | 1. VALIDATE TOKEN
    |--------------------------------------------------------------------------
    */

        $user = validate_api_token();

        if (empty($user) || empty($user->user_id)) {

            echo json_encode([
                'status'  => false,
                'message' => 'Invalid API token'
            ]);

            return;
        }

        $user_id = (int)$user->user_id;


        /*
    |--------------------------------------------------------------------------
    | 2. GET ROLE & DESIGNATION
    |--------------------------------------------------------------------------
    */

        $user_info = $this->db
            ->where('user_id', $user_id)
            ->get('tbl_users')
            ->row();


        $account_details = $this->db
            ->where('user_id', $user_id)
            ->get('tbl_account_details')
            ->row();


        $user_type = !empty($user_info)
            ? (int)$user_info->role_id
            : 0;


        $designation_id = !empty($account_details)
            ? (int)$account_details->designations_id
            : 0;


        /*
    |--------------------------------------------------------------------------
    | 3. READ INPUT
    |--------------------------------------------------------------------------
    */

        $json = json_decode(
            file_get_contents('php://input'),
            true
        );

        if (!is_array($json)) {
            $json = [];
        }


        $client_id = $json['client_id']
            ?? $this->input->get_post('client_id', true);


        $status = $json['status']
            ?? $this->input->get_post('status', true);


        $is_recived = array_key_exists('is_recived', $json)
            ? $json['is_recived']
            : $this->input->get_post('is_recived', true);


        $start_date = $json['start_date']
            ?? $this->input->get_post('start_date', true);


        $end_date = $json['end_date']
            ?? $this->input->get_post('end_date', true);


        $page = $json['page']
            ?? $this->input->get_post('page', true)
            ?? 1;


        $limit = $json['limit']
            ?? $this->input->get_post('limit', true)
            ?? 20;


        /*
    |--------------------------------------------------------------------------
    | 4. PAGINATION
    |--------------------------------------------------------------------------
    */

        $page = (
            is_numeric($page) &&
            (int)$page > 0
        )
            ? (int)$page
            : 1;


        $limit = (
            is_numeric($limit) &&
            (int)$limit > 0
        )
            ? (int)$limit
            : 20;


        if ($limit > 100) {
            $limit = 100;
        }


        $offset = ($page - 1) * $limit;


        /*
    |--------------------------------------------------------------------------
    | 5. USER VISIBILITY & OPERATION PERMISSIONS
    |--------------------------------------------------------------------------
    */

        $this->_ensure_dispatch_item_workflow_columns();
        $dispatch_perms = $this->_get_dispatch_item_permissions_for_user($user_id);
        $this->load->helper('permission_helper');
        $has_dispatch_tab = ($user_type === 1)
            || check_permission('tab_dispatch', $user_id)
            || check_permission('tab_dispatch_items_photos', $user_id)
            || !empty($dispatch_perms['has_any_mobile_step']);

        if (!$has_dispatch_tab) {
            echo json_encode([
                'status'      => true,
                'message'     => 'No dispatch permission granted for this role.',
                'permissions' => $dispatch_perms,
                'page'        => $page,
                'limit'       => $limit,
                'total'       => 0,
                'total_pages' => 0,
                'has_next_page' => false,
                'has_previous_page' => false,
                'data'        => [],
            ]);
            return;
        }

        $accessible_ids = $this->_get_dispatch_item_accessible_client_ids($user_id);
        $can_view_all_clients = ($accessible_ids === null);
        $assigned_client_ids  = is_array($accessible_ids) ? $accessible_ids : [];


        /*
    |--------------------------------------------------------------------------
    | 7. COMMON FILTERS
    |--------------------------------------------------------------------------
    */

        $apply_filters = function () use (
            $can_view_all_clients,
            $assigned_client_ids,
            $client_id,
            $status,
            $is_recived,
            $start_date,
            $end_date
        ) {


            /*
        | CLIENT PERMISSION
        */

            if (!$can_view_all_clients) {

                if (!empty($assigned_client_ids)) {

                    $this->db->where_in(
                        'd.client_id',
                        $assigned_client_ids
                    );
                } else {

                    $this->db->where(
                        'd.client_id',
                        0
                    );
                }
            }


            /*
        | SPECIFIC CLIENT
        */

            if (
                $client_id !== '' &&
                $client_id !== null &&
                is_numeric($client_id) &&
                (int)$client_id > 0
            ) {

                $this->db->where(
                    'd.client_id',
                    (int)$client_id
                );
            }


            /*
        | STATUS
        */

            if (!empty($status)) {

                $this->db->where(
                    'd.status',
                    $status
                );
            }


            /*
        | RECEIVED STATUS
        */

            if (
                $is_recived !== '' &&
                $is_recived !== null
            ) {

                $this->db->where(
                    'd.is_recived',
                    $is_recived
                );
            }


            /*
        | DATE RANGE
        */

            if (
                !empty($start_date) &&
                !empty($end_date)
            ) {

                $this->db->where(
                    'DATE(d.created_date) >=',
                    $start_date
                );

                $this->db->where(
                    'DATE(d.created_date) <=',
                    $end_date
                );
            } elseif (!empty($start_date)) {

                $this->db->where(
                    'DATE(d.created_date) >=',
                    $start_date
                );
            } elseif (!empty($end_date)) {

                $this->db->where(
                    'DATE(d.created_date) <=',
                    $end_date
                );
            }
        };


        /*
    |--------------------------------------------------------------------------
    | 8. TOTAL COUNT
    |--------------------------------------------------------------------------
    */

        $this->db->from(
            'tbl_client_dispatch d'
        );


        $apply_filters();


        $totalRecords =
            $this->db->count_all_results();


        /*
    |--------------------------------------------------------------------------
    | 9. MAIN DISPATCH QUERY
    |--------------------------------------------------------------------------
    */

        $this->db
            ->select('
            d.*,
            c.name as client_name,
            c.client_sr_id as client_sr_id,
            c.address as client_address,
            c.city as client_city,
            c.state as client_state,
            c.zipcode as client_zipcode,
            c.site_address as client_site_address,
            c.site_city as client_site_city,
            c.site_state as client_site_state,
            c.site_zipcode as client_site_zipcode,
            ap_u.fullname as status_approve_by_name,
            fc_u.fullname as field_dispatch_by_name
        ')
            ->from(
                'tbl_client_dispatch d'
            )
            ->join(
                'tbl_client c',
                'c.client_id = d.client_id',
                'left'
            )
            ->join(
                'tbl_account_details ap_u',
                'ap_u.user_id = d.status_approve_by',
                'left'
            )
            ->join(
                'tbl_account_details fc_u',
                'fc_u.user_id = d.field_dispatch_by',
                'left'
            );


        $apply_filters();


        $this->db->order_by(
            'd.id',
            'DESC'
        );


        $this->db->limit(
            $limit,
            $offset
        );


        $query = $this->db->get();


        if (!$query) {

            echo json_encode([
                'status'  => false,
                'message' => 'Dispatch query failed',
                'error'   => $this->db->error()
            ]);

            return;
        }


        $dispatch_items =
            $query->result();


        /*
    |--------------------------------------------------------------------------
    | 10. GET DISPATCH ITEM QUERIES
    |--------------------------------------------------------------------------
    |
    | Table:
    | tbl_client_dispatch_item_query
    |
    | Relation:
    | q.dispatch_id = dispatch.id
    |
    |--------------------------------------------------------------------------
    */

        $queries_by_dispatch = [];


        if (!empty($dispatch_items)) {

            /*
        | Collect Dispatch IDs
        */

            $dispatch_ids = [];


            foreach ($dispatch_items as $item) {

                if (!empty($item->id)) {

                    $dispatch_ids[] =
                        (int)$item->id;
                }
            }


            $dispatch_ids = array_values(
                array_unique($dispatch_ids)
            );


            /*
        |--------------------------------------------------------------------------
        | GET ALL QUERIES IN SINGLE QUERY
        |--------------------------------------------------------------------------
        */

            if (!empty($dispatch_ids)) {

                $this->_ensure_dispatch_item_workflow_columns();
                $this->_ensure_dispatch_query_columns();

                $dispatch_query_result = $this->db
                    ->select('
                    q.id,
                    q.query_code,
                    q.client_id,
                    q.dispatch_id,
                    q.query_type,
                    q.box_no,
                    q.received_size,
                    q.required_size,
                    q.reason_of_requirement,
                    q.remarks,
                    q.status,
                    q.resolve_remarks,
                    q.resolve_media,
                    q.resolved_by,
                    q.resolved_at,
                    q.active_redispatch_id,
                    q.created_date,
                    q.updated_date,
                    q.uploaded_by,
                    q.file_name,
                    a.fullname as uploaded_by_name,
                    ru.fullname as resolved_by_name
                ')
                    ->from(
                        'tbl_client_dispatch_item_query q'
                    )
                    ->join(
                        'tbl_account_details a',
                        'a.user_id = q.uploaded_by',
                        'left'
                    )
                    ->join(
                        'tbl_account_details ru',
                        'ru.user_id = q.resolved_by',
                        'left'
                    )
                    ->where_in(
                        'q.dispatch_id',
                        $dispatch_ids
                    )
                    ->order_by(
                        'q.id',
                        'DESC'
                    )
                    ->get();


                if (!$dispatch_query_result) {

                    echo json_encode([
                        'status'  => false,
                        'message' => 'Dispatch item query fetch failed',
                        'error'   => $this->db->error()
                    ]);

                    return;
                }


                $dispatch_queries =
                    $dispatch_query_result->result();

                $query_comments_by_qid = [];
                $linked_rd_by_id       = [];
                if (!empty($dispatch_queries)) {
                    $all_qids = array_values(array_unique(array_filter(array_map(function($r) { return (int)$r->id; }, $dispatch_queries))));
                    if (!empty($all_qids) && $this->db->table_exists('tbl_client_dispatch_query_comments')) {
                        $cmt_rows = $this->db
                            ->select('c.*, u.fullname as comment_by_name')
                            ->from('tbl_client_dispatch_query_comments c')
                            ->join('tbl_account_details u', 'u.user_id = c.created_by', 'left')
                            ->where_in('c.query_id', $all_qids)
                            ->order_by('c.id', 'ASC')
                            ->get()
                            ->result();
                        foreach ($cmt_rows as $cr) {
                            $query_comments_by_qid[(int)$cr->query_id][] = [
                                'id'              => (int)$cr->id,
                                'query_id'        => (int)$cr->query_id,
                                'comment_text'    => (string)$cr->comment_text,
                                'action_type'     => (string)($cr->action_type ?: 'Comment'),
                                'media'           => $this->_format_bom3_media_list($cr->media ?? ''),
                                'created_by'      => (int)$cr->created_by,
                                'comment_by_name' => !empty($cr->comment_by_name) ? $cr->comment_by_name : 'User',
                                'created_at'      => $cr->created_at,
                            ];
                        }
                    }
                    $rd_ids = array_values(array_unique(array_filter(array_map(function($r) { return !empty($r->active_redispatch_id) ? (int)$r->active_redispatch_id : 0; }, $dispatch_queries))));
                    if (!empty($rd_ids)) {
                        $rd_rows = $this->db->select('id, file_name, status, field_dispatch_status, is_recived, recived_date, created_date')
                            ->where_in('id', $rd_ids)
                            ->get('tbl_client_dispatch')
                            ->result();
                        foreach ($rd_rows as $rr) {
                            $linked_rd_by_id[(int)$rr->id] = [
                                'id'                    => (int)$rr->id,
                                'file_name'             => (string)$rr->file_name,
                                'status'                => !empty($rr->status) ? (string)$rr->status : 'Pending',
                                'field_dispatch_status' => !empty($rr->field_dispatch_status) ? (string)$rr->field_dispatch_status : 'Pending',
                                'is_recived'            => (int)($rr->is_recived ?? 0),
                                'recived_date'          => $rr->recived_date ?? null,
                                'created_date'          => $rr->created_date ?? null,
                            ];
                        }
                    }
                }

                /*
            |--------------------------------------------------------------------------
            | GROUP QUERIES BY DISPATCH ID
            |--------------------------------------------------------------------------
            */

                foreach ($dispatch_queries as $q) {

                    $dispatch_id =
                        (int)$q->dispatch_id;


                    if (
                        !isset(
                            $queries_by_dispatch[$dispatch_id]
                        )
                    ) {

                        $queries_by_dispatch[$dispatch_id] = [];
                    }


                    /*
                |--------------------------------------------------------------------------
                | QUERY FILE URL
                |--------------------------------------------------------------------------
                */

                    $query_file_url = null;


                    if (!empty($q->file_name)) {

                        $query_file_url =
                            'https://crm.hcinterior.in/uploads/' .
                            rawurlencode(
                                basename($q->file_name)
                            );
                    }


                    /*
                |--------------------------------------------------------------------------
                | ADD QUERY
                |--------------------------------------------------------------------------
                */

                    $qcode_val = !empty($q->query_code) ? $q->query_code : ('MOD-QRY-' . str_pad((string)(int)$q->id, 5, '0', STR_PAD_LEFT));
                    $rd_id_val = !empty($q->active_redispatch_id) ? (int)$q->active_redispatch_id : null;

                    $queries_by_dispatch[$dispatch_id][] = [

                        'id' =>
                        (int)$q->id,

                        'query_code' =>
                        $qcode_val,

                        'client_id' =>
                        (int)$q->client_id,

                        'dispatch_id' =>
                        (int)$q->dispatch_id,

                        'query_type' =>
                        $q->query_type ?? '',

                        'box_no' =>
                        $q->box_no ?? '',

                        'received_size' =>
                        $q->received_size ?? '',

                        'required_size' =>
                        $q->required_size ?? '',

                        'reason_of_requirement' =>
                        $q->reason_of_requirement ?? '',

                        'remarks' =>
                        $q->remarks ?? '',

                        'status' =>
                        !empty($q->status) ? $q->status : 'Pending',

                        'resolve_remarks' =>
                        $q->resolve_remarks ?? '',

                        'resolve_media' =>
                        $this->_format_bom3_media_list($q->resolve_media ?? ''),

                        'resolved_by' =>
                        !empty($q->resolved_by) ? (int)$q->resolved_by : null,

                        'resolved_by_name' =>
                        !empty($q->resolved_by_name) ? $q->resolved_by_name : '',

                        'resolved_at' =>
                        $q->resolved_at ?? null,

                        'active_redispatch_id' =>
                        $rd_id_val,

                        'linked_redispatch' =>
                        ($rd_id_val && isset($linked_rd_by_id[$rd_id_val])) ? $linked_rd_by_id[$rd_id_val] : null,

                        'comments' =>
                        $query_comments_by_qid[(int)$q->id] ?? [],

                        'uploaded_by' =>
                        (int)$q->uploaded_by,

                        'uploaded_by_name' =>
                        !empty($q->uploaded_by_name)
                            ? $q->uploaded_by_name
                            : '-',

                        /*
                    | Original File Name
                    */

                        'file_name' =>
                        $q->file_name,

                        /*
                    | Full File URL
                    */

                        'file_url' =>
                        $query_file_url,

                        'created_date' =>
                        $q->created_date,

                        'updated_date' =>
                        $q->updated_date
                    ];
                }
            }
        }


        /*
    |--------------------------------------------------------------------------
    | 11. FORMAT MAIN DISPATCH DATA
    |--------------------------------------------------------------------------
    */

        $data_output = [];

        $dispatch_team_map = !empty($dispatch_items)
            ? get_clients_assigned_pm_supervisor_map(array_column($dispatch_items, 'client_id'))
            : [];

        $upload_base_url =
            'https://crm.hcinterior.in/uploads/';


        foreach ($dispatch_items as $item) {


            $record =
                (array)$item;


            /*
        |--------------------------------------------------------------------------
        | FORMAT IDS
        |--------------------------------------------------------------------------
        */

            if (isset($record['id'])) {

                $record['id'] =
                    (int)$record['id'];
            }


            if (isset($record['client_id'])) {

                $record['client_id'] =
                    (int)$record['client_id'];
            }


            if (isset($record['is_recived'])) {

                $record['is_recived'] =
                    (int)$record['is_recived'];
            }


            /*
        |--------------------------------------------------------------------------
        | CLIENT DETAILS
        |--------------------------------------------------------------------------
        */

            $record['client_name'] =
                !empty($item->client_name)
                ? $item->client_name
                : '-';


            $record['client_sr_id'] =
                !empty($item->client_sr_id)
                ? $item->client_sr_id
                : '-';

            $record['client_address'] = format_client_full_address($item, 'client_');
            $record['project_manager'] = $dispatch_team_map[(int)($item->client_id ?? 0)]['project_manager'] ?? '';
            $record['modular_type'] = !empty($item->modular_type) ? $item->modular_type : '';
            $record['parent_query_id'] = !empty($item->parent_query_id) ? (int)$item->parent_query_id : null;
            $record['parent_query_code'] = !empty($item->parent_query_id) ? ('MOD-QRY-' . str_pad((string)(int)$item->parent_query_id, 5, '0', STR_PAD_LEFT)) : '';


            /*
        |--------------------------------------------------------------------------
        | FIX MAIN DISPATCH upload_file
        |--------------------------------------------------------------------------
        */

            $upload_files = [];


            if (!empty($item->upload_file)) {

                $decoded_files = json_decode(
                    $item->upload_file,
                    true
                );


                if (is_array($decoded_files)) {

                    foreach ($decoded_files as $file) {


                        /*
                    | Standard JSON File
                    */

                        if (
                            is_array($file) &&
                            !empty($file['fileName'])
                        ) {

                            $file_name =
                                basename(
                                    $file['fileName']
                                );


                            $upload_files[] =
                                $upload_base_url .
                                rawurlencode(
                                    $file_name
                                );
                        }


                        /*
                    | Simple File String
                    */ elseif (
                            is_string($file) &&
                            trim($file) !== ''
                        ) {

                            $file_name =
                                basename(
                                    trim($file)
                                );


                            $upload_files[] =
                                $upload_base_url .
                                rawurlencode(
                                    $file_name
                                );
                        }
                    }
                } else {

                    /*
                | Direct filename fallback
                */

                    $file_name =
                        basename(
                            trim($item->upload_file)
                        );


                    if (!empty($file_name)) {

                        $upload_files[] =
                            $upload_base_url .
                            rawurlencode(
                                $file_name
                            );
                    }
                }
            }


            $record['upload_file'] =
                $upload_files;

            $record['approve_media'] = $this->_format_bom3_media_list($item->approve_media ?? null);
            $record['field_dispatch_status'] = !empty($item->field_dispatch_status) ? (string)$item->field_dispatch_status : 'Pending';
            $record['field_dispatch_remark'] = !empty($item->field_dispatch_remark) ? (string)$item->field_dispatch_remark : '';
            $record['field_dispatch_media']  = $this->_format_bom3_media_list($item->field_dispatch_media ?? null);
            $record['field_dispatch_by']     = !empty($item->field_dispatch_by) ? (int)$item->field_dispatch_by : null;
            $record['field_dispatch_by_name'] = !empty($item->field_dispatch_by_name) ? (string)$item->field_dispatch_by_name : '';
            $record['field_dispatch_at']     = !empty($item->field_dispatch_at) ? (string)$item->field_dispatch_at : null;
            $record['received_media']        = $this->_format_bom3_media_list($item->received_media ?? null);
            $record['status_approve_by_name'] = !empty($item->status_approve_by_name) ? (string)$item->status_approve_by_name : '';


            /*
        |--------------------------------------------------------------------------
        | ATTACH DISPATCH ITEM QUERIES
        |--------------------------------------------------------------------------
        */

            $dispatch_id =
                (int)$item->id;


            if (
                isset(
                    $queries_by_dispatch[$dispatch_id]
                )
            ) {

                $record['queries'] =
                    $queries_by_dispatch[$dispatch_id];
            } else {

                $record['queries'] = [];
            }


            /*
        |--------------------------------------------------------------------------
        | QUERY COUNT
        |--------------------------------------------------------------------------
        */

            $record['total_queries'] =
                count(
                    $record['queries']
                );


            /*
        |--------------------------------------------------------------------------
        | ADD FINAL RECORD
        |--------------------------------------------------------------------------
        */

            $data_output[] =
                $record;
        }


        /*
    |--------------------------------------------------------------------------
    | 12. PAGINATION
    |--------------------------------------------------------------------------
    */

        $total_pages = (
            $limit > 0
        )
            ? (int)ceil(
                $totalRecords / $limit
            )
            : 0;


        /*
    |--------------------------------------------------------------------------
    | 13. FINAL RESPONSE
    |--------------------------------------------------------------------------
    */

        echo json_encode([

            'status' =>
            true,

            'message' =>
            'Dispatch list fetched successfully',

            'permissions' =>
            $dispatch_perms,


            /*
        |--------------------------------------------------------------------------
        | FILTERS
        |--------------------------------------------------------------------------
        */

            'filters' => [

                'client_id' => (
                    $client_id !== '' &&
                    $client_id !== null &&
                    is_numeric($client_id)
                )
                    ? (int)$client_id
                    : null,


                'status' =>
                !empty($status)
                    ? $status
                    : null,


                'is_recived' => (
                    $is_recived !== '' &&
                    $is_recived !== null
                )
                    ? (int)$is_recived
                    : null,


                'start_date' =>
                !empty($start_date)
                    ? $start_date
                    : null,


                'end_date' =>
                !empty($end_date)
                    ? $end_date
                    : null
            ],


            /*
        |--------------------------------------------------------------------------
        | PAGINATION
        |--------------------------------------------------------------------------
        */

            'page' =>
            $page,

            'limit' =>
            $limit,

            'total' =>
            (int)$totalRecords,

            'total_pages' =>
            $total_pages,

            'has_next_page' =>
            $page < $total_pages,

            'has_previous_page' =>
            $page > 1,


            /*
        |--------------------------------------------------------------------------
        | DATA
        |--------------------------------------------------------------------------
        */

            'data' =>
            $data_output
        ]);
    }


    /**
     * Validate and normalize one Modular Dispatch Query payload entry for mobile API.
     */
    private function _prepare_mobile_dispatch_query_entry(array $entry, $allow_direct_file = false, &$error_msg = '')
    {
        $query_type            = trim((string)($entry['query_type'] ?? ''));
        $remarks               = trim((string)($entry['remarks'] ?? ''));
        $box_no                = trim((string)($entry['box_no'] ?? ''));
        $box_no_or_area        = trim((string)($entry['box_no_or_area'] ?? ''));
        $received_size         = trim((string)($entry['received_size'] ?? ''));
        $required_size         = trim((string)($entry['required_size'] ?? ''));
        $reason_of_requirement = trim((string)($entry['reason_of_requirement'] ?? ''));
        $uploaded_file_name    = trim((string)($entry['uploaded_file_name'] ?? ''));

        $allowed_query_types = [
            'Size Issue — Cut list Error',
            'Validation Error / Additional Requirement',
            'Material missing / damaged',
            'Scratch Issue',
        ];
        if (!in_array($query_type, $allowed_query_types, true)) {
            $error_msg = 'Please select a valid Query Type.';
            return null;
        }
        if ($remarks === '') {
            $error_msg = 'remarks is required';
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
            if ($area_val === '' || $reason_of_requirement === '' || $required_size === '') {
                $error_msg = 'Please fill Box No or Area, Reason of Requirement, and Required Size.';
                return null;
            }
            $save_box_no        = $area_val;
            $save_reason        = $reason_of_requirement;
            $save_required_size = $required_size;
        }

        $upload_path  = FCPATH . 'uploads/';
        $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'];
        $file_name    = null;

        if ($uploaded_file_name !== '') {
            $safe_name = basename($uploaded_file_name);
            $ext = strtolower(pathinfo($safe_name, PATHINFO_EXTENSION));
            if (
                preg_match('/^[a-zA-Z0-9_\.\-]+$/', $safe_name) &&
                in_array($ext, $allowed_exts, true) &&
                is_file($upload_path . $safe_name)
            ) {
                $file_name = $safe_name;
            }
        }

        $uploaded_directly = false;
        if ($allow_direct_file && empty($file_name) && isset($_FILES['file']) && !empty($_FILES['file']['name'])) {
            $upload_err = '';
            $uploaded = $this->_upload_dispatch_query_file('file', $upload_err);
            if (!empty($uploaded['file_name'])) {
                $file_name = $uploaded['file_name'];
                $uploaded_directly = true;
            } else {
                $error_msg = $upload_err !== '' ? $upload_err : 'File upload failed';
                return null;
            }
        }

        if (empty($file_name)) {
            $error_msg = 'Upload File is mandatory. Please upload an image, video, or PDF and wait for upload to complete.';
            return null;
        }

        return [
            'row' => [
                'query_type'            => $query_type,
                'box_no'                => $save_box_no,
                'received_size'         => $save_received_size,
                'required_size'         => $save_required_size,
                'reason_of_requirement' => $save_reason,
                'remarks'               => $remarks,
                'file_name'             => $file_name,
            ],
            'uploaded_directly' => $uploaded_directly,
        ];
    }

    /**
     * API: Add One or Multiple Dispatch Queries (Batch)
     * Endpoint: POST client/add_dispatch_query
     */
    public function add_dispatch_query()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');

        $user = validate_api_token();
        if (empty($user) || empty($user->user_id)) {
            echo json_encode([
                'status'  => false,
                'message' => 'Invalid API token',
            ]);
            return;
        }

        $logged_user_id = (int)$user->user_id;
        $account_details = $this->db->where('user_id', $logged_user_id)->get('tbl_account_details')->row();

        $json = json_decode(file_get_contents('php://input'), true);
        if (!is_array($json)) {
            $json = [];
        }

        $dispatch_id = $json['dispatch_id'] ?? $this->input->post('dispatch_id', true);
        $client_id   = $json['client_id'] ?? $this->input->post('client_id', true);

        if (empty($dispatch_id) || !is_numeric($dispatch_id)) {
            echo json_encode(['status' => false, 'message' => 'dispatch_id is required']);
            return;
        }
        if (empty($client_id) || !is_numeric($client_id)) {
            echo json_encode(['status' => false, 'message' => 'client_id is required']);
            return;
        }

        $dispatch_id = (int)$dispatch_id;
        $client_id   = (int)$client_id;

        $dispatch_perms = $this->_get_dispatch_item_permissions_for_user($logged_user_id);
        if (empty($dispatch_perms['step5_query'])) {
            echo json_encode([
                'status'  => false,
                'message' => 'Permission denied. You do not have Add / Raise Item Query permission.',
            ]);
            return;
        }

        $accessible_ids = $this->_get_dispatch_item_accessible_client_ids($logged_user_id);
        if (is_array($accessible_ids) && !in_array($client_id, $accessible_ids, true)) {
            echo json_encode([
                'status'  => false,
                'message' => 'You are not assigned to this client',
            ]);
            return;
        }

        $client = $this->db->where('client_id', $client_id)->get('tbl_client')->row();
        if (empty($client)) {
            echo json_encode(['status' => false, 'message' => 'Client not found']);
            return;
        }

        $dispatch = $this->db->where('id', $dispatch_id)->where('client_id', $client_id)->get('tbl_client_dispatch')->row();
        if (empty($dispatch)) {
            echo json_encode(['status' => false, 'message' => 'Dispatch not found for this client']);
            return;
        }
        if ($dispatch->status !== 'Approved' || empty($dispatch->is_recived) || (int)$dispatch->is_recived !== 1) {
            echo json_encode([
                'status'  => false,
                'message' => 'Item Query can only be raised after the item is Approved, Field Dispatched, and marked Received.',
            ]);
            return;
        }

        $raw_queries = $json['queries'] ?? null;
        if (!is_array($raw_queries)) {
            $posted_qjson = trim((string)$this->input->post('queries_json', false));
            if ($posted_qjson !== '') {
                $raw_queries = json_decode($posted_qjson, true);
            }
        }

        $prepared_rows = [];
        $direct_uploaded_file = null;

        if (is_array($raw_queries)) {
            if (empty($raw_queries)) {
                echo json_encode(['status' => false, 'message' => 'Please add and save at least one valid query before submitting.']);
                return;
            }
            foreach ($raw_queries as $idx => $entry) {
                if (!is_array($entry)) {
                    echo json_encode(['status' => false, 'message' => 'Invalid query entry #' . ($idx + 1) . '.']);
                    return;
                }
                $err = '';
                $clean = $this->_prepare_mobile_dispatch_query_entry($entry, false, $err);
                if (empty($clean)) {
                    echo json_encode(['status' => false, 'message' => 'Query #' . ($idx + 1) . ': ' . $err]);
                    return;
                }
                $prepared_rows[] = $clean['row'];
            }
        } else {
            $single_entry = [
                'query_type'            => $json['query_type'] ?? $this->input->post('query_type', true),
                'remarks'               => $json['remarks'] ?? $this->input->post('remarks', true),
                'box_no'                => $json['box_no'] ?? $this->input->post('box_no', true),
                'box_no_or_area'        => $json['box_no_or_area'] ?? $this->input->post('box_no_or_area', true),
                'received_size'         => $json['received_size'] ?? $this->input->post('received_size', true),
                'required_size'         => $json['required_size'] ?? $this->input->post('required_size', true),
                'reason_of_requirement' => $json['reason_of_requirement'] ?? $this->input->post('reason_of_requirement', true),
                'uploaded_file_name'    => $json['uploaded_file_name'] ?? $this->input->post('uploaded_file_name', true),
            ];
            $err = '';
            $clean = $this->_prepare_mobile_dispatch_query_entry($single_entry, true, $err);
            if (empty($clean)) {
                echo json_encode(['status' => false, 'message' => $err]);
                return;
            }
            $prepared_rows[] = $clean['row'];
            if (!empty($clean['uploaded_directly'])) {
                $direct_uploaded_file = $clean['row']['file_name'];
            }
        }

        $this->_ensure_dispatch_query_columns();

        $current_date     = date('Y-m-d H:i:s');
        $uploaded_by_name = !empty($account_details->fullname) ? $account_details->fullname : '-';
        $inserted_items   = [];

        $this->db->trans_start();
        foreach ($prepared_rows as $row_data) {
            $insert_data = array_merge($row_data, [
                'client_id'    => $client_id,
                'dispatch_id'  => $dispatch_id,
                'status'       => 'Pending',
                'uploaded_by'  => $logged_user_id,
                'created_date' => $current_date,
                'updated_date' => $current_date,
            ]);
            $this->db->insert('tbl_client_dispatch_item_query', $insert_data);
            $qid = (int)$this->db->insert_id();
            $qcode = $qid > 0 ? $this->_format_dispatch_query_code($qid) : '';
            if ($qid > 0) {
                $this->db->where('id', $qid)->update('tbl_client_dispatch_item_query', ['query_code' => $qcode]);
            }
            $inserted_items[] = [
                'id'                    => $qid,
                'query_code'            => $qcode,
                'dispatch_id'           => $dispatch_id,
                'client_id'             => $client_id,
                'client_sr_id'          => $client->client_sr_id ?? '-',
                'client_name'           => $client->name ?? '-',
                'query_type'            => $row_data['query_type'],
                'box_no'                => $row_data['box_no'] ?? '',
                'received_size'         => $row_data['received_size'] ?? '',
                'required_size'         => $row_data['required_size'] ?? '',
                'reason_of_requirement' => $row_data['reason_of_requirement'] ?? '',
                'remarks'               => $row_data['remarks'],
                'status'                => 'Pending',
                'file_name'             => $row_data['file_name'],
                'file_url'              => 'https://crm.hcinterior.in/uploads/' . rawurlencode($row_data['file_name']),
                'uploaded_by'           => $logged_user_id,
                'uploaded_by_name'      => $uploaded_by_name,
                'created_date'          => $current_date,
            ];
        }
        $this->db->trans_complete();

        if ($this->db->trans_status() === FALSE || empty($inserted_items)) {
            if (!empty($direct_uploaded_file) && file_exists(FCPATH . 'uploads/' . $direct_uploaded_file)) {
                @unlink(FCPATH . 'uploads/' . $direct_uploaded_file);
            }
            echo json_encode([
                'status'  => false,
                'message' => 'Unable to save dispatch query',
                'error'   => $this->db->error(),
            ]);
            return;
        }

        $inserted_count   = count($inserted_items);
        $created_codes    = array_values(array_filter(array_column($inserted_items, 'query_code')));
        $codes_prefix     = !empty($created_codes) ? ('[' . implode(', ', $created_codes) . '] ') : '';
        $clientName       = (!empty($client->name) ? $client->name : 'Client') . (!empty($client->client_sr_id) ? ' (' . $client->client_sr_id . ')' : '');
        $dispatchFileName = !empty($dispatch->lot_type) ? $dispatch->lot_type : (!empty($dispatch->file_name) ? $dispatch->file_name : 'Dispatch');
        $types_summary    = implode(', ', array_unique(array_column($prepared_rows, 'query_type')));
        $message          = ($inserted_count > 1)
            ? ($codes_prefix . $inserted_count . ' Queries [' . $types_summary . '] for ' . $clientName . ' (' . $dispatchFileName . ') have been raised')
            : ($codes_prefix . '[' . $types_summary . '] Query for ' . $clientName . ' (' . $dispatchFileName . ') has been raised');

        $notification_sent_to = $this->_send_dispatch_module_notifications(
            $client_id,
            'Modular Dispatch Query Raised',
            $message,
            'dispatch',
            ['dispatch_item_query_resolve'],
            !empty($dispatch->uploaded_by) ? [(int)$dispatch->uploaded_by] : [],
            $logged_user_id
        );

        if ($inserted_count === 1) {
            $inserted_items[0]['notification_sent_to'] = $notification_sent_to;
        }

        echo json_encode([
            'status'               => true,
            'inserted_count'       => $inserted_count,
            'message'              => $inserted_count > 1 ? ($inserted_count . ' Dispatch queries added successfully') : 'Dispatch query added successfully',
            'data'                 => $inserted_count === 1 ? $inserted_items[0] : $inserted_items,
            'items'                => $inserted_items,
            'notification_sent_to' => $notification_sent_to,
        ]);
    }

    /**
     * API: BOM / Checklist List
     * Endpoint: POST client/bom_list
     */
    public function bom_list()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');

        /*
    |--------------------------------------------------------------------------
    | VALIDATE TOKEN
    |--------------------------------------------------------------------------
    */

        $user = validate_api_token();

        if (empty($user) || empty($user->user_id)) {
            echo json_encode([
                'status'  => false,
                'message' => 'Invalid API token'
            ]);
            return;
        }

        $user_id = (int)$user->user_id;


        /*
    |--------------------------------------------------------------------------
    | GET ROLE + DESIGNATION
    |--------------------------------------------------------------------------
    */

        $user_info = $this->db
            ->where('user_id', $user_id)
            ->get('tbl_users')
            ->row();

        $account_details = $this->db
            ->where('user_id', $user_id)
            ->get('tbl_account_details')
            ->row();

        $user_type = !empty($user_info)
            ? (int)$user_info->role_id
            : 0;

        $designation_id = !empty($account_details)
            ? (int)$account_details->designations_id
            : 0;


        /*
    |--------------------------------------------------------------------------
    | READ JSON / GET / POST INPUT
    |--------------------------------------------------------------------------
    */

        $json = json_decode(
            file_get_contents('php://input'),
            true
        );

        if (!is_array($json)) {
            $json = [];
        }


        /*
    |--------------------------------------------------------------------------
    | FILTERS
    |--------------------------------------------------------------------------
    */

        $client_id = $json['client_id']
            ?? $this->input->get_post('client_id', true);

        $category = $json['category']
            ?? $this->input->get_post('category', true);

        $type = $json['type']
            ?? $this->input->get_post('type', true);

        $status = $json['status']
            ?? $this->input->get_post('status', true);

        $start_date = $json['start_date']
            ?? $this->input->get_post('start_date', true);

        $end_date = $json['end_date']
            ?? $this->input->get_post('end_date', true);

        $page = $json['page']
            ?? $this->input->get_post('page', true)
            ?? 1;

        $limit = $json['limit']
            ?? $this->input->get_post('limit', true)
            ?? 20;


        /*
    |--------------------------------------------------------------------------
    | PAGINATION
    |--------------------------------------------------------------------------
    */

        $page = (
            is_numeric($page) &&
            (int)$page > 0
        )
            ? (int)$page
            : 1;

        $limit = (
            is_numeric($limit) &&
            (int)$limit > 0
        )
            ? (int)$limit
            : 20;

        // Maximum 100 records
        if ($limit > 100) {
            $limit = 100;
        }

        $offset = ($page - 1) * $limit;


        /*
    |--------------------------------------------------------------------------
    | USER VISIBILITY
    |--------------------------------------------------------------------------
    |
    | Admin + Special Designations
    | => All clients
    |
    | Normal User
    | => Assigned clients only
    |
    */

        $all_client_designations = [
            45,
            39,
            76,
            71,
            72,
            77,
            128
        ];

        $can_view_all_clients = (
            $user_type === 1 ||
            in_array(
                $designation_id,
                $all_client_designations,
                true
            )
        );


        /*
    |--------------------------------------------------------------------------
    | GET ASSIGNED CLIENTS
    |--------------------------------------------------------------------------
    */

        $assigned_client_ids = [];

        if (!$can_view_all_clients) {

            $assign_query = $this->db
                ->select('client_id')
                ->from('tbl_client_assign_team')
                ->where('user_id', $user_id)
                ->get();

            if (!$assign_query) {

                echo json_encode([
                    'status'  => false,
                    'message' => 'Assigned client query failed',
                    'error'   => $this->db->error()
                ]);

                return;
            }

            foreach ($assign_query->result() as $row) {

                if (!empty($row->client_id)) {
                    $assigned_client_ids[] =
                        (int)$row->client_id;
                }
            }

            $assigned_client_ids = array_values(
                array_unique($assigned_client_ids)
            );
        }


        /*
    |--------------------------------------------------------------------------
    | COMMON FILTER FUNCTION
    |--------------------------------------------------------------------------
    */

        $apply_filters = function () use (
            $can_view_all_clients,
            $assigned_client_ids,
            $client_id,
            $category,
            $type,
            $status,
            $start_date,
            $end_date
        ) {

            /*
        |--------------------------------------------------------------------------
        | PARENT BOM ONLY
        |--------------------------------------------------------------------------
        */

            $this->db->where(
                'b.parent_bom_id IS NULL',
                null,
                false
            );


            /*
        |--------------------------------------------------------------------------
        | USER CLIENT PERMISSION
        |--------------------------------------------------------------------------
        */

            if (!$can_view_all_clients) {

                if (!empty($assigned_client_ids)) {

                    $this->db->where_in(
                        'b.client_id',
                        $assigned_client_ids
                    );
                } else {

                    // No client assigned
                    $this->db->where(
                        'b.client_id',
                        0
                    );
                }
            }


            /*
        |--------------------------------------------------------------------------
        | CLIENT FILTER
        |--------------------------------------------------------------------------
        */

            if (
                $client_id !== '' &&
                $client_id !== null &&
                is_numeric($client_id) &&
                (int)$client_id > 0
            ) {

                $this->db->where(
                    'b.client_id',
                    (int)$client_id
                );
            }


            /*
        |--------------------------------------------------------------------------
        | CATEGORY FILTER
        |--------------------------------------------------------------------------
        */

            if (!empty($category)) {

                $this->db->where(
                    'b.category',
                    $category
                );
            }


            /*
        |--------------------------------------------------------------------------
        | TYPE FILTER
        |--------------------------------------------------------------------------
        */

            // if (!empty($type)) {

            // $this->db->where(
            // 'b.type',
            // $type
            // );
            // }

            $allowed_bom_types = [
                'Cutting List Wordrobe',
                'Cutting List Kitchen',
                'BOM 3'
            ];

            $this->db->where_in(
                'b.type',
                $allowed_bom_types
            );

            /*
        |--------------------------------------------------------------------------
        | STATUS FILTER
        |--------------------------------------------------------------------------
        */

            if (!empty($status)) {

                $this->db->where(
                    'b.status',
                    $status
                );
            }


            /*
        |--------------------------------------------------------------------------
        | DATE RANGE FILTER
        |--------------------------------------------------------------------------
        */

            if (
                !empty($start_date) &&
                !empty($end_date)
            ) {

                $this->db->where(
                    'DATE(b.created_date) >=',
                    $start_date
                );

                $this->db->where(
                    'DATE(b.created_date) <=',
                    $end_date
                );
            } elseif (!empty($start_date)) {

                $this->db->where(
                    'DATE(b.created_date) >=',
                    $start_date
                );
            } elseif (!empty($end_date)) {

                $this->db->where(
                    'DATE(b.created_date) <=',
                    $end_date
                );
            }
        };


        /*
    |--------------------------------------------------------------------------
    | TOTAL RECORD COUNT
    |--------------------------------------------------------------------------
    */

        $this->db->from('tbl_client_bom b');

        $apply_filters();

        $totalRecords =
            $this->db->count_all_results();


        /*
    |--------------------------------------------------------------------------
    | MAIN BOM QUERY
    |--------------------------------------------------------------------------
    */

        $this->db
            ->select('
            b.*,
            c.name as client_name,
            c.client_sr_id as client_sr_id
        ')
            ->from('tbl_client_bom b')
            ->join(
                'tbl_client c',
                'c.client_id = b.client_id',
                'left'
            );


        /*
    | Apply same filters
    */

        $apply_filters();


        /*
    | Order + Pagination
    */

        $this->db->order_by(
            'b.id',
            'DESC'
        );

        $this->db->limit(
            $limit,
            $offset
        );


        /*
    | Execute
    */

        $query = $this->db->get();


        if (!$query) {

            echo json_encode([
                'status'  => false,
                'message' => 'BOM query failed',
                'error'   => $this->db->error()
            ]);

            return;
        }


        $parent_boms =
            $query->result();


        /*
    |--------------------------------------------------------------------------
    | GET CHILD BOMS
    |--------------------------------------------------------------------------
    */

        $children_by_parent = [];


        if (!empty($parent_boms)) {

            $parent_ids = [];


            foreach ($parent_boms as $parent) {

                $parent_ids[] =
                    (int)$parent->id;
            }


            /*
        | Fetch all children in single query
        */

            $child_query = $this->db
                ->where_in(
                    'parent_bom_id',
                    $parent_ids
                )
                ->order_by(
                    'id',
                    'ASC'
                )
                ->get(
                    'tbl_client_bom'
                );


            if ($child_query) {

                foreach (
                    $child_query->result()
                    as $child
                ) {

                    $parent_id =
                        (int)$child->parent_bom_id;


                    if (
                        !isset(
                            $children_by_parent[$parent_id]
                        )
                    ) {

                        $children_by_parent[$parent_id] = [];
                    }


                    $children_by_parent[$parent_id][] = $child;
                }
            }
        }


        /*
    |--------------------------------------------------------------------------
    | UPLOAD FILE BASE URL
    |--------------------------------------------------------------------------
    */

        $upload_base_url =
            'https://crm.hcinterior.in/uploads/';


        /*
    |--------------------------------------------------------------------------
    | FORMAT UPLOAD FILE FUNCTION
    |--------------------------------------------------------------------------
    */

        $format_upload_file = function ($raw)
        use ($upload_base_url) {

            $files = [];


            if (empty($raw)) {
                return $files;
            }


            /*
        | Decode JSON
        */

            $decoded =
                json_decode(
                    $raw,
                    true
                );


            /*
        |--------------------------------------------------------------------------
        | JSON FILE FORMAT
        |--------------------------------------------------------------------------
        |
        | [
        |   {
        |      "fileName": "example.pdf",
        |      "path": "uploads/example.pdf",
        |      "fullPath": "/home/.../uploads/example.pdf"
        |   }
        | ]
        |
        */

            if (is_array($decoded)) {

                foreach ($decoded as $file) {

                    /*
                | Object/Array format
                */

                    if (
                        is_array($file) &&
                        !empty($file['fileName'])
                    ) {

                        $file_name =
                            basename(
                                $file['fileName']
                            );


                        $files[] =
                            $upload_base_url .
                            rawurlencode(
                                $file_name
                            );
                    }


                    /*
                | Simple filename format
                */ elseif (
                        is_string($file) &&
                        trim($file) !== ''
                    ) {

                        $file_name =
                            basename(
                                trim($file)
                            );


                        $files[] =
                            $upload_base_url .
                            rawurlencode(
                                $file_name
                            );
                    }
                }
            } else {

                /*
            |--------------------------------------------------------------------------
            | DIRECT FILE NAME FALLBACK
            |--------------------------------------------------------------------------
            */

                $file_name =
                    basename(
                        trim($raw)
                    );


                if (!empty($file_name)) {

                    $files[] =
                        $upload_base_url .
                        rawurlencode(
                            $file_name
                        );
                }
            }


            return $files;
        };


        /*
    |--------------------------------------------------------------------------
    | FORMAT FINAL RESPONSE
    |--------------------------------------------------------------------------
    */

        $data_output = [];


        foreach ($parent_boms as $parent) {

            $record =
                (array)$parent;


            /*
        | Convert IDs to integer
        */

            $record['id'] =
                (int)$parent->id;

            $record['client_id'] =
                (int)$parent->client_id;


            /*
        |--------------------------------------------------------------------------
        | FIX PARENT upload_file
        |--------------------------------------------------------------------------
        */

            if (
                property_exists(
                    $parent,
                    'upload_file'
                )
            ) {

                $record['upload_file'] =
                    $format_upload_file(
                        $parent->upload_file
                    );
            }


            /*
        |--------------------------------------------------------------------------
        | CHILD BOMs
        |--------------------------------------------------------------------------
        */

            $children = [];


            if (
                isset(
                    $children_by_parent[(int)$parent->id]
                )
            ) {

                foreach (
                    $children_by_parent[(int)$parent->id]
                    as $child
                ) {

                    $child_record =
                        (array)$child;


                    /*
                | Convert IDs
                */

                    $child_record['id'] =
                        (int)$child->id;

                    $child_record['client_id'] =
                        (int)$child->client_id;

                    $child_record['parent_bom_id'] =
                        (int)$child->parent_bom_id;


                    /*
                |--------------------------------------------------------------------------
                | FIX CHILD upload_file
                |--------------------------------------------------------------------------
                */

                    if (
                        property_exists(
                            $child,
                            'upload_file'
                        )
                    ) {

                        $child_record['upload_file'] =
                            $format_upload_file(
                                $child->upload_file
                            );
                    }


                    $children[] =
                        $child_record;
                }
            }


            /*
        | Attach Children
        */

            $record['children'] =
                $children;


            /*
        | Child Count
        */

            $record['total_children'] =
                count($children);


            /*
        | Add final record
        */

            $data_output[] =
                $record;
        }


        /*
    |--------------------------------------------------------------------------
    | PAGINATION INFO
    |--------------------------------------------------------------------------
    */

        $total_pages =
            $limit > 0
            ? (int)ceil(
                $totalRecords / $limit
            )
            : 0;


        /*
    |--------------------------------------------------------------------------
    | FINAL RESPONSE
    |--------------------------------------------------------------------------
    */

        echo json_encode([

            'status' =>
            true,

            'message' =>
            'BOM list fetched successfully',

            /*
        | Applied Filters
        */

            'filters' => [

                'client_id' =>
                $client_id,

                'category' =>
                $category,

                'type' =>
                $type,

                'status' =>
                $status,

                'start_date' =>
                $start_date,

                'end_date' =>
                $end_date
            ],

            /*
        | Pagination
        */

            'page' =>
            $page,

            'limit' =>
            $limit,

            'total' =>
            (int)$totalRecords,

            'total_pages' =>
            $total_pages,

            'has_next_page' =>
            $page < $total_pages,

            'has_previous_page' =>
            $page > 1,

            /*
        | BOM Data
        */

            'data' =>
            $data_output

        ]);
    }



    /**
     * API: BOQ List
     *
     * Method: POST
     *
     * Payload:
     * {
     *     "client_id": 395,
     *     "page": 1,
     *     "limit": 20
     * }
     */
    public function boq_list()
    {
        header('Content-Type: application/json');

        $this->load->helper('api_helper');

        /*
    ============================================================
    VALIDATE TOKEN
    ============================================================
    */

        $user = validate_api_token();

        if (empty($user) || empty($user->user_id)) {
            echo json_encode([
                'status'  => false,
                'message' => 'Invalid or expired token'
            ]);
            return;
        }

        $user_id = (int)$user->user_id;


        /*
    ============================================================
    GET USER ROLE / DESIGNATION
    ============================================================
    */

        $user_info = $this->db
            ->where('user_id', $user_id)
            ->get('tbl_users')
            ->row();

        $account_details = $this->db
            ->where('user_id', $user_id)
            ->get('tbl_account_details')
            ->row();

        $user_type = !empty($user_info)
            ? (int)$user_info->role_id
            : 0;

        $designation_id = !empty($account_details)
            ? (int)$account_details->designations_id
            : 0;


        /*
    ============================================================
    READ PAYLOAD
    ============================================================
    */

        $json = json_decode(
            file_get_contents('php://input'),
            true
        );

        if (!is_array($json)) {
            $json = [];
        }

        $raw_client_id = $json['client_id']
            ?? $this->input->get_post('client_id', true);

        $page = $json['page']
            ?? $this->input->get_post('page', true)
            ?? 1;

        $limit = $json['limit']
            ?? $this->input->get_post('limit', true)
            ?? 20;


        /*
    ============================================================
    VALIDATE AND RESOLVE CLIENT ID
    Supports numeric ID (616), SR ID ("HC101876"), or numeric SR string ("101876")
    ============================================================
    */

        if (empty($raw_client_id)) {
            echo json_encode([
                'status'  => false,
                'message' => 'client_id is required'
            ]);
            return;
        }

        $client_query = $this->db
            ->select('client_id, client_sr_id, leads_id, name, email, mobile')
            ->group_start()
                ->where('client_id', $raw_client_id)
                ->or_where('client_sr_id', $raw_client_id)
                ->or_where('client_sr_id', 'HC' . $raw_client_id)
            ->group_end()
            ->get('tbl_client');
        $client = $client_query->row();

        if (empty($client)) {
            echo json_encode([
                'status'  => false,
                'message' => 'Client not found'
            ]);
            return;
        }

        $client_id = (int)$client->client_id;

        $page = (
            is_numeric($page) &&
            (int)$page > 0
        ) ? (int)$page : 1;

        $limit = (
            is_numeric($limit) &&
            (int)$limit > 0
        ) ? (int)$limit : 20;

        // Maximum limit
        if ($limit > 100) {
            $limit = 100;
        }

        $offset = ($page - 1) * $limit;


        /*
    ============================================================
    USER VISIBILITY
    ============================================================

    Admin + Special Designations
    => All clients

    Normal User
    => Assigned clients only
    ============================================================
    */

        $all_client_designations = [
            45,
            39,
            76,
            71,
            72,
            77,
            128
        ];

        $can_view_all_clients = (
            $user_type == 1 ||
            in_array(
                $designation_id,
                $all_client_designations
            )
        );


        /*
    ============================================================
    CHECK CLIENT ASSIGNMENT
    ============================================================
    */

        if (!$can_view_all_clients) {

            $assigned = $this->db
                ->where('client_id', $client_id)
                ->where('user_id', $user_id)
                ->get('tbl_client_assign_team')
                ->row();

            if (empty($assigned)) {
                echo json_encode([
                    'status'  => false,
                    'message' => 'You are not assigned to this client'
                ]);
                return;
            }
        }


        /*
    ============================================================
    CHECK LEAD ID & CLIENT ID FOR PROPOSALS
    ============================================================
    */

        if (empty($client->leads_id) && empty($client->client_id)) {
            echo json_encode([
                'status'  => true,
                'message' => 'No BOQ found for this client',

                'client' => [
                    'client_id'    => (int)$client->client_id,
                    'client_sr_id' => $client->client_sr_id ?? '-',
                    'client_name'  => $client->name ?? '-',
                    'email'        => $client->email ?? '',
                    'mobile'       => $client->mobile ?? ''
                ],

                'page'        => $page,
                'limit'       => $limit,
                'total'       => 0,
                'total_pages' => 0,
                'latest_boq'  => null,
                'old_boq'     => []
            ]);

            return;
        }


        /*
    ============================================================
    PRICE VIEW PERMISSION
    ============================================================
    */

        $show_price = false;

        /*
    Admin OR BOQ price permission
    */

        if (
            $user_type == 1 ||
            check_permission('boq_with_price_view')
        ) {
            $show_price = true;
        }


        /*
    ============================================================
    CHECK LEAD LEVEL PERMISSION
    ============================================================
    */

        $lead = null;
        if (!empty($client->leads_id)) {
            $lead = $this->db
                ->select('permission')
                ->where('leads_id', $client->leads_id)
                ->get('tbl_leads')
                ->row();
        }

        if (
            !empty($lead) &&
            !empty($lead->permission)
        ) {

            $permission_array = json_decode(
                $lead->permission,
                true
            );

            if (
                is_array($permission_array) &&
                isset($permission_array[$user_id])
            ) {
                $show_price = true;
            }
        }


        /*
    ============================================================
    WITHOUT PRICE PDF PERMISSION
    ============================================================

    Mobile operation PDF URL ko direct return kar rahe hain.
    ============================================================
    */

        $can_view_without_price_pdf = true;


        /*
    ============================================================
    TOTAL BOQ COUNT
    ============================================================
    */

        $this->db->group_start();
        if (!empty($client->leads_id)) {
            $this->db->where('lead_id', $client->leads_id);
            $this->db->or_where('client_id', $client_id);
        } else {
            $this->db->where('client_id', $client_id);
        }
        $this->db->group_end();
        $total_records = $this->db->count_all_results('proposals');


        /*
    ============================================================
    FETCH BOQ LIST
    ============================================================

    Latest proposal = highest ID
    ============================================================
    */

        $this->db->group_start();
        if (!empty($client->leads_id)) {
            $this->db->where('lead_id', $client->leads_id);
            $this->db->or_where('client_id', $client_id);
        } else {
            $this->db->where('client_id', $client_id);
        }
        $this->db->group_end();

        $boq_list = $this->db
            ->order_by('id', 'DESC')
            ->limit($limit, $offset)
            ->get('proposals')
            ->result();


        /*
    ============================================================
    FORMAT BOQ DATA
    ============================================================
    */

        $formatted_boq = [];

        foreach ($boq_list as $boq) {

            /*
        --------------------------------------------------------
        STATUS
        --------------------------------------------------------
        */

            $status = !empty($boq->status)
                ? $boq->status
                : '';


            /*
        ========================================================
        PDF WITH PRICE
        ========================================================

        Existing Admin PDF
        ========================================================
        */

            $pdf_with_price = base_url(
                'admin/proposals/pdf/generate_pdf/' .
                    $boq->id . '/' .
                    $client_id
            );


            /*
        ========================================================
        PDF WITHOUT PRICE
        ========================================================

        FINAL MOBILE URL

        Example:

        https://crm.hcinterior.in/mobileapi/client/
        operation_pdf/14903/395

        14903 = proposals.id
        395   = client_id

        ========================================================
        */

            $pdf_without_price = base_url(
                'mobileapi/client/operation_pdf/' .
                    $boq->id . '/' .
                    $client_id
            );


            /*
        ========================================================
        BOQ ITEM
        ========================================================
        */

            $item = [

                'id' => (int)$boq->id,

                'client_id' => $client_id,

                'lead_id' => isset($boq->lead_id)
                    ? (int)$boq->lead_id
                    : (int)$client->leads_id,

                'ref_no' => $boq->ref_no ?? '',

                'proposal_date' =>
                $boq->proposal_date ?? null,

                'phone' =>
                $boq->phone ?? '',

                'status' =>
                $status,

                'exclusive_product' =>
                !empty($boq->exclusive_product)
                    ? true
                    : false,

                /*
            ----------------------------------------------------
            PRICE PERMISSION
            ----------------------------------------------------
            */

                'can_view_price' =>
                $show_price,

                /*
            ----------------------------------------------------
            WITH PRICE PDF
            ----------------------------------------------------
            */

                'pdf_with_price' =>
                $show_price
                    ? $pdf_with_price
                    : null,

                /*
            ----------------------------------------------------
            WITHOUT PRICE PDF
            ----------------------------------------------------

            Always return mobile operation PDF URL
            ----------------------------------------------------
            */

                'pdf_without_price' =>
                $pdf_without_price
            ];


            /*
        ========================================================
        PRICE DATA
        ========================================================
        */

            if ($show_price) {

                $item['grand_total'] =
                    isset($boq->grand_total)
                    ? (float)$boq->grand_total
                    : 0;

                $item['site_handling'] =
                    isset($boq->siteHandling)
                    ? (float)$boq->siteHandling
                    : 0;

                $item['total_to_be_paid'] =
                    isset($boq->totalToBePaid)
                    ? (float)$boq->totalToBePaid
                    : 0;
            } else {

                /*
            Unauthorized users ko price nahi milega
            */

                $item['grand_total'] = null;

                $item['site_handling'] = null;

                $item['total_to_be_paid'] = null;
            }


            /*
        Add BOQ
        */

            $formatted_boq[] = $item;
        }


        /*
    ============================================================
    LATEST BOQ + OLD BOQ
    ============================================================

    Page 1:
        First record = latest BOQ
        Remaining    = old BOQ

    Other pages:
        All records = old BOQ
    ============================================================
    */

        $latest_boq = null;
        $old_boq    = [];

        if (!empty($formatted_boq)) {

            if ($page == 1) {

                /*
            Latest BOQ
            */

                $latest_boq = $formatted_boq[0];


                /*
            Remaining BOQs
            */

                $old_boq = array_slice(
                    $formatted_boq,
                    1
                );
            } else {

                $old_boq = $formatted_boq;
            }
        }


        /*
    ============================================================
    PAGINATION
    ============================================================
    */

        $total_pages = $limit > 0
            ? (int)ceil($total_records / $limit)
            : 0;

        $has_next_page =
            $page < $total_pages;

        $has_previous_page =
            $page > 1;


        /*
    ============================================================
    FINAL RESPONSE
    ============================================================
    */

        echo json_encode([

            'status' => true,

            'message' =>
            'BOQ list fetched successfully',

            /*
        --------------------------------------------------------
        CLIENT
        --------------------------------------------------------
        */

            'client' => [

                'client_id' =>
                (int)$client->client_id,

                'client_sr_id' =>
                $client->client_sr_id ?? '-',

                'client_name' =>
                $client->name ?? '-',

                'email' =>
                $client->email ?? '',

                'mobile' =>
                $client->mobile ?? '',

                'lead_id' =>
                (int)$client->leads_id
            ],


            /*
        --------------------------------------------------------
        PERMISSIONS
        --------------------------------------------------------
        */

            'permissions' => [

                'can_view_price' =>
                $show_price,

                'can_view_without_price_pdf' =>
                $can_view_without_price_pdf
            ],


            /*
        --------------------------------------------------------
        PAGINATION
        --------------------------------------------------------
        */

            'page' =>
            $page,

            'limit' =>
            $limit,

            'total' =>
            (int)$total_records,

            'total_pages' =>
            $total_pages,

            'has_next_page' =>
            $has_next_page,

            'has_previous_page' =>
            $has_previous_page,


            /*
        --------------------------------------------------------
        BOQ DATA
        --------------------------------------------------------
        */

            'latest_boq' =>
            $latest_boq,

            'old_boq' =>
            $old_boq
        ]);
    }

    public function operation_pdf($id = NULL, $client_id = NULL)
    {
        /*
    |--------------------------------------------------------------------------
    | VALIDATE INPUT
    |--------------------------------------------------------------------------
    */

        if (empty($id) || empty($client_id)) {
            show_error('Proposal ID and Client ID are required.', 400);
            return;
        }

        $id        = (int)$id;
        $client_id = (int)$client_id;


        /*
    |--------------------------------------------------------------------------
    | GET CLIENT
    |--------------------------------------------------------------------------
    */

        $data['client_details'] = $this->db
            ->where('client_id', $client_id)
            ->get('tbl_client')
            ->row();

        if (empty($data['client_details'])) {
            show_404();
            return;
        }


        /*
    |--------------------------------------------------------------------------
    | GET PROPOSAL
    |--------------------------------------------------------------------------
    */

        $data['proposals_info'] = $this->db
            ->where('id', $id)
            ->get('proposals')
            ->row();

        if (empty($data['proposals_info'])) {
            show_404();
            return;
        }


        /*
    |--------------------------------------------------------------------------
    | SECURITY CHECK
    |--------------------------------------------------------------------------
    |
    | Make sure requested proposal actually belongs to this client's lead.
    |--------------------------------------------------------------------------
    */

        if (
            !empty($data['client_details']->leads_id) &&
            !empty($data['proposals_info']->lead_id) &&
            (int)$data['client_details']->leads_id !==
            (int)$data['proposals_info']->lead_id
        ) {
            show_error(
                'This proposal does not belong to this client.',
                403
            );
            return;
        }


        /*
    |--------------------------------------------------------------------------
    | BASIC PAGE DATA
    |--------------------------------------------------------------------------
    */

        $data['page']       = lang('sales');
        $data['sub_active'] = lang('proposals');
        $data['title']      = lang('proposals');
        $data['proposal_id'] = $id;
        $data['client_id']   = $client_id;


        /*
    |--------------------------------------------------------------------------
    | ALL CLIENTS
    |--------------------------------------------------------------------------
    |
    | Keep this because existing operation_pdf view may use it.
    |--------------------------------------------------------------------------
    */

        $this->proposal_model->_table_name = 'tbl_client';
        $this->proposal_model->_order_by   = 'client_id';

        $data['all_client'] =
            $this->proposal_model->get();


        /*
    |--------------------------------------------------------------------------
    | PERMISSION USERS
    |--------------------------------------------------------------------------
    */

        $data['permission_user'] =
            $this->proposal_model
            ->all_permission_user('140');


        /*
    |--------------------------------------------------------------------------
    | CATEGORY LOCATIONS
    |--------------------------------------------------------------------------
    */

        $this->proposal_model->_table_name =
            'tbl_category_location';

        $this->proposal_model->_order_by =
            'category_location';

        $data['category_location'] =
            $this->proposal_model->get_by([
                'category_location_id >' => 0
            ]);


        /*
    |--------------------------------------------------------------------------
    | MAIN CATEGORIES
    |--------------------------------------------------------------------------
    */

        $this->proposal_model->_table_name =
            'tbl_category';

        $this->proposal_model->_order_by =
            'category_name';

        $data['all_category'] =
            $this->proposal_model->get_by([
                'status'           => 1,
                'main_category_id' => 0
            ]);


        /*
    |--------------------------------------------------------------------------
    | SUB CATEGORIES
    |--------------------------------------------------------------------------
    */

        $data['all_subcategory'] =
            $this->proposal_model->get_by([
                'status'             => 1,
                'main_category_id !=' => 0
            ]);


        /*
    |--------------------------------------------------------------------------
    | LEADS
    |--------------------------------------------------------------------------
    */

        $data['leads'] = $this->db
            ->select('*')
            ->from('tbl_leads')
            ->order_by('contact_name', 'ASC')
            ->get()
            ->result();


        /*
    |--------------------------------------------------------------------------
    | PROPOSAL
    |--------------------------------------------------------------------------
    |
    | Keeping array format because existing PDF view may use:
    | $proposals[0]['...']
    |--------------------------------------------------------------------------
    */

        $data['proposals'] = $this->db
            ->select('*')
            ->from('proposals')
            ->where('id', $id)
            ->get()
            ->result_array();


        /*
    |--------------------------------------------------------------------------
    | PROPOSAL FLOORS
    |--------------------------------------------------------------------------
    */

        $data['proposal_floors'] = $this->db
            ->select('*')
            ->from('proposal_floors')
            ->where('proposal_id', $id)
            ->order_by('id', 'ASC')
            ->get()
            ->result_array();


        /*
    |--------------------------------------------------------------------------
    | FLOOR COUNT
    |--------------------------------------------------------------------------
    */

        $data['proposals_count'] = $this->db
            ->where('proposal_id', $id)
            ->count_all_results('proposal_floors');


        /*
    |--------------------------------------------------------------------------
    | FLOOR CATEGORIES
    |--------------------------------------------------------------------------
    */

        $data['proposal_floor_categories'] =
            $this->db
            ->select('*')
            ->from('proposal_floor_categories')
            ->where('proposal_id', $id)
            ->get()
            ->result_array();


        /*
    |--------------------------------------------------------------------------
    | PROPOSAL ITEMS
    |--------------------------------------------------------------------------
    */

        $data['proposal_items'] = $this->db
            ->select('
            pi.*,
            si.item_name AS saved_item_name,
            si.upload_file
        ')
            ->from('proposal_items pi')
            ->join(
                'tbl_saved_items si',
                'si.saved_items_id = pi.item_id',
                'left'
            )
            ->where('pi.proposal_id', $id)
            ->get()
            ->result_array();


        /*
    |--------------------------------------------------------------------------
    | ITEM IMAGE URL
    |--------------------------------------------------------------------------
    */

        if (!empty($data['proposal_items'])) {

            foreach ($data['proposal_items'] as &$item) {

                $item['image_url'] =
                    base_url('uploads/no-image.png');

                if (empty($item['upload_file'])) {
                    continue;
                }

                $files = json_decode(
                    $item['upload_file'],
                    true
                );

                if (
                    !empty($files) &&
                    is_array($files) &&
                    !empty($files[0])
                ) {

                    /*
                 * Prefer fileName because we already found
                 * stored fullPath can contain server filesystem path.
                 */

                    if (!empty($files[0]['fileName'])) {

                        $item['image_url'] =
                            base_url(
                                'uploads/' .
                                    $files[0]['fileName']
                            );
                    } elseif (!empty($files[0]['path'])) {

                        $item['image_url'] =
                            base_url(
                                ltrim(
                                    $files[0]['path'],
                                    '/'
                                )
                            );
                    }
                }
            }

            unset($item);
        }


        /*
    |--------------------------------------------------------------------------
    | ITEM ADDONS
    |--------------------------------------------------------------------------
    */

        $data['proposal_item_addons'] =
            $this->db
            ->select('*')
            ->from('proposal_item_addons')
            ->where('proposal_id', $id)
            ->get()
            ->result_array();


        /*
    |--------------------------------------------------------------------------
    | EXCLUSIVE PRODUCTS
    |--------------------------------------------------------------------------
    */

        $data['exclusive_product'] =
            $this->db
            ->select('*')
            ->from('exclusive_product')
            ->where('proposals_id', $id)
            ->get()
            ->result_array();


        /*
    |--------------------------------------------------------------------------
    | DOMPDF OPTIONS
    |--------------------------------------------------------------------------
    */

        $options = new Options();

        $options->set(
            'isHtml5ParserEnabled',
            true
        );

        $options->set(
            'isRemoteEnabled',
            true
        );


        /*
    |--------------------------------------------------------------------------
    | CREATE DOMPDF
    |--------------------------------------------------------------------------
    */

        $dompdf = new Dompdf($options);


        /*
    |--------------------------------------------------------------------------
    | LOAD EXISTING PDF VIEW
    |--------------------------------------------------------------------------
    |
    | Same existing view:
    |
    | application/views/admin/proposals/hcinvoice/operation_pdf.php
    |--------------------------------------------------------------------------
    */

        $html = $this->load->view(
            'admin/proposals/hcinvoice/operation_pdf',
            $data,
            TRUE
        );


        /*
    |--------------------------------------------------------------------------
    | GENERATE PDF
    |--------------------------------------------------------------------------
    */

        $dompdf->loadHtml($html);

        $dompdf->setPaper(
            'A4',
            'portrait'
        );

        $dompdf->render();


        /*
    |--------------------------------------------------------------------------
    | DISPLAY PDF IN BROWSER
    |--------------------------------------------------------------------------
    |
    | Attachment false = browser me open hoga.
    |--------------------------------------------------------------------------
    */

        $dompdf->stream(
            'Proposal_' . $id . '.pdf',
            [
                'Attachment' => false
            ]
        );

        exit;
    }


    /**
     * API: Execution Timeline List
     *
     * Method: POST
     *
     * Payload:
     * {
     *     "client_id": 395
     * }
     */
    public function execution_timeline()
    {
        header('Content-Type: application/json');

        $this->load->helper('api_helper');

        /*
    ============================================================
    VALIDATE TOKEN
    ============================================================
    */

        $user = validate_api_token();

        if (empty($user) || empty($user->user_id)) {
            echo json_encode([
                'status'  => false,
                'message' => 'Invalid or expired token'
            ]);
            return;
        }

        $user_id = (int)$user->user_id;


        /*
    ============================================================
    GET USER INFO
    ============================================================
    */

        $user_info = $this->db
            ->where('user_id', $user_id)
            ->get('tbl_users')
            ->row();

        $account_details = $this->db
            ->where('user_id', $user_id)
            ->get('tbl_account_details')
            ->row();

        $user_type = !empty($user_info)
            ? (int)$user_info->role_id
            : 0;

        $designation_id = !empty($account_details)
            ? (int)$account_details->designations_id
            : 0;


        /*
    ============================================================
    READ PAYLOAD
    ============================================================
    */

        $json = json_decode(
            file_get_contents('php://input'),
            true
        );

        if (!is_array($json)) {
            $json = [];
        }

        $client_id = $json['client_id']
            ?? $this->input->get_post('client_id', true);


        /*
    ============================================================
    CLIENT ID REQUIRED
    ============================================================
    */

        if (empty($client_id) || !is_numeric($client_id)) {
            echo json_encode([
                'status'  => false,
                'message' => 'client_id is required'
            ]);
            return;
        }

        $client_id = (int)$client_id;


        /*
    ============================================================
    CHECK CLIENT EXISTS
    ============================================================
    */

        $client = $this->db
            ->select('
            client_id,
            client_sr_id,
            name,
            email,
            mobile
        ')
            ->where('client_id', $client_id)
            ->get('tbl_client')
            ->row();

        if (empty($client)) {
            echo json_encode([
                'status'  => false,
                'message' => 'Client not found'
            ]);
            return;
        }


        /*
    ============================================================
    CLIENT VISIBILITY
    ============================================================
    */

        $all_client_designations = [
            45,
            39,
            76,
            71,
            72,
            77,
            128
        ];

        $can_view_all_clients = (
            $user_type == 1 ||
            in_array(
                $designation_id,
                $all_client_designations
            )
        );


        /*
    ============================================================
    CHECK CLIENT ASSIGNMENT
    ============================================================

    Admin / Special Designation
        => Any client

    Normal User
        => Assigned client only
    ============================================================
    */

        if (!$can_view_all_clients) {

            $assigned = $this->db
                ->where('client_id', $client_id)
                ->where('user_id', $user_id)
                ->get('tbl_client_assign_team')
                ->row();

            if (empty($assigned)) {
                echo json_encode([
                    'status'  => false,
                    'message' => 'You are not assigned to this client'
                ]);
                return;
            }
        }


        /*
    ============================================================
    PERMISSIONS
    ============================================================
    */

        $can_view_timeline = (
            $user_type == 1 ||
            check_permission('execution_timeline_only_view') ||
            check_permission('execution_timeline_edit')
        );

        $can_edit_timeline = (
            $user_type == 1 ||
            check_permission('execution_timeline_edit')
        );


        /*
    ============================================================
    VIEW PERMISSION CHECK
    ============================================================
    */

        // if (!$can_view_timeline) {
        // echo json_encode([
        // 'status'  => false,
        // 'message' => 'You do not have permission to view execution timeline'
        // ]);
        // return;
        // }


        /*
    ============================================================
    CHECK EXISTING TIMELINE
    ============================================================
    */

        $existing = $this->db
            ->where('client_id', $client_id)
            ->count_all_results('tbl_client_timeline');


        /*
    ============================================================
    CREATE DEFAULT TIMELINE
    ============================================================

    Agar client ki timeline nahi bani hai,
    to default tasks automatically create honge.
    ============================================================
    */

        if ($existing == 0) {

            $tasks = [
                'KT meetings done',
                'documentation',
                'call to cx',
                'cx end documenattion done',
                'floor protection order',
                'electrical material order',
                'plumbing material order',
                'Demolition',
                'debris removal',
                'civil material order',
                'brick work + few repairing',
                'plaster',
                'falceiling gypsum with ceiling electrical',
                'Kitchen ceiling (punning)',
                'wall punning',
                'internal plumbing of kitchen',
                'internal plumbing of washrooms 2nos',
                'water proofing other areas on plater',
                'slab casting',
                'PCC of bathroom',
                'Tiling bathroom',
                'tiling of all rooms and living and kitchen',
                'SS gate order',
                'Repairing of chiseling and dhar core',
                'validation',
                'Wall electrical',
                'Aluminium measurement',
                'ceiling light installation',
                'Putty & primer base coat',
                'cleaning of all civil and debris',
                'dispatch',
                'carpenter align same day hardware check with BOM and hardware list',
                'mail to factory if wooden 1st slot and final slot have gap more hen 3 days',
                'kitchen counter top installation & dedo tile isnatllation',
                'handover',
                'deepcleaning',
                'make snag list',
                'closing with final touchup Final touchup'
            ];


            /*
        --------------------------------------------------------
        INSERT DEFAULT TASKS
        --------------------------------------------------------
        */

            $insert_data = [];

            foreach ($tasks as $task) {

                $insert_data[] = [
                    'client_id' => $client_id,
                    'task_name' => $task
                ];
            }


            if (!empty($insert_data)) {

                $this->db->insert_batch(
                    'tbl_client_timeline',
                    $insert_data
                );
            }
        }


        /*
    ============================================================
    FETCH TIMELINE
    ============================================================
    */

        $timeline = $this->db
            ->where('client_id', $client_id)
            ->order_by('id', 'ASC')
            ->get('tbl_client_timeline')
            ->result();


        /*
    ============================================================
    FORMAT TIMELINE
    ============================================================
    */

        $timeline_data = [];

        foreach ($timeline as $row) {

            /*
        --------------------------------------------------------
        FORMAT START DATE
        --------------------------------------------------------
        */

            $start_date = null;

            if (
                !empty($row->start_date) &&
                $row->start_date != '0000-00-00'
            ) {
                $start_date = date(
                    'Y-m-d',
                    strtotime($row->start_date)
                );
            }


            /*
        --------------------------------------------------------
        FORMAT END DATE
        --------------------------------------------------------
        */

            $end_date = null;

            if (
                !empty($row->end_date) &&
                $row->end_date != '0000-00-00'
            ) {
                $end_date = date(
                    'Y-m-d',
                    strtotime($row->end_date)
                );
            }


            /*
        --------------------------------------------------------
        DURATION
        --------------------------------------------------------
        */

            $duration = !empty($row->duration)
                ? (int)$row->duration
                : 0;


            /*
        --------------------------------------------------------
        VALIDATION SPECIAL ROW
        --------------------------------------------------------
        */

            $is_validation = (
                strtolower(trim($row->task_name)) === 'validation'
            );


            /*
        --------------------------------------------------------
        OUTPUT
        --------------------------------------------------------
        */

            $timeline_data[] = [

                'id' =>
                (int)$row->id,

                'client_id' =>
                (int)$row->client_id,

                'task_name' =>
                $row->task_name,

                'start_date' =>
                $start_date,

                'end_date' =>
                $end_date,

                'duration' =>
                $duration,

                'is_validation' =>
                $is_validation
            ];
        }


        /*
    ============================================================
    RESPONSE
    ============================================================
    */

        echo json_encode([

            'status' => true,

            'message' =>
            'Execution timeline fetched successfully',

            /*
        --------------------------------------------------------
        CLIENT
        --------------------------------------------------------
        */

            'client' => [

                'client_id' =>
                (int)$client->client_id,

                'client_sr_id' =>
                $client->client_sr_id ?? '-',

                'client_name' =>
                $client->name ?? '-',

                'email' =>
                $client->email ?? '',

                'mobile' =>
                $client->mobile ?? ''
            ],


            /*
        --------------------------------------------------------
        PERMISSIONS
        --------------------------------------------------------
        */

            'permissions' => [

                'can_view' =>
                $can_view_timeline,

                'can_edit' =>
                $can_edit_timeline
            ],


            /*
        --------------------------------------------------------
        TOTAL
        --------------------------------------------------------
        */

            'total' =>
            count($timeline_data),


            /*
        --------------------------------------------------------
        TIMELINE
        --------------------------------------------------------
        */

            'data' =>
            $timeline_data
        ]);
    }



    /**
     * API: Update Execution Timeline
     *
     * Method: POST
     *
     * Payload:
     * {
     *     "client_id": 395,
     *     "tasks": [
     *         {
     *             "id": 1,
     *             "start_date": "2026-08-01",
     *             "end_date": "2026-08-05"
     *         },
     *         {
     *             "id": 2,
     *             "start_date": "2026-08-06",
     *             "end_date": "2026-08-10"
     *         }
     *     ]
     * }
     */
    public function update_timeline()
    {
        header('Content-Type: application/json');

        $this->load->helper('api_helper');

        /*
    ============================================================
    VALIDATE TOKEN
    ============================================================
    */

        $user = validate_api_token();

        if (empty($user) || empty($user->user_id)) {
            echo json_encode([
                'status'  => false,
                'message' => 'Invalid or expired token'
            ]);
            return;
        }

        $logged_user_id = (int)$user->user_id;


        /*
    ============================================================
    GET USER ROLE
    ============================================================
    */

        $user_info = $this->db
            ->where('user_id', $logged_user_id)
            ->get('tbl_users')
            ->row();

        $user_type = !empty($user_info)
            ? (int)$user_info->role_id
            : 0;


        /*
    ============================================================
    READ JSON PAYLOAD
    ============================================================
    */

        $json = json_decode(
            file_get_contents('php://input'),
            true
        );

        if (!is_array($json)) {
            $json = [];
        }

        $client_id = $json['client_id'] ?? null;
        $tasks     = $json['tasks'] ?? [];


        /*
    ============================================================
    VALIDATE CLIENT ID
    ============================================================
    */

        if (empty($client_id) || !is_numeric($client_id)) {

            echo json_encode([
                'status'  => false,
                'message' => 'client_id is required'
            ]);

            return;
        }

        $client_id = (int)$client_id;


        /*
    ============================================================
    VALIDATE TASKS
    ============================================================
    */

        if (empty($tasks) || !is_array($tasks)) {

            echo json_encode([
                'status'  => false,
                'message' => 'tasks are required'
            ]);

            return;
        }


        /*
    ============================================================
    CHECK CLIENT
    ============================================================
    */

        $client = $this->db
            ->select('
            client_id,
            client_sr_id,
            name
        ')
            ->where('client_id', $client_id)
            ->get('tbl_client')
            ->row();


        if (empty($client)) {

            echo json_encode([
                'status'  => false,
                'message' => 'Client not found'
            ]);

            return;
        }


        /*
    ============================================================
    CHECK EDIT PERMISSION
    ============================================================
    */

        $can_edit = (
            $user_type == 1 ||
            check_permission('execution_timeline_edit')
        );


        // if (!$can_edit) {

        // echo json_encode([
        // 'status'  => false,
        // 'message' => 'You do not have permission to update execution timeline'
        // ]);

        // return;
        // }


        /*
    ============================================================
    UPDATE TIMELINE
    ============================================================
    */

        $updated_tasks = [];
        $errors        = [];


        foreach ($tasks as $task) {

            /*
        --------------------------------------------------------
        CHECK TASK ID
        --------------------------------------------------------
        */

            if (empty($task['id']) || !is_numeric($task['id'])) {

                $errors[] = [
                    'id'      => $task['id'] ?? null,
                    'message' => 'Invalid task id'
                ];

                continue;
            }

            $task_id = (int)$task['id'];


            /*
        --------------------------------------------------------
        MAKE SURE TASK BELONGS TO CLIENT
        --------------------------------------------------------
        */

            $timeline_task = $this->db
                ->where('id', $task_id)
                ->where('client_id', $client_id)
                ->get('tbl_client_timeline')
                ->row();


            if (empty($timeline_task)) {

                $errors[] = [
                    'id'      => $task_id,
                    'message' => 'Task not found for this client'
                ];

                continue;
            }


            /*
        --------------------------------------------------------
        START / END DATE
        --------------------------------------------------------
        */

            $start = !empty($task['start_date'])
                ? trim($task['start_date'])
                : null;

            $end = !empty($task['end_date'])
                ? trim($task['end_date'])
                : null;


            /*
        --------------------------------------------------------
        VALIDATE START DATE
        --------------------------------------------------------
        */

            if (!empty($start)) {

                $start_check = DateTime::createFromFormat(
                    'Y-m-d',
                    $start
                );

                if (
                    !$start_check ||
                    $start_check->format('Y-m-d') !== $start
                ) {

                    $errors[] = [
                        'id'      => $task_id,
                        'message' => 'Invalid start_date. Format must be Y-m-d'
                    ];

                    continue;
                }
            }


            /*
        --------------------------------------------------------
        VALIDATE END DATE
        --------------------------------------------------------
        */

            if (!empty($end)) {

                $end_check = DateTime::createFromFormat(
                    'Y-m-d',
                    $end
                );

                if (
                    !$end_check ||
                    $end_check->format('Y-m-d') !== $end
                ) {

                    $errors[] = [
                        'id'      => $task_id,
                        'message' => 'Invalid end_date. Format must be Y-m-d'
                    ];

                    continue;
                }
            }


            /*
        ========================================================
        CALCULATE DURATION
        ========================================================

        Example:

        Start: 2026-08-01
        End:   2026-08-05

        Difference = 4 Days
        ========================================================
        */

            $duration = null;


            if (!empty($start) && !empty($end)) {

                $start_date = new DateTime($start);
                $end_date   = new DateTime($end);


                /*
            ----------------------------------------------------
            END DATE BEFORE START DATE
            ----------------------------------------------------
            */

                if ($end_date < $start_date) {

                    $errors[] = [
                        'id'      => $task_id,
                        'message' => 'End date cannot be before start date'
                    ];

                    continue;
                }


                /*
            ----------------------------------------------------
            DATE DIFFERENCE
            ----------------------------------------------------
            */

                $diff = $start_date->diff($end_date);

                $duration = (int)$diff->days;
            }


            /*
        ========================================================
        UPDATE DATABASE
        ========================================================
        */

            $update_data = [

                'start_date' =>
                $start,

                'end_date' =>
                $end,

                'duration' =>
                $duration
            ];


            $this->db
                ->where('id', $task_id)
                ->where('client_id', $client_id)
                ->update(
                    'tbl_client_timeline',
                    $update_data
                );


            /*
        --------------------------------------------------------
        CHECK UPDATE
        --------------------------------------------------------
        */

            if ($this->db->error()['code'] != 0) {

                $errors[] = [
                    'id'      => $task_id,
                    'message' => 'Database update failed'
                ];

                continue;
            }


            /*
        --------------------------------------------------------
        UPDATED TASK RESPONSE
        --------------------------------------------------------
        */

            $updated_tasks[] = [

                'id' =>
                $task_id,

                'task_name' =>
                $timeline_task->task_name,

                'start_date' =>
                $start,

                'end_date' =>
                $end,

                'duration' =>
                $duration
            ];
        }


        /*
    ============================================================
    SEND NOTIFICATIONS
    ============================================================

    Notification only if at least one task updated.
    ============================================================
    */

        if (!empty($updated_tasks)) {

            $team_members =
                get_client_team_members($client_id);


            $allowed_roles = [
                'Designer',
                'Project Coordinator',
                'SPM',
                'Operation Manager'
            ];


            if (!empty($team_members)) {

                foreach ($team_members as $member) {

                    $role    = $member->member_profile;
                    $user_id = (int)$member->user_id;


                    /*
                ------------------------------------------------
                ALLOWED ROLE ONLY
                ------------------------------------------------
                */

                    if (!in_array($role, $allowed_roles)) {
                        continue;
                    }


                    /*
                ------------------------------------------------
                DON'T NOTIFY CURRENT USER
                ------------------------------------------------
                */

                    if ($user_id == $logged_user_id) {
                        continue;
                    }


                    /*
                ------------------------------------------------
                MESSAGE
                ------------------------------------------------
                */

                    $clientName =
                        $client->name ?? 'N/A';


                    $message =
                        'Execution timeline for ' .
                        $clientName .
                        ' is updated';


                    /*
                ------------------------------------------------
                ADD NOTIFICATION
                ------------------------------------------------
                */

                    add_notification([

                        'to_user_id' =>
                        $user_id,

                        'from_user_id' =>
                        $logged_user_id,

                        'description' =>
                        $message,

                        'link' =>
                        'admin/client/details/' .
                            $client_id .
                            '/project_timeline',

                        'value' =>
                        $message
                    ]);


                    /*
                ------------------------------------------------
                SHOW NOTIFICATION
                ------------------------------------------------
                */

                    show_notification([
                        $user_id
                    ]);
                }
            }
        }


        /*
    ============================================================
    FINAL RESPONSE
    ============================================================
    */

        echo json_encode([

            'status' =>
            !empty($updated_tasks),

            'message' =>
            !empty($updated_tasks)
                ? 'Timeline updated successfully'
                : 'No timeline tasks were updated',

            'client' => [

                'client_id' =>
                (int)$client->client_id,

                'client_sr_id' =>
                $client->client_sr_id ?? '-',

                'client_name' =>
                $client->name ?? '-'
            ],

            'total_updated' =>
            count($updated_tasks),

            'total_errors' =>
            count($errors),

            'updated_tasks' =>
            $updated_tasks,

            'errors' =>
            $errors
        ]);
    }



    /**
     * API: Create / Save Escalation
     *
     * Method: POST
     *
     * Payload:
     * {
     *     "client_id": 395,
     *     "assigned_to": 25,
     *     "remark": "Client issue regarding site work"
     * }
     */
    public function create_escalation()
    {
        header('Content-Type: application/json');

        $this->load->helper('api_helper');

        /*
    ============================================================
    VALIDATE TOKEN
    ============================================================
    */

        $user = validate_api_token();

        if (empty($user) || empty($user->user_id)) {
            echo json_encode([
                'status'  => false,
                'message' => 'Invalid or expired token'
            ]);
            return;
        }

        $logged_user_id = (int)$user->user_id;


        /*
    ============================================================
    READ JSON / POST PAYLOAD
    ============================================================
    */

        $json = json_decode(
            file_get_contents('php://input'),
            true
        );

        if (!is_array($json)) {
            $json = [];
        }

        $client_id = $json['client_id']
            ?? $this->input->get_post('client_id', true);

        $assigned_to = $json['assigned_to']
            ?? $this->input->get_post('assigned_to', true);

        $remark = $json['remark']
            ?? $this->input->get_post('remark', true);


        /*
    ============================================================
    VALIDATE CLIENT ID
    ============================================================
    */

        if (empty($client_id) || !is_numeric($client_id)) {
            echo json_encode([
                'status'  => false,
                'message' => 'client_id is required'
            ]);
            return;
        }

        $client_id = (int)$client_id;


        /*
    ============================================================
    VALIDATE ASSIGNED TO
    ============================================================
    */

        if (empty($assigned_to) || !is_numeric($assigned_to)) {
            echo json_encode([
                'status'  => false,
                'message' => 'assigned_to is required'
            ]);
            return;
        }

        $assigned_to = (int)$assigned_to;


        /*
    ============================================================
    VALIDATE REMARK
    ============================================================
    */

        if (empty(trim((string)$remark))) {
            echo json_encode([
                'status'  => false,
                'message' => 'remark is required'
            ]);
            return;
        }

        $remark = trim($remark);


        /*
    ============================================================
    CHECK CLIENT EXISTS
    ============================================================
    */

        $client = $this->db
            ->select('
            client_id,
            client_sr_id,
            name
        ')
            ->where('client_id', $client_id)
            ->get('tbl_client')
            ->row();

        if (empty($client)) {
            echo json_encode([
                'status'  => false,
                'message' => 'Client not found'
            ]);
            return;
        }


        /*
    ============================================================
    CHECK ASSIGNED USER EXISTS
    ============================================================
    */

        $assigned_user = $this->db
            ->select('
            user_id,
            fullname
        ')
            ->where('user_id', $assigned_to)
            ->get('tbl_account_details')
            ->row();

        if (empty($assigned_user)) {
            echo json_encode([
                'status'  => false,
                'message' => 'Assigned user not found'
            ]);
            return;
        }


        /*
    ============================================================
    CHECK ACTIVE ESCALATION
    ============================================================

    Same Client + Same Assigned User

    Active statuses:
    - Open
    - Replied
    - Reopened

    Agar already active escalation hai to new create nahi hogi.
    ============================================================
    */

        $exists = $this->db
            ->where('client_id', $client_id)
            ->where('assigned_to', $assigned_to)
            ->where_in(
                'status',
                [
                    'Open',
                    'Replied',
                    'Reopened'
                ]
            )
            ->order_by('id', 'DESC')
            ->get('tbl_client_escalation')
            ->row();


        if (!empty($exists)) {

            echo json_encode([
                'status'  => false,
                'message' => 'Active escalation already exists. Please reply on it.',

                'existing_escalation' => [
                    'id'          => (int)$exists->id,
                    'client_id'   => (int)$exists->client_id,
                    'raised_by'   => (int)$exists->raised_by,
                    'assigned_to' => (int)$exists->assigned_to,
                    'remark'      => $exists->remark,
                    'status'      => $exists->status,
                    'created_at'  => $exists->created_at
                ]
            ]);

            return;
        }


        /*
    ============================================================
    PREPARE ESCALATION DATA
    ============================================================
    */

        $data = [
            'client_id'   => $client_id,
            'raised_by'   => $logged_user_id,
            'assigned_to' => $assigned_to,
            'remark'      => $remark,
            'status'      => 'Open',
            'created_at'  => date('Y-m-d H:i:s')
        ];


        /*
    ============================================================
    INSERT ESCALATION
    ============================================================
    */

        $insert = $this->db->insert(
            'tbl_client_escalation',
            $data
        );


        /*
    ============================================================
    CHECK INSERT
    ============================================================
    */

        if (!$insert) {

            $db_error = $this->db->error();

            echo json_encode([
                'status'  => false,
                'message' => 'Failed to create escalation',
                'error'   => $db_error['message'] ?? ''
            ]);

            return;
        }


        /*
    ============================================================
    GET INSERTED ID
    ============================================================
    */

        $escalation_id = $this->db->insert_id();


        /*
    ============================================================
    FETCH CREATED ESCALATION
    ============================================================
    */

        $escalation = $this->db
            ->select('
            e.*,
            c.name AS client_name,
            c.client_sr_id,
            r.fullname AS raised_by_name,
            a.fullname AS assigned_to_name
        ')
            ->from('tbl_client_escalation e')
            ->join(
                'tbl_client c',
                'c.client_id = e.client_id',
                'left'
            )
            ->join(
                'tbl_account_details r',
                'r.user_id = e.raised_by',
                'left'
            )
            ->join(
                'tbl_account_details a',
                'a.user_id = e.assigned_to',
                'left'
            )
            ->where('e.id', $escalation_id)
            ->get()
            ->row();


        /*
    ============================================================
    SUCCESS RESPONSE
    ============================================================
    */

        echo json_encode([
            'status'  => true,
            'message' => 'Escalation created successfully',

            'data' => [
                'id' => (int)$escalation->id,

                'client_id' => (int)$escalation->client_id,

                'client_sr_id' =>
                $escalation->client_sr_id ?? '-',

                'client_name' =>
                $escalation->client_name ?? '-',

                'raised_by' =>
                (int)$escalation->raised_by,

                'raised_by_name' =>
                $escalation->raised_by_name ?? '-',

                'assigned_to' =>
                (int)$escalation->assigned_to,

                'assigned_to_name' =>
                $escalation->assigned_to_name ?? '-',

                'remark' =>
                $escalation->remark,

                'status' =>
                $escalation->status,

                'created_at' =>
                $escalation->created_at
            ]
        ]);
    }


    /**
     * API: Create / Update On Site Purchase
     *
     * Method: POST
     *
     * Payload:
     * {
     *     "client_id": 395,
     *     "file_name": "Kitchen Material",
     *     "upload_url": "https://drive.google.com/...",
     *     "files": [
     *         "temp_file_id_1",
     *         "temp_file_id_2"
     *     ]
     * }
     *
     * For update:
     * {
     *     "id": 10,
     *     "client_id": 395,
     *     ...
     * }
     */

    public function new_on_site_purchase()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');

        // Validate token
        $user = validate_api_token();

        if (!$user) {
            echo json_encode([
                'status' => false,
                'message' => 'Invalid or expired API token'
            ]);
            return;
        }

        $user_id    = $user->user_id;
        $client_id  = $this->input->post('client_id', true);
        $file_name  = $this->input->post('file_name', true);
        $brand  = $this->input->post('brand', true);
        $site_message  = $this->input->post('message', true);
        $upload_url = $this->input->post('upload_url', true);

        // Validate client
        if (empty($client_id)) {
            echo json_encode([
                'status' => false,
                'message' => 'client_id is required'
            ]);
            return;
        }

        $client = $this->db
            ->where('client_id', $client_id)
            ->get('tbl_client')
            ->row();

        if (!$client) {
            echo json_encode([
                'status' => false,
                'message' => 'Client not found'
            ]);
            return;
        }

        // Upload directory
        $upload_path = FCPATH . 'uploads/';

        if (!is_dir($upload_path)) {
            mkdir($upload_path, 0777, true);
        }

        $upload_file = [];

        // File upload
        if (isset($_FILES['files']) && !empty($_FILES['files']['name'])) {

            $file = $_FILES['files'];

            if ($file['error'] !== UPLOAD_ERR_OK) {
                echo json_encode([
                    'status' => false,
                    'message' => 'File upload failed',
                    'error' => $file['error']
                ]);
                return;
            }

            $original_name = $file['name'];
            $extension = pathinfo($original_name, PATHINFO_EXTENSION);
            $new_file_name = uniqid('', true) . '.' . $extension;
            $destination = $upload_path . $new_file_name;

            if (!move_uploaded_file($file['tmp_name'], $destination)) {
                echo json_encode([
                    'status' => false,
                    'message' => 'Unable to move uploaded file'
                ]);
                return;
            }

            $image_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $is_image = in_array(strtolower($extension), $image_extensions) ? 1 : 0;

            $upload_file[] = [
                'fileName'  => $new_file_name,
                'path'      => 'uploads/' . $new_file_name,
                'fullPath'  => $destination,
                'ext'       => '.' . strtolower($extension),
                'size'      => round($file['size'] / 1000, 2),
                'is_image'  => $is_image,
                'file_url'  => base_url('uploads/' . $new_file_name)
            ];
        }

        // Save record
        $save_data = [
            'client_id'   => $client_id,
            'file_name'   => $file_name,
            'brand'   => $brand,
            'message'   => $site_message,
            'upload_url'  => $upload_url,
            'upload_file' => !empty($upload_file) ? json_encode($upload_file) : null,
            'created_date' => date('Y-m-d H:i:s'),
            'updated_date' => date('Y-m-d H:i:s')
        ];

        $this->db->insert('tbl_client_on_site_purchase', $save_data);
        $insert_id = $this->db->insert_id();

        if (!$insert_id) {
            echo json_encode([
                'status' => false,
                'message' => 'Unable to create on site purchase request'
            ]);
            return;
        }

        // Notifications
        $team_members = get_client_team_members($client_id);
        $allowed_roles = [
            'SPM',
            'Factory Purchase Team',
            'Project Manager',
            'Factory Store'
        ];

        foreach ($team_members as $member) {

            if (!in_array($member->member_profile, $allowed_roles)) {
                continue;
            }

            if ($member->user_id == $user_id) {
                continue;
            }

            $message = 'On site purchase request has been issued for '
                . ($client->name ?? 'N/A');

            add_notification([
                'to_user_id'   => $member->user_id,
                'from_user_id' => $user_id,
                'description'  => $message,
                'link'         => 'admin/client/details/' . $client_id . '/purchase_request',
                'value'        => $message
            ]);

            show_notification([$member->user_id]);
        }

        // Response file URL
        $response_files = [];

        foreach ($upload_file as $file) {
            $response_files[] = [
                'fileName' => $file['fileName'],
                'path'     => $file['path'],
                // 'fullPath' => $file['fullPath'],
                'ext'      => $file['ext'],
                'size'     => $file['size'],
                'is_image' => $file['is_image'],
                'file_url' => base_url($file['path'])
            ];
        }

        echo json_encode([
            'status'  => true,
            'message' => 'On site purchase request created successfully',
            'data'    => [
                'id'           => (int)$insert_id,
                'client_id'    => (int)$client_id,
                'file_name'    => $file_name,
                'site_message'    => $site_message,
                'brand'    => $brand,
                'upload_url'   => $upload_url,
                'upload_file'  => $response_files,
                'created_date' => $save_data['created_date'],
                'updated_date' => $save_data['updated_date'],
                'client_name'  => $client->name ?? '-',
                'client_sr_id' => $client->client_sr_id ?? '-'
            ]
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | NEW ON SITE PURCHASE REQUEST APIs (MODULE V2)
    |--------------------------------------------------------------------------
    */

    /**
     * 1. Get On Site Purchase Requests List (New)
     * API: /mobileapi/client/on_site_purchase_list_new
     */
    public function on_site_purchase_list_new()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');

        $user = validate_api_token();
        if (empty($user) || empty($user->user_id)) {
            echo json_encode(['status' => false, 'message' => 'Invalid API token']);
            return;
        }

        $json = json_decode(file_get_contents('php://input'), true);
        if (!is_array($json)) {
            $json = [];
        }

        $user_id        = (int)$user->user_id;
        $client_id      = $json['client_id'] ?? $this->input->get_post('client_id', true);
        $request_status = $json['request_status'] ?? $this->input->get_post('request_status', true);
        $page           = (int)($json['page'] ?? $this->input->get_post('page', true) ?? 1);
        $limit          = (int)($json['limit'] ?? $this->input->get_post('limit', true) ?? 20);
        if ($page < 1) $page = 1;
        if ($limit < 1) $limit = 20;
        $offset         = ($page - 1) * $limit;

        $scope = $this->_get_user_dashboard_client_scope($user_id);
        if (empty($scope['client_access'])) {
            echo json_encode([
                'status'        => true,
                'message'       => 'On site purchase access disabled',
                'total_records' => 0,
                'page'          => $page,
                'limit'         => $limit,
                'data'          => [],
            ]);
            return;
        }

        $this->db->from('tbl_client_on_site_purchase');
        if (empty($scope['all_clients'])) {
            $scoped_ids = !empty($scope['client_ids']) ? $scope['client_ids'] : [0];
            $this->db->where_in('client_id', $scoped_ids);
        }
        if (!empty($client_id)) {
            $this->db->where('client_id', (int)$client_id);
        }
        if (!empty($request_status)) {
            $this->db->where('request_status', $request_status);
        }

        $count_query = clone $this->db;
        $total_records = $count_query->count_all_results();

        $this->db->order_by('id', 'DESC');
        $this->db->limit($limit, $offset);
        $requests = $this->db->get()->result();

        $list_data = [];
        foreach ($requests as $req) {
            $creator_name = !empty($req->uploaded_by) ? get_any_field('tbl_account_details', array('user_id' => $req->uploaded_by), 'fullname') : '';
            $client_info  = !empty($req->client_id) ? $this->db->where('client_id', $req->client_id)->get('tbl_client')->row() : null;

            // Fetch Items
            $items_res = $this->db->where('purchase_id', $req->id)->order_by('id', 'ASC')->get('tbl_client_on_site_purchase_request')->result_array();
            $items_data = [];
            foreach ($items_res as $item_row) {
                $approver_name = !empty($item_row['status_approve_by']) ? get_any_field('tbl_account_details', array('user_id' => $item_row['status_approve_by']), 'fullname') : '';
                $items_data[] = [
                    'id'                  => (int)$item_row['id'],
                    'purchase_id'         => (int)$item_row['purchase_id'],
                    'item_category'       => $item_row['item_category'] ?: '',
                    'item'                => $item_row['item'] ?: '',
                    'qty'                 => $item_row['qty'] ?: '',
                    'unit'                => $item_row['unit'] ?: '',
                    'brand'               => $item_row['brand'] ?: '',
                    'remarks'             => $item_row['remarks'] ?: '',
                    'status'              => $item_row['status'] ?: 'Pending',
                    'approver_name'       => $approver_name,
                    'status_approve_date' => $item_row['status_approve_date'] ?: '',
                    'approval_remarks'    => $item_row['approval_remarks'] ?: ''
                ];
            }

            // Photos Array
            $photos = !empty($req->upload_file) ? json_decode($req->upload_file, true) : [];
            $formatted_photos = [];
            if (is_array($photos)) {
                foreach ($photos as $p) {
                    $formatted_photos[] = [
                        'fileName' => $p['fileName'] ?? '',
                        'path'     => $p['path'] ?? '',
                        'is_image' => $p['is_image'] ?? true,
                        'file_url' => !empty($p['path']) ? base_url($p['path']) : ''
                    ];
                }
            }

            $curr_req_status = $req->request_status ?: (($req->status == 'Recieved' || $req->status == 'Received') ? 'Completed' : (($req->status == 'Partially Received') ? 'Partial' : 'Pending'));

            $list_data[] = [
                'id'             => (int)$req->id,
                'client_id'      => (int)$req->client_id,
                'client_name'    => $client_info->name ?? '',
                'purchase_no'    => $req->purchase_no ?: ('OSPR-' . sprintf('%04d', $req->id)),
                'request_status' => $curr_req_status,
                'status'         => $req->status ?: 'Pending',
                'remark'         => $req->remark ?: '',
                'uploaded_by'    => (int)$req->uploaded_by,
                'creator_name'   => $creator_name,
                'created_date'   => $req->created_date ?: '',
                'items_count'    => count($items_data),
                'items'          => $items_data,
                'photos_count'   => count($formatted_photos),
                'photos'         => $formatted_photos,
                'pdf_url'        => base_url('admin/client/on_site_purchase_pdf/' . $req->id . '/0'),
                'pdf_download'   => base_url('admin/client/on_site_purchase_pdf/' . $req->id . '/1')
            ];
        }

        echo json_encode([
            'status'        => true,
            'message'       => 'On site purchase request list fetched successfully',
            'total_records' => $total_records,
            'page'          => $page,
            'limit'         => $limit,
            'data'          => $list_data
        ]);
    }

    /**
     * 2. Create On Site Purchase Request (New)
     * API: /mobileapi/client/create_on_site_purchase_request_new
     */
    public function create_on_site_purchase_request_new()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');

        $user = validate_api_token();
        if (empty($user) || empty($user->user_id)) {
            echo json_encode(['status' => false, 'message' => 'Invalid API token']);
            return;
        }

        $json = json_decode(file_get_contents('php://input'), true);
        if (!is_array($json)) {
            $json = [];
        }

        $client_id = $json['client_id'] ?? $this->input->get_post('client_id', true);
        if (empty($client_id)) {
            echo json_encode(['status' => false, 'message' => 'client_id is required']);
            return;
        }

        $items_input = $json['items'] ?? $this->input->post('items', true);

        // Fallback for form-data array inputs
        if (empty($items_input) || !is_array($items_input)) {
            $item_category = $this->input->post('item_category', true);
            $item          = $this->input->post('item', true);
            $qty           = $this->input->post('qty', true);
            $unit          = $this->input->post('unit', true);
            $brand         = $this->input->post('brand', true);
            $other_brand   = $this->input->post('other_brand', true);
            $remarks       = $this->input->post('remarks', true);

            if (is_array($item)) {
                $items_input = [];
                foreach ($item as $k => $v) {
                    $b_val = $brand[$k] ?? '';
                    if ($b_val === 'Other' && !empty($other_brand[$k])) {
                        $b_val = $other_brand[$k];
                    }
                    $items_input[] = [
                        'item_category' => $item_category[$k] ?? '',
                        'item'          => $v,
                        'qty'           => $qty[$k] ?? '',
                        'unit'          => $unit[$k] ?? '',
                        'brand'         => $b_val,
                        'remarks'       => $remarks[$k] ?? ''
                    ];
                }
            }
        }

        if (empty($items_input) || !is_array($items_input)) {
            echo json_encode(['status' => false, 'message' => 'At least one item is required']);
            return;
        }

        // 1. Create Parent Request
        $p_data = array(
            'client_id'      => (int)$client_id,
            'status'         => 'Pending',
            'request_status' => 'Pending',
            'uploaded_by'    => (int)$user->user_id,
            'created_date'   => date('Y-m-d H:i:s'),
            'updated_date'   => date('Y-m-d H:i:s')
        );
        $this->db->insert('tbl_client_on_site_purchase', $p_data);
        $purchase_id = $this->db->insert_id();

        if (function_exists('generate_on_site_purchase_no')) {
            $purchase_no = generate_on_site_purchase_no($client_id, $purchase_id);
        } else {
            $client_row = $this->db->select('client_sr_id')->where('client_id', $client_id)->get('tbl_client')->row();
            $client_code = (!empty($client_row) && !empty($client_row->client_sr_id)) ? trim($client_row->client_sr_id) : ('HC' . $client_id);
            $existing_count = $this->db->where('client_id', $client_id)->count_all_results('tbl_client_on_site_purchase');
            $purchase_no = 'OSPR-' . $client_code . '-' . sprintf('%02d', $existing_count);
        }
        $this->db->where('id', $purchase_id)->update('tbl_client_on_site_purchase', array('purchase_no' => $purchase_no));

        // 2. Insert Child Items
        $inserted_items = [];
        foreach ($items_input as $it) {
            $cat_val     = trim($it['item_category'] ?? '');
            $item_val    = trim($it['item'] ?? '');
            $qty_val     = trim($it['qty'] ?? '');
            $unit_val    = trim($it['unit'] ?? '');
            $brand_val   = trim($it['brand'] ?? '');
            $remarks_val = trim($it['remarks'] ?? '');

            if (!empty($item_val) || !empty($cat_val)) {
                $n_data = array(
                    'client_id'     => (int)$client_id,
                    'purchase_id'   => $purchase_id,
                    'item_category' => $cat_val,
                    'item'          => $item_val,
                    'qty'           => $qty_val,
                    'unit'          => $unit_val,
                    'brand'         => $brand_val,
                    'remarks'       => $remarks_val,
                    'status'        => 'Pending',
                    'created_by'    => (int)$user->user_id,
                    'created_date'  => date('Y-m-d H:i:s')
                );
                $this->db->insert('tbl_client_on_site_purchase_request', $n_data);
                $n_data['id'] = $this->db->insert_id();
                $inserted_items[] = $n_data;
            }
        }

        // Notifications
        $team_members = get_client_team_members($client_id);
        $allowed_roles = ['SPM', 'Factory Purchase Team', 'Project Manager', 'Factory Store', 'Operation Team'];
        $client = $this->db->where('client_id', $client_id)->get('tbl_client')->row();
        $clientName = $client->name ?? 'N/A';
        $message = 'New On Site Purchase Request ' . $purchase_no . ' (' . count($inserted_items) . ' items) created for ' . $clientName;

        foreach ($team_members as $member) {
            if (in_array($member->member_profile, $allowed_roles) && $member->user_id != $user->user_id) {
                add_notification([
                    'to_user_id'   => $member->user_id,
                    'from_user_id' => $user->user_id,
                    'description'  => $message,
                    'link'         => 'admin/client/details/' . $client_id . '/on_site_purchase_request_new',
                    'value'        => $message
                ]);
                show_notification([$member->user_id]);
            }
        }

        echo json_encode([
            'status'      => true,
            'message'     => 'On site purchase request ' . $purchase_no . ' created successfully',
            'purchase_id' => $purchase_id,
            'purchase_no' => $purchase_no,
            'items_count' => count($inserted_items),
            'items'       => $inserted_items
        ]);
    }

    /**
     * 3. Accept or Reject Purchase Request (New)
     * API: /mobileapi/client/accept_reject_purchase_request_new
     */
    public function accept_reject_purchase_request_new()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');

        $user = validate_api_token();
        if (empty($user) || empty($user->user_id)) {
            echo json_encode(['status' => false, 'message' => 'Invalid API token']);
            return;
        }

        $json = json_decode(file_get_contents('php://input'), true);
        if (!is_array($json)) {
            $json = [];
        }

        $purchase_id = $json['purchase_id'] ?? $this->input->get_post('purchase_id', true);
        $action      = $json['action'] ?? $this->input->get_post('action', true);
        $remark      = $json['remark'] ?? $this->input->get_post('remark', true);

        if (empty($purchase_id)) {
            echo json_encode(['status' => false, 'message' => 'purchase_id is required']);
            return;
        }

        $req = $this->db->where('id', $purchase_id)->get('tbl_client_on_site_purchase')->row();
        if (!$req) {
            echo json_encode(['status' => false, 'message' => 'Purchase request not found']);
            return;
        }

        if ($action === 'accept') {
            $this->db->where('id', $purchase_id)->update('tbl_client_on_site_purchase', [
                'request_status' => 'Accepted',
                'status'         => 'Pending',
                'updated_date'   => date('Y-m-d H:i:s')
            ]);
            $msg = 'Purchase request accepted successfully';
            $req_status = 'Accepted';
        } else if ($action === 'reject') {
            if (empty($remark)) {
                echo json_encode(['status' => false, 'message' => 'Rejection remark is required']);
                return;
            }
            $this->db->where('id', $purchase_id)->update('tbl_client_on_site_purchase', [
                'request_status' => 'Rejected',
                'status'         => 'Reject',
                'remark'         => $remark,
                'updated_date'   => date('Y-m-d H:i:s')
            ]);
            $msg = 'Purchase request rejected';
            $req_status = 'Rejected';
        } else {
            echo json_encode(['status' => false, 'message' => 'Invalid action. Use accept or reject']);
            return;
        }

        $items = $this->db->where('purchase_id', $purchase_id)->get('tbl_client_on_site_purchase_request')->result_array();

        echo json_encode([
            'status'         => true,
            'message'        => $msg,
            'purchase_id'    => (int)$purchase_id,
            'request_status' => $req_status,
            'remark'         => $remark ?: '',
            'items'          => $items
        ]);
    }

    /**
     * 4. Update Parent Request Status (Accepted / Completed / Partial)
     * API: /mobileapi/client/update_parent_request_status_new
     */
    public function update_parent_request_status_new()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');

        $user = validate_api_token();
        if (empty($user) || empty($user->user_id)) {
            echo json_encode(['status' => false, 'message' => 'Invalid API token']);
            return;
        }

        $json = json_decode(file_get_contents('php://input'), true);
        if (!is_array($json)) {
            $json = [];
        }

        $purchase_id    = $json['purchase_id'] ?? $this->input->get_post('purchase_id', true);
        $request_status = $json['request_status'] ?? $this->input->get_post('request_status', true);

        if (empty($purchase_id) || empty($request_status)) {
            echo json_encode(['status' => false, 'message' => 'purchase_id and request_status are required']);
            return;
        }

        $this->db->where('id', $purchase_id)->update('tbl_client_on_site_purchase', [
            'request_status' => $request_status,
            'updated_date'   => date('Y-m-d H:i:s')
        ]);

        if ($request_status === 'Completed') {
            $this->db->where('purchase_id', $purchase_id)->where('status !=', 'Recieved')->where('status !=', 'Received')->where('status !=', 'Reject')->update('tbl_client_on_site_purchase_request', ['status' => 'Ordered']);
        }

        $items = $this->db->where('purchase_id', $purchase_id)->get('tbl_client_on_site_purchase_request')->result_array();

        echo json_encode([
            'status'         => true,
            'message'        => 'Request status updated to ' . $request_status,
            'purchase_id'    => (int)$purchase_id,
            'request_status' => $request_status,
            'items'          => $items
        ]);
    }

    /**
     * 5. Toggle Item Order Status (Send / Un-send)
     * API: /mobileapi/client/on_site_purchase_item_order_toggle_new
     */
    public function on_site_purchase_item_order_toggle_new()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');

        $user = validate_api_token();
        if (empty($user) || empty($user->user_id)) {
            echo json_encode(['status' => false, 'message' => 'Invalid API token']);
            return;
        }

        $json = json_decode(file_get_contents('php://input'), true);
        if (!is_array($json)) {
            $json = [];
        }

        $item_id    = $json['item_id'] ?? $this->input->get_post('item_id', true);
        $is_ordered = $json['is_ordered'] ?? $this->input->get_post('is_ordered', true);

        if (empty($item_id)) {
            echo json_encode(['status' => false, 'message' => 'item_id is required']);
            return;
        }

        $item = $this->db->where('id', $item_id)->get('tbl_client_on_site_purchase_request')->row();
        if (!$item) {
            echo json_encode(['status' => false, 'message' => 'Item not found']);
            return;
        }

        $new_status = ($is_ordered == 1 || $is_ordered === '1' || $is_ordered === true) ? 'Ordered' : 'Pending';
        $this->db->where('id', $item_id)->update('tbl_client_on_site_purchase_request', ['status' => $new_status]);

        echo json_encode([
            'status'      => true,
            'message'     => 'Item status updated',
            'item_id'     => (int)$item_id,
            'purchase_id' => (int)$item->purchase_id,
            'item_status' => $new_status
        ]);
    }

    /**
     * 6. Update Item Receiving/Reject Status (Recieved / Reject)
     * API: /mobileapi/client/on_site_purchase_item_status_update_new
     */
    public function on_site_purchase_item_status_update_new()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');

        $user = validate_api_token();
        if (empty($user) || empty($user->user_id)) {
            echo json_encode(['status' => false, 'message' => 'Invalid API token']);
            return;
        }

        $json = json_decode(file_get_contents('php://input'), true);
        if (!is_array($json)) {
            $json = [];
        }

        $request_id       = $json['request_id'] ?? $json['item_id'] ?? $this->input->get_post('request_id', true);
        $status           = $json['status'] ?? $this->input->get_post('status', true);
        $approval_remarks = $json['approval_remarks'] ?? $json['remark'] ?? $this->input->get_post('approval_remarks', true);

        if (empty($request_id) || empty($status)) {
            echo json_encode(['status' => false, 'message' => 'request_id and status are required']);
            return;
        }

        $item = $this->db->where('id', $request_id)->get('tbl_client_on_site_purchase_request')->row();
        if (!$item) {
            echo json_encode(['status' => false, 'message' => 'Item not found']);
            return;
        }

        $update_data = [
            //  'status'              => $status,
            //  'status_approve_by'   => (int)$user->user_id,
            //   'status_approve_date' => date('Y-m-d H:i:s'),
            'approval_remarks'    => $approval_remarks ?: null
        ];
        $this->db->where('id', $request_id)->update('tbl_client_on_site_purchase_request', $update_data);

        // Check if all items are received
        $purchase_id = $item->purchase_id;
        $total_items = $this->db->where('purchase_id', $purchase_id)->count_all_results('tbl_client_on_site_purchase_request');
        $received_items = $this->db->where('purchase_id', $purchase_id)->group_start()->where('status', 'Recieved')->or_where('status', 'Received')->group_end()->count_all_results('tbl_client_on_site_purchase_request');

        if ($total_items > 0 && $total_items == $received_items) {
            $this->db->where('id', $purchase_id)->update('tbl_client_on_site_purchase', ['status' => 'Recieved', 'request_status' => 'Completed']);
        } else if ($received_items > 0) {
            $this->db->where('id', $purchase_id)->update('tbl_client_on_site_purchase', ['status' => 'Partially Received', 'request_status' => 'Partial']);
        }

        $approver_name = get_any_field('tbl_account_details', array('user_id' => $user->user_id), 'fullname');

        echo json_encode([
            'status'        => true,
            'message'       => 'Item status updated to ' . $status,
            'item_id'       => (int)$request_id,
            'purchase_id'   => (int)$purchase_id,
            'item_status'   => $status,
            'approver_name' => $approver_name ?: 'User',
            'approve_date'  => $update_data['status_approve_date'],
            'remarks'       => $approval_remarks ?: ''
        ]);
    }

    /**
     * 7. Upload Purchase Request Site Photos (New)
     * API: /mobileapi/client/upload_on_site_purchase_photos_new
     */
    public function upload_on_site_purchase_photos_new()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');

        $user = validate_api_token();
        if (empty($user) || empty($user->user_id)) {
            echo json_encode(['status' => false, 'message' => 'Invalid API token']);
            return;
        }

        $purchase_id = $this->input->post('purchase_id', true);
        if (empty($purchase_id)) {
            $json = json_decode(file_get_contents('php://input'), true);
            $purchase_id = $json['purchase_id'] ?? null;
        }

        if (empty($purchase_id)) {
            echo json_encode(['status' => false, 'message' => 'purchase_id is required']);
            return;
        }

        $purchase = $this->db->where('id', $purchase_id)->get('tbl_client_on_site_purchase')->row();
        if (!$purchase) {
            echo json_encode(['status' => false, 'message' => 'Purchase request not found']);
            return;
        }

        $existing_files = !empty($purchase->upload_file) ? json_decode($purchase->upload_file, true) : [];
        if (!is_array($existing_files)) {
            $existing_files = [];
        }

        $upload_path = FCPATH . 'uploads/';
        if (!is_dir($upload_path)) {
            @mkdir($upload_path, 0777, true);
        }

        $new_photos = [];
        $files_key = isset($_FILES['photos']) ? 'photos' : (isset($_FILES['files']) ? 'files' : null);

        if ($files_key && !empty($_FILES[$files_key]['name'])) {
            $names = is_array($_FILES[$files_key]['name']) ? $_FILES[$files_key]['name'] : [$_FILES[$files_key]['name']];
            $tmp_names = is_array($_FILES[$files_key]['tmp_name']) ? $_FILES[$files_key]['tmp_name'] : [$_FILES[$files_key]['tmp_name']];
            $errors = is_array($_FILES[$files_key]['error']) ? $_FILES[$files_key]['error'] : [$_FILES[$files_key]['error']];
            $sizes = is_array($_FILES[$files_key]['size']) ? $_FILES[$files_key]['size'] : [$_FILES[$files_key]['size']];

            foreach ($names as $idx => $orig_name) {
                if (($errors[$idx] ?? 1) === UPLOAD_ERR_OK && !empty($tmp_names[$idx])) {
                    $ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
                    $clean_name = time() . '_' . uniqid() . '.' . $ext;
                    $target_file = $upload_path . $clean_name;

                    if (move_uploaded_file($tmp_names[$idx], $target_file)) {
                        $is_img = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']) ? 1 : 0;
                        $photo_item = [
                            'fileName' => $clean_name,
                            'path'     => 'uploads/' . $clean_name,
                            'fullPath' => $target_file,
                            'ext'      => '.' . $ext,
                            'size'     => round(($sizes[$idx] ?? 0) / 1024, 2),
                            'is_image' => $is_img,
                            'date'     => date('Y-m-d H:i:s')
                        ];
                        $existing_files[] = $photo_item;
                        $new_photos[]     = $photo_item;
                    }
                }
            }
        }

        if (!empty($new_photos)) {
            $this->db->where('id', $purchase_id)->update('tbl_client_on_site_purchase', [
                'upload_file'  => json_encode($existing_files),
                'updated_date' => date('Y-m-d H:i:s')
            ]);
        }

        $formatted_photos = [];
        foreach ($existing_files as $p) {
            $formatted_photos[] = [
                'fileName' => $p['fileName'] ?? '',
                'path'     => $p['path'] ?? '',
                'is_image' => $p['is_image'] ?? true,
                'file_url' => !empty($p['path']) ? base_url($p['path']) : ''
            ];
        }

        echo json_encode([
            'status'         => true,
            'message'        => count($new_photos) . ' photos uploaded successfully',
            'purchase_id'    => (int)$purchase_id,
            'uploaded_count' => count($new_photos),
            'photos_count'   => count($formatted_photos),
            'photos'         => $formatted_photos
        ]);
    }

    /**
     * 8. Delete Purchase Request Site Photo (New)
     * API: /mobileapi/client/delete_on_site_purchase_photo_new
     */
    public function delete_on_site_purchase_photo_new()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');

        $user = validate_api_token();
        if (empty($user) || empty($user->user_id)) {
            echo json_encode(['status' => false, 'message' => 'Invalid API token']);
            return;
        }

        $json = json_decode(file_get_contents('php://input'), true);
        if (!is_array($json)) {
            $json = [];
        }

        $purchase_id = $json['purchase_id'] ?? $this->input->get_post('purchase_id', true);
        $file_name   = $json['file_name'] ?? $this->input->get_post('file_name', true);

        if (empty($purchase_id) || empty($file_name)) {
            echo json_encode(['status' => false, 'message' => 'purchase_id and file_name are required']);
            return;
        }

        $purchase = $this->db->where('id', $purchase_id)->get('tbl_client_on_site_purchase')->row();
        if (!$purchase) {
            echo json_encode(['status' => false, 'message' => 'Purchase request not found']);
            return;
        }

        $existing_files = !empty($purchase->upload_file) ? json_decode($purchase->upload_file, true) : [];
        if (!is_array($existing_files)) {
            $existing_files = [];
        }

        $updated_files = [];
        $deleted = false;

        foreach ($existing_files as $p) {
            if (($p['fileName'] ?? '') === $file_name) {
                $deleted = true;
                if (!empty($p['path']) && file_exists(FCPATH . $p['path'])) {
                    @unlink(FCPATH . $p['path']);
                }
            } else {
                $updated_files[] = $p;
            }
        }

        if ($deleted) {
            $this->db->where('id', $purchase_id)->update('tbl_client_on_site_purchase', [
                'upload_file'  => json_encode($updated_files),
                'updated_date' => date('Y-m-d H:i:s')
            ]);
        }

        $formatted_photos = [];
        foreach ($updated_files as $p) {
            $formatted_photos[] = [
                'fileName' => $p['fileName'] ?? '',
                'path'     => $p['path'] ?? '',
                'is_image' => $p['is_image'] ?? true,
                'file_url' => !empty($p['path']) ? base_url($p['path']) : ''
            ];
        }

        echo json_encode([
            'status'       => true,
            'message'      => $deleted ? 'Photo deleted successfully' : 'Photo not found in list',
            'purchase_id'  => (int)$purchase_id,
            'photos_count' => count($formatted_photos),
            'photos'       => $formatted_photos
        ]);
    }

    /**
     * 9. Delete On Site Purchase Request (New)
     * API: /mobileapi/client/delete_on_site_purchase_request_new
     */
    public function delete_on_site_purchase_request_new()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');

        $user = validate_api_token();
        if (empty($user) || empty($user->user_id)) {
            echo json_encode(['status' => false, 'message' => 'Invalid API token']);
            return;
        }

        $json = json_decode(file_get_contents('php://input'), true);
        if (!is_array($json)) {
            $json = [];
        }

        $purchase_id = $json['purchase_id'] ?? $this->input->get_post('purchase_id', true);

        if (empty($purchase_id)) {
            echo json_encode(['status' => false, 'message' => 'purchase_id is required']);
            return;
        }

        $purchase = $this->db->where('id', $purchase_id)->get('tbl_client_on_site_purchase')->row();
        if (!$purchase) {
            echo json_encode(['status' => false, 'message' => 'Purchase request not found']);
            return;
        }

        // Clean up attached photos if present
        if (!empty($purchase->upload_file)) {
            $files = json_decode($purchase->upload_file, true);
            if (is_array($files)) {
                foreach ($files as $f) {
                    if (!empty($f['path']) && file_exists(FCPATH . $f['path'])) {
                        @unlink(FCPATH . $f['path']);
                    }
                }
            }
        }

        $this->db->where('id', $purchase_id)->delete('tbl_client_on_site_purchase');
        $this->db->where('purchase_id', $purchase_id)->delete('tbl_client_on_site_purchase_request');

        echo json_encode([
            'status'      => true,
            'message'     => 'Purchase request deleted successfully',
            'purchase_id' => (int)$purchase_id
        ]);
    }

    /**
     * Get Purchase Item Categories List
     * GET/POST: /mobileapi/client/get_purchase_item_category_list
     */
    public function get_purchase_item_category_list()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');

        $user = validate_api_token();
        if (empty($user) || empty($user->user_id)) {
            echo json_encode(['status' => false, 'message' => 'Invalid API token']);
            return;
        }

        $categories = $this->db->where('status', 1)->order_by('category_name', 'ASC')->get('purchase_item_category')->result();
        if (empty($categories)) {
            $categories = $this->db->where('status', 1)->order_by('category_name', 'ASC')->get('tbl_purchase_item_category')->result();
        }

        echo json_encode([
            'status'  => true,
            'message' => 'Purchase item categories fetched successfully',
            'data'    => $categories
        ]);
    }

    /**
     * Get Purchase Item Brands List (Optionally filtered by category_id)
     * GET/POST: /mobileapi/client/get_purchase_item_brand_list
     */
    public function get_purchase_item_brand_list()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');

        $user = validate_api_token();
        if (empty($user) || empty($user->user_id)) {
            echo json_encode(['status' => false, 'message' => 'Invalid API token']);
            return;
        }

        $json = json_decode(file_get_contents('php://input'), true);
        if (!is_array($json)) {
            $json = [];
        }

        $category_id = $json['category_id'] ?? $json['purchase_item_category_id'] ?? $this->input->get_post('category_id', true);
        if (empty($category_id)) {
            $category_id = $this->input->get_post('purchase_item_category_id', true);
        }

        if (!empty($category_id)) {
            $this->db->where('purchase_item_category_id', $category_id);
        }
        $brands = $this->db->where('status', 1)->order_by('brand_name', 'ASC')->get('purchase_item_brand')->result();

        if (empty($brands)) {
            if (!empty($category_id)) {
                $this->db->where('purchase_item_category_id', $category_id);
            }
            $brands = $this->db->where('status', 1)->order_by('brand_name', 'ASC')->get('tbl_purchase_item_brand')->result();
        }

        echo json_encode([
            'status'      => true,
            'message'     => 'Purchase item brands fetched successfully',
            'category_id' => $category_id ? (int)$category_id : null,
            'data'        => $brands
        ]);
    }

    /**
     * Update On Site Purchase Request Delivery Status (Partial / Completed)
     * API: /mobileapi/client/update_on_site_purchase_delivery_status_new
     * Also accessible via: /mobileapi/client/on_site_purchase_delivery_status_update_new
     */
    public function update_on_site_purchase_delivery_status_new()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');

        $user = validate_api_token();
        if (empty($user) || empty($user->user_id)) {
            echo json_encode(['status' => false, 'message' => 'Invalid API token']);
            return;
        }

        $json = json_decode(file_get_contents('php://input'), true);
        if (!is_array($json)) {
            $json = [];
        }

        $purchase_id     = $json['purchase_id'] ?? $json['id'] ?? $this->input->get_post('purchase_id', true);
        $delivery_status = $json['delivery_status'] ?? $json['status'] ?? $this->input->get_post('delivery_status', true);

        if (empty($purchase_id) || empty($delivery_status)) {
            echo json_encode(['status' => false, 'message' => 'purchase_id and delivery_status are required']);
            return;
        }

        $purchase = $this->db->where('id', $purchase_id)->get('tbl_client_on_site_purchase')->row();
        if (!$purchase) {
            echo json_encode(['status' => false, 'message' => 'Purchase request not found']);
            return;
        }

        $user_id = (int)$user->user_id;
        $now     = date('Y-m-d H:i:s');

        if ($delivery_status == 'Completed' || $delivery_status == 'Accept Full') {
            $this->db->where('id', $purchase_id)->update('tbl_client_on_site_purchase', [
                'delivery_status'     => 'Completed',
                // 'status_approve_by'   => $user_id,
                // 'status_approve_date' => $now
            ]);

            $this->db->where('purchase_id', $purchase_id)->update('tbl_client_on_site_purchase_request', [
                // 'status'              => 'Recieved',
                'delivery_status'     => 'Completed',
                //  'status_approve_by'   => $user_id,
                //  'status_approve_date' => $now
            ]);
            $updated_del_status = 'Completed';
        } else if ($delivery_status == 'Partial' || $delivery_status == 'Approve Partial') {
            $this->db->where('id', $purchase_id)->update('tbl_client_on_site_purchase', [
                'delivery_status'     => 'Partial',
                //  'status_approve_by'   => $user_id,
                //  'status_approve_date' => $now
            ]);
            $updated_del_status = 'Partial';
        } else {
            $this->db->where('id', $purchase_id)->update('tbl_client_on_site_purchase', [
                'delivery_status'     => $delivery_status,
                //  'status_approve_by'   => $user_id,
                //  'status_approve_date' => $now
            ]);
            $updated_del_status = $delivery_status;
        }

        $updated_purchase = $this->db->where('id', $purchase_id)->get('tbl_client_on_site_purchase')->row();
        $items = $this->db->where('purchase_id', $purchase_id)->order_by('id', 'ASC')->get('tbl_client_on_site_purchase_request')->result_array();
        foreach ($items as &$item_row) {
            $item_row['approver_name'] = !empty($item_row['status_approve_by']) ? get_any_field('tbl_account_details', ['user_id' => $item_row['status_approve_by']], 'fullname') : '';
        }

        $approver_name = get_any_field('tbl_account_details', ['user_id' => $user_id], 'fullname');

        echo json_encode([
            'status'          => true,
            'message'         => 'Delivery status updated successfully',
            'purchase_id'     => (int)$purchase_id,
            'delivery_status' => $updated_del_status,
            'request_status'  => $updated_purchase->request_status ?: $updated_del_status,
            'approver_name'   => $approver_name ?: 'User',
            'approve_date'    => $now,
            'items'           => $items
        ]);
    }

    public function on_site_purchase_delivery_status_update_new()
    {
        $this->update_on_site_purchase_delivery_status_new();
    }

    public function mark_attendance()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');
        $user = validate_api_token();
        $user_id = (!empty($user) && !empty($user->user_id)) ? $user->user_id : $this->input->get_post('user_id', true);

        if (empty($user_id)) {
            $user_id = $this->session->userdata('user_id');
        }

        if (empty($user_id)) {
            echo json_encode(['status' => false, 'message' => 'User identification required']);
            exit();
        }

        $type = $this->input->get_post('type', true) ?: 'clock_in';
        $comments = $this->input->get_post('comments', true) ?: '';
        $date = $this->input->get_post('date', true) ?: date('Y-m-d');
        $time = $this->input->get_post('time', true) ?: date('H:i:s');
        $lat = $this->input->get_post('latitude', true) ?: null;
        $long = $this->input->get_post('longitude', true) ?: null;
        $location = $this->input->get_post('location', true) ?: ($this->input->get_post('address', true) ?: '');

        // Strict Multi-Office Geofence calculation
        $user_row = $this->db->where('user_id', $user_id)->get('tbl_users')->row();
        $acc_row = $this->db->where('user_id', $user_id)->get('tbl_account_details')->row();
        $user_office_id = null;
        if (!empty($user_row) && !empty($user_row->office_location_id)) {
            $user_office_id = (int)$user_row->office_location_id;
        } elseif (!empty($acc_row) && !empty($acc_row->office_location_id)) {
            $user_office_id = (int)$acc_row->office_location_id;
        } elseif (!empty($user_row) && !empty($user_row->office_id)) {
            $user_office_id = (int)$user_row->office_id;
        } elseif (!empty($acc_row) && !empty($acc_row->office_id)) {
            $user_office_id = (int)$acc_row->office_id;
        }

        $target_office = null;
        if (!empty($user_office_id) && $this->db->table_exists('tbl_office_locations')) {
            $target_office = $this->db->where('id', $user_office_id)->where('status', 1)->get('tbl_office_locations')->row();
        }

        // Strict Requirement: If no office is assigned to employee, block attendance punch
        if (empty($target_office)) {
            echo json_encode([
                'status'              => false,
                'has_assigned_office' => false,
                'message'             => 'No office location is assigned to your profile. You cannot mark attendance. Please contact Admin/HR to assign your office.'
            ]);
            exit();
        }

        // Attendance Block: As long as Face ID is not approved by Admin, user cannot punch attendance
        if ($type !== 'clock_out') {
            $bio = $this->db->where('user_id', $user_id)->get('tbl_user_biometrics')->row();
            if (empty($bio) || empty($bio->face_descriptor) || (int)$bio->is_approved === 2) {
                echo json_encode([
                    'status'          => false,
                    'is_enrolled'     => false,
                    'approval_status' => 2,
                    'message'         => 'Face ID is not registered or has been reset by Admin. Please enroll your Face ID first.'
                ]);
                exit();
            }
            if ((int)$bio->is_approved === 0) {
                echo json_encode([
                    'status'          => false,
                    'is_face_pending' => true,
                    'approval_status' => 0,
                    'message'         => 'Your Face ID is currently PENDING Admin approval. You cannot mark attendance until Admin approves your Face ID.'
                ]);
                exit();
            }
            if ((int)$bio->is_approved === 3) {
                echo json_encode([
                    'status'          => false,
                    'is_face_rejected'=> true,
                    'approval_status' => 3,
                    'rejection_reason'=> $bio->rejection_reason,
                    'message'         => 'Your Face ID was REJECTED by Admin' . (!empty($bio->rejection_reason) ? ' (' . $bio->rejection_reason . ')' : '') . '. Please re-register your Face ID.'
                ]);
                exit();
            }
        }

        $distance = null;
        $matched_office_name = $target_office->location_name;
        $is_inside_geofence = false;

        if (!empty($lat) && !empty($long)) {
            $earthRadius = 6371000;
            $latTo = deg2rad(floatval($lat));
            $lonTo = deg2rad(floatval($long));

            $latFrom = deg2rad(floatval($target_office->latitude));
            $lonFrom = deg2rad(floatval($target_office->longitude));
            $latDelta = $latTo - $latFrom;
            $lonDelta = $lonTo - $lonFrom;
            $a = sin($latDelta / 2) * sin($latDelta / 2) +
                cos($latFrom) * cos($latTo) *
                sin($lonDelta / 2) * sin($lonDelta / 2);
            $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
            $distance = $earthRadius * $c;

            if ($distance <= floatval($target_office->allowed_radius ?: 250)) {
                $is_inside_geofence = true;
            }
        } else {
            $is_inside_geofence = false;
        }

        $allow_outside = (!empty($user_row) && !empty($user_row->allow_manual_punch));
        if ($type !== 'clock_out' && !$is_inside_geofence && !$allow_outside) {
            $dist_str = ($distance >= 1000) ? round($distance / 1000, 1) . ' km' : round($distance) . ' meters';
            echo json_encode([
                'status'  => false,
                'message' => 'Punch Blocked: You are outside your assigned office (' . $matched_office_name . ') range (~' . $dist_str . '). Outside office punch is not permitted. Please mark your punch inside your assigned office premises.'
            ]);
            exit();
        }

        // Attendance status: 1 = Present (Both inside and outsider/on-site punches are recorded as Present)
        $attendance_status = 1;

        $existing_att = $this->db->where('user_id', $user_id)->where('date_in', $date)->get('tbl_attendance')->row();

        if ($type === 'clock_out') {
            if (empty($existing_att)) {
                echo json_encode(['status' => false, 'message' => 'No active Clock In found for today to punch out from.']);
                exit();
            }

            // Close ALL open clock records for this attendance to ensure 100% sync with CRM mark_attendance
            $this->db->where('attendance_id', $existing_att->attendance_id)
                     ->group_start()
                         ->where('clockout_time IS NULL', null, false)
                         ->or_where('clockout_time', '')
                         ->or_where('clockout_time', '00:00:00')
                         ->or_where('clocking_status', 1)
                     ->group_end()
                     ->update('tbl_clock', [
                         'clockout_time'   => $time,
                         'clocking_status' => 0,
                         'comments'        => !empty($comments) ? $comments : (!$is_inside_geofence ? (!empty($distance) ? 'Outside Logout (~' . round($distance) . 'm)' : 'Mobile App Clock Out (No GPS)') : 'Office Logout'),
                         'clockout_latitude'  => !empty($lat) ? $lat : null,
                         'clockout_longitude' => !empty($long) ? $long : null,
                         'clockout_location'  => !empty($location) ? $location : null
                     ]);

            // Ensure tbl_attendance is marked clocked out
            $this->db->where('attendance_id', $existing_att->attendance_id)->update('tbl_attendance', [
                'clocking_status' => 0,
                'date_out'        => $date
            ]);

            // Log into tbl_attendance_face_logs
            $this->db->insert('tbl_attendance_face_logs', [
                'attendance_id'        => $existing_att->attendance_id,
                'user_id'              => $user_id,
                'punch_type'           => 'out',
                'punch_time'           => date('Y-m-d H:i:s'),
                'face_score'           => null,
                'lat'                  => !empty($lat) ? $lat : null,
                'lng'                  => !empty($long) ? $long : null,
                'address'              => !empty($location) ? $location : 'Punch Out',
                'photo_thumbnail'      => null,
                'distance_from_office' => !empty($distance) ? round($distance, 2) : null,
                'is_inside_geofence'   => $is_inside_geofence ? 1 : 0
            ]);

            echo json_encode([
                'status'        => true,
                'message'       => 'Punch Out recorded at ' . date('h:i A', strtotime($time)),
                'is_clocked_in' => false,
                'clockout_time' => $time
            ]);
            exit();
        }

        // Clock In / Present
        if (!empty($existing_att)) {
            $open_clock = $this->db->where('attendance_id', $existing_att->attendance_id)->order_by('clock_id', 'DESC')->get('tbl_clock')->row();
            $in_time = !empty($open_clock) ? date('h:i A', strtotime($open_clock->clockin_time)) : date('h:i A');

            // If user is currently clocked in: MUST Clock Out first before clocking in again!
            if ((int)$existing_att->clocking_status === 1) {
                echo json_encode([
                    'status'             => false,
                    'already_clocked_in' => true,
                    'is_pending'         => ((int)$existing_att->attendance_status === 2),
                    'attendance_status'  => (int)$existing_att->attendance_status,
                    'clockin_time'       => !empty($open_clock) ? $open_clock->clockin_time : '',
                    'message'            => 'You are already Clocked In at ' . $in_time . '. To Clock In again, you must Clock Out first!'
                ]);
                exit();
            }

            // USER HAS CLOCKED OUT TODAY ($existing_att->clocking_status == 0):
            // User CAN re-clock in on the same day!
            $att_id = $existing_att->attendance_id;

            $this->db->where('attendance_id', $att_id)->update('tbl_attendance', [
                'clocking_status' => 1
            ]);

            $clock_data = [
                'attendance_id'   => $att_id,
                'clockin_time'    => $time,
                'clockout_time'   => null,
                'clocking_status' => 1,
                'ip_address'      => $this->input->ip_address(),
                'comments'        => !empty($comments) ? $comments : 'Re-Clock In via Mobile App'
            ];
            if (!empty($lat)) $clock_data['latitude'] = $lat;
            if (!empty($long)) $clock_data['longitude'] = $long;
            if (!empty($location)) $clock_data['location'] = $location;

            $this->db->insert('tbl_clock', $clock_data);
            $clock_id = $this->db->insert_id();

            // Also log into tbl_attendance_face_logs for unified tracking & Google Maps location
            $this->db->query("CREATE TABLE IF NOT EXISTS `tbl_attendance_face_logs` (
                `log_id` int NOT NULL AUTO_INCREMENT,
                `attendance_id` int NULL,
                `user_id` int NOT NULL,
                `punch_type` enum('in','out') NOT NULL DEFAULT 'in',
                `punch_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `face_score` decimal(5,2) NULL,
                `lat` decimal(10, 8) NULL,
                `lng` decimal(11, 8) NULL,
                `address` text NULL,
                `photo_thumbnail` longtext NULL,
                `distance_from_office` decimal(8,2) NULL,
                `is_inside_geofence` tinyint(1) NOT NULL DEFAULT 1,
                PRIMARY KEY (`log_id`),
                KEY `idx_att_user` (`user_id`, `punch_time`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

            $this->db->insert('tbl_attendance_face_logs', [
                'attendance_id'         => $att_id,
                'user_id'               => $user_id,
                'punch_type'            => 'in',
                'punch_time'            => date('Y-m-d H:i:s'),
                'face_score'            => null,
                'lat'                   => !empty($lat) ? $lat : null,
                'lng'                   => !empty($long) ? $long : null,
                'address'               => !empty($location) ? $location : 'App Re-Clock In',
                'photo_thumbnail'       => null,
                'distance_from_office'  => round($distance, 2),
                'is_inside_geofence'    => $is_inside_geofence ? 1 : 0
            ]);

            $status_label = ($existing_att->attendance_status == 2) 
                ? 'Re-Clock In marked! Submitted for CRM approval.'
                : 'Re-Clock In successful at ' . date('h:i A', strtotime($time));

            echo json_encode([
                'status'             => true,
                'message'            => $status_label,
                'is_clocked_in'      => true,
                'attendance_id'      => (int)$att_id,
                'clock_id'           => (int)$clock_id,
                'clockin_time'       => $time,
                'date'               => $date,
                'attendance_status'  => (int)$existing_att->attendance_status,
                'is_inside_geofence' => (bool)$is_inside_geofence,
                'distance_meters'    => round($distance),
                'latitude'           => $lat,
                'longitude'          => $long,
                'location'           => $location
            ]);
            exit();
        }

        $this->db->insert('tbl_attendance', [
            'user_id'           => $user_id,
            'date_in'           => $date,
            'date_out'          => $date,
            'attendance_status' => $attendance_status,
            'clocking_status'   => 1
        ]);
        $att_id = $this->db->insert_id();

        $clock_data = [
            'attendance_id'   => $att_id,
            'clockin_time'    => $time,
            'clockout_time'   => null,
            'clocking_status' => 1,
            'ip_address'      => $this->input->ip_address(),
            'comments'        => $comments
        ];
        if (!empty($lat)) $clock_data['latitude'] = $lat;
        if (!empty($long)) $clock_data['longitude'] = $long;
        if (!empty($location)) $clock_data['location'] = $location;

        $this->db->insert('tbl_clock', $clock_data);
        $clock_id = $this->db->insert_id();

        // Also log into tbl_attendance_face_logs for unified tracking & Google Maps location
        $this->db->query("CREATE TABLE IF NOT EXISTS `tbl_attendance_face_logs` (
            `log_id` int NOT NULL AUTO_INCREMENT,
            `attendance_id` int NULL,
            `user_id` int NOT NULL,
            `punch_type` enum('in','out') NOT NULL DEFAULT 'in',
            `punch_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `face_score` decimal(5,2) NULL,
            `lat` decimal(10, 8) NULL,
            `lng` decimal(11, 8) NULL,
            `address` text NULL,
            `photo_thumbnail` longtext NULL,
            `distance_from_office` decimal(8,2) NULL,
            `is_inside_geofence` tinyint(1) NOT NULL DEFAULT 1,
            PRIMARY KEY (`log_id`),
            KEY `idx_att_user` (`user_id`, `punch_time`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $this->db->insert('tbl_attendance_face_logs', [
            'attendance_id'         => $att_id,
            'user_id'               => $user_id,
            'punch_type'            => 'in',
            'punch_time'            => date('Y-m-d H:i:s'),
            'face_score'            => null,
            'lat'                   => !empty($lat) ? $lat : null,
            'lng'                   => !empty($long) ? $long : null,
            'address'               => !empty($location) ? $location : 'App Clock In',
            'photo_thumbnail'       => null,
            'distance_from_office'  => round($distance, 2),
            'is_inside_geofence'    => $is_inside_geofence ? 1 : 0
        ]);

        $status_label = ($attendance_status === 2) 
            ? 'Attendance marked! You are outside office range (' . round($distance) . 'm) - submitted for CRM approval.'
            : 'Clock In successful at ' . date('h:i A', strtotime($time));

        echo json_encode([
            'status'             => true,
            'message'            => $status_label,
            'is_clocked_in'      => true,
            'attendance_id'      => (int)$att_id,
            'clock_id'           => (int)$clock_id,
            'clockin_time'       => $time,
            'date'               => $date,
            'attendance_status'  => (int)$attendance_status,
            'is_inside_geofence' => (bool)$is_inside_geofence,
            'distance_meters'    => round($distance),
            'latitude'           => $lat,
            'longitude'          => $long,
            'location'           => $location
        ]);
        exit();
    }

    public function get_my_attendance()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');
        $user = validate_api_token();
        $user_id = (!empty($user) && !empty($user->user_id)) ? $user->user_id : $this->input->get_post('user_id', true);

        if (empty($user_id)) {
            $user_id = $this->session->userdata('user_id');
        }

        if (empty($user_id)) {
            echo json_encode(['status' => false, 'message' => 'User identification required']);
            exit();
        }

        $month = $this->input->get_post('month', true) ?: date('Y-m');
        $start_date = $month . '-01';
        $end_date = date('Y-m-t', strtotime($start_date));
        $today = date('Y-m-d');

        $this->db->where('user_id', $user_id);
        $this->db->where('date_in >=', $start_date);
        $this->db->where('date_in <=', $end_date);
        $att_list = $this->db->get('tbl_attendance')->result();

        $events = [];
        $summary = [
            'present' => 0,
            'absent'  => 0,
            'leave'   => 0,
            'holiday' => 0,
            'total_working_seconds' => 0,
            'total_working_hours'   => '0h 0m'
        ];

        foreach ($att_list as $row) {
            $clocks = $this->db->where('attendance_id', $row->attendance_id)->order_by('clock_id', 'ASC')->get('tbl_clock')->result();

            $day_seconds = 0;
            $first_in = '';
            $last_out = '';
            $comments = '';

            if (!empty($clocks)) {
                $c_first = reset($clocks);
                $c_last = end($clocks);
                $first_in = $c_first->clockin_time;
                $last_out = $c_last->clockout_time;
                $comments = $c_first->comments;

                foreach ($clocks as $clk) {
                    if (!empty($clk->clockin_time) && !empty($clk->clockout_time)) {
                        $s = strtotime($row->date_in . ' ' . $clk->clockin_time);
                        $e = strtotime($row->date_out . ' ' . $clk->clockout_time);
                        if ($e > $s) $day_seconds += ($e - $s);
                    }
                }
            }

            if ($row->attendance_status == 1) {
                $summary['present']++;
                $summary['total_working_seconds'] += $day_seconds;
                $status_code = 'P';
                $status_text = 'Present';
            } else if ($row->attendance_status === '0' || $row->attendance_status === 0) {
                $summary['absent']++;
                $status_code = 'A';
                $status_text = 'Absent';
            } else if ($row->attendance_status == 3) {
                $summary['leave']++;
                $status_code = 'L';
                $status_text = 'On Leave';
            } else {
                $summary['holiday']++;
                $status_code = 'H';
                $status_text = 'Holiday';
            }

            $hrs = floor($day_seconds / 3600);
            $mins = floor(($day_seconds % 3600) / 60);

            $events[] = [
                'date'           => $row->date_in,
                'status'         => $status_code,
                'status_text'    => $status_text,
                'clockin'        => $first_in,
                'clockout'       => $last_out,
                'working_hours'  => $day_seconds > 0 ? ($hrs . 'h ' . $mins . 'm') : '',
                'clocking_status'=> (int)$row->clocking_status,
                'comments'       => $comments
            ];
        }

        // Total hours calculation
        $tot_hrs = floor($summary['total_working_seconds'] / 3600);
        $tot_mins = floor(($summary['total_working_seconds'] % 3600) / 60);
        $summary['total_working_hours'] = $tot_hrs . 'h ' . $tot_mins . 'm';

        // Leave Balances
        $year_str = date('Y', strtotime($start_date));
        $this->load->helper('admin_helper');
        $leave_balances = get_user_leave_balance_details($user_id, $year_str);
        $summary['el_balance'] = isset($leave_balances['EL']) ? number_format($leave_balances['EL']['balance'], 2) : '0.00';
        $summary['sl_balance'] = isset($leave_balances['SL']) ? number_format($leave_balances['SL']['balance'], 2) : '0.00';
        $summary['cl_balance'] = isset($leave_balances['CL']) ? number_format($leave_balances['CL']['balance'], 2) : '0.00';

        // Today's Clock Status
        $today_att = $this->db->where('user_id', $user_id)->where('date_in', $today)->get('tbl_attendance')->row();
        $today_clock = null;
        if (!empty($today_att)) {
            $today_clock = $this->db->where('attendance_id', $today_att->attendance_id)->order_by('clock_id', 'DESC')->get('tbl_clock')->row();
        }

        $is_clocked_in = (!empty($today_att) && $today_att->clocking_status == 1);

        echo json_encode([
            'status'        => true,
            'month'         => $month,
            'summary'       => $summary,
            'events'        => $events,
            'leave_balances'=> $leave_balances,
            'today'         => [
                'date'              => $today,
                'is_clocked_in'     => $is_clocked_in,
                'attendance_id'     => !empty($today_att) ? (int)$today_att->attendance_id : 0,
                'clockin_time'      => !empty($today_clock) ? $today_clock->clockin_time : '',
                'clockout_time'     => !empty($today_clock) ? $today_clock->clockout_time : '',
                'attendance_status' => !empty($today_att) ? (int)$today_att->attendance_status : 0
            ]
        ]);
        exit();
    }

    public function get_announcements()
    {
        header('Content-Type: application/json');
        $list = $this->db->where('status', 'published')->order_by('announcements_id', 'DESC')->limit(50)->get('tbl_announcements')->result_array();

        foreach ($list as &$item) {
            $poster = get_any_field('tbl_account_details', ['user_id' => $item['user_id']], 'fullname');
            $item['posted_by'] = $poster ?: 'Admin';
            $item['date_formatted'] = date('d M Y', strtotime($item['start_date']));
        }

        echo json_encode([
            'status' => true,
            'total'  => count($list),
            'data'   => $list
        ]);
        exit();
    }

    public function get_holidays()
    {
        header('Content-Type: application/json');
        $year = $this->input->get_post('year', true) ?: date('Y');
        $this->db->where("YEAR(start_date)", $year);
        $this->db->order_by('start_date', 'ASC');
        $list = $this->db->get('tbl_holiday')->result_array();

        foreach ($list as &$h) {
            $h['date_formatted'] = date('d M Y', strtotime($h['start_date']));
            $h['day_name'] = date('l', strtotime($h['start_date']));
        }

        echo json_encode([
            'status' => true,
            'year'   => $year,
            'total'  => count($list),
            'data'   => $list
        ]);
        exit();
    }

    public function get_leave_types()
    {
        header('Content-Type: application/json');
        $list = $this->db->get('tbl_leave_category')->result_array();
        echo json_encode([
            'status' => true,
            'data'   => $list
        ]);
        exit();
    }

    public function request_leave()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');
        $user = validate_api_token();
        $user_id = (!empty($user) && !empty($user->user_id)) ? $user->user_id : $this->input->get_post('user_id', true);

        if (empty($user_id)) {
            $user_id = $this->session->userdata('user_id');
        }

        if (empty($user_id)) {
            echo json_encode(['status' => false, 'message' => 'User identification required']);
            exit();
        }

        $leave_cat_id = (int)$this->input->get_post('leave_category_id', true);
        $leave_type = $this->input->get_post('leave_type', true) ?: 'single_day';
        $start_date = $this->input->get_post('start_date', true);
        $end_date = $this->input->get_post('end_date', true) ?: $start_date;
        $reason = $this->input->get_post('reason', true);

        if (empty($start_date) || empty($leave_cat_id)) {
            echo json_encode(['status' => false, 'message' => 'Leave category and start date are required.']);
            exit();
        }

        $this->load->helper('admin_helper');
        $validation_err = validate_leave_balance_and_overlap($user_id, $start_date, $end_date, $leave_cat_id);
        if (!empty($validation_err)) {
            echo json_encode(['status' => false, 'message' => $validation_err]);
            exit();
        }

        $data = [
            'user_id'            => (int)$user_id,
            'leave_category_id'  => $leave_cat_id,
            'leave_type'         => $leave_type,
            'leave_start_date'   => $start_date,
            'leave_end_date'     => ($leave_type === 'multiple_days') ? $end_date : $start_date,
            'reason'             => $reason,
            'application_status' => 1, // Pending
            'view_status'        => 2,
            'application_date'   => date('Y-m-d H:i:s'),
        ];

        $this->db->insert('tbl_leave_application', $data);
        $app_id = (int)$this->db->insert_id();

        // Log activity & send Email + CRM Bell Notification + Mobile Push to Team Leaders / Department Heads
        if ($app_id > 0) {
            $emp_acc  = $this->db->where('user_id', (int)$user_id)->get('tbl_account_details')->row();
            $cat_row  = $this->db->where('leave_category_id', $leave_cat_id)->get('tbl_leave_category')->row();
            $emp_nm   = !empty($emp_acc->fullname) ? $emp_acc->fullname : ('User #' . $user_id);
            $cat_nm   = !empty($cat_row->leave_category) ? $cat_row->leave_category : 'Leave';
            $this->db->insert('tbl_activities', [
                'user'            => (int)$user_id,
                'module'          => 'leave_management',
                'module_field_id' => $app_id,
                'activity'        => 'activity_leave_save',
                'icon'            => 'fa-ticket',
                'value1'          => $emp_nm . ' -> ' . $cat_nm,
                'value2'          => $start_date . ($data['leave_end_date'] !== $start_date ? ' TO ' . $data['leave_end_date'] : ''),
            ]);
            notify_leave_request_to_team_leaders($app_id, (int)$user_id);
        }

        echo json_encode([
            'status'               => true,
            'message'              => 'Leave application submitted successfully. Pending approval.',
            'leave_application_id' => $app_id
        ]);
        exit();
    }

    public function get_my_leaves()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');
        $user = validate_api_token();
        $user_id = (!empty($user) && !empty($user->user_id)) ? $user->user_id : $this->input->get_post('user_id', true);

        if (empty($user_id)) {
            $user_id = $this->session->userdata('user_id');
        }

        $this->load->helper('admin_helper');
        $balances = get_user_leave_balance_details($user_id, date('Y'));

        $apps = $this->db->where('user_id', $user_id)->order_by('leave_application_id', 'DESC')->get('tbl_leave_application')->result_array();

        foreach ($apps as &$app) {
            $cat = $this->db->where('leave_category_id', $app['leave_category_id'])->get('tbl_leave_category')->row();
            $app['category_name'] = !empty($cat) ? $cat->leave_category : 'Leave';
            $status_text = 'Pending';
            if ($app['application_status'] == 2) $status_text = 'Approved';
            elseif ($app['application_status'] == 3) $status_text = 'Rejected';
            $app['status_text'] = $status_text;
        }

        echo json_encode([
            'status'   => true,
            'balances' => $balances,
            'leaves'   => $apps
        ]);
        exit();
    }

    /**
     * One-time Face ID Enrollment
     * Saves user facial vector/descriptor and baseline selfie
     */
    public function enroll_face()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');
        $user = validate_api_token();
        $user_id = (!empty($user) && !empty($user->user_id)) ? $user->user_id : $this->input->get_post('user_id', true);

        if (empty($user_id)) {
            $user_id = $this->session->userdata('user_id');
        }

        if (empty($user_id)) {
            echo json_encode(['status' => false, 'message' => 'User authentication required']);
            exit();
        }

        $face_descriptor = $this->input->post('face_descriptor', false);
        $face_image = $this->input->post('face_image', false);

        if (empty($face_descriptor)) {
            echo json_encode(['status' => false, 'message' => 'Face descriptor biometric data is required']);
            exit();
        }

        // Save image to uploads/biometrics if base64 provided
        $image_path = null;
        if (!empty($face_image) && strpos($face_image, 'data:image') === 0) {
            $upload_dir = FCPATH . 'uploads/biometrics/';
            if (!is_dir($upload_dir)) {
                @mkdir($upload_dir, 0777, true);
            }
            $data_parts = explode(',', $face_image);
            if (isset($data_parts[1])) {
                $decoded = base64_decode($data_parts[1]);
                $filename = 'user_face_' . $user_id . '_' . time() . '.jpg';
                @file_put_contents($upload_dir . $filename, $decoded);
                $image_path = 'uploads/biometrics/' . $filename;
            }
        }

        // Ensure tbl_user_biometrics table exists
        $this->db->query("CREATE TABLE IF NOT EXISTS `tbl_user_biometrics` (
            `biometric_id` int NOT NULL AUTO_INCREMENT,
            `user_id` int NOT NULL,
            `face_descriptor` LONGTEXT NULL,
            `face_image_path` VARCHAR(255) NULL,
            `face_image_base64` LONGTEXT NULL,
            `enrolled_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`biometric_id`),
            UNIQUE KEY `idx_user_bio` (`user_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $existing = $this->db->where('user_id', $user_id)->get('tbl_user_biometrics')->row();

        $force_re_enroll = $this->input->post('force_re_enroll', true);

        // One-time registration restriction:
        // Only if Face ID is ALREADY APPROVED (is_approved == 1), lock it so user cannot change it without Admin reset.
        // If it is pending approval (is_approved == 0) or rejected (3) or reset (2), user can re-enroll with a clear human face.
        if (!empty($existing) && !empty($existing->face_descriptor) && (int)$existing->is_approved === 1) {
            echo json_encode([
                'status'          => false,
                'is_locked'       => true,
                'is_enrolled'     => true,
                'is_approved'     => true,
                'approval_status' => 1,
                'message'         => 'Face ID is already approved by CRM Admin. Only Admin can reset your Face ID.'
            ]);
            exit();
        }

        $bio_data = [
            'face_descriptor'   => is_array($face_descriptor) ? json_encode($face_descriptor) : $face_descriptor,
            'face_image_base64' => !empty($face_image) ? substr($face_image, 0, 150000) : null,
            'is_approved'       => 0, // 0 = Pending Admin Approval
            'approved_by'       => null,
            'approved_at'       => null,
            'rejection_reason'  => null,
            'enrolled_at'       => date('Y-m-d H:i:s'),
            'updated_at'        => date('Y-m-d H:i:s')
        ];
        if (!empty($image_path)) {
            $bio_data['face_image_path'] = $image_path;
        }

        if (!empty($existing)) {
            $this->db->where('user_id', $user_id)->update('tbl_user_biometrics', $bio_data);
        } else {
            $bio_data['user_id'] = $user_id;
            $this->db->insert('tbl_user_biometrics', $bio_data);
        }

        echo json_encode([
            'status'          => true,
            'message'         => 'Face ID registered successfully! Sent to CRM Admin for approval.',
            'is_enrolled'     => true,
            'is_approved'     => false,
            'approval_status' => 0,
            'can_enroll'      => false,
            'enrolled_at'     => date('Y-m-d H:i:s'),
            'image_url'       => !empty($image_path) ? base_url($image_path) : null
        ]);
        exit();
    }

    /**
     * Get Face ID Enrollment & Geofence Status
     */
    public function get_face_status()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');
        $user = validate_api_token();
        $user_id = (!empty($user) && !empty($user->user_id)) ? $user->user_id : $this->input->get_post('user_id', true);

        if (empty($user_id)) {
            $user_id = $this->session->userdata('user_id');
        }

        if (empty($user_id)) {
            echo json_encode(['status' => false, 'message' => 'User authentication required']);
            exit();
        }

        // Check biometrics - Direct Live Face Photo attendance is active for all employees
        $bio = $this->db->where('user_id', $user_id)->get('tbl_user_biometrics')->row();
        $is_enrolled = true;
        $is_approved = true;
        $approval_status = 1;
        $can_enroll = false;
        $status_text = 'Direct Face Photo Ready';

        // Strict Multi-Office Geofence configuration for this user
        // An employee can ONLY mark attendance at their assigned office location.
        // If no office is assigned, attendance is blocked.
        $user_row = $this->db->where('user_id', $user_id)->get('tbl_users')->row();
        $acc_row = $this->db->where('user_id', $user_id)->get('tbl_account_details')->row();

        $user_office_id = null;
        if (!empty($user_row) && !empty($user_row->office_location_id)) {
            $user_office_id = (int)$user_row->office_location_id;
        } elseif (!empty($acc_row) && !empty($acc_row->office_location_id)) {
            $user_office_id = (int)$acc_row->office_location_id;
        } elseif (!empty($user_row) && !empty($user_row->office_id)) {
            $user_office_id = (int)$user_row->office_id;
        } elseif (!empty($acc_row) && !empty($acc_row->office_id)) {
            $user_office_id = (int)$acc_row->office_id;
        }

        $target_office = null;
        if (!empty($user_office_id) && $this->db->table_exists('tbl_office_locations')) {
            $target_office = $this->db->where('id', $user_office_id)->where('status', 1)->get('tbl_office_locations')->row();
        }

        $has_assigned_office = !empty($target_office);
        $office_config = null;
        $all_offices_list = [];

        if ($has_assigned_office) {
            $office_config = [
                'id'            => (int)$target_office->id,
                'name'          => $target_office->location_name,
                'latitude'      => floatval($target_office->latitude),
                'longitude'     => floatval($target_office->longitude),
                'radius_meters' => floatval($target_office->allowed_radius ?: 250),
                'address'       => $target_office->address ?: '',
                'is_default'    => ((int)$target_office->is_default === 1)
            ];
            $all_offices_list = [$office_config];
        }

        // Check today's clock status for bidirectional sync with CRM
        $today = date('Y-m-d');
        $today_att = $this->db->where('user_id', $user_id)->where('date_in', $today)->get('tbl_attendance')->row();
        $open_clock = !empty($today_att) ? $this->db->where('attendance_id', $today_att->attendance_id)->order_by('clock_id', 'DESC')->get('tbl_clock')->row() : null;

        // User is clocked in if attendance exists, clocking_status == 1, and the latest clock row is still open
        $is_clocked_in = (!empty($today_att) && (int)$today_att->clocking_status === 1 && !empty($open_clock) && (empty($open_clock->clockout_time) || $open_clock->clockout_time === '00:00:00'));
        if (!empty($open_clock) && !empty($open_clock->clockout_time) && $open_clock->clockout_time !== '00:00:00') {
            $is_clocked_in = false;
        }

        $user_row = $this->db->where('user_id', $user_id)->get('tbl_users')->row();
        $allow_manual_punch = (!empty($user_row) && !empty($user_row->allow_manual_punch)) ? 1 : 0;

        $client_access = 1;
        $acc_details = $this->db->where('user_id', $user_id)->get('tbl_account_details')->row();
        if (isset($acc_details->client_access)) {
            $client_access = (int)$acc_details->client_access;
        } elseif (isset($user_row->client_access)) {
            $client_access = (int)$user_row->client_access;
        }
        $can_view_clients = ($client_access === 1);
        $this->load->helper('admin_helper');
        $bom3_permissions = $this->_get_bom3_permissions_for_user($user_id);
        $dispatch_item_permissions = $this->_get_dispatch_item_permissions_for_user($user_id);
        $tab_permissions  = get_mobile_tab_permissions($user_id);

        $is_admin_u       = (!empty($user_row) && (int)$user_row->role_id === 1);
        $is_team_leader   = function_exists('is_team_leader_user') ? is_team_leader_user((int)$user_id) : false;
        $can_view_team    = ($is_admin_u || $is_team_leader);
        $team_pending_cnt = 0;
        if ($can_view_team) {
            if ($is_admin_u) {
                $team_pending_cnt += (int)$this->db->where('attendance_status', 2)->count_all_results('tbl_attendance');
                $team_pending_cnt += (int)$this->db->where('application_status', 1)->count_all_results('tbl_leave_application');
            } else {
                $tl_members = function_exists('get_team_leader_member_ids') ? get_team_leader_member_ids((int)$user_id, null, false) : [];
                if (!empty($tl_members)) {
                    $team_pending_cnt += (int)$this->db->where('attendance_status', 2)->where_in('user_id', $tl_members)->count_all_results('tbl_attendance');
                    $team_pending_cnt += (int)$this->db->where('application_status', 1)->where_in('user_id', $tl_members)->count_all_results('tbl_leave_application');
                }
            }
        }

        echo json_encode([
            'status'                    => true,
            'is_enrolled'               => $is_enrolled,
            'is_approved'               => $is_approved,
            'approval_status'           => $approval_status,
            'has_assigned_office'       => (bool)$has_assigned_office,
            'allow_manual_punch'        => (!empty($allow_manual_punch)),
            'can_enroll'                => $can_enroll,
            'client_access'             => $client_access,
            'can_view_clients'          => $can_view_clients,
            'is_team_leader'            => (bool)$is_team_leader,
            'can_view_team_attendance'  => (bool)$can_view_team,
            'team_pending_count'        => $team_pending_cnt,
            'bom3_permissions'          => $bom3_permissions,
            'dispatch_item_permissions' => $dispatch_item_permissions,
            'tab_permissions'           => $tab_permissions,
            'status_text'         => $status_text,
            'rejection_reason'  => (!empty($bio) && !empty($bio->rejection_reason)) ? $bio->rejection_reason : null,
            'enrolled_at'       => !empty($bio) ? $bio->enrolled_at : null,
            'face_descriptor'   => !empty($bio) ? $bio->face_descriptor : null,
            'face_image_base64' => (!empty($bio) && !empty($bio->face_image_base64)) ? $bio->face_image_base64 : null,
            'image_url'         => (!empty($bio) && !empty($bio->face_image_path)) ? base_url($bio->face_image_path) : null,
            'office_config'     => $office_config,
            'all_offices'       => $all_offices_list,
            'today_clock'       => [
                'has_punched_today' => !empty($today_att),
                'is_clocked_in'     => $is_clocked_in,
                'clocking_status'   => $is_clocked_in ? 1 : 0,
                'clockin_time'      => !empty($open_clock) && !empty($open_clock->clockin_time) ? date('h:i A', strtotime($open_clock->clockin_time)) : '',
                'clockout_time'     => !empty($open_clock) && !empty($open_clock->clockout_time) && $open_clock->clockout_time !== '00:00:00' ? date('h:i A', strtotime($open_clock->clockout_time)) : '',
                'attendance_status' => !empty($today_att) ? (int)$today_att->attendance_status : 0
            ]
        ]);
        exit();
    }

    /**
     * Mark Attendance with Face Recognition & GPS Location
     */
    public function mark_face_attendance()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');
        $user = validate_api_token();
        $user_id = (!empty($user) && !empty($user->user_id)) ? $user->user_id : $this->input->get_post('user_id', true);

        if (empty($user_id)) {
            $user_id = $this->session->userdata('user_id');
        }

        if (empty($user_id)) {
            echo json_encode(['status' => false, 'message' => 'User authentication required']);
            exit();
        }

        $punch_type = $this->input->post('punch_type', true) ?: 'auto'; // 'in', 'out', or 'auto'
        $face_score = floatval($this->input->post('face_score', true) ?: 95.0);
        $lat = floatval($this->input->post('latitude', true) ?: 0);
        $lng = floatval($this->input->post('longitude', true) ?: 0);
        $address = $this->input->post('address', true) ?: '';
        $photo = $this->input->post('photo', false) ?: '';
        $distance_from_office = floatval($this->input->post('distance_meters', true) ?: 0);

        // Strict Multi-Office Geofence calculation for Face Attendance
        $user_row = $this->db->where('user_id', $user_id)->get('tbl_users')->row();
        $acc_row = $this->db->where('user_id', $user_id)->get('tbl_account_details')->row();
        $user_office_id = null;
        if (!empty($user_row) && !empty($user_row->office_location_id)) {
            $user_office_id = (int)$user_row->office_location_id;
        } elseif (!empty($acc_row) && !empty($acc_row->office_location_id)) {
            $user_office_id = (int)$acc_row->office_location_id;
        } elseif (!empty($user_row) && !empty($user_row->office_id)) {
            $user_office_id = (int)$user_row->office_id;
        } elseif (!empty($acc_row) && !empty($acc_row->office_id)) {
            $user_office_id = (int)$acc_row->office_id;
        }

        $target_office = null;
        if (!empty($user_office_id) && $this->db->table_exists('tbl_office_locations')) {
            $target_office = $this->db->where('id', $user_office_id)->where('status', 1)->get('tbl_office_locations')->row();
        }

        // Strict Requirement: If no office is assigned to employee, block attendance punch
        if (empty($target_office)) {
            echo json_encode([
                'status'              => false,
                'has_assigned_office' => false,
                'message'             => 'No office location is assigned to your profile. You cannot mark attendance. Please contact Admin/HR to assign your office.'
            ]);
            exit();
        }

        $is_inside_geofence = false;
        $distance = null;
        $matched_office_name = $target_office->location_name;

        if (!empty($lat) && !empty($lng)) {
            $earthRadius = 6371000;
            $latTo = deg2rad(floatval($lat));
            $lonTo = deg2rad(floatval($lng));

            $latFrom = deg2rad(floatval($target_office->latitude));
            $lonFrom = deg2rad(floatval($target_office->longitude));
            $latDelta = $latTo - $latFrom;
            $lonDelta = $lonTo - $lonFrom;
            $a = sin($latDelta / 2) * sin($latDelta / 2) +
                cos($latFrom) * cos($latTo) *
                sin($lonDelta / 2) * sin($lonDelta / 2);
            $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
            $distance = $earthRadius * $c;

            if ($distance <= floatval($target_office->allowed_radius ?: 250)) {
                $is_inside_geofence = true;
            }
            if ($distance_from_office <= 0) {
                $distance_from_office = $distance;
            }
        } else {
            $is_inside_geofence = ($this->input->post('is_inside_geofence', true) === '1' || $this->input->post('is_inside_geofence', true) === 'true');
        }

        $today = date('Y-m-d');
        $now_time = date('H:i:s');

        // Check if user already has an attendance row for today
        $existing_att = $this->db->where('user_id', $user_id)->where('date_in', $today)->get('tbl_attendance')->row();

        // Determine punch type if auto
        if ($punch_type === 'auto') {
            if (empty($existing_att)) {
                $resolved_type = 'in';
            } else {
                $resolved_type = ($existing_att->clocking_status == 1) ? 'out' : 'in';
            }
        } else {
            $resolved_type = ($punch_type === 'out') ? 'out' : 'in';
        }

        $allow_outside = (!empty($user_row) && !empty($user_row->allow_manual_punch));
        // Strict Assigned Office Geofence Validation for Clock In - Outside Punch Allowed if authorized by Admin
        if ($resolved_type === 'in' && !$is_inside_geofence && !$allow_outside) {
            $dist_str = ($distance_from_office >= 1000) ? round($distance_from_office / 1000, 1) . ' km' : round($distance_from_office) . ' meters';
            echo json_encode([
                'status'  => false,
                'message' => 'Punch Blocked: You are outside your assigned office (' . $matched_office_name . ') range (~' . $dist_str . '). Outside office punch is not permitted. Please mark your punch inside your assigned office premises.'
            ]);
            exit();
        }

        // Direct Face Photo Punch: Convert to lightweight WebP format to prevent server storage bloat
        $photo_relative_path = null;
        if (!empty($photo)) {
            $raw_photo_data = false;
            if (strpos($photo, 'base64,') !== false) {
                $parts = explode('base64,', $photo);
                $raw_photo_data = base64_decode(end($parts));
            } else {
                $raw_photo_data = base64_decode($photo);
            }

            if ($raw_photo_data !== false) {
                $im = @imagecreatefromstring($raw_photo_data);
                if ($im !== false) {
                    $att_folder = FCPATH . 'uploads/attendance_photos/';
                    if (!is_dir($att_folder)) {
                        @mkdir($att_folder, 0777, true);
                    }
                    $webp_filename = 'att_' . $user_id . '_' . $resolved_type . '_' . date('Ymd_His') . '_' . mt_rand(100, 999) . '.webp';
                    $full_webp_path = $att_folder . $webp_filename;

                    // Convert and save to .webp with quality 75 (typically 10-15KB only!)
                    if (function_exists('imagewebp') && @imagewebp($im, $full_webp_path, 75)) {
                        $photo_relative_path = 'uploads/attendance_photos/' . $webp_filename;
                    }
                    @imagedestroy($im);
                }
            }
        }

        // Save/update into tbl_user_biometrics so Admin can review in CRM
        $bio = $this->db->where('user_id', $user_id)->get('tbl_user_biometrics')->row();
        if (!empty($photo)) {
            $bio_data = [
                'is_approved'       => 1,
                'enrolled_at'       => date('Y-m-d H:i:s')
            ];
            if (!empty($photo_relative_path)) {
                $bio_data['face_image_path'] = $photo_relative_path;
            } else {
                $bio_data['face_image_base64'] = $photo;
            }

            if (empty($bio)) {
                $bio_data['user_id'] = $user_id;
                $this->db->insert('tbl_user_biometrics', $bio_data);
            } elseif (empty($bio->face_image_path) && empty($bio->face_image_base64)) {
                $this->db->where('user_id', $user_id)->update('tbl_user_biometrics', $bio_data);
            }
        }

        $attendance_id = null;
        $loc_desc = $is_inside_geofence ? 'Office Range' : 'Outsider/On-Site (~' . round($distance_from_office) . 'm)';

        if ($resolved_type === 'in') {
            // Attendance status: Inside office = 1 (Present), Outside office (Field) = 2 (Pending Admin Approval)
            $attendance_status = $is_inside_geofence ? 1 : 2;
            $is_pending = ($attendance_status === 2);

            if (!empty($existing_att)) {
                $open_clock = $this->db->where('attendance_id', $existing_att->attendance_id)->order_by('clock_id', 'DESC')->get('tbl_clock')->row();
                $in_time = !empty($open_clock) ? date('h:i A', strtotime($open_clock->clockin_time)) : date('h:i A');

                // If user is currently clocked in: MUST Clock Out first before clocking in again!
                if ((int)$existing_att->clocking_status === 1) {
                    echo json_encode([
                        'status'              => false,
                        'already_clocked_in'  => true,
                        'is_pending'          => ((int)$existing_att->attendance_status === 2),
                        'attendance_status'   => (int)$existing_att->attendance_status,
                        'clockin_time'        => !empty($open_clock) ? $open_clock->clockin_time : '',
                        'message'             => 'You are already Clocked In at ' . $in_time . '. To Clock In again, you must Clock Out first!'
                    ]);
                    exit();
                }

                // USER HAS CLOCKED OUT TODAY ($existing_att->clocking_status == 0):
                // User CAN re-clock in on the same day!
                $attendance_id = $existing_att->attendance_id;

                $this->db->where('attendance_id', $attendance_id)->update('tbl_attendance', [
                    'clocking_status'   => 1,
                    'attendance_status' => $attendance_status
                ]);

                // Create new open clock entry in tbl_clock
                $this->db->insert('tbl_clock', [
                    'attendance_id'   => $attendance_id,
                    'clockin_time'    => $now_time,
                    'clockout_time'   => null,
                    'clocking_status' => 1,
                    'ip_address'      => $this->input->ip_address(),
                    'latitude'        => $lat,
                    'longitude'       => $lng,
                    'location'        => !empty($address) ? $address : null,
                    'comments'        => 'Re-Clock In Face ID (' . round($face_score, 1) . '%) | ' . $loc_desc . ($is_pending ? ' [Waiting for Approval]' : ' [Approved]') . ' | GPS: ' . $lat . ',' . $lng
                ]);

                $action_message = $is_pending
                    ? 'Field Punch recorded at ' . date('h:i A') . ' (Waiting for Admin Approval)'
                    : 'Clock In successful (Office Range) at ' . date('h:i A');
            } else {
                // First Clock In of the day: Inside office = 1 (Present), Outside (Field) = 2 (Pending Admin Approval)
                $att_data = [
                    'user_id'           => $user_id,
                    'date_in'           => $today,
                    'date_out'          => $today,
                    'attendance_status' => $attendance_status,
                    'clocking_status'   => 1  // Clocked In
                ];
                $this->db->insert('tbl_attendance', $att_data);
                $attendance_id = $this->db->insert_id();

                // Create open clock entry in tbl_clock with GPS coordinates and location
                $this->db->insert('tbl_clock', [
                    'attendance_id'   => $attendance_id,
                    'clockin_time'    => $now_time,
                    'clockout_time'   => null,
                    'clocking_status' => 1,
                    'ip_address'      => $this->input->ip_address(),
                    'latitude'        => $lat,
                    'longitude'       => $lng,
                    'location'        => !empty($address) ? $address : null,
                    'comments'        => 'Face ID verified (' . round($face_score, 1) . '%) | ' . $loc_desc . ($is_pending ? ' [Waiting for Approval]' : ' [Approved]') . ' | GPS: ' . $lat . ',' . $lng
                ]);

                $action_message = $is_pending
                    ? 'Field Punch recorded at ' . date('h:i A') . ' (Waiting for Admin Approval)'
                    : 'Clock In successful (Office Range) at ' . date('h:i A');
            }
        } else {
            // Clock Out
            if (empty($existing_att)) {
                echo json_encode(['status' => false, 'message' => 'No active Clock In found for today to punch out from.']);
                exit();
            }
            $attendance_id = $existing_att->attendance_id;

            // Close ALL open clock records for this attendance to ensure 100% sync with CRM mark_attendance
            $this->db->where('attendance_id', $attendance_id)
                     ->group_start()
                         ->where('clockout_time IS NULL', null, false)
                         ->or_where('clockout_time', '')
                         ->or_where('clockout_time', '00:00:00')
                         ->or_where('clocking_status', 1)
                     ->group_end()
                     ->update('tbl_clock', [
                         'clockout_time'   => $now_time,
                         'clocking_status' => 0,
                         'comments'        => (!$is_inside_geofence ? 'Outside Logout (~' . round($distance_from_office) . 'm)' : 'Office Logout'),
                         'clockout_latitude'  => $lat,
                         'clockout_longitude' => $lng,
                         'clockout_location'  => $address
                     ]);

            $this->db->where('attendance_id', $attendance_id)->update('tbl_attendance', [
                'clocking_status' => 0,
                'date_out'        => $today
            ]);

            $action_message = 'Clocked Out successfully at ' . date('h:i A');
        }

        // Log into tbl_attendance_face_logs
        $this->db->query("CREATE TABLE IF NOT EXISTS `tbl_attendance_face_logs` (
            `log_id` int NOT NULL AUTO_INCREMENT,
            `attendance_id` int NULL,
            `user_id` int NOT NULL,
            `punch_type` enum('in','out') NOT NULL DEFAULT 'in',
            `punch_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `face_score` decimal(5,2) NULL,
            `lat` decimal(10, 8) NULL,
            `lng` decimal(11, 8) NULL,
            `address` text NULL,
            `photo_thumbnail` longtext NULL,
            `distance_from_office` decimal(8,2) NULL,
            `is_inside_geofence` tinyint(1) NOT NULL DEFAULT 1,
            PRIMARY KEY (`log_id`),
            KEY `idx_att_user` (`user_id`, `punch_time`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // Save log with WebP photo path
        $face_log_data = [
            'attendance_id'         => $attendance_id,
            'user_id'               => $user_id,
            'punch_type'            => $resolved_type,
            'punch_time'            => date('Y-m-d H:i:s'),
            'face_score'            => $face_score,
            'lat'                   => $lat,
            'lng'                   => $lng,
            'address'               => $address,
            'photo_thumbnail'       => !empty($photo_relative_path) ? $photo_relative_path : (!empty($photo) ? substr($photo, 0, 50000) : null),
            'distance_from_office'  => (!empty($distance_from_office) && $distance_from_office < 999000) ? $distance_from_office : null,
            'is_inside_geofence'    => $is_inside_geofence ? 1 : 0
        ];
        if ($this->db->field_exists('photo_path', 'tbl_attendance_face_logs')) {
            $face_log_data['photo_path'] = $photo_relative_path;
        }
        $this->db->insert('tbl_attendance_face_logs', $face_log_data);

        $final_att = $this->db->where('attendance_id', $attendance_id)->get('tbl_attendance')->row();
        $curr_att_status = !empty($final_att) ? (int)$final_att->attendance_status : ($is_inside_geofence ? 1 : 2);

        if ($resolved_type === 'in' && $curr_att_status === 2) {
            $this->load->helper('admin_helper');
            if (function_exists('notify_out_of_range_attendance_to_leaders')) {
                notify_out_of_range_attendance_to_leaders($attendance_id, (int)$user_id, $today, $address);
            }
        }

        echo json_encode([
            'status'             => true,
            'message'            => $action_message,
            'punch_type'         => $resolved_type,
            'punch_time'         => date('h:i A'),
            'punch_date'         => $today,
            'face_score'         => $face_score,
            'distance_meters'    => (!empty($distance_from_office) && $distance_from_office < 999000) ? round($distance_from_office) : null,
            'is_inside_geofence' => $is_inside_geofence,
            'attendance_status'  => $curr_att_status,
            'is_pending'         => ($curr_att_status === 2),
            'attendance_id'      => $attendance_id
        ]);
        exit();
    }

    /**
     * API: /mobileapi/Client/get_employment_application
     * Get employment application form details for current user
     */
    public function get_employment_application()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');
        $user = validate_api_token();
        $user_id = (!empty($user) && !empty($user->user_id)) ? (int)$user->user_id : (int)$this->input->get_post('user_id', true);

        if (empty($user_id)) {
            $user_id = (int)$this->session->userdata('user_id');
        }

        if (empty($user_id)) {
            echo json_encode(['status' => false, 'message' => 'User authentication required']);
            exit();
        }

        ensure_application_form_table();

        // Fetch core account details
        $acc = $this->db->where('user_id', $user_id)->get('tbl_account_details')->row();
        $user_row = $this->db->where('user_id', $user_id)->get('tbl_users')->row();

        // Fetch application form & existing employee bank row
        $form = $this->db->where('user_id', $user_id)->get('tbl_employee_application_form')->row();
        $bank_row = $this->db->where('user_id', $user_id)->order_by('employee_bank_id', 'ASC')->get('tbl_employee_bank')->row();

        $raw_edu = (!empty($form) && !empty($form->educational_qualifications))
            ? (json_decode($form->educational_qualifications, true) ?: [])
            : [];
        $edu_list = normalize_employment_education_rows($raw_edu);
        $bank_details = resolve_employment_bank_details(
            $form,
            $bank_row,
            $acc->fullname ?? ($user_row->username ?? '')
        );

        $ref_list = [];
        $fam_list = [];
        $exp_list = [];

        if (!empty($form)) {
            if (!empty($form->professional_references)) {
                $raw_ref = json_decode($form->professional_references, true) ?: [];
                foreach ($raw_ref as $rf) {
                    $desig = (string)($rf['designation_or_relation'] ?? ($rf['designation_relation'] ?? ''));
                    $ref_list[] = [
                        'name'                    => (string)($rf['name'] ?? ''),
                        'designation_or_relation' => $desig,
                        'designation_relation'    => $desig,
                        'contact_no'              => (string)($rf['contact_no'] ?? ''),
                    ];
                }
            }
            if (!empty($form->family_details)) {
                $raw_fam = json_decode($form->family_details, true) ?: [];
                foreach ($raw_fam as $fi => $fm) {
                    $fam_list[] = [
                        'serial_no'  => $fm['serial_no'] ?? ($fi + 1),
                        'name'       => (string)($fm['name'] ?? ''),
                        'relation'   => (string)($fm['relation'] ?? ''),
                        'occupation' => (string)($fm['occupation'] ?? ''),
                    ];
                }
            }
            if (!empty($form->work_experience)) {
                $raw_exp = json_decode($form->work_experience, true) ?: [];
                foreach ($raw_exp as $ex) {
                    $from_d = (string)($ex['from_date'] ?? ($ex['from_period'] ?? ''));
                    $to_d = (string)($ex['to_date'] ?? ($ex['to_period'] ?? ''));
                    $pos = (string)($ex['position_nature'] ?? ($ex['position_work'] ?? ''));
                    $ctc = (string)($ex['ctc'] ?? ($ex['ctc_pm'] ?? ''));
                    $exp_list[] = [
                        'company_name'    => (string)($ex['company_name'] ?? ''),
                        'from_date'       => $from_d,
                        'from_period'     => $from_d,
                        'to_date'         => $to_d,
                        'to_period'       => $to_d,
                        'position_nature' => $pos,
                        'position_work'   => $pos,
                        'ctc'             => $ctc,
                        'ctc_pm'          => $ctc,
                    ];
                }
            }
        }

        $office_places = [];
        if ($this->db->table_exists('tbl_office_locations')) {
            $offices = $this->db->where('status', 1)
                ->order_by('is_default DESC, id ASC')
                ->get('tbl_office_locations')
                ->result();
            foreach ($offices as $off) {
                $loc_name = trim((string)($off->location_name ?? ''));
                $loc_addr = trim((string)($off->address ?? ''));
                if ($loc_name !== '' && $loc_addr !== '' && strcasecmp($loc_name, $loc_addr) !== 0) {
                    $label = $loc_name . ' - ' . $loc_addr;
                } elseif ($loc_name !== '') {
                    $label = $loc_name;
                } else {
                    $label = $loc_addr;
                }
                if ($label !== '' && !in_array($label, $office_places, true)) {
                    $office_places[] = $label;
                }
            }
        }
        if (empty($office_places)) {
            $office_places = ['HC Interior Head Office, Noida - Head Office Campus, Noida'];
        }

        // Build merged data response: core user details prefill form
        $data = [
            'has_form'               => !empty($form),
            'id'                     => !empty($form) ? (int)$form->id : null,
            'user_id'                => $user_id,
            'applicant_name'         => $acc->fullname ?? ($user_row->username ?? ''),
            'fullname'               => $acc->fullname ?? ($user_row->username ?? ''),
            'employment_id'          => $acc->employment_id ?? '',
            'joining_date'           => $acc->joining_date ?? '',
            'father_name'            => $acc->father_name ?? '',
            'father_mob_no'          => $form->father_mob_no ?? '',
            'candidate_mobile'       => $acc->mobile ?? ($acc->phone ?? ''),
            'mobile'                 => $acc->mobile ?? ($acc->phone ?? ''),
            'email'                  => $user_row->email ?? '',
            'date_of_birth'          => $acc->date_of_birth ?? '',
            'gender'                 => $acc->gender ?? 'male',
            'marital_status'         => $acc->maratial_status ?? 'Single',
            'maratial_status'        => $acc->maratial_status ?? 'Single',
            'fresher_experience'     => $form->fresher_experience ?? 'Fresher',
            'total_experience_years' => $form->total_experience_years ?? '',
            'last_salary'            => $form->last_salary ?? '',
            'present_salary'         => $form->present_salary ?? '',
            'aadhaar_no'             => $form->aadhaar_no ?? '',
            'pan_no'                 => $form->pan_no ?? '',
            'blood_group'            => $form->blood_group ?? '',
            'present_address'        => !empty($form->present_address) ? $form->present_address : ($acc->present_address ?? ''),
            'present_area'           => $form->present_area ?? '',
            'present_city'           => $form->present_city ?? '',
            'present_pincode'        => $form->present_pincode ?? '',
            'present_state'          => $form->present_state ?? '',
            'present_contact_no'     => $form->present_contact_no ?? '',
            'permanent_address'      => $form->permanent_address ?? '',
            'permanent_area'         => $form->permanent_area ?? '',
            'permanent_city'         => $form->permanent_city ?? '',
            'permanent_pincode'      => $form->permanent_pincode ?? '',
            'permanent_state'        => $form->permanent_state ?? '',
            'permanent_contact_no'   => $form->permanent_contact_no ?? '',
            'relative_friend_in_company' => $form->relative_friend_in_company ?? '',
            'previously_applied'     => $form->previously_applied ?? '',
            'photograph'             => !empty($form->photograph) ? base_url($form->photograph) : (!empty($acc->avatar) ? base_url($acc->avatar) : ''),
            'aadhaar_card_doc'       => !empty($form->aadhaar_card_doc) ? base_url($form->aadhaar_card_doc) : '',
            'pan_card_doc'           => !empty($form->pan_card_doc) ? base_url($form->pan_card_doc) : '',
            'driving_license_doc'    => !empty($form->driving_license_doc) ? base_url($form->driving_license_doc) : '',
            'signature_doc'          => !empty($form->signature_doc) ? base_url($form->signature_doc) : '',
            'bank_name'                => $bank_details['bank_name'],
            'bank_branch_name'         => $bank_details['bank_branch_name'],
            'bank_account_holder_name' => $bank_details['bank_account_holder_name'],
            'bank_account_number'      => $bank_details['bank_account_number'],
            'bank_ifsc_code'           => $bank_details['bank_ifsc_code'],
            'bank_account_type'        => $bank_details['bank_account_type'],
            'bank_passbook_doc'        => !empty($bank_details['bank_passbook_doc']) ? base_url($bank_details['bank_passbook_doc']) : '',
            'educational_qualifications' => $edu_list,
            'professional_references'    => $ref_list,
            'family_details'             => $fam_list,
            'work_experience'            => $exp_list,
            'declaration_date'       => $form->declaration_date ?? date('Y-m-d'),
            'declaration_place'      => !empty($form->declaration_place) ? $form->declaration_place : ($office_places[0] ?? 'Noida'),
            'office_places'          => $office_places,
            'status'                 => $form->status ?? 'draft', // 'draft', 'submitted', 'approved', 'rejected'
            'rejection_reason'       => $form->rejection_reason ?? '',
            'approved_at'            => $form->approved_at ?? null,
            'is_locked'              => (!empty($form) && $form->status === 'approved')
        ];

        echo json_encode([
            'status' => true,
            'data'   => $data
        ]);
        exit();
    }

    /**
     * API: /mobileapi/Client/save_employment_application
     * Save / submit employment application form from mobile app
     */
    public function save_employment_application()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');
        $user = validate_api_token();
        $user_id = (!empty($user) && !empty($user->user_id)) ? (int)$user->user_id : (int)$this->input->get_post('user_id', true);

        if (empty($user_id)) {
            $user_id = (int)$this->session->userdata('user_id');
        }

        if (empty($user_id)) {
            echo json_encode(['status' => false, 'message' => 'User authentication required']);
            exit();
        }

        ensure_application_form_table();

        $raw_body = file_get_contents('php://input');
        $json_input = json_decode($raw_body, true);
        if (!is_array($json_input)) {
            $json_input = [];
        }

        $form_action = $this->input->get_post('action', true) ?: ($json_input['action'] ?? 'submit');
        $status = ($form_action === 'draft') ? 'draft' : 'submitted';

        // Check if existing form was approved and user wants to edit it
        $existing = $this->db->where('user_id', $user_id)->get('tbl_employee_application_form')->row();

        // Handle File / Base64 uploads
        $upload_dir = 'uploads/employee_kyc/';
        if (!is_dir(FCPATH . $upload_dir)) {
            @mkdir(FCPATH . $upload_dir, 0777, true);
        }

        $photograph_path = !empty($existing->photograph) ? $existing->photograph : '';
        $aadhaar_doc_path = !empty($existing->aadhaar_card_doc) ? $existing->aadhaar_card_doc : '';
        $pan_doc_path = !empty($existing->pan_card_doc) ? $existing->pan_card_doc : '';
        $driving_license_doc_path = !empty($existing->driving_license_doc) ? $existing->driving_license_doc : '';
        $signature_path = !empty($existing->signature_doc) ? $existing->signature_doc : '';
        $bank_passbook_doc_path = !empty($existing->bank_passbook_doc) ? $existing->bank_passbook_doc : '';

        // Helper for file / base64 save
        $save_doc = function($field_name, $json_key) use ($upload_dir, $user_id, $json_input) {
            $post_b64 = $this->input->post($field_name, false);
            $b64_source = !empty($json_input[$json_key]) ? $json_input[$json_key] : (is_string($post_b64) ? $post_b64 : '');
            if (!empty($_FILES[$field_name]['name'])) {
                $ext = pathinfo($_FILES[$field_name]['name'], PATHINFO_EXTENSION);
                $file_name = 'kyc_' . $field_name . '_' . $user_id . '_' . time() . '.' . $ext;
                $target = FCPATH . $upload_dir . $file_name;
                if (move_uploaded_file($_FILES[$field_name]['tmp_name'], $target)) {
                    return $upload_dir . $file_name;
                }
            } elseif (!empty($b64_source) && strpos($b64_source, 'data:') === 0) {
                $b64 = $b64_source;
                $parts = explode(',', $b64, 2);
                if (count($parts) === 2) {
                    $decoded = base64_decode($parts[1]);
                    $ext = 'jpg';
                    if (strpos($parts[0], 'image/png') !== false) $ext = 'png';
                    elseif (strpos($parts[0], 'application/pdf') !== false) $ext = 'pdf';
                    $file_name = 'kyc_' . $field_name . '_' . $user_id . '_' . time() . '.' . $ext;
                    if (file_put_contents(FCPATH . $upload_dir . $file_name, $decoded)) {
                        return $upload_dir . $file_name;
                    }
                }
            }
            return null;
        };

        $new_photo = $save_doc('photograph', 'photograph');
        if ($new_photo) $photograph_path = $new_photo;

        $new_aadhaar = $save_doc('aadhaar_card_doc', 'aadhaar_card_doc');
        if ($new_aadhaar) $aadhaar_doc_path = $new_aadhaar;

        $new_pan = $save_doc('pan_card_doc', 'pan_card_doc');
        if ($new_pan) $pan_doc_path = $new_pan;

        $new_dl = $save_doc('driving_license_doc', 'driving_license_doc');
        if ($new_dl) $driving_license_doc_path = $new_dl;

        $new_sig = $save_doc('signature_doc', 'signature_doc');
        if ($new_sig) $signature_path = $new_sig;

        $new_bank_doc = $save_doc('bank_passbook_doc', 'bank_passbook_doc');
        if ($new_bank_doc) $bank_passbook_doc_path = $new_bank_doc;

        // Structured JSON data
        $get_val = function($key, $default = '') use ($json_input) {
            $val = $this->input->get_post($key, true);
            if ($val !== null) return $val;
            if (array_key_exists($key, $json_input) && $json_input[$key] !== null) return $json_input[$key];
            return $default;
        };

        $decode_arr = function($val) {
            if (is_array($val)) return $val;
            if (is_string($val)) {
                $decoded = json_decode($val, true);
                if (is_array($decoded)) return $decoded;
            }
            return [];
        };

        $edu_raw = $decode_arr($this->input->post('educational_qualifications', false) ?? ($json_input['educational_qualifications'] ?? []));
        $edu_arr = normalize_employment_education_rows($edu_raw);

        if ($status === 'submitted') {
            $row10 = $edu_arr[0] ?? [];
            $row12 = $edu_arr[1] ?? [];
            $valid10 = trim((string)($row10['institution'] ?? '')) !== ''
                && trim((string)($row10['from_year'] ?? '')) !== ''
                && trim((string)($row10['to_year'] ?? '')) !== ''
                && (trim((string)($row10['percentage'] ?? '')) !== '' || trim((string)($row10['div_grade'] ?? '')) !== '');
            $valid12 = trim((string)($row12['institution'] ?? '')) !== ''
                && trim((string)($row12['from_year'] ?? '')) !== ''
                && trim((string)($row12['to_year'] ?? '')) !== ''
                && (trim((string)($row12['percentage'] ?? '')) !== '' || trim((string)($row12['div_grade'] ?? '')) !== '');
            if (!$valid10 || !$valid12) {
                echo json_encode([
                    'status'  => false,
                    'message' => '10th and 12th Educational Qualifications (School/Board Name, From Year, To Year, and % Age or Grade) are mandatory.',
                ]);
                exit();
            }
        }

        $ref_raw = $decode_arr($this->input->post('professional_references', false) ?? ($json_input['professional_references'] ?? []));
        $ref_arr = [];
        foreach ($ref_raw as $rf) {
            if (!is_array($rf)) continue;
            $rname = trim((string)($rf['name'] ?? ''));
            if ($rname !== '') {
                $ref_arr[] = [
                    'name'                    => $rname,
                    'designation_or_relation' => (string)($rf['designation_or_relation'] ?? ($rf['designation_relation'] ?? '')),
                    'contact_no'              => (string)($rf['contact_no'] ?? ''),
                ];
                break; // Keep Reference Person 1 only
            }
        }

        $fam_raw = $decode_arr($this->input->post('family_details', false) ?? ($json_input['family_details'] ?? []));
        $fam_arr = [];
        foreach ($fam_raw as $fm) {
            if (!is_array($fm)) continue;
            $fname = trim((string)($fm['name'] ?? ''));
            if ($fname !== '') {
                $fam_arr[] = [
                    'serial_no'  => count($fam_arr) + 1,
                    'name'       => $fname,
                    'relation'   => (string)($fm['relation'] ?? ''),
                    'occupation' => (string)($fm['occupation'] ?? ''),
                    'dob'        => '',
                ];
            }
        }

        $exp_raw = $decode_arr($this->input->post('work_experience', false) ?? ($json_input['work_experience'] ?? []));
        $exp_arr = [];
        foreach ($exp_raw as $ex) {
            if (!is_array($ex)) continue;
            $cname = trim((string)($ex['company_name'] ?? ''));
            if ($cname !== '') {
                $exp_arr[] = [
                    'company_name'    => $cname,
                    'from_date'       => (string)($ex['from_date'] ?? ($ex['from_period'] ?? '')),
                    'to_date'         => (string)($ex['to_date'] ?? ($ex['to_period'] ?? '')),
                    'position_nature' => (string)($ex['position_nature'] ?? ($ex['position_work'] ?? '')),
                    'ctc'             => (string)($ex['ctc'] ?? ($ex['ctc_pm'] ?? '')),
                ];
            }
        }

        $fresher_exp_val = trim((string)$get_val('fresher_experience', 'Fresher')) ?: 'Fresher';
        $is_fresher_submit = ($fresher_exp_val === 'Fresher');

        $present_address  = trim((string)$get_val('present_address'));
        $present_area     = trim((string)$get_val('present_area', $existing->present_area ?? ''));
        $present_city     = trim((string)$get_val('present_city', $existing->present_city ?? ''));
        $present_pincode  = trim((string)$get_val('present_pincode', $existing->present_pincode ?? ''));
        $present_state    = trim((string)$get_val('present_state', $existing->present_state ?? ''));

        $save_data = [
            'user_id'                   => $user_id,
            'father_mob_no'             => $get_val('father_mob_no'),
            'fresher_experience'        => $fresher_exp_val,
            'total_experience_years'    => $is_fresher_submit ? '' : $get_val('total_experience_years'),
            'last_salary'               => $is_fresher_submit ? '' : $get_val('last_salary'),
            'present_salary'            => $get_val('present_salary'),
            'aadhaar_no'                => $get_val('aadhaar_no'),
            'pan_no'                    => $get_val('pan_no'),
            'date_of_marriage'          => $existing->date_of_marriage ?? null,
            'spouse_name'               => $existing->spouse_name ?? '',
            'blood_group'               => $get_val('blood_group'),
            'height_weight'             => $existing->height_weight ?? '',
            'present_address'           => $present_address,
            'present_area'              => $present_area,
            'present_city'              => $present_city,
            'present_pincode'           => $present_pincode,
            'present_state'             => $present_state,
            'present_contact_no'        => $get_val('present_contact_no'),
            'permanent_address'         => $get_val('permanent_address'),
            'permanent_area'            => $get_val('permanent_area', $existing->permanent_area ?? ''),
            'permanent_city'            => $get_val('permanent_city', $existing->permanent_city ?? ''),
            'permanent_pincode'         => $get_val('permanent_pincode', $existing->permanent_pincode ?? ''),
            'permanent_state'           => $get_val('permanent_state', $existing->permanent_state ?? ''),
            'permanent_contact_no'      => $get_val('permanent_contact_no'),
            'relative_friend_in_company'=> $get_val('relative_friend_in_company'),
            'previously_applied'        => $get_val('previously_applied'),
            'photograph'                => $photograph_path,
            'aadhaar_card_doc'          => $aadhaar_doc_path,
            'pan_card_doc'              => $pan_doc_path,
            'driving_license_doc'       => $driving_license_doc_path,
            'signature_doc'             => $signature_path,
            'bank_name'                 => trim((string)$get_val('bank_name', $existing->bank_name ?? '')),
            'bank_branch_name'          => trim((string)$get_val('bank_branch_name', $existing->bank_branch_name ?? '')),
            'bank_account_holder_name'  => trim((string)$get_val('bank_account_holder_name', $existing->bank_account_holder_name ?? '')),
            'bank_account_number'       => trim((string)$get_val('bank_account_number', $existing->bank_account_number ?? '')),
            'bank_ifsc_code'            => strtoupper(trim((string)$get_val('bank_ifsc_code', $existing->bank_ifsc_code ?? ''))),
            'bank_account_type'         => trim((string)$get_val('bank_account_type', $existing->bank_account_type ?? 'Savings')) ?: 'Savings',
            'bank_passbook_doc'         => $bank_passbook_doc_path,
            'educational_qualifications'=> json_encode($edu_arr),
            'professional_references'   => json_encode($ref_arr),
            'family_details'            => json_encode($fam_arr),
            'work_experience'           => json_encode($exp_arr),
            'declaration_date'          => !empty($get_val('declaration_date')) ? $get_val('declaration_date') : date('Y-m-d'),
            'declaration_place'         => $get_val('declaration_place', 'Noida'),
            'status'                    => $status,
            'updated_at'                => date('Y-m-d H:i:s')
        ];

        if (empty($existing)) {
            $save_data['created_at'] = date('Y-m-d H:i:s');
            $this->db->insert('tbl_employee_application_form', $save_data);
        } else {
            $this->db->where('user_id', $user_id)->update('tbl_employee_application_form', $save_data);
        }

        // Sync core personal profile to tbl_account_details
        $acc_updates = [];
        $father = $get_val('father_name');
        if (!empty($father)) $acc_updates['father_name'] = $father;
        $dob = $get_val('date_of_birth');
        if (!empty($dob)) $acc_updates['date_of_birth'] = $dob;
        $gender = $get_val('gender');
        if (!empty($gender)) $acc_updates['gender'] = $gender;
        $marital = $get_val('maratial_status') ?: $get_val('marital_status');
        if (!empty($marital)) $acc_updates['maratial_status'] = $marital;
        $pres_parts = array_filter([$present_address, $present_area, $present_city, $present_state], function ($v) {
            return $v !== '';
        });
        $full_present_addr = implode(', ', $pres_parts);
        if ($present_pincode !== '') {
            $full_present_addr .= ($full_present_addr !== '' ? ' - ' : '') . $present_pincode;
        }
        if (!empty($full_present_addr)) $acc_updates['present_address'] = $full_present_addr;
        $mobile = $get_val('mobile') ?: $get_val('candidate_mobile');
        if (!empty($mobile)) $acc_updates['mobile'] = $mobile;
        if (!empty($photograph_path)) $acc_updates['avatar'] = $photograph_path;

        if (!empty($acc_updates)) {
            $this->db->where('user_id', $user_id)->update('tbl_account_details', $acc_updates);
        }

        sync_employment_bank_to_tbl_employee_bank(
            $user_id,
            $save_data['bank_name'],
            $save_data['bank_branch_name'],
            $save_data['bank_account_holder_name'],
            $save_data['bank_account_number'],
            $save_data['bank_ifsc_code'],
            $save_data['bank_account_type']
        );

        $msg = ($status === 'submitted')
            ? 'Application form submitted successfully! Pending HR verification & approval.'
            : 'Application form saved as draft successfully.';

        echo json_encode([
            'status'      => true,
            'message'     => $msg,
            'form_status' => $status
        ]);
        exit();
    }

    /**
     * API: /mobileapi/Client/get_my_salary_slips
     * Fetch list of generated salary slips and breakdown for logged-in employee
     */
    public function get_my_salary_slips()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');
        $user = validate_api_token();
        $user_id = (!empty($user) && !empty($user->user_id)) ? (int)$user->user_id : (int)$this->input->get_post('user_id', true);

        if (empty($user_id)) {
            $user_id = (int)$this->session->userdata('user_id');
        }

        if (empty($user_id)) {
            echo json_encode(['status' => false, 'message' => 'User authentication required', 'data' => []]);
            exit();
        }

        $payments = $this->db->select('tbl_salary_payment.*, tbl_salary_payslip.payslip_number, tbl_salary_payslip.payslip_id')
            ->from('tbl_salary_payment')
            ->join('tbl_salary_payslip', 'tbl_salary_payslip.salary_payment_id = tbl_salary_payment.salary_payment_id', 'left')
            ->where('tbl_salary_payment.user_id', $user_id)
            ->order_by('tbl_salary_payment.payment_month', 'DESC')
            ->order_by('tbl_salary_payment.salary_payment_id', 'DESC')
            ->get()->result();

        $token = $this->input->get_post('token', true) ?: ($this->input->get_post('api_token', true) ?: '');
        $data = [];

        if (!empty($payments)) {
            foreach ($payments as $p) {
                $pid = (int)$p->salary_payment_id;

                $details = $this->db->where('salary_payment_id', $pid)->get('tbl_salary_payment_details')->result();
                $allowances = $this->db->where('salary_payment_id', $pid)->get('tbl_salary_payment_allowance')->result();
                $deductions = $this->db->where('salary_payment_id', $pid)->get('tbl_salary_payment_deduction')->result();

                $basic_salary = 0.0;
                $salary_grade = '';
                $overtime_hour = '0:0';
                $overtime_amount = 0.0;
                $details_list = [];

                if (!empty($details)) {
                    foreach ($details as $d) {
                        $label = $d->salary_payment_details_label;
                        $val = $d->salary_payment_details_value;
                        $details_list[] = ['label' => $label, 'value' => $val];

                        if (stripos($label, 'basic') !== false) {
                            $basic_salary = floatval(str_replace(',', '', $val));
                        } elseif (stripos($label, 'grade') !== false) {
                            $salary_grade = $val;
                        } elseif (stripos($label, 'overtime_hour') !== false || stripos($label, 'overtime hour') !== false) {
                            $overtime_hour = $val;
                        } elseif (stripos($label, 'overtime_amount') !== false || stripos($label, 'overtime amount') !== false) {
                            $overtime_amount = floatval(str_replace(',', '', $val));
                        }
                    }
                }

                $allowance_list = [];
                $total_allowance = 0.0;
                if (!empty($allowances)) {
                    foreach ($allowances as $al) {
                        $al_val = floatval(str_replace(',', '', $al->salary_payment_allowance_value));
                        $total_allowance += $al_val;
                        $allowance_list[] = [
                            'label'     => $al->salary_payment_allowance_label,
                            'value'     => $al_val,
                            'formatted' => number_format($al_val, 2)
                        ];
                    }
                }

                $deduction_list = [];
                $total_deduction = 0.0;
                if (!empty($deductions)) {
                    foreach ($deductions as $de) {
                        $de_val = floatval(str_replace(',', '', $de->salary_payment_deduction_value));
                        $total_deduction += $de_val;
                        $deduction_list[] = [
                            'label'     => $de->salary_payment_deduction_label,
                            'value'     => $de_val,
                            'formatted' => number_format($de_val, 2)
                        ];
                    }
                }

                $fine_deduction = floatval($p->fine_deduction ?? 0);
                if ($fine_deduction > 0) {
                    $total_deduction += $fine_deduction;
                    $deduction_list[] = [
                        'label'     => 'Fine Deduction',
                        'value'     => $fine_deduction,
                        'formatted' => number_format($fine_deduction, 2)
                    ];
                }

                $gross_salary = $basic_salary + $total_allowance + $overtime_amount;
                $net_payable = max(0, $gross_salary - $total_deduction);

                $m_timestamp = strtotime($p->payment_month . '-01');
                $month_name = date('F Y', $m_timestamp);

                $token_param = !empty($token) ? ('&token=' . urlencode($token)) : '';

                $data[] = [
                    'salary_payment_id' => $pid,
                    'user_id'           => (int)$p->user_id,
                    'payment_month'     => $p->payment_month,
                    'month_name'        => $month_name,
                    'payslip_number'    => !empty($p->payslip_number) ? $p->payslip_number : (date('Ym') . $pid),
                    'payment_status'    => !empty($p->payment_status) ? $p->payment_status : 'paid',
                    'payment_type'      => !empty($p->payment_type) ? $p->payment_type : 'Bank',
                    'comments'          => $p->comments ?: '',
                    'paid_date'         => !empty($p->paid_date) ? date('d M Y', strtotime($p->paid_date)) : '',
                    'paid_date_raw'     => $p->paid_date,
                    'basic_salary'      => $basic_salary,
                    'salary_grade'      => $salary_grade,
                    'overtime_hour'     => $overtime_hour,
                    'overtime_amount'   => $overtime_amount,
                    'gross_salary'      => round($gross_salary, 2),
                    'total_allowance'   => round($total_allowance, 2),
                    'total_deduction'   => round($total_deduction, 2),
                    'net_payable'       => round($net_payable, 2),
                    'formatted_net'     => number_format(round($net_payable, 2), 2),
                    'allowances'        => $allowance_list,
                    'deductions'        => $deduction_list,
                    'details'           => $details_list,
                    'pdf_url'           => base_url('mobileapi/Client/download_salary_slip_pdf?salary_payment_id=' . $pid . $token_param),
                    'high_creation_pdf_url' => base_url('mobileapi/Client/download_salary_slip_pdf?month=' . $p->payment_month . '&user_id=' . $user_id . $token_param),
                    'view_url'          => base_url('mobileapi/Client/view_salary_slip_html?month=' . $p->payment_month . '&user_id=' . $user_id . $token_param),
                ];
            }
        }

        echo json_encode([
            'status' => true,
            'count'  => count($data),
            'data'   => $data
        ]);
        exit();
    }

    /**
     * API: /mobileapi/Client/download_salary_slip_pdf
     * Stream / download High Creation formatted Salary Slip PDF for mobile app
     */
    public function download_salary_slip_pdf()
    {
        $this->load->helper('api_helper');
        $user = validate_api_token();
        $user_id = (!empty($user) && !empty($user->user_id)) ? (int)$user->user_id : (int)$this->input->get_post('user_id', true);
        if (empty($user_id)) {
            $user_id = (int)$this->session->userdata('user_id');
        }

        if (empty($user_id)) {
            show_error('Unauthorized: User authentication required', 401);
            return;
        }

        $payment_month = $this->input->get_post('month', true);
        $payment_id = (int)$this->input->get_post('salary_payment_id', true);

        if (empty($payment_month) && !empty($payment_id)) {
            $pay = $this->db->where('salary_payment_id', $payment_id)->get('tbl_salary_payment')->row();
            if (!empty($pay)) {
                $payment_month = $pay->payment_month;
            }
        }

        if (empty($payment_month)) {
            $payment_month = date('Y-m');
        }

        $this->load->model('payroll_model');
        $slip_data = $this->payroll_model->get_high_creation_salary_data($user_id, $payment_month);
        $viewfile = $this->load->view('admin/payroll/high_creation_salary_slip_pdf', $slip_data, TRUE);

        $this->load->helper('dompdf');
        $clean_name = preg_replace('/[^a-zA-Z0-9_-]/', '_', $slip_data['emp_name']);
        $filename = "Salary_Slip_{$clean_name}_{$slip_data['emp_code']}_{$slip_data['month_name']}_{$slip_data['year']}";
        pdf_create($viewfile, $filename, TRUE, 'landscape');
    }

    /**
     * API: /mobileapi/Client/view_salary_slip_html
     * View High Creation Salary Slip in HTML for in-app preview
     */
    public function view_salary_slip_html()
    {
        $this->load->helper('api_helper');
        $user = validate_api_token();
        $user_id = (!empty($user) && !empty($user->user_id)) ? (int)$user->user_id : (int)$this->input->get_post('user_id', true);
        if (empty($user_id)) {
            $user_id = (int)$this->session->userdata('user_id');
        }

        if (empty($user_id)) {
            show_error('Unauthorized: User authentication required', 401);
            return;
        }

        $payment_month = $this->input->get_post('month', true);
        $payment_id = (int)$this->input->get_post('salary_payment_id', true);

        if (empty($payment_month) && !empty($payment_id)) {
            $pay = $this->db->where('salary_payment_id', $payment_id)->get('tbl_salary_payment')->row();
            if (!empty($pay)) {
                $payment_month = $pay->payment_month;
            }
        }

        if (empty($payment_month)) {
            $payment_month = date('Y-m');
        }

        $this->load->model('payroll_model');
        $slip_data = $this->payroll_model->get_high_creation_salary_data($user_id, $payment_month);
        $this->load->view('admin/payroll/high_creation_salary_slip_pdf', $slip_data);
    }

    /*
    ============================================================
    JOB ORDER APIS (Mobile App)
    ============================================================
    */

    /**
     * Get Latest BOQ and its proposal items for Job Order creation
     */
    public function get_latest_boq_items_for_job_order()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');

        $user = validate_api_token();
        if (empty($user) || empty($user->user_id)) {
            echo json_encode([
                'status'  => false,
                'message' => 'Invalid or expired token'
            ]);
            return;
        }

        $json = json_decode(file_get_contents('php://input'), true);
        if (!is_array($json)) {
            $json = [];
        }

        $raw_client_id = $json['client_id'] ?? $this->input->get_post('client_id', true);

        if (empty($raw_client_id)) {
            echo json_encode([
                'status'  => false,
                'message' => 'client_id is required'
            ]);
            return;
        }

        $client = $this->db->group_start()
                ->where('client_id', $raw_client_id)
                ->or_where('client_sr_id', $raw_client_id)
                ->or_where('client_sr_id', 'HC' . $raw_client_id)
            ->group_end()
            ->get('tbl_client')
            ->row();

        if (empty($client)) {
            echo json_encode([
                'status'  => false,
                'message' => 'Client not found'
            ]);
            return;
        }

        $client_id = (int)$client->client_id;

        $this->load->model('job_order_model');
        $latest_proposal = $this->job_order_model->get_latest_proposal_for_client($client_id, $client->leads_id);

        if (empty($latest_proposal)) {
            echo json_encode([
                'status'  => false,
                'message' => 'No quotation/BOQ found for this client.'
            ]);
            return;
        }

        $proposal_data = $this->job_order_model->get_proposal_with_items($latest_proposal->id);
        $raw_items = $proposal_data['items'] ?? [];
        $ordered_map = $proposal_data['ordered_map'] ?? [];

        $formatted_items = [];
        foreach ($raw_items as $item) {
            $pi_id = (int)$item['id'];
            $boq_qty = floatval($item['qty'] ?? 0);

            $ordered_qty = 0.0;
            if (!empty($ordered_map[$pi_id])) {
                foreach ($ordered_map[$pi_id] as $ord_item) {
                    $ordered_qty += floatval($ord_item->qty ?? 0);
                }
            }

            $remaining_qty = max(0.0, $boq_qty - $ordered_qty);
            $is_fully_ordered = ($ordered_qty >= $boq_qty && $boq_qty > 0);

            $rate = 0.0;
            if (isset($item['jo_price']) && floatval($item['jo_price']) > 0) {
                $rate = floatval($item['jo_price']);
            } else if (isset($item['price']) && floatval($item['price']) > 0) {
                $rate = floatval($item['price']);
            }

            $formatted_items[] = [
                'proposal_item_id' => $pi_id,
                'item_id'          => !empty($item['item_id']) ? (int)$item['item_id'] : null,
                'item_name'        => $item['item_name'] ?? 'Unnamed Item',
                'location_name'    => $item['location_name'] ?? '',
                'floor_id'         => !empty($item['floor_id']) ? (int)$item['floor_id'] : null,
                'description'      => !empty($item['jo_description']) ? $item['jo_description'] : ($item['description'] ?? ''),
                'jo_description'   => !empty($item['jo_description']) ? $item['jo_description'] : ($item['description'] ?? ''),
                'unit_type'        => !empty($item['unit_type']) ? $item['unit_type'] : 'Nos',
                'boq_qty'          => $boq_qty,
                'ordered_qty'      => $ordered_qty,
                'remaining_qty'    => $remaining_qty,
                'is_fully_ordered' => $is_fully_ordered,
                'rate'             => $rate,
                'total_amount'     => round($boq_qty * $rate, 2),
                'image_url'        => $item['image_url'] ?? '',
                'product_type'     => $item['product_type'] ?? ''
            ];
        }

        $next_job_order_no = $this->job_order_model->generate_base_job_order_no($client_id);

        echo json_encode([
            'status'            => true,
            'message'           => 'Latest BOQ items loaded successfully',
            'client'            => [
                'client_id'    => (int)$client->client_id,
                'client_sr_id' => $client->client_sr_id ?? ('HC' . $client->client_id),
                'client_name'  => $client->name ?? '',
                'mobile'       => $client->mobile ?? ''
            ],
            'proposal'          => [
                'id'            => (int)$latest_proposal->id,
                'ref_no'        => $latest_proposal->ref_no,
                'proposal_date' => $latest_proposal->proposal_date,
                'grand_total'   => floatval($latest_proposal->grand_total ?? 0)
            ],
            'next_job_order_no' => $next_job_order_no,
            'total_items_count' => count($formatted_items),
            'items'             => $formatted_items
        ]);
    }

    /**
     * Create Job Order from Mobile App
     * Strict rules:
     * - Only items can be selected (from latest BOQ)
     * - No vendor assigned (vendor_id = 0)
     * - Quantities taken from BOQ (user cannot change qty)
     */
    public function create_job_order()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');

        $user = validate_api_token();
        if (empty($user) || empty($user->user_id)) {
            echo json_encode([
                'status'  => false,
                'message' => 'Invalid or expired token'
            ]);
            return;
        }
        $user_id = (int)$user->user_id;

        $json = json_decode(file_get_contents('php://input'), true);
        if (!is_array($json)) {
            $json = [];
        }

        $raw_client_id  = $json['client_id'] ?? $this->input->get_post('client_id', true);
        $proposal_id    = (int)($json['proposal_id'] ?? $this->input->get_post('proposal_id', true));
        $selected_items = $json['selected_items'] ?? ($json['selected_item_ids'] ?? []);
        $order_title    = trim($json['order_title'] ?? $this->input->get_post('order_title', true) ?? '');
        $notes          = trim($json['notes'] ?? $this->input->get_post('notes', true) ?? '');

        if (empty($raw_client_id) || empty($proposal_id)) {
            echo json_encode([
                'status'  => false,
                'message' => 'client_id and proposal_id are required'
            ]);
            return;
        }

        $client = $this->db->group_start()
                ->where('client_id', $raw_client_id)
                ->or_where('client_sr_id', $raw_client_id)
                ->or_where('client_sr_id', 'HC' . $raw_client_id)
            ->group_end()
            ->get('tbl_client')
            ->row();

        if (empty($client)) {
            echo json_encode([
                'status'  => false,
                'message' => 'Client not found'
            ]);
            return;
        }

        $client_id = (int)$client->client_id;

        $this->load->model('job_order_model');

        // Enforce rule: Must be on the LATEST proposal
        $is_latest = $this->job_order_model->is_latest_proposal($proposal_id);
        if ($is_latest !== true && !empty($is_latest)) {
            echo json_encode([
                'status'  => false,
                'message' => 'Job Order can only be created on the latest quotation (' . ($is_latest->ref_no ?? '') . ').'
            ]);
            return;
        }

        if (empty($selected_items) || !is_array($selected_items)) {
            echo json_encode([
                'status'  => false,
                'message' => 'Please select at least one item from the BOQ'
            ]);
            return;
        }

        // Normalize selected item IDs
        $target_pi_ids = [];
        foreach ($selected_items as $s) {
            if (is_numeric($s)) {
                $target_pi_ids[] = (int)$s;
            } else if (is_array($s) && !empty($s['proposal_item_id'])) {
                $target_pi_ids[] = (int)$s['proposal_item_id'];
            }
        }
        $target_pi_ids = array_unique(array_filter($target_pi_ids));

        if (empty($target_pi_ids)) {
            echo json_encode([
                'status'  => false,
                'message' => 'No valid BOQ items selected'
            ]);
            return;
        }

        // Fetch selected proposal items directly from database
        $db_items = $this->db->where_in('id', $target_pi_ids)
            ->where('proposal_id', $proposal_id)
            ->get('proposal_items')
            ->result_array();

        if (empty($db_items)) {
            echo json_encode([
                'status'  => false,
                'message' => 'Selected items could not be found in the proposal'
            ]);
            return;
        }

        $valid_items = [];
        $total_amount = 0.0;

        foreach ($db_items as $pi) {
            $boq_qty = floatval($pi['qty'] ?? 0);
            if ($boq_qty <= 0) $boq_qty = 1.0;

            // Price / Jo Price
            $rate = floatval($pi['price'] ?? 0);
            $jo_desc = null;

            if (!empty($pi['item_id'])) {
                $si = $this->db->where('saved_items_id', $pi['item_id'])->get('tbl_saved_items')->row();
                if (!empty($si)) {
                    if (!empty($si->jo_price) && floatval($si->jo_price) > 0) $rate = floatval($si->jo_price);
                    if (!empty($si->jo_description)) $jo_desc = $si->jo_description;
                }
            }
            if (empty($jo_desc) && !empty($pi['item_name'])) {
                $si = $this->db->where('item_name', trim($pi['item_name']))->get('tbl_saved_items')->row();
                if (!empty($si)) {
                    if (!empty($si->jo_price) && floatval($si->jo_price) > 0 && empty($rate)) $rate = floatval($si->jo_price);
                    if (!empty($si->jo_description)) $jo_desc = $si->jo_description;
                }
            }
            if (empty($jo_desc)) {
                $jo_desc = $pi['description'] ?? null;
            }

            $computed_total = round($boq_qty * $rate, 2);
            $total_amount += $computed_total;

            $valid_items[] = [
                'proposal_item_id' => (int)$pi['id'],
                'location_name'    => $pi['location_name'] ?? null,
                'floor_id'         => !empty($pi['floor_id']) ? (int)$pi['floor_id'] : null,
                'item_id'          => !empty($pi['item_id']) ? (int)$pi['item_id'] : null,
                'item_name'        => $pi['item_name'] ?? 'Item',
                'jo_description'   => $jo_desc,
                'unit_type'        => !empty($pi['unit_type']) ? $pi['unit_type'] : 'Nos',
                'qty'              => $boq_qty, // STRICT: qty taken directly from BOQ!
                'rate'             => $rate,
                'total_amount'     => $computed_total
            ];
        }

        // Generate base job order no
        $job_order_no = $this->job_order_model->generate_base_job_order_no($client_id);

        $order_data = [
            'job_order_no'  => $job_order_no,
            'proposal_id'   => $proposal_id,
            'client_id'     => $client_id,
            'vendor_id'     => 0, // Unassigned: manager will assign vendor in web CRM
            'order_title'   => !empty($order_title) ? $order_title : ('Job Order - ' . ($client->name ?? '')),
            'order_date'    => date('Y-m-d'),
            'delivery_date' => null,
            'total_items'   => count($valid_items),
            'total_amount'  => $total_amount,
            'status'        => 'pending',
            'notes'         => !empty($notes) ? $notes : 'Created via Mobile App',
            'created_by'    => $user_id,
            'created_at'    => date('Y-m-d H:i:s')
        ];

        $this->db->insert('job_orders', $order_data);
        $job_order_id = $this->db->insert_id();

        foreach ($valid_items as $v_item) {
            $item_data = [
                'job_order_id'     => $job_order_id,
                'proposal_id'      => $proposal_id,
                'proposal_item_id' => $v_item['proposal_item_id'],
                'location_name'    => $v_item['location_name'],
                'floor_id'         => $v_item['floor_id'],
                'item_id'          => $v_item['item_id'],
                'item_name'        => $v_item['item_name'],
                'description'      => $v_item['jo_description'],
                'jo_description'   => $v_item['jo_description'],
                'unit_type'        => $v_item['unit_type'],
                'boq_qty'          => $v_item['qty'],
                'qty'              => $v_item['qty'],
                'rate'             => $v_item['rate'],
                'total_amount'     => $v_item['total_amount'],
                'created_at'       => date('Y-m-d H:i:s')
            ];
            $this->db->insert('job_order_items', $item_data);
        }

        // Activity log
        $activity = [
            'user'            => $user_id,
            'module'          => 'job_order',
            'module_field_id' => $job_order_id,
            'activity'        => 'save_job_order_app',
            'icon'            => 'fa-mobile',
            'value1'          => $job_order_no
        ];
        $this->job_order_model->_table_name = 'tbl_activities';
        $this->job_order_model->_primary_key = 'activities_id';
        $this->job_order_model->save($activity);

        echo json_encode([
            'status'       => true,
            'message'      => 'Job Order ' . $job_order_no . ' created successfully!',
            'job_order_id' => $job_order_id,
            'job_order_no' => $job_order_no,
            'total_items'  => count($valid_items),
            'total_amount' => $total_amount
        ]);
    }

    /**
     * Get Client Job Orders list
     */
    public function get_client_job_orders()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');

        $user = validate_api_token();
        if (empty($user) || empty($user->user_id)) {
            echo json_encode([
                'status'  => false,
                'message' => 'Invalid or expired token'
            ]);
            return;
        }

        $json = json_decode(file_get_contents('php://input'), true);
        if (!is_array($json)) {
            $json = [];
        }

        $raw_client_id = $json['client_id'] ?? $this->input->get_post('client_id', true);
        $vendor_id     = $json['vendor_id'] ?? $this->input->get_post('vendor_id', true);
        $status        = $json['status'] ?? $this->input->get_post('status', true);
        $search        = trim($json['search'] ?? $this->input->get_post('search', true) ?? '');

        $client_filter_id = null;
        $client_filter_sr_id = null;

        if (!empty($raw_client_id) && $raw_client_id !== 'all') {
            $client = $this->db->group_start()
                    ->where('client_id', $raw_client_id)
                    ->or_where('client_sr_id', $raw_client_id)
                    ->or_where('client_sr_id', 'HC' . $raw_client_id)
                ->group_end()
                ->get('tbl_client')
                ->row();

            if (!empty($client)) {
                $client_filter_id = (int)$client->client_id;
                $client_filter_sr_id = $client->client_sr_id;
            }
        }

        $this->db->select('
            jo.*,
            v.vendor_name,
            v.phone as vendor_phone,
            p.ref_no as proposal_ref_no,
            c.client_id as c_id,
            c.client_sr_id as c_sr_id,
            c.name as client_name,
            c.mobile as client_phone
        ')
        ->from('job_orders jo')
        ->join('tbl_client c', 'c.client_id = jo.client_id OR c.client_sr_id = jo.client_id', 'left')
        ->join('vendor v', 'v.Id = jo.vendor_id', 'left')
        ->join('proposals p', 'p.id = jo.proposal_id', 'left');

        if (!empty($client_filter_id)) {
            $this->db->group_start()
                ->where('jo.client_id', $client_filter_id)
                ->or_where('jo.client_id', $client_filter_sr_id)
                ->or_where('jo.client_id', (string)$client_filter_id)
            ->group_end();
        }

        if ($vendor_id === '0' || $vendor_id === 0) {
            $this->db->group_start()->where('jo.vendor_id', 0)->or_where('jo.vendor_id IS NULL')->group_end();
        } elseif (!empty($vendor_id) && $vendor_id !== 'all') {
            $this->db->where('jo.vendor_id', (int)$vendor_id);
        }

        if (!empty($status) && $status !== 'all') {
            $this->db->where('jo.status', strtolower($status));
        }

        if (!empty($search)) {
            $this->db->group_start()
                ->like('jo.job_order_no', $search)
                ->or_like('c.name', $search)
                ->or_like('c.client_sr_id', $search)
                ->or_like('v.vendor_name', $search)
                ->or_like('p.ref_no', $search)
            ->group_end();
        }

        $orders = $this->db->order_by('jo.job_order_id', 'desc')->get()->result();

        $jo_ids = array_map(function($o) { return $o->job_order_id; }, $orders);
        $items_by_jo = [];
        if (!empty($jo_ids)) {
            $all_items = $this->db->where_in('job_order_id', $jo_ids)->order_by('job_order_item_id', 'asc')->get('job_order_items')->result();
            foreach ($all_items as $it) {
                $items_by_jo[$it->job_order_id][] = $it;
            }
        }

        $inv_map = [];
        if (!empty($jo_ids)) {
            $inv_counts = $this->db->select('job_order_id, COUNT(*) as cnt')->where_in('job_order_id', $jo_ids)->group_by('job_order_id')->get('tbl_job_order_invoices')->result();
            foreach ($inv_counts as $ic) {
                $inv_map[$ic->job_order_id] = (int)$ic->cnt;
            }
        }

        $formatted = [];
        foreach ($orders as $ord) {
            $items = $items_by_jo[$ord->job_order_id] ?? [];
            $inv_cnt = $inv_map[$ord->job_order_id] ?? 0;

            $cid_final = !empty($ord->c_id) ? (int)$ord->c_id : (int)$ord->client_id;
            $csr_final = !empty($ord->c_sr_id) ? $ord->c_sr_id : ('HC' . $cid_final);

            $formatted[] = [
                'job_order_id'    => (int)$ord->job_order_id,
                'job_order_no'    => $ord->job_order_no,
                'proposal_id'     => (int)$ord->proposal_id,
                'proposal_ref_no' => $ord->proposal_ref_no ?? '-',
                'client_id'       => $cid_final,
                'client_sr_id'    => $csr_final,
                'client_name'     => !empty($ord->client_name) ? $ord->client_name : ('Client #' . $cid_final),
                'client_phone'    => $ord->client_phone ?? '',
                'vendor_id'       => (int)($ord->vendor_id ?? 0),
                'vendor_name'     => !empty($ord->vendor_name) ? $ord->vendor_name : 'Unassigned',
                'vendor_phone'    => $ord->vendor_phone ?? '',
                'order_title'     => $ord->order_title ?? '',
                'order_date'      => $ord->order_date,
                'delivery_date'   => $ord->delivery_date,
                'total_items'     => (int)($ord->total_items ?? count($items)),
                'total_amount'    => floatval($ord->total_amount ?? 0),
                'status'          => $ord->status ?? 'pending',
                'notes'           => $ord->notes ?? '',
                'invoices_count'  => $inv_cnt,
                'items'           => $items
            ];
        }

        // Fetch vendors list for filter dropdown
        $vendors = $this->db->select('Id as id, vendor_name as name, phone')->order_by('vendor_name', 'asc')->get('vendor')->result();

        // Fetch clients who have orders for client filter dropdown
        $clients_with_orders = $this->db->select('DISTINCT c.client_id as id, c.client_sr_id, c.name', false)
            ->from('job_orders jo')
            ->join('tbl_client c', 'c.client_id = jo.client_id OR c.client_sr_id = jo.client_id', 'inner')
            ->order_by('c.name', 'asc')
            ->get()
            ->result();

        // Calculate KPI summaries
        $kpi = [
            'total_orders'     => count($formatted),
            'total_amount'     => array_sum(array_column($formatted, 'total_amount')),
            'pending_orders'   => count(array_filter($formatted, function($o) { return $o['status'] === 'pending'; })),
            'completed_orders' => count(array_filter($formatted, function($o) { return $o['status'] === 'completed'; })),
            'cancelled_orders' => count(array_filter($formatted, function($o) { return $o['status'] === 'cancelled'; })),
            'distinct_vendors' => count(array_unique(array_filter(array_column($formatted, 'vendor_id'))))
        ];

        echo json_encode([
            'status'   => true,
            'total'    => count($formatted),
            'kpi'      => $kpi,
            'vendors'  => $vendors,
            'clients'  => $clients_with_orders,
            'data'     => $formatted
        ]);
    }

    // =========================================================================
    // BOM 3 DISPATCH MOBILE WORKFLOW (STEPS 2 - 5; STEP 1 UPLOAD IS WEB-ONLY)
    // =========================================================================

    /**
     * Ensure BOM 3 Dispatch tables & columns exist before mobile queries run.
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
            'created_by'   => (int)$user_id,
            'created_at'   => date('Y-m-d H:i:s'),
        ]);
        return (int)$this->db->insert_id();
    }

    /**
     * Resolve Operation Permission Matrix flags for Dispatch Items Mobile Workflow (Steps 1-6).
     */
    private function _get_dispatch_item_permissions_for_user($user_id)
    {
        $user_id = (int)$user_id;
        $this->load->helper('permission_helper');

        $user_row = $this->db->select('role_id')->where('user_id', $user_id)->get('tbl_users')->row();
        $is_admin = !empty($user_row) && ((int)$user_row->role_id === 1);

        $step1 = $is_admin || check_permission('dispatch_item_photos_add_edit', $user_id);
        $step2 = $is_admin || check_permission('dispatch_item_approve_request', $user_id);
        $step3 = $is_admin || check_permission('dispatch_item_field_check', $user_id);
        $step4 = $is_admin || check_permission('dispatch_item_status', $user_id);
        $step5 = $is_admin || check_permission('dispatch_item_query_add', $user_id);
        $step6 = $is_admin || check_permission('dispatch_item_query_resolve', $user_id);

        return [
            'is_admin'            => $is_admin,
            'step1_photos'        => $step1,
            'step2_approve'       => $step2,
            'step3_field_check'   => $step3,
            'step4_status'        => $step4,
            'step5_query'         => $step5,
            'step6_resolve_query' => $step6,
            'has_any_mobile_step' => ($is_admin || $step1 || $step2 || $step3 || $step4 || $step5 || $step6),
        ];
    }

    /**
     * Ensure media proof and Field Dispatcher Check workflow columns exist on tbl_client_dispatch.
     */
    private function _ensure_dispatch_item_workflow_columns()
    {
        if (!$this->db->table_exists('tbl_client_dispatch')) {
            return;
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
     * Resolve Operation Permission Matrix flags for BOM 3 Mobile Steps (Steps 2-5).
     */
    private function _get_bom3_permissions_for_user($user_id)
    {
        $user_id = (int)$user_id;
        $this->load->helper('permission_helper');

        $user_row = $this->db->select('role_id')->where('user_id', $user_id)->get('tbl_users')->row();
        $is_admin = !empty($user_row) && ((int)$user_row->role_id === 1);

        $step1 = $is_admin || check_permission('dispatch_bom3', $user_id);
        $step2 = $is_admin || check_permission('dispatch_bom3_accept_verify', $user_id);
        $step3 = $is_admin || check_permission('dispatch_bom3_field_dispatch', $user_id);
        $step4 = $is_admin || check_permission('bom3_report_pendency', $user_id);
        $step5 = $is_admin || check_permission('bom3_display_pendency_list', $user_id);
        $step6 = $is_admin || check_permission('bom3_dispatch_query_add', $user_id);
        $step7 = $is_admin || check_permission('bom3_dispatch_query_resolve', $user_id);

        return [
            'is_admin'                   => $is_admin,
            'step1_upload'               => $step1,
            'step2_factory_verify'       => $step2,
            'step3_field_dispatch'       => $step3,
            'step4_short_material'       => $step4,
            'step5_short_material_list'  => $step5,
            'step6_query'                => $step6,
            'step7_resolve_query'        => $step7,
            'can_resolve_short_material' => ($is_admin || $step1 || $step4),
            'has_any_mobile_step'        => ($is_admin || $step2 || $step3 || $step4 || $step5 || $step6 || $step7),
        ];
    }

    /**
     * Resolve accessible client IDs for a mobile module (null = all clients allowed).
     */
    private function _get_mobile_module_accessible_client_ids($user_id, $has_module_access = false)
    {
        $user_id = (int)$user_id;
        $this->load->helper('permission_helper');

        $user_row = $this->db->where('user_id', $user_id)->get('tbl_users')->row();
        if (empty($user_row)) {
            return [];
        }
        $role_id = (int)$user_row->role_id;
        if ($role_id === 1) {
            return null;
        }

        $acc = $this->db->select('designations_id, user_region, client_access')
            ->where('user_id', $user_id)
            ->get('tbl_account_details')
            ->row();

        $client_access = 1;
        if (isset($acc->client_access)) {
            $client_access = (int)$acc->client_access;
        } elseif (isset($user_row->client_access)) {
            $client_access = (int)$user_row->client_access;
        }
        if ($client_access === 0) {
            return [];
        }

        if (check_permission('all_client_list', $user_id)) {
            return null;
        }

        $designation_id = !empty($acc->designations_id) ? (int)$acc->designations_id : 0;

        if (check_permission('region_wise_client', $user_id)) {
            $regions = [];
            $region_str = !empty($acc->user_region) ? trim((string)$acc->user_region) : '';
            if ($region_str !== '') {
                foreach (explode(',', $region_str) as $rp) {
                    $rp = trim($rp);
                    if ($rp !== '') {
                        $regions[] = $rp;
                    }
                }
            }
            if (empty($regions)) {
                return [];
            }
            $rows = $this->db->select('c.client_id')
                ->from('tbl_client c')
                ->join('tbl_leads l', 'l.leads_id = c.leads_id', 'left')
                ->group_start()
                ->where_in('l.region', $regions)
                ->or_where_in('c.lead_region', $regions)
                ->group_end()
                ->get()
                ->result();
            $ids = [];
            foreach ($rows as $r) {
                $ids[] = (int)$r->client_id;
            }
            return array_values(array_unique($ids));
        }

        $only_assigned = check_permission('only_assigned_client', $user_id);
        $all_client_designations = [45, 39, 76, 71, 72, 77, 128, 150, 153];
        if (!$only_assigned && in_array($designation_id, $all_client_designations, true)) {
            return null;
        }
        if (!$only_assigned && $has_module_access) {
            return null;
        }

        $ids = [];
        $assign_rows = $this->db->select('client_id')
            ->where('user_id', $user_id)
            ->get('tbl_client_assign_team')
            ->result();
        foreach ($assign_rows as $ar) {
            if (!empty($ar->client_id)) {
                $ids[] = (int)$ar->client_id;
            }
        }

        $perm_clients = $this->db->select('c.client_id')
            ->from('tbl_client c')
            ->join('tbl_leads l', 'l.leads_id = c.leads_id', 'left')
            ->like('l.permission', '"' . $user_id . '"')
            ->get()
            ->result();
        foreach ($perm_clients as $pc) {
            if (!empty($pc->client_id)) {
                $ids[] = (int)$pc->client_id;
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * Resolve accessible client IDs for a mobile BOM 3 user (null = all clients allowed).
     */
    private function _get_bom3_accessible_client_ids($user_id)
    {
        $perms = $this->_get_bom3_permissions_for_user($user_id);
        $has_access = !empty($perms['step1_upload']) || !empty($perms['has_any_mobile_step']);
        return $this->_get_mobile_module_accessible_client_ids($user_id, $has_access);
    }

    /**
     * Resolve accessible client IDs for a mobile Dispatch Item user (null = all clients allowed).
     */
    private function _get_dispatch_item_accessible_client_ids($user_id)
    {
        $perms = $this->_get_dispatch_item_permissions_for_user($user_id);
        return $this->_get_mobile_module_accessible_client_ids($user_id, !empty($perms['has_any_mobile_step']));
    }

    /**
     * Resolve strict user-specific client visibility scope matching clientList().
     */
    private function _get_user_dashboard_client_scope($user_id)
    {
        $user_id = (int)$user_id;
        $this->load->helper('permission_helper');

        $user_info = $this->db->select('role_id, client_access')->where('user_id', $user_id)->get('tbl_users')->row();
        $acc_row   = $this->db->select('designations_id, user_region, client_access')->where('user_id', $user_id)->get('tbl_account_details')->row();

        $role_id        = !empty($user_info) ? (int)$user_info->role_id : 0;
        $designation_id = !empty($acc_row) ? (int)$acc_row->designations_id : 0;

        $client_access = 1;
        if (isset($acc_row->client_access)) {
            $client_access = (int)$acc_row->client_access;
        } elseif (isset($user_info->client_access)) {
            $client_access = (int)$user_info->client_access;
        }

        if ($client_access === 0 && $role_id !== 1) {
            return [
                'client_access' => false,
                'all_clients'   => false,
                'scope_label'   => 'Disabled',
                'client_ids'    => [],
            ];
        }

        $has_all_client_perm    = check_permission('all_client_list', $user_id);
        $has_region_client_perm = check_permission('region_wise_client', $user_id);
        $has_only_assigned_perm = check_permission('only_assigned_client', $user_id);

        $all_client_designations = [45, 39, 76, 71, 72, 77, 128];

        if ($role_id === 1 || $has_all_client_perm) {
            return [
                'client_access' => true,
                'all_clients'   => true,
                'scope_label'   => 'All Clients',
                'client_ids'    => null,
            ];
        }

        if ($has_region_client_perm) {
            $region_str = !empty($acc_row->user_region) ? trim((string)$acc_row->user_region) : '';
            $u_regs = array_values(array_filter(array_map('trim', explode(',', $region_str))));
            $region_ids = [];
            if (!empty($u_regs)) {
                $r_leads = $this->db->select('leads_id')->where_in('region', $u_regs)->get('tbl_leads')->result_array();
                $r_lids = !empty($r_leads) ? array_column($r_leads, 'leads_id') : [];
                $this->db->select('client_id');
                $this->db->group_start();
                if (!empty($r_lids)) {
                    $this->db->where_in('leads_id', $r_lids);
                    $this->db->or_group_start();
                        $this->db->group_start();
                            $this->db->where('leads_id IS NULL', null, false);
                            $this->db->or_where('leads_id', 0);
                        $this->db->group_end();
                        $this->db->where_in('lead_region', $u_regs);
                    $this->db->group_end();
                } else {
                    $this->db->group_start();
                        $this->db->where('leads_id IS NULL', null, false);
                        $this->db->or_where('leads_id', 0);
                    $this->db->group_end();
                    $this->db->where_in('lead_region', $u_regs);
                }
                $this->db->group_end();
                $r_clients = $this->db->get('tbl_client')->result_array();
                $region_ids = !empty($r_clients) ? array_values(array_unique(array_map('intval', array_column($r_clients, 'client_id')))) : [];
            }
            return [
                'client_access' => true,
                'all_clients'   => false,
                'scope_label'   => 'Region Clients',
                'client_ids'    => $region_ids,
            ];
        }

        if (!$has_only_assigned_perm && in_array($designation_id, $all_client_designations, true)) {
            return [
                'client_access' => true,
                'all_clients'   => true,
                'scope_label'   => 'All Clients',
                'client_ids'    => null,
            ];
        }

        $assign_rows = $this->db->select('client_id')
            ->from('tbl_client_assign_team')
            ->where('user_id', $user_id)
            ->get()
            ->result_array();
        $assigned_ids = [];
        foreach ($assign_rows as $ar) {
            if (!empty($ar['client_id'])) {
                $assigned_ids[] = (int)$ar['client_id'];
            }
        }
        $assigned_ids = array_values(array_unique($assigned_ids));

        if (!empty($assigned_ids)) {
            $valid_rows = $this->db->select('client_id')->from('tbl_client')->where_in('client_id', $assigned_ids)->get()->result_array();
            $assigned_ids = array_values(array_unique(array_map('intval', array_column($valid_rows, 'client_id'))));
        }

        return [
            'client_access' => true,
            'all_clients'   => false,
            'scope_label'   => 'Assigned Clients',
            'client_ids'    => $assigned_ids,
        ];
    }

    /**
     * API: Logged-in user scoped Mobile Dashboard Summary
     * Endpoint: GET/POST mobileapi/Client/dashboard_summary
     */
    public function dashboard_summary()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');
        $this->load->helper('permission_helper');

        $user = validate_api_token();
        if (empty($user) || empty($user->user_id)) {
            $this->output->set_status_header(401);
            echo json_encode(['status' => false, 'message' => 'Invalid API token']);
            return;
        }
        $user_id = (int)$user->user_id;

        $scope          = $this->_get_user_dashboard_client_scope($user_id);
        $tab_perms      = get_mobile_tab_permissions($user_id);
        $dispatch_perms = $this->_get_dispatch_item_permissions_for_user($user_id);
        $bom3_perms     = $this->_get_bom3_permissions_for_user($user_id);

        $is_admin = !empty($tab_perms['is_admin']);
        $can_clients   = !empty($scope['client_access']);
        $can_modular   = $can_clients && (!empty($tab_perms['dispatch']) || !empty($dispatch_perms['has_any_mobile_step']));
        $can_bom3      = $can_clients && (!empty($tab_perms['bom3_dispatch']) || !empty($bom3_perms['has_any_mobile_step']));
        $can_onsite    = $can_clients && !empty($tab_perms['onsite_purchase']);
        $can_queries   = $can_clients && (
            $is_admin ||
            !empty($dispatch_perms['step5_query']) ||
            !empty($dispatch_perms['step6_resolve_query']) ||
            !empty($bom3_perms['step6_query']) ||
            !empty($bom3_perms['step7_resolve_query']) ||
            $can_modular ||
            $can_bom3
        );

        // Determine per-module accessible client sets (never leaks other users' data)
        $client_ids_base   = $scope['all_clients'] ? null : (!empty($scope['client_ids']) ? $scope['client_ids'] : [0]);
        $dispatch_scope    = $this->_get_dispatch_item_accessible_client_ids($user_id);
        $bom3_scope        = $this->_get_bom3_accessible_client_ids($user_id);

        // If user is restricted by base clientList scope AND lacks explicit all_client_list / admin / special designation,
        // keep dispatch/bom3 module counts intersected unless they hold a cross-client factory/coordinator role without only_assigned_client.
        $dispatch_ids_filter = ($dispatch_scope === null) ? null : (!empty($dispatch_scope) ? $dispatch_scope : [0]);
        $bom3_ids_filter     = ($bom3_scope === null) ? null : (!empty($bom3_scope) ? $bom3_scope : [0]);

        // 1. Total Clients
        $total_clients = 0;
        if ($can_clients) {
            if ($scope['all_clients']) {
                $total_clients = (int)$this->db->count_all('tbl_client');
            } else {
                $total_clients = count($scope['client_ids']);
            }
        }

        // 2. Total Queries (Modular + BOM 3)
        $queries_summary = [
            'total'            => 0,
            'pending'          => 0,
            'resolved'         => 0,
            'modular_total'    => 0,
            'modular_pending'  => 0,
            'modular_resolved' => 0,
            'bom3_total'       => 0,
            'bom3_pending'     => 0,
            'bom3_resolved'    => 0,
        ];

        if ($can_queries && ($can_modular || $is_admin || !empty($dispatch_perms['step5_query']) || !empty($dispatch_perms['step6_resolve_query'])) && $this->db->table_exists('tbl_client_dispatch_item_query')) {
            $this->db->select("COUNT(*) AS total_cnt, SUM(CASE WHEN LOWER(COALESCE(status,'Pending')) = 'resolved' THEN 1 ELSE 0 END) AS resolved_cnt", false)
                ->from('tbl_client_dispatch_item_query');
            if ($dispatch_ids_filter !== null) {
                $this->db->where_in('client_id', $dispatch_ids_filter);
            }
            $mq = $this->db->get()->row();
            if ($mq) {
                $mTotal = (int)$mq->total_cnt;
                $mRes   = (int)$mq->resolved_cnt;
                $queries_summary['modular_total']    = $mTotal;
                $queries_summary['modular_resolved'] = $mRes;
                $queries_summary['modular_pending']  = max(0, $mTotal - $mRes);
            }
        }

        if ($can_queries && ($can_bom3 || $is_admin || !empty($bom3_perms['step6_query']) || !empty($bom3_perms['step7_resolve_query'])) && $this->db->table_exists('tbl_bom3_dispatch_item_query')) {
            $this->db->select("COUNT(*) AS total_cnt, SUM(CASE WHEN LOWER(COALESCE(status,'Pending')) = 'resolved' THEN 1 ELSE 0 END) AS resolved_cnt", false)
                ->from('tbl_bom3_dispatch_item_query');
            if ($bom3_ids_filter !== null) {
                $this->db->where_in('client_id', $bom3_ids_filter);
            }
            $bq = $this->db->get()->row();
            if ($bq) {
                $bTotal = (int)$bq->total_cnt;
                $bRes   = (int)$bq->resolved_cnt;
                $queries_summary['bom3_total']    = $bTotal;
                $queries_summary['bom3_resolved'] = $bRes;
                $queries_summary['bom3_pending']  = max(0, $bTotal - $bRes);
            }
        }

        $queries_summary['total']    = $queries_summary['modular_total'] + $queries_summary['bom3_total'];
        $queries_summary['pending']  = $queries_summary['modular_pending'] + $queries_summary['bom3_pending'];
        $queries_summary['resolved'] = $queries_summary['modular_resolved'] + $queries_summary['bom3_resolved'];

        // 3 & 5. On Site Purchase Requests (Accepted / Pending + Recent Req list)
        $onsite_summary = [
            'total'          => 0,
            'accepted'       => 0,
            'pending'        => 0,
            'rejected'       => 0,
            'items_total'    => 0,
            'items_pending'  => 0,
            'items_ordered'  => 0,
            'items_received' => 0,
            'items_rejected' => 0,
            'recent'         => [],
        ];

        if ($can_onsite && $this->db->table_exists('tbl_client_on_site_purchase')) {
            $this->db->select("
                COUNT(*) AS total_cnt,
                SUM(CASE WHEN COALESCE(NULLIF(request_status,''), '') IN ('Accepted','Completed','Partial') OR (COALESCE(NULLIF(request_status,''), '') = '' AND status IN ('Approved','Recieved','Received','Partially Received')) THEN 1 ELSE 0 END) AS accepted_cnt,
                SUM(CASE WHEN COALESCE(NULLIF(request_status,''), '') IN ('Rejected') OR (COALESCE(NULLIF(request_status,''), '') = '' AND status IN ('Reject','Rejected')) THEN 1 ELSE 0 END) AS rejected_cnt
            ", false)->from('tbl_client_on_site_purchase');
            if ($client_ids_base !== null) {
                $this->db->where_in('client_id', $client_ids_base);
            }
            $osp = $this->db->get()->row();
            if ($osp) {
                $oTot = (int)$osp->total_cnt;
                $oAcc = (int)$osp->accepted_cnt;
                $oRej = (int)$osp->rejected_cnt;
                $onsite_summary['total']    = $oTot;
                $onsite_summary['accepted'] = $oAcc;
                $onsite_summary['rejected'] = $oRej;
                $onsite_summary['pending']  = max(0, $oTot - $oAcc - $oRej);
            }

            if ($this->db->table_exists('tbl_client_on_site_purchase_request')) {
                $this->db->select("
                    COUNT(*) AS it_total,
                    SUM(CASE WHEN LOWER(COALESCE(r.status,'Pending')) = 'pending' THEN 1 ELSE 0 END) AS it_pending,
                    SUM(CASE WHEN LOWER(COALESCE(r.status,'')) = 'ordered' THEN 1 ELSE 0 END) AS it_ordered,
                    SUM(CASE WHEN LOWER(COALESCE(r.status,'')) IN ('recieved','received') THEN 1 ELSE 0 END) AS it_received,
                    SUM(CASE WHEN LOWER(COALESCE(r.status,'')) IN ('reject','rejected') THEN 1 ELSE 0 END) AS it_rejected
                ", false)
                    ->from('tbl_client_on_site_purchase_request r')
                    ->join('tbl_client_on_site_purchase p', 'p.id = r.purchase_id', 'inner');
                if ($client_ids_base !== null) {
                    $this->db->where_in('p.client_id', $client_ids_base);
                }
                $ir = $this->db->get()->row();
                if ($ir) {
                    $onsite_summary['items_total']    = (int)$ir->it_total;
                    $onsite_summary['items_pending']  = (int)$ir->it_pending;
                    $onsite_summary['items_ordered']  = (int)$ir->it_ordered;
                    $onsite_summary['items_received'] = (int)$ir->it_received;
                    $onsite_summary['items_rejected'] = (int)$ir->it_rejected;
                }
            }

            $this->db->select('p.id, p.purchase_no, p.client_id, p.request_status, p.status, p.remark, p.created_date, c.name AS client_name, c.client_sr_id')
                ->from('tbl_client_on_site_purchase p')
                ->join('tbl_client c', 'c.client_id = p.client_id', 'left');
            if ($client_ids_base !== null) {
                $this->db->where_in('p.client_id', $client_ids_base);
            }
            $recent_osp = $this->db->order_by('p.id', 'DESC')->limit(5)->get()->result();
            foreach ($recent_osp as $ro) {
                $items_cnt = (int)$this->db->where('purchase_id', (int)$ro->id)->count_all_results('tbl_client_on_site_purchase_request');
                $curr_req = !empty($ro->request_status)
                    ? $ro->request_status
                    : (($ro->status === 'Approved') ? 'Accepted' : (($ro->status === 'Reject' || $ro->status === 'Rejected') ? 'Rejected' : (($ro->status === 'Recieved' || $ro->status === 'Received') ? 'Completed' : 'Pending')));
                $onsite_summary['recent'][] = [
                    'id'             => (int)$ro->id,
                    'purchase_no'    => !empty($ro->purchase_no) ? $ro->purchase_no : ('OSPR-' . sprintf('%04d', (int)$ro->id)),
                    'client_id'      => (int)$ro->client_id,
                    'client_sr_id'   => $ro->client_sr_id ?: ('HC' . (int)$ro->client_id),
                    'client_name'    => $ro->client_name ?: 'Client',
                    'request_status' => $curr_req,
                    'status'         => $ro->status ?: 'Pending',
                    'items_count'    => $items_cnt,
                    'created_date'   => $ro->created_date ?: '',
                ];
            }
        }

        // 4. Modular Dispatch (Pending & Accepted + progress status)
        $modular_summary = [
            'total'            => 0,
            'pending'          => 0,
            'accepted'         => 0,
            'field_dispatched' => 0,
            'received'         => 0,
            'rejected'         => 0,
        ];

        if ($can_modular && $this->db->table_exists('tbl_client_dispatch')) {
            $this->db->select("
                COUNT(*) AS total_cnt,
                SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) AS accepted_cnt,
                SUM(CASE WHEN status IN ('Reject','Rejected') THEN 1 ELSE 0 END) AS rejected_cnt,
                SUM(CASE WHEN status = 'Approved' AND COALESCE(field_dispatch_status,'Pending') = 'Field Dispatched' THEN 1 ELSE 0 END) AS field_cnt,
                SUM(CASE WHEN status = 'Approved' AND COALESCE(is_recived,'0') = '1' THEN 1 ELSE 0 END) AS received_cnt
            ", false)->from('tbl_client_dispatch');
            if ($dispatch_ids_filter !== null) {
                $this->db->where_in('client_id', $dispatch_ids_filter);
            }
            $md = $this->db->get()->row();
            if ($md) {
                $mTot = (int)$md->total_cnt;
                $mAcc = (int)$md->accepted_cnt;
                $mRej = (int)$md->rejected_cnt;
                $modular_summary['total']            = $mTot;
                $modular_summary['accepted']         = $mAcc;
                $modular_summary['rejected']         = $mRej;
                $modular_summary['pending']          = max(0, $mTot - $mAcc - $mRej);
                $modular_summary['field_dispatched'] = (int)$md->field_cnt;
                $modular_summary['received']         = (int)$md->received_cnt;
            }
        }

        // 6. BOM 3 Dispatch with status
        $bom3_summary = [
            'total'              => 0,
            'pending'            => 0,
            'factory_dispatched' => 0,
            'field_dispatched'   => 0,
            'received'           => 0,
            'short_material'     => 0,
            'rejected'           => 0,
            'recent'             => [],
        ];

        if ($can_bom3 && $this->db->table_exists('tbl_bom3_dispatch')) {
            $this->db->select("
                COUNT(*) AS total_cnt,
                SUM(CASE WHEN COALESCE(status,'Pending') = 'Pending' OR status = '' THEN 1 ELSE 0 END) AS pending_cnt,
                SUM(CASE WHEN status = 'Factory Dispatched' THEN 1 ELSE 0 END) AS factory_cnt,
                SUM(CASE WHEN status = 'Field Dispatched' THEN 1 ELSE 0 END) AS field_cnt,
                SUM(CASE WHEN status = 'Received' THEN 1 ELSE 0 END) AS received_cnt,
                SUM(CASE WHEN status IN ('Short Material Request','Pendency Reported') THEN 1 ELSE 0 END) AS short_cnt,
                SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END) AS rejected_cnt
            ", false)->from('tbl_bom3_dispatch');
            if ($bom3_ids_filter !== null) {
                $this->db->where_in('client_id', $bom3_ids_filter);
            }
            $b3 = $this->db->get()->row();
            if ($b3) {
                $bom3_summary['total']              = (int)$b3->total_cnt;
                $bom3_summary['pending']            = (int)$b3->pending_cnt;
                $bom3_summary['factory_dispatched'] = (int)$b3->factory_cnt;
                $bom3_summary['field_dispatched']   = (int)$b3->field_cnt;
                $bom3_summary['received']           = (int)$b3->received_cnt;
                $bom3_summary['short_material']     = (int)$b3->short_cnt;
                $bom3_summary['rejected']           = (int)$b3->rejected_cnt;
            }

            $this->db->select('b.id, b.client_id, b.file_name, b.no_of_box, b.status, b.created_at, c.name AS client_name, c.client_sr_id')
                ->from('tbl_bom3_dispatch b')
                ->join('tbl_client c', 'c.client_id = b.client_id', 'left');
            if ($bom3_ids_filter !== null) {
                $this->db->where_in('b.client_id', $bom3_ids_filter);
            }
            $recent_b3 = $this->db->order_by('b.id', 'DESC')->limit(5)->get()->result();
            foreach ($recent_b3 as $rb) {
                $bom3_summary['recent'][] = [
                    'id'           => (int)$rb->id,
                    'client_id'    => (int)$rb->client_id,
                    'client_sr_id' => $rb->client_sr_id ?: ('HC' . (int)$rb->client_id),
                    'client_name'  => $rb->client_name ?: 'Client',
                    'file_name'    => $rb->file_name ?: ('BOM 3 #' . (int)$rb->id),
                    'no_of_box'    => $rb->no_of_box ?: '-',
                    'status'       => $this->_normalize_bom3_status($rb->status),
                    'created_at'   => $rb->created_at ?: '',
                ];
            }
        }

        echo json_encode([
            'status'      => true,
            'message'     => 'Dashboard summary loaded successfully.',
            'user_id'     => $user_id,
            'scope_label' => $scope['scope_label'],
            'permissions' => [
                'can_view_clients'          => $can_clients,
                'can_view_queries'          => $can_queries,
                'can_view_onsite_purchase'  => $can_onsite,
                'can_view_modular_dispatch' => $can_modular,
                'can_view_bom3_dispatch'    => $can_bom3,
            ],
            'total_clients'    => $total_clients,
            'queries'          => $queries_summary,
            'on_site_purchase' => $onsite_summary,
            'modular_dispatch' => $modular_summary,
            'bom3_dispatch'    => $bom3_summary,
        ]);
    }

    /**
     * Format stored BOM 3 media JSON into URL-enriched array.
     */
    private function _format_bom3_media_list($raw_json)
    {
        $decoded = !empty($raw_json) ? json_decode((string)$raw_json, true) : [];
        if (!is_array($decoded)) {
            return [];
        }
        $out = [];
        foreach ($decoded as $item) {
            if (!is_array($item) || empty($item['path'])) {
                continue;
            }
            $path = ltrim((string)$item['path'], '/');
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            $out[] = [
                'fileName'  => !empty($item['fileName']) ? (string)$item['fileName'] : basename($path),
                'savedName' => !empty($item['savedName']) ? (string)$item['savedName'] : basename($path),
                'path'      => $path,
                'url'       => base_url($path),
                'ext'       => $ext ? ('.' . $ext) : '',
                'size'      => isset($item['size']) ? (float)$item['size'] : 0,
                'is_image'  => in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true),
                'is_video'  => in_array($ext, ['mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'], true),
            ];
        }
        return $out;
    }

    /**
     * Upload single or multiple media files into uploads/{$subdir}/.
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
                $path = 'uploads/' . $subdir . '/' . $saved_name;
                $uploaded[] = [
                    'fileName'  => $orig_name,
                    'savedName' => $saved_name,
                    'path'      => $path,
                    'url'       => base_url($path),
                    'ext'       => '.' . $ext,
                    'size'      => round(((float)$sizes[$idx]) / 1024, 2),
                    'is_image'  => in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true),
                    'is_video'  => in_array($ext, ['mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'], true),
                ];
            } else {
                $invalid_files[] = $orig_name . ' (failed to save)';
            }
        }

        return $uploaded;
    }

    /**
     * Validate JSON metadata array of pre-uploaded media files within uploads/{$subdir}/.
     */
    private function _validate_dir_media_json($raw_json, $subdir)
    {
        $decoded = is_array($raw_json) ? $raw_json : json_decode((string)$raw_json, true);
        if (!is_array($decoded) || empty($decoded)) {
            return [];
        }
        $subdir_clean = preg_quote(trim((string)$subdir, '/'), '#');
        $clean = [];
        foreach ($decoded as $item) {
            if (!is_array($item) || empty($item['path']) || strpos((string)$item['path'], '..') !== false) {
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
     * Upload single or multiple BOM 3 media files to uploads/bom3_dispatch/.
     */
    private function _upload_bom3_files($field_name, array $allowed_exts, &$invalid_files = [])
    {
        return $this->_upload_dir_media_files($field_name, 'bom3_dispatch', 'bom3', $allowed_exts, $invalid_files);
    }

    /**
     * Validate JSON metadata array of pre-uploaded BOM 3 media files inside uploads/bom3_dispatch/.
     */
    private function _validate_bom3_uploaded_media_json($raw_json)
    {
        return $this->_validate_dir_media_json($raw_json, 'bom3_dispatch');
    }

    /**
     * Normalize stored status label (maps legacy Pendency Reported -> Short Material Request).
     */
    private function _normalize_bom3_status($status)
    {
        $s = trim((string)$status);
        if ($s === 'Pendency Reported') {
            return 'Short Material Request';
        }
        return $s !== '' ? $s : 'Pending';
    }

    /**
     * Fetch BOM 3 Dispatch list + Short Material Item list + permissions for mobile app.
     * Endpoint: GET/POST mobileapi/Client/bom3_dispatch_data
     */
    public function bom3_dispatch_data()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');

        $user = validate_api_token();
        if (empty($user) || empty($user->user_id)) {
            echo json_encode(['status' => false, 'message' => 'Invalid API token']);
            return;
        }
        $user_id = (int)$user->user_id;

        $perms = $this->_get_bom3_permissions_for_user($user_id);
        if (empty($perms['has_any_mobile_step'])) {
            $this->output->set_status_header(403);
            echo json_encode([
                'status'      => false,
                'message'     => 'You do not have Operation Permission to access BOM 3 Dispatch mobile steps.',
                'permissions' => $perms,
            ]);
            return;
        }

        $this->_ensure_bom3_tables();
        $accessible_ids = $this->_get_bom3_accessible_client_ids($user_id);

        $json = json_decode(file_get_contents('php://input'), true);
        if (!is_array($json)) {
            $json = [];
        }
        $client_id_raw = $json['client_id'] ?? $this->input->get_post('client_id', true);
        $client_id = (is_numeric($client_id_raw) && (int)$client_id_raw > 0) ? (int)$client_id_raw : 0;
        $search = trim((string)($json['search'] ?? $this->input->get_post('search', true) ?? ''));

        if (is_array($accessible_ids) && empty($accessible_ids)) {
            echo json_encode([
                'status'        => true,
                'permissions'   => $perms,
                'clients'       => [],
                'dispatches'    => [],
                'pendency_list' => [],
                'summary'       => [
                    'total_dispatches'     => 0,
                    'pending_verify'       => 0,
                    'factory_dispatched'   => 0,
                    'field_dispatched'     => 0,
                    'received'             => 0,
                    'rejected'             => 0,
                    'short_material_open'  => 0,
                    'short_material_total' => 0,
                ],
            ]);
            return;
        }

        if ($client_id > 0 && is_array($accessible_ids) && !in_array($client_id, $accessible_ids, true)) {
            $this->output->set_status_header(403);
            echo json_encode([
                'status'      => false,
                'message'     => 'You do not have access to view this client.',
                'permissions' => $perms,
            ]);
            return;
        }

        // Build client dropdown from clients that have BOM 3 dispatch records within scope
        $this->db->select("
            c.client_id, c.client_sr_id, c.name,
            c.address as client_address, c.city as client_city, c.state as client_state, c.zipcode as client_zipcode,
            c.site_address as client_site_address, c.site_city as client_site_city, c.site_state as client_site_state, c.site_zipcode as client_site_zipcode,
            c.city,
            COALESCE(NULLIF(TRIM(l.region), ''), NULLIF(TRIM(c.lead_region), ''), '') as region,
            COUNT(b.id) as dispatch_count
        ", false)
            ->from('tbl_bom3_dispatch b')
            ->join('tbl_client c', 'c.client_id = b.client_id', 'inner')
            ->join('tbl_leads l', 'l.leads_id = c.leads_id', 'left');
        if (is_array($accessible_ids)) {
            $this->db->where_in('c.client_id', $accessible_ids);
        }
        $this->db->group_by('c.client_id')->order_by('c.client_id', 'DESC');
        $client_rows = $this->db->get()->result();
        $all_bom3_client_ids = [];
        foreach ($client_rows as $cr) {
            $all_bom3_client_ids[] = (int)$cr->client_id;
        }
        if ($client_id > 0) {
            $all_bom3_client_ids[] = $client_id;
        }
        $sel_c = null;
        if ($client_id > 0) {
            $has_selected_in_dropdown = in_array($client_id, $all_bom3_client_ids, true) && count(array_filter($client_rows, function ($cr) use ($client_id) {
                return (int)$cr->client_id === $client_id;
            })) > 0;
            if (!$has_selected_in_dropdown) {
                $sel_c = $this->db->select("
                    c.client_id, c.client_sr_id, c.name,
                    c.address as client_address, c.city as client_city, c.state as client_state, c.zipcode as client_zipcode,
                    c.site_address as client_site_address, c.site_city as client_site_city, c.site_state as client_site_state, c.site_zipcode as client_site_zipcode,
                    c.city,
                    COALESCE(NULLIF(TRIM(l.region), ''), NULLIF(TRIM(c.lead_region), ''), '') as region
                ", false)
                    ->from('tbl_client c')
                    ->join('tbl_leads l', 'l.leads_id = c.leads_id', 'left')
                    ->where('c.client_id', $client_id)
                    ->get()
                    ->row();
            }
        }
        $bom3_team_map = get_clients_assigned_pm_supervisor_map($all_bom3_client_ids);
        $clients_list = [];
        foreach ($client_rows as $cr) {
            $cid = (int)$cr->client_id;
            $clients_list[] = [
                'client_id'       => $cid,
                'client_sr_id'    => (string)($cr->client_sr_id ?? ''),
                'name'            => (string)($cr->name ?? ''),
                'city'            => (string)($cr->city ?? ''),
                'region'          => (string)($cr->region ?? ''),
                'client_address'  => format_client_full_address($cr, 'client_'),
                'project_manager' => $bom3_team_map[$cid]['project_manager'] ?? '',
                'dispatch_count'  => (int)($cr->dispatch_count ?? 0),
            ];
        }
        if (!empty($sel_c)) {
            $scid = (int)$sel_c->client_id;
            array_unshift($clients_list, [
                'client_id'       => $scid,
                'client_sr_id'    => (string)($sel_c->client_sr_id ?? ''),
                'name'            => (string)($sel_c->name ?? ''),
                'city'            => (string)($sel_c->city ?? ''),
                'region'          => (string)($sel_c->region ?? ''),
                'client_address'  => format_client_full_address($sel_c, 'client_'),
                'project_manager' => $bom3_team_map[$scid]['project_manager'] ?? '',
                'dispatch_count'  => 0,
            ]);
        }

        // Load pendency counts per dispatch id within scope
        $this->db->select('bom3_dispatch_id, COUNT(*) as total_cnt, SUM(CASE WHEN status = "Pending" THEN 1 ELSE 0 END) as pending_cnt', false)
            ->from('tbl_bom3_pendency_items');
        if ($client_id > 0) {
            $this->db->where('client_id', $client_id);
        } elseif (is_array($accessible_ids)) {
            $this->db->where_in('client_id', $accessible_ids);
        }
        $this->db->group_by('bom3_dispatch_id');
        $cnt_rows = $this->db->get()->result();
        $pend_counts = [];
        foreach ($cnt_rows as $pr) {
            $pend_counts[(int)$pr->bom3_dispatch_id] = [
                'pending' => (int)$pr->pending_cnt,
                'total'   => (int)$pr->total_cnt,
            ];
        }

        $has_bom_id_col = $this->db->field_exists('bom_id', 'tbl_bom3_dispatch');
        $bom_select = $has_bom_id_col ? 'bm.file_name as bom_file_name, bm.type as bom_type,' : 'NULL as bom_file_name, NULL as bom_type,';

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
        if ($client_id > 0) {
            $this->db->where('b.client_id', $client_id);
        } elseif (is_array($accessible_ids)) {
            $this->db->where_in('b.client_id', $accessible_ids);
        }
        if ($search !== '') {
            $this->db->group_start();
            $this->db->like('c.client_sr_id', $search);
            $this->db->or_like('c.name', $search);
            $this->db->or_like('c.city', $search);
            $this->db->or_like('b.file_name', $search);
            if ($has_bom_id_col) {
                $this->db->or_like('bm.file_name', $search);
            }
            $this->db->or_like('b.no_of_box', $search);
            $this->db->group_end();
        }
        $this->db->order_by('b.id', 'DESC');
        $raw_dispatches = $this->db->get()->result();
        $dispatch_team_map = !empty($raw_dispatches)
            ? get_clients_assigned_pm_supervisor_map(array_column($raw_dispatches, 'client_id'))
            : [];

        $summary = [
            'total_dispatches'     => 0,
            'pending_verify'       => 0,
            'factory_dispatched'   => 0,
            'field_dispatched'     => 0,
            'received'             => 0,
            'rejected'             => 0,
            'short_material_open'  => 0,
            'short_material_total' => 0,
            'queries_open'         => 0,
            'queries_total'        => 0,
        ];

        $can_view_dispatches = ($perms['is_admin'] || $perms['step2_factory_verify'] || $perms['step3_field_dispatch'] || $perms['step4_short_material'] || !empty($perms['step6_query']));
        $dispatches = [];

        $queries_by_bom3 = [];
        $queries_list    = [];
        $can_load_queries = ($perms['is_admin'] || !empty($perms['step6_query']) || !empty($perms['step7_resolve_query']));
        if ($can_load_queries && $this->db->table_exists('tbl_bom3_dispatch_item_query')) {
            $this->db->select("
                q.*,
                b.file_name as dispatch_file_name,
                b.no_of_box as dispatch_no_of_box,
                b.status as dispatch_status,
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
                u1.fullname as uploaded_by_name,
                u2.fullname as resolved_by_name
            ", false)
                ->from('tbl_bom3_dispatch_item_query q')
                ->join('tbl_bom3_dispatch b', 'b.id = q.bom3_dispatch_id', 'left')
                ->join('tbl_client c', 'c.client_id = q.client_id', 'inner')
                ->join('tbl_account_details u1', 'u1.user_id = q.uploaded_by', 'left')
                ->join('tbl_account_details u2', 'u2.user_id = q.resolved_by', 'left');
            if ($client_id > 0) {
                $this->db->where('q.client_id', $client_id);
            } elseif (is_array($accessible_ids)) {
                $this->db->where_in('q.client_id', $accessible_ids);
            }
            if ($search !== '') {
                $this->db->group_start();
                $this->db->like('q.query_type', $search);
                $this->db->or_like('q.box_no', $search);
                $this->db->or_like('q.remarks', $search);
                $this->db->or_like('b.file_name', $search);
                $this->db->or_like('c.client_sr_id', $search);
                $this->db->or_like('c.name', $search);
                $this->db->group_end();
            }
            $this->db->order_by('q.id', 'DESC');
            $q_rows = $this->db->get()->result();
            $q_team_map = !empty($q_rows)
                ? get_clients_assigned_pm_supervisor_map(array_column($q_rows, 'client_id'))
                : [];
            $bom3_qids = array_values(array_unique(array_filter(array_map(function($r) { return (int)$r->id; }, $q_rows))));
            $comments_by_qid = [];
            if (!empty($bom3_qids) && $this->db->table_exists('tbl_bom3_dispatch_query_comments')) {
                $cmt_rows = $this->db->select('cm.*, ac.fullname as comment_by_name')
                    ->from('tbl_bom3_dispatch_query_comments cm')
                    ->join('tbl_account_details ac', 'ac.user_id = cm.created_by', 'left')
                    ->where_in('cm.query_id', $bom3_qids)
                    ->order_by('cm.id', 'ASC')
                    ->get()->result();
                foreach ($cmt_rows as $cr) {
                    $comments_by_qid[(int)$cr->query_id][] = [
                        'id'              => (int)$cr->id,
                        'query_id'        => (int)$cr->query_id,
                        'comment_text'    => (string)$cr->comment_text,
                        'action_type'     => (string)($cr->action_type ?? 'Comment'),
                        'media'           => $this->_format_bom3_media_list($cr->media ?? ''),
                        'created_by'      => (int)$cr->created_by,
                        'comment_by_name' => !empty($cr->comment_by_name) ? $cr->comment_by_name : 'System',
                        'created_at'      => (string)$cr->created_at,
                    ];
                }
            }
            $rd_by_id  = [];
            $rd_by_qid = [];
            if (!empty($bom3_qids)) {
                $rd_rows = $this->db->select('id, parent_query_id, file_name, no_of_box, status, factory_verified_at, field_dispatched_at, received_at, created_at')
                    ->from('tbl_bom3_dispatch')
                    ->where_in('parent_query_id', $bom3_qids)
                    ->order_by('id', 'DESC')
                    ->get()->result();
                foreach ($rd_rows as $rr) {
                    $rd_item = [
                        'id'                  => (int)$rr->id,
                        'file_name'           => (string)$rr->file_name,
                        'no_of_box'           => (string)($rr->no_of_box ?? ''),
                        'status'              => $this->_normalize_bom3_status($rr->status ?? ''),
                        'factory_verified_at' => $rr->factory_verified_at ?? null,
                        'field_dispatched_at' => $rr->field_dispatched_at ?? null,
                        'received_at'         => $rr->received_at ?? null,
                        'created_at'          => $rr->created_at ?? null,
                    ];
                    $rd_by_id[(int)$rr->id] = $rd_item;
                    if (!empty($rr->parent_query_id) && !isset($rd_by_qid[(int)$rr->parent_query_id])) {
                        $rd_by_qid[(int)$rr->parent_query_id] = $rd_item;
                    }
                }
            }
            foreach ($q_rows as $qr) {
                $summary['queries_total']++;
                if (($qr->status ?? 'Pending') !== 'Resolved') {
                    $summary['queries_open']++;
                }
                $q_file_url = !empty($qr->file_name)
                    ? 'https://crm.hcinterior.in/uploads/' . rawurlencode(basename($qr->file_name))
                    : null;
                $q_id_int  = (int)$qr->id;
                $qcode     = !empty($qr->query_code) ? (string)$qr->query_code : $this->_format_bom3_query_code($q_id_int);
                $rd_id_val = !empty($qr->active_redispatch_id) ? (int)$qr->active_redispatch_id : null;
                $linked_rd = ($rd_id_val && isset($rd_by_id[$rd_id_val])) ? $rd_by_id[$rd_id_val] : ($rd_by_qid[$q_id_int] ?? null);
                $q_formatted = [
                    'id'                    => $q_id_int,
                    'query_code'            => $qcode,
                    'bom3_dispatch_id'      => (int)$qr->bom3_dispatch_id,
                    'client_id'             => (int)$qr->client_id,
                    'client_sr_id'          => (string)($qr->client_sr_id ?? ''),
                    'client_name'           => (string)($qr->client_name ?? ''),
                    'client_address'        => format_client_full_address($qr, 'client_'),
                    'project_manager'       => $q_team_map[(int)$qr->client_id]['project_manager'] ?? '',
                    'dispatch_file_name'    => (string)($qr->dispatch_file_name ?? ''),
                    'dispatch_no_of_box'    => (string)($qr->dispatch_no_of_box ?? ''),
                    'dispatch_status'       => $this->_normalize_bom3_status($qr->dispatch_status ?? ''),
                    'query_type'            => $qr->query_type ?? '',
                    'box_no'                => $qr->box_no ?? '',
                    'received_size'         => $qr->received_size ?? '',
                    'required_size'         => $qr->required_size ?? '',
                    'reason_of_requirement' => $qr->reason_of_requirement ?? '',
                    'remarks'               => $qr->remarks ?? '',
                    'status'                => !empty($qr->status) ? $qr->status : 'Pending',
                    'resolve_remarks'       => $qr->resolve_remarks ?? '',
                    'resolve_media'         => $this->_format_bom3_media_list($qr->resolve_media ?? ''),
                    'resolved_by'           => !empty($qr->resolved_by) ? (int)$qr->resolved_by : null,
                    'resolved_by_name'      => $qr->resolved_by_name ?? '',
                    'resolved_at'           => $qr->resolved_at ?? null,
                    'active_redispatch_id'  => $rd_id_val,
                    'linked_redispatch'     => $linked_rd,
                    'comments'              => $comments_by_qid[$q_id_int] ?? [],
                    'uploaded_by'           => !empty($qr->uploaded_by) ? (int)$qr->uploaded_by : null,
                    'uploaded_by_name'      => !empty($qr->uploaded_by_name) ? $qr->uploaded_by_name : 'Staff',
                    'file_name'             => $qr->file_name ?? '',
                    'file_url'              => $q_file_url,
                    'created_date'          => $qr->created_date ?? '',
                    'updated_date'          => $qr->updated_date ?? '',
                ];
                $queries_by_bom3[(int)$qr->bom3_dispatch_id][] = $q_formatted;
                $queries_list[] = $q_formatted;
            }
        }

        foreach ($raw_dispatches as $row) {
            $did = (int)$row->id;
            $norm_status = $this->_normalize_bom3_status($row->status);
            $pending_short = isset($pend_counts[$did]) ? $pend_counts[$did]['pending'] : 0;
            $total_short   = isset($pend_counts[$did]) ? $pend_counts[$did]['total']   : 0;

            $summary['total_dispatches']++;
            if ($norm_status === 'Pending') {
                $summary['pending_verify']++;
            } elseif ($norm_status === 'Factory Dispatched') {
                $summary['factory_dispatched']++;
            } elseif ($norm_status === 'Field Dispatched') {
                $summary['field_dispatched']++;
            } elseif ($norm_status === 'Received') {
                $summary['received']++;
            } elseif ($norm_status === 'Rejected') {
                $summary['rejected']++;
            }

            if (!$can_view_dispatches) {
                continue;
            }

            $pdf_path = !empty($row->pdf_file) ? ltrim((string)$row->pdf_file, '/') : '';
            $pdf_ext  = $pdf_path !== '' ? strtolower(pathinfo($pdf_path, PATHINFO_EXTENSION)) : '';

            $dispatches[] = [
                'id'                      => $did,
                'client_id'               => (int)$row->client_id,
                'client_sr_id'            => (string)($row->client_sr_id ?? ''),
                'client_name'             => (string)($row->client_name ?? ''),
                'client_city'             => (string)($row->client_city ?? ''),
                'client_region'           => (string)($row->client_region ?? '-'),
                'client_address'          => format_client_full_address($row, 'client_'),
                'project_manager'         => $dispatch_team_map[(int)$row->client_id]['project_manager'] ?? '',
                'bom_id'                  => !empty($row->bom_id) ? (int)$row->bom_id : null,
                'parent_query_id'         => !empty($row->parent_query_id) ? (int)$row->parent_query_id : null,
                'parent_query_code'       => !empty($row->parent_query_id) ? $this->_format_bom3_query_code((int)$row->parent_query_id) : '',
                'bom_file_name'           => $row->bom_file_name ?? null,
                'bom_type'                => $row->bom_type ?? null,
                'file_name'               => (string)($row->file_name ?? ''),
                'pdf_file'                => $pdf_path !== '' ? $pdf_path : null,
                'pdf_file_url'            => $pdf_path !== '' ? base_url($pdf_path) : null,
                'pdf_file_ext'            => $pdf_ext !== '' ? $pdf_ext : null,
                'pdf_is_image'            => in_array($pdf_ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true),
                'no_of_box'               => (string)($row->no_of_box ?? ''),
                'box_photos'              => $this->_format_bom3_media_list($row->box_photos ?? ''),
                'status'                  => $norm_status,
                'raw_status'              => (string)($row->status ?? ''),
                'uploaded_by'             => !empty($row->uploaded_by) ? (int)$row->uploaded_by : null,
                'uploaded_by_name'        => $row->uploaded_by_name ?? null,
                'created_at'              => $row->created_at ?? null,
                'updated_at'              => $row->updated_at ?? null,
                'factory_verified_by'     => !empty($row->factory_verified_by) ? (int)$row->factory_verified_by : null,
                'factory_verified_by_name'=> $row->factory_verified_by_name ?? null,
                'factory_verified_at'     => $row->factory_verified_at ?? null,
                'factory_remark'          => $row->factory_remark ?? null,
                'factory_reject_media'    => $this->_format_bom3_media_list($row->factory_reject_media ?? ''),
                'field_dispatched_by'     => !empty($row->field_dispatched_by) ? (int)$row->field_dispatched_by : null,
                'field_dispatched_by_name'=> $row->field_dispatched_by_name ?? null,
                'field_dispatched_at'     => $row->field_dispatched_at ?? null,
                'field_remark'            => $row->field_remark ?? null,
                'field_photos'            => $this->_format_bom3_media_list($row->field_photos ?? ''),
                'received_by'             => !empty($row->received_by) ? (int)$row->received_by : null,
                'received_by_name'        => $row->received_by_name ?? null,
                'received_at'             => $row->received_at ?? null,
                'received_remark'         => $row->received_remark ?? null,
                'pending_short_count'     => $pending_short,
                'total_short_count'       => $total_short,
                'queries'                 => isset($queries_by_bom3[$did]) ? $queries_by_bom3[$did] : [],
                'total_queries'           => isset($queries_by_bom3[$did]) ? count($queries_by_bom3[$did]) : 0,
            ];
        }

        // Load Short Material Item List (Step 5) strictly when user is Admin or has bom3_display_pendency_list
        $pendency_list = [];
        if ($perms['is_admin'] || $perms['step5_short_material_list']) {
            $this->db->select("
                pi.*,
                b.file_name as dispatch_file_name,
                b.no_of_box as dispatch_no_of_box,
                b.status as dispatch_status,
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
                u1.fullname as reported_by_name,
                u2.fullname as resolved_by_name
            ", false)
                ->from('tbl_bom3_pendency_items pi')
                ->join('tbl_bom3_dispatch b', 'b.id = pi.bom3_dispatch_id', 'left')
                ->join('tbl_client c', 'c.client_id = pi.client_id', 'inner')
                ->join('tbl_account_details u1', 'u1.user_id = pi.reported_by', 'left')
                ->join('tbl_account_details u2', 'u2.user_id = pi.resolved_by', 'left');
            if ($client_id > 0) {
                $this->db->where('pi.client_id', $client_id);
            } elseif (is_array($accessible_ids)) {
                $this->db->where_in('pi.client_id', $accessible_ids);
            }
            if ($search !== '') {
                $this->db->group_start();
                $this->db->like('pi.item_name', $search);
                $this->db->or_like('pi.qty', $search);
                $this->db->or_like('b.file_name', $search);
                $this->db->or_like('c.client_sr_id', $search);
                $this->db->or_like('c.name', $search);
                $this->db->group_end();
            }
            $this->db->order_by('pi.id', 'DESC');
            $pend_rows = $this->db->get()->result();
            $pend_team_map = !empty($pend_rows)
                ? get_clients_assigned_pm_supervisor_map(array_column($pend_rows, 'client_id'))
                : [];
            foreach ($pend_rows as $pr) {
                $summary['short_material_total']++;
                if (($pr->status ?? 'Pending') === 'Pending') {
                    $summary['short_material_open']++;
                }
                $pendency_list[] = [
                    'id'                 => (int)$pr->id,
                    'bom3_dispatch_id'   => (int)$pr->bom3_dispatch_id,
                    'client_id'          => (int)$pr->client_id,
                    'client_sr_id'       => (string)($pr->client_sr_id ?? ''),
                    'client_name'        => (string)($pr->client_name ?? ''),
                    'client_address'     => format_client_full_address($pr, 'client_'),
                    'project_manager'    => $pend_team_map[(int)$pr->client_id]['project_manager'] ?? '',
                    'dispatch_file_name' => (string)($pr->dispatch_file_name ?? ''),
                    'dispatch_no_of_box' => (string)($pr->dispatch_no_of_box ?? ''),
                    'dispatch_status'    => $this->_normalize_bom3_status($pr->dispatch_status ?? ''),
                    'item_name'          => (string)$pr->item_name,
                    'qty'                => (string)$pr->qty,
                    'remark'             => $pr->remark ?? null,
                    'status'             => (string)$pr->status,
                    'reported_by'        => !empty($pr->reported_by) ? (int)$pr->reported_by : null,
                    'reported_by_name'   => $pr->reported_by_name ?? null,
                    'reported_at'        => $pr->reported_at ?? null,
                    'resolved_by'        => !empty($pr->resolved_by) ? (int)$pr->resolved_by : null,
                    'resolved_by_name'   => $pr->resolved_by_name ?? null,
                    'resolved_at'        => $pr->resolved_at ?? null,
                ];
            }
        } else {
            // Compute short_material counts across visible pendencies even if Step 5 table isn't exposed
            foreach ($pend_counts as $pc) {
                $summary['short_material_open']  += $pc['pending'];
                $summary['short_material_total'] += $pc['total'];
            }
        }

        echo json_encode([
            'status'        => true,
            'permissions'   => $perms,
            'clients'       => $clients_list,
            'dispatches'    => $dispatches,
            'pendency_list' => $pendency_list,
            'queries_list'  => $queries_list,
            'summary'       => $summary,
        ]);
    }

    /**
     * Step 2: Async upload of Factory Rejection proof (image/video) with real progress support.
     * Endpoint: POST mobileapi/Client/bom3_upload_reject_media
     */
    public function bom3_upload_reject_media()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');

        $user = validate_api_token();
        if (empty($user) || empty($user->user_id)) {
            $this->output->set_status_header(401);
            echo json_encode(['status' => false, 'message' => 'Invalid API token']);
            return;
        }
        $user_id = (int)$user->user_id;

        $perms = $this->_get_bom3_permissions_for_user($user_id);
        if (empty($perms['step2_factory_verify'])) {
            $this->output->set_status_header(403);
            echo json_encode(['status' => false, 'message' => 'Permission denied for BOM 3 Accept / Verify (Step 2).']);
            return;
        }

        $client_id   = (int)$this->input->post('client_id', true);
        $dispatch_id = (int)$this->input->post('dispatch_id', true);
        if ($client_id <= 0 || $dispatch_id <= 0) {
            $this->output->set_status_header(400);
            echo json_encode(['status' => false, 'message' => 'Invalid client or dispatch record.']);
            return;
        }

        $accessible_ids = $this->_get_bom3_accessible_client_ids($user_id);
        if (is_array($accessible_ids) && !in_array($client_id, $accessible_ids, true)) {
            $this->output->set_status_header(403);
            echo json_encode(['status' => false, 'message' => 'Client access denied.']);
            return;
        }

        $this->_ensure_bom3_tables();
        $row = $this->db->where('id', $dispatch_id)->where('client_id', $client_id)->get('tbl_bom3_dispatch')->row();
        if (empty($row) || $row->status !== 'Pending') {
            $this->output->set_status_header(400);
            echo json_encode(['status' => false, 'message' => 'Only Pending dispatch files can be rejected.']);
            return;
        }

        $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'];
        $invalid_files = [];
        $uploaded = $this->_upload_bom3_files('reject_media', $allowed_exts, $invalid_files);
        if (!empty($invalid_files)) {
            $this->output->set_status_header(400);
            echo json_encode(['status' => false, 'message' => 'Invalid file type or upload error: ' . implode(', ', $invalid_files)]);
            return;
        }
        if (empty($uploaded)) {
            $this->output->set_status_header(400);
            echo json_encode(['status' => false, 'message' => 'Please select at least one image or video file to upload.']);
            return;
        }

        echo json_encode([
            'status'  => true,
            'files'   => $uploaded,
            'message' => count($uploaded) . ' file(s) uploaded successfully.',
        ]);
    }

    /**
     * Step 2: Factory Dispatcher Verification (Accept -> Factory Dispatched, Reject -> Rejected).
     * Endpoint: POST mobileapi/Client/bom3_factory_verify
     */
    public function bom3_factory_verify()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');

        $user = validate_api_token();
        if (empty($user) || empty($user->user_id)) {
            echo json_encode(['status' => false, 'message' => 'Invalid API token']);
            return;
        }
        $user_id = (int)$user->user_id;

        $perms = $this->_get_bom3_permissions_for_user($user_id);
        if (empty($perms['step2_factory_verify'])) {
            $this->output->set_status_header(403);
            echo json_encode(['status' => false, 'message' => 'Permission denied for BOM 3 Accept / Verify (Step 2).']);
            return;
        }

        $json = json_decode(file_get_contents('php://input'), true);
        if (!is_array($json)) {
            $json = [];
        }

        $client_id   = (int)($json['client_id']   ?? $this->input->post('client_id', true));
        $dispatch_id = (int)($json['dispatch_id'] ?? $this->input->post('dispatch_id', true));
        $action_type = trim((string)($json['action_type'] ?? $this->input->post('action_type', true)));
        $remark      = trim((string)($json['factory_remark'] ?? $this->input->post('factory_remark', true)));

        if ($client_id <= 0 || $dispatch_id <= 0) {
            echo json_encode(['status' => false, 'message' => 'Invalid client or dispatch ID.']);
            return;
        }

        $accessible_ids = $this->_get_bom3_accessible_client_ids($user_id);
        if (is_array($accessible_ids) && !in_array($client_id, $accessible_ids, true)) {
            $this->output->set_status_header(403);
            echo json_encode(['status' => false, 'message' => 'Client access denied.']);
            return;
        }

        $this->_ensure_bom3_tables();
        $row = $this->db->where('id', $dispatch_id)->where('client_id', $client_id)->get('tbl_bom3_dispatch')->row();
        if (empty($row) || $row->status !== 'Pending') {
            echo json_encode(['status' => false, 'message' => 'Rejected or already processed files cannot be accepted or re-verified. Please upload a new dispatch file from CRM.']);
            return;
        }

        $reject_media_clean = [];
        if ($action_type === 'accept') {
            $new_status = 'Factory Dispatched';
        } elseif ($action_type === 'reject') {
            if ($remark === '') {
                echo json_encode(['status' => false, 'message' => 'Please enter rejection remark.']);
                return;
            }
            $raw_media = $json['factory_reject_media'] ?? $this->input->post('factory_reject_media', false);
            $raw_media_json = is_array($raw_media) ? json_encode($raw_media) : (string)$raw_media;
            $reject_media_clean = $this->_validate_bom3_uploaded_media_json($raw_media_json);

            if (empty($reject_media_clean) && !empty($_FILES['reject_media']['name'])) {
                $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'];
                $invalid_files = [];
                $reject_media_clean = $this->_upload_bom3_files('reject_media', $allowed_exts, $invalid_files);
                if (!empty($invalid_files)) {
                    echo json_encode(['status' => false, 'message' => 'Invalid rejection media file: ' . implode(', ', $invalid_files)]);
                    return;
                }
            }

            if (empty($reject_media_clean)) {
                echo json_encode(['status' => false, 'message' => 'Please upload at least one image or video file and wait for upload to complete before rejecting.']);
                return;
            }
            $new_status = 'Rejected';
        } else {
            echo json_encode(['status' => false, 'message' => 'Invalid factory verification action.']);
            return;
        }

        $now = date('Y-m-d H:i:s');
        $this->db->where('id', $dispatch_id)->update('tbl_bom3_dispatch', [
            'status'               => $new_status,
            'factory_verified_by'  => $user_id,
            'factory_verified_at'  => $now,
            'factory_remark'       => $remark !== '' ? $remark : null,
            'factory_reject_media' => !empty($reject_media_clean) ? json_encode($reject_media_clean) : null,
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
                    $user_id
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
                    $user_id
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
                $user_id
            );
        } else {
            $this->_send_dispatch_module_notifications(
                $client_id,
                'BOM 3 Dispatch Rejected',
                'BOM 3 Dispatch "' . ($row->file_name ?? 'File') . '" rejected by Factory for ' . $c_label . ': ' . $remark,
                'bom3',
                ['dispatch_bom3'],
                $extra_notify,
                $user_id
            );
        }

        echo json_encode([
            'status'     => true,
            'new_status' => $new_status,
            'message'    => ($action_type === 'accept')
                ? 'Verified & moved to Factory Dispatched.'
                : 'BOM 3 Dispatch file rejected with uploaded media proof.',
        ]);
    }

    /**
     * Step 3: Field Dispatch Verification (upload photos + remarks -> Field Dispatched).
     * Endpoint: POST mobileapi/Client/bom3_field_dispatch
     */
    public function bom3_field_dispatch()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');

        $user = validate_api_token();
        if (empty($user) || empty($user->user_id)) {
            echo json_encode(['status' => false, 'message' => 'Invalid API token']);
            return;
        }
        $user_id = (int)$user->user_id;

        $perms = $this->_get_bom3_permissions_for_user($user_id);
        if (empty($perms['step3_field_dispatch'])) {
            $this->output->set_status_header(403);
            echo json_encode(['status' => false, 'message' => 'Permission denied for BOM 3 Field Dispatch (Step 3).']);
            return;
        }

        $client_id    = (int)$this->input->post('client_id', true);
        $dispatch_id  = (int)$this->input->post('dispatch_id', true);
        $field_remark = trim((string)$this->input->post('field_remark', true));

        if ($client_id <= 0 || $dispatch_id <= 0) {
            echo json_encode(['status' => false, 'message' => 'Invalid client or dispatch ID.']);
            return;
        }

        $accessible_ids = $this->_get_bom3_accessible_client_ids($user_id);
        if (is_array($accessible_ids) && !in_array($client_id, $accessible_ids, true)) {
            $this->output->set_status_header(403);
            echo json_encode(['status' => false, 'message' => 'Client access denied.']);
            return;
        }

        $this->_ensure_bom3_tables();
        $row = $this->db->where('id', $dispatch_id)->where('client_id', $client_id)->get('tbl_bom3_dispatch')->row();
        if (empty($row) || $row->status !== 'Factory Dispatched') {
            echo json_encode(['status' => false, 'message' => 'Only Factory Dispatched items can undergo Field Dispatch check.']);
            return;
        }

        $invalid_photos = [];
        $field_photos = $this->_upload_bom3_files('field_photos', ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'], $invalid_photos);
        if (!empty($invalid_photos)) {
            echo json_encode(['status' => false, 'message' => 'Invalid field photo/video(s): ' . implode(', ', $invalid_photos)]);
            return;
        }
        if (empty($field_photos)) {
            echo json_encode(['status' => false, 'message' => 'Please upload at least one Field Dispatch check photo or video.']);
            return;
        }

        $now = date('Y-m-d H:i:s');
        $this->db->where('id', $dispatch_id)->update('tbl_bom3_dispatch', [
            'status'              => 'Field Dispatched',
            'field_photos'        => json_encode($field_photos),
            'field_remark'        => $field_remark !== '' ? $field_remark : null,
            'field_dispatched_by' => $user_id,
            'field_dispatched_at' => $now,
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
                'Re-Dispatch passed Step 3 (Field Dispatch Check)' . ($field_remark !== '' ? ': ' . $field_remark : '.'),
                'Field Dispatched',
                $field_photos,
                $user_id
            );
        }

        $c_row = $this->db->select('client_sr_id, name')->where('client_id', $client_id)->get('tbl_client')->row();
        $c_label = trim((string)($c_row->name ?? 'Client')) . (!empty($c_row->client_sr_id) ? ' (' . $c_row->client_sr_id . ')' : '');
        $this->_send_dispatch_module_notifications(
            $client_id,
            'BOM 3 Field Dispatched',
            'BOM 3 Dispatch "' . ($row->file_name ?? 'File') . '" marked Field Dispatched for ' . $c_label . ($field_remark !== '' ? ': ' . $field_remark : '.'),
            'bom3',
            ['bom3_report_pendency'],
            $extra_notify,
            $user_id
        );

        echo json_encode([
            'status'  => true,
            'message' => 'Field Dispatch check completed successfully.',
        ]);
    }

    /**
     * Step 4A: Site Receiving - Mark Received (All OK -> Received).
     * Endpoint: POST mobileapi/Client/bom3_mark_received
     */
    public function bom3_mark_received()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');

        $user = validate_api_token();
        if (empty($user) || empty($user->user_id)) {
            echo json_encode(['status' => false, 'message' => 'Invalid API token']);
            return;
        }
        $user_id = (int)$user->user_id;

        $perms = $this->_get_bom3_permissions_for_user($user_id);
        if (empty($perms['step4_short_material'])) {
            $this->output->set_status_header(403);
            echo json_encode(['status' => false, 'message' => 'Permission denied for BOM 3 Site Receiving / Short Material Request (Step 4).']);
            return;
        }

        $json = json_decode(file_get_contents('php://input'), true);
        if (!is_array($json)) {
            $json = [];
        }

        $client_id       = (int)($json['client_id'] ?? $this->input->post('client_id', true));
        $dispatch_id     = (int)($json['dispatch_id'] ?? $this->input->post('dispatch_id', true));
        $received_remark = trim((string)($json['received_remark'] ?? $this->input->post('received_remark', true)));

        if ($client_id <= 0 || $dispatch_id <= 0) {
            echo json_encode(['status' => false, 'message' => 'Invalid client or dispatch ID.']);
            return;
        }

        $accessible_ids = $this->_get_bom3_accessible_client_ids($user_id);
        if (is_array($accessible_ids) && !in_array($client_id, $accessible_ids, true)) {
            $this->output->set_status_header(403);
            echo json_encode(['status' => false, 'message' => 'Client access denied.']);
            return;
        }

        $this->_ensure_bom3_tables();
        $row = $this->db->where('id', $dispatch_id)->where('client_id', $client_id)->get('tbl_bom3_dispatch')->row();
        if (empty($row) || $row->status !== 'Field Dispatched') {
            echo json_encode(['status' => false, 'message' => 'Only Field Dispatched records can be marked as Received.']);
            return;
        }

        $now = date('Y-m-d H:i:s');
        $this->db->where('id', $dispatch_id)->update('tbl_bom3_dispatch', [
            'status'          => 'Received',
            'received_by'     => $user_id,
            'received_at'     => $now,
            'received_remark' => $received_remark !== '' ? $received_remark : null,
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
                'Re-Dispatch marked Received at site' . ($received_remark !== '' ? ' (' . $received_remark . ')' : '') . '. Ready for Final Resolve with comments.',
                'Re-Dispatch Received',
                [],
                $user_id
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
            $user_id
        );

        echo json_encode([
            'status'  => true,
            'message' => 'Material marked as Received (All OK).',
        ]);
    }

    /**
     * Step 4B: Submit Short Material Request with multiple Item + Qty rows.
     * Endpoint: POST mobileapi/Client/bom3_report_pendency
     */
    public function bom3_report_pendency()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');

        $user = validate_api_token();
        if (empty($user) || empty($user->user_id)) {
            echo json_encode(['status' => false, 'message' => 'Invalid API token']);
            return;
        }
        $user_id = (int)$user->user_id;

        $perms = $this->_get_bom3_permissions_for_user($user_id);
        if (empty($perms['step4_short_material'])) {
            $this->output->set_status_header(403);
            echo json_encode(['status' => false, 'message' => 'Permission denied for Short Material Request (Step 4).']);
            return;
        }

        $json = json_decode(file_get_contents('php://input'), true);
        if (!is_array($json)) {
            $json = [];
        }

        $client_id   = (int)($json['client_id'] ?? $this->input->post('client_id', true));
        $dispatch_id = (int)($json['dispatch_id'] ?? $this->input->post('dispatch_id', true));
        $remark      = trim((string)($json['received_remark'] ?? $json['remark'] ?? $this->input->post('received_remark', true) ?? ''));

        if ($client_id <= 0 || $dispatch_id <= 0) {
            echo json_encode(['status' => false, 'message' => 'Invalid client or dispatch ID.']);
            return;
        }

        $accessible_ids = $this->_get_bom3_accessible_client_ids($user_id);
        if (is_array($accessible_ids) && !in_array($client_id, $accessible_ids, true)) {
            $this->output->set_status_header(403);
            echo json_encode(['status' => false, 'message' => 'Client access denied.']);
            return;
        }

        $this->_ensure_bom3_tables();
        $row = $this->db->where('id', $dispatch_id)->where('client_id', $client_id)->get('tbl_bom3_dispatch')->row();
        if (empty($row) || !in_array($row->status, ['Field Dispatched', 'Received', 'Short Material Request', 'Pendency Reported'], true)) {
            echo json_encode(['status' => false, 'message' => 'Short Material Request can only be submitted after Field Dispatch.']);
            return;
        }

        $items_to_insert = [];
        $now = date('Y-m-d H:i:s');

        if (!empty($json['items']) && is_array($json['items'])) {
            foreach ($json['items'] as $it) {
                $name = trim((string)($it['item_name'] ?? ''));
                $qty  = trim((string)($it['qty'] ?? ''));
                $item_remark = trim((string)($it['remark'] ?? ''));
                if ($name !== '' && $qty !== '') {
                    $items_to_insert[] = [
                        'bom3_dispatch_id' => $dispatch_id,
                        'client_id'        => $client_id,
                        'item_name'        => $name,
                        'qty'              => $qty,
                        'remark'           => $item_remark !== '' ? $item_remark : ($remark !== '' ? $remark : null),
                        'status'           => 'Pending',
                        'reported_by'      => $user_id,
                        'reported_at'      => $now,
                    ];
                }
            }
        } else {
            $item_names = $this->input->post('item_name', true);
            $qtys       = $this->input->post('qty', true);
            if (is_array($item_names)) {
                foreach ($item_names as $idx => $raw_name) {
                    $name = trim((string)$raw_name);
                    $qty  = isset($qtys[$idx]) ? trim((string)$qtys[$idx]) : '';
                    if ($name !== '' && $qty !== '') {
                        $items_to_insert[] = [
                            'bom3_dispatch_id' => $dispatch_id,
                            'client_id'        => $client_id,
                            'item_name'        => $name,
                            'qty'              => $qty,
                            'remark'           => $remark !== '' ? $remark : null,
                            'status'           => 'Pending',
                            'reported_by'      => $user_id,
                            'reported_at'      => $now,
                        ];
                    }
                }
            }
        }

        if (empty($items_to_insert)) {
            echo json_encode(['status' => false, 'message' => 'Please enter at least one Short Material Item and Qty.']);
            return;
        }

        $this->db->insert_batch('tbl_bom3_pendency_items', $items_to_insert);

        $update_data = [
            'status'      => 'Short Material Request',
            'received_by' => $user_id,
            'received_at' => $now,
            'updated_at'  => $now,
        ];
        if ($remark !== '') {
            $update_data['received_remark'] = $remark;
        }
        $this->db->where('id', $dispatch_id)->update('tbl_bom3_dispatch', $update_data);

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
                'Short Material Request submitted on Re-Dispatch (' . count($items_to_insert) . ' item(s)).' . ($remark !== '' ? ' Note: ' . $remark : ''),
                'Comment',
                [],
                $user_id
            );
        }

        $c_row = $this->db->select('client_sr_id, name')->where('client_id', $client_id)->get('tbl_client')->row();
        $c_label = trim((string)($c_row->name ?? 'Client')) . (!empty($c_row->client_sr_id) ? ' (' . $c_row->client_sr_id . ')' : '');
        $items_preview = implode(', ', array_slice(array_column($items_to_insert, 'item_name'), 0, 3));
        $this->_send_dispatch_module_notifications(
            $client_id,
            'BOM 3 Short Material Request',
            count($items_to_insert) . ' Short Material item(s) [' . $items_preview . '] requested for ' . $c_label . ' (' . ($row->file_name ?? 'BOM 3 File') . ').',
            'bom3',
            ['dispatch_bom3', 'bom3_display_pendency_list'],
            $extra_notify,
            $user_id
        );

        echo json_encode([
            'status'  => true,
            'count'   => count($items_to_insert),
            'message' => count($items_to_insert) . ' Short Material item(s) submitted successfully.',
        ]);
    }

    /**
     * Step 5: Mark a Short Material item as Resolved; restores parent status to Received when 0 remain.
     * Endpoint: POST mobileapi/Client/bom3_resolve_pendency
     */
    public function bom3_resolve_pendency()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');

        $user = validate_api_token();
        if (empty($user) || empty($user->user_id)) {
            echo json_encode(['status' => false, 'message' => 'Invalid API token']);
            return;
        }
        $user_id = (int)$user->user_id;

        $perms = $this->_get_bom3_permissions_for_user($user_id);
        if (empty($perms['can_resolve_short_material'])) {
            $this->output->set_status_header(403);
            echo json_encode(['status' => false, 'message' => 'Permission denied to resolve Short Material items.']);
            return;
        }

        $json = json_decode(file_get_contents('php://input'), true);
        if (!is_array($json)) {
            $json = [];
        }
        $pendency_id = (int)($json['pendency_id'] ?? $json['id'] ?? $this->input->post('pendency_id', true));
        if ($pendency_id <= 0) {
            echo json_encode(['status' => false, 'message' => 'Invalid Short Material item ID.']);
            return;
        }

        $this->_ensure_bom3_tables();
        $item = $this->db->where('id', $pendency_id)->get('tbl_bom3_pendency_items')->row();
        if (empty($item)) {
            echo json_encode(['status' => false, 'message' => 'Short Material item not found.']);
            return;
        }

        $accessible_ids = $this->_get_bom3_accessible_client_ids($user_id);
        if (is_array($accessible_ids) && !in_array((int)$item->client_id, $accessible_ids, true)) {
            $this->output->set_status_header(403);
            echo json_encode(['status' => false, 'message' => 'Client access denied.']);
            return;
        }

        if ($item->status === 'Resolved') {
            echo json_encode(['status' => true, 'message' => 'Short Material item is already Resolved.']);
            return;
        }

        $now = date('Y-m-d H:i:s');
        $this->db->where('id', $pendency_id)->update('tbl_bom3_pendency_items', [
            'status'      => 'Resolved',
            'resolved_by' => $user_id,
            'resolved_at' => $now,
        ]);

        $remaining = (int)$this->db->where('bom3_dispatch_id', (int)$item->bom3_dispatch_id)
            ->where('status', 'Pending')
            ->count_all_results('tbl_bom3_pendency_items');

        $parent = $this->db->where('id', (int)$item->bom3_dispatch_id)->get('tbl_bom3_dispatch')->row();
        if ($remaining === 0) {
            if (!empty($parent) && in_array($parent->status, ['Short Material Request', 'Pendency Reported'], true)) {
                $this->db->where('id', (int)$item->bom3_dispatch_id)->update('tbl_bom3_dispatch', [
                    'status'     => 'Received',
                    'updated_at' => $now,
                ]);
            }
            if (!empty($parent->parent_query_id)) {
                $pq_id  = (int)$parent->parent_query_id;
                $pq_row = $this->db->where('id', $pq_id)->get('tbl_bom3_dispatch_item_query')->row();
                if (!empty($pq_row) && $pq_row->status !== 'Resolved') {
                    $this->db->where('id', $pq_id)->update('tbl_bom3_dispatch_item_query', [
                        'status'               => 'Re-Dispatch Received',
                        'active_redispatch_id' => (int)$parent->id,
                        'updated_date'         => $now,
                    ]);
                }
                $this->_log_bom3_query_comment(
                    $pq_id,
                    (int)$item->client_id,
                    'All Short Material items resolved on Re-Dispatch (marked Received). Ready for Final Resolve with comments.',
                    'Re-Dispatch Received',
                    [],
                    $user_id
                );
            }
        }

        $extra_notify = !empty($item->reported_by) ? [(int)$item->reported_by] : [];
        if (!empty($parent->uploaded_by)) {
            $extra_notify[] = (int)$parent->uploaded_by;
        }
        $c_row = $this->db->select('client_sr_id, name')->where('client_id', (int)$item->client_id)->get('tbl_client')->row();
        $c_label = trim((string)($c_row->name ?? 'Client')) . (!empty($c_row->client_sr_id) ? ' (' . $c_row->client_sr_id . ')' : '');
        $this->_send_dispatch_module_notifications(
            (int)$item->client_id,
            'BOM 3 Short Material Resolved',
            'Short Material item "' . ($item->item_name ?? 'Item') . '" marked Resolved for ' . $c_label . ' (' . ($parent->file_name ?? 'BOM 3 File') . ').',
            'bom3',
            ['bom3_report_pendency'],
            $extra_notify,
            $user_id
        );

        echo json_encode([
            'status'            => true,
            'remaining_pending' => $remaining,
            'message'           => 'Short Material item marked as Resolved.',
        ]);
    }

    /**
     * API: Upload BOM 3 Item Query media (Image / Video / PDF) with XHR progress support
     * Endpoint: POST mobileapi/Client/bom3_upload_query_media
     */
    public function bom3_upload_query_media()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');

        $user = validate_api_token();
        if (empty($user) || empty($user->user_id)) {
            $this->output->set_status_header(401);
            echo json_encode(['status' => false, 'message' => 'Invalid API token']);
            return;
        }

        $logged_user_id = (int)$user->user_id;
        $perms = $this->_get_bom3_permissions_for_user($logged_user_id);
        if (empty($perms['step6_query'])) {
            $this->output->set_status_header(403);
            echo json_encode(['status' => false, 'message' => 'Permission denied. You do not have BOM 3 Raise Query permission.']);
            return;
        }

        $client_id = (int)$this->input->post('client_id', true);
        if ($client_id > 0) {
            $accessible_ids = $this->_get_bom3_accessible_client_ids($logged_user_id);
            if (is_array($accessible_ids) && !in_array($client_id, $accessible_ids, true)) {
                $this->output->set_status_header(403);
                echo json_encode(['status' => false, 'message' => 'You are not assigned to this client']);
                return;
            }
        }

        $error_msg = '';
        $uploaded = $this->_upload_dispatch_query_file('file', $error_msg);
        if (empty($uploaded)) {
            $this->output->set_status_header(400);
            echo json_encode(['status' => false, 'message' => $error_msg !== '' ? $error_msg : 'Upload failed.']);
            return;
        }

        echo json_encode(array_merge([
            'status'  => true,
            'message' => 'File uploaded & processed successfully.',
        ], $uploaded));
    }

    /**
     * Validate and normalize one BOM 3 Query payload entry for mobile API.
     */
    private function _prepare_mobile_bom3_query_entry(array $entry, $allow_direct_file = false, &$error_msg = '')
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
                $error_msg = 'Please enter Box No, Received Size, and Required Size.';
                return null;
            }
            $save_box_no        = $box_no;
            $save_received_size = $received_size;
            $save_required_size = $required_size;
        } elseif ($query_type === 'Validation Error / Additional Requirement') {
            if ($box_no_or_area === '' || $reason_req === '' || $required_size === '') {
                $error_msg = 'Please enter Box No or Area, Reason of Requirement, and Required Size.';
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
            $error_msg = 'File upload is mandatory. Please upload an image, video, or PDF before submitting.';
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
     * API: Raise one or multiple structured BOM 3 Item Queries with mandatory file proof
     * Endpoint: POST mobileapi/Client/bom3_add_query
     */
    public function bom3_add_query()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');

        $user = validate_api_token();
        if (empty($user) || empty($user->user_id)) {
            $this->output->set_status_header(401);
            echo json_encode(['status' => false, 'message' => 'Invalid API token']);
            return;
        }

        $logged_user_id = (int)$user->user_id;
        $perms = $this->_get_bom3_permissions_for_user($logged_user_id);
        if (empty($perms['step6_query'])) {
            $this->output->set_status_header(403);
            echo json_encode(['status' => false, 'message' => 'Permission denied. You do not have BOM 3 Raise Query permission.']);
            return;
        }

        $raw_input = file_get_contents('php://input');
        $json = json_decode($raw_input, true);
        if (!is_array($json)) {
            $json = [];
        }

        $dispatch_id = (int)($json['bom3_dispatch_id'] ?? $json['dispatch_id'] ?? $this->input->post('bom3_dispatch_id', true) ?? $this->input->post('dispatch_id', true));
        $client_id   = (int)($json['client_id'] ?? $this->input->post('client_id', true));

        if ($dispatch_id <= 0 || $client_id <= 0) {
            echo json_encode(['status' => false, 'message' => 'Invalid bom3_dispatch_id or client_id.']);
            return;
        }

        $accessible_ids = $this->_get_bom3_accessible_client_ids($logged_user_id);
        if (is_array($accessible_ids) && !in_array($client_id, $accessible_ids, true)) {
            $this->output->set_status_header(403);
            echo json_encode(['status' => false, 'message' => 'You are not assigned to this client']);
            return;
        }

        $this->_ensure_bom3_tables();

        $dispatch_row = $this->db->where('id', $dispatch_id)->where('client_id', $client_id)->get('tbl_bom3_dispatch')->row();
        if (empty($dispatch_row) || !in_array($dispatch_row->status, ['Field Dispatched', 'Received', 'Short Material Request', 'Pendency Reported'], true)) {
            echo json_encode(['status' => false, 'message' => 'BOM 3 Item Query is only allowed after Field Dispatch.']);
            return;
        }

        $raw_queries = $json['queries'] ?? null;
        if (!is_array($raw_queries)) {
            $posted_qjson = trim((string)$this->input->post('queries_json', false));
            if ($posted_qjson !== '') {
                $raw_queries = json_decode($posted_qjson, true);
            }
        }

        $prepared_rows = [];
        if (is_array($raw_queries)) {
            if (empty($raw_queries)) {
                echo json_encode(['status' => false, 'message' => 'Please add and save at least one valid query before submitting.']);
                return;
            }
            foreach ($raw_queries as $idx => $entry) {
                if (!is_array($entry)) {
                    echo json_encode(['status' => false, 'message' => 'Invalid query entry #' . ($idx + 1) . '.']);
                    return;
                }
                $err = '';
                $clean = $this->_prepare_mobile_bom3_query_entry($entry, false, $err);
                if (empty($clean)) {
                    echo json_encode(['status' => false, 'message' => 'Query #' . ($idx + 1) . ': ' . $err]);
                    return;
                }
                $prepared_rows[] = $clean;
            }
        } else {
            $single_entry = [
                'query_type'            => $json['query_type'] ?? $this->input->post('query_type', true),
                'remarks'               => $json['remarks'] ?? $this->input->post('remarks', true),
                'box_no'                => $json['box_no'] ?? $this->input->post('box_no', true),
                'box_no_or_area'        => $json['box_no_or_area'] ?? $this->input->post('box_no_or_area', true),
                'received_size'         => $json['received_size'] ?? $this->input->post('received_size', true),
                'required_size'         => $json['required_size'] ?? $this->input->post('required_size', true),
                'reason_of_requirement' => $json['reason_of_requirement'] ?? $this->input->post('reason_of_requirement', true),
                'uploaded_file_name'    => $json['uploaded_file_name'] ?? $this->input->post('uploaded_file_name', true),
            ];
            $err = '';
            $clean = $this->_prepare_mobile_bom3_query_entry($single_entry, true, $err);
            if (empty($clean)) {
                echo json_encode(['status' => false, 'message' => $err]);
                return;
            }
            $prepared_rows[] = $clean;
        }

        $now = date('Y-m-d H:i:s');
        $inserted_items = [];
        $uploader_acc = $this->db->select('fullname')->where('user_id', $logged_user_id)->get('tbl_account_details')->row();
        $uploader_name = !empty($uploader_acc->fullname) ? $uploader_acc->fullname : 'Staff';

        $this->db->trans_start();
        foreach ($prepared_rows as $row_data) {
            $insert_data = array_merge($row_data, [
                'bom3_dispatch_id' => $dispatch_id,
                'client_id'        => $client_id,
                'uploaded_by'      => $logged_user_id,
                'status'           => 'Pending',
                'created_date'     => $now,
                'updated_date'     => $now,
            ]);
            $this->db->insert('tbl_bom3_dispatch_item_query', $insert_data);
            $new_id = (int)$this->db->insert_id();
            $qcode  = $new_id > 0 ? $this->_format_bom3_query_code($new_id) : '';
            if ($new_id > 0) {
                $this->db->where('id', $new_id)->update('tbl_bom3_dispatch_item_query', ['query_code' => $qcode]);
            }
            $ext = strtolower(pathinfo($row_data['file_name'], PATHINFO_EXTENSION));
            $inserted_items[] = [
                'id'                    => $new_id,
                'query_code'            => $qcode,
                'bom3_dispatch_id'      => $dispatch_id,
                'client_id'             => $client_id,
                'query_type'            => $row_data['query_type'],
                'box_no'                => $row_data['box_no'],
                'received_size'         => $row_data['received_size'],
                'required_size'         => $row_data['required_size'],
                'reason_of_requirement' => $row_data['reason_of_requirement'],
                'remarks'               => $row_data['remarks'],
                'file_name'             => $row_data['file_name'],
                'file_url'              => base_url('uploads/' . $row_data['file_name']),
                'is_image'              => in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true),
                'is_video'              => in_array($ext, ['mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'], true),
                'status'                => 'Pending',
                'comments'              => [],
                'linked_redispatch'     => null,
                'uploaded_by'           => $logged_user_id,
                'uploaded_by_name'      => $uploader_name,
                'created_date'          => $now,
            ];
        }
        $this->db->trans_complete();

        if ($this->db->trans_status() === FALSE || empty($inserted_items)) {
            echo json_encode(['status' => false, 'message' => 'Failed to save BOM 3 queries.']);
            return;
        }

        $inserted_count = count($inserted_items);
        $created_codes  = array_values(array_filter(array_column($inserted_items, 'query_code')));
        $codes_prefix   = !empty($created_codes) ? ('[' . implode(', ', $created_codes) . '] ') : '';
        $client_row     = $this->db->select('client_sr_id, name')->where('client_id', $client_id)->get('tbl_client')->row();
        $clientName     = trim((string)($client_row->name ?? 'Client')) . (!empty($client_row->client_sr_id) ? ' (' . $client_row->client_sr_id . ')' : '');
        $types_summary  = implode(', ', array_unique(array_column($prepared_rows, 'query_type')));
        $message        = ($inserted_count > 1)
            ? ($codes_prefix . $inserted_count . ' BOM 3 Queries [' . $types_summary . '] for ' . $clientName . ' (' . ($dispatch_row->file_name ?? 'BOM 3 File') . ') have been raised')
            : ($codes_prefix . '[' . $types_summary . '] BOM 3 Query for ' . $clientName . ' (' . ($dispatch_row->file_name ?? 'BOM 3 File') . ') has been raised');

        $this->_send_dispatch_module_notifications(
            $client_id,
            'BOM 3 Item Query Raised',
            $message,
            'bom3',
            ['bom3_dispatch_query_resolve'],
            !empty($dispatch_row->uploaded_by) ? [(int)$dispatch_row->uploaded_by] : [],
            $logged_user_id
        );

        echo json_encode([
            'status'         => true,
            'inserted_count' => $inserted_count,
            'message'        => $inserted_count > 1 ? ($inserted_count . ' BOM 3 Queries raised successfully.') : 'BOM 3 Query raised successfully.',
            'data'           => $inserted_count === 1 ? $inserted_items[0] : $inserted_items,
            'items'          => $inserted_items,
        ]);
    }

    /**
     * API: Upload resolution proof media (image/video/PDF) for a BOM 3 Item Query
     * Endpoint: POST mobileapi/Client/bom3_upload_query_resolve_media
     */
    public function bom3_upload_query_resolve_media()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');

        $user = validate_api_token();
        if (empty($user) || empty($user->user_id)) {
            $this->output->set_status_header(401);
            echo json_encode(['status' => false, 'message' => 'Invalid API token']);
            return;
        }

        $user_id = (int)$user->user_id;
        $perms = $this->_get_bom3_permissions_for_user($user_id);
        if (empty($perms['step6_query']) && empty($perms['step7_resolve_query'])) {
            $this->output->set_status_header(403);
            echo json_encode(['status' => false, 'message' => 'Permission denied to upload BOM 3 Query / Resolution media.']);
            return;
        }

        $client_id = (int)$this->input->post('client_id', true);
        $query_id  = (int)$this->input->post('query_id', true);
        if ($client_id <= 0 || $query_id <= 0) {
            $this->output->set_status_header(400);
            echo json_encode(['status' => false, 'message' => 'Invalid client_id or query_id.']);
            return;
        }

        $accessible_ids = $this->_get_bom3_accessible_client_ids($user_id);
        if (is_array($accessible_ids) && !in_array($client_id, $accessible_ids, true)) {
            $this->output->set_status_header(403);
            echo json_encode(['status' => false, 'message' => 'Client access denied.']);
            return;
        }

        $this->_ensure_bom3_tables();
        $row = $this->db->where('id', $query_id)->where('client_id', $client_id)->get('tbl_bom3_dispatch_item_query')->row();
        if (empty($row)) {
            $this->output->set_status_header(404);
            echo json_encode(['status' => false, 'message' => 'BOM 3 item query not found.']);
            return;
        }
        if (!empty($row->status) && $row->status === 'Resolved') {
            $this->output->set_status_header(400);
            echo json_encode(['status' => false, 'message' => 'This item query is already Resolved and is locked.']);
            return;
        }

        $allowed_exts  = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'];
        $invalid_files = [];
        $uploaded = $this->_upload_dir_media_files('step_media', 'bom3_dispatch', 'bom3_qresolve', $allowed_exts, $invalid_files);
        if (!empty($invalid_files)) {
            $this->output->set_status_header(400);
            echo json_encode(['status' => false, 'message' => 'Invalid file type or upload error: ' . implode(', ', $invalid_files)]);
            return;
        }
        if (empty($uploaded)) {
            $this->output->set_status_header(400);
            echo json_encode(['status' => false, 'message' => 'Please select at least one image, video, or PDF file to upload.']);
            return;
        }

        echo json_encode([
            'status'  => true,
            'files'   => $this->_format_bom3_media_list(json_encode($uploaded)),
            'message' => count($uploaded) . ' resolution file(s) uploaded successfully.',
        ]);
    }

    /**
     * API: Resolve a raised BOM 3 Item Query with remarks and optional proof media
     * Endpoint: POST mobileapi/Client/bom3_resolve_query
     */
    public function bom3_upload_step_media()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');

        $user = validate_api_token();
        if (empty($user) || empty($user->user_id)) {
            $this->output->set_status_header(401);
            echo json_encode(['status' => false, 'message' => 'Invalid API token']);
            return;
        }
        $user_id = (int)$user->user_id;

        $perms = $this->_get_bom3_permissions_for_user($user_id);
        if (empty($perms['step1_upload'])) {
            $this->output->set_status_header(403);
            echo json_encode(['status' => false, 'message' => 'Permission denied for BOM 3 Step 1 upload.']);
            return;
        }

        $client_id = (int)$this->input->post('client_id', true);
        if ($client_id > 0) {
            $accessible_ids = $this->_get_bom3_accessible_client_ids($user_id);
            if (is_array($accessible_ids) && !in_array($client_id, $accessible_ids, true)) {
                $this->output->set_status_header(403);
                echo json_encode(['status' => false, 'message' => 'Client access denied.']);
                return;
            }
        }

        $allowed_exts  = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'];
        $invalid_files = [];
        $uploaded = $this->_upload_dir_media_files('step_media', 'bom3_dispatch', 'bom3_step', $allowed_exts, $invalid_files);
        if (!empty($invalid_files)) {
            $this->output->set_status_header(400);
            echo json_encode(['status' => false, 'message' => 'Invalid file type or upload error: ' . implode(', ', $invalid_files)]);
            return;
        }
        if (empty($uploaded)) {
            $this->output->set_status_header(400);
            echo json_encode(['status' => false, 'message' => 'Please select at least one image, video, or PDF file to upload.']);
            return;
        }

        echo json_encode([
            'status'  => true,
            'files'   => $this->_format_bom3_media_list(json_encode($uploaded)),
            'message' => count($uploaded) . ' file(s) uploaded successfully.',
        ]);
    }

    public function bom3_add_query_comment()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');

        $user = validate_api_token();
        if (empty($user) || empty($user->user_id)) {
            $this->output->set_status_header(401);
            echo json_encode(['status' => false, 'message' => 'Invalid API token']);
            return;
        }
        $user_id = (int)$user->user_id;

        $json = json_decode(file_get_contents('php://input'), true);
        if (!is_array($json)) {
            $json = [];
        }

        $query_id     = (int)($json['query_id'] ?? $this->input->post('query_id', true));
        $client_id    = (int)($json['client_id'] ?? $this->input->post('client_id', true));
        $comment_text = trim((string)($json['comment_text'] ?? $this->input->post('comment_text', true)));
        $raw_media    = $json['comment_media'] ?? $this->input->post('comment_media', false);
        if (is_array($raw_media)) {
            $raw_media = json_encode($raw_media);
        }

        if ($query_id <= 0 || $client_id <= 0 || $comment_text === '') {
            echo json_encode(['status' => false, 'message' => 'Please enter a valid query ID, client ID, and comment.']);
            return;
        }

        $perms = $this->_get_bom3_permissions_for_user($user_id);
        if (empty($perms['step6_query']) && empty($perms['step7_resolve_query'])) {
            $this->output->set_status_header(403);
            echo json_encode(['status' => false, 'message' => 'Permission denied to comment on BOM 3 queries.']);
            return;
        }

        $accessible_ids = $this->_get_bom3_accessible_client_ids($user_id);
        if (is_array($accessible_ids) && !in_array($client_id, $accessible_ids, true)) {
            $this->output->set_status_header(403);
            echo json_encode(['status' => false, 'message' => 'Client access denied.']);
            return;
        }

        $this->_ensure_bom3_tables();
        $query_row = $this->db->where('id', $query_id)->where('client_id', $client_id)->get('tbl_bom3_dispatch_item_query')->row();
        if (empty($query_row)) {
            echo json_encode(['status' => false, 'message' => 'BOM 3 item query record not found.']);
            return;
        }
        if (!empty($query_row->status) && $query_row->status === 'Resolved') {
            echo json_encode(['status' => false, 'message' => 'This BOM 3 query is already Final Resolved and locked.']);
            return;
        }

        $media_clean = $this->_validate_dir_media_json($raw_media, 'bom3_dispatch');
        $cmt_id = $this->_log_bom3_query_comment($query_id, $client_id, $comment_text, 'Comment', $media_clean, $user_id);
        $this->db->where('id', $query_id)->update('tbl_bom3_dispatch_item_query', ['updated_date' => date('Y-m-d H:i:s')]);

        $qcode   = !empty($query_row->query_code) ? $query_row->query_code : $this->_format_bom3_query_code($query_id);
        $c_row   = $this->db->select('client_sr_id, name')->where('client_id', $client_id)->get('tbl_client')->row();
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

        echo json_encode([
            'status'     => true,
            'comment_id' => $cmt_id,
            'message'    => 'Comment added successfully.',
        ]);
    }

    public function bom3_create_query_redispatch()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');

        $user = validate_api_token();
        if (empty($user) || empty($user->user_id)) {
            $this->output->set_status_header(401);
            echo json_encode(['status' => false, 'message' => 'Invalid API token']);
            return;
        }
        $user_id = (int)$user->user_id;

        $json = json_decode(file_get_contents('php://input'), true);
        if (!is_array($json)) {
            $json = [];
        }

        $query_id  = (int)($json['query_id'] ?? $this->input->post('query_id', true));
        $client_id = (int)($json['client_id'] ?? $this->input->post('client_id', true));
        $no_of_box = trim((string)($json['no_of_box'] ?? $this->input->post('no_of_box', true) ?? '1'));
        if ($no_of_box === '') {
            $no_of_box = '1';
        }
        $raw_media = $json['upload_media'] ?? $json['box_photos'] ?? $this->input->post('upload_media', false);
        if (is_array($raw_media)) {
            $raw_media = json_encode($raw_media);
        }

        if ($query_id <= 0 || $client_id <= 0) {
            echo json_encode(['status' => false, 'message' => 'Invalid query or client ID.']);
            return;
        }

        $perms = $this->_get_bom3_permissions_for_user($user_id);
        if (empty($perms['step1_upload'])) {
            $this->output->set_status_header(403);
            echo json_encode(['status' => false, 'message' => 'Permission denied for BOM 3 Step 1 Upload.']);
            return;
        }

        $accessible_ids = $this->_get_bom3_accessible_client_ids($user_id);
        if (is_array($accessible_ids) && !in_array($client_id, $accessible_ids, true)) {
            $this->output->set_status_header(403);
            echo json_encode(['status' => false, 'message' => 'Client access denied.']);
            return;
        }

        $this->_ensure_bom3_tables();
        $query_row = $this->db->where('id', $query_id)->where('client_id', $client_id)->get('tbl_bom3_dispatch_item_query')->row();
        if (empty($query_row) || !in_array($query_row->status ?? '', ['Re-Dispatch Required', 'Re-Dispatch Received'], true)) {
            echo json_encode(['status' => false, 'message' => 'Query must be in Re-Dispatch Required state before uploading Re-Dispatch.']);
            return;
        }

        $in_progress = $this->db
            ->where('parent_query_id', $query_id)
            ->where('client_id', $client_id)
            ->where_not_in('status', ['Rejected', 'Reject', 'Received'])
            ->get('tbl_bom3_dispatch')
            ->row();
        if (!empty($in_progress)) {
            echo json_encode(['status' => false, 'message' => 'An active Re-Dispatch for this BOM 3 query is already in progress.']);
            return;
        }

        $media_clean = $this->_validate_dir_media_json($raw_media, 'bom3_dispatch');
        if (empty($media_clean)) {
            echo json_encode(['status' => false, 'message' => 'Please upload at least one photo, video, or PDF for BOM 3 Re-Dispatch.']);
            return;
        }

        $orig_bom3 = !empty($query_row->bom3_dispatch_id)
            ? $this->db->select('bom_id')->where('id', (int)$query_row->bom3_dispatch_id)->get('tbl_bom3_dispatch')->row()
            : null;
        $bom_id = !empty($orig_bom3->bom_id) ? (int)$orig_bom3->bom_id : null;

        $pdf_file = null;
        $box_photos = [];
        foreach ($media_clean as $mf) {
            if ($pdf_file === null && in_array(strtolower(ltrim((string)($mf['ext'] ?? ''), '.')), ['pdf', 'jpg', 'jpeg', 'png'], true)) {
                $pdf_file = $mf['path'];
            } else {
                $box_photos[] = $mf;
            }
        }
        if ($pdf_file === null) {
            $pdf_file = $media_clean[0]['path'] ?? null;
        }

        $qcode = !empty($query_row->query_code) ? $query_row->query_code : $this->_format_bom3_query_code($query_id);
        $now   = date('Y-m-d H:i:s');
        $this->db->insert('tbl_bom3_dispatch', [
            'client_id'       => $client_id,
            'bom_id'          => $bom_id,
            'parent_query_id' => $query_id,
            'file_name'       => 'Re-Dispatch (' . $qcode . ')',
            'pdf_file'        => $pdf_file,
            'file_url'        => null,
            'no_of_box'       => $no_of_box,
            'box_photos'      => !empty($box_photos) ? json_encode($box_photos) : null,
            'status'          => 'Pending',
            'uploaded_by'     => $user_id,
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);
        $new_dispatch_id = (int)$this->db->insert_id();
        if ($new_dispatch_id <= 0) {
            echo json_encode(['status' => false, 'message' => 'Failed to create BOM 3 Re-Dispatch item.']);
            return;
        }

        $this->db->where('id', $query_id)->update('tbl_bom3_dispatch_item_query', [
            'status'               => 'Re-Dispatch Required',
            'active_redispatch_id' => $new_dispatch_id,
            'updated_date'         => $now,
        ]);
        $this->_log_bom3_query_comment(
            $query_id,
            $client_id,
            'Re-Dispatch (' . $qcode . ') uploaded in Step 1 (' . $no_of_box . ' packets) and queued for Factory Verification.',
            'Re-Dispatch Created',
            $media_clean,
            $user_id
        );

        $c_row   = $this->db->select('client_sr_id, name')->where('client_id', $client_id)->get('tbl_client')->row();
        $c_label = trim((string)($c_row->name ?? 'Client')) . (!empty($c_row->client_sr_id) ? ' (' . $c_row->client_sr_id . ')' : '');
        $this->_send_dispatch_module_notifications(
            $client_id,
            'BOM 3 Re-Dispatch Uploaded',
            '[' . $qcode . '] BOM 3 Re-Dispatch uploaded for ' . $c_label . '.',
            'bom3',
            ['dispatch_bom3_accept_verify'],
            !empty($query_row->uploaded_by) ? [(int)$query_row->uploaded_by] : [],
            $user_id
        );

        echo json_encode([
            'status'      => true,
            'dispatch_id' => $new_dispatch_id,
            'query_code'  => $qcode,
            'message'     => 'BOM 3 Re-Dispatch created for ' . $qcode . ' successfully.',
        ]);
    }

    /**
     * API: Resolve a raised BOM 3 Item Query (Final Resolve or Initiate Re-Dispatch)
     * Endpoint: POST mobileapi/Client/bom3_resolve_query
     */
    public function bom3_resolve_query()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');

        $user = validate_api_token();
        if (empty($user) || empty($user->user_id)) {
            $this->output->set_status_header(401);
            echo json_encode(['status' => false, 'message' => 'Invalid API token']);
            return;
        }

        $user_id = (int)$user->user_id;
        $perms = $this->_get_bom3_permissions_for_user($user_id);
        if (empty($perms['step7_resolve_query'])) {
            $this->output->set_status_header(403);
            echo json_encode(['status' => false, 'message' => 'Permission denied. You do not have BOM 3 Resolve Item Query permission.']);
            return;
        }

        $raw  = file_get_contents('php://input');
        $json = json_decode($raw, true);
        if (!is_array($json)) {
            $json = [];
        }

        $query_id          = (int)($json['query_id'] ?? $this->input->post('query_id', true));
        $client_id         = (int)($json['client_id'] ?? $this->input->post('client_id', true));
        $resolve_remarks   = trim((string)($json['resolve_remarks'] ?? $this->input->post('resolve_remarks', true)));
        $resolution_action = trim((string)($json['resolution_action'] ?? $this->input->post('resolution_action', true) ?? 'resolve'));
        if (!in_array($resolution_action, ['resolve', 'redispatch'], true)) {
            $resolution_action = 'resolve';
        }
        $raw_media         = $json['resolve_media'] ?? $this->input->post('resolve_media', false);
        if (is_array($raw_media)) {
            $raw_media = json_encode($raw_media);
        }

        if ($query_id <= 0 || $client_id <= 0) {
            echo json_encode(['status' => false, 'message' => 'Invalid query_id or client_id.']);
            return;
        }

        $accessible_ids = $this->_get_bom3_accessible_client_ids($user_id);
        if (is_array($accessible_ids) && !in_array($client_id, $accessible_ids, true)) {
            $this->output->set_status_header(403);
            echo json_encode(['status' => false, 'message' => 'Client access denied.']);
            return;
        }

        if ($resolve_remarks === '') {
            echo json_encode(['status' => false, 'message' => 'Please enter Resolution Comment / Remarks.']);
            return;
        }

        $this->_ensure_bom3_tables();
        $query_row = $this->db->where('id', $query_id)->where('client_id', $client_id)->get('tbl_bom3_dispatch_item_query')->row();
        if (empty($query_row)) {
            echo json_encode(['status' => false, 'message' => 'BOM 3 item query record not found.']);
            return;
        }
        if (!empty($query_row->status) && $query_row->status === 'Resolved') {
            echo json_encode(['status' => false, 'message' => 'This item query is already Resolved and is locked.']);
            return;
        }

        $qcode = !empty($query_row->query_code) ? $query_row->query_code : $this->_format_bom3_query_code($query_id);

        $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'];
        $media_clean  = $this->_validate_dir_media_json($raw_media, 'bom3_dispatch');
        if (empty($media_clean) && !empty($_FILES['resolve_media_files']['name'])) {
            $invalid_files = [];
            $media_clean = $this->_upload_dir_media_files('resolve_media_files', 'bom3_dispatch', 'bom3_qresolve', $allowed_exts, $invalid_files);
            if (!empty($invalid_files)) {
                echo json_encode(['status' => false, 'message' => 'Invalid resolution media file: ' . implode(', ', $invalid_files)]);
                return;
            }
        }

        $now          = date('Y-m-d H:i:s');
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
                echo json_encode(['status' => false, 'message' => 'A Re-Dispatch for ' . $qcode . ' is already in progress.']);
                return;
            }
            $saved = $this->db->where('id', $query_id)->update('tbl_bom3_dispatch_item_query', [
                'status'               => 'Re-Dispatch Required',
                'active_redispatch_id' => null,
                'updated_date'         => $now,
            ]);
            if (!$saved) {
                echo json_encode(['status' => false, 'message' => 'Failed to initiate Re-Dispatch for ' . $qcode . '.']);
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
            echo json_encode([
                'status'  => true,
                'message' => 'Re-Dispatch initiated for ' . $qcode . '.',
            ]);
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
            echo json_encode(['status' => false, 'message' => 'Failed to resolve BOM 3 item query.']);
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

        echo json_encode([
            'status'  => true,
            'message' => 'BOM 3 item query ' . $qcode . ' resolved successfully.',
        ]);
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
            'created_by'   => (int)$user_id,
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
            if (!@mkdir($upload_path, 0777, true)) {
                $error_msg = 'Unable to create upload directory.';
                return null;
            }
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
            'file_url'  => 'https://crm.hcinterior.in/uploads/' . rawurlencode($saved_name),
            'ext'       => $ext,
            'size'      => round($size / 1024, 2),
            'is_image'  => in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true),
            'is_video'  => in_array($ext, ['mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'], true),
            'is_pdf'    => ($ext === 'pdf'),
        ];
    }

    /**
     * API: Upload Dispatch Item Query media (Image / Video / PDF) with XHR progress support
     * Endpoint: POST mobileapi/client/upload_dispatch_query_media
     */
    public function upload_dispatch_query_media()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');

        $user = validate_api_token();
        if (empty($user) || empty($user->user_id)) {
            $this->output->set_status_header(401);
            echo json_encode([
                'status'  => false,
                'message' => 'Invalid API token',
            ]);
            return;
        }

        $logged_user_id = (int)$user->user_id;
        $dispatch_perms = $this->_get_dispatch_item_permissions_for_user($logged_user_id);
        if (empty($dispatch_perms['step5_query'])) {
            $this->output->set_status_header(403);
            echo json_encode([
                'status'  => false,
                'message' => 'Permission denied. You do not have Add / Raise Item Query permission.',
            ]);
            return;
        }

        $client_id = (int)$this->input->post('client_id', true);
        if ($client_id > 0) {
            $accessible_ids = $this->_get_dispatch_item_accessible_client_ids($logged_user_id);
            if (is_array($accessible_ids) && !in_array($client_id, $accessible_ids, true)) {
                $this->output->set_status_header(403);
                echo json_encode([
                    'status'  => false,
                    'message' => 'You are not assigned to this client',
                ]);
                return;
            }
        }

        $error_msg = '';
        $uploaded = $this->_upload_dispatch_query_file('file', $error_msg);
        if (empty($uploaded)) {
            $this->output->set_status_header(400);
            echo json_encode([
                'status'  => false,
                'message' => $error_msg !== '' ? $error_msg : 'Upload failed.',
            ]);
            return;
        }

        echo json_encode(array_merge([
            'status'  => true,
            'message' => 'File uploaded & processed successfully.',
        ], $uploaded));
    }

    /**
     * Async AJAX endpoint to upload proof photo/video for Dispatch Item steps (approve / field_check / status).
     * Endpoint: POST mobileapi/Client/upload_dispatch_item_step_media
     */
    public function upload_dispatch_item_step_media()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');

        $user = validate_api_token();
        if (empty($user) || empty($user->user_id)) {
            $this->output->set_status_header(401);
            echo json_encode(['status' => false, 'message' => 'Invalid API token']);
            return;
        }
        $user_id = (int)$user->user_id;

        $client_id = (int)$this->input->post('client_id', true);
        $design_id = (int)($this->input->post('design_id', true) ?: $this->input->post('dispatch_id', true));
        $step      = trim((string)$this->input->post('step', true));

        $perms = $this->_get_dispatch_item_permissions_for_user($user_id);
        $step_map = [
            'redispatch'  => 'step1_photos',
            'approve'     => 'step2_approve',
            'field_check' => 'step3_field_check',
            'status'      => 'step4_status',
        ];
        if (!isset($step_map[$step])) {
            $this->output->set_status_header(400);
            echo json_encode(['status' => false, 'message' => 'Invalid workflow step specified.']);
            return;
        }
        $perm_field = $step_map[$step];
        if (empty($perms[$perm_field])) {
            $this->output->set_status_header(403);
            echo json_encode(['status' => false, 'message' => 'Permission denied for media upload in this step.']);
            return;
        }

        if ($client_id <= 0 || $design_id <= 0) {
            $this->output->set_status_header(400);
            echo json_encode(['status' => false, 'message' => 'Invalid client or dispatch item ID.']);
            return;
        }

        $accessible_ids = $this->_get_dispatch_item_accessible_client_ids($user_id);
        if (is_array($accessible_ids) && !in_array($client_id, $accessible_ids, true)) {
            $this->output->set_status_header(403);
            echo json_encode(['status' => false, 'message' => 'Client access denied.']);
            return;
        }

        $this->_ensure_dispatch_item_workflow_columns();
        $row = $this->db->where('id', $design_id)->where('client_id', $client_id)->get('tbl_client_dispatch')->row();
        if (empty($row)) {
            $this->output->set_status_header(404);
            echo json_encode(['status' => false, 'message' => 'Dispatch item not found.']);
            return;
        }
        if ($step === 'approve' && !empty($row->status) && in_array($row->status, ['Approved', 'Reject'], true)) {
            $this->output->set_status_header(400);
            echo json_encode(['status' => false, 'message' => 'Accept / Reject action has already been performed and is locked.']);
            return;
        }
        if ($step === 'field_check' && $row->status !== 'Approved') {
            $this->output->set_status_header(400);
            echo json_encode(['status' => false, 'message' => 'Dispatch item must be Accepted before Field Dispatcher Check.']);
            return;
        }
        if ($step === 'field_check' && !empty($row->field_dispatch_status) && $row->field_dispatch_status === 'Field Dispatched') {
            $this->output->set_status_header(400);
            echo json_encode(['status' => false, 'message' => 'Field Dispatcher Check has already been completed and is locked.']);
            return;
        }
        if ($step === 'status') {
            $field_status = !empty($row->field_dispatch_status) ? $row->field_dispatch_status : 'Pending';
            if ($row->status !== 'Approved' || $field_status !== 'Field Dispatched') {
                $this->output->set_status_header(400);
                echo json_encode(['status' => false, 'message' => 'Please complete Accept Request and Field Dispatcher Check first.']);
                return;
            }
            if (!empty($row->is_recived) && (int)$row->is_recived === 1) {
                $this->output->set_status_header(400);
                echo json_encode(['status' => false, 'message' => 'Dispatch Status is already marked Received and is locked.']);
                return;
            }
        }

        $allowed_exts  = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'];
        $invalid_files = [];
        $uploaded = $this->_upload_dir_media_files('step_media', 'dispatch_items', 'disp_step', $allowed_exts, $invalid_files);
        if (!empty($invalid_files)) {
            $this->output->set_status_header(400);
            echo json_encode(['status' => false, 'message' => 'Invalid file type or upload error: ' . implode(', ', $invalid_files)]);
            return;
        }
        if (empty($uploaded)) {
            $this->output->set_status_header(400);
            echo json_encode(['status' => false, 'message' => 'Please select at least one image or video file to upload.']);
            return;
        }

        echo json_encode([
            'status'  => true,
            'files'   => $uploaded,
            'message' => count($uploaded) . ' file(s) uploaded successfully.',
        ]);
    }

    /**
     * Step 3 Mobile API: Field Dispatcher Check (Photo/Video + Remarks -> Field Dispatched).
     * Endpoint: POST mobileapi/Client/dispatch_item_field_check
     */
    public function dispatch_item_field_check()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');

        $user = validate_api_token();
        if (empty($user) || empty($user->user_id)) {
            $this->output->set_status_header(401);
            echo json_encode(['status' => false, 'message' => 'Invalid API token']);
            return;
        }
        $user_id = (int)$user->user_id;

        $json = json_decode(file_get_contents('php://input'), true);
        if (!is_array($json)) {
            $json = [];
        }

        $design_id = (int)($json['design_id'] ?? $json['dispatch_id'] ?? $this->input->post('design_id', true) ?? $this->input->post('dispatch_id', true));
        $client_id = (int)($json['client_id'] ?? $this->input->post('client_id', true));
        $remark    = trim((string)($json['field_dispatch_remark'] ?? $this->input->post('field_dispatch_remark', true)));
        $raw_media = $json['field_dispatch_media'] ?? $this->input->post('field_dispatch_media', false);

        if ($design_id <= 0 || $client_id <= 0) {
            echo json_encode(['status' => false, 'message' => 'Invalid client or dispatch item ID.']);
            return;
        }

        $perms = $this->_get_dispatch_item_permissions_for_user($user_id);
        if (empty($perms['step3_field_check'])) {
            $this->output->set_status_header(403);
            echo json_encode(['status' => false, 'message' => 'Permission denied for Field Dispatcher Check (Step 3).']);
            return;
        }

        $accessible_ids = $this->_get_dispatch_item_accessible_client_ids($user_id);
        if (is_array($accessible_ids) && !in_array($client_id, $accessible_ids, true)) {
            $this->output->set_status_header(403);
            echo json_encode(['status' => false, 'message' => 'Client access denied.']);
            return;
        }

        $this->_ensure_dispatch_item_workflow_columns();
        $row = $this->db->where('id', $design_id)->where('client_id', $client_id)->get('tbl_client_dispatch')->row();
        if (empty($row) || $row->status !== 'Approved') {
            echo json_encode(['status' => false, 'message' => 'Dispatch item must be Accepted before Field Dispatcher Check.']);
            return;
        }
        if (!empty($row->field_dispatch_status) && $row->field_dispatch_status === 'Field Dispatched') {
            echo json_encode(['status' => false, 'message' => 'Field Dispatcher Check has already been completed and is locked.']);
            return;
        }

        if ($remark === '') {
            echo json_encode(['status' => false, 'message' => 'Please enter Field Dispatcher Check remarks.']);
            return;
        }

        $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'];
        $media_clean = $this->_validate_dir_media_json($raw_media, 'dispatch_items');
        if (empty($media_clean) && !empty($_FILES['field_dispatch_media']['name'])) {
            $invalid_files = [];
            $media_clean = $this->_upload_dir_media_files('field_dispatch_media', 'dispatch_items', 'disp_step', $allowed_exts, $invalid_files);
            if (!empty($invalid_files)) {
                echo json_encode(['status' => false, 'message' => 'Invalid Field Check media file: ' . implode(', ', $invalid_files)]);
                return;
            }
        }
        if (empty($media_clean)) {
            echo json_encode(['status' => false, 'message' => 'Please upload at least one photo or video and wait for upload to complete.']);
            return;
        }

        $now = date('Y-m-d H:i:s');
        $update = $this->db->where('id', $design_id)->update('tbl_client_dispatch', [
            'field_dispatch_status' => 'Field Dispatched',
            'field_dispatch_remark' => $remark,
            'field_dispatch_media'  => json_encode($media_clean),
            'field_dispatch_by'     => $user_id,
            'field_dispatch_at'     => $now,
            'updated_date'          => $now,
        ]);

        if (!$update) {
            echo json_encode(['status' => false, 'message' => 'Failed to update Field Dispatcher Check.']);
            return;
        }

        if (!empty($row->parent_query_id)) {
            $this->_ensure_dispatch_query_columns();
            $this->_log_dispatch_query_comment(
                (int)$row->parent_query_id,
                $client_id,
                'Re-Dispatch passed Field Dispatcher Check: ' . $remark,
                'Field Dispatched',
                $media_clean,
                $user_id
            );
        }

        $c_row = $this->db->select('client_sr_id, name')->where('client_id', $client_id)->get('tbl_client')->row();
        $c_label = trim((string)($c_row->name ?? 'Client')) . (!empty($c_row->client_sr_id) ? ' (' . $c_row->client_sr_id . ')' : '');
        $this->_send_dispatch_module_notifications(
            $client_id,
            'Modular Field Dispatch Completed',
            ($row->file_name ?? 'Dispatch Item') . ' passed Field Dispatcher Check for ' . $c_label . ': ' . $remark,
            'dispatch',
            ['dispatch_item_status'],
            !empty($row->uploaded_by) ? [(int)$row->uploaded_by] : [],
            $user_id
        );

        echo json_encode([
            'status'  => true,
            'message' => 'Field Dispatcher Check completed. Item is now ready for Dispatch Status.',
        ]);
    }

    /**
     * Step 2 & Step 4 Mobile API: Approve/Reject (with photo/video) OR Dispatch Status Item Received (with photo/video).
     * Endpoint: POST mobileapi/Client/dispatch_request_status
     */
    public function dispatch_request_status()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');

        $user = validate_api_token();
        if (empty($user) || empty($user->user_id)) {
            $this->output->set_status_header(401);
            echo json_encode(['status' => false, 'message' => 'Invalid API token']);
            return;
        }
        $user_id = (int)$user->user_id;

        $json = json_decode(file_get_contents('php://input'), true);
        if (!is_array($json)) {
            $json = [];
        }

        $design_id    = (int)($json['design_id'] ?? $json['dispatch_id'] ?? $this->input->post('design_id', true) ?? $this->input->post('dispatch_id', true));
        $client_id    = (int)($json['client_id'] ?? $this->input->post('client_id', true));
        $status       = trim((string)($json['status'] ?? $this->input->post('status', true)));
        $remarks      = trim((string)($json['remark'] ?? $this->input->post('remark', true)));
        $is_recived   = array_key_exists('is_recived', $json) ? $json['is_recived'] : $this->input->post('is_recived', true);
        $recived_date = trim((string)($json['recived_date'] ?? $this->input->post('recived_date', true)));

        if ($design_id <= 0) {
            echo json_encode(['status' => false, 'message' => 'Invalid dispatch item ID.']);
            return;
        }

        $perms = $this->_get_dispatch_item_permissions_for_user($user_id);
        if ($status !== '' && empty($perms['step2_approve'])) {
            $this->output->set_status_header(403);
            echo json_encode(['status' => false, 'message' => 'Permission denied for Accept Request (Step 2).']);
            return;
        }
        if ($is_recived !== null && $is_recived !== '' && empty($perms['step4_status'])) {
            $this->output->set_status_header(403);
            echo json_encode(['status' => false, 'message' => 'Permission denied for Dispatch Status (Step 4).']);
            return;
        }

        $this->_ensure_dispatch_item_workflow_columns();
        $row = $this->db->where('id', $design_id)->get('tbl_client_dispatch')->row();
        if (empty($row) || ($client_id > 0 && (int)$row->client_id !== $client_id)) {
            echo json_encode(['status' => false, 'message' => 'Dispatch item record not found.']);
            return;
        }
        $client_id = (int)$row->client_id;

        $accessible_ids = $this->_get_dispatch_item_accessible_client_ids($user_id);
        if (is_array($accessible_ids) && !in_array($client_id, $accessible_ids, true)) {
            $this->output->set_status_header(403);
            echo json_encode(['status' => false, 'message' => 'Client access denied.']);
            return;
        }

        $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'];
        $data = [];

        if ($status !== '') {
            if (!empty($row->status) && in_array($row->status, ['Approved', 'Reject'], true)) {
                echo json_encode(['status' => false, 'message' => 'Accept / Reject action has already been performed for this item and is locked.']);
                return;
            }
            if (!in_array($status, ['Approved', 'Reject'], true)) {
                echo json_encode(['status' => false, 'message' => 'Status must be Accepted (Approved) or Reject.']);
                return;
            }
            $raw_approve_media = $json['approve_media'] ?? $this->input->post('approve_media', false);
            $approve_media_clean = $this->_validate_dir_media_json($raw_approve_media, 'dispatch_items');
            if (empty($approve_media_clean) && !empty($_FILES['approve_media']['name'])) {
                $invalid_files = [];
                $approve_media_clean = $this->_upload_dir_media_files('approve_media', 'dispatch_items', 'disp_step', $allowed_exts, $invalid_files);
                if (!empty($invalid_files)) {
                    echo json_encode(['status' => false, 'message' => 'Invalid acceptance media file: ' . implode(', ', $invalid_files)]);
                    return;
                }
            }
            if ($status === 'Approved' && empty($approve_media_clean)) {
                echo json_encode(['status' => false, 'message' => 'Please upload at least one photo or video before accepting.']);
                return;
            }
            if ($status === 'Reject' && $remarks === '') {
                echo json_encode(['status' => false, 'message' => 'Please enter rejection remarks.']);
                return;
            }

            $data['status']              = $status;
            $data['status_approve_by']   = $user_id;
            $data['status_approve_date'] = date('Y-m-d H:i:s');
            $data['remark']              = ($status === 'Reject') ? $remarks : null;
            if (!empty($approve_media_clean)) {
                $data['approve_media'] = json_encode($approve_media_clean);
            }
        }

        if ($is_recived !== null && $is_recived !== '') {
            if (!empty($row->is_recived) && (int)$row->is_recived === 1) {
                echo json_encode(['status' => false, 'message' => 'Dispatch Status is already marked Received and is locked.']);
                return;
            }
            $field_status = !empty($row->field_dispatch_status) ? $row->field_dispatch_status : 'Pending';
            if ($row->status !== 'Approved' || $field_status !== 'Field Dispatched') {
                echo json_encode(['status' => false, 'message' => 'Please complete Accept Request and Field Dispatcher Check before updating Dispatch Status.']);
                return;
            }

            $raw_received_media = $json['received_media'] ?? $this->input->post('received_media', false);
            $received_media_clean = $this->_validate_dir_media_json($raw_received_media, 'dispatch_items');
            if (empty($received_media_clean) && !empty($_FILES['received_media']['name'])) {
                $invalid_files = [];
                $received_media_clean = $this->_upload_dir_media_files('received_media', 'dispatch_items', 'disp_step', $allowed_exts, $invalid_files);
                if (!empty($invalid_files)) {
                    echo json_encode(['status' => false, 'message' => 'Invalid received media file: ' . implode(', ', $invalid_files)]);
                    return;
                }
            }
            if ((string)$is_recived === '1' && empty($received_media_clean)) {
                echo json_encode(['status' => false, 'message' => 'Please upload at least one photo or video before marking item Received.']);
                return;
            }

            $data['is_recived'] = (int)$is_recived;
            if ((string)$is_recived === '1') {
                $data['recived_date'] = ($recived_date !== '') ? $recived_date : date('Y-m-d H:i:s');
            }
            if (!empty($received_media_clean)) {
                $data['received_media'] = json_encode($received_media_clean);
            }
        }

        if (empty($data)) {
            echo json_encode(['status' => false, 'message' => 'Nothing to update.']);
            return;
        }

        $data['updated_date'] = date('Y-m-d H:i:s');
        $update = $this->db->where('id', $design_id)->update('tbl_client_dispatch', $data);
        if (!$update) {
            echo json_encode(['status' => false, 'message' => 'Failed to update dispatch item.']);
            return;
        }

        if (!empty($row->parent_query_id)) {
            $this->_ensure_dispatch_query_columns();
            $pq_id = (int)$row->parent_query_id;
            $pq_row = $this->db->where('id', $pq_id)->get('tbl_client_dispatch_item_query')->row();
            if ($status === 'Reject') {
                $this->_log_dispatch_query_comment(
                    $pq_id,
                    $client_id,
                    'Re-Dispatch rejected at Step 2: ' . $remarks . '. Please upload a new Re-Dispatch in Step 1.',
                    'Comment',
                    [],
                    $user_id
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
                    $user_id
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
                    'Re-Dispatch marked Received at site. Ready for Final Resolve with comments.',
                    'Re-Dispatch Received',
                    !empty($received_media_clean) ? $received_media_clean : [],
                    $user_id
                );
            }
        }

        $c_row   = $this->db->select('client_sr_id, name')->where('client_id', $client_id)->get('tbl_client')->row();
        $c_label = trim((string)($c_row->name ?? 'Client')) . (!empty($c_row->client_sr_id) ? ' (' . $c_row->client_sr_id . ')' : '');
        if ($status === 'Approved') {
            $this->_send_dispatch_module_notifications(
                $client_id,
                'Modular Dispatch Accepted',
                ($row->file_name ?? 'Dispatch Item') . ' was Accepted at Step 2 for ' . $c_label . '.',
                'dispatch',
                ['dispatch_item_field_check'],
                !empty($row->uploaded_by) ? [(int)$row->uploaded_by] : [],
                $user_id
            );
        } elseif ($status === 'Reject') {
            $this->_send_dispatch_module_notifications(
                $client_id,
                'Modular Dispatch Rejected',
                ($row->file_name ?? 'Dispatch Item') . ' was Rejected at Step 2 for ' . $c_label . ': ' . $remarks,
                'dispatch',
                ['dispatch_item_photos_add_edit'],
                !empty($row->uploaded_by) ? [(int)$row->uploaded_by] : [],
                $user_id
            );
        }
        if ((string)$is_recived === '1') {
            $q_extra = !empty($row->uploaded_by) ? [(int)$row->uploaded_by] : [];
            if (!empty($row->parent_query_id)) {
                $pq_r = $this->db->where('id', (int)$row->parent_query_id)->get('tbl_client_dispatch_item_query')->row();
                if (!empty($pq_r->uploaded_by)) {
                    $q_extra[] = (int)$pq_r->uploaded_by;
                }
                $qc = !empty($pq_r->query_code) ? $pq_r->query_code : $this->_format_dispatch_query_code((int)$row->parent_query_id);
                $this->_send_dispatch_module_notifications(
                    $client_id,
                    'Modular Re-Dispatch Received [' . $qc . ']',
                    '[' . $qc . '] Re-Dispatch received at site for ' . $c_label . '. Ready for Final Resolve with comments.',
                    'dispatch',
                    ['dispatch_item_query_resolve'],
                    $q_extra,
                    $user_id
                );
            } else {
                $this->_send_dispatch_module_notifications(
                    $client_id,
                    'Modular Dispatch Received',
                    ($row->file_name ?? 'Dispatch Item') . ' marked Received at site for ' . $c_label . '.',
                    'dispatch',
                    ['dispatch_item_query_add'],
                    $q_extra,
                    $user_id
                );
            }
        }

        echo json_encode([
            'status'  => true,
            'message' => 'Dispatch updated successfully.',
        ]);
    }

    /**
     * Step 6 Mobile API: Upload resolution proof (image/video/PDF) for Dispatch Item Query.
     * Endpoint: POST mobileapi/Client/upload_dispatch_query_resolve_media
     */
    public function upload_dispatch_query_resolve_media()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');

        $user = validate_api_token();
        if (empty($user) || empty($user->user_id)) {
            $this->output->set_status_header(401);
            echo json_encode(['status' => false, 'message' => 'Invalid API token']);
            return;
        }
        $user_id = (int)$user->user_id;

        $perms = $this->_get_dispatch_item_permissions_for_user($user_id);
        if (empty($perms['step6_resolve_query']) && empty($perms['step5_query'])) {
            $this->output->set_status_header(403);
            echo json_encode(['status' => false, 'message' => 'Permission denied for Query Comment / Resolution upload.']);
            return;
        }

        $client_id = (int)$this->input->post('client_id', true);
        $query_id  = (int)$this->input->post('query_id', true);
        if ($client_id <= 0 || $query_id <= 0) {
            $this->output->set_status_header(400);
            echo json_encode(['status' => false, 'message' => 'Invalid client or query ID.']);
            return;
        }

        $accessible_ids = $this->_get_dispatch_item_accessible_client_ids($user_id);
        if (is_array($accessible_ids) && !in_array($client_id, $accessible_ids, true)) {
            $this->output->set_status_header(403);
            echo json_encode(['status' => false, 'message' => 'Client access denied.']);
            return;
        }

        $this->_ensure_dispatch_query_columns();
        $row = $this->db->where('id', $query_id)->where('client_id', $client_id)->get('tbl_client_dispatch_item_query')->row();
        if (empty($row)) {
            $this->output->set_status_header(404);
            echo json_encode(['status' => false, 'message' => 'Dispatch item query not found.']);
            return;
        }
        if (!empty($row->status) && $row->status === 'Resolved') {
            $this->output->set_status_header(400);
            echo json_encode(['status' => false, 'message' => 'This item query is already Resolved and is locked.']);
            return;
        }

        $allowed_exts  = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'];
        $invalid_files = [];
        $uploaded = $this->_upload_dir_media_files('step_media', 'dispatch_items', 'disp_resolve', $allowed_exts, $invalid_files);
        if (!empty($invalid_files)) {
            $this->output->set_status_header(400);
            echo json_encode(['status' => false, 'message' => 'Invalid file type or upload error: ' . implode(', ', $invalid_files)]);
            return;
        }
        if (empty($uploaded)) {
            $this->output->set_status_header(400);
            echo json_encode(['status' => false, 'message' => 'Please select at least one image, video, or PDF file to upload.']);
            return;
        }

        echo json_encode([
            'status'  => true,
            'files'   => $uploaded,
            'message' => count($uploaded) . ' resolution file(s) uploaded successfully.',
        ]);
    }

    /**
     * Step 6 Mobile API: Resolve raised Dispatch Item Query with remarks + optional proof media.
     * Endpoint: POST mobileapi/Client/resolve_dispatch_query
     */
    public function add_dispatch_query_comment()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');

        $user = validate_api_token();
        if (empty($user) || empty($user->user_id)) {
            $this->output->set_status_header(401);
            echo json_encode(['status' => false, 'message' => 'Invalid API token']);
            return;
        }
        $user_id = (int)$user->user_id;

        $json = json_decode(file_get_contents('php://input'), true);
        if (!is_array($json)) {
            $json = [];
        }

        $query_id     = (int)($json['query_id'] ?? $this->input->post('query_id', true));
        $client_id    = (int)($json['client_id'] ?? $this->input->post('client_id', true));
        $comment_text = trim((string)($json['comment_text'] ?? $this->input->post('comment_text', true)));
        $raw_media    = $json['comment_media'] ?? $this->input->post('comment_media', false);

        if ($query_id <= 0 || $client_id <= 0 || $comment_text === '') {
            echo json_encode(['status' => false, 'message' => 'Please enter a valid query ID, client ID, and comment.']);
            return;
        }

        $perms = $this->_get_dispatch_item_permissions_for_user($user_id);
        if (empty($perms['step5_query']) && empty($perms['step6_resolve_query'])) {
            $this->output->set_status_header(403);
            echo json_encode(['status' => false, 'message' => 'Permission denied to comment on dispatch queries.']);
            return;
        }

        $accessible_ids = $this->_get_dispatch_item_accessible_client_ids($user_id);
        if (is_array($accessible_ids) && !in_array($client_id, $accessible_ids, true)) {
            $this->output->set_status_header(403);
            echo json_encode(['status' => false, 'message' => 'Client access denied.']);
            return;
        }

        $this->_ensure_dispatch_query_columns();
        $query_row = $this->db->where('id', $query_id)->where('client_id', $client_id)->get('tbl_client_dispatch_item_query')->row();
        if (empty($query_row)) {
            echo json_encode(['status' => false, 'message' => 'Dispatch item query record not found.']);
            return;
        }
        if (!empty($query_row->status) && $query_row->status === 'Resolved') {
            echo json_encode(['status' => false, 'message' => 'This item query is already Final Resolved and locked.']);
            return;
        }

        $media_clean = $this->_validate_dir_media_json($raw_media, 'dispatch_items');
        $cmt_id = $this->_log_dispatch_query_comment($query_id, $client_id, $comment_text, 'Comment', $media_clean, $user_id);
        $this->db->where('id', $query_id)->update('tbl_client_dispatch_item_query', ['updated_date' => date('Y-m-d H:i:s')]);

        $qcode   = !empty($query_row->query_code) ? $query_row->query_code : $this->_format_dispatch_query_code($query_id);
        $c_row   = $this->db->select('client_sr_id, name')->where('client_id', $client_id)->get('tbl_client')->row();
        $c_label = trim((string)($c_row->name ?? 'Client')) . (!empty($c_row->client_sr_id) ? ' (' . $c_row->client_sr_id . ')' : '');
        $this->_send_dispatch_module_notifications(
            $client_id,
            'Comment on Modular Query [' . $qcode . ']',
            'New comment on ' . $qcode . ' for ' . $c_label . ': ' . $comment_text,
            'dispatch',
            ['dispatch_item_query_resolve', 'dispatch_item_query_add'],
            !empty($query_row->uploaded_by) ? [(int)$query_row->uploaded_by] : [],
            $user_id
        );

        echo json_encode([
            'status'     => true,
            'comment_id' => $cmt_id,
            'message'    => 'Comment added successfully.',
        ]);
    }

    public function create_query_redispatch()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');

        $user = validate_api_token();
        if (empty($user) || empty($user->user_id)) {
            $this->output->set_status_header(401);
            echo json_encode(['status' => false, 'message' => 'Invalid API token']);
            return;
        }
        $user_id = (int)$user->user_id;

        $json = json_decode(file_get_contents('php://input'), true);
        if (!is_array($json)) {
            $json = [];
        }

        $query_id  = (int)($json['query_id'] ?? $this->input->post('query_id', true));
        $client_id = (int)($json['client_id'] ?? $this->input->post('client_id', true));
        $raw_media = $json['upload_media'] ?? $this->input->post('upload_media', false);

        if ($query_id <= 0 || $client_id <= 0) {
            echo json_encode(['status' => false, 'message' => 'Invalid query or client ID.']);
            return;
        }

        $perms = $this->_get_dispatch_item_permissions_for_user($user_id);
        if (empty($perms['step1_photos'])) {
            $this->output->set_status_header(403);
            echo json_encode(['status' => false, 'message' => 'Permission denied for Step 1 Dispatch Photos.']);
            return;
        }

        $this->_ensure_dispatch_item_workflow_columns();
        $this->_ensure_dispatch_query_columns();

        $query_row = $this->db->where('id', $query_id)->where('client_id', $client_id)->get('tbl_client_dispatch_item_query')->row();
        if (empty($query_row) || !in_array($query_row->status ?? '', ['Re-Dispatch Required', 'Re-Dispatch Received'], true)) {
            echo json_encode(['status' => false, 'message' => 'Query must be in Re-Dispatch Required state before uploading Re-Dispatch.']);
            return;
        }

        $in_progress = $this->db
            ->where('parent_query_id', $query_id)
            ->where('client_id', $client_id)
            ->group_start()->where('status IS NULL', null, false)->or_where('status !=', 'Reject')->group_end()
            ->group_start()->where('is_recived IS NULL', null, false)->or_where('is_recived !=', 1)->group_end()
            ->get('tbl_client_dispatch')->row();
        if (!empty($in_progress)) {
            echo json_encode(['status' => false, 'message' => 'An active Re-Dispatch for this query is already in progress.']);
            return;
        }

        $media_clean = $this->_validate_dir_media_json($raw_media, 'dispatch_items');
        if (empty($media_clean)) {
            echo json_encode(['status' => false, 'message' => 'Please upload at least one photo/video/PDF for Re-Dispatch.']);
            return;
        }

        $qcode = !empty($query_row->query_code) ? $query_row->query_code : $this->_format_dispatch_query_code($query_id);
        $now = date('Y-m-d H:i:s');
        $this->db->insert('tbl_client_dispatch', [
            'client_id'       => $client_id,
            'file_name'       => 'Re-Dispatch (' . $qcode . ')',
            'modular_type'    => 'Re-Dispatch',
            'parent_query_id' => $query_id,
            'upload_file'     => json_encode($media_clean),
            'uploaded_by'     => $user_id,
            'created_date'    => $now,
            'updated_date'    => $now,
        ]);
        $new_dispatch_id = (int)$this->db->insert_id();
        if ($new_dispatch_id <= 0) {
            echo json_encode(['status' => false, 'message' => 'Failed to create Re-Dispatch item.']);
            return;
        }

        $this->db->where('id', $query_id)->update('tbl_client_dispatch_item_query', [
            'status'               => 'Re-Dispatch Required',
            'active_redispatch_id' => $new_dispatch_id,
            'updated_date'         => $now,
        ]);
        $this->_log_dispatch_query_comment($query_id, $client_id, 'Re-Dispatch (' . $qcode . ') uploaded in Step 1 and queued for Step 2 Acceptance.', 'Re-Dispatch Created', $media_clean, $user_id);

        $c_row   = $this->db->select('client_sr_id, name')->where('client_id', $client_id)->get('tbl_client')->row();
        $c_label = trim((string)($c_row->name ?? 'Client')) . (!empty($c_row->client_sr_id) ? ' (' . $c_row->client_sr_id . ')' : '');
        $this->_send_dispatch_module_notifications(
            $client_id,
            'Modular Re-Dispatch Uploaded',
            '[' . $qcode . '] Re-Dispatch uploaded in Step 1 for ' . $c_label . '.',
            'dispatch',
            ['dispatch_item_approve_request'],
            !empty($query_row->uploaded_by) ? [(int)$query_row->uploaded_by] : [],
            $user_id
        );

        echo json_encode([
            'status'      => true,
            'dispatch_id' => $new_dispatch_id,
            'query_code'  => $qcode,
            'message'     => 'Re-Dispatch created for ' . $qcode . ' successfully.',
        ]);
    }

    public function resolve_dispatch_query()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');

        $user = validate_api_token();
        if (empty($user) || empty($user->user_id)) {
            $this->output->set_status_header(401);
            echo json_encode(['status' => false, 'message' => 'Invalid API token']);
            return;
        }
        $user_id = (int)$user->user_id;

        $json = json_decode(file_get_contents('php://input'), true);
        if (!is_array($json)) {
            $json = [];
        }

        $query_id          = (int)($json['query_id'] ?? $this->input->post('query_id', true));
        $client_id         = (int)($json['client_id'] ?? $this->input->post('client_id', true));
        $resolve_remarks   = trim((string)($json['resolve_remarks'] ?? $this->input->post('resolve_remarks', true)));
        $resolution_action = trim((string)($json['resolution_action'] ?? $this->input->post('resolution_action', true) ?? 'resolve'));
        if (!in_array($resolution_action, ['resolve', 'redispatch'], true)) {
            $resolution_action = 'resolve';
        }
        $raw_media         = $json['resolve_media'] ?? $this->input->post('resolve_media', false);

        if ($query_id <= 0 || $client_id <= 0) {
            echo json_encode(['status' => false, 'message' => 'Invalid query or client ID.']);
            return;
        }

        $perms = $this->_get_dispatch_item_permissions_for_user($user_id);
        if (empty($perms['step6_resolve_query'])) {
            $this->output->set_status_header(403);
            echo json_encode(['status' => false, 'message' => 'Permission denied for Resolve Item Query (Step 6).']);
            return;
        }

        $accessible_ids = $this->_get_dispatch_item_accessible_client_ids($user_id);
        if (is_array($accessible_ids) && !in_array($client_id, $accessible_ids, true)) {
            $this->output->set_status_header(403);
            echo json_encode(['status' => false, 'message' => 'Client access denied.']);
            return;
        }

        if ($resolve_remarks === '') {
            echo json_encode(['status' => false, 'message' => 'Please enter Resolution Comment / Remarks.']);
            return;
        }

        $this->_ensure_dispatch_item_workflow_columns();
        $this->_ensure_dispatch_query_columns();
        $query_row = $this->db->where('id', $query_id)->where('client_id', $client_id)->get('tbl_client_dispatch_item_query')->row();
        if (empty($query_row)) {
            echo json_encode(['status' => false, 'message' => 'Dispatch item query record not found.']);
            return;
        }
        if (!empty($query_row->status) && $query_row->status === 'Resolved') {
            echo json_encode(['status' => false, 'message' => 'This item query is already Resolved and is locked.']);
            return;
        }

        $qcode = !empty($query_row->query_code) ? $query_row->query_code : $this->_format_dispatch_query_code($query_id);

        $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'];
        $media_clean  = $this->_validate_dir_media_json($raw_media, 'dispatch_items');
        if (empty($media_clean) && !empty($_FILES['resolve_media_files']['name'])) {
            $invalid_files = [];
            $media_clean = $this->_upload_dir_media_files('resolve_media_files', 'dispatch_items', 'disp_resolve', $allowed_exts, $invalid_files);
            if (!empty($invalid_files)) {
                echo json_encode(['status' => false, 'message' => 'Invalid resolution media file: ' . implode(', ', $invalid_files)]);
                return;
            }
        }

        $now = date('Y-m-d H:i:s');
        $client_row   = $this->db->select('name')->where('client_id', $client_id)->get('tbl_client')->row();
        $dispatch_row = $this->db->select('file_name')->where('id', $query_row->dispatch_id)->get('tbl_client_dispatch')->row();
        $client_name  = $client_row->name ?? 'Client';
        $item_name    = $dispatch_row->file_name ?? 'Dispatch Item';
        $q_label      = !empty($query_row->query_type) ? '[' . $query_row->query_type . '] ' : '';

        if ($resolution_action === 'redispatch') {
            $in_progress = $this->db
                ->where('parent_query_id', $query_id)
                ->where('client_id', $client_id)
                ->group_start()->where('status IS NULL', null, false)->or_where('status !=', 'Reject')->group_end()
                ->group_start()->where('is_recived IS NULL', null, false)->or_where('is_recived !=', 1)->group_end()
                ->get('tbl_client_dispatch')->row();
            if (!empty($in_progress)) {
                echo json_encode(['status' => false, 'message' => 'A Re-Dispatch for ' . $qcode . ' is already in progress.']);
                return;
            }
            $saved = $this->db->where('id', $query_id)->update('tbl_client_dispatch_item_query', [
                'status'               => 'Re-Dispatch Required',
                'active_redispatch_id' => null,
                'updated_date'         => $now,
            ]);
            if (!$saved) {
                echo json_encode(['status' => false, 'message' => 'Failed to initiate re-dispatch.']);
                return;
            }
            $this->_log_dispatch_query_comment($query_id, $client_id, $resolve_remarks, 'Re-Dispatch Required', $media_clean, $user_id);
            $this->_send_dispatch_module_notifications(
                $client_id,
                'Modular Re-Dispatch Required [' . $qcode . ']',
                '[' . $qcode . '] ' . $q_label . 'Re-Dispatch Required for ' . $client_name . ' (' . $item_name . '): ' . $resolve_remarks,
                'dispatch',
                ['dispatch_item_photos_add_edit'],
                !empty($query_row->uploaded_by) ? [(int)$query_row->uploaded_by] : [],
                $user_id
            );
            echo json_encode([
                'status'  => true,
                'message' => 'Re-Dispatch initiated for ' . $qcode . '.',
            ]);
            return;
        }

        $saved = $this->db->where('id', $query_id)->update('tbl_client_dispatch_item_query', [
            'status'          => 'Resolved',
            'resolve_remarks' => $resolve_remarks,
            'resolve_media'   => !empty($media_clean) ? json_encode($media_clean) : null,
            'resolved_by'     => $user_id,
            'resolved_at'     => $now,
            'updated_date'    => $now,
        ]);

        if (!$saved) {
            echo json_encode(['status' => false, 'message' => 'Failed to resolve item query.']);
            return;
        }

        $this->_log_dispatch_query_comment($query_id, $client_id, $resolve_remarks, 'Resolved', $media_clean, $user_id);
        $notify_msg = '[' . $qcode . '] ' . $q_label . 'Query resolved for ' . $client_name . ' (' . $item_name . '): ' . $resolve_remarks;
        $this->_send_dispatch_module_notifications(
            $client_id,
            'Modular Query Resolved [' . $qcode . ']',
            $notify_msg,
            'dispatch',
            ['dispatch_item_query_add'],
            !empty($query_row->uploaded_by) ? [(int)$query_row->uploaded_by] : [],
            $user_id
        );

        echo json_encode([
            'status'  => true,
            'message' => 'Item query ' . $qcode . ' resolved successfully.',
        ]);
    }

    /**
     * API: Civil Drawing List (tbl_client_two_d_design where design_type = 'Civil Design' + optional after_kt drawings)
     * Endpoint: POST/GET mobileapi/Client/civil_drawing_list
     */
    public function civil_drawing_list()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');

        $user = validate_api_token();
        if (empty($user) || empty($user->user_id)) {
            echo json_encode([
                'status'  => false,
                'message' => 'Invalid API token'
            ]);
            return;
        }

        $user_id = (int)$user->user_id;
        $user_info = $this->db->where('user_id', $user_id)->get('tbl_users')->row();
        $account_details = $this->db->where('user_id', $user_id)->get('tbl_account_details')->row();
        $user_type = !empty($user_info) ? (int)$user_info->role_id : 0;
        $designation_id = !empty($account_details) ? (int)$account_details->designations_id : 0;

        $this->load->helper('permission_helper');
        $has_civil_perm = (
            $user_type === 1 ||
            check_permission('tab_civil_drawing', $user_id) ||
            check_permission('civil_drawing_only_view', $user_id) ||
            check_permission('civil_drawing_add_edit', $user_id)
        );
        if (!$has_civil_perm) {
            echo json_encode([
                'status'  => false,
                'message' => 'Permission denied for Civil Drawing.'
            ]);
            return;
        }

        $json = json_decode(file_get_contents('php://input'), true);
        if (!is_array($json)) {
            $json = [];
        }

        $client_id  = $json['client_id']  ?? $this->input->get_post('client_id', true);
        $status     = $json['status']     ?? $this->input->get_post('status', true);
        $start_date = $json['start_date'] ?? $this->input->get_post('start_date', true);
        $end_date   = $json['end_date']   ?? $this->input->get_post('end_date', true);
        $page       = $json['page']       ?? $this->input->get_post('page', true) ?? 1;
        $limit      = $json['limit']      ?? $this->input->get_post('limit', true) ?? 50;

        $page  = (is_numeric($page) && $page > 0) ? (int)$page : 1;
        $limit = (is_numeric($limit) && $limit > 0) ? min((int)$limit, 200) : 50;
        $offset = ($page - 1) * $limit;

        $all_client_designations = [45, 39, 76, 71, 72, 77, 128];
        $has_all_client_perm     = check_permission('all_client_list', $user_id);
        $has_region_client_perm  = check_permission('region_wise_client', $user_id);
        $has_only_assigned_perm  = check_permission('only_assigned_client', $user_id);

        $can_view_all_clients = (
            $user_type === 1 ||
            $has_all_client_perm ||
            (!$has_region_client_perm && !$has_only_assigned_perm && in_array($designation_id, $all_client_designations, true))
        );

        $scoped_client_ids = [];
        if (!$can_view_all_clients) {
            if ($has_region_client_perm) {
                $user_region_str = !empty($account_details->user_region) ? trim($account_details->user_region) : '';
                $u_regs = array_filter(array_map('trim', explode(',', $user_region_str)));
                if (!empty($u_regs)) {
                    $r_leads = $this->db->select('leads_id')->where_in('region', $u_regs)->get('tbl_leads')->result_array();
                    $r_lids = !empty($r_leads) ? array_column($r_leads, 'leads_id') : [];
                    $this->db->select('client_id')->from('tbl_client')->group_start();
                    if (!empty($r_lids)) {
                        $this->db->where_in('leads_id', $r_lids);
                        $this->db->or_group_start()
                            ->group_start()->where('leads_id IS NULL', null, false)->or_where('leads_id', 0)->group_end()
                            ->where_in('lead_region', $u_regs)
                            ->group_end();
                    } else {
                        $this->db->group_start()->where('leads_id IS NULL', null, false)->or_where('leads_id', 0)->group_end()
                            ->where_in('lead_region', $u_regs);
                    }
                    $this->db->group_end();
                    $r_clients = $this->db->get()->result_array();
                    $scoped_client_ids = !empty($r_clients) ? array_values(array_unique(array_map('intval', array_column($r_clients, 'client_id')))) : [0];
                } else {
                    $scoped_client_ids = [0];
                }
            } else {
                $assign_rows = $this->db->select('client_id')->from('tbl_client_assign_team')->where('user_id', $user_id)->get()->result();
                foreach ($assign_rows as $ar) {
                    if (!empty($ar->client_id)) {
                        $scoped_client_ids[] = (int)$ar->client_id;
                    }
                }
                $scoped_client_ids = array_values(array_unique($scoped_client_ids));
                if (empty($scoped_client_ids)) {
                    $scoped_client_ids = [0];
                }
            }
        }

        $apply_filters = function ($alias = 'd') use ($can_view_all_clients, $scoped_client_ids, $client_id, $status, $start_date, $end_date) {
            if (!$can_view_all_clients) {
                $this->db->where_in($alias . '.client_id', $scoped_client_ids);
            }
            if ($client_id !== '' && $client_id !== null && is_numeric($client_id) && (int)$client_id > 0) {
                $this->db->where($alias . '.client_id', (int)$client_id);
            }
            if (!empty($status)) {
                $this->db->where($alias . '.status', $status);
            }
            if (!empty($start_date) && !empty($end_date)) {
                $this->db->where('DATE(' . $alias . '.created_date) >=', $start_date);
                $this->db->where('DATE(' . $alias . '.created_date) <=', $end_date);
            } elseif (!empty($start_date)) {
                $this->db->where('DATE(' . $alias . '.created_date) >=', $start_date);
            } elseif (!empty($end_date)) {
                $this->db->where('DATE(' . $alias . '.created_date) <=', $end_date);
            }
        };

        $this->db->from('tbl_client_two_d_design d')->where('d.design_type', 'Civil Design');
        $apply_filters('d');
        $totalRecords = (int)$this->db->count_all_results();

        $this->db->select('d.*, a.fullname as uploaded_by_name, c.name as client_name, c.client_sr_id')
            ->from('tbl_client_two_d_design d')
            ->join('tbl_account_details a', 'a.user_id = d.uploaded_by', 'left')
            ->join('tbl_client c', 'c.client_id = d.client_id', 'left')
            ->where('d.design_type', 'Civil Design');
        $apply_filters('d');
        $this->db->order_by('d.id', 'DESC')->limit($limit, $offset);
        $rows = $this->db->get()->result();

        $format_files = function ($raw_upload) {
            $parsed = [];
            $urls = [];
            if (!empty($raw_upload)) {
                $decoded = json_decode($raw_upload, true);
                if (is_array($decoded)) {
                    foreach ($decoded as $f) {
                        if (is_array($f) && !empty($f['path'])) {
                            $u = base_url(ltrim((string)$f['path'], '/'));
                            $parsed[] = [
                                'fileName' => (string)($f['fileName'] ?? basename((string)$f['path'])),
                                'url'      => $u,
                                'is_image' => !empty($f['is_image']) ? 1 : 0,
                                'size'     => $f['size'] ?? null,
                            ];
                            $urls[] = $u;
                        }
                    }
                }
            }
            return [$parsed, $urls];
        };

        $data_output = [];
        foreach ($rows as $r) {
            [$files, $urls] = $format_files($r->upload_file ?? '');
            $data_output[] = [
                'id'               => (int)$r->id,
                'client_id'        => (int)$r->client_id,
                'client_name'      => !empty($r->client_name) ? $r->client_name : '-',
                'client_sr_id'     => !empty($r->client_sr_id) ? $r->client_sr_id : '-',
                'file_name'        => !empty($r->file_name) ? $r->file_name : 'Civil Drawing',
                'design_type'      => !empty($r->design_type) ? $r->design_type : 'Civil Design',
                'status'           => !empty($r->status) ? $r->status : 'Pending',
                'remark'           => $r->remark ?? '',
                'upload_url'       => $r->upload_url ?? '',
                'uploaded_by_name' => !empty($r->uploaded_by_name) ? $r->uploaded_by_name : '-',
                'created_date'     => $r->created_date ?? '',
                'files'            => $files,
                'file_urls'        => $urls,
                'source'           => 'pre_kt',
            ];
        }

        // Also include Civil Drawing after KT records if present
        if ($this->db->table_exists('tbl_client_civil_drawing_after_kt')) {
            $this->db->select('k.*, a.fullname as uploaded_by_name, c.name as client_name, c.client_sr_id')
                ->from('tbl_client_civil_drawing_after_kt k')
                ->join('tbl_account_details a', 'a.user_id = k.uploaded_by', 'left')
                ->join('tbl_client c', 'c.client_id = k.client_id', 'left');
            $apply_filters('k');
            $this->db->order_by('k.id', 'DESC')->limit($limit, $offset);
            $after_rows = $this->db->get()->result();
            foreach ($after_rows as $r) {
                [$files, $urls] = $format_files($r->upload_file ?? '');
                $data_output[] = [
                    'id'               => (int)$r->id,
                    'client_id'        => (int)$r->client_id,
                    'client_name'      => !empty($r->client_name) ? $r->client_name : '-',
                    'client_sr_id'     => !empty($r->client_sr_id) ? $r->client_sr_id : '-',
                    'file_name'        => !empty($r->file_name) ? $r->file_name : 'Civil Drawing (After KT)',
                    'design_type'      => !empty($r->design_type) ? $r->design_type : 'Civil Design (After KT)',
                    'status'           => !empty($r->status) ? $r->status : 'Pending',
                    'remark'           => $r->remark ?? '',
                    'upload_url'       => $r->upload_url ?? '',
                    'uploaded_by_name' => !empty($r->uploaded_by_name) ? $r->uploaded_by_name : '-',
                    'created_date'     => $r->created_date ?? '',
                    'files'            => $files,
                    'file_urls'        => $urls,
                    'source'           => 'after_kt',
                ];
            }
        }

        $total_pages = $limit > 0 ? (int)ceil($totalRecords / $limit) : 0;

        echo json_encode([
            'status'      => true,
            'message'     => 'Civil Drawing list fetched successfully',
            'page'        => $page,
            'limit'       => $limit,
            'total'       => $totalRecords,
            'total_pages' => $total_pages,
            'can_edit'    => ($user_type === 1 || check_permission('civil_drawing_add_edit', $user_id)),
            'data'        => $data_output,
        ]);
    }

    /**
     * Mobile API: Team Attendance Sheet, Out-of-Range Approvals & Team Leave Requests
     * Available to Team Leaders (department_head_id, team_leader=1, reporting_to/team_leader_id managers) & Admins.
     */
    public function get_team_attendance()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');
        $this->load->helper('admin_helper');

        $user = validate_api_token();
        $user_id = (!empty($user) && !empty($user->user_id)) ? (int)$user->user_id : (int)$this->input->get_post('user_id', true);
        if ($user_id <= 0) {
            $user_id = (int)$this->session->userdata('user_id');
        }
        if ($user_id <= 0) {
            $this->output->set_status_header(401);
            echo json_encode(['status' => false, 'message' => 'Authentication required']);
            return;
        }

        $user_row = $this->db->select('user_id, role_id')->where('user_id', $user_id)->get('tbl_users')->row();
        $is_admin = (!empty($user_row) && (int)$user_row->role_id === 1);
        $is_leader = is_team_leader_user($user_id);

        if (!$is_admin && !$is_leader) {
            $this->output->set_status_header(403);
            echo json_encode(['status' => false, 'message' => 'Access denied. Team Leader or Admin privileges required.']);
            return;
        }

        $json = json_decode(file_get_contents('php://input'), true);
        if (!is_array($json)) {
            $json = [];
        }
        $selected_date = trim((string)($json['date'] ?? $this->input->get_post('date', true) ?? ''));
        if ($selected_date === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $selected_date)) {
            $selected_date = date('Y-m-d');
        }
        $selected_dept_id = (int)($json['department_id'] ?? $this->input->get_post('department_id', true) ?? 0);

        $available_departments = $is_admin
            ? $this->db->order_by('deptname', 'ASC')->get('tbl_departments')->result()
            : get_team_leader_departments($user_id);

        $dept_list = [];
        foreach ($available_departments as $d) {
            $dept_list[] = [
                'departments_id' => (int)$d->departments_id,
                'deptname'       => (string)$d->deptname,
            ];
        }

        $team_members = [];
        if ($is_admin) {
            $this->db->select('u.user_id, u.username, u.email, ad.fullname, ad.employment_id, ad.emp_code, ad.avatar, ad.mobile, des.designations, dep.deptname, dep.departments_id');
            $this->db->from('tbl_users u');
            $this->db->join('tbl_account_details ad', 'ad.user_id = u.user_id', 'left');
            $this->db->join('tbl_designations des', 'des.designations_id = ad.designations_id', 'left');
            $this->db->join('tbl_departments dep', 'dep.departments_id = des.departments_id', 'left');
            if ($selected_dept_id > 0) {
                $this->db->where('dep.departments_id', $selected_dept_id);
            }
            $this->db->where('u.activated', 1);
            $this->db->where('u.banned', 0);
            $this->db->where('u.role_id !=', 2);
            $this->db->order_by('ad.fullname', 'ASC');
            $team_members = $this->db->get()->result();
        } else {
            $scoped_ids = get_team_leader_member_ids($user_id, $selected_dept_id > 0 ? $selected_dept_id : null, false);
            if (!empty($scoped_ids)) {
                $this->db->select('u.user_id, u.username, u.email, ad.fullname, ad.employment_id, ad.emp_code, ad.avatar, ad.mobile, des.designations, dep.deptname, dep.departments_id');
                $this->db->from('tbl_users u');
                $this->db->join('tbl_account_details ad', 'ad.user_id = u.user_id', 'left');
                $this->db->join('tbl_designations des', 'des.designations_id = ad.designations_id', 'left');
                $this->db->join('tbl_departments dep', 'dep.departments_id = des.departments_id', 'left');
                $this->db->where_in('u.user_id', $scoped_ids);
                $this->db->where('u.activated', 1);
                $this->db->where('u.banned', 0);
                $this->db->order_by('ad.fullname', 'ASC');
                $team_members = $this->db->get()->result();
            }
        }

        $team_user_ids = [];
        foreach ($team_members as $tm) {
            $team_user_ids[] = (int)$tm->user_id;
        }

        $summary = [
            'total_members'  => count($team_members),
            'present'        => 0,
            'pending'        => 0,
            'absent'         => 0,
            'leave'          => 0,
            'pending_leaves' => 0,
        ];
        $attendance_data   = [];
        $pending_approvals = [];
        $team_leaves       = [];

        $resolve_media_url = function ($raw_path) {
            $raw = trim((string)$raw_path);
            if ($raw === '') {
                return null;
            }
            if (strpos($raw, 'data:image') === 0 || strpos($raw, 'http://') === 0 || strpos($raw, 'https://') === 0) {
                return $raw;
            }
            return base_url(ltrim($raw, '/'));
        };

        if (!empty($team_user_ids)) {
            $atts = $this->db->where_in('user_id', $team_user_ids)->where('date_in', $selected_date)->get('tbl_attendance')->result();
            $att_by_user = [];
            foreach ($atts as $at) {
                $att_by_user[(int)$at->user_id] = $at;
            }

            $leaves_today = $this->db->where_in('user_id', $team_user_ids)
                ->where('application_status', 2)
                ->where('leave_start_date <=', $selected_date)
                ->where('leave_end_date >=', $selected_date)
                ->get('tbl_leave_application')
                ->result();
            $leave_by_user = [];
            foreach ($leaves_today as $lv) {
                $leave_by_user[(int)$lv->user_id] = $lv;
            }

            $face_log_by_user = [];
            if ($this->db->table_exists('tbl_attendance_face_logs')) {
                $flogs = $this->db->where_in('user_id', $team_user_ids)
                    ->like('punch_time', $selected_date)
                    ->order_by('log_id', 'DESC')
                    ->get('tbl_attendance_face_logs')
                    ->result();
                foreach ($flogs as $fl) {
                    $fuid = (int)$fl->user_id;
                    if (!isset($face_log_by_user[$fuid])) {
                        $face_log_by_user[$fuid] = $fl;
                    }
                }
            }

            foreach ($team_members as $m) {
                $uid = (int)$m->user_id;
                $at  = $att_by_user[$uid] ?? null;
                $lv  = $leave_by_user[$uid] ?? null;
                $fl  = $face_log_by_user[$uid] ?? null;

                $total_seconds = 0;
                $in_time       = null;
                $out_time      = null;
                $clock_first   = null;

                if (!empty($at)) {
                    $clocks = $this->db->where('attendance_id', (int)$at->attendance_id)->order_by('clock_id', 'ASC')->get('tbl_clock')->result();
                    if (!empty($clocks)) {
                        $clock_first = reset($clocks);
                        $last_c      = end($clocks);
                        $in_time     = !empty($clock_first->clockin_time) ? $clock_first->clockin_time : null;
                        $out_time    = !empty($last_c->clockout_time) && $last_c->clockout_time !== '00:00:00' ? $last_c->clockout_time : null;
                        foreach ($clocks as $c) {
                            if (!empty($c->clockin_time) && !empty($c->clockout_time) && $c->clockout_time !== '00:00:00') {
                                $total_seconds += max(0, strtotime($c->clockout_time) - strtotime($c->clockin_time));
                            } elseif (!empty($c->clockin_time) && (empty($c->clockout_time) || $c->clockout_time === '00:00:00') && $selected_date === date('Y-m-d')) {
                                $total_seconds += max(0, time() - strtotime($c->clockin_time));
                            }
                        }
                    }
                }

                $status       = 'absent';
                $status_code  = 0;
                $status_label = 'Absent';
                if (!empty($lv)) {
                    $status       = 'leave';
                    $status_code  = 3;
                    $status_label = 'On Leave';
                    $summary['leave']++;
                } elseif (!empty($at)) {
                    if ((int)$at->attendance_status === 1) {
                        $status       = 'present';
                        $status_code  = 1;
                        $status_label = 'Present';
                        $summary['present']++;
                    } elseif ((int)$at->attendance_status === 2) {
                        $status       = 'pending';
                        $status_code  = 2;
                        $status_label = 'Pending Approval (Out of Range)';
                        $summary['pending']++;
                    } else {
                        $status       = 'absent';
                        $status_code  = 0;
                        $status_label = 'Absent / Rejected';
                        $summary['absent']++;
                    }
                } else {
                    $summary['absent']++;
                }

                $hours         = (int)floor($total_seconds / 3600);
                $minutes       = (int)floor(($total_seconds % 3600) / 60);
                $work_duration = ($hours > 0 || $minutes > 0) ? "{$hours}h {$minutes}m" : '-';
                $lat           = !empty($fl->lat) ? (string)$fl->lat : (!empty($clock_first->latitude) ? (string)$clock_first->latitude : '');
                $lng           = !empty($fl->lng) ? (string)$fl->lng : (!empty($clock_first->longitude) ? (string)$clock_first->longitude : '');
                $dist          = (!empty($fl->distance_from_office) && floatval($fl->distance_from_office) < 999000) ? round(floatval($fl->distance_from_office)) . 'm' : '';
                $raw_photo     = !empty($fl->photo_path) ? $fl->photo_path : (!empty($fl->photo_thumbnail) ? $fl->photo_thumbnail : '');

                $attendance_data[] = [
                    'user_id'       => $uid,
                    'attendance_id' => !empty($at) ? (int)$at->attendance_id : null,
                    'fullname'      => (string)($m->fullname ?: $m->username),
                    'emp_code'      => (string)($m->emp_code ?: ($m->employment_id ?: $m->username)),
                    'deptname'      => (string)($m->deptname ?: '-'),
                    'designations'  => (string)($m->designations ?: ''),
                    'avatar'        => $resolve_media_url($m->avatar ?? ''),
                    'photo'         => $resolve_media_url($raw_photo),
                    'status'        => $status,
                    'status_code'   => $status_code,
                    'status_label'  => $status_label,
                    'clockin_time'  => $in_time ? date('h:i A', strtotime($in_time)) : '-',
                    'clockout_time' => $out_time ? date('h:i A', strtotime($out_time)) : ($in_time ? 'Working' : '-'),
                    'work_duration' => $work_duration,
                    'lat'           => $lat,
                    'lng'           => $lng,
                    'address'       => (string)(!empty($fl->address) ? $fl->address : (!empty($clock_first->location) ? $clock_first->location : '')),
                    'distance'      => $dist,
                    'maps_url'      => ($lat !== '' && $lng !== '') ? 'https://www.google.com/maps?q=' . urlencode($lat . ',' . $lng) : '',
                    'is_inside_geo' => isset($fl->is_inside_geofence) ? (int)$fl->is_inside_geofence : null,
                    'can_approve'   => ($status_code === 2 && !empty($at) && $uid !== $user_id),
                ];
            }

            // Pending out-of-range attendance approvals across all dates for this team
            $pend_rows = $this->db->select('a.*, ad.fullname, ad.employment_id, ad.emp_code, ad.avatar, des.designations, dep.deptname')
                ->from('tbl_attendance a')
                ->join('tbl_account_details ad', 'ad.user_id = a.user_id', 'left')
                ->join('tbl_designations des', 'des.designations_id = ad.designations_id', 'left')
                ->join('tbl_departments dep', 'dep.departments_id = des.departments_id', 'left')
                ->where('a.attendance_status', 2)
                ->where_in('a.user_id', $team_user_ids)
                ->order_by('a.date_in', 'DESC')
                ->limit(100)
                ->get()
                ->result();

            foreach ($pend_rows as $p) {
                $clock    = $this->db->where('attendance_id', (int)$p->attendance_id)->order_by('clock_id', 'ASC')->get('tbl_clock')->row();
                $face_log = $this->db->table_exists('tbl_attendance_face_logs')
                    ? $this->db->where('attendance_id', (int)$p->attendance_id)->order_by('log_id', 'DESC')->get('tbl_attendance_face_logs')->row()
                    : null;
                $lat  = (!empty($clock->latitude)) ? (string)$clock->latitude : (!empty($face_log->lat) ? (string)$face_log->lat : '');
                $lng  = (!empty($clock->longitude)) ? (string)$clock->longitude : (!empty($face_log->lng) ? (string)$face_log->lng : '');
                $loc  = (!empty($clock->location)) ? (string)$clock->location : (!empty($face_log->address) ? (string)$face_log->address : '');
                $dist = (!empty($face_log->distance_from_office) && floatval($face_log->distance_from_office) < 999000) ? round(floatval($face_log->distance_from_office)) . 'm' : '';
                $p_raw = (!empty($face_log->photo_path)) ? $face_log->photo_path : (!empty($face_log->photo_thumbnail) ? $face_log->photo_thumbnail : '');

                $pending_approvals[] = [
                    'attendance_id' => (int)$p->attendance_id,
                    'user_id'       => (int)$p->user_id,
                    'fullname'      => (string)($p->fullname ?: 'Employee #' . $p->user_id),
                    'emp_code'      => (string)($p->emp_code ?: ($p->employment_id ?: '')),
                    'deptname'      => (string)($p->deptname ?: '-'),
                    'designations'  => (string)($p->designations ?: ''),
                    'avatar'        => $resolve_media_url($p->avatar ?? ''),
                    'photo'         => $resolve_media_url($p_raw),
                    'date'          => (string)$p->date_in,
                    'clockin'       => (!empty($clock->clockin_time)) ? date('h:i A', strtotime($clock->clockin_time)) : '-',
                    'clockout'      => (!empty($clock->clockout_time) && $clock->clockout_time !== '00:00:00') ? date('h:i A', strtotime($clock->clockout_time)) : '-',
                    'lat'           => $lat,
                    'lng'           => $lng,
                    'location'      => $loc,
                    'distance'      => $dist,
                    'maps_url'      => ($lat !== '' && $lng !== '') ? 'https://www.google.com/maps?q=' . urlencode($lat . ',' . $lng) : '',
                    'comments'      => !empty($clock->comments) ? (string)$clock->comments : '',
                ];
            }

            // Team leave requests (Pending first, then recent)
            $leave_rows = $this->db->select('la.*, ad.fullname, ad.employment_id, ad.emp_code, ad.avatar, des.designations, dep.deptname, lc.leave_category, ap_ad.fullname AS approved_by_name')
                ->from('tbl_leave_application la')
                ->join('tbl_account_details ad', 'ad.user_id = la.user_id', 'left')
                ->join('tbl_designations des', 'des.designations_id = ad.designations_id', 'left')
                ->join('tbl_departments dep', 'dep.departments_id = des.departments_id', 'left')
                ->join('tbl_leave_category lc', 'lc.leave_category_id = la.leave_category_id', 'left')
                ->join('tbl_account_details ap_ad', 'ap_ad.user_id = la.approve_by', 'left')
                ->where_in('la.user_id', $team_user_ids)
                ->order_by('FIELD(la.application_status, 1, 2, 3), la.leave_application_id DESC', '', false)
                ->limit(150)
                ->get()
                ->result();

            foreach ($leave_rows as $lr) {
                $astat = (int)$lr->application_status;
                if ($astat === 1) {
                    $summary['pending_leaves']++;
                }
                $stext = ($astat === 2) ? 'Approved' : (($astat === 3) ? 'Rejected' : 'Pending');
                $end_d = (!empty($lr->leave_end_date) && $lr->leave_end_date !== '0000-00-00') ? $lr->leave_end_date : $lr->leave_start_date;
                $days_cnt = 1;
                if ($lr->leave_type === 'multiple_days' && !empty($lr->leave_start_date) && !empty($end_d)) {
                    $days_cnt = max(1, (int)floor((strtotime($end_d) - strtotime($lr->leave_start_date)) / 86400) + 1);
                }
                $dur_lbl = ($lr->leave_type === 'hours' && !empty($lr->hours))
                    ? ($lr->hours . ' hr(s)')
                    : ($days_cnt . ' day(s)');

                $team_leaves[] = [
                    'leave_application_id' => (int)$lr->leave_application_id,
                    'user_id'              => (int)$lr->user_id,
                    'fullname'             => (string)($lr->fullname ?: 'Employee #' . $lr->user_id),
                    'emp_code'             => (string)($lr->emp_code ?: ($lr->employment_id ?: '')),
                    'deptname'             => (string)($lr->deptname ?: '-'),
                    'designations'         => (string)($lr->designations ?: ''),
                    'avatar'               => $resolve_media_url($lr->avatar ?? ''),
                    'leave_category_id'    => (int)$lr->leave_category_id,
                    'category_name'        => (string)($lr->leave_category ?: 'Leave'),
                    'leave_type'           => (string)$lr->leave_type,
                    'leave_start_date'     => (string)$lr->leave_start_date,
                    'leave_end_date'       => (string)$end_d,
                    'hours'                => $lr->hours ? (string)$lr->hours : '',
                    'duration_label'       => $dur_lbl,
                    'reason'               => (string)($lr->reason ?? ''),
                    'application_status'   => $astat,
                    'status_text'          => $stext,
                    'comments'             => (string)($lr->comments ?? ''),
                    'approved_by_name'     => (string)($lr->approved_by_name ?? ''),
                    'application_date'     => (string)($lr->application_date ?? ''),
                    'can_act'              => ((int)$lr->user_id !== $user_id),
                ];
            }
        }

        echo json_encode([
            'status'                => true,
            'selected_date'         => $selected_date,
            'selected_dept_id'      => $selected_dept_id,
            'is_admin'              => $is_admin,
            'available_departments' => $dept_list,
            'summary'               => $summary,
            'attendance_data'       => $attendance_data,
            'pending_approvals'     => $pending_approvals,
            'team_leaves'           => $team_leaves,
        ]);
    }

    /**
     * Mobile API: Approve or Reject Out-of-Range Team Attendance Punch
     */
    public function team_attendance_action()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');
        $this->load->helper('admin_helper');

        $user = validate_api_token();
        $user_id = (!empty($user) && !empty($user->user_id)) ? (int)$user->user_id : (int)$this->input->post('user_id', true);
        if ($user_id <= 0) {
            $user_id = (int)$this->session->userdata('user_id');
        }
        if ($user_id <= 0) {
            $this->output->set_status_header(401);
            echo json_encode(['status' => false, 'message' => 'Authentication required']);
            return;
        }

        $json = json_decode(file_get_contents('php://input'), true);
        if (!is_array($json)) {
            $json = [];
        }
        $attendance_id = (int)($json['attendance_id'] ?? $this->input->post('attendance_id', true));
        $action_raw    = strtolower(trim((string)($json['action'] ?? $json['status'] ?? $this->input->post('action', true) ?? $this->input->post('status', true) ?? '')));

        if ($attendance_id <= 0) {
            echo json_encode(['status' => false, 'message' => 'Invalid attendance ID.']);
            return;
        }
        $att = $this->db->where('attendance_id', $attendance_id)->get('tbl_attendance')->row();
        if (empty($att)) {
            echo json_encode(['status' => false, 'message' => 'Attendance record not found.']);
            return;
        }
        if ((int)$att->user_id === $user_id || !can_leader_manage_employee($user_id, (int)$att->user_id)) {
            $this->output->set_status_header(403);
            echo json_encode(['status' => false, 'message' => 'Unauthorized action. Only Admin or assigned Team Leader can manage this attendance.']);
            return;
        }

        $new_status = null;
        if (in_array($action_raw, ['approve', 'approved', 'present', '1'], true)) {
            $new_status = 1;
        } elseif (in_array($action_raw, ['reject', 'rejected', 'absent', '0'], true)) {
            $new_status = 0;
        }
        if ($new_status === null) {
            echo json_encode(['status' => false, 'message' => 'Invalid action specified.']);
            return;
        }

        $this->db->where('attendance_id', $attendance_id)->update('tbl_attendance', [
            'attendance_status' => $new_status,
        ]);

        $emp_acc  = $this->db->where('user_id', (int)$att->user_id)->get('tbl_account_details')->row();
        $emp_name = !empty($emp_acc->fullname) ? $emp_acc->fullname : 'Employee';
        $act_acc  = $this->db->where('user_id', $user_id)->get('tbl_account_details')->row();
        $act_name = !empty($act_acc->fullname) ? $act_acc->fullname : 'Team Leader';
        $msg_txt  = 'Attendance on ' . $att->date_in . ' marked ' . ($new_status === 1 ? 'Approved (Present)' : 'Rejected (Absent)') . ' by ' . $act_name;

        add_notification([
            'to_user_id'   => (int)$att->user_id,
            'from_user_id' => $user_id,
            'description'  => $msg_txt,
            'icon'         => ($new_status === 1 ? 'check-circle' : 'times-circle'),
            'link'         => 'admin/attendance/my_attendance',
            'value'        => $msg_txt,
        ]);
        show_notification([(int)$att->user_id]);

        $emp_user = $this->db->select('fcm_token, device_type')->where('user_id', (int)$att->user_id)->get('tbl_users')->row();
        if (!empty($emp_user->fcm_token)) {
            $this->load->library('notification_lib');
            try {
                $this->notification_lib->send_app_notification_target(
                    'Attendance ' . ($new_status === 1 ? 'Approved' : 'Rejected'),
                    $msg_txt,
                    null,
                    $emp_user->fcm_token,
                    $emp_user->device_type ?? null,
                    ['type' => 'attendance_status', 'section' => 'myAttendance', 'attendance_id' => (string)$attendance_id]
                );
            } catch (\Throwable $e) {
            }
        }

        echo json_encode([
            'status'            => true,
            'attendance_status' => $new_status,
            'message'           => 'Attendance for ' . $emp_name . ' (' . $att->date_in . ') has been ' . ($new_status === 1 ? 'APPROVED (Present)' : 'REJECTED (Absent)') . '.',
        ]);
    }

    /**
     * Mobile API: Approve or Reject Team Member Leave Application
     */
    public function team_leave_action()
    {
        header('Content-Type: application/json');
        $this->load->helper('api_helper');
        $this->load->helper('admin_helper');

        $user = validate_api_token();
        $user_id = (!empty($user) && !empty($user->user_id)) ? (int)$user->user_id : (int)$this->input->post('user_id', true);
        if ($user_id <= 0) {
            $user_id = (int)$this->session->userdata('user_id');
        }
        if ($user_id <= 0) {
            $this->output->set_status_header(401);
            echo json_encode(['status' => false, 'message' => 'Authentication required']);
            return;
        }

        $json = json_decode(file_get_contents('php://input'), true);
        if (!is_array($json)) {
            $json = [];
        }
        $leave_id   = (int)($json['leave_application_id'] ?? $this->input->post('leave_application_id', true));
        $action_raw = strtolower(trim((string)($json['action'] ?? $json['status'] ?? $this->input->post('action', true) ?? $this->input->post('status', true) ?? '')));
        $comment    = trim((string)($json['comment'] ?? $this->input->post('comment', true) ?? ''));

        $target_status = 0;
        if (in_array($action_raw, ['approve', 'approved', 'accept', '2'], true)) {
            $target_status = 2;
        } elseif (in_array($action_raw, ['reject', 'rejected', '3'], true)) {
            $target_status = 3;
        } elseif (in_array($action_raw, ['pending', '1'], true)) {
            $target_status = 1;
        }

        $res = validate_and_apply_leave_status_change($leave_id, $target_status, $user_id, $comment);
        if (empty($res['ok']) && (!empty($res['http_code']) && (int)$res['http_code'] === 403 || stripos((string)($res['message'] ?? ''), 'Permission denied') !== false || stripos((string)($res['message'] ?? ''), 'cannot approve or reject your own') !== false)) {
            $this->output->set_status_header(403);
        }
        echo json_encode([
            'status'             => !empty($res['ok']),
            'application_status' => $res['application_status'] ?? null,
            'status_text'        => $res['status_text'] ?? '',
            'message'            => $res['message'] ?? 'Unable to update leave status.',
        ]);
    }

}
