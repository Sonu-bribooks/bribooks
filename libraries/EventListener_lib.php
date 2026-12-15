<?php if (!defined('BASEPATH')) exit('No direct script access allowed');

final class EventListener_lib {
	public static function userLogin(...$params) {
		list($data) = $params;

		log_kb([
			'Event::userLogin' => [$params, $data],
		]);
	}

	public static function userRegister(...$params) {
		list($data) = $params;

		log_kb([
			'Event::userRegister' => [$params, $data]
		]);
	}

	public static function bookCreated(...$params) {
		list($data) = $params;

		$CI =& get_instance();

		$CI->load->model('book/Book_model');
		$CI->load->model('user/Student_model');
		$CI->load->model('event/Event_model');
		$CI->load->model('event/EventUser_model');
		$CI->load->model('common/Cron_model');

		$book_info = $CI->Book_model->get($data['book_id']);

		$user_info = $CI->Student_model->get($book_info['user_id']);

		if (empty($user_info)) return;

		if (!in_array(strtolower($user_info['location']), ['nigeria', 'czechia'])) return;

		$country_code = [
			'india' 	=> 'IN',
			'nigeria' 	=> 'NG',
			'czechia' 	=> 'NG',
		];

		if (empty($active_events = $CI->Event_model->get_all([
			'country_code'		=> $country_code[strtolower($user_info['location'])],
			'event_type_id'		=> 0,
			'is_active_event'	=> 1,
		])['rows'] ?? [])) return;

		foreach ($active_events as $event_info) {
			if (
				!empty($event_info) &&
				$book_info['date_added'] >= $event_info['start_date'] &&
				$event_info['book_writing_end_date'] >= date('Y-m-d H:i:s') &&
				empty($CI->EventUser_model->getEventUserByUserId($event_info['id'], $user_info['id']))
			) {
				$CI->EventUser_model->add([
					'event_id'	=> (int)$event_info['id'],
					'user_id'	=> (int)$user_info['id'],
				]);

				$CI->Cron_model->add([
					'code'			=> 'eventAuthorSignupTnc_' . $user_info['id'],
					'action'		=> 'alert_model->eventAuthorSignupTnc',
					'data'			=> [$user_info['id'], '', $event_info['id']],
					'alert_date'	=> date('Y-m-d H:i:s', strtotime('+2 minutes', strtotime(date('Y-m-d H:i:s')))),
			    ]);
			}
		}
	}

	public static function bookUpdated(...$params) {
		list($data) = $params;

		log_kb([
			'Event::bookCreated' => [$params, $data]
		]);
	}

	public static function bookPublished(...$params) {
		list($data) = $params;

		log_kb([
			'Event::bookPublished' => [$params, $data]
		]);

		$CI =& get_instance();

		$CI->load->library('AutoApproval_lib');
		$CI->load->library('Version_lib');
		$CI->load->library('Ranking_lib');
		$CI->load->library('Vote_lib');
		$CI->load->library('Event_lib');
		$CI->load->library('Bookstore_lib');
		$CI->load->library('SchoolRanking_lib');
		$CI->load->library('TeacherRanking_lib');
		$CI->load->library('Medallion_lib');
		$CI->load->model('common/AsyncTask_model', 'async_task_model');

		$CI->load->model('Alert_model');

		$CI->autoapproval_lib->approveBook($data['book_id']);
		$CI->version_lib->apply($data['book_id']);

		$CI->event_lib->enrolBook($data['book_id']);

		$CI->alert_model->publishBook($data['book_id']);

		$CI->bookstore_lib->enrolBookstore($data['book_id']);

		$CI->ranking_lib->updateBookInfo($data['book_id']);
		$CI->vote_lib->updateBookInfo($data['book_id']);
		$CI->schoolranking_lib->updateRank($data['book_id']);
		$CI->teacherranking_lib->updateRank($data['book_id']);
		$CI->medallion_lib->createMedallion($data['book_id']);

		$CI->async_task_model->add([
			'action'	=> 'EventAsyncJob_model->bookPublished',
			'data' 		=> [$data['book_id']]
		]);
	}

	public static function bookReviewed(...$params) {
		list($data) = $params;

		log_kb([
			'Event::bookReviewed' => [$params, $data]
		]);

		$CI =& get_instance();

		$CI->load->model('Alert_model');

		$CI->alert_model->bookReviewed($data['review_id'] ?? 0);
	}

	public static function cartCreated(...$params) {
		list($data) = $params;

		log_kb([
			'Event::cartCreated' => [$params, $data]
		]);

		$CI =& get_instance();
		$CI->load->model('Alert_model');
		$CI->alert_model->abandonCart($data['cart_id']);

		$CI->load->model('EventAsyncJob_model', 'event_async_job_model');
		$CI->event_async_job_model->createBookCoupon($data['book_id'], $data['cart_id']);
	}

	public static function cartUpdated(...$params) {
		list($data) = $params;

		log_kb([
			'Event::cartUpdated' => [$params, $data]
		]);

		if (empty($data['cart_id']) || empty($data['quantity'])) return;

		$CI =& get_instance();
		$CI->load->model('Alert_model', 'alert_model');
		$CI->alert_model->abandonCart($data['cart_id']);
	}

