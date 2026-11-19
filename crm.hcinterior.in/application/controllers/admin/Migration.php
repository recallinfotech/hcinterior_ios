<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Migration extends MY_Controller
{
    // Secret key for direct URL or automated CLI/cron migration without login
    const MIGRATION_SECRET = 'hc_migrate_2026';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('migration_model');
        $this->load->model('admin_model');
        $this->authenticate_migration_access();
    }

    /**
     * Access control: Admin session or valid secret key
     */
    private function authenticate_migration_access()
    {
        $user_type = $this->session->userdata('user_type');
        $token = $this->input->get_post('key');

        // Check if admin is logged in
        if ($user_type == 1) {
            return true;
        }

        // Check secret key
        if (!empty($token) && $token === self::MIGRATION_SECRET) {
            return true;
        }

        // Unauthorized
        if (!$this->session->userdata('user_id')) {
            // Not logged in at all, redirect to admin login
            redirect('login');
        } else {
            show_error('Access Denied: Only administrators can access the database migration tool.', 403);
        }
    }

    /**
     * Migration Dashboard
     * URL: /admin/migration
     */
    public function index()
    {
        $data['title'] = "Database Migration Center";
        $data['all_migrations'] = $this->migration_model->get_all_migration_definitions();
        $data['applied_migrations'] = $this->migration_model->get_applied_migrations();
        $data['secret_key'] = self::MIGRATION_SECRET;
        $data['db_name'] = $this->db->database;

        // Count pending
        $pending_count = 0;
        foreach ($data['all_migrations'] as $k => $m) {
            if (!isset($data['applied_migrations'][$k]) || $data['applied_migrations'][$k]->status !== 'success') {
                $pending_count++;
            }
        }
        $data['pending_count'] = $pending_count;

        // Render in admin layout if logged in, otherwise standalone
        if ($this->session->userdata('user_type') == 1 && $this->input->get('standalone') != 1) {
            $data['subview'] = $this->load->view('admin/migration/index', $data, TRUE);
            $this->load->view('admin/_layout_main', $data);
        } else {
            $this->load->view('admin/migration/standalone', $data);
        }
    }

    /**
     * Run migrations endpoint
     * URL: /admin/migration/run
     */
    public function run()
    {
        $force = ($this->input->get_post('force') == 1);
        $result = $this->migration_model->run_all_migrations($force);

        if ($this->input->is_ajax_request() || $this->input->get('format') === 'json') {
            echo json_encode($result);
            return;
        }

        $data['title'] = "Database Migration Results";
        $data['results'] = $result;
        $data['db_name'] = $this->db->database;
        $data['secret_key'] = self::MIGRATION_SECRET;

        if ($this->session->userdata('user_type') == 1 && $this->input->get('standalone') != 1) {
            $data['subview'] = $this->load->view('admin/migration/results', $data, TRUE);
            $this->load->view('admin/_layout_main', $data);
        } else {
            $this->load->view('admin/migration/standalone_results', $data);
        }
    }

    /**
     * Run custom SQL
     * URL: /admin/migration/execute_sql
     */
    public function execute_sql()
    {
        $sql = $this->input->post('sql_query', false);
        if (empty($sql)) {
            echo json_encode(['status' => 'ERROR', 'message' => 'SQL query cannot be empty.']);
            return;
        }

        $res = $this->migration_model->execute_raw_sql($sql);
        echo json_encode($res);
    }
}
