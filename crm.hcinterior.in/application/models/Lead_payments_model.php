<?php

if (!defined('BASEPATH'))
    exit('No direct script access allowed');

class Lead_payments_model extends MY_Model
{
    public $_table_name = 'tbl_client_lead_payment';
    public $_primary_key = 'id';
    public $_order_by = 'payment_date';

    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Determine visibility scope for Lead Payments:
     * - Admin / Approve-Reject permission -> All payment records ('all')
     * - Department Head -> All payment records created by their department team ('dept_head')
     * - Other users (even if multiple users are assigned to the lead) -> Only payment records added by themselves ('self')
     */
    public function get_payment_scope_context($user_id = null, $can_approve = false)
    {
        $uid = $user_id !== null ? intval($user_id) : intval($this->session->userdata('user_id'));
        $user_type = intval($this->session->userdata('user_type'));

        if ($user_type === 1 || $can_approve) {
            return array(
                'scope_mode'  => 'all',
                'user_ids'    => null,
                'scope_label' => 'All Payments',
                'dept_names'  => array(),
            );
        }

        if ($uid <= 0) {
            return array(
                'scope_mode'  => 'self',
                'user_ids'    => array(),
                'scope_label' => 'My Added Payments Only',
                'dept_names'  => array(),
            );
        }

        if (function_exists('get_department_head_lead_payment_scope')) {
            $dh = get_department_head_lead_payment_scope($uid);
            if (!empty($dh['is_dept_head'])) {
                $dept_label = !empty($dh['dept_names']) ? implode(', ', $dh['dept_names']) : 'My Team';
                return array(
                    'scope_mode'  => 'dept_head',
                    'user_ids'    => $dh['user_ids'],
                    'scope_label' => 'Team Payments (' . $dept_label . ')',
                    'dept_names'  => $dh['dept_names'],
                );
            }
        }

        return array(
            'scope_mode'  => 'self',
            'user_ids'    => array($uid),
            'scope_label' => 'My Added Payments Only',
            'dept_names'  => array(),
        );
    }

    /**
     * Restrict lead payment queries strictly to creator user IDs when scoped.
     * Ensures when multiple users share an assigned lead, only the member who added
     * the payment (or their Department Head) can view it here.
     */
    private function _apply_lead_scope($scope_user_ids = null, $payment_alias = 'p', $lead_alias = 'l')
    {
        if ($scope_user_ids === null) {
            return;
        }

        $ids = is_array($scope_user_ids) ? $scope_user_ids : array($scope_user_ids);
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (empty($ids)) {
            $this->db->where('1', 0);
            return;
        }

        $this->db->where_in("{$payment_alias}.created_by", $ids);
    }

