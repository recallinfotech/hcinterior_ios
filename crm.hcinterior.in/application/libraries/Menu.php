<?php

class Menu
{
    
    public function dynamicMenu()
    {
        
        $CI = &get_instance();
        $designations_id = $CI->session->userdata('designations_id');
        $user_type = $CI->session->userdata('user_type');
        if ($user_type != 1) { // query for employee user role
            $CI->db->select('tbl_user_role.*', FALSE);
            $CI->db->select('tbl_menu.*', FALSE);
            $CI->db->from('tbl_user_role');
            $CI->db->join('tbl_menu', 'tbl_user_role.menu_id = tbl_menu.menu_id', 'left');
            $CI->db->where('tbl_user_role.designations_id', $designations_id);
            $CI->db->where('tbl_menu.status', 1);
            $CI->db->order_by('sort');
            $query_result = $CI->db->get();
            $user_menu = $query_result->result();
        } else { // get all menu for admin
            $user_menu = $CI->db->where('status', 1)->order_by('sort', 'time')->get('tbl_menu')->result();
            $module = [
                [
                    'menu_id' => '111122222222',
                    'label' => 'modules',
                    'link' => '',
                    'icon' => 'fa fa-plug',
                    'parent' => '0',
                    'sort' => '1000',
                    'time' => date('Y-m-d h:i:s'),
                ], [
                    'menu_id' => '1111222222221',
                    'label' => 'my_modules',
                    'link' => 'admin/my_module',
                    'icon' => 'fa fa-bitbucket',
                    'parent' => '111122222222',
                    'sort' => '1',
                    'time' => date('Y-m-d h:i:s'),
                ],
                [
                    'menu_id' => '1111222222222',
                    'label' => 'available_modules',
                    'link' => 'available_modules',
                    'icon' => 'fa fa-plane',
                    'parent' => '111122222222',
                    'sort' => '2',
                    'status' => '1',
                    'time' => date('Y-m-d h:i:s'),
                ],
            ];
            $module_menu = json_decode(json_encode($module));
            $user_menu = array_merge($user_menu, $module_menu);
        }

        // Ensure My Attendance is universally available for all logged-in staff
        $has_my_attendance = false;
        foreach ($user_menu as $v_m) {
            if (!empty($v_m->label) && $v_m->label === 'my_attendance') {
                $has_my_attendance = true;
                break;
            }
        }
        if (!$has_my_attendance) {
            $my_att_row = $CI->db->where('label', 'my_attendance')->where('status', 1)->get('tbl_menu')->row();
            if ($my_att_row) {
                $user_menu[] = $my_att_row;
            }
        }

        // Department Head Check: Only Department Heads (and Admins) get "My Team Attendance"
        $user_id = $CI->session->userdata('user_id');
        $is_dept_head = false;
        if (!empty($user_id)) {
            $is_dept_head = $CI->db->where('department_head_id', $user_id)->get('tbl_departments')->num_rows() > 0;
        }
        $can_view_team_attendance = ($user_type == 1 || $is_dept_head);

        if (!$can_view_team_attendance) {
            // Hide My Team Attendance from regular staff who are not department heads
            foreach ($user_menu as $k => $v_m) {
                if (!empty($v_m->label) && $v_m->label === 'my_team_attendance') {
                    unset($user_menu[$k]);
                }
            }
            $user_menu = array_values($user_menu);
        } else {
            // Ensure My Team Attendance is present in the menu for Department Heads and Admins
            $has_team_att = false;
            foreach ($user_menu as $v_m) {
                if (!empty($v_m->label) && $v_m->label === 'my_team_attendance') {
                    $has_team_att = true;
                    break;
                }
            }
            if (!$has_team_att) {
                $team_att_row = $CI->db->where('label', 'my_team_attendance')->where('status', 1)->get('tbl_menu')->row();
                if ($team_att_row) {
                    $user_menu[] = $team_att_row;
                }
            }
        }

        // Teams Permission Check: Vendor Menu
        $can_view_vendor = ($user_type == 1 || (function_exists('check_permission') && check_permission('vendor_menu')));

        if (!$can_view_vendor) {
            // Hide Vendor menu completely if the user's team does NOT have vendor_menu permission
            foreach ($user_menu as $k => $v_m) {
                if (!empty($v_m->link) && ($v_m->link === 'admin/vendor' || $v_m->label === 'vendor' || (isset($v_m->menu_id) && $v_m->menu_id == 225))) {
                    unset($user_menu[$k]);
                }
            }
            $user_menu = array_values($user_menu);
        } else {
            // Ensure Vendor menu is present in the menu for permitted teams / admin
            $has_vendor_menu = false;
            foreach ($user_menu as $v_m) {
                if (!empty($v_m->link) && ($v_m->link === 'admin/vendor' || $v_m->label === 'vendor')) {
                    $has_vendor_menu = true;
                    break;
                }
            }
            if (!$has_vendor_menu) {
                $vendor_row = $CI->db->where('link', 'admin/vendor')->where('status', 1)->get('tbl_menu')->row();
                if ($vendor_row) {
                    $user_menu[] = $vendor_row;
                }
            }
        }

        // Ensure Lead Payments menu is present for admin, sales users, and permitted users (Leads/Approvers)
        $has_lead_payments = false;
        foreach ($user_menu as $v_m) {
            if (!empty($v_m->link) && ($v_m->link === 'admin/lead_payments' || $v_m->label === 'lead_payments')) {
                $has_lead_payments = true;
                break;
            }
        }
        if (!$has_lead_payments && (
            $user_type == 1 ||
            (function_exists('can_access_lead_payments_section') && can_access_lead_payments_section($user_id)) ||
            (function_exists('can_action') && !empty(can_action('55', 'view'))) ||
            (function_exists('check_permission') && check_permission('lead_payment_approve_reject'))
        )) {
            $lp_row = $CI->db->where('link', 'admin/lead_payments')->where('status', 1)->get('tbl_menu')->row();
            if ($lp_row) {
                $user_menu[] = $lp_row;
            }
        }

        // Dedicated Reports section (backed by real tbl_menu rows & governed by User/Designation + Operation Permissions + Dept Head / RM access)
        $reports_reg = function_exists('ensure_reports_permissions_registered')
            ? ensure_reports_permissions_registered()
            : ['parent_id' => 0, 'menu_ids' => [], 'links' => []];
        $reports_parent_id = (int)($reports_reg['parent_id'] ?? 0);
        $reports_links_map = (array)($reports_reg['links'] ?? [
            'client_conversion'      => 'admin/report/client_conversion',
            'team_region_conversion' => 'admin/report/team_region_conversion',
            'boq_comparison'         => 'admin/report/boq_comparison',
        ]);

        if (!empty($user_menu)) {
            $strip_links = array_values($reports_links_map);
            foreach ($user_menu as $k => $v_m) {
                $mid  = isset($v_m->menu_id) ? (int)$v_m->menu_id : 0;
                $link = isset($v_m->link) ? (string)$v_m->link : '';
                if (
                    ($reports_parent_id > 0 && $mid === $reports_parent_id) ||
                    in_array($link, $strip_links, true)
                ) {
                    unset($user_menu[$k]);
                }
            }
            $user_menu = array_values($user_menu);
        }

        $conv_ctx = function_exists('get_conversion_report_access_context')
            ? get_conversion_report_access_context($user_id, 'client_conversion')
            : ['can_access' => ($user_type == 1), 'is_admin' => ($user_type == 1), 'is_dept_head' => false, 'is_regional_manager' => false, 'scope_mode' => ($user_type == 1 ? 'admin' : 'none')];
        $can_view_conversion_report = function_exists('can_access_report_item')
            ? can_access_report_item('client_conversion', $user_id)
            : !empty($conv_ctx['can_access']);
        $can_view_team_region_rep   = function_exists('can_access_report_item')
            ? can_access_report_item('team_region_conversion', $user_id)
            : !empty($conv_ctx['can_access']);
        $can_view_boq_comparison    = function_exists('can_access_report_item')
            ? can_access_report_item('boq_comparison', $user_id)
            : ($user_type == 1);

        if ($can_view_conversion_report || $can_view_team_region_rep || $can_view_boq_comparison) {
            $pid_str = $reports_parent_id > 0 ? (string)$reports_parent_id : '90042';
            $cid_conv = !empty($reports_reg['menu_ids']['client_conversion']) ? (string)$reports_reg['menu_ids']['client_conversion'] : '90043';
            $cid_trc  = !empty($reports_reg['menu_ids']['team_region_conversion']) ? (string)$reports_reg['menu_ids']['team_region_conversion'] : '90045';
            $cid_boq  = !empty($reports_reg['menu_ids']['boq_comparison']) ? (string)$reports_reg['menu_ids']['boq_comparison'] : '90044';

            $reports_items = [
                [
                    'menu_id' => $pid_str,
                    'label'   => 'Reports',
                    'link'    => '#',
                    'icon'    => 'fa fa-bar-chart',
                    'parent'  => '0',
                    'sort'    => '14',
                    'time'    => '2026-12-26 02:30:00',
                ],
            ];
            if ($can_view_conversion_report) {
                $conv_menu_label = (!empty($conv_ctx['is_regional_manager']) && empty($conv_ctx['is_admin']))
                    ? 'Region Conversion Report'
                    : ((!empty($conv_ctx['is_dept_head']) && empty($conv_ctx['is_admin'])) ? 'Team Conversion Report' : 'Client Conversion Report');
                $reports_items[] = [
                    'menu_id' => $cid_conv,
                    'label'   => $conv_menu_label,
                    'link'    => 'admin/report/client_conversion',
                    'icon'    => 'fa fa-exchange',
                    'parent'  => $pid_str,
                    'sort'    => '1',
                    'time'    => '2026-12-26 02:30:01',
                ];
            }
            if ($can_view_team_region_rep) {
                $reports_items[] = [
                    'menu_id' => $cid_trc,
                    'label'   => 'Team & Region Conversion',
                    'link'    => 'admin/report/team_region_conversion',
                    'icon'    => 'fa fa-sitemap',
                    'parent'  => $pid_str,
                    'sort'    => '2',
                    'time'    => '2026-12-28 22:25:00',
                ];
            }
            if ($can_view_boq_comparison) {
                $reports_items[] = [
                    'menu_id' => $cid_boq,
                    'label'   => 'BOQ Comparison',
                    'link'    => 'admin/report/boq_comparison',
                    'icon'    => 'fa fa-line-chart',
                    'parent'  => $pid_str,
                    'sort'    => '3',
                    'time'    => '2026-12-26 02:30:02',
                ];
            }
            $user_menu = array_merge($user_menu, json_decode(json_encode($reports_items)));
        }

        $user_menu = apply_filters('sidebar_menu', $user_menu);

        // Admin-only guard for Proposal Discount Settings
        if ($user_type != 1 && !empty($user_menu)) {
            foreach ($user_menu as $k => $v_m) {
                if (!empty($v_m->link) && $v_m->link === 'admin/proposals/discount_settings') {
                    unset($user_menu[$k]);
                }
            }
            $user_menu = array_values($user_menu);
        }

        if (!empty($user_menu)) {
            usort($user_menu, function ($a, $b) {
                $sortA = isset($a->sort) ? intval($a->sort) : 0;
                $sortB = isset($b->sort) ? intval($b->sort) : 0;
                if ($sortA == $sortB) {
                    $timeA = isset($a->time) ? strtotime($a->time) : 0;
                    $timeB = isset($b->time) ? strtotime($b->time) : 0;
                    return $timeA <=> $timeB;
                }
                return $sortA <=> $sortB;
            });
        }

        // Create a multidimensional array to conatin a list of items and parents
        $menu = array(
            'items' => array(),
            'parents' => array()
        );
        
        foreach ($user_menu as $v_menu) {
            $menu['items'][$v_menu->menu_id] = $v_menu;
            $menu['parents'][$v_menu->parent][] = $v_menu->menu_id;
        }
        
        // Builds the array lists with data from the menu table
        return $output = $this->buildMenu(0, $menu);
    }
    
