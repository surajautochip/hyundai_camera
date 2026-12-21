<?php
	$base_url_prefix = isset($base_prefix) ? $base_prefix : '/camera/';
	$url_scheme = isset($scheme) ? $scheme : (((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')) ? 'https' : 'http');
	$js_token = isset($token) ? $token : '';
	$server_ip = !empty($dealer['live_chat_server']) ? $dealer['live_chat_server'] : '192.168.101.111:8079';
	$chat_scheme = (strpos($server_ip, '127.0.0.1') !== false || strpos($server_ip, 'localhost') !== false || strpos($server_ip, ':8069') !== false || strpos($server_ip, ':8079') !== false) ? 'http' : $url_scheme;
?>
<footer>
  <div class="container text-center">
    <!-- <p>&copy;Copyright <a href="https://www.hyundai.com/"><span>AutoEver</span></a></p> -->
  </div>
</footer>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/1.11.3/jquery.min.js"></script>
<script src="<?= $base_url_prefix ?>assets/js/bootstrap.min.js"></script>
<script src="<?= $base_url_prefix ?>assets/js/SmoothScroll.js"></script>
<script src="<?= $base_url_prefix ?>assets/js/theme-scripts.js"></script>
<script type="text/javascript" src="<?= $chat_scheme ?>://<?php echo $server_ip; ?>/im_livechat/external_lib.js"></script>
<script type="text/javascript" src="<?= $chat_scheme ?>://<?php echo $server_ip; ?>/im_livechat/loader/<?php echo $js_token; ?>"></script>
<script src="//maxcdn.bootstrapcdn.com/bootstrap/3.2.0/js/bootstrap.min.js"></script>