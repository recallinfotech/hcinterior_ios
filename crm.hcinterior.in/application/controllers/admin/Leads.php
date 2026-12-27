<?php
//error_reporting(E_ALL);
 //ini_set('display_errors', 1);
if (!defined('BASEPATH'))
    exit('No direct script access allowed');
    use PhpOffice\PhpSpreadsheet\Spreadsheet;
    use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
class Leads extends Admin_Controller
{

    public function __construct()
    {
        parent::__construct();
        $this->load->model('items_model');
          $this->load->model('tasks_model');
		$this->load->library('notification_lib');
    }

 public function index($id = NULL)
    {
        if (
            $this->session->userdata('user_type') == 1
            && $this->db->table_exists('tbl_lead_user_map')
            && method_exists($this->items_model, 'has_lead_user_map')
            && !$this->items_model->has_lead_user_map()
            && method_exists($this->items_model, 'backfill_lead_user_map_all')
        ) {
            $this->items_model->backfill_lead_user_map_all();
        }
        $data['title'] = lang('all_leads');

        // get all leads status

        $data['active'] = 1;


        $data['subview'] = $this->load->view('admin/leads/all_leads', $data, TRUE);
        $this->load->view('admin/_layout_main', $data); //page load
    }

    
    public function call_logs($id = NULL)
    {
        $data['title'] = lang('all_leads');

        // get all leads status

        $data['active'] = 1;


        $data['subview'] = $this->load->view('admin/leads/call_logs', $data, TRUE);
        $this->load->view('admin/_layout_main', $data); //page load
    }
    
