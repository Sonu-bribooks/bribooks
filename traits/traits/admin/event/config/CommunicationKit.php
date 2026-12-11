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

		if (!empty($info['event_exhibition'])) {
			$info['event_exhibition'] = json_decode($info['event_exhibition'], true);
		}

		// User Kit
		$data['fields'][] = [
			'type'		=> 'group',
			'key'		=> 'user_communicaton_kit',
			'label'		=> _l('user_communicaton_kit'),
			'required'	=> false,
			'accordion'	=> true,
			'fields'	=> self::_renderUserCommunicationFields($info, 'user'),
		];

		$data['communication_kit_fields']['user_communication_kit'] = $this->load->view('backend/admin/event/stage/generic', $data, true);

		unset($data['fields']);

		// SCHOOL FIELDS ADD HERE
		$data['fields'][] = [
			'type'		=> 'group',
			'key'		=> 'school_communicaton_kit',
			'label'		=> _l('school_communicaton_kit'),
			'required'	=> false,
			'accordion'	=> true,
			'fields'	=> self::_renderSchoolCommunicationFields($info, 'school'),
		];

		$data['communication_kit_fields']['school_communication_kit'] = $this->load->view('backend/admin/event/stage/generic', $data, true);

		unset($data['fields']);

		// BOOK FIELDS ADD HERE
		$data['fields'][] = [
			'type'		=> 'group',
			'key'		=> 'book_communicaton_kit',
			'label'		=> _l('book_communicaton_kit'),
			'required'	=> false,
			'accordion'	=> true,
			'fields'	=> self::_renderBookCommunicationFields($info, 'book'),
		];

		$data['communication_kit_fields']['book_communicaton_kit'] = $this->load->view('backend/admin/event/stage/generic', $data, true);

		unset($data['fields']);

		// EVENT EXHIBITION FIELDS ADD HERE
		$data['fields'][] = [
			'type'		=> 'group',
			'key'		=> 'event_exhibition',
			'label'		=> _l('event_exhibition'),
			'required'	=> false,
			'accordion'	=> true,
			'fields'	=> self::_renderExhibitionCommunicationFields($info, 'event_exhibition'),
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

		if (in_array($type, ['book'])) {
			return [
				[
					'label'	=> _l('personal_note'),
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
		$notification_template_info	= $this->notification_model->getById($info[$type][$index]['web_notification_id'] ?? 0) ?? [];
		return [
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
				'value'		=> $info[$type][$index]['app_notification']['template'] ?? '',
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
		$tags		= [
			[
				'label' => 'mobile',
				'value' => _l('mobile')
			],
			[
				'label' => 'laptop',
				'value' => _l('laptop')
			],
			[
				'label' => 'mobile_earlyaccess',
				'value' => _l('mobile_earlyaccess')
			],
			[
				'label' => 'laptop_earlyaccess',
				'value' => _l('laptop_earlyaccess')
			],
		];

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
					'options'	=> $tags,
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
					'value'		=> $info['event_exhibition'][$index]['type'] ?? '',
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
		// $this->form_validation->set_rules('user[laptop_email][subject]', _l('user_laptop_email_subject'), 'trim|required|min_length[3]|max_length[128]');
		// $this->form_validation->set_rules('user[laptop_email][message]', _l('user_laptop_email_message'), 'trim|required|min_length[3]|max_length[3000]');
		// $this->form_validation->set_rules('user[mobile_email][subject]', _l('user_mobile_email_subject'), 'trim|required|min_length[3]|max_length[128]');
		// $this->form_validation->set_rules('user[mobile_email][message]', _l('user_mobile_email_message'), 'trim|required|min_length[3]|max_length[3000]');

		$valid = $this->form_validation->run();

		!$valid && ($this->json['errors'] = $this->form_validation->error_array());
	}
}
