<?php defined('BASEPATH') or exit('No direct script access allowed');

trait CommunicationKit {
	private function _getCommunicationKit($data = []) {
		$stage 				= $data['stage'] ?? 'communication_kit';
		$event_info 		= $data['info'] ?? [];
		$country_info 		= $data['country_info'] ?? [];
		$event_type_info 	= $data['event_type_info'] ?? [];

		$info 				= $this->event_communication_kit_model->get_all([
			'event_id'	=> $event_info['id']
		])['rows'][0] ?? [];

		if (!empty($info['school'])) {
			$info['school'] = json_decode($info['school'], true);
		}

		if (!empty($info['user'])) {
			$info['user'] = json_decode($info['user'], true);
		}

		if (!empty($info['book'])) {
			$info['book'] = json_decode($info['book'], true);
		}

		if (!empty($info['wnp'])) {
			$info['wnp'] = json_decode($info['wnp'], true);
		}

		if (!empty($info['event_exhibition'])) {
			$info['event_exhibition'] = json_decode($info['event_exhibition'], true);
		}

		// User Kit
		$data['fields'][] = [
			'type'		=> 'group',
			'key'		=> 'user_communicaton_kit',
			'label'		=> _l('user_communicaton_kit'),
			'required'	=> false,
			'fields'	=> self::_renderUserCommunicationFields($info, 'user'),
			'variables'	=> ['site_id', 'school_id', 'event_id', 'name', 'grade', 'section', 'email', 'mobile', 'parent_name', 'username', 'buyer_book_name', 'buyer_book_author_name', 'reviewer_book_name', 'reviewer_book_author_name', 'password', 'state', 'city', 'student_url', 'event_slug', 'student_url_link', 'qrcode_url', 'school_dashboard_url', 'teacher_dashboard_url'],
		];

		$data['communication_kit_fields']['user_communication_kit'] = $this->load->view('backend/admin/event/stage/generic', $data, true);

		unset($data['fields']);

		// SCHOOL FIELDS ADD HERE
		$data['fields'][] = [
			'type'		=> 'group',
			'key'		=> 'school_communicaton_kit',
			'label'		=> _l('school_communicaton_kit'),
			'required'	=> false,
			'fields'	=> self::_renderSchoolCommunicationFields($info, 'school'),
			'variables'	=> ['site_id', 'school_id', 'event_id', 'authorized_person', 'school_name', 'owner_name', 'email', 'mobile', 'state', 'city', 'designation', 'student_url', 'qrcode_url', 'event_slug', 'qrcode_file', 'student_url_link', 'school_dashboard_url', 'teacher_dashboard_url', 'telecaller_name', 'telecaller_email', 'telecaller_mobile'],
		];

		$data['communication_kit_fields']['school_communication_kit'] = $this->load->view('backend/admin/event/stage/generic', $data, true);

		unset($data['fields']);

		// BOOK FIELDS ADD HERE
		$data['fields'][] = [
			'type'		=> 'group',
			'key'		=> 'book_communicaton_kit',
			'label'		=> _l('book_communicaton_kit'),
			'required'	=> false,
			'fields'	=> self::_renderBookCommunicationFields($info, 'book'),
			'variables'	=> ['book_name', 'author_name', 'book_slug', 'url', 'coupon_percent', 'duration', 'coupon', 'date', 'duration_time', 'event_id', 'book_id', 'user_id'],
		];

		$data['communication_kit_fields']['book_communicaton_kit'] = $this->load->view('backend/admin/event/stage/generic', $data, true);

		unset($data['fields']);

		// WNP Trigger
		$data['fields'][] = [
			'type'		=> 'group',
			'key'		=> 'wnp_communicaton_kit',
			'label'		=> _l('wnp_communicaton_kit'),
			'required'	=> false,
			'hide'		=> empty($info['wnp']),
			'fields'	=> self::_renderWNPCommunicationFields($info, 'wnp'),
			'variables' => ['first_name', 'date', 'no_pages'],
		];

		$data['communication_kit_fields']['wnp_communicaton_kit'] = $this->load->view('backend/admin/event/stage/generic', $data, true);

		unset($data['fields']);

		// EVENT EXHIBITION FIELDS ADD HERE
		$data['fields'][] = [
			'type'		=> 'group',
			'key'		=> 'event_exhibition',
			'label'		=> _l('event_exhibition'),
			'required'	=> false,
			'hide'		=> empty($info['event_exhibition']),
			'fields'	=> self::_renderExhibitionCommunicationFields($info, 'event_exhibition'),
			'variables'	=> ['event_id', 'mobile', 'email', 'first_name', 'last_name'],
		];

		$data['communication_kit_fields']['event_exhibition'] = $this->load->view('backend/admin/event/stage/generic', $data, true);

		unset($data['fields']);

		$data['action'] = !empty($info)
			? base_url('admin/ajax_event_communication_kit_crud/edit/' . $event_info['id'])
			: base_url('admin/ajax_event_communication_kit_crud/add/' . $event_info['id'])
		;

		$this->load->view(sprintf('backend/admin/event/stage/%s', $stage), $data);
	}