    /**
     * Get distinct leads that have at least one payment recorded.
     * "only vahi leads hongi jiski payment ayi hogi okay"
     */
    public function get_leads_with_payments($scope_user_id = null)
    {
        $this->db->select('l.leads_id, l.lead_name, l.contact_name, l.organization, l.phone, l.mobile, l.email, l.city,
            COUNT(p.id) as payment_count,
            COALESCE(SUM(p.advance_payment), 0) as total_advance_received
        ');
        $this->db->from('tbl_client_lead_payment p');
        $this->db->join('tbl_leads l', 'l.leads_id = p.lead_id', 'inner');
        $this->_apply_lead_scope($scope_user_id, 'p', 'l');
        $this->db->group_by('l.leads_id');
        $this->db->order_by('l.contact_name ASC, l.lead_name ASC');
        return $this->db->get()->result();
    }

    /**
     * Fetch lead payments with filters
     */
    public function get_lead_payments($filters = array(), $scope_user_id = null)
    {
        $this->db->select('p.*,
            l.lead_name, l.contact_name, l.organization, l.phone, l.mobile, l.email, l.address, l.city, l.state, l.lead_status_id,
            ls.lead_status,
            u_cr.username as created_by_username,
            u_ap.username as approved_by_username,
            u_rj.username as rejected_by_username,
            prop.ref_no as boq_ref_no, prop.grand_total as boq_grand_total, prop.totalToBePaid as boq_total_to_be_paid
        ');
        $this->db->from('tbl_client_lead_payment p');
        $this->db->join('tbl_leads l', 'l.leads_id = p.lead_id', 'left');
        $this->db->join('tbl_lead_status ls', 'ls.lead_status_id = l.lead_status_id', 'left');
        $this->db->join('tbl_users u_cr', 'u_cr.user_id = p.created_by', 'left');
        $this->db->join('tbl_users u_ap', 'u_ap.user_id = p.approved_by', 'left');
        $this->db->join('tbl_users u_rj', 'u_rj.user_id = p.rejected_by', 'left');
        $this->db->join('proposals prop', 'prop.id = p.proposal_id', 'left');
        $this->_apply_lead_scope($scope_user_id, 'p', 'l');

        // Filter: Lead ID
        if (!empty($filters['lead_id'])) {
            $this->db->where('p.lead_id', intval($filters['lead_id']));
        }

        // Filter: Status (pending / approved)
        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            $this->db->where('p.status', $filters['status']);
        }

        // Filter: Payment Method
        if (!empty($filters['payment_method'])) {
            $this->db->where('p.payment_method', $filters['payment_method']);
        }

        // Filter: Date Range
        if (!empty($filters['start_date'])) {
            $this->db->where('p.payment_date >=', $filters['start_date']);
        }
        if (!empty($filters['end_date'])) {
            $this->db->where('p.payment_date <=', $filters['end_date']);
        }

        // Filter: Search Keyword
        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $this->db->group_start();
            $this->db->like('l.lead_name', $search);
            $this->db->or_like('l.contact_name', $search);
            $this->db->or_like('l.mobile', $search);
            $this->db->or_like('l.phone', $search);
            $this->db->or_like('l.email', $search);
            $this->db->or_like('p.transaction_id', $search);
            $this->db->or_like('p.proposal_ref_no', $search);
            $this->db->or_like('p.payment_method', $search);
            $this->db->or_like('p.lead_id', $search);
            $this->db->group_end();
        }

        $this->db->order_by('p.payment_date', 'DESC');
        $this->db->order_by('p.id', 'DESC');

        return $this->db->get()->result();
    }

