<?php defined('BASEPATH') OR exit('No direct script access allowed');

use Dompdf\Dompdf;

trait EventAlert {
	private function _eventMessageAlert($template = [], $data = []) {
		$subject 	= format_message_with_data($template['email']['subject'], $data);
		$message 	= format_message_with_data($template['email']['message'], $data);
		$email  	= $data['email'] ?? '';
		$mobile  	= $data['mobile'] ?? '';
		$email_attachments		= $data['email_attachments'] ?? [];
		$whatsapp_attachments	= $data['whatsapp_attachments'] ?? [];
		$data['title']		  	= $subject;
		$data['content']		= $message;

		$message 	= $this->load->view('common/mail/templates/event/' . ($template['email']['template'] ?? 'general') . '/index', $data, true);

		self::email(
			$email,
			$subject,
			$message,
			[],
			ENVIRONMENT === 'production'
				? ['communication@bribooks.com']
				: [],
			$email_attachments,
		);

		if (!empty($template['web_notification_id'])) {
			log_kb([
				'EventAlert::_createWebNotification::in' => [$template['web_notification_id']]
			]);

			$url = self::_createWebNotification($template['web_notification_id'], $data);

			if (!empty($url)) {
				$data['n_url'] = $url;
			}
		}

		if (!empty($template['whatsapp']['template'])) {
			$type 				= strtolower($template['whatsapp']['type'] ?? 'text');
			$whatsapp_payload 	= [
				'template_id'	=> $template['whatsapp']['template'],
				'template'		=> $template['whatsapp']['template'],
				'parameters'	=> self::_formatMarketingWhatsappMessage($template['whatsapp']['message'], $data),
			];

			if (in_array($type, ['cta']) && !empty($template['whatsapp']['cta'])) {
				$whatsapp_cta_var = self::_getCurlyVariables($template['whatsapp']['cta'], $data);

				$whatsapp_payload['buttons'] = [];

				foreach ($whatsapp_cta_var as $cta_variable) {
					$whatsapp_payload['buttons'][] = [
						'type'	 	=> 'URL',
						'text'	 	=> $cta_variable,
						'payload' 	=> $cta_variable
					];
				}
			}

			$attachment_type = [
				'document' 	=> 'DOC',
				'image'		=> 'IMAGE',
				'video'		=> 'VIDEO'
			];

			if (!empty($template['whatsapp']['attachment']) &&
				!empty($whatsapp_attachments[0]) &&
				in_array($type, ['document', 'image', 'video'])
			) {
				$whatsapp_payload['media'] = [
					'type'  	=> $attachment_type[$type],
					'url'		=> base_url(str_replace('/var/www/html', '', $whatsapp_attachments[0])),
					'fileName'	=> basename($whatsapp_attachments[0]),
				];
			} elseif (!empty($template['whatsapp']['attachment_file']) &&
					in_array($type, ['document', 'image', 'video'])
			) {
				$attachment_file = trim($template['whatsapp']['attachment_file']);

				$path_parts = pathinfo(strpos($attachment_file , 'uploads') !== false
					? $attachment_file
					: 'uploads/gallery/' . $attachment_file
				);

				$attachment_extension = [
					'document' 	=> 'pdf',
					'image' 	=> 'png',
					'video' 	=> 'mp4',
				];

				$extension  = strtolower($path_parts['extension'] ?? $attachment_extension[$type]);

				$file_name = sprintf('%s_%s.%s', date('Y_m_d'), time(), $extension);

				$whatsapp_payload['media'] = [
					'type' 		=> $attachment_type[$type],
					'url'		=> strpos($attachment_file, 'http') !== false
						? $attachment_file
						: str_replace('/var/www/html', '', base_url(strpos($attachment_file , 'uploads') !== false
							? $attachment_file
							: 'uploads/gallery/' . $attachment_file
						)),
					'fileName'	=> $file_name,
				];
			}

			self::sendOnextelWhatsappMessage($mobile, $whatsapp_payload);
		}

		$sms_template_info = $template['sms'] ?? '';

		if (!empty($sms_template_info['gateway']) && !empty($sms_template_info['message']) && !empty($sms_template_info['template'])) {
			if (!empty($data['url'])) {
				$short_code 	= gen_short_url([$data['url']])[$data['url']] ?? '';
				$data['url'] 	= str_replace('uat.', '', USER_URL) . 'BRBOKS/' . $short_code . '/';
			}

			if (!empty($data['n_url'])) {
				$short_code 	= gen_short_url([$data['n_url']])[$data['n_url']] ?? '';
				$data['n_url'] 	= str_replace('uat.', '', USER_URL) . 'BRBOKS/' . $short_code . '/';
			}

			$sms_message = format_message_with_data($sms_template_info['message'], $data);

			log_kb(['EventAlert::sms:' => [
				'mobile' 		=> $mobile,
				'message' 		=> $sms_message,
				'gateway' 		=> $sms_template_info['gateway'],
				'template_id'	=> $sms_template_info['template'],
			]]);

			self::sms([
				'mobile' 		=> $mobile,
				'message' 		=> $sms_message,
				'gateway' 		=> $sms_template_info['gateway'],
				'template_id'	=> $sms_template_info['template'],
			]);
		}

		$app_notification_info = $template['app_notification'] ?? '';

		if (!empty($app_notification_info['heading']) && !empty($app_notification_info['message'])) {
			self::_createAppNotification($app_notification_info, $data);
		}
	}