    public function clientMenu()
    {
        $CI = &get_instance();
        $user_id = $CI->session->userdata('user_id');
        $CI->db->select('tbl_client_role.*', FALSE);
        $CI->db->select('tbl_client_menu.*', FALSE);
        $CI->db->from('tbl_client_role');
        $CI->db->join('tbl_client_menu', 'tbl_client_role.menu_id = tbl_client_menu.menu_id', 'left');
        $CI->db->where('tbl_client_role.user_id', $user_id);
        $CI->db->order_by('sort');
        $query_result = $CI->db->get();
        $client_menu = $query_result->result();
        // Create a multidimensional array to conatin a list of items and parents
        $menu = array(
            'items' => array(),
            'parents' => array()
        );
        foreach ($client_menu as $v_menu) {
            $menu['items'][$v_menu->menu_id] = $v_menu;
            $menu['parents'][$v_menu->parent][] = $v_menu->menu_id;
        }
        // Builds the array lists with data from the menu table
        return $output = $this->buildMenu(0, $menu);
    }
    
    public function buildMenu($parent, $menu, $sub = NULL)
    {
        $html = "";
        $ul_class = "";
        if (!empty(config_item('layout-h'))) {
            $ul_class = 'horizontal_menu navbar-nav';
        }
        if (isset($menu['parents'][$parent])) {
            if (!empty($sub)) {
                $html .= "<ul id=" . $sub . " class='nav s-menu sidebar-subnav collapse'><li class=\"sidebar-subnav-header\">" . lang($sub) . "</li>\n";
            } else {
                $html .= "<ul class='nav s-menu $ul_class'>\n";
            }
            
            foreach ($menu['parents'][$parent] as $itemId) {
                
                $result = $this->active_menu_id($menu['items'][$itemId]->menu_id);
                if ($result) {
                    $active = 'active';
                } else {
                    $active = '';
                }
                if ($menu['items'][$itemId]->link == 'knowledgebase') {
                    $terget = 'target="_blank"';
                } else {
                    $terget = null;
                }
                if (!isset($menu['parents'][$itemId])) { //if condition is false only view menu
                    $html .= "<li class='" . $active . "' >\n  <a $terget title='" . lang($menu['items'][$itemId]->label) . "' href='" . base_url() . $menu['items'][$itemId]->link . "'>\n <em class='" . $menu['items'][$itemId]->icon . "'></em><span>" . lang($menu['items'][$itemId]->label) . "</span></a>\n</li> \n";
                }
                if (isset($menu['parents'][$itemId])) { //if condition is true show with submenu
                    $html .= "<li class='sub-menu " . $active . "'>\n  <a data-toggle='collapse' href='#" . $menu['items'][$itemId]->label . "'> <em class='" . $menu['items'][$itemId]->icon . "'></em><span>" . lang($menu['items'][$itemId]->label) . "</span></a>\n";
                    $html .= self::buildMenu($itemId, $menu, $menu['items'][$itemId]->label);
                    $html .= "</li> \n";
                }
            }
            $html .= "</ul> \n";
        }
        return $html;
    }
    
