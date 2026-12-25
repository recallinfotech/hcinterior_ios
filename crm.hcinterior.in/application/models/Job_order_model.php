<?php

if (!defined('BASEPATH'))
    exit('No direct script access allowed');

class Job_order_model extends MY_Model
{
    public $_table_name = 'job_orders';
    public $_order_by = 'job_order_id desc';
    public $_primary_key = 'job_order_id';

    /**
     * Generate base Job Order Number for a client: JO/{Client_Code}/{Sequence}
     */
    public function generate_base_job_order_no($client_id = null)
    {
        $client_code = 'CLIENT';
        if (!empty($client_id)) {
            $client = $this->db->where('client_id', $client_id)->get('tbl_client')->row();
            if (!empty($client)) {
                $client_code = !empty($client->client_sr_id) ? trim($client->client_sr_id) : ('HC' . $client->client_id);
            }
        }

        $prefix = 'JO/' . $client_code . '/';

        // Check all existing job orders for this client
        $orders = array();
        if (!empty($client_id)) {
            $orders = $this->db->where('client_id', $client_id)->get('job_orders')->result();
        } else {
            $this->db->like('job_order_no', $prefix, 'after');
            $orders = $this->db->get('job_orders')->result();
        }

        $max_seq = 0;
        if (!empty($orders)) {
            foreach ($orders as $ord) {
                if (strpos($ord->job_order_no, $prefix) === 0) {
                    $remainder = substr($ord->job_order_no, strlen($prefix));
                    // Extract base integer before any slash or suffix (e.g. 1 from 1/A1)
                    if (preg_match('/^(\d+)/', $remainder, $m)) {
                        $num = intval($m[1]);
                        if ($num > $max_seq) {
                            $max_seq = $num;
                        }
                    }
                }
            }
            if ($max_seq === 0) {
                $max_seq = count($orders);
            }
        }

        $next_seq = $max_seq + 1;
        $candidate = $prefix . $next_seq;

        // Ensure uniqueness
        while ($this->db->where('job_order_no', $candidate)->count_all_results('job_orders') > 0) {
            $next_seq++;
            $candidate = $prefix . $next_seq;
        }

        return $candidate;
    }

    /**
     * Check if a job order for this proposal and vendor already exists.
     * If yes, it is an Additional Job Order and gets suffix /A1, /A2, etc.
     */
    public function check_additional_order_info($proposal_id, $vendor_id, $client_id = null)
    {
        if (empty($proposal_id) || empty($vendor_id)) {
            return array(
                'is_additional' => false,
                'job_order_no' => $this->generate_base_job_order_no($client_id),
                'base_job_order_no' => null,
                'additional_seq' => 0
            );
        }

        // Check existing orders for the same quotation (proposal_id) and same vendor (vendor_id)
        $existing_orders = $this->db->where('proposal_id', $proposal_id)
                                    ->where('vendor_id', $vendor_id)
                                    ->order_by('job_order_id', 'asc')
                                    ->get('job_orders')
                                    ->result();

        if (!empty($existing_orders)) {
            // First order created for this proposal + vendor is the base order
            $first_order = $existing_orders[0];
            $base_no = $first_order->job_order_no;

            // Strip any /A... suffix to isolate the pure base number (e.g. JO/HC101908/3)
            if (preg_match('/^(JO\/[^\/]+\/\d+)/i', $base_no, $m)) {
                $base_no = $m[1];
            } else {
                $base_no = preg_replace('/\/A\d+$/i', '', $base_no);
            }

            // Find max A sequence among existing orders for this base order
            $max_a = 0;
            $a_orders = $this->db->like('job_order_no', $base_no . '/A', 'after')->get('job_orders')->result();
            foreach ($a_orders as $ao) {
                if (preg_match('/\/A(\d+)$/i', $ao->job_order_no, $m)) {
                    $num = intval($m[1]);
                    if ($num > $max_a) {
                        $max_a = $num;
                    }
                }
            }

            foreach ($existing_orders as $eo) {
                if (preg_match('/\/A(\d+)$/i', $eo->job_order_no, $m)) {
                    $num = intval($m[1]);
                    if ($num > $max_a) {
                        $max_a = $num;
                    }
                }
            }

            $next_a = $max_a + 1;
            $candidate = $base_no . '/A' . $next_a;

            while ($this->db->where('job_order_no', $candidate)->count_all_results('job_orders') > 0) {
                $next_a++;
                $candidate = $base_no . '/A' . $next_a;
            }

            return array(
                'is_additional' => true,
                'job_order_no' => $candidate,
                'base_job_order_no' => $base_no,
                'additional_seq' => $next_a,
                'first_order_id' => $first_order->job_order_id,
                'first_order_date' => $first_order->order_date
            );
        }

        return array(
            'is_additional' => false,
            'job_order_no' => $this->generate_base_job_order_no($client_id),
            'base_job_order_no' => null,
            'additional_seq' => 0
        );
    }

