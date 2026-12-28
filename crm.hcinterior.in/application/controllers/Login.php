<?php

if (!defined('BASEPATH'))
    exit('No direct script access allowed');

class Login extends MY_Controller
{
    
   public function __construct()
    {
        parent::__construct();
		// CORS Headers Allow Karne Ke Liye
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS, PUT, DELETE');

    // Browser ke OPTIONS (Preflight) Request ko handle karne ke liye
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        header('HTTP/1.1 200 OK');
        exit();
    }
        $this->load->model('admin_model');
    }
    public function index()
    {
        
        
        //$this->session->sess_destroy();
        $dashboard = $this->session->userdata('url');
        $this->login_model->loggedin() == FALSE || redirect($dashboard);
        
        $rules = $this->login_model->rules;
        $this->form_validation->set_rules($rules);
        $mark_attendance = $this->input->post('mark_attendance', true);
        $allow_geo_clock_in = config_item('allow_geo_clock_in');
        if (isset($mark_attendance) && !empty($allow_geo_clock_in) && $allow_geo_clock_in == 'TRUE') {
            $this->form_validation->set_rules('lat', 'location', 'trim|required');
            $this->form_validation->set_rules('long', 'location', 'trim|required');
        }
        
        if (config_item('recaptcha_secret_key') != '' && config_item('recaptcha_site_key') != '') {
            $this->form_validation->set_rules('g-recaptcha-response', 'Captcha', 'callback_recaptcha');
        }
  
        if ($this->form_validation->run() == TRUE) {
            // We can login and redirect
            if ($this->login_model->login() == TRUE) {
                if (empty($dashboard)) {
                    $dashboard = $this->session->userdata('url');
                }
                redirect($dashboard);
            } else {
                $this->session->set_flashdata('error', lang('incorrect_email_or_username'));
                redirect('login');
            }
        }
            
        $data['title'] = lang('welcome_to') . ' ' . config_item('company_name');
        
        $data['subview'] = $this->load->view('login/login_form', $data, TRUE);
      
        $this->load->view('login', $data);
      
    }
    
    public function register()
    {
        $this->form_validation->set_rules('name', 'name', 'required');
        $this->form_validation->set_rules('email', 'email', 'required|is_unique[tbl_users.email]');
        $this->form_validation->set_rules('username', 'username', 'required|is_unique[tbl_users.username]');
        if (config_item('recaptcha_secret_key') != '' && config_item('recaptcha_site_key') != '') {
            $this->form_validation->set_rules('g-recaptcha-response', 'Captcha', 'callback_recaptcha');
        }
        if ($this->form_validation->run() == TRUE) {
            $this->registered_user();
        }
        $data['title'] = lang('welcome_to') . ' ' . config_item('company_name');
        $data['subview'] = $this->load->view('login/register', $data, TRUE);
        $this->load->view('login', $data);
    }
    
    public function forgot_password()
    {
        $data['title'] = lang('welcome_to') . ' ' . config_item('company_name');
        $flag = $this->input->post('flag', TRUE);
        if (!empty($flag)) {
            $login_details = $this->login_model->get_user_details($this->input->post('email_or_username', TRUE));
            if (!empty($login_details)) {
                $data = array(
                    'user_id' => $login_details->user_id,
                    'username' => $login_details->username,
                    'email' => $login_details->email,
                    'new_pass_key' => md5(rand() . microtime()),
                );
                $this->login_model->set_password_key($login_details->user_id, $data['new_pass_key']);
                
                $this->send_email('forgot_password', $data['email'], $data);
                $type = 'success';
                $message = lang('message_new_password_confi');
                set_message($type, $message);
                redirect('login');
            } else {
                $type = 'error';
                $message = lang('email_or_usernme_error');
                set_message($type, $message);
                redirect('login/forgot_password');
            }
        }
        $data['subview'] = $this->load->view('login/forgot_password', $data, TRUE);
        $this->load->view('login', $data);
    }
    
    public function reset_password($user_id, $new_pass_key)
    {
        $data['title'] = lang('welcome_to') . ' ' . config_item('company_name');
        $check_reset_pass = $this->login_model->can_reset_password($user_id, $new_pass_key, config_item('forgot_password_expire'));
        
        if ($check_reset_pass == true) {
            $new_password = $this->input->post('new_password', true);
            if (!empty($new_password)) {
                $this->login_model->get_reset_password($user_id, $new_password, $new_pass_key, config_item('forgot_password_expire'));
                $login_details = $this->db->where('user_id', $user_id)->get('tbl_users')->row();
                $data = array(
                    'username' => $login_details->username,
                    'email' => $login_details->email,
                    'new_password' => $new_password,
                );
                // Send email with new password
                $this->send_email('reset_password', $data['email'], $data);
                $type = 'success';
                $message = lang('message_new_password_sent');
                set_message($type, $message);
                redirect('login');
            }
        } else {
            $type = 'error';
            $message = lang('message_expire');
            set_message($type, $message);
            redirect('login');
        }
        $data['user_id'] = $user_id;
        $data['new_pass_key'] = $new_pass_key;
        $data['subview'] = $this->load->view('login/reset_password', $data, TRUE);
        $this->load->view('login', $data);
    }
    
    public function registered_user()
    {
        
        $user_data = $this->login_model->array_from_post(array('email', 'username'));
        $check_email = $this->db->where(array('email' => $user_data['email']))->get('tbl_users')->row();
        $check_username = $this->db->where(array('username' => $user_data['username']))->get('tbl_users')->row();
        if (!empty($check_email) || !empty($check_username)) {
            $type = 'error';
            if (!empty($check_email)) {
                $message = lang('existing_email');
            } else {
                $message = lang('existing_username');
            }
            set_message($type, $message);
            redirect('login/register');
        } else {
            $user_data['password'] = $this->login_model->hash($this->input->post('password', true));
            $user_data['new_email_key'] = md5(rand() . microtime());
            $user_data['role_id'] = 2;
            $user_data['last_ip'] = $this->input->ip_address;
            $user_data['created'] = date('Y-m-d H:i:s');
            $this->login_model->_table_name = 'tbl_users';
            $this->login_model->_primary_key = 'user_id';
            $user_data['user_id'] = $this->login_model->save($user_data);
            
            // save into client table
            $client = $this->login_model->array_from_post(array('name', 'email', 'language'));
            $client['primary_contact'] = 0;
            $this->login_model->_table_name = 'tbl_client';
            $this->login_model->_primary_key = 'client_id';
            $profile['company'] = $this->login_model->save($client);
            $profile['user_id'] = $user_data['user_id'];
            $profile['fullname'] = $this->input->post('name', TRUE);
            
            $RTL = config_item('RTL');
            if (!empty($RTL)) {
                $direction = 'rtl';
            } else {
                $direction = 'ltr';
            }
            $profile['direction'] = $direction;
            
            $this->login_model->_table_name = 'tbl_account_details';
            $this->login_model->_primary_key = 'account_details_id';
            $this->login_model->save($profile);
            
            
            $user_data['activation_period'] = config_item('email_activation_expire') / 3600;
            $user_data['password'] = $this->input->post('password', true);
            $this->send_email('activate', $user_data['email'], $user_data);
            $client_default_menu = unserialize(config_item('client_default_menu'));
            if (!empty($client_default_menu)) {
                if (!empty($client_default_menu['client_default_menu'])) {
                    $client_menu = $client_default_menu['client_default_menu'];
                } else {
                    $client_menu = array('17', '6');
                }
            } else {
                $client_menu = array('17', '6');
            }
            foreach ($client_menu as $v_menu) {
                $client_role_data['menu_id'] = $v_menu;
                $client_role_data['user_id'] = $user_data['user_id'];
                $this->login_model->_table_name = 'tbl_client_role';
                $this->login_model->_primary_key = 'client_role_id';
                $this->login_model->save($client_role_data);
            }
            $type = 'success';
            $message = lang('registration_success');
            set_message($type, $message);
            redirect('login');
        }
    }
    
    function send_email($type, $email, &$data)
    {
        switch ($type) {
            case 'activate':
                return $this->send_activation_email($email, $data);
                break;
            case 'forgot_password':
                return $this->send_email_forgot_password($email, $data);
                break;
            case 'reset_password':
                return $this->send_email_reset_password($email, $data);
                break;
        }
    }
    
    function send_activation_email($email, $data)
    {
        
        $email_template = email_templates(array('email_group' => 'activate_account'), $data['user_id'], true);
        
        $activate_url = str_replace("{ACTIVATE_URL}", site_url('/login/activate/' . $data['user_id'] . '/' . $data['new_email_key']), $email_template->template_body);
        $activate_period = str_replace("{ACTIVATION_PERIOD}", $data['activation_period'], $activate_url);
        $username = str_replace("{USERNAME}", $data['username'], $activate_period);
        $user_email = str_replace("{EMAIL}", $data['email'], $username);
        $user_password = str_replace("{PASSWORD}", $data['password'], $user_email);
        $message = str_replace("{SITE_NAME}", config_item('company_name'), $user_password);
        
        $params['recipient'] = $email;
        $params['subject'] = '[ ' . config_item('company_name') . ' ]' . ' ' . $email_template->subject;
        $params['message'] = $message;
        $params['resourceed_file'] = '';
        
        $this->login_model->send_email($params);
    }
    
    function activate($user_id, $new_email_key)
    {
        // Activate user
        if ($this->login_model->activate_user($user_id, $new_email_key)) {  // success
            $this->logout();
            $type = 'success';
            $message = lang('activation_completed');
            set_message($type, $message);
            redirect('login');
        } else {
            // fail            
            $type = 'error';
            $message = lang('activation_failed');
            set_message($type, $message);
            redirect('login');
        }
    }
    
    function send_email_forgot_password($email, $data)
    {
        $email_template = email_templates(array('email_group' => 'forgot_password'), $data['user_id'], true);
        
        $message = $email_template->template_body;
        $subject = $email_template->subject;
        
        $site_url = str_replace("{SITE_URL}", base_url() . 'login', $message);
        $key_url = str_replace("{PASS_KEY_URL}", base_url() . 'login/reset_password/' . $data['user_id'] . '/' . $data['new_pass_key'], $site_url);
        $message = str_replace("{SITE_NAME}", config_item('company_name'), $key_url);
        
        $params['recipient'] = $email;
        
        $params['subject'] = '[ ' . config_item('company_name') . ' ] ' . $subject;
        $params['message'] = $message;
        
        $params['resourceed_file'] = '';
        
        $this->login_model->send_email($params);
    }
    
    function send_email_reset_password($email, $data)
    {
        $email_template = email_templates(array('email_group' => 'reset_password'));
        
        $message = $email_template->template_body;
        $subject = $email_template->subject;
        
        $username = str_replace("{USERNAME}", $data['username'], $message);
        $user_email = str_replace("{EMAIL}", $data['email'], $username);
        $user_password = str_replace("{NEW_PASSWORD}", $data['new_password'], $user_email);
        $message = str_replace("{SITE_NAME}", config_item('company_name'), $user_password);
        
        $params['recipient'] = $email;
        
        $params['subject'] = '[ ' . config_item('company_name') . ' ]' . $subject;
        $params['message'] = $message;
        
        $params['resourceed_file'] = '';
        
        $this->login_model->send_email($params);
    }
    
    public function reset_email($user_id, $new_email_key)
    {
        // Reset email
        if ($this->login_model->activate_new_email($user_id, $new_email_key)) { // success
            $this->logout();
            $type = 'success';
            $message = lang('new_email_activated');
        } else {                // fail
            $type = 'success';
            $message = lang('new_email_failed');
        }
        set_message($type, $message);
        redirect('login');
    }
    
    function activate_new_email($user_id, $new_email_key)
    {
        if ((strlen($user_id) > 0) && (strlen($new_email_key) > 0)) {
            return $this->login_model->activate_new_email($user_id, $new_email_key);
        }
        return FALSE;
    }
    
    public function not_found()
    {
        $this->load->view('admin/settings/not_found');
    }
    
    public function logout()
    {
        $this->login_model->logout();
        redirect('login');
    }
    
    public function recaptcha($str = '')
    {
        return do_recaptcha_validation($str);
    }