	public function ajax_event_communication_kit_crud($action = NULL, $id = 0) {
		$this->json = [];

		self::_validateEventCommunicationKitForm($id);

		if (empty($this->json['errors'])) {
			$data = $this->input->post(NULL, FALSE);

			foreach( $data['school'] as $index => $value) {
				$data['school'][$index]['email']['message'] = _allowSpecificHtmlTags($data['school'][$index]['email']['message']);
			}

			foreach( $data['user'] as $index => $value) {
				$data['user'][$index]['email']['message'] = _allowSpecificHtmlTags($data['user'][$index]['email']['message']);
			}

			foreach( $data['book'] as $index => $value) {
				$data['book'][$index]['email']['message'] = _allowSpecificHtmlTags($data['book'][$index]['email']['message']);
			}

			if (is_array($data['school'])) {
				$data['school'] = json_encode($data['school']);
			}

			if (is_array($data['user'])) {
				$data['user'] = json_encode($data['user']);
			}

			if (is_array($data['book'])) {
				$data['book'] = json_encode($data['book']);
			}

			if (is_array($data['wnp'])) {
				$data['wnp'] = json_encode($data['wnp']);
			}

			if (is_array($data['event_exhibition'])) {
				$data['event_exhibition'] = json_encode($data['event_exhibition']);
			}

			$data['event_id'] = (int)$id;

			if (!empty($info = $this->event_communication_kit_model->get_all([
				'event_id'	=> $id,
			])['rows'][0] ?? [])) {
				$this->event_communication_kit_model->edit($info['id'], $data);
			} else {
				$this->event_communication_kit_model->add($data);
			}
		}

		if (!empty($this->json['errors'])) {
			$this->json['error'] 	= _l('error_occured');
		} else {
			$this->json['success'] 	= _l('success');
		}

		output_json($this->json);
	}

	private function _getAttachments($type = 'user') {
		if (in_array($type, ['user', 'school', 'teacher'])) {
			return [
				[
					'label'	=> _l('leaflet'),
					'value'	=> 'leaflet',
				],
				[
					'label'	=> _l('user_kit'),
					'value'	=> 'user',
				],
				[
					'label'	=> _l('teacher_kit'),
					'value'	=> 'teacher',
				],
				[
					'label'	=> _l('ebrochure'),
					'value'	=> 'ebrochure',
				],
			];
		}

		if (in_array($type, ['book', 'wnp'])) {
			return [
				[
					'label'	=> _l('ami_personal_note'),
					'value'	=> 'personal_note',
				],
			];
		}

		if (in_array($type, ['event_exhibition'])) {
			return [
				[
					'label'	=> _l('invite_pass'),
					'value'	=> 'invite_pass',
				],
			];
		}
	}

