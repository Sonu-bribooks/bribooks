<?php defined('BASEPATH') OR exit('No direct script access allowed');

class SchoolBookOrder_model extends CI_Model {
	public function __construct() {
		parent::__construct();
	}

	public function get($id = 0) {
		$this->db->select('*');

		$this->db->where('school_book_order.id', (int)$id);

		return $this->db->get('school_book_order')->row_array();
	}

	public function get_all($data = []) {
		$this->db->select('school_book_order.*, users.first_name, users.last_name, users.email, users.mobile, order.currency_symbol, order.total, order.weight');

		if (isset($data['order_id'])) {
			$this->db->where('school_book_order.order_id', (int)$data['order_id']);
		}

		if (isset($data['order_code'])) {
			$this->db->where('school_book_order.order_code', (int)$data['order_code']);
		}

		if (isset($data['status'])) {
			
            if ((int)$data['status'] == 2) {

                $this->db->where("
                    EXISTS (
                        SELECT 1
                        FROM school_book_order_product sbop
                        INNER JOIN (
                            SELECT order_id, product_id, MAX(id) AS latest_id
                            FROM school_book_order_product
                            GROUP BY order_id, product_id
                        ) latest
                        ON latest.latest_id = sbop.id
                        WHERE sbop.order_id = school_book_order.order_id
                        AND sbop.status = 2
                    )
                ", NULL, FALSE);

            } else {
               $this->db->where('school_book_order.status', (int)$data['status']);
            }
		}

		if (!empty($data['search'])) {
			$this->db->group_start();
			$this->db->or_like('school_book_order.order_id', $data['search'], 'both');
			$this->db->or_like('users.email', $data['search'], 'both');
			$this->db->or_like('users.mobile', $data['search'], 'both');
			$this->db->or_like('school_book_order.order_code', $data['search'], 'both');
			$this->db->group_end();
		}

		$this->db->join('order', 'order.id = school_book_order.order_id', 'left');
		$this->db->join('users', 'users.id = order.user_id', 'left');

		$this->db->from('school_book_order');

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
			'school_book_order.date_added',
			'school_book_order.date_modified',
		];

		if (isset($data['sort']) && in_array($data['sort'], $sort_data)) {
			$sort = $data['sort'];
		} else {
			$sort = 'school_book_order.date_added';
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
		$this->db->insert('school_book_order', $data + [
			'date_added'	=> date('Y-m-d H:i:s'),
			'date_modified'	=> date('Y-m-d H:i:s'),
		]);

		$rejected_book_id = $this->db->insert_id();

		return $rejected_book_id;
	}

	public function edit($id = 0, $data = []) {
		$this->db->where('id', (int)$id);
		$this->db->update('school_book_order', $data + [
			'date_modified'	=> date('Y-m-d H:i:s'),
		]);
	}

    public function updateByOrderId($order_id = 0, $data = []) {
		$this->db->where('order_id', (int)$order_id);
		$this->db->update('school_book_order', $data + [
			'date_modified'	=> date('Y-m-d H:i:s'),
		]);
	}
}
