<div class="panel panel-custom">
    <div class="panel-heading">
        <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span
                class="sr-only">Close</span></button>
        <h4 class="modal-title" id="myModalLabel"><?= lang('convert_to_client') ?></h4>
    </div>
    <div class="modal-body wrap-modal wrap">
        <form data-parsley-validate="" novalidate="" enctype="multipart/form-data" 
            action="<?php echo base_url() ?>admin/leads/converted/<?php if (!empty($leads_info->leads_id)) echo $leads_info->leads_id; ?>"
            method="post" class="form-horizontal form-groups-bordered">
           
                <div class="row">
                     <div class="col-sm-12">
                        <div class="nav-tabs-custom">
                            <!-- Tabs within a box -->
                            <ul class="nav nav-tabs">
                                <li class="active"><a href="#general_compnay"
                                        data-toggle="tab"><?= lang('general') ?></a>
                                </li>
                                <li><a href="#contact_compnay"
                                        data-toggle="tab"><?= lang('Permanent ') . ' ' . lang('Address') ?></a>
                                </li>
                                <li><a href="#site_address" data-toggle="tab"><?= lang('Site Address') ?></a></li>
                                <li><a href="#web_compnay" data-toggle="tab"><?= lang('Sales Person Detail') ?></a></li>
                                <li><a href="#hosting_compnay" data-toggle="tab"><?= lang('Handover Detail') ?></a>
                                </li>
                            </ul>
                            <div class="tab-content bg-white">
                                <!-- ************** general *************-->
                                <div class="chart tab-pane active" id="general_compnay">

                                


                                    <div class="form-group">
                                        <label class="col-lg-3 control-label"><?= lang('Customer Name') ?> <span class="text-danger"> *</span></label>
                                        <div class="col-lg-9">
                                            <input type="text" class="form-control company" required="" value="<?php
                                                   if (!empty($leads_info->contact_name)) {
                                                       echo $leads_info->contact_name;
                                                   }
                                                   ?>" name="name">
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label class="col-lg-3 control-label"><?= lang('Email address') ?> <span class="text-danger"> *</span>
                                        </label>
                                        <div class="col-lg-9">
                                            <input type="email" class="form-control company" required="" value="<?php
                                                   if (!empty($leads_info->email)) {
                                                       echo $leads_info->email;
                                                   }
                                                   ?>" name="email">
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label class="col-lg-3 control-label"><?= lang('Customer Mobile number') ?>
                                            <span class="text-danger"> *</span></label>
                                        <div class="col-lg-9">
                                            <input type="text" class="form-control company" required="" value="<?php
                                                   if (!empty($leads_info->mobile)) {
                                                       echo $leads_info->mobile;
                                                   }
                                                   ?>" name="mobile">
                                        </div>
                                    </div>

                                    <?php 
                                    // last record fetch
$last = $this->db
    ->select('client_sr_id')
    ->order_by('client_id', 'DESC')
    ->limit(1)
    ->get('tbl_client')
    ->row();

if ($last && !empty($last->client_sr_id)) {
    
    // HC101700 → 101700 extract
    $number = (int) preg_replace('/[^0-9]/', '', $last->client_sr_id);
    
    // increment
    $new_number = $number + 1;

} else {
    // first case
    $new_number = 101700;
}

// final id
$new_client_sr_id = 'HC' . $new_number;