	public static function orderCreated(...$params) {
		list($data) = $params;

		log_kb([
			'Event::orderCreated' => [$params, $data]
		]);

		$CI =& get_instance();

		$CI->load->model('order/Order_model', 'order_model');
		$CI->load->model('user/User_model', 'user_model');
		$CI->load->model('address/Address_model', 'address_model');

		$CI->load->model('Alert_model');

		$order_info = $CI->order_model->get($data['order_id']);

		if (empty($order_info)) return;

		$site_id 		= strtolower($order_info['currency_code']) != 'inr' ? 2 : 1;
		$user_info 		= $CI->user_model->get($order_info['user_id']);
		$address_info 	= $CI->address_model->get($order_info['address_id']);

		if (empty($user_info['email']) && empty($user_info['mobile'])) return;

		$data = [
			'buyer_name'	=> $address_info['name'] ?? '',
			'username'		=> sprintf('%s %s', $user_info['first_name'], $user_info['last_name']),
			'order_code'	=> $order_info['order_code']
		];

		$CI->Alert_model->genericMessageTemplate([
			'id'			  	=> $order_info['id'],
			'code'				=> 'order_created',
			'site_id'			=> $site_id,
			'email'		   		=> $user_info['email'],
			'mobile'		  	=> $user_info['mobile'],
			'data'				=> $data,
		]);
	}

	public static function orderUpdated(...$params) {
		list($data) = $params;

		log_kb([
			'Event::orderUpdated' => [$params, $data]
		]);
	}

	public static function paymentCreated(...$params) {
		list($data) = $params;

		log_kb([
			'Event::paymentCreated' => [$params, $data]
		]);

		$CI =& get_instance();

		$CI->load->model('common/AsyncTask_model', 'async_task_model');

		$CI->async_task_model->add([
			'action'	=> 'PaymentAsyncJob_model->processOrder',
			'data' 		=> [$data['order_id']]
		]);
	}

	public static function printerAssigned(...$params) {
		list($data) = $params;

		log_kb([
			'Event::printerAssigned' => [$params, $data]
		]);

		$CI =& get_instance();

		$CI->load->model('order/Order_model', 'order_model');
		$CI->load->model('user/User_model', 'user_model');
		$CI->load->model('address/Address_model', 'address_model');

		$CI->load->model('Alert_model');

		$order_info = $CI->order_model->get($data['order_id']);

		if (empty($order_info)) return;

		$site_id 		= strtolower($order_info['currency_code']) != 'inr' ? 2 : 1;
		$user_info 		= $CI->user_model->get($order_info['user_id']);
		$address_info 	= $CI->address_model->get($order_info['address_id']);

		if (empty($user_info['email']) && empty($user_info['mobile'])) return;

		$data = [
			'buyer_name'	=> $address_info['name'] ?? '',
			'username'		=> sprintf('%s %s', $user_info['first_name'], $user_info['last_name']),
			'order_code'	=> $order_info['order_code']
		];

		$CI->Alert_model->genericMessageTemplate([
			'id'			  	=> $order_info['id'],
			'code'				=> 'printer_assigned',
			'site_id'			=> $site_id,
			'email'		   		=> $user_info['email'],
			'mobile'		  	=> $user_info['mobile'],
			'data'				=> $data,
		]);
	}

	public static function orderMovedToAfs(...$params) {
		list($data) = $params;

		log_kb([
			'Event::orderMovedToAfs' => [$params, $data]
		]);

		$CI =& get_instance();

		$CI->load->model('order/Order_model', 'order_model');
		$CI->load->model('user/User_model', 'user_model');
		$CI->load->model('address/Address_model', 'address_model');

		$CI->load->model('Alert_model');

		$order_info = $CI->order_model->get($data['order_id']);

		if (empty($order_info)) return;

		$site_id 		= strtolower($order_info['currency_code']) != 'inr' ? 2 : 1;
		$user_info 		= $CI->user_model->get($order_info['user_id']);
		$address_info 	= $CI->address_model->get($order_info['address_id']);

		if (empty($user_info['email']) && empty($user_info['mobile'])) return;

		$data = [
			'buyer_name'	=> $address_info['name'] ?? '',
			'username'		=> sprintf('%s %s', $user_info['first_name'], $user_info['last_name']),
			'order_code'	=> $order_info['order_code']
		];

		$CI->Alert_model->genericMessageTemplate([
			'id'			  	=> $order_info['id'],
			'code'				=> 'order_moved_to_afs',
			'site_id'			=> $site_id,
			'email'		   		=> $user_info['email'],
			'mobile'		  	=> $user_info['mobile'],
			'data'				=> $data,
		]);
	}

	public static function orderReadyToShip(...$params) {
		list($data) = $params;

		log_kb([
			'Event::orderReadyToShip' => [$params, $data]
		]);
	}

