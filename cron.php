<?php
// Follow-up отключён
exit(0);

define('API_KEY',    '08f13d57673e440591c36c5aaf7ace3f');
define('CHANNEL_ID', '6cc8b1a1-a55a-4b55-8bf2-15705198d59a');
define('DATA_FILE',  __DIR__ . '/data/contacts.json');
define('FOLLOW_UP_HOURS', 72);

function loadContacts(): array {
    if (!file_exists(DATA_FILE)) return [];
    return json_decode(file_get_contents(DATA_FILE), true) ?: [];
}

function saveContacts(array $data): void {
    file_put_contents(DATA_FILE, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

function sendMessage(string $chatId, string $chatType, string $text): bool {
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
    $result = curl_exec($ch);
    curl_close($ch);
    $decoded = json_decode($result, true);
    return isset($decoded['messageId']);
}

function getText2(string $name): string {
    $greeting = !empty(trim($name)) ? trim($name) . ', добрый день! 🤍' : 'Добрый день! 🤍';
    return $greeting . "\n\nУдалось познакомиться с презентацией новинок Milan Design Week 2026?\n\nЕсли у вас появились вопросы по представленным коллекциям или вы работаете над новым проектом, буду рада помочь.\n\nВ HOMEART мы комплектуем интерьеры под ключ и работаем с фабриками Италии, Европы и других стран, подбирая решения под задачи, бюджет и сроки проекта.\n\nПриглашаю вас на персональную встречу в шоуруме — познакомимся, обсудим ваш проект и подберём лучшие решения для его реализации.";
}

// --- Основная логика ---
$contacts = loadContacts();
$now      = time();
$sent     = 0;

foreach ($contacts as $chatId => &$contact) {
    if ($contact['status'] !== 'sent')      continue; // пропускаем replied и silent
    if ($contact['followUpSent'])           continue;
    if (empty($contact['sentAt']))          continue;

    $sentAt       = strtotime($contact['sentAt']);
    $hoursPassed  = ($now - $sentAt) / 3600;

    if ($hoursPassed >= FOLLOW_UP_HOURS) {
        $ok = sendMessage($chatId, $contact['chatType'] ?? 'telegram', getText2($contact['name'] ?? ''));
        if ($ok) {
            $contact['status']         = 'silent';
            $contact['followUpSent']   = true;
            $contact['followUpSentAt'] = date('c');
            $sent++;
        }
    }
}

saveContacts($contacts);
echo date('c') . " | Follow-ups sent: {$sent}\n";
