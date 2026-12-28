<?php
error_reporting(E_ALL);
 ini_set('display_errors', 1);
defined('BASEPATH') or exit('No direct script access allowed');

class OperationPermission extends Admin_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->database();
    }

    // Operation Permission Management Page View
    public function index()
    {
		
		

        // 1. Fetch All Roles
        $data['roles'] = $this->db->get('hc_roles')->result();

        // Auto-ensure required permissions exist
        $default_new_perms = [
            'region_wise_client'   => 'Region Wise Client',
            'completion_file'      => 'Completion File',
            'payment_record'       => 'Payment Records',
            'old_boq'              => 'Old BOQ',
            'site_dispatch'        => 'Site Dispatch',
            'field_dispatch'       => 'Field Dispatch',
            'client_dashboard_kpi' => 'Client Dashboard (KPI Cards)',
            'client_filters'       => 'Client Filters (Date & Filters)',
            'client_invoice_view'   => 'Client Invoice View',
            'client_invoice_upload' => 'Client Invoice Upload',
            'tab_job_order'         => 'Tab Job Order',
            'job_order_view'        => 'Job Order (Only View)',
            'job_order_create'      => 'Job Order (Create/Edit)',
            'job_order_status'      => 'Job Order (Change Status)',
            'job_order_delete'      => 'Job Order (Delete)',
            'update_qty_and_assign_vendor' => 'Update Qty and Assign Vendor',
            'vendor_menu'           => 'Vendor Menu (View/Dashboard)',
            'vendor_create'         => 'Vendor (Create/Edit)',
            'vendor_delete'         => 'Vendor (Delete)',
            'production_tracker'    => 'Production Tracker (Tab View)',
            'production_tracker_edit' => 'Production Tracker (Edit/Save)',
            'lead_payment_approve_reject' => 'Lead Payment (Approve / Reject)',
            'client_update_region'  => 'Client Update Region',
            'client_update_status'  => 'Client Update Status',
            'client_payment_plan'   => 'Client Payment Plan (Select / Save)',
            'tab_dispatch_items_photos' => 'Tab Modular Dispatch',
            'generate_demand_action' => 'Generate Demand Action',
            'ready_for_dispatch'    => 'Ready for Dispatch Request',
            'dispatch_bom3'         => 'Dispatch BOM 3',
            'dispatch_bom3_accept_verify' => 'Dispatch BOM 3 Accept / Verify',
            'dispatch_bom3_field_dispatch' => 'Dispatch BOM 3 Field Dispatch',
            'bom3_report_pendency'  => 'BOM 3 Short Material Request',
            'bom3_display_pendency_list' => 'Short Material Item List',
            'bom3_dispatch_query_add'    => 'BOM 3 Dispatch - Add / Raise Item Query',
            'bom3_dispatch_query_resolve'=> 'BOM 3 Dispatch - Resolve Item Query',
            'tab_bom3_dispatch_list' => 'Tab BOM 3 Dispatch File',
            'tab_boq'               => 'Tab BOQ',
            'tab_execution_timeline' => 'Tab Execution Timeline',
            'tab_handover'          => 'Tab Handover',
            'tab_site_challenge_response' => 'Tab Site Challenge & Response',
            'dispatch_item_photos_add_edit' => 'Dispatch Item - Step 1: Add / Edit Photos',
            'dispatch_item_approve_request' => 'Dispatch Item - Step 2: Accept Request',
            'dispatch_item_field_check'     => 'Dispatch Item - Step 3: Field Dispatcher Check',
            'dispatch_item_status'          => 'Dispatch Item - Step 4: Dispatch Status (Item Received)',
            'dispatch_item_query_add'       => 'Dispatch Item - Step 5: Add / Raise Item Query',
            'dispatch_item_query_resolve'   => 'Dispatch Item - Step 6: Resolve Item Query',
            'report_client_conversion'      => 'Reports - Client Conversion Report',
            'report_team_region_conversion' => 'Reports - Team & Region Conversion',
            'report_boq_comparison'         => 'Reports - BOQ Comparison'
        ];
        $seed_pc_keys = ['client_update_status', 'client_payment_plan'];
        $sync_name_keys = [
            'tab_dispatch_items_photos',
            'ready_for_dispatch',
            'bom3_report_pendency',
            'bom3_display_pendency_list',
            'bom3_dispatch_query_add',
            'bom3_dispatch_query_resolve',
            'dispatch_item_photos_add_edit',
            'dispatch_item_approve_request',
            'dispatch_item_field_check',
            'dispatch_item_status',
            'dispatch_item_query_add',
            'dispatch_item_query_resolve',
            'report_client_conversion',
            'report_team_region_conversion',
            'report_boq_comparison',
        ];
        $dispatch_default_slugs = [
            'bom3_dispatch_query_add'     => ['pw_supervisor', 'site_dispatcher', 'op_spm', 'sub_pc'],
            'bom3_dispatch_query_resolve' => ['op_spm', 'pc', 'production', 'pw_supervisor'],
            'dispatch_item_field_check'   => ['field_dispatcher'],
            'dispatch_item_status'        => ['pw_supervisor', 'site_dispatcher', 'op_spm'],
            'dispatch_item_query_add'     => ['pw_supervisor', 'site_dispatcher', 'op_spm', 'sub_pc'],
            'dispatch_item_query_resolve' => ['op_spm', 'pc', 'production', 'pw_supervisor'],
        ];
        $dispatch_copy_legacy = [
            'dispatch_item_photos_add_edit' => 'dispatch_edit',
            'dispatch_item_approve_request' => 'dispatch_accept_reject',
        ];

        foreach ($default_new_perms as $pkey => $pname) {
            $check_perm = $this->db->get_where('hc_permissions', ['permission_key' => $pkey])->row();
            if ($check_perm && in_array($pkey, $sync_name_keys, true) && $check_perm->permission_name !== $pname) {
                $this->db->where('id', $check_perm->id)->update('hc_permissions', ['permission_name' => $pname]);
            }
            if (!$check_perm) {
                $this->db->insert('hc_permissions', [
                    'permission_name' => $pname,
                    'permission_key'  => $pkey
                ]);
                $new_perm_id = $this->db->insert_id();
                if ($new_perm_id && in_array($pkey, $seed_pc_keys, true)) {
                    $pc_role = $this->db->get_where('hc_roles', ['role_slug' => 'pc'])->row();
                    if ($pc_role) {
                        $this->db->insert('hc_role_permissions', [
                            'operation_role_id' => $pc_role->id,
                            'permission_id'     => $new_perm_id
                        ]);
                    }
                }
                if ($new_perm_id && isset($dispatch_copy_legacy[$pkey])) {
                    $legacy_perm = $this->db->get_where('hc_permissions', ['permission_key' => $dispatch_copy_legacy[$pkey]])->row();
                    if ($legacy_perm) {
                        $legacy_roles = $this->db->get_where('hc_role_permissions', ['permission_id' => $legacy_perm->id])->result();
                        foreach ($legacy_roles as $lr) {
                            $this->db->insert('hc_role_permissions', [
                                'operation_role_id' => $lr->operation_role_id,
                                'permission_id'     => $new_perm_id
                            ]);
                        }
                    }
                }
                if ($new_perm_id && isset($dispatch_default_slugs[$pkey])) {
                    foreach ($dispatch_default_slugs[$pkey] as $rslug) {
                        $rrow = $this->db->get_where('hc_roles', ['role_slug' => $rslug])->row();
                        if ($rrow) {
                            $this->db->insert('hc_role_permissions', [
                                'operation_role_id' => $rrow->id,
                                'permission_id'     => $new_perm_id
                            ]);
                        }
                    }
                }
            }
        }

        // Retire duplicate tab_dispatch permission cleanly after migrating role mappings to tab_dispatch_items_photos
        $legacy_tab_dispatch = $this->db->get_where('hc_permissions', ['permission_key' => 'tab_dispatch'])->row();
        if ($legacy_tab_dispatch) {
            $modular_tab_perm = $this->db->get_where('hc_permissions', ['permission_key' => 'tab_dispatch_items_photos'])->row();
            if ($modular_tab_perm) {
                $legacy_roles = $this->db->get_where('hc_role_permissions', ['permission_id' => $legacy_tab_dispatch->id])->result();
                foreach ($legacy_roles as $lr) {
                    $exists = $this->db->get_where('hc_role_permissions', [
                        'operation_role_id' => $lr->operation_role_id,
                        'permission_id'     => $modular_tab_perm->id,
                    ])->row();
                    if (!$exists) {
                        $this->db->insert('hc_role_permissions', [
                            'operation_role_id' => $lr->operation_role_id,
                            'permission_id'     => $modular_tab_perm->id,
                        ]);
                    }
                }
            }
            $this->db->where('permission_id', $legacy_tab_dispatch->id)->delete('hc_role_permissions');
            $this->db->where('id', $legacy_tab_dispatch->id)->delete('hc_permissions');
        }

        // 2. Fetch All Permissions (Order: client list filters first, Dispatch Item steps grouped cleanly in workflow order)
        $this->db->order_by("CASE 
            WHEN permission_key = 'all_client_list' THEN 1 
            WHEN permission_key = 'region_wise_client' THEN 2 
            WHEN permission_key = 'only_assigned_client' THEN 3 
            WHEN permission_key = 'client_dashboard_kpi' THEN 4
            WHEN permission_key = 'client_filters' THEN 5
            WHEN permission_key = 'dispatch_item_photos_add_edit' THEN 201
            WHEN permission_key = 'dispatch_item_approve_request' THEN 202
            WHEN permission_key = 'dispatch_item_field_check' THEN 203
            WHEN permission_key = 'dispatch_item_status' THEN 204
            WHEN permission_key = 'dispatch_item_query_add' THEN 205
            WHEN permission_key = 'dispatch_item_query_resolve' THEN 206
            WHEN permission_key = 'bom3_dispatch_query_add' THEN 207
            WHEN permission_key = 'bom3_dispatch_query_resolve' THEN 208
            ELSE 100 END, id ASC", "", FALSE);
        $data['permissions'] = $this->db->get('hc_permissions')->result();
        $data['permission_groups'] = $this->_group_permissions($data['permissions']);

        // 3. Fetch Existing Role Permissions Mapping
        $role_permissions = $this->db->get('hc_role_permissions')->result();

        // Restructure permissions: $mapped[operation_role_id][permission_id] = true
        $mapped = [];
        foreach ($role_permissions as $rp) {
            $mapped[$rp->operation_role_id][$rp->permission_id] = true;
        }
        $data['mapped'] = $mapped;

        $data['title'] = "Manage Operation Permissions";

        // Dynamic subview setup
        if ($this->input->is_ajax_request()) {
            $this->load->view('admin/permissions/index', $data);
        } else {
            $data['subview'] = $this->load->view('admin/permissions/index', $data, TRUE);
            $this->load->view('admin/_layout_main', $data);
        }
    }

    /**
     * Organize flat permissions into logical CRM module groups while preserving step order.
     */
    private function _group_permissions(array $permissions)
    {
        $catalog = [
            'client_scope' => [
                'label' => '1. Client Visibility, Dashboard & Controls',
                'icon'  => 'fa-users',
                'keys'  => [
                    'all_client_list',
                    'region_wise_client',
                    'only_assigned_client',
                    'client_dashboard_kpi',
                    'client_filters',
                    'client_update_region',
                    'client_update_status',
                    'client_payment_plan',
                ],
            ],
            'client_general' => [
                'label' => '2. Client Details, Team, Handover & Files',
                'icon'  => 'fa-id-card-o',
                'keys'  => [
                    'details_complete',
                    'details_partial',
                    'tab_handover',
                    'handover_accept_reject',
                    'assign_team_view',
                    'assign_team_add',
                    'attachment',
                    'notes',
                    'completion_file',
                ],
            ],
            'escalations_challenges' => [
                'label' => '3. Escalations & Site Challenge Response',
                'icon'  => 'fa-exclamation-triangle',
                'keys'  => [
                    'tab_escalation',
                    'tab_pending_escalation',
                    'tab_site_challenge_response',
                ],
            ],
            'design_timelines' => [
                'label' => '4. Design, Timelines, Drawings, MoM & KT',
                'icon'  => 'fa-paint-brush',
                'keys'  => [
                    'design_timeline_view',
                    'design_timeline_date_edit',
                    'timeline_mark_done',
                    'tab_execution_timeline',
                    'execution_timeline_only_view',
                    'execution_timeline_edit',
                    'design',
                    'final_design_done',
                    'tab_design_3d_list',
                    '3d_design_only_view',
                    '3d_design_edit',
                    'tab_qc_design',
                    'tab_final_validation_design',
                    'validation_only_view',
                    'validation_edit',
                    'modular_drawing_approval_reject',
                    'final_production_drawing',
                    'tab_mom_checklist_list',
                    'mom_only_view',
                    'mom_edit',
                    'tab_civil_drawing',
                    'civil_drawing_only_view',
                    'civil_drawing_add_edit',
                    'tab_kt_request_list',
                    'kt_only_view',
                    'kt_request',
                    'kt_done',
                ],
            ],
            'boq' => [
                'label' => '5. BOQ & Commercials',
                'icon'  => 'fa-calculator',
                'keys'  => [
                    'tab_boq',
                    'boq_with_price_view',
                    'boq_with_price_edit',
                    'boq_without_price_view_pdf',
                    'old_boq',
                ],
            ],
            'bom_production' => [
                'label' => '6. Bill of Material (BOM), Cutting List & Production',
                'icon'  => 'fa-cubes',
                'keys'  => [
                    'tab_bom_checklist_list',
                    'bom_list',
                    'bom_only_view',
                    'bom_edit',
                    'cutting_list',
                    'bom3_cutting_list_only_view',
                    'production_tracker',
                    'production_tracker_edit',
                ],
            ],
            'bom3_dispatch' => [
                'label' => '7. BOM 3 Dispatch & Short Material',
                'icon'  => 'fa-file-archive-o',
                'keys'  => [
                    'tab_bom3_dispatch_list',
                    'dispatch_bom3',
                    'dispatch_bom3_accept_verify',
                    'dispatch_bom3_field_dispatch',
                    'bom3_report_pendency',
                    'bom3_display_pendency_list',
                    'bom3_dispatch_query_add',
                    'bom3_dispatch_query_resolve',
                ],
            ],
            'modular_dispatch' => [
                'label' => '8. Modular Dispatch & Dispatch Items Workflow',
                'icon'  => 'fa-truck',
                'keys'  => [
                    'tab_dispatch_items_photos',
                    'ready_for_dispatch',
                    'dispatch_date_request',
                    'dispatch_date_approval',
                    'dispatch_edit',
                    'dispatch_accept_reject',
                    'dispatch_item_photos_add_edit',
                    'dispatch_item_approve_request',
                    'dispatch_item_field_check',
                    'dispatch_item_status',
                    'dispatch_item_query_add',
                    'dispatch_item_query_resolve',
                ],
            ],
            'purchases_furniture' => [
                'label' => '9. Purchase, On-Site Purchase & Loose Furniture',
                'icon'  => 'fa-shopping-cart',
                'keys'  => [
                    'tab_purchase_request_list',
                    'purchase_request_only_view',
                    'purchase_request_edit',
                    'tab_onsite_purchase_request_list',
                    'on_site_purchase_request_list',
                    'onsite_purchase_request_only_view',
                    'onsite_purchase_request_edit',
                    'create_on_site_purchase_request',
                    'on_site_request_accept_reject',
                    'item_received_approved',
                    'site_dispatch',
                    'field_dispatch',
                    'tab_loose_furniture_list',
                    'loose_furniture_date_request',
                    'loose_furniture_edit',
                ],
            ],
            'job_order_vendor' => [
                'label' => '10. Job Order & Vendor Management',
                'icon'  => 'fa-wrench',
                'keys'  => [
                    'tab_job_order',
                    'job_order_view',
                    'job_order_create',
                    'job_order_status',
                    'job_order_delete',
                    'update_qty_and_assign_vendor',
                    'vendor_menu',
                    'vendor_create',
                    'vendor_delete',
                ],
            ],
            'payments_invoices' => [
                'label' => '11. Payments, Invoices & Demand Letters',
                'icon'  => 'fa-inr',
                'keys'  => [
                    'tab_payment_section',
                    'payment_record',
                    'payment_records_only_view',
                    'payment_records_edit',
                    'generate_demand_action',
                    'client_invoice_view',
                    'client_invoice_upload',
                    'lead_payment_approve_reject',
                ],
            ],
            'reports_section' => [
                'label' => '12. Reports & Analytics',
                'icon'  => 'fa-bar-chart',
                'keys'  => [
                    'report_client_conversion',
                    'report_team_region_conversion',
                    'report_boq_comparison',
                ],
            ],
        ];

        $by_key = [];
        foreach ($permissions as $perm) {
            $by_key[$perm->permission_key] = $perm;
        }

        $used = [];
        $groups = [];
        foreach ($catalog as $gkey => $cfg) {
            $items = [];
            foreach ($cfg['keys'] as $pk) {
                if (isset($by_key[$pk])) {
                    $items[] = $by_key[$pk];
                    $used[$pk] = true;
                }
            }
            if (!empty($items)) {
                $groups[] = [
                    'key'         => $gkey,
                    'label'       => $cfg['label'],
                    'icon'        => $cfg['icon'],
                    'permissions' => $items,
                ];
            }
        }

        // Catch-all for any future unmapped permissions
        $other = [];
        foreach ($permissions as $perm) {
            if (!isset($used[$perm->permission_key])) {
                $other[] = $perm;
            }
        }
        if (!empty($other)) {
            $groups[] = [
                'key'         => 'other',
                'label'       => '13. Other Permissions',
                'icon'        => 'fa-cog',
                'permissions' => $other,
            ];
        }

        return $groups;
    }

    // AJAX Endpoint: Update DB on Permission Checkbox Change
    public function update_permission()
    {
        header('Content-Type: application/json');

        $operation_role_id = $this->input->post('operation_role_id', true);
        $permission_id     = $this->input->post('permission_id', true);
        $status            = $this->input->post('status', true); // 1 = Enable, 0 = Disable

        if (empty($operation_role_id) || empty($permission_id)) {
            echo json_encode(['status' => false, 'message' => 'Invalid Parameters!']);
            return;
        }

        if ($status == 1) {
            // Enable Permission: Check if already exists
            $check = $this->db->get_where('hc_role_permissions', [
                'operation_role_id' => $operation_role_id,
                'permission_id'     => $permission_id
            ])->row();

            if (!$check) {
                $this->db->insert('hc_role_permissions', [
                    'operation_role_id' => $operation_role_id,
                    'permission_id'     => $permission_id
                ]);
            }
            $message = "Permission Enabled Successfully!";
        } else {
            // Disable Permission: Remove record from DB
            $this->db->delete('hc_role_permissions', [
                'operation_role_id' => $operation_role_id,
                'permission_id'     => $permission_id
            ]);
            $message = "Permission Disabled Successfully!";
        }

        echo json_encode([
            'status'  => true,
            'message' => $message
        ]);
    }
}