	public static function orderShipped(...$params) {
		list($data) = $params;

		log_kb([
			'Event::orderShipped' => [$params, $data]
		]);

		$CI =& get_instance();

		$CI->load->model('order/Order_model', 'order_model');
		$CI->load->model('user/User_model', 'user_model');
		$CI->load->model('address/Address_model', 'address_model');

		$CI->load->model('Alert_model');

		$order_info = $CI->order_model->get($data['order_id']);

		if (empty($order_info)) return;

		$site_id 		= strtolower($order_info['currency_code']) != 'inr' ? 2 : 1;
		$user_info 		= $CI->user_model->get($order_info['user_id']);
		$address_info 	= $CI->address_model->get($order_info['address_id']);

		if (empty($user_info['email']) && empty($user_info['mobile'])) return;

		$data = [
			'buyer_name'	=> $address_info['name'] ?? '',
			'username'		=> sprintf('%s %s', $user_info['first_name'], $user_info['last_name']),
			'order_code'	=> $order_info['order_code']
		];

		$CI->Alert_model->genericMessageTemplate([
			'id'			  	=> $order_info['id'],
			'code'				=> 'order_shipped',
			'site_id'			=> $site_id,
			'email'		   		=> $user_info['email'],
			'mobile'		  	=> $user_info['mobile'],
			'data'				=> $data,
		]);
	}

	public static function orderOutForDelivery(...$params) {
		list($data) = $params;

		log_kb([
			'Event::orderOutForDelivery' => [$params, $data]
		]);

		$CI =& get_instance();

		$CI->load->model('order/Order_model', 'order_model');
		$CI->load->model('user/User_model', 'user_model');
		$CI->load->model('address/Address_model', 'address_model');

		$CI->load->model('Alert_model');

		$order_info = $CI->order_model->get($data['order_id']);

		if (empty($order_info)) return;

		$site_id 		= strtolower($order_info['currency_code']) != 'inr' ? 2 : 1;
		$user_info 		= $CI->user_model->get($order_info['user_id']);
		$address_info 	= $CI->address_model->get($order_info['address_id']);

		if (empty($user_info['email']) && empty($user_info['mobile'])) return;

		$data = [
			'buyer_name'	=> $address_info['name'] ?? '',
			'username'		=> sprintf('%s %s', $user_info['first_name'], $user_info['last_name']),
			'order_code'	=> $order_info['order_code']
		];

		$CI->Alert_model->genericMessageTemplate([
			'id'			  	=> $order_info['id'],
			'code'				=> 'order_out_for_delivery',
			'site_id'			=> $site_id,
			'email'		   		=> $user_info['email'],
			'mobile'		  	=> $user_info['mobile'],
			'data'				=> $data,
		]);
	}

	public static function orderUndelivered(...$params) {
		list($data) = $params;

		log_kb([
			'Event::orderUndelivered' => [$params, $data]
		]);

		$CI =& get_instance();

		$CI->load->model('order/Order_model', 'order_model');
		$CI->load->model('user/User_model', 'user_model');
		$CI->load->model('address/Address_model', 'address_model');

		$CI->load->model('Alert_model');

		$order_info = $CI->order_model->get($data['order_id']);

		if (empty($order_info)) return;

		$site_id 		= strtolower($order_info['currency_code']) != 'inr' ? 2 : 1;
		$user_info 		= $CI->user_model->get($order_info['user_id']);
		$address_info 	= $CI->address_model->get($order_info['address_id']);

		if (empty($user_info['email']) && empty($user_info['mobile'])) return;

		$data = [
			'buyer_name'	=> $address_info['name'] ?? '',
			'username'		=> sprintf('%s %s', $user_info['first_name'], $user_info['last_name']),
			'order_code'	=> $order_info['order_code']
		];

		$CI->Alert_model->genericMessageTemplate([
			'id'			  	=> $order_info['id'],
			// 'code'				=> 'order_out_for_delivery',
			'code'				=> 'order_undelivered',
			'site_id'			=> $site_id,
			'email'		   		=> $user_info['email'],
			'mobile'		  	=> $user_info['mobile'],
			'data'				=> $data,
		]);
	}

	public static function orderDelivered(...$params) {
		list($data) = $params;

		log_kb([
			'Event::orderDelivered' => [$params, $data]
		]);

		$CI =& get_instance();

		$CI->load->model('order/Order_model', 'order_model');
		$CI->load->model('user/User_model', 'user_model');
		$CI->load->model('address/Address_model', 'address_model');

		$CI->load->model('Alert_model');

		$order_info = $CI->order_model->get($data['order_id']);

		if (empty($order_info)) return;

		$site_id 		= strtolower($order_info['currency_code']) != 'inr' ? 2 : 1;
		$user_info 		= $CI->user_model->get($order_info['user_id']);
		$address_info 	= $CI->address_model->get($order_info['address_id']);

		if (empty($user_info['email']) && empty($user_info['mobile'])) return;

		$data = [
			'buyer_name'	=> $address_info['name'] ?? '',
			'username'		=> sprintf('%s %s', $user_info['first_name'], $user_info['last_name']),
			'order_code'	=> $order_info['order_code']
		];

		$CI->Alert_model->genericMessageTemplate([
			'id'			  	=> $order_info['id'],
			'code'				=> 'order_delivered',
			'site_id'			=> $site_id,
			'email'		   		=> $user_info['email'],
			'mobile'		  	=> $user_info['mobile'],
			'data'				=> $data,
		]);
	}

