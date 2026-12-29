<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Admin extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Admin_model');
        $this->load->library('session');
        $this->load->helper('url');
        
        // Set local timezone
        date_default_timezone_set('Asia/Jakarta');
        
        if(!$this->session->userdata('logged_in')) {
            redirect('auth/login');
        }

        if($this->session->userdata('role') !== 'admin') {
            $this->session->set_flashdata('error', 'Akses ditolak! Anda bukan Admin.');
            redirect('dashboard');
        }
    }

    // 1. Dashboard Monitoring
    public function index()
    {
        $filter = $this->_parse_date_filter();
        $data = $this->_get_monitoring_payload($filter['start_date'], $filter['end_date'], $filter['show_all']);
        $data['show_navbar'] = true;
        $data['active_menu'] = 'dashboard';
        $data['user_name'] = $this->session->userdata('name');
        $data['start_date'] = $filter['start_date'];
        $data['end_date'] = $filter['end_date'];
        $data['show_all'] = $filter['show_all'];
        $data['period_label'] = $filter['period_label'];

        $this->load->view('layout/header', $data);
        $this->load->view('admin/dashboard', $data);
        $this->load->view('layout/footer');
    }

    // Live JSON endpoint for Dashboard Monitoring auto-refresh
    public function monitoring_data()
    {
        $filter = $this->_parse_date_filter();
        $payload = $this->_get_monitoring_payload($filter['start_date'], $filter['end_date'], $filter['show_all']);
        $recent = [];
        foreach ($payload['recent_transactions'] as $trx) {
            $has_photo = !empty($trx->photo_in) && file_exists(FCPATH . 'foto/' . $trx->photo_in);
            $recent[] = [
                'id' => (int) $trx->id,
                'receipt_number' => $trx->receipt_number,
                'plate_number' => $trx->plate_number,
                'vehicle_type' => $trx->vehicle_type ?: '-',
                'operator_name' => $trx->operator_name ?: 'Sistem',
                'operator_gate' => $trx->operator_gate ?: '-',
                'time_in' => $trx->time_in ? date('H:i:s', strtotime($trx->time_in)) : '-',
                'date_in' => $trx->time_in ? date('d M Y', strtotime($trx->time_in)) : '-',
                'time_out' => $trx->time_out ? date('H:i:s', strtotime($trx->time_out)) : null,
                'total_fare' => (float) ($trx->total_fare ?: 0),
                'status' => $trx->status,
                'photo_url' => $has_photo ? base_url('foto/' . $trx->photo_in) : ''
            ];
        }

        $payload['recent_transactions'] = $recent;
        $payload['server_time'] = date('H:i:s');
        $payload['server_date'] = date('d M Y');
        $payload['period_label'] = $filter['period_label'];
        $payload['start_date'] = $filter['start_date'];
        $payload['end_date'] = $filter['end_date'];
        $payload['show_all'] = $filter['show_all'];

        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode($payload));
    }

    private function _parse_date_filter()
    {
        $today = date('Y-m-d');
        $show_all = ($this->input->get('all') === '1');
        $raw_start = trim((string) $this->input->get('start_date'));
        $raw_end = trim((string) $this->input->get('end_date'));

        $valid_date = function($val) {
            return (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $val);
        };

        $start_date = $valid_date($raw_start) ? $raw_start : '';
        $end_date = $valid_date($raw_end) ? $raw_end : '';

        if ($show_all) {
            $start_date = '';
            $end_date = '';
            $period_label = 'Semua Data';
        } else {
            if ($start_date === '' && $end_date === '') {
                // Default to today
                $start_date = $today;
                $end_date = $today;
            } elseif ($start_date !== '' && $end_date === '') {
                $end_date = $start_date;
            } elseif ($start_date === '' && $end_date !== '') {
                $start_date = $end_date;
            }

            if ($start_date > $end_date) {
                $tmp = $start_date;
                $start_date = $end_date;
                $end_date = $tmp;
            }

            if ($start_date === $today && $end_date === $today) {
                $period_label = 'Hari Ini (' . date('d M Y', strtotime($today)) . ')';
            } elseif ($start_date === $end_date) {
                $period_label = date('d M Y', strtotime($start_date));
            } else {
                $period_label = date('d M Y', strtotime($start_date)) . ' - ' . date('d M Y', strtotime($end_date));
            }
        }

        return [
            'start_date' => $start_date,
            'end_date' => $end_date,
            'show_all' => $show_all,
            'period_label' => $period_label
        ];
    }

    private function _get_monitoring_payload($start_date = null, $end_date = null, $show_all = false)
    {
        $this->Admin_model->ensure_user_active_column();

        return [
            'metrics' => $this->Admin_model->get_dashboard_metrics($start_date, $end_date, $show_all),
            'overall_metrics' => $this->Admin_model->get_overall_metrics(),
            'income_per_user' => $this->Admin_model->get_income_per_user($start_date, $end_date, $show_all, true),
            'income_per_user_today' => $this->Admin_model->get_income_per_user_today($start_date, $end_date, $show_all, true),
            'vehicle_types' => $this->Admin_model->get_total_per_vehicle_type(),
            'vehicle_types_today' => $this->Admin_model->get_vehicle_types_today($start_date, $end_date, $show_all),
            'hourly_traffic' => $this->Admin_model->get_hourly_traffic_today($start_date, $end_date, $show_all),
            'recent_transactions' => $this->Admin_model->get_recent_transactions(null, $start_date, $end_date, $show_all)
        ];
    }

    // 2. Master Tarif
    public function tarif()
    {
        $data['show_navbar'] = true;
        $data['active_menu'] = 'tarif';
        $data['tarifs'] = $this->Admin_model->get_all_tarifs();

        $this->load->view('layout/header', $data);
        $this->load->view('admin/tarif', $data);
        $this->load->view('layout/footer');
    }

    public function save_tarif()
    {
        $id = $this->input->post('id');
        $data = [
            'vehicle_type' => $this->input->post('vehicle_type'),
            'mode' => $this->input->post('mode'),
            'flat_fare' => $this->input->post('flat_fare'),
            'hourly_fare' => $this->input->post('hourly_fare')
        ];

        $this->Admin_model->save_tarif($id, $data);
        $this->session->set_flashdata('success', 'Tarif berhasil disimpan!');
        redirect('admin/tarif');
    }

    public function delete_tarif($id)
    {
        $this->Admin_model->delete_tarif($id);
        $this->session->set_flashdata('success', 'Tarif berhasil dihapus!');
        redirect('admin/tarif');
    }

    // 3. List Vehicle (Dashboard Monitoring Kendaraan)
    public function vehicles()
    {
        $this->Admin_model->ensure_user_active_column();
        $search = trim((string) $this->input->get('search'));
        $raw_date = trim((string) $this->input->get('date'));
        $raw_start = trim((string) $this->input->get('start_date'));
        $raw_end = trim((string) $this->input->get('end_date'));
        $status = $this->input->get('status');
        $operator_id = $this->input->get('operator_id');

        $valid_date = function($val) {
            return (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $val);
        };

        $start_date = $valid_date($raw_start) ? $raw_start : ($valid_date($raw_date) ? $raw_date : '');
        $end_date = $valid_date($raw_end) ? $raw_end : ($valid_date($raw_date) ? $raw_date : '');

        if ($start_date !== '' && $end_date !== '' && $start_date > $end_date) {
            $tmp = $start_date;
            $start_date = $end_date;
            $end_date = $tmp;
        }

        $transactions = $this->Admin_model->get_all_vehicles($search, $start_date ?: null, $status, $operator_id, $end_date ?: null);

        // Compute monitoring KPI summary from filtered dataset (0 extra queries)
        $summary = [
            'total_in' => 0,
            'total_out' => 0,
            'total_inside' => 0,
            'total_cancelled' => 0,
            'total_income' => 0
        ];
        foreach ($transactions as $trx) {
            if (isset($trx->status) && $trx->status === 'cancelled') {
                $summary['total_cancelled']++;
                continue;
            }
            $summary['total_in']++;
            $summary['total_income'] += (float) ($trx->total_fare ?: 0);
            if ($trx->time_out) {
                $summary['total_out']++;
            } else {
                $summary['total_inside']++;
            }
        }

        $data['show_navbar'] = true;
        $data['active_menu'] = 'vehicles';
        $data['user_name'] = $this->session->userdata('name');
        $data['search'] = $search;
        $data['start_date'] = $start_date;
        $data['end_date'] = $end_date;
        $data['status'] = $status;
        $data['operator_id'] = $operator_id;
        $data['users'] = $this->Admin_model->get_all_users();
        $data['transactions'] = $transactions;
        $data['summary'] = $summary;

        $this->load->view('layout/header', $data);
        $this->load->view('admin/vehicles', $data);
        $this->load->view('layout/footer');
    }

    public function cancel_vehicle($id)
    {
        $this->Admin_model->cancel_vehicle($id);
        $this->session->set_flashdata('success', 'Kendaraan berhasil dibatalkan (Tidak jadi parkir).');
        redirect('admin/vehicles');
    }

    public function reactivate_vehicle($id)
    {
        $this->Admin_model->reactivate_vehicle($id);
        $this->session->set_flashdata('success', 'Status kendaraan berhasil diaktifkan kembali.');
        redirect('admin/vehicles');
    }

    public function delete_vehicle($id)
    {
        if ($this->Admin_model->delete_vehicle($id)) {
            $this->session->set_flashdata('success', 'Data kendaraan berhasil dihapus.');
        } else {
            $this->session->set_flashdata('error', 'Data kendaraan tidak ditemukan atau gagal dihapus.');
        }
        redirect('admin/vehicles');
    }

    // 4. Headers
    public function headers()
    {
        $data['show_navbar'] = true;
        $data['active_menu'] = 'headers';
        $data['headers'] = $this->Admin_model->get_all_headers();

        $this->load->view('layout/header', $data);
        $this->load->view('admin/headers', $data);
        $this->load->view('layout/footer');
    }

    public function save_header()
    {
        $id = $this->input->post('id');
        $data = [
            'header_name' => $this->input->post('header_name')
        ];
        
        $this->Admin_model->save_header($id, $data);
        $this->session->set_flashdata('success', 'Header berhasil disimpan!');
        redirect('admin/headers');
    }

    public function delete_header($id)
    {
        $this->Admin_model->delete_header($id);
        $this->session->set_flashdata('success', 'Header berhasil dihapus!');
        redirect('admin/headers');
    }

    public function set_active_header($id)
    {
        $this->Admin_model->set_active_header($id);
        $this->session->set_flashdata('success', 'Header aktif berhasil diubah!');
        redirect('admin/headers');
    }
    // 5. Users Management
    public function users()
    {
        $this->Admin_model->ensure_user_active_column();
        $data['show_navbar'] = true;
        $data['active_menu'] = 'users';
        $data['users'] = $this->Admin_model->get_all_users();

        $this->load->view('layout/header', $data);
        $this->load->view('admin/users', $data);
        $this->load->view('layout/footer');
    }

    public function save_user()
    {
        $this->Admin_model->ensure_user_active_column();
        $id = $this->input->post('id');
        $is_active = $this->input->post('is_active');
        $data = [
            'name' => $this->input->post('name'),
            'email' => $this->input->post('email'),
            'role' => $this->input->post('role'),
            'gate' => $this->input->post('gate')
        ];

        if ($is_active !== null && $is_active !== '') {
            $status_val = ((int) $is_active === 0) ? 0 : 1;
            // Prevent deactivating currently logged-in admin account
            if ($id && (int) $id === (int) $this->session->userdata('id') && $status_val === 0) {
                $status_val = 1;
            }
            $data['is_active'] = $status_val;
        } elseif (!$id) {
            $data['is_active'] = 1;
        }
        
        $password = $this->input->post('password');
        if (!empty($password)) {
            $data['password'] = md5($password);
        }

        $this->Admin_model->save_user($id, $data);
        $this->session->set_flashdata('success', 'User berhasil disimpan!');
        redirect('admin/users');
    }

    public function toggle_user_status($id)
    {
        $this->Admin_model->ensure_user_active_column();

        if ((int) $id === (int) $this->session->userdata('id')) {
            $this->session->set_flashdata('error', 'Tidak dapat menonaktifkan akun Anda sendiri.');
            redirect('admin/users');
            return;
        }

        $new_status = $this->Admin_model->toggle_user_status($id);
        if ($new_status === false) {
            $this->session->set_flashdata('error', 'User tidak ditemukan.');
        } elseif ($new_status === 0) {
            $this->session->set_flashdata('success', 'User berhasil dinonaktifkan.');
        } else {
            $this->session->set_flashdata('success', 'User berhasil diaktifkan kembali.');
        }

        redirect('admin/users');
    }

    public function delete_user($id)
    {
        $this->Admin_model->delete_user($id);
        $this->session->set_flashdata('success', 'User berhasil dihapus!');
        redirect('admin/users');
    }
}
