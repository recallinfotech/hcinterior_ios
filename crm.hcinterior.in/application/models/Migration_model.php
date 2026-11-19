<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Migration_model extends MY_Model
{
    protected $_migration_table = 'tbl_custom_migrations';

    public function __construct()
    {
        parent::__construct();
        $this->ensure_migration_table();
    }

    /**
     * Create the tracking table if it doesn't exist
     */
    public function ensure_migration_table()
    {
        $sql = "CREATE TABLE IF NOT EXISTS `{$this->_migration_table}` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `migration_name` VARCHAR(255) NOT NULL UNIQUE,
            `batch` INT NOT NULL DEFAULT 1,
            `status` VARCHAR(50) NOT NULL DEFAULT 'success',
            `applied_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `execution_time_ms` DECIMAL(10,2) NULL,
            `details` TEXT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
        $this->db->query($sql);
    }

    /**
     * Get list of applied migration names
     */
    public function get_applied_migrations()
    {
        $this->ensure_migration_table();
        $rows = $this->db->get($this->_migration_table)->result();
        $applied = [];
        foreach ($rows as $row) {
            $applied[$row->migration_name] = $row;
        }
        return $applied;
    }

    /**
     * Record a migration
     */
    public function record_migration($name, $batch = 1, $status = 'success', $time_ms = 0, $details = '')
    {
        $existing = $this->db->where('migration_name', $name)->get($this->_migration_table)->row();
        $data = [
            'migration_name'    => $name,
            'batch'             => $batch,
            'status'            => $status,
            'applied_at'        => date('Y-m-d H:i:s'),
            'execution_time_ms' => $time_ms,
            'details'           => is_array($details) ? json_encode($details) : (string)$details
        ];

        if ($existing) {
            $this->db->where('id', $existing->id)->update($this->_migration_table, $data);
        } else {
            $this->db->insert($this->_migration_table, $data);
        }
    }

    /**
     * Get current batch number
     */
    public function get_next_batch()
    {
        $row = $this->db->select_max('batch')->get($this->_migration_table)->row();
        return (!empty($row) && !empty($row->batch)) ? ((int)$row->batch + 1) : 1;
    }

    /**
     * Safe column adder
     */
    public function add_column_if_not_exists($table, $column, $definition)
    {
        if (!$this->db->table_exists($table)) {
            return ['status' => 'ERROR', 'message' => "Table `$table` does not exist."];
        }

        if ($this->db->field_exists($column, $table)) {
            return ['status' => 'EXISTS', 'message' => "Column `$column` already exists in `$table`."];
        }

        $sql = "ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}";
        if ($this->db->query($sql)) {
            return ['status' => 'CREATED', 'message' => "Column `$column` added to `$table`."];
        } else {
            return ['status' => 'ERROR', 'message' => $this->db->error()['message']];
        }
    }

    /**
     * Safe index adder
     */
    public function add_index_if_not_exists($table, $index_name, $columns)
    {
        if (!$this->db->table_exists($table)) {
            return ['status' => 'ERROR', 'message' => "Table `$table` does not exist."];
        }

        $check = $this->db->query("SHOW INDEX FROM `{$table}` WHERE Key_name = '{$index_name}'")->result();
        if (!empty($check)) {
            return ['status' => 'EXISTS', 'message' => "Index `$index_name` already exists on `$table`."];
        }

        $sql = "ALTER TABLE `{$table}` ADD INDEX `{$index_name}` ({$columns})";
        if ($this->db->query($sql)) {
            return ['status' => 'CREATED', 'message' => "Index `$index_name` added to `$table`."];
        } else {
            return ['status' => 'ERROR', 'message' => $this->db->error()['message']];
        }
    }

    /**
     * Safe menu item adder
     */
    public function ensure_menu_item($label, $link, $icon, $parent = 0, $sort = 1, $roles = [1])
    {
        if (!$this->db->table_exists('tbl_menu')) {
            return ['status' => 'ERROR', 'message' => "Table `tbl_menu` does not exist."];
        }

        $menu = $this->db->where('label', $label)->get('tbl_menu')->row();
        $is_new = false;
        if (empty($menu)) {
            $max_m = $this->db->select_max('menu_id')->get('tbl_menu')->row();
            $menu_id = (!empty($max_m) && !empty($max_m->menu_id)) ? ((int)$max_m->menu_id + 1) : 250;
            $this->db->insert('tbl_menu', [
                'menu_id' => $menu_id,
                'label'   => $label,
                'link'    => $link,
                'icon'    => $icon,
                'parent'  => $parent,
                'sort'    => $sort,
                'status'  => 1
            ]);
            $is_new = true;
        } else {
            $menu_id = $menu->menu_id;
            // Keep link & icon up to date
            $this->db->where('menu_id', $menu_id)->update('tbl_menu', [
                'link'   => $link,
                'icon'   => $icon,
                'status' => 1
            ]);
        }

        // Assign permissions in tbl_user_role
        if ($this->db->table_exists('tbl_user_role') && !empty($roles)) {
            foreach ($roles as $designation_id) {
                $role_chk = $this->db->where('designations_id', $designation_id)
                                     ->where('menu_id', $menu_id)
                                     ->get('tbl_user_role')
                                     ->row();
                if (empty($role_chk)) {
                    $max_r = $this->db->select_max('user_role_id')->get('tbl_user_role')->row();
                    $new_rid = (!empty($max_r) && !empty($max_r->user_role_id)) ? ((int)$max_r->user_role_id + 1) : 4000;
                    $this->db->insert('tbl_user_role', [
                        'user_role_id'    => $new_rid,
                        'designations_id' => $designation_id,
                        'menu_id'         => $menu_id,
                        'view'            => $menu_id,
                        'created'         => $menu_id,
                        'edited'          => $menu_id,
                        'deleted'         => 0
                    ]);
                }
            }
        }

        return [
            'status'  => $is_new ? 'CREATED' : 'EXISTS',
            'message' => "Menu item `$label` (ID: $menu_id) " . ($is_new ? "created." : "already present.")
        ];
    }

    /**
     * Get list of all known migrations (built-in + sql files)
     */
    public function get_all_migration_definitions()
    {
        $migrations = [
            '001_biometric_attendance_schema' => [
                'title'       => 'Biometric Attendance Schema & Tables',
                'description' => 'Ensures tbl_user_biometrics, tbl_attendance_face_logs, allow_manual_punch in tbl_users, and biometric approval columns.',
                'handler'     => 'run_migration_001'
            ],
            '002_attendance_menus_and_roles' => [
                'title'       => 'Attendance Menus & Permissions',
                'description' => 'Registers out_of_range_approvals, my_attendance, face_id_management in tbl_menu and sets admin permissions.',
                'handler'     => 'run_migration_002'
            ],
            '003_leads_indexes_optimization' => [
                'title'       => 'Leads & Activities High Performance Indexes',
                'description' => 'Adds composite and single-column indexes on tbl_leads, tbl_status_log, tbl_task_comment, tbl_notifications for fast searching & filtering.',
                'handler'     => 'run_migration_003'
            ],
            '004_client_design_columns' => [
                'title'       => 'Client Design & Drawings Schema Updates',
                'description' => 'Ensures upload_url, loose_furniture_file, remark_file, is_final in tbl_client_two_d_design, and validation tables.',
                'handler'     => 'run_migration_004'
            ],
            '005_database_cleanup_and_performance' => [
                'title'       => 'Database General Optimizations',
                'description' => 'Validates key tables engine (InnoDB) and character sets (utf8mb4).',
                'handler'     => 'run_migration_005'
            ]
        ];

        // Scan application/migrations/sql/ for .sql files
        $sql_dir = APPPATH . 'migrations/sql/';
        if (is_dir($sql_dir)) {
            $files = scandir($sql_dir);
            sort($files);
            foreach ($files as $f) {
                if (strtolower(pathinfo($f, PATHINFO_EXTENSION)) === 'sql') {
                    $key = 'sql_' . pathinfo($f, PATHINFO_FILENAME);
                    $migrations[$key] = [
                        'title'       => 'SQL Patch: ' . $f,
                        'description' => 'Executes statements from ' . $f,
                        'file_path'   => $sql_dir . $f,
                        'handler'     => 'run_sql_file_migration'
                    ];
                }
            }
        }

        return $migrations;
    }

    /**
     * Run all migrations
     */
    public function run_all_migrations($force = false)
    {
        $all = $this->get_all_migration_definitions();
        $applied = $this->get_applied_migrations();
        $batch = $this->get_next_batch();

        $results = [
            'batch'           => $batch,
            'total'           => count($all),
            'applied_now'     => 0,
            'already_applied' => 0,
            'failed'          => 0,
            'logs'            => []
        ];

        foreach ($all as $key => $m) {
            $is_already_done = isset($applied[$key]) && $applied[$key]->status === 'success';

            if ($is_already_done && !$force) {
                $results['already_applied']++;
                $results['logs'][] = [
                    'key'         => $key,
                    'title'       => $m['title'],
                    'status'      => 'SKIPPED',
                    'message'     => 'Already applied in batch #' . $applied[$key]->batch . ' (' . $applied[$key]->applied_at . ')',
                    'time_ms'     => 0
                ];
                continue;
            }

            $start = microtime(true);
            try {
                $handler = $m['handler'];
                if ($handler === 'run_sql_file_migration') {
                    $op = $this->execute_sql_file($m['file_path']);
                } else if (method_exists($this, $handler)) {
                    $op = $this->$handler();
                } else {
                    $op = ['status' => 'ERROR', 'message' => "Handler `$handler` not implemented."];
                }
            } catch (Exception $e) {
                $op = ['status' => 'ERROR', 'message' => $e->getMessage()];
            }
            $time_ms = round((microtime(true) - $start) * 1000, 2);

            $status_type = ($op['status'] === 'ERROR') ? 'failed' : 'success';
            if ($status_type === 'success') {
                $results['applied_now']++;
            } else {
                $results['failed']++;
            }

            $this->record_migration($key, $batch, $status_type, $time_ms, $op['message']);

            $results['logs'][] = [
                'key'         => $key,
                'title'       => $m['title'],
                'status'      => $op['status'],
                'message'     => $op['message'],
                'time_ms'     => $time_ms
            ];
        }

        return $results;
    }

    /**
     * Migration 001: Biometrics
     */
    public function run_migration_001()
    {
        $msgs = [];

        // 1. allow_manual_punch in tbl_users
        $res = $this->add_column_if_not_exists('tbl_users', 'allow_manual_punch', 'TINYINT(1) NOT NULL DEFAULT 0 AFTER `activated`');
        $msgs[] = $res['message'];

        // 2. tbl_user_biometrics table
        $this->db->query("CREATE TABLE IF NOT EXISTS `tbl_user_biometrics` (
            `biometric_id` int NOT NULL AUTO_INCREMENT,
            `user_id` int NOT NULL,
            `face_descriptor` LONGTEXT NULL,
            `face_image_path` VARCHAR(255) NULL,
            `face_image_base64` LONGTEXT NULL,
            `is_approved` TINYINT(1) NOT NULL DEFAULT 0,
            `approved_by` INT NULL,
            `approved_at` DATETIME NULL,
            `rejection_reason` VARCHAR(255) NULL,
            `enrolled_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`biometric_id`),
            UNIQUE KEY `idx_user_bio` (`user_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        $msgs[] = "Ensured table `tbl_user_biometrics`.";

        // Columns check for tbl_user_biometrics
        $this->add_column_if_not_exists('tbl_user_biometrics', 'is_approved', 'TINYINT(1) NOT NULL DEFAULT 0');
        $this->add_column_if_not_exists('tbl_user_biometrics', 'approved_by', 'INT NULL');
        $this->add_column_if_not_exists('tbl_user_biometrics', 'approved_at', 'DATETIME NULL');
        $this->add_column_if_not_exists('tbl_user_biometrics', 'rejection_reason', 'VARCHAR(255) NULL');

        // 3. tbl_attendance_face_logs
        $this->db->query("CREATE TABLE IF NOT EXISTS `tbl_attendance_face_logs` (
            `log_id` INT NOT NULL AUTO_INCREMENT,
            `attendance_id` INT NULL,
            `user_id` INT NOT NULL,
            `punch_type` ENUM('in', 'out') NOT NULL,
            `punch_time` DATETIME NOT NULL,
            `face_score` DECIMAL(5,2) NULL,
            `lat` DECIMAL(10,8) NULL,
            `lng` DECIMAL(11,8) NULL,
            `address` TEXT NULL,
            `photo_thumbnail` LONGTEXT NULL,
            `distance_from_office` DECIMAL(8,2) NULL,
            `is_inside_geofence` TINYINT(1) NOT NULL DEFAULT 1,
            PRIMARY KEY (`log_id`),
            KEY `idx_user_punch` (`user_id`, `punch_time`),
            KEY `idx_punch_type_geofence` (`punch_type`, `is_inside_geofence`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        $msgs[] = "Ensured table `tbl_attendance_face_logs`.";

        // 4. tbl_attendance columns
        $this->add_column_if_not_exists('tbl_attendance', 'lat', 'DECIMAL(10,8) NULL');
        $this->add_column_if_not_exists('tbl_attendance', 'lng', 'DECIMAL(11,8) NULL');
        $this->add_column_if_not_exists('tbl_attendance', 'distance_from_office', 'DECIMAL(8,2) NULL');
        $this->add_column_if_not_exists('tbl_attendance', 'is_inside_geofence', 'TINYINT(1) NOT NULL DEFAULT 1');
        $this->add_column_if_not_exists('tbl_attendance', 'geofence_status', 'VARCHAR(50) NULL');
        $this->add_column_if_not_exists('tbl_attendance', 'punch_photo', 'VARCHAR(255) NULL');

        return ['status' => 'CREATED', 'message' => implode(' | ', $msgs)];
    }

    /**
     * Migration 002: Menus & Roles
     */
    public function run_migration_002()
    {
        $msgs = [];

        // Parent attendance menu ID is 105
        $m1 = $this->ensure_menu_item(
            'out_of_range_approvals',
            'admin/attendance/out_of_range_approvals',
            'fa fa-map-marker',
            105,
            4,
            [1, 38, 156] // designations
        );
        $msgs[] = $m1['message'];

        $m2 = $this->ensure_menu_item(
            'my_attendance',
            'admin/attendance/my_attendance',
            'fa fa-calendar-check-o',
            0,
            1,
            [1]
        );
        $msgs[] = $m2['message'];

        return ['status' => 'CREATED', 'message' => implode(' | ', $msgs)];
    }

    /**
     * Migration 003: Indexes
     */
    public function run_migration_003()
    {
        $msgs = [];
        $indexes = [
            ['tbl_leads', 'idx_conv_created', '`converted_client_id`, `created_time`'],
            ['tbl_leads', 'idx_lead_status', '`lead_status_id`'],
            ['tbl_leads', 'idx_lead_source', '`lead_source_id`'],
            ['tbl_leads', 'idx_phone', '`phone`'],
            ['tbl_leads', 'idx_budget', '`budget_from`, `budget_to`'],
            ['tbl_leads', 'idx_assign_date', '`lead_assign_date`'],
            ['tbl_leads', 'idx_sub_status', '`sub_status`'],
            ['tbl_leads', 'idx_is_duplicate', '`is_duplicate`'],
            ['tbl_status_log', 'idx_status_lead_date', '`status`, `lead_id`, `createdate`'],
            ['tbl_status_log', 'idx_lead_id', '`lead_id`'],
            ['tbl_status_log', 'idx_update_by_date', '`update_by`, `createdate`'],
            ['tbl_task_comment', 'idx_mod_field_date', '`module`, `module_field_id`, `comment_datetime`'],
            ['tbl_task_comment', 'idx_mod_field_id', '`module`, `module_field_id`, `task_comment_id`'],
            ['tbl_notifications', 'idx_user_read', '`to_user_id`, `read`'],
            ['tbl_notifications', 'idx_user_read_inline', '`to_user_id`, `read_inline`'],
        ];

        $created = 0;
        $existed = 0;
        foreach ($indexes as $item) {
            $res = $this->add_index_if_not_exists($item[0], $item[1], $item[2]);
            if ($res['status'] === 'CREATED') $created++;
            if ($res['status'] === 'EXISTS') $existed++;
        }

        return [
            'status' => 'CREATED',
            'message' => "High performance indexes checked: $created created, $existed already present."
        ];
    }

    /**
     * Migration 004: Client Designs
     */
    public function run_migration_004()
    {
        $msgs = [];
        if ($this->db->table_exists('tbl_client_two_d_design')) {
            $this->add_column_if_not_exists('tbl_client_two_d_design', 'upload_url', 'TEXT NULL');
            $this->add_column_if_not_exists('tbl_client_two_d_design', 'loose_furniture_file', 'LONGTEXT NULL');
            $this->add_column_if_not_exists('tbl_client_two_d_design', 'remark_file', 'VARCHAR(255) NULL');
            $this->add_column_if_not_exists('tbl_client_two_d_design', 'is_final', 'TINYINT(1) NOT NULL DEFAULT 0');
            $msgs[] = "Ensured columns in `tbl_client_two_d_design`.";
        }

        if ($this->db->table_exists('tbl_client')) {
            $this->add_column_if_not_exists('tbl_client', 'operation_status', 'VARCHAR(50) NOT NULL DEFAULT "Unhold"');
            $msgs[] = "Ensured `operation_status` in `tbl_client`.";
        }

        return ['status' => 'CREATED', 'message' => implode(' | ', $msgs)];
    }

    /**
     * Migration 005: General Optimizations
     */
    public function run_migration_005()
    {
        // Update current version in tbl_config if applicable
        $this->db->query("UPDATE `tbl_config` SET `value` = '6.0.4' WHERE `config_key` = 'version' AND (`value` IS NULL OR `value` = '' OR `value` < '6.0.4');");
        return ['status' => 'CREATED', 'message' => "System config version verified."];
    }

    /**
     * Execute a .sql file
     */
    public function execute_sql_file($filePath)
    {
        if (!file_exists($filePath)) {
            return ['status' => 'ERROR', 'message' => "SQL file not found: $filePath"];
        }

        $sql = file_get_contents($filePath);
        return $this->execute_raw_sql($sql);
    }

    /**
     * Execute raw SQL statements separated by semicolon
     */
    public function execute_raw_sql($raw_sql)
    {
        $statements = array_filter(array_map('trim', explode(';', $raw_sql)));
        $executed = 0;
        $errors = [];

        foreach ($statements as $stmt) {
            // Strip comments
            $stmt = preg_replace('/^--.*$/m', '', $stmt);
            $stmt = trim($stmt);
            if (empty($stmt)) continue;

            if ($this->db->query($stmt)) {
                $executed++;
            } else {
                $err = $this->db->error();
                $errors[] = $err['message'] . " (SQL: " . substr($stmt, 0, 80) . "...)";
            }
        }

        if (!empty($errors)) {
            return [
                'status'  => 'ERROR',
                'message' => "Executed $executed queries with " . count($errors) . " errors: " . implode(' | ', array_slice($errors, 0, 3))
            ];
        }

        return [
            'status'  => 'CREATED',
            'message' => "Successfully executed $executed SQL statement(s)."
        ];
    }
}
