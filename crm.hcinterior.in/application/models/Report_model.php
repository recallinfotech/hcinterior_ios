<?php

/**
 * Description of Project_Model
 *
 * @author NaYeM
 */
class Report_Model extends MY_Model
{

    public $_table_name;
    public $_order_by;
    public $_primary_key;

    public function get_report_by_date($start_date, $end_date)
    {
        $this->db->select('*');
        $this->db->from('tbl_transactions');
        $this->db->where('date >=', $start_date);
        $this->db->where('date <=', $end_date);
        $query_result = $this->db->get();
        $result = $query_result->result();
        return $result;
    }

    static function total_paid()
    {
        $total = 0;
        $query = "SELECT * FROM tbl_payments WHERE refunded = 'No'";
        $payments = self::$db->query($query)->result();
        foreach ($payments as $p) {
            $amount = $p->amount;
            if ($p->currency != config_item('default_currency')) {
                $amount = Applib::convert_currency($p->currency, $amount);
            }
            $total += $amount;
        }
        return round($total, config_item('currency_decimals'));
    }

    /**
     * Build filtered Closed vs Current BOQ comparison dataset (Admin-only report).
     */
    public function get_boq_comparison_data(array $filters = [])
    {
        $filters = [
            'search'        => trim((string)($filters['search'] ?? '')),
            'change_status' => trim((string)($filters['change_status'] ?? 'with_boq')),
            'region'        => trim((string)($filters['region'] ?? '')),
            'from_date'     => trim((string)($filters['from_date'] ?? '')),
            'to_date'       => trim((string)($filters['to_date'] ?? '')),
            'sort_by'       => trim((string)($filters['sort_by'] ?? 'latest')),
        ];

        $allowed_statuses = ['with_boq', 'increase', 'decrease', 'same', 'all'];
        if (!in_array($filters['change_status'], $allowed_statuses, true)) {
            $filters['change_status'] = 'with_boq';
        }
        $allowed_sorts = ['latest', 'pct_desc', 'pct_asc', 'diff_desc', 'diff_asc', 'current_desc', 'closed_desc'];
        if (!in_array($filters['sort_by'], $allowed_sorts, true)) {
            $filters['sort_by'] = 'latest';
        }

        // Canonical CRM regions list (Faridabad, Gurugram, Noida)
        $regions_list = function_exists('get_crm_canonical_regions')
            ? get_crm_canonical_regions()
            : ['Faridabad', 'Gurugram', 'Noida'];

        // Fetch client base rows
        $this->db->select("
            c.client_id,
            c.client_sr_id,
            c.name,
            c.leads_id,
            c.proposal_id,
            c.freeze_boq_amount,
            c.wd_boq_amount,
            c.date_added,
            c.mobile,
            COALESCE(NULLIF(TRIM(l.region), ''), NULLIF(TRIM(c.lead_region), ''), '-') AS client_region
        ", false)
            ->from('tbl_client c')
            ->join('tbl_leads l', 'l.leads_id = c.leads_id', 'left');

        if (!empty($filters['search'])) {
            $kw = $filters['search'];
            $this->db->group_start();
            $this->db->like('c.name', $kw);
            $this->db->or_like('c.client_sr_id', $kw);
            $this->db->or_like('c.mobile', $kw);
            $this->db->or_like('l.region', $kw);
            $this->db->or_like('c.lead_region', $kw);
            $this->db->group_end();
        }
        if (!empty($filters['region'])) {
            $aliases = function_exists('get_crm_region_sql_aliases')
                ? get_crm_region_sql_aliases($filters['region'])
                : [$filters['region']];
            $escaped_vals = implode(',', array_map(function ($v) {
                return $this->db->escape($v);
            }, $aliases));
            $this->db->where("(
                (TRIM(COALESCE(l.region, '')) != '' AND TRIM(l.region) IN ({$escaped_vals}))
                OR
                (TRIM(COALESCE(l.region, '')) = '' AND TRIM(COALESCE(c.lead_region, '')) IN ({$escaped_vals}))
            )", null, false);
        }
        if (!empty($filters['from_date'])) {
            $this->db->where('DATE(c.date_added) >=', $filters['from_date']);
        }
        if (!empty($filters['to_date'])) {
            $this->db->where('DATE(c.date_added) <=', $filters['to_date']);
        }

        $raw_clients = $this->db->order_by('c.client_id', 'DESC')->get()->result();

        // Batch load conversion & latest proposals (indexed MAX(id) lookup)
        $lead_ids = [];
        $target_prop_ids = [];
        $cid_keys = [];
        foreach ($raw_clients as $rc) {
            $cid_keys[(int)$rc->client_id] = true;
            if ((int)$rc->leads_id > 0) {
                $lead_ids[(int)$rc->leads_id] = true;
            }
            if ((int)$rc->proposal_id > 0) {
                $target_prop_ids[(int)$rc->proposal_id] = true;
            }
        }

        $latest_pid_by_cid = [];
        if (!empty($cid_keys)) {
            foreach (array_chunk(array_keys($cid_keys), 500) as $chunk) {
                $max_cid_rows = $this->db->select('client_id, MAX(id) AS max_id', false)
                    ->where_in('client_id', $chunk)
                    ->group_by('client_id')
                    ->get('proposals')
                    ->result();
                foreach ($max_cid_rows as $mr) {
                    $latest_pid_by_cid[(int)$mr->client_id] = (int)$mr->max_id;
                    $target_prop_ids[(int)$mr->max_id] = true;
                }
            }
        }

        $latest_pid_by_lid = [];
        if (!empty($lead_ids)) {
            foreach (array_chunk(array_keys($lead_ids), 500) as $chunk) {
                $max_lid_rows = $this->db->select('lead_id, MAX(id) AS max_id', false)
                    ->where_in('lead_id', $chunk)
                    ->group_by('lead_id')
                    ->get('proposals')
                    ->result();
                foreach ($max_lid_rows as $mr) {
                    $latest_pid_by_lid[(int)$mr->lead_id] = (int)$mr->max_id;
                    $target_prop_ids[(int)$mr->max_id] = true;
                }
            }
        }

        $proposals_by_id = [];
        if (!empty($target_prop_ids)) {
            foreach (array_chunk(array_keys($target_prop_ids), 500) as $chunk) {
                $p_rows = $this->db->select('id, ref_no, version_no, totalToBePaid, grand_total, proposal_date, updated_at')
                    ->where_in('id', $chunk)
                    ->get('proposals')
                    ->result();
                foreach ($p_rows as $pr) {
                    $proposals_by_id[(int)$pr->id] = $pr;
                }
            }
        }

        $status_counts = [
            'with_boq' => 0,
            'increase' => 0,
            'decrease' => 0,
            'same'     => 0,
            'all'      => 0,
        ];

        $rows = [];
        $kpi = [
            'total_clients'      => 0,
            'increase_count'     => 0,
            'decrease_count'     => 0,
            'same_count'         => 0,
            'total_closed_boq'   => 0.0,
            'total_current_boq'  => 0.0,
            'total_increase_amt' => 0.0,
            'total_decrease_amt' => 0.0,
            'net_diff'           => 0.0,
            'net_pct'            => 0.0,
            'net_ratio'          => 1.0,
        ];

        foreach ($raw_clients as $rc) {
            $cid = (int)$rc->client_id;
            $lid = (int)$rc->leads_id;
            $conv_pid = (int)$rc->proposal_id;

            $closed_boq = (float)preg_replace('/[^0-9.\-]/', '', (string)$rc->freeze_boq_amount);
            $conv_prop  = ($conv_pid > 0 && isset($proposals_by_id[$conv_pid])) ? $proposals_by_id[$conv_pid] : null;
            if ($closed_boq <= 0 && !empty($conv_prop)) {
                $closed_boq = (float)$conv_prop->totalToBePaid;
            }

            $latest_pid_c = isset($latest_pid_by_cid[$cid]) ? $latest_pid_by_cid[$cid] : 0;
            $latest_pid_l = ($lid > 0 && isset($latest_pid_by_lid[$lid])) ? $latest_pid_by_lid[$lid] : 0;
            $latest_pid   = max($latest_pid_c, $latest_pid_l);
            $latest_prop  = ($latest_pid > 0 && isset($proposals_by_id[$latest_pid])) ? $proposals_by_id[$latest_pid] : $conv_prop;

            $current_boq = !empty($latest_prop) ? (float)$latest_prop->totalToBePaid : $closed_boq;
            $has_boq     = ($closed_boq > 0 || $current_boq > 0);

            $diff_amount = $current_boq - $closed_boq;
            if ($closed_boq > 0) {
                $pct_change = ($diff_amount / $closed_boq) * 100.0;
                $ratio      = $current_boq / $closed_boq;
            } elseif ($current_boq > 0) {
                $pct_change = 100.0;
                $ratio      = null;
            } else {
                $pct_change = 0.0;
                $ratio      = 1.0;
            }

            if ($diff_amount > 0.01) {
                $trend = 'increase';
            } elseif ($diff_amount < -0.01) {
                $trend = 'decrease';
            } else {
                $trend = 'same';
            }

            $status_counts['all']++;
            if ($has_boq) {
                $status_counts['with_boq']++;
            }
            if ($trend === 'increase') {
                $status_counts['increase']++;
            } elseif ($trend === 'decrease') {
                $status_counts['decrease']++;
            } elseif ($has_boq) {
                $status_counts['same']++;
            }

            if ($filters['change_status'] === 'with_boq' && !$has_boq) {
                continue;
            } elseif ($filters['change_status'] === 'increase' && $trend !== 'increase') {
                continue;
            } elseif ($filters['change_status'] === 'decrease' && $trend !== 'decrease') {
                continue;
            } elseif ($filters['change_status'] === 'same' && (!$has_boq || $trend !== 'same')) {
                continue;
            }

            $item = (object)[
                'client_id'      => $cid,
                'client_sr_id'   => !empty($rc->client_sr_id) ? $rc->client_sr_id : ('#' . $cid),
                'name'           => !empty($rc->name) ? $rc->name : '-',
                'client_region'  => $rc->client_region ?: '-',
                'date_added'     => $rc->date_added,
                'conv_pid'       => $conv_pid,
                'conv_ref_no'    => !empty($conv_prop->ref_no) ? $conv_prop->ref_no : '',
                'latest_pid'     => $latest_pid,
                'latest_ref_no'  => !empty($latest_prop->ref_no) ? $latest_prop->ref_no : '',
                'latest_version' => !empty($latest_prop->version_no) ? $latest_prop->version_no : '',
                'closed_boq'     => $closed_boq,
                'current_boq'    => $current_boq,
                'diff_amount'    => $diff_amount,
                'pct_change'     => $pct_change,
                'ratio'          => $ratio,
                'trend'          => $trend,
                'has_boq'        => $has_boq,
            ];
            $rows[] = $item;

            $kpi['total_clients']++;
            $kpi['total_closed_boq']  += $closed_boq;
            $kpi['total_current_boq'] += $current_boq;
            if ($trend === 'increase') {
                $kpi['increase_count']++;
                $kpi['total_increase_amt'] += $diff_amount;
            } elseif ($trend === 'decrease') {
                $kpi['decrease_count']++;
                $kpi['total_decrease_amt'] += abs($diff_amount);
            } else {
                $kpi['same_count']++;
            }
        }

        $kpi['net_diff'] = $kpi['total_current_boq'] - $kpi['total_closed_boq'];
        if ($kpi['total_closed_boq'] > 0) {
            $kpi['net_pct']   = ($kpi['net_diff'] / $kpi['total_closed_boq']) * 100.0;
            $kpi['net_ratio'] = $kpi['total_current_boq'] / $kpi['total_closed_boq'];
        }

        if ($filters['sort_by'] !== 'latest') {
            $sort_by = $filters['sort_by'];
            usort($rows, function ($a, $b) use ($sort_by) {
                if ($sort_by === 'pct_desc') {
                    return $b->pct_change <=> $a->pct_change;
                } elseif ($sort_by === 'pct_asc') {
                    return $a->pct_change <=> $b->pct_change;
                } elseif ($sort_by === 'diff_desc') {
                    return $b->diff_amount <=> $a->diff_amount;
                } elseif ($sort_by === 'diff_asc') {
                    return $a->diff_amount <=> $b->diff_amount;
                } elseif ($sort_by === 'current_desc') {
                    return $b->current_boq <=> $a->current_boq;
                } elseif ($sort_by === 'closed_desc') {
                    return $b->closed_boq <=> $a->closed_boq;
                }
                return $b->client_id <=> $a->client_id;
            });
        }

        $desc_parts = [];
        if (!empty($filters['search'])) {
            $desc_parts[] = 'Search: "' . $filters['search'] . '"';
        }
        if (!empty($filters['region'])) {
            $desc_parts[] = 'Region: ' . $filters['region'];
        }
        if (!empty($filters['from_date']) || !empty($filters['to_date'])) {
            $desc_parts[] = 'Converted: ' . ($filters['from_date'] ?: 'Start') . ' to ' . ($filters['to_date'] ?: 'Latest');
        }
        $status_labels = [
            'with_boq' => 'All Clients With BOQ',
            'increase' => 'BOQ Increased Only',
            'decrease' => 'BOQ Decreased Only',
            'same'     => 'Unchanged BOQ Only',
            'all'      => 'All Clients (Including Zero BOQ)',
        ];
        $desc_parts[] = 'Scope: ' . ($status_labels[$filters['change_status']] ?? $filters['change_status']);

        return [
            'rows'          => $rows,
            'filters'       => $filters,
            'regions_list'  => $regions_list,
            'status_counts' => $status_counts,
            'kpi'           => $kpi,
            'filter_desc'   => implode(' | ', $desc_parts),
        ];
    }

    /**
     * Build User-Wise, Team-Wise, Region-Wise, and Client-Wise Converted Clients Report dataset.
     * Supports Admin full view as well as strict Department Head & Regional Manager scoping.
     */
    public function get_client_conversion_report(array $filters = [], array $access_scope = [])
    {
        $filters = [
            'tab'          => trim((string)($filters['tab'] ?? 'user')),
            'search'       => trim((string)($filters['search'] ?? '')),
            'team'         => trim((string)($filters['team'] ?? '')),
            'user_key'     => trim((string)($filters['user_key'] ?? '')),
            'region'       => trim((string)($filters['region'] ?? '')),
            'dept_head_id' => (int)($filters['dept_head_id'] ?? 0),
            'rm_id'        => (int)($filters['rm_id'] ?? 0),
            'from_date'    => trim((string)($filters['from_date'] ?? '')),
            'to_date'      => trim((string)($filters['to_date'] ?? '')),
        ];
        if (!in_array($filters['tab'], ['user', 'team', 'region', 'clients'], true)) {
            $filters['tab'] = 'user';
        }

        // Fail closed when an explicit access scope is supplied without access
        if (!empty($access_scope) && (empty($access_scope['can_access']) || ($access_scope['scope_mode'] ?? '') === 'none')) {
            return [
                'filters'                   => $filters,
                'teams_list'                => [],
                'users_options'             => [],
                'regions_list'              => [],
                'dept_heads_options'        => [],
                'regional_managers_options' => [],
                'users_summary'             => [],
                'teams_summary'             => [],
                'regions_summary'           => [],
                'client_rows'               => [],
                'filter_desc'               => 'Access Denied',
                'kpi'                       => [
                    'total_clients'    => 0,
                    'total_closed_boq' => 0.0,
                    'avg_deal_boq'     => 0.0,
                    'total_advance'    => 0.0,
                    'active_users'     => 0,
                    'active_teams'     => 0,
                    'active_regions'   => 0,
                    'top_user_name'    => '-',
                    'top_user_count'   => 0,
                    'top_team_name'    => '-',
                    'top_team_count'   => 0,
                    'top_region_name'  => '-',
                    'top_region_count' => 0,
                ],
            ];
        }

        // 1. Preload all staff & departments cleanly into memory
        $users_by_id         = [];
        $users_by_name       = [];
        $has_associate_col   = $this->db->field_exists('associate_with', 'tbl_departments');
        $dept_select         = $has_associate_col
            ? 'departments_id, deptname, department_head_id, associate_with'
            : 'departments_id, deptname, department_head_id';
        $dept_rows           = $this->db->select($dept_select)->get('tbl_departments')->result();
        $depts_by_id         = [];
        $depts_meta_by_id    = [];
        $depts_meta_by_name  = [];
        $sales_teams_map     = [];
        $team_aliases        = [];
        foreach ($dept_rows as $dr) {
            $dname = trim((string)$dr->deptname);
            if ($dname === '') {
                continue;
            }
            $did = (int)$dr->departments_id;
            $depts_by_id[$did] = $dname;
            $meta = [
                'departments_id'     => $did,
                'deptname'           => $dname,
                'department_head_id' => (int)($dr->department_head_id ?? 0),
                'associate_with'     => (int)($dr->associate_with ?? 0),
            ];
            $depts_meta_by_id[$did] = $meta;
            $depts_meta_by_name[strtolower($dname)] = $meta;
            $is_sales_associated = $has_associate_col
                ? ((int)($dr->associate_with ?? 0) === 4)
                : (stripos($dname, 'sales') !== false);
            if ($is_sales_associated) {
                $sales_teams_map[$dname] = true;
            }
            $ld = strtolower($dname);
            if (strpos($ld, 'sales') !== false || strpos($ld, 'team') !== false) {
                if (preg_match('/\(([^)]+)\)/', $dname, $m)) {
                    $alias = strtolower(trim($m[1]));
                    if ($alias !== '') {
                        $team_aliases[$alias] = $dname;
                        $parts = preg_split('/\s+/', $alias);
                        if (!empty($parts[0]) && strlen($parts[0]) >= 4) {
                            $team_aliases[$parts[0]] = $dname;
                        }
                    }
                } elseif (preg_match('/:\s*(.+)$/', $dname, $m)) {
                    $alias = strtolower(trim($m[1]));
                    if ($alias !== '') {
                        $team_aliases[$alias] = $dname;
                        $parts = preg_split('/\s+/', $alias);
                        if (!empty($parts[0]) && strlen($parts[0]) >= 4) {
                            $team_aliases[$parts[0]] = $dname;
                        }
                    }
                }
            }
        }
        // Normalize common manager spelling variations (e.g. Amir -> Aamir, Zeeshan Khan -> Zeeshan)
        $known_manager_Aliases = [
            'amir'         => 'aamir',
            'md aamir'     => 'aamir',
            'md. aamir'    => 'aamir',
            'mohd aamir'   => 'aamir',
            'mohd. aamir'  => 'aamir',
            'zeeshan khan' => 'zeeshan',
            'ammar haider' => 'ammar haidar',
            'ammar'        => 'ammar haidar',
        ];
        $dept_head_uids = [];
        foreach ($depts_meta_by_id as $dm) {
            if (!empty($dm['department_head_id'])) {
                $dept_head_uids[(int)$dm['department_head_id']] = true;
            }
        }
        foreach ($known_manager_Aliases as $kFrom => $kTo) {
            if (!isset($team_aliases[$kFrom]) && isset($team_aliases[$kTo])) {
                $team_aliases[$kFrom] = $team_aliases[$kTo];
            }
        }

        $staff_rows = $this->db->select("
            u.user_id,
            u.role_id,
            u.activated,
            TRIM(ad.fullname) AS fullname,
            ad.designations_id,
            ad.team_leader_id,
            ad.reporting_to,
            ad.regional_manager_id,
            COALESCE(g.designations, '') AS designation_name,
            COALESCE(g.departments_id, 0) AS departments_id,
            COALESCE(TRIM(d.deptname), '') AS deptname
        ", false)
            ->from('tbl_users u')
            ->join('tbl_account_details ad', 'ad.user_id = u.user_id', 'left')
            ->join('tbl_designations g', 'g.designations_id = ad.designations_id', 'left')
            ->join('tbl_departments d', 'd.departments_id = g.departments_id', 'left')
            ->get()
            ->result();

        foreach ($staff_rows as $sr) {
            $uid = (int)$sr->user_id;
            $fname = preg_replace('/\s+/', ' ', trim((string)$sr->fullname));
            $sr->fullname = $fname !== '' ? $fname : ('User #' . $uid);
            $users_by_id[$uid] = $sr;
            $lk = strtolower($sr->fullname);
            if ($lk !== '') {
                $users_by_name[$lk][] = $uid;
            }
        }

        // Helper closure: normalize manager/team lookup cleanly
        $resolve_canonical_team = function ($uid, $sm_id, $sm_name) use ($users_by_id, $team_aliases, $dept_head_uids) {
            $sm_id = (int)$sm_id;
            $sm_clean = preg_replace('/\s+/', ' ', trim((string)$sm_name));
            $sm_low = strtolower($sm_clean);

            // 1. If sales_manage_name explicitly matches a canonical Sales team alias and sales_manager_id is not a Dept Head himself, trust the explicit alias first
            if ($sm_low !== '' && isset($team_aliases[$sm_low]) && empty($dept_head_uids[$sm_id])) {
                return $team_aliases[$sm_low];
            }
            // 2. Try explicit Sales Manager ID department
            if ($sm_id > 0 && isset($users_by_id[$sm_id]) && $users_by_id[$sm_id]->deptname !== '') {
                return $users_by_id[$sm_id]->deptname;
            }
            // 3. Try matching Sales Manager Name against canonical department aliases
            if ($sm_low !== '') {
                if (isset($team_aliases[$sm_low])) {
                    return $team_aliases[$sm_low];
                }
                $firstWord = explode(' ', $sm_low)[0] ?? '';
                if ($firstWord !== '' && isset($team_aliases[$firstWord])) {
                    return $team_aliases[$firstWord];
                }
            }
            // 3. Fallback to Sales User's own department (excluding generic CRM Admin unless bulk)
            if ($uid > 0 && isset($users_by_id[$uid]) && $users_by_id[$uid]->deptname !== '') {
                return $users_by_id[$uid]->deptname;
            }
            if ($sm_clean !== '') {
                return 'Team ' . ucwords(strtolower($sm_clean));
            }
            return 'Unassigned / Other';
        };

        // Helper closure: match noisy sales person string cleanly to user_id + canonical name
        $resolve_user_record = function ($sp_name, $act_uid, $sm_id, $lead_perm_json) use ($users_by_id, $users_by_name) {
            $sp_clean = preg_replace('/\s+/', ' ', trim((string)$sp_name));
            $act_uid  = (int)$act_uid;
            $sm_id    = (int)$sm_id;

            // A) Sales person explicitly typed on conversion
            if ($sp_clean !== '') {
                $sp_low = strtolower($sp_clean);
                if (!empty($users_by_name[$sp_low])) {
                    $cands = $users_by_name[$sp_low];
                    $chosen = $cands[0];
                    if (count($cands) > 1 && $sm_id > 0) {
                        foreach ($cands as $c_uid) {
                            if ((int)$users_by_id[$c_uid]->team_leader_id === $sm_id) {
                                $chosen = $c_uid;
                                break;
                            }
                        }
                    }
                    return [(int)$chosen, $users_by_id[$chosen]->fullname];
                }

                // Check activity user if similar spelling (catches typos like Abhishek Katariya, Shubham Shrivastava)
                if ($act_uid > 0 && $act_uid !== 57 && isset($users_by_id[$act_uid])) {
                    $act_low = strtolower($users_by_id[$act_uid]->fullname);
                    $sp_first  = explode(' ', $sp_low)[0] ?? '';
                    $act_first = explode(' ', $act_low)[0] ?? '';
                    if ($sp_first !== '' && ($sp_first === $act_first || levenshtein($sp_first, $act_first) <= 2)) {
                        return [$act_uid, $users_by_id[$act_uid]->fullname];
                    }
                }

                // Scan staff list for safe minor spelling variants (>= 86% similarity on same prefix)
                $best_uid = 0;
                $best_pct = 0.0;
                foreach ($users_by_name as $u_low => $uid_list) {
                    if (substr($u_low, 0, 3) !== substr($sp_low, 0, 3)) {
                        continue;
                    }
                    similar_text($sp_low, $u_low, $pct);
                    if ($pct >= 87.0 && $pct > $best_pct) {
                        $best_pct = $pct;
                        $best_uid = (int)$uid_list[0];
                    } elseif (explode(' ', $sp_low)[0] === $u_low && $sm_id > 0) {
                        foreach ($uid_list as $cand_uid) {
                            if ((int)$users_by_id[$cand_uid]->team_leader_id === $sm_id) {
                                return [(int)$cand_uid, $users_by_id[$cand_uid]->fullname];
                            }
                        }
                    }
                }
                if ($best_uid > 0) {
                    return [$best_uid, $users_by_id[$best_uid]->fullname];
                }

                // Normalize historical ex-employee / unmatched string casing cleanly
                $norm_display = ucwords($sp_low);
                return [0, $norm_display];
            }

            // B) Blank sales_person_name -> use real converting user from tbl_activities
            if ($act_uid > 0 && $act_uid !== 57 && isset($users_by_id[$act_uid])) {
                return [$act_uid, $users_by_id[$act_uid]->fullname];
            }

            // C) Legacy bulk import (user 57) -> inspect assigned sales exec in lead permissions before falling back
            if (!empty($lead_perm_json)) {
                $perm_arr = json_decode((string)$lead_perm_json, true);
                if (is_array($perm_arr)) {
                    $fallback_tl  = 0;
                    $fallback_pre = 0;
                    foreach ($perm_arr as $p_uid_str => $caps) {
                        $p_uid = (int)$p_uid_str;
                        if ($p_uid <= 0 || !isset($users_by_id[$p_uid]) || $p_uid === 57) {
                            continue;
                        }
                        $uobj = $users_by_id[$p_uid];
                        $dept_low = strtolower($uobj->deptname);
                        $desg_low = strtolower($uobj->designation_name);
                        if (strpos($dept_low, 'regional') !== false || strpos($desg_low, 'regional') !== false || (int)$uobj->user_id === 15) {
                            continue;
                        }
                        if (strpos($dept_low, 'pre sales') !== false || strpos($desg_low, 'pre sales') !== false || strpos($desg_low, 'pre-sales') !== false) {
                            if ($fallback_pre === 0) {
                                $fallback_pre = $p_uid;
                            }
                            continue;
                        }
                        if (strpos($dept_low, 'sales') === false && strpos($desg_low, 'bd') === false && strpos($desg_low, 'asm') === false) {
                            continue;
                        }
                        if (strpos($desg_low, 'team leader') !== false) {
                            if ($fallback_tl === 0) {
                                $fallback_tl = $p_uid;
                            }
                            continue;
                        }
                        return [$p_uid, $uobj->fullname];
                    }
                    if ($fallback_tl > 0) {
                        return [$fallback_tl, $users_by_id[$fallback_tl]->fullname];
                    }
                    if ($fallback_pre > 0) {
                        return [$fallback_pre, $users_by_id[$fallback_pre]->fullname];
                    }
                }
            }

            if ($act_uid === 57) {
                return [57, 'Digital Team (Legacy Import)'];
            }
            return [0, 'Unassigned'];
        };

        // 2. Fetch all converted clients with first conversion activity & lead info
        $raw_clients = $this->db->select("
            c.client_id,
            c.client_sr_id,
            c.name,
            c.mobile,
            c.date_added,
            c.freeze_boq_amount,
            c.amount_received,
            c.sales_person_name,
            c.sales_manager_id,
            c.sales_manage_name,
            c.leads_id,
            COALESCE(NULLIF(TRIM(l.region), ''), NULLIF(TRIM(c.lead_region), ''), '-') AS client_region,
            l.permission AS lead_permission,
            a.act_user
        ", false)
            ->from('tbl_client c')
            ->join('tbl_leads l', 'l.leads_id = c.leads_id', 'left')
            ->join("(SELECT module_field_id, SUBSTRING_INDEX(GROUP_CONCAT(user ORDER BY activities_id ASC), ',', 1) AS act_user FROM tbl_activities WHERE activity = 'activity_convert_to_client' GROUP BY module_field_id) a", 'a.module_field_id = c.client_id', 'left')
            ->order_by('c.client_id', 'DESC')
            ->get()
            ->result();

        // Collect all options for dropdown filters before narrowing down
        $rm_registry = function_exists('get_all_regional_managers_by_region')
            ? get_all_regional_managers_by_region()
            : ['by_region' => [], 'by_user' => []];
        $rm_by_region = $rm_registry['by_region'] ?? [];
        $rm_by_user   = $rm_registry['by_user'] ?? [];

        $is_scoped = (($access_scope['scope_mode'] ?? '') === 'scoped');
        $scope_uid = (int)($access_scope['user_id'] ?? 0);
        $scope_is_dept = !empty($access_scope['is_dept_head']);
        $scope_is_rm   = !empty($access_scope['is_regional_manager']);
        $scope_dept_ids = array_map('intval', (array)($access_scope['headed_dept_ids'] ?? []));
        $scope_dept_names_low = array_map(function ($dn) {
            return strtolower(trim((string)$dn));
        }, (array)($access_scope['headed_dept_names'] ?? []));
        $scope_dept_members = array_map('intval', (array)($access_scope['headed_member_ids'] ?? []));
        $scope_rm_regions   = (array)($access_scope['assigned_regions'] ?? []);
        $scope_rm_subs      = array_map('intval', (array)($access_scope['rm_subordinate_ids'] ?? []));

        // If filtering by specific Regional Manager ID (Admin feature)
        $filter_rm_regions = [];
        $filter_rm_subs    = [];
        if ($filters['rm_id'] > 0) {
            if (isset($rm_by_user[$filters['rm_id']])) {
                $filter_rm_regions = $rm_by_user[$filters['rm_id']]['regions'] ?? [];
            } else {
                $rm_acc = $this->db->select('user_region')->where('user_id', $filters['rm_id'])->get('tbl_account_details')->row();
                if (!empty($rm_acc->user_region) && function_exists('get_user_canonical_regions')) {
                    $filter_rm_regions = get_user_canonical_regions($rm_acc->user_region);
                }
            }
            if (empty($filter_rm_regions)) {
                $rm_sub_rows = $this->db->select('user_id')
                    ->group_start()
                        ->where('regional_manager_id', $filters['rm_id'])
                        ->or_where('team_leader_id', $filters['rm_id'])
                        ->or_where('reporting_to', $filters['rm_id'])
                    ->group_end()
                    ->get('tbl_account_details')
                    ->result();
                $filter_rm_subs = array_map(function ($sr) {
                    return (int)$sr->user_id;
                }, $rm_sub_rows);
            }
        }

        // Build Department Head & Regional Manager filter dropdown options
        $dept_heads_options = [];
        foreach ($depts_meta_by_id as $did => $dm) {
            $dh_id = (int)($dm['department_head_id'] ?? 0);
            if ($dh_id <= 0) {
                continue;
            }
            if ($is_scoped && $scope_is_dept && !$scope_is_rm && !in_array($did, $scope_dept_ids, true)) {
                continue;
            }
            $is_sales_dept = ((int)$dm['associate_with'] === 4 || stripos($dm['deptname'], 'sales') !== false);
            if (!$is_sales_dept && !in_array($did, $scope_dept_ids, true)) {
                continue;
            }
            $dh_name = isset($users_by_id[$dh_id]) ? $users_by_id[$dh_id]->fullname : ('User #' . $dh_id);
            if (!isset($dept_heads_options[$dh_id])) {
                $dept_heads_options[$dh_id] = $dh_name . ' (' . $dm['deptname'] . ')';
            } else {
                $dept_heads_options[$dh_id] .= ', ' . $dm['deptname'];
            }
        }
        asort($dept_heads_options, SORT_NATURAL | SORT_FLAG_CASE);

        $regional_managers_options = [];
        foreach ($rm_by_user as $rm_uid => $rm_info) {
            if ($is_scoped && $scope_is_rm && $rm_uid !== $scope_uid) {
                continue;
            }
            $reg_lbl = !empty($rm_info['regions']) ? implode(', ', $rm_info['regions']) : 'Managed Team';
            $regional_managers_options[$rm_uid] = $rm_info['fullname'] . ' (' . $reg_lbl . ')';
        }
        asort($regional_managers_options, SORT_NATURAL | SORT_FLAG_CASE);

        $users_opts        = [];
        $scoped_teams_set  = [];
        $scoped_regs_set   = [];
        $enriched          = [];

        foreach ($raw_clients as $rc) {
            list($uid, $uname) = $resolve_user_record($rc->sales_person_name, $rc->act_user, $rc->sales_manager_id, $rc->lead_permission);
            $team_name = $resolve_canonical_team($uid, $rc->sales_manager_id, $rc->sales_manage_name);
            $user_key  = ($uid > 0) ? ('u_' . $uid) : ('n_' . md5(strtolower($uname)));

            $team_low = strtolower(trim($team_name));
            $dept_id = 0;
            $dept_head_id = 0;
            if (isset($depts_meta_by_name[$team_low])) {
                $dept_id      = (int)$depts_meta_by_name[$team_low]['departments_id'];
                $dept_head_id = (int)$depts_meta_by_name[$team_low]['department_head_id'];
            } elseif ($uid > 0 && !empty($users_by_id[$uid]->departments_id)) {
                $cand_did = (int)$users_by_id[$uid]->departments_id;
                if (isset($depts_meta_by_id[$cand_did])) {
                    $dept_id      = $cand_did;
                    $dept_head_id = (int)$depts_meta_by_id[$cand_did]['department_head_id'];
                }
            }
            $dept_head_name = ($dept_head_id > 0 && isset($users_by_id[$dept_head_id]))
                ? $users_by_id[$dept_head_id]->fullname
                : '-';

            $manager_name = '-';
            if ((int)$rc->sales_manager_id > 0 && isset($users_by_id[(int)$rc->sales_manager_id])) {
                $manager_name = $users_by_id[(int)$rc->sales_manager_id]->fullname;
            } elseif (trim((string)$rc->sales_manage_name) !== '') {
                $manager_name = trim((string)$rc->sales_manage_name);
            } elseif ($dept_head_name !== '-') {
                $manager_name = $dept_head_name;
            } elseif ($uid > 0 && !empty($users_by_id[$uid]->team_leader_id) && isset($users_by_id[(int)$users_by_id[$uid]->team_leader_id])) {
                $manager_name = $users_by_id[(int)$users_by_id[$uid]->team_leader_id]->fullname;
            }

            $designation = ($uid > 0 && !empty($users_by_id[$uid]->designation_name))
                ? $users_by_id[$uid]->designation_name
                : 'Sales / Team Member';

            $closed_boq = (float)preg_replace('/[^0-9.\-]/', '', (string)$rc->freeze_boq_amount);
            $advance    = (float)preg_replace('/[^0-9.\-]/', '', (string)$rc->amount_received);
            $raw_reg = ($rc->client_region && $rc->client_region !== '') ? trim((string)$rc->client_region) : '-';
            $canon_reg = function_exists('normalize_crm_region') ? normalize_crm_region($raw_reg) : '';
            $region_val = ($canon_reg !== '') ? $canon_reg : $raw_reg;

            // Enforce role-based data visibility scope (Department Head & Regional Manager) BEFORE exposing dropdown options or metrics
            if ($is_scoped) {
                $matches_dept = false;
                if ($scope_is_dept) {
                    $matches_dept = (
                        ($dept_id > 0 && in_array($dept_id, $scope_dept_ids, true)) ||
                        in_array($team_low, $scope_dept_names_low, true)
                    );
                    if (!$matches_dept && $dept_id === 0 && $team_name === 'Unassigned / Other') {
                        $matches_dept = (
                            ((int)$rc->sales_manager_id === $scope_uid) ||
                            ($uid > 0 && in_array($uid, $scope_dept_members, true))
                        );
                    }
                }

                $matches_rm = false;
                if ($scope_is_rm) {
                    if (!empty($scope_rm_regions)) {
                        $matches_rm = in_array($region_val, $scope_rm_regions, true);
                    } else {
                        $matches_rm = (
                            ($uid > 0 && in_array($uid, $scope_rm_subs, true)) ||
                            ((int)$rc->sales_manager_id === $scope_uid)
                        );
                    }
                }

                if (!$matches_dept && !$matches_rm) {
                    continue;
                }
            }

            $users_opts[$user_key] = $uname;
            if ($team_name !== '') {
                $scoped_teams_set[$team_name] = true;
            }
            if ($region_val !== '' && $region_val !== '-') {
                $scoped_regs_set[$region_val] = true;
            }

            // Apply UI filters
            if ($filters['from_date'] !== '' && (!empty($rc->date_added) ? substr($rc->date_added, 0, 10) : '') < $filters['from_date']) {
                continue;
            }
            if ($filters['to_date'] !== '' && (!empty($rc->date_added) ? substr($rc->date_added, 0, 10) : '') > $filters['to_date']) {
                continue;
            }
            if ($filters['team'] !== '' && $team_name !== $filters['team']) {
                continue;
            }
            if ($filters['user_key'] !== '' && $user_key !== $filters['user_key']) {
                continue;
            }
            if ($filters['dept_head_id'] > 0) {
                $match_dh = (
                    $dept_head_id === $filters['dept_head_id'] ||
                    (int)$rc->sales_manager_id === $filters['dept_head_id']
                );
                if (!$match_dh) {
                    continue;
                }
            }
            if ($filters['rm_id'] > 0) {
                if (!empty($filter_rm_regions)) {
                    if (!in_array($region_val, $filter_rm_regions, true)) {
                        continue;
                    }
                } elseif (!in_array($uid, $filter_rm_subs, true) && (int)$rc->sales_manager_id !== $filters['rm_id']) {
                    continue;
                }
            }
            if ($filters['region'] !== '') {
                $filter_canon = function_exists('normalize_crm_region') ? normalize_crm_region($filters['region']) : $filters['region'];
                if ($region_val !== $filter_canon && strcasecmp($region_val, $filters['region']) !== 0) {
                    continue;
                }
            }
            if ($filters['search'] !== '') {
                $hay = strtolower(
                    ($rc->client_sr_id ?? '') . ' ' .
                    ($rc->name ?? '') . ' ' .
                    ($rc->mobile ?? '') . ' ' .
                    $region_val . ' ' .
                    $uname . ' ' .
                    $team_name . ' ' .
                    $dept_head_name . ' ' .
                    $manager_name
                );
                if (strpos($hay, strtolower($filters['search'])) === false) {
                    continue;
                }
            }

            $enriched[] = (object)[
                'client_id'      => (int)$rc->client_id,
                'client_sr_id'   => !empty($rc->client_sr_id) ? $rc->client_sr_id : ('#' . $rc->client_id),
                'client_name'    => !empty($rc->name) ? trim((string)$rc->name) : '-',
                'mobile'         => (string)($rc->mobile ?? ''),
                'region'         => $region_val,
                'date_added'     => (string)($rc->date_added ?? ''),
                'user_key'       => $user_key,
                'user_id'        => $uid,
                'user_name'      => $uname,
                'designation'    => $designation,
                'departments_id' => $dept_id,
                'dept_head_id'   => $dept_head_id,
                'dept_head_name' => $dept_head_name,
                'team_name'      => $team_name,
                'manager_name'   => $manager_name,
                'closed_boq'     => $closed_boq,
                'advance'        => $advance,
            ];
        }

        if ($is_scoped) {
            if ($scope_is_dept && !$scope_is_rm) {
                $teams_list = [];
                foreach ($access_scope['headed_dept_names'] ?? [] as $hd_name) {
                    if ($hd_name !== '') {
                        $teams_list[] = $hd_name;
                    }
                }
                $teams_list = array_values(array_unique($teams_list));
            } else {
                if ($scope_is_dept) {
                    foreach ($access_scope['headed_dept_names'] ?? [] as $hd_name) {
                        if ($hd_name !== '' && !($scope_is_rm && stripos($hd_name, 'admistrator sales') !== false)) {
                            $scoped_teams_set[$hd_name] = true;
                        }
                    }
                }
                $teams_list = array_keys($scoped_teams_set);
            }
            $regions_list = ($scope_is_rm && !empty($scope_rm_regions))
                ? array_values($scope_rm_regions)
                : array_keys($scoped_regs_set);
        } else {
            $teams_list = array_keys($sales_teams_map);
            $regions_list = function_exists('get_crm_canonical_regions')
                ? get_crm_canonical_regions()
                : ['Faridabad', 'Gurugram', 'Noida'];
        }
        sort($teams_list, SORT_NATURAL | SORT_FLAG_CASE);
        sort($regions_list, SORT_NATURAL | SORT_FLAG_CASE);
        asort($users_opts, SORT_NATURAL | SORT_FLAG_CASE);

        $total_clients    = count($enriched);
        $total_closed_boq = 0.0;
        $total_advance    = 0.0;
        $users_agg        = [];
        $teams_agg        = [];
        $regions_agg      = [];

        foreach ($enriched as $row) {
            $total_closed_boq += $row->closed_boq;
            $total_advance    += $row->advance;

            // Aggregate User-Wise
            if (!isset($users_agg[$row->user_key])) {
                $users_agg[$row->user_key] = (object)[
                    'user_key'            => $row->user_key,
                    'user_id'             => $row->user_id,
                    'user_name'           => $row->user_name,
                    'designation'         => $row->designation,
                    'team_name'           => $row->team_name,
                    'dept_head_name'      => $row->dept_head_name,
                    'manager_name'        => $row->manager_name,
                    'clients_converted'   => 0,
                    'share_pct'           => 0.0,
                    'total_closed_boq'    => 0.0,
                    'avg_boq'             => 0.0,
                    'total_advance'       => 0.0,
                    'latest_converted_at' => $row->date_added,
                    'team_counts'         => [],
                    'clients'             => [],
                ];
            }
            $ua = $users_agg[$row->user_key];
            $ua->clients_converted++;
            $ua->total_closed_boq += $row->closed_boq;
            $ua->total_advance    += $row->advance;
            $ua->team_counts[$row->team_name] = ($ua->team_counts[$row->team_name] ?? 0) + 1;
            if (!empty($row->date_added) && (empty($ua->latest_converted_at) || $row->date_added > $ua->latest_converted_at)) {
                $ua->latest_converted_at = $row->date_added;
            }
            $ua->clients[] = $row;

            // Aggregate Team-Wise
            if (!isset($teams_agg[$row->team_name])) {
                $teams_agg[$row->team_name] = (object)[
                    'team_name'           => $row->team_name,
                    'departments_id'      => $row->departments_id,
                    'dept_head_id'        => $row->dept_head_id,
                    'dept_head_name'      => $row->dept_head_name,
                    'manager_name'        => $row->manager_name !== '-' ? $row->manager_name : '',
                    'clients_converted'   => 0,
                    'share_pct'           => 0.0,
                    'total_closed_boq'    => 0.0,
                    'avg_boq'             => 0.0,
                    'total_advance'       => 0.0,
                    'active_members'      => 0,
                    'top_user_name'       => '-',
                    'top_user_count'      => 0,
                    'members_map'         => [],
                    'clients'             => [],
                ];
            }
            $ta = $teams_agg[$row->team_name];
            $ta->clients_converted++;
            $ta->total_closed_boq += $row->closed_boq;
            $ta->total_advance    += $row->advance;
            if ($ta->manager_name === '' && $row->manager_name !== '-') {
                $ta->manager_name = $row->manager_name;
            }
            if (!isset($ta->members_map[$row->user_key])) {
                $ta->members_map[$row->user_key] = [
                    'user_key'   => $row->user_key,
                    'user_name'  => $row->user_name,
                    'count'      => 0,
                    'closed_boq' => 0.0,
                    'advance'    => 0.0,
                ];
            }
            $ta->members_map[$row->user_key]['count']++;
            $ta->members_map[$row->user_key]['closed_boq'] += $row->closed_boq;
            $ta->members_map[$row->user_key]['advance']    += $row->advance;
            $ta->clients[] = $row;

            // Aggregate Region-Wise
            $reg_key = ($row->region !== '' && $row->region !== '-') ? $row->region : 'Unassigned / Other';
            if (!isset($regions_agg[$reg_key])) {
                $rm_names_arr = $rm_by_region[$reg_key] ?? [];
                $regions_agg[$reg_key] = (object)[
                    'region_name'       => $reg_key,
                    'regional_managers' => !empty($rm_names_arr) ? implode(', ', array_values($rm_names_arr)) : '-',
                    'clients_converted' => 0,
                    'share_pct'         => 0.0,
                    'total_closed_boq'  => 0.0,
                    'avg_boq'           => 0.0,
                    'total_advance'     => 0.0,
                    'active_teams'      => 0,
                    'active_users'      => 0,
                    'top_team_name'     => '-',
                    'top_team_count'    => 0,
                    'top_user_name'     => '-',
                    'top_user_count'    => 0,
                    'teams_map'         => [],
                    'users_map'         => [],
                    'clients'           => [],
                ];
            }
            $ra = $regions_agg[$reg_key];
            $ra->clients_converted++;
            $ra->total_closed_boq += $row->closed_boq;
            $ra->total_advance    += $row->advance;
            if (!isset($ra->teams_map[$row->team_name])) {
                $ra->teams_map[$row->team_name] = [
                    'team_name'      => $row->team_name,
                    'dept_head_name' => $row->dept_head_name,
                    'count'          => 0,
                    'closed_boq'     => 0.0,
                    'advance'        => 0.0,
                ];
            }
            $ra->teams_map[$row->team_name]['count']++;
            $ra->teams_map[$row->team_name]['closed_boq'] += $row->closed_boq;
            $ra->teams_map[$row->team_name]['advance']    += $row->advance;
            if (!isset($ra->users_map[$row->user_key])) {
                $ra->users_map[$row->user_key] = [
                    'user_name' => $row->user_name,
                    'count'     => 0,
                ];
            }
            $ra->users_map[$row->user_key]['count']++;
            $ra->clients[] = $row;
        }

        // Finalize metrics & sort Users descending by clients_converted
        $users_summary = array_values($users_agg);
        foreach ($users_summary as $ua) {
            if (!empty($ua->team_counts)) {
                arsort($ua->team_counts);
                $ua->team_name = (string)array_key_first($ua->team_counts);
            }
            $ua->share_pct = $total_clients > 0 ? ($ua->clients_converted / $total_clients) * 100.0 : 0.0;
            $ua->avg_boq   = $ua->clients_converted > 0 ? ($ua->total_closed_boq / $ua->clients_converted) : 0.0;
        }
        usort($users_summary, function ($a, $b) {
            if ($b->clients_converted !== $a->clients_converted) {
                return $b->clients_converted <=> $a->clients_converted;
            }
            return $b->total_closed_boq <=> $a->total_closed_boq;
        });

        // Finalize metrics & sort Teams descending by clients_converted
        $teams_summary = array_values($teams_agg);
        foreach ($teams_summary as $ta) {
            $members = array_values($ta->members_map);
            usort($members, function ($a, $b) {
                if ($b['count'] !== $a['count']) {
                    return $b['count'] <=> $a['count'];
                }
                return $b['closed_boq'] <=> $a['closed_boq'];
            });
            $ta->members        = $members;
            $ta->active_members = count($members);
            $ta->top_user_name  = !empty($members[0]['user_name']) ? $members[0]['user_name'] : '-';
            $ta->top_user_count = !empty($members[0]['count']) ? (int)$members[0]['count'] : 0;
            $ta->share_pct      = $total_clients > 0 ? ($ta->clients_converted / $total_clients) * 100.0 : 0.0;
            $ta->avg_boq        = $ta->clients_converted > 0 ? ($ta->total_closed_boq / $ta->clients_converted) : 0.0;
            if ($ta->manager_name === '') {
                $ta->manager_name = $ta->dept_head_name !== '' ? $ta->dept_head_name : '-';
            }
            unset($ta->members_map);
        }
        usort($teams_summary, function ($a, $b) {
            if ($b->clients_converted !== $a->clients_converted) {
                return $b->clients_converted <=> $a->clients_converted;
            }
            return $b->total_closed_boq <=> $a->total_closed_boq;
        });

        // Finalize metrics & sort Regions descending by clients_converted
        $regions_summary = array_values($regions_agg);
        foreach ($regions_summary as $ra) {
            $r_teams = array_values($ra->teams_map);
            usort($r_teams, function ($a, $b) {
                if ($b['count'] !== $a['count']) {
                    return $b['count'] <=> $a['count'];
                }
                return $b['closed_boq'] <=> $a['closed_boq'];
            });
            $r_users = array_values($ra->users_map);
            usort($r_users, function ($a, $b) {
                return $b['count'] <=> $a['count'];
            });
            $ra->teams          = $r_teams;
            $ra->active_teams   = count($r_teams);
            $ra->active_users   = count($r_users);
            $ra->top_team_name  = !empty($r_teams[0]['team_name']) ? $r_teams[0]['team_name'] : '-';
            $ra->top_team_count = !empty($r_teams[0]['count']) ? (int)$r_teams[0]['count'] : 0;
            $ra->top_user_name  = !empty($r_users[0]['user_name']) ? $r_users[0]['user_name'] : '-';
            $ra->top_user_count = !empty($r_users[0]['count']) ? (int)$r_users[0]['count'] : 0;
            $ra->share_pct      = $total_clients > 0 ? ($ra->clients_converted / $total_clients) * 100.0 : 0.0;
            $ra->avg_boq        = $ra->clients_converted > 0 ? ($ra->total_closed_boq / $ra->clients_converted) : 0.0;
            unset($ra->teams_map, $ra->users_map);
        }
        usort($regions_summary, function ($a, $b) {
            if ($b->clients_converted !== $a->clients_converted) {
                return $b->clients_converted <=> $a->clients_converted;
            }
            return $b->total_closed_boq <=> $a->total_closed_boq;
        });

        $desc_parts = [];
        if ($is_scoped && !empty($access_scope['scope_label'])) {
            $desc_parts[] = strip_tags((string)$access_scope['scope_label']);
        }
        if ($filters['from_date'] !== '' || $filters['to_date'] !== '') {
            $desc_parts[] = 'Period: ' . ($filters['from_date'] ?: 'Start') . ' to ' . ($filters['to_date'] ?: 'Latest');
        }
        if ($filters['dept_head_id'] > 0 && isset($dept_heads_options[$filters['dept_head_id']])) {
            $desc_parts[] = 'Dept Head: ' . $dept_heads_options[$filters['dept_head_id']];
        }
        if ($filters['rm_id'] > 0 && isset($regional_managers_options[$filters['rm_id']])) {
            $desc_parts[] = 'Regional Manager: ' . $regional_managers_options[$filters['rm_id']];
        }
        if ($filters['team'] !== '') {
            $desc_parts[] = 'Team: ' . $filters['team'];
        }
        if ($filters['user_key'] !== '' && isset($users_opts[$filters['user_key']])) {
            $desc_parts[] = 'User: ' . $users_opts[$filters['user_key']];
        }
        if ($filters['region'] !== '') {
            $desc_parts[] = 'Region: ' . $filters['region'];
        }
        if ($filters['search'] !== '') {
            $desc_parts[] = 'Search: "' . $filters['search'] . '"';
        }
        if (empty($desc_parts)) {
            $desc_parts[] = 'All Converted Clients';
        }

        $top_user   = !empty($users_summary[0]) ? $users_summary[0] : null;
        $top_team   = !empty($teams_summary[0]) ? $teams_summary[0] : null;
        $top_region = !empty($regions_summary[0]) ? $regions_summary[0] : null;

        return [
            'filters'                   => $filters,
            'teams_list'                => $teams_list,
            'users_options'             => $users_opts,
            'regions_list'              => $regions_list,
            'dept_heads_options'        => $dept_heads_options,
            'regional_managers_options' => $regional_managers_options,
            'users_summary'             => $users_summary,
            'teams_summary'             => $teams_summary,
            'regions_summary'           => $regions_summary,
            'client_rows'               => $enriched,
            'filter_desc'               => implode(' | ', $desc_parts),
            'kpi'                       => [
                'total_clients'    => $total_clients,
                'total_closed_boq' => $total_closed_boq,
                'avg_deal_boq'     => $total_clients > 0 ? ($total_closed_boq / $total_clients) : 0.0,
                'total_advance'    => $total_advance,
                'active_users'     => count($users_summary),
                'active_teams'     => count($teams_summary),
                'active_regions'   => count($regions_summary),
                'top_user_name'    => $top_user ? $top_user->user_name : '-',
                'top_user_count'   => $top_user ? (int)$top_user->clients_converted : 0,
                'top_team_name'    => $top_team ? $top_team->team_name : '-',
                'top_team_count'   => $top_team ? (int)$top_team->clients_converted : 0,
                'top_region_name'  => $top_region ? $top_region->region_name : '-',
                'top_region_count' => $top_region ? (int)$top_region->clients_converted : 0,
            ],
        ];
    }

}