	public function eventSignup($event_id = 0, $user_id = 0) {}
	public function eventAuthorSignupCron($user_id = 0, $type = '', $event_id = '') {}
	public function categoryEventSignupCron($id = 0) {}

	public function eventAuthorSignupTnc($user_id = 0, $type = '', $event_id = 0){
		$this->load->model('user/User_model', 'user_model');

		if (empty($user_info = $this->user_model->get($user_id)) ) return;

		$template_event_id = $event_id;
		$email_template_id = 'email_user_tnc';

		$title			= self::formatEmailSubjectByEvent($email_template_id, $template_event_id) ?? '';

		if (empty($title)) return;

		$data['content']			= self::formatEmailMessageByEvent($email_template_id, [
			'author_name'			=> $user_info['first_name'] . ' ' . $user_info['last_name'],
		], $template_event_id);

		if (empty($data['content'])) return;

		$data['heading']		= '';
		$data['subheading']		= '';
		$data['site_id']		= 1;
		$data['parent_id']		= 0;
		$data['site_code']		= '';
		$data['link']			= '';
		$data['link_text']		= '';

		$message 				= $this->load->view('common/mail/templates/site/general', $data, true);

		$attachment		  	= [];

		$mobile = $user_info['mobile'];
		$email 	= $user_info['email'];

		$email && self::email(
			$email,
			$title,
			$message,
			[],
			(ENVIRONMENT === 'production') ? ['communication@bribooks.com'] : [],
			$attachment
		);

		$whatsapp_template_id 	= '495180443316896';
		$parameters 			= [
			ucwords($user_info['first_name'] . ' ' . $user_info['last_name']),
		];

		if (!empty($mobile) && !empty($whatsapp_template_id) && !empty($parameters)) {
			self::_sendWhatsappText(
				$mobile,
				[
					'template'		=> $whatsapp_template_id,
					'parameters'	=> $parameters,
				],
			);
		}
	}

