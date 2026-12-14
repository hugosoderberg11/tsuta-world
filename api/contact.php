<?php
// Xserver / Apache handler for POST /api/contact.
// Vercel continues to use api/contact.js. This file is not a Vercel function.
header('Content-Type: application/json; charset=utf-8');

function respond($status, $payload) {
  http_response_code($status);
  echo json_encode($payload, JSON_UNESCAPED_UNICODE);
  exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  respond(405, array('error' => 'Method not allowed'));
}

$raw = file_get_contents('php://input');
$body = json_decode($raw, true);
if (!is_array($body)) {
  respond(400, array('error' => 'Invalid JSON'));
}

function field($body, $key) {
  return isset($body[$key]) ? trim((string) $body[$key]) : '';
}

if (field($body, 'website') !== '') {
  respond(200, array('ok' => true));
}

$required = array('company', 'name', 'jobTitle', 'phone', 'email', 'subject', 'message');
$missing = array();
foreach ($required as $key) {
  if (field($body, $key) === '') {
    $missing[] = $key;
  }
}
if ($missing) {
  respond(400, array('error' => '必須項目が未入力です', 'missing' => $missing));
}

$email = field($body, 'email');
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
  respond(400, array('error' => 'メールアドレスの形式が正しくありません'));
}

$labels = array(
  'company' => '会社名',
  'name' => 'お名前',
  'jobTitle' => '役職',
  'phone' => '電話番号',
  'email' => 'メールアドレス',
  'subject' => '件名',
  'message' => 'お問い合わせ内容',
);
$lines = array();
foreach ($labels as $key => $label) {
  $value = field($body, $key);
  if ($key === 'message') {
    $lines[] = $label . "：\n" . $value;
  } else {
    $lines[] = $label . '：' . $value;
  }
}
$block = implode("\n", $lines);
$to = 'info@tsuta-world.com';
$admin = "下記内容にてお問合せをいただきました\n\n" . $block;
$reply = "この度はお問い合わせいただきありがとうございます。\n内容を精査し、2~3営業日以内に返信いたします。\nなお、内容に対してご返信を控えさせていただく場合がございますこと、予めご了承くださいませ。\n\n■下記内容にて送信されました■\n\n" . $block;

mb_language('Japanese');
mb_internal_encoding('UTF-8');
$from = 'From: ' . $to . "\r\n" . 'Reply-To: ' . $email . "\r\n" . 'Content-Type: text/plain; charset=UTF-8';
$admin_ok = mb_send_mail($to, 'お問い合わせがありました', $admin, $from);
$reply_headers = 'From: ' . $to . "\r\n" . 'Content-Type: text/plain; charset=UTF-8';
$reply_ok = mb_send_mail($email, 'お問い合わせありがとうございます', $reply, $reply_headers);

if (!$admin_ok || !$reply_ok) {
  respond(502, array('error' => 'メール送信に失敗しました。お手数ですがお電話（03-6722-6776）にてご連絡ください。'));
}

respond(200, array('ok' => true, 'delivered' => true));