	public static function orderReturned(...$params) {
		list($data) = $params;

		log_kb([
			'Event::orderReturned' => [$params, $data]
		]);
	}

	public static function orderCanceled(...$params) {
		list($data) = $params;

		log_kb([
			'Event::orderCanceled' => [$params, $data]
		]);
	}

	public static function subscriptionPaymentCreated(...$params) {
		list($data) = $params;

		log_kb([
			'Event::subscriptionPaymentCreated' => [$params, $data]
		]);

		$CI =& get_instance();

		$CI->load->library('Subscription_lib');
		$CI->subscription_lib->addShippingCredit($data['order_id']);
	}

	public static function accessLog(...$params) {
		list($data) = $params;

		log_kb([
			'Event::accessLog' => [$params, $data]
		]);

		if (empty($data['module'])) return;

		$CI =& get_instance();

		$CI->load->model('common/AccessLog_model');
		$CI->load->library('user_agent');

		if ($info = $CI->AccessLog_model->get_all([
			'module'	=> $data['module'],
			'user_id'	=> (int)$CI->session->userdata('user_id'),
			'ip'		=> $CI->input->ip_address(),
			'date_added'=> date('Y-m-d'),
		])['rows'][0] ?? []) {
			$CI->AccessLog_model->edit($info['id'], [
				'module'	=> $data['module'],
				'user_id'	=> (int)$CI->session->userdata('user_id'),
				'browser'	=> !empty($CI->input->post('app_os')) ? (!empty($CI->input->post('is_tablet')) ? 'tablet' : 'mobile') : $CI->agent->browser(),
				'platform'	=> !empty($CI->input->post('app_os')) ? $CI->input->post('app_os') : $CI->agent->platform(),
				'ip'		=> $CI->input->ip_address(),
				'agent'		=> $CI->agent->agent_string(),
			]);
		} else {
			$CI->AccessLog_model->add([
				'module'	=> $data['module'],
				'user_id'	=> (int)$CI->session->userdata('user_id'),
				'browser'	=> !empty($CI->input->post('app_os')) ? (!empty($CI->input->post('is_tablet')) ? 'tablet' : 'mobile') : $CI->agent->browser(),
				'platform'	=> !empty($CI->input->post('app_os')) ? $CI->input->post('app_os') : $CI->agent->platform(),
				'ip'		=> $CI->input->ip_address(),
				'agent'		=> $CI->agent->agent_string(),
			]);
		}
	}

	private function confirmOrder($order_id = 0) {
		if (empty($order_id)) {
			return ;
		}

		$CI =& get_instance();
		$CI->load->model('order/OrderPrivy_model');
		$CI->load->model('order/Order_model');
		$CI->load->model('common/Cron_model');

		$order_privy_value = get_settings('order_privy');

		$order_info = $CI->Order_model->get($order_id);

		if (!empty($order_info) && !empty($order_privy_value)) {
			$amount = $order_info['total'] * get_exchange_rate($order_info['currency_code']);

			log_kb([
				'Event::convert-amount' => $amount
			]);

			if ($amount >= $order_privy_value) {
				if (empty($CI->OrderPrivy_model->get_all(['order_id' => $order_id])['rows'] ?? [])) {
					$CI->OrderPrivy_model->add(['order_id' => (int)$order_id]);
				}

				$CI->Cron_model->add([
					'code'			=> 'orderPrivyAlert_' . $order_id,
					'action'		=> 'alert_model->orderPrivyAlert',
					'data'			=> [$order_id],
					'alert_date'	=> date('Y-m-d H:i:00', strtotime('+1 minutes')),
				]);

			}
		}
	}

	public static function systemAccessLog(...$params) {
		list($data) = $params;

		log_kb([
			'Event::systemAccessLog' => [$params, $data]
		]);

		if (empty($data['method'])) return;

		$CI =& get_instance();

		$CI->load->model('admin/SystemAccessLog_model');
		$CI->load->library('user_agent');

		$CI->SystemAccessLog_model->add([
			'user_id'	=> (int)$CI->session->userdata('user_id'),
			'role_id'	=> (int)$CI->session->userdata('role_id'),
			'method'	=> $data['method'],
			'data'		=> is_array($data) ? json_encode($data) : $data,
			'browser'	=> $CI->agent->browser(),
			'platform'	=> $CI->agent->platform(),
			'ip'		=> $CI->input->ip_address(),
		]);
	}

