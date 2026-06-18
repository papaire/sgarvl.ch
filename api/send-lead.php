<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$configPath = __DIR__ . '/config.php';
if (!is_file($configPath)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Configuration email manquante.']);
    exit;
}

$config = require $configPath;
$body = json_decode(file_get_contents('php://input') ?: '', true);
if (!is_array($body)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Requête invalide.']);
    exit;
}

$name = trim((string)($body['name'] ?? ''));
$email = trim((string)($body['email'] ?? ''));
$phone = trim((string)($body['phone'] ?? ''));
$subject = trim((string)($body['subject'] ?? 'Nouvelle demande SGARVL'));
$type = trim((string)($body['type'] ?? 'Demande site web'));
$bien = trim((string)($body['bien'] ?? "Chalais 3P · 53 m² · CHF 315'000.–"));
$message = trim((string)($body['message'] ?? '—'));

if ($name === '' || $email === '' || $phone === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Nom, email et téléphone requis.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Adresse email invalide.']);
    exit;
}

$apiKey = trim((string)($config['resend_api_key'] ?? ''));
$from = trim((string)($config['from'] ?? 'SGARVL <onboarding@resend.dev>'));
$to = trim((string)($config['to'] ?? 'info@sgarvl.ch'));

if ($apiKey === '') {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Configuration email manquante.']);
    exit;
}

function h(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$html = <<<HTML
<div style="font-family:Arial,sans-serif;color:#1B2F28;line-height:1.6;max-width:560px">
  <p style="margin:0 0 8px;font-size:12px;letter-spacing:2px;text-transform:uppercase;color:#B8924A">{TYPE}</p>
  <h2 style="margin:0 0 24px;font-size:22px;font-weight:600">{SUBJECT}</h2>
  <table style="width:100%;border-collapse:collapse;font-size:15px">
    <tr><td style="padding:10px 0;border-bottom:1px solid #E0D9CE;color:#666;width:120px">Nom</td><td style="padding:10px 0;border-bottom:1px solid #E0D9CE">{NAME}</td></tr>
    <tr><td style="padding:10px 0;border-bottom:1px solid #E0D9CE;color:#666">Email</td><td style="padding:10px 0;border-bottom:1px solid #E0D9CE"><a href="mailto:{EMAIL}">{EMAIL}</a></td></tr>
    <tr><td style="padding:10px 0;border-bottom:1px solid #E0D9CE;color:#666">Téléphone</td><td style="padding:10px 0;border-bottom:1px solid #E0D9CE">{PHONE}</td></tr>
    <tr><td style="padding:10px 0;border-bottom:1px solid #E0D9CE;color:#666">Bien</td><td style="padding:10px 0;border-bottom:1px solid #E0D9CE">{BIEN}</td></tr>
    <tr><td style="padding:10px 0;color:#666;vertical-align:top">Message</td><td style="padding:10px 0;white-space:pre-wrap">{MESSAGE}</td></tr>
  </table>
</div>
HTML;

$html = strtr($html, [
    '{TYPE}' => h($type),
    '{SUBJECT}' => h($subject),
    '{NAME}' => h($name),
    '{EMAIL}' => h($email),
    '{PHONE}' => h($phone),
    '{BIEN}' => h($bien),
    '{MESSAGE}' => h($message),
]);

$text = implode("\n", [
    $type,
    $subject,
    '',
    "Nom: {$name}",
    "Email: {$email}",
    "Téléphone: {$phone}",
    "Bien: {$bien}",
    "Message: {$message}",
]);

$payload = json_encode([
    'from' => $from,
    'to' => [$to],
    'reply_to' => $email,
    'subject' => $subject,
    'html' => $html,
    'text' => $text,
], JSON_UNESCAPED_UNICODE);

$ch = curl_init('https://api.resend.com/emails');
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
        'Authorization: Bearer ' . $apiKey,
        'Content-Type: application/json',
        'User-Agent: sgarvl.ch/1.0',
    ],
    CURLOPT_POSTFIELDS => $payload,
]);

$response = curl_exec($ch);
$status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$data = json_decode($response ?: '', true);
if ($status >= 200 && $status < 300) {
    echo json_encode(['success' => true, 'id' => $data['id'] ?? null]);
    exit;
}

$message = is_array($data) && isset($data['message']) ? (string)$data['message'] : 'Envoi impossible.';
http_response_code($status >= 400 ? $status : 502);
echo json_encode(['success' => false, 'message' => $message]);
