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
		$this->db->select('school_book_order_product.*, users.first_name, users.last_name, users.email, users.mobile');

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
			$this->db->or_like('school_book_order_product.order_id', $data['search'], 'both');
			$this->db->or_like('users.email', $data['search'], 'both');
			$this->db->or_like('users.mobile', $data['search'], 'both');
			$this->db->or_like('school_book_order_product.product_id', $data['search'], 'both');
			$this->db->group_end();
		}

		$this->db->join('order', 'order.id = school_book_order_product.order_id', 'left');
		$this->db->join('users', 'users.id = order.user_id', 'left');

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
			'school_book_order_product.date_added',
			'school_book_order_product.date_modified',
		];

		if (isset($data['sort']) && in_array($data['sort'], $sort_data)) {
			$sort = $data['sort'];
		} else {
			$sort = 'school_book_order_product.date_added';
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

		$rejected_book_id = $this->db->insert_id();

		return $rejected_book_id;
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

    public function areAllProductsAccepted($order_id) {
        $this->db->select('
            p.product_id,
            (
                SELECT sp.status
                FROM school_book_order_product sp
                WHERE sp.order_id = p.order_id
                AND sp.product_id = p.product_id
                ORDER BY sp.id DESC
                LIMIT 1
            ) AS latest_status
        ', FALSE);

        $this->db->from('order_product p');
        $this->db->where('p.order_id', $order_id);

        $products = $this->db->get()->result_array();

        if (empty($products)) {
            return false;
        }

        foreach ($products as $product) {
            if ((int)$product['latest_status'] !== 1) {
                return false;
            }
        }

        return true;
    }
}
