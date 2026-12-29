<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Parking_model extends CI_Model {

    public function __construct()
    {
        parent::__construct();
        $this->load->database();
    }

    public function save_inflow($data)
    {
        // Insert into database
        if ($this->db->insert('parking_transactions', $data)) {
            return $data['receipt_number'];
        }
        return false;
    }

    public function get_transaction_by_receipt($receipt)
    {
        // Query the database by receipt number
        return $this->db->get_where('parking_transactions', ['receipt_number' => $receipt])->row();
    }

    public function get_recent_transactions_by_operator($operator_id, $limit = 5)
    {
        $this->db->select('p.id, p.receipt_number, p.plate_number, p.time_in, p.photo_in, p.total_fare, t.vehicle_type');
        $this->db->from('parking_transactions p');
        $this->db->join('tarifs t', 'p.tarif_id = t.id', 'left');
        $this->db->where('p.operator_id', $operator_id);
        $this->db->where("(p.status != 'cancelled' OR p.status IS NULL)", null, false);
        $this->db->order_by('p.id', 'DESC');
        $this->db->limit($limit);
        return $this->db->get()->result();
    }

    public function save_outflow($receipt, $data)
    {
        // Update query for outflow
        $this->db->where('receipt_number', $receipt);
        $this->db->update('parking_transactions', $data);
        
        return true;
    }

    public function get_user_transaction_count($user_id)
    {
        $today = date('Y-m-d');
        $this->db->where('CONVERT(date, time_in) =', $today);
        $this->db->where('operator_id', $user_id);
        $this->db->where("(status != 'cancelled' OR status IS NULL)", null, false);
        return $this->db->count_all_results('parking_transactions');
    }

    public function get_total_transaction_count()
    {
        $today = date('Y-m-d');
        $this->db->where('CONVERT(date, time_in) =', $today);
        $this->db->where("(status != 'cancelled' OR status IS NULL)", null, false);
        return $this->db->count_all_results('parking_transactions');
    }

    public function get_total_per_vehicle_type_today()
    {
        $today = date('Y-m-d');
        $this->db->select('t.vehicle_type, COUNT(p.id) as total_count');
        $this->db->from('parking_transactions p');
        $this->db->join('tarifs t', 'p.tarif_id = t.id');
        $this->db->where('CONVERT(date, p.time_in) =', $today);
        $this->db->where("(p.status != 'cancelled' OR p.status IS NULL)", null, false);
        $this->db->group_by('t.id, t.vehicle_type');
        return $this->db->get()->result();
    }
}
