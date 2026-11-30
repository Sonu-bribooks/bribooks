<?php defined('BASEPATH') or exit('No direct script access allowed');

trait SchoolBookOrder {
    public function school_book_order($param1 = NULL, $param2 = NULL) {
        $data['fields'] = [
			'sn',
			'order_code',
			'customer',
			'total_product',
            'weight_amount',
            'status',
			'order_date',
			'comment',
			'actions',
		];

        $type = $param1 == 'accepted' ? 1 : ($param1 == 'rejected' ? 2 : 0);

		$data['page_name'] 		= 'generic/index';
		$data['page_title'] 	= _l('school_book_order');
		$data['action_ajax'] 	= base_url('admin/ajax_school_book_order/'. $type);
		$data['nav']			= $param1 ?? 'pending';
		$data['navs']			= [
			[
				'key'	=> 'pending',
				'url'	=> 'admin/school_book_order',
				'name'	=> _l('pending')
			],
			[
				'key'	=> 'accepted',
				'url'	=> 'admin/school_book_order/accepted',
				'name'	=> _l('accepted')
			],
            [
				'key'	=> 'rejected',
				'url'	=> 'admin/school_book_order/rejected',
				'name'	=> _l('rejected')
			]
		];

        $data['actions'] 		= [
			[
				'key'	=> 'view',
				'url'	=> 'admin/school_book_order_product/',
			],
		];

		$this->load->view('backend/index', $data);
	}

    public function ajax_school_book_order($type) {
		$json['data'] 	= [];
		$columns 		= $this->input->get('columns');

		$filter_data = [
			'status'			=> (int)$type,
			'start'				=> (int)$this->input->get('start'),
			'limit'				=> (int)$this->input->get('length'),
			'search'			=> $this->input->get('search[value]'),
			'sort'				=> $columns[$this->input->get('order[0][column]')]['data'] ?? '',
			'order'				=> mb_strtoupper($this->input->get('order[0][dir]')),
		];

        $this->load->model('order/SchoolBookOrder_model','school_book_order_model');
		$results = $this->school_book_order_model->get_all($filter_data);

		$json['recordsTotal'] 		= $results['total'];
		$json['recordsFiltered'] 	= $results['total'];

		foreach ($results['rows'] ?? [] as $key => $result) {
			$products = $this->order_model->getProducts($result['order_id']);

            log_kb(['school_book_order_products' => $products]);

			$json['data'][] = [
                'sn'			=> $filter_data['start'] + 1 + $key,
                'order_code'	=> '<a href="/admin/order_details/'.$result['order_id'].'" target="_blank">'.$result['order_code'].'</a>',
                'customer'		=> $result['first_name'] . ' ' . $result['last_name'] . '<br /><small>' . $result['email'] . '<br />' . $result['mobile'] . '</small><br />' ,
                'total_product'	=> count($products ?? []), //_op_name($products, $result),
                'weight_amount'	=> $result['weight'] . 'gm' . '<br>' . $result['currency_symbol'] . ' ' . $result['total'],
                'status'		=> _sd($result['status'] ? 1 : 0),
                'order_date'	=> formatDate($result['date_added']),
                'comment'		=> '<b>'.$result['comment'].'</b>',
                'actions'		=> ['id' => $result['order_id'], 'status' => $result['status'] ?? 0],
            ];
		}
		output_json($json);
    }

    public function school_book_order_product($order_id = 0) {
        $data['fields'] = [
			'sn',
			'order_code',
			'product',
            'review_url',
            'action_date',
            'status',
            'comment',
			'actions',
		];

		$data['page_name'] 		= 'generic/index';
		$data['page_title'] 	= _l('school_book_order_product');
		$data['action_ajax'] 	= base_url('admin/ajax_school_book_order_product/' . $order_id);

		$data['actions'] 		= [
            [
				'key'	=> 'in_review',
                'type'  => 'comment_box',
				'url'	=> 'admin/school_book_order_product_action/'.$order_id.'/0/',
                'title' => _l('Submit for review')
			],
			[
				'key'	=> 'accept',
                'type'  => 'comment_box',
				'url'	=> 'admin/school_book_order_product_action/'.$order_id.'/1/',
                'title' => _l('acceptance')
			],
			[
				'key'	=> 'reject',
                'type'  => 'comment_box',
				'url'	=> 'admin/school_book_order_product_action/'.$order_id.'/2/',
                'title' => _l('rejection')
			],
		];

		$this->load->view('backend/index', $data);
    }

