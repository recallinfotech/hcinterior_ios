<?php echo message_box('success'); ?>
<?php echo message_box('error'); ?>

<?php
$name = $profile_info->fullname ?? ($user_info->username ?? '');
$photo_url = !empty($form_info->photograph) ? base_url($form_info->photograph) : (!empty($profile_info->avatar) ? base_url($profile_info->avatar) : '');
?>

<div class="panel panel-custom" style="border-radius: 8px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
    <div class="panel-heading" style="display: flex; justify-content: space-between; align-items: center; padding: 15px 20px; background: #ffffff; border-bottom: 1px solid #f1f5f9;">
        <div class="panel-title" style="margin: 0; font-size: 16px; font-weight: 700; color: #1e293b;">
            <i class="fa fa-pencil-square-o text-primary" style="margin-right: 8px;"></i>
            Edit Employment Application Form &mdash; <?= html_escape($name) ?>
        </div>
        <div>
            <a href="<?= base_url('admin/employment_applications/view/' . $user_id) ?>" class="btn btn-xs btn-default">
                <i class="fa fa-eye"></i> View Form
            </a>
            <a href="<?= base_url('admin/employment_applications') ?>" class="btn btn-xs btn-default">
                <i class="fa fa-list"></i> All Applications
            </a>
        </div>
    </div>

    <div class="panel-body" style="padding: 25px;">
        <form id="employmentAppForm" action="<?= base_url('admin/employment_applications/save') ?>" method="post" enctype="multipart/form-data" class="form-horizontal">
            <input type="hidden" name="user_id" value="<?= $user_id ?>">

            <!-- SECTION 1: PERSONAL & KYC -->
            <h4 style="font-weight: 800; text-transform: uppercase; font-size: 13px; color: #0f172a; border-left: 4px solid #f59e0b; padding-left: 10px; margin-bottom: 20px;">
                1. Basic & Personal Information
            </h4>

            <div class="row">
                <div class="col-md-4 col-sm-6">
                    <div class="form-group">
                        <label class="col-sm-12 control-label" style="text-align: left; font-weight: 600;">Applicant Full Name</label>
                        <div class="col-sm-12">
                            <input type="text" name="fullname" class="form-control" value="<?= html_escape($name) ?>" readonly style="background: #f8fafc;">
                        </div>
                    </div>
                </div>
                <div class="col-md-4 col-sm-6">
                    <div class="form-group">
                        <label class="col-sm-12 control-label" style="text-align: left; font-weight: 600;">Date of Joining</label>
                        <div class="col-sm-12">
                            <input type="text" class="form-control" value="<?= !empty($profile_info->joining_date) ? date('d-m-Y', strtotime($profile_info->joining_date)) : 'N/A' ?>" readonly style="background: #f8fafc;">
                        </div>
                    </div>
                </div>
                <div class="col-md-4 col-sm-6">
                    <div class="form-group">
                        <label class="col-sm-12 control-label" style="text-align: left; font-weight: 600;">Candidate Mobile</label>
                        <div class="col-sm-12">
                            <input type="text" name="candidate_mobile" class="form-control" value="<?= html_escape($profile_info->mobile ?? ($profile_info->phone ?? '')) ?>">
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-4 col-sm-6">
                    <div class="form-group">
                        <label class="col-sm-12 control-label" style="text-align: left; font-weight: 600;">Father Name</label>
                        <div class="col-sm-12">
                            <input type="text" name="father_name" class="form-control" value="<?= html_escape($profile_info->father_name ?? '') ?>">
                        </div>
                    </div>
                </div>
                <div class="col-md-4 col-sm-6">
                    <div class="form-group">
                        <label class="col-sm-12 control-label" style="text-align: left; font-weight: 600;">Father / Emergency Mob. No</label>
                        <div class="col-sm-12">
                            <input type="text" name="father_mob_no" class="form-control" value="<?= html_escape($form_info->father_mob_no ?? '') ?>">
                        </div>
                    </div>
                </div>
                <div class="col-md-4 col-sm-6">
                    <div class="form-group">
                        <label class="col-sm-12 control-label" style="text-align: left; font-weight: 600;">Date of Birth</label>
                        <div class="col-sm-12">
                            <input type="date" name="date_of_birth" class="form-control" value="<?= html_escape($profile_info->date_of_birth ?? '') ?>">
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-3 col-sm-6">
                    <div class="form-group">
                        <label class="col-sm-12 control-label" style="text-align: left; font-weight: 600;">Gender</label>
                        <div class="col-sm-12">
                            <select name="gender" class="form-control">
                                <option value="male" <?= (($profile_info->gender ?? '') === 'male') ? 'selected' : '' ?>>Male</option>
                                <option value="female" <?= (($profile_info->gender ?? '') === 'female') ? 'selected' : '' ?>>Female</option>
                                <option value="other" <?= (($profile_info->gender ?? '') === 'other') ? 'selected' : '' ?>>Other</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="form-group">
                        <label class="col-sm-12 control-label" style="text-align: left; font-weight: 600;">Marital Status</label>
                        <div class="col-sm-12">
                            <select name="marital_status" class="form-control">
                                <option value="Single" <?= (strtolower($profile_info->maratial_status ?? '') === 'single') ? 'selected' : '' ?>>Single</option>
                                <option value="Married" <?= (strtolower($profile_info->maratial_status ?? '') === 'married') ? 'selected' : '' ?>>Married</option>
                                <option value="Other" <?= (strtolower($profile_info->maratial_status ?? '') === 'other') ? 'selected' : '' ?>>Other</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="form-group">
                        <label class="col-sm-12 control-label" style="text-align: left; font-weight: 600; color: #0284c7;">Aadhaar Number <span class="text-danger">*</span></label>
                        <div class="col-sm-12">
                            <input type="text" name="aadhaar_no" class="form-control" value="<?= html_escape($form_info->aadhaar_no ?? '') ?>" placeholder="12-digit Aadhaar No">
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="form-group">
                        <label class="col-sm-12 control-label" style="text-align: left; font-weight: 600; color: #0284c7;">PAN Card Number <span class="text-danger">*</span></label>
                        <div class="col-sm-12">
                            <input type="text" name="pan_no" class="form-control" value="<?= html_escape($form_info->pan_no ?? '') ?>" placeholder="10-digit PAN No">
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-4 col-sm-6">
                    <div class="form-group">
                        <label class="col-sm-12 control-label" style="text-align: left; font-weight: 600;">Blood Group</label>
                        <div class="col-sm-12">
                            <input type="text" name="blood_group" class="form-control" value="<?= html_escape($form_info->blood_group ?? '') ?>" placeholder="e.g. O+, B+, A+">
                        </div>
                    </div>
                </div>
            </div>

            <hr style="border-top: 1px dashed #cbd5e1; margin: 20px 0;">

            <!-- SECTION 2: ADDRESSES -->
            <h4 style="font-weight: 800; text-transform: uppercase; font-size: 13px; color: #0f172a; border-left: 4px solid #f59e0b; padding-left: 10px; margin-bottom: 20px;">
                2. Address & Contact Information
            </h4>
            <div class="row">
                <div class="col-md-6">
                    <div style="border: 1px solid #e2e8f0; border-radius: 6px; padding: 15px; background: #f8fafc; margin-bottom: 15px;">
                        <h5 style="margin: 0 0 12px 0; font-weight: 700; color: #0f172a;">
                            Present Address (complete address with pin code)
                        </h5>
                        <div class="form-group" style="margin-bottom: 10px;">
                            <label class="col-sm-12 control-label" style="text-align: left; font-weight: 600; font-size: 12px;">Address</label>
                            <div class="col-sm-12">
                                <textarea name="present_address" id="present_address" class="form-control input-sm" rows="2" placeholder="House No / Flat / Street / Sector"><?= html_escape($form_info->present_address ?? ($profile_info->present_address ?? '')) ?></textarea>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-sm-6">
                                <div class="form-group" style="margin-bottom: 10px;">
                                    <label class="col-sm-12 control-label" style="text-align: left; font-weight: 600; font-size: 12px;">Area</label>
                                    <div class="col-sm-12">
                                        <input type="text" name="present_area" id="present_area" class="form-control input-sm" value="<?= html_escape($form_info->present_area ?? '') ?>" placeholder="Area / Locality">
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="form-group" style="margin-bottom: 10px;">
                                    <label class="col-sm-12 control-label" style="text-align: left; font-weight: 600; font-size: 12px;">City</label>
                                    <div class="col-sm-12">
                                        <input type="text" name="present_city" id="present_city" class="form-control input-sm" value="<?= html_escape($form_info->present_city ?? '') ?>" placeholder="City">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-sm-6">
                                <div class="form-group" style="margin-bottom: 10px;">
                                    <label class="col-sm-12 control-label" style="text-align: left; font-weight: 600; font-size: 12px;">Pincode</label>
                                    <div class="col-sm-12">
                                        <input type="text" name="present_pincode" id="present_pincode" class="form-control input-sm" maxlength="10" value="<?= html_escape($form_info->present_pincode ?? '') ?>" placeholder="Pin Code">
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="form-group" style="margin-bottom: 10px;">
                                    <label class="col-sm-12 control-label" style="text-align: left; font-weight: 600; font-size: 12px;">State</label>
                                    <div class="col-sm-12">
                                        <input type="text" name="present_state" id="present_state" class="form-control input-sm" value="<?= html_escape($form_info->present_state ?? '') ?>" placeholder="State">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="col-sm-12 control-label" style="text-align: left; font-weight: 600; font-size: 12px;">Present Address Contact No</label>
                            <div class="col-sm-12">
                                <input type="text" name="present_contact_no" id="present_contact_no" class="form-control input-sm" value="<?= html_escape($form_info->present_contact_no ?? '') ?>" placeholder="Contact number at present address">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div style="border: 1px solid #e2e8f0; border-radius: 6px; padding: 15px; background: #f8fafc; margin-bottom: 15px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 6px; margin-bottom: 12px;">
                            <h5 style="margin: 0; font-weight: 700; color: #0f172a;">
                                Permanent Address (complete address with pin code)
                            </h5>
                            <label for="same_as_current_address" style="margin: 0; font-size: 11px; font-weight: 600; cursor: pointer; background: #fffbeb; border: 1px solid #f59e0b; color: #92400e; padding: 4px 10px; border-radius: 4px; display: inline-flex; align-items: center; gap: 5px;">
                                <input type="checkbox" id="same_as_current_address" style="margin: 0; cursor: pointer;">
                                Current Address is Permanent
                            </label>
                        </div>
                        <div class="form-group" style="margin-bottom: 10px;">
                            <label class="col-sm-12 control-label" style="text-align: left; font-weight: 600; font-size: 12px;">Address</label>
                            <div class="col-sm-12">
                                <textarea name="permanent_address" id="permanent_address" class="form-control input-sm" rows="2" placeholder="House No / Flat / Street / Village"><?= html_escape($form_info->permanent_address ?? '') ?></textarea>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-sm-6">
                                <div class="form-group" style="margin-bottom: 10px;">
                                    <label class="col-sm-12 control-label" style="text-align: left; font-weight: 600; font-size: 12px;">Area</label>
                                    <div class="col-sm-12">
                                        <input type="text" name="permanent_area" id="permanent_area" class="form-control input-sm" value="<?= html_escape($form_info->permanent_area ?? '') ?>" placeholder="Area / Locality">
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="form-group" style="margin-bottom: 10px;">
                                    <label class="col-sm-12 control-label" style="text-align: left; font-weight: 600; font-size: 12px;">City</label>
                                    <div class="col-sm-12">
                                        <input type="text" name="permanent_city" id="permanent_city" class="form-control input-sm" value="<?= html_escape($form_info->permanent_city ?? '') ?>" placeholder="City">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-sm-6">
                                <div class="form-group" style="margin-bottom: 10px;">
                                    <label class="col-sm-12 control-label" style="text-align: left; font-weight: 600; font-size: 12px;">Pincode</label>
                                    <div class="col-sm-12">
                                        <input type="text" name="permanent_pincode" id="permanent_pincode" class="form-control input-sm" maxlength="10" value="<?= html_escape($form_info->permanent_pincode ?? '') ?>" placeholder="Pin Code">
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="form-group" style="margin-bottom: 10px;">
                                    <label class="col-sm-12 control-label" style="text-align: left; font-weight: 600; font-size: 12px;">State</label>
                                    <div class="col-sm-12">
                                        <input type="text" name="permanent_state" id="permanent_state" class="form-control input-sm" value="<?= html_escape($form_info->permanent_state ?? '') ?>" placeholder="State">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="col-sm-12 control-label" style="text-align: left; font-weight: 600; font-size: 12px;">Permanent Address Contact No</label>
                            <div class="col-sm-12">
                                <input type="text" name="permanent_contact_no" id="permanent_contact_no" class="form-control input-sm" value="<?= html_escape($form_info->permanent_contact_no ?? '') ?>" placeholder="Contact number at permanent address">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <hr style="border-top: 1px dashed #cbd5e1; margin: 20px 0;">

            <!-- SECTION 3: SALARY & EXPERIENCE -->
            <h4 style="font-weight: 800; text-transform: uppercase; font-size: 13px; color: #0f172a; border-left: 4px solid #f59e0b; padding-left: 10px; margin-bottom: 20px;">
                3. Experience & Salary Particulars
            </h4>
            <?php $is_fresher_mode = !in_array(($form_info->fresher_experience ?? ''), ['Experienced', 'Experience'], true); ?>
            <div class="row">
                <div class="col-md-3 col-sm-6">
                    <div class="form-group">
                        <label class="col-sm-12 control-label" style="text-align: left; font-weight: 600;">Fresher / Experience</label>
                        <div class="col-sm-12">
                            <select name="fresher_experience" id="fresher_experience" class="form-control">
                                <option value="Fresher" <?= $is_fresher_mode ? 'selected' : '' ?>>Fresher</option>
                                <option value="Experienced" <?= !$is_fresher_mode ? 'selected' : '' ?>>Experienced</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="form-group">
                        <label class="col-sm-12 control-label" style="text-align: left; font-weight: 600;">Total Experience (Years)</label>
                        <div class="col-sm-12">
                            <input type="text" name="total_experience_years" id="total_experience_years" class="form-control" value="<?= $is_fresher_mode ? '' : html_escape($form_info->total_experience_years ?? '') ?>" placeholder="e.g. 2.5" <?= $is_fresher_mode ? 'disabled style="background-color: #f1f5f9;"' : '' ?>>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="form-group">
                        <label class="col-sm-12 control-label" style="text-align: left; font-weight: 600;">Last Salary (₹)</label>
                        <div class="col-sm-12">
                            <input type="text" name="last_salary" id="last_salary" class="form-control" value="<?= $is_fresher_mode ? '' : html_escape($form_info->last_salary ?? '') ?>" placeholder="Last drawn CTC/PM" <?= $is_fresher_mode ? 'disabled style="background-color: #f1f5f9;"' : '' ?>>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="form-group">
                        <label class="col-sm-12 control-label" style="text-align: left; font-weight: 600;">Present Salary (₹)</label>
                        <div class="col-sm-12">
                            <input type="text" name="present_salary" id="present_salary" class="form-control" value="<?= html_escape($form_info->present_salary ?? '') ?>" placeholder="Offered / Present CTC">
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="col-sm-12 control-label" style="text-align: left; font-weight: 600;">Relative and / or Friend(s) in Company</label>
                        <div class="col-sm-12">
                            <textarea name="relative_friend_in_company" class="form-control" rows="2" placeholder="Give details if any relative/friend works in High Creation Interior"><?= html_escape($form_info->relative_friend_in_company ?? '') ?></textarea>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="col-sm-12 control-label" style="text-align: left; font-weight: 600;">Ever Applied or Interviewed in Company Before</label>
                        <div class="col-sm-12">
                            <textarea name="previously_applied" class="form-control" rows="2" placeholder="Give details if interviewed previously"><?= html_escape($form_info->previously_applied ?? '') ?></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <hr style="border-top: 1px dashed #cbd5e1; margin: 20px 0;">

            <!-- SECTION 4: PROFESSIONAL REFERENCES -->
            <h4 style="font-weight: 800; text-transform: uppercase; font-size: 13px; color: #0f172a; border-left: 4px solid #f59e0b; padding-left: 10px; margin-bottom: 20px;">
                4. Professional References (From Last Company)
            </h4>
            <div class="row">
                <?php $ref = $ref_list[0] ?? null; ?>
                <div class="col-md-12">
                    <div style="border: 1px solid #e2e8f0; border-radius: 6px; padding: 15px; background: #f8fafc; margin-bottom: 15px;">
                        <h5 style="margin: 0 0 12px 0; font-weight: 700;">Reference Person 1</h5>
                        <div class="row">
                            <div class="col-md-4 col-sm-12">
                                <div class="form-group" style="margin-bottom: 10px;">
                                    <label class="col-sm-12 control-label" style="text-align: left; font-size: 12px;">Full Name</label>
                                    <div class="col-sm-12">
                                        <input type="text" name="ref_name[]" class="form-control input-sm" value="<?= html_escape($ref['name'] ?? '') ?>" placeholder="Reference Name">
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 col-sm-12">
                                <div class="form-group" style="margin-bottom: 10px;">
                                    <label class="col-sm-12 control-label" style="text-align: left; font-size: 12px;">Designation / Relation</label>
                                    <div class="col-sm-12">
                                        <input type="text" name="ref_designation[]" class="form-control input-sm" value="<?= html_escape($ref['designation_or_relation'] ?? '') ?>" placeholder="e.g. Ex-Manager, Colleague">
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 col-sm-12">
                                <div class="form-group" style="margin-bottom: 0;">
                                    <label class="col-sm-12 control-label" style="text-align: left; font-size: 12px;">Contact No</label>
                                    <div class="col-sm-12">
                                        <input type="text" name="ref_contact[]" class="form-control input-sm" value="<?= html_escape($ref['contact_no'] ?? '') ?>" placeholder="Phone number">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <hr style="border-top: 1px dashed #cbd5e1; margin: 20px 0;">

            <!-- SECTION 5: EDUCATIONAL QUALIFICATIONS -->
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                <h4 style="font-weight: 800; text-transform: uppercase; font-size: 13px; color: #0f172a; border-left: 4px solid #f59e0b; padding-left: 10px; margin: 0;">
                    5. Educational / Professional Qualifications
                </h4>
                <button type="button" class="btn btn-xs btn-primary" onclick="addEduRow()">
                    <i class="fa fa-plus"></i> Add Qualification Row
                </button>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered" id="eduTable" style="font-size: 12px;">
                    <thead style="background: #f1f5f9;">
                        <tr>
                            <th style="width: 150px;">Qualification</th>
                            <th>School, College, University or Institution <span class="text-danger">*</span></th>
                            <th style="width: 95px;">From <span class="text-danger">*</span></th>
                            <th style="width: 95px;">To <span class="text-danger">*</span></th>
                            <th style="width: 110px;">Div / Grade</th>
                            <th style="width: 100px;">% Age / CGPA <span class="text-danger">*</span></th>
                            <th>Subjects</th>
                            <th style="width: 85px; text-align: center;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $norm_edu_list = function_exists('normalize_employment_education_rows')
                            ? normalize_employment_education_rows($edu_list ?? [])
                            : ($edu_list ?? []);
                        foreach ($norm_edu_list as $ei => $edu):
                            $lvl = (string)($edu['level'] ?? '');
                            $is_mandatory_edu = !empty($edu['is_mandatory']) || in_array(strtolower($lvl), ['10th', '12th'], true);
                            $mand_label = ($ei === 0 || strtolower($lvl) === '10th') ? '10th' : ((($ei === 1 || strtolower($lvl) === '12th') && $is_mandatory_edu) ? '12th' : $lvl);
                        ?>
                        <tr class="<?= $is_mandatory_edu ? 'edu-mandatory-row' : '' ?>" <?= $is_mandatory_edu ? 'style="background: #fffbeb;"' : '' ?>>
                            <td style="vertical-align: middle;">
                                <?php if ($is_mandatory_edu): ?>
                                    <span class="label label-warning" style="font-size: 11px; padding: 4px 8px; display: inline-block; background: #d97706;">
                                        <?= html_escape($mand_label) ?> (Mandatory) *
                                    </span>
                                    <input type="hidden" name="edu_level[]" value="<?= html_escape($mand_label) ?>">
                                <?php else: ?>
                                    <input type="text" name="edu_level[]" class="form-control input-sm" value="<?= html_escape($lvl) ?>" placeholder="e.g. Graduation / PG">
                                <?php endif; ?>
                            </td>
                            <td>
                                <input type="text" name="edu_institution[]" class="form-control input-sm<?= $is_mandatory_edu ? ' edu-req-field' : '' ?>" value="<?= html_escape($edu['institution'] ?? '') ?>" placeholder="<?= $is_mandatory_edu ? html_escape($mand_label) . ' School / Board Name *' : 'Institution / University name' ?>" <?= $is_mandatory_edu ? 'required' : '' ?>>
                            </td>
                            <td>
                                <input type="text" name="edu_from[]" class="form-control input-sm<?= $is_mandatory_edu ? ' edu-req-field' : '' ?>" value="<?= html_escape($edu['from_year'] ?? '') ?>" placeholder="YYYY" <?= $is_mandatory_edu ? 'required' : '' ?>>
                            </td>
                            <td>
                                <input type="text" name="edu_to[]" class="form-control input-sm<?= $is_mandatory_edu ? ' edu-req-field' : '' ?>" value="<?= html_escape($edu['to_year'] ?? '') ?>" placeholder="YYYY" <?= $is_mandatory_edu ? 'required' : '' ?>>
                            </td>
                            <td>
                                <input type="text" name="edu_div[]" class="form-control input-sm" value="<?= html_escape($edu['div_grade'] ?? '') ?>" placeholder="1st / A">
                            </td>
                            <td>
                                <input type="text" name="edu_percentage[]" class="form-control input-sm<?= $is_mandatory_edu ? ' edu-req-field' : '' ?>" value="<?= html_escape($edu['percentage'] ?? '') ?>" placeholder="<?= $is_mandatory_edu ? 'e.g. 78% *' : '75%' ?>" <?= $is_mandatory_edu ? 'required' : '' ?>>
                            </td>
                            <td>
                                <input type="text" name="edu_subjects[]" class="form-control input-sm" value="<?= html_escape($edu['subjects'] ?? '') ?>" placeholder="<?= $is_mandatory_edu ? ($mand_label === '10th' ? 'All Subjects' : 'PCM / Commerce / Arts') : 'Specialization / Subjects' ?>">
                            </td>
                            <td class="text-center" style="vertical-align: middle;">
                                <?php if ($is_mandatory_edu): ?>
                                    <span class="text-muted" style="font-size: 11px; font-weight: 600;" title="Mandatory qualification cannot be deleted">
                                        <i class="fa fa-lock text-warning"></i> Fixed
                                    </span>
                                <?php else: ?>
                                    <button type="button" class="btn btn-xs btn-danger" onclick="$(this).closest('tr').remove();" title="Remove Row"><i class="fa fa-trash"></i></button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <hr style="border-top: 1px dashed #cbd5e1; margin: 20px 0;">

            <!-- SECTION 6: WORK EXPERIENCE -->
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                <h4 style="font-weight: 800; text-transform: uppercase; font-size: 13px; color: #0f172a; border-left: 4px solid #f59e0b; padding-left: 10px; margin: 0;">
                    6. Past Work Experience (Starting with current job)
                </h4>
                <button type="button" class="btn btn-xs btn-primary" onclick="addExpRow()">
                    <i class="fa fa-plus"></i> Add Experience Row
                </button>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered" id="expTable" style="font-size: 12px;">
                    <thead style="background: #f1f5f9;">
                        <tr>
                            <th>Name of the Company</th>
                            <th style="width: 120px;">From Date</th>
                            <th style="width: 120px;">To Date</th>
                            <th>Positions Held / Nature of Work</th>
                            <th style="width: 130px;">CTC (PM)</th>
                            <th style="width: 40px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($exp_list)): foreach ($exp_list as $xi => $exp): ?>
                        <tr>
                            <td><input type="text" name="exp_company[]" class="form-control input-sm" value="<?= html_escape($exp['company_name'] ?? '') ?>" placeholder="Company name"></td>
                            <td><input type="text" name="exp_from[]" class="form-control input-sm" value="<?= html_escape($exp['from_date'] ?? '') ?>" placeholder="MM/YYYY"></td>
                            <td><input type="text" name="exp_to[]" class="form-control input-sm" value="<?= html_escape($exp['to_date'] ?? '') ?>" placeholder="MM/YYYY"></td>
                            <td><input type="text" name="exp_position[]" class="form-control input-sm" value="<?= html_escape($exp['position_nature'] ?? '') ?>" placeholder="Role / Specialization"></td>
                            <td><input type="text" name="exp_ctc[]" class="form-control input-sm" value="<?= html_escape($exp['ctc'] ?? '') ?>" placeholder="e.g. ₹ 35,000"></td>
                            <td class="text-center"><button type="button" class="btn btn-xs btn-danger" onclick="$(this).closest('tr').remove();"><i class="fa fa-trash"></i></button></td>
                        </tr>
                        <?php endforeach; else: ?>
                        <tr>
                            <td><input type="text" name="exp_company[]" class="form-control input-sm" placeholder="Company Name"></td>
                            <td><input type="text" name="exp_from[]" class="form-control input-sm" placeholder="MM/YYYY"></td>
                            <td><input type="text" name="exp_to[]" class="form-control input-sm" placeholder="MM/YYYY"></td>
                            <td><input type="text" name="exp_position[]" class="form-control input-sm" placeholder="Designation / Role"></td>
                            <td><input type="text" name="exp_ctc[]" class="form-control input-sm" placeholder="CTC PM"></td>
                            <td class="text-center"><button type="button" class="btn btn-xs btn-danger" onclick="$(this).closest('tr').remove();"><i class="fa fa-trash"></i></button></td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <hr style="border-top: 1px dashed #cbd5e1; margin: 20px 0;">

            <!-- SECTION 7: FAMILY DETAILS -->
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                <h4 style="font-weight: 800; text-transform: uppercase; font-size: 13px; color: #0f172a; border-left: 4px solid #f59e0b; padding-left: 10px; margin: 0;">
                    7. Family Details
                </h4>
                <button type="button" class="btn btn-xs btn-primary" onclick="addFamRow()">
                    <i class="fa fa-plus"></i> Add Family Member
                </button>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered" id="famTable" style="font-size: 12px;">
                    <thead style="background: #f1f5f9;">
                        <tr>
                            <th>Family Member Name</th>
                            <th style="width: 140px;">Relation</th>
                            <th>Occupation</th>
                            <th style="width: 40px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($fam_list)): foreach ($fam_list as $fi => $fam): ?>
                        <tr>
                            <td><input type="text" name="fam_name[]" class="form-control input-sm" value="<?= html_escape($fam['name'] ?? '') ?>" placeholder="Name"></td>
                            <td>
                                <select name="fam_relation[]" class="form-control input-sm">
                                    <option value="Father" <?= (($fam['relation'] ?? '') === 'Father') ? 'selected' : '' ?>>Father</option>
                                    <option value="Mother" <?= (($fam['relation'] ?? '') === 'Mother') ? 'selected' : '' ?>>Mother</option>
                                    <option value="Spouse" <?= (($fam['relation'] ?? '') === 'Spouse') ? 'selected' : '' ?>>Spouse</option>
                                    <option value="Brother" <?= (($fam['relation'] ?? '') === 'Brother') ? 'selected' : '' ?>>Brother</option>
                                    <option value="Sister" <?= (($fam['relation'] ?? '') === 'Sister') ? 'selected' : '' ?>>Sister</option>
                                    <option value="Child" <?= (($fam['relation'] ?? '') === 'Child') ? 'selected' : '' ?>>Child</option>
                                    <option value="Other" <?= (($fam['relation'] ?? '') === 'Other') ? 'selected' : '' ?>>Other</option>
                                </select>
                            </td>
                            <td><input type="text" name="fam_occupation[]" class="form-control input-sm" value="<?= html_escape($fam['occupation'] ?? '') ?>" placeholder="Occupation"></td>
                            <td class="text-center"><button type="button" class="btn btn-xs btn-danger" onclick="$(this).closest('tr').remove();"><i class="fa fa-trash"></i></button></td>
                        </tr>
                        <?php endforeach; else: ?>
                        <tr>
                            <td><input type="text" name="fam_name[]" class="form-control input-sm" placeholder="Member Name"></td>
                            <td>
                                <select name="fam_relation[]" class="form-control input-sm">
                                    <option value="Father">Father</option>
                                    <option value="Mother">Mother</option>
                                    <option value="Spouse">Spouse</option>
                                    <option value="Brother">Brother</option>
                                    <option value="Sister">Sister</option>
                                    <option value="Child">Child</option>
                                    <option value="Other">Other</option>
                                </select>
                            </td>
                            <td><input type="text" name="fam_occupation[]" class="form-control input-sm" placeholder="Occupation"></td>
                            <td class="text-center"><button type="button" class="btn btn-xs btn-danger" onclick="$(this).closest('tr').remove();"><i class="fa fa-trash"></i></button></td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <hr style="border-top: 1px dashed #cbd5e1; margin: 20px 0;">

            <!-- SECTION 8: BANK ACCOUNT DETAILS -->
            <?php
            $bk = $bank_details ?? [
                'bank_name'                => $form_info->bank_name ?? '',
                'bank_branch_name'         => $form_info->bank_branch_name ?? '',
                'bank_account_holder_name' => $form_info->bank_account_holder_name ?? $name,
                'bank_account_number'      => $form_info->bank_account_number ?? '',
                'bank_ifsc_code'           => $form_info->bank_ifsc_code ?? '',
                'bank_account_type'        => $form_info->bank_account_type ?? 'Savings',
                'bank_passbook_doc'        => $form_info->bank_passbook_doc ?? '',
            ];
            ?>
            <h4 style="font-weight: 800; text-transform: uppercase; font-size: 13px; color: #0f172a; border-left: 4px solid #f59e0b; padding-left: 10px; margin-bottom: 20px;">
                8. Bank Account Details (For Salary Credit)
            </h4>
            <div style="border: 1px solid #e2e8f0; border-radius: 6px; padding: 15px; background: #f8fafc; margin-bottom: 15px;">
                <div class="row">
                    <div class="col-md-4 col-sm-6">
                        <div class="form-group">
                            <label class="col-sm-12 control-label" style="text-align: left; font-weight: 600;">Account Holder Name</label>
                            <div class="col-sm-12">
                                <input type="text" name="bank_account_holder_name" class="form-control" value="<?= html_escape($bk['bank_account_holder_name'] ?? '') ?>" placeholder="As per bank passbook">
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 col-sm-6">
                        <div class="form-group">
                            <label class="col-sm-12 control-label" style="text-align: left; font-weight: 600;">Bank Name</label>
                            <div class="col-sm-12">
                                <input type="text" name="bank_name" class="form-control" value="<?= html_escape($bk['bank_name'] ?? '') ?>" placeholder="e.g. HDFC Bank, SBI, ICICI">
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 col-sm-6">
                        <div class="form-group">
                            <label class="col-sm-12 control-label" style="text-align: left; font-weight: 600;">Branch Name</label>
                            <div class="col-sm-12">
                                <input type="text" name="bank_branch_name" class="form-control" value="<?= html_escape($bk['bank_branch_name'] ?? '') ?>" placeholder="e.g. Sector 63 Noida">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4 col-sm-6">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="col-sm-12 control-label" style="text-align: left; font-weight: 600;">Account Number</label>
                            <div class="col-sm-12">
                                <input type="text" name="bank_account_number" class="form-control" value="<?= html_escape($bk['bank_account_number'] ?? '') ?>" placeholder="Bank Account Number">
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 col-sm-6">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="col-sm-12 control-label" style="text-align: left; font-weight: 600;">IFSC Code</label>
                            <div class="col-sm-12">
                                <input type="text" name="bank_ifsc_code" class="form-control" maxlength="15" value="<?= html_escape($bk['bank_ifsc_code'] ?? '') ?>" placeholder="e.g. HDFC0001234" style="text-transform: uppercase;">
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 col-sm-6">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="col-sm-12 control-label" style="text-align: left; font-weight: 600;">Account Type</label>
                            <div class="col-sm-12">
                                <select name="bank_account_type" class="form-control">
                                    <?php $bat = strtolower(trim((string)($bk['bank_account_type'] ?? 'Savings'))); ?>
                                    <option value="Savings" <?= ($bat === 'savings' || $bat === '') ? 'selected' : '' ?>>Savings</option>
                                    <option value="Current" <?= ($bat === 'current' || $bat === 'checking') ? 'selected' : '' ?>>Current</option>
                                    <option value="Salary" <?= ($bat === 'salary') ? 'selected' : '' ?>>Salary</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <hr style="border-top: 1px dashed #cbd5e1; margin: 20px 0;">

            <!-- SECTION 9: DOCUMENTS & VERIFICATION STATUS -->
            <h4 style="font-weight: 800; text-transform: uppercase; font-size: 13px; color: #0f172a; border-left: 4px solid #f59e0b; padding-left: 10px; margin-bottom: 20px;">
                9. Upload Documents & Verification Status
            </h4>
            <div class="row">
                <div class="col-md-4 col-sm-6" style="margin-bottom: 12px;">
                    <div class="form-group">
                        <label class="col-sm-12 control-label" style="text-align: left; font-weight: 600;">Recent Photograph</label>
                        <div class="col-sm-12">
                            <input type="file" name="photograph" accept="image/*">
                            <?php if (!empty($form_info->photograph)): ?>
                                <div style="margin-top: 5px;"><a href="<?= base_url($form_info->photograph) ?>" target="_blank" class="text-primary" style="font-size: 11px;"><i class="fa fa-file-image-o"></i> View Current Photo</a></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 col-sm-6" style="margin-bottom: 12px;">
                    <div class="form-group">
                        <label class="col-sm-12 control-label" style="text-align: left; font-weight: 600;">Aadhaar Card File</label>
                        <div class="col-sm-12">
                            <input type="file" name="aadhaar_card_doc" accept="image/*,application/pdf">
                            <?php if (!empty($form_info->aadhaar_card_doc)): ?>
                                <div style="margin-top: 5px;"><a href="<?= base_url($form_info->aadhaar_card_doc) ?>" target="_blank" class="text-primary" style="font-size: 11px;"><i class="fa fa-file"></i> View Current Aadhaar</a></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 col-sm-6" style="margin-bottom: 12px;">
                    <div class="form-group">
                        <label class="col-sm-12 control-label" style="text-align: left; font-weight: 600;">PAN Card File</label>
                        <div class="col-sm-12">
                            <input type="file" name="pan_card_doc" accept="image/*,application/pdf">
                            <?php if (!empty($form_info->pan_card_doc)): ?>
                                <div style="margin-top: 5px;"><a href="<?= base_url($form_info->pan_card_doc) ?>" target="_blank" class="text-primary" style="font-size: 11px;"><i class="fa fa-file"></i> View Current PAN</a></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 col-sm-6" style="margin-bottom: 12px;">
                    <div class="form-group">
                        <label class="col-sm-12 control-label" style="text-align: left; font-weight: 600;">Driving License</label>
                        <div class="col-sm-12">
                            <input type="file" name="driving_license_doc" accept="image/*,application/pdf">
                            <?php if (!empty($form_info->driving_license_doc)): ?>
                                <div style="margin-top: 5px;"><a href="<?= base_url($form_info->driving_license_doc) ?>" target="_blank" class="text-primary" style="font-size: 11px;"><i class="fa fa-id-card"></i> View Current Driving License</a></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 col-sm-6" style="margin-bottom: 12px;">
                    <div class="form-group">
                        <label class="col-sm-12 control-label" style="text-align: left; font-weight: 600;">Applicant Signature File</label>
                        <div class="col-sm-12">
                            <input type="file" name="signature_doc" accept="image/*">
                            <?php if (!empty($form_info->signature_doc)): ?>
                                <div style="margin-top: 5px;"><a href="<?= base_url($form_info->signature_doc) ?>" target="_blank" class="text-primary" style="font-size: 11px;"><i class="fa fa-pencil"></i> View Signature</a></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 col-sm-6" style="margin-bottom: 12px;">
                    <div class="form-group">
                        <label class="col-sm-12 control-label" style="text-align: left; font-weight: 600;">Cancelled Cheque / Bank Passbook</label>
                        <div class="col-sm-12">
                            <input type="file" name="bank_passbook_doc" accept="image/*,application/pdf">
                            <?php if (!empty($form_info->bank_passbook_doc)): ?>
                                <div style="margin-top: 5px;"><a href="<?= base_url($form_info->bank_passbook_doc) ?>" target="_blank" class="text-primary" style="font-size: 11px;"><i class="fa fa-university"></i> View Bank Document</a></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row" style="margin-top: 15px; background: #f8fafc; border-radius: 6px; padding: 15px 0;">
                <div class="col-md-4 col-sm-6">
                    <div class="form-group">
                        <label class="col-sm-12 control-label" style="text-align: left; font-weight: 700; color: #0284c7;">HR Verification Status</label>
                        <div class="col-sm-12">
                            <select name="status" class="form-control" style="font-weight: 700;">
                                <option value="approved" <?= (($form_info->status ?? '') === 'approved') ? 'selected' : '' ?>>✅ Approved & Verified</option>
                                <option value="submitted" <?= (($form_info->status ?? '') === 'submitted') ? 'selected' : '' ?>>🟡 Submitted (Pending Review)</option>
                                <option value="rejected" <?= (($form_info->status ?? '') === 'rejected') ? 'selected' : '' ?>>🔴 Rejected (Needs Fix)</option>
                                <option value="draft" <?= (($form_info->status ?? '') === 'draft') ? 'selected' : '' ?>>Draft / Incomplete</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 col-sm-6">
                    <div class="form-group">
                        <label class="col-sm-12 control-label" style="text-align: left; font-weight: 600;">Declaration Place</label>
                        <div class="col-sm-12">
                            <?php
                            $place_options = !empty($office_places) && is_array($office_places) ? $office_places : [];
                            if (empty($place_options) && isset($this->db) && $this->db->table_exists('tbl_office_locations')) {
                                $fallback_offices = $this->db->where('status', 1)
                                    ->order_by('is_default DESC, id ASC')
                                    ->get('tbl_office_locations')
                                    ->result();
                                foreach ($fallback_offices as $off) {
                                    $loc_name = trim((string)($off->location_name ?? ''));
                                    $loc_addr = trim((string)($off->address ?? ''));
                                    if ($loc_name !== '' && $loc_addr !== '' && strcasecmp($loc_name, $loc_addr) !== 0) {
                                        $label = $loc_name . ' - ' . $loc_addr;
                                    } elseif ($loc_name !== '') {
                                        $label = $loc_name;
                                    } else {
                                        $label = $loc_addr;
                                    }
                                    if ($label !== '' && !in_array($label, $place_options, true)) {
                                        $place_options[] = $label;
                                    }
                                }
                            }
                            $selected_place = trim((string)($form_info->declaration_place ?? ''));
                            if ($selected_place === '' && !empty($place_options)) {
                                $selected_place = $place_options[0];
                            }
                            if ($selected_place !== '' && !in_array($selected_place, $place_options, true)) {
                                $place_options[] = $selected_place;
                            }
                            ?>
                            <select name="declaration_place" class="form-control">
                                <option value="">-- Select Office Location --</option>
                                <?php foreach ($place_options as $place_opt): ?>
                                    <option value="<?= html_escape($place_opt) ?>" <?= (strcasecmp($selected_place, $place_opt) === 0) ? 'selected' : '' ?>><?= html_escape($place_opt) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 col-sm-6">
                    <div class="form-group">
                        <label class="col-sm-12 control-label" style="text-align: left; font-weight: 600;">Declaration Date</label>
                        <div class="col-sm-12">
                            <input type="date" name="declaration_date" class="form-control" value="<?= html_escape($form_info->declaration_date ?? date('Y-m-d')) ?>">
                        </div>
                    </div>
                </div>
            </div>

            <div class="text-right" style="margin-top: 25px;">
                <a href="<?= base_url('admin/employment_applications/view/' . $user_id) ?>" class="btn btn-default" style="margin-right: 8px;">Cancel</a>
                <button type="submit" class="btn btn-primary" style="font-weight: 700; padding: 8px 24px;">
                    <i class="fa fa-save"></i> Save Application Form
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function addEduRow() {
    var row = '<tr>' +
        '<td><input type="text" name="edu_level[]" class="form-control input-sm" value="" placeholder="e.g. Graduation / Diploma / PG"></td>' +
        '<td><input type="text" name="edu_institution[]" class="form-control input-sm" placeholder="Institution / University name"></td>' +
        '<td><input type="text" name="edu_from[]" class="form-control input-sm" placeholder="YYYY"></td>' +
        '<td><input type="text" name="edu_to[]" class="form-control input-sm" placeholder="YYYY"></td>' +
        '<td><input type="text" name="edu_div[]" class="form-control input-sm" placeholder="1st"></td>' +
        '<td><input type="text" name="edu_percentage[]" class="form-control input-sm" placeholder="70%"></td>' +
        '<td><input type="text" name="edu_subjects[]" class="form-control input-sm" placeholder="Subjects"></td>' +
        '<td class="text-center"><button type="button" class="btn btn-xs btn-danger" onclick="$(this).closest(\'tr\').remove();" title="Remove Row"><i class="fa fa-trash"></i></button></td>' +
        '</tr>';
    $('#eduTable tbody').append(row);
}

