<?php

if (!defined('BASEPATH'))
    exit('No direct script access allowed');

class Report extends Admin_Controller
{
    
    public function __construct()
    {
        parent::__construct();
        $this->load->model('report_model');
        $this->load->model('invoice_model');
        $this->load->model('estimates_model');
        $this->load->model('proposal_model');
        
        $this->load->helper('ckeditor');
        $this->data['ckeditor'] = array(
            'id' => 'ck_editor',
            'path' => 'asset/js/ckeditor',
            'config' => array(
                'toolbar' => "Full",
                'width' => "99.8%",
                'height' => "400px"
            )
        );
    }
    
    public function account_statement()
    {
        $data['title'] = lang('account_statement');
        $data['account_id'] = $this->input->post('account_id', TRUE);
        if (!empty($data['account_id'])) {
            $data['report'] = TRUE;
            $data['start_date'] = $this->input->post('start_date', TRUE);
            $data['end_date'] = $this->input->post('end_date', TRUE);
            $data['transaction_type'] = $this->input->post('transaction_type', TRUE);
            $data['all_transaction_info'] = $this->get_account_statement($data['account_id'], $data['start_date'], $data['end_date'], $data['transaction_type']);
        }
        $data['subview'] = $this->load->view('admin/report/account_statement', $data, TRUE);
        $this->load->view('admin/_layout_main', $data); //page load
    }
    
    public function incomeList($id = null, $type = null)
    {
        if ($this->input->is_ajax_request()) {
            $this->load->model('datatables');
            $this->load->model('transactions_model');
            $this->datatables->table = 'tbl_transactions';
            $this->datatables->join_table = array('tbl_accounts', 'tbl_client');
            $this->datatables->join_where = array('tbl_accounts.account_id=tbl_transactions.account_id', 'tbl_transactions.paid_by=tbl_client.client_id');
            $this->datatables->column_order = array('tbl_transactions.name', 'tbl_accounts.account_name', 'date', 'notes', 'category_id', 'tbl_client.name', 'debit', 'credit', 'amount', 'reference', 'total_balance');
            $this->datatables->column_search = array('tbl_transactions.name', 'tbl_accounts.account_name', 'date', 'notes', 'category_id', 'tbl_client.name', 'debit', 'credit', 'amount', 'reference', 'total_balance');
            $this->datatables->order = array('transactions_id' => 'desc');
            // get all invoice
            $fetch_data = $this->datatables->get_deposit($id, $type);
            
            $data = array();
            
            $edited = can_action('30', 'edited');
            $deleted = can_action('30', 'deleted');
            foreach ($fetch_data as $_key => $v_deposit) {
                $action = null;
                $can_edit = $this->transactions_model->can_action('tbl_transactions', 'edit', array('transactions_id' => $v_deposit->transactions_id));
                $can_delete = $this->transactions_model->can_action('tbl_transactions', 'delete', array('transactions_id' => $v_deposit->transactions_id));
                $account_info = $this->transactions_model->check_by(array('account_id' => $v_deposit->account_id), 'tbl_accounts');
                
                $sub_array = array();
                $name = null;
                $name .= '<a data-toggle="modal" data-target="#myModal" class="text-info" href="' . base_url() . 'admin/transactions/view_expense/' . $v_deposit->transactions_id . '">' . display_date($v_deposit->date) . '</a>';
                $sub_array[] = $name;
                
                $sub_array[] = (!empty($account_info->account_name) ? $account_info->account_name : '-');
                
                $sub_array[] = $v_deposit->notes;
                
                $sub_array[] = display_money($v_deposit->amount, default_currency());
                $sub_array[] = display_money($v_deposit->credit, default_currency());
                $sub_array[] = display_money($v_deposit->debit, default_currency());
                $sub_array[] = display_money($v_deposit->total_balance, default_currency());
                
                $action .= '<a class="btn btn-info btn-xs" data-toggle="modal" data-target="#myModal" class="text-info" href="' . base_url() . 'admin/transactions/view_expense/' . $v_deposit->transactions_id . '"><span class="fa fa-list-alt"></span></a>' . ' ';
                if (!empty($can_edit) && !empty($edited)) {
                    $action .= btn_edit('admin/transactions/create_deposit/' . $v_deposit->transactions_id) . ' ';
                }
                if (!empty($can_delete) && !empty($deleted)) {
                    $action .= ajax_anchor(base_url("admin/transactions/delete_deposit/$v_deposit->transactions_id"), "<i class='btn btn-xs btn-danger fa fa-trash-o'></i>", array("class" => "", "title" => lang('delete'), "data-fade-out-on-success" => "#table_" . $_key)) . ' ';
                }
                $sub_array[] = $action;
                $data[] = $sub_array;
            }
            render_table($data, array('type' => 'Income'));
        } else {
            redirect('admin/dashboard');
        }
    }
    
    public function expenseList($id = null, $type = null)
    {
        if ($this->input->is_ajax_request()) {
            $this->load->model('datatables');
            $this->datatables->table = 'tbl_transactions';
            $this->datatables->join_table = array('tbl_accounts', 'tbl_client');
            $this->datatables->join_where = array('tbl_accounts.account_id=tbl_transactions.account_id', 'tbl_transactions.paid_by=tbl_client.client_id');
            $this->datatables->column_order = array('tbl_transactions.name', 'tbl_accounts.account_name', 'date', 'notes', 'category_id', 'tbl_client.name', 'debit', 'credit', 'amount', 'reference', 'total_balance');
            $this->datatables->column_search = array('tbl_transactions.name', 'tbl_accounts.account_name', 'date', 'notes', 'category_id', 'tbl_client.name', 'debit', 'credit', 'amount', 'reference', 'total_balance');
            $this->datatables->order = array('transactions_id' => 'desc');
            // get all invoice
            $this->load->model('transactions_model');
            $fetch_data = $this->datatables->get_expense($id, $type);
            
            $data = array();
            
            $edited = can_action('30', 'edited');
            $deleted = can_action('30', 'deleted');
            foreach ($fetch_data as $_key => $v_expense) {
                $action = null;
                $can_edit = $this->transactions_model->can_action('tbl_transactions', 'edit', array('transactions_id' => $v_expense->transactions_id));
                $can_delete = $this->transactions_model->can_action('tbl_transactions', 'delete', array('transactions_id' => $v_expense->transactions_id));
                $account_info = $this->transactions_model->check_by(array('account_id' => $v_expense->account_id), 'tbl_accounts');
                
                $sub_array = array();
                
                $date = null;
                $date .= '<a class="text-info" href="' . base_url() . 'admin/transactions/view_expense/' . $v_expense->transactions_id . '">' . strftime(config_item('date_format'), strtotime($v_expense->date)) . '</a>';
                $sub_array[] = $date;
                
                $sub_array[] = (!empty($account_info->account_name) ? $account_info->account_name : '-');
                $sub_array[] = $v_expense->notes;
                $sub_array[] = display_money($v_expense->amount, default_currency());
                $sub_array[] = display_money($v_expense->credit, default_currency());
                $sub_array[] = display_money($v_expense->debit, default_currency());
                $sub_array[] = display_money($v_expense->total_balance, default_currency());
                
                $action .= '<a class="btn btn-info btn-xs" class="text-info" href="' . base_url() . 'admin/transactions/view_expense/' . $v_expense->transactions_id . '"><span class="fa fa-list-alt"></span></a>' . ' ';
                if (!empty($can_edit) && !empty($edited)) {
                    $action .= btn_edit('admin/transactions/create_expense/' . $v_expense->transactions_id) . ' ';
                }
                if (!empty($can_delete) && !empty($deleted)) {
                    $action .= ajax_anchor(base_url("admin/transactions/delete_expense/$v_expense->transactions_id"), "<i class='btn btn-xs btn-danger fa fa-trash-o'></i>", array("class" => "", "title" => lang('delete'), "data-fade-out-on-success" => "#table_" . $_key)) . ' ';
                }
                $sub_array[] = $action;
                $data[] = $sub_array;
            }
            
            render_table($data, array('type' => 'Expense'));
        } else {
            redirect('admin/dashboard');
        }
    }
    
    function get_account_statement($account_id, $start_date, $end_date, $transaction_type)
    {
        if ($transaction_type == 'all_transactions') {
            $where = array('account_id' => $account_id, 'date >=' => $start_date, 'date <=' => $end_date);
        } elseif ($transaction_type == 'debit') {
            $where = array('account_id' => $account_id, 'date >=' => $start_date, 'date <=' => $end_date, 'credit' => $transaction_type);
        } else {
            $where = array('account_id' => $account_id, 'date >=' => $start_date, 'date <=' => $end_date, 'debit' => $transaction_type);
        }
        $this->report_model->_table_name = "tbl_transactions"; //table name
        $this->report_model->_order_by = "transactions_id";
        return $this->report_model->get_by($where, FALSE);
    }
    
    public function account_statement_pdf($account_id, $start_date, $end_date, $transaction_type)
    {
        
        $data['all_transaction_info'] = $this->get_account_statement($account_id, $start_date, $end_date, $transaction_type);
        $data['title'] = lang('account_statement');
        $this->load->helper('dompdf');
        $viewfile = $this->load->view('admin/report/account_statement_pdf', $data, TRUE);
        pdf_create($viewfile, slug_it(lang('account_statement') . ' From:' . $start_date . ' To:' . $end_date));
    }
    
