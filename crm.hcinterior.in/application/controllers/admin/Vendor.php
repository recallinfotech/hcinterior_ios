<?php

if (!defined('BASEPATH'))
    exit('No direct script access allowed');

class Vendor extends Admin_Controller
{
    private $menu_id;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('vendor_model');
        $this->menu_id = get_any_field('tbl_menu', array('link' => 'admin/vendor'), 'menu_id');
        if (empty($this->menu_id)) {
            $this->menu_id = 225;
        }
    }

    public function index($id = NULL)
    {
        $user_type = $this->session->userdata('user_type');
        if ($user_type != 1 && !check_permission('vendor_menu')) {
            set_message('error', 'Access Denied: You do not have permission to view Vendor.');
            redirect('admin/dashboard');
        }

        $data['title'] = lang('vendor');
        $data['active'] = 1;

        // 1. Fetch trade categories from tbl_vendor_category
        $data['categories'] = $this->db->where('status', 1)->order_by('category_name ASC')->get('tbl_vendor_category')->result();

        // 2. Fetch all vendors with Category and Job Orders Aggregations
        $this->db->select('v.*, vc.category_name, 
            COALESCE(jo.total_orders, 0) as total_job_orders,
            COALESCE(jo.total_amount, 0) as total_job_amount,
            COALESCE(jo.pending_orders, 0) as pending_job_orders,
            COALESCE(jo.completed_orders, 0) as completed_job_orders
        ');
        $this->db->from('vendor v');
        $this->db->join('tbl_vendor_category vc', 'vc.vendor_category_id = v.category_id', 'left');
        $subquery = "(SELECT vendor_id, 
                             COUNT(job_order_id) as total_orders, 
                             SUM(total_amount) as total_amount,
                             SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_orders,
                             SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_orders
                      FROM job_orders 
                      GROUP BY vendor_id) jo";
        $this->db->join($subquery, 'jo.vendor_id = v.Id', 'left');
        $this->db->order_by('v.Id', 'DESC');
        $vendors = $this->db->get()->result();
        $data['vendors'] = $vendors;

        // Fetch category relations map for all vendors
        $rel_rows = $this->db->select('r.vendor_id, vc.category_name')
                             ->from('tbl_vendor_category_relation r')
                             ->join('tbl_vendor_category vc', 'vc.vendor_category_id = r.vendor_category_id')
                             ->get()->result();
        $vendor_cats_map = array();
        foreach ($rel_rows as $rr) {
            $vendor_cats_map[$rr->vendor_id][] = $rr->category_name;
        }
        $data['vendor_cats_map'] = $vendor_cats_map;

        // 3. Compute KPI Summary
        $total_vendors = count($vendors);
        $vendors_with_orders = 0;
        $total_orders = 0;
        $total_value = 0;
        $active_cats = count($data['categories']);

        foreach ($vendors as $v) {
            if ($v->total_job_orders > 0) {
                $vendors_with_orders++;
                $total_orders += intval($v->total_job_orders);
                $total_value += floatval($v->total_job_amount);
            }
        }

        $data['kpi'] = (object) array(
            'total_vendors' => $total_vendors,
            'vendors_with_orders' => $vendors_with_orders,
            'total_job_orders' => $total_orders,
            'total_value' => $total_value,
            'total_categories' => $active_cats
        );

        $data['subview'] = $this->load->view('admin/vendor/manage_vendor', $data, TRUE);
        $this->load->view('admin/_layout_main', $data);
    }

    public function vendorList()
    {
        if ($this->input->is_ajax_request()) {
            $user_type = $this->session->userdata('user_type');
            if ($user_type != 1 && !check_permission('vendor_menu')) {
                echo json_encode(array('data' => array()));
                exit;
            }

            $this->load->model('datatables');
            $this->datatables->table = 'vendor';
            $this->datatables->join_table = array('tbl_vendor_category');
            $this->datatables->join_where = array('tbl_vendor_category.vendor_category_id = vendor.category_id');
            $this->datatables->select = array('vendor.*', 'tbl_vendor_category.category_name as legacy_category_name');

            $main_column = array('vendor.vendor_name', 'vendor.category_id', 'vendor.phone', 'vendor.email', 'vendor.city', 'vendor.createdate');
            $action_array = array('vendor.Id');
            $result = array_merge($main_column, $action_array);
            $this->datatables->column_order = $result;
            $this->datatables->column_search = array('vendor.vendor_code', 'vendor.vendor_name', 'vendor.phone', 'vendor.email', 'vendor.city', 'vendor.gstin', 'vendor.pan_card');

            $this->datatables->order = array('vendor.Id' => 'desc');

            // Category filter from request
            $cat_filter = $this->input->post('category_id');
            $where = null;
            if (!empty($cat_filter)) {
                $sub_vendors = $this->db->select('vendor_id')
                                        ->where('vendor_category_id', $cat_filter)
                                        ->get('tbl_vendor_category_relation')->result_array();
                $v_ids = array_column($sub_vendors, 'vendor_id');
                if (!empty($v_ids)) {
                    $where = array('vendor.Id' => $v_ids);
                } else {
                    $where = array('vendor.category_id' => $cat_filter);
                }
            }

            // Pre-fetch Job Order counts for fast mapping
            $jo_counts = $this->db->select('vendor_id, COUNT(job_order_id) as total_orders, COALESCE(SUM(total_amount), 0) as total_val')
                                  ->from('job_orders')
                                  ->group_by('vendor_id')
                                  ->get()->result();
            $jo_map = array();
            foreach ($jo_counts as $j) {
                $jo_map[$j->vendor_id] = $j;
            }

            // Pre-fetch multiple categories mapping for each vendor
            $relations = $this->db->select('r.vendor_id, vc.category_name')
                                  ->from('tbl_vendor_category_relation r')
                                  ->join('tbl_vendor_category vc', 'vc.vendor_category_id = r.vendor_category_id')
                                  ->get()->result();
            $cat_map = array();
            foreach ($relations as $r) {
                $cat_map[$r->vendor_id][] = $r->category_name;
            }

            $fetch_data = make_datatables($where);

            $data = array();

            $edited = ($user_type == 1 || check_permission('vendor_create') || can_action($this->menu_id, 'edited'));
            $deleted = ($user_type == 1 || check_permission('vendor_delete') || can_action($this->menu_id, 'deleted'));
            foreach ($fetch_data as $_key => $v_items) {
                $action = null;
                $sub_array = array();

                // 1. Vendor Name
                $sub_array[] = '<a href="' . base_url('admin/vendor/vendor_details/' . $v_items->Id) . '" class="text-bold text-info" data-toggle="modal" data-target="#myModal_lg">' . htmlspecialchars($v_items->vendor_name) . '</a>';

                // 2. Categories (Multi-badge display)
                if (!empty($cat_map[$v_items->Id])) {
                    $cat_badges = '';
                    foreach ($cat_map[$v_items->Id] as $cname) {
                        $cat_badges .= '<span class="badge" style="background:#7c3aed; color:#fff; font-size:11px; font-weight:600; margin: 2px 2px; display: inline-block;"><i class="fa fa-tag"></i> ' . htmlspecialchars($cname) . '</span> ';
                    }
                    $sub_array[] = $cat_badges;
                } elseif (!empty($v_items->legacy_category_name)) {
                    $sub_array[] = '<span class="badge" style="background:#7c3aed; color:#fff; font-size:11px; font-weight:600;"><i class="fa fa-tag"></i> ' . htmlspecialchars($v_items->legacy_category_name) . '</span>';
                } else {
                    $sub_array[] = '<span class="text-muted">-</span>';
                }

                // 3. Phone & Email
                $contact = '';
                if (!empty($v_items->phone)) {
                    $contact .= '<a href="tel:' . htmlspecialchars($v_items->phone) . '"><i class="fa fa-phone text-success"></i> ' . htmlspecialchars($v_items->phone) . '</a>';
                }
                if (!empty($v_items->email)) {
                    $contact .= (!empty($contact) ? '<br>' : '') . '<small class="text-muted"><i class="fa fa-envelope-o"></i> ' . htmlspecialchars($v_items->email) . '</small>';
                }
                $sub_array[] = !empty($contact) ? $contact : '-';

                // 4. City & State
                $location = htmlspecialchars($v_items->city ?: '');
                if (!empty($v_items->state)) {
                    $location .= (!empty($location) ? ', ' : '') . htmlspecialchars($v_items->state);
                }
                $sub_array[] = !empty($location) ? $location : '-';

                // 5. Job Orders Count Badge
                $ord_count = isset($jo_map[$v_items->Id]) ? intval($jo_map[$v_items->Id]->total_orders) : 0;
                $ord_val = isset($jo_map[$v_items->Id]) ? floatval($jo_map[$v_items->Id]->total_val) : 0;
                if ($ord_count > 0) {
                    $jo_badge = '<a href="' . base_url('admin/client/job_order_list?vendor_id=' . $v_items->Id) . '" target="_blank" class="badge" style="background:#e0f2fe; color:#0369a1; border:1px solid #bae6fd; font-size:11px; font-weight:700; padding:4px 8px; text-decoration:none;" title="View ' . $ord_count . ' Job Orders">' . $ord_count . ' Orders</a>';
                    $jo_badge .= '<br><small class="text-bold text-success">₹ ' . number_format($ord_val, 2) . '</small>';
                } else {
                    $jo_badge = '<span class="badge" style="background:#f1f5f9; color:#64748b; font-size:11px; padding:4px 8px;">0 Orders</span>';
                }
                $sub_array[] = $jo_badge;

                // 6. Created Date
                $sub_array[] = !empty($v_items->createdate) ? display_date($v_items->createdate) : '-';

                // 7. Actions
                $action .= '<a href="' . base_url('admin/vendor/vendor_details/' . $v_items->Id) . '" class="btn btn-info btn-xs mr-xs" title="' . lang('view') . '" data-toggle="modal" data-target="#myModal_lg"><i class="fa fa-eye"></i></a> ';

                if (!empty($edited)) {
                    $action .= btn_edit('admin/vendor/create_vendor/' . $v_items->Id) . ' ';
                }
                if (!empty($deleted)) {
                    $action .= ajax_anchor(base_url("admin/vendor/delete_vendor/$v_items->Id"), "<i class='btn btn-xs btn-danger fa fa-trash-o'></i>", array("class" => "", "title" => lang('delete'), "data-fade-out-on-success" => "#table_" . $_key, "data-closest-target" => "tr")) . ' ';
                }
                $sub_array[] = $action;
                $data[] = $sub_array;
            }
            render_table($data);
        } else {
            redirect('admin/dashboard');
        }
    }

    public function new_vendor($id = NULL)
    {
        $user_type = $this->session->userdata('user_type');
        $can_create_edit = ($user_type == 1 || check_permission('vendor_create') || can_action($this->menu_id, 'created') || can_action($this->menu_id, 'edited'));
        if (!$can_create_edit) {
            echo '<div class="alert alert-danger" style="margin:20px;">Access Denied: You do not have permission to create or edit vendors.</div>';
            return;
        }

        $data['title'] = !empty($id) ? lang('edit_vendor') : lang('new_vendor');
        $data['next_vendor_code'] = $this->vendor_model->get_next_vendor_code();
        $data['categories'] = $this->db->where('status', 1)->order_by('category_name ASC')->get('tbl_vendor_category')->result();
        $data['selected_category_ids'] = array();

        if (!empty($id) && is_numeric($id)) {
            $data['vendor_info'] = $this->vendor_model->check_by(array('Id' => $id), 'vendor');
            $selected = $this->db->where('vendor_id', $id)->get('tbl_vendor_category_relation')->result_array();
            if (!empty($selected)) {
                $data['selected_category_ids'] = array_column($selected, 'vendor_category_id');
            } elseif (!empty($data['vendor_info']->category_ids)) {
                $data['selected_category_ids'] = explode(',', $data['vendor_info']->category_ids);
            } elseif (!empty($data['vendor_info']->category_id)) {
                $data['selected_category_ids'] = array($data['vendor_info']->category_id);
            }
        }
        $data['subview'] = $this->load->view('admin/vendor/new_vendor', $data, FALSE);
        $this->load->view('admin/_layout_modal', $data);
    }

    public function create_vendor($id = NULL)
    {
        $user_type = $this->session->userdata('user_type');
        $can_create_edit = ($user_type == 1 || check_permission('vendor_create') || can_action($this->menu_id, 'created') || can_action($this->menu_id, 'edited'));
        if (!$can_create_edit) {
            set_message('error', 'Access Denied: You do not have permission to create or edit vendors.');
            redirect('admin/vendor');
        }

        $data['title'] = !empty($id) ? lang('edit_vendor') : lang('new_vendor');
        $data['next_vendor_code'] = $this->vendor_model->get_next_vendor_code();
        $data['categories'] = $this->db->where('status', 1)->order_by('category_name ASC')->get('tbl_vendor_category')->result();
        $data['selected_category_ids'] = array();

        if (!empty($id) && is_numeric($id)) {
            $data['vendor_info'] = $this->vendor_model->check_by(array('Id' => $id), 'vendor');
            $selected = $this->db->where('vendor_id', $id)->get('tbl_vendor_category_relation')->result_array();
            if (!empty($selected)) {
                $data['selected_category_ids'] = array_column($selected, 'vendor_category_id');
            } elseif (!empty($data['vendor_info']->category_ids)) {
                $data['selected_category_ids'] = explode(',', $data['vendor_info']->category_ids);
            } elseif (!empty($data['vendor_info']->category_id)) {
                $data['selected_category_ids'] = array($data['vendor_info']->category_id);
            }
        }
        $data['active'] = 2;
        $data['subview'] = $this->load->view('admin/vendor/create_vendor', $data, TRUE);
        $this->load->view('admin/_layout_main', $data);
    }

    public function edit_vendor($id = NULL)
    {
        $this->create_vendor($id);
    }

    public function vendor_details($id = NULL)
    {
        if (empty($id) || !is_numeric($id)) {
            redirect('admin/vendor');
        }

        $user_type = $this->session->userdata('user_type');
        if ($user_type != 1 && !check_permission('vendor_menu')) {
            echo '<div class="alert alert-danger" style="margin:20px;">Access Denied</div>';
            return;
        }

        $data['title'] = lang('vendor_details');
        
        $this->db->select('v.*, vc.category_name, 
            COALESCE(jo.total_orders, 0) as total_job_orders,
            COALESCE(jo.total_amount, 0) as total_job_amount
        ');
        $this->db->from('vendor v');
        $this->db->join('tbl_vendor_category vc', 'vc.vendor_category_id = v.category_id', 'left');
        $subquery = "(SELECT vendor_id, COUNT(job_order_id) as total_orders, SUM(total_amount) as total_amount FROM job_orders GROUP BY vendor_id) jo";
        $this->db->join($subquery, 'jo.vendor_id = v.Id', 'left');
        $this->db->where('v.Id', $id);
        $data['vendor_info'] = $this->db->get()->row();

        // Fetch all assigned categories
        $data['assigned_categories'] = $this->db->select('vc.category_name')
            ->from('tbl_vendor_category_relation r')
            ->join('tbl_vendor_category vc', 'vc.vendor_category_id = r.vendor_category_id')
            ->where('r.vendor_id', $id)
            ->get()->result();

        $data['can_edit'] = ($user_type == 1 || check_permission('vendor_create') || can_action($this->menu_id, 'edited'));
        if (empty($data['vendor_info'])) {
            echo '<div class="alert alert-danger" style="margin:20px;">' . lang('there_in_no_value') . '</div>';
            return;
        }
        $this->load->view('admin/vendor/vendor_details', $data);
    }

    private function upload_vendor_document($field_name, $existing_file = null)
    {
        if (!empty($_FILES[$field_name]['name'])) {
            $upload_path = 'uploads/vendor/';
            if (!is_dir($upload_path)) {
                mkdir($upload_path, 0777, true);
            }
            $config['upload_path']   = $upload_path;
            $config['allowed_types'] = 'jpg|jpeg|png|pdf|doc|docx|webp';
            $config['max_size']      = '10240'; // 10MB
            $config['encrypt_name']  = TRUE;

            $this->load->library('upload');
            $this->upload->initialize($config);

            if ($this->upload->do_upload($field_name)) {
                $upload_data = $this->upload->data();
                return $upload_path . $upload_data['file_name'];
            }
        }
        return $existing_file;
    }

    public function save_vendor($id = NULL)
    {
        $user_type = $this->session->userdata('user_type');
        $created = ($user_type == 1 || check_permission('vendor_create') || can_action($this->menu_id, 'created'));
        $edited = ($user_type == 1 || check_permission('vendor_create') || can_action($this->menu_id, 'edited'));

        if (!empty($created) || (!empty($edited) && !empty($id))) {
            $this->vendor_model->_table_name = 'vendor';
            $this->vendor_model->_primary_key = 'Id';

            $existing_vendor = !empty($id) ? $this->vendor_model->check_by(array('Id' => $id), 'vendor') : null;

            $data = $this->vendor_model->array_from_post(array(
                'vendor_code', 'vendor_name', 'phone', 'email', 'gstin', 'gst', 'pan_card', 
                'adhar_card', 'address', 'city', 'pincode', 'state', 'bank_details'
            ));

            // Auto-generate or format Vendor Code (Format: HVC00#)
            if (empty($data['vendor_code'])) {
                $data['vendor_code'] = !empty($existing_vendor->vendor_code) ? $existing_vendor->vendor_code : $this->vendor_model->get_next_vendor_code();
            } else {
                $data['vendor_code'] = strtoupper(trim($data['vendor_code']));
            }

            // Document File Uploads
            $data['gst_file']    = $this->upload_vendor_document('gst_file', !empty($existing_vendor->gst_file) ? $existing_vendor->gst_file : null);
            $data['pan_file']    = $this->upload_vendor_document('pan_file', !empty($existing_vendor->pan_file) ? $existing_vendor->pan_file : null);
            $data['adhar_file']  = $this->upload_vendor_document('adhar_file', !empty($existing_vendor->adhar_file) ? $existing_vendor->adhar_file : null);
            $data['cheque_file'] = $this->upload_vendor_document('cheque_file', !empty($existing_vendor->cheque_file) ? $existing_vendor->cheque_file : null);

            // Multiple Categories Handling
            $category_ids = $this->input->post('category_ids', TRUE);

            // Mandatory validation: All fields mandatory EXCEPT GSTIN/GST
            $required_fields = array(
                'vendor_code' => 'Vendor Code',
                'vendor_name' => 'Vendor Name',
                'phone'       => 'Phone',
                'email'       => 'Email',
                'address'     => 'Address',
                'city'        => 'City',
                'state'       => 'State',
                'pincode'     => 'Pincode',
                'pan_card'    => 'PAN Card Number',
                'adhar_card'  => 'Aadhaar Card Number',
                'bank_details'=> 'Bank Details'
            );

            $missing_fields = array();
            foreach ($required_fields as $fkey => $flabel) {
                if (empty($data[$fkey])) {
                    $missing_fields[] = $flabel;
                }
            }

            if (empty($category_ids) || !is_array($category_ids)) {
                $missing_fields[] = 'Trade Categories';
            }

            if (empty($id)) {
                if (empty($data['pan_file'])) {
                    $missing_fields[] = 'PAN Card Document File';
                }
                if (empty($data['adhar_file'])) {
                    $missing_fields[] = 'Aadhaar Card Document File';
                }
                if (empty($data['cheque_file'])) {
                    $missing_fields[] = 'Cancelled Cheque Document File';
                }
            }

            if (!empty($missing_fields)) {
                set_message('error', 'The following mandatory fields are required: ' . implode(', ', $missing_fields));
                redirect('admin/vendor/create_vendor' . (!empty($id) ? '/' . $id : ''));
                return;
            }

            // Sync GST & GSTIN (Optional)
            if (!empty($data['gstin'])) {
                $data['gst'] = $data['gstin'];
            } elseif (!empty($data['gst'])) {
                $data['gstin'] = $data['gst'];
            }

            if (!empty($category_ids) && is_array($category_ids)) {
                $clean_cids = array_filter(array_unique(array_map('intval', $category_ids)));
                $data['category_id'] = !empty($clean_cids) ? reset($clean_cids) : NULL;
                $data['category_ids'] = !empty($clean_cids) ? implode(',', $clean_cids) : NULL;
            } else {
                $data['category_id'] = NULL;
                $data['category_ids'] = NULL;
            }

            if (empty($id)) {
                $data['createdate'] = date('Y-m-d H:i:s');
            }

            $return_id = $this->vendor_model->save($data, $id);
            $vendor_id = !empty($id) ? $id : $return_id;

            // Sync tbl_vendor_category_relation
            $this->db->where('vendor_id', $vendor_id)->delete('tbl_vendor_category_relation');
            if (!empty($category_ids) && is_array($category_ids)) {
                $cat_batch = array();
                foreach ($category_ids as $cid) {
                    $cid = intval($cid);
                    if ($cid > 0) {
                        $cat_batch[] = array(
                            'vendor_id' => $vendor_id,
                            'vendor_category_id' => $cid,
                            'created_at' => date('Y-m-d H:i:s')
                        );
                    }
                }
                if (!empty($cat_batch)) {
                    $this->db->insert_batch('tbl_vendor_category_relation', $cat_batch);
                }
            }

            if (!empty($id)) {
                $action = 'update_vendor';
                $msg = lang('update_vendor');
                $activity_id = $id;
            } else {
                $action = 'save_vendor';
                $msg = lang('save_vendor');
                $activity_id = $return_id;
            }

            $activity = array(
                'user' => $this->session->userdata('user_id'),
                'module' => 'vendor',
                'module_field_id' => $activity_id,
                'activity' => $action,
                'icon' => 'fa-circle-o',
                'value1' => $data['vendor_name']
            );
            $this->vendor_model->_table_name = 'tbl_activities';
            $this->vendor_model->_primary_key = 'activities_id';
            $this->vendor_model->save($activity);

            set_message('success', $msg);
        } else {
            set_message('error', lang('there_in_no_value'));
        }
        redirect('admin/vendor');
    }

    public function delete_vendor($id = NULL)
    {
        $user_type = $this->session->userdata('user_type');
        $deleted = ($user_type == 1 || check_permission('vendor_delete') || can_action($this->menu_id, 'deleted'));
        if (!empty($deleted) && !empty($id)) {
            $vendor_info = $this->vendor_model->check_by(array('Id' => $id), 'vendor');
            if (!empty($vendor_info)) {
                $activity = array(
                    'user' => $this->session->userdata('user_id'),
                    'module' => 'vendor',
                    'module_field_id' => $id,
                    'activity' => 'delete_vendor',
                    'icon' => 'fa-circle-o',
                    'value1' => $vendor_info->vendor_name
                );
                $this->vendor_model->_table_name = 'tbl_activities';
                $this->vendor_model->_primary_key = 'activities_id';
                $this->vendor_model->save($activity);

                $this->vendor_model->_table_name = 'vendor';
                $this->vendor_model->_primary_key = 'Id';
                $this->vendor_model->delete($id);

                // Clean up category relation rows
                $this->db->where('vendor_id', $id)->delete('tbl_vendor_category_relation');

                $type = 'success';
                $message = lang('delete_vendor');
            } else {
                $type = 'error';
                $message = lang('there_in_no_value');
            }
        } else {
            $type = 'error';
            $message = lang('there_in_no_value');
        }
        echo json_encode(array("status" => $type, 'message' => $message));
        exit();
    }

    public function categories($id = NULL)
    {
        $user_type = $this->session->userdata('user_type');
        if ($user_type != 1 && !check_permission('vendor_menu')) {
            set_message('error', 'Access Denied: You do not have permission to view Vendor Categories.');
            redirect('admin/dashboard');
        }

        $data['title'] = 'Vendor Categories';
        $data['active'] = 'categories';
        $data['all_categories'] = $this->db->order_by('category_name ASC')->get('tbl_vendor_category')->result();

        if (!empty($id) && is_numeric($id)) {
            $data['category_info'] = $this->db->where('vendor_category_id', $id)->get('tbl_vendor_category')->row();
        }

        // Count vendors per category
        $cat_counts = $this->db->select('vendor_category_id, COUNT(vendor_id) as total_vendors')
                               ->group_by('vendor_category_id')
                               ->get('tbl_vendor_category_relation')->result();
        $counts_map = array();
        foreach ($cat_counts as $cc) {
            $counts_map[$cc->vendor_category_id] = $cc->total_vendors;
        }
        $data['vendor_counts'] = $counts_map;

        $data['subview'] = $this->load->view('admin/vendor/manage_categories', $data, TRUE);
        $this->load->view('admin/_layout_main', $data);
    }

    public function save_category($id = NULL)
    {
        $category_name = trim($this->input->post('category_name', TRUE));
        $description   = trim($this->input->post('description', TRUE));
        $status        = $this->input->post('status', TRUE) !== null ? intval($this->input->post('status', TRUE)) : 1;

        if (empty($category_name)) {
            set_message('error', 'Category Name is required.');
            redirect('admin/vendor/categories');
            return;
        }

        $data = array(
            'category_name' => $category_name,
            'description'   => $description,
            'status'        => $status,
            'updated_at'    => date('Y-m-d H:i:s')
        );

        if (!empty($id)) {
            $this->db->where('vendor_category_id', $id)->update('tbl_vendor_category', $data);
            set_message('success', 'Vendor category updated successfully.');
        } else {
            $data['created_at'] = date('Y-m-d H:i:s');
            $this->db->insert('tbl_vendor_category', $data);
            set_message('success', 'Vendor category created successfully.');
        }
        redirect('admin/vendor/categories');
    }

    public function delete_category($id = NULL)
    {
        if (!empty($id)) {
            $this->db->where('vendor_category_id', $id)->delete('tbl_vendor_category');
            $this->db->where('vendor_category_id', $id)->delete('tbl_vendor_category_relation');
            set_message('success', 'Vendor category deleted successfully.');
        }
        redirect('admin/vendor/categories');
    }
}