	private function _renderCommunicationFields($index = 0, $info = [], $type = 'user') {
		$notification_template_info	= !empty($info[$type][$index]['web_notification_id'])
			? $this->notification_model->getById($info[$type][$index]['web_notification_id'] ?? 0)
			: [];

		return [
			[
				'type'		=> 'select',
				'key'		=> sprintf('%s[%d][email][template]', $type, $index),
				'label'		=> _l('email_template'),
				'required'	=> true,
				'value'		=> $info[$type][$index]['email']['template'] ?? 'general',
				'options'	=> [
					[
						'label'	=> _l('general'),
						'value'	=> 'general',
					],
					[
						'label'	=> _l('us'),
						'value'	=> 'us',
					],
				],
			],
			[
				'type'		=> 'text',
				'key'		=> sprintf('%s[%d][email][subject]', $type, $index),
				'label'		=> _l('email_subject'),
				'required'	=> false,
				'value'		=> $info[$type][$index]['email']['subject'] ?? '',
			],
			[
				'type'		=> 'html',
				'key'		=> sprintf('%s[%d][email][message]', $type, $index),
				'label'		=> _l('email_message'),
				'required'	=> false,
				'value'		=> $info[$type][$index]['email']['message'] ?? '',
			],
			[
				'type'		=> 'checkbox',
				'key'		=> sprintf('%s[%d][email][attachment][]', $type, $index),
				'label'		=> _l('email_attachment'),
				'required'	=> false,
				'value'		=> $info[$type][$index]['email']['attachment'] ?? [],
				'options'	=> self::_getAttachments($type),
			],
			[
				'type'		=> 'select',
				'key'		=> sprintf('%s[%d][whatsapp][type]', $type, $index),
				'label'		=> _l('whatsapp_type'),
				'required'	=> true,
				'value'		=> $info[$type][$index]['whatsapp']['type'] ?? '',
				'options'	=> [
					[
						'label'	=> _l('text'),
						'value'	=> 'text',
					],
					[
						'label'	=> _l('cta'),
						'value'	=> 'cta',
					],
					[
						'label'	=> _l('document'),
						'value'	=> 'document',
					],
					[
						'label'	=> _l('image'),
						'value'	=> 'image',
					],
					[
						'label'	=> _l('video'),
						'value'	=> 'video',
					],
				],
			],
			[
				'type'		=> 'text',
				'key'		=> sprintf('%s[%d][whatsapp][template]', $type, $index),
				'label'		=> _l('whatsapp_template_id'),
				'required'	=> false,
				'value'		=> $info[$type][$index]['whatsapp']['template'] ?? '',
			],
			[
				'type'		=> 'text',
				'key'		=> sprintf('%s[%d][whatsapp][cta]', $type, $index),
				'label'		=> _l('whatsapp_cta'),
				'required'	=> false,
				'value'		=> $info[$type][$index]['whatsapp']['cta'] ?? '',
			],
			[
				'type'		=> 'textarea',
				'key'		=> sprintf('%s[%d][whatsapp][message]', $type, $index),
				'label'		=> _l('whatsapp_template_message'),
				'required'	=> false,
				'value'		=> $info[$type][$index]['whatsapp']['message'] ?? '',
			],
			[
				'type'		=> 'image',
				'key'		=> sprintf('%s[%d][whatsapp][attachment_file]', $type, $index),
				'label'		=> _l('whatsapp_custom_attachment'),
				'required'	=> false,
				'value'		=> $info[$type][$index]['whatsapp']['attachment_file'] ?? '',
			],
			[
				'type'		=> 'select',
				'key'		=> sprintf('%s[%d][whatsapp][attachment]', $type, $index),
				'label'		=> _l('whatsapp_attachment'),
				'required'	=> false,
				'value'		=> $info[$type][$index]['whatsapp']['attachment'] ?? '',
				'options'	=> self::_getAttachments($type),
			],
			[
				'type'		=> 'text',
				'key'		=> sprintf('%s[%d][sms][template]', $type, $index),
				'label'		=> _l('sms_template_id'),
				'required'	=> false,
				'value'		=> $info[$type][$index]['sms']['template'] ?? '',
			],
			[
				'type'		=> 'textarea',
				'key'		=> sprintf('%s[%d][sms][message]', $type, $index),
				'label'		=> _l('sms_template_message'),
				'required'	=> false,
				'value'		=> $info[$type][$index]['sms']['message'] ?? '',
			],
			[
				'type'		=> 'select',
				'key'		=> sprintf('%s[%d][sms][gateway]', $type, $index),
				'label'		=> _l('sms_template_gateway'),
				'required'	=> false,
				'value'		=> $info[$type][$index]['sms']['gateway'] ?? '',
				'options'	=> array_map(fn($item) => ['label' => $item['name'], 'value' => $item['code']], SMS_GATEWAYS),
			],
			[
				'type'		=> 'text',
				'key'		=> sprintf('%s[%d][app_notification][heading]', $type, $index),
				'label'		=> _l('app_notification_heading'),
				'required'	=> false,
				'value'		=> $info[$type][$index]['app_notification']['heading'] ?? '',
			],
			[
				'type'		=> 'textarea',
				'key'		=> sprintf('%s[%d][app_notification][message]', $type, $index),
				'label'		=> _l('app_notification_message'),
				'required'	=> false,
				'value'		=> $info[$type][$index]['app_notification']['message'] ?? '',
			],
			[
				'type'		=> 'select2',
				'key'		=> sprintf('%s[%d][web_notification_id]', $type, $index),
				'label'		=> _l('web_notification'),
				'required'	=> false,
				'value'		=> [
					'value' => $info[$type][$index]['web_notification_id'] ?? '',
					'label' => $notification_template_info['subject'] ?? '',
				],
				'ajax_url'	=> base_url('admin/ajax_search_notification'),
			]
		];
	}