    public function active_menu_id($id)
    {
        $CI = &get_instance();
        $curUri = trim((string)$CI->uri->uri_string(), '/');
        $reports_reg = function_exists('ensure_reports_permissions_registered')
            ? ensure_reports_permissions_registered()
            : ['parent_id' => 0, 'menu_ids' => []];
        $pid = (string)($reports_reg['parent_id'] ?? '');
        $cid_conv = (string)($reports_reg['menu_ids']['client_conversion'] ?? '');
        $cid_trc  = (string)($reports_reg['menu_ids']['team_region_conversion'] ?? '');
        $cid_boq  = (string)($reports_reg['menu_ids']['boq_comparison'] ?? '');

        if (($id == '90042' || ($pid !== '' && (string)$id === $pid)) && (
            strpos($curUri, 'admin/report/client_conversion') === 0 ||
            strpos($curUri, 'admin/report/team_region_conversion') === 0 ||
            strpos($curUri, 'admin/report/boq_comparison') === 0 ||
            strpos($curUri, 'admin/client/boq_comparison') === 0
        )) {
            return TRUE;
        }
        if (($id == '90043' || ($cid_conv !== '' && (string)$id === $cid_conv)) && strpos($curUri, 'admin/report/client_conversion') === 0) {
            return TRUE;
        }
        if (($id == '90045' || ($cid_trc !== '' && (string)$id === $cid_trc)) && strpos($curUri, 'admin/report/team_region_conversion') === 0) {
            return TRUE;
        }
        if (($id == '90044' || ($cid_boq !== '' && (string)$id === $cid_boq)) && (strpos($curUri, 'admin/report/boq_comparison') === 0 || strpos($curUri, 'admin/client/boq_comparison') === 0)) {
            return TRUE;
        }

        $activeId = $CI->session->userdata('menu_active_id');
        if (!empty($activeId)) {
            foreach ($activeId as $v_activeId) {
                if ($id == $v_activeId) {
                    return TRUE;
                }
            }
        }
        return FALSE;
    }
}