	public static function orderConfirmationPaperback(...$params) {
		list($data) = $params;

		log_kb([
			'Event::orderConfirmationPaperback' => [$params, $data]
		]);

		$CI =& get_instance();

		$CI->load->model('order/Order_model', 'order_model');
		$CI->load->model('user/User_model', 'user_model');

		$CI->load->model('Alert_model');

		$order_info = $CI->order_model->get($data['order_id']);

		if (empty($order_info)) return;

		$site_id 		= strtolower($order_info['currency_code']) != 'inr' ? 2 : 1;
		$user_info 		= $CI->user_model->get($order_info['user_id']);
		

		if (empty($user_info['email']) && empty($user_info['mobile'])) return;

		$formatted_data = [
			'name'		=> sprintf('%s %s', $user_info['first_name'], $user_info['last_name']),
			'order_code'		=> $order_info['order_code'],
			'order_details' 	=> $data['order_details'],
			'order_id'			=> $data['order_id'],
			'order_invoice'		=> $data['order_invoice']
		];

		log_kb(['Event::orderConfirmationPaperback::data' => $formatted_data]);

		$CI->Alert_model->genericMessageTemplate([
			'id'			  	=> $order_info['id'],
			'code'				=> 'order_confirmation_paperback',
			'site_id'			=> $site_id,
			'email'		   		=> $user_info['email'],
			'mobile'		  	=> $user_info['mobile'],
			'data'				=> $formatted_data,
			'attachment'		=> !empty($data['order_invoice']) ? $data['order_invoice'] : '',
		]);
	}

	public static function orderConfirmationAudiobook(...$params) {
		list($data) = $params;

		log_kb([
			'Event::orderConfirmationAudiobook' => [$params, $data]
		]);

		if (empty($data['book_name'])) return;
		if (empty($data['audio_book_url'])) return;

		$CI =& get_instance();

		$CI->load->model('order/Order_model', 'order_model');
		$CI->load->model('user/User_model', 'user_model');

		$CI->load->model('Alert_model');

		$order_info = $CI->order_model->get($data['order_id']);

		if (empty($order_info)) return;

		$site_id 		= strtolower($order_info['currency_code']) != 'inr' ? 2 : 1;
		$user_info 		= $CI->user_model->get($order_info['user_id']);

		if (empty($user_info['email']) && empty($user_info['mobile'])) return;

		$formatted_data = [
			'name'				=> sprintf('%s %s', $user_info['first_name'], $user_info['last_name']),
			'order_code'		=> $order_info['order_code'],
			'order_details' 	=> $data['order_details'],
			'book_name' 		=> $data['book_name'] ?? '',
			'audio_book_url' 	=> $data['audio_book_url'] ?? '',
			'order_id'			=> $data['order_id'],
			'order_invoice'		=> $data['order_invoice'],
		];

		log_kb(['Event::orderConfirmationAudiobook::data' => $formatted_data]);

		$CI->Alert_model->genericMessageTemplate([
			'id'			  	=> $order_info['id'],
			'code'				=> 'order_confirmation_audiobook',
			'site_id'			=> $site_id,
			'email'		   		=> $user_info['email'],
			'mobile'		  	=> $user_info['mobile'],
			'data'				=> $formatted_data,
			'attachment'		=> !empty($data['order_invoice']) ? $data['order_invoice'] : '',
		]);
	}
	
	public static function orderConfirmationEbook(...$params) {
		list($data) = $params;

		log_kb([
			'Event::orderConfirmationEbook' => [$params, $data]
		]);

		if (empty($data['book_name'])) return;
		if (empty($data['ebook_url'])) return;

		$CI =& get_instance();

		$CI->load->model('order/Order_model', 'order_model');
		$CI->load->model('user/User_model', 'user_model');

		$CI->load->model('Alert_model');

		$order_info = $CI->order_model->get($data['order_id']);

		if (empty($order_info)) return;

		$site_id 		= strtolower($order_info['currency_code']) != 'inr' ? 2 : 1;
		$user_info 		= $CI->user_model->get($order_info['user_id']);

		if (empty($user_info['email']) && empty($user_info['mobile'])) return;

		$formatted_data = [
			'name'				=> sprintf('%s %s', $user_info['first_name'], $user_info['last_name']),
			'order_code'		=> $order_info['order_code'],
			'order_details' 	=> $data['order_details'],
			'book_name' 		=> $data['book_name'] ?? '',
			'ebook_url' 		=> $data['ebook_url'] ?? '',
			'order_id'			=> $data['order_id'],
			'order_invoice'		=> $data['order_invoice'],
		];

		log_kb(['Event::orderConfirmationEbook::data' => $formatted_data]);

		$CI->Alert_model->genericMessageTemplate([
			'id'			  	=> $order_info['id'],
			'code'				=> 'order_confirmation_ebook',
			'site_id'			=> $site_id,
			'email'		   		=> $user_info['email'],
			'mobile'		  	=> $user_info['mobile'],
			'data'				=> $formatted_data,
			'attachment'		=> !empty($data['order_invoice']) ? $data['order_invoice'] : '',
		]);
	}
	