// mobile api section //

public function mobile_login()
{
    header('Content-Type: application/json');

    $json = file_get_contents('php://input');
    $data = json_decode($json, true);

    $username    = $data['username'] ?? '';
    $password    = $data['password'] ?? '';
    $fcm_token   = $data['fcm_token'] ?? '';
    $device_type = $data['device_type'] ?? '';
    $app_access_param = $data['app_access'] ?? '';

    // =========================================================================
    // 🟢 1. GOOGLE SERVICE ACCOUNT OAUTH 2.0 TOKEN CONVERTER (For iOS Devices)
    // =========================================================================
    if ($device_type === 'ios' && !empty($fcm_token) && strlen($fcm_token) == 64 && ctype_xdigit($fcm_token)) {
        
        if (empty($app_access_param) && !empty($username)) {
            $acc_row = $this->db->select('tbl_account_details.app_access')
                ->from('tbl_users')
                ->join('tbl_account_details', 'tbl_account_details.user_id = tbl_users.user_id', 'left')
                ->where('tbl_users.username', $username)
                ->get()->row();
            if (!empty($acc_row->app_access)) {
                $app_access_param = $acc_row->app_access;
            }
        }
        $app_bundle_id = (strtolower($app_access_param) === 'sales') ? 'com.HCIP.HCSales' : 'com.HCIP.Operation';

        $client_email = 'firebase-adminsdk-fbsvc@hc-interior.iam.gserviceaccount.com';
        $private_key  = "-----BEGIN PRIVATE KEY-----\nMIIEvwIBADANBgkqhkiG9w0BAQEFAASCBKkwggSlAgEAAoIBAQDW1Tjv2vlVxJep\nFfcdORKoPXEfz+4Axf0eAn2T4xrcWAXq/1UTiqNwEubxpuhb3a57Hdy4w7S5b1kY\nDsUXXgwzUbZ0AnMXiEC+r2ZmA13wU83/rHnTJYbTNLDXlHzUMdKhnKVTfZPqlX5J\nIftA/5rFOupAh6RC9E+uudc2oE9If6Cd+GgWDjMdlWV/BBuoHi10crxhtQNFVlwt\n17WJWaIsCtdA8MRTBjQIdeB1oMGoc2Hw2XBf5nuv2ZWX2pXt9hOVMz4Ai79BYndl\nA/l9Kd6bMNT+QKj0C5+tp9c8GFOxwFEmz4X2Vp4soawhGycIuk56WwrL/mwWPmNt\nkS6D9/6tAgMBAAECggEAAIISl2aiLlS/sxOtOPF4nNNAYD3ipzfQqHCDEYV4+8pt\ngSfHcLtkNZCl4S5u4EC+9+WTLxCvbbzYrhji2HJNfxWTY+TZltWoqYrKqDUb1MSt\n+QvUYe51yiwWuvvL68iOYfl33qGuZuChotSkvnucRxkjkrF/bvUa9yPTYXqxlU9O\n2pGqz0nVbMt5X8JvS8J1iKb3nIZC15lUyDQi2P6vo5ghUGermNl3tzDThGlMmkdL\nPgZKHYfeW1bdPCBLVhj5/SCVGHHX1vgqUHUpqHJlJShNq/vJdaxM1K1bkgTZXLFO\n/k67GdNxzMqP9i+t0vto6ZaEIEMvfo+AnhHl/WEJoQKBgQD3HFheVNa7hOCVanS4\nkt3ZfAOz4sn8sWH++2h8P6eHWNtBq3drVythTpyYSTqZW2C2vIuxLkp4Eys0pCbn\n+2ZCbaeJ34+U17cW23krslYwFB6pwZlsc2oWpYX16CNpwmFnlKkglk/uwQEiTDOv\naC4iuceijklaJNVhJfWUaLpImQKBgQDej6EQbzmXlziptRUTfA5Lh0vp9GSjtloi\ngdjXoFmFt31ci5cSwfEDL964FzsxQa62PVXGGNyc3mF0yYmgFmFt4uLfBqkdgm9z\nU+caaUtFkD1kkceJXlgIPlMFCpfLT7VQmt0M64MsjbZq3cF2iQneIVAp2HHBbvAl\nq4ET3hYPNQKBgQChRDxfg5qH0lYG7OyzsBVcY9S+xtjvMowzrbsoqxoX+GNO3ioX\nQVIsNPN5ZwD5KGtblnzL6tvqtQfTWPWTG7xGye02y1GW35i7MAxJ+h7JTbgdLR2F\na2Tm1qswKolB8ftDb/9YJwCPXiHxUi3A4YqKWxfv/E/epn8i4XT9n8NCsQKBgQCM\n/lS9AplrrYNaD7vQYjD0LDwtdIQlKqqjXbsvrwfHrFygulX0riSvLi5cVWtMYx35\nmZWzL6DjSAZZZCvp3QPQB4JOY/vTFATi/O5VTws+gIhEJA5Sug/u+PzDHtjXFiH5\ndIJBYxnwqb48qUucemhj7prIR7SZJFzCoInfOjyjWQKBgQDu5CR4/WW02l7R/ei0\ndnhIsgYDhzZhfd7m4V+EmHq+kLYmM4AcfZR7RvDXlVIkIpMMdhtR2Prl30ZuO9jW\n0a9qJvIzO2X1GMuA5VYgCxERFJgCpDln3pRAhUt40aaibevcad5JU+jLJt0mY2A4\ntFBRE26j3QYIJec4AhRx0tACgg==\n-----END PRIVATE KEY-----";

        // Step A: Generate JWT
        $header = json_encode(['alg' => 'RS256', 'typ' => 'JWT']);
        $now    = time();
        $claim  = json_encode([
            'iss'   => $client_email,
            'scope' => 'https://www.googleapis.com/auth/cloud-platform',
            'aud'   => 'https://oauth2.googleapis.com/token',
            'exp'   => $now + 3600,
            'iat'   => $now
        ]);

        $base64UrlHeader = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($header));
        $base64UrlClaim  = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($claim));

        $signature = '';
        openssl_sign($base64UrlHeader . "." . $base64UrlClaim, $signature, $private_key, 'SHA256');
        $base64UrlSignature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));
        $jwt = $base64UrlHeader . "." . $base64UrlClaim . "." . $base64UrlSignature;

        // Step B: Get Google OAuth2 Access Token
        $ch = curl_init('https://oauth2.googleapis.com/token');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion'  => $jwt
        ]));
        $tokenRes  = curl_exec($ch);
        curl_close($ch);

        $tokenData    = json_decode($tokenRes, true);
        $access_token = $tokenData['access_token'] ?? '';

        if (!empty($access_token)) {
            // Step C: Convert APNs Token to Real Google FCM Token (APA91b...)
            $ch = curl_init('https://iid.googleapis.com/iid/v1:batchImport');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
                'application' => $app_bundle_id,
                'sandbox'     => false,
                'apns_tokens'  => [$fcm_token]
            ]));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $access_token,
                'access_token_auth: true'
            ]);
            $importRes = curl_exec($ch);
            curl_close($ch);

            $importData = json_decode($importRes, true);
            if (isset($importData['results'][0]['registration_token'])) {
                // 🎯 Real Google FCM Token Got!
                $fcm_token = $importData['results'][0]['registration_token'];
            }
        }
    }
    // =========================================================================

    if (empty($username) || empty($password)) {
        echo json_encode([
            'status'  => false,
            'message' => 'Username and Password required'
        ]);
        return;
    }

    // Validate user (active + not banned)
    $this->db->where('username', $username);
    $this->db->where('activated', 1);
    $this->db->where('banned', 0);
    $user = $this->db->get('tbl_users')->row();

    if (!$user) {
        echo json_encode([
            'status'  => false,
            'message' => 'Invalid username or account not active'
        ]);
        return;
    }

    // Verify password
    $hashed_password = hash('sha512', $password . config_item('encryption_key'));
    if ($user->password !== $hashed_password) {
        echo json_encode([
            'status'  => false,
            'message' => 'Invalid password'
        ]);
        return;
    }

    // Fetch extra details
    $this->db->where('user_id', $user->user_id);
    $details = $this->db->get('tbl_account_details')->row();

    // App access permission check bypassed: All active users can access the Operation app
    $user_app_access = !empty($details->app_access) ? strtolower(trim($details->app_access)) : 'operation';

    // Generate API token (persistent multi-device token)
    $this->load->helper('api_helper');
    $token = bin2hex(random_bytes(32));
    register_user_api_token($user->user_id, $token, $device_type);

    // Update login + FCM token
    $update_data = [
        'api_token'   => $token,
        'last_login'  => date('Y-m-d H:i:s'),
        'last_ip'     => $this->input->ip_address(),
        'online_time' => 1
    ];

    if (!empty($fcm_token)) {
        $update_data['fcm_token']  = $fcm_token;  // 🎯 Saved as Real Google FCM Token (APA91b...)
        $update_data['device_type'] = $device_type;
    }

    $this->db->where('user_id', $user->user_id);
    $this->db->update('tbl_users', $update_data);

    // Check client_access: default 1 (Yes)
    $client_access = 1;
    if (isset($details->client_access)) {
        $client_access = (int)$details->client_access;
    } elseif (isset($user->client_access)) {
        $client_access = (int)$user->client_access;
    }

    // Operation Permission Matrix flags for BOM 3 Dispatch Mobile Workflow (Steps 2-5; Step 1 is web-only)
    $this->load->helper('permission_helper');
    $bom3_uid      = (int)$user->user_id;
    $bom3_is_admin = ((int)$user->role_id === 1);
    $bom3_step1    = $bom3_is_admin || check_permission('dispatch_bom3', $bom3_uid);
    $bom3_step2    = $bom3_is_admin || check_permission('dispatch_bom3_accept_verify', $bom3_uid);
    $bom3_step3    = $bom3_is_admin || check_permission('dispatch_bom3_field_dispatch', $bom3_uid);
    $bom3_step4    = $bom3_is_admin || check_permission('bom3_report_pendency', $bom3_uid);
    $bom3_step5    = $bom3_is_admin || check_permission('bom3_display_pendency_list', $bom3_uid);

    // Operation Permission Matrix flags for Dispatch Items Mobile Workflow (Steps 1-5)
    $di_step1 = $bom3_is_admin || check_permission('dispatch_item_photos_add_edit', $bom3_uid);
    $di_step2 = $bom3_is_admin || check_permission('dispatch_item_approve_request', $bom3_uid);
    $di_step3 = $bom3_is_admin || check_permission('dispatch_item_field_check', $bom3_uid);
    $di_step4 = $bom3_is_admin || check_permission('dispatch_item_status', $bom3_uid);
    $di_step5 = $bom3_is_admin || check_permission('dispatch_item_query_add', $bom3_uid);

    // Response
    echo json_encode([
        'status'  => true,
        'message' => 'Login successful',
        'token'   => $token,
        'data'    => [
            'user_id'          => $user->user_id,
            'username'         => $user->username,
            'email'            => $user->email,
            'role_id'          => $user->role_id,
            'operation_role_id'=> $user->operation_role_id ?? null,
            'fullname'         => $details->fullname ?? '',
            'employment_id'    => $details->employment_id ?? '',
            'designation_id'   => $details->designations_id ?? '',
            'avatar'           => $details->avatar ?? '',
            'phone'            => $details->phone ?? '',
            'mobile'           => $details->mobile ?? '',
            'reporting_to'     => $details->reporting_to ?? '',
            'regional_manager' => $details->regional_manager ?? '',
            'team_leader'      => $details->team_leader ?? '',
            'app_access'               => $details->app_access ?? '',
            'client_access'            => $client_access,
            'can_view_clients'         => ($client_access === 1),
            'is_team_leader'           => (function_exists('is_team_leader_user') && is_team_leader_user($bom3_uid)),
            'can_view_team_attendance' => ($bom3_is_admin || (function_exists('is_team_leader_user') && is_team_leader_user($bom3_uid))),
            'bom3_permissions' => [
                'is_admin'                   => $bom3_is_admin,
                'step1_upload'               => $bom3_step1,
                'step2_factory_verify'       => $bom3_step2,
                'step3_field_dispatch'       => $bom3_step3,
                'step4_short_material'       => $bom3_step4,
                'step5_short_material_list'  => $bom3_step5,
                'can_resolve_short_material' => ($bom3_is_admin || $bom3_step1 || $bom3_step4),
                'has_any_mobile_step'        => ($bom3_is_admin || $bom3_step2 || $bom3_step3 || $bom3_step4 || $bom3_step5),
            ],
            'dispatch_item_permissions' => [
                'is_admin'            => $bom3_is_admin,
                'step1_photos'        => $di_step1,
                'step2_approve'       => $di_step2,
                'step3_field_check'   => $di_step3,
                'step4_status'        => $di_step4,
                'step5_query'         => $di_step5,
                'has_any_mobile_step' => ($bom3_is_admin || $di_step1 || $di_step2 || $di_step3 || $di_step4 || $di_step5),
            ],
            'tab_permissions' => get_mobile_tab_permissions($bom3_uid),
        ]
    ]);
}

 
 public function mobile_login_old()
{
    header('Content-Type: application/json');

    $json = file_get_contents('php://input');
    $data = json_decode($json, true);

    $username   = $data['username'] ?? '';
    $password   = $data['password'] ?? '';
    $fcm_token  = $data['fcm_token'] ?? ''; // ✅ Added line
	  $device_type  = $data['device_type'] ?? ''; // ✅ Added line

    if (empty($username) || empty($password)) {
        echo json_encode([
            'status'  => false,
            'message' => 'Username and Password required'
        ]);
        return;
    }

    // Validate user (active + not banned)
    $this->db->where('username', $username);
    $this->db->where('activated', 1);
    $this->db->where('banned', 0);
    $user = $this->db->get('tbl_users')->row();

    if (!$user) {
        echo json_encode([
            'status'  => false,
            'message' => 'Invalid username or account not active'
        ]);
        return;
    }

    // Verify password
    $hashed_password = hash('sha512', $password . config_item('encryption_key'));
    if ($user->password !== $hashed_password) {
        echo json_encode([
            'status'  => false,
            'message' => 'Invalid password'
        ]);
        return;
    }

    // Fetch extra details
    $this->db->where('user_id', $user->user_id);
    $details = $this->db->get('tbl_account_details')->row();

    // Generate API token (persistent multi-device token)
    $this->load->helper('api_helper');
    $token = bin2hex(random_bytes(32));
    register_user_api_token($user->user_id, $token, $device_type);

    // Update login + FCM token
    $update_data = [
        'api_token'   => $token,
        'last_login'  => date('Y-m-d H:i:s'),
        'last_ip'     => $this->input->ip_address(),
        'online_time' => 1
    ];

    if (!empty($fcm_token)) {
        $update_data['fcm_token'] = $fcm_token; // ✅ Save FCM token
		  $update_data['device_type'] = $device_type; // ✅ Save device type
    }

    $this->db->where('user_id', $user->user_id);
    $this->db->update('tbl_users', $update_data);

    // Response
    echo json_encode([
        'status'  => true,
        'message' => 'Login successful',
        'token'   => $token,
        'data'    => [
            'user_id'         => $user->user_id,
            'username'        => $user->username,
            'email'           => $user->email,
            'role_id'         => $user->role_id,
            'fullname'        => $details->fullname ?? '',
            'employment_id'   => $details->employment_id ?? '',
            'designation_id'  => $details->designations_id ?? '',
            'avatar'          => $details->avatar ?? '',
            'phone'           => $details->phone ?? '',
            'mobile'          => $details->mobile ?? '',
            'reporting_to'    => $details->reporting_to ?? '',
            'regional_manager'=> $details->regional_manager ?? '',
            'team_leader'     => $details->team_leader ?? ''
        ]
    ]);
}



 
 