    public function ajax_school_book_order_product($order_id = 0) {
		$json['data'] 	= [];

		$this->load->model('order/SchoolBookOrderProduct_model','school_book_order_product_model');
		$products   = $this->order_model->getProducts($order_id);
        $result     = $this->order_model->get($order_id);
        $total      = count($products ?? []);

        $json['recordsTotal'] 		= $total;
		$json['recordsFiltered'] 	= $total;

		foreach ($products ?? [] as $key => $product) {
            $prod_info = $this->school_book_order_product_model->getLastRecord($product['product_id'], $order_id);
            $product_status = (int)($prod_info['status'] ?? 0);

            $json['data'][] = [
                'sn'			=> $key + 1,
                'order_code'	=> '<a href="/admin/order_details/'.$order_id.'" target="_blank">'.$result['order_code'].'</a>',
                'product'		=> _op_name([$product], $result),
                'review_url'    => sprintf('<a href="%s" target="_blank">%s</a>', USER_URL . 'bookpreview/' . $product['slug'], _l('preview')),
                'action_date'	=> !empty($prod_info) ? $prod_info['date_added'] : '',
                'status'		=> _sd($product_status),
                'comment'		=> !empty($prod_info) ? '<b>'.$prod_info['comment'].'</b>' : '',
                'actions'       => self::_getProductActions($product['product_id'], $prod_info),
            ];
		}
		output_json($json);
    }

    public function school_book_order_product_action($order_id, $param1, $param2) {
        $order_info     = $this->order_model->get($order_id);

        if (empty($order_info)) {
            output_json(['success' => false, 'message' => _li('order_info_not_found')]);
            return;
		}

        $this->load->model('order/SchoolBookOrderProduct_model','school_book_order_product_model');

        $data = [
            'order_id'      => $order_info['id'],
            'product_id'    => $param2,
            'user_id'       => $order_info['user_id'],
            'status'        => $param1,
            'comment'       => $this->input->post('text'),
            'manager_id'    => (int)($this->session->userdata('user_id') ?? 0)
        ];

		$alert_data = array_merge($data,[
            'order_code' => $order_info['order_code']
        ]);

        if($param1 != 1) {
            self::_sendSchoolBookOrderAlert($alert_data);
        }

        $this->school_book_order_product_model->add($data);

        if (($param1 == 1) && $this->school_book_order_product_model->areAllProductsAccepted($order_id)) {
            $this->load->model('order/SchoolBookOrder_model','school_book_order_model');

            $this->school_book_order_model->updateByOrderId($order_id, [
                'status'        => 1,
                'manager_id'    => (int)($this->session->userdata('user_id') ?? 0)
            ]);

            $this->order_model->edit($order_id, [
				'status'		=> 1,
			]);

			self::_sendSchoolBookOrderAlert($alert_data);

        }
        output_json(['success' => true, 'message' => _li('school_book_order_product_is_reviewed')]);
    }

	private function _getProductActions($product_id, $prod_info = []) {
		$hide = ['in_review'];

		if (!empty($prod_info)) {
			switch ((int)$prod_info['status']) {
				case 0:
					$hide = ['in_review'];
					break;

				case 1:
					$hide = ['in_review', 'accept', 'reject'];
					break;

				case 2:
					$hide = ['accept', 'reject'];
					break;
			}
		}

		return [
			'id'   => $product_id,
			'hide' => $hide
		];
	}

	public function school_book_order_settings($param1 = NULL) {
        if ($this->session->userdata('admin_login') != true) {
            redirect(base_url('login'), 'refresh');
        }

        $settings = [
            'school_book_order_reviewer_email',
            'school_book_order_verifier_email',
            'school_book_order_processor_email',
        ];

        if ($param1 == 'update') {
            foreach ($settings as $key) {
                $value = $this->input->post($key);

                if (!empty($value)) {
                    $this->crud_model->update_setting_template($key, $value);
                }
            }

            $this->session->set_flashdata('flash_message', _l('school_book_order_contact_updated_successfully'));
            redirect(base_url('admin/school_book_order_settings'), 'refresh');
        }

        $data['page_name']  = 'generic/form';
        $data['page_title'] = _l('school_book_order_setting');
        $data['action']     = base_url('admin/school_book_order_settings/update');

        foreach ($settings as $key) {
            $data['fields'][] = [
                'type'     => 'text',
                'key'      => $key,
                'label'    => _l($key),
                'required' => true,
                'value'    => get_settings($key) ?: '',
            ];
        }

        $this->load->view('backend/index', $data);
    }

	private function _sendSchoolBookOrderAlert($data = []) {
        if (empty($data)) return;
        
        if($data['status'] == 1) {
            $email  = get_settings('school_book_order_processor_email') ?? '';
            $code  = 'school_book_order_accept';
        } elseif($data['status'] == 2) {
            $email  = get_settings('school_book_order_verifier_email') ?? '';
            $code  = 'school_book_order_reject';
        } else {
            $email  = get_settings('school_book_order_reviewer_email') ?? '';
            $code  = 'school_book_order_in_review';
        }

        CI_Events::trigger($code, [
            'order_id'	=> $data['order_id'],
            'email'     => $email,
            'data'		=> $data
        ]);
    }
}   