    public function income_report()
    {
        $data['title'] = lang('income_report');
        $data['transactions_report'] = $this->get_transactions_report();
        $data['subview'] = $this->load->view('admin/report/income_report', $data, TRUE);
        $this->load->view('admin/_layout_main', $data); //page load
    }
    
    public function income_report_pdf()
    {
        $data['title'] = lang('income_report');
        $this->load->helper('dompdf');
        $viewfile = $this->load->view('admin/report/income_report_pdf', $data, TRUE);
        pdf_create($viewfile, slug_it(lang('income_report')));
    }
    
    public function get_transactions_report()
    { // this function is to create get monthy recap report
        $m = date('n');
        $year = date('Y');
        $num = cal_days_in_month(CAL_GREGORIAN, $m, $year);
        for ($i = 1; $i <= $num; $i++) {
            if ($m >= 1 && $m <= 9) { // if i<=9 concate with Mysql.becuase on Mysql query fast in two digit like 01.
                $date = $year . "-" . '0' . $m;
            } else {
                $date = $year . "-" . $m;
            }
            $date = $date . '-' . $i;
            $transaction_report[$i] = $this->db->where('date', $date)->order_by('transactions_id', 'DESC')->get('tbl_transactions')->result();
        }
        return $transaction_report; // return the result
    }
    
    public function expense_report($category_id = null)
    {
        $data['title'] = lang('expense_report');
        $data['transactions_report'] = $this->get_transactions_report($category_id);
        $data['subview'] = $this->load->view('admin/report/expense_report', $data, TRUE);
        $this->load->view('admin/_layout_main', $data); //page load
    }
    
    public function expense_report_pdf($category_id = null)
    {
        $data['title'] = lang('expense_report');
        $this->load->helper('dompdf');
        $viewfile = $this->load->view('admin/report/expense_report_pdf', $data, TRUE);
        pdf_create($viewfile, slug_it(lang('expense_report')));
    }
    
    public function income_expense()
    {
        $data['title'] = lang('income_expense');
        $data['transactions_report'] = $this->get_transactions_report();
        $data['subview'] = $this->load->view('admin/report/income_expense', $data, TRUE);
        $this->load->view('admin/_layout_main', $data); //page load
    }
    
    public function income_expense_pdf()
    {
        $data['title'] = lang('income_expense');
        $this->load->helper('dompdf');
        $viewfile = $this->load->view('admin/report/income_expense_pdf', $data, TRUE);
        pdf_create($viewfile, slug_it(lang('income_expense')));
    }
    
    public function date_wise_report()
    {
        $data['title'] = lang('date_wise_report');
        $data['start_date'] = $this->input->post('start_date', TRUE);
        $data['end_date'] = $this->input->post('end_date', TRUE);
        if (!empty($data['start_date']) && !empty($data['end_date'])) {
            $data['report'] = TRUE;
            $data['all_transaction_info'] = $this->db->where('date >=', $data['start_date'], 'date >=', $data['end_date'])->get('tbl_transactions')->result();
        }
        $data['subview'] = $this->load->view('admin/report/date_wise_report', $data, TRUE);
        $this->load->view('admin/_layout_main', $data); //page load
    }
    
    public function date_wise_report_pdf($start_date, $end_date)
    {
        $data['title'] = lang('date_wise_report');
        $data['start_date'] = $start_date;
        $data['end_date'] = $end_date;
        $this->load->helper('dompdf');
        $data['all_transaction_info'] = get_order_by('tbl_transactions', array('date >=' => $data['start_date'], 'date <=' => $data['end_date']));
        $viewfile = $this->load->view('admin/report/date_wise_report_pdf', $data, TRUE);
        pdf_create($viewfile, slug_it(lang('date_wise_report')));
    }
    
    public function report_by_month()
    {
        $data['title'] = lang('report_by_month');
        $data['current_month'] = date('m');
        
        if ($this->input->post('year', TRUE)) { // if input year 
            $data['year'] = $this->input->post('year', TRUE);
        } else { // else current year
            $data['year'] = date('Y'); // get current year
        }
        // get all expense list by year and month
        $data['report_by_month'] = $this->get_report_by_month($data['year']);
        
        $data['subview'] = $this->load->view('admin/report/report_by_month', $data, TRUE);
        $this->load->view('admin/_layout_main', $data); //page load
    }
    
    public function get_report_by_month($year, $month = NULL)
    { // this function is to create get monthy recap report
        if (!empty($month)) {
            $date = new DateTime($year . '-' . $month . '-01');
            $start_date = $date->modify('first day of this month')->format('Y-m-d');
            $end_date = $date->modify('last day of this month')->format('Y-m-d');
            $get_expense_list = $this->report_model->get_report_by_date($start_date, $end_date); // get all report by start date and in date 
        } else {
            for ($i = 1; $i <= 12; $i++) { // query for months
                $date = new DateTime($year . '-' . $i . '-01');
                $start_date = $date->modify('first day of this month')->format('Y-m-d');
                $end_date = $date->modify('last day of this month')->format('Y-m-d');
                $get_expense_list[$i] = $this->report_model->get_report_by_date($start_date, $end_date); // get all report by start date and in date 
            }
        }
        return $get_expense_list; // return the result
    }
    
    public function report_by_month_pdf($year, $month)
    {
        $activity = array(
            'user' => $this->session->userdata('user_id'),
            'module' => 'report/report_by_month',
            'module_field_id' => $year,
            'activity' => lang('activity_report_by_month_pdf'),
            'icon' => 'fa-laptop',
            'value1' => $year,
            'value2' => $month
        );
        $this->report_model->_table_name = 'tbl_activities';
        $this->report_model->_primary_key = 'activities_id';
        $this->report_model->save($activity);
        
        $data['report_list'] = $this->get_report_by_month($year, $month);
        $month_name = date('F', strtotime($year . '-' . $month)); // get full name of month by date query                
        $data['monthyaer'] = $month_name . '  ' . $year;
        $this->load->helper('dompdf');
        $viewfile = $this->load->view('admin/report/report_by_month_pdf', $data, TRUE);
        pdf_create($viewfile, slug_it(lang('report_by_month') . '- ' . $data['monthyaer']));
    }
    
    public function all_income()
    {
        $data['title'] = lang('all_income');
        $data['subview'] = $this->load->view('admin/report/all_income', $data, TRUE);
        $this->load->view('admin/_layout_main', $data); //page load
    }
    
    public function all_expense()
    {
        $data['title'] = lang('all_expense');
        $data['subview'] = $this->load->view('admin/report/all_expense', $data, TRUE);
        $this->load->view('admin/_layout_main', $data); //page load
    }
    
    public function all_transaction()
    {
        $data['title'] = lang('all_transaction');
        $data['transactions_report'] = $this->get_transactions_report();
        $data['subview'] = $this->load->view('admin/report/all_transaction', $data, TRUE);
        $this->load->view('admin/_layout_main', $data); //page load
    }
    