	private function _renderUserCommunicationFields($info = [], $type = 'user') {
		$fields 	= [];
		$items 		= $info[$type] ?? [''];
		$index 		= 0;

		foreach ($items as $item) {
			$fields[] = array_merge([
				[
					'type'		=> 'multi_select2',
					'key'		=> sprintf('%s[%d][tags]', $type, $index),
					'label'		=> _l('tags'),
					'required'	=> false,
					'value'		=> !empty($info[$type][$index]['tags']) ? array_map(fn($item) => [
						'value' => $item,
						'label' => $item
					], $info[$type][$index]['tags']) : '',
					'options'	=> [],
					'ajax_url'	=> base_url('admin/ajax_search_user_tag/text')
				],
			], self::_renderCommunicationFields($index, $info, $type));

			++$index;
		}

		return $fields;
	}

	private function _renderSchoolCommunicationFields($info = [], $type = 'user') {
		$fields 	= [];
		$items 		= $info[$type] ?? [''];

		$group_regions = array_map(function($region) {
			return [
				'label' => $region['name'],
				'value' => $region['id']
			];
		}, $this->group_region_model->get_all()['rows']);

		array_unshift($group_regions, [
			'label' => 'ALL',
			'value' => 'ALL'
		]);

		$tags = array_map(function($tag) {
			return [
				'label' => $tag['name'],
				'value' => $tag['name']
			];
		}, $this->school_tag_model->get_all()['rows']);

		$index = 0;

		foreach ($items as $item) {
			$fields[] = array_merge([
				[
					'type'		=> 'select',
					'key'		=> sprintf('%s[%d][region]', $type, $index),
					'label'		=> _l('group_region'),
					'required'	=> false,
					'value'		=> $info[$type][$index]['region'] ?? '',
					'options'	=> $group_regions,
				],
				[
					'type'		=> 'multi_select2',
					'key'		=> sprintf('%s[%d][tags]', $type, $index),
					'label'		=> _l('tags'),
					'required'	=> false,
					'value'		=> !empty($info[$type][$index]['tags']) ? array_map(fn($item) => [
						'value' => $item,
						'label' => $item
					], $info[$type][$index]['tags']) : '',
					'options'	=> $tags,
					'ajax_url'	=> base_url('admin/ajax_search_school_tag/text')
				],
			], self::_renderCommunicationFields($index, $info, $type));

			++$index;
		}

		return $fields;
	}

