<?php

if (!defined('BASEPATH'))
    exit('No direct script access allowed');

class Items extends Admin_Controller
{
    
    public function __construct()
    {
        parent::__construct();
        $this->load->model('items_model');
    }
    
    public function items_list($id = NULL, $opt = null)
    {
        $data['title'] = lang('all_items');
        if (!empty($id)) {
            if (is_numeric($id)) {
                $data['active'] = 2;
                $data['items_info'] = $this->items_model->check_by(array('saved_items_id' => $id), 'tbl_saved_items');
            } else {
                if ($id == 'manufacturer') {
                    $data['active'] = 4;
                    $data['manufacturer_info'] = $this->items_model->check_by(array('manufacturer_id' => $opt), 'tbl_manufacturer');
                } else {
                    $data['active'] = 3;
                    $data['group_info'] = $this->items_model->check_by(array('customer_group_id' => $opt), 'tbl_customer_group');
                }
            }
        } else {
            $data['active'] = 1;
        }
        $data['categoryList'] = $this->items_model->select_data('tbl_category', 'category_id', 'category_name', array('status' => 'published'));
        $data['warehouseList'] = $this->items_model->select_data('tbl_warehouse', 'warehouse_id', 'warehouse_name', array('status' => 'published'));
        $data['all_customer_group'] = $this->items_model->select_data('tbl_customer_group', 'customer_group_id', 'customer_group', array('type' => 'items'));
        $data['all_manufacturer'] = $this->items_model->select_data('tbl_manufacturer', 'manufacturer_id', 'manufacturer');
        $data['dropzone'] = 1;

        // Product type counts for filter tabs
        $data['total_items_count'] = $this->db->from('tbl_saved_items')->count_all_results();
        $data['main_product_count'] = $this->db->where('product_type', 'Main Product')->from('tbl_saved_items')->count_all_results();
        $data['sub_product_count'] = $this->db->where('product_type', 'Sub Product')->from('tbl_saved_items')->count_all_results();
        $data['child_product_count'] = $this->db->where('product_type', 'Child Product')->from('tbl_saved_items')->count_all_results();

       // print_r($data['categoryList']);
        $data['subview'] = $this->load->view('admin/items/items_list', $data, TRUE);
        $this->load->view('admin/_layout_main', $data); //page load
    }
    
    public function new_items($id = NULL, $opt = null)
    {
        $data['title'] = lang('all_items');
        $data['items_info'] = $this->items_model->check_by(array('saved_items_id' => $id), 'tbl_saved_items');
        if (!empty($id)) {
            if (is_numeric($id)) {
                
                $data['items_info'] = $this->items_model->check_by(array('saved_items_id' => $id), 'tbl_saved_items');
            }
        }
        $data['categoryList'] = $this->db->where('type', 'Main')->get('tbl_category')->result();
        $data['product_categoryList'] = $this->db->where('type', 'Main')->get('tbl_product_category')->result();
        $data['main_product'] = $this->db->where('product_type', 'Main Product')->get('tbl_saved_items')->result();
        $data['sub_product'] = $this->db->where('product_type', 'Sub Product')->get('tbl_saved_items')->result();
        $data['child_product'] = $this->db->where('product_type', 'Child Product')->get('tbl_saved_items')->result();
           
        $data['warehouseList'] = $this->items_model->select_data('tbl_warehouse', 'warehouse_id', 'warehouse_name', array('status' => 'published'));
        $data['all_customer_group'] = $this->items_model->select_data('tbl_customer_group', 'customer_group_id', 'customer_group', array('type' => 'items'));
        $data['all_manufacturer'] = $this->items_model->select_data('tbl_manufacturer', 'manufacturer_id', 'manufacturer');
        $data['all_category_location'] = $this->items_model->select_data('tbl_category_location', 'category_location_id', 'category_location');
        $data['all_pricing_sessions'] = $this->db->where('status', 1)->order_by('sort_order', 'ASC')->get('tbl_pricing_sessions')->result();
        $data['item_session_prices'] = array();
        if (!empty($id)) {
            $sess_prices = $this->db->where('item_id', $id)->get('tbl_item_session_pricing')->result();
            if (!empty($sess_prices)) {
                foreach ($sess_prices as $sp) {
                    $data['item_session_prices'][$sp->session_code] = $sp->unit_cost;
                }
            }
        }
        $data['dropzone'] = 1;
        $data['subview'] = $this->load->view('admin/items/createitems', $data, TRUE);
        $this->load->view('admin/_layout_main', $data); //page load
    }


    // AJAX to get subcategories
public function get_product_sub_categories() {
    $productId = $this->input->post('productId');
    $subcategories = $this->db
        ->where('main_category_id', $productId)
        ->where('type', 'Sub Category')
        ->get('tbl_product_category')
        ->result();

    echo json_encode($subcategories);
}


    // AJAX to get subcategories
public function get_sub_categories() {
    $main_id = $this->input->post('main_id');
    $subcategories = $this->db
        ->where('main_category_id', $main_id)
        ->where('type', 'Sub Category')
        ->get('tbl_category')
        ->result();

    echo json_encode($subcategories);
}

// AJAX to get grand subcategories
public function get_grand_sub_categories() {
    $sub_id = $this->input->post('sub_id');
    $grand_sub = $this->db
        ->where('sub_category_id', $sub_id)
        ->where('type', 'Grand Sub Category')
        ->get('tbl_category')
        ->result();

    echo json_encode($grand_sub);
}
    
 

    public function newitems_group($id = NULL, $opt = null)
    {
        $data['title'] = lang('all_items');
        if (!empty($id)) {
            if ($id == 'group') {
                $data['active'] = 3;
                $data['group_info'] = $this->items_model->check_by(array('customer_group_id' => $opt), 'tbl_customer_group');
            }
        }
        
        $data['subview'] = $this->load->view('admin/items/grouplist', $data, TRUE);
        $this->load->view('admin/_layout_main', $data); //page load
    }
    
    public function itemsList($group_id = null, $type = null)
    {
        if ($this->input->is_ajax_request()) {
            $this->load->model('datatables');
            $this->datatables->table = 'tbl_saved_items';
            $this->datatables->join_table = array('tbl_customer_group', 'tbl_manufacturer');
            $this->datatables->join_where = array('tbl_customer_group.customer_group_id=tbl_saved_items.customer_group_id', 'tbl_manufacturer.manufacturer_id=tbl_saved_items.manufacturer_id');
            
            $custom_field = custom_form_table_search(18);
            $action_array = array('saved_items_id');
            $main_column = array('item_name', 'code', 'hsn_code', 'cost_price', 'unit_cost', 'jo_price', 'jo_description', 'unit_type', 'tbl_customer_group.customer_group', 'tbl_manufacturer.manufacturer');
            $result = array_merge($main_column, $custom_field, $action_array);
            $this->datatables->column_order = $result;
            $this->datatables->column_search = $result;
            $this->datatables->order = array('saved_items_id' => 'desc');
            
            // get all invoice
            if (!empty($type) && $type == 'by_group') {
                $where = array('tbl_saved_items.customer_group_id' => $group_id);
            } else if (!empty($type) && $type == 'by_manufacturer') {
                $where = array('tbl_saved_items.manufacturer_id' => $group_id);
            } else if (!empty($type) && $type == 'by_warehouse') {
                $where = array('tbl_saved_items.warehouse_id' => $group_id);
            } else if (!empty($type) && $type == 'by_product_type') {
                $product_type = str_replace('_', ' ', urldecode($group_id));
                $where = array('tbl_saved_items.product_type' => $product_type);
            } else {
                $where = null;
            }
            $fetch_data = make_datatables($where);
            $data = array();
            $edited = can_action('39', 'edited');
            $deleted = can_action('39', 'deleted');
            foreach ($fetch_data as $_key => $v_items) {
                $action = null;
                $item_name = !empty($v_items->item_name) ? $v_items->item_name : $v_items->item_name;
                
                $sub_array = array();
                if (!empty($deleted)) {
                    $sub_array[] = '<div class="checkbox c-checkbox" ><label class="needsclick"> <input value="' . $v_items->saved_items_id . '" type="checkbox"><span class="fa fa-check"></span></label></div>';
                }
                $sub_array[] = '<a data-toggle="modal" data-target="#myModal_extra_lg" href="' . base_url('admin/items/items_details/' . $v_items->saved_items_id) . '"><strong class="block">' . $item_name . '</strong></a>' . ' ' . lang('code') . ': <span class="tags">' . (!empty($v_items->code) ? $v_items->code : '-') . '</span><br/>' . lang('manufacturer') . ': <span class="tags">' . (!empty($v_items->manufacturer) ? $v_items->manufacturer : '-') . '</span>';
                
                $invoice_view = config_item('invoice_view');
                if (!empty($invoice_view) && $invoice_view == '2') {
                    $sub_array[] = $v_items->hsn_code;
                }
                if (!empty(admin())) {
                    $sub_array[] = display_money($v_items->cost_price, default_currency());
                }
                $sub_array[] = display_money($v_items->unit_cost, default_currency());

                // Inline JO Price with quick save button (Only for Main Product)
                if (!empty($v_items->product_type) && trim($v_items->product_type) === 'Main Product') {
                    $jo_val = (!empty($v_items->jo_price) && floatval($v_items->jo_price) > 0) ? floatval($v_items->jo_price) : 0;
                    $jo_input = '<div class="input-group input-group-sm" style="min-width: 130px; max-width: 145px; margin: 0 auto;">'
                        . '<span class="input-group-addon" style="padding: 2px 7px; font-weight: bold; background: #f8fafc; font-size: 12px; color: #555;">₹</span>'
                        . '<input type="number" step="0.01" min="0" class="form-control input-sm jo-price-input" id="jo_price_' . $v_items->saved_items_id . '" data-id="' . $v_items->saved_items_id . '" value="' . ($jo_val > 0 ? number_format($jo_val, 2, '.', '') : '0.00') . '" style="height: 30px; padding: 2px 6px; font-weight: 600; text-align: right;" placeholder="0.00">'
                        . '<span class="input-group-btn">'
                        . '<button type="button" class="btn btn-sm btn-success btn-save-jo-price" id="btn_save_jo_' . $v_items->saved_items_id . '" data-id="' . $v_items->saved_items_id . '" title="Save JO Price" style="height: 30px; padding: 2px 9px;">'
                        . '<i class="fa fa-save"></i>'
                        . '</button>'
                        . '</span>'
                        . '</div>';
                    $sub_array[] = $jo_input;
                } else {
                    $sub_array[] = '<div class="text-center text-muted" style="font-size: 13px;">-</div>';
                }

                // JO Description column (Add / View button with modal edit)
                $has_jo_desc = (!empty($v_items->jo_description) && trim($v_items->jo_description) !== '');
                $item_display_name = htmlspecialchars($item_name, ENT_QUOTES);
                if ($has_jo_desc) {
                    $jo_desc_btn = '<div class="text-center" id="jo_desc_btn_wrap_' . $v_items->saved_items_id . '">'
                        . '<button type="button" class="btn btn-xs btn-info btn-open-jo-desc" data-id="' . $v_items->saved_items_id . '" data-name="' . $item_display_name . '" style="background-color: #0284c7; border-color: #0284c7; color: #fff; font-weight: 600; padding: 3px 12px; border-radius: 4px; box-shadow: 0 1px 2px rgba(0,0,0,0.08);" title="View / Edit JO Description">'
                        . '<i class="fa fa-eye"></i> View'
                        . '</button>'
                        . '</div>';
                } else {
                    $jo_desc_btn = '<div class="text-center" id="jo_desc_btn_wrap_' . $v_items->saved_items_id . '">'
                        . '<button type="button" class="btn btn-xs btn-default btn-open-jo-desc" data-id="' . $v_items->saved_items_id . '" data-name="' . $item_display_name . '" style="border: 1px dashed #3b82f6; color: #2563eb; font-weight: 600; padding: 3px 12px; border-radius: 4px; background: #eff6ff;" title="Add JO Description">'
                        . '<i class="fa fa-plus"></i> Add'
                        . '</button>'
                        . '</div>';
                }
                $sub_array[] = $jo_desc_btn;
                $sub_array[] = $v_items->unit_type;
                if (!is_numeric($v_items->tax_rates_id)) {
                    $tax_rates = json_decode($v_items->tax_rates_id);
                } else {
                    $tax_rates = null;
                }
                $rates = null;
                if (!empty($tax_rates)) {
                    if (is_array($tax_rates)) {
                        foreach ($tax_rates as $key => $tax_id) {
                            $taxes_info = $this->db->where('tax_rates_id', $tax_id)->get('tbl_tax_rates')->row();
                            if (!empty($taxes_info)) {
                                $rates .= $key + 1 . '. ' . $taxes_info->tax_rate_name . '&nbsp;&nbsp; (' . $taxes_info->tax_rate_percent . '% ) <br>';
                            }
                        }
                    } else {
                        $rates = $this->db->where('tax_rates_id', $tax_rates)->get('tbl_tax_rates')->row()->tax_rate_name;
                    }
                }
                $sub_array[] = $rates;
                $sub_array[] =  $v_items->product_type;
                
                $sub_array[] = (!empty($v_items->customer_group) ? '<span class="tags">' . $v_items->customer_group . '</span>' : ' ');
                //                $sub_array[] = (!empty($v_items->warehouse_name) ? '<span class="tags">' . $v_items->warehouse_name . '</span>' : ' ');
                $custom_form_table = custom_form_table(18, $v_items->saved_items_id);
                
                if (!empty($custom_form_table)) {
                    foreach ($custom_form_table as $c_label => $v_fields) {
                        $sub_array[] = $v_fields;
                    }
                }
                
                if (!empty($edited)) {
                    $action .= btn_edit('admin/items/new_items/' . $v_items->saved_items_id) . ' ';
                }
                if (!empty($deleted)) {
                    $action .= ajax_anchor(base_url("admin/items/delete_items/$v_items->saved_items_id"), "<i class='btn btn-xs btn-danger fa fa-trash-o'></i>", array("class" => "", "title" => lang('delete'), "data-fade-out-on-success" => "#table_" . $_key)) . ' ';
                }
                if (!empty($edited)) {
                    $action .= '<a class="btn btn-inverse btn-xs" data-toggle="tooltip" data-placement="top" title="' . lang('print_barcode') . '"  target="_blank" href="' . base_url('admin/items/single_barcode/' . $v_items->saved_items_id) . '"><i class="fa fa-barcode" ></i></a>' . ' ';
                }
                $sub_array[] = $action;
                $data[] = $sub_array;
            }
            
            render_table($data, $where);
        } else {
            redirect('admin/dashboard');
        }
    }