    /**
     * Generate Job Order No.
     * If proposal_id and vendor_id match an existing order, generates Additional Job Order (e.g. JO/HC101908/3/A1)
     * Otherwise generates standard sequence (e.g. JO/HC101908/3).
     */
    public function generate_job_order_no($client_id = null, $proposal_id = null, $vendor_id = null)
    {
        if (!empty($proposal_id) && !empty($vendor_id)) {
            $info = $this->check_additional_order_info($proposal_id, $vendor_id, $client_id);
            return $info['job_order_no'];
        }
        return $this->generate_base_job_order_no($client_id);
    }

    public function get_proposal_with_items($proposal_id)
    {
        $proposal = $this->db->where('id', $proposal_id)->get('proposals')->row();
        if (empty($proposal)) {
            return null;
        }

        $client = null;
        if (!empty($proposal->client_id)) {
            $client = $this->db->where('client_id', $proposal->client_id)->get('tbl_client')->row();
        }
        if (empty($client) && !empty($proposal->lead_id)) {
            $client = $this->db->where('leads_id', $proposal->lead_id)->get('tbl_client')->row();
        }

        $this->db->select('pi.*, si.item_name as saved_item_name, si.upload_file, si.jo_price, si.jo_description, si.product_type');
        $this->db->from('proposal_items pi');
        $this->db->join('tbl_saved_items si', 'si.saved_items_id = pi.item_id', 'left');
        $this->db->where('pi.proposal_id', $proposal_id);
        $this->db->order_by('pi.id ASC');
        $items = $this->db->get()->result_array();

        // Batch fetch saved_items by item_name in ONE single query for remaining items (avoid N+1 query lag)
        $need_name_match = [];
        foreach ($items as $it) {
            if (((!isset($it['jo_price']) || floatval($it['jo_price']) == 0) || empty($it['jo_description'])) && !empty($it['item_name'])) {
                $need_name_match[] = trim($it['item_name']);
            }
        }
        $si_name_map = [];
        if (!empty($need_name_match)) {
            $matched_rows = $this->db->where_in('item_name', array_unique($need_name_match))->get('tbl_saved_items')->result();
            foreach ($matched_rows as $mr) {
                $si_name_map[trim($mr->item_name)] = $mr;
            }
        }

        foreach ($items as &$item) {
            $iname = !empty($item['item_name']) ? trim($item['item_name']) : '';
            if (isset($si_name_map[$iname])) {
                $matched_si = $si_name_map[$iname];
                if (!isset($item['jo_price']) || floatval($item['jo_price']) == 0) {
                    $item['jo_price'] = $matched_si->jo_price;
                }
                if (empty($item['jo_description']) && !empty($matched_si->jo_description)) {
                    $item['jo_description'] = $matched_si->jo_description;
                }
                $item['product_type'] = $matched_si->product_type;
                if (empty($item['upload_file']) && !empty($matched_si->upload_file)) {
                    $item['upload_file'] = $matched_si->upload_file;
                }
            }

            if (!empty($item['upload_file'])) {
                $files = json_decode($item['upload_file'], true);
                if (!empty($files) && isset($files[0]['path'])) {
                    $item['image_url'] = base_url($files[0]['path']);
                } else {
                    $item['image_url'] = '';
                }
            } else {
                $item['image_url'] = '';
            }
        }

        // Previous job orders for this proposal
        $this->db->select('joi.proposal_item_id, joi.qty, jo.job_order_no, jo.status, v.vendor_name');
        $this->db->from('job_order_items joi');
        $this->db->join('job_orders jo', 'jo.job_order_id = joi.job_order_id');
        $this->db->join('vendor v', 'v.Id = jo.vendor_id', 'left');
        $this->db->where('joi.proposal_id', $proposal_id);
        $ordered_items_raw = $this->db->get()->result();

        $ordered_map = array();
        foreach ($ordered_items_raw as $o) {
            if (!isset($ordered_map[$o->proposal_item_id])) {
                $ordered_map[$o->proposal_item_id] = array();
            }
            $ordered_map[$o->proposal_item_id][] = $o;
        }

        return array(
            'proposal' => $proposal,
            'client' => $client,
            'items' => $items,
            'ordered_map' => $ordered_map
        );
    }