    /**
     * Compute KPI statistics across lead payments
     */
    public function get_payment_kpis($filters = array(), $scope_user_id = null)
    {
        $this->db->select('
            COUNT(p.id) as total_payments,
            COALESCE(SUM(p.advance_payment), 0) as total_collected,
            COALESCE(SUM(CASE WHEN p.status = "pending" THEN 1 ELSE 0 END), 0) as total_pending_count,
            COALESCE(SUM(CASE WHEN p.status = "pending" THEN p.advance_payment ELSE 0 END), 0) as total_pending_amount,
            COALESCE(SUM(CASE WHEN p.status = "approved" THEN 1 ELSE 0 END), 0) as total_approved_count,
            COALESCE(SUM(CASE WHEN p.status = "approved" THEN p.advance_payment ELSE 0 END), 0) as total_approved_amount,
            COALESCE(SUM(CASE WHEN p.status = "rejected" THEN 1 ELSE 0 END), 0) as total_rejected_count,
            COALESCE(SUM(CASE WHEN p.status = "rejected" THEN p.advance_payment ELSE 0 END), 0) as total_rejected_amount,
            COUNT(DISTINCT p.lead_id) as total_leads_count
        ');
        $this->db->from('tbl_client_lead_payment p');
        $this->db->join('tbl_leads l', 'l.leads_id = p.lead_id', 'left');
        $this->_apply_lead_scope($scope_user_id, 'p', 'l');

        if (!empty($filters['lead_id'])) {
            $this->db->where('p.lead_id', intval($filters['lead_id']));
        }
        if (!empty($filters['start_date'])) {
            $this->db->where('p.payment_date >=', $filters['start_date']);
        }
        if (!empty($filters['end_date'])) {
            $this->db->where('p.payment_date <=', $filters['end_date']);
        }

        return $this->db->get()->row();
    }

    /**
     * Get complete details of a single lead payment
     */
    public function get_single_payment($id, $scope_user_id = null)
    {
        $this->db->select('p.*,
            l.lead_name, l.contact_name, l.organization, l.phone, l.mobile, l.email, l.address, l.city, l.state, l.lead_status_id,
            ls.lead_status,
            u_cr.username as created_by_username,
            u_ap.username as approved_by_username,
            u_rj.username as rejected_by_username,
            prop.ref_no as boq_ref_no, prop.grand_total as boq_grand_total, prop.totalToBePaid as boq_total_to_be_paid
        ');
        $this->db->from('tbl_client_lead_payment p');
        $this->db->join('tbl_leads l', 'l.leads_id = p.lead_id', 'left');
        $this->db->join('tbl_lead_status ls', 'ls.lead_status_id = l.lead_status_id', 'left');
        $this->db->join('tbl_users u_cr', 'u_cr.user_id = p.created_by', 'left');
        $this->db->join('tbl_users u_ap', 'u_ap.user_id = p.approved_by', 'left');
        $this->db->join('tbl_users u_rj', 'u_rj.user_id = p.rejected_by', 'left');
        $this->db->join('proposals prop', 'prop.id = p.proposal_id', 'left');
        $this->_apply_lead_scope($scope_user_id, 'p', 'l');
        $this->db->where('p.id', intval($id));
        return $this->db->get()->row();
    }

    /**
     * Group a flat payment list by lead_id for accordion display.
     * Preserves latest-activity lead ordering from SQL query.
     */
    public function group_payments_by_lead($payments)
    {
        $grouped = array();
        if (empty($payments)) {
            return $grouped;
        }

        foreach ($payments as $p) {
            $lid = intval($p->lead_id);
            if (!isset($grouped[$lid])) {
                $display_name = !empty($p->contact_name)
                    ? $p->contact_name
                    : (!empty($p->lead_name) ? $p->lead_name : 'Lead #' . $lid);

                $g = new stdClass();
                $g->lead_id = $lid;
                $g->client_id = intval($p->client_id ?? 0);
                $g->lead_name = $p->lead_name ?? '';
                $g->contact_name = $p->contact_name ?? '';
                $g->organization = $p->organization ?? '';
                $g->display_name = $display_name;
                $g->phone = $p->phone ?? '';
                $g->mobile = $p->mobile ?? '';
                $g->email = $p->email ?? '';
                $g->address = $p->address ?? '';
                $g->city = $p->city ?? '';
                $g->state = $p->state ?? '';
                $g->lead_status = $p->lead_status ?? '';
                $g->latest_payment_date = $p->payment_date ?? '';
                $g->latest_createdate = $p->createdate ?? '';
                $g->boq_amount = 0.00;
                $g->total_active_advance = 0.00;
                $g->total_all_advance = 0.00;
                $g->total_approved_advance = 0.00;
                $g->total_pending_advance = 0.00;
                $g->total_rejected_advance = 0.00;
                $g->approved_count = 0;
                $g->pending_count = 0;
                $g->rejected_count = 0;
                $g->payment_count = 0;
                $g->payments = array();
                $grouped[$lid] = $g;
            }

            $g = $grouped[$lid];
            $g->payments[] = $p;
            $g->payment_count++;

            $adv = floatval($p->advance_payment ?? 0);
            $g->total_all_advance += $adv;

            $st = strtolower($p->status ?? 'pending');
            if ($st === 'approved') {
                $g->approved_count++;
                $g->total_approved_advance += $adv;
                $g->total_active_advance += $adv;
            } elseif ($st === 'rejected') {
                $g->rejected_count++;
                $g->total_rejected_advance += $adv;
            } else {
                $g->pending_count++;
                $g->total_pending_advance += $adv;
                $g->total_active_advance += $adv;
            }

            // Pick best available BOQ reference amount (latest non-zero proposal total or payment boq_amount)
            if ($g->boq_amount <= 0) {
                if (!empty($p->boq_total_to_be_paid) && floatval($p->boq_total_to_be_paid) > 0) {
                    $g->boq_amount = floatval($p->boq_total_to_be_paid);
                } elseif (!empty($p->boq_grand_total) && floatval($p->boq_grand_total) > 0) {
                    $g->boq_amount = floatval($p->boq_grand_total);
                } elseif (!empty($p->boq_amount) && floatval($p->boq_amount) > 0) {
                    $g->boq_amount = floatval($p->boq_amount);
                }
            }
        }

        return array_values($grouped);
    }

    /**
     * Build normalized invoice dataset for either a single payment_id
     * or a consolidated lead_id invoice.
     */
    public function build_invoice_data($payment_id = null, $lead_id = null, $scope_user_id = null)
    {
        $is_single_payment = false;
        $line_items = array();
        $lead = null;
        $boq_amount = 0.00;
        $boq_ref_no = '';

        if (!empty($payment_id)) {
            $single = $this->get_single_payment($payment_id, $scope_user_id);
            if (empty($single)) {
                return null;
            }
            $is_single_payment = true;
            $lead_id = intval($single->lead_id);
            $line_items = array($single);

            $lead = (object)array(
                'leads_id' => $lead_id,
                'lead_name' => $single->lead_name ?? '',
                'contact_name' => $single->contact_name ?? '',
                'organization' => $single->organization ?? '',
                'phone' => $single->phone ?? '',
                'mobile' => $single->mobile ?? '',
                'email' => $single->email ?? '',
                'address' => $single->address ?? '',
                'city' => $single->city ?? '',
                'state' => $single->state ?? '',
                'converted_client_id' => $single->client_id ?? 0,
            );

            if (!empty($single->boq_total_to_be_paid) && floatval($single->boq_total_to_be_paid) > 0) {
                $boq_amount = floatval($single->boq_total_to_be_paid);
            } elseif (!empty($single->boq_grand_total) && floatval($single->boq_grand_total) > 0) {
                $boq_amount = floatval($single->boq_grand_total);
            } elseif (!empty($single->boq_amount) && floatval($single->boq_amount) > 0) {
                $boq_amount = floatval($single->boq_amount);
            }
            $boq_ref_no = $single->boq_ref_no ?: ($single->proposal_ref_no ?: '');
        } elseif (!empty($lead_id)) {
            $lead_id = intval($lead_id);
            $this->db->select('l.*, ls.lead_status')
                ->from('tbl_leads l')
                ->join('tbl_lead_status ls', 'ls.lead_status_id = l.lead_status_id', 'left')
                ->where('l.leads_id', $lead_id);
            if ($scope_user_id !== null) {
                $scope_ids = is_array($scope_user_id) ? $scope_user_id : array($scope_user_id);
                $scope_ids = array_values(array_unique(array_filter(array_map('intval', $scope_ids))));
                if (empty($scope_ids)) {
                    return null;
                }
                $id_csv = implode(',', $scope_ids);
                $this->db->where(
                    "EXISTS (SELECT 1 FROM tbl_client_lead_payment p_own WHERE p_own.lead_id = l.leads_id AND p_own.created_by IN ({$id_csv}))",
                    NULL,
                    FALSE
                );
            }
            $lead = $this->db->get()->row();
            if (empty($lead)) {
                return null;
            }
        } else {
            return null;
        }

        // Fetch all payments on this lead within scope for cumulative totals (and line items in consolidated mode)
        $this->db
            ->select('p.*, prop.ref_no as boq_ref_no, prop.grand_total as boq_grand_total, prop.totalToBePaid as boq_total_to_be_paid')
            ->from('tbl_client_lead_payment p')
            ->join('proposals prop', 'prop.id = p.proposal_id', 'left')
            ->where('p.lead_id', $lead_id);
        if ($scope_user_id !== null) {
            $scope_ids = is_array($scope_user_id) ? $scope_user_id : array($scope_user_id);
            $scope_ids = array_values(array_unique(array_filter(array_map('intval', $scope_ids))));
            if (empty($scope_ids)) {
                return null;
            }
            $this->db->where_in('p.created_by', $scope_ids);
        }
        $all_lead_payments = $this->db
            ->order_by('p.payment_date', 'ASC')
            ->order_by('p.id', 'ASC')
            ->get()
            ->result();

        if (!$is_single_payment) {
            if (empty($all_lead_payments)) {
                return null;
            }
            $active_items = array();
            foreach ($all_lead_payments as $lp) {
                if (strtolower($lp->status ?? 'pending') !== 'rejected') {
                    $active_items[] = $lp;
                }
            }
            $line_items = !empty($active_items) ? $active_items : $all_lead_payments;
        }

        $total_lead_received = 0.00;
        foreach ($all_lead_payments as $lp) {
            if (strtolower($lp->status ?? 'pending') !== 'rejected') {
                $total_lead_received += floatval($lp->advance_payment ?? 0);
            }
        }

        // Fallback BOQ lookup from latest quotation if not yet determined
        if ($boq_amount <= 0) {
            $this->db->select('id, ref_no, grand_total, totalToBePaid');
            $this->db->from('proposals');
            $this->db->group_start();
            $this->db->where('lead_id', $lead_id);
            if (!empty($lead->converted_client_id)) {
                $this->db->or_where('client_id', intval($lead->converted_client_id));
            }
            $this->db->group_end();
            $this->db->order_by('id', 'DESC');
            $this->db->limit(1);
            $latest_prop = $this->db->get()->row();
            if (!empty($latest_prop)) {
                if (!empty($latest_prop->totalToBePaid) && floatval($latest_prop->totalToBePaid) > 0) {
                    $boq_amount = floatval($latest_prop->totalToBePaid);
                } elseif (!empty($latest_prop->grand_total) && floatval($latest_prop->grand_total) > 0) {
                    $boq_amount = floatval($latest_prop->grand_total);
                }
                if (empty($boq_ref_no) && !empty($latest_prop->ref_no)) {
                    $boq_ref_no = $latest_prop->ref_no;
                }
            }
        }
        if ($boq_amount <= 0 && !empty($all_lead_payments)) {
            $last_lp = end($all_lead_payments);
            $boq_amount = floatval($last_lp->boq_amount ?? 0);
            if (empty($boq_ref_no)) {
                $boq_ref_no = $last_lp->proposal_ref_no ?: ($last_lp->boq_ref_no ?: '');
            }
        }

        $invoice_total_amount = 0.00;
        foreach ($line_items as $li) {
            if ($is_single_payment || strtolower($li->status ?? 'pending') !== 'rejected') {
                $invoice_total_amount += floatval($li->advance_payment ?? 0);
            }
        }

        $pending_balance = ($boq_amount > 0) ? max(0.00, $boq_amount - $total_lead_received) : 0.00;

        $customer_name = !empty($lead->contact_name)
            ? $lead->contact_name
            : (!empty($lead->lead_name) ? $lead->lead_name : 'Lead #' . $lead_id);
        $customer_phone = !empty($lead->mobile) ? $lead->mobile : ($lead->phone ?? '');
        $addr_parts = array_filter(array(
            trim((string)($lead->address ?? '')),
            trim((string)($lead->city ?? '')),
            trim((string)($lead->state ?? '')),
        ));
        $customer_address = implode(', ', $addr_parts);

        $company_logo = config_item('company_logo');
        $logo_data_uri = '';
        if (!empty($company_logo)) {
            $logo_rel = ltrim(str_replace('\\', '/', $company_logo), '/');
            $logo_abs = FCPATH . $logo_rel;
            if (is_file($logo_abs) && is_readable($logo_abs)) {
                $ext = strtolower(pathinfo($logo_abs, PATHINFO_EXTENSION));
                $mime = ($ext === 'jpg' || $ext === 'jpeg') ? 'image/jpeg' : (($ext === 'gif') ? 'image/gif' : 'image/png');
                $raw = @file_get_contents($logo_abs);
                if ($raw !== false) {
                    $logo_data_uri = 'data:' . $mime . ';base64,' . base64_encode($raw);
                }
            }
        }

        $company_name = trim((string)config_item('company_name')) ?: 'High Creation Interior';
        $company_addr_parts = array_filter(array(
            trim((string)config_item('company_address')),
            (trim((string)config_item('company_city')) !== 'aaa') ? trim((string)config_item('company_city')) : ''
        ));
        $company = array(
            'name' => $company_name,
            'address' => implode(', ', $company_addr_parts),
            'phone' => trim((string)config_item('company_phone')),
            'email' => trim((string)config_item('company_email')) ?: 'accounts@hcinterior.in',
        );

        if ($is_single_payment) {
            $first_item = $line_items[0];
            $invoice_no = 'HCIP/INV/LD-' . $lead_id . '/' . str_pad($first_item->id, 4, '0', STR_PAD_LEFT);
            $invoice_date = !empty($first_item->payment_date)
                ? date('d M Y', strtotime($first_item->payment_date))
                : (!empty($first_item->createdate) ? date('d M Y', strtotime($first_item->createdate)) : date('d M Y'));
            $invoice_title = 'PAYMENT INVOICE / RECEIPT';
        } else {
            $invoice_no = 'HCIP/INV/LD-' . $lead_id;
            $last_item = end($line_items);
            $invoice_date = !empty($last_item->payment_date)
                ? date('d M Y', strtotime($last_item->payment_date))
                : date('d M Y');
            $invoice_title = 'PAYMENT INVOICE SUMMARY';
        }

        return array(
            'is_single_payment' => $is_single_payment,
            'payment_id' => $is_single_payment ? intval($line_items[0]->id) : null,
            'lead_id' => $lead_id,
            'lead' => $lead,
            'invoice_title' => $invoice_title,
            'invoice_no' => $invoice_no,
            'invoice_date' => $invoice_date,
            'customer_name' => $customer_name,
            'customer_phone' => $customer_phone,
            'customer_email' => trim((string)($lead->email ?? '')),
            'customer_address' => $customer_address,
            'boq_ref_no' => $boq_ref_no,
            'boq_amount' => $boq_amount,
            'total_lead_received' => $total_lead_received,
            'invoice_total_amount' => $invoice_total_amount,
            'pending_balance' => $pending_balance,
            'line_items' => $line_items,
            'company' => $company,
            'logo_data_uri' => $logo_data_uri,
        );
    }

    /**
     * Render and stream or write a simple Lead Payment Invoice PDF via Dompdf.
     */
    public function generate_lead_invoice_pdf($invoice_data, $save_to_file = false)
    {
        if (empty($invoice_data)) {
            return null;
        }

        $html = $this->load->view('admin/lead_payments/lead_invoice_pdf', $invoice_data, true);

        $options = new \Dompdf\Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);

        $dompdf = new \Dompdf\Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $safe_inv = preg_replace('/[^A-Za-z0-9_-]+/', '_', $invoice_data['invoice_no']);
        $filename = 'Lead_Payment_Invoice_' . $safe_inv . '.pdf';

        if ($save_to_file) {
            $tmp_dir = function_exists('get_temp_dir') ? get_temp_dir() : sys_get_temp_dir();
            $tmp_dir = rtrim((string)$tmp_dir, '/\\');
            if (empty($tmp_dir) || !is_dir($tmp_dir) || !is_writable($tmp_dir)) {
                $tmp_dir = sys_get_temp_dir();
            }
            $tmp_path = rtrim($tmp_dir, '/\\') . DIRECTORY_SEPARATOR . uniqid('hc_inv_', true) . '_' . $filename;
            $pdf_bytes = $dompdf->output();
            @file_put_contents($tmp_path, $pdf_bytes);
            return array(
                'path' => $tmp_path,
                'filename' => $filename,
                'bytes' => $pdf_bytes,
            );
        }

        $dompdf->stream($filename, array('Attachment' => false));
        return true;
    }

    /**
     * Generate the PDF invoice and email it to the lead/client.
     */
    public function send_invoice_email($recipient_email, $payment_id = null, $lead_id = null, $cc_email = '', $custom_message = '', $scope_user_id = null)
    {
        $recipient_email = trim((string)$recipient_email);
        if (empty($recipient_email) || !filter_var($recipient_email, FILTER_VALIDATE_EMAIL)) {
            return array('status' => 'error', 'message' => 'Please enter a valid recipient email address.');
        }

        $cc_email = trim((string)$cc_email);
        if (!empty($cc_email) && !filter_var($cc_email, FILTER_VALIDATE_EMAIL)) {
            return array('status' => 'error', 'message' => 'Please enter a valid CC email address.');
        }

        $invoice_data = $this->build_invoice_data($payment_id, $lead_id, $scope_user_id);
        if (empty($invoice_data)) {
            return array('status' => 'error', 'message' => 'Payment / lead record not found.');
        }

        $pdf_file = $this->generate_lead_invoice_pdf($invoice_data, true);
        if (empty($pdf_file) || empty($pdf_file['path']) || !is_file($pdf_file['path'])) {
            return array('status' => 'error', 'message' => 'Unable to generate invoice PDF attachment.');
        }

        $company_name = $invoice_data['company']['name'];
        $subject = 'Payment Invoice / Receipt (' . $invoice_data['invoice_no'] . ') - ' . $company_name;

        $rows_html = '';
        foreach ($invoice_data['line_items'] as $idx => $item) {
            $p_date = !empty($item->payment_date) ? date('d M Y', strtotime($item->payment_date)) : '-';
            $rows_html .= '<tr>'
                . '<td style="padding:8px 10px;border:1px solid #e2e8f0;">' . ($idx + 1) . '</td>'
                . '<td style="padding:8px 10px;border:1px solid #e2e8f0;">' . htmlspecialchars($p_date) . '</td>'
                . '<td style="padding:8px 10px;border:1px solid #e2e8f0;">' . htmlspecialchars(!empty($item->payment_method) ? $item->payment_method : 'N/A') . (!empty($item->transaction_id) ? ' (Ref: ' . htmlspecialchars($item->transaction_id) . ')' : '') . '</td>'
                . '<td style="padding:8px 10px;border:1px solid #e2e8f0;text-align:right;font-weight:bold;">&#8377; ' . number_format((float)$item->advance_payment, 2) . '</td>'
                . '</tr>';
        }

        $custom_note_html = '';
        if (!empty($custom_message)) {
            $custom_note_html = '<div style="background:#f8fafc;border-left:3px solid #2563eb;padding:10px 12px;margin:14px 0;font-size:13px;color:#334155;">'
                . '<strong>Note:</strong><br>' . nl2br(htmlspecialchars($custom_message))
                . '</div>';
        }

        $body = '<div style="font-family:Arial,Helvetica,sans-serif;font-size:14px;color:#1e293b;line-height:1.5;max-width:640px;">'
            . '<p>Dear <strong>' . htmlspecialchars($invoice_data['customer_name']) . '</strong>,</p>'
            . '<p>Thank you for your payment with <strong>' . htmlspecialchars($company_name) . '</strong>. Please find attached your payment invoice/receipt PDF (<strong>' . htmlspecialchars($invoice_data['invoice_no']) . '</strong>) for <strong>Lead #' . intval($invoice_data['lead_id']) . '</strong>.</p>'
            . $custom_note_html
            . '<table style="width:100%;border-collapse:collapse;margin:14px 0;font-size:13px;">'
            . '<thead><tr style="background:#1e293b;color:#ffffff;">'
            . '<th style="padding:8px 10px;text-align:left;border:1px solid #1e293b;">#</th>'
            . '<th style="padding:8px 10px;text-align:left;border:1px solid #1e293b;">Date</th>'
            . '<th style="padding:8px 10px;text-align:left;border:1px solid #1e293b;">Payment Mode / Ref</th>'
            . '<th style="padding:8px 10px;text-align:right;border:1px solid #1e293b;">Amount</th>'
            . '</tr></thead>'
            . '<tbody>' . $rows_html . '</tbody>'
            . '<tfoot><tr style="background:#f0fdf4;color:#166534;font-weight:bold;">'
            . '<td colspan="3" style="padding:8px 10px;border:1px solid #e2e8f0;text-align:right;">Total Amount:</td>'
            . '<td style="padding:8px 10px;border:1px solid #e2e8f0;text-align:right;">&#8377; ' . number_format($invoice_data['invoice_total_amount'], 2) . '</td>'
            . '</tr></tfoot>'
            . '</table>'
            . '<p style="font-size:12px;color:#64748b;">Regards,<br><strong>' . htmlspecialchars($company_name) . '</strong></p>'
            . '</div>';

        $sent = false;
        $debug_msg = '';

        if (config_item('use_postmark') == 'TRUE') {
            $pm_config = array('api_key' => config_item('postmark_api_key'));
            $this->load->library('postmark', $pm_config);
            $this->postmark->from(config_item('postmark_from_address'), $company_name);
            $this->postmark->to($recipient_email);
            if (!empty($cc_email)) {
                $this->postmark->cc($cc_email);
            }
            $this->postmark->subject($subject);
            $this->postmark->message_plain(strip_tags($body));
            $this->postmark->message_html($body);
            $this->postmark->resource($pdf_file['path']);
            $sent = (bool)$this->postmark->send();
        } else {
            $email_config = array(
                'wordwrap' => TRUE,
                'mailtype' => 'html',
                'charset' => 'utf-8',
                'newline' => "\r\n",
                'crlf' => "\r\n",
                'smtp_timeout' => 10,
                'protocol' => config_item('protocol'),
                'smtp_host' => config_item('smtp_host'),
                'smtp_port' => config_item('smtp_port'),
                'smtp_user' => trim((string)config_item('smtp_user')),
                'smtp_pass' => decrypt(config_item('smtp_pass')),
                'smtp_crypto' => config_item('smtp_encryption'),
            );

            $this->load->library('email');
            $this->email->initialize($email_config);
            $this->email->clear(true);
            $this->email->from(config_item('company_email') ?: 'noreply@hcinterior.in', $company_name);
            $this->email->to($recipient_email);
            if (!empty($cc_email)) {
                $this->email->cc($cc_email);
            }
            $this->email->subject($subject);
            $this->email->message($body);
            $this->email->attach($pdf_file['path'], 'attachment', $pdf_file['filename']);

            $sent = (bool)@$this->email->send();
            if (!$sent) {
                $debug_msg = trim(strip_tags((string)$this->email->print_debugger(array('headers'))));
            }
        }

        @unlink($pdf_file['path']);

        if ($sent) {
            $user_id = intval($this->session->userdata('user_id'));
            if ($user_id > 0) {
                $this->db->insert('tbl_activities', array(
                    'user' => $user_id,
                    'module' => 'leads',
                    'module_field_id' => $invoice_data['lead_id'],
                    'activity' => 'activity_send_lead_payment_receipt_email',
                    'icon' => 'fa-envelope',
                    'link' => 'admin/leads/leads_details/' . $invoice_data['lead_id'] . '/payment',
                    'value1' => $invoice_data['invoice_no'] . ' -> ' . $recipient_email,
                ));
            }
            return array(
                'status' => 'success',
                'message' => 'Payment receipt PDF emailed successfully to ' . $recipient_email . '!',
                'recipient' => $recipient_email,
                'invoice_no' => $invoice_data['invoice_no'],
            );
        }

        return array(
            'status' => 'error',
            'message' => 'Unable to send email to ' . $recipient_email . '. Please verify SMTP settings or try again.',
            'debug' => $debug_msg ? substr($debug_msg, 0, 220) : '',
        );
    }
}