    public function reminder_list()
{
    $data['title'] = lang('Reminder List');
    $data['active'] = 2;

    // Get current user details
    $user_id = $this->session->userdata('user_id');
    $this->db->where('user_id', $user_id);
    $current_user = $this->db->get('tbl_account_details')->row();

    $is_team_leader = !empty($current_user) && $current_user->team_leader == 1;
    $is_regional_manager = !empty($current_user) && $current_user->regional_manager == 1;
    $is_admin = $this->session->userdata('user_type') == 1;
 
    // Start building query
    if (!empty($_GET['filter_date'])) {
        $filter_date = $_GET['filter_date'];
        $this->db->where('DATE(tbl_reminders.date)', $filter_date);
    }

    $this->db->select('tbl_reminders.*, tbl_leads.leads_id, tbl_leads.contact_name, tbl_leads.phone, tbl_account_details.fullname');
    $this->db->from('tbl_reminders');
    $this->db->join('tbl_leads', 'tbl_leads.leads_id = tbl_reminders.module_id', 'left');
    $this->db->join('tbl_account_details', 'tbl_account_details.user_id = tbl_reminders.created_by', 'left');
    $this->db->where('tbl_reminders.module', 'leads');
    $designation_id = $this->session->userdata('designations_id');
if ($is_admin || $is_regional_manager || $designation_id == 158) {
    // Admins, Regional Managers & Digital Marketing Manager → see all
} elseif ($is_team_leader) {
    // Team Leaders → only where they are in permission JSON
    $this->db->where("JSON_CONTAINS_PATH(tbl_leads.permission, 'one', '$.\"$user_id\"')", NULL, FALSE);

} else {
    // Normal users → only their own reminders
    $this->db->where('tbl_reminders.created_by', $user_id);
}
  

    $this->db->order_by('tbl_reminders.reminder_id', 'DESC');
    $data['reminders'] = $this->db->get()->result();

    $data['subview'] = $this->load->view('admin/leads/reminder_list', $data, TRUE);
    $this->load->view('admin/_layout_main', $data); // page load
}


public function reminder_today()
{
    $data['title'] = lang('Reminder List');
    $data['active'] = 1;

    $user_id = $this->session->userdata('user_id');
    $user_type = $this->session->userdata('user_type');

    // Get current user details
    $this->db->where('user_id', $user_id);
    $current_user = $this->db->get('tbl_account_details')->row();

    $is_team_leader = !empty($current_user) && $current_user->team_leader == 1;
    $is_regional_manager = !empty($current_user) && $current_user->regional_manager == 1;
    $is_admin = $user_type == 1;
    $designation_id = $this->session->userdata('designations_id');

    // Filter by today's date
    $today = date('Y-m-d');
    $this->db->where('DATE(tbl_reminders.date)', $today);

      $designation_id = $this->session->userdata('designations_id');
if ($is_admin || $is_regional_manager || $designation_id == 158) {
    // Admins, Regional Managers & Digital Marketing Manager → see all
} elseif ($is_team_leader) {
    // Team Leaders → only where they are in permission JSON
    $this->db->where("JSON_CONTAINS_PATH(tbl_leads.permission, 'one', '$.\"$user_id\"')", NULL, FALSE);

} else {
    // Normal users → only their own reminders
    $this->db->where('tbl_reminders.created_by', $user_id);
}
    // Join and fetch
    $this->db->select('tbl_reminders.*, tbl_leads.leads_id, tbl_leads.contact_name, tbl_leads.phone, tbl_account_details.fullname');
    $this->db->from('tbl_reminders');
    $this->db->join('tbl_leads', 'tbl_leads.leads_id = tbl_reminders.module_id', 'left');
    $this->db->join('tbl_account_details', 'tbl_account_details.user_id = tbl_reminders.created_by', 'left');
    $this->db->where('tbl_reminders.module', 'leads');
    $this->db->order_by('tbl_reminders.reminder_id', 'DESC');
    $data['reminders'] = $this->db->get()->result();

    $data['subview'] = $this->load->view('admin/leads/reminder_today', $data, TRUE);
    $this->load->view('admin/_layout_main', $data);
}
public function get_status_logs_by_lead($lead_id)
{

    
    $user_id = $this->session->userdata('user_id');
    $user_type = $this->session->userdata('user_type');

    $this->db->where('user_id', $user_id);
    $current_user = $this->db->get('tbl_account_details')->row();

    $is_team_leader = !empty($current_user) && $current_user->team_leader == 1;
    $is_regional_manager = !empty($current_user) && $current_user->regional_manager == 1;
    $is_admin = $user_type == 1;
    $designation_id = $this->session->userdata('designations_id');


    $this->db->select('
        sl.*, 
        l.leads_id, 
        l.phone, 
        l.contact_name, 
        u.fullname as updated_by_name, 
        ls.lead_status as status_name
    ');
    $this->db->from('tbl_status_log sl');
    $this->db->join('tbl_leads l', 'l.leads_id = sl.lead_id', 'left');
    $this->db->join('tbl_account_details u', 'u.user_id = sl.update_by', 'left');
    $this->db->join('tbl_lead_status ls', 'ls.lead_status_id = sl.status', 'left');
    $this->db->where('sl.lead_id', $lead_id);
    $this->db->order_by('sl.createdate', 'DESC');
    
    if (!$is_team_leader && !$is_regional_manager && !$is_admin && $designation_id != 158) {
        $this->db->where('sl.update_by', $user_id);
    }
    $logs = $this->db->get()->result();

    $html = '<table class="table table-bordered table-striped">';
    $html .= '<thead><tr>
                <th>#</th>
                <th>Status</th>
                <th>Updated By</th>
                <th>Date</th>
            </tr></thead><tbody>';

    if (!empty($logs)) {
        $i = 1;
        foreach ($logs as $log) {
            $html .= '<tr>
                        <td>' . $i++ . '</td>
                        <td>' . ($log->status_name ?? 'N/A') . '</td>
                        <td>' . ($log->updated_by_name ?? 'N/A') . '</td>
                        <td>' . (!empty($log->createdate) ? date('d M Y H:i A', strtotime($log->createdate)) : 'N/A') . '</td>
                    </tr>';
        }
    } else {
        $html .= '<tr><td colspan="4" class="text-center">No logs found.</td></tr>';
    }

    $html .= '</tbody></table>';

    echo $html;
}

 public function lead_status_log()
{
    $data['title'] = lang('Status Logs');
    $data['active'] = 1;

    $user_id = $this->session->userdata('user_id');
    $user_type = $this->session->userdata('user_type');

    $this->db->where('user_id', $user_id);
    $current_user = $this->db->get('tbl_account_details')->row();

    $is_team_leader = !empty($current_user) && $current_user->team_leader == 1;
    $is_regional_manager = !empty($current_user) && $current_user->regional_manager == 1;
    $is_admin = $user_type == 1;
    $designation_id = $this->session->userdata('designations_id');

    // Get filters from GET
    $sub_status = $this->input->get('sub_status');
    $status_date = $this->input->get('status_date');
    $user_id_filter = $this->input->get('user_id'); // ✅ new

    $this->db->select('
        sl.*, 
        l.leads_id, 
        l.phone, 
        l.contact_name, 
        l.created_time, 
        u.fullname as updated_by_name, 
        ls.lead_status as status_name
    ');
    $this->db->from('tbl_status_log sl');
    $this->db->join('tbl_leads l', 'l.leads_id = sl.lead_id', 'left');
    $this->db->join('tbl_account_details u', 'u.user_id = sl.update_by', 'left');
    $this->db->join('tbl_lead_status ls', 'ls.lead_status_id = sl.status', 'left');

    if (!$is_team_leader && !$is_regional_manager && !$is_admin) {
        $this->db->where('sl.update_by', $user_id); // normal user
    } elseif (!empty($user_id_filter)) {
        $this->db->where('sl.update_by', $user_id_filter); // ✅ user filter
    }

    if (!empty($sub_status)) {
        $this->db->where('sl.status', $sub_status);
    }
    if (!empty($status_date)) {
        $this->db->where('DATE(sl.createdate)', $status_date);
    }

    $data['tbl_status_log'] = [];

    // ✅ Get only users who are involved in status log
    $this->db->select('DISTINCT(sl.update_by), u.fullname');
    $this->db->from('tbl_status_log sl');
    $this->db->join('tbl_account_details u', 'u.user_id = sl.update_by', 'left');
    $data['associated_users'] = $this->db->get()->result();

    $data['all_statuses'] = $this->db->get('tbl_lead_status')->result();

    // ✅ Pass to view
    $data['sub_status'] = $sub_status;
    $data['user_id_filter'] = $user_id_filter;

    $this->db->select('ls.lead_status, COUNT(*) as total');
$this->db->from('tbl_status_log sl');
$this->db->join('tbl_lead_status ls', 'ls.lead_status_id = sl.status', 'left');

if (!$is_team_leader && !$is_regional_manager && !$is_admin && $designation_id != 158) {
    $this->db->where('sl.update_by', $user_id);
} elseif (!empty($user_id_filter)) {
    $this->db->where('sl.update_by', $user_id_filter);
}
if (!empty($status_date)) {
    $this->db->where('DATE(sl.createdate)', $status_date);
}

$this->db->group_by('sl.status');
$status_counts_raw = $this->db->get()->result();

// Format result into array for easy access in view
$status_counts = [];
foreach ($status_counts_raw as $row) {
    $status_counts[$row->lead_status] = $row->total;
}
$data['status_counts'] = $status_counts;
//print_r($status_counts);



    $data['subview'] = $this->load->view('admin/leads/lead_status_log', $data, TRUE);
    $this->load->view('admin/_layout_main', $data);
}




public function statusLogList()
{
    $limit  = $_POST['length'];
    $start  = $_POST['start'];

    $sub_status = $_POST['sub_status'];
    $status_date = $_POST['status_date'];
    $user_id_filter = $_POST['user_id'];

    $user_id = $this->session->userdata('user_id');
    $user_type = $this->session->userdata('user_type');

    $this->db->where('user_id', $user_id);
    $current_user = $this->db->get('tbl_account_details')->row();

    $is_team_leader = !empty($current_user) && $current_user->team_leader == 1;
    $is_regional_manager = !empty($current_user) && $current_user->regional_manager == 1;
    $is_admin = $user_type == 1;
    $designation_id = $this->session->userdata('designations_id');

    // MAIN QUERY
    $this->db->select('
        sl.*, 
        l.leads_id, 
        l.phone, 
        l.contact_name, 
        l.created_time, 
        u.fullname as updated_by_name, 
        ls.lead_status as status_name
    ');
    $this->db->from('tbl_status_log sl');
    $this->db->join('tbl_leads l', 'l.leads_id = sl.lead_id', 'left');
    $this->db->join('tbl_account_details u', 'u.user_id = sl.update_by', 'left');
    $this->db->join('tbl_lead_status ls', 'ls.lead_status_id = sl.status', 'left');

    // permissions
    if (!$is_team_leader && !$is_regional_manager && !$is_admin && $designation_id != 158) {
        $this->db->where('sl.update_by', $user_id);
    } elseif (!empty($user_id_filter)) {
        $this->db->where('sl.update_by', $user_id_filter);
    }

    if (!empty($sub_status)) {
        $this->db->where('sl.status', $sub_status);
    }

    if (!empty($status_date)) {
        $this->db->where('DATE(sl.createdate)', $status_date);
    }

    // count before limit
    $total = $this->db->count_all_results('', false);

    // pagination
    $this->db->limit($limit, $start);
    $this->db->order_by('sl.createdate', 'DESC');

    $query = $this->db->get()->result();

    $data = [];
    $i = $start + 1;

    foreach ($query as $log) {

        $row = [];

        $row[] = $i++;
        $row[] = '<a href="'.base_url('admin/leads/leads_details/'.$log->leads_id).'">'
                    .($log->contact_name ?? 'N/A').' ('.($log->phone ?? 'N/A').')
                 </a>';

        $row[] = !empty($log->created_time) ? date('d M Y H:i A', strtotime($log->created_time)) : 'N/A';

        $row[] = $log->status_name ?? 'N/A';
        $row[] = $log->updated_by_name ?? 'N/A';

        $row[] = !empty($log->createdate) ? date('d M Y H:i A', strtotime($log->createdate)) : 'N/A';

        $row[] = '<a href="'.base_url('admin/leads/leads_details/'.$log->leads_id).'" 
                    class="btn btn-primary btn-xs">
                    <i class="fa fa-pencil-square-o"></i>
                  </a>';

        $data[] = $row;
    }

    echo json_encode([
        "draw" => $_POST['draw'],
        "recordsTotal" => $total,
        "recordsFiltered" => $total,
        "data" => $data
    ]);
}




public function reminder_delete($id = null)
{
    if (!empty($id)) {
        $this->db->where('reminder_id', $id);
        $this->db->delete('tbl_reminders');

        $type = "success";
        $message = "Reminder deleted successfully!";
    } else {
        $type = "error";
        $message = "Invalid Reminder ID.";
    }

    set_message($type, $message);
    redirect('admin/leads/reminder_list');
}
    

    public function create($id = NULL)
    {
        if ($this->session->userdata('designations_id') == 158) {
            set_message('error', 'You only have view permission for leads.');
            redirect('admin/leads');
        }
        $data['title'] = lang('all_leads');
        if (!empty($id)) {
            if ($id == 'kanban') {
                $data['active'] = 1;
                $k_session['leads_kanban'] = $id;
                $this->session->set_userdata($k_session);
            } elseif ($id == 'list') {
                $data['active'] = 1;
                $this->session->unset_userdata('leads_kanban');
                redirect('admin/leads');
            } elseif ($id == 'by_status') {
                $data['active'] = 1;
                $lead_status_id = $this->uri->segment(5);
                if ($lead_status_id == 'all') {
                    redirect('admin/leads');
                } else {
                    $search = true;
                    $by_status = $this->items_model->get_leads('by_status', $lead_status_id);
                }
                $this->session->unset_userdata('leads_kanban');
            } elseif ($id == 'by_source') {
                $data['active'] = 1;
                $lead_source_id = $this->uri->segment(5);
                if ($lead_source_id == 'all') {
                    redirect('admin/leads');
                } else {
                    $search = true;
                    $by_status = $this->items_model->get_leads('by_source', $lead_source_id);
                }
                $this->session->unset_userdata('leads_kanban');
            } else {

                $can_edit = $this->items_model->can_action('tbl_leads', 'edit', array('leads_id' => $id));
                if (!empty($can_edit)) {
                    $data['leads_info'] = $this->items_model->check_by(array('leads_id' => $id), 'tbl_leads');
                }
                $this->session->unset_userdata('leads_kanban');
            }
        }
        $data['active'] = 2;
        // get all leads status
        $status_info = $this->db->order_by('order_no', 'ASC')->get('tbl_lead_status')->result();
        if (!empty($status_info)) {
            foreach ($status_info as $v_status) {
                $data['status_info'][$v_status->lead_type][] = $v_status;
            }
        }
        $data['languages'] = $this->db->where('active', 1)->order_by('name', 'ASC')->get('tbl_languages')->result();

        $data['assign_user'] = $this->items_model->allowed_user('55');

        if (!empty(staff())) {
            $data['showing_created'] = true;
        }


        $data['subview'] = $this->load->view('admin/leads/create_leads', $data, TRUE);
        $this->load->view('admin/_layout_main', $data); //page load
    }

    
    public function leadList($filterBy = null, $search_by = null)
    {
        if ($this->input->is_ajax_request()) {
            $this->load->model('datatablesnew');

            // Ensure newly inserted leads are indexed in tbl_lead_user_map
            if (method_exists($this->items_model, 'ensure_lead_index_caught_up')) {
                $this->items_model->ensure_lead_index_caught_up();
            }
            $has_user_map = method_exists($this->items_model, 'has_lead_user_map') ? $this->items_model->has_lead_user_map() : false;
            $has_fwd_col  = method_exists($this->items_model, 'has_lead_forward_column') ? $this->items_model->has_lead_forward_column() : false;

            // Define base table, explicit SELECT columns (avoid SELECT * on 46-col table), and joins
            $this->datatablesnew->table = 'tbl_leads';
            $this->datatablesnew->join_table = ['tbl_lead_status', 'tbl_lead_source'];
            $this->datatablesnew->join_where = [
                'tbl_lead_status.lead_status_id=tbl_leads.lead_status_id',
                'tbl_lead_source.lead_source_id=tbl_leads.lead_source_id'
            ];

            $custom_field = custom_form_table_search(5);
            $select_cols = [
                'tbl_leads.leads_id',
                'tbl_leads.lead_name',
                'tbl_leads.contact_name',
                'tbl_leads.phone',
                'tbl_leads.city',
                'tbl_leads.lead_status_id',
                'tbl_leads.lead_source_id',
                'tbl_leads.permission',
                'tbl_leads.notes',
                'tbl_leads.created_time',
                'tbl_leads.budget_from',
                'tbl_leads.budget_to',
                'tbl_leads.is_duplicate',
                'tbl_lead_status.lead_status',
                'tbl_lead_status.lead_type',
                'tbl_lead_source.lead_source',
            ];
            if (!empty($custom_field)) {
                $select_cols = array_merge($select_cols, $custom_field);
            }
            $this->datatablesnew->select = $select_cols;

            // Keep order columns valid and search limited to relevant indexed/text columns (skip permission JSON blob)
            $main_column = [
                'tbl_leads.lead_name', 'tbl_leads.contact_name', 'tbl_leads.email', 'tbl_leads.phone',
                'tbl_lead_source.lead_source', 'tbl_leads.tags', 'tbl_lead_status.lead_status',
                'tbl_leads.budget_from', 'tbl_leads.budget_to', 'tbl_leads.lead_followup_date',
                'tbl_leads.city', 'tbl_leads.sub_status', 'tbl_leads.created_time'
            ];
            $search_columns = array_merge([
                'tbl_leads.lead_name', 'tbl_leads.contact_name', 'tbl_leads.email', 'tbl_leads.phone',
                'tbl_lead_source.lead_source', 'tbl_leads.tags', 'tbl_lead_status.lead_status',
                'tbl_leads.city', 'tbl_leads.sub_status'
            ], $custom_field);
            $this->datatablesnew->column_order = array_merge($main_column, $custom_field, ['tbl_leads.leads_id']);
            $this->datatablesnew->column_search = $search_columns;

            // Default filter
            $where = ['tbl_leads.converted_client_id' => 0];
            $has_extra_filter = false;

            $lead_status_new = $this->input->post('lead_status_new');
            if (!empty($lead_status_new)) {
                $this->db->where('tbl_leads.lead_status_id', $lead_status_new);
                $has_extra_filter = true;
            }

            $region = $this->input->post('region');
            if (!empty($region)) {
                $this->db->where('tbl_leads.region', $region);
                $has_extra_filter = true;
            }

            $activity_filter = $this->input->post('activity_filter');
            if ($activity_filter == 'no_activity') {
                $this->db->where("NOT EXISTS (SELECT 1 FROM tbl_activities WHERE tbl_activities.module = 'leads' AND tbl_activities.module_field_id = tbl_leads.leads_id)", NULL, FALSE);
                $has_extra_filter = true;
            } elseif ($activity_filter == 'has_activity') {
                $this->db->where("EXISTS (SELECT 1 FROM tbl_activities WHERE tbl_activities.module = 'leads' AND tbl_activities.module_field_id = tbl_leads.leads_id)", NULL, FALSE);
                $has_extra_filter = true;
            }

            // Budget filters
            $budget_from = $this->input->post('budget_from');
            $budget_to = $this->input->post('budget_to');
            if (!empty($budget_from)) {
                $this->db->where('tbl_leads.budget_from >=', $budget_from);
                $has_extra_filter = true;
            }
            if (!empty($budget_to)) {
                $this->db->where('tbl_leads.budget_to <=', $budget_to);
                $has_extra_filter = true;
            }

            // Index-sargable created_time range filter
            $from_date = $this->input->post('from_date');
            $to_date = $this->input->post('to_date');
            if (!empty($from_date)) {
                $this->db->where('tbl_leads.created_time >=', date('Y-m-d 00:00:00', strtotime($from_date)));
                $has_extra_filter = true;
            }
            if (!empty($to_date)) {
                $this->db->where('tbl_leads.created_time <=', date('Y-m-d 23:59:59', strtotime($to_date)));
                $has_extra_filter = true;
            }

            $forward_from = $this->input->post('forward_from_date');
            $forward_to   = $this->input->post('forward_to_date');
            if (!empty($forward_from) && !empty($forward_to)) {
                $has_extra_filter = true;
                if ($has_fwd_col) {
                    $this->db->where('tbl_leads.latest_forward_date >=', date('Y-m-d 00:00:00', strtotime($forward_from)));
                    $this->db->where('tbl_leads.latest_forward_date <=', date('Y-m-d 23:59:59', strtotime($forward_to)));
                } else {
                    $this->db->join(
                        "(SELECT lead_id, MAX(createdate) as latest_date FROM tbl_status_log WHERE status = 4 GROUP BY lead_id) as latest_log",
                        "latest_log.lead_id = tbl_leads.leads_id",
                        "inner"
                    );
                    $this->db->where('latest_log.latest_date >=', date('Y-m-d 00:00:00', strtotime($forward_from)));
                    $this->db->where('latest_log.latest_date <=', date('Y-m-d 23:59:59', strtotime($forward_to)));
                }
            }

            // User filter (indexed tbl_lead_user_map)
            $selected_user = $this->input->post('user_id');
            if (!empty($selected_user)) {
                $has_extra_filter = true;
                if ($has_user_map) {
                    $su_int = (int) $selected_user;
                    $this->db->where("EXISTS (SELECT 1 FROM tbl_lead_user_map lum_u WHERE lum_u.leads_id = tbl_leads.leads_id AND lum_u.user_id = {$su_int})", NULL, FALSE);
                } else {
                    $this->db->like('tbl_leads.permission', '"' . $selected_user . '"');
                }
            }

            $sub_status = $this->input->post('sub_status');
            if (!empty($sub_status)) {
                $this->db->where('tbl_leads.sub_status', $sub_status);
                $has_extra_filter = true;
            }

            // Department filter (direct query keeps queued tbl_leads Query Builder state intact)
            $department_id = $this->input->post('department_id');
            if (!empty($department_id)) {
                $has_extra_filter = true;
                $dept_query = $this->db->query(
                    "SELECT ad.user_id FROM tbl_account_details ad INNER JOIN tbl_designations d ON d.designations_id = ad.designations_id WHERE d.departments_id = ?",
                    [$department_id]
                );
                $user_result = $dept_query ? $dept_query->result() : [];

                if (!empty($user_result)) {
                    $user_ids = array_values(array_filter(array_map('intval', array_column($user_result, 'user_id'))));
                    if (!empty($user_ids)) {
                        if ($has_user_map) {
                            $this->db->where("EXISTS (SELECT 1 FROM tbl_lead_user_map lum_d WHERE lum_d.leads_id = tbl_leads.leads_id AND lum_d.user_id IN (" . implode(',', $user_ids) . "))", NULL, FALSE);
                        } else {
                            $this->db->group_start();
                            foreach ($user_ids as $uid_item) {
                                $this->db->or_like('tbl_leads.permission', '"' . $uid_item . '"');
                            }
                            $this->db->group_end();
                        }
                    } else {
                        $this->db->where('1', 0);
                    }
                } else {
                    $this->db->where('1', 0); // No rows
                }
            }

            // Additional filters
            if (!empty($search_by)) {
                $has_extra_filter = true;
                if ($search_by == 'by_status') {
                    $where = ['tbl_leads.lead_status_id' => $filterBy];
                } elseif ($search_by == 'by_source') {
                    $where = ['tbl_leads.lead_source_id' => $filterBy];
                } elseif ($search_by == 'by_assigned') {
                    if ($has_user_map) {
                        $fb_int = (int) $filterBy;
                        $this->db->where("EXISTS (SELECT 1 FROM tbl_lead_user_map lum_a WHERE lum_a.leads_id = tbl_leads.leads_id AND lum_a.user_id = {$fb_int})", NULL, FALSE);
                    } else {
                        $this->db->like('tbl_leads.permission', '"' . $filterBy . '"');
                    }
                }
            } elseif (!empty($filterBy)) {
                $has_extra_filter = true;
                if ($filterBy == 'assigned_to_me') {
                    $me = (int) $this->session->userdata('user_id');
                    if ($has_user_map) {
                        $this->db->where("EXISTS (SELECT 1 FROM tbl_lead_user_map lum_me WHERE lum_me.leads_id = tbl_leads.leads_id AND lum_me.user_id IN ({$me}, 0))", NULL, FALSE);
                    } else {
                        $this->db->group_start();
                        $this->db->like('tbl_leads.permission', '"' . $me . '"');
                        $this->db->or_where('tbl_leads.permission', 'all');
                        $this->db->group_end();
                    }
                } elseif ($filterBy == 'everyone') {
                    $where = ['tbl_leads.permission' => 'all'];
                } elseif ($filterBy == 'converted') {
                    $where = ['tbl_leads.converted_client_id !=' => 0];
                } elseif ($filterBy == 'all') {
                    $where = [];
                } elseif ($filterBy == 'no_activity') {
                    $this->db->where("NOT EXISTS (SELECT 1 FROM tbl_activities WHERE tbl_activities.module = 'leads' AND tbl_activities.module_field_id = tbl_leads.leads_id)", NULL, FALSE);
                } elseif ($filterBy == 'has_activity') {
                    $this->db->where("EXISTS (SELECT 1 FROM tbl_activities WHERE tbl_activities.module = 'leads' AND tbl_activities.module_field_id = tbl_leads.leads_id)", NULL, FALSE);
                }
            }

            $logged_user_id = $this->session->userdata('user_id');
            $user_type = $this->session->userdata('user_type');
            $is_admin = ($user_type == 1);
            $designation_id = $this->session->userdata('designations_id');

            $this->datatablesnew->skip_default_order = true;
            if (!isset($_POST['order']) || empty($_POST['order'][0]['column'])) {
                if ($is_admin || $designation_id == 3 || $designation_id == 158) {
                    $this->db->order_by("tbl_leads.created_time", "DESC");
                } elseif ($has_fwd_col) {
                    // Uses composite index (converted_client_id, latest_forward_date, created_time, leads_id)
                    $this->db->order_by("tbl_leads.latest_forward_date", "DESC");
                    $this->db->order_by("tbl_leads.created_time", "DESC");
                    $this->db->order_by("tbl_leads.leads_id", "DESC");
                } else {
                    $this->db->join(
                        "(SELECT lead_id, MAX(createdate) as latest_forward_date FROM tbl_status_log WHERE status = 4 GROUP BY lead_id) as forward_log",
                        "forward_log.lead_id = tbl_leads.leads_id",
                        "left"
                    );
                    $this->db->order_by("DATE(forward_log.latest_forward_date) = CURDATE()", "DESC");
                    $this->db->order_by("forward_log.latest_forward_date", "DESC");
                    $this->db->order_by("tbl_leads.created_time", "DESC");
                }
            }

            $search_val = isset($_POST['search']['value']) ? trim((string) $_POST['search']['value']) : '';
            $is_staff_restricted = ($user_type == 3 && $designation_id != 158);
            $this->datatablesnew->defer_joins_from_count = true;
            $this->datatablesnew->skip_filtered_count = (!$is_staff_restricted && !$has_extra_filter && $search_val === '' && $where === ['tbl_leads.converted_client_id' => 0]);

            // Get data using model
            $response = $this->datatablesnew->get_datatable_permission($where);
            if (is_array($response) && array_key_exists('data', $response)) {
                $fetch_data = $response['data'];
                $recordsTotal = (int) $response['recordsTotal'];
                $recordsFiltered = (int) $response['recordsFiltered'];
            } else {
                $fetch_data = is_array($response) ? $response : [];
                $recordsFiltered = (int) $this->db->where('converted_client_id', 0)->count_all_results('tbl_leads');
                $recordsTotal = $recordsFiltered;
            }

        // Build output data
        $data = [];
        $edited = can_action('55', 'edited');
        $deleted = can_action('55', 'deleted');
        $is_admin = $this->session->userdata('user_type') == 1; 
        $logged_user_id = $this->session->userdata('user_id');
        $designation_id = $this->session->userdata('designations_id');

        if ($designation_id == 158) {
            $edited = 0;
            $deleted = 0;
        }

        $current_user = $this->db->where('user_id', $logged_user_id)->get('tbl_account_details')->row();
        $is_regional_manager = !empty($current_user) && $current_user->regional_manager == 1;

        // PRE-CACHE DATA TO PREVENT N+1 / N+M QUERIES IN LOOP
        $all_statuses = $this->db->get('tbl_lead_status')->result();

        // 1. Pre-load all users into memory map (only ~155 users total)
        $users_query = $this->db->select('u.user_id, u.role_id, ad.fullname, ad.avatar, ad.designations_id, ad.team_leader, ad.regional_manager')
            ->from('tbl_users u')
            ->join('tbl_account_details ad', 'ad.user_id = u.user_id', 'left')
            ->get();
        $users_map = [];
        $sales_designations = array_flip([12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 23, 25, 26, 27, 28, 29, 30, 31, 37, 32, 33, 34, 35, 36, 40, 41]);
        $sales_users_set = [];
        $designation3_users_set = [];

        if ($users_query) {
            foreach ($users_query->result() as $u) {
                $u->safe_fullname = !empty($u->fullname) ? htmlspecialchars($u->fullname) : 'User';
                $u->avatar_url = base_url((!empty($u->avatar) && file_exists($u->avatar)) ? $u->avatar : 'assets/img/user/default_avatar.jpg');
                $users_map[$u->user_id] = $u;
                if (isset($sales_designations[$u->designations_id])) {
                    $sales_users_set[$u->user_id] = true;
                }
                if ($u->designations_id == 3) {
                    $designation3_users_set[$u->user_id] = true;
                }
            }
        }

        // 2. Batch load task comments & comment counts for the current page
        $latest_comments_map = [];
        $comment_counts_map = [];
        $lead_ids = [];
        if (!empty($fetch_data)) {
            foreach ($fetch_data as $v_lead_item) {
                if (!empty($v_lead_item->leads_id)) {
                    $lead_ids[] = (int) $v_lead_item->leads_id;
                }
            }
        }

        if (!empty($lead_ids)) {
            $id_list = implode(',', $lead_ids);
            
            // Latest comment per lead
            $comments_query = $this->db->query("
                SELECT tc1.module_field_id, tc1.comment 
                FROM tbl_task_comment tc1
                INNER JOIN (
                    SELECT MAX(task_comment_id) as max_id 
                    FROM tbl_task_comment 
                    WHERE module = 'leads' AND module_field_id IN ($id_list) 
                    GROUP BY module_field_id
                ) tc2 ON tc1.task_comment_id = tc2.max_id
            ");
            if ($comments_query) {
                foreach ($comments_query->result() as $c) {
                    $latest_comments_map[$c->module_field_id] = $c->comment;
                }
            }

            // Comment counts per lead
            $counts_query = $this->db->query("
                SELECT module_field_id, COUNT(*) as cnt 
                FROM tbl_task_comment 
                WHERE module = 'leads' AND module_field_id IN ($id_list) 
                GROUP BY module_field_id
            ");
            if ($counts_query) {
                foreach ($counts_query->result() as $cnt) {
                    $comment_counts_map[$cnt->module_field_id] = (int) $cnt->cnt;
                }
            }
        }

        // 3. Pre-load active custom form fields for Form 5
        $active_custom_fields = $this->db->where([
            'form_id' => 5,
            'status' => 'active',
            'show_on_table' => 'on'
        ])->get('tbl_custom_field')->result();

        foreach ($fetch_data as $_key => $v_leads) {

            $sub_array = [];
            $permissionUsers = [];
            if (!empty($v_leads->permission) && $v_leads->permission !== 'all') {
                $decoded = json_decode($v_leads->permission, true);
                if (is_array($decoded)) {
                    $permissionUsers = $decoded;
                }
            }

            if ($is_admin || $v_leads->permission === 'all') {
                $can_edit = true;
                $can_delete = true;
            } elseif (!empty($permissionUsers[$logged_user_id]) && is_array($permissionUsers[$logged_user_id])) {
                $can_edit = in_array('edit', $permissionUsers[$logged_user_id], true);
                $can_delete = in_array('delete', $permissionUsers[$logged_user_id], true);
            } else {
                $can_edit = false;
                $can_delete = false;
            }

            if ($designation_id == 158) {
                $can_edit = false;
                $can_delete = false;
            }

            if ($is_admin || $is_regional_manager) {
                $sub_array[] = '<div class="checkbox c-checkbox"><label><input class="lead_checkbox" value="' . $v_leads->leads_id . '" type="checkbox"><span class="fa fa-check"></span></label></div>';
            }

            $sub_array[] = '<a class="text-info" href="' . base_url('admin/leads/leads_details/' . $v_leads->leads_id) . '">' . htmlspecialchars($v_leads->contact_name ?? '') . '</a>';
            $sub_array[] = $v_leads->phone;

            if ($is_admin || $is_regional_manager || $designation_id == 158) {
                $sub_array[] = '<a href="#" class="openStatusLogModal text-primary" data-leads_id="' . $v_leads->leads_id . '" data-lead_name="' . htmlspecialchars($v_leads->lead_name ?? '') . '">' . 'View' . '</a>';
            }

            if ($is_admin || $is_regional_manager || $designation_id == 158) {
                $sub_array[] = '<span class="tags label label-info">' . htmlspecialchars($v_leads->lead_source ?? '') . '</span>';
                $sub_array[] = htmlspecialchars($v_leads->city ?? '');
            }

            $status = "<span class='label label-danger tags'>" . lang('none') . "</span>";
            if (!empty($v_leads->lead_status_id)) {
                $status_class = ($v_leads->lead_type == 'open') ? 'label-success' : 'label-warning';
                $type_label = !empty($v_leads->lead_type) ? lang($v_leads->lead_type) : '';
                $status_prefix = $type_label !== '' ? ($type_label . ' - ') : '';
                $status = "<span class='tags label $status_class'>" . $status_prefix . htmlspecialchars($v_leads->lead_status ?? '') . "</span>";
            }

            $change_status = '';
            if (!empty($edited) && $designation_id != 158) {
                $change_status = '<div class="btn-group"><button type="button" class="btn btn-xs btn-default dropdown-toggle js-lead-status-toggle" data-toggle="dropdown" data-lead-id="' . (int) $v_leads->leads_id . '"><span class="caret"></span></button><ul class="dropdown-menu js-lead-status-menu"></ul></div>';
            }

            $sub_array[] = $status . ' ' . $change_status;

            $is_user_in_sales = isset($permissionUsers[$logged_user_id]) && isset($sales_users_set[$logged_user_id]);
            $is_user_in_desig3 = isset($permissionUsers[$logged_user_id]) && isset($designation3_users_set[$logged_user_id]);

            $latest_comment = $latest_comments_map[$v_leads->leads_id] ?? null;
            $has_comments = $comment_counts_map[$v_leads->leads_id] ?? 0;

            if ($is_user_in_sales) {
                $display_value = '<b>Sales Last Remark : </b> ' . (!empty($latest_comment) ? $latest_comment : '-');
            } else {
                $notes = $v_leads->notes;
                $display_value = !empty($notes) ? $notes : '-';
            }

            $sub_array[] = $display_value;

            if ($is_admin || $is_regional_manager || $designation_id == 3 || $designation_id == 158) {
                $sub_array[] = !empty($v_leads->created_time)
                    ? date('d-m-Y', strtotime($v_leads->created_time))
                    : '-';
            }

            if (!empty($v_leads->budget_from) || !empty($v_leads->budget_to)) {
                $bf_clean = is_string($v_leads->budget_from) ? str_replace(',', '', trim($v_leads->budget_from)) : $v_leads->budget_from;
                $bt_clean = is_string($v_leads->budget_to) ? str_replace(',', '', trim($v_leads->budget_to)) : $v_leads->budget_to;
                $bf = !empty($v_leads->budget_from) ? (is_numeric($bf_clean) ? '₹' . number_format((float) $bf_clean) : htmlspecialchars((string) $v_leads->budget_from)) : '₹0';
                $bt = !empty($v_leads->budget_to) ? (is_numeric($bt_clean) ? '₹' . number_format((float) $bt_clean) : htmlspecialchars((string) $v_leads->budget_to)) : '₹0';
                $sub_array[] = $bf . ' - ' . $bt;
            } else {
                $sub_array[] = '-';
            }

            // Assigned user avatars (in-memory lookup, zero DB queries)
            $assigned = '';
            if ($v_leads->permission != 'all') {
                if (!empty($permissionUsers)) {
                    foreach ($permissionUsers as $permission => $v_permission) {
                        $user_info = isset($users_map[$permission]) ? $users_map[$permission] : null;
                        if ($user_info) {
                            $label = ($user_info->role_id == 1) ? 'circle-danger' : 'circle-success';
                            $assigned .= '<a href="#" data-toggle="tooltip" title="' . $user_info->safe_fullname . '"><img src="' . $user_info->avatar_url . '" class="img-circle img-xs"><span class="circle ' . $label . ' circle-lg custom-permission"></span></a>';
                        }
                    }
                }
            } else {
                $assigned = '<strong>' . lang("everyone") . '</strong><i title="' . lang('permission_for_all') . '" class="fa fa-question-circle" data-toggle="tooltip"></i>';
            }

            if (!empty($can_edit) && !empty($edited) && $designation_id != 158) {
                $assigned .= '<span data-toggle="tooltip" title="' . lang('add_more') . '"><a data-toggle="modal" data-target="#myModal" href="' . base_url('admin/leads/update_users/' . $v_leads->leads_id) . '" class="text-default ml"><i class="fa fa-plus"></i></a></span>';
            }

            $sub_array[] = $assigned;

            // Custom fields (in-memory, zero extra DB queries)
            if (!empty($active_custom_fields)) {
                foreach ($active_custom_fields as $v_fields) {
                    $name = slug_it($v_fields->field_label);
                    $sub_array[] = isset($v_leads->$name) ? $v_leads->$name : '';
                }
            }

            // Action buttons
            $action = '';
            if (!empty($can_edit) && !empty($edited) && $designation_id != 158) {
                $action .= btn_edit('admin/leads/create/' . $v_leads->leads_id) . ' ';
            }
            if (!empty($can_delete) && !empty($deleted) && $designation_id != 158) {
                $action .= ajax_anchor(base_url("admin/leads/delete_leads/$v_leads->leads_id"), "<i class='btn btn-xs btn-danger fa fa-trash-o'></i>", ["data-fade-out-on-success" => "#table_" . $_key]);
            }
            if ($designation_id == 158) {
                $action .= '<a href="' . base_url('admin/leads/leads_details/' . $v_leads->leads_id) . '" class="btn btn-xs btn-info" title="' . lang('view') . '"><i class="fa fa-eye"></i> View</a>';
            }

            $sub_array[] = $action;

            // Row highlighting
            $row_class = '';
            if ($is_user_in_desig3) {
                if ($has_comments == 0 && empty($v_leads->notes)) {
                    $row_class = 'highlight';
                }
            } elseif ($is_user_in_sales) {
                if ($has_comments == 0) {
                    $row_class = 'highlight';
                }
            }

            if ($v_leads->is_duplicate == 1) {
                $row_class = 'duplicate-row';
            }

            $sub_array['DT_RowClass'] = $row_class;

            $data[] = $sub_array;
        }

        // Return paginated response
        render_table_lead($data, $recordsTotal, $recordsFiltered);
    } else {
        redirect('admin/dashboard');
    }
}






 public function save_current_url()
{
    $current_url = $this->input->post('current_url');
    if ($current_url) {
        $this->session->set_userdata('previous_url', $current_url);
    }
}

    public function lead_status()
    {
        $data['title'] = lang('lead_status');
        $data['subview'] = $this->load->view('admin/leads/lead_status', $data, FALSE);
        $this->load->view('admin/_layout_modal', $data);
    }

    public function update_lead_status($id = null)
    {
        $this->items_model->_table_name = 'tbl_lead_status';
        $this->items_model->_primary_key = 'lead_status_id';

        $cate_data['lead_status'] = $this->input->post('lead_status', TRUE);
        $cate_data['lead_type'] = $this->input->post('lead_type', TRUE);
        $cate_data['order_no'] = $this->input->post('order_no', TRUE);

        // update root category
        $where = array('lead_status' => $cate_data['lead_status']);
        // duplicate value check in DB
        if (!empty($id)) { // if id exist in db update data
            $lead_status_id = array('lead_status_id !=' => $id);
        } else { // if id is not exist then set id as null
            $lead_status_id = null;
        }
        // check whether this input data already exist or not
        $check_lead_status = $this->items_model->check_update('tbl_lead_status', $where, $lead_status_id);
        if (!empty($check_lead_status)) { // if input data already exist show error alert
            // massage for user
            $type = 'error';
            $msg = "<strong style='color:#000'>" . $cate_data['lead_status'] . '</strong>  ' . lang('already_exist');
        } else { // save and update query
            $id = $this->items_model->save($cate_data, $id);

            $activity = array(
                'user' => $this->session->userdata('user_id'),
                'module' => 'settings',
                'module_field_id' => $id,
                'activity' => ('activity_added_a_lead_status'),
                'value1' => $cate_data['lead_status']
            );
            $this->items_model->_table_name = 'tbl_activities';
            $this->items_model->_primary_key = 'activities_id';
            $this->items_model->save($activity);

            // messages for user
            $type = "success";
            $msg = lang('lead_status_added');
        }
        if (!empty($id)) {
            $result = array(
                'id' => $id,
                'lead_status' => $cate_data['lead_status'],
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

    public function lead_source()
    {
        $data['title'] = lang('lead_source');
        $data['subview'] = $this->load->view('admin/leads/lead_source', $data, FALSE);
        $this->load->view('admin/_layout_modal', $data);
    }

    public function update_lead_source($id = null)
    {
        $this->items_model->_table_name = 'tbl_lead_source';
        $this->items_model->_primary_key = 'lead_source_id';

        $source_data['lead_source'] = $this->input->post('lead_source', TRUE);
        // update root category
        $where = array('lead_source' => $source_data['lead_source']);
        // duplicate value check in DB
        if (!empty($id)) { // if id exist in db update data
            $lead_source_id = array('lead_source_id !=' => $id);
        } else { // if id is not exist then set id as null
            $lead_source_id = null;
        }
        // check whether this input data already exist or not
        $check_lead_status = $this->items_model->check_update('tbl_lead_source', $where, $lead_source_id);
        if (!empty($check_lead_status)) { // if input data already exist show error alert
            // massage for user
            $type = 'error';
            $msg = "<strong style='color:#000'>" . $source_data['lead_source'] . '</strong>  ' . lang('already_exist');
        } else { // save and update query
            $id = $this->items_model->save($source_data, $id);

            $activity = array(
                'user' => $this->session->userdata('user_id'),
                'module' => 'settings',
                'module_field_id' => $id,
                'activity' => ('activity_added_a_lead_source'),
                'value1' => $source_data['lead_source']
            );
            $this->items_model->_table_name = 'tbl_activities';
            $this->items_model->_primary_key = 'activities_id';
            $this->items_model->save($activity);

            // messages for user
            $type = "success";
            $msg = lang('lead_source_added');
        }
        if (!empty($id)) {
            $result = array(
                'id' => $id,
                'lead_source' => $source_data['lead_source'],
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

    public function import_leads()
    {
        if ($this->session->userdata('designations_id') == 158) {
            set_message('error', 'You only have view permission for leads.');
            redirect('admin/leads');
        }
        $data['title'] = lang('import_leads');
        $data['assign_user'] = $this->items_model->allowed_user('55');
        // get all leads status
        $status_info = $this->db->get('tbl_lead_status')->result();
        if (!empty($status_info)) {
            foreach ($status_info as $v_status) {
                $data['status_info'][$v_status->lead_type][] = $v_status;
            }
        }

        $data['subview'] = $this->load->view('admin/leads/import_leads', $data, TRUE);
        $this->load->view('admin/_layout_main', $data); //page load
    }


   public function save_imported()
{
    if ($this->session->userdata('designations_id') == 158) {
        set_message('error', 'You only have view permission for leads.');
        redirect('admin/leads');
    }
    $this->load->database();

    if (!empty($_FILES['upload_file']['name'])) {
       $file = $_FILES['upload_file']['tmp_name'];

        try {
            $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
            $spreadsheet = $reader->load($file);
            $sheetData = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);

            if (count($sheetData) > 1) {
                $headers = array_map('trim', $sheetData[0]); // first row = column names

                for ($i = 1; $i < count($sheetData); $i++) {
                    $row = $sheetData[$i];
                    $data = [];

                    for ($j = 0; $j < count($headers); $j++) {
                        if (!empty($headers[$j])) {
                            $column = trim($headers[$j]);
                            $data[$column] = isset($row[$j]) ? trim($row[$j]) : null;
                        }
                    }

                    // ✅ Auto-fill logic
                    if (empty($data['contact_name'])) {
                        $data['contact_name'] = $data['phone'];
                    }

                    if (empty($data['email']) && !empty($data['phone'])) {
                        $data['email'] = $data['phone'] . '@gmail.com';
                    }

                    if (empty($data['lead_name'])) {
                        $data['lead_name'] = 'lead by ' . $data['phone'];
                    }

                    if (empty($data['company_name'])) {
                        $data['company_name'] = $data['phone'];
                    }

                    if (empty($data['organization'])) {
                        $data['organization'] = $data['phone'];
                    }

                    if (empty($data['mobile'])) {
                        $data['mobile'] = $data['phone'];
                    }

                    if (!empty($data)) {

                    if (!empty($data['permission'])) {
                    $permissionRaw = trim($data['permission'], "\"' ");
                    log_message('debug', 'Raw permission string before decoding: ' . $permissionRaw);

                    $decoded = json_decode($permissionRaw, true);
                    if (json_last_error() === JSON_ERROR_NONE) {
                        $data['permission'] = json_encode($decoded);
                    } else {
                        log_message('error', 'Invalid JSON in permission: ' . json_last_error_msg());
                        $data['permission'] = json_encode(['all']);
                    }
                    } else {
                        $data['permission'] = json_encode(['all']);
                    }
                        $inserted = $this->db->insert('tbl_leads', $data);
                        if (!$inserted) {
                            $error = $this->db->error();
                            log_message('error', 'Row ' . $i . ' insert failed: ' . json_encode($error));
                            log_message('error', 'Data attempted: ' . json_encode($data));
                        }
                    }
                }

                $this->items_model->ensure_lead_index_caught_up();
                $this->session->set_flashdata('success', 'Leads imported successfully.');
            } else {
                $this->session->set_flashdata('error', 'Excel file is empty.');
            }
        } catch (Exception $e) {
            $this->session->set_flashdata('error', 'Import error: ' . $e->getMessage());
        }
    } else {
        $this->session->set_flashdata('error', 'Please select a file to upload.');
    }

    redirect('admin/leads');
}

    
    
    
    public function save_imported_old()
{

  
    echo CI_VERSION;
 
    // Enable error reporting (for debugging only)
    // ini_set('display_errors', 1);
    // error_reporting(E_ALL);

    // Load PHPExcel
    $this->load->library('excel');
    $file = $_FILES['upload_file']['tmp_name'];

    if (!is_uploaded_file($file)) {
        set_message('error', 'No file was uploaded or file upload failed.');
        redirect('admin/leads');
    }

    // Detect Excel file type
    $valid = false;
    $types = ['Excel2007', 'Excel5', 'CSV'];
    foreach ($types as $type) {
        $reader = PHPExcel_IOFactory::createReader($type);
        if ($reader->canRead($file)) {
            $valid = true;
            break;
        }
    }

    if (!$valid) {
        set_message('error', 'Invalid file type! Please upload XLS, XLSX, or CSV.');
        redirect('admin/leads');
    }

    // Load file
    try {
        $objPHPExcel = PHPExcel_IOFactory::load($file);
    } catch (Exception $e) {
        set_message('error', 'Error loading file: ' . $e->getMessage());
        redirect('admin/leads');
    }

    // Read data from active sheet
    $sheetData = $objPHPExcel->getActiveSheet()->toArray(null, true, true, true);

    // Get permissions
    $permission = $this->input->post('permission', true);
    $assigned = 'all';

    if (!empty($permission) && $permission != 'everyone') {
        $assigned_to = $this->items_model->array_from_post(['assigned_to']);
        $assigned_array = [];

        if (!empty($assigned_to['assigned_to'])) {
            foreach ($assigned_to['assigned_to'] as $assign_user) {
                $assigned_array[$assign_user] = $this->input->post('action_' . $assign_user, true);
            }
        }

        $assigned = !empty($assigned_array) ? json_encode($assigned_array) : 'all';
    }

    $data_template = $this->items_model->array_from_post(['client_id', 'lead_status_id', 'lead_source_id']);
    $my_data = [];

    for ($x = 2; $x <= count($sheetData); $x++) {
        if (empty($sheetData[$x]["A"])) {
            continue; // skip empty rows
        }

        $data = $data_template; // start with base fields
        $data['lead_name']     = trim($sheetData[$x]["A"] ?? '');
        $data['organization']  = trim($sheetData[$x]["B"] ?? '');
        $data['contact_name']  = trim($sheetData[$x]["C"] ?? '');
        $data['email']         = trim($sheetData[$x]["D"] ?? '');
        $data['phone']         = trim($sheetData[$x]["E"] ?? '');
        $data['mobile']        = trim($sheetData[$x]["F"] ?? '');
        $data['address']       = trim($sheetData[$x]["G"] ?? '');
        $data['city']          = trim($sheetData[$x]["H"] ?? '');
        $data['country']       = trim($sheetData[$x]["I"] ?? '');
        $data['facebook']      = trim($sheetData[$x]["J"] ?? '');
        $data['skype']         = trim($sheetData[$x]["K"] ?? '');
        $data['twitter']       = trim($sheetData[$x]["L"] ?? '');
        $data['notes']         = trim($sheetData[$x]["M"] ?? '');
        $data['permission']    = $assigned;

        $my_data[] = $data;
    }

    if (!empty($my_data)) {
        $this->db->insert_batch('tbl_leads', $my_data);
        $this->items_model->ensure_lead_index_caught_up();
        set_message('success', lang('save_leads'));
    } else {
        set_message('error', 'No valid rows found in the file.');
    }

    redirect('admin/leads');
}

    public function saved_leads($id = NULL)
{
    if ($this->session->userdata('designations_id') == 158) {
        set_message('error', 'You only have view permission for leads.');
        redirect('admin/leads');
    }
    $created = can_action('55', 'created');
    $edited = can_action('55', 'edited');

    if (!empty($created) || (!empty($edited) && !empty($id))) {
        $this->items_model->_table_name = 'tbl_leads';
        $this->items_model->_primary_key = 'leads_id';

        $data = $this->items_model->array_from_post([
            'client_id', 'lead_name', 'organization', 'language', 'lead_status_id',
            'lead_source_id', 'contact_name', 'email', 'phone', 'mobile',
            'address', 'city', 'state', 'country', 'notes', 'last_contact',
            'property_type', 'possesion', 'possesion_date', 'floor_plan',
            'budget_from', 'budget_to', 'alternate_number', 'region',
            'lead_assign_date', 'lead_followup_date', 'area', 'sub_status'
        ]);

        // Auto-fill logic
        $data['contact_name'] = $data['contact_name'] ?: $data['phone'];
        $data['email'] = $data['email'] ?: ($data['phone'] . '@gmail.com');
        $data['lead_name'] = $data['lead_name'] ?: ('lead by ' . $data['phone']);
        $data['company_name'] = $data['company_name'] ?? $data['phone'];
        $data['organization'] = $data['organization'] ?: $data['phone'];
        $data['mobile'] = $data['mobile'] ?: $data['phone'];

        // Duplicate check
        $where = ['client_id' => $data['client_id'], 'lead_name' => $data['lead_name']];
        $leads_id = !empty($id) ? ['leads_id !=' => $id] : null;

        $check_leads = $this->items_model->check_update('tbl_leads', $where, $leads_id);
        $check_phone = $this->items_model->check_update('tbl_leads', ['phone' => $data['phone']], $leads_id);
        $check_mobile = $this->items_model->check_update('tbl_leads', ['mobile' => $data['mobile']], $leads_id);

        // ✅ Mark duplicate if any similar data exists
        $is_duplicate = (!empty($check_leads) || !empty($check_phone) || !empty($check_mobile));
        $data['is_duplicate'] = $is_duplicate ? 1 : 0;

        // Save permission
        $permission = $this->input->post('permission', true);
        if (!empty($permission)) {
            if ($permission == 'everyone') {
                $assigned = 'all';
            } else {
                $assigned_to = $this->items_model->array_from_post(['assigned_to']);
                $assigned = [];
                if (!empty($assigned_to['assigned_to'])) {
                   foreach ($assigned_to['assigned_to'] as $assign_user) {
                       
                                  $user_info = $this->db->select('tbl_users.fcm_token, tbl_account_details.fullname')
                      ->from('tbl_users')
                      ->join('tbl_account_details', 'tbl_users.user_id = tbl_account_details.user_id', 'left')
                      ->where('tbl_users.user_id', $assign_user)
                      ->get()
                      ->row();


                            //print_r($user_info);

                          

                   $response = $this->notification_lib->send_app_notification(
                        "New Lead Assigned",
                        "Hi {$user_info->fullname}, a new lead '{$data['lead_name']}' has been assigned to you.",
                        "https://hcinterior.in/static-images/promo.jpg",
                        $user_info->fcm_token
                    );

                 //   exit();
                                      
                        $assigned[$assign_user] = $this->input->post('action_' . $assign_user, true);
                    }
                }
                $assigned = !empty($assigned) ? json_encode($assigned) : 'all';
            }
            $data['permission'] = $assigned;
        } else {
            set_message('error', lang('assigned_to') . ' Field is required');
            redirect($_SERVER['HTTP_REFERER'] ?? 'admin/leads');
        }

        // Save lead
        $return_id = $this->items_model->save($data, $id);

        // Secondary update for index_no
        $id = !empty($id) ? $id : $return_id;
        $this->items_model->save(['index_no' => $id], $id);

        // Save custom fields
        save_custom_field(5, $id);

        // Activity log
        $action = !empty($return_id) && empty($id) ? 'activity_save_leads' : 'activity_update_leads';
        $description = $action == 'activity_save_leads' ? 'not_save_leads' : 'not_update_leads';
        $msg = $action == 'activity_save_leads' ? lang('save_leads') : lang('update_leads');

        $activity = [
            'user' => $this->session->userdata('user_id'),
            'module' => 'leads',
            'module_field_id' => $id,
            'activity' => $action,
            'icon' => 'fa-rocket',
            'link' => 'admin/leads/leads_details/' . $id,
            'value1' => $data['lead_name']
        ];
        $this->items_model->_table_name = 'tbl_activities';
        $this->items_model->_primary_key = 'activities_id';
        $this->items_model->save($activity);

        // Notifications
        $leads_info = $this->items_model->check_by(['leads_id' => $id], 'tbl_leads');
        $notifiedUsers = [];

                $assign_by = !empty($notifiedUsers[0]) ? $notifiedUsers[0] : null; // Just take the first user for assign_by
        $log_data = array(
            'lead_id'     => $leads_info->leads_id,
            'status'      => $data['lead_status_id'],
            'update_by'   => $this->session->userdata('user_id'),
            'assign_by'   => $assign_by,
            'createdate'  => date('Y-m-d H:i:s'),
            'other'       => null,
            'is_deleted'  => 0
        );

        $this->items_model->_table_name = 'tbl_status_log';
        $this->items_model->_primary_key = 'status_log_id';
        $this->items_model->save($log_data);


        if (!empty($leads_info->permission) && $leads_info->permission != 'all') {
            $permissionUsers = json_decode($leads_info->permission);
            foreach ($permissionUsers as $user => $v_permission) {
                $notifiedUsers[] = $user;
            }
        } else {
            $notifiedUsers = $this->items_model->allowed_user_id('55');
        }

        foreach ($notifiedUsers as $users) {
            if ($users != $this->session->userdata('user_id')) {
                add_notification([
                    'to_user_id' => $users,
                    'from_user_id' => true,
                    'description' => $description,
                    'link' => 'admin/leads/leads_details/' . $leads_info->leads_id,
                    'value' => lang('lead') . ' ' . $leads_info->lead_name,
                ]);
            }
        }

        show_notification($notifiedUsers);

        set_message("success", $msg);
    }
	
$prev_url = $this->session->userdata('previous_url');
if ($prev_url) {
    redirect($prev_url);
} else {
    redirect('admin/leads');
}
}


    public function leads_details($id, $action = NULL)
    {
        $data['title'] = lang('leads_details');
        //get all task information
        $data['leads_details'] = $this->items_model->check_by(array('leads_id' => $id), 'tbl_leads');
        if (empty($action)) {
            $data['active'] = 'leads_details';
        } else {
            $data['active'] = $action;
        }
        $data['dropzone'] = true;
        $data['id'] = $id;
        $data['module'] = 'leads';
        $data['all_tabs'] = leads_details_tabs($id);
        $data['subview'] = $this->load->view('admin/leads/leads_details', $data, TRUE);
        $this->load->view('admin/_layout_main', $data);
    }

    public function convert($id)
    {
        if ($this->session->userdata('designations_id') == 158) {
            set_message('error', 'You only have view permission for leads.');
            redirect('admin/leads');
        }
        $data['title'] = lang('convert_to_client'); //Page title
        $data['person'] = 1;
        // get all country
        $this->items_model->_table_name = "tbl_countries"; //table name
        $this->items_model->_order_by = "id";
        $data['countries'] = $this->items_model->get();

        // get all currencies
        $this->items_model->_table_name = 'tbl_currencies';
        $this->items_model->_order_by = 'name';
        $data['currencies'] = $this->items_model->get();
         $user_id = $this->session->userdata('user_id');

        $data['user_info'] = $this->db
            ->select('u.*, ad.*') // u = users, ad = account_details
            ->from('tbl_users u')
            ->join('tbl_account_details ad', 'ad.user_id = u.user_id', 'left')
            ->where('u.user_id', $user_id)
            ->get()
            ->row();
  

            $team_leader_id = $data['user_info']->team_leader_id;

            $data['team_leader'] = $this->db
                ->select('u.*, ad.*')
                ->from('tbl_users u')
                ->join('tbl_account_details ad', 'ad.user_id = u.user_id', 'left')
                ->where('u.user_id', $team_leader_id)
                ->get()
                ->row();
        
        // get all language
        $data['languages'] = $this->db->where('active', 1)->order_by('name', 'ASC')->get('tbl_languages')->result();

        $data['leads_info'] = $this->items_model->check_by(array('leads_id' => $id), 'tbl_leads');
      //  $data['praposal_info'] = $this->items_model->check_by(array('lead_id' => $id), 'proposals');
        $data['praposal_info'] = $this->db
        ->where('lead_id', $id)
        ->order_by('id', 'DESC')
        ->limit(1)
        ->get('proposals')
        ->row();

        $proposal_id = $data['praposal_info']->id;

            $data['floor_categories'] = $this->db
            ->where('proposal_id', $proposal_id)
            ->order_by('id', 'ASC')
            ->get('proposal_floor_categories')
            ->result();
           
        // Fetch lead advance payment info from tbl_client_lead_payment
        $data['lead_payment'] = $this->db
            ->where('lead_id', $id)
            ->order_by('id', 'DESC')
            ->limit(1)
            ->get('tbl_client_lead_payment')
            ->row();

        $sum_adv = $this->db
            ->select_sum('advance_payment')
            ->where('lead_id', $id)
            ->get('tbl_client_lead_payment')
            ->row();
        $data['total_advance_payment'] = (!empty($sum_adv) && !empty($sum_adv->advance_payment)) ? floatval($sum_adv->advance_payment) : 0;
           

     //print_r($data['floor_categories']);
        // print_r('<br>');
      
        $data['modal_subview'] = $this->load->view('admin/leads/_modal_convert', $data, FALSE);
        $this->load->view('admin/_layout_modal', $data);
    }

    public function converted($leads_id)
    {
        if ($this->session->userdata('designations_id') == 158) {
            set_message('error', 'You only have view permission for leads.');
            redirect('admin/leads');
        }
         // Fetch all required POST fields
        $data = $this->items_model->array_from_post([
       'payment_plan',  'name', 'email', 'mobile', 'short_note', 'remarks', 'address', 'city', 'state', 'zipcode',
        'country',  'client_sr_id',
'site_address', 'site_city', 'site_zipcode', 'site_country','site_state',    


        // Sales Person details
        'sales_person_name', 'sales_person_phone', 'sales_person_email',
        'sales_manage_name', 'sales_manager_id',

        // Handover section
        'hand_over_request_date', 'freeze_boq_amount', 'wd_boq_amount', 'discount_modular',
        'discount_civil', 'amount_received', 'payment_mode',
        'payment_screenshot', 'lead_city', 'lead_region', 'proposal_id',

        // KYC Fields
        'aadhaar_number', 'pan_card_number',

        // GST Fields
        'is_gst', 'gst_number'
    ]);

    $this->load->helper('file_upload');

$allowed_ext = ['jpg','jpeg','png','pdf'];

/* Payment Screenshot */
$payment = upload_single_file('payment_screenshot', $allowed_ext);
if ($payment) {
    $data['payment_screenshot'] = json_encode($payment);
} else {
    $existing_payment_screenshot = $this->input->post('existing_payment_screenshot');
    if (!empty($existing_payment_screenshot)) {
        $data['payment_screenshot'] = $existing_payment_screenshot;
    } else {
        $lead_p = $this->db
            ->where('lead_id', $leads_id)
            ->where("payment_file IS NOT NULL AND payment_file != ''")
            ->order_by('id', 'DESC')
            ->get('tbl_client_lead_payment')
            ->row();
        if (!empty($lead_p) && !empty($lead_p->payment_file)) {
            $data['payment_screenshot'] = $lead_p->payment_file;
        } else {
            $data['payment_screenshot'] = null;
        }
    }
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

/* GST PDF / File Upload */
$is_gst = $this->input->post('is_gst');
if ($is_gst === 'Yes') {
    $data['is_gst'] = 'Yes';
    $data['gst_number'] = strtoupper(trim((string)$this->input->post('gst_number')));
    $gst_file = upload_single_file('gst_file', $allowed_ext);
    if ($gst_file) {
        $data['gst_file'] = json_encode($gst_file);
    }
} else {
    $data['is_gst'] = 'No';
    $data['gst_number'] = null;
    $data['gst_file'] = null;
}

 
        if (!empty($_FILES['profile_photo']['name'])) {
            $val = $this->items_model->uploadImage('profile_photo');
            $val == TRUE || redirect('admin/client/manage_client');
            $data['profile_photo'] = $val['path'];
        }
        $data['leads_id'] = $leads_id;
        $data['client_status'] = '0';

        // print_r($data);
        // exit();
        $this->items_model->_table_name = 'tbl_client';
        $this->items_model->_primary_key = "client_id";
        $return_id = $this->items_model->save($data);

        // Link all lead payment records to newly created client
        $this->db->where('lead_id', $leads_id)->update('tbl_client_lead_payment', [
            'client_id' => $return_id
        ]);

        if (!empty($data['amount_received']) && $data['amount_received'] > 0) {

    $this->db->insert('tbl_client_payment_record', [
        'client_id'         => $return_id,
        'paid_amount'       => $data['amount_received'],
        'payment_mode'      => $data['payment_mode'],
        'payment_date'      => date('Y-m-d'),
        'transaction_detail'=> 'Lead Conversion Initial Payment',
        'payment_screenshot'=> !empty($data['payment_screenshot']) ? $data['payment_screenshot'] : null,
        'status'            => 'Paid',
        'user_id'            => $this->session->userdata('user_id'),
        'created_date'      => date('Y-m-d H:i:s'),
        'updated_date'      => date('Y-m-d H:i:s')
    ]);
}


        // update to tbl_leads
        $u_data['converted_client_id'] = $return_id;
        $u_data['is_gst'] = $data['is_gst'];
        $u_data['gst_number'] = $data['gst_number'];
        if (!empty($data['gst_file'])) {
            $u_data['gst_file'] = $data['gst_file'];
        }
        $this->items_model->_table_name = 'tbl_leads';
        $this->items_model->_primary_key = "leads_id";
        $this->items_model->save($u_data, $leads_id);
        $action = ('activity_convert_to_client');
        $activities = array(
            'user' => $this->session->userdata('user_id'),
            'module' => 'leads',
            'module_field_id' => $return_id,
            'activity' => $action,
            'icon' => 'fa-rocket',
            'link' => 'admin/leads/leads_details/' . $leads_id,
            'value1' => $data['name']
        );
        $this->items_model->_table_name = 'tbl_activities';
        $this->items_model->_primary_key = "activities_id";
        $this->items_model->save($activities);
        // messages for user
        $type = "success";
        $message = lang('convert_to_client_suucess');
        set_message($type, $message);

        $leads_info = $this->items_model->check_by(array('leads_id' => $leads_id), 'tbl_leads');
        $client_info = $this->items_model->check_by(array('client_id' => $return_id), 'tbl_client');
       // print_r($client_info);
       // exit();
        $notifiedUsers = array();
        if (!empty($leads_info->permission) && $leads_info->permission != 'all') {
            $permissionUsers = json_decode($leads_info->permission);
            foreach ($permissionUsers as $user => $v_permission) {
                array_push($notifiedUsers, $user);
            }
        } else {
            $notifiedUsers = $this->items_model->allowed_user_id('55');
        }
        if (!empty($notifiedUsers)) {
            foreach ($notifiedUsers as $users) {
                if ($users != $this->session->userdata('user_id')) {
                    add_notification(array(
                        'to_user_id' => $users,
                        'from_user_id' => true,
                        'description' => 'not_lead_converted_to_client',
                        'link' => 'admin/leads/leads_details/' . $leads_info->leads_id,
                        'value' => lang('lead') . ' ' . $leads_info->lead_name . ' ' . lang('client') . ' ' . $client_info->name,
                    ));
                }
            }
            show_notification($notifiedUsers);
        }


        $latest_proposal = $this->db
    ->select('id')
    ->where('lead_id', $leads_id)
    ->order_by('id', 'DESC')
    ->limit(1)
    ->get('proposals')
    ->row();

if (!empty($latest_proposal)) {

    $this->db
        ->where('id', $latest_proposal->id)
        ->update('proposals', [
            'client_id' => $return_id
        ]);
}


        // ========================================
// 🔥 ASSIGN TEAM BASED ON DESIGNATION
// ========================================
 
$client_id = $return_id;

 
$designation_role_permission_map = [

    45 => [
        'role' => 'Project Coordinator',
        'permissions' => [
            'designing_timeline',
            'execution_timeline',
            'kt',
            'drawing',
            '3d',
            'boq',
            'mom',
            'assigned_team',
            'all_access',
            'boq_with_price',

        ]
    ],

    76 => [
        'role' => 'Design Manager',
        'permissions' => [
            'designing_timeline',
            'kt',
            'drawing',
            '3d',
            'boq',
            'mom',
            'assigned_team',
            'boq_with_price',

        ]
    ],

    71 => [
        'role' => 'Operation Manager',
        'permissions' => [
            'designing_timeline',
            'boq',
            'kt',
            'mom',
            'drawing',
            'boq_with_price',

        ]
    ],

    77 => [
        'role' => 'QC',
        'permissions' => [
            '3d',
            'drawing',
			'validation'
        ]
    ],

    72 => [
        'role' => 'SPM',
        'permissions' => [
            'designing_timeline',
            'kt',
            'boq',
            'drawing',
            'mom',
            'assigned_team',
            'boq_with_price'
        ]
    ]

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
                'permission_key'=> $perm,
                'created_at'    => date('Y-m-d H:i:s')
            ]);
        }
    }
}

        redirect('admin/client/details/' . $return_id);
    }
	
	

    public function update_users($id)
    {
        if ($this->session->userdata('designations_id') == 158) {
            set_message('error', 'You only have view permission for leads.');
            redirect('admin/leads');
        }
        // get all assign_user
        $can_edit = $this->items_model->can_action('tbl_leads', 'edit', array('leads_id' => $id));
        if (!empty($can_edit)) {
            // get permission user by menu id
            $data['assign_user'] = $this->items_model->allowed_user('55');

            $data['leads_info'] = $this->items_model->check_by(array('leads_id' => $id), 'tbl_leads');
            $data['modal_subview'] = $this->load->view('admin/leads/_modal_users', $data, FALSE);
            $this->load->view('admin/_layout_modal', $data);
        } else {
            set_message('error', lang('there_in_no_value'));
            if (empty($_SERVER['HTTP_REFERER'])) {
                redirect('admin/leads');
            } else {
                redirect($_SERVER['HTTP_REFERER']);
            }
        }
    }
 

      public function bulk_update_members()
    {
        if ($this->session->userdata('designations_id') == 158) {
            echo json_encode(['status' => 'error', 'message' => 'You only have view permission for leads.']);
            exit();
        }

        // print_r($_POST);
        // die;

        if ($this->input->is_ajax_request()) {
            $delete_comments = $this->input->post('delete_comments', true); // <-- add this
            $delete_activities = $this->input->post('delete_activities', true); // <-- add this
            $delete_notes = $this->input->post('delete_notes', true);
            $update_created_date = $this->input->post('update_created_date', true);
            $custom_created_date = $this->input->post('custom_created_date', true);
            $selected_leads_ids_str = $this->input->post('selected_leads_ids', true);
            $lead_status_id = $this->input->post('lead_status_id');
            $selected_leads_ids = explode(',', $selected_leads_ids_str);
            $assigned_to_users = $this->input->post('assigned_to', true); // This will be an array of user IDs

            if (empty($selected_leads_ids)) {
                echo json_encode(['success' => false, 'message' => lang('No Lead Selected')]);
                return;
            }

            if (empty($assigned_to_users)) {
                echo json_encode(['success' => false, 'message' => lang('assigned_to') . ' ' . lang('Fiels is Required')]); // Or a more specific message
                return;
            }

            $formatted_created_time = null;
            if (!empty($update_created_date) && !empty($custom_created_date)) {
                $custom_created_date = trim($custom_created_date);
                $parsed_time = strtotime($custom_created_date);
                if ($parsed_time) {
                    if (strlen($custom_created_date) <= 10) {
                        $formatted_created_time = date('Y-m-d', $parsed_time) . ' ' . date('H:i:s');
                    } else {
                        $formatted_created_time = date('Y-m-d H:i:s', $parsed_time);
                    }
                }
            }

            $assigned_permission_data = [];
            // Default permission can be 'edit' and 'view' as per your requirement
            $default_actions = ["edit", "view"];

            foreach ($assigned_to_users as $user_id) {
                // Ensure user_id is an integer for safety and consistency
                $user_id = (int)$user_id;
                if ($user_id > 0) {
                    $assigned_permission_data[$user_id] = $default_actions;
                }
            }

            // Convert the permission data to JSON
            if (!empty($assigned_permission_data)) {
                $assigned_json = json_encode($assigned_permission_data);
            } else {
                // If no specific users are selected (though the check above should prevent this),
                // you might default to 'all' or throw an error.
                // For this scenario, we assume at least one user will be selected due to validation.
                $assigned_json = 'all'; // Fallback, though should be caught by empty($assigned_to_users)
            }


            $success_count = 0;
            $failed_count = 0;
            $updated_lead_ids = [];
            
           
            foreach ($selected_leads_ids as $lead_id) {
                $lead_id = (int)$lead_id; // Ensure lead_id is an integer

                // Basic permission check (can_action is crucial for security)
                // Assuming '55' is the module_id for 'leads'
                $can_edit = $this->items_model->can_action('tbl_leads', 'edit', ['leads_id' => $lead_id]);

                // Only allow update if the user has edit permission for that specific lead
                // or if the current user is an administrator (role_id 1)
                if (empty($can_edit) && $this->session->userdata('role_id') != 1) {
                    $failed_count++;
                    continue; // Skip if no permission
                }

                   if($lead_status_id) { 

                $data = [
                    'permission' => $assigned_json,
                    'lead_assign_date' => date('Y-m-d H:i:s'),
                    'lead_followup_date' => date('Y-m-d H:i:s'),
                    'lead_status_id' => $lead_status_id,
                ];
            } else {
                 $data = [
                    'permission' => $assigned_json,
                    'lead_assign_date' => date('Y-m-d H:i:s'),
                    'lead_followup_date' => date('Y-m-d H:i:s'),
                ];
            }

            if (!empty($formatted_created_time)) {
                $data['created_time'] = $formatted_created_time;
            }

            if (!empty($delete_notes)) {
                $data['notes'] = null;
            }
 
                $this->items_model->_table_name = "tbl_leads";
                $this->items_model->_primary_key = "leads_id";
                $update_result = $this->items_model->save($data, $lead_id);

                if ($update_result) {
                    $success_count++;
                    $updated_lead_ids[] = $lead_id;

       
      
                      // ✅ DELETE COMMENTS if checkbox is checked
                if (!empty($delete_activities)) {
        $where = array('module' => 'leads', 'module_field_id' => $lead_id);
        $this->tasks_model->_table_name = "tbl_activities"; // table name
        $this->tasks_model->delete_multiple($where);
                }
                if (!empty($delete_comments)) {
                    $this->db->where('module', 'leads');
                    $this->db->where('module_field_id', $lead_id);
                    $this->db->delete('tbl_task_comment');
                }
                if (!empty($delete_notes)) {
                    $this->db->where('leads_id', $lead_id)->update('tbl_leads', ['notes' => null]);
                    $this->db->where('leads_id', $lead_id)->delete('tbl_leads_notes');
                }

                
                    // Log activity for each updated lead
                    $leads_info = $this->items_model->check_by(['leads_id' => $lead_id], 'tbl_leads');
                    if ($leads_info) { // Ensure lead info is retrieved
                        $activities = [
                            'user' => $this->session->userdata('user_id'),
                            'module' => 'leads',
                            'module_field_id' => $lead_id,
                            'activity' => 'activity_bulk_assign_leads', // Consider adding this to your lang file
                            'icon' => 'fa-rocket',
                            'link' => 'admin/leads/leads_details/' . $lead_id,
                            'value1' => $leads_info->lead_name,
                        ];
                        $this->items_model->_table_name = "tbl_activities";
                        $this->items_model->_primary_key = "activities_id";
                        $this->items_model->save($activities);
                    }

                    // Send notifications to newly assigned users
                    // No need to compare with old permissions for simplicity in bulk assign
                    $notifiedUsers = array_keys($assigned_permission_data);

                    foreach ($notifiedUsers as $user_to_notify) {
                        if ($user_to_notify != $this->session->userdata('user_id')) {
                            add_notification([
                                'to_user_id' => $user_to_notify,
                                'from_user_id' => true,
                                'description' => 'assign_to_you_the_lead', // Use existing lang key
                                'link' => 'admin/leads/leads_details/' . $lead_id,
                                'value' => lang('lead') . ' ' . ($leads_info ? $leads_info->lead_name : $lead_id),
                            ]);
                        }
                    }
                    if (!empty($notifiedUsers)) {
                        show_notification($notifiedUsers);
                    }
                } else {
                    $failed_count++;
                }
            }

            if ($success_count > 0) {
                echo json_encode([
                    'success' => true,
                    'message' => sprintf(lang('Leas Assigned Successfully'), $success_count)
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => lang('No lead assigned permission decline') // New lang key
                ]);
            }

        } else {
            redirect('admin/dashboard');
        }
    }


    public function update_member_old($id)
{
    $can_edit = $this->items_model->can_action('tbl_leads', 'edit', array('leads_id' => $id));
    if (!empty($can_edit)) {
        $leads_info = $this->items_model->check_by(array('leads_id' => $id), 'tbl_leads');
        $permission = $this->input->post('permission', true);
        
        if (!empty($permission)) {
            if ($permission == 'everyone') {
                $assigned = 'all';
            } else {
                $assigned_to = $this->items_model->array_from_post(array('assigned_to'));
                if (!empty($assigned_to['assigned_to'])) {
                  foreach ($assigned_to['assigned_to'] as $assign_user) {
    $user_info = $this->db->select('tbl_users.fcm_token, tbl_account_details.fullname')
        ->from('tbl_users')
        ->join('tbl_account_details', 'tbl_users.user_id = tbl_account_details.user_id', 'left')
        ->where('tbl_users.user_id', $assign_user)
        ->get()
        ->row();

    // Send push notification if FCM token exists
    if (!empty($user_info->fcm_token)) {
        $lead_title = !empty($leads_info->lead_name) ? $leads_info->lead_name : 'Lead #' . $id;
        $user_name  = !empty($user_info->fullname) ? $user_info->fullname : 'Team Member';
        
        // Check for phone/mobile field in leads_info
        $lead_phone = !empty($leads_info->mobile) ? $leads_info->mobile : (!empty($leads_info->phone) ? $leads_info->phone : '');
        $phone_text = !empty($lead_phone) ? " (Ph: {$lead_phone})" : "";

        $notification_message = "Hi {$user_name}, lead '{$lead_title}'{$phone_text} has been assigned to you.";

        $this->notification_lib->send_app_notification_target(
            "New Lead Assigned",
            $notification_message,
            "https://hcinterior.in/images/new_hc_logo.png",
            $user_info->fcm_token,
            null, // device_type
            [  
                'client_id' => (int)$id, // Lead ID
                'section'   => '',       
                'type'      => 'client_detail'
            ]
        );
    }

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

            $data['permission'] = $assigned;
            $data['lead_assign_date'] = date('Y-m-d H:i:s');
            $data['lead_followup_date'] = date('Y-m-d H:i:s');

        } else {
            set_message('error', lang('assigned_to') . ' Field is required');
            if (empty($_SERVER['HTTP_REFERER'])) {
                redirect('admin/leads');
            } else {
                redirect($_SERVER['HTTP_REFERER']);
            }
        }

        // Save data into tbl_leads
        $this->items_model->_table_name = "tbl_leads";
        $this->items_model->_primary_key = "leads_id";
        $this->items_model->save($data, $id);

        $msg = lang('update_leads');
        $activity = 'activity_update_leads';

        // Save into tbl_activities
        $activities = array(
            'user' => $this->session->userdata('user_id'),
            'module' => 'leads',
            'module_field_id' => $id,
            'activity' => $activity,
            'icon' => 'fa-rocket',
            'link' => 'admin/leads/leads_details/' . $id,
            'value1' => $leads_info->lead_name,
        );
        $this->items_model->_table_name = "tbl_activities";
        $this->items_model->_primary_key = "activities_id";
        $this->items_model->save($activities);

        // Internal CRM notifications
        $notifiedUsers = array();
        if (!empty($leads_info->permission) && $leads_info->permission != 'all') {
            $permissionUsers = json_decode($leads_info->permission);
            foreach ($permissionUsers as $user => $v_permission) {
                array_push($notifiedUsers, $user);
            }
        } else {
            $notifiedUsers = $this->items_model->allowed_user_id('55');
        }

        if (!empty($notifiedUsers)) {
            foreach ($notifiedUsers as $users) {
                if ($users != $this->session->userdata('user_id')) {
                    add_notification(array(
                        'to_user_id' => $users,
                        'from_user_id' => true,
                        'description' => 'assign_to_you_the_lead',
                        'link' => 'admin/leads/leads_details/' . $leads_info->leads_id,
                        'value' => lang('lead') . ' ' . $leads_info->lead_name,
                    ));
                }
            }
            show_notification($notifiedUsers);
        }
            
        $type = "success";
        $message = $msg;
        set_message($type, $message);

    } else {
        set_message('error', lang('there_in_no_value'));
    }

    if (empty($_SERVER['HTTP_REFERER'])) {
        redirect('admin/leads');
    } else {
        redirect($_SERVER['HTTP_REFERER']);
    }
}



public function update_member($id)
{
    if ($this->session->userdata('designations_id') == 158) {
        set_message('error', 'You only have view permission for leads.');
        redirect('admin/leads');
    }
    $can_edit = $this->items_model->can_action('tbl_leads', 'edit', array('leads_id' => $id));
    if (!empty($can_edit)) {
        $leads_info = $this->items_model->check_by(array('leads_id' => $id), 'tbl_leads');
        $permission = $this->input->post('permission', true);
        
        // 1. Pehle se assigned users ki ID nikalna
        $existing_users = array();
        if (!empty($leads_info->permission) && $leads_info->permission != 'all') {
            $prev_permission = json_decode($leads_info->permission, true);
            if (is_array($prev_permission)) {
                $existing_users = array_keys($prev_permission);
            }
        }

        $newly_assigned_users = array(); // Sirf new assigned users yaha aayenge

        if (!empty($permission)) {
            if ($permission == 'everyone') {
                $assigned = 'all';
            } else {
                $assigned_to = $this->items_model->array_from_post(array('assigned_to'));
                if (!empty($assigned_to['assigned_to'])) {
                    foreach ($assigned_to['assigned_to'] as $assign_user) {
                        
                        // Check: Notification sirf unko jayega jo pehle se assigned nahi the
                        if (!in_array($assign_user, $existing_users)) {
                            $newly_assigned_users[] = $assign_user;

                            $user_info = $this->db->select('tbl_users.fcm_token, tbl_account_details.fullname')
                                ->from('tbl_users')
                                ->join('tbl_account_details', 'tbl_users.user_id = tbl_account_details.user_id', 'left')
                                ->where('tbl_users.user_id', $assign_user)
                                ->get()
                                ->row();

                            // App Push Notification
                            if (!empty($user_info->fcm_token)) {
                                $lead_title = !empty($leads_info->lead_name) ? $leads_info->lead_name : 'Lead #' . $id;
                                $user_name  = !empty($user_info->fullname) ? $user_info->fullname : 'Team Member';
                                
                                $lead_phone = !empty($leads_info->mobile) ? $leads_info->mobile : (!empty($leads_info->phone) ? $leads_info->phone : '');
                                $phone_text = !empty($lead_phone) ? " (Ph: {$lead_phone})" : "";

                                $notification_message = "Hi {$user_name}, lead '{$lead_title}'{$phone_text} has been assigned to you.";

                                $this->notification_lib->send_app_notification_target(
                                    "New Lead Assigned",
                                    $notification_message,
                                    "https://hcinterior.in/images/new_hc_logo.png",
                                    $user_info->fcm_token,
                                    null, // device_type
                                    [  
                                        'client_id' => (int)$id, // Lead ID
                                        'section'   => '',       
                                        'type'      => 'client_detail'
                                    ]
                                );
                            }
                        }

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

            $data['permission'] = $assigned;
            $data['lead_assign_date'] = date('Y-m-d H:i:s');
            $data['lead_followup_date'] = date('Y-m-d H:i:s');

        } else {
            set_message('error', lang('assigned_to') . ' Field is required');
            if (empty($_SERVER['HTTP_REFERER'])) {
                redirect('admin/leads');
            } else {
                redirect($_SERVER['HTTP_REFERER']);
            }
        }

        // Save data into tbl_leads
        $this->items_model->_table_name = "tbl_leads";
        $this->items_model->_primary_key = "leads_id";
        $this->items_model->save($data, $id);

        $msg = lang('update_leads');
        $activity = 'activity_update_leads';

        // Save into tbl_activities
        $activities = array(
            'user' => $this->session->userdata('user_id'),
            'module' => 'leads',
            'module_field_id' => $id,
            'activity' => $activity,
            'icon' => 'fa-rocket',
            'link' => 'admin/leads/leads_details/' . $id,
            'value1' => $leads_info->lead_name,
        );
        $this->items_model->_table_name = "tbl_activities";
        $this->items_model->_primary_key = "activities_id";
        $this->items_model->save($activities);

        // 2. Internal Web Notifications - Sirf naye assign hue members ko jayega
        if (!empty($newly_assigned_users)) {
            foreach ($newly_assigned_users as $users) {
                if ($users != $this->session->userdata('user_id')) {
                    add_notification(array(
                        'to_user_id' => $users,
                        'from_user_id' => true,
                        'description' => 'assign_to_you_the_lead',
                        'link' => 'admin/leads/leads_details/' . $leads_info->leads_id,
                        'value' => lang('lead') . ' ' . $leads_info->lead_name,
                    ));
                }
            }
            show_notification($newly_assigned_users);
        }
            
        $type = "success";
        $message = $msg;
        set_message($type, $message);

    } else {
        set_message('error', lang('there_in_no_value'));
    }

    if (empty($_SERVER['HTTP_REFERER'])) {
        redirect('admin/leads');
    } else {
        redirect($_SERVER['HTTP_REFERER']);
    }
}


    public function change_status($leads_id, $lead_status_id)
    {
        if ($this->session->userdata('designations_id') == 158) {
            set_message('error', 'You only have view permission for leads.');
            redirect('admin/leads');
        }
        $can_edit = $this->items_model->can_action('tbl_leads', 'edit', array('leads_id' => $leads_id));
        if (!empty($can_edit)) {

            $data['lead_status_id'] = $lead_status_id;
            $this->items_model->_table_name = 'tbl_leads';
            $this->items_model->_primary_key = 'leads_id';
            $this->items_model->save($data, $leads_id);

           

              $leads_info = $this->items_model->check_by(array('leads_id' => $leads_id), 'tbl_leads');

               
                if($lead_status_id==4) {
                // ✅ decode permission JSON
                $permissionUsers = !empty($leads_info->permission) ? json_decode($leads_info->permission, true) : [];

                if (!empty($permissionUsers)) {
                    $userIds = array_keys((array)$permissionUsers); // permission IDs (account_details_id)

                    // Get all users with designation 3
                    $this->db->select('user_id');
                    $this->db->from('tbl_account_details');
                    $this->db->where_in('user_id', $userIds);
                    $this->db->where('designations_id', 3);
                    $designation3Users = $this->db->get()->result_array();

                    $removeIds = array_column($designation3Users, 'user_id');

                    // 🔽 Remove those IDs from permission JSON
                    foreach ($removeIds as $id) {
                        if (isset($permissionUsers[$id])) {
                            unset($permissionUsers[$id]);
                        }
                    }

                    // ✅ New permission JSON
                    $newPermission = json_encode($permissionUsers);

                    // echo "<pre>";
                    // print_r($newPermission);
                    // echo "</pre>";
                        $data['permission'] = $newPermission;
                            $this->items_model->_table_name = 'tbl_leads';
                            $this->items_model->_primary_key = 'leads_id';
                            $this->items_model->save($data, $leads_id);

                }
            }
 
            $notifiedUsers = array();
            if (!empty($leads_info->permission) && $leads_info->permission != 'all') {
                $permissionUsers = json_decode($leads_info->permission);
                foreach ($permissionUsers as $user => $v_permission) {
                    array_push($notifiedUsers, $user);
                }
            } else {
                $notifiedUsers = $this->items_model->allowed_user_id('55');
            }

             // 🔽 Log status change
        $assign_by = !empty($notifiedUsers[0]) ? $notifiedUsers[0] : null; // Just take the first user for assign_by
        $log_data = array(
            'lead_id'     => $leads_info->leads_id,
            'status'      => $lead_status_id,
            'update_by'   => $this->session->userdata('user_id'),
            'assign_by'   => $assign_by,
            'createdate'  => date('Y-m-d H:i:s'),
            'other'       => null,
            'is_deleted'  => 0
        );

        $this->items_model->_table_name = 'tbl_status_log';
        $this->items_model->_primary_key = 'status_log_id';
        $this->items_model->save($log_data);

            if (!empty($notifiedUsers)) {
                foreach ($notifiedUsers as $users) {
                    if ($users != $this->session->userdata('user_id')) {
                        add_notification(array(
                            'to_user_id' => $users,
                            'from_user_id' => true,
                            'description' => 'not_changed_status',
                            'link' => 'admin/leads/leads_details/' . $leads_info->leads_id,
                            'value' => lang('lead') . ' ' . $leads_info->lead_name,
                        ));
                    }
                }
                show_notification($notifiedUsers);
            }
            // messages for user
            $type = "success";
            $message = lang('change_status');
            set_message($type, $message);
        } else {
            set_message('error', lang('there_in_no_value'));
        }
        if (empty($_SERVER['HTTP_REFERER'])) {
            redirect('admin/leads');
        } else {
            redirect($_SERVER['HTTP_REFERER']);
        }
    }

    public
    function saved_call($leads_id, $id = NULL)
    {
        $data = $this->items_model->array_from_post(array('date', 'call_summary', 'client_id', 'user_id'));
        $data['leads_id'] = $leads_id;
        $this->items_model->_table_name = 'tbl_calls';
        $this->items_model->_primary_key = 'calls_id';
        $return_id = $this->items_model->save($data, $id);
        if (!empty($id)) {
            $id = $id;
            $action = 'activity_update_leads_call';
            $msg = lang('update_leads_call');
        } else {
            $id = $return_id;
            $action = 'activity_save_leads_call';
            $msg = lang('save_leads_call');
        }
        $activity = array(
            'user' => $this->session->userdata('user_id'),
            'module' => 'leads',
            'module_field_id' => $leads_id,
            'activity' => $action,
            'icon' => 'fa-rocket',
            'link' => 'admin/leads/leads_details/' . $leads_id . '/call',
            'value1' => $data['call_summary']
        );
        $this->items_model->_table_name = 'tbl_activities';
        $this->items_model->_primary_key = 'activities_id';
        $this->items_model->save($activity);

        $leads_info = $this->items_model->check_by(array('leads_id' => $leads_id), 'tbl_leads');
        $notifiedUsers = array();
        if (!empty($leads_info->permission) && $leads_info->permission != 'all') {
            $permissionUsers = json_decode($leads_info->permission);
            foreach ($permissionUsers as $user => $v_permission) {
                array_push($notifiedUsers, $user);
            }
        } else {
            $notifiedUsers = $this->items_model->allowed_user_id('55');
        }
        if (!empty($notifiedUsers)) {
            foreach ($notifiedUsers as $users) {
                if ($users != $this->session->userdata('user_id')) {
                    add_notification(array(
                        'to_user_id' => $users,
                        'from_user_id' => true,
                        'description' => 'not_add_call',
                        'link' => 'admin/leads/leads_details/' . $leads_info->leads_id . '/call',
                        'value' => lang('lead') . ' ' . $leads_info->lead_name,
                    ));
                }
            }
            show_notification($notifiedUsers);
        }
        // messages for user
        $type = "success";
        $message = $msg;
        set_message($type, $message);
        redirect('admin/leads/leads_details/' . $leads_id . '/' . 'call');
    }

    public
    function delete_leads_call($leads_id, $id)
    {
        $calls_info = $this->items_model->check_by(array('calls_id' => $id), 'tbl_calls');
        $activity = array(
            'user' => $this->session->userdata('user_id'),
            'module' => 'leads',
            'module_field_id' => $leads_id,
            'activity' => 'activity_leads_call_deleted',
            'icon' => 'fa-rocket',
            'link' => 'admin/leads/leads_details/' . $leads_id . '/call',
            'value1' => $calls_info->call_summary
        );
        $this->items_model->_table_name = 'tbl_activities';
        $this->items_model->_primary_key = 'activities_id';
        $this->items_model->save($activity);

        $this->items_model->_table_name = 'tbl_calls';
        $this->items_model->_primary_key = 'calls_id';
        $this->items_model->delete($id);
        $type = 'success';
        $message = lang('leads_call_deleted');
        // messages for user
        echo json_encode(array("status" => $type, 'message' => $message));
        exit();
    }

    public function save_lead_payment($leads_id, $id = NULL)
    {
        if ($this->session->userdata('designations_id') == 158) {
            set_message('error', 'You only have view permission for leads.');
            redirect('admin/leads/leads_details/' . $leads_id . '/payment');
        }

        $advance_payment = $this->input->post('advance_payment', TRUE);
        $boq_amount = $this->input->post('boq_amount', TRUE);
        $payment_date = $this->input->post('payment_date', TRUE);
        $payment_method = trim((string)$this->input->post('payment_method', TRUE));
        $transaction_id = $this->input->post('transaction_id', TRUE);
        $payment_notes = $this->input->post('payment_notes', TRUE);
        $proposal_id = $this->input->post('proposal_id', TRUE);
        $proposal_ref_no = $this->input->post('proposal_ref_no', TRUE);

        $redirect_target = 'admin/leads/leads_details/' . $leads_id . '/payment' . (!empty($id) ? '/' . $id : '');

        if ($payment_method === '') {
            set_message('error', 'Payment Method is required.');
            redirect($redirect_target);
        }

        $existing_payment = !empty($id) ? $this->items_model->check_by(array('id' => $id, 'lead_id' => $leads_id), 'tbl_client_lead_payment') : null;

        $this->load->helper('file_upload');
        $allowed_ext = ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx'];
        $upload = !empty($_FILES['payment_file']['name']) ? upload_single_file('payment_file', $allowed_ext) : null;

        if (empty($upload) && (empty($existing_payment) || empty($existing_payment->payment_file))) {
            set_message('error', 'Payment Screenshot is required. Please upload a valid file (JPG, PNG, PDF, DOC, DOCX).');
            redirect($redirect_target);
        }

        $leads_info = $this->items_model->check_by(array('leads_id' => $leads_id), 'tbl_leads');
        $client_id = !empty($leads_info->converted_client_id) ? $leads_info->converted_client_id : 0;

        $data = array(
            'lead_id' => $leads_id,
            'client_id' => $client_id,
            'advance_payment' => !empty($advance_payment) ? floatval($advance_payment) : 0.00,
            'boq_amount' => !empty($boq_amount) ? floatval($boq_amount) : 0.00,
            'payment_date' => !empty($payment_date) ? $payment_date : date('Y-m-d'),
            'payment_method' => $payment_method,
            'transaction_id' => ($transaction_id !== null) ? $transaction_id : (!empty($existing_payment->transaction_id) ? $existing_payment->transaction_id : ''),
            'payment_notes' => $payment_notes,
            'proposal_id' => !empty($proposal_id) ? $proposal_id : NULL,
            'proposal_ref_no' => !empty($proposal_ref_no) ? $proposal_ref_no : NULL,
        );

        if (!empty($upload)) {
            $data['payment_file'] = json_encode($upload);
        }

        $this->items_model->_table_name = 'tbl_client_lead_payment';
        $this->items_model->_primary_key = 'id';

        if (!empty($id)) {
            $data['updated_at'] = date('Y-m-d H:i:s');
            $this->items_model->save($data, $id);
            $action = 'activity_update_lead_payment';
            $msg = 'Lead payment updated successfully!';
        } else {
            $data['created_by'] = $this->session->userdata('user_id');
            $data['createdate'] = date('Y-m-d H:i:s');
            $id = $this->items_model->save($data);
            $action = 'activity_save_lead_payment';
            $msg = 'Lead advance payment recorded successfully!';
        }

        $activity = array(
            'user' => $this->session->userdata('user_id'),
            'module' => 'leads',
            'module_field_id' => $leads_id,
            'activity' => $action,
            'icon' => 'fa-money',
            'link' => 'admin/leads/leads_details/' . $leads_id . '/payment',
            'value1' => '₹ ' . number_format($data['advance_payment'], 2)
        );
        $this->items_model->_table_name = 'tbl_activities';
        $this->items_model->_primary_key = 'activities_id';
        $this->items_model->save($activity);

        set_message('success', $msg);
        redirect('admin/leads/leads_details/' . $leads_id . '/payment');
    }

    public function delete_lead_payment($leads_id, $id)
    {
        if ($this->session->userdata('designations_id') == 158) {
            echo json_encode(array('status' => 'error', 'message' => 'You only have view permission for leads.'));
            exit();
        }

        $payment_info = $this->items_model->check_by(array('id' => $id), 'tbl_client_lead_payment');
        if (!empty($payment_info)) {
            $activity = array(
                'user' => $this->session->userdata('user_id'),
                'module' => 'leads',
                'module_field_id' => $leads_id,
                'activity' => 'activity_delete_lead_payment',
                'icon' => 'fa-trash',
                'link' => 'admin/leads/leads_details/' . $leads_id . '/payment',
                'value1' => '₹ ' . number_format($payment_info->advance_payment, 2)
            );
            $this->items_model->_table_name = 'tbl_activities';
            $this->items_model->_primary_key = 'activities_id';
            $this->items_model->save($activity);

            $this->items_model->_table_name = 'tbl_client_lead_payment';
            $this->items_model->_primary_key = 'id';
            $this->items_model->delete($id);

            echo json_encode(array('status' => 'success', 'message' => 'Payment record deleted successfully!'));
            exit();
        }
        echo json_encode(array('status' => 'error', 'message' => 'Payment record not found.'));
        exit();
    }

    public
    function delete_leads_mettings($leads_id, $id)
    {
        $mettings_info = $this->items_model->check_by(array('mettings_id' => $id), 'tbl_mettings');

        $activity = array(
            'user' => $this->session->userdata('user_id'),
            'module' => 'leads',
            'module_field_id' => $leads_id,
            'activity' => 'activity_leads_call_deleted',
            'icon' => 'fa-rocket',
            'link' => 'admin/leads/leads_details/' . $leads_id . '/mettings',
            'value1' => $mettings_info->meeting_subject
        );
        $this->items_model->_table_name = 'tbl_activities';
        $this->items_model->_primary_key = 'activities_id';
        $this->items_model->save($activity);
        $this->items_model->_table_name = 'tbl_mettings';
        $this->items_model->_primary_key = 'mettings_id';
        $this->items_model->delete($id);
        $type = 'success';
        $message = lang('leads_mettings_deleted');

        echo json_encode(array("status" => $type, 'message' => $message));
        exit();
    }

    public
    function saved_metting($leads_id, $id = NULL)
    {
        $this->items_model->_table_name = 'tbl_mettings';
        $this->items_model->_primary_key = 'mettings_id';

        $data = $this->items_model->array_from_post(array('meeting_subject', 'user_id', 'location', 'description'));
        $data['start_date'] = strtotime($this->input->post('start_date', true) . ' ' . display_time($this->input->post('start_time', true)));
        $data['end_date'] = strtotime($this->input->post('end_date', true) . ' ' . display_time($this->input->post('end_time', true)));
        $data['leads_id'] = $leads_id;
        $user_id = serialize($this->items_model->array_from_post(array('attendees')));
        if (!empty($user_id)) {
            $data['attendees'] = $user_id;
        } else {
            $data['attendees'] = '-';
        }
        $return_id = $this->items_model->save($data, $id);

        if (!empty($id)) {
            $id = $id;
            $action = 'activity_update_leads_metting';
            $msg = lang('update_leads_metting');
        } else {
            $id = $return_id;
            $action = 'activity_save_leads_metting';
            $msg = lang('save_leads_metting');
        }
        $activity = array(
            'user' => $this->session->userdata('user_id'),
            'module' => 'leads',
            'module_field_id' => $leads_id,
            'activity' => $action,
            'icon' => 'fa-rocket',
            'link' => 'admin/leads/leads_details/' . $leads_id . '/mettings',
            'value1' => $data['meeting_subject']
        );

        $this->items_model->_table_name = 'tbl_activities';
        $this->items_model->_primary_key = 'activities_id';
        $this->items_model->save($activity);

        $leads_info = $this->items_model->check_by(array('leads_id' => $leads_id), 'tbl_leads');
        $notifiedUsers = array();
        if (!empty($leads_info->permission) && $leads_info->permission != 'all') {
            $permissionUsers = json_decode($leads_info->permission);
            foreach ($permissionUsers as $user => $v_permission) {
                array_push($notifiedUsers, $user);
            }
        } else {
            $notifiedUsers = $this->items_model->allowed_user_id('55');
        }
        if (!empty($notifiedUsers)) {
            foreach ($notifiedUsers as $users) {
                if ($users != $this->session->userdata('user_id')) {
                    add_notification(array(
                        'to_user_id' => $users,
                        'from_user_id' => true,
                        'description' => 'not_add_meetings',
                        'link' => 'admin/leads/leads_details/' . $leads_info->leads_id . '/mettings',
                        'value' => lang('lead') . ' ' . $leads_info->lead_name,
                    ));
                }
            }
            show_notification($notifiedUsers);
        }
        // messages for user
        $type = "success";
        $message = $msg;
        set_message($type, $message);
        redirect('admin/leads/leads_details/' . $leads_id . '/' . 'mettings');
    }

    public
    function save_comments()
    {
        $data['leads_id'] = $this->input->post('leads_id', TRUE);
        $data['comment'] = $this->input->post('comment', TRUE);

        $files = $this->input->post("files", true);
        $target_path = getcwd() . "/uploads/";
        //process the fiiles which has been uploaded by dropzone
        if (!empty($files) && is_array($files)) {
            foreach ($files as $key => $file) {
                if (!empty($file)) {
                    $file_name = $this->input->post('file_name_' . $file, true);
                    $new_file_name = move_temp_file($file_name, $target_path);
                    $file_ext = explode(".", $new_file_name);
                    $is_image = check_image_extension($new_file_name);
                    $size = $this->input->post('file_size_' . $file, true) / 1000;
                    if ($new_file_name) {
                        $up_data[] = array(
                            "fileName" => $new_file_name,
                            "path" => "uploads/" . $new_file_name,
                            "fullPath" => getcwd() . "/uploads/" . $new_file_name,
                            "ext" => '.' . end($file_ext),
                            "size" => round($size, 2),
                            "is_image" => $is_image,
                        );
                        $success = true;
                    } else {
                        $success = false;
                    }
                }
            }
        }
        //process the files which has been submitted manually
        if ($_FILES) {
            $files = $_FILES['manualFiles'];
            if ($files && count(array($files)) > 0) {
                foreach ($files["tmp_name"] as $key => $file) {
                    $temp_file = $file;
                    $file_name = $files["name"][$key];
                    $file_size = $files["size"][$key];
                    $new_file_name = move_temp_file($file_name, $target_path, "", $temp_file);
                    if ($new_file_name) {
                        $file_ext = explode(".", $new_file_name);
                        $is_image = check_image_extension($new_file_name);
                        $up_data[] = array(
                            "fileName" => $new_file_name,
                            "path" => "uploads/" . $new_file_name,
                            "fullPath" => getcwd() . "/uploads/" . $new_file_name,
                            "ext" => '.' . end($file_ext),
                            "size" => round($file_size, 2),
                            "is_image" => $is_image,
                        );
                    }
                }
            }
        }
        if (!empty($up_data)) {
            $data['comments_attachment'] = json_encode($up_data);
        }

        $data['user_id'] = $this->session->userdata('user_id');

        //save data into table.
        $this->items_model->_table_name = "tbl_task_comment"; // table name
        $this->items_model->_primary_key = "task_comment_id"; // $id
        $comment_id = $this->items_model->save($data);

        // save into activities
        $activities = array(
            'user' => $this->session->userdata('user_id'),
            'module' => 'leads',
            'module_field_id' => $data['leads_id'],
            'activity' => 'activity_new_leads_comment',
            'icon' => 'fa-rocket',
            'link' => 'admin/leads/leads_details/' . $data['leads_id'] . '/4',
            'value1' => $data['comment'],
        );

        // Update into tbl_project
        $this->items_model->_table_name = "tbl_activities"; //table name
        $this->items_model->_primary_key = "activities_id";
        $this->items_model->save($activities);

        if (!empty($comment_id)) {

            $leads_info = $this->items_model->check_by(array('leads_id' => $data['leads_id']), 'tbl_leads');
            $notifiedUsers = array();
            if (!empty($leads_info->permission) && $leads_info->permission != 'all') {
                $permissionUsers = json_decode($leads_info->permission);
                foreach ($permissionUsers as $user => $v_permission) {
                    array_push($notifiedUsers, $user);
                }
            } else {
                $notifiedUsers = $this->items_model->allowed_user_id('55');
            }
            if (!empty($notifiedUsers)) {
                foreach ($notifiedUsers as $users) {
                    if ($users != $this->session->userdata('user_id')) {
                        add_notification(array(
                            'to_user_id' => $users,
                            'from_user_id' => true,
                            'description' => 'not_new_comment',
                            'link' => 'admin/leads/leads_details/' . $leads_info->leads_id . '/4',
                            'value' => lang('lead') . ' ' . $leads_info->lead_name,
                        ));
                    }
                }
                show_notification($notifiedUsers);
            }
            $response_data = "";
            $view_data['comment_details'] = $this->db->where(array('task_comment_id' => $comment_id))->order_by('comment_datetime', 'DESC')->get('tbl_task_comment')->result();
            $response_data = $this->load->view("admin/leads/comments_list", $view_data, true);
            echo json_encode(array("status" => 'success', "data" => $response_data, 'message' => lang('leads_comment_save')));
            exit();
        } else {
            echo json_encode(array("status" => 'error', 'message' => lang('error_occurred')));
            exit();
        }
    }

    public function save_comments_reply($task_comment_id)
    {
        $data['leads_id'] = $this->input->post('leads_id', TRUE);
        $data['comment'] = $this->input->post('reply_comments', TRUE);
        $data['user_id'] = $this->session->userdata('user_id');
        $data['comments_reply_id'] = $task_comment_id;
        //save data into table.
        $this->items_model->_table_name = "tbl_task_comment"; // table name
        $this->items_model->_primary_key = "task_comment_id"; // $id
        $comment_id = $this->items_model->save($data);
        if (!empty($comment_id)) {

            $comments_info = $this->items_model->check_by(array('task_comment_id' => $task_comment_id), 'tbl_task_comment');
            $user = $this->items_model->check_by(array('user_id' => $comments_info->user_id), 'tbl_users');
            if ($user->role_id == 2) {
                $url = 'client/';
            } else {
                $url = 'admin/';
            }
            // save into activities
            $activities = array(
                'user' => $this->session->userdata('user_id'),
                'module' => 'leads',
                'module_field_id' => $data['leads_id'],
                'activity' => 'activity_new_comment_reply',
                'icon' => 'fa-rocket',
                'link' => $url . 'leads/leads_details/' . $data['leads_id'] . '/4',
                'value1' => $this->db->where('task_comment_id', $task_comment_id)->get('tbl_task_comment')->row()->comment,
                'value2' => $data['comment'],
            );
            // Update into tbl_project
            $this->items_model->_table_name = "tbl_activities"; //table name
            $this->items_model->_primary_key = "activities_id";
            $this->items_model->save($activities);

            $leads_info = $this->items_model->check_by(array('leads_id' => $data['leads_id']), 'tbl_leads');

            $notifiedUsers = array($comments_info->user_id);
            if (!empty($notifiedUsers)) {
                foreach ($notifiedUsers as $users) {
                    if ($users != $this->session->userdata('user_id')) {
                        add_notification(array(
                            'to_user_id' => $users,
                            'from_user_id' => true,
                            'description' => 'not_new_comment',
                            'link' => $url . 'leads/leads_details/' . $leads_info->leads_id . '/4',
                            'value' => lang('lead') . ' ' . $leads_info->lead_name,
                        ));
                    }
                }
                show_notification($notifiedUsers);
            }
            $response_data = "";
            $view_data['comment_reply_details'] = $this->db->where(array('task_comment_id' => $comment_id))->order_by('comment_datetime', 'DESC')->get('tbl_task_comment')->result();
            $response_data = $this->load->view("admin/leads/comments_reply", $view_data, true);
            echo json_encode(array("status" => 'success', "data" => $response_data, 'message' => lang('leads_comment_save')));
            exit();
        } else {
            echo json_encode(array("status" => 'error', 'message' => lang('error_occurred')));
            exit();
        }
    }

    public
    function delete_comments($task_comment_id = null)
    {
        $comments_info = $this->items_model->check_by(array('task_comment_id' => $task_comment_id), 'tbl_task_comment');

        if (!empty($comments_info->comments_attachment)) {
            $attachment = json_decode($comments_info->comments_attachment);
            foreach ($attachment as $v_file) {
                remove_files($v_file->fileName);
            }
        }
        // save into activities
        $activities = array(
            'user' => $this->session->userdata('user_id'),
            'module' => 'leads',
            'module_field_id' => $comments_info->leads_id,
            'activity' => 'activity_comment_deleted',
            'icon' => 'fa-rocket',
            'link' => 'admin/leads/leads_details/' . $comments_info->leads_id . '/4',
            'value1' => $comments_info->comment,
        );
        // Update into tbl_project
        $this->items_model->_table_name = "tbl_activities"; //table name
        $this->items_model->_primary_key = "activities_id";
        $this->items_model->save($activities);

        //save data into table.
        $this->items_model->_table_name = "tbl_task_comment"; // table name
        $this->items_model->delete_multiple(array('comments_reply_id' => $task_comment_id));
        //save data into table.
        $this->items_model->_table_name = "tbl_task_comment"; // table name
        $this->items_model->_primary_key = "task_comment_id"; // $id
        $this->items_model->delete($task_comment_id);

        echo json_encode(array("status" => 'success', 'message' => lang('task_comment_deleted')));
        exit();
    }

    public
    function save_attachment($attachments_id = NULL)
    {
        $data = $this->items_model->array_from_post(array('title', 'description', 'leads_id'));
        $data['user_id'] = $this->session->userdata('user_id');

        // save and update into tbl_files
        $this->items_model->_table_name = "tbl_attachments"; //table name
        $this->items_model->_primary_key = "attachments_id";
        if (!empty($attachments_id)) {
            $id = $attachments_id;
            $this->items_model->save($data, $id);
            $msg = lang('leads_file_updated');
        } else {
            $id = $this->items_model->save($data);
            $msg = lang('leads_file_added');
        }
        $files = $this->input->post("files", true);

        $target_path = getcwd() . "/uploads/";
        //process the fiiles which has been uploaded by dropzone
        if (!empty($files) && is_array($files)) {
            foreach ($files as $key => $file) {
                if (!empty($file)) {
                    $file_name = $this->input->post('file_name_' . $file, true);
                    $new_file_name = move_temp_file($file_name, $target_path);
                    $file_ext = explode(".", $new_file_name);
                    $is_image = check_image_extension($new_file_name);

                    if ($new_file_name) {
                        $up_data = array(
                            "files" => "uploads/" . $new_file_name,
                            "uploaded_path" => getcwd() . "/uploads/" . $new_file_name,
                            "file_name" => $new_file_name,
                            "size" => $this->input->post('file_size_' . $file, true),
                            "ext" => end($file_ext),
                            "is_image" => $is_image,
                            "image_width" => 0,
                            "image_height" => 0,
                            "attachments_id" => $id
                        );
                        $this->items_model->_table_name = "tbl_attachments_files"; // table name
                        $this->items_model->_primary_key = "uploaded_files_id"; // $id
                        $uploaded_files_id = $this->items_model->save($up_data);

                        // saved into comments
                        $comment = $this->input->post('comment_' . $file, true);
                        if (!empty($comment)) {
                            $u_cdata = array(
                                "comment" => $comment,
                                "leads_id" => $data['leads_id'],
                                "user_id" => $this->session->userdata('user_id'),
                                "uploaded_files_id" => $uploaded_files_id,
                            );
                            $this->items_model->_table_name = "tbl_task_comment"; // table name
                            $this->items_model->_primary_key = "task_comment_id"; // $id
                            $this->items_model->save($u_cdata);
                        }
                        $success = true;
                    } else {
                        $success = false;
                    }
                }
            }
        }
        //process the files which has been submitted manually
        if ($_FILES) {
            $files = $_FILES['manualFiles'];
            if ($files && count(array($files)) > 0) {
                $comment = $this->input->post('comment', true);
                foreach ($files["tmp_name"] as $key => $file) {
                    $temp_file = $file;
                    $file_name = $files["name"][$key];
                    $file_size = $files["size"][$key];
                    $new_file_name = move_temp_file($file_name, $target_path, "", $temp_file);
                    if ($new_file_name) {
                        $file_ext = explode(".", $new_file_name);
                        $is_image = check_image_extension($new_file_name);
                        $up_data = array(
                            "files" => "uploads/" . $new_file_name,
                            "uploaded_path" => getcwd() . "/uploads/" . $new_file_name,
                            "file_name" => $new_file_name,
                            "size" => $file_size,
                            "ext" => end($file_ext),
                            "is_image" => $is_image,
                            "image_width" => 0,
                            "image_height" => 0,
                            "attachments_id" => $id
                        );
                        $this->items_model->_table_name = "tbl_attachments_files"; // table name
                        $this->items_model->_primary_key = "uploaded_files_id"; // $id
                        $uploaded_files_id = $this->items_model->save($up_data);

                        // saved into comments
                        if (!empty($comment[$key])) {
                            $u_cdata = array(
                                "comment" => $comment[$key],
                                "leads_id" => $data['leads_id'],
                                "user_id" => $this->session->userdata('user_id'),
                                "uploaded_files_id" => $uploaded_files_id,
                            );
                            $this->items_model->_table_name = "tbl_task_comment"; // table name
                            $this->items_model->_primary_key = "task_comment_id"; // $id
                            $this->items_model->save($u_cdata);
                        }
                    }
                }
            }
        }
        // save into activities
        $activities = array(
            'user' => $this->session->userdata('user_id'),
            'module' => 'leads',
            'module_field_id' => $data['leads_id'],
            'activity' => 'activity_new_leads_attachment',
            'icon' => 'fa-rocket',
            'link' => 'admin/leads/leads_details/' . $data['leads_id'] . '/5',
            'value1' => $data['title'],
        );
        // Update into tbl_project
        $this->items_model->_table_name = "tbl_activities"; //table name
        $this->items_model->_primary_key = "activities_id";
        $this->items_model->save($activities);

        $leads_info = $this->items_model->check_by(array('leads_id' => $data['leads_id']), 'tbl_leads');
        $notifiedUsers = array();
        if (!empty($leads_info->permission) && $leads_info->permission != 'all') {
            $permissionUsers = json_decode($leads_info->permission);
            foreach ($permissionUsers as $user => $v_permission) {
                array_push($notifiedUsers, $user);
            }
        } else {
            $notifiedUsers = $this->items_model->allowed_user_id('55');
        }
        if (!empty($notifiedUsers)) {
            foreach ($notifiedUsers as $users) {
                if ($users != $this->session->userdata('user_id')) {
                    add_notification(array(
                        'to_user_id' => $users,
                        'from_user_id' => true,
                        'description' => 'not_uploaded_attachment',
                        'link' => 'admin/leads/leads_details/' . $leads_info->leads_id . '/5',
                        'value' => lang('lead') . ' ' . $leads_info->lead_name,
                    ));
                }
            }
            show_notification($notifiedUsers);
        }
        // messages for user
        $type = "success";
        $message = $msg;
        set_message($type, $message);
        redirect('admin/leads/leads_details/' . $data['leads_id'] . '/' . '5');
    }

    public function new_attachment($id)
    {
        $data['dropzone'] = true;
        $data['leads_details'] = $this->items_model->check_by(array('leads_id' => $id), 'tbl_leads');
        $data['modal_subview'] = $this->load->view('admin/leads/new_attachment', $data, FALSE);
        $this->load->view('admin/_layout_modal', $data);
    }

    public function attachment_details($type, $id)
    {
        $data['type'] = $type;
        $data['attachment_info'] = $this->items_model->check_by(array('attachments_id' => $id), 'tbl_attachments');
        $data['modal_subview'] = $this->load->view('admin/leads/attachment_details', $data, FALSE);
        $this->load->view('admin/_layout_modal_extra_lg', $data);
    }

    public function save_attachment_comments()
    {
        $attachments_id = $this->input->post('attachments_id', true);
        if (!empty($attachments_id)) {
            $data['attachments_id'] = $attachments_id;
        } else {
            $data['uploaded_files_id'] = $this->input->post('uploaded_files_id', true);
        }
        $data['leads_id'] = $this->input->post('leads_id', true);
        $data['comment'] = $this->input->post('description', true);

        $files = $this->input->post("files", true);
        $target_path = getcwd() . "/uploads/";
        //process the fiiles which has been uploaded by dropzone
        if (!empty($files) && is_array($files)) {
            foreach ($files as $key => $file) {
                if (!empty($file)) {
                    $file_name = $this->input->post('file_name_' . $file, true);
                    $new_file_name = move_temp_file($file_name, $target_path);
                    $file_ext = explode(".", $new_file_name);
                    $is_image = check_image_extension($new_file_name);
                    $size = $this->input->post('file_size_' . $file, true) / 1000;
                    if ($new_file_name) {
                        $up_data[] = array(
                            "fileName" => $new_file_name,
                            "path" => "uploads/" . $new_file_name,
                            "fullPath" => getcwd() . "/uploads/" . $new_file_name,
                            "ext" => '.' . end($file_ext),
                            "size" => round($size, 2),
                            "is_image" => $is_image,
                        );
                        $success = true;
                    } else {
                        $success = false;
                    }
                }
            }
        }
        //process the files which has been submitted manually
        if ($_FILES) {
            $files = $_FILES['manualFiles'];
            if ($files && count(array($files)) > 0) {
                $comment = $this->input->post('comment', true);
                foreach ($files["tmp_name"] as $key => $file) {
                    $temp_file = $file;
                    $file_name = $files["name"][$key];
                    $file_size = $files["size"][$key];
                    $new_file_name = move_temp_file($file_name, $target_path, "", $temp_file);
                    if ($new_file_name) {
                        $file_ext = explode(".", $new_file_name);
                        $is_image = check_image_extension($new_file_name);
                        $up_data[] = array(
                            "fileName" => $new_file_name,
                            "path" => "uploads/" . $new_file_name,
                            "fullPath" => getcwd() . "/uploads/" . $new_file_name,
                            "ext" => '.' . end($file_ext),
                            "size" => round($file_size, 2),
                            "is_image" => $is_image,
                        );
                    }
                }
            }
        }
        if (!empty($up_data)) {
            $data['comments_attachment'] = json_encode($up_data);
        }
        $data['user_id'] = $this->session->userdata('user_id');

        //save data into table.
        $this->items_model->_table_name = "tbl_task_comment"; // table name
        $this->items_model->_primary_key = "task_comment_id"; // $id
        $comment_id = $this->items_model->save($data);
        if (!empty($comment_id)) {
            // save into activities
            $activities = array(
                'user' => $this->session->userdata('user_id'),
                'module' => 'leads',
                'module_field_id' => $data['leads_id'],
                'activity' => 'activity_new_leads_comment',
                'icon' => 'fa-filter',
                'link' => 'admin/leads/leads_details/' . $data['leads_id'] . '/5',
                'value1' => $data['comment'],
            );
            // Update into tbl_project
            $this->items_model->_table_name = "tbl_activities"; //table name
            $this->items_model->_primary_key = "activities_id";
            $this->items_model->save($activities);

            $notifiedUsers = array();
            $leads_info = $this->items_model->check_by(array('leads_id' => $data['leads_id']), 'tbl_leads');
            $notifiedUsers = array();
            if (!empty($leads_info->permission) && $leads_info->permission != 'all') {
                $permissionUsers = json_decode($leads_info->permission);
                foreach ($permissionUsers as $user => $v_permission) {
                    array_push($notifiedUsers, $user);
                }
            } else {
                $notifiedUsers = $this->items_model->allowed_user_id('55');
            }
            if (!empty($notifiedUsers)) {
                foreach ($notifiedUsers as $users) {
                    if ($users != $this->session->userdata('user_id')) {
                        add_notification(array(
                            'to_user_id' => $users,
                            'from_user_id' => true,
                            'description' => 'not_new_comment',
                            'link' => 'admin/leads/leads_details/' . $leads_info->leads_id . '/5',
                            'value' => lang('lead') . ' ' . $leads_info->lead_name,
                        ));
                    }
                }
                show_notification($notifiedUsers);
            }
            $response_data = "";
            $view_data['comment_details'] = $this->db->where(array('task_comment_id' => $comment_id))->order_by('comment_datetime', 'DESC')->get('tbl_task_comment')->result();
            $response_data = $this->load->view("admin/leads/comments_list", $view_data, true);
            echo json_encode(array("status" => 'success', "data" => $response_data, 'message' => lang('leads_comment_save')));
            exit();
        } else {
            echo json_encode(array("status" => 'error', 'message' => lang('error_occurred')));
            exit();
        }
    }


    public
    function delete_files($attachments_id)
    {
        $file_info = $this->items_model->check_by(array('attachments_id' => $attachments_id), 'tbl_attachments');
        // save into activities
        $activities = array(
            'user' => $this->session->userdata('user_id'),
            'module' => 'leads',
            'module_field_id' => $file_info->leads_id,
            'activity' => 'activity_leads_attachfile_deleted',
            'icon' => 'fa-rocket',
            'link' => 'admin/leads/leads_details/' . $file_info->leads_id . '/5',
            'value1' => $file_info->title,
        );
        // Update into tbl_project
        $this->items_model->_table_name = "tbl_activities"; //table name
        $this->items_model->_primary_key = "activities_id";
        $this->items_model->save($activities);

        //save data into table.
        $this->items_model->_table_name = "tbl_attachments"; // table name
        $this->items_model->delete_multiple(array('attachments_id' => $attachments_id));


        $uploadFileinfo = $this->db->where('attachments_id', $attachments_id)->get('tbl_attachments_files')->result();
        if (!empty($uploadFileinfo)) {
            foreach ($uploadFileinfo as $Fileinfo) {
                remove_files($Fileinfo->file_name);
            }
        }
        //save data into table.
        $this->items_model->_table_name = "tbl_attachments_files"; // table name
        $this->items_model->delete_multiple(array('attachments_id' => $attachments_id));

        echo json_encode(array("status" => 'success', 'message' => lang('leads_attachfile_deleted')));
        exit();
    }

    public function download_files($uploaded_files_id, $comments = null)
    {
        $this->load->helper('download');
        if (!empty($comments)) {
            if ($uploaded_files_id) {
                $down_data = file_get_contents('uploads/' . $uploaded_files_id); // Read the file's contents
                force_download($uploaded_files_id, $down_data);
            } else {
                $type = "error";
                $message = 'Operation Fieled !';
                set_message($type, $message);
                if (empty($_SERVER['HTTP_REFERER'])) {
                    redirect('admin/leads');
                } else {
                    redirect($_SERVER['HTTP_REFERER']);
                }
            }
        } else {
            $uploaded_files_info = $this->items_model->check_by(array('uploaded_files_id' => $uploaded_files_id), 'tbl_attachments_files');
            if ($uploaded_files_info->uploaded_path) {
                $data = file_get_contents($uploaded_files_info->uploaded_path); // Read the file's contents
                force_download($uploaded_files_info->file_name, $data);
            } else {
                $type = "error";
                $message = lang('operation_failed');
                set_message($type, $message);
                if (empty($_SERVER['HTTP_REFERER'])) {
                    redirect('admin/leads');
                } else {
                    redirect($_SERVER['HTTP_REFERER']);
                }
            }
        }
    }

    public
    function download_all_files($attachment_id)
    {
        $uploaded_files_info = $this->db->where('attachments_id', $attachment_id)->get('tbl_attachments_files')->result();

        $attachment_info = $this->db->where('attachments_id', $attachment_id)->get('tbl_attachments')->row();
        $this->load->library('zip');
        if (!empty($uploaded_files_info)) {
            $filename = slug_it($attachment_info->title);
            foreach ($uploaded_files_info as $v_files) {
                $down_data = ($v_files->files); // Read the file's contents
                $this->zip->read_file($down_data);
            }
            $this->zip->download($filename . '.zip');
        } else {
            $type = "error";
            $message = lang('operation_failed');
            set_message($type, $message);
            if (empty($_SERVER['HTTP_REFERER'])) {
                redirect('admin/leads');
            } else {
                redirect($_SERVER['HTTP_REFERER']);
            }
        }
    }

    public function bulk_delete()
    {
        if ($this->session->userdata('designations_id') == 158) {
            echo json_encode(array("status" => "error", 'message' => 'You only have view permission for leads.'));
            exit();
        }
        $selected_id = $this->input->post('ids', true);
        if (!empty($selected_id)) {
            foreach ($selected_id as $id) {
                $result[] = $this->delete_leads($id, true);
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

    public
    function delete_leads($id, $bulk = null)
    {
        if ($this->session->userdata('designations_id') == 158) {
            $type = "error";
            $message = 'You only have view permission for leads.';
            echo json_encode(array("status" => $type, 'message' => $message));
            exit();
        }
        $deleted = can_action('55', 'deleted');
        $can_delete = $this->items_model->can_action('tbl_leads', 'delete', array('leads_id' => $id));
        if (!empty($deleted) && !empty($can_delete)) {
            $leads_info = $this->items_model->check_by(array('leads_id' => $id), 'tbl_leads');
            $activity = array(
                'user' => $this->session->userdata('user_id'),
                'module' => 'leads',
                'module_field_id' => $id,
                'activity' => 'activity_leads_deleted',
                'icon' => 'fa-rocket',
                'value1' => $leads_info->lead_name
            );
            $this->items_model->_table_name = 'tbl_activities';
            $this->items_model->_primary_key = 'activities_id';
            $this->items_model->save($activity);

            //delete data into table.
            $this->items_model->_table_name = "tbl_calls"; // table name
            $this->items_model->delete_multiple(array('leads_id' => $id));

            // //delete data into table.
             $mwhere = array('module' => 'leads', 'module_field_id' => $id);
            // deleted comments with file
            $all_comments_info = $this->db->where($mwhere)->get('tbl_task_comment')->result();
            if (!empty($all_comments_info)) {
                foreach ($all_comments_info as $comments_info) {
                    if (!empty($comments_info->comments_attachment)) {
                        $attachment = json_decode($comments_info->comments_attachment);
                        foreach ($attachment as $v_file) {
                            remove_files($v_file->fileName);
                        }
                    }
                }
            }
            //delete data into table.
            $this->items_model->_table_name = "tbl_task_comment"; // table name
            $this->items_model->delete_multiple($mwhere);

            $this->items_model->_table_name = "tbl_attachments"; //table name
            $this->items_model->_order_by = "module_field_id";
            $files_info = $this->items_model->get_by($mwhere, FALSE);

            foreach ($files_info as $v_files) {
                $uploadFileinfo = $this->db->where('attachments_id', $v_files->attachments_id)->get('tbl_attachments_files')->result();
                if (!empty($uploadFileinfo)) {
                    foreach ($uploadFileinfo as $Fileinfo) {
                        remove_files($Fileinfo->file_name);
                    }
                }

                //save data into table.
                $this->items_model->_table_name = "tbl_attachments_files"; // table name
                $this->items_model->delete_multiple(array('attachments_id' => $v_files->attachments_id));
            }
            //save data into table.
            $this->items_model->_table_name = "tbl_attachments"; // table name
            $this->items_model->delete_multiple($mwhere);


            // deleted leads tasks and task comments , attachments,timer
            $leads_tasks = $this->db->where('leads_id', $id)->get('tbl_task')->result();
            if (!empty($leads_tasks)) {
                foreach ($leads_tasks as $v_taks) {

                    $all_comments_info = $this->db->where(array('module_field_id' => $v_taks->task_id, 'module' => 'tasks'))->get('tbl_task_comment')->result();
                    if (!empty($all_comments_info)) {
                        foreach ($all_comments_info as $comments_info) {
                            if (!empty($comments_info->comments_attachment)) {
                                $attachment = json_decode($comments_info->comments_attachment);
                                foreach ($attachment as $v_file) {
                                    remove_files($v_file->fileName);
                                }
                            }
                        }
                    }
                    //delete data into table.
                    $this->items_model->_table_name = "tbl_task_comment"; // table name
                    $this->items_model->delete_multiple(array('task_id' => $v_taks->task_id));

                    $this->items_model->_table_name = "tbl_attachments"; //table name
                    $this->items_model->_order_by = "task_id";
                    $files_info = $this->items_model->get_by(array('task_id' => $v_taks->task_id), FALSE);
                    if (!empty($files_info)) {
                        foreach ($files_info as $t_v_files) {
                            $uploadFileinfo = $this->db->where('attachments_id', $t_v_files->attachments_id)->get('tbl_attachments_files')->result();
                            if (!empty($uploadFileinfo)) {
                                foreach ($uploadFileinfo as $Fileinfo) {
                                    remove_files($Fileinfo->file_name);
                                }
                            }
                            $this->items_model->_table_name = "tbl_attachments_files"; //table name
                            $this->items_model->delete_multiple(array('attachments_id' => $t_v_files->attachments_id));
                        }
                    }
                    //delete into table.
                    $this->items_model->_table_name = "tbl_attachments"; // table name
                    $this->items_model->delete_multiple(array('task_id' => $v_taks->task_id));

                    //delete into table.
                    $this->items_model->_table_name = "tbl_tasks_timer"; // table name
                    $this->items_model->delete_multiple(array('task_id' => $v_taks->task_id));

                    $pin_info = $this->items_model->check_by(array('module_name' => 'tasks', 'module_id' => $v_taks->task_id), 'tbl_pinaction');
                    if (!empty($pin_info)) {
                        $this->items_model->_table_name = 'tbl_pinaction';
                        $this->items_model->delete_multiple(array('module_name' => 'tasks', 'module_id' => $v_taks->task_id));
                    }
                }
            }
            //save data into table.
            $this->items_model->_table_name = "tbl_task"; // table name
            $this->items_model->delete_multiple(array('leads_id' => $id));
            // get all proposal by leads id
            $proposal_info = $this->items_model->get_result(array('module' => 'leads', 'module_id' => $id), 'tbl_proposals');
            if (!empty($proposal_info)) {
                foreach ($proposal_info as $v_proposal) {
                    $this->items_model->_table_name = 'tbl_proposals_items';
                    $this->items_model->delete_multiple(array('proposals_id' => $v_proposal->proposals_id));

                    $this->items_model->_table_name = 'tbl_proposals';
                    $this->items_model->delete_multiple(array('proposals_id' => $v_proposal->proposals_id));
                }
            }
            $this->items_model->_table_name = 'tbl_reminders';
            $this->items_model->delete_multiple(array('module' => 'leads', 'module_id' => $id));

            $this->items_model->_table_name = 'tbl_pinaction';
            $this->items_model->delete_multiple(array('module_name' => 'leads', 'module_id' => $id));

            $this->items_model->_table_name = 'tbl_leads';
            $this->items_model->_primary_key = 'leads_id';
            $this->items_model->delete($id);

            $type = 'success';
            $message = lang('leads_deleted');
        } else {
            $type = 'error';
            $message = lang('there_in_no_value');
        }
        if (!empty($bulk)) {
            return (array("status" => $type, 'message' => $message));
        }
        echo json_encode(array("status" => $type, 'message' => $message));
        exit();
    }

    public function change_leads_status($lead_status_id)
    {
        if ($this->session->userdata('designations_id') == 158) {
            echo json_encode(array("status" => "error", "message" => "You only have view permission for leads."));
            exit();
        }
        $leads_id = $this->input->post('leads_id', true);
        foreach ($leads_id as $key => $id) {
            $data['index_no'] = $key + 1;
            //save data into table.
            $data['lead_status_id'] = $lead_status_id;
            $this->items_model->_table_name = 'tbl_leads';
            $this->items_model->_primary_key = 'leads_id';
            $this->items_model->save($data, $id);
        }
        $type = "success";
        $message = lang('update_leads');
        echo json_encode(array("status" => $type, "message" => $message));
        exit();
    }

    public function save_leads_notes($leads_id)
    {
        $data = $this->items_model->array_from_post(array('notes', 'contacted_indicator'));
        if ($data['contacted_indicator'] == 'touch_with_leads') {
            $data['last_contact'] = $this->input->post('last_contact', true);

            $ldata['last_contact'] = $data['last_contact'];
            $this->items_model->_table_name = 'tbl_leads';
            $this->items_model->_primary_key = 'leads_id';
            $this->items_model->save($ldata, $leads_id);
        }
        $data['leads_id'] = $leads_id;
        $data['user_id'] = my_id();
        //save data into table.
        $this->items_model->_table_name = 'tbl_leads_notes';
        $this->items_model->_primary_key = 'notes_id';
        $id = $this->items_model->save($data);

        // save into activities
        $activities = array(
            'user' => $this->session->userdata('user_id'),
            'module' => 'leads',
            'module_field_id' => $id,
            'activity' => 'activity_update_notes',
            'icon' => 'fa-folder-open-o',
            'link' => 'admin/leads/leads_details/' . $leads_id . '/notes',
            'value1' => $data['notes'],
        );
        // Update into tbl_project
        $this->items_model->_table_name = "tbl_activities"; //table name
        $this->items_model->_primary_key = "activities_id";
        $this->items_model->save($activities);

        $type = "success";
        $message = lang('update_notes');
        set_message($type, $message);
        redirect('admin/leads/leads_details/' . $leads_id . '/' . 'notes');
    }


    public function delete_notes($notes_id, $leads_id)
    {
        $notes_info = get_row('tbl_leads_notes', array('notes_id' => $notes_id));
        // save into activities
        $activities = array(
            'user' => $this->session->userdata('user_id'),
            'module' => 'leads',
            'module_field_id' => $leads_id,
            'activity' => 'leads_notes_deleted',
            'icon' => 'fa-folder-open-o',
            'link' => 'admin/leads/leads_details/' . $leads_id . '/notes',
            'value1' => $notes_info->notes,
        );
        // Update into tbl_project
        $this->items_model->_table_name = "tbl_activities"; //table name
        $this->items_model->_primary_key = "activities_id";
        $this->items_model->save($activities);

        $this->items_model->_table_name = 'tbl_leads_notes';
        $this->items_model->_primary_key = 'notes_id';
        $this->items_model->delete($notes_id);

        echo json_encode(array("status" => 'success', 'message' => lang('leads_notes_deleted')));
        exit();
    }


    public function save_form_data($row = null)
    {
        $form_id = $this->input->post('form_id', true);
        $formData = $this->input->post('formData', true);
        if (!empty($row)) {
            $data = $this->items_model->array_from_post(array('form_name', 'form_recaptcha', 'lead_status_id', 'language', 'lead_source_id', 'submit_btn_text', 'submit_btn_msg', 'allow_duplicate', 'notify_lead_imported'));
            if (empty($form_id)) {
                $data['form_key'] = app_generate_hash();
            }
            if ($data['allow_duplicate'] != 1) {
                $data['track_duplicate_field'] = $this->input->post('track_duplicate_field', true);
            }
            if (empty($data['form_recaptcha'])) {
                $data['form_recaptcha'] = '';
            }
            $permission = $this->input->post('permission', true);
            if (!empty($permission)) {
                if ($permission == 'everyone') {
                    $assigned = 'all';
                } else {
                    $assigned_to = $this->items_model->array_from_post(array('assigned_to'));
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
            $data['permission'] = $assigned;
        } else {
            // form data should be always sent to the request and never should be empty
            // this code is added to prevent losing the old form in case any errors
            if (isset($formData) || !isset($formData) && $formData) {
                // If user paste with styling eq from some editor word and the Codeigniter XSS feature remove and apply xss=remove, may break the json.
                $data['form_data'] = preg_replace('/=\\\\/m', "=''", $formData);
            }
        }
        $this->items_model->_table_name = 'tbl_lead_form';
        $this->items_model->_primary_key = 'lead_form_id';
        $id = $this->items_model->save($data, $form_id);
        if (!empty($row)) {
            set_message('success', lang('update_lead_form'));
            redirect('admin/leads/lead_form/' . $id);
        } else {
            if (!empty($id)) {
                echo json_encode([
                    'success' => true,
                    'message' => lang('update_lead_form'),
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                ]);
            }
            exit();
        }
    }

    public function all_lead_form()
    {
        $data['title'] = lang('all') . ' ' . lang('lead_form');
        $data['load_setting'] = 'admin/leads/all_lead_form';
        $can_do = can_do(161);
        if (!empty($can_do)) {
            $data['subview'] = $this->load->view('admin/settings/settings', $data, TRUE);
        } else {
            $data['subview'] = $this->load->view('admin/settings/not_found', $data, TRUE);
        }
        $this->load->view('admin/_layout_main', $data); //page load
    }

    public function leadFormList()
    {
        if ($this->input->is_ajax_request()) {
            $this->load->model('datatables');
            $this->datatables->table = 'tbl_lead_form';
            $main_column = array('lead_form_id', 'form_name', 'create_date', 'create_date');
            $action_array = array('lead_form_id');
            $result = array_merge($main_column, $action_array);
            $this->datatables->column_order = $result;
            $this->datatables->column_search = $result;
            $this->datatables->order = array('lead_form_id' => 'ASC');

            $where = array();


            $fetch_data = make_datatables();

            $data = array();

            $edited = can_action('161', 'edited');
            $deleted = can_action('161', 'deleted');
            foreach ($fetch_data as $_key => $v_leads) {
                $action = null;
                if (!empty($v_leads)) {

                    $sub_array = array();
                    if (!empty($deleted)) {
                        $sub_array[] = '<div class="checkbox c-checkbox" ><label class="needsclick"> <input value="' . $v_leads->lead_form_id . '" type="checkbox"><span class="fa fa-check"></span></label></div>';
                    }
                    $sub_array[] = $v_leads->lead_form_id;
                    $name = null;
                    $name .= '<a class="text-info" href="' . base_url() . 'admin/leads/lead_form/' . $v_leads->lead_form_id . '">' . $v_leads->form_name . '</a>';
                    $sub_array[] = $name;

                    $sub_array[] = total_rows('tbl_leads', array('from_form_id' => $v_leads->lead_form_id));
                    $sub_array[] = time_ago($v_leads->create_date);

                    if (!empty($edited)) {
                        $action .= btn_edit('admin/leads/lead_form/' . $v_leads->lead_form_id) . ' ';
                    }
                    if (!empty($deleted)) {
                        $action .= ajax_anchor(base_url("admin/leads/delete_lead_form/$v_leads->lead_form_id"), "<i class='btn btn-xs btn-danger fa fa-trash-o'></i>", array("class" => "", "title" => lang('delete'), "data-fade-out-on-success" => "#table_" . $_key)) . ' ';
                    }
                    $sub_array[] = $action;
                    $data[] = $sub_array;
                }
            }
            render_table_lead($data, $where);
        } else {
            redirect('admin/dashboard');
        }
    }

    public function lead_form($id = NULL)
    {
        $data['title'] = lang('lead_form');

        $created = can_action('128', 'created');
        $edited = can_action('128', 'edited');
        if (!empty($id)) {
            $data['form'] = get_row('tbl_lead_form', array('lead_form_id' => $id));
            if (!empty($data['form'])) {
                $data['title'] = $data['form']->form_name . ' - ' . lang('web_to_lead_form');
                $data['formData'] = $data['form']->form_data;
            }
        }

        $data['customFields'] = form_custom_fields(5);

        // get all leads status
        $status_info = $this->db->order_by('order_no', 'ASC')->get('tbl_lead_status')->result();
        if (!empty($status_info)) {
            foreach ($status_info as $v_status) {
                $data['status_info'][$v_status->lead_type][] = $v_status;
            }
        }
        $data['languages'] = $this->db->where('active', 1)->order_by('name', 'ASC')->get('tbl_languages')->result();

        $data['assign_user'] = $this->items_model->allowed_user('55');

        $db_fields = [];
        $fields = [
            'lead_name',
            'organization',
            'email',
            'phone',
            'mobile',
            'company_name',
            'contact_name',
            'address',
            'city',
            'state',
            'country',
            'zip',
            'notes',
            'website',
        ];


        $className = 'form-control';

        foreach ($fields as $f) {
            $_field_object = new stdClass();
            $type = 'text';
            $subtype = '';
            if ($f == 'email') {
                $subtype = 'email';
            } elseif ($f == 'notes' || $f == 'address') {
                $type = 'textarea';
            } elseif ($f == 'country') {
                $type = 'select';
            }

            $label = lang($f);
            $field_array = [
                'subtype' => $subtype,
                'type' => $type,
                'label' => $label,
                'className' => $className,
                'name' => $f,
            ];

            if ($f == 'country') {
                $field_array['values'] = [];

                $field_array['values'][] = [
                    'label' => '',
                    'value' => '',
                    'selected' => false,
                ];

                $countries = $this->db->get('tbl_countries')->result();
                foreach ($countries as $country) {
                    $selected = false;
                    if (config_item('company_country') == $country->value) {
                        $selected = true;
                    }
                    array_push($field_array['values'], [
                        'label' => $country->value,
                        'value' => $country->value,
                        'selected' => $selected,
                    ]);
                }
            }

            if ($f == 'lead_name') {
                $field_array['required'] = true;
            }

            $_field_object->label = $label;
            $_field_object->name = $f;
            $_field_object->fields = [];
            $_field_object->fields[] = $field_array;
            $db_fields[] = $_field_object;
        }
        $data['db_fields'] = $db_fields;
        //        $show_custom_fields = Leadcustom_form_Fields(5);

        $data['subview'] = $this->load->view('admin/leads/lead_form', $data, TRUE);
        $this->load->view('admin/_layout_main', $data); //page load
    }

    public function bulkLeadFormDelete()
    {
        $selected_id = $this->input->post('ids', true);
        if (!empty($selected_id)) {
            foreach ($selected_id as $id) {
                $result[] = $this->delete_lead_form($id, true);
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

    public function delete_lead_form($id, $bulk = null)
    {
        $deleted = can_action('161', 'deleted');
        if (!empty($deleted)) {
            $lead_form = $this->items_model->check_by(array('lead_form_id' => $id), 'tbl_lead_form');
            $activity = array(
                'user' => $this->session->userdata('user_id'),
                'module' => 'settings',
                'module_field_id' => $id,
                'activity' => ('activity_delete_a_lead_form'),
                'value1' => $lead_form->lead_form,
            );
            $this->items_model->_table_name = 'tbl_activities';
            $this->items_model->_primary_key = 'activities_id';
            $this->items_model->save($activity);

            $this->items_model->_table_name = 'tbl_lead_form';
            $this->items_model->_primary_key = 'lead_form_id';
            $this->items_model->delete($id);

            // messages for user
            $type = "success";
            $message = lang('lead_form_deleted');

            if (!empty($bulk)) {
                return (array("status" => $type, 'message' => $message));
            }
            // messages for user
            echo json_encode(array("status" => $type, 'message' => $message));
            exit();
        } else {
            echo json_encode(array("status" => 'error', 'message' => lang('there_in_no_value')));
            exit();
        }
    }



public function get_designations()
{
    ob_clean(); // clear any previous output
    header('Content-Type: text/html; charset=UTF-8');

    $departments_id = $this->input->post('departments_id');

    $designations = $this->db->where('departments_id', $departments_id)
                             ->get('tbl_designations')
                             ->result();

    echo '<option value="">Select Designation</option>';
    foreach ($designations as $des) {
        echo "<option value='{$des->designations_id}'>{$des->designations}</option>";
    }
    exit; // important
}


public function get_users_by_designation()
{
    $designations_id = $this->input->post('designations_id');
    $users = $this->db->where('designations_id', $designations_id)
                      ->get('tbl_account_details')
                      ->result();

    echo '<option value="">Select User</option>';
    foreach ($users as $user) {
        echo "<option value='$user->user_id'>$user->fullname</option>";
    }
}


// public function get_departments()
// {

// $designation_id     = $this->session->userdata('designations_id');

//     $this->db->select('departments_id, deptname');
//     $departments = $this->db->get('tbl_departments')->result();

//     $response = array();
//     foreach ($departments as $dept) {
//         $response[] = array(
//             'id' => $dept->departments_id,
//             'name' => $dept->deptname
//         );
//     }

//     echo json_encode($response);
//     exit;
// }


public function get_departments()
{
    $user_id = $this->session->userdata('user_id');

    // Check karo ki login user kisi department ka head hai ya nahi
    $this->db->select('departments_id, deptname');
    $this->db->where('department_head_id', $user_id);
    $department = $this->db->get('tbl_departments')->result();

    if (!empty($department)) {
        // User department head hai -> sirf uska department
        $departments = $department;
    } else {
        // User department head nahi hai -> sab departments
        $this->db->select('departments_id, deptname');
        $departments = $this->db->get('tbl_departments')->result();
    }

    $response = [];

    foreach ($departments as $dept) {
        $response[] = [
            'id'   => $dept->departments_id,
            'name' => $dept->deptname
        ];
    }

    echo json_encode($response);
    exit;
}

public function get_users_by_department()
{
    $department_id = $this->input->post('departments_id');
   // $department_id = 1 ;

    if ($department_id) {
        // Step 1: Get designation_ids from the department
        $designation_ids = $this->db->select('designations_id')
            ->from('tbl_designations')
            ->where('departments_id', $department_id)
            ->get()->result();

        $designation_ids_array = array_map(function($row) {
            return $row->designations_id;
        }, $designation_ids);

        if (!empty($designation_ids_array)) {
            // Step 2: Get users whose designation_id in those
            $users = $this->db->select('user_id, fullname')
                ->from('tbl_account_details')
                ->where_in('designations_id', $designation_ids_array)
                ->get()->result();
//print_r($users);
            $options = '<option value="">Select User</option>';
            foreach ($users as $user) {
                $options .= "<option value='{$user->user_id}'>{$user->fullname}</option>";
            }
            echo $options;
        } else {
            echo '<option value="">No Users Found</option>';
        }
    } else {
        echo '<option value="">No Users Found</option>';
    }
}




public function get_users_by_department_for_assign()
{
    $department_id = $this->input->post('departments_id');
   // $department_id = 1 ;

    if ($department_id) {
        // Step 1: Get designation_ids from the department
        $designation_ids = $this->db->select('designations_id')
            ->from('tbl_designations')
            ->where('departments_id', $department_id)
            ->get()->result();

        $designation_ids_array = array_map(function($row) {
            return $row->designations_id;
        }, $designation_ids);

        if (!empty($designation_ids_array)) {
            // Step 2: Get users whose designation_id in those
            $users = $this->db->select('user_id, fullname')
                ->from('tbl_account_details')
                ->where_in('designations_id', $designation_ids_array)
                ->get()->result();
//print_r($users);
            // $options = '<option value="">Select User</option>';
              $options = '<option value="15">Ravi tiwari</option>';
            foreach ($users as $user) {
                $options .= "<option value='{$user->user_id}'>{$user->fullname}</option>";
            }
          
            echo $options;
        } else {
            echo '<option value="">No Users Found</option>';
        }
    } else {
        echo '<option value="">No Users Found</option>';
    }
}



public function get_dpt()
{
  $department_id = 1;
if (!empty($department_id)) {
    $this->db->select('user_id');
    $this->db->from('tbl_account_details');
    $this->db->join('tbl_designations', 'tbl_designations.designations_id = tbl_account_details.designations_id');
    $this->db->where('tbl_designations.departments_id', $department_id);
    $user_result = $this->db->get()->result();
    
    if (!empty($user_result)) {
        $user_ids = array_column($user_result, 'user_id');

        // ✅ Filter leads where permission JSON contains any of these user IDs
       // $this->db->group_start();
        foreach ($user_ids as $user_id) {
           $filter =  $this->db->or_like('permission', '"' . $user_id . '"');
            print_r($filter);
        }
        //$this->db->group_end();
        
    } else {
        // No users in this department
        $this->db->where('1', 0); // Return no rows
    }
}

  
}



}