?>

                                    <div class="form-group">
                                        <label class="col-lg-3 control-label"><?= lang('Client ID') ?> <span class="text-danger"> *</span></label>
                                        <div class="col-lg-9">
                                            <input type="text" class="form-control company" readonly required name="client_sr_id" value="<?php echo $new_client_sr_id;?>">
                                        </div>
                                    </div>



                                  
                                    <div class="form-group">
                                        <label class="col-lg-3 control-label"><?= lang('short_note') ?> <span class="text-danger"> *</span></label>
                                        <div class="col-lg-9">
                                            <textarea class="form-control company" required name="short_note"><?php if (!empty($leads_info->notes)) { echo $leads_info->notes; } ?></textarea>
                                        </div>
                                    </div>

                                    <div class="wizard-buttons text-right">
                                        <button type="button" class="btn btn-primary next-step">Next</button>
                                    </div>

                                </div><!-- ************** general *************-->

                                <!-- ************** Contact *************-->
                                <div class="chart tab-pane" id="contact_compnay">
                                   
                                    <div class="form-group">
                                        <label class="col-lg-3 control-label"><?= lang('Address') ?> <span class="text-danger"> *</span></label>
                                        <div class="col-lg-9">
                                            <textarea class="form-control company" required name="address"><?php
                                                if (!empty($leads_info->address)) {
                                                    echo $leads_info->address;
                                                }
                                                ?></textarea>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label class="col-lg-3 control-label"><?= lang('City') ?> <span class="text-danger"> *</span></label>
                                        <div class="col-lg-9">
                                            <input type="text" class="form-control company" required value="<?php
                                            if (!empty($leads_info->city)) {
                                                echo $leads_info->city;
                                            }
                                            ?>" name="city">
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label class="col-lg-3 control-label"><?= lang('State') ?> <span class="text-danger"> *</span></label>
                                        <div class="col-lg-9">
                                            <input type="text" class="form-control company" required value="<?php
                                            if (!empty($leads_info->state)) {
                                                echo $leads_info->state;
                                            }
                                            ?>" name="state">
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label class="col-lg-3 control-label"><?= lang('Pin Code') ?> <span class="text-danger"> *</span></label>
                                        <div class="col-lg-9">
                                            <input type="text" class="form-control company" required name="zipcode">
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label class="col-lg-3 control-label"><?= lang('Country') ?> <span class="text-danger"> *</span></label>
                                        <div class="col-lg-9">
                                            <select name="country" class="form-control company select_box"
                                                style="width: 100%" required>
                                                <optgroup label="Default Country">
                                                    <option value="<?= $this->config->item('company_country') ?>">
                                                        <?= $this->config->item('company_country') ?></option>
                                                </optgroup>
                                                <optgroup label="<?= lang('other_countries') ?>">
                                                    <?php if (!empty($countries)): foreach ($countries as $country): ?>
                                                    <option value="<?= $country->value ?>"
                                                        <?= (!empty($leads_info->country) && $leads_info->country == $country->value ? 'selected' : NULL) ?>>
                                                        <?= $country->value ?>
                                                    </option>
                                                    <?php
                                                    endforeach;
                                                    endif;
                                                    ?>
                                                </optgroup>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="wizard-buttons text-right">
                                        <button type="button" class="btn btn-default prev-step">Previous</button>
                                        <button type="button" class="btn btn-primary next-step">Next</button>
                                    </div>

                                     
                                </div><!-- ************** Contact *************-->


                                  <!-- ************** Contact *************-->
                                <div class="chart tab-pane" id="site_address">
                                   
                                    <div class="form-group">
                                        <label class="col-lg-3 control-label"><?= lang('Address') ?> <span class="text-danger"> *</span></label>
                                        <div class="col-lg-9">
                                            <textarea class="form-control company" name="site_address" required><?php
                                                if (!empty($leads_info->address)) {
                                                    echo $leads_info->address;
                                                }
                                                ?></textarea>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label class="col-lg-3 control-label"><?= lang('City') ?> <span class="text-danger"> *</span></label>
                                        <div class="col-lg-9">
                                            <input type="text" class="form-control company" value="<?php
                                            if (!empty($leads_info->city)) {
                                                echo $leads_info->city;
                                            }
                                            ?>" name="site_city" required>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label class="col-lg-3 control-label"><?= lang('State') ?> <span class="text-danger"> *</span></label>
                                        <div class="col-lg-9">
                                            <input type="text" class="form-control company" value="<?php
                                            if (!empty($leads_info->state)) {
                                                echo $leads_info->state;
                                            }
                                            ?>" name="site_state" required>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label class="col-lg-3 control-label"><?= lang('Pin Code') ?> <span class="text-danger"> *</span></label>
                                        <div class="col-lg-9">
                                            <input type="text" class="form-control company" name="site_zipcode" required>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label class="col-lg-3 control-label"><?= lang('Country') ?> <span class="text-danger"> *</span></label>
                                        <div class="col-lg-9">
                                            <select name="site_country" class="form-control company select_box"
                                                style="width: 100%" required>
                                                <optgroup label="Default Country">
                                                    <option value="<?= $this->config->item('company_country') ?>">
                                                        <?= $this->config->item('company_country') ?></option>
                                                </optgroup>
                                                <optgroup label="<?= lang('other_countries') ?>">
                                                    <?php if (!empty($countries)): foreach ($countries as $country): ?>
                                                    <option value="<?= $country->value ?>"
                                                        <?= (!empty($leads_info->country) && $leads_info->country == $country->value ? 'selected' : NULL) ?>>
                                                        <?= $country->value ?>
                                                    </option>
                                                    <?php
                                                    endforeach;
                                                    endif;
                                                    ?>
                                                </optgroup>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="wizard-buttons text-right">
                                        <button type="button" class="btn btn-default prev-step">Previous</button>
                                        <button type="button" class="btn btn-primary next-step">Next</button>
                                    </div>

                                  
                                </div><!-- ************** Contact *************-->


                                <!-- ************** Web *************-->
                                <div class="chart tab-pane" id="web_compnay">
                                    <div class="form-group">
                                        <label class="col-lg-3 control-label"><?= lang('Sales person name') ?> <span class="text-danger"> *</span></label>
                                        <div class="col-lg-9">
                                            <input type="text" required class="form-control company" value="<?php
                                            if (!empty($user_info->fullname)) {
                                                echo $user_info->fullname;
                                            }
                                            ?>" name="sales_person_name">
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label class="col-lg-3 control-label"><?= lang('Sales Person Phone') ?> <span class="text-danger"> *</span></label>
                                        <div class="col-lg-9">
                                            <input type="text" required class="form-control company" value="<?php
                                            if (!empty($user_info->phone)) {
                                                echo $user_info->phone;
                                            }
                                            ?>"   name="sales_person_phone">
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label class="col-lg-3 control-label"><?= lang('Sales Person Email') ?> <span class="text-danger"> *</span></label>
                                        <div class="col-lg-9">
                                            <input type="text" required class="form-control company" value="<?php
                                            if (!empty($user_info->email)) {
                                                echo $user_info->email;
                                            }
                                            ?>"   name="sales_person_email">
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label class="col-lg-3 control-label"><?= lang('Sales Manager Name') ?> <span class="text-danger"> *</span></label>
                                        <div class="col-lg-9">
                                            <input type="text" required class="form-control company" value="<?php
                                            if (!empty($team_leader->fullname)) {
                                                echo $team_leader->fullname;
                                            }
                                            ?>"   name="sales_manage_name">
                                            <input type="hidden" class="form-control company" value="<?php
                                            if (!empty($team_leader->user_id)) {
                                                echo $team_leader->user_id;
                                            }
                                            ?>"   name="sales_manager_id">
                                        </div>
                                    </div>


                                    <div class="wizard-buttons text-right">
                                        <button type="button" class="btn btn-default prev-step">Previous</button>
                                        <button type="button" class="btn btn-primary next-step">Next</button>
                                    </div>
                                </div>


                                <!-- ************** Web *************-->
                                <!-- ************** Hosting *************-->
                                <div class="chart tab-pane" id="hosting_compnay">
                                    <input type="hidden" class="form-control company" value="<?php
                                            if (!empty($praposal_info->id)) {
                                                echo $praposal_info->id;
                                            }
                                            ?>" name="proposal_id">
                                    <div class="form-group">
                                        <label class="col-lg-3 control-label"><?= lang('Freeze BOQ AMOUNT') ?> <span class="text-danger"> *</span></label>
                                        <div class="col-lg-9">
                                            <input type="text" class="form-control company" readonly required value="<?php
                                            if (!empty($praposal_info->totalToBePaid)) {
                                                echo $praposal_info->totalToBePaid;
                                            }
                                            ?>" name="freeze_boq_amount">
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label class="col-lg-3 control-label"><?= lang('WD BOQ AMOUNT') ?> <span class="text-danger"> *</span></label>
                                        <div class="col-lg-9">
                                            <input type="text" class="form-control company" readonly required value="<?php
                                            if (!empty($praposal_info->grand_total)) {
                                                echo $praposal_info->grand_total;
                                            }
                                            ?>" name="wd_boq_amount">
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label
                                            class="col-lg-3 control-label"><?= lang('Remark OR Any specific information') ?> <span class="text-danger"> *</span></label>
                                        <div class="col-lg-9">
                                            <textarea class="form-control company" required name="remarks"></textarea>
                                        </div>
                                    </div>
                                                   