	private function _createWebNotification($notification_id = 0, $data = []) {
		log_kb([
			'EventAlert::createWebNotification' => [$notification_id, $data]
		]);

		if (empty($data['user_id'])) return;

		$this->load->model('common/WebNotification_model', 'web_notification_model');
		$this->load->model('common/WebPushSubscriber_model', 'web_push_subscriber_model');
		$this->load->model('common/Notification_model', 'notification_model');

		if ($web_token_info = $this->web_push_subscriber_model->getByUser($data['user_id'])) {
			$notification_template_info = $this->notification_model->getById($notification_id);

			if (empty($notification_template_info)) return;

			$user_web_notification_id = $this->web_notification_model->add([
				'user_id'			=> $data['user_id'],
				'notification_id'	=> $notification_id,
				'type'				=> 'user',
				'unique_code'		=> uniqid(),
				'title'				=> format_message_with_data($notification_template_info['subject'], $data) ?? 'Notification',
				'message'			=> format_message_with_data($notification_template_info['message'], $data) ?? 'You have a new notification.',
				'attachment_type'	=> $notification_template_info['attachment_type'] ?? '',
				'attachment_file'	=> !empty($notification_template_info['attachment_file'])
						? ($this->config->item('cloudfront_url') . $this->config->item('s3_user_gallery') . $notification_template_info['attachment_file'])
						: '',
				'cta_button'		=> $notification_template_info['cta_button'] ?? '',
				'url'				=> format_message_with_data($notification_template_info['url'] ?? '', $data),
				'status'			=> 0
			]);

			$web_notification_info 	= $this->web_notification_model->get($user_web_notification_id);
			$url 					= USER_URL . 'nt/' . ($web_notification_info['unique_code'] ?? '') . '/';

			$payload = [
				'id'	=> $web_notification_info['id'] ?? 0,
				'title'	=> $web_notification_info['title'] ?? _l('Notification'),
				'body'	=> html_to_plain_text($web_notification_info['message']) ?? _li('You have a new notification.'),
				'url'	=> $url,
			];

			if ($web_notification_info['attachment_type']) {
				$attachment_types = [
					'IMAGE' => 'image',
				];

				$payload[$attachment_types[$web_notification_info['attachment_type']]] = $web_notification_info['attachment_file'];
			}

			$payload['data'] = [
				'id'				=> $web_notification_info['id'] ?? 0,
				'title'				=> $web_notification_info['title'] ?? 'Notification',
				'body'				=> $web_notification_info['title'] ?? 'You have a new notification.',
				'message'			=> $web_notification_info['message'] ?? 'You have a new notification.',
				'url'				=> $url,
				'attachment_type'	=> $web_notification_info['attachment_type'] ?? '',
				'attachment_file'	=> $web_notification_info['attachment_file'] ?? '',
				'date_added'		=> date('Y-m-d H:i:s'),
			];

			log_kb(['EventAlert::Webpush_Notification_payload ' => [
				'payload'		=> $payload
			]]);

			$result = send_webpush_notification(trim($web_token_info['token']), $payload);

			log_kb(['EventAlert::Webpush Notification ' => [
				'user_id'		=> $web_token_info['user_id'],
				'token'			=> $web_token_info['token'],
			]]);

			log_kb(['SendWebPush::webpush' => $result]);

			return $url;
		}
	}

	private function _createAppNotification($app_notification_info = 0, $data = []) {
		log_kb([
			'Event::createAppNotification' => [$app_notification_info, $data]
		]);

		if (empty($data['user_id'])) return;

		$this->load->model('user/UserDeviceToken_model', 'user_device_token_model');
		$this->load->model('user/UserAppNotification_model', 'user_app_notification_model');

		if ($token_info = $this->user_device_token_model->getByUser($data['user_id'])) {
			$user_app_notification_id = $this->user_app_notification_model->add([
				'user_id'			=> $data['user_id'],
				'title'				=> format_message_with_data($app_notification_info['heading'], $data) ?? _l('Notification'),
				'url'				=> '',
				'body'				=> '',
				'message'			=> format_message_with_data($app_notification_info['message'], $data) ?? _li('You have a new notification.'),
				'attachment_type'	=> 0,
				'attachment_file'	=> '',
			]);

			$notification_info = $this->user_app_notification_model->get($user_app_notification_id);

			$payload = [
				'id'	=> $notification_info['id'],
				'title'	=> $notification_info['title'] ?? _l('Notification'),
				'body'	=> $notification_info['message'] ?? _li('You have a new notification.'),
				'url'	=> '',
			];

			$payload['data'] = [
				'id'				=> $notification_info['id'],
				'title'				=> $notification_info['title'],
				'body'				=> $notification_info['body'],
				'message'			=> $notification_info['message'],
				'url'				=> $notification_info['url'] ?? '',
				'date_added'		=> $notification_info['date_added'],
			];

			$result = send_android_notification($token_info['device_token'], $payload);

			log_kb(['EventAlert::app_notifications:: ' => [
				'user_id'		=> $token_info['user_id'],
				'token'			=> $token_info['device_token'],
			]]);

			log_kb(['EventAlert::SendPush::AppNotification' => $result]);
		}
	}
}