	private function _renderBookCommunicationFields($info = [], $type = 'book') {
		$fields 	= [];

		$items 		= $info[$type] ?? [''];

		$index = 0;

		foreach ($items as $item) {
			$fields[] = array_merge([
				[
					'type'		=> 'select',
					'key'		=> sprintf('%s[%d][template_type]', $type, $index),
					'label'		=> _l('template_type'),
					'required'	=> true,
					'value'		=> $info[$type][$index]['template_type'] ?? '',
					'options'	=> [
						[
							'label'	=> _l('debut_book_publish'),
							'value'	=> 'debut_book_publish',
						]
					],
				],
				[
					'type'		=> 'text',
					'key'		=> sprintf('%s[%d][template_name]', $type, $index),
					'label'		=> _l('template_name'),
					'required'	=> false,
					'value'		=> $info[$type][$index]['template_name'] ?? '',
				],
				[
					'type'		=> 'text',
					'key'		=> sprintf('%s[%d][coupon_percent]', $type, $index),
					'label'		=> _l('coupon_percent'),
					'required'	=> false,
					'value'		=> $info[$type][$index]['coupon_percent'] ?? '',
				],
				[
					'type'		=> 'text',
					'key'		=> sprintf('%s[%d][max_quantity]', $type, $index),
					'label'		=> _l('max_quantity'),
					'required'	=> false,
					'value'		=> $info[$type][$index]['max_quantity'] ?? '',
				],
				[
					'type'		=> 'text',
					'key'		=> sprintf('%s[%d][coupon_duration]', $type, $index),
					'label'		=> _l('coupon_duration'),
					'required'	=> false,
					'value'		=> $info[$type][$index]['coupon_duration'] ?? '',
				],
				[
					'type'		=> 'text',
					'key'		=> sprintf('%s[%d][alert_duration]', $type, $index),
					'label'		=> _l('alert_duration'),
					'required'	=> false,
					'value'		=> $info[$type][$index]['alert_duration'] ?? '',
				],
				[
					'type'		=> 'select',
					'key'		=> sprintf('%s[%d][duration_type]', $type, $index),
					'label'		=> _l('duration_type'),
					'required'	=> true,
					'value'		=> $info[$type][$index]['duration_type'] ?? 'minutes',
					'options'	=> [
						[
							'label'	=> _l('minutes'),
							'value'	=> 'minutes',
						],
						[
							'label'	=> _l('hours'),
							'value'	=> 'hours',
						],
						[
							'label'	=> _l('days'),
							'value'	=> 'days',
						],
					],
				],
				[
					'type'		=> 'select',
					'key'		=> sprintf('%s[%d][alert_condition]', $type, $index),
					'label'		=> _l('alert_condition'),
					'required'	=> true,
					'value'		=> $info[$type][$index]['alert_condition'] ?? 'book_published',
					'options'	=> [
						[
							'label'	=> _l('book_published'),
							'value'	=> 'book_published',
						],
						[
							'label'	=> _l('coupon_created'),
							'value'	=> 'coupon_created',
						],
						[
							'label'	=> _l('coupon_not_used'),
							'value'	=> 'coupon_not_used',
						],
						[
							'label'	=> _l('coupon_used'),
							'value'	=> 'coupon_used',
						],
						[
							'label'	=> _l('parent_kit'),
							'value'	=> 'parent_kit',
						],
					],
				],
				[
					'type'		=> 'text',
					'key'		=> sprintf('%s[%d][book_version]', $type, $index),
					'label'		=> _l('version'),
					'required'	=> false,
					'value'		=> $info[$type][$index]['book_version'] ?? '',
				],
				[
					'type'		=> 'select',
					'key'		=> sprintf('%s[%d][repeat]', $type, $index),
					'label'		=> _l('repeat'),
					'required'	=> true,
					'value'		=> $info[$type][$index]['repeat'] ?? '0',
					'options'	=> [
						[
							'label'	=> _l('YES'),
							'value'	=> '1',
						],
						[
							'label'	=> _l('NO'),
							'value'	=> '0',
						],
					],
				],
			], self::_renderCommunicationFields($index, $info, $type));

			++$index;
		}

		return $fields;
	}