<?php
$civil_discount = '';
$modular_discount = '';

if (!empty($floor_categories)) {
    foreach ($floor_categories as $category) {

        if ($category->category_name == 'Electrical + Plumbing + Civil (EPC)') {
            $civil_discount = $category->discount;
        }

        if ($category->category_name == 'Wooden Work') {
            $modular_discount = $category->discount;
        }
    }
}
?>

                                    <div class="form-group">
                                        <label class="col-lg-3 control-label"><?= lang('Discount (modular)%') ?> <span class="text-danger"> *</span>
                                        </label>
                                        <div class="col-lg-9">
                                            <input type="text" class="form-control company" readonly required value="<?= $modular_discount ?>" name="discount_modular">
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label class="col-lg-3 control-label"><?= lang('Discount (Civil)%') ?> <span class="text-danger"> *</span></label>
                                        <div class="col-lg-9">
                                            <input type="text" class="form-control company" readonly required 
                                              value="<?= $civil_discount ?>"
                                               name="discount_civil">
                                        </div>
                                    </div>

                                    <?php
                                    // Retrieve payment info from tbl_client_lead_payment for this lead
                                    $lead_payment_rec = null;
                                    $lead_total_advance = 0;
                                    if (!empty($leads_info->leads_id)) {
                                        $lead_payment_rec = $this->db
                                            ->where('lead_id', $leads_info->leads_id)
                                            ->order_by('id', 'DESC')
                                            ->limit(1)
                                            ->get('tbl_client_lead_payment')
                                            ->row();

                                        $sum_adv = $this->db
                                            ->select_sum('advance_payment')
                                            ->where('lead_id', $leads_info->leads_id)
                                            ->get('tbl_client_lead_payment')
                                            ->row();
                                        if (!empty($sum_adv) && !empty($sum_adv->advance_payment)) {
                                            $lead_total_advance = floatval($sum_adv->advance_payment);
                                        }
                                    }

                                    $def_amount_received = '';
                                    if (!empty($client_info->port)) {
                                        $def_amount_received = $client_info->port;
                                    } elseif (!empty($client_info->amount_received)) {
                                        $def_amount_received = $client_info->amount_received;
                                    } elseif ($lead_total_advance > 0) {
                                        $def_amount_received = $lead_total_advance;
                                    } elseif (!empty($lead_payment_rec) && floatval($lead_payment_rec->advance_payment) > 0) {
                                        $def_amount_received = floatval($lead_payment_rec->advance_payment);
                                    }

                                    $def_payment_mode = 'Cash';
                                    if (!empty($client_info->payment_mode)) {
                                        $def_payment_mode = $client_info->payment_mode;
                                    } elseif (!empty($lead_payment_rec->payment_method)) {
                                        $pm_raw = strtolower($lead_payment_rec->payment_method);
                                        if (strpos($pm_raw, 'bank') !== false || strpos($pm_raw, 'neft') !== false || strpos($pm_raw, 'rtgs') !== false || strpos($pm_raw, 'imps') !== false) {
                                            $def_payment_mode = 'Bank Transfer';
                                        } elseif (strpos($pm_raw, 'upi') !== false || strpos($pm_raw, 'gpay') !== false || strpos($pm_raw, 'phonepe') !== false || strpos($pm_raw, 'paytm') !== false) {
                                            $def_payment_mode = 'UPI';
                                        } elseif (strpos($pm_raw, 'cheque') !== false) {
                                            $def_payment_mode = 'Cheque';
                                        } elseif (strpos($pm_raw, 'cash') !== false) {
                                            $def_payment_mode = 'Cash';
                                        } else {
                                            $def_payment_mode = $lead_payment_rec->payment_method;
                                        }
                                    }

                                    $lead_file_json = '';
                                    $lead_file_path = '';
                                    $lead_file_name = '';
                                    if (!empty($lead_payment_rec->payment_file)) {
                                        $lead_file_json = $lead_payment_rec->payment_file;
                                        $f_decoded = json_decode($lead_payment_rec->payment_file, true);
                                        if (!empty($f_decoded) && is_array($f_decoded)) {
                                            $lead_file_path = !empty($f_decoded['path']) ? $f_decoded['path'] : '';
                                            $lead_file_name = !empty($f_decoded['fileName']) ? $f_decoded['fileName'] : 'Receipt';
                                        } else {
                                            $lead_file_path = $lead_payment_rec->payment_file;
                                            $lead_file_name = basename($lead_payment_rec->payment_file);
                                        }
                                    }
                                    ?>
                                    <div class="form-group">
                                        <label class="col-lg-3 control-label"><?= lang('Amount Received') ?> <span class="text-danger"> *</span></label>
                                        <div class="col-lg-9">
                                            <input type="number" step="0.01" required class="form-control company" value="<?= htmlspecialchars($def_amount_received) ?>" name="amount_received">
                                            <?php if ($lead_total_advance > 0) { ?>
                                                <span class="help-block text-success" style="margin-bottom: 0; font-size: 11px;">
                                                    <i class="fa fa-check-circle"></i> Auto-filled from Lead Advance Payment (₹ <?= number_format($lead_total_advance, 2) ?>)
                                                </span>
                                            <?php } ?>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label class="col-lg-3 control-label"><?= lang('Payment Mode') ?> <span class="text-danger"> *</span></label>
                                        <div class="col-lg-9">
                                            <select class="form-control company" required name="payment_mode">
                                                <option value="Cash" <?= ($def_payment_mode == 'Cash') ? 'selected' : '' ?>>Cash</option>
                                                <option value="UPI" <?= ($def_payment_mode == 'UPI') ? 'selected' : '' ?>>UPI</option>
                                                <option value="Bank Transfer" <?= ($def_payment_mode == 'Bank Transfer') ? 'selected' : '' ?>>Bank Transfer</option>
                                                <option value="Cheque" <?= ($def_payment_mode == 'Cheque') ? 'selected' : '' ?>>Cheque</option>
                                                <?php if (!in_array($def_payment_mode, ['Cash', 'UPI', 'Bank Transfer', 'Cheque']) && !empty($def_payment_mode)) { ?>
                                                    <option value="<?= htmlspecialchars($def_payment_mode) ?>" selected><?= htmlspecialchars($def_payment_mode) ?></option>
                                                <?php } ?>
                                            </select>
                                            <?php if (!empty($lead_payment_rec->payment_method)) { ?>
                                                <span class="help-block text-success" style="margin-bottom: 0; font-size: 11px;">
                                                    <i class="fa fa-check-circle"></i> Auto-selected from Lead Payment (<?= htmlspecialchars($lead_payment_rec->payment_method) ?>)
                                                </span>
                                            <?php } ?>
                                        </div>
                                    </div>


                                    <div class="form-group">
                                        <label class="col-lg-3 control-label"><?= lang('Payment Screenshot') ?> <span class="text-danger"> *</span></label>
                                        <div class="col-lg-9">
                                            <input type="file" class="form-control company" <?= empty($lead_file_path) ? 'required' : '' ?> name="payment_screenshot">
                                            <?php if (!empty($lead_file_path)) { ?>
                                                <input type="hidden" name="existing_payment_screenshot" value="<?= htmlspecialchars($lead_file_json) ?>">
                                                <div style="margin-top: 6px; padding: 6px 10px; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 4px;">
                                                    <span class="text-success font-bold" style="font-size: 12px;">
                                                        <i class="fa fa-check-circle"></i> Auto-attached from Lead Payment:
                                                    </span>
                                                    <a href="<?= base_url($lead_file_path) ?>" target="_blank" class="text-primary font-bold" style="margin-left: 5px;">
                                                        <i class="fa fa-paperclip"></i> <?= htmlspecialchars($lead_file_name) ?> (View Receipt)
                                                    </a>
                                                    <div class="text-muted" style="font-size: 11px; margin-top: 2px;">
                                                        Choose a file above only if you want to replace this screenshot.
                                                    </div>
                                                </div>
                                            <?php } ?>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label class="col-lg-3 control-label"><?= lang('City') ?> <span class="text-danger"> *</span></label>
                                        <div class="col-lg-9">
                                            <input type="text" class="form-control company" required value="<?php
                                            if (!empty($leads_info->city)) {
                                                echo $leads_info->city;
                                            }
                                            ?>" name="lead_city">
                                        </div>
                                    </div>


                                    <div class="form-group">
                                        <label class="col-lg-3 control-label"><?= lang('Region') ?> <span class="text-danger"> *</span></label>
                                        <div class="col-lg-9">
                                            <input type="text" class="form-control company" required value="<?php
                                            if (!empty($leads_info->region)) {
                                                echo $leads_info->region;
                                            }
                                            ?>" name="lead_region">
                                        </div>
                                    </div>


                                    <div class="form-group">
                                        <label class="col-lg-3 control-label"><?= lang('Aadhar Card Number') ?> <span class="text-danger"> *</span></label>
                                        <div class="col-lg-9">
                                            <input type="text" class="form-control company" required name="aadhaar_number">
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label class="col-lg-3 control-label"><?= lang('Aadhar Card Front') ?> <span class="text-danger"> *</span></label>
                                        <div class="col-lg-9">
                                            <input type="file" class="form-control company" required name="aadhaar_card_front" accept=".jpg,.jpeg,.png,.pdf">
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label class="col-lg-3 control-label"><?= lang('Aadhar Card Back') ?> <span class="text-danger"> *</span></label>
                                        <div class="col-lg-9">
                                            <input type="file" class="form-control company" required name="aadhaar_card_back" accept=".jpg,.jpeg,.png,.pdf">
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label class="col-lg-3 control-label"><?= lang('Pan Card Number') ?> <span class="text-danger"> *</span></label>
                                        <div class="col-lg-9">
                                            <input type="text" class="form-control company" required name="pan_card_number">
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label class="col-lg-3 control-label"><?= lang('Pan Card File') ?> <span class="text-danger"> *</span></label>
                                        <div class="col-lg-9">
                                            <input type="file" class="form-control company" required name="pan_card_file" accept=".jpg,.jpeg,.png,.pdf">
                                        </div>
                                    </div>

                                    <!-- GST Option -->
                                    <div class="form-group" style="border-top: 1px dashed #e2e8f0; padding-top: 15px; margin-top: 10px;">
                                        <label class="col-lg-3 control-label" style="font-weight: 700; color: #1e293b;">GST</label>
                                        <div class="col-lg-9" style="padding-top: 6px;">
                                            <label class="radio-inline" style="font-weight: 600; cursor: pointer; margin-right: 25px; font-size: 13px;">
                                                <input type="radio" name="is_gst" value="No" class="gst_toggle_radio" checked style="margin-top: 2px;"> No
                                            </label>
                                            <label class="radio-inline" style="font-weight: 600; cursor: pointer; font-size: 13px;">
                                                <input type="radio" name="is_gst" value="Yes" class="gst_toggle_radio" style="margin-top: 2px;"> Yes
                                            </label>
                                        </div>
                                    </div>

                                    <!-- GST Details Container (Visible only when GST = Yes) -->
                                    <div id="gst_details_wrapper" style="display: none; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 6px; padding: 14px 12px 6px 12px; margin-bottom: 18px; margin-left: 15px; margin-right: 15px;">
                                        <div class="form-group">
                                            <label class="col-lg-3 control-label" style="font-weight: 600;">GSTIN Number <span class="text-danger">*</span></label>
                                            <div class="col-lg-9">
                                                <input type="text" class="form-control company" name="gst_number" id="gst_number_input" placeholder="Enter GSTIN Number (e.g. 07AAAAA0000A1Z5)" maxlength="20" style="text-transform: uppercase;">
                                            </div>
                                        </div>

                                        <div class="form-group" style="margin-bottom: 10px;">
                                            <label class="col-lg-3 control-label" style="font-weight: 600;">Upload GST PDF <span class="text-danger">*</span></label>
                                            <div class="col-lg-9">
                                                <input type="file" class="form-control company" name="gst_file" id="gst_file_input" accept=".pdf,.jpg,.jpeg,.png">
                                                <small class="text-muted" style="display: block; margin-top: 4px; font-size: 11px;"><i class="fa fa-info-circle"></i> Supported: PDF, JPG, PNG</small>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="wizard-buttons text-right">
                                        <button type="button" class="btn btn-default prev-step">Previous</button>
                                       <button type="submit" id="submitBtn" class="btn btn-success">Submit</button>
                                    </div>

                                </div><!-- ************** Hosting *************-->
                            </div>
                        </div><!-- /.nav-tabs-custom -->
                    </div>
                    <div class="modal-footer">
                        <!-- <button type="button" class="btn btn-default" data-dismiss="modal"><?= lang('close') ?></button>
                        <button type="submit" class="btn btn-primary"><?= lang('save') ?></button> -->
                    </div>

            </form>

    </div>
