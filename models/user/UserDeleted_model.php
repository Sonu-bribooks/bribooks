<?php defined('BASEPATH') or exit('No direct script access allowed');

class UserDeleted_model extends CI_Model {
	public function __construct() {
		parent::__construct();
	}

	public function get($id = false) {
		if (!$id)
			return false;

		$this->db->select('*');
		$this->db->where('id', (int)$id);
		return $this->db->get('user_deleted')->row_array();
	}

	public function add($data = []) {
		$this->db->insert('user_deleted', $data + [
			'date_added'	=> date('Y-m-d H:i:s'),
			'date_modified'	=> date('Y-m-d H:i:s'),
		]);

		$id = $this->db->insert_id();
		return $id;
	}

	public function get_all($data = []) {
		$this->db->select('user_deleted.*,');

		if (isset($data['name'])) {
			$this->db->where('user_deleted.name', $data['name']);
		}

		if (isset($data['email'])) {
			$this->db->where('user_deleted.email', $data['email']);
		}

		if (isset($data['mobile'])) {
			$this->db->where('user_deleted.mobile', $data['mobile']);
		}

		if (!empty($data['search'])) {
			$this->db->group_start();
			$this->db->like('user_deleted.name', $data['search'], 'after');
			$this->db->group_end();
		}

		$this->db->where('user_deleted._deleted', 0);

		$this->db->from('user_deleted');

		$total = $this->db->count_all_results('', FALSE);

		if (isset($data['start']) && isset($data['limit'])) {
			if ($data['start'] < 0) {
				$data['start'] = 0;
			}

			if ($data['limit'] < 1) {
				$data['limit'] = 10;
			}

			$this->db->limit($data['limit'], $data['start']);
		}

		$sort_data = [
			'user_deleted.name',
			'user_deleted.date_added',
			'user_deleted.date_modified',
		];

		if (isset($data['sort']) && in_array($data['sort'], $sort_data)) {
			$sort = $data['sort'];
		} else {
			$sort = 'user_deleted.id';
		}

		if (isset($data['order']) && ($data['order'] == 'ASC')) {
			$order = 'ASC';
		} else {
			$order = 'DESC';
		}

		$this->db->order_by($sort, $order);

		return ['rows' => $this->db->get()->result_array(), 'total' => $total];
	}
}
