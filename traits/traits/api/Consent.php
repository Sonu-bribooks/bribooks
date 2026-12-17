<?php defined('BASEPATH') OR exit('No direct script access allowed');

trait Consent {
	public function saveUserConsent() {
		$this->form_validation->set_rules('consent_id', _l('consent_id'), 'trim|required');
		self::_runFormValidation();

        $this->load->library('user_agent');

		if (!$this->json) {
            $consent_info = $this->consent_model->get((int)$this->input->post('consent_id'));

            if (empty($consent_info)) {
                $this->json['error'] = _('invalid request');
                return;
            }
            
			$this->consent_audit_log_model->add([
                'consent_id' => $consent_info['id'] ?? 0,
				'user_id'   => (int)($this->session->userdata('user_id') ?? 0),
				'version'	=> $consent_info['version'],
                'ip'		=> $this->input->ip_address(),
				'platform'	=> $this->agent->platform() ?: 'unknown',
				'agent'		=> $this->agent->agent_string() ?: 'unknown',
			]);

			$this->json['success'] = _l('success');
		}
	}

	public function getConsent() {
		if (!$this->json) {
			$consent_data = [];

            if (!empty($consent_info = $this->consent_model->getActiveConsent())) {
                $consent_data = [
                    'id'        	=> $consent_info['id'],
                    'type'      	=> $consent_info['type'],
                    'title'     	=> $consent_info['title'],
					'version'		=> $consent_info['version'],
                    'content'   	=> $consent_info['content'],
                    'status'    	=> $consent_info['status'],
					'last_updated'	=> format_date($consent_info['date_modified'])
                ];
            }

			$this->json = $consent_data;
		}
	}

	public function userConsentWithdraw() {
		$this->form_validation->set_rules('consent_id', _l('consent_id'), 'trim|required|integer');

		self::_runFormValidation();

		if (!$this->json) {

			$user_consent_info = $this->consent_audit_log_model->get_all([
				'user_id'		=> (int)($this->session->userdata('user_id') ?? 0),
				'consent_id' 	=> (int)$this->input->post('consent_id'),
				'start' 	 	=> 0,
				'limit' 	 	=> 1
			])['rows'][0] ?? [];

			if (empty($user_consent_info)) {
				$this->json['error'] = _l('Consent record not found');
				return;
			}

			$this->consent_audit_log_model->delete($user_consent_info['id']);

			$this->json['success'] = _l('Consent withdrawn successfully');
		}
	}

	public function getUserConsent() {
		if (!$this->json) {
			$env_prefix 		= (ENVIRONMENT === 'production') ? 'live' : 'test';
			$user_id			= (int)($this->session->userdata('user_id') ?? 0);
			// $user_consent_cache_key 	= sprintf('%s_active_consent_%d', $env_prefix, $user_id);

			$this->load->library('Redis_lib');

			$consent_data = [];

			if (empty($consent_data)) {
				if (!empty($user_consent_info = $this->consent_audit_log_model->get_all([
					'user_id'		=> $user_id,
					'consent_id' 	=> (int)$this->input->post('consent_id'),
					'start' 	 	=> 0,
					'limit' 	 	=> 1,
					'sort'			=> 'consent_audit_log.date_added',
					'order'			=> 'DESC'
				])['rows'][0] ?? [])) {
					$consent_data = [
						'id'			=> $user_consent_info['id'],
						'version'		=> $user_consent_info['version'],
						'ip'	 		=> $user_consent_info['ip'],
						'date_added'	=> format_date($user_consent_info['date_added'])
					];
				}
			}

			$this->json = $consent_data ?? [];
		}
	}
}