public function mobile_logout()
{
    header('Content-Type: application/json');

    // Load helper if not already loaded
    $this->load->helper('api_helper');

    // Validate token from Authorization header
    $user = validate_api_token(); // Will return user object or exit if invalid

    $json = file_get_contents('php://input');
    $raw_data = json_decode($json, true) ?: [];

    $lat = $this->input->get_post('latitude', true) ?: ($raw_data['latitude'] ?? null);
    $lng = $this->input->get_post('longitude', true) ?: ($raw_data['longitude'] ?? null);
    $location = $this->input->get_post('location', true) ?: ($raw_data['location'] ?? null);

    $submitted_token = extract_request_api_token();
    if (!empty($submitted_token)) {
        revoke_api_token($user->user_id, $submitted_token);
    }
    $update_user = [
        'fcm_token'        => NULL,
        'last_logout_time' => date('Y-m-d H:i:s')
    ];
    if (!empty($lat)) {
        $update_user['last_logout_lat'] = $lat;
    }
    if (!empty($lng)) {
        $update_user['last_logout_long'] = $lng;
    }
    if (!empty($location)) {
        $update_user['last_logout_location'] = $location;
    }

    // Clear the API token in DB and save logout lat/long
    $this->db->where('user_id', $user->user_id);
    $this->db->update('tbl_users', $update_user);

    // If coordinates were received, also save them into today's clockout record in tbl_clock & face logs
    if (!empty($lat) && !empty($lng)) {
        $today = date('Y-m-d');
        $today_att = $this->db->where('user_id', $user->user_id)->where('date_in', $today)->get('tbl_attendance')->row();
        if (!empty($today_att)) {
            $last_clock = $this->db->where('attendance_id', $today_att->attendance_id)->order_by('clock_id', 'DESC')->limit(1)->get('tbl_clock')->row();
            if (!empty($last_clock)) {
                $clock_up = [
                    'clockout_latitude'  => $lat,
                    'clockout_longitude' => $lng,
                ];
                if (!empty($location)) {
                    $clock_up['clockout_location'] = $location;
                }
                $this->db->where('clock_id', $last_clock->clock_id)->update('tbl_clock', $clock_up);
            }

            // Also insert into tbl_attendance_face_logs for unified tracking
            $has_logs = $this->db->query("SHOW TABLES LIKE 'tbl_attendance_face_logs'")->num_rows() > 0;
            if ($has_logs) {
                $this->db->insert('tbl_attendance_face_logs', [
                    'attendance_id'        => $today_att->attendance_id,
                    'user_id'              => $user->user_id,
                    'punch_type'           => 'out',
                    'punch_time'           => date('Y-m-d H:i:s'),
                    'lat'                  => $lat,
                    'lng'                  => $lng,
                    'address'              => !empty($location) ? $location : 'App Logout',
                    'is_inside_geofence'   => 1
                ]);
            }
        }
    }

    echo json_encode([
        'status'  => true,
        'message' => 'Logout successful. Location recorded.'
    ]);
}


}
