<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Ensure persistent multi-device token table exists.
 */
function ensure_user_api_tokens_table()
{
    static $ensured = false;
    if ($ensured) {
        return;
    }
    $ensured = true;

    $CI =& get_instance();
    $CI->db->query("CREATE TABLE IF NOT EXISTS `tbl_user_api_tokens` (
      `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
      `user_id` int(11) NOT NULL,
      `token` varchar(128) NOT NULL,
      `device_type` varchar(32) DEFAULT '',
      `is_active` tinyint(1) NOT NULL DEFAULT 1,
      `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
      `last_used_at` datetime DEFAULT NULL,
      `revoked_at` datetime DEFAULT NULL,
      PRIMARY KEY (`id`),
      UNIQUE KEY `uniq_token` (`token`),
      KEY `idx_user_active` (`user_id`, `is_active`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
}

/**
 * Extract bearer/query/post/JSON API token cleanly without short-circuiting on empty headers.
 *
 * @return string
 */
function extract_request_api_token()
{
    $CI =& get_instance();
    $candidates = [];

    $headers = $CI->input->request_headers();
    if (is_array($headers)) {
        foreach ($headers as $k => $v) {
            $lk = strtolower((string)$k);
            if ($lk === 'authorization' || $lk === 'token' || $lk === 'x-api-token') {
                $candidates[] = $v;
            }
        }
    }

    if (function_exists('getallheaders')) {
        $all_headers = getallheaders();
        if (is_array($all_headers)) {
            foreach ($all_headers as $k => $v) {
                $lk = strtolower((string)$k);
                if ($lk === 'authorization' || $lk === 'token' || $lk === 'x-api-token') {
                    $candidates[] = $v;
                }
            }
        }
    }

    if (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
        $candidates[] = $_SERVER['HTTP_AUTHORIZATION'];
    }
    if (!empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
        $candidates[] = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
    }
    if (!empty($_SERVER['HTTP_X_API_TOKEN'])) {
        $candidates[] = $_SERVER['HTTP_X_API_TOKEN'];
    }

    $candidates[] = $CI->input->get_post('token', true);
    $candidates[] = $CI->input->get_post('api_token', true);
    if (!empty($_GET['token'])) {
        $candidates[] = $_GET['token'];
    }
    if (!empty($_POST['token'])) {
        $candidates[] = $_POST['token'];
    }

    $raw_input = $CI->input->raw_input_stream;
    if (empty($raw_input)) {
        $raw_input = @file_get_contents('php://input');
    }
    if (!empty($raw_input) && is_string($raw_input)) {
        $raw_json = json_decode($raw_input, true);
        if (is_array($raw_json)) {
            if (!empty($raw_json['token'])) {
                $candidates[] = $raw_json['token'];
            }
            if (!empty($raw_json['api_token'])) {
                $candidates[] = $raw_json['api_token'];
            }
        }
    }

    foreach ($candidates as $raw) {
        if (!is_scalar($raw)) {
            continue;
        }
        $clean = trim((string)preg_replace('/^Bearer(?:\s+|$)/i', '', trim((string)$raw)));
        if ($clean === '' || strtolower($clean) === 'null' || strtolower($clean) === 'undefined') {
            continue;
        }
        return $clean;
    }

    return '';
}

/**
 * Persist a device session token without invalidating existing devices.
 *
 * @param int $user_id
 * @param string $token
 * @param string $device_type
 */
function register_user_api_token($user_id, $token, $device_type = '')
{
    $user_id = (int)$user_id;
    $token = trim((string)$token);
    if ($user_id <= 0 || $token === '') {
        return;
    }

    ensure_user_api_tokens_table();
    $CI =& get_instance();
    $now = date('Y-m-d H:i:s');
    $safe_device = substr(trim((string)$device_type), 0, 32);

    $existing = $CI->db->where('token', $token)->get('tbl_user_api_tokens')->row();
    if ($existing) {
        $CI->db->where('id', $existing->id)->update('tbl_user_api_tokens', [
            'user_id'      => $user_id,
            'device_type'  => $safe_device !== '' ? $safe_device : ($existing->device_type ?? ''),
            'is_active'    => 1,
            'last_used_at' => $now,
            'revoked_at'   => null
        ]);
    } else {
        $CI->db->insert('tbl_user_api_tokens', [
            'user_id'      => $user_id,
            'token'        => $token,
            'device_type'  => $safe_device,
            'is_active'    => 1,
            'created_at'   => $now,
            'last_used_at' => $now,
            'revoked_at'   => null
        ]);
    }
}

/**
 * Generate a new persistent multi-device API token for a user.
 *
 * @param int $user_id
 * @param int $expiry_in_hours Unused (tokens persist until explicit logout)
 * @param string $device_type Optional platform tag (ios/android/web)
 * @return string $token
 */
function generate_api_token($user_id, $expiry_in_hours = 0, $device_type = '')
{
    $CI =& get_instance();

    $token = bin2hex(random_bytes(32)); // 64-char random string
    register_user_api_token($user_id, $token, $device_type);

    $update = ['api_token' => $token];
    if ($CI->db->field_exists('token_expiry', 'tbl_users')) {
        $update['token_expiry'] = null;
    }

    $CI->db->where('user_id', (int)$user_id);
    $CI->db->update('tbl_users', $update);

    return $token;
}

/**
 * Validate the token from request headers/body/query.
 * Persistent tokens remain valid across devices until explicit logout.
 *
 * @return object $user
 */
function validate_api_token()
{
    $CI =& get_instance();
    $token = extract_request_api_token();

    if ($token === '') {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['status' => false, 'message' => 'Authorization token missing or empty']);
        exit;
    }

    ensure_user_api_tokens_table();

    $token_row = $CI->db->where('token', $token)
                        ->where('is_active', 1)
                        ->get('tbl_user_api_tokens')
                        ->row();

    $user = null;
    if ($token_row && !empty($token_row->user_id)) {
        $user = $CI->db->where('user_id', (int)$token_row->user_id)
                       ->where('activated', 1)
                       ->where('banned', 0)
                       ->get('tbl_users')
                       ->row();
        if ($user) {
            if (empty($token_row->last_used_at) || strtotime((string)$token_row->last_used_at) < (time() - 3600)) {
                $CI->db->where('id', (int)$token_row->id)->update('tbl_user_api_tokens', [
                    'last_used_at' => date('Y-m-d H:i:s')
                ]);
            }
            return $user;
        }
    }

    // Fallback for legacy single-column tokens; promote seamlessly into tbl_user_api_tokens
    $user = $CI->db->where('api_token', $token)
                   ->where('api_token !=', '')
                   ->where('api_token IS NOT NULL', null, false)
                   ->where('activated', 1)
                   ->where('banned', 0)
                   ->get('tbl_users')
                   ->row();

    if ($user && !empty($user->user_id)) {
        register_user_api_token($user->user_id, $token, $user->device_type ?? '');
        return $user;
    }

    http_response_code(401);
    header('Content-Type: application/json');
    echo json_encode(['status' => false, 'message' => 'Invalid API token']);
    exit;
}

/**
 * Revoke a specific device token (or all tokens if $token is null).
 *
 * @param int $user_id
 * @param string|null $token
 */
function revoke_api_token($user_id, $token = null)
{
    $CI =& get_instance();
    $user_id = (int)$user_id;
    ensure_user_api_tokens_table();
    $now = date('Y-m-d H:i:s');

    $token_str = $token !== null ? trim((string)$token) : '';
    if ($token_str !== '') {
        $CI->db->where('user_id', $user_id)
               ->where('token', $token_str)
               ->update('tbl_user_api_tokens', [
                   'is_active'  => 0,
                   'revoked_at' => $now
               ]);

        $clear = ['api_token' => null];
        if ($CI->db->field_exists('token_expiry', 'tbl_users')) {
            $clear['token_expiry'] = null;
        }
        $CI->db->where('user_id', $user_id)
               ->where('api_token', $token_str)
               ->update('tbl_users', $clear);
        return;
    }

    $CI->db->where('user_id', $user_id)
           ->update('tbl_user_api_tokens', [
               'is_active'  => 0,
               'revoked_at' => $now
           ]);

    $clear = ['api_token' => null];
    if ($CI->db->field_exists('token_expiry', 'tbl_users')) {
        $clear['token_expiry'] = null;
    }
    $CI->db->where('user_id', $user_id)
           ->update('tbl_users', $clear);
}

/**
 * Ensure tbl_employee_application_form exists
 */
function ensure_application_form_table()
{
    $CI =& get_instance();
    $CI->db->query("CREATE TABLE IF NOT EXISTS `tbl_employee_application_form` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `user_id` int(11) NOT NULL,
      `father_mob_no` varchar(50) DEFAULT NULL,
      `fresher_experience` varchar(50) DEFAULT 'Fresher',
      `total_experience_years` varchar(50) DEFAULT '',
      `last_salary` varchar(100) DEFAULT '',
      `present_salary` varchar(100) DEFAULT '',
      `aadhaar_no` varchar(50) DEFAULT '',
      `pan_no` varchar(50) DEFAULT '',
      `date_of_marriage` date DEFAULT NULL,
      `spouse_name` varchar(150) DEFAULT '',
      `blood_group` varchar(20) DEFAULT '',
      `height_weight` varchar(50) DEFAULT '',
      `present_address` text DEFAULT NULL,
      `present_area` varchar(150) DEFAULT '',
      `present_city` varchar(100) DEFAULT '',
      `present_pincode` varchar(20) DEFAULT '',
      `present_state` varchar(100) DEFAULT '',
      `present_contact_no` varchar(50) DEFAULT '',
      `permanent_address` text DEFAULT NULL,
      `permanent_area` varchar(150) DEFAULT '',
      `permanent_city` varchar(100) DEFAULT '',
      `permanent_pincode` varchar(20) DEFAULT '',
      `permanent_state` varchar(100) DEFAULT '',
      `permanent_contact_no` varchar(50) DEFAULT '',
      `relative_friend_in_company` text DEFAULT NULL,
      `previously_applied` text DEFAULT NULL,
      `photograph` varchar(255) DEFAULT '',
      `aadhaar_card_doc` varchar(255) DEFAULT '',
      `pan_card_doc` varchar(255) DEFAULT '',
      `driving_license_doc` varchar(255) DEFAULT '',
      `signature_doc` varchar(255) DEFAULT '',
      `bank_name` varchar(200) DEFAULT '',
      `bank_branch_name` varchar(200) DEFAULT '',
      `bank_account_holder_name` varchar(200) DEFAULT '',
      `bank_account_number` varchar(100) DEFAULT '',
      `bank_ifsc_code` varchar(50) DEFAULT '',
      `bank_account_type` varchar(50) DEFAULT 'Savings',
      `bank_passbook_doc` varchar(255) DEFAULT '',
      `educational_qualifications` longtext DEFAULT NULL,
      `professional_references` longtext DEFAULT NULL,
      `family_details` longtext DEFAULT NULL,
      `work_experience` longtext DEFAULT NULL,
      `declaration_date` date DEFAULT NULL,
      `declaration_place` varchar(255) DEFAULT '',
      `status` enum('draft','submitted','approved','rejected') NOT NULL DEFAULT 'draft',
      `rejection_reason` text DEFAULT NULL,
      `approved_by` int(11) DEFAULT NULL,
      `approved_at` datetime DEFAULT NULL,
      `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
      `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`),
      UNIQUE KEY `idx_user_app` (`user_id`),
      KEY `idx_status` (`status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    if (!$CI->db->field_exists('driving_license_doc', 'tbl_employee_application_form')) {
        $CI->db->query("ALTER TABLE `tbl_employee_application_form` ADD COLUMN `driving_license_doc` varchar(255) DEFAULT '' AFTER `pan_card_doc`");
    }

    $address_cols = [
        'present_area'      => "varchar(150) DEFAULT '' AFTER `present_address`",
        'present_city'      => "varchar(100) DEFAULT '' AFTER `present_area`",
        'present_pincode'   => "varchar(20) DEFAULT '' AFTER `present_city`",
        'present_state'     => "varchar(100) DEFAULT '' AFTER `present_pincode`",
        'permanent_area'    => "varchar(150) DEFAULT '' AFTER `permanent_address`",
        'permanent_city'    => "varchar(100) DEFAULT '' AFTER `permanent_area`",
        'permanent_pincode' => "varchar(20) DEFAULT '' AFTER `permanent_city`",
        'permanent_state'   => "varchar(100) DEFAULT '' AFTER `permanent_pincode`",
        'bank_name'                => "varchar(200) DEFAULT '' AFTER `signature_doc`",
        'bank_branch_name'         => "varchar(200) DEFAULT '' AFTER `bank_name`",
        'bank_account_holder_name' => "varchar(200) DEFAULT '' AFTER `bank_branch_name`",
        'bank_account_number'      => "varchar(100) DEFAULT '' AFTER `bank_account_holder_name`",
        'bank_ifsc_code'           => "varchar(50) DEFAULT '' AFTER `bank_account_number`",
        'bank_account_type'        => "varchar(50) DEFAULT 'Savings' AFTER `bank_ifsc_code`",
        'bank_passbook_doc'        => "varchar(255) DEFAULT '' AFTER `bank_account_type`",
    ];
    foreach ($address_cols as $col_name => $col_def) {
        if (!$CI->db->field_exists($col_name, 'tbl_employee_application_form')) {
            $CI->db->query("ALTER TABLE `tbl_employee_application_form` ADD COLUMN `{$col_name}` {$col_def}");
        }
    }

    $decl_col = $CI->db->query("SHOW COLUMNS FROM `tbl_employee_application_form` LIKE 'declaration_place'")->row();
    if (!empty($decl_col) && stripos((string)$decl_col->Type, 'varchar(150)') !== false) {
        $CI->db->query("ALTER TABLE `tbl_employee_application_form` MODIFY COLUMN `declaration_place` varchar(255) DEFAULT ''");
    }

    try {
        // Ensure menu 24 acts as parent
        $CI->db->where('menu_id', 24)->update('tbl_menu', ['link' => '#']);

        // Ensure all_users submenu exists under 24
        $chk_all_users = $CI->db->where('link', 'admin/user/user_list')->where('parent', 24)->get('tbl_menu')->row();
        if (empty($chk_all_users)) {
            $max_row = $CI->db->select_max('menu_id')->get('tbl_menu')->row();
            $next_all_users_id = !empty($max_row->menu_id) ? ((int)$max_row->menu_id + 1) : 221;
            $CI->db->insert('tbl_menu', [
                'menu_id' => $next_all_users_id,
                'label' => 'all_users',
                'link' => 'admin/user/user_list',
                'icon' => 'fa fa-circle-o',
                'parent' => 24,
                'sort' => 1,
                'status' => 1
            ]);
            $u_roles = $CI->db->where('menu_id', 24)->get('tbl_user_role')->result();
            if (!empty($u_roles)) {
                foreach ($u_roles as $ur) {
                    $CI->db->insert('tbl_user_role', [
                        'designations_id' => $ur->designations_id,
                        'menu_id' => $next_all_users_id,
                        'view' => $next_all_users_id,
                        'created' => $next_all_users_id,
                        'edited' => $next_all_users_id,
                        'deleted' => $next_all_users_id
                    ]);
                }
            }
        }

        // Ensure employment_applications exists under parent = 24
        $chk_menu = $CI->db->where('link', 'admin/employment_applications')->get('tbl_menu')->row();
        if (empty($chk_menu)) {
            $max_row = $CI->db->select_max('menu_id')->get('tbl_menu')->row();
            $next_menu_id = !empty($max_row->menu_id) ? ((int)$max_row->menu_id + 1) : 220;
            $CI->db->insert('tbl_menu', [
                'menu_id' => $next_menu_id,
                'label' => 'employment_applications',
                'link' => 'admin/employment_applications',
                'icon' => 'fa fa-id-card-o',
                'parent' => 24,
                'sort' => 2,
                'status' => 1
            ]);
            $roles = $CI->db->where('menu_id', 24)->get('tbl_user_role')->result();
            if (!empty($roles)) {
                foreach ($roles as $r) {
                    $CI->db->insert('tbl_user_role', [
                        'designations_id' => $r->designations_id,
                        'menu_id' => $next_menu_id,
                        'view' => $next_menu_id,
                        'created' => $next_menu_id,
                        'edited' => $next_menu_id,
                        'deleted' => $next_menu_id
                    ]);
                }
            }
        } else {
            // Make sure it is under parent = 24
            if ($chk_menu->parent != 24) {
                $CI->db->where('menu_id', $chk_menu->menu_id)->update('tbl_menu', ['parent' => 24, 'sort' => 2]);
            }
        }
    } catch (Exception $e) {}
}

/**
 * Normalize Educational / Professional Qualification rows so 10th and 12th mandatory
 * rows always appear first in canonical order followed by additional qualifications.
 *
 * @param array $raw_edu
 * @return array
 */
function normalize_employment_education_rows($raw_edu)
{
    $make_row = function ($level, $e = [], $is_mandatory = false) {
        $inst = trim((string)($e['institution'] ?? ($e['school_college'] ?? '')));
        $from = trim((string)($e['from_year'] ?? ($e['from_period'] ?? '')));
        $to   = trim((string)($e['to_year'] ?? ($e['to_period'] ?? '')));
        $div  = trim((string)($e['div_grade'] ?? ($e['division_grade'] ?? '')));
        $pct  = trim((string)($e['percentage'] ?? ''));
        $subj = trim((string)($e['subjects'] ?? ''));
        $dist = trim((string)($e['distinctions'] ?? ($e['scholarships_distinctions'] ?? '')));
        return [
            'level'          => $level,
            'is_mandatory'   => $is_mandatory,
            'institution'    => $inst,
            'school_college' => $inst,
            'from_year'      => $from,
            'from_period'    => $from,
            'to_year'        => $to,
            'to_period'      => $to,
            'div_grade'      => $div,
            'division_grade' => $div,
            'percentage'     => $pct,
            'subjects'       => $subj,
            'distinctions'   => $dist,
        ];
    };

    $row10 = $make_row('10th', [], true);
    $row12 = $make_row('12th', [], true);
    $has10 = false;
    $has12 = false;
    $extra = [];

    if (is_array($raw_edu)) {
        foreach ($raw_edu as $e) {
            if (!is_array($e)) {
                continue;
            }
            $raw_lvl = trim((string)($e['level'] ?? ($e['qualification'] ?? '')));
            $norm_lvl = strtolower(preg_replace('/\s+/', '', $raw_lvl));
            $inst = trim((string)($e['institution'] ?? ($e['school_college'] ?? '')));
            $from = trim((string)($e['from_year'] ?? ($e['from_period'] ?? '')));
            $to   = trim((string)($e['to_year'] ?? ($e['to_period'] ?? '')));
            $div  = trim((string)($e['div_grade'] ?? ($e['division_grade'] ?? '')));
            $pct  = trim((string)($e['percentage'] ?? ''));
            $subj = trim((string)($e['subjects'] ?? ''));

            if (!$has10 && in_array($norm_lvl, ['10th', '10', 'ssc', 'matric', 'class10', 'class10th', 'highschool'], true)) {
                $row10 = $make_row('10th', $e, true);
                $has10 = true;
                continue;
            }
            if (!$has12 && in_array($norm_lvl, ['12th', '12', 'hsc', 'intermediate', 'class12', 'class12th', 'seniorsecondary'], true)) {
                $row12 = $make_row('12th', $e, true);
                $has12 = true;
                continue;
            }

            // Skip completely blank legacy placeholder rows
            if ($inst === '' && $from === '' && $to === '' && $div === '' && $pct === '' && $subj === '' && $raw_lvl === '') {
                continue;
            }

            $extra[] = $make_row($raw_lvl !== '' ? $raw_lvl : 'Other / Higher', $e, false);
        }
    }

    return array_merge([$row10, $row12], $extra);
}

/**
 * Resolve effective bank details for an employee by merging tbl_employee_application_form and tbl_employee_bank.
 *
 * @param object|null $form
 * @param object|null $bank_row
 * @param string $fallback_holder_name
 * @return array
 */
function resolve_employment_bank_details($form, $bank_row, $fallback_holder_name = '')
{
    $bank_name   = trim((string)($form->bank_name ?? ''));
    $branch_name = trim((string)($form->bank_branch_name ?? ''));
    $holder_name = trim((string)($form->bank_account_holder_name ?? ''));
    $acct_num    = trim((string)($form->bank_account_number ?? ''));
    $ifsc_code   = strtoupper(trim((string)($form->bank_ifsc_code ?? '')));
    $acct_type   = trim((string)($form->bank_account_type ?? ''));
    $passbook    = trim((string)($form->bank_passbook_doc ?? ''));

    if (!empty($bank_row)) {
        if ($bank_name === '' && !empty($bank_row->bank_name)) $bank_name = trim((string)$bank_row->bank_name);
        if ($branch_name === '' && !empty($bank_row->branch_name)) $branch_name = trim((string)$bank_row->branch_name);
        if ($holder_name === '' && !empty($bank_row->account_name)) $holder_name = trim((string)$bank_row->account_name);
        if ($acct_num === '' && !empty($bank_row->account_number)) $acct_num = trim((string)$bank_row->account_number);
        if ($ifsc_code === '' && !empty($bank_row->routing_number)) $ifsc_code = strtoupper(trim((string)$bank_row->routing_number));
        if ($acct_type === '' && !empty($bank_row->type_of_account)) $acct_type = ucfirst(trim((string)$bank_row->type_of_account));
    }
    if ($holder_name === '' && $fallback_holder_name !== '') {
        $holder_name = trim((string)$fallback_holder_name);
    }
    if ($acct_type === '') {
        $acct_type = 'Savings';
    }

    return [
        'bank_name'                => $bank_name,
        'bank_branch_name'         => $branch_name,
        'bank_account_holder_name' => $holder_name,
        'bank_account_number'      => $acct_num,
        'bank_ifsc_code'           => $ifsc_code,
        'bank_account_type'        => $acct_type,
        'bank_passbook_doc'        => $passbook,
    ];
}

/**
 * Sync bank details saved in employment application into tbl_employee_bank for payroll and employee profile consistency.
 */
function sync_employment_bank_to_tbl_employee_bank($user_id, $bank_name, $branch_name, $holder_name, $acct_num, $ifsc_code, $acct_type)
{
    $CI =& get_instance();
    $user_id = (int)$user_id;
    $bank_name   = trim((string)$bank_name);
    $branch_name = trim((string)$branch_name);
    $holder_name = trim((string)$holder_name);
    $acct_num    = trim((string)$acct_num);
    $ifsc_code   = strtoupper(trim((string)$ifsc_code));
    $acct_type   = trim((string)$acct_type);

    if ($user_id <= 0 || ($bank_name === '' && $acct_num === '' && $ifsc_code === '')) {
        return;
    }

    $sync_row = [
        'user_id'         => $user_id,
        'bank_name'       => $bank_name,
        'branch_name'     => $branch_name,
        'account_name'    => $holder_name,
        'account_number'  => $acct_num,
        'routing_number'  => $ifsc_code,
        'type_of_account' => strtolower($acct_type ?: 'savings'),
    ];

    $existing = $CI->db->where('user_id', $user_id)->order_by('employee_bank_id', 'ASC')->get('tbl_employee_bank')->row();
    if (!empty($existing)) {
        $CI->db->where('employee_bank_id', (int)$existing->employee_bank_id)->update('tbl_employee_bank', $sync_row);
    } else {
        $CI->db->insert('tbl_employee_bank', $sync_row);
    }
}