	public static function abandonCartAuthor(...$params) {
		list($data) = $params;

		log_kb([
			'Event::abandonCartAuthor' => [$params, $data]
		]);

		if (empty($data['cart_id'])) return;

		$CI =& get_instance();

		$CI->load->model('user/User_model', 'user_model');
		$CI->load->model('Alert_model');

		$cart_info = $CI->db->get_where('cart', [
				'id'			=> (int)$data['cart_id'],
			])->row_array();

		if (empty($cart_info)) return;

		$user_info 		= $CI->user_model->get($cart_info['user_id']);

		$data = [			
			'author_name'		=> $data['author_name'],
			'cart_url'			=> $data['cart_url']
		];

		log_kb([
			'Event::abandonCartAuthor::data' => $data
		]);

		$CI->Alert_model->genericMessageTemplate([
			'id'			  	=> $cart_info['id'],
			'code'				=> 'abandon_cart_author',
			'email'		   		=> $user_info['email'],
			'mobile'		  	=> $user_info['mobile'],
			'data'				=> $data,
		]);
	}

	public static function abandonCartBuyer(...$params) {
		list($data) = $params;

		log_kb([
			'Event::abandonCartBuyer' => [$params, $data]
		]);

		if (empty($data['cart_id'])) return;

		$CI =& get_instance();

		$CI->load->model('user/User_model', 'user_model');
		$CI->load->model('Alert_model');

		$cart_info = $CI->db->get_where('cart', [
				'id'			=> (int)$data['cart_id'],
			])->row_array();

		if (empty($cart_info)) return;

		$user_info 		= $CI->user_model->get($cart_info['user_id']);

		$data = [			
			'buyer_name'		=> ucwords($user_info['first_name'] . ' ' . $user_info['last_name']),
			'author_name'		=> $data['author_name'],
			'book_name'			=> $data['book_name'],
			'cart_url'			=> $data['cart_url']
		];

		log_kb([
			'Event::abandonCartBuyer::data' => $data
		]);

		$CI->Alert_model->genericMessageTemplate([
			'id'			  	=> $cart_info['id'],
			'code'				=> 'abandon_cart_buyer',
			'email'		   		=> $user_info['email'],
			'mobile'		  	=> $user_info['mobile'],
			'data'				=> $data,
		]);

	}

	public static function signupMobile(...$params) {
		list($data) = $params;

		log_kb([
			'Event::signupMobile' => [$params, $data]
		]);

		if (empty($data['user_id'])) return;

		$CI =& get_instance();

		$CI->load->model('user/User_model', 'user_model');
		$CI->load->model('Alert_model');

		$user_info 		= $CI->user_model->get($data['user_id']);

		if (empty($user_info)) return;

		log_kb([
			'Event::signupMobile::data' => $data
		]);

		$CI->Alert_model->genericMessageTemplate([
			'id'			  	=> $user_info['id'],
			'code'				=> 'signup_mobile',
			'email'		   		=> $user_info['email'],
			'mobile'		  	=> $user_info['mobile'],
			'site_id'			=> $user_info['site_id'] ?? 1,
			'data'				=> $data['data'],
		]);
	}

	public static function signupDesktop(...$params) {
		list($data) = $params;

		log_kb([
			'Event::signupDesktop' => [$params, $data]
		]);

		if (empty($data['user_id'])) return;

		$CI =& get_instance();

		$CI->load->model('user/User_model', 'user_model');
		$CI->load->model('Alert_model');

		$user_info 		= $CI->user_model->get($data['user_id']);

		if (empty($user_info)) return;

		log_kb([
			'Event::signupDesktop::data' => $data
		]);

		$CI->Alert_model->genericMessageTemplate([
			'id'			  	=> $user_info['id'],
			'code'				=> 'signup_desktop',
			'email'		   		=> $user_info['email'],
			'mobile'		  	=> $user_info['mobile'],
			'site_id'			=> $user_info['site_id'] ?? 1,
			'data'				=> $data['data'],
		]);
	}

	public static function buyerSignup(...$params) {
		list($data) = $params;

		log_kb([
			'Event::buyerSignup' => [$params, $data]
		]);

		if (empty($data['user_id'])) return;

		$CI =& get_instance();

		$CI->load->model('user/User_model', 'user_model');
		$CI->load->model('Alert_model');

		$user_info 		= $CI->user_model->get($data['user_id']);

		if (empty($user_info)) return;

		log_kb([
			'Event::buyerSignup::data' => $data
		]);

		$CI->Alert_model->genericMessageTemplate([
			'id'			  	=> $user_info['id'],
			'code'				=> 'buyer_signup',
			'email'		   		=> $user_info['email'],
			'mobile'		  	=> $user_info['mobile'],
			'site_id'			=> $user_info['site_id'] ?? 1,
			'data'				=> $data['data'],
		]);
	}

	public static function referralSignup(...$params) {
		list($data) = $params;

		log_kb([
			'Event::referralSignup' => [$params, $data]
		]);

		if (empty($data['user_id'])) return;

		$CI =& get_instance();

		$CI->load->model('user/User_model', 'user_model');
		$CI->load->model('Alert_model');

		$user_info 		= $CI->user_model->get($data['user_id']);

		if (empty($user_info)) return;

		log_kb([
			'Event::referralSignup::data' => $data
		]);

		$CI->Alert_model->genericMessageTemplate([
			'id'			  	=> $user_info['id'],
			'code'				=> 'referral_signup',
			'email'		   		=> $user_info['email'],
			'mobile'		  	=> $user_info['mobile'],
			'site_id'			=> $user_info['site_id'] ?? 1,
			'data'				=> $data['data'],
		]);
	}

