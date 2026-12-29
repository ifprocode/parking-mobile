<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class ParkingIn extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Parking_model');
        $this->load->library('session');
        $this->load->helper('url');
        
        // Set local timezone
        date_default_timezone_set('Asia/Jakarta');
        
        if(!$this->session->userdata('logged_in')) {
            redirect('auth/login');
        }
    }

    public function select_tarif()
    {
        $data['show_navbar'] = true;
        $data['tarifs'] = $this->db->get('tarifs')->result();
        
        $this->load->view('layout/header', $data);
        $this->load->view('parking_in/select_tarif', $data);
        $this->load->view('layout/footer');
    }

    public function photo($tarif_id = null)
    {
        if (!$tarif_id) {
            redirect('parkingin/select_tarif');
        }

        $operator_id = $this->session->userdata('id');

        $data['show_navbar'] = false; // Hide navbar for camera view like mockup
        $data['tarif_id'] = $tarif_id;
        $data['recent_transactions'] = $this->Parking_model->get_recent_transactions_by_operator($operator_id, 5);
        $this->load->view('layout/header', $data);
        $this->load->view('parking_in/photo', $data);
        $this->load->view('layout/footer');
    }

    public function save()
    {
        if ($this->input->method() !== 'post') {
            redirect('parkingin/select_tarif');
            return;
        }

        $post_plate = $this->input->post('plate_number');
        $post_photo = $this->input->post('photo_base64');
        $tarif_id = $this->input->post('tarif_id');
        $operator_id = $this->session->userdata('id');

        // Get Tarif details
        $tarif = $this->db->get_where('tarifs', ['id' => $tarif_id])->row();
        $total_fare = $tarif ? $tarif->flat_fare : 0;

        // Generate unique receipt & save photo with guaranteed unique filename (no overwrite)
        $receipt = $this->_generate_receipt_number();
        $filename = $this->_save_photo_file($post_photo, $receipt);

        $time_in = date('Y-m-d H:i:s');
        $data_to_save = [
            'receipt_number' => $receipt,
            'plate_number' => $post_plate ? $post_plate : '-',
            'time_in' => $time_in,
            'operator_id' => $operator_id,
            'photo_in' => $filename,
            'tarif_id' => $tarif_id,
            'total_fare' => $total_fare,
            'status' => 'paid'
        ];

        // Retry only on rare duplicate receipt_number collision (no extra SELECT on normal path)
        $saved = false;
        $db_debug = $this->db->db_debug;
        $this->db->db_debug = FALSE;

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $data_to_save['receipt_number'] = $receipt;
            if ($this->Parking_model->save_inflow($data_to_save) !== false) {
                $saved = true;
                break;
            }

            $db_error = $this->db->error();
            $err_code = isset($db_error['code']) ? (string) $db_error['code'] : '';
            $is_duplicate = (strpos($err_code, '2627') !== false || strpos($err_code, '2601') !== false || strpos($err_code, '1062') !== false);

            if (!$is_duplicate) {
                break;
            }

            $receipt = $this->_generate_receipt_number();
        }

        $this->db->db_debug = $db_debug;

        if (!$saved) {
            if ($filename !== '') {
                @unlink(FCPATH . 'foto/' . $filename);
            }
            show_error('Gagal menyimpan transaksi parkir. Silakan coba lagi.', 500);
            return;
        }

        $data['show_navbar'] = true;
        $data['receipt'] = $receipt;
        $data['plate'] = $data_to_save['plate_number'];
        $data['time_in'] = date('H:i:s d M Y', strtotime($time_in));
        $data['total_fare'] = $total_fare;
        $data['tarif_id'] = $tarif_id;
        $data['tarif_name'] = $tarif ? $tarif->vehicle_type : '';
        
        // Pass the actual image URL to the view
        $data['photo_src'] = $filename ? base_url('foto/' . $filename) : 'https://placehold.co/60x40/333/fff?text=Car';
        
        $this->load->view('layout/header', $data);
        $this->load->view('parking_in/save', $data);
        $this->load->view('layout/footer');
    }

    private function _generate_receipt_number()
    {
        return (string) random_int(10000, 99999);
    }

    private function _save_photo_file($post_photo, $receipt)
    {
        if (empty($post_photo) || strpos($post_photo, ';base64,') === false) {
            return '';
        }

        $image_parts = explode(';base64,', $post_photo, 2);
        if (count($image_parts) !== 2 || $image_parts[1] === '') {
            return '';
        }

        $image_binary = base64_decode($image_parts[1], true);
        if ($image_binary === false || $image_binary === '') {
            return '';
        }

        $foto_dir = FCPATH . 'foto/';
        if (!is_dir($foto_dir)) {
            mkdir($foto_dir, 0755, true);
        }

        $expected_len = strlen($image_binary);

        // Mode 'xb' (exclusive create) prevents overwriting any existing photo under concurrency
        for ($i = 0; $i < 3; $i++) {
            $filename = $receipt . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(6)) . '.jpg';
            $filepath = $foto_dir . $filename;

            $fp = @fopen($filepath, 'xb');
            if ($fp === false) {
                continue;
            }

            $total_written = 0;
            while ($total_written < $expected_len) {
                $chunk = fwrite($fp, $total_written === 0 ? $image_binary : substr($image_binary, $total_written));
                if ($chunk === false || $chunk === 0) {
                    break;
                }
                $total_written += $chunk;
            }
            fclose($fp);

            if ($total_written === $expected_len) {
                return $filename;
            }

            @unlink($filepath);
            return '';
        }

        return '';
    }

    public function update_plate()
    {
        $receipt = $this->input->post('receipt');
        $plate = $this->input->post('plate');
        
        if ($receipt && $plate) {
            $this->db->where('receipt_number', $receipt);
            $this->db->update('parking_transactions', ['plate_number' => $plate]);
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'No receipt provided.']);
        }
    }

    public function print_ticket($receipt)
    {
        $this->load->model('Admin_model');
        
        $data['trx'] = $this->Parking_model->get_transaction_by_receipt($receipt);
        if (!$data['trx']) {
            show_404();
        }
        
        $data['app_name'] = $this->Admin_model->get_active_header();
        
        $this->load->view('parking_in/print_ticket', $data);
    }
}
