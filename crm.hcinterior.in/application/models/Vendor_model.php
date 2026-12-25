<?php

if (!defined('BASEPATH'))
    exit('No direct script access allowed');

class Vendor_model extends MY_Model
{
    public $_table_name = 'vendor';
    public $_order_by = 'Id desc';
    public $_primary_key = 'Id';

    public function all_permission_user($menu_id)
    {
        return $this->db->where('menu_id', $menu_id)->get('tbl_user_role')->result();
    }

    /**
     * Get next sequential Vendor Code: HVC00# (e.g. HVC001, HVC002...)
     */
    public function get_next_vendor_code()
    {
        $query = $this->db->query("
            SELECT vendor_code 
            FROM vendor 
            WHERE vendor_code LIKE 'HVC%' 
            ORDER BY LENGTH(vendor_code) DESC, vendor_code DESC 
            LIMIT 1
        ");
        $row = $query->row();
        $next_num = 1;
        if (!empty($row) && !empty($row->vendor_code)) {
            if (preg_match('/HVC(\d+)/i', $row->vendor_code, $matches)) {
                $next_num = intval($matches[1]) + 1;
            }
        }
        return sprintf('HVC%03d', $next_num);
    }
}

