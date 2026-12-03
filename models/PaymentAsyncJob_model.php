<?php defined('BASEPATH') OR exit('No direct script access allowed');

class PaymentAsyncJob_model extends CI_Model {
	public function __construct() {
		parent::__construct();
	}

	public function processOrder($order_id = 0) {
		// move to async
		$this->load->library('Event_lib');
		$this->event_lib->enrolOrder($order_id);

		$this->load->library('Ranking_lib');
		$this->ranking_lib->updateRank($order_id);

		$this->load->library('Bookstore_lib');
		$this->bookstore_lib->updateBookstoreSold($order_id);

		$this->load->library('HallOfFame_lib');
		$this->halloffame_lib->enrolToHallOfFame($order_id);

		$this->load->library('Royalty_lib');
		$this->royalty_lib->applyRoyalty($order_id);

		$this->load->library('Subscription_lib');
		$this->subscription_lib->useShippingCredit($order_id);

		self::_processSchoolBookOrder($order_id);
		self::_esclateOrder($order_id);

		$this->load->library('Dropshipper_lib');
		$this->dropshipper_lib->assignDropshipper($order_id);

		self::confirmOrder($order_id);
		// move to async

		self::_generateCertificateAndMedallion($order_id);
	}

	private function _esclateOrder($order_id = 0) {
		$this->load->model('order/Order_model', 'order_model');
		$this->load->model('order/OrderComment_model', 'order_comment_model');
		$this->load->model('order/EscalatedOrders_model', 'escalated_orders_model');

		$order_info = $this->order_model->get($order_id);

		if (empty($order_info)) return;
		if ($order_info['order_type'] != 1) return;

		$products = $this->order_model->getProducts($order_id);

		foreach ($products as $key => $product) {
			if (!empty($result = $this->db->get_where('escalated_books', [
				'book_id' 	=> $product['product_id'],
				'_deleted'	=> 0,
			])->row_array())) {
				$this->order_comment_model->add([
					'manager_id' 	=> -1,
					'order_id' 		=> (int)$order_id,
					'description' 	=> 'system_escalation_' . $result['book_id'],
					'status' 		=> $order_info['status'] ?? 93,
				]);

				$this->order_model->edit($order_id, [
					'status'		=> 93,
				]);

				$this->escalated_orders_model->add([
					'order_id' 		=> (int)$order_id,
					'description' 	=> 'system_escalation_' . $result['book_id'],
					'order_status' 	=> $order_info['status'] ?? 93,
				]);

				break;
			}
		}
	}

	private function confirmOrder($order_id = 0) {
		if (empty($order_id)) {
			return ;
		}

		$this->load->model('order/OrderPrivy_model');
		$this->load->model('order/Order_model');
		$this->load->model('common/Cron_model');

		$order_privy_value = get_settings('order_privy');

		$order_info = $this->Order_model->get($order_id);

		if (!empty($order_info) && !empty($order_privy_value)) {
			$amount = $order_info['total'] * get_exchange_rate($order_info['currency_code']);

			log_kb([
				'ConfirmOrder::' => $amount
			]);

			if ($amount >= $order_privy_value) {
				if (empty($this->OrderPrivy_model->get_all([
					'order_id' => $order_id
				])['rows'] ?? [])) {
					$this->OrderPrivy_model->add([
						'order_id' => (int)$order_id
					]);
				}

				$this->Cron_model->add([
					'code'			=> 'orderPrivyAlert_' . $order_id,
					'action'		=> 'alert_model->orderPrivyAlert',
					'data'			=> [$order_id],
					'site_id'		=> 1,
					'alert_date'	=> date('Y-m-d H:i:00', strtotime('+1 minutes')),
				]);
			}
		}
	}

	private function _generateCertificateAndMedallion($order_id = 0) {
		log_kb([
			'generateCertificateAndMedallion' => $order_id
		]);

		$this->load->library('GenericCertificate_lib');
		$this->genericcertificate_lib->createCertificate($order_id);
	}

	private function _processSchoolBookOrder($order_id = 0) {
		$this->load->model('order/Order_model', 'order_model');
		$this->load->model('order/OrderComment_model', 'order_comment_model');
		$this->load->model('order/EscalatedOrders_model', 'escalated_orders_model');
		$this->load->model('order/SchoolBookOrder_model','school_book_order_model');
		$this->load->model('user/User_model', 'user_model');
		$order_info = $this->order_model->get($order_id);

		if (empty($order_info)) return;
		if (!in_array($order_info['status'], [ORDER_STATUS['new'], ORDER_STATUS['escalated']])) return;
		if (!in_array($order_info['order_type'], [1, 2])) return;

		$user_info = $this->user_model->get($order_info['user_id']);

		if(!empty($user_info) && $user_info['role_id'] == 9) {
			$this->order_comment_model->add([
				'manager_id' 	=> -1,
				'order_id' 		=> (int)$order_id,
				'description' 	=> 'school_book_order_system_escalation',
				'status' 		=> $order_info['status'] ?? 93,
			]);

			$this->order_model->edit($order_id, [
				'status'		=> 93,
			]);

			$this->escalated_orders_model->add([
				'order_id' 		=> (int)$order_id,
				'description' 	=> 'school_book_order_system_escalation',
				'order_status' 	=> $order_info['status'] ?? 93,
			]);

			$this->school_book_order_model->add([
				'order_id'		=> 	(int)$order_id,
				'user_id'		=> 	(int)$order_info['user_id'],
				'order_code'	=>	$order_info['order_code'],
				'status'		=>	0
			]);

			CI_Events::trigger('school_book_order_created', [
				'order_id'	=> (int)$order_id,
				'email'     => get_settings('school_book_order_reviewer_email') ?? '',
				'data'		=> [
					'order_id'		=> (int)$order_id,
					'order_code'	=> $order_info['order_code'],
					'status'		=> 0
				]
			]);
		}
	}
}
