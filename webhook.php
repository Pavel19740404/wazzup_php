<?php
define('API_KEY',        '08f13d57673e440591c36c5aaf7ace3f');
define('CHANNEL_ID',     '6cc8b1a1-a55a-4b55-8bf2-15705198d59a');
define('PRESENTATION',   'https://drive.google.com/file/d/1YEQlmA7j9KT3GSXeHW2MeDiFJeXpb1kU/view?usp=sharing');
define('DATA_FILE',      __DIR__ . '/data/contacts.json');
define('WEBHOOK_SECRET', 'homeart_mdw_2026');

// Проверка секрета (добавим в URL: /webhook.php?secret=homeart_mdw_2026)
if (($_GET['secret'] ?? '') !== WEBHOOK_SECRET) {
    http_response_code(403);
    exit('Forbidden');
}

const TEXT_1 = "Как и обещали, отправляем вам презентацию с самыми интересными новинками Milan Design Week 2026: https://drive.google.com/file/d/1YEQlmA7j9KT3GSXeHW2MeDiFJeXpb1kU/view\n\nЕсли у вас появятся вопросы по представленным коллекциям или вы работаете над проектом, будем рады помочь с подбором решений и проконсультировать по новинкам.\n\nТакже будем рады организовать для вас персональную встречу в шоуруме — познакомим с нашими экспозициями, расскажем о возможностях комплектации и обсудим ваш проект.\n\nЕсли возникнут вопросы — пишите, буду рада помочь.";

function loadContacts(): array {
    if (!file_exists(DATA_FILE)) return [];
    return json_decode(file_get_contents(DATA_FILE), true) ?: [];
}

function saveContacts(array $data): void {
    file_put_contents(DATA_FILE, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

function sendMessage(string $chatId, string $chatType, string $text): void {
    $payload = json_encode([
        'channelId' => CHANNEL_ID,
        'chatId'    => $chatId,
        'chatType'  => $chatType,
        'text'      => $text,
    ]);
    $ch = curl_init('https://api.wazzup24.com/v3/message');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . API_KEY, 'Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
    ]);
    curl_exec($ch);
    curl_close($ch);
}

function isTriggered(string $text): bool {
    $text = mb_strtolower($text);
    return str_contains($text, 'презентацию') || str_contains($text, 'milan design week');
}

// --- Основная логика ---
$input = file_get_contents('php://input');
$data  = json_decode($input, true);

if (empty($data['messages'])) {
    http_response_code(200);
    exit;
}

$contacts = loadContacts();

foreach ($data['messages'] as $msg) {
    if ($msg['isOutgoing'] ?? false) continue;

    $chatId   = (string)($msg['chatId'] ?? '');
    $chatType = $msg['chatType'] ?? 'telegram';
    $text     = $msg['text'] ?? '';
    $name     = $msg['senderName'] ?? '';

    if (!$chatId) continue;

    if (!isset($contacts[$chatId])) {
        // Новый контакт — ждём триггер
        if (isTriggered($text)) {
            sendMessage($chatId, $chatType, TEXT_1);
            $contacts[$chatId] = [
                'name'          => $name,
                'chatType'      => $chatType,
                'status'        => 'sent',       // mdw_lead + отправили TEXT 1
                'sentAt'        => date('c'),
                'repliedAt'     => null,
                'followUpSent'  => false,
            ];
        }
    } else {
        // Существующий контакт написал снова → mdw_replied
        if ($contacts[$chatId]['status'] === 'sent') {
            $contacts[$chatId]['status']    = 'replied';
            $contacts[$chatId]['repliedAt'] = date('c');
        }
    }
}

saveContacts($contacts);
http_response_code(200);
echo json_encode(['ok' => true]);