</div>


<script type="text/javascript">

    $(document).ready(function () {

    // GST Yes/No Radio Toggle
    $('input[name="is_gst"]').on('change', function () {
        if ($(this).val() === 'Yes') {
            $('#gst_details_wrapper').slideDown(200);
            $('#gst_number_input').focus();
        } else {
            $('#gst_details_wrapper').slideUp(200);
            $('#gst_number_input').val('');
            $('#gst_file_input').val('');
        }
    });

    $('form').on('submit', function (e) {
        var form = $(this);
        var btn = $('#submitBtn');
        var firstInvalid = null;
        var firstInvalidTab = null;

        // Check required fields across all tabs
        form.find('[required]').each(function() {
            var val = $(this).val();
            // Skip payment screenshot if existing screenshot is already attached
            if ($(this).attr('name') === 'payment_screenshot' && $('input[name="existing_payment_screenshot"]').val()) {
                return;
            }
            if (val === '' || val === null) {
                $(this).addClass('parsley-error');
                if ($(this).next('.error-msg').length == 0) {
                    $(this).after('<span class="error-msg text-danger">This field is required</span>');
                }
                if (!firstInvalid) {
                    firstInvalid = $(this);
                    firstInvalidTab = $(this).closest('.tab-pane').attr('id');
                }
            } else {
                $(this).removeClass('parsley-error');
                $(this).next('.error-msg').remove();
            }
        });

        if (firstInvalid) {
            e.preventDefault();
            // Switch to the tab containing the first invalid field
            $('.nav-tabs a[href="#' + firstInvalidTab + '"]').tab('show');
            firstInvalid.focus();
            btn.prop('disabled', false).html('Submit');
            return false;
        }

        // GST Validation if Yes is selected
        var isGst = $('input[name="is_gst"]:checked').val();
        if (isGst === 'Yes') {
            var gstNum = $.trim($('#gst_number_input').val());
            if (gstNum === '') {
                alert('Please enter GSTIN Number, or select "No" for GST.');
                $('#gst_number_input').focus();
                btn.prop('disabled', false).html('Submit');
                return false;
            }
            if ($('#gst_file_input').val() === '') {
                alert('Please upload GST PDF.');
                $('#gst_file_input').focus();
                btn.prop('disabled', false).html('Submit');
                return false;
            }
        }

        // prevent double click
        btn.prop('disabled', true);
        btn.html('<i class="fa fa-spinner fa-spin"></i> Processing...');

        return true;
    });

});