    public function update_jo_price()
    {
        if ($this->input->is_ajax_request()) {
            $saved_items_id = $this->input->post('saved_items_id', TRUE);
            $jo_price = $this->input->post('jo_price', TRUE);

            if (!empty($saved_items_id)) {
                $item = $this->db->where('saved_items_id', $saved_items_id)->get('tbl_saved_items')->row();
                if (empty($item)) {
                    echo json_encode(array(
                        'status' => 'error',
                        'message' => 'Invalid Item ID.'
                    ));
                    exit;
                }

                if (empty($item->product_type) || trim($item->product_type) !== 'Main Product') {
                    echo json_encode(array(
                        'status' => 'error',
                        'message' => 'JO Price can only be set for Main Product items.'
                    ));
                    exit;
                }

                $jo_price = (isset($jo_price) && $jo_price !== '') ? floatval($jo_price) : 0.00;
                if ($jo_price < 0) {
                    $jo_price = 0.00;
                }

                $this->db->where('saved_items_id', $saved_items_id)->update('tbl_saved_items', array('jo_price' => $jo_price));

                $item_name = !empty($item->item_name) ? $item->item_name : 'Item';

                echo json_encode(array(
                    'status' => 'success',
                    'message' => $item_name . ' JO Price updated to ₹ ' . number_format($jo_price, 2),
                    'jo_price' => number_format($jo_price, 2, '.', '')
                ));
            } else {
                echo json_encode(array(
                    'status' => 'error',
                    'message' => 'Invalid Item ID.'
                ));
            }
            exit;
        } else {
            redirect('admin/dashboard');
        }
    }

    public function get_jo_description_ajax($id = NULL)
    {
        if ($this->input->is_ajax_request()) {
            if (empty($id)) {
                echo json_encode(array('status' => 'error', 'message' => 'Invalid Item ID.'));
                exit;
            }
            $item = $this->db->where('saved_items_id', $id)->get('tbl_saved_items')->row();
            if (empty($item)) {
                echo json_encode(array('status' => 'error', 'message' => 'Item not found.'));
                exit;
            }
            echo json_encode(array(
                'status' => 'success',
                'saved_items_id' => $item->saved_items_id,
                'item_name' => $item->item_name,
                'jo_description' => !empty($item->jo_description) ? $item->jo_description : ''
            ));
            exit;
        } else {
            redirect('admin/dashboard');
        }
    }

    public function save_jo_description_ajax()
    {
        if ($this->input->is_ajax_request()) {
            $saved_items_id = $this->input->post('saved_items_id', TRUE);
            $jo_description = $this->input->post('jo_description', FALSE);

            if (empty($saved_items_id)) {
                echo json_encode(array('status' => 'error', 'message' => 'Invalid Item ID.'));
                exit;
            }

            $item = $this->db->where('saved_items_id', $saved_items_id)->get('tbl_saved_items')->row();
            if (empty($item)) {
                echo json_encode(array('status' => 'error', 'message' => 'Item not found.'));
                exit;
            }

            $desc_val = (isset($jo_description) && trim($jo_description) !== '') ? trim($jo_description) : NULL;

            $this->db->where('saved_items_id', $saved_items_id)->update('tbl_saved_items', array('jo_description' => $desc_val));

            $item_name = !empty($item->item_name) ? $item->item_name : 'Item';

            echo json_encode(array(
                'status' => 'success',
                'message' => $item_name . ' JO Description saved successfully.',
                'saved_items_id' => $saved_items_id,
                'item_name' => $item_name,
                'has_desc' => !empty($desc_val)
            ));
            exit;
        } else {
            redirect('admin/dashboard');
        }
    }
    
