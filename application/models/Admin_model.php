<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Admin_model extends CI_Model {

    public function __construct()
    {
        parent::__construct();
        $this->load->database();
    }

    private function _apply_date_range_filter($column, $start_date = null, $end_date = null, $show_all = false)
    {
        if ($show_all) {
            return;
        }

        if ($start_date) {
            $this->db->where($column . ' >=', $start_date . ' 00:00:00');
        }
        if ($end_date) {
            $next_day = date('Y-m-d', strtotime($end_date . ' +1 day'));
            $this->db->where($column . ' <', $next_day . ' 00:00:00');
        }
    }

    // Dashboard Metrics (supports date range or all data)
    public function get_dashboard_metrics($start_date = null, $end_date = null, $show_all = false)
    {
        if (!$show_all && !$start_date && !$end_date) {
            $today = date('Y-m-d');
            $start_date = $today;
            $end_date = $today;
        }

        // Total In
        $this->_apply_date_range_filter('time_in', $start_date, $end_date, $show_all);
        $this->db->where("(status != 'cancelled' OR status IS NULL)", null, false);
        $total_in = $this->db->count_all_results('parking_transactions');

        // Total Out
        $this->db->where('time_out IS NOT NULL', null, false);
        $this->_apply_date_range_filter('time_out', $start_date, $end_date, $show_all);
        $this->db->where("(status != 'cancelled' OR status IS NULL)", null, false);
        $total_out = $this->db->count_all_results('parking_transactions');

        // Total Currently Inside
        $this->db->where('time_out IS NULL', null, false);
        $this->_apply_date_range_filter('time_in', $start_date, $end_date, $show_all);
        $this->db->where("(status != 'cancelled' OR status IS NULL)", null, false);
        $total_inside = $this->db->count_all_results('parking_transactions');

        // Total Income (collected on entry)
        $this->db->select_sum('total_fare');
        $this->_apply_date_range_filter('time_in', $start_date, $end_date, $show_all);
        $this->db->where("(status != 'cancelled' OR status IS NULL)", null, false);
        $query = $this->db->get('parking_transactions');
        $income_row = $query->row();
        $total_income = $income_row->total_fare ? $income_row->total_fare : 0;

        // Total Cancelled
        $this->_apply_date_range_filter('time_in', $start_date, $end_date, $show_all);
        $this->db->where('status', 'cancelled');
        $total_cancelled = $this->db->count_all_results('parking_transactions');

        return [
            'total_in' => $total_in,
            'total_out' => $total_out,
            'total_inside' => $total_inside,
            'total_income' => $total_income,
            'total_cancelled' => $total_cancelled
        ];
    }

    public function get_overall_metrics()
    {
        $this->db->select_sum('total_fare');
        $this->db->where("(status != 'cancelled' OR status IS NULL)", null, false);
        $query = $this->db->get('parking_transactions');
        $total_income = $query->row()->total_fare ? $query->row()->total_fare : 0;

        $this->db->where("(status != 'cancelled' OR status IS NULL)", null, false);
        $total_in = $this->db->count_all_results('parking_transactions');

        $this->db->where('time_out IS NOT NULL', null, false);
        $this->db->where("(status != 'cancelled' OR status IS NULL)", null, false);
        $total_out = $this->db->count_all_results('parking_transactions');

        $this->db->where('time_out IS NULL', null, false);
        $this->db->where("(status != 'cancelled' OR status IS NULL)", null, false);
        $total_inside = $this->db->count_all_results('parking_transactions');

        return [
            'total_income' => $total_income,
            'total_in' => $total_in,
            'total_out' => $total_out,
            'total_inside' => $total_inside
        ];
    }

    public function get_income_per_user($start_date = null, $end_date = null, $show_all = true, $active_only = false)
    {
        $this->db->select('u.name, u.gate, SUM(p.total_fare) as total_income');
        $this->db->from('parking_transactions p');
        $this->db->join('users u', 'p.operator_id = u.id');
        if ($active_only) {
            $this->db->where('(u.is_active = 1 OR u.is_active IS NULL)', null, false);
        }
        $this->_apply_date_range_filter('p.time_in', $start_date, $end_date, $show_all);
        $this->db->where("(p.status != 'cancelled' OR p.status IS NULL)", null, false);
        $this->db->group_by('u.id, u.name, u.gate');
        $this->db->order_by('SUM(p.total_fare)', 'DESC', FALSE);
        return $this->db->get()->result();
    }

    public function get_total_per_vehicle_type()
    {
        $this->db->select('t.vehicle_type, COUNT(p.id) as total_count');
        $this->db->from('parking_transactions p');
        $this->db->join('tarifs t', 'p.tarif_id = t.id');
        $this->db->where("(p.status != 'cancelled' OR p.status IS NULL)", null, false);
        $this->db->group_by('t.id, t.vehicle_type');
        return $this->db->get()->result();
    }

    public function get_income_per_user_today($start_date = null, $end_date = null, $show_all = false, $active_only = false)
    {
        if (!$show_all && !$start_date && !$end_date) {
            $today = date('Y-m-d');
            $start_date = $today;
            $end_date = $today;
        }
        $this->db->select('u.id, u.name, u.gate, COUNT(p.id) as total_trx, SUM(p.total_fare) as total_income');
        $this->db->from('parking_transactions p');
        $this->db->join('users u', 'p.operator_id = u.id', $active_only ? 'inner' : 'left');
        if ($active_only) {
            $this->db->where('(u.is_active = 1 OR u.is_active IS NULL)', null, false);
        }
        $this->_apply_date_range_filter('p.time_in', $start_date, $end_date, $show_all);
        $this->db->where("(p.status != 'cancelled' OR p.status IS NULL)", null, false);
        $this->db->group_by('u.id, u.name, u.gate');
        $this->db->order_by('SUM(p.total_fare)', 'DESC', FALSE);
        return $this->db->get()->result();
    }

    public function get_vehicle_types_today($start_date = null, $end_date = null, $show_all = false)
    {
        if (!$show_all && !$start_date && !$end_date) {
            $today = date('Y-m-d');
            $start_date = $today;
            $end_date = $today;
        }
        $this->db->select('t.vehicle_type, COUNT(p.id) as total_count, SUM(p.total_fare) as total_income');
        $this->db->from('parking_transactions p');
        $this->db->join('tarifs t', 'p.tarif_id = t.id');
        $this->_apply_date_range_filter('p.time_in', $start_date, $end_date, $show_all);
        $this->db->where("(p.status != 'cancelled' OR p.status IS NULL)", null, false);
        $this->db->group_by('t.id, t.vehicle_type');
        $this->db->order_by('COUNT(p.id)', 'DESC', FALSE);
        return $this->db->get()->result();
    }

    public function get_hourly_traffic_today($start_date = null, $end_date = null, $show_all = false)
    {
        if (!$show_all && !$start_date && !$end_date) {
            $today = date('Y-m-d');
            $start_date = $today;
            $end_date = $today;
        }
        $this->db->select('DATEPART(HOUR, time_in) as hour_in, COUNT(id) as total_in', FALSE);
        $this->db->from('parking_transactions');
        $this->_apply_date_range_filter('time_in', $start_date, $end_date, $show_all);
        $this->db->where("(status != 'cancelled' OR status IS NULL)", null, false);
        $this->db->group_by('DATEPART(HOUR, time_in)', FALSE);
        $this->db->order_by('DATEPART(HOUR, time_in)', 'ASC', FALSE);
        return $this->db->get()->result();
    }

    public function get_recent_transactions($limit = 10, $start_date = null, $end_date = null, $show_all = false)
    {
        $this->db->select('p.id, p.receipt_number, p.plate_number, p.time_in, p.time_out, p.photo_in, p.total_fare, p.status, t.vehicle_type, u.name as operator_name, u.gate as operator_gate');
        $this->db->from('parking_transactions p');
        $this->db->join('tarifs t', 'p.tarif_id = t.id', 'left');
        $this->db->join('users u', 'p.operator_id = u.id', 'left');
        $this->_apply_date_range_filter('p.time_in', $start_date, $end_date, $show_all);
        $this->db->order_by('p.id', 'DESC');
        if ($limit !== null && $limit > 0) {
            $this->db->limit($limit);
        }
        return $this->db->get()->result();
    }

    // Tarifs
    public function get_all_tarifs()
    {
        return $this->db->get('tarifs')->result();
    }

    public function save_tarif($id, $data)
    {
        if ($id) {
            $data['updated_at'] = date('Y-m-d H:i:s');
            $this->db->where('id', $id);
            return $this->db->update('tarifs', $data);
        } else {
            return $this->db->insert('tarifs', $data);
        }
    }

    public function delete_tarif($id)
    {
        $this->db->where('id', $id);
        return $this->db->delete('tarifs');
    }

    // App Headers
    public function get_all_headers()
    {
        $this->db->order_by('id', 'ASC');
        return $this->db->get('app_headers')->result();
    }

    public function get_active_header()
    {
        $query = $this->db->get_where('app_headers', ['is_active' => 1]);
        if ($query->num_rows() > 0) {
            return $query->row()->header_name;
        }
        return 'Parking Mobile'; // fallback
    }

    public function save_header($id, $data)
    {
        if ($id) {
            $this->db->where('id', $id);
            $this->db->update('app_headers', $data);
        } else {
            // If it's the first one, make it active
            if ($this->db->count_all_results('app_headers') == 0) {
                $data['is_active'] = 1;
            }
            $this->db->insert('app_headers', $data);
        }
    }

    public function delete_header($id)
    {
        $this->db->where('id', $id);
        return $this->db->delete('app_headers');
    }

    public function set_active_header($id)
    {
        // Set all to 0
        $this->db->update('app_headers', ['is_active' => 0]);
        // Set selected to 1
        $this->db->where('id', $id);
        $this->db->update('app_headers', ['is_active' => 1]);
    }

    // Vehicles
    public function get_all_vehicles($search = null, $start_date = null, $status = null, $operator_id = null, $end_date = null)
    {
        $this->db->select('parking_transactions.*, tarifs.vehicle_type, users.name as operator_name, users.gate as operator_gate');
        $this->db->from('parking_transactions');
        $this->db->join('tarifs', 'parking_transactions.tarif_id = tarifs.id', 'left');
        $this->db->join('users', 'parking_transactions.operator_id = users.id', 'left');
        
        if ($operator_id) {
            $this->db->where('parking_transactions.operator_id', $operator_id);
        }
        
        if ($search) {
            $this->db->group_start();
            $this->db->like('parking_transactions.receipt_number', $search);
            $this->db->or_like('parking_transactions.plate_number', $search);
            $this->db->group_end();
        }
        if ($start_date || $end_date) {
            $eff_start = $start_date ?: $end_date;
            $eff_end = $end_date ?: $start_date;
            $this->_apply_date_range_filter('parking_transactions.time_in', $eff_start, $eff_end, false);
        }
        if ($status == 'belum_keluar') {
            $this->db->where('parking_transactions.time_out IS NULL', null, false);
            $this->db->where("(parking_transactions.status != 'cancelled' OR parking_transactions.status IS NULL)", null, false);
        } elseif ($status == 'keluar') {
            $this->db->where('parking_transactions.time_out IS NOT NULL', null, false);
            $this->db->where("(parking_transactions.status != 'cancelled' OR parking_transactions.status IS NULL)", null, false);
        } elseif ($status == 'batal') {
            $this->db->where('parking_transactions.status', 'cancelled');
        }
        $this->db->order_by('parking_transactions.id', 'DESC');
        return $this->db->get()->result();
    }

    public function cancel_vehicle($id)
    {
        $data = [
            'status' => 'cancelled',
            'time_out' => date('Y-m-d H:i:s'),
            'total_fare' => 0
        ];
        $this->db->where('id', $id);
        return $this->db->update('parking_transactions', $data);
    }

    public function reactivate_vehicle($id)
    {
        // Get tarif_id to restore flat_fare
        $this->db->select('tarif_id');
        $this->db->where('id', $id);
        $trx = $this->db->get('parking_transactions')->row();
        
        $flat_fare = 0;
        if ($trx && $trx->tarif_id) {
            $tarif = $this->db->get_where('tarifs', ['id' => $trx->tarif_id])->row();
            if ($tarif) {
                $flat_fare = $tarif->flat_fare;
            }
        }

        $data = [
            'status' => 'paid',
            'time_out' => NULL,
            'total_fare' => $flat_fare
        ];
        $this->db->where('id', $id);
        return $this->db->update('parking_transactions', $data);
    }

    public function delete_vehicle($id)
    {
        $trx = $this->db->select('id, photo_in, photo_out')
            ->get_where('parking_transactions', ['id' => $id])
            ->row();

        if (!$trx) {
            return false;
        }

        $this->db->where('id', $id);
        $deleted = $this->db->delete('parking_transactions');

        if ($deleted) {
            foreach (['photo_in', 'photo_out'] as $col) {
                if (!empty($trx->$col)) {
                    $safe_name = basename($trx->$col);
                    $this->db->where($col, $safe_name);
                    $still_used = $this->db->count_all_results('parking_transactions');
                    if ($still_used == 0) {
                        $filepath = FCPATH . 'foto/' . $safe_name;
                        if (is_file($filepath)) {
                            @unlink($filepath);
                        }
                    }
                }
            }
        }

        return $deleted;
    }
    // Users
    public function ensure_user_active_column()
    {
        $this->db->query("IF COL_LENGTH('users', 'is_active') IS NULL BEGIN ALTER TABLE users ADD is_active INT NOT NULL DEFAULT 1; END");
    }

    public function get_all_users()
    {
        return $this->db->get('users')->result();
    }

    public function save_user($id, $data)
    {
        if ($id) {
            $this->db->where('id', $id);
            return $this->db->update('users', $data);
        } else {
            return $this->db->insert('users', $data);
        }
    }

    public function toggle_user_status($id)
    {
        $user = $this->db->get_where('users', ['id' => $id])->row();
        if (!$user) {
            return false;
        }
        $current = isset($user->is_active) ? (int) $user->is_active : 1;
        $new_status = $current === 1 ? 0 : 1;

        $this->db->where('id', $id);
        $this->db->update('users', ['is_active' => $new_status]);
        return $new_status;
    }

    public function delete_user($id)
    {
        $this->db->where('id', $id);
        return $this->db->delete('users');
    }
}
