<?php

if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Employment_applications extends Admin_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('user_model');
        $this->load->helper('api_helper');
        ensure_application_form_table();

        // Enforce User module permission (Module ID 24)
        $can_view = can_action('24', 'view');
        $user_type = $this->session->userdata('user_type');
        if ($user_type != 1 && empty($can_view)) {
            set_message('error', lang('there_in_no_value'));
            redirect('admin/dashboard');
        }
    }

    /**
     * Build shared FROM/JOIN/WHERE clauses for filtered employee application queries.
     */
    private function _apply_application_list_filters($filters)
    {
        $this->db->from('tbl_users');
        $this->db->join('tbl_account_details', 'tbl_account_details.user_id = tbl_users.user_id', 'left');
        $this->db->join('tbl_designations', 'tbl_designations.designations_id = tbl_account_details.designations_id', 'left');
        $this->db->join('tbl_departments', 'tbl_departments.departments_id = tbl_designations.departments_id', 'left');
        $this->db->join('tbl_employee_application_form', 'tbl_employee_application_form.user_id = tbl_users.user_id', 'left');
        $this->db->where('tbl_users.role_id !=', 2); // Exclude clients

        $status = $filters['status'];
        if ($status === 'pending' || $status === 'submitted') {
            $this->db->where('tbl_employee_application_form.status', 'submitted');
        } elseif ($status === 'approved') {
            $this->db->where('tbl_employee_application_form.status', 'approved');
        } elseif ($status === 'rejected') {
            $this->db->where('tbl_employee_application_form.status', 'rejected');
        } elseif ($status === 'draft') {
            $this->db->where('tbl_employee_application_form.status', 'draft');
        } elseif ($status === 'not_submitted') {
            $this->db->where('tbl_employee_application_form.id IS NULL', null, false);
        }

        if (!empty($filters['department_id'])) {
            $this->db->where('tbl_departments.departments_id', (int)$filters['department_id']);
        }

        if (!empty($filters['designation_id'])) {
            $this->db->where('tbl_designations.designations_id', (int)$filters['designation_id']);
        }

        if ($filters['account_status'] === 'active') {
            $this->db->where('tbl_users.activated', 1);
        } elseif ($filters['account_status'] === 'inactive') {
            $this->db->where('tbl_users.activated', 0);
        }

        if ($filters['search'] !== '') {
            $q = $filters['search'];
            $this->db->group_start();
            $this->db->like('tbl_account_details.fullname', $q);
            $this->db->or_like('tbl_users.username', $q);
            $this->db->or_like('tbl_users.email', $q);
            $this->db->or_like('tbl_account_details.employment_id', $q);
            $this->db->or_like('tbl_account_details.mobile', $q);
            $this->db->or_like('tbl_designations.designations', $q);
            $this->db->or_like('tbl_departments.deptname', $q);
            $this->db->or_like('tbl_employee_application_form.aadhaar_no', $q);
            $this->db->or_like('tbl_employee_application_form.pan_no', $q);
            $this->db->group_end();
        }
    }

    /**
     * List all employee application forms with search, filters, and pagination
     */
    public function index($filter = 'all')
    {
        $data['title'] = 'Employee Application & KYC Forms';
        $data['active'] = 'employment_applications';

        $allowed_statuses = array('all', 'pending', 'submitted', 'approved', 'rejected', 'draft', 'not_submitted');
        $status_input = trim((string)$this->input->get('status', true));
        $effective_status = ($status_input !== '' && in_array($status_input, $allowed_statuses, true))
            ? $status_input
            : (in_array($filter, $allowed_statuses, true) ? $filter : 'all');
        if ($effective_status === 'submitted') {
            $effective_status = 'pending';
        }

        $per_page_input = (int)$this->input->get('per_page', true);
        $allowed_per_page = array(10, 25, 50, 100);
        $per_page = in_array($per_page_input, $allowed_per_page, true) ? $per_page_input : 25;

        $page = max(1, (int)$this->input->get('page', true));

        $filters = array(
            'status'         => $effective_status,
            'search'         => trim((string)$this->input->get('search', true)),
            'department_id'  => (int)$this->input->get('department_id', true),
            'designation_id' => (int)$this->input->get('designation_id', true),
            'account_status' => trim((string)$this->input->get('account_status', true)) ?: 'all',
        );
        if (!in_array($filters['account_status'], array('all', 'active', 'inactive'), true)) {
            $filters['account_status'] = 'all';
        }

        // Count total filtered rows before slicing page
        $this->_apply_application_list_filters($filters);
        $total_filtered = (int)$this->db->count_all_results();

        $total_pages = max(1, (int)ceil($total_filtered / $per_page));
        if ($page > $total_pages) {
            $page = $total_pages;
        }
        $offset = ($page - 1) * $per_page;

        // Fetch paginated slice
        $this->db->select('tbl_users.user_id, tbl_users.username, tbl_users.email, tbl_users.activated, tbl_users.role_id');
        $this->db->select('tbl_account_details.fullname, tbl_account_details.employment_id, tbl_account_details.joining_date, tbl_account_details.mobile, tbl_account_details.avatar');
        $this->db->select('tbl_designations.designations');
        $this->db->select('tbl_departments.deptname');
        $this->db->select('tbl_employee_application_form.id as app_id, tbl_employee_application_form.status as app_status, tbl_employee_application_form.aadhaar_no, tbl_employee_application_form.pan_no, tbl_employee_application_form.total_experience_years, tbl_employee_application_form.created_at as app_created_at, tbl_employee_application_form.updated_at as app_updated_at, tbl_employee_application_form.approved_at, tbl_employee_application_form.rejection_reason');
        $this->_apply_application_list_filters($filters);
        $this->db->order_by('tbl_employee_application_form.updated_at', 'DESC');
        $this->db->order_by('tbl_users.activated', 'DESC');
        $this->db->order_by('tbl_account_details.fullname', 'ASC');
        $this->db->order_by('tbl_users.user_id', 'DESC');
        $this->db->limit($per_page, $offset);
        $data['all_employees'] = $this->db->get()->result();

        // Filter dropdown options
        $data['departments'] = $this->db
            ->select('departments_id, deptname')
            ->order_by('deptname', 'ASC')
            ->get('tbl_departments')
            ->result();

        $data['designations'] = $this->db
            ->select('tbl_designations.designations_id, tbl_designations.designations, tbl_designations.departments_id, tbl_departments.deptname')
            ->from('tbl_designations')
            ->join('tbl_departments', 'tbl_departments.departments_id = tbl_designations.departments_id', 'left')
            ->order_by('tbl_designations.designations', 'ASC')
            ->get()
            ->result();

        // Count statistics
        $data['count_all'] = $this->db->where('role_id !=', 2)->count_all_results('tbl_users');
        $data['count_pending'] = $this->db->where('status', 'submitted')->count_all_results('tbl_employee_application_form');
        $data['count_approved'] = $this->db->where('status', 'approved')->count_all_results('tbl_employee_application_form');
        $data['count_rejected'] = $this->db->where('status', 'rejected')->count_all_results('tbl_employee_application_form');
        $data['count_draft'] = $this->db->where('status', 'draft')->count_all_results('tbl_employee_application_form');
        $data['count_not_submitted'] = (int)$this->db
            ->from('tbl_users')
            ->join('tbl_employee_application_form', 'tbl_employee_application_form.user_id = tbl_users.user_id', 'left')
            ->where('tbl_users.role_id !=', 2)
            ->where('tbl_employee_application_form.id IS NULL', null, false)
            ->count_all_results();

        $data['filter'] = $effective_status;
        $data['filters'] = $filters;
        $data['pagination'] = array(
            'page'           => $page,
            'per_page'       => $per_page,
            'total_filtered' => $total_filtered,
            'total_pages'    => $total_pages,
            'offset'         => $offset,
            'showing_from'   => $total_filtered > 0 ? ($offset + 1) : 0,
            'showing_to'     => min($total_filtered, $offset + count($data['all_employees'])),
        );

        $data['subview'] = $this->load->view('admin/user/employment_applications_list', $data, true);
        $this->load->view('admin/_layout_main', $data);
    }

    /**
     * View full High Creation application form for an employee
     */
    public function view($user_id)
    {
        $user_id = (int)$user_id;
        $data['title'] = 'View Employment Application Form';
        $data['user_id'] = $user_id;

        $data['user_info'] = $this->db->where('user_id', $user_id)->get('tbl_users')->row();
        $data['profile_info'] = $this->db->where('user_id', $user_id)->get('tbl_account_details')->row();
        $data['form_info'] = $this->db->where('user_id', $user_id)->get('tbl_employee_application_form')->row();

        // Parse JSON lists
        $raw_edu = [];
        $data['ref_list'] = [];
        $data['fam_list'] = [];
        $data['exp_list'] = [];

        if (!empty($data['form_info'])) {
            if (!empty($data['form_info']->educational_qualifications)) {
                $raw_edu = json_decode($data['form_info']->educational_qualifications, true) ?: [];
            }
            if (!empty($data['form_info']->professional_references)) {
                $data['ref_list'] = json_decode($data['form_info']->professional_references, true) ?: [];
            }
            if (!empty($data['form_info']->family_details)) {
                $data['fam_list'] = json_decode($data['form_info']->family_details, true) ?: [];
            }
            if (!empty($data['form_info']->work_experience)) {
                $data['exp_list'] = json_decode($data['form_info']->work_experience, true) ?: [];
            }
        }
        $data['edu_list'] = normalize_employment_education_rows($raw_edu);
        $bank_row = $this->db->where('user_id', $user_id)->order_by('employee_bank_id', 'ASC')->get('tbl_employee_bank')->row();
        $data['bank_details'] = resolve_employment_bank_details(
            $data['form_info'],
            $bank_row,
            $data['profile_info']->fullname ?? ($data['user_info']->username ?? '')
        );

        $data['subview'] = $this->load->view('admin/user/view_employment_application', $data, true);
        $this->load->view('admin/_layout_main', $data);
    }

    /**
     * Edit / Fill application form from admin side
     */
    public function edit($user_id)
    {
        $user_id = (int)$user_id;
        $data['title'] = 'Edit Employment Application Form';
        $data['user_id'] = $user_id;

        $data['user_info'] = $this->db->where('user_id', $user_id)->get('tbl_users')->row();
        $data['profile_info'] = $this->db->where('user_id', $user_id)->get('tbl_account_details')->row();
        $data['form_info'] = $this->db->where('user_id', $user_id)->get('tbl_employee_application_form')->row();

        // Parse JSON lists
        $raw_edu = [];
        $data['ref_list'] = [];
        $data['fam_list'] = [];
        $data['exp_list'] = [];

        if (!empty($data['form_info'])) {
            if (!empty($data['form_info']->educational_qualifications)) {
                $raw_edu = json_decode($data['form_info']->educational_qualifications, true) ?: [];
            }
            if (!empty($data['form_info']->professional_references)) {
                $data['ref_list'] = json_decode($data['form_info']->professional_references, true) ?: [];
            }
            if (!empty($data['form_info']->family_details)) {
                $data['fam_list'] = json_decode($data['form_info']->family_details, true) ?: [];
            }
            if (!empty($data['form_info']->work_experience)) {
                $data['exp_list'] = json_decode($data['form_info']->work_experience, true) ?: [];
            }
        }
        $data['edu_list'] = normalize_employment_education_rows($raw_edu);
        $bank_row = $this->db->where('user_id', $user_id)->order_by('employee_bank_id', 'ASC')->get('tbl_employee_bank')->row();
        $data['bank_details'] = resolve_employment_bank_details(
            $data['form_info'],
            $bank_row,
            $data['profile_info']->fullname ?? ($data['user_info']->username ?? '')
        );

        $data['office_places'] = $this->get_company_office_places();
        $data['subview'] = $this->load->view('admin/user/edit_employment_application', $data, true);
        $this->load->view('admin/_layout_main', $data);
    }

    /**
     * Build ordered list of company office names & addresses for declaration place dropdown
     */
    private function get_company_office_places()
    {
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

        return $office_places;
    }

    /**
     * Save application form by Admin
     */
    public function save()
    {
        $user_id = (int)$this->input->post('user_id', true);
        if (empty($user_id)) {
            set_message('error', 'Invalid User ID');
            redirect('admin/employment_applications');
        }

        $existing = $this->db->where('user_id', $user_id)->get('tbl_employee_application_form')->row();

        $upload_dir = 'uploads/employee_kyc/';
        if (!is_dir(FCPATH . $upload_dir)) {
            @mkdir(FCPATH . $upload_dir, 0777, true);
        }

        $doc_fields = ['photograph', 'aadhaar_card_doc', 'pan_card_doc', 'driving_license_doc', 'signature_doc', 'bank_passbook_doc'];
        $doc_paths = [];
        foreach ($doc_fields as $fld) {
            $doc_paths[$fld] = !empty($existing->{$fld}) ? $existing->{$fld} : '';
            if (!empty($_FILES[$fld]['name'])) {
                $ext = pathinfo($_FILES[$fld]['name'], PATHINFO_EXTENSION);
                $file_name = 'kyc_' . $fld . '_' . $user_id . '_' . time() . '.' . $ext;
                $target = FCPATH . $upload_dir . $file_name;
                if (move_uploaded_file($_FILES[$fld]['tmp_name'], $target)) {
                    $doc_paths[$fld] = $upload_dir . $file_name;
                }
            }
        }
        $photograph_path = $doc_paths['photograph'];

        // Education array (always preserves mandatory 10th & 12th rows first + additional rows)
        $edu_raw_post = [];
        $levels = $this->input->post('edu_level', true) ?: [];
        $inst = $this->input->post('edu_institution', true) ?: [];
        $from = $this->input->post('edu_from', true) ?: [];
        $to = $this->input->post('edu_to', true) ?: [];
        $div = $this->input->post('edu_div', true) ?: [];
        $pct = $this->input->post('edu_percentage', true) ?: [];
        $subj = $this->input->post('edu_subjects', true) ?: [];
        $dist = $this->input->post('edu_distinctions', true) ?: [];

        foreach ($inst as $k => $in_val) {
            $lvl_val = trim((string)($levels[$k] ?? ''));
            $norm_lvl = strtolower(preg_replace('/\s+/', '', $lvl_val));
            $is_mand = in_array($norm_lvl, ['10th', '12th'], true);
            $inst_trimmed = trim((string)$in_val);
            if ($is_mand || $inst_trimmed !== '' || trim((string)($from[$k] ?? '')) !== '' || trim((string)($to[$k] ?? '')) !== '' || trim((string)($pct[$k] ?? '')) !== '') {
                $edu_raw_post[] = [
                    'level'        => $lvl_val !== '' ? $lvl_val : 'Other / Higher',
                    'institution'  => $inst_trimmed,
                    'from_year'    => trim((string)($from[$k] ?? '')),
                    'to_year'      => trim((string)($to[$k] ?? '')),
                    'div_grade'    => trim((string)($div[$k] ?? '')),
                    'percentage'   => trim((string)($pct[$k] ?? '')),
                    'subjects'     => trim((string)($subj[$k] ?? '')),
                    'distinctions' => trim((string)($dist[$k] ?? '')),
                ];
            }
        }
        $edu_arr = normalize_employment_education_rows($edu_raw_post);

        // References array
        $ref_arr = [];
        $ref_name = $this->input->post('ref_name', true) ?: [];
        $ref_desig = $this->input->post('ref_designation', true) ?: [];
        $ref_cont = $this->input->post('ref_contact', true) ?: [];

        foreach ($ref_name as $rk => $r_val) {
            if (!empty(trim($r_val))) {
                $ref_arr[] = [
                    'name'                    => trim($r_val),
                    'designation_or_relation' => $ref_desig[$rk] ?? '',
                    'contact_no'              => $ref_cont[$rk] ?? ''
                ];
            }
        }

        // Family array
        $fam_arr = [];
        $fam_name = $this->input->post('fam_name', true) ?: [];
        $fam_rel = $this->input->post('fam_relation', true) ?: [];
        $fam_occ = $this->input->post('fam_occupation', true) ?: [];
        $fam_dob = $this->input->post('fam_dob', true) ?: [];

        foreach ($fam_name as $fk => $f_val) {
            if (!empty(trim($f_val))) {
                $fam_arr[] = [
                    'serial_no'  => $fk + 1,
                    'name'       => trim($f_val),
                    'relation'   => $fam_rel[$fk] ?? '',
                    'occupation' => $fam_occ[$fk] ?? '',
                    'dob'        => $fam_dob[$fk] ?? ''
                ];
            }
        }

        // Work experience array
        $exp_arr = [];
        $exp_comp = $this->input->post('exp_company', true) ?: [];
        $exp_from = $this->input->post('exp_from', true) ?: [];
        $exp_to = $this->input->post('exp_to', true) ?: [];
        $exp_pos = $this->input->post('exp_position', true) ?: [];
        $exp_ctc = $this->input->post('exp_ctc', true) ?: [];

        foreach ($exp_comp as $ek => $e_val) {
            if (!empty(trim($e_val))) {
                $exp_arr[] = [
                    'company_name'    => trim($e_val),
                    'from_date'       => $exp_from[$ek] ?? '',
                    'to_date'         => $exp_to[$ek] ?? '',
                    'position_nature' => $exp_pos[$ek] ?? '',
                    'ctc'             => $exp_ctc[$ek] ?? ''
                ];
            }
        }

        $status = $this->input->post('status', true) ?: 'approved';

        if (!in_array($status, ['draft', 'rejected'], true)) {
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
                set_message('error', '10th and 12th Educational Qualifications (School/Board, From Year, To Year, and % Age or Div/Grade) are mandatory.');
                redirect('admin/employment_applications/edit/' . $user_id);
                return;
            }
        }

        $bank_name               = trim((string)$this->input->post('bank_name', true));
        $bank_branch_name        = trim((string)$this->input->post('bank_branch_name', true));
        $bank_account_holder     = trim((string)$this->input->post('bank_account_holder_name', true));
        $bank_account_number     = trim((string)$this->input->post('bank_account_number', true));
        $bank_ifsc_code          = strtoupper(trim((string)$this->input->post('bank_ifsc_code', true)));
        $bank_account_type       = trim((string)$this->input->post('bank_account_type', true)) ?: 'Savings';

        $fresher_exp_post = $this->input->post('fresher_experience', true);
        $total_exp_post   = $this->input->post('total_experience_years', true);
        $dom_post         = $this->input->post('date_of_marriage', true);
        $spouse_post      = $this->input->post('spouse_name', true);
        $hw_post          = $this->input->post('height_weight', true);

        $present_address  = trim((string)$this->input->post('present_address', true));
        $present_area     = trim((string)$this->input->post('present_area', true));
        $present_city     = trim((string)$this->input->post('present_city', true));
        $present_pincode  = trim((string)$this->input->post('present_pincode', true));
        $present_state    = trim((string)$this->input->post('present_state', true));
        $permanent_address = trim((string)$this->input->post('permanent_address', true));
        $permanent_area    = trim((string)$this->input->post('permanent_area', true));
        $permanent_city    = trim((string)$this->input->post('permanent_city', true));
        $permanent_pincode = trim((string)$this->input->post('permanent_pincode', true));
        $permanent_state   = trim((string)$this->input->post('permanent_state', true));

        $fresher_exp_val = ($fresher_exp_post !== null) ? ($fresher_exp_post ?: 'Fresher') : ($existing->fresher_experience ?? 'Fresher');
        $is_fresher_submit = ($fresher_exp_val === 'Fresher');

        $save_data = [
            'user_id'                   => $user_id,
            'father_mob_no'             => $this->input->post('father_mob_no', true),
            'fresher_experience'        => $fresher_exp_val,
            'total_experience_years'    => $is_fresher_submit ? '' : (($total_exp_post !== null) ? $total_exp_post : ($existing->total_experience_years ?? '')),
            'last_salary'               => $is_fresher_submit ? '' : (string)$this->input->post('last_salary', true),
            'present_salary'            => trim((string)$this->input->post('present_salary', true)),
            'aadhaar_no'                => $this->input->post('aadhaar_no', true),
            'pan_no'                    => $this->input->post('pan_no', true),
            'date_of_marriage'          => ($dom_post !== null) ? ($dom_post ?: null) : ($existing->date_of_marriage ?? null),
            'spouse_name'               => ($spouse_post !== null) ? $spouse_post : ($existing->spouse_name ?? ''),
            'blood_group'               => $this->input->post('blood_group', true),
            'height_weight'             => ($hw_post !== null) ? $hw_post : ($existing->height_weight ?? ''),
            'present_address'           => $present_address,
            'present_area'              => $present_area,
            'present_city'              => $present_city,
            'present_pincode'           => $present_pincode,
            'present_state'             => $present_state,
            'present_contact_no'        => $this->input->post('present_contact_no', true),
            'permanent_address'         => $permanent_address,
            'permanent_area'            => $permanent_area,
            'permanent_city'            => $permanent_city,
            'permanent_pincode'         => $permanent_pincode,
            'permanent_state'           => $permanent_state,
            'permanent_contact_no'      => $this->input->post('permanent_contact_no', true),
            'relative_friend_in_company'=> $this->input->post('relative_friend_in_company', true),
            'previously_applied'        => $this->input->post('previously_applied', true),
            'photograph'                => $doc_paths['photograph'],
            'aadhaar_card_doc'          => $doc_paths['aadhaar_card_doc'],
            'pan_card_doc'              => $doc_paths['pan_card_doc'],
            'driving_license_doc'       => $doc_paths['driving_license_doc'],
            'signature_doc'             => $doc_paths['signature_doc'],
            'bank_name'                 => $bank_name,
            'bank_branch_name'          => $bank_branch_name,
            'bank_account_holder_name'  => $bank_account_holder,
            'bank_account_number'       => $bank_account_number,
            'bank_ifsc_code'            => $bank_ifsc_code,
            'bank_account_type'         => $bank_account_type,
            'bank_passbook_doc'         => $doc_paths['bank_passbook_doc'],
            'educational_qualifications'=> json_encode($edu_arr),
            'professional_references'   => json_encode($ref_arr),
            'family_details'            => json_encode($fam_arr),
            'work_experience'           => json_encode($exp_arr),
            'declaration_date'          => $this->input->post('declaration_date', true) ?: date('Y-m-d'),
            'declaration_place'         => trim((string)$this->input->post('declaration_place', true)) ?: ($this->get_company_office_places()[0] ?? 'Noida'),
            'status'                    => $status,
            'updated_at'                => date('Y-m-d H:i:s')
        ];

        if ($status === 'approved') {
            $save_data['approved_by'] = $this->session->userdata('user_id');
            $save_data['approved_at'] = date('Y-m-d H:i:s');
        }

        if (empty($existing)) {
            $save_data['created_at'] = date('Y-m-d H:i:s');
            $this->db->insert('tbl_employee_application_form', $save_data);
        } else {
            $this->db->where('user_id', $user_id)->update('tbl_employee_application_form', $save_data);
        }

        // Sync core fields to tbl_account_details
        $acc_updates = [];
        $father = $this->input->post('father_name', true);
        if (!empty($father)) $acc_updates['father_name'] = $father;
        $dob = $this->input->post('date_of_birth', true);
        if (!empty($dob)) $acc_updates['date_of_birth'] = $dob;
        $gender = $this->input->post('gender', true);
        if (!empty($gender)) $acc_updates['gender'] = $gender;
        $marital = $this->input->post('marital_status', true);
        if (!empty($marital)) $acc_updates['maratial_status'] = $marital;
        $pres_parts = array_filter([$present_address, $present_area, $present_city, $present_state], function ($v) {
            return $v !== '';
        });
        $full_present_addr = implode(', ', $pres_parts);
        if ($present_pincode !== '') {
            $full_present_addr .= ($full_present_addr !== '' ? ' - ' : '') . $present_pincode;
        }
        if (!empty($full_present_addr)) $acc_updates['present_address'] = $full_present_addr;
        $mobile = $this->input->post('candidate_mobile', true);
        if (!empty($mobile)) $acc_updates['mobile'] = $mobile;
        if (!empty($photograph_path)) $acc_updates['avatar'] = $photograph_path;

        if (!empty($acc_updates)) {
            $this->db->where('user_id', $user_id)->update('tbl_account_details', $acc_updates);
        }

        sync_employment_bank_to_tbl_employee_bank(
            $user_id,
            $bank_name,
            $bank_branch_name,
            $bank_account_holder,
            $bank_account_number,
            $bank_ifsc_code,
            $bank_account_type
        );

        set_message('success', 'Employment Application form saved successfully!');
        redirect('admin/employment_applications/view/' . $user_id);
    }

    /**
     * Quick approve an application form
     */
    public function approve($user_id)
    {
        $user_id = (int)$user_id;
        $form = $this->db->where('user_id', $user_id)->get('tbl_employee_application_form')->row();

        if (empty($form)) {
            set_message('error', 'No application form found for this employee to approve.');
            redirect('admin/employment_applications');
        }

        $this->db->where('user_id', $user_id)->update('tbl_employee_application_form', [
            'status'           => 'approved',
            'rejection_reason' => null,
            'approved_by'      => $this->session->userdata('user_id'),
            'approved_at'      => date('Y-m-d H:i:s'),
            'updated_at'       => date('Y-m-d H:i:s')
        ]);

        // Sync core fields to account details
        $acc_updates = [];
        if (!empty($form->present_address)) $acc_updates['present_address'] = $form->present_address;
        if (!empty($form->photograph)) $acc_updates['avatar'] = $form->photograph;
        if (!empty($acc_updates)) {
            $this->db->where('user_id', $user_id)->update('tbl_account_details', $acc_updates);
        }

        sync_employment_bank_to_tbl_employee_bank(
            $user_id,
            $form->bank_name ?? '',
            $form->bank_branch_name ?? '',
            $form->bank_account_holder_name ?? '',
            $form->bank_account_number ?? '',
            $form->bank_ifsc_code ?? '',
            $form->bank_account_type ?? 'Savings'
        );

        set_message('success', 'Employment Application & KYC has been VERIFIED and APPROVED successfully.');
        $ref = $this->input->server('HTTP_REFERER');
        if ($ref) {
            redirect($ref);
        } else {
            redirect('admin/employment_applications/view/' . $user_id);
        }
    }

    /**
     * Reject application with reason
     */
    public function reject($user_id)
    {
        $user_id = (int)$user_id;
        $reason = $this->input->post('rejection_reason', true);

        if (empty(trim($reason))) {
            $reason = 'Details incomplete or documentation unclear. Please review and re-submit.';
        }

        $this->db->where('user_id', $user_id)->update('tbl_employee_application_form', [
            'status'           => 'rejected',
            'rejection_reason' => $reason,
            'approved_by'      => null,
            'approved_at'      => null,
            'updated_at'       => date('Y-m-d H:i:s')
        ]);

        set_message('error', 'Employment Application has been REJECTED. Employee will see feedback to correct and re-submit.');
        $ref = $this->input->server('HTTP_REFERER');
        if ($ref) {
            redirect($ref);
        } else {
            redirect('admin/employment_applications/view/' . $user_id);
        }
    }
}