function fetch_lat_long_from_google_cprofile() {
    var data = {};
    data.address = $('textarea[name="address"]').val();
    data.city = $('input[name="city"]').val();
    data.country = $('select[name="country"] option:selected').text();
    console.log(data);
    $('#gmaps-search-icon').removeClass('fa-google').addClass('fa-spinner fa-spin');
    $.post('<?= base_url()?>admin/common/fetch_address_info_gmaps', data).done(function(data) {
        data = JSON.parse(data);
        $('#gmaps-search-icon').removeClass('fa-spinner fa-spin').addClass('fa-google');
        if (data.response.status == 'OK') {
            $('input[name="latitude"]').val(data.lat);
            $('input[name="longitude"]').val(data.lng);
        } else {
            if (data.response.status == 'ZERO_RESULTS') {
                toastr.warning("<?php echo lang('g_search_address_not_found'); ?>");
            } else {
                toastr.warning(data.response.status);
            }
        }
    });
}


$(document).ready(function() {

    var tabs = $('.nav-tabs li'); // tabs li
    var totalSteps = tabs.length;
$(".next-step").click(function() {

    var currentTab = $('.tab-pane.active');
    var valid = true;

    // current tab ke required fields check karo
    currentTab.find('[required]').each(function () {

        // Skip payment screenshot if existing screenshot is attached
        if ($(this).attr('name') === 'payment_screenshot' && $('input[name="existing_payment_screenshot"]').val()) {
            return;
        }

        if ($(this).val() == '' || $(this).val() == null) {

            $(this).addClass('parsley-error');

            if ($(this).next('.error-msg').length == 0) {
                $(this).after(
                    '<span class="error-msg text-danger">This field is required</span>'
                );
            }

            valid = false;

        } else {

            $(this).removeClass('parsley-error');
            $(this).next('.error-msg').remove();
        }

    });


    // agar required empty hai to aage mat jao
    if (!valid) {
        return false;
    }


    var active = $('.nav-tabs li.active');
    var next = active.next('li');

    if (next.length) {
        next.find('a').trigger('click');
    }

});

    $(".prev-step").click(function() {
        var active = $('.nav-tabs li.active');
        var prev = active.prev('li');

        if (prev.length) {
            prev.find('a').trigger('click');
        }
    });

});


$('.nav-tabs a').on('shown.bs.tab', function() {
    $('.tab-content .tab-pane').hide().removeClass('active');
    var selected = $(this).attr('href');
    $(selected).fadeIn(300).addClass('active');
});
</script>


<style>

.parsley-error {
    border:1px solid red !important;
}

.error-msg {
    display:block;
    margin-top:5px;
}

</style>