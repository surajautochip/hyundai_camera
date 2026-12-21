<?php
$otp_prefix = isset($base_prefix) ? $base_prefix : '/camera/';
$otp_dealer = array('web_server_ip' => '', 'live_chat_server' => '');
try {
    $CI =& get_instance();
    $CI->load->model('manage_cam_acess_model');
    $d = $CI->manage_cam_acess_model->get_dealership_details();
    if (is_array($d)) { $otp_dealer = array_merge($otp_dealer, $d); }
} catch (Throwable $e) {
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Track Your Vehicle : Verify to continue</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="<?= $otp_prefix ?>assets/css/style.css" rel="stylesheet">
<style type="text/css">
 .otp-wrap{display:flex;justify-content:center;padding:20px 0 10px}
 .otp-card{background:#fff;width:100%;max-width:400px;padding:28px 24px;border-radius:12px;box-shadow:0 4px 18px rgba(0,0,0,.15);text-align:center;border-top:4px solid #002c5f}
 .otp-card h2{margin:0 0 6px;color:#002c5f;font-size:21px}
 .otp-card p{color:#555;font-size:14px;margin:6px 0 16px}
 .otp-card button{width:100%;padding:12px;border:0;border-radius:6px;background:#002c5f;color:#fff;font-size:15px;font-weight:600;cursor:pointer;margin-top:10px}
 .otp-card button.link{background:none;color:#002c5f;text-decoration:underline;font-size:13px;font-weight:400;margin-top:6px}
 .otp-card button:disabled{opacity:.5;cursor:not-allowed}
 .otp-card input{width:100%;box-sizing:border-box;padding:12px;font-size:22px;letter-spacing:8px;text-align:center;border:1px solid #bbb;border-radius:6px}
 #msg{min-height:20px;font-size:13px;margin-top:12px}
 .otp-err{color:#c0392b}.otp-ok{color:#1e8449}
 #step2{display:none}
 body{display:flex;flex-direction:column;min-height:100vh}
 #portfolio{flex:1 0 auto;width:100%}
 footer{flex-shrink:0;margin-top:auto !important;margin-bottom:0 !important}
</style>
</head>
<body class="home-banner">
<?php
try {
    $this->load->view('includes/menu', array('dealer' => $otp_dealer, 'is_mobile' => false));
} catch (Throwable $e) {
}
?>
<section id="portfolio" style="padding-top:90px">
 <div class="container">
  <div class="otp-wrap">
   <div class="otp-card">
    <h2>Verify it's you</h2>
    <div id="step1">
     <p>Check your email, enter the verification code, and watch live!</p>
     <button id="sendBtn" onclick="sendCode()">Send code</button>
    </div>
    <div id="step2">
     <p id="sentTo">Enter the verification code we emailed you.</p>
     <input id="code" type="text" inputmode="numeric" maxlength="6" autocomplete="one-time-code" placeholder="------">
     <button id="verifyBtn" onclick="verifyCode()">Verify</button>
     <button id="resendBtn" class="link" onclick="sendCode()" disabled>Resend code</button>
    </div>
    <div id="msg"></div>
   </div>
  </div>
  <div class="row row-0-gutter image-container" style="margin-top:30px;margin-bottom:30px;">
   <p class="image-disply page-scroll noHover"><img src="<?= $otp_prefix ?>assets/images/logo.jpeg" alt="Hyundai" class="change"></p>
  </div>
 </div>
</section>
<footer>
  <div class="container text-center"></div>
</footer>
<script>
var TOKEN = <?php echo json_encode($token); ?>;
var BASE = location.origin + <?php echo json_encode($otp_prefix . 'index.php/'); ?>;
var timer = null;
function post(action, data) {
  var f = new FormData();
  for (var k in data) { f.append(k, data[k]); }
  return fetch(BASE + action, {method: 'POST', body: f, credentials: 'same-origin'}).then(function (r) { return r.json(); });
}
function say(t, ok) { var m = document.getElementById('msg'); m.className = ok ? 'otp-ok' : 'otp-err'; m.textContent = t; }
function countdown() {
  var s = 60, b = document.getElementById('resendBtn');
  b.disabled = true; clearInterval(timer);
  timer = setInterval(function () {
    s--; b.textContent = s > 0 ? 'Resend code (' + s + 's)' : 'Resend code';
    if (s <= 0) { clearInterval(timer); b.disabled = false; }
  }, 1000);
}
function sendCode() {
  var b = document.getElementById('sendBtn'); b.disabled = true; say('Sending...', true);
  post('otp_send', {token: TOKEN}).then(function (r) {
    b.disabled = false;
    if (r.status) {
      document.getElementById('step1').style.display = 'none';
      document.getElementById('step2').style.display = 'block';
      
      if (r.email) { document.getElementById('sentTo').textContent = 'Enter the verification code we sent to ' + r.email; }
      say('Verification code sent. It is valid for 5 minutes.', true); countdown();
      document.getElementById('code').focus();
    } else { say(r.message || 'Could not send the code', false); }
  }).catch(function () { b.disabled = false; say('Network error, please try again', false); });
}
function verifyCode() {
  var c = document.getElementById('code').value.trim(), b = document.getElementById('verifyBtn');
  if (!/^[0-9]{6}$/.test(c)) { say('Enter the verification code', false); return; }
  b.disabled = true; say('Checking...', true);
  post('otp_verify', {token: TOKEN, code: c}).then(function (r) {
    if (r.status) { say('Verified', true); location.reload(); }
    else { b.disabled = false; say(r.message || 'Wrong code', false); }
  }).catch(function () { b.disabled = false; say('Network error, please try again', false); });
}
document.getElementById('code').addEventListener('keydown', function (e) { if (e.key === 'Enter') { verifyCode(); } });
</script>
</body>
</html>
