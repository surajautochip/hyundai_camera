<?php
	$base_url_prefix = isset($base_prefix) ? $base_prefix : '/camera/';
	$url_scheme = isset($scheme) ? $scheme : (((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')) ? 'https' : 'http');
	$server_ip = !empty($dealer['live_chat_server']) ? $dealer['live_chat_server'] : '192.168.101.111:8079';
	$chat_scheme = (strpos($server_ip, '127.0.0.1') !== false || strpos($server_ip, 'localhost') !== false || strpos($server_ip, ':8069') !== false || strpos($server_ip, ':8079') !== false) ? 'http' : $url_scheme;
?>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">
<link href="<?= $base_url_prefix ?>assets/css/style.css" rel="stylesheet">
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.4.1/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/hls.js@latest"></script>
<script>window.CAM_BASE_URL = <?= json_encode($base_url_prefix . 'index.php/') ?>;</script>
<script src="<?= $base_url_prefix ?>assets/js/pingServer.js"></script>
<link rel="stylesheet" href="<?= $chat_scheme ?>://<?= $server_ip ?>/im_livechat/external_lib.css"/>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-MrcW6ZMFYlzcLA8Nl+NtUVF0sA7MsXsP1UyJoMp4YLEuNSfAP+JcXn/tWtIaxVXM" crossorigin="anonymous"></script>