	public static function publishBookOnBookstore(...$params) {
		list($data) = $params;

		log_kb([
			'Event::publishBookOnBookstore' => [$params, $data]
		]);

		if (empty($data['book_id'])) return;

		$CI =& get_instance();

		$CI->load->model('book/Book_model');
		$CI->load->model('user/User_model', 'user_model');

		$book_info = $CI->Book_model->get($data['book_id']);
		$user_info = $CI->user_model->get($book_info['user_id']);

		if (empty($user_info)) return;

		$CI->load->model('Alert_model');

		log_kb([
			'Event::publishBookOnBookstore::data' => $data
		]);

		$CI->Alert_model->genericMessageTemplate([
			'id'			  	=> $book_info['id'],
			'code'				=> 'publish_book_on_bookstore',
			'email'		   		=> $user_info['email'],
			'mobile'		  	=> $user_info['mobile'],
			'site_id'			=> $user_info['site_id'] ?? 1,
			'data'				=> $data['data'],
		]);
	}

	public static function publishBookWithoutOrder(...$params) {
		list($data) = $params;

		log_kb([
			'Event::publishBookWithoutOrder' => [$params, $data]
		]);

		if (empty($data['book_id'])) return;

		$CI =& get_instance();

		$CI->load->model('book/Book_model');
		$CI->load->model('user/User_model', 'user_model');

		$book_info = $CI->Book_model->get($data['book_id']);
		$user_info = $CI->user_model->get($book_info['user_id']);

		if (empty($user_info)) return;

		$CI->load->model('Alert_model');

		log_kb([
			'Event::publishBookWithoutOrder::data' => $data
		]);

		$CI->Alert_model->genericMessageTemplate([
			'id'			  	=> $book_info['id'],
			'code'				=> 'publish_book_without_order',
			'email'		   		=> $user_info['email'],
			'mobile'		  	=> $user_info['mobile'],
			'site_id'			=> $user_info['site_id'] ?? 1,
			'data'				=> $data['data'],
		]);
	}
	
	public static function authorRoyalty(...$params) {
		list($data) = $params;

		log_kb([
			'Event::authorRoyalty' => [$params, $data]
		]);

		if (empty($data['user_id'])) return;

		$CI =& get_instance();

		$CI->load->model('user/User_model', 'user_model');
		
		$user_info = $CI->user_model->get($data['user_id']);

		if (empty($user_info)) return;

		$CI->load->model('Alert_model');

		log_kb([
			'Event::authorRoyalty::data' => $data
		]);

		$CI->Alert_model->genericMessageTemplate([
			'id'			  	=> $user_info['id'],
			'code'				=> 'author_royalty',
			'email'		   		=> $user_info['email'],
			'mobile'		  	=> $user_info['mobile'],
			'site_id'			=> $user_info['site_id'] ?? 1,
			'data'				=> $data['data'],
		]);
	}

	public static function isbnAllotment(...$params) {
		list($data) = $params;

		log_kb([
			'Event::isbnAllotment' => [$params, $data]
		]);

		if (empty($data['book_id'])) return;

		$CI =& get_instance();

		$CI->load->model('book/Book_model');
		$CI->load->model('user/User_model', 'user_model');

		$book_info = $CI->Book_model->get($data['book_id']);
		$user_info = $CI->user_model->get($book_info['user_id']);

		if (empty($user_info)) return;

		$CI->load->model('Alert_model');

		if(!$this->db->get_where('unsubscribed', [
				'email'		=> $user_info['email'],
				'_deleted'	=> 0
			])->row_array()) {
				$email = $user_info['email'];
			} else {
				$email = '';
			}
		$site_id = (!empty($user_info['location']) && strtolower($user_info['location']) === 'india') ? 1 : 2;


		log_kb([
			'Event::isbnAllotment::data' => $data
		]);

		$CI->Alert_model->genericMessageTemplate([
			'id'			  	=> $book_info['id'],
			'code'				=> 'isbn_allotment',
			'email'		   		=> $email,
			'mobile'		  	=> $user_info['mobile'],
			'site_id'			=> $site_id ?? 1,
			'data'				=> $data['data'],
		]);
	}
	
	public static function tncUserImage(...$params) {
		list($data) = $params;

		log_kb([
			'Event::tncUserImage' => [$params, $data]
		]);

		if (empty($data['user_id'])) return;

		$CI =& get_instance();

		$CI->load->model('user/User_model', 'user_model');

		$user_info = $CI->user_model->get($data['user_id']);

		if (empty($user_info)) return;

		$CI->load->model('Alert_model');

		$data = array_merge($data['data'], [
			'author_name' 		=> trim($user_info['first_name'] . ' ' . $user_info['last_name']), 
		]);
		
		log_kb([
			'Event::tncUserImage::data' => $data
		]);

		$CI->Alert_model->genericMessageTemplate([
			'id'			  	=> $user_info['id'],
			'code'				=> 'tnc_user_image',
			'email'		   		=> $user_info['email'],
			'mobile'		  	=> $user_info['mobile'],
			'site_id'			=> $user_info['site_id'] ?? 1,
			'data'				=> $data,
		]);
	}