	private function _renderWNPCommunicationFields($info = [], $type = 'wnp') {
		$fields 	= [];

		$items 		= $info[$type] ?? [''];

		$index = 0;

		foreach ($items as $item) {
			$fields[] = array_merge([
				[
					'type'		=> 'text',
					'key'		=> sprintf('%s[%d][no_pages]', $type, $index),
					'label'		=> _l('no_pages'),
					'required'	=> false,
					'value'		=> $info[$type][$index]['no_pages'] ?? '',
				],
				[
					'type'		=> 'select',
					'key'		=> sprintf('%s[%d][duration_type]', $type, $index),
					'label'		=> _l('duration_type'),
					'required'	=> true,
					'value'		=> $info[$type][$index]['duration_type'] ?? 'minutes',
					'options'	=> [
						[
							'label'	=> _l('minutes'),
							'value'	=> 'minutes',
						],
						[
							'label'	=> _l('hours'),
							'value'	=> 'hours',
						],
						[
							'label'	=> _l('days'),
							'value'	=> 'days',
						],
					],
				],
				[
					'type'		=> 'number',
					'key'		=> sprintf('%s[%d][alert_duration]', $type, $index),
					'label'		=> _l('alert_duration'),
					'required'	=> false,
					'value'		=> $info[$type][$index]['alert_duration'] ?? '',
				],
				[
					'type'		=> 'select',
					'key'		=> sprintf('%s[%d][alert_condition]', $type, $index),
					'label'		=> _l('alert_condition'),
					'required'	=> false,
					'value'		=> $info[$type][$index]['alert_condition'] ?? '',
					'options'	=> [
						[
							'label'	=> _l('=='),
							'value'	=> '==',
						],
						[
							'label'	=> _l('>'),
							'value'	=> '>',
						],
						[
							'label'	=> _l('<'),
							'value'	=> '<',
						],
						[
							'label'	=> _l('>='),
							'value'	=> '>=',
						],
						[
							'label'	=> _l('<='),
							'value'	=> '<=',
						],
					],
				],
			], self::_renderCommunicationFields($index, $info, $type));

			++$index;
		}

		return $fields;
	}

	private function _renderExhibitionCommunicationFields($info = [], $type = 'event_exhibition') {
		$fields 	= [];

		$items 		= $info[$type] ?? [''];

		$index = 0;

		foreach ($items as $item) {
			$fields[] = array_merge([
				[
					'type'		=> 'select',
					'key'		=> sprintf('%s[%d][type]', $type, $index),
					'label'		=> _l('user_type'),
					'required'	=> true,
					'value'		=> $info[$type][$index]['type'] ?? '',
					'options'	=> [
						[
							'label'	=> _l('user'),
							'value'	=> 'user',
						],
						[
							'label'	=> _l('school'),
							'value'	=> 'school',
						],
						[
							'label'	=> _l('teacher'),
							'value'	=> 'teacher',
						]
					],
				],
			], self::_renderCommunicationFields($index, $info, $type));

			++$index;
		}

		return $fields;
	}

	private function _validateEventCommunicationKitForm($id = 0) {
		$valid = $this->form_validation->run();

		!$valid && ($this->json['errors'] = $this->form_validation->error_array());
	}
}