    public function tasks_assignment()
    {
        $data['title'] = lang('tasks_assignment');
        $data['all_project'] = $this->report_model->get_permission('tbl_project');
        // get permission user by menu id
        $permission_user = $this->report_model->all_permission_user('57');
        // get all admin user
        $admin_user = $this->db->where('role_id', 1)->get('tbl_users')->result();
        // if not exist data show empty array.
        if (!empty($permission_user)) {
            $permission_user = $permission_user;
        } else {
            $permission_user = array();
        }
        if (!empty($admin_user)) {
            $admin_user = $admin_user;
        } else {
            $admin_user = array();
        }
        $data['assign_user'] = array_merge($admin_user, $permission_user);
        
        $data['user_tasks'] = $this->get_tasks_by_user($data['assign_user']);
        
        $data['subview'] = $this->load->view('admin/report/project_tasks_report', $data, TRUE);
        $this->load->view('admin/_layout_main', $data); //page load
    }
    
    
    function get_tasks_by_user($assign_user, $tasks = null)
    {
        $tasks_info = $this->report_model->get_permission('tbl_task');
        if (!empty($tasks_info)) : foreach ($tasks_info as $v_tasks) :
            if (!empty($tasks)) {
                if ($v_tasks->permission == 'all') {
                    $permission[$v_tasks->permission][$v_tasks->task_status][] = $v_tasks->task_status;
                } else {
                    $get_permission = json_decode($v_tasks->permission);
                    if (!empty($get_permission)) {
                        foreach ($get_permission as $id => $v_permission) {
                            if (!empty($assign_user)) {
                                foreach ($assign_user as $v_user) {
                                    if ($v_user->user_id == $id) {
                                        $permission[$v_user->user_id][$v_tasks->task_status][] = $v_tasks->task_status;
                                    }
                                }
                            }
                        }
                    }
                }
            } else {
                if (!empty($v_tasks->project_id)) {
                    
                    if ($v_tasks->permission == 'all') {
                        $permission[$v_tasks->permission][$v_tasks->task_status][] = $v_tasks->task_status;
                    } else {
                        $get_permission = json_decode($v_tasks->permission);
                        if (!empty($get_permission)) {
                            foreach ($get_permission as $id => $v_permission) {
                                if (!empty($assign_user)) {
                                    foreach ($assign_user as $v_user) {
                                        if ($v_user->user_id == $id) {
                                            $permission[$v_user->user_id][$v_tasks->task_status][] = $v_tasks->task_status;
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }
        
        
        endforeach;
        endif;
        if (empty($permission)) {
            $permission = array();
        }
        return $permission;
    }
    
    public
    function bugs_assignment()
    {
        $data['title'] = lang('bugs_assignment') . ' ' . lang('report');
        $data['all_project'] = $this->report_model->get_permission('tbl_project');
        // get permission user by menu id
        $permission_user = $this->report_model->all_permission_user('58');
        // get all admin user
        $admin_user = $this->db->where('role_id', 1)->get('tbl_users')->result();
        // if not exist data show empty array.
        if (!empty($permission_user)) {
            $permission_user = $permission_user;
        } else {
            $permission_user = array();
        }
        if (!empty($admin_user)) {
            $admin_user = $admin_user;
        } else {
            $admin_user = array();
        }
        $data['assign_user'] = array_merge($admin_user, $permission_user);
        
        $data['user_bugs'] = $this->get_bugs_by_user($data['assign_user']);
        
        $data['yearly_report'] = $this->get_project_report_by_month();
        $data['subview'] = $this->load->view('admin/report/project_bugs_report', $data, TRUE);
        $this->load->view('admin/_layout_main', $data); //page load
    }
    
    public function get_project_report_by_month($tickets = null)
    { // this function is to create get monthy recap report
        
        for ($i = 1; $i <= 12; $i++) { // query for months
            $date = new DateTime(date('Y') . '-' . $i . '-01');
            $start_date = $date->modify('first day of this month')->format('Y-m-d');
            $end_date = $date->modify('last day of this month')->format('Y-m-d');
            if (!empty($tickets)) {
                $where = array('created >=' => $start_date . ' 00:00:00', 'created <=' => $end_date . ' 23:59:59');
                $get_result[$i] = $this->db->where($where)->get('tbl_tickets')->result();; // get all report by start date and in date
            } else {
                $where = array('created_time >=' => $start_date, 'created_time <=' => $end_date);
                $get_result[$i] = $this->db->where($where)->get('tbl_bug')->result();; // get all report by start date and in date
            }
        }
        
        return $get_result; // return the result
    }
    
    function get_bugs_by_user($assign_user, $bugs = null)
    {
        $bugs_info = $this->report_model->get_permission('tbl_bug');
        
        if (!empty($bugs_info)) : foreach ($bugs_info as $v_bugs) :
            if (!empty($bugs)) {
                if ($v_bugs->permission == 'all') {
                    $permission[$v_bugs->permission][$v_bugs->bug_status][] = $v_bugs->bug_status;
                } else {
                    $get_permission = json_decode($v_bugs->permission);
                    if (!empty($get_permission)) {
                        foreach ($get_permission as $id => $v_permission) {
                            if (!empty($assign_user)) {
                                foreach ($assign_user as $v_user) {
                                    if ($v_user->user_id == $id) {
                                        $permission[$v_user->user_id][$v_bugs->bug_status][] = $v_bugs->bug_status;
                                    }
                                }
                            }
                        }
                    }
                }
            } else {
                if (!empty($v_bugs->project_id)) {
                    
                    if ($v_bugs->permission == 'all') {
                        $permission[$v_bugs->permission][$v_bugs->bug_status][] = $v_bugs->bug_status;
                    } else {
                        $get_permission = json_decode($v_bugs->permission);
                        if (!empty($get_permission)) {
                            foreach ($get_permission as $id => $v_permission) {
                                if (!empty($assign_user)) {
                                    foreach ($assign_user as $v_user) {
                                        if ($v_user->user_id == $id) {
                                            $permission[$v_user->user_id][$v_bugs->bug_status][] = $v_bugs->bug_status;
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }
        
        endforeach;
        endif;
        if (empty($permission)) {
            $permission = array();
        }
        return $permission;
    }
    
    public function project_report()
    {
        $data['title'] = lang('project_report');
        // get permission user by menu id
        $permission_user = $this->report_model->all_permission_user('57');
        // get all admin user
        $admin_user = $this->db->where('role_id', 1)->get('tbl_users')->result();
        // if not exist data show empty array.
        if (!empty($permission_user)) {
            $permission_user = $permission_user;
        } else {
            $permission_user = array();
        }
        if (!empty($admin_user)) {
            $admin_user = $admin_user;
        } else {
            $admin_user = array();
        }
        $data['assign_user'] = array_merge($admin_user, $permission_user);
        
        $data['all_project'] = $this->report_model->get_permission('tbl_project');
        $data['user_project'] = $this->get_project_by_user($data['assign_user']);
        $data['subview'] = $this->load->view('admin/report/project_report', $data, TRUE);
        $this->load->view('admin/_layout_main', $data); //page load
    }
    
    public function tasks_report()
    {
        $data['title'] = lang('project_report');
        // get permission user by menu id
        $permission_user = $this->report_model->all_permission_user('54');
        // get all admin user
        $admin_user = $this->db->where('role_id', 1)->get('tbl_users')->result();
        // if not exist data show empty array.
        if (!empty($permission_user)) {
            $permission_user = $permission_user;
        } else {
            $permission_user = array();
        }
        if (!empty($admin_user)) {
            $admin_user = $admin_user;
        } else {
            $admin_user = array();
        }
        $data['assign_user'] = array_merge($admin_user, $permission_user);
        
        $data['all_tasks'] = $this->report_model->get_permission('tbl_task');
        $data['user_tasks'] = $this->get_tasks_by_user($data['assign_user'], true);
        
        $data['subview'] = $this->load->view('admin/report/tasks_report', $data, TRUE);
        $this->load->view('admin/_layout_main', $data); //page load
    }
    
    public
    function bugs_report()
    {
        $data['title'] = lang('bugs_assignment') . ' ' . lang('report');
        // get permission user by menu id
        $permission_user = $this->report_model->all_permission_user('58');
        // get all admin user
        $admin_user = $this->db->where('role_id', 1)->get('tbl_users')->result();
        // if not exist data show empty array.
        if (!empty($permission_user)) {
            $permission_user = $permission_user;
        } else {
            $permission_user = array();
        }
        if (!empty($admin_user)) {
            $admin_user = $admin_user;
        } else {
            $admin_user = array();
        }
        $data['assign_user'] = array_merge($admin_user, $permission_user);
        $data['user_bugs'] = $this->get_bugs_by_user($data['assign_user'], true);
        
        $data['yearly_report'] = $this->get_project_report_by_month();
        $data['subview'] = $this->load->view('admin/report/bugs_report', $data, TRUE);
        $this->load->view('admin/_layout_main', $data); //page load
    }
    
    function get_project_by_user($assign_user)
    {
        $all_project = $this->report_model->get_permission('tbl_project');
        if (!empty($all_project)) : foreach ($all_project as $v_project) :
            if ($v_project->permission == 'all') {
                $permission[$v_project->permission][$v_project->project_status][] = $v_project->project_status;
            } else {
                $get_permission = json_decode($v_project->permission);
                if (!empty($get_permission)) {
                    foreach ($get_permission as $id => $v_permission) {
                        if (!empty($assign_user)) {
                            foreach ($assign_user as $v_user) {
                                if ($v_user->user_id == $id) {
                                    $permission[$v_user->user_id][$v_project->project_status][] = $v_project->project_status;
                                }
                            }
                        }
                    }
                }
            }
        endforeach;
        endif;
        if (empty($permission)) {
            $permission = array();
        }
        
        return $permission;
    }
    
    public function tickets_report()
    {
        $data['title'] = lang('tickets_report');
        // get permission user by menu id
        $permission_user = $this->report_model->all_permission_user('7');
        // get all admin user
        $admin_user = $this->db->where('role_id', 1)->get('tbl_users')->result();
        // if not exist data show empty array.
        if (!empty($permission_user)) {
            $permission_user = $permission_user;
        } else {
            $permission_user = array();
        }
        if (!empty($admin_user)) {
            $admin_user = $admin_user;
        } else {
            $admin_user = array();
        }
        $data['assign_user'] = array_merge($admin_user, $permission_user);
        $data['user_tickets'] = $this->get_tickets_by_user($data['assign_user']);
        
        $data['yearly_report'] = $this->get_project_report_by_month(true);
        
        $data['subview'] = $this->load->view('admin/report/tickets_report', $data, TRUE);
        $this->load->view('admin/_layout_main', $data); //page load
    }
    
    function get_tickets_by_user($assign_user)
    {
        $all_ticktes = $this->report_model->get_permission('tbl_tickets');
        if (!empty($all_ticktes)) : foreach ($all_ticktes as $v_ticktes) :
            if ($v_ticktes->permission == 'all') {
                $permission[$v_ticktes->permission][$v_ticktes->status][] = $v_ticktes->status;
            } else {
                $get_permission = json_decode($v_ticktes->permission);
                if (!empty($get_permission)) {
                    foreach ($get_permission as $id => $v_permission) {
                        if (!empty($assign_user)) {
                            foreach ($assign_user as $v_user) {
                                if ($v_user->user_id == $id) {
                                    $permission[$v_user->user_id][$v_ticktes->status][] = $v_ticktes->status;
                                }
                            }
                        }
                    }
                }
            }
        endforeach;
        endif;
        if (empty($permission)) {
            $permission = array();
        }
        
        return $permission;
    }
    
    public function client_report()
    {
        $data['title'] = lang('client_report');
        $data['all_client_info'] = $this->db->get('tbl_client')->result();
        
        $data['subview'] = $this->load->view('admin/report/client_report', $data, TRUE);
        $this->load->view('admin/_layout_main', $data); //page load
    }
    
    public function sales_report($filterBy = null)
    {
        $data['title'] = lang('sales') . ' ' . lang('report');
        if (!empty($filterBy)) {
            $data['filterBy'] = $filterBy;
            if ($filterBy == 'invoices' || $filterBy == 'invoice_by_client') {
                $start_date = null;
                $end_date = null;
                if ($filterBy == 'invoice_by_client') {
                    $client = get_result('tbl_client');
                    $status = !empty($client) ? $client[0]->client_id : '0';
                } else {
                    $status = 'all';
                }
                if ($this->input->post()) {
                    $range = explode('-', $this->input->post('range', true));
                    if (!empty($range[0])) {
                        $start_date = date('Y-m-d', strtotime($range[0]));
                        $end_date = date('Y-m-d', strtotime($range[1]));
                        $data['range'] = array($start_date, $end_date);
                    }
                    $status = $this->input->post('status', true);
                }
                $range = array($start_date, $end_date);
                $data['status'] = $status;
                $data['all_invoices'] = $this->invoice_model->get_invoice_report($data['status'], $range);
            } elseif ($filterBy == 'payments') {
                $start_date = null;
                $end_date = null;
                $client_id = null;
                if ($this->input->post()) {
                    $range = explode('-', $this->input->post('range', true));
                    if (!empty($range[0])) {
                        $start_date = date('Y-m-d', strtotime($range[0]));
                        $end_date = date('Y-m-d', strtotime($range[1]));
                        $data['range'] = array($start_date, $end_date);
                    }
                    $client_id = $this->input->post('client_id', true);
                }
                $range = array($start_date, $end_date);
                $data['status'] = $client_id;
                $data['all_payments'] = $this->invoice_model->get_payment_report($data['status'], $range);
            } else if ($filterBy == 'estimates' || $filterBy == 'estimate_by_client') {
                $start_date = null;
                $end_date = null;
                if ($filterBy == 'estimate_by_client') {
                    $client = get_result('tbl_client');
                    $status = !empty($client) ? $client[0]->client_id : '0';
                } else {
                    $status = 'all';
                }
                if ($this->input->post()) {
                    $range = explode('-', $this->input->post('range', true));
                    if (!empty($range[0])) {
                        $start_date = date('Y-m-d', strtotime($range[0]));
                        $end_date = date('Y-m-d', strtotime($range[1]));
                        $data['range'] = array($start_date, $end_date);
                    }
                    $status = $this->input->post('status', true);
                }
                $range = array($start_date, $end_date);
                $data['status'] = $status;
                $data['all_estimates'] = $this->estimates_model->get_estimate_report($data['status'], $range);
            } else if ($filterBy == 'proposals' || $filterBy == 'proposal_by_client') {
                $start_date = null;
                $end_date = null;
                if ($filterBy == 'proposal_by_client') {
                    $client = get_result('tbl_client');
                    $status = !empty($client) ? $client[0]->client_id : '0';
                } else {
                    $status = 'all';
                }
                if ($this->input->post()) {
                    $range = explode('-', $this->input->post('range', true));
                    if (!empty($range[0])) {
                        $start_date = date('Y-m-d', strtotime($range[0]));
                        $end_date = date('Y-m-d', strtotime($range[1]));
                        $data['range'] = array($start_date, $end_date);
                    }
                    $status = $this->input->post('status', true);
                }
                $range = array($start_date, $end_date);
                $data['status'] = $status;
                $data['all_proposals'] = $this->proposal_model->get_proposals_report($data['status'], $range);
            }
        }
        $data['subview'] = $this->load->view('admin/report/sales_report', $data, TRUE);
        $this->load->view('admin/_layout_main', $data); //page load
    }
    
    public
    function sales_report_pdf($filterBy = null, $status = null, $start_date = null, $end_date = null)
    {
        
        $data['title'] = lang('sales') . ' ' . lang('report');
        if (!empty($filterBy)) {
            $data['filterBy'] = $filterBy;
            if ($filterBy == 'invoices' || $filterBy == 'invoice_by_client') {
                if (!empty($start_date)) {
                    $data['range'] = array($start_date, $end_date);
                    $date = lang('FROM') . ' ' . display_date($start_date) . ' ' . lang('TO') . ' ' . display_date($end_date);
                } else {
                    $start_date = null;
                    $end_date = null;
                    $date = null;
                }
                $range = array($start_date, $end_date);
                $data['status'] = $status;
                $data['all_invoices'] = $this->invoice_model->get_invoice_report($data['status'], $range);
                $viewfile = $this->load->view('admin/report/invoice_report_pdf', $data, TRUE);
                if (is_numeric($status)) {
                    $status = client_name($status);
                }
                $title = lang($filterBy) . ' ' . lang('report') . '- ' . $status . '- ' . $date;
            } elseif ($filterBy == 'payments') {
                if (!empty($start_date)) {
                    $data['range'] = array($start_date, $end_date);
                    $date = lang('FROM') . ' ' . display_date($start_date) . ' ' . lang('TO') . ' ' . display_date($end_date);
                } else {
                    $start_date = null;
                    $end_date = null;
                    $date = null;
                }
                $range = array($start_date, $end_date);
                $data['status'] = $status;
                $data['all_payments'] = $this->invoice_model->get_payment_report($data['status'], $range);
                
                $viewfile = $this->load->view('admin/report/payment_report_pdf', $data, TRUE);
                if (is_numeric($status)) {
                    $status = client_name($status);
                }
                $title = lang($filterBy) . ' ' . lang('report') . '- ' . $status . '- ' . $date;
            } else if ($filterBy == 'estimates' || $filterBy == 'estimate_by_client') {
                if (!empty($start_date)) {
                    $data['range'] = array($start_date, $end_date);
                    $date = lang('FROM') . ' ' . display_date($start_date) . ' ' . lang('TO') . ' ' . display_date($end_date);
                } else {
                    $start_date = null;
                    $end_date = null;
                    $date = null;
                }
                $range = array($start_date, $end_date);
                $data['status'] = $status;
                $data['all_estimates'] = $this->estimates_model->get_estimate_report($data['status'], $range);
                $viewfile = $this->load->view('admin/report/estimate_report_pdf', $data, TRUE);
                if (is_numeric($status)) {
                    $status = client_name($status);
                }
                $title = lang($filterBy) . ' ' . lang('report') . '- ' . $status . '- ' . $date;
            } else if ($filterBy == 'proposals' || $filterBy == 'proposal_by_client') {
                if (!empty($start_date)) {
                    $data['range'] = array($start_date, $end_date);
                    $date = lang('FROM') . ' ' . display_date($start_date) . ' ' . lang('TO') . ' ' . display_date($end_date);
                } else {
                    $start_date = null;
                    $end_date = null;
                    $date = null;
                }
                if ($this->input->post()) {
                    $range = explode('-', $this->input->post('range', true));
                    if (!empty($range[0])) {
                        $start_date = date('Y-m-d', strtotime($range[0]));
                        $end_date = date('Y-m-d', strtotime($range[1]));
                        $data['range'] = array($start_date, $end_date);
                    }
                    $status = $this->input->post('status', true);
                }
                $range = array($start_date, $end_date);
                $data['status'] = $status;
                $data['all_proposals'] = $this->proposal_model->get_proposals_report($data['status'], $range);
                if (is_numeric($status)) {
                    $status = client_name($status);
                }
                $title = lang($filterBy) . ' ' . lang('report') . '- ' . $status . '- ' . $date;
                $viewfile = $this->load->view('admin/report/proposals_report_pdf', $data, TRUE);
            }
        }
        $this->load->helper('dompdf');
        if (!empty($viewfile) && !empty($title)) {
            pdf_create($viewfile, slug_it($title));
        }
        
        //        $data['subview'] = $this->load->view('admin/report/sales_report', $data, TRUE);
        //        $this->load->view('admin/_layout_main', $data); //page load
    }

    /**
     * Require Admin OR explicit BOQ Comparison Report permission (User/Designation Role or Operation Permission).
     */
    private function _require_admin_only_report()
    {
        if (function_exists('can_access_report_item') && can_access_report_item('boq_comparison')) {
            return true;
        }
        if ((int)$this->session->userdata('user_type') === 1) {
            return true;
        }
        set_message('error', 'Access Denied: You do not have permission to view BOQ Comparison Report.');
        redirect('admin/dashboard');
        return false;
    }

    /**
     * Require Admin, Department Head, Regional Manager, or explicit Conversion Report permission.
     * Returns resolved access context array or false on denial.
     */
    private function _require_conversion_report_access($report_key = 'client_conversion')
    {
        if (function_exists('get_conversion_report_access_context')) {
            $ctx = get_conversion_report_access_context(null, $report_key);
            if (!empty($ctx['can_access'])) {
                return $ctx;
            }
        } else {
            $user_type = (int)$this->session->userdata('user_type');
            $this->load->helper('permission_helper');
            $perm_key = ($report_key === 'team_region_conversion') ? 'report_team_region_conversion' : 'report_client_conversion';
            if ($user_type === 1 || (function_exists('check_permission') && check_permission($perm_key))) {
                return ['can_access' => true, 'scope_mode' => ($user_type === 1 ? 'admin' : 'permitted_all')];
            }
        }
        set_message('error', 'Access Denied: You do not have permission to view this Report.');
        redirect('admin/dashboard');
        return false;
    }

    /**
     * Collect normalized GET filters for Client Conversion & Team/Region Conversion Reports.
     */
    private function _get_client_conversion_filters($default_tab = 'user')
    {
        $tab_raw = trim((string)($this->input->get('tab', true) ?? ''));
        return [
            'tab'          => $tab_raw !== '' ? $tab_raw : $default_tab,
            'search'       => trim((string)($this->input->get('search', true) ?? '')),
            'team'         => trim((string)($this->input->get('team', true) ?? '')),
            'user_key'     => trim((string)($this->input->get('user_key', true) ?? '')),
            'region'       => trim((string)($this->input->get('region', true) ?? '')),
            'dept_head_id' => (int)($this->input->get('dept_head_id', true) ?? 0),
            'rm_id'        => (int)($this->input->get('rm_id', true) ?? 0),
            'from_date'    => trim((string)($this->input->get('from_date', true) ?? '')),
            'to_date'      => trim((string)($this->input->get('to_date', true) ?? '')),
        ];
    }

    /**
     * Shared view data builder for client_conversion & team_region_conversion.
     */
    private function _build_conversion_view_data($title, $default_tab, array $access_ctx)
    {
        $is_pure_dept_head = (
            !empty($access_ctx['is_dept_head']) &&
            empty($access_ctx['is_regional_manager']) &&
            empty($access_ctx['is_admin'])
        );
        $filters = $this->_get_client_conversion_filters($default_tab);
        if ($is_pure_dept_head && $filters['tab'] === 'region') {
            $filters['tab'] = ($default_tab === 'user') ? 'user' : 'team';
        }
        $report  = $this->report_model->get_client_conversion_report($filters, $access_ctx);

        $allowed_per_page = [25, 50, 100, 500];
        $per_page = (int)($this->input->get('per_page', true) ?? 25);
        if (!in_array($per_page, $allowed_per_page, true)) {
            $per_page = 25;
        }

        $all_clients   = $report['client_rows'];
        $total_rows    = count($all_clients);
        $total_pages   = max(1, (int)ceil($total_rows / $per_page));
        $page          = (int)($this->input->get('page', true) ?? 1);
        $current_page  = max(1, min($page, $total_pages));
        $offset        = ($current_page - 1) * $per_page;
        $paged_clients = array_slice($all_clients, $offset, $per_page);

        return [
            'title'                     => $title,
            'access_ctx'                => $access_ctx,
            'is_pure_dept_head'         => $is_pure_dept_head,
            'filters'                   => $report['filters'],
            'teams_list'                => $report['teams_list'],
            'users_options'             => $report['users_options'],
            'regions_list'              => $report['regions_list'],
            'dept_heads_options'        => $report['dept_heads_options'] ?? [],
            'regional_managers_options' => $report['regional_managers_options'] ?? [],
            'users_summary'             => $report['users_summary'],
            'teams_summary'             => $report['teams_summary'],
            'regions_summary'           => $report['regions_summary'] ?? [],
            'client_rows'               => $all_clients,
            'paged_clients'             => $paged_clients,
            'filter_desc'               => $report['filter_desc'],
            'kpi'                       => $report['kpi'],
            'pagination'                => [
                'current_page' => $current_page,
                'per_page'     => $per_page,
                'total_rows'   => $total_rows,
                'total_pages'  => $total_pages,
                'offset'       => $offset,
                'from_record'  => $total_rows > 0 ? ($offset + 1) : 0,
                'to_record'    => $total_rows > 0 ? min($offset + count($paged_clients), $total_rows) : 0,
            ],
        ];
    }

    /**
     * Client Conversion Report (User-Wise, Team-Wise, Region-Wise & Client-Wise Breakdown).
     * Automatically scoped for Department Heads and Regional Managers.
     */
    public function client_conversion()
    {
        $access_ctx = $this->_require_conversion_report_access('client_conversion');
        if (!$access_ctx) {
            return;
        }

        $default_tab = (!empty($access_ctx['is_regional_manager']) && empty($access_ctx['is_admin']))
            ? 'region'
            : ((!empty($access_ctx['is_dept_head']) && empty($access_ctx['is_admin'])) ? 'team' : 'user');

        $data = $this->_build_conversion_view_data('Client Conversion Report', $default_tab, $access_ctx);
        $data['subview'] = $this->load->view('admin/report/client_conversion_report', $data, true);
        $this->load->view('admin/_layout_main', $data);
    }

    /**
     * Department Head & Regional Manager Conversion Reports Section.
     * Displays team conversions for Department Heads and region-wise data for Regional Managers.
     */
    public function team_region_conversion()
    {
        $access_ctx = $this->_require_conversion_report_access('team_region_conversion');
        if (!$access_ctx) {
            return;
        }

        $default_tab = (!empty($access_ctx['is_regional_manager']) && empty($access_ctx['is_admin']))
            ? 'region'
            : 'team';

        $data = $this->_build_conversion_view_data('Team & Region Conversion Report', $default_tab, $access_ctx);
        $data['subview'] = $this->load->view('admin/report/team_region_conversion_report', $data, true);
        $this->load->view('admin/_layout_main', $data);
    }

    public function export_team_region_conversion_excel()
    {
        return $this->export_client_conversion_excel('team_region_conversion');
    }

    public function export_team_region_conversion_pdf()
    {
        return $this->export_client_conversion_pdf('team_region_conversion');
    }

    /**
     * Export Client Conversion Report (User-Wise, Team-Wise, Region-Wise & Client Details) to Excel CSV.
     */
    public function export_client_conversion_excel($report_key = 'client_conversion')
    {
        $access_ctx = $this->_require_conversion_report_access($report_key);
        if (!$access_ctx) {
            return;
        }
        $is_pure_dept_head = (
            !empty($access_ctx['is_dept_head']) &&
            empty($access_ctx['is_regional_manager']) &&
            empty($access_ctx['is_admin'])
        );

        $report = $this->report_model->get_client_conversion_report($this->_get_client_conversion_filters(), $access_ctx);
        $kpi    = $report['kpi'];

        $filename = 'Client_Conversion_Report_' . date('Y-m-d_His') . '.csv';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $out = fopen('php://output', 'w');
        fputs($out, "\xEF\xBB\xBF");

        fputcsv($out, ['HC INTERIOR - CLIENT CONVERSION REPORT (USER, TEAM & REGION WISE)']);
        fputcsv($out, ['Generated On', date('d-m-Y H:i:s'), 'Scope & Filters', $report['filter_desc']]);
        fputcsv($out, [
            'Total Converted Clients', $kpi['total_clients'],
            'Active Users', $kpi['active_users'],
            'Active Teams', $kpi['active_teams'],
            'Total Closed BOQ', number_format($kpi['total_closed_boq'], 2, '.', ''),
            'Total Advance Collected', number_format($kpi['total_advance'], 2, '.', ''),
        ]);
        fputcsv($out, []);

        // Section 1: User Wise Summary
        fputcsv($out, ['SECTION 1: USER WISE CONVERSION SUMMARY']);
        fputcsv($out, ['#', 'User Name', 'Designation', 'Team / Department', 'Manager / TL', 'Clients Converted', 'Share %', 'Total Closed BOQ', 'Avg Deal Value', 'Total Advance', 'Latest Conversion']);
        foreach ($report['users_summary'] as $idx => $ua) {
            fputcsv($out, [
                $idx + 1,
                $ua->user_name,
                $ua->designation,
                $ua->team_name,
                $ua->manager_name,
                $ua->clients_converted,
                number_format($ua->share_pct, 2, '.', '') . '%',
                number_format($ua->total_closed_boq, 2, '.', ''),
                number_format($ua->avg_boq, 2, '.', ''),
                number_format($ua->total_advance, 2, '.', ''),
                !empty($ua->latest_converted_at) ? date('d-m-Y', strtotime($ua->latest_converted_at)) : '-',
            ]);
        }
        fputcsv($out, []);

        // Section 2: Team Wise Summary
        fputcsv($out, ['SECTION 2: TEAM / DEPARTMENT WISE CONVERSION SUMMARY']);
        fputcsv($out, ['#', 'Team / Department', 'Department Head', 'Manager / Lead', 'Active Members', 'Clients Converted', 'Share %', 'Total Closed BOQ', 'Avg Deal Value', 'Total Advance', 'Top Performer']);
        foreach ($report['teams_summary'] as $idx => $ta) {
            fputcsv($out, [
                $idx + 1,
                $ta->team_name,
                $ta->dept_head_name ?? '-',
                $ta->manager_name,
                $ta->active_members,
                $ta->clients_converted,
                number_format($ta->share_pct, 2, '.', '') . '%',
                number_format($ta->total_closed_boq, 2, '.', ''),
                number_format($ta->avg_boq, 2, '.', ''),
                number_format($ta->total_advance, 2, '.', ''),
                $ta->top_user_name . ' (' . $ta->top_user_count . ')',
            ]);
        }
        fputcsv($out, []);

        if (!$is_pure_dept_head) {
            // Section 3: Region Wise Summary
            fputcsv($out, ['SECTION 3: REGION WISE CONVERSION SUMMARY']);
            fputcsv($out, ['#', 'Region / Area', 'Regional Manager(s)', 'Active Teams', 'Converters', 'Clients Converted', 'Share %', 'Total Closed BOQ', 'Avg Deal Value', 'Total Advance', 'Top Team']);
            foreach ($report['regions_summary'] ?? [] as $idx => $ra) {
                fputcsv($out, [
                    $idx + 1,
                    $ra->region_name,
                    $ra->regional_managers,
                    $ra->active_teams,
                    $ra->active_users,
                    $ra->clients_converted,
                    number_format($ra->share_pct, 2, '.', '') . '%',
                    number_format($ra->total_closed_boq, 2, '.', ''),
                    number_format($ra->avg_boq, 2, '.', ''),
                    number_format($ra->total_advance, 2, '.', ''),
                    $ra->top_team_name . ' (' . $ra->top_team_count . ')',
                ]);
            }
            fputcsv($out, []);
        }

        // Section 4: Detailed Converted Clients
        fputcsv($out, ['SECTION 4: CONVERTED CLIENTS DETAIL']);
        fputcsv($out, ['#', 'Client ID', 'Client Name', 'Mobile', 'Region', 'Converted Date', 'Converted By (User)', 'Team / Department', 'Department Head', 'Manager', 'Closed BOQ', 'Advance']);
        foreach ($report['client_rows'] as $idx => $cr) {
            fputcsv($out, [
                $idx + 1,
                $cr->client_sr_id,
                $cr->client_name,
                $cr->mobile,
                $cr->region,
                !empty($cr->date_added) ? date('d-m-Y H:i', strtotime($cr->date_added)) : '-',
                $cr->user_name,
                $cr->team_name,
                $cr->dept_head_name ?? '-',
                $cr->manager_name,
                number_format($cr->closed_boq, 2, '.', ''),
                number_format($cr->advance, 2, '.', ''),
            ]);
        }

        fclose($out);
        exit;
    }

    /**
     * Export Client Conversion Report (User Wise, Team Wise & Region Wise Summary) to Landscape PDF.
     */
    public function export_client_conversion_pdf($report_key = 'client_conversion')
    {
        $access_ctx = $this->_require_conversion_report_access($report_key);
        if (!$access_ctx) {
            return;
        }
        $is_pure_dept_head = (
            !empty($access_ctx['is_dept_head']) &&
            empty($access_ctx['is_regional_manager']) &&
            empty($access_ctx['is_admin'])
        );

        $report = $this->report_model->get_client_conversion_report($this->_get_client_conversion_filters(), $access_ctx);
        $kpi    = $report['kpi'];

        $prev_error_level    = error_reporting(0);
        $prev_display_errors = ini_get('display_errors');
        ini_set('display_errors', '0');

        $html = '<!DOCTYPE html>
<html>
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
<title>Client Conversion Report</title>
<style>
    @page { margin: 14px 18px; }
    body { font-family: "DejaVu Sans", sans-serif; font-size: 8.5px; color: #1e293b; margin: 0; padding: 0; }
    .header { border-bottom: 2px solid #0f172a; padding-bottom: 6px; margin-bottom: 8px; }
    .title { font-size: 14px; font-weight: bold; color: #0f172a; }
    .subtitle { font-size: 8px; color: #64748b; margin-top: 2px; }
    .filter-bar { background: #f8fafc; border-left: 3px solid #2563eb; padding: 5px 8px; margin-bottom: 8px; font-size: 8px; }
    .kpi-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
    .kpi-table td { border: 1px solid #cbd5e1; padding: 5px 8px; background: #f8fafc; width: 25%; }
    .kpi-lbl { font-size: 7.5px; text-transform: uppercase; color: #64748b; font-weight: bold; }
    .kpi-val { font-size: 10.5px; font-weight: bold; color: #0f172a; margin-top: 2px; }
    .sec-title { font-size: 10px; font-weight: bold; color: #0f172a; margin: 10px 0 4px; text-transform: uppercase; }
    table.data-table { width: 100%; border-collapse: collapse; table-layout: fixed; margin-bottom: 10px; }
    table.data-table th { background: #0f172a; color: #ffffff; padding: 5px 6px; font-size: 7.5px; text-transform: uppercase; border: 1px solid #1e293b; text-align: left; }
    table.data-table td { padding: 4px 6px; border: 1px solid #e2e8f0; font-size: 8px; vertical-align: middle; word-wrap: break-word; }
    table.data-table tr:nth-child(even) td { background: #f8fafc; }
    .text-right { text-align: right !important; }
    .text-center { text-align: center !important; }
    .grand-row td { background: #eff6ff !important; font-weight: bold; border-top: 2px solid #0f172a; }
</style>
</head>
<body>
<div class="header">
    <div class="title">HC INTERIOR &mdash; CLIENT CONVERSION REPORT (USER WISE &amp; TEAM WISE)</div>
    <div class="subtitle">Generated on: ' . date('d-m-Y h:i A') . ' &bull; Total Clients Converted: ' . (int)$kpi['total_clients'] . '</div>
</div>
<div class="filter-bar"><strong>Applied Filters:</strong> ' . htmlspecialchars($report['filter_desc'], ENT_QUOTES, 'UTF-8') . '</div>
<table class="kpi-table">
    <tr>
        <td>
            <div class="kpi-lbl">Total Converted Clients</div>
            <div class="kpi-val">' . number_format((int)$kpi['total_clients']) . '</div>
        </td>
        <td>
            <div class="kpi-lbl">Total Closed BOQ</div>
            <div class="kpi-val">&#8377; ' . number_format($kpi['total_closed_boq'], 2) . '</div>
        </td>
        <td>
            <div class="kpi-lbl">Top Converting User (' . (int)$kpi['active_users'] . ' Active)</div>
            <div class="kpi-val">' . htmlspecialchars($kpi['top_user_name'], ENT_QUOTES, 'UTF-8') . ' (' . (int)$kpi['top_user_count'] . ')</div>
        </td>
        <td>
            <div class="kpi-lbl">Top Sales Team (' . (int)$kpi['active_teams'] . ' Active)</div>
            <div class="kpi-val">' . htmlspecialchars($kpi['top_team_name'], ENT_QUOTES, 'UTF-8') . ' (' . (int)$kpi['top_team_count'] . ')</div>
        </td>
    </tr>
</table>

<div class="sec-title">1. User Wise Conversion Summary (' . count($report['users_summary']) . ' Users)</div>
<table class="data-table">
    <thead>
        <tr>
            <th style="width:4%;" class="text-center">#</th>
            <th style="width:20%;">User Name</th>
            <th style="width:22%;">Team / Department</th>
            <th style="width:14%;">Manager</th>
            <th style="width:8%;" class="text-center">Clients</th>
            <th style="width:7%;" class="text-right">Share</th>
            <th style="width:13%;" class="text-right">Closed BOQ</th>
            <th style="width:12%;" class="text-right">Advance</th>
        </tr>
    </thead>
    <tbody>';

        foreach ($report['users_summary'] as $idx => $ua) {
            $html .= '<tr>
                <td class="text-center">' . ($idx + 1) . '</td>
                <td><strong>' . htmlspecialchars($ua->user_name, ENT_QUOTES, 'UTF-8') . '</strong></td>
                <td>' . htmlspecialchars($ua->team_name, ENT_QUOTES, 'UTF-8') . '</td>
                <td>' . htmlspecialchars($ua->manager_name, ENT_QUOTES, 'UTF-8') . '</td>
                <td class="text-center"><strong>' . (int)$ua->clients_converted . '</strong></td>
                <td class="text-right">' . number_format($ua->share_pct, 1) . '%</td>
                <td class="text-right">&#8377; ' . number_format($ua->total_closed_boq, 2) . '</td>
                <td class="text-right">&#8377; ' . number_format($ua->total_advance, 2) . '</td>
            </tr>';
        }
        $html .= '<tr class="grand-row">
            <td colspan="4" class="text-right">TOTAL (' . count($report['users_summary']) . ' Users)</td>
            <td class="text-center">' . (int)$kpi['total_clients'] . '</td>
            <td class="text-right">100.0%</td>
            <td class="text-right">&#8377; ' . number_format($kpi['total_closed_boq'], 2) . '</td>
            <td class="text-right">&#8377; ' . number_format($kpi['total_advance'], 2) . '</td>
        </tr>
    </tbody>
</table>

<div class="sec-title">2. Team Wise Conversion Summary (' . count($report['teams_summary']) . ' Teams)</div>
<table class="data-table">
    <thead>
        <tr>
            <th style="width:4%;" class="text-center">#</th>
            <th style="width:26%;">Team / Department</th>
            <th style="width:15%;">Manager</th>
            <th style="width:8%;" class="text-center">Members</th>
            <th style="width:8%;" class="text-center">Clients</th>
            <th style="width:7%;" class="text-right">Share</th>
            <th style="width:14%;" class="text-right">Closed BOQ</th>
            <th style="width:18%;">Top Performer</th>
        </tr>
    </thead>
    <tbody>';

        foreach ($report['teams_summary'] as $idx => $ta) {
            $html .= '<tr>
                <td class="text-center">' . ($idx + 1) . '</td>
                <td><strong>' . htmlspecialchars($ta->team_name, ENT_QUOTES, 'UTF-8') . '</strong></td>
                <td>' . htmlspecialchars($ta->manager_name, ENT_QUOTES, 'UTF-8') . '</td>
                <td class="text-center">' . (int)$ta->active_members . '</td>
                <td class="text-center"><strong>' . (int)$ta->clients_converted . '</strong></td>
                <td class="text-right">' . number_format($ta->share_pct, 1) . '%</td>
                <td class="text-right">&#8377; ' . number_format($ta->total_closed_boq, 2) . '</td>
                <td>' . htmlspecialchars($ta->top_user_name . ' (' . $ta->top_user_count . ')', ENT_QUOTES, 'UTF-8') . '</td>
            </tr>';
        }
        $html .= '<tr class="grand-row">
            <td colspan="4" class="text-right">TOTAL (' . count($report['teams_summary']) . ' Teams)</td>
            <td class="text-center">' . (int)$kpi['total_clients'] . '</td>
            <td class="text-right">100.0%</td>
            <td class="text-right">&#8377; ' . number_format($kpi['total_closed_boq'], 2) . '</td>
            <td></td>
        </tr>
    </tbody>
</table>';

        if (!$is_pure_dept_head) {
            $html .= '<div class="sec-title">3. Region Wise Conversion Summary (' . count($report['regions_summary'] ?? []) . ' Regions)</div>
<table class="data-table">
    <thead>
        <tr>
            <th style="width:4%;" class="text-center">#</th>
            <th style="width:18%;">Region / Area</th>
            <th style="width:24%;">Regional Manager(s)</th>
            <th style="width:8%;" class="text-center">Teams</th>
            <th style="width:8%;" class="text-center">Clients</th>
            <th style="width:7%;" class="text-right">Share</th>
            <th style="width:15%;" class="text-right">Closed BOQ</th>
            <th style="width:16%;">Top Team</th>
        </tr>
    </thead>
    <tbody>';

            foreach ($report['regions_summary'] ?? [] as $idx => $ra) {
                $html .= '<tr>
                <td class="text-center">' . ($idx + 1) . '</td>
                <td><strong>' . htmlspecialchars($ra->region_name, ENT_QUOTES, 'UTF-8') . '</strong></td>
                <td>' . htmlspecialchars($ra->regional_managers, ENT_QUOTES, 'UTF-8') . '</td>
                <td class="text-center">' . (int)$ra->active_teams . '</td>
                <td class="text-center"><strong>' . (int)$ra->clients_converted . '</strong></td>
                <td class="text-right">' . number_format($ra->share_pct, 1) . '%</td>
                <td class="text-right">&#8377; ' . number_format($ra->total_closed_boq, 2) . '</td>
                <td>' . htmlspecialchars($ra->top_team_name . ' (' . $ra->top_team_count . ')', ENT_QUOTES, 'UTF-8') . '</td>
            </tr>';
            }
            $html .= '<tr class="grand-row">
            <td colspan="4" class="text-right">TOTAL (' . count($report['regions_summary'] ?? []) . ' Regions)</td>
            <td class="text-center">' . (int)$kpi['total_clients'] . '</td>
            <td class="text-right">100.0%</td>
            <td class="text-right">&#8377; ' . number_format($kpi['total_closed_boq'], 2) . '</td>
            <td></td>
        </tr>
    </tbody>
</table>';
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

            $filename = 'Client_Conversion_Report_' . date('Y-m-d_His') . '.pdf';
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

    /**
     * Collect normalized GET filters for BOQ Comparison Report.
     */
    private function _get_boq_comparison_filters()
    {
        return [
            'search'        => trim((string)$this->input->get('search', true)),
            'change_status' => trim((string)$this->input->get('change_status', true)),
            'region'        => trim((string)$this->input->get('region', true)),
            'from_date'     => trim((string)$this->input->get('from_date', true)),
            'to_date'       => trim((string)$this->input->get('to_date', true)),
            'sort_by'       => trim((string)$this->input->get('sort_by', true)),
        ];
    }

    /**
     * Admin-only BOQ Comparison Report under Reports Section.
     */
    public function boq_comparison()
    {
        if (!$this->_require_admin_only_report()) {
            return;
        }

        $result = $this->report_model->get_boq_comparison_data($this->_get_boq_comparison_filters());

        $allowed_per_page = [20, 50, 100, 500];
        $per_page = (int)($this->input->get('per_page', true) ?? 20);
        if (!in_array($per_page, $allowed_per_page, true)) {
            $per_page = 20;
        }

        $all_rows     = $result['rows'];
        $total_rows   = count($all_rows);
        $total_pages  = max(1, (int)ceil($total_rows / $per_page));
        $page         = (int)($this->input->get('page', true) ?? 1);
        $current_page = max(1, min($page, $total_pages));
        $offset       = ($current_page - 1) * $per_page;
        $paged_rows   = array_slice($all_rows, $offset, $per_page);

        $data['title']         = 'BOQ Comparison (Closed vs Current)';
        $data['rows']          = $paged_rows;
        $data['filters']       = $result['filters'];
        $data['regions_list']  = $result['regions_list'];
        $data['status_counts'] = $result['status_counts'];
        $data['kpi']           = $result['kpi'];
        $data['pagination']    = [
            'current_page' => $current_page,
            'per_page'     => $per_page,
            'total_rows'   => $total_rows,
            'total_pages'  => $total_pages,
            'offset'       => $offset,
            'from_record'  => $total_rows > 0 ? ($offset + 1) : 0,
            'to_record'    => $total_rows > 0 ? min($offset + count($paged_rows), $total_rows) : 0,
        ];

        $data['subview'] = $this->load->view('admin/client/tab/boq_comparison_view', $data, true);
        $this->load->view('admin/_layout_main', $data);
    }

    /**
     * Export Admin BOQ Comparison Report to Excel (UTF-8 CSV).
     */
    public function export_boq_comparison_excel()
    {
        if (!$this->_require_admin_only_report()) {
            return;
        }

        $result = $this->report_model->get_boq_comparison_data($this->_get_boq_comparison_filters());
        $rows   = $result['rows'];
        $kpi    = $result['kpi'];

        $filename = 'BOQ_Comparison_Report_' . date('Y-m-d_His') . '.csv';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $out = fopen('php://output', 'w');
        fputs($out, "\xEF\xBB\xBF");

        fputcsv($out, ['HC INTERIOR - CLOSED vs CURRENT BOQ COMPARISON REPORT (ADMIN ONLY)']);
        fputcsv($out, ['Generated On', date('d-m-Y H:i:s'), 'Filters', $result['filter_desc']]);
        fputcsv($out, [
            'Total Clients',
            $kpi['total_clients'],
            'Increased Clients',
            $kpi['increase_count'],
            'Decreased Clients',
            $kpi['decrease_count'],
            'Total Closed BOQ',
            number_format($kpi['total_closed_boq'], 2, '.', ''),
            'Total Current BOQ',
            number_format($kpi['total_current_boq'], 2, '.', ''),
            'Net Variance',
            number_format($kpi['net_diff'], 2, '.', '') . ' (' . number_format($kpi['net_pct'], 2, '.', '') . '%)',
        ]);
        fputcsv($out, []);

        fputcsv($out, [
            '#',
            'Client ID',
            'Client Name',
            'Region',
            'Converted Date',
            'Closed BOQ Value',
            'Current BOQ Value',
            'Difference Amount',
            '% Increase / Decrease',
            'Ratio (Current/Closed)',
            'Status',
        ]);

        foreach ($rows as $idx => $r) {
            $status_label = ($r->trend === 'increase') ? 'Increased' : (($r->trend === 'decrease') ? 'Decreased' : 'No Change');
            $diff_str     = ($r->diff_amount > 0 ? '+' : '') . number_format($r->diff_amount, 2, '.', '');
            $pct_str      = ($r->pct_change > 0 ? '+' : '') . number_format($r->pct_change, 2, '.', '') . '%';
            $ratio_str    = ($r->ratio !== null) ? number_format($r->ratio, 2, '.', '') . 'x' : '-';

            fputcsv($out, [
                $idx + 1,
                $r->client_sr_id,
                $r->name,
                $r->client_region,
                !empty($r->date_added) ? date('d-m-Y', strtotime($r->date_added)) : '-',
                number_format($r->closed_boq, 2, '.', ''),
                number_format($r->current_boq, 2, '.', ''),
                $diff_str,
                $pct_str,
                $ratio_str,
                $status_label,
            ]);
        }

        if (!empty($rows)) {
            fputcsv($out, []);
            $net_diff_str  = ($kpi['net_diff'] > 0 ? '+' : '') . number_format($kpi['net_diff'], 2, '.', '');
            $net_pct_str   = ($kpi['net_pct'] > 0 ? '+' : '') . number_format($kpi['net_pct'], 2, '.', '') . '%';
            $net_ratio_str = number_format($kpi['net_ratio'], 2, '.', '') . 'x';
            fputcsv($out, [
                'GRAND TOTAL',
                '',
                $kpi['total_clients'] . ' Clients',
                '',
                '',
                number_format($kpi['total_closed_boq'], 2, '.', ''),
                number_format($kpi['total_current_boq'], 2, '.', ''),
                $net_diff_str,
                $net_pct_str,
                $net_ratio_str,
                ($kpi['net_diff'] > 0.01) ? 'Net Increase' : (($kpi['net_diff'] < -0.01) ? 'Net Decrease' : 'Balanced'),
            ]);
        }

        fclose($out);
        exit;
    }

    /**
     * Export Admin BOQ Comparison Report to Landscape PDF using Dompdf.
     */
    public function export_boq_comparison_pdf()
    {
        if (!$this->_require_admin_only_report()) {
            return;
        }

        $result = $this->report_model->get_boq_comparison_data($this->_get_boq_comparison_filters());
        $rows   = $result['rows'];
        $kpi    = $result['kpi'];

        $prev_error_level    = error_reporting(0);
        $prev_display_errors = ini_get('display_errors');
        ini_set('display_errors', '0');

        $net_color = ($kpi['net_diff'] > 0.01) ? '#15803d' : (($kpi['net_diff'] < -0.01) ? '#dc2626' : '#334155');
        $net_bg    = ($kpi['net_diff'] > 0.01) ? '#dcfce7' : (($kpi['net_diff'] < -0.01) ? '#fee2e2' : '#f1f5f9');

        $html = '<!DOCTYPE html>
<html>
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
<title>BOQ Comparison Report</title>
<style>
    @page { margin: 14px 18px; }
    body { font-family: "DejaVu Sans", sans-serif; font-size: 8.5px; color: #1e293b; margin: 0; padding: 0; }
    .header { border-bottom: 2px solid #0f172a; padding-bottom: 6px; margin-bottom: 8px; }
    .header-table { width: 100%; border-collapse: collapse; }
    .title { font-size: 14px; font-weight: bold; color: #0f172a; }
    .subtitle { font-size: 8px; color: #64748b; margin-top: 2px; }
    .filter-bar { background: #f8fafc; border-left: 3px solid #2563eb; padding: 5px 8px; margin-bottom: 8px; font-size: 8px; }
    .kpi-table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
    .kpi-table td { border: 1px solid #cbd5e1; padding: 5px 8px; background: #f8fafc; width: 25%; }
    .kpi-lbl { font-size: 7.5px; text-transform: uppercase; color: #64748b; font-weight: bold; }
    .kpi-val { font-size: 11px; font-weight: bold; color: #0f172a; margin-top: 2px; }
    table.data-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
    table.data-table th { background: #0f172a; color: #ffffff; padding: 5px 6px; font-size: 7.5px; text-transform: uppercase; border: 1px solid #1e293b; text-align: left; }
    table.data-table td { padding: 4px 6px; border: 1px solid #e2e8f0; font-size: 8px; vertical-align: middle; word-wrap: break-word; }
    table.data-table tr:nth-child(even) td { background: #f8fafc; }
    .text-right { text-align: right !important; }
    .text-center { text-align: center !important; }
    .pill-inc { background: #dcfce7; color: #15803d; padding: 2px 5px; border-radius: 3px; font-weight: bold; display: inline-block; }
    .pill-dec { background: #fef2f2; color: #dc2626; padding: 2px 5px; border-radius: 3px; font-weight: bold; display: inline-block; }
    .pill-same { background: #f1f5f9; color: #475569; padding: 2px 5px; border-radius: 3px; font-weight: bold; display: inline-block; }
    .grand-row td { background: ' . $net_bg . ' !important; color: ' . $net_color . '; font-weight: bold; border-top: 2px solid #0f172a; }
</style>
</head>
<body>
<div class="header">
    <table class="header-table">
        <tr>
            <td>
                <div class="title">HC INTERIOR &mdash; CLOSED vs CURRENT BOQ COMPARISON REPORT</div>
                <div class="subtitle">Admin Only Report &bull; Generated on: ' . date('d-m-Y h:i A') . '</div>
            </td>
            <td class="text-right" style="font-size:8px; color:#475569;">
                Total Clients: <strong>' . (int)$kpi['total_clients'] . '</strong>
            </td>
        </tr>
    </table>
</div>
<div class="filter-bar"><strong>Applied Filters:</strong> ' . htmlspecialchars($result['filter_desc'], ENT_QUOTES, 'UTF-8') . '</div>
<table class="kpi-table">
    <tr>
        <td>
            <div class="kpi-lbl">Total Closed BOQ</div>
            <div class="kpi-val">&#8377; ' . number_format($kpi['total_closed_boq'], 2) . '</div>
        </td>
        <td>
            <div class="kpi-lbl">Total Current BOQ</div>
            <div class="kpi-val">&#8377; ' . number_format($kpi['total_current_boq'], 2) . '</div>
        </td>
        <td>
            <div class="kpi-lbl" style="color:#15803d;">Increased (' . (int)$kpi['increase_count'] . ' Clients)</div>
            <div class="kpi-val" style="color:#15803d;">+ &#8377; ' . number_format($kpi['total_increase_amt'], 2) . '</div>
        </td>
        <td>
            <div class="kpi-lbl" style="color:#dc2626;">Decreased (' . (int)$kpi['decrease_count'] . ' Clients)</div>
            <div class="kpi-val" style="color:#dc2626;">- &#8377; ' . number_format($kpi['total_decrease_amt'], 2) . '</div>
        </td>
    </tr>
</table>
<table class="data-table">
    <thead>
        <tr>
            <th style="width:4%;" class="text-center">#</th>
            <th style="width:11%;">Client ID</th>
            <th style="width:21%;">Client Name</th>
            <th style="width:11%;">Region</th>
            <th style="width:13%;" class="text-right">Closed BOQ Value</th>
            <th style="width:13%;" class="text-right">Current BOQ Value</th>
            <th style="width:13%;" class="text-right">Amount Diff (+/-)</th>
            <th style="width:14%;" class="text-right">% Increase / Ratio</th>
        </tr>
    </thead>
    <tbody>';

        if (empty($rows)) {
            $html .= '<tr><td colspan="8" class="text-center">No client BOQ records found matching selected filters.</td></tr>';
        } else {
            foreach ($rows as $idx => $r) {
                $cls       = ($r->trend === 'increase') ? 'pill-inc' : (($r->trend === 'decrease') ? 'pill-dec' : 'pill-same');
                $sign      = ($r->diff_amount > 0) ? '+' : (($r->diff_amount < 0) ? '-' : '');
                $abs_diff  = number_format(abs($r->diff_amount), 2);
                $pct_txt   = ($r->pct_change > 0 ? '+' : '') . number_format($r->pct_change, 2) . '%';
                $ratio_txt = ($r->ratio !== null) ? number_format($r->ratio, 2) . 'x' : '-';

                $html .= '<tr>
                    <td class="text-center">' . ($idx + 1) . '</td>
                    <td><strong>' . htmlspecialchars($r->client_sr_id, ENT_QUOTES, 'UTF-8') . '</strong></td>
                    <td>' . htmlspecialchars($r->name, ENT_QUOTES, 'UTF-8') . '</td>
                    <td>' . htmlspecialchars($r->client_region, ENT_QUOTES, 'UTF-8') . '</td>
                    <td class="text-right">&#8377; ' . number_format($r->closed_boq, 2) . '</td>
                    <td class="text-right">&#8377; ' . number_format($r->current_boq, 2) . '</td>
                    <td class="text-right"><span class="' . $cls . '">' . $sign . ' &#8377; ' . $abs_diff . '</span></td>
                    <td class="text-right"><span class="' . $cls . '">' . $pct_txt . ' (' . $ratio_txt . ')</span></td>
                </tr>';
            }

            $net_sign    = ($kpi['net_diff'] > 0) ? '+' : (($kpi['net_diff'] < 0) ? '-' : '');
            $net_pct_txt = ($kpi['net_pct'] > 0 ? '+' : '') . number_format($kpi['net_pct'], 2) . '%';
            $html .= '<tr class="grand-row">
                <td colspan="4" class="text-right">GRAND TOTAL (' . (int)$kpi['total_clients'] . ' Clients)</td>
                <td class="text-right">&#8377; ' . number_format($kpi['total_closed_boq'], 2) . '</td>
                <td class="text-right">&#8377; ' . number_format($kpi['total_current_boq'], 2) . '</td>
                <td class="text-right">' . $net_sign . ' &#8377; ' . number_format(abs($kpi['net_diff']), 2) . '</td>
                <td class="text-right">' . $net_pct_txt . ' (' . number_format($kpi['net_ratio'], 2) . 'x)</td>
            </tr>';
        }

        $html .= '</tbody></table></body></html>';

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

            $filename = 'BOQ_Comparison_Report_' . date('Y-m-d_His') . '.pdf';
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
}