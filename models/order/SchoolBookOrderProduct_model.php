<?php defined('BASEPATH') OR exit('No direct script access allowed');

class SchoolBookOrderProduct_model extends CI_Model {
	public function __construct() {
		parent::__construct();
	}

	public function get($id = 0) {
		$this->db->select('*');

		$this->db->where('school_book_order_product.id', (int)$id);

		return $this->db->get('school_book_order_product')->row_array();
	}

	public function get_all($data = []) {
		$this->db->select('
			school_book_order_product.*,
			users.first_name,
			users.last_name,
			users.email,
			users.mobile
		');

		if (isset($data['order_id'])) {
			$this->db->where('school_book_order_product.order_id', (int)$data['order_id']);
		}

		if (isset($data['product_id'])) {
			$this->db->where('school_book_order_product.product_id', (int)$data['product_id']);
		}

		if (isset($data['status'])) {
			$this->db->where('school_book_order_product.status', (int)$data['status']);
		}

		if (!empty($data['search'])) {
			$this->db->group_start();
			$this->db->like('school_book_order_product.order_id', $data['search'], 'after');
			$this->db->or_like('users.email', $data['search'], 'after');
			$this->db->or_like('users.mobile', $data['search'], 'after');
			$this->db->or_like('school_book_order_product.product_id', $data['search'], 'after');
			$this->db->group_end();
		}

		$this->db->join('order', 'order.id = school_book_order_product.order_id');
		$this->db->join('users', 'users.id = order.user_id');

		$this->db->from('school_book_order_product');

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
			'school_book_order_product.id',
			'school_book_order_product.date_added',
			'school_book_order_product.date_modified',
		];

		if (isset($data['sort']) && in_array($data['sort'], $sort_data)) {
			$sort = $data['sort'];
		} else {
			$sort = 'school_book_order_product.id';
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
		$this->db->insert('school_book_order_product', $data + [
			'date_added'	=> date('Y-m-d H:i:s'),
			'date_modified'	=> date('Y-m-d H:i:s'),
		]);

		return $this->db->insert_id();
	}

	public function edit($id = 0, $data = []) {
		$this->db->where('id', (int)$id);
		$this->db->update('school_book_order_product', $data + [
			'date_modified'	=> date('Y-m-d H:i:s'),
		]);
	}

	public function getLastRecord($product_id, $order_id) {
		return $this->db
			->select('id, order_id, user_id, product_id, status, comment, date_added')
			->from('school_book_order_product')
			->where('order_id', (int)$order_id)
			->where('product_id', (int)$product_id)
			->order_by('id', 'DESC')
			->limit(1)
			->get()
			->row_array();
	}

	public function getOrderReviewSummary($order_id) {
		$this->load->model('order/Order_model', 'order_model');
		$products = $this->order_model->getProducts($order_id);

		$summary = [
			'total'		=> count($products ?? []),
			'accepted' 	=> 0,
			'rejected' 	=> 0,
			'pending'  	=> 0,
		];

		if (empty($products)) {
			return $summary;
		}

		foreach ($products as $product) {
			$last_record = $this->getLastRecord($product['product_id'], $order_id);

			if (empty($last_record) || (int)$last_record['status'] === 0) {
				$summary['pending']++;
			} elseif ((int)$last_record['status'] === 1) {
				$summary['accepted']++;
			} elseif ((int)$last_record['status'] === 2) {
				$summary['rejected']++;
			}
		}

		return $summary;
	}

	public function areAllProductsAccepted($order_id) {
		$summary = $this->getOrderReviewSummary($order_id);
		return ($summary['total'] > 0 && $summary['accepted'] === $summary['total']);
	}
}
