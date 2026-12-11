<?php defined('BASEPATH') or exit('No direct script access allowed');

class WebNotification_model extends CI_Model {
	public function __construct() {
		parent::__construct();
	}

	public function get($web_notification_id = 0) {
		$this->db->select('web_notification.*');

		$this->db->where('web_notification.id', (int)$web_notification_id);
		$this->db->where('web_notification._deleted', 0);

		return $this->db->get('web_notification')->row_array();
	}

	public function get_all($data = []) {
		$this->db->select('web_notification.*');

		if (!empty($data['user_id'])) {
			$this->db->where('web_notification.user_id', (int)$data['user_id']);
		}

        if (!empty($data['unique_code'])) {
			$this->db->where('web_notification.unique_code', $data['unique_code']);
		}

		if (!empty($data['status'])) {
			$this->db->where('web_notification.status', (int)$data['status']);
		}

		if (!empty($data['search'])) {
			$this->db->group_start();
			$this->db->like('web_notification.id', $data['search'], 'after');
			$this->db->or_like('web_notification.user_id', $data['search'], 'after');
            $this->db->or_like('web_notification.unique_code', $data['search'], 'after');
			$this->db->group_end();
		}

		$this->db->where('web_notification._deleted', 0);
		$this->db->from('web_notification');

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
			'web_notification.id',
			'web_notification.status',
			'web_notification.date_added',
			'web_notification.date_modified',
		];

		if (isset($data['sort']) && in_array($data['sort'], $sort_data)) {
			$sort = $data['sort'];
		} else {
			$sort = 'web_notification.date_added';
		}

		if (isset($data['order']) && ($data['order'] == 'ASC')) {
			$order = 'ASC';
		} else {
			$order = 'DESC';
		}

		$this->db->order_by($sort, $order);

		return ['rows' => $this->db->get()->result_array(), 'total' => $total];
	}

	public function add($data = []) {
		$this->db->insert('web_notification', $data + [
			'date_added'	=> date('Y-m-d H:i:s'),
			'date_modified'	=> date('Y-m-d H:i:s'),
		]);

		$web_notification_id = $this->db->insert_id();

		return $web_notification_id;
	}

	public function edit($web_notification_id = 0, $data = []) {
		$this->db->where('id', (int)$web_notification_id);
		$this->db->update('web_notification', $data + [
			'date_modified'	=> date('Y-m-d H:i:s'),
		]);
	}

	public function delete($web_notification_id = 0) {
		$this->db->where('id', (int)$web_notification_id);
		$this->db->update('web_notification',  [
			'status'		  => 0,
			'_deleted'		=> 1,
			'date_deleted'	=> date('Y-m-d H:i:s'),
		]);
	}

    public function getByCode($unique_code = '') {
		$this->db->select('web_notification.*');

		$this->db->where('web_notification.unique_code', $unique_code);
		$this->db->where('web_notification._deleted', 0);

		return $this->db->get('web_notification')->row_array();
	}
}