    public function saved_items($id = NULL)
    {

   
        $data = $this->items_model->array_from_post(array('item_name', 'manufacturer_id', 'code', 'barcode_symbology', 'item_desc', 'jo_description', 'hsn_code', 'cost_price', 'unit_cost', 'jo_price', 'unit_type', 'customer_group_id', 'quantity', 'main_category_id', 'sub_category_id', 'grand_sub_category_id','category_location_id', 'product_type', 'main_product_id', 'sub_product_id', 'child_product_id','product_category_id', 'product_sub_category_id' ));

        // jo_price is only applicable for Main Product
        if (empty($data['product_type']) || trim($data['product_type']) !== 'Main Product') {
            $data['jo_price'] = 0.00;
        }
        $tax_rates = $this->input->post('tax_rates_id', true);
        $total_tax = 0;
        if (!empty($tax_rates)) {
            foreach ($tax_rates as $tax_id) {
                $tax_info = $this->db->where('tax_rates_id', $tax_id)->get('tbl_tax_rates')->row();
                $total_tax += $tax_info->tax_rate_percent;
            }
        }
        if (!empty($tax_rates)) {
            $data['tax_rates_id'] = json_encode($tax_rates);
        } else {
            $data['tax_rates_id'] = '-';
        }
        
        $warehouse_id = $this->input->post("warehouse_id", true);
        
        // update root category
        $where = array('item_name' => $data['item_name']);
        // duplicate value check in DB
        if (!empty($id)) { // if id exist in db update data
            $saved_items_id = array('saved_items_id !=' => $id);
        } else { // if id is not exist then set id as null
            $saved_items_id = null;
        }
        save_custom_field(18, $id);
        // check whether this input data already exist or not
        $check_items = $this->items_model->check_update('tbl_saved_items', $where, $saved_items_id);
        // if (!empty($check_items)) { // if input data already exist show error alert
        //     // massage for user
        //     $type = 'error';
        //     $msg = "<strong style='color:#000'>" . $data['item_name'] . '</strong>  ' . lang('already_exist');
        // } else { // save and update query          
            
            $upload_file = array();
            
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
                        if (!empty($new_file_name)) {
                            $up_data = array(
                                "fileName" => $new_file_name,
                                "path" => "uploads/" . $new_file_name,
                                "fullPath" => getcwd() . "/uploads/" . $new_file_name,
                                "ext" => '.' . end($file_ext),
                                "size" => round($size, 2),
                                "is_image" => $is_image,
                            );
                            array_push($upload_file, $up_data);
                        }
                    }
                }
            }
            $fileName = $this->input->post('fileName', true);
            $path = $this->input->post('path', true);
            $fullPath = $this->input->post('fullPath', true);
            $size = $this->input->post('size', true);
            $is_image = $this->input->post('is_image', true);
            
            if (!empty($fileName)) {
                foreach ($fileName as $key => $name) {
                    $old['fileName'] = $name;
                    $old['path'] = $path[$key];
                    $old['fullPath'] = $fullPath[$key];
                    $old['size'] = $size[$key];
                    $old['is_image'] = $is_image[$key];
                    
                    array_push($upload_file, $old);
                }
            }
            if (!empty($upload_file)) {
                $data['upload_file'] = json_encode($upload_file);
            } else {
                $data['upload_file'] = null;
            }
            
            $sub_total = $data['unit_cost'] * $data['quantity'];
            $data['item_tax_total'] = ($total_tax / 100) * $sub_total;
            $data['total_cost'] = $sub_total + $data['item_tax_total'];
            
            $this->items_model->_table_name = 'tbl_saved_items';
            $this->items_model->_primary_key = 'saved_items_id';
          
            $return_id = $this->items_model->save($data, $id);
    //             print_r($return_id);
    //    exit();
            $_data['warehouse_id'] = $warehouse_id;
            $_data['quantity'] = $data['quantity'];
            $_data['product_id'] = $return_id;
            $check = get_row('tbl_warehouses_products', array('warehouse_id ' => $_data['warehouse_id'], 'product_id' => $_data['product_id']));
            $this->items_model->_table_name = 'tbl_warehouses_products';
            $this->items_model->_primary_key = 'id';
         
            if (!empty($check)) {
                $_data['quantity'] = $_data['quantity'] + $check->quantity;
                $_data['product_id'] = $return_id;
                $_data_id = $check->id;

                //  print_r($_data);
                //  exit();
                $this->items_model->save($_data, $_data_id);
            } else {
               
                $this->items_model->save($_data);
            }
            
            // Save Session Prices for this item
            $target_item_id = !empty($id) ? $id : $return_id;
            $session_prices = $this->input->post('session_prices', TRUE);
            if (!empty($session_prices) && is_array($session_prices)) {
                foreach ($session_prices as $sess_code => $price_val) {
                    $sess_code = trim($sess_code);
                    if ($price_val !== '' && is_numeric($price_val)) {
                        $p_val = floatval($price_val);
                        if ($p_val < 0) $p_val = 0.00;
                        $exist = $this->db->where('item_id', $target_item_id)->where('session_code', $sess_code)->get('tbl_item_session_pricing')->row();
                        if (!empty($exist)) {
                            $this->db->where('id', $exist->id)->update('tbl_item_session_pricing', [
                                'unit_cost' => $p_val,
                                'updated_at' => date('Y-m-d H:i:s')
                            ]);
                        } else {
                            $this->db->insert('tbl_item_session_pricing', [
                                'item_id' => $target_item_id,
                                'session_code' => $sess_code,
                                'unit_cost' => $p_val,
                                'created_at' => date('Y-m-d H:i:s'),
                                'updated_at' => date('Y-m-d H:i:s')
                            ]);
                        }
                    }
                }
            } elseif (empty($id)) {
                // If brand new item and no session prices passed, initialize for all active sessions using base unit_cost
                $all_sessions = $this->db->where('status', 1)->get('tbl_pricing_sessions')->result();
                if (!empty($all_sessions)) {
                    foreach ($all_sessions as $as) {
                        $this->db->insert('tbl_item_session_pricing', [
                            'item_id' => $target_item_id,
                            'session_code' => $as->session_code,
                            'unit_cost' => floatval($data['unit_cost']),
                            'created_at' => date('Y-m-d H:i:s'),
                            'updated_at' => date('Y-m-d H:i:s')
                        ]);
                    }
                }
            }
            //
           
            if (!empty($id)) {
                $id = $id;
                $action = 'activity_update_items';
                $msg = lang('update_items');
            } else {
                $id = $return_id;
                $action = 'activity_save_items';
                $msg = lang('save_items');
            }
            $activity = array(
                'user' => $this->session->userdata('user_id'),
                'module' => 'items',
                'module_field_id' => $id,
                'activity' => $action,
                'icon' => 'fa-circle-o',
                'value1' => $data['item_name']
            );
            $this->items_model->_table_name = 'tbl_activities';
            $this->items_model->_primary_key = 'activities_id';
            $this->items_model->save($activity);
            // messages for user
            
            $type = "success";
        //}
          
        $message = $msg;
        set_message($type, $message);
        redirect('admin/items/items_list');
    }
    
    public function bulk_delete()
    {
        $selected_id = $this->input->post('ids', true);
        if (!empty($selected_id)) {
            foreach ($selected_id as $id) {
                $result[] = $this->delete_items($id, true);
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
    
    public function delete_items($id, $bulk = null)
    {
        $deleted = can_action('39', 'deleted');
        if (!empty($deleted)) {
            $items_info = $this->items_model->check_by(array('saved_items_id' => $id), 'tbl_saved_items');
            $activity = array(
                'user' => $this->session->userdata('user_id'),
                'module' => 'items',
                'module_field_id' => $id,
                'activity' => 'activity_items_deleted',
                'icon' => 'fa-circle-o',
                'value1' => $items_info->item_name
            );
            $this->items_model->_table_name = 'tbl_activities';
            $this->items_model->_primary_key = 'activities_id';
            $this->items_model->save($activity);
            
            $this->items_model->_table_name = 'tbl_saved_items';
            $this->items_model->_primary_key = 'saved_items_id';
            $this->items_model->delete($id);
            $type = 'success';
            $message = lang('items_deleted');
        } else {
            $type = "error";
            $message = lang('no_permission');
        }
        if (!empty($bulk)) {
            return (array("status" => $type, 'message' => $message));
        }
        echo json_encode(array("status" => $type, 'message' => $message));
        exit();
    }
    
    public function items_group()
    {
        $data['title'] = lang('lead_source');
        $data['subview'] = $this->load->view('admin/items/items_group', $data, FALSE);
        $this->load->view('admin/_layout_modal', $data);
    }
    
    public function update_group($id = null)
    {
        $this->items_model->_table_name = 'tbl_customer_group';
        $this->items_model->_primary_key = 'customer_group_id';
        
        $cate_data['customer_group'] = $this->input->post('customer_group', TRUE);
        $cate_data['description'] = $this->input->post('description', TRUE);
        $cate_data['type'] = 'items';
        $id = $this->items_model->save($cate_data, $id);
        
        $activity = array(
            'user' => $this->session->userdata('user_id'),
            'module' => 'settings',
            'module_field_id' => $id,
            'activity' => ('customer_group_added'),
            'value1' => $cate_data['customer_group']
        );
        $this->items_model->_table_name = 'tbl_activities';
        $this->items_model->_primary_key = 'activities_id';
        $this->items_model->save($activity);
        
        // messages for user
        $type = "success";
        $msg = lang('customer_group_added');
        if (!empty($id)) {
            $result = array(
                'id' => $id,
                'group' => $cate_data['customer_group'],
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
    
    public function saved_group($id = null)
    {
        $this->items_model->_table_name = 'tbl_customer_group';
        $this->items_model->_primary_key = 'customer_group_id';
        
        $cate_data['customer_group'] = $this->input->post('customer_group', TRUE);
        $cate_data['description'] = $this->input->post('description', TRUE);
        $cate_data['type'] = 'items';
        
        $id = $this->items_model->save($cate_data, $id);
        
        $activity = array(
            'user' => $this->session->userdata('user_id'),
            'module' => 'settings',
            'module_field_id' => $id,
            'activity' => ('customer_group_added'),
            'value1' => $cate_data['customer_group']
        );
        $this->items_model->_table_name = 'tbl_activities';
        $this->items_model->_primary_key = 'activities_id';
        $this->items_model->save($activity);
        
        // messages for user
        $type = "success";
        $msg = lang('customer_group_added');
        $message = $msg;
        set_message($type, $message);
        redirect('admin/items/newitems_group');
    }
    
    public function items_manufacturerlist($id = null, $opt = null)
    {
        $data['title'] = lang('all_items');
        if (!empty($id)) {
            if ($id == 'manufacturer') {
                $data['active'] = 4;
                $data['manufacturer_info'] = $this->items_model->check_by(array('manufacturer_id' => $opt), 'tbl_manufacturer');
            }
        } else {
            $data['active'] = 1;
        }
        $data['subview'] = $this->load->view('admin/items/manufactureerlist', $data, TRUE);
        $this->load->view('admin/_layout_main', $data); //page load
    }


        
    public function items_category_location($id = null, $opt = null)
    {
        $data['title'] = lang('all_items');
        if (!empty($id)) {
            if ($id == 'category_location') {
                $data['active'] = 6;
                $data['category_location_info'] = $this->items_model->check_by(array('category_location_id' => $opt), 'tbl_category_location');
            }
        } else {
            $data['active'] = 1;
        }
        $data['subview'] = $this->load->view('admin/items/category_location_list', $data, TRUE);
        $this->load->view('admin/_layout_main', $data); //page load
    }
    
    public function delete_group($id)
    {
        $customer_group = $this->items_model->check_by(array('customer_group_id' => $id), 'tbl_customer_group');
        $activity = array(
            'user' => $this->session->userdata('user_id'),
            'module' => 'settings',
            'module_field_id' => $id,
            'activity' => ('activity_delete_a_customer_group'),
            'value1' => $customer_group->customer_group,
        );
        $this->items_model->_table_name = 'tbl_activities';
        $this->items_model->_primary_key = 'activities_id';
        $this->items_model->save($activity);
        
        $this->items_model->_table_name = 'tbl_customer_group';
        $this->items_model->_primary_key = 'customer_group_id';
        $this->items_model->delete($id);
        // messages for user
        $type = "success";
        $message = lang('category_deleted');
        echo json_encode(array("status" => $type, 'message' => $message));
        exit();
    }
    
    public function import()
    {
        $header = lang('items');
        $data['title'] = lang('import') . ' ' . $header;
        $data['permission_user'] = $this->items_model->all_permission_user('30');
        $data['type'] = 'items';
        $data['subview'] = $this->load->view('admin/items/import', $data, TRUE);
        $this->load->view('admin/_layout_main', $data); //page load
    }
    
    
    public function save_imported()
    {
        $this->load->library('excel');
        ob_start();
        $file = $_FILES["upload_file"]["tmp_name"];
        if (!empty($file)) {
            $valid = false;
            $types = array('Excel2007', 'Excel5', 'CSV');
            foreach ($types as $type) {
                $reader = PHPExcel_IOFactory::createReader($type);
                if ($reader->canRead($file)) {
                    $valid = true;
                }
            }
            if (!empty($valid)) {
                try {
                    $objPHPExcel = PHPExcel_IOFactory::load($file);
                } catch (Exception $e) {
                    die("Error loading file :" . $e->getMessage());
                }
                //All data from excel
                $sheetData = $objPHPExcel->getActiveSheet()->toArray(null, true, true, true);
                
                $all_data = array();
                for ($x = 2; $x <= count(array($sheetData)); $x++) {
                    $data['item_name'] = trim($sheetData[$x]["A"]);
                    $data['item_desc'] = trim($sheetData[$x]["B"]);
                    $data['quantity'] = trim($sheetData[$x]["C"]);
                    $unit_cost = str_replace(',', '.', trim($sheetData[$x]["D"]));
                    $data['unit_cost'] = preg_replace("/[^0-9,.]/", "", $unit_cost);
                    $data['unit_type'] = trim($sheetData[$x]["E"]);
                    $data['barcode_symbology'] = 'code128';
                    $taxtname = $this->remove_numbers(trim($sheetData[$x]["F"]));
                    $taxtname = explode("_", $taxtname);
                    $taxtname = array_map('trim', $taxtname);
                    $taxtname = array_filter($taxtname);
                    $tax_id = array();
                    if (is_array($taxtname)) {
                        if (!empty($taxtname)) {
                            foreach ($taxtname as $val) {
                                array_push($tax_id, $this->db->where('tax_rate_name', $val)->get('tbl_tax_rates')->row('tax_rates_id'));
                            }
                        }
                    } else {
                        $tax_id = $this->db->where('tax_rate_name', $taxtname)->get('tbl_tax_rates')->row('tax_rates_id');
                    }
                    if (!empty($tax_id)) {
                        $data['tax_rates_id'] = json_encode($tax_id);
                    } else {
                        $data['tax_rates_id'] = '-';
                    }
                    $category_code = trim($sheetData[$x]["G"]);
                    $category_code_info = $this->items_model->check_by(array('type' => 'items', 'customer_group' => $category_code), 'tbl_customer_group');
                    if (!empty($category_code_info)) {
                        $data['customer_group_id'] = $category_code_info->customer_group_id;
                    } else {
                        $category['type'] = 'items';
                        $category['customer_group'] = $category_code;
                        $this->items_model->_table_name = "tbl_customer_group"; //table name
                        $this->items_model->_primary_key = "customer_group_id";
                        $data['customer_group_id'] = $this->items_model->save($category);
                    }
                    $all_data[] = $data;
                }
                if (!empty($all_data)) {
                    $this->db->insert_batch('tbl_saved_items', $all_data);
                }
                $type = 'success';
                $message = lang('save_new_items');
                $redirect = 'items';
            } else {
                $type = 'error';
                $message = "Sorry your uploaded file type not allowed ! please upload XLS/CSV File ";
            }
        } else {
            $type = 'error';
            $message = "You did not Select File! please upload XLS/CSV File ";
        }
        set_message($type, $message);
        redirect('admin/items/items_list');
    }
    
    function remove_numbers($string)
    {
        $string = preg_replace("/\([^)]+\)/", "", $string);
        $num = array('0.', '1.', '2.', '3.', '4.', '5.', '6.', '7.', '8.', '9.');
        return str_replace($num, '_', $string);
    }
    
    public function items_details($id = NULL)
    {
        $data['title'] = lang('items_details');
        $staffwarehouse = $this->session->userdata('warehouse_id');
        if (!empty($id)) {
            $data['items_info'] = $this->items_model->check_by(array('saved_items_id' => $id), 'tbl_saved_items');
            $data['warehouse_info'] = $this->items_model->warehouse_porduct($id);
            if (!empty($staffwarehouse)) {
                $data['staff_warehouse_info'] = $this->items_model->warehouse_porduct($id, $staffwarehouse);
            }
            $data['barcode'] = $this->product_barcode($data['items_info']->code, $data['items_info']->barcode_symbology, 60);
            $data['all_pricing_sessions'] = $this->db->where('status', 1)->order_by('sort_order', 'ASC')->get('tbl_pricing_sessions')->result();
            $data['item_session_prices'] = array();
            $sess_rows = $this->db->where('item_id', $id)->get('tbl_item_session_pricing')->result();
            if (!empty($sess_rows)) {
                foreach ($sess_rows as $sr) {
                    $data['item_session_prices'][$sr->session_code] = $sr->unit_cost;
                }
            }
        }
        
        
        $data['subview'] = $this->load->view('admin/items/items_details', $data, false);
        $this->load->view('admin/_layout_modal_lg', $data); //page load
    }
    
    public function single_barcode($id)
    {
        $currency = $this->db->where('code', config_item('default_currency'))->get('tbl_currencies')->row();
        $product = get_row('tbl_saved_items', array('saved_items_id' => $id));
        $total = $product->quantity - 1;
        $html = "";
        $html .= '<table class="table table-bordered table-centered mb0">
        <tbody><tr>';
        if ($product->quantity > 0) {
            for ($r = 0; $r <= $total; $r++) {
                if ($r % 4 == 0) {
                    $html .= '</tr><tr>';
                }
                //                $rw = (bool)($r & 1);
                //                    $html .= $rw ? '</tr><tr>' : '';
                $html .= '<td class="text-center"><h4 class="m-sm">' . config_item('website_name') . '</h4><strong>' . $product->item_name . '</strong><br>' . $this->product_barcode($product->code, $product->barcode_symbology, 60) . ' <br><span class="price">' . lang('price') . ': ' . display_money($product->unit_cost, $currency->symbol) . '</span></td>';
            }
        } else {
            for ($r = 0; $r <= 9; $r++) {
                if ($r != 1) {
                    $rw = (bool)($r & 1);
                    $html .= $rw ? '</tr><tr>' : '';
                }
                $html .= '<td><h4>' . config_item('website_name') . '</h4><strong class="text-center">' . $product->item_name . '</strong><br>' . $this->product_barcode($product->code, $product->barcode_symbology, 60) . ' <br><span class="price">' . lang('price') . ': ' . display_money($product->unit_cost, $currency->symbol) . '</span></td>';
            }
        }
        $html .= '</tr></tbody>
        </table>';
        $data['html'] = $html;
        $data['title'] = lang("print_barcodes") . ' (' . $product->item_name . ')';
        $data['subview'] = $this->load->view('admin/items/single_barcode', $data, TRUE);
        $this->load->view('admin/_layout_main', $data); //page load
    }
    
    function product_barcode($product_code = NULL, $bcs = 'code128', $height = 60)
    {
        return "<img src='" . site_url('admin/items/gen_barcode/' . $product_code . '/' . $bcs . '/' . $height) . "' alt='{$product_code}' class='bcimg' />";
    }
    
    function gen_barcode($product_code = NULL, $bcs = 'code128', $height = 60, $text = 1)
    {
        $drawText = ($text != 1) ? FALSE : TRUE;
        $this->load->library('zend');
        $this->zend->load('Zend/Barcode');
        $barcodeOptions = array('text' => $product_code, 'barHeight' => $height, 'drawText' => $drawText, 'factor' => 1);
        $rendererOptions = array('imageType' => 'png', 'horizontalPosition' => 'center', 'verticalPosition' => 'middle');
        echo Zend_Barcode::render($bcs, 'image', $barcodeOptions, $rendererOptions);
        exit();
    }
    
    public function transferItem()
    {
        $data['title'] = lang("transferItem");
        $data['subview'] = $this->load->view('admin/items/transferItem/manage', $data, TRUE);
        $this->load->view('admin/_layout_main', $data); //page load
    }
    
    
    public function transferItemList()
    {
        if (!empty($this->input->is_ajax_request())) {
            $this->load->model('datatables');
            $this->datatables->table = 'tbl_transfer_itemlist';
            $this->datatables->join_table = array('tbl_transfer_item', 'tbl_saved_items');
            $this->datatables->join_where = array('tbl_transfer_item.transfer_item_id=tbl_transfer_itemlist.transfer_item_id', 'tbl_saved_items.saved_items_id=tbl_transfer_itemlist.saved_items_id');
            
            $custom_field = custom_form_table_search(18);
            $action_array = array('transfer_itemList_id');
            $main_column = array('tbl_transfer_item.reference_no', 'tbl_transfer_item.status', 'tbl_transfer_item.from_warehouse_id', 'tbl_transfer_item.to_warehouse_id', 'tbl_transfer_item.status');
            $result = array_merge($main_column, $custom_field, $action_array);
            $this->datatables->column_order = $result;
            $this->datatables->column_search = $result;
            $this->db->group_by('reference_no');
            $this->datatables->order = array('transfer_itemList_id' => 'desc');
            $fetch_data = make_datatables();
            $data = array();
            $edited = can_action('187', 'edited');
            $deleted = can_action('187', 'deleted');
            foreach ($fetch_data as $_key => $v_items) {
                $action = null;
                $can_edit = $this->items_model->can_action('tbl_transfer_itemlist', 'edit', array('transfer_itemList_id' => $v_items->transfer_itemList_id));
                $can_delete = $this->items_model->can_action('tbl_transfer_itemlist', 'delete', array('transfer_itemList_id' => $v_items->transfer_itemList_id));
                
                
                $item_name = !empty($v_items->reference_no) ? $v_items->reference_no : $v_items->reference_no;
                $formmane = get_row('tbl_warehouse', array('warehouse_id' => $v_items->from_warehouse_id));
                $tomane = get_row('tbl_warehouse', array('warehouse_id' => $v_items->to_warehouse_id));
                
                $sub_array = array();
                if (!empty($deleted)) {
                    $sub_array[] = '<div class="checkbox c-checkbox" ><label class="needsclick"> <input value="' . $v_items->transfer_itemList_id . '" type="checkbox"><span class="fa fa-check"></span></label></div>';
                }
                //                $sub_array[] = '<a data-toggle="modal" data-target="#myModal_extra_lg" href="' . base_url('admin/items/transfer_details/' . $v_items->transfer_itemList_id) . '"><strong class="block">' . $item_name .'</strong>';
                $sub_array[] = '<a href="' . base_url() . 'admin/items/transfer_details/' . $v_items->transfer_itemList_id . '"><strong class="block">' . $item_name . '</strong></a>';
                $sub_array[] = strftime(config_item('date_format'), strtotime($v_items->date));
                $sub_array[] = $formmane->warehouse_name;
                $sub_array[] = $tomane->warehouse_name;
                $invoice_view = config_item('invoice_view');
                if (!empty($invoice_view) && $invoice_view == '2') {
                    $sub_array[] = $v_items->hsn_code;
                }
                
                $sub_array[] = display_money($this->items_model->transfer_calculate_to('transfer_cost', $v_items->transfer_item_id));
                //                $sub_array[] = $v_items->status;
                
                $statusss = null;
                if (!empty($v_items->status)) {
                    if ($v_items->status == 'complete') {
                        $statusss = "<span class='label label-success'>" . lang($v_items->status) . "</span>";
                    } elseif ($v_items->status == 'approved') {
                        $statusss = "<span class='label label-primary'>" . lang($v_items->status) . "</span>";
                    } elseif ($v_items->status == 'rejected') {
                        $statusss = "<span class='label label-danger'>" . lang($v_items->status) . "</span>";
                    } else {
                        $statusss = "<span class='label label-warning'>" . lang($v_items->status) . "</span>";
                    }
                }
                $change_status = null;
                if (!empty($can_edit) || !empty($edited)) {
                    $ch_url = base_url() . 'admin/items/change_status/';
                    $change_status = '<div class="btn-group">
        <button class="btn btn-xs btn-default dropdown-toggle"
                data-toggle="dropdown">
            <span class="caret"></span></button>
        <ul class="dropdown-menu animated zoomIn">
            <li>
                <a href="' . $ch_url . $v_items->transfer_item_id . '/pending' . '">' . lang('pending') . '</a>
                </li>
            
            <li>
                <a href="' . $ch_url . $v_items->transfer_item_id . '/complete' . '">' . lang('completed') . '</a>
            </li>
            <li>
                <a href="' . $ch_url . $v_items->transfer_item_id . '/approved' . '">' . lang('approved') . '</a>
                </li>
            
            <li>
                <a href="' . $ch_url . $v_items->transfer_item_id . '/rejected' . '">' . lang('rejected') . '</a>
            </li>
        </ul>
    </div>';
                }
                $sub_array[] = $statusss . ' ' . $change_status;
                
                if (!empty($can_edit) && !empty($edited)) {
                    $action .= btn_edit('admin/items/createTransferItem/' . $v_items->transfer_item_id) . ' ';
                }
                if (!empty($can_delete) && !empty($deleted)) {
                    $action .= ajax_anchor(base_url("admin/items/delete_transfer/" . $v_items->transfer_item_id), "<i class='btn btn-xs btn-danger fa fa-trash-o'></i>", array("class" => "", "title" => lang('delete'), "data-fade-out-on-success" => "#table_" . $_key)) . ' ';
                }
                if (!empty($can_edit) && !empty($edited)) {
                    $action .= btn_view('admin/items/transfer_details/' . $v_items->transfer_itemList_id) . ' ';
                }
                $sub_array[] = $action;
                
                
                if (!is_numeric($v_items->tax_rates_id)) {
                    $tax_rates = json_decode($v_items->tax_rates_id);
                } else {
                    $tax_rates = null;
                }
                
                
                $custom_form_table = custom_form_table(18, $v_items->saved_items_id);
                
                if (!empty($custom_form_table)) {
                    foreach ($custom_form_table as $c_label => $v_fields) {
                        $sub_array[] = $v_fields;
                    }
                }
                
                
                $data[] = $sub_array;
            }
            
            //
            render_table($data);
        } else {
            redirect('admin/dashboard');
        }
    }
    
    public function transfer_details($id = NULL)
    {
        $data['title'] = 'Transfer Details';
        if (!empty($id)) {
            
            $data['item_info'] = $this->db->query("SELECT tbl_transfer_itemlist.*, tbl_transfer_item.*,
            (select  tbl_warehouse.warehouse_name from tbl_warehouse where tbl_transfer_item. from_warehouse_id = tbl_warehouse.warehouse_id) as from_warehouse_name,
            (select  tbl_warehouse.warehouse_name from tbl_warehouse where tbl_transfer_item. to_warehouse_id = tbl_warehouse.warehouse_id) as to_warehouse_name,
            (select  tbl_warehouse.warehouse_code from tbl_warehouse where tbl_transfer_itemlist. warehouse_id = tbl_warehouse.warehouse_id) as warehouse_code
            FROM tbl_transfer_itemlist
            JOIN tbl_transfer_item ON tbl_transfer_itemlist.transfer_item_id = tbl_transfer_item.transfer_item_id
                WHERE transfer_itemList_id= ? ", array($id))->row();
            
            //exit;
            
            // print_r($data['item_info']); exit;
            
        }
        
        
        $data['subview'] = $this->load->view('admin/items/transferItem/transfer_details', $data, TRUE);
        $this->load->view('admin/_layout_main', $data); //page load
    }
    
    
    public function createTransferItem($id = null)
    {
        
        
        $data['title'] = lang("transferItem");
        $data['dropzone'] = true;
        if (!empty($id)) {
            $data['items_info'] = get_row('tbl_transfer_item', array('transfer_item_id' => $id));
        }
        $data['items_info'] = get_row('tbl_transfer_item', array('transfer_item_id' => $id));
        
        $data['warehouseList'] = $this->items_model->select_data('tbl_warehouse', 'warehouse_id', 'warehouse_name', array('status' => 'published'));
        $data['subview'] = $this->load->view('admin/items/transferItem/create', $data, TRUE);
        $this->load->view('admin/_layout_main', $data); //page load
    }
    
    public function saveTransferItem($id = null)
    {
        $created = can_action_by_label('transferItem', 'created');
        $edited = can_action_by_label('transferItem', 'edited');
        if (!empty($created) || !empty($edited) && !empty($id)) {
            $this->load->model('invoice_model');
            $data = $this->items_model->array_from_post(array('reference_no', 'date', 'to_warehouse_id', 'status', 'notes', 'show_quantity_as'));
            
            
            $upload_file = array();
            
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
                            $up_data = array(
                                "fileName" => $new_file_name,
                                "path" => "uploads/" . $new_file_name,
                                "fullPath" => getcwd() . "/uploads/" . $new_file_name,
                                "ext" => '.' . end($file_ext),
                                "size" => round($size, 2),
                                "is_image" => $is_image,
                            );
                            array_push($upload_file, $up_data);
                        }
                    }
                }
            }
            
            $fileName = $this->input->post('fileName', true);
            $path = $this->input->post('path', true);
            $fullPath = $this->input->post('fullPath', true);
            $size = $this->input->post('size', true);
            $is_image = $this->input->post('is_image', true);
            
            if (!empty($fileName)) {
                foreach ($fileName as $key => $name) {
                    $old['fileName'] = $name;
                    $old['path'] = $path[$key];
                    $old['fullPath'] = $fullPath[$key];
                    $old['size'] = $size[$key];
                    $old['is_image'] = $is_image[$key];
                    
                    array_push($upload_file, $old);
                }
            }
            if (!empty($upload_file)) {
                $data['attachment'] = json_encode($upload_file);
            } else {
                $data['attachment'] = null;
            }
            
            $data['shipping_cost'] = $this->input->post('adjustment', true);
            $data['from_warehouse_id'] = $this->input->post('warehouse_id', true);
            
            
            if ($data['from_warehouse_id'] == $data['to_warehouse_id']) {
                set_message('error', lang('please_select_different_warehouse'));
                redirect('admin/items/createTransferItem');
            }
            if (!empty($data['to_warehouse_id'])) {
                $data['user_id'] = my_id();
                
                $tax['tax_name'] = $this->input->post('total_tax_name', TRUE);
                $tax['total_tax'] = $this->input->post('total_tax', TRUE);
                $data['total_tax'] = json_encode($tax);
                $i_tax = 0;
                if (!empty($tax['total_tax'])) {
                    foreach ($tax['total_tax'] as $v_tax) {
                        $i_tax += $v_tax;
                    }
                }
                $data['tax'] = $i_tax;
                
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
                    $data['permission'] = $assigned;
                } else {
                    set_message('error', lang('assigned_to') . ' Field is required');
                    if (empty($_SERVER['HTTP_REFERER'])) {
                        redirect('admin/items/createTransferItem');
                    } else {
                        redirect($_SERVER['HTTP_REFERER']);
                    }
                }
                
                $this->invoice_model->_table_name = 'tbl_transfer_item';
                $this->invoice_model->_primary_key = 'transfer_item_id';
                
                if (!empty($id)) {
                    $invoice_id = $id;
                    
                    $can_edit = $this->invoice_model->can_action('tbl_invoices', 'edit', array('invoices_id' => $id));
                    if (!empty($can_edit)) {
                        $this->invoice_model->save($data, $id);
                    } else {
                        set_message('error', lang('there_in_no_value'));
                        redirect('admin/items/createTransferItem');
                    }
                    $action = ('activity_invoice_updated');
                    $description = 'not_invoice_updated';
                    $msg = lang('invoice_updated');
                } else {
                    $this->invoice_model->_table_name = 'tbl_transfer_item';
                    $this->invoice_model->_primary_key = 'transfer_item_id';
                    $invoice_id = $this->invoice_model->save($data);
                    
                    $action = ('activity_invoice_created');
                    $description = 'not_invoice_created';
                    $msg = lang('invoice_created');
                }
                $qty_calculation = config_item('qty_calculation_from_items');
                $removed_items = $this->input->post('removed_items', TRUE);
                if (!empty($removed_items)) {
                    foreach ($removed_items as $r_id) {
                        if ($r_id != 'undefined') {
                            if (!empty($qty_calculation) && $qty_calculation == 'Yes') {
                                $itemInfo = get_row('tbl_items', array('items_id' => $r_id));
                                $this->invoice_model->return_items($itemInfo->saved_items_id, $itemInfo->quantity, $data['warehouse_id']);
                            }
                            $this->db->where('items_id', $r_id);
                            $this->db->delete('tbl_items');
                        }
                    }
                }
                
                $itemsid = $this->input->post('items_id', TRUE);
                $items_data = $this->input->post('items', true);
                
                if (!empty($items_data)) {
                    $index = 0;
                    foreach ($items_data as $items) {
                        unset($items['invoice_items_id']);
                        unset($items['total_qty']);
                        $items['transfer_item_id'] = $invoice_id;
                        $tax = 0;
                        if (!empty($items['taxname'])) {
                            foreach ($items['taxname'] as $tax_name) {
                                $tax_rate = explode("|", $tax_name);
                                $tax += $tax_rate[1];
                            }
                            $items['item_tax_name'] = $items['taxname'];
                            unset($items['taxname']);
                            $items['item_tax_name'] = json_encode($items['item_tax_name']);
                        }
                        if (empty($items['saved_items_id'])) {
                            $items['saved_items_id'] = 0;
                        }
                        
                        $price = $items['quantity'] * $items['unit_cost'];
                        $items['item_tax_total'] = ($price / 100 * $tax);
                        $items['total_cost'] = $price;
                        $items['warehouse_id'] = $data['to_warehouse_id'];
                        // get all client
                        
                        if (!empty($data['to_warehouse_id']) && !empty($data['from_warehouse_id']) && $data['status'] == 'approved') {
                            $this->items_model->_table_name = 'tbl_warehouses_products';
                            $this->items_model->_primary_key = 'id';
                            $check = get_row('tbl_warehouses_products', array('warehouse_id ' => $data['to_warehouse_id'], 'product_id' => $items['saved_items_id']));
                            $check2 = get_row('tbl_warehouses_products', array('warehouse_id ' => $data['from_warehouse_id'], 'product_id' => $items['saved_items_id']));
                            
                            if (!empty($check)) {
                                $_data['quantity'] = $items['quantity'] + $check->quantity;
                                $_data_id = $check->id;
                                $this->items_model->save($_data, $_data_id);
                                $_data['quantity'] = $items['quantity'] - $check->quantity;
                                $_data_id = $check2->id;
                                $this->items_model->save($_data, $_data_id);
                            } else {
                                $_data['quantity'] = $items['quantity'];
                                $_data['warehouse_id'] = $data['to_warehouse_id'];
                                $_data['product_id'] = $items['saved_items_id'];
                                $this->items_model->save($_data);
                                $_data['quantity'] = $items['quantity'] - $check2->quantity;
                                $_data_id = $check2->id;
                                $this->items_model->save($_data, $_data_id);
                            }
                        }
                        
                        
                        $this->invoice_model->_table_name = 'tbl_transfer_itemlist';
                        $this->invoice_model->_primary_key = 'transfer_itemList_id';
                        
                        if (!empty($items['items_id'])) {
                            $items_id = $items['items_id'];
                            unset($items['items_id']);
                            if (!empty($qty_calculation) && $qty_calculation == 'Yes') {
                                // $this->check_existing_qty($items_id, $items['quantity']);
                            }
                            $this->invoice_model->save($items, $items_id);
                        } else {
                            if (!empty($items['saved_items_id']) && $items['saved_items_id'] != 'undefined') {
                                // $this->invoice_model->reduce_items($items['saved_items_id'], $items['quantity']);
                            }
                            
                            $transfer_itemList_id = $this->invoice_model->save($items);
                        }
                        $index++;
                    }
                }
                $activity = array(
                    'user' => $this->session->userdata('user_id'),
                    'module' => 'Items',
                    'module_field_id' => $invoice_id,
                    'activity' => $action,
                    'icon' => 'fa-shopping-cart',
                    'link' => 'admin/items/transfer_details/' . $transfer_itemList_id,
                    'value1' => $data['reference_no']
                );
                $this->invoice_model->_table_name = 'tbl_activities';
                $this->invoice_model->_primary_key = 'activities_id';
                $this->invoice_model->save($activity);
                
                // messages for user
                $type = "success";
                $message = $msg;
                set_message($type, $message);
                redirect('admin/items/transferItem');
            } else {
                redirect('admin/items/createTransferItem');
            }
        } else {
            
            set_message('error', lang('please_select_warehouse'));
            
            
            redirect('admin/items/createTransferItem');
        }
    }
    
    
    function check_existing_qty($items_id, $qty)
    {
        $items_info = $this->db->where('items_id', $items_id)->get('tbl_items')->row();
        if ($items_info->quantity != $qty) {
            if ($qty > $items_info->quantity) {
                $reduce_qty = $qty - $items_info->quantity;
                if (!empty($items_info->saved_items_id)) {
                    $this->invoice_model->reduce_items($items_info->saved_items_id, $reduce_qty);
                }
            }
            if ($qty < $items_info->quantity) {
                $return_qty = $items_info->quantity - $qty;
                if (!empty($items_info->saved_items_id)) {
                    $this->invoice_model->return_items($items_info->saved_items_id, $return_qty);
                }
            }
        }
        return true;
    }
    
    function getItemBywarehouse($warehouse_id)
    {
        $saved_items = $this->items_model->select_group_data('tbl_saved_items', 'customer_group', 'saved_items_id', 'saved_items_id,item_name,item_desc,unit_cost', ['tbl_customer_group.type' => 'items', 'tbl_saved_items.warehouse_id' => $warehouse_id], ['tbl_customer_group' => 'tbl_customer_group.customer_group_id = tbl_saved_items.customer_group_id'], true);
        $html = '<option value=""></option>';
        if (!empty($saved_items)) {
            foreach ($saved_items as $group => $v_saved_items) {
                $html .= '<optgroup label="' . $group . '">';
                foreach ($v_saved_items as $v_saved_item) {
                    $html .= '<option  data-subtext="' . strip_html_tags(mb_substr($v_saved_item->item_desc, 0, 200)) . '...' . '" value="' . $v_saved_item->saved_items_id . '" >' . '(' . display_money($v_saved_item->unit_cost, default_currency()) . ')' . $v_saved_item->item_name . '</option>';
                }
                $html .= '</optgroup>';
            }
        }
        echo json_encode($html);
        exit();
    }
    
    public function manuallyItems()
    {
        $data['title'] = lang('added') . ' ' . lang('manually');
        $data['subview'] = $this->load->view('admin/items/manually_items', $data, false);
        $this->load->view('admin/_layout_modal', $data);
    }


      public function saved_category_location($id = null)
    {
        $data = $this->items_model->array_from_post(array('category_location', 'description', 'set_order'));
        $this->items_model->_table_name = "tbl_category_location"; //table name
        $this->items_model->_primary_key = "category_location_id";
        $id = $this->items_model->save($data, $id);
        // messages for user
        $type = "success";
        if (!empty($id)) {
            $message = lang('category location added');
        } else {
            $message = lang('category location updated');
        }
        set_message($type, $message);
        redirect('admin/items/items_category_location');
    }
    
    // delete manufacturer
    public function delete_category_location($id)
    {
        $this->items_model->_table_name = "tbl_category_location"; //table name
        $this->items_model->_primary_key = "category_location_id";
        $this->items_model->delete($id);
        
        $type = "success";
        $message = lang(' category location deleted');
        echo json_encode(array("status" => $type, 'message' => $message));
        exit();
    }
    
    public function saved_manufacturer($id = null)
    {
        $data = $this->items_model->array_from_post(array('manufacturer', 'description'));
        $this->items_model->_table_name = "tbl_manufacturer"; //table name
        $this->items_model->_primary_key = "manufacturer_id";
        $id = $this->items_model->save($data, $id);
        // messages for user
        $type = "success";
        if (!empty($id)) {
            $message = lang('manufacturer_added');
        } else {
            $message = lang('manufacturer_updated');
        }
        set_message($type, $message);
        redirect('admin/items/items_manufacturerlist');
    }
    
    // delete manufacturer
    public function delete_manufacturer($id)
    {
        $this->items_model->_table_name = "tbl_manufacturer"; //table name
        $this->items_model->_primary_key = "manufacturer_id";
        $this->items_model->delete($id);
        
        $type = "success";
        $message = lang('manufacturer_deleted');
        echo json_encode(array("status" => $type, 'message' => $message));
        exit();
    }
    
    public function TransferItemDetails($id = null)
    {
        $data['title'] = lang("transferItem");
        $data['dropzone'] = true;
        $data['warehouseList'] = $this->items_model->select_data('tbl_warehouse', 'warehouse_id', 'warehouse_name', array('status' => 'published'));
        $data['subview'] = $this->load->view('admin/items/transferItem/TransferItemDetails', $data, TRUE);
        $this->load->view('admin/_layout_main', $data); //page load
        
    }
    
    public
    function clone_transfer_item($item_id)
    {
        
        $edited = can_action('13', 'edited');
        
        $can_edit = $this->items_model->can_action('tbl_transfer_itemlist', 'edit', array('transfer_itemList_id' => $item_id));
        
        if (!empty($can_edit) && !empty($edited)) {
            
            $data['item_info'] = $this->items_model->check_by(array('transfer_itemList_id' => $item_id), 'tbl_transfer_itemlist');
            $data['all_warehouse'] = $this->items_model->get_permission('tbl_warehouse');
            
            
            $data['modal_subview'] = $this->load->view('admin/items/transferItem/_modal_clone_transferitem', $data, FALSE);
        } else {
            set_message('error', lang('there_in_no_value'));
            redirect($_SERVER['HTTP_REFERER']);
        }
    }

      public function category_location()
    {
        $data['title'] = lang('category_location');
        $data['subview'] = $this->load->view('admin/items/category_location', $data, FALSE);
        $this->load->view('admin/_layout_modal', $data);
    }


     public function update_category_location($id = null)
    {
        $this->items_model->_table_name = 'tbl_category_location';
        $this->items_model->_primary_key = 'category_location_id';
        
        $cate_data['category_location'] = $this->input->post('category_location', TRUE);
        // update root category
        $where = array('category_location' => $cate_data['category_location']);
        // duplicate value check in DB
        if (!empty($id)) { // if id exist in db update data
            $category_location_id = array('category_location_id !=' => $id);
        } else { // if id is not exist then set id as null
            $category_location_id = null;
        }
        // check whether this input data already exist or not
        $check_category = $this->items_model->check_update('tbl_category_location', $where, $category_location_id);
        if (!empty($check_category)) { // if input data already exist show error alert
            // massage for user
            $type = 'error';
            $msg = "<strong style='color:#000'>" . $cate_data['category_location'] . '</strong>  ' . lang('already_exist');
        } else { // save and update query
            $id = $this->items_model->save($cate_data, $id);
            
            $activity = array(
                'user' => $this->session->userdata('user_id'),
                'module' => 'settings',
                'module_field_id' => $id,
                'activity' => ('category_location_added'),
                'value1' => $cate_data['category_location']
            );
            $this->items_model->_table_name = 'tbl_activities';
            $this->items_model->_primary_key = 'activities_id';
            $this->items_model->save($activity);
            
            // messages for user
            $type = "success";
            $msg = lang('category_location_added');
        }
        
        if (!empty($id)) {
            $result = array(
                'id' => $id,
                'category_location' => $cate_data['category_location'],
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
    
    public function manufacturer()
    {
        $data['title'] = lang('manufacturer');
        $data['subview'] = $this->load->view('admin/items/manufacturer', $data, FALSE);
        $this->load->view('admin/_layout_modal', $data);
    }
    
    public function update_manufacturer($id = null)
    {
        $this->items_model->_table_name = 'tbl_manufacturer';
        $this->items_model->_primary_key = 'manufacturer_id';
        
        $cate_data['manufacturer'] = $this->input->post('manufacturer', TRUE);
        // update root category
        $where = array('manufacturer' => $cate_data['manufacturer']);
        // duplicate value check in DB
        if (!empty($id)) { // if id exist in db update data
            $manufacturer_id = array('manufacturer_id !=' => $id);
        } else { // if id is not exist then set id as null
            $manufacturer_id = null;
        }
        // check whether this input data already exist or not
        $check_category = $this->items_model->check_update('tbl_manufacturer', $where, $manufacturer_id);
        if (!empty($check_category)) { // if input data already exist show error alert
            // massage for user
            $type = 'error';
            $msg = "<strong style='color:#000'>" . $cate_data['manufacturer'] . '</strong>  ' . lang('already_exist');
        } else { // save and update query
            $id = $this->items_model->save($cate_data, $id);
            
            $activity = array(
                'user' => $this->session->userdata('user_id'),
                'module' => 'settings',
                'module_field_id' => $id,
                'activity' => ('manufacturer_added'),
                'value1' => $cate_data['manufacturer']
            );
            $this->items_model->_table_name = 'tbl_activities';
            $this->items_model->_primary_key = 'activities_id';
            $this->items_model->save($activity);
            
            // messages for user
            $type = "success";
            $msg = lang('manufacturer_added');
        }
        
        if (!empty($id)) {
            $result = array(
                'id' => $id,
                'manufacturer' => $cate_data['manufacturer'],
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
    
    public function pdf_transferitem($id)
    {
        $data['item_info'] = $this->db->query("SELECT tbl_transfer_itemlist.*, tbl_transfer_item.*,
        (select  tbl_warehouse.warehouse_name from tbl_warehouse where tbl_transfer_item. from_warehouse_id = tbl_warehouse.warehouse_id) as from_warehouse_name,
        (select  tbl_warehouse.warehouse_name from tbl_warehouse where tbl_transfer_item. to_warehouse_id = tbl_warehouse.warehouse_id) as to_warehouse_name,
        (select  tbl_warehouse.warehouse_code from tbl_warehouse where tbl_transfer_itemlist. warehouse_id = tbl_warehouse.warehouse_id) as warehouse_code
        FROM tbl_transfer_itemlist
        JOIN tbl_transfer_item ON tbl_transfer_itemlist.transfer_item_id = tbl_transfer_item.transfer_item_id
            WHERE transfer_itemList_id= ? ", array($id))->row();
        
        $data['title'] = lang('transfer') . ' ' . "PDF"; //Page title
        $this->load->helper('dompdf');
        $viewfile = $this->load->view('admin/items/transferItem/transfer_pdf', $data, TRUE);
        
        pdf_create($viewfile, lang('transfer') . '# ' . $data['item_info']->reference_no);
    }
    
    public function change_status($id, $status)
    {
        $edited = can_action('39', 'edited');
        $can_edit = $this->invoice_model->can_action('tbl_transfer_item', 'edit', array('transfer_item_id' => $id));
        if (!empty($can_edit) && !empty($edited)) {
            $item_info = $this->items_model->check_by(array('transfer_item_id' => $id), 'tbl_transfer_item');
            $now_status = $item_info->status;
            $to_warehouse_id = $item_info->to_warehouse_id;
            $from_warehouse_id = $item_info->from_warehouse_id;
            $product_list = get_result('tbl_transfer_itemlist', array('transfer_item_id' => $item_info->transfer_item_id));
            
            if ($now_status == 'approved' && $status != 'approved') {
                if ($status != "complete") {
                    
                    $this->UpdateProductQty($product_list, $from_warehouse_id, $to_warehouse_id);
                }
            } elseif ($now_status == 'complete' && $status != 'complete') {
                $this->UpdateProductQty($product_list, $from_warehouse_id, $to_warehouse_id);
            } elseif ($status == 'approved' || $status == 'complete') {
                $this->UpdateProductQty($product_list, $to_warehouse_id, $from_warehouse_id);
            }
            
            $data['status'] = $status;
            $this->items_model->_table_name = 'tbl_transfer_item';
            $this->items_model->_primary_key = 'transfer_item_id';
            $lastid = $this->items_model->save($data, $id);
            // messages for user
            $type = "success";
            $message = lang('change_status');
            set_message($type, $message);
        }
        if (empty($_SERVER['HTTP_REFERER'])) {
            redirect('admin/projects');
        } else {
            redirect($_SERVER['HTTP_REFERER']);
        }
    }
    // to_warehouse_id is increase productQty in warehouse
    // from_warehouse_id is decrease productQty in warehouse
    public function UpdateProductQty($product_list, $to_warehouse_id, $from_warehouse_id)
    {
        $this->items_model->_table_name = 'tbl_warehouses_products';
        $this->items_model->_primary_key = 'id';
        
        foreach ($product_list as $key) {
            
            $check_already_exist_by_to_id = get_row('tbl_warehouses_products', array('warehouse_id ' => $to_warehouse_id, 'product_id' => $key->saved_items_id));
            $check_already_exist_by_from_id = get_row('tbl_warehouses_products', array('warehouse_id ' => $from_warehouse_id, 'product_id' => $key->saved_items_id));
            
            if (!empty($check_already_exist_by_to_id)) {
                $_data['quantity'] = $key->quantity + $check_already_exist_by_to_id->quantity;
                $_data_id = $check_already_exist_by_to_id->id;
                $this->items_model->save($_data, $_data_id);
                $_data2['quantity'] = $check_already_exist_by_from_id->quantity - $key->quantity;
                $data2_id = $check_already_exist_by_from_id->id;
                $this->items_model->save($_data2, $data2_id);
            } else {
                
                $_data['quantity'] = $key->quantity;
                $_data['warehouse_id'] = $to_warehouse_id;
                $_data['product_id'] = $key->saved_items_id;
                $this->items_model->save($_data);
                
                $data['quantity'] = $check_already_exist_by_from_id->quantity - $key->quantity;
                $_data_id = $check_already_exist_by_from_id->id;
                $this->items_model->save($data, $_data_id);
            }
        }
    }
    
    public function delete_transfer($id)
    {
        $deleted = can_action('39', 'deleted');
        if (!empty($deleted)) {
            $items_info = $this->items_model->check_by(array('transfer_item_id' => $id), 'tbl_transfer_item');
            $activity = array(
                'user' => $this->session->userdata('user_id'),
                'module' => 'items',
                'module_field_id' => $id,
                'activity' => 'activity_transfer_items_deleted',
                'icon' => 'fa-circle-o',
                'value1' => $items_info->reference_no
            );
            $this->items_model->_table_name = 'tbl_activities';
            $this->items_model->_primary_key = 'activities_id';
            //$this->items_model->save($activity);
            
            $this->items_model->_table_name = 'tbl_transfer_item';
            $this->items_model->_primary_key = 'transfer_item_id';
            $this->items_model->delete($id);
            $to_warehouse_id = $items_info->to_warehouse_id;
            $from_warehouse_id = $items_info->from_warehouse_id;
            $transfer_info = get_result('tbl_transfer_itemlist', array('transfer_item_id' => $items_info->transfer_item_id));
            if (!empty($transfer_info)) {
                $this->UpdateProductQty($transfer_info, $from_warehouse_id, $to_warehouse_id);
                
                foreach ($transfer_info as $t_v_files) {
                    $this->items_model->_table_name = "tbl_transfer_itemlist"; //table name
                    $this->items_model->delete_multiple(array('transfer_item_id' => $t_v_files->transfer_item_id));
                }
            }
            
            
            $type = 'success';
            $message = lang('items_deleted');
        } else {
            $type = "error";
            $message = lang('no_permission');
        }
        if (!empty($bulk)) {
            return (array("status" => $type, 'message' => $message));
        }
        echo json_encode(array("status" => $type, 'message' => $message));
        exit();
    }


 public function associated_items()
{
    $data['title'] = lang('Associated Item List');
    $data['active'] = 2;

    // Get current user details
    $user_id = $this->session->userdata('user_id');
    $this->db->where('user_id', $user_id);
    $current_user = $this->db->get('tbl_account_details')->row();

    $is_team_leader = !empty($current_user) && $current_user->team_leader == 1;
    $is_regional_manager = !empty($current_user) && $current_user->regional_manager == 1;
    $is_admin = $this->session->userdata('user_type') == 1;

    // ✅ Fetch Main Products with their linked sub products
    $this->db->select('m.saved_items_id, m.item_name, m.product_type,
                       GROUP_CONCAT(s.item_name SEPARATOR ", ") as linked_item');
    $this->db->from('tbl_saved_items m');
    $this->db->join('tbl_associate_item ai', 'ai.main_items_id = m.saved_items_id', 'left');
    $this->db->join('tbl_saved_items s', 'FIND_IN_SET(s.saved_items_id, ai.associated_items)', 'left');
    $this->db->where('m.product_type', 'Main Product');
    $this->db->group_by('m.saved_items_id');
    $this->db->order_by('m.saved_items_id', 'DESC');
    $data['item_list'] = $this->db->get()->result();

    $data['subview'] = $this->load->view('admin/items/associated_items', $data, TRUE);
    $this->load->view('admin/_layout_main', $data);
}


public function get_sub_products($main_id)
{
    // get all Sub + Child products
    $this->db->where_in('product_type', ['Sub Product', 'Child Product']);
    $this->db->where('main_product_id', $main_id);
    $all_products = $this->db->get('tbl_saved_items')->result();

    // get already linked sub/child products
    $this->db->where('main_items_id', $main_id);
    $assoc = $this->db->get('tbl_associate_item')->row();
    $linked_ids = !empty($assoc->associated_items) ? explode(',', $assoc->associated_items) : [];

    // group by product_type
    $sub_products   = [];
    $child_products = [];
    foreach ($all_products as $p) {
        if ($p->product_type == 'Sub Product') {
            $sub_products[] = $p;
        } elseif ($p->product_type == 'Child Product') {
            $child_products[] = $p;
        }
    }

    $data['sub_products']   = $sub_products;
    $data['child_products'] = $child_products;
    $data['linked_ids']     = $linked_ids;
    $data['main_id']        = $main_id;

    $this->load->view('admin/items/sub_product_list', $data);
}

public function save_associated_items()
{
    $main_id = $this->input->post('main_id');
    $associated_items = $this->input->post('associated_items');

    $items_string = !empty($associated_items) ? implode(',', $associated_items) : '';

    // check if already exists
    $exists = $this->db->where('main_items_id', $main_id)
                       ->get('tbl_associate_item')
                       ->row();

    if ($exists) {
        $this->db->where('main_items_id', $main_id)
                 ->update('tbl_associate_item', ['associated_items' => $items_string]);
    } else {
        $this->db->insert('tbl_associate_item', [
            'main_items_id' => $main_id,
            'associated_items' => $items_string,
            'is_default' => 0
        ]);
    }

    set_message('success', 'Associated items updated successfully');
    redirect('admin/items/associated_items');
}


public function associated_deleted($id)
{
    if (!empty($id)) {
        $this->db->where('main_items_id', $id);
        $this->db->delete('tbl_associate_item');
        $type = "success";
        $message = "Associated item deleted successfully!";
    } else {
        $type = "error";
        $message = "Invalid request!";
    }

    set_message($type, $message);
    redirect('admin/items/associated_items');
}

    public function pricing_sessions()
    {
        $data['title'] = "Pricing Sessions";
        $data['active'] = 'pricing_sessions';
        $data['sessions'] = $this->db->order_by('sort_order', 'ASC')->get('tbl_pricing_sessions')->result();

        // Count pricing records per session
        $counts = $this->db->select('session_code, COUNT(*) as total_items')->group_by('session_code')->get('tbl_item_session_pricing')->result();
        $pricing_counts = [];
        if (!empty($counts)) {
            foreach ($counts as $c) {
                $pricing_counts[$c->session_code] = $c->total_items;
            }
        }
        $data['pricing_counts'] = $pricing_counts;

        $data['subview'] = $this->load->view('admin/items/pricing_sessions', $data, TRUE);
        $this->load->view('admin/_layout_main', $data);
    }

    public function save_pricing_session($id = null)
    {
        $session_code = trim($this->input->post('session_code', true));
        $session_name = trim($this->input->post('session_name', true));
        $financial_year = trim($this->input->post('financial_year', true));
        $is_current = $this->input->post('is_current', true) ? 1 : 0;
        $sort_order = (int)$this->input->post('sort_order', true);

        if (empty($session_code) || empty($session_name)) {
            set_message('error', 'Session Code and Name are required.');
            redirect('admin/items/pricing_sessions');
            return;
        }

        if ($is_current == 1) {
            $this->db->update('tbl_pricing_sessions', ['is_current' => 0]);
        }

        $session_data = [
            'session_code'   => $session_code,
            'session_name'   => $session_name,
            'financial_year' => $financial_year,
            'is_current'     => $is_current,
            'status'         => 1,
            'sort_order'     => $sort_order
        ];

        if (!empty($id)) {
            $this->db->where('id', $id)->update('tbl_pricing_sessions', $session_data);
            set_message('success', 'Pricing session updated successfully.');
        } else {
            $this->db->insert('tbl_pricing_sessions', $session_data);

            $copy_from = $this->input->post('copy_from_session', true);
            if (!empty($copy_from)) {
                $copy_sql = "INSERT INTO `tbl_item_session_pricing` (`item_id`, `session_code`, `unit_cost`)
                    SELECT `item_id`, ?, `unit_cost`
                    FROM `tbl_item_session_pricing`
                    WHERE `session_code` = ?
                    ON DUPLICATE KEY UPDATE `unit_cost` = VALUES(`unit_cost`)";
                $this->db->query($copy_sql, [$session_code, $copy_from]);
                set_message('success', 'Pricing session created and prices initialized from session ' . html_escape($copy_from) . '.');
            } else {
                $copy_master_sql = "INSERT INTO `tbl_item_session_pricing` (`item_id`, `session_code`, `unit_cost`)
                    SELECT `saved_items_id`, ?, `unit_cost`
                    FROM `tbl_saved_items`
                    ON DUPLICATE KEY UPDATE `unit_cost` = VALUES(`unit_cost`)";
                $this->db->query($copy_master_sql, [$session_code]);
                set_message('success', 'Pricing session created and prices initialized from current master items.');
            }
        }
        redirect('admin/items/pricing_sessions');
    }

    public function set_current_pricing_session($id)
    {
        $session = $this->db->where('id', $id)->get('tbl_pricing_sessions')->row();
        if (!empty($session)) {
            $this->db->update('tbl_pricing_sessions', ['is_current' => 0]);
            $this->db->where('id', $id)->update('tbl_pricing_sessions', ['is_current' => 1]);
            set_message('success', 'Active session set to ' . html_escape($session->session_name) . '.');
        } else {
            set_message('error', 'Session not found.');
        }
        redirect('admin/items/pricing_sessions');
    }

    public function copy_pricing_session()
    {
        $from_session = $this->input->post('from_session', true);
        $to_session = $this->input->post('to_session', true);
        $percentage = (float)$this->input->post('percentage', true);

        if (empty($from_session) || empty($to_session)) {
            set_message('error', 'Source and target sessions are required.');
            redirect('admin/items/pricing_sessions');
            return;
        }

        if ($percentage != 0) {
            $factor = 1 + ($percentage / 100);
            $copy_sql = "INSERT INTO `tbl_item_session_pricing` (`item_id`, `session_code`, `unit_cost`)
                SELECT `item_id`, ?, ROUND(`unit_cost` * ?, 2)
                FROM `tbl_item_session_pricing`
                WHERE `session_code` = ?
                ON DUPLICATE KEY UPDATE `unit_cost` = VALUES(`unit_cost`)";
            $this->db->query($copy_sql, [$to_session, $factor, $from_session]);
            set_message('success', "Prices copied from {$from_session} to {$to_session} with {$percentage}% revision.");
        } else {
            $copy_sql = "INSERT INTO `tbl_item_session_pricing` (`item_id`, `session_code`, `unit_cost`)
                SELECT `item_id`, ?, `unit_cost`
                FROM `tbl_item_session_pricing`
                WHERE `session_code` = ?
                ON DUPLICATE KEY UPDATE `unit_cost` = VALUES(`unit_cost`)";
            $this->db->query($copy_sql, [$to_session, $from_session]);
            set_message('success', "Prices copied from {$from_session} to {$to_session} successfully.");
        }

        redirect('admin/items/pricing_sessions');
    }

    public function session_item_pricing($session_code = null)
    {
        $data['title'] = "Session Item Pricing";
        $data['active'] = 'session_item_pricing';
        $data['sessions'] = $this->db->where('status', 1)->order_by('sort_order', 'ASC')->get('tbl_pricing_sessions')->result();

        if (empty($session_code)) {
            $curr = $this->db->where('is_current', 1)->where('status', 1)->get('tbl_pricing_sessions')->row();
            $session_code = !empty($curr) ? $curr->session_code : (!empty($data['sessions'][0]->session_code) ? $data['sessions'][0]->session_code : '2026');
        }

        $data['selected_session'] = (string)$session_code;
        $data['all_categories'] = $this->db->where('type', 'Main')->get('tbl_category')->result();

        $data['subview'] = $this->load->view('admin/items/session_item_pricing', $data, TRUE);
        $this->load->view('admin/_layout_main', $data);
    }

    public function sessionItemPricingList($session_code = null)
    {
        if (!$this->input->is_ajax_request()) {
            redirect('admin/dashboard');
            return;
        }

        if (empty($session_code)) {
            $curr = $this->db->where('is_current', 1)->where('status', 1)->get('tbl_pricing_sessions')->row();
            $session_code = !empty($curr) ? $curr->session_code : '2026';
        }
        $session_code = (string)$session_code;

        $draw = intval($this->input->post('draw'));
        $start = intval($this->input->post('start'));
        $length = intval($this->input->post('length'));
        if ($length <= 0) {
            $length = 25;
        }

        $search_val = '';
        $post_search = $this->input->post('search');
        if (!empty($post_search) && isset($post_search['value'])) {
            $search_val = trim($post_search['value']);
        }

        $category_id = intval($this->input->post('category_id'));

        // Base total count
        $recordsTotal = $this->db->count_all('tbl_saved_items');

        // Filtered Query
        $this->db->from('tbl_saved_items si');
        $this->db->join('tbl_item_session_pricing sp', "sp.item_id = si.saved_items_id AND sp.session_code = '{$session_code}'", 'left');
        $this->db->join('tbl_category c', 'c.category_id = si.main_category_id', 'left');

        if (!empty($category_id) && $category_id > 0) {
            $this->db->where('si.main_category_id', $category_id);
        }

        if ($search_val !== '') {
            $this->db->group_start();
            $this->db->like('si.item_name', $search_val);
            $this->db->or_like('si.code', $search_val);
            $this->db->or_like('c.category_name', $search_val);
            $this->db->group_end();
        }

        // Count filtered
        $recordsFiltered = $this->db->count_all_results('', false);

        // Order
        $order = $this->input->post('order');
        $columns = [
            0 => 'si.saved_items_id',
            1 => 'si.item_name',
            2 => 'c.category_name',
            3 => 'si.unit_cost',
            4 => 'session_unit_cost',
            5 => 'si.saved_items_id'
        ];
        if (!empty($order) && isset($order[0]['column']) && isset($columns[$order[0]['column']])) {
            $order_col = $columns[$order[0]['column']];
            $order_dir = (isset($order[0]['dir']) && strtolower($order[0]['dir']) === 'asc') ? 'ASC' : 'DESC';
            $this->db->order_by($order_col, $order_dir);
        } else {
            $this->db->order_by('si.saved_items_id', 'DESC');
        }

        $this->db->limit($length, $start);
        $this->db->select('
            si.saved_items_id,
            si.item_name,
            si.code,
            si.unit_cost AS master_unit_cost,
            si.unit_type,
            si.product_type,
            c.category_name,
            COALESCE(sp.unit_cost, si.unit_cost) AS session_unit_cost,
            sp.id AS session_pricing_id
        ', false);

        $query = $this->db->get();
        $items = $query->result();

        $data = [];
        foreach ($items as $item) {
            $row = [];
            $item_id = $item->saved_items_id;
            $master_price = floatval($item->master_unit_cost);
            $session_price = floatval($item->session_unit_cost);

            // Col 0: ID
            $row[] = '<strong>#' . $item_id . '</strong>';

            // Col 1: Item Name + Code + Badges
            $name_html = '<div>';
            $name_html .= '<a href="' . base_url('admin/items/new_items/' . $item_id) . '" target="_blank" style="font-weight: 600; color: #1e293b;">' . html_escape($item->item_name) . '</a>';
            if (!empty($item->code)) {
                $name_html .= ' <span class="badge" style="background: #e2e8f0; color: #475569; font-size: 10px;">' . html_escape($item->code) . '</span>';
            }
            if (!empty($item->product_type)) {
                $name_html .= ' <span class="badge" style="background: #f1f5f9; color: #64748b; font-size: 10px;">' . html_escape($item->product_type) . '</span>';
            }
            $name_html .= '</div>';
            $row[] = $name_html;

            // Col 2: Category
            $row[] = !empty($item->category_name) ? '<span class="label label-default">' . html_escape($item->category_name) . '</span>' : '<span class="text-muted">-</span>';

            // Col 3: Master Unit Cost
            $row[] = '<span style="font-weight: 600; color: #475569;">₹ ' . number_format($master_price, 2) . '</span>' . (!empty($item->unit_type) ? ' <small class="text-muted">/' . html_escape($item->unit_type) . '</small>' : '');

            // Col 4: Session Price (Inline editable input)
            $input_html = '
            <div class="input-group input-group-sm" style="min-width: 140px; max-width: 165px;">
                <span class="input-group-addon" style="font-weight: bold; background: #f8fafc; font-size: 12px; color: #555;">₹</span>
                <input type="number" step="0.01" min="0" class="form-control input-sm session-price-input" 
                       id="sess_price_' . $item_id . '" 
                       data-id="' . $item_id . '" 
                       data-session="' . html_escape($session_code) . '" 
                       data-original="' . number_format($session_price, 2, '.', '') . '" 
                       value="' . number_format($session_price, 2, '.', '') . '" 
                       style="height: 30px; padding: 2px 6px; font-weight: 600; text-align: right;" placeholder="0.00">
                <span class="input-group-btn">
                    <button type="button" class="btn btn-sm btn-success btn-save-session-price" 
                            id="btn_save_sess_' . $item_id . '" 
                            data-id="' . $item_id . '" 
                            data-session="' . html_escape($session_code) . '" 
                            title="Save ' . html_escape($session_code) . ' Price" 
                            style="height: 30px; padding: 2px 9px;">
                        <i class="fa fa-save"></i>
                    </button>
                </span>
            </div>';
            $row[] = $input_html;

            // Col 5: Comparison / Status
            if ($session_price > $master_price && $master_price > 0) {
                $diff = $session_price - $master_price;
                $pct = round(($diff / $master_price) * 100, 2);
                $status_html = '<span class="label label-success" title="+₹' . number_format($diff, 2) . ' vs Master"><i class="fa fa-arrow-up"></i> +' . $pct . '%</span>';
            } elseif ($session_price < $master_price && $master_price > 0) {
                $diff = $master_price - $session_price;
                $pct = round(($diff / $master_price) * 100, 2);
                $status_html = '<span class="label label-warning" title="-₹' . number_format($diff, 2) . ' vs Master"><i class="fa fa-arrow-down"></i> -' . $pct . '%</span>';
            } else {
                $status_html = '<span class="label label-default" style="color: #64748b;">Same as Master</span>';
            }
            $row[] = $status_html;

            // Col 6: Actions
            $action_html = '<div style="text-align: center;">';
            $action_html .= '<a href="' . base_url('admin/items/new_items/' . $item_id) . '" class="btn btn-xs btn-default" title="Full Item Edit" target="_blank"><i class="fa fa-pencil"></i></a>';
            $action_html .= '</div>';
            $row[] = $action_html;

            $data[] = $row;
        }

        echo json_encode([
            "draw" => $draw,
            "recordsTotal" => $recordsTotal,
            "recordsFiltered" => $recordsFiltered,
            "data" => $data
        ]);
        exit;
    }

    public function update_session_item_price()
    {
        if (!$this->input->is_ajax_request()) {
            redirect('admin/dashboard');
            return;
        }

        $item_id = intval($this->input->post('item_id', true));
        $session_code = trim($this->input->post('session_code', true));
        $unit_cost = $this->input->post('unit_cost', true);

        if (empty($item_id) || empty($session_code)) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid parameters.']);
            exit;
        }

        $item = $this->db->where('saved_items_id', $item_id)->get('tbl_saved_items')->row();
        if (empty($item)) {
            echo json_encode(['status' => 'error', 'message' => 'Item not found.']);
            exit;
        }

        $price_val = (isset($unit_cost) && $unit_cost !== '') ? floatval($unit_cost) : 0.00;
        if ($price_val < 0) {
            $price_val = 0.00;
        }

        $exist = $this->db->where('item_id', $item_id)->where('session_code', $session_code)->get('tbl_item_session_pricing')->row();
        if (!empty($exist)) {
            $this->db->where('id', $exist->id)->update('tbl_item_session_pricing', [
                'unit_cost' => $price_val,
                'updated_at' => date('Y-m-d H:i:s')
            ]);
        } else {
            $this->db->insert('tbl_item_session_pricing', [
                'item_id' => $item_id,
                'session_code' => $session_code,
                'unit_cost' => $price_val,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ]);
        }

        $item_name = !empty($item->item_name) ? $item->item_name : 'Item #' . $item_id;
        echo json_encode([
            'status' => 'success',
            'message' => $item_name . ' price updated to ₹ ' . number_format($price_val, 2) . ' for session ' . $session_code . '.',
            'new_price' => number_format($price_val, 2, '.', '')
        ]);
        exit;
    }

}