function addExpRow() {
    var row = '<tr>' +
        '<td><input type="text" name="exp_company[]" class="form-control input-sm" placeholder="Company Name"></td>' +
        '<td><input type="text" name="exp_from[]" class="form-control input-sm" placeholder="MM/YYYY"></td>' +
        '<td><input type="text" name="exp_to[]" class="form-control input-sm" placeholder="MM/YYYY"></td>' +
        '<td><input type="text" name="exp_position[]" class="form-control input-sm" placeholder="Role"></td>' +
        '<td><input type="text" name="exp_ctc[]" class="form-control input-sm" placeholder="CTC PM"></td>' +
        '<td class="text-center"><button type="button" class="btn btn-xs btn-danger" onclick="$(this).closest(\'tr\').remove();"><i class="fa fa-trash"></i></button></td>' +
        '</tr>';
    $('#expTable tbody').append(row);
}

function addFamRow() {
    var row = '<tr>' +
        '<td><input type="text" name="fam_name[]" class="form-control input-sm" placeholder="Member Name"></td>' +
        '<td><select name="fam_relation[]" class="form-control input-sm"><option value="Father">Father</option><option value="Mother">Mother</option><option value="Spouse">Spouse</option><option value="Brother">Brother</option><option value="Sister">Sister</option><option value="Child">Child</option><option value="Other">Other</option></select></td>' +
        '<td><input type="text" name="fam_occupation[]" class="form-control input-sm" placeholder="Occupation"></td>' +
        '<td class="text-center"><button type="button" class="btn btn-xs btn-danger" onclick="$(this).closest(\'tr\').remove();"><i class="fa fa-trash"></i></button></td>' +
        '</tr>';
    $('#famTable tbody').append(row);
}
function copyPresentToPermanent() {
    var pairs = [
        ['present_address', 'permanent_address'],
        ['present_area', 'permanent_area'],
        ['present_city', 'permanent_city'],
        ['present_pincode', 'permanent_pincode'],
        ['present_state', 'permanent_state']
    ];
    pairs.forEach(function(pair) {
        var src = document.getElementById(pair[0]);
        var dst = document.getElementById(pair[1]);
        if (src && dst) {
            dst.value = src.value;
        }
    });
    var presPhone = document.getElementById('present_contact_no');
    var permPhone = document.getElementById('permanent_contact_no');
    if (presPhone && permPhone && permPhone.value.trim() === '' && presPhone.value.trim() !== '') {
        permPhone.value = presPhone.value;
    }
}

