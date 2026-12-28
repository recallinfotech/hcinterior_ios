<?php

if (!defined('BASEPATH'))
    exit('No direct script access allowed');

class Lead_payments extends Admin_Controller
{
    private $menu_id;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('lead_payments_model');
        $this->menu_id = get_any_field('tbl_menu', array('link' => 'admin/lead_payments'), 'menu_id');
        if (empty($this->menu_id)) {
            $this->menu_id = 226;
        }
    }

    /**
     * Check whether the current user can view Lead Payments.
     */
    private function _can_view_payment()
    {
        $user_type = $this->session->userdata('user_type');
        return (
            $user_type == 1 ||
            !empty(can_action('55', 'view')) ||
            !empty(can_action('226', 'view')) ||
            $this->_can_approve_payment() ||
            (function_exists('can_access_lead_payments_section') && can_access_lead_payments_section($this->session->userdata('user_id')))
        );
    }

    /**
     * Resolve visibility scope context:
     * - Admin / Approvers -> global ('all', user_ids = null)
     * - Department Heads  -> their team's added payments ('dept_head', user_ids = team IDs)
     * - Other staff/sales -> strictly payments added by themselves ('self', user_ids = [uid])
     */
    private function _get_scope_context()
    {
        return $this->lead_payments_model->get_payment_scope_context(
            $this->session->userdata('user_id'),
            $this->_can_approve_payment()
        );
    }

    private function _get_scope_user_id()
    {
        $ctx = $this->_get_scope_context();
        return $ctx['user_ids'];
    }

    /**
     * Check whether the current user can access Lead Payment Invoices / Receipts
     * (allows Lead Payments viewers as well as Leads viewers/editors).
     */
    private function _can_access_receipt()
    {
        return (
            $this->_can_view_payment() ||
            !empty(can_action('55', 'edited')) ||
            !empty(can_action('55', 'created'))
        );
    }

    /**
     * Check whether the current user can approve, reject, or revert lead payments
     * via the Operation Permission Matrix (Admin is always allowed).
     */
    private function _can_approve_payment()
    {
        if ($this->session->userdata('user_type') == 1) {
            return true;
        }
        return function_exists('check_permission') && check_permission('lead_payment_approve_reject');
    }

    /**
     * Main listing of all lead payments with KPI cards, lead filters, search, and approve options
     */
    public function index()
    {
        if (!$this->_can_view_payment()) {
            set_message('error', 'Access Denied: You do not have permission to view Lead Payments.');
            redirect('admin/dashboard');
        }

        $data['title'] = lang('lead_payments');
        $data['active'] = 1;

        // Capture filters from request
        $filters = array(
            'lead_id' => $this->input->get('lead_id', TRUE),
            'status' => $this->input->get('status', TRUE) ?: 'all',
            'search' => $this->input->get('search', TRUE),
            'payment_method' => $this->input->get('payment_method', TRUE),
            'start_date' => $this->input->get('start_date', TRUE),
            'end_date' => $this->input->get('end_date', TRUE)
        );
        $data['filters'] = $filters;

        $scope_ctx = $this->_get_scope_context();
        $scope_user_id = $scope_ctx['user_ids'];

        // 1. Fetch only leads that have payments (scoped to current user/team)
        $data['leads_with_payments'] = $this->lead_payments_model->get_leads_with_payments($scope_user_id);

        // 2. Compute KPI Metrics
        $data['kpi'] = $this->lead_payments_model->get_payment_kpis($filters, $scope_user_id);

        // Global KPI counts (unfiltered for top summary comparison, within user/team scope)
        $data['global_kpi'] = $this->lead_payments_model->get_payment_kpis(array(), $scope_user_id);

        // 3. Fetch Payments matching filters & group by lead for accordion view
        $data['payments'] = $this->lead_payments_model->get_lead_payments($filters, $scope_user_id);
        $data['grouped_leads'] = $this->lead_payments_model->group_payments_by_lead($data['payments']);
        $data['scope_ctx'] = $scope_ctx;
        $data['is_scoped_user'] = ($scope_ctx['scope_mode'] !== 'all');

        // Permissions flags
        $user_type = $this->session->userdata('user_type');
        $is_dm_manager = ($this->session->userdata('designations_id') == 158);
        $data['can_approve'] = $this->_can_approve_payment();
        $data['can_delete'] = ($user_type == 1 || (!empty(can_action('55', 'deleted')) && !$is_dm_manager));

        $data['subview'] = $this->load->view('admin/lead_payments/manage_lead_payments', $data, TRUE);
        $this->load->view('admin/_layout_main', $data);
    }

    /**
     * Approve a lead payment
     */
    public function approve_payment($id = NULL)
    {
        if (!$this->_can_approve_payment()) {
            if ($this->input->is_ajax_request()) {
                echo json_encode(array('status' => 'error', 'message' => 'You do not have permission to approve lead payments.'));
                exit();
            }
            set_message('error', 'You do not have permission to approve lead payments.');
            redirect('admin/lead_payments');
        }

        if (empty($id)) {
            $id = $this->input->post('id', TRUE);
        }

        $payment = $this->lead_payments_model->get_single_payment($id, $this->_get_scope_user_id());
        if (empty($payment)) {
            if ($this->input->is_ajax_request()) {
                echo json_encode(array('status' => 'error', 'message' => 'Payment record not found.'));
                exit();
            }
            set_message('error', 'Payment record not found.');
            redirect('admin/lead_payments');
        }

        $remarks = $this->input->post('remarks', TRUE);
        $update_data = array(
            'status' => 'approved',
            'approved_by' => $this->session->userdata('user_id'),
            'approved_date' => date('Y-m-d H:i:s'),
            'approval_remarks' => !empty($remarks) ? $remarks : 'Approved by ' . $this->session->userdata('name'),
            'rejected_by' => NULL,
            'rejected_date' => NULL,
            'rejection_reason' => NULL,
            'updated_at' => date('Y-m-d H:i:s')
        );

        $this->db->where('id', $id)->update('tbl_client_lead_payment', $update_data);

        // Activity log
        $activity = array(
            'user' => $this->session->userdata('user_id'),
            'module' => 'leads',
            'module_field_id' => $payment->lead_id,
            'activity' => 'activity_approve_lead_payment',
            'icon' => 'fa-check-circle',
            'link' => 'admin/lead_payments',
            'value1' => '₹ ' . number_format($payment->advance_payment, 2) . ' (Lead #' . $payment->lead_id . ')'
        );
        $this->lead_payments_model->_table_name = 'tbl_activities';
        $this->lead_payments_model->_primary_key = 'activities_id';
        $this->lead_payments_model->save($activity);

        $msg = 'Lead payment of ₹ ' . number_format($payment->advance_payment, 2) . ' approved successfully!';
        if ($this->input->is_ajax_request()) {
            echo json_encode(array(
                'status' => 'success',
                'message' => $msg,
                'approved_by' => $this->session->userdata('name') ?: $this->session->userdata('username'),
                'approved_date' => date('d M Y, h:i A')
            ));
            exit();
        }

        set_message('success', $msg);
        redirect('admin/lead_payments');
    }

    /**
     * Reject a lead payment with a mandatory reason
     */
    public function reject_payment($id = NULL)
    {
        if (!$this->_can_approve_payment()) {
            if ($this->input->is_ajax_request()) {
                echo json_encode(array('status' => 'error', 'message' => 'You do not have permission to reject lead payments.'));
                exit();
            }
            set_message('error', 'You do not have permission to reject lead payments.');
            redirect('admin/lead_payments');
        }

        if (empty($id)) {
            $id = $this->input->post('id', TRUE);
        }

        $reason = trim($this->input->post('reason', TRUE) ?: '');
        if (empty($reason)) {
            if ($this->input->is_ajax_request()) {
                echo json_encode(array('status' => 'error', 'message' => 'Please provide a valid rejection reason.'));
                exit();
            }
            set_message('error', 'Please provide a valid rejection reason.');
            redirect('admin/lead_payments');
        }

        $payment = $this->lead_payments_model->get_single_payment($id, $this->_get_scope_user_id());
        if (empty($payment)) {
            if ($this->input->is_ajax_request()) {
                echo json_encode(array('status' => 'error', 'message' => 'Payment record not found.'));
                exit();
            }
            set_message('error', 'Payment record not found.');
            redirect('admin/lead_payments');
        }

        $update_data = array(
            'status' => 'rejected',
            'rejected_by' => $this->session->userdata('user_id'),
            'rejected_date' => date('Y-m-d H:i:s'),
            'rejection_reason' => $reason,
            'approved_by' => NULL,
            'approved_date' => NULL,
            'approval_remarks' => NULL,
            'updated_at' => date('Y-m-d H:i:s')
        );

        $this->db->where('id', $id)->update('tbl_client_lead_payment', $update_data);

        // Activity log
        $activity = array(
            'user' => $this->session->userdata('user_id'),
            'module' => 'leads',
            'module_field_id' => $payment->lead_id,
            'activity' => 'activity_reject_lead_payment',
            'icon' => 'fa-times-circle',
            'link' => 'admin/lead_payments',
            'value1' => '₹ ' . number_format($payment->advance_payment, 2) . ' (Lead #' . $payment->lead_id . ' - Reason: ' . substr($reason, 0, 50) . ')'
        );
        $this->lead_payments_model->_table_name = 'tbl_activities';
        $this->lead_payments_model->_primary_key = 'activities_id';
        $this->lead_payments_model->save($activity);

        $msg = 'Lead payment of ₹ ' . number_format($payment->advance_payment, 2) . ' rejected.';
        if ($this->input->is_ajax_request()) {
            echo json_encode(array(
                'status' => 'success',
                'message' => $msg,
                'rejected_by' => $this->session->userdata('name') ?: $this->session->userdata('username'),
                'rejected_date' => date('d M Y, h:i A'),
                'reason' => $reason
            ));
            exit();
        }

        set_message('warning', $msg);
        redirect('admin/lead_payments');
    }

    /**
     * Revert approval or rejection to pending
     */
    public function unapprove_payment($id = NULL)
    {
        if (!$this->_can_approve_payment()) {
            if ($this->input->is_ajax_request()) {
                echo json_encode(array('status' => 'error', 'message' => 'Permission denied.'));
                exit();
            }
            set_message('error', 'Permission denied.');
            redirect('admin/lead_payments');
        }

        if (empty($id)) {
            $id = $this->input->post('id', TRUE);
        }

        $payment = $this->lead_payments_model->get_single_payment($id, $this->_get_scope_user_id());
        if (empty($payment)) {
            if ($this->input->is_ajax_request()) {
                echo json_encode(array('status' => 'error', 'message' => 'Payment record not found.'));
                exit();
            }
            set_message('error', 'Payment record not found.');
            redirect('admin/lead_payments');
        }

        $update_data = array(
            'status' => 'pending',
            'approved_by' => NULL,
            'approved_date' => NULL,
            'approval_remarks' => NULL,
            'rejected_by' => NULL,
            'rejected_date' => NULL,
            'rejection_reason' => NULL,
            'updated_at' => date('Y-m-d H:i:s')
        );

        $this->db->where('id', $id)->update('tbl_client_lead_payment', $update_data);

        $msg = 'Lead payment reverted to pending status!';
        if ($this->input->is_ajax_request()) {
            echo json_encode(array('status' => 'success', 'message' => $msg));
            exit();
        }

        set_message('success', $msg);
        redirect('admin/lead_payments');
    }

    /**
     * AJAX endpoint to fetch full payment details for the View modal
     */
    public function get_details($id)
    {
        if (!$this->_can_view_payment()) {
            echo json_encode(array('status' => 'error', 'message' => 'Permission denied.'));
            exit();
        }
        $payment = $this->lead_payments_model->get_single_payment($id, $this->_get_scope_user_id());
        if (empty($payment)) {
            echo json_encode(array('status' => 'error', 'message' => 'Payment not found'));
            exit();
        }

        // Process file attachment
        $file_info = null;
        if (!empty($payment->payment_file)) {
            $decoded = json_decode($payment->payment_file, true);
            if (is_array($decoded)) {
                $file_info = array(
                    'path' => base_url($decoded['path'] ?? ''),
                    'name' => $decoded['fileName'] ?? basename($decoded['path'] ?? ''),
                    'ext' => strtolower(pathinfo($decoded['path'] ?? '', PATHINFO_EXTENSION))
                );
            } else {
                $file_info = array(
                    'path' => base_url($payment->payment_file),
                    'name' => basename($payment->payment_file),
                    'ext' => strtolower(pathinfo($payment->payment_file, PATHINFO_EXTENSION))
                );
            }
        }

        $customer_display_name = !empty($payment->contact_name) ? $payment->contact_name : (!empty($payment->lead_name) ? $payment->lead_name : 'Lead #' . $payment->lead_id);

        $response = array(
            'status' => 'success',
            'data' => array(
                'id' => $payment->id,
                'lead_id' => $payment->lead_id,
                'lead_name' => $payment->lead_name,
                'contact_name' => $payment->contact_name,
                'display_name' => $customer_display_name,
                'mobile' => $payment->mobile ?: $payment->phone ?: '-',
                'email' => $payment->email ?: '-',
                'city' => $payment->city ?: '-',
                'lead_status' => $payment->lead_status ?: 'Open',
                'lead_url' => base_url('admin/leads/leads_details/' . $payment->lead_id . '/payment'),
                'invoice_pdf_url' => base_url('admin/lead_payments/invoice_pdf/' . $payment->id),
                'raw_email' => trim((string)($payment->email ?? '')),
                'advance_payment' => number_format($payment->advance_payment, 2),
                'advance_payment_raw' => floatval($payment->advance_payment),
                'boq_amount' => number_format($payment->boq_amount, 2),
                'percentage' => ($payment->boq_amount > 0) ? round(($payment->advance_payment / $payment->boq_amount) * 100, 1) : 0,
                'payment_date' => !empty($payment->payment_date) ? date('d M Y', strtotime($payment->payment_date)) : '-',
                'payment_method' => $payment->payment_method ?: 'Bank Transfer',
                'transaction_id' => $payment->transaction_id ?: 'N/A',
                'proposal_ref_no' => $payment->proposal_ref_no ?: '-',
                'proposal_url' => !empty($payment->proposal_id) ? base_url('admin/proposals/createnewproposal/edit_proposals/' . $payment->proposal_id) : '',
                'payment_notes' => $payment->payment_notes ?: '-',
                'created_by' => $payment->created_by_username ?: 'System',
                'createdate' => !empty($payment->createdate) ? date('d M Y, h:i A', strtotime($payment->createdate)) : '-',
                'payment_status' => $payment->status ?: 'pending',
                'approved_by' => $payment->approved_by_username ?: '-',
                'approved_date' => !empty($payment->approved_date) ? date('d M Y, h:i A', strtotime($payment->approved_date)) : '-',
                'approval_remarks' => $payment->approval_remarks ?: '',
                'rejected_by' => $payment->rejected_by_username ?: '-',
                'rejected_date' => !empty($payment->rejected_date) ? date('d M Y, h:i A', strtotime($payment->rejected_date)) : '-',
                'rejection_reason' => $payment->rejection_reason ?: '',
                'file' => $file_info
            )
        );

        echo json_encode($response);
        exit();
    }

    /**
     * Render simple Invoice / Payment Receipt PDF for a single lead payment entry
     */
    public function invoice_pdf($payment_id = NULL)
    {
        if (!$this->_can_access_receipt()) {
            set_message('error', 'Access Denied: You do not have permission to view payment invoices.');
            redirect('admin/dashboard');
        }

        if (empty($payment_id) || !is_numeric($payment_id)) {
            set_message('error', 'Invalid payment record.');
            redirect('admin/lead_payments');
        }

        $invoice_data = $this->lead_payments_model->build_invoice_data(intval($payment_id), null, $this->_get_scope_user_id());
        if (empty($invoice_data)) {
            set_message('error', 'Payment record not found or access denied.');
            redirect('admin/lead_payments');
        }

        $this->lead_payments_model->generate_lead_invoice_pdf($invoice_data, false);
    }

    /**
     * Render consolidated simple Invoice / Payment Receipt PDF for all payments of a Lead
     */
    public function lead_invoice_pdf($lead_id = NULL)
    {
        if (!$this->_can_access_receipt()) {
            set_message('error', 'Access Denied: You do not have permission to view payment invoices.');
            redirect('admin/dashboard');
        }

        if (empty($lead_id) || !is_numeric($lead_id)) {
            set_message('error', 'Invalid lead ID.');
            redirect('admin/lead_payments');
        }

        $invoice_data = $this->lead_payments_model->build_invoice_data(null, intval($lead_id), $this->_get_scope_user_id());
        if (empty($invoice_data)) {
            set_message('error', 'No payment records found for this lead or access denied.');
            redirect('admin/leads/leads_details/' . intval($lead_id) . '/payment');
        }

        $this->lead_payments_model->generate_lead_invoice_pdf($invoice_data, false);
    }

    /**
     * AJAX endpoint to email a Lead Payment Invoice / Receipt PDF to the client
     */
    public function send_receipt_email()
    {
        header('Content-Type: application/json');

        if (!$this->_can_access_receipt()) {
            echo json_encode(array('status' => 'error', 'message' => 'Permission denied.'));
            exit();
        }

        $payment_id = intval($this->input->post('payment_id', TRUE));
        $lead_id = intval($this->input->post('lead_id', TRUE));
        $recipient_email = trim((string)$this->input->post('recipient_email', TRUE));
        $cc_email = trim((string)$this->input->post('cc_email', TRUE));
        $custom_message = trim((string)$this->input->post('custom_message', TRUE));

        if ($payment_id <= 0 && $lead_id <= 0) {
            echo json_encode(array('status' => 'error', 'message' => 'Missing payment or lead identifier.'));
            exit();
        }

        $result = $this->lead_payments_model->send_invoice_email(
            $recipient_email,
            $payment_id > 0 ? $payment_id : null,
            $lead_id > 0 ? $lead_id : null,
            $cc_email,
            $custom_message,
            $this->_get_scope_user_id()
        );

        echo json_encode($result);
        exit();
    }
}
