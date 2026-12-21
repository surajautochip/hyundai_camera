<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Pages extends CI_Controller {

// ---- OTP gate (added). Set to false to switch the OTP off ----
const OTP_ENABLED = true;
private $otp_trusted_ips = array('192.168.0.11');

private function odoo_cfg($key = null, $default = null) {
	$odoo = $this->config->item('odoo');
	$is_dev = (defined('ENVIRONMENT') && ENVIRONMENT === 'development');
	if (!is_array($odoo)) {
		$odoo = array(
			'host' => $is_dev ? 'http://127.0.0.1:8069' : 'http://192.168.101.111:8079',
			'database' => $is_dev ? 'hyndai_db' : 'hyu_db',
			'user' => 'admin',
			'password' => 'admin',
		);
	}
	if ($key === null) {
		return $odoo;
	}
	return isset($odoo[$key]) ? $odoo[$key] : $default;
}

private function odoo_host() {
	$default_host = (defined('ENVIRONMENT') && ENVIRONMENT === 'development') ? 'http://127.0.0.1:8069' : 'http://192.168.101.111:8079';
	return rtrim((string) $this->odoo_cfg('host', $default_host), '/');
}

private function odoo_post_json($path, $payload, $timeout = 20) {
	$curl = curl_init();
	curl_setopt_array($curl, array(
		CURLOPT_URL => $this->odoo_host() . $path,
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_ENCODING => '',
		CURLOPT_MAXREDIRS => 10,
		CURLOPT_TIMEOUT => $timeout,
		CURLOPT_FOLLOWLOCATION => true,
		CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
		CURLOPT_CUSTOMREQUEST => 'POST',
		CURLOPT_POSTFIELDS => json_encode($payload),
		CURLOPT_HTTPHEADER => array(
			'Content-Type: application/json',
		),
	));
	$response = curl_exec($curl);
	curl_close($curl);
	return $response;
}

private function safe_json_message($response) {
	if (is_string($response) && $response !== '') {
		json_decode($response, true);
		if (json_last_error() === JSON_ERROR_NONE) {
			return $response;
		}
	}
	return json_encode(array('jsonrpc' => '2.0', 'result' => array()));
}

private function resolve_track_token($token_param = null) {
	$qs = isset($_SERVER['QUERY_STRING']) ? trim((string) $_SERVER['QUERY_STRING']) : '';
	if ($qs !== '') {
		if (strpos($qs, '=') !== false) {
			parse_str($qs, $qs_arr);
			if (!empty($qs_arr['token'])) {
				return $this->otp_clean($qs_arr['token']);
			}
			$first_key = (string) key($qs_arr);
			if ($first_key !== '' && $qs_arr[$first_key] === '') {
				return $this->otp_clean($first_key);
			}
		} else {
			return $this->otp_clean($qs);
		}
	}
	if (!empty($token_param)) {
		return $this->otp_clean($token_param);
	}
	$seg = $this->uri->segment(2);
	return !empty($seg) ? $this->otp_clean($seg) : '';
}

private function app_scheme() {
	if ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
		(!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')) {
		return 'https';
	}
	return 'http';
}

private function app_prefix() {
	$script_dir = str_replace('\\', '/', dirname(isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '/index.php'));
	$script_dir = rtrim($script_dir, '/');
	return ($script_dir === '' ? '/' : $script_dir . '/');
}

private function dealer_defaults($dealer) {
	$is_dev = (defined('ENVIRONMENT') && ENVIRONMENT === 'development');
	$host = !empty($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : ($is_dev ? '127.0.0.1:8085' : '192.168.101.111:4500');
	$odoo_chat = preg_replace('#^https?://#i', '', $this->odoo_host());
	$defaults = array(
		'name' => 'Hyundai Service',
		'web_server_ip' => $host,
		'live_chat_server' => $odoo_chat,
		'dir_name' => 'live',
		'cam_server' => $is_dev ? 'localhost:8088' : '192.168.101.111:8088',
	);
	$merged = $defaults;
	if (is_array($dealer)) {
		foreach ($dealer as $k => $v) {
			if ($v !== null && $v !== '') {
				$merged[$k] = $v;
			}
		}
	}
	if ($is_dev) {
		$merged['web_server_ip'] = $host;
		$merged['live_chat_server'] = $odoo_chat;
		$merged['cam_server'] = 'localhost:8088';
	}
	return $merged;
}

private function otp_secret() {
static $s = null;
if ($s === null) {
$f = APPPATH . 'config/otp_secret.php';
$s = is_file($f) ? (string) include $f : '';
}
return $s;
}

private function otp_clean($token) {
return preg_replace('/[^A-Za-z0-9]/', '', (string) $token);
}

private function otp_cookie_name($token) {
return 'otp_' . $this->otp_clean($token);
}

private function otp_sign($token, $exp) {
return hash_hmac('sha256', $this->otp_clean($token) . '|' . $exp, $this->otp_secret());
}

private function otp_ok($token) {
if (!self::OTP_ENABLED) { return true; }
if (in_array($_SERVER['REMOTE_ADDR'], $this->otp_trusted_ips, true)) { return true; }
$token = $this->otp_clean($token);
if ($token === '' || $this->otp_secret() === '') { return false; }
$name = $this->otp_cookie_name($token);
if (empty($_COOKIE[$name])) { return false; }
$parts = explode('.', (string) $_COOKIE[$name], 2);
if (count($parts) !== 2 || !ctype_digit($parts[0]) || (int) $parts[0] < time()) { return false; }
return hash_equals($this->otp_sign($token, $parts[0]), $parts[1]);
}

private function otp_guard($token) {
if (!$this->otp_ok($token)) {
http_response_code(401);
header('Content-Type: application/json');
echo json_encode(array('status' => false, 'message' => 'OTP verification required'));
exit;
}
}

private function otp_odoo($path, $params) {
$r = $this->odoo_post_json($path, $params, 20);
$j = json_decode((string) $r, true);
if (is_array($j) && isset($j['result']) && is_array($j['result'])) { return $j['result']; }
return array('status' => false, 'message' => 'Verification service unavailable, please try again');
}

private function otp_out($arr) {
header('Content-Type: application/json');
echo json_encode($arr);
exit;
}

public function otp_send() {
$token = $this->otp_clean($this->input->post('token', TRUE));
if ($token === '') { $this->otp_out(array('status' => false, 'message' => 'Invalid link')); }
$this->otp_out($this->otp_odoo('/live/otp/send', array('token' => $token)));
}

public function otp_verify() {
$token = $this->otp_clean($this->input->post('token', TRUE));
$code  = (string) $this->input->post('code', TRUE);
if ($token === '' || !preg_match('/^[0-9]{6}$/', $code)) {
$this->otp_out(array('status' => false, 'message' => 'Enter the 6-digit code'));
}
$res = $this->otp_odoo('/live/otp/verify', array('token' => $token, 'code' => $code));
if (!empty($res['status'])) {
$exp = time() + 7200;
setcookie($this->otp_cookie_name($token), $exp . '.' . $this->otp_sign($token, $exp), $exp, '/', '', false, true);
}
$this->otp_out($res);
}

	public function index() {
		$this->load->model('manage_cam_acess_model');
		$data['dealer'] = $this->dealer_defaults($this->manage_cam_acess_model->get_dealership_details());
		$data['title'] = "Track Your Vehicle : Any where, Any Time";
		$data['active'] = "home";
		$data['error'] = 'Thank You';
		$data['token'] = '';
		$data['base_prefix'] = $this->app_prefix();
		$data['scheme'] = $this->app_scheme();
		$this->load->view('pages/home', $data);
	}

	public function track($token_param = null) { 
		$data['is_mobile'] = false;
		$ua = isset($_SERVER['HTTP_USER_AGENT']) ? strtolower($_SERVER['HTTP_USER_AGENT']) : '';
		if (strstr($ua, 'mobile') || strstr($ua, 'android')) {
		   $data['is_mobile'] = true;
		}
		$token = $this->resolve_track_token($token_param);
        if (!empty($token) && !$this->otp_ok($token)) {
            $this->load->model('manage_cam_acess_model');
            if (!empty($this->manage_cam_acess_model->get_bay_acess_info($token))) {
                $this->load->view('pages/otp_page', array(
					'token' => $this->otp_clean($token),
					'base_prefix' => $this->app_prefix(),
				));
                return;
            }
        }
        $data['error'] = '';
        $data['base_prefix'] = $this->app_prefix();
        $data['scheme'] = $this->app_scheme();
        $this->load->model('manage_cam_acess_model');
        $data['dealer'] = $this->dealer_defaults($this->manage_cam_acess_model->get_dealership_details());
        if(!empty($token)) {
			$data['vehicle'] 	= $this->manage_cam_acess_model->get_bay_acess_info($token);
			$total_camera = 0;
			if (!empty($data['vehicle']['ip1'])){
				$total_camera += 1;
			}
			if (!empty($data['vehicle']['ip2'])){
				$total_camera += 1;
			}
			if (!empty($data['vehicle']['ip3'])){
				$total_camera += 1;
			}
			if($total_camera > 0){
				$data['split_cnt'] = 12/$total_camera;
			} else{
				$data['split_cnt'] = 12;
			}
			$data['total_camera'] = $total_camera;

			$data['token'] 	= $token; 
			if(!empty($data['vehicle'])){
				$data['dealer'] = $this->dealer_defaults($this->manage_cam_acess_model->get_dealership_details_name($data['vehicle']['company_name']));
			}

			if (empty($data['vehicle'])) {
				$data['error'] = 'Thank You';
			}
		} else {
			$data['error'] = 'Thank You';
			$data['token'] = '';
		}
		$data['title'] = "Track Your Vehicle : Any where, Any Time";
		$data['active'] = "home";
		$this->load->view('pages/home', $data);
	}

	public function geturl() {

		try {
			$bay_info 	= $this->input->get();
			if (!is_array($bay_info)) {
				$bay_info = array();
			}
			foreach (array('customer_name', 'ip1', 'ip2', 'ip3', 'username1', 'password1', 'username2', 'password2', 'username3', 'password3', 'company_name', 'bay_name') as $_col) {
				if (!array_key_exists($_col, $bay_info) || $bay_info[$_col] === null) {
					$bay_info[$_col] = '';
				}
			}
			if (empty($bay_info['customer_name'])) {
				$bay_info['customer_name'] = 'Customer';
			} 
			$bay_info['token'] = uniqid();

			if (empty($bay_info['ip1']) && empty($bay_info['ip2']) && empty($bay_info['ip3'])){
				return send_json_response(array("status" => false, "message" => "Unable to get any camera IP address"));
			}
			if (!empty($bay_info['ip1']) && (empty($bay_info['username1']) || empty($bay_info['password1']))) {
				return send_json_response(array("status" => false, "message" => "Unable to get any camera 1 Username/Password"));
			}
			if (!empty($bay_info['ip2']) && (empty($bay_info['username2']) || empty($bay_info['password2']))) {
				return send_json_response(array("status" => false, "message" => "Unable to get any camera 2 Username/Password"));
			}
			if (!empty($bay_info['ip3']) && (empty($bay_info['username3']) || empty($bay_info['password3']))) {
				return send_json_response(array("status" => false, "message" => "Unable to get any camera 3 Username/Password"));
			}
			if (isset($bay_info['comany_name']) && empty($bay_info['comany_name'])) {
				return send_json_response(array("status" => false, "message" => "Unable to get any company name"));
			}
			if (isset($bay_info['company_name']) && empty($bay_info['company_name'])) {
				return send_json_response(array("status" => false, "message" => "Unable to get any company name"));
			}

			if (!empty($bay_info['bay_name']) && empty($bay_info['bay_name'])) {
				return send_json_response(array("status" => false, "message" => "Unable to get any bay name"));
			}
			// echo '<pre>'; print_r($bay_info); exit;
		    $this->load->model('manage_cam_acess_model');
		    $insert_id = $this->manage_cam_acess_model->insert_vehicle($bay_info);
		    $dealer_row = !empty($bay_info['company_name'])
		    	? $this->manage_cam_acess_model->get_dealership_details_name($bay_info['company_name'])
		    	: $this->manage_cam_acess_model->get_dealership_details();
		    $dealer = $this->dealer_defaults($dealer_row);

		   	if (!$insert_id) {
		   		return send_json_response(array("status" => false, "message" => "Unable to insert details, please try again"));
		   	} else {
		   		$scheme = $this->app_scheme();
		   		$prefix = $this->app_prefix();
				return send_json_response(array(
					"status" => true,
					"message" => "Vehicle details added successfully!",
					"token" => $bay_info['token'],
					"url" => urlencode($scheme . '://' . $dealer['web_server_ip'] . $prefix . 'index.php/track/?' . $bay_info['token']),
				));
		   	}
		} catch(Exception $e) {
		  	return send_json_response(array("status" => false, "message" => $e->getMessage()));
		}
	}

	public function update_vehicle_info($args) {

		$vechile_info = json_decode($args);
		if (empty($vechile_info['customer_name'])) {
			$vechile_info['customer_name'] = 'Customer';
		} 
		if (empty($vechile_info['token'])) {
			return send_json_response(array("status" => false, "message" => "Unable to get token"));
		}
		$token = $vechile_info['token'];
		unset($vechile_info['token']);

	    $this->load->model('manage_cam_acess_model');
		$vehicle = $this->manage_cam_acess_model->get_bay_acess_info($token);

		if (empty($vehicle)) {
			return send_json_response(array("status" => false, "message" => "Unable to get vehicle details with the provided token"));
		}
		$update = $this->manage_cam_acess_model->update_vehicle_info($token, $vechile_info);
		if ($update != -1){
			return send_json_response(array("status" => true, "message" => "Vehicle details updated successfully!"));
		} else {
			return send_json_response(array("status" => false, "message" => "Unable to update vehicle details, please try later!"));
		}
	}

	public function stop() {

		try {
			$data 	= $this->input->get();
			if (empty($data['token'])) {
				return send_json_response(array("status" => false, "message" => "Unable to get token"));
			}
			$this->load->model('manage_cam_acess_model');
			$delete = $this->manage_cam_acess_model->unlink_access_info($data['token']);

			if ($delete != -1) {
				return send_json_response(array("status" => true, "message" => "Updated the record successfully!"));
			}
		} catch(Exception $e) {
		  	return send_json_response(array("status" => false, "message" => $e->getMessage()));
		}
	}

	public function getFeedback(){
		$this->otp_guard($this->input->get('token'));
		$token 	= $this->input->get('token', TRUE);
		$response = $this->odoo_post_json('/live/customer/review', array('token' => $token), 15);
		return send_json_response(array("status" => true, "message" => $this->safe_json_message($response)));
	}

	public function updateFeedback(){
		$this->otp_guard($this->input->get('token'));
		$token 	= $this->input->get('token', TRUE);
		$count 	= $this->input->get('count', TRUE);
		$fdbk 	= $this->input->get('feedback', TRUE);
		$response = $this->odoo_post_json('/live/customer/review', array(
			'token' => $token,
			'review' => (string) $count,
			'feedback' => (string) $fdbk,
		), 15);
		return send_json_response(array("status" => true, "message" => $this->safe_json_message($response)));
	}

	public function getStages(){
		$this->otp_guard($this->input->get('token'));
		$token 	= $this->input->get('token', TRUE);
		$response = $this->odoo_post_json('/live/token/stages', array('token' => $token), 15);
		return send_json_response(array("status" => true, "message" => $this->safe_json_message($response)));
	}

	public function stopStreaming(){
		$this->otp_guard($this->input->get('token'));
		$token 	= $this->input->get('token', TRUE);
		$response = $this->odoo_post_json('/dms/live/stream/stop', array(
			'jsonrpc' => '2.0',
			'method' => 'call',
			'params' => array('token' => $token),
		), 15);
		return send_json_response(array("status" => true, "message" => $this->safe_json_message($response)));
	}

	public function pauseStreaming(){
		$this->otp_guard($this->input->get('token'));
		$token 	= $this->input->get('token', TRUE);
		$status = $this->input->get('status', TRUE);
		if (!$status) { $status = 'hold'; }
		$response = $this->odoo_post_json('/api/update_stream_status', array(
			'token' => $token,
			'status' => $status,
		), 10);
		return send_json_response(array("status" => true, "message" => $this->safe_json_message($response)));
	}

	public function no_view_receive(){
		$tok_check = $this->input->post('token') ? $this->input->post('token') : $this->resolve_track_token();
		$this->otp_guard($tok_check);
		$start_time = $this->input->post('start_time', TRUE);
		$token = $this->input->post('token', TRUE);
		if(!$token){
			$token = $this->resolve_track_token();
		}
		$default_db = (defined('ENVIRONMENT') && ENVIRONMENT === 'development') ? 'hyndai_db' : 'hyu_db';
		$data = [
			"db" => $this->odoo_cfg('database', $default_db),
			"user" => $this->odoo_cfg('user', 'admin'),
			"password" => $this->odoo_cfg('password', 'admin'),
			"start_time" => $start_time,
			"token" => $token,
		];
		$response = $this->odoo_post_json('/api/no_view_receive', $data, 15);
		return send_json_response(array("status" => true, "result" => $response));
	}


	public function no_view_receive_update(){
		$tok_check = $this->input->post('token') ? $this->input->post('token') : $this->resolve_track_token();
		$this->otp_guard($tok_check);
		$start_time = $this->input->post('start_time', TRUE);
		$token = $this->input->post('token', TRUE);
		$session_id = $this->input->post('session_id', TRUE);
		$end_time = $this->input->post('end_time', TRUE);

		if(!$token){
			$token = $this->resolve_track_token();
		}
		$default_db = (defined('ENVIRONMENT') && ENVIRONMENT === 'development') ? 'hyndai_db' : 'hyu_db';
		$data = [
			"db" => $this->odoo_cfg('database', $default_db),
			"user" => $this->odoo_cfg('user', 'admin'),
			"password" => $this->odoo_cfg('password', 'admin'),
			"start_time" => $start_time,
			"end_time" => $end_time,
			"token" => $token,
			"session_id" => $session_id,
		];
		$response = $this->odoo_post_json('/api/no_view_receive', $data, 15);
		return send_json_response(array("status" => true, "result" => $response));
	}

	public function getComponents(){
		$this->otp_guard($this->input->get('token'));
		$token 	= $this->input->get('token', TRUE);
		$response = $this->odoo_post_json('/live/token/product/components', array('token' => $token), 15);
		return send_json_response(array("status" => true, "message" => $this->safe_json_message($response)));

	}

	public function getCameraInfo() {
		$this->otp_guard(substr((string)$this->input->get('token'), 0, -2));

		try {
			$data = $this->input->get();
			if (empty($data['token'])) {
				return send_json_response(array('status' => false, 'message' => 'Unable to get token'));				
			}
			$camera = substr($data['token'], -1);
			$token  = substr($data['token'], 0, (strlen($data['token']) - 2));
			$this->load->model('manage_cam_acess_model');
			$bay_info = $this->manage_cam_acess_model->get_bay_acess_info($token);
			if($bay_info) {
				return send_json_response(array("status" => true, "camera_info" => array("ip" => $bay_info['ip'.$camera], "username" => $bay_info['username'.$camera], "password" => $bay_info['password'.$camera])));
			} else {
				return send_json_response(array("status" => false, "message" => "Unable to get camera details"));
			}

		} catch(Exception $e) {
		  	return send_json_response(array("status" => false, "message" => $e->getMessage()));
		}

	}
	
	public function getTokenStatus() {	
		try {
			$data 	= $this->input->get();
			if (empty($data['token'])) {
				return send_json_response(array('status' => false, 'message' => 'Unable to get token'));
			}
			$this->load->model('manage_cam_acess_model');
			$token_info = $this->manage_cam_acess_model->get_token_status($data['token']);			
			if (array_key_exists("active", $token_info)) {
				if ($token_info['active'] == 1) {
					send_json_response(array('status' => true, 'state' => 1, 'message' => 'Token is active'));
				} else {
					send_json_response(array('status' => false, 'state' => 0, 'message' => 'Token is not active'));
				}
			} else {
				send_json_response(array('status' => true, 'state' => 2, 'message' => 'Token is not available'));
			}		
		} catch(Exception $e) {
		  	return send_json_response(array('status' => false, 'message' => $e->getMessage()));
		}
	}
}