	public static function createWebNotification(...$params) {
		list($data) = $params;

		log_kb([
			'Event::createWebNotification' => [$params, $data]
		]);

		if (empty($data['user_id'])) return;

		$CI =& get_instance();

		$CI->load->model('user/User_model', 'user_model');
		$CI->load->model('common/WebNotification_model', 'web_notification_model');
		$CI->load->model('common/WebPushSubscriber_model', 'web_push_subscriber_model');

		$user_info = $CI->user_model->get($data['user_id']);

		if (empty($user_info)) return;

		log_kb([
			'Event::createWebNotification::data' => $data
		]);

		if ($web_token_info = $CI->web_push_subscriber_model->getByUser($user_info['id'])) {
			
			$payload = [
				'title'	=> $data['data']['title'] ?? 'Notification',
				'body'	=> $data['data']['message'] ?? 'You have a new notification.',
				'url'	=> $data['data']['url'] ?? '',
			];

			if ($data['data']['attachment_type']) {
				$attachment_types = [
					'IMAGE' => 'image',
				];

				$payload[$attachment_types[$data['data']['attachment_type']]] = $data['data']['attachment_file'];
			}

			$user_web_notification_id = $CI->web_notification_model->add([
				'user_id'			=> $user_info['id'],
				'notification_id'	=> $data['notification_id'],
				'type'				=> $data['type'],
				'unique_code'		=> uniqid(),
				'title'				=> $data['data']['title'] ?? 'Notification',
				'message'			=> $data['data']['message'] ?? 'You have a new notification.',
				'attachment_type'	=> $data['data']['attachment_type'] ?? '',
				'attachment_file'	=> $data['data']['attachment_file'],
				'status'			=> 0
			]);

			$payload['data'] = [
				'id'				=> $user_info['id'] ?? 0,
				'title'				=> $data['data']['title'] ?? 'Notification',
				'body'				=> $data['data']['message'] ?? 'You have a new notification.',
				'message'			=> $data['data']['message'] ?? 'You have a new notification.',
				'url'				=> $data['data']['url'] ?? '',
				'attachment_type'	=> $data['data']['attachment_type'] ?? '',
				'attachment_file'	=> $data['data']['attachment_file'],
				'date_added'		=> date('Y-m-d H:i:s'),
			];

			$result = send_webpush_notification(trim($web_token_info['token']), $payload);

			log_kb(['push_notifications::Webpush Notification ' => [
				'user_id'		=> $web_token_info['user_id'],
				'token'			=> $web_token_info['token'],
			]]);

			log_kb(['SendWebPush::webpush' => $result]);
		}
	}

	public static function createAppNotification(...$params) {
		list($data) = $params;

		log_kb([
			'Event::createAppNotification' => [$params, $data]
		]);

		if (empty($data['user_id'])) return;

		$CI =& get_instance();

		$CI->load->model('user/User_model', 'user_model');
		$CI->load->model('user/UserDeviceToken_model', 'user_device_token_model');
		$CI->load->model('user/UserAppNotification_model', 'user_app_notification_model');

		$user_info = $CI->user_model->get($data['user_id']);

		if (empty($user_info)) return;

		if ($token_info = $CI->user_device_token_model->getByUser($user_info['id'])) {

			$payload = [
				'title'	=> $data['data']['title'] ?? 'Notification',
				'body'	=> $data['data']['message'] ?? 'You have a new notification.',
				'url'	=> $data['data']['url'] ?? '',
			];

			$user_app_notification_id = $CI->user_app_notification_model->add([
				'user_id'			=> $user_info['id'],
				'title'				=> $data['data']['title'] ?? 'Notification',
				'url'				=> $data['data']['url'] ?? '',
				'body'				=> $data['data']['title'] ?? 'You have a new notification.',
				'message'			=> $data['data']['message'] ?? 'You have a new notification.',
				'attachment_type'	=> 0,
				'attachment_file'	=> '',
			]);

			$notification_info = $CI->user_app_notification_model->get($user_app_notification_id);


			$payload['data'] = [
				'id'				=> $notification_info['id'],
				'title'				=> $notification_info['title'],
				'body'				=> $notification_info['body'],
				'message'			=> $notification_info['message'],
				'url'				=> $notification_info['url'],
				'date_added'		=> $notification_info['date_added'],
			];

			$result = send_android_notification($token_info['device_token'], $payload);

			log_kb(['app_notifications:: ' => [
				'user_id'		=> $user_info['id'],
				'token'			=> $token_info['device_token'],
			]]);

			log_kb(['SendPush::AppNotification' => $result]);
		}
	}
}
