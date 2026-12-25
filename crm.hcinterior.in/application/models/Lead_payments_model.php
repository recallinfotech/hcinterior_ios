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
     * Get distinct leads that have at least one payment recorded.
     * "only vahi leads hongi jiski payment ayi hogi okay"
     */
    public function get_leads_with_payments()
    {
        $this->db->select('l.leads_id, l.lead_name, l.contact_name, l.organization, l.phone, l.mobile, l.email, l.city,
            COUNT(p.id) as payment_count,
            COALESCE(SUM(p.advance_payment), 0) as total_advance_received
        ');
        $this->db->from('tbl_client_lead_payment p');
        $this->db->join('tbl_leads l', 'l.leads_id = p.lead_id', 'inner');
        $this->db->group_by('l.leads_id');
        $this->db->order_by('l.contact_name ASC, l.lead_name ASC');
        return $this->db->get()->result();
    }

    /**
     * Fetch lead payments with filters
     */
    public function get_lead_payments($filters = array())
    {
        $this->db->select('p.*,
            l.lead_name, l.contact_name, l.organization, l.phone, l.mobile, l.email, l.city, l.state, l.lead_status_id,
            ls.lead_status,
            u_cr.username as created_by_username,
            u_ap.username as approved_by_username,
            u_rj.username as rejected_by_username,
            prop.ref_no as boq_ref_no, prop.grand_total as boq_grand_total
        ');
        $this->db->from('tbl_client_lead_payment p');
        $this->db->join('tbl_leads l', 'l.leads_id = p.lead_id', 'left');
        $this->db->join('tbl_lead_status ls', 'ls.lead_status_id = l.lead_status_id', 'left');
        $this->db->join('tbl_users u_cr', 'u_cr.user_id = p.created_by', 'left');
        $this->db->join('tbl_users u_ap', 'u_ap.user_id = p.approved_by', 'left');
        $this->db->join('tbl_users u_rj', 'u_rj.user_id = p.rejected_by', 'left');
        $this->db->join('proposals prop', 'prop.id = p.proposal_id', 'left');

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
    public function get_payment_kpis($filters = array())
    {
        $this->db->select('
            COUNT(id) as total_payments,
            COALESCE(SUM(advance_payment), 0) as total_collected,
            COALESCE(SUM(CASE WHEN status = "pending" THEN 1 ELSE 0 END), 0) as total_pending_count,
            COALESCE(SUM(CASE WHEN status = "pending" THEN advance_payment ELSE 0 END), 0) as total_pending_amount,
            COALESCE(SUM(CASE WHEN status = "approved" THEN 1 ELSE 0 END), 0) as total_approved_count,
            COALESCE(SUM(CASE WHEN status = "approved" THEN advance_payment ELSE 0 END), 0) as total_approved_amount,
            COALESCE(SUM(CASE WHEN status = "rejected" THEN 1 ELSE 0 END), 0) as total_rejected_count,
            COALESCE(SUM(CASE WHEN status = "rejected" THEN advance_payment ELSE 0 END), 0) as total_rejected_amount,
            COUNT(DISTINCT lead_id) as total_leads_count
        ');
        $this->db->from('tbl_client_lead_payment');

        if (!empty($filters['lead_id'])) {
            $this->db->where('lead_id', intval($filters['lead_id']));
        }
        if (!empty($filters['start_date'])) {
            $this->db->where('payment_date >=', $filters['start_date']);
        }
        if (!empty($filters['end_date'])) {
            $this->db->where('payment_date <=', $filters['end_date']);
        }

        return $this->db->get()->row();
    }

    /**
     * Get complete details of a single lead payment
     */
    public function get_single_payment($id)
    {
        $this->db->select('p.*,
            l.lead_name, l.contact_name, l.organization, l.phone, l.mobile, l.email, l.address, l.city, l.state, l.lead_status_id,
            ls.lead_status,
            u_cr.username as created_by_username,
            u_ap.username as approved_by_username,
            u_rj.username as rejected_by_username,
            prop.ref_no as boq_ref_no, prop.grand_total as boq_grand_total
        ');
        $this->db->from('tbl_client_lead_payment p');
        $this->db->join('tbl_leads l', 'l.leads_id = p.lead_id', 'left');
        $this->db->join('tbl_lead_status ls', 'ls.lead_status_id = l.lead_status_id', 'left');
        $this->db->join('tbl_users u_cr', 'u_cr.user_id = p.created_by', 'left');
        $this->db->join('tbl_users u_ap', 'u_ap.user_id = p.approved_by', 'left');
        $this->db->join('tbl_users u_rj', 'u_rj.user_id = p.rejected_by', 'left');
        $this->db->join('proposals prop', 'prop.id = p.proposal_id', 'left');
        $this->db->where('p.id', intval($id));
        return $this->db->get()->row();
    }
}