    public function get_job_order_details($job_order_id)
    {
        $this->db->select('jo.*, v.vendor_name, v.phone as vendor_phone, v.email as vendor_email, v.gst as vendor_gst, v.city as vendor_city, v.address as vendor_address, p.ref_no as proposal_ref_no, p.proposal_date, c.client_id, c.client_sr_id, c.name as client_name, c.site_address, c.site_city, c.site_zipcode, c.address as client_address, c.city as client_city');
        $this->db->from('job_orders jo');
        $this->db->join('vendor v', 'v.Id = jo.vendor_id', 'left');
        $this->db->join('proposals p', 'p.id = jo.proposal_id', 'left');
        $this->db->join('tbl_client c', 'c.client_id = jo.client_id', 'left');
        $this->db->where('jo.job_order_id', $job_order_id);
        $job_order = $this->db->get()->row();

        if (empty($job_order)) {
            return null;
        }

        // Safety fallback for client site address if not directly populated
        if (empty($job_order->site_address)) {
            $cli = null;
            if (!empty($job_order->client_id)) {
                $cli = $this->db->where('client_id', $job_order->client_id)->get('tbl_client')->row();
            }
            if (empty($cli) && !empty($job_order->proposal_id)) {
                $prop = $this->db->where('id', $job_order->proposal_id)->get('proposals')->row();
                if (!empty($prop)) {
                    if (!empty($prop->client_id)) {
                        $cli = $this->db->where('client_id', $prop->client_id)->get('tbl_client')->row();
                    } elseif (!empty($prop->lead_id)) {
                        $cli = $this->db->where('leads_id', $prop->lead_id)->get('tbl_client')->row();
                    }
                }
            }
            if (!empty($cli)) {
                $job_order->site_address = $cli->site_address ?? null;
                $job_order->site_city = $cli->site_city ?? null;
                $job_order->site_zipcode = $cli->site_zipcode ?? null;
                $job_order->client_address = $cli->address ?? null;
                $job_order->client_city = $cli->city ?? null;
                if (empty($job_order->client_name)) {
                    $job_order->client_name = $cli->name ?? null;
                }
                if (empty($job_order->client_sr_id)) {
                    $job_order->client_sr_id = $cli->client_sr_id ?? null;
                }
            }
        }

        $items = $this->db->where('job_order_id', $job_order_id)->order_by('job_order_item_id ASC')->get('job_order_items')->result_array();
        foreach ($items as &$item) {
            if (empty($item['jo_description'])) {
                $matched_si = null;
                if (!empty($item['item_id'])) {
                    $matched_si = $this->db->where('saved_items_id', $item['item_id'])->get('tbl_saved_items')->row();
                }
                if (empty($matched_si) && !empty($item['item_name'])) {
                    $matched_si = $this->db->where('item_name', trim($item['item_name']))->get('tbl_saved_items')->row();
                }
                if (!empty($matched_si) && !empty($matched_si->jo_description)) {
                    $item['jo_description'] = $matched_si->jo_description;
                }
            }
        }
        $job_order->items = $items;

        // Fetch Assigned Team: Project Manager & Supervisor
        $pm_names = [];
        $sup_names = [];
        $target_client_id = !empty($job_order->client_id) ? $job_order->client_id : null;
        if (!empty($target_client_id)) {
            $team_members = $this->db->select('cat.member_profile, ad.fullname')
                ->from('tbl_client_assign_team cat')
                ->join('tbl_account_details ad', 'ad.user_id = cat.user_id', 'inner')
                ->where('cat.client_id', $target_client_id)
                ->group_start()
                    ->where('cat.status IS NULL', null, false)
                    ->or_where('cat.status !=', 'disabled')
                ->group_end()
                ->order_by('cat.id', 'DESC')
                ->get()
                ->result();

            foreach ($team_members as $tm) {
                $prof = trim($tm->member_profile);
                $fname = trim($tm->fullname);
                if (empty($fname)) continue;

                if (in_array(strtolower($prof), ['project manager', 'spm', 'senior project manager']) || stripos($prof, 'project manager') !== false) {
                    if (!in_array($fname, $pm_names)) {
                        $pm_names[] = $fname;
                    }
                }

                if (in_array(strtolower($prof), ['supervisor', 'site supervisor']) || stripos($prof, 'supervisor') !== false) {
                    if (!in_array($fname, $sup_names)) {
                        $sup_names[] = $fname;
                    }
                }
            }
        }
        $job_order->project_manager = !empty($pm_names) ? implode(', ', $pm_names) : '-';
        $job_order->supervisor      = !empty($sup_names) ? implode(', ', $sup_names) : '-';

        return $job_order;
    }

    public function get_latest_proposal_for_client($client_id, $lead_id = null)
    {
        if (empty($client_id) && empty($lead_id)) {
            return null;
        }
        $this->db->from('proposals');
        $this->db->group_start();
        if (!empty($client_id)) {
            $this->db->where('client_id', $client_id);
        }
        if (!empty($lead_id)) {
            $this->db->or_where('lead_id', $lead_id);
        }
        $this->db->group_end();
        $this->db->order_by('id', 'desc');
        $this->db->limit(1);
        return $this->db->get()->row();
    }

    public function is_latest_proposal($proposal_id)
    {
        $proposal = $this->db->where('id', $proposal_id)->get('proposals')->row();
        if (empty($proposal)) {
            return false;
        }
        $latest = $this->get_latest_proposal_for_client($proposal->client_id, $proposal->lead_id);
        if (!empty($latest) && $latest->id != $proposal_id) {
            return $latest;
        }
        return true;
    }
}