document.addEventListener('DOMContentLoaded', function() {
    var sameCb = document.getElementById('same_as_current_address');
    if (!sameCb) return;

    var presentIds = ['present_address', 'present_area', 'present_city', 'present_pincode', 'present_state'];
    var permanentIds = ['permanent_address', 'permanent_area', 'permanent_city', 'permanent_pincode', 'permanent_state'];

    var getVal = function(id) {
        var el = document.getElementById(id);
        return el ? el.value : '';
    };

    if (
        getVal('present_address').trim() !== '' &&
        getVal('present_address') === getVal('permanent_address') &&
        getVal('present_area') === getVal('permanent_area') &&
        getVal('present_city') === getVal('permanent_city') &&
        getVal('present_pincode') === getVal('permanent_pincode') &&
        getVal('present_state') === getVal('permanent_state')
    ) {
        sameCb.checked = true;
    }

    sameCb.addEventListener('change', function() {
        if (this.checked) {
            copyPresentToPermanent();
        }
    });

    presentIds.forEach(function(id) {
        var el = document.getElementById(id);
        if (el) {
            el.addEventListener('input', function() {
                if (sameCb.checked) copyPresentToPermanent();
            });
            el.addEventListener('change', function() {
                if (sameCb.checked) copyPresentToPermanent();
            });
        }
    });

    permanentIds.forEach(function(id) {
        var el = document.getElementById(id);
        if (el) {
            el.addEventListener('input', function() {
                if (sameCb.checked) sameCb.checked = false;
            });
        }
    });

    var expSelect = document.getElementById('fresher_experience');
    var expFieldIds = ['total_experience_years', 'last_salary'];
    function syncFresherFields() {
        if (!expSelect) return;
        var isFresher = (expSelect.value === 'Fresher');
        expFieldIds.forEach(function(fid) {
            var input = document.getElementById(fid);
            if (!input) return;
            input.disabled = isFresher;
            input.style.backgroundColor = isFresher ? '#f1f5f9' : '';
            if (isFresher) {
                input.value = '';
            }
        });
    }
    if (expSelect) {
        syncFresherFields();
        expSelect.addEventListener('change', syncFresherFields);
    }

    var statusSelect = document.querySelector('select[name="status"]');
    var eduReqFields = document.querySelectorAll('.edu-req-field');
    function syncMandatoryEduRequired() {
        var stVal = statusSelect ? statusSelect.value : 'approved';
        var shouldReq = (stVal !== 'draft' && stVal !== 'rejected');
        eduReqFields.forEach(function(inp) {
            inp.required = shouldReq;
        });
    }
    if (statusSelect) {
        syncMandatoryEduRequired();
        statusSelect.addEventListener('change', syncMandatoryEduRequired);
    }
});
</script>
