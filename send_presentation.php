<?php
define('API_KEY',        '08f13d57673e440591c36c5aaf7ace3f');
define('CHANNEL_ID',     '6cc8b1a1-a55a-4b55-8bf2-15705198d59a');
define('DATA_FILE',      __DIR__ . '/data/contacts.json');
define('WEBHOOK_SECRET', 'homeart_mdw_2026');

if (($_GET['secret'] ?? '') !== WEBHOOK_SECRET) {
    http_response_code(403); exit('Forbidden');
}

const TEXT_PRESENTATION = "Здравствуйте!\nБлагодарю за обращение.\n\nКак и обещали, представляем для вас презентацию с самыми интересными новинками Milan Design Week 2026: https://drive.google.com/file/d/1YEQlmA7j9KT3GSXeHW2MeDiFJeXpb1kU/view\n\nЕсли у вас появятся вопросы по представленным коллекциям или вы работаете над проектом, будем рады помочь с подбором решений и проконсультировать по новинкам.\n\nТакже будем рады организовать для вас персональную встречу в шоуруме — познакомим с нашими экспозициями, расскажем о возможностях комплектации и обсудим ваш проект.\n\nЕсли возникнут вопросы — пишите, буду рада помочь.";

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

// --- dry run mode: ?secret=...&dry=1 покажет список без отправки ---
$dry = ($_GET['dry'] ?? '0') === '1';

$contacts = loadContacts();
$sent = [];
$skipped = [];
$failed = [];

foreach ($contacts as $chatId => &$contact) {
    if (!isset($contact['status'])) continue;          // служебные записи
    if ($contact['presentationSent'] ?? false) {       // уже получили ссылку
        $skipped[] = $contact['name'] ?: $chatId;
        continue;
    }

    if ($dry) {
        $sent[] = ($contact['name'] ?: $chatId) . ' [dry]';
        continue;
    }

    $ok = sendMessage($chatId, $contact['chatType'] ?? 'telegram', TEXT_PRESENTATION);
    if ($ok) {
        $contact['presentationSent']   = true;
        $contact['presentationSentAt'] = date('c');
        $sent[] = $contact['name'] ?: $chatId;
    } else {
        $failed[] = $contact['name'] ?: $chatId;
    }
}

if (!$dry) {
    saveContacts($contacts);
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<title>Рассылка презентации</title>
<style>
  body { font-family: -apple-system, sans-serif; max-width: 600px; margin: 40px auto; padding: 0 20px; color: #1a1a1a; }
  h1 { font-size: 18px; margin-bottom: 24px; }
  .block { background: #f5f5f0; border-radius: 8px; padding: 16px 20px; margin-bottom: 16px; }
  .block h2 { font-size: 13px; font-weight: 600; margin-bottom: 8px; color: #666; text-transform: uppercase; letter-spacing: 0.05em; }
  ul { margin: 0; padding-left: 18px; font-size: 14px; line-height: 1.8; }
  .green { color: #166534; }
  .gray  { color: #6b7280; }
  .red   { color: #991b1b; }
  .dry-notice { background: #fef3c7; border-radius: 8px; padding: 12px 16px; font-size: 13px; margin-bottom: 16px; }
</style>
</head>
<body>
<h1>Рассылка презентации MDW 2026</h1>

<?php if ($dry): ?>
<div class="dry-notice">⚠️ Режим предпросмотра (dry=1) — сообщения <strong>не отправлены</strong>. Уберите &dry=1 из URL для реальной отправки.</div>
<?php endif; ?>

<div class="block">
  <h2 class="green">Отправлено: <?= count($sent) ?></h2>
  <?php if ($sent): ?><ul><?php foreach ($sent as $n): ?><li class="green"><?= htmlspecialchars($n) ?></li><?php endforeach; ?></ul><?php else: ?><p class="gray" style="font-size:13px">Нет новых получателей</p><?php endif; ?>
</div>

<?php if ($skipped): ?>
<div class="block">
  <h2 class="gray">Уже получили ссылку: <?= count($skipped) ?></h2>
  <ul><?php foreach ($skipped as $n): ?><li class="gray"><?= htmlspecialchars($n) ?></li><?php endforeach; ?></ul>
</div>
<?php endif; ?>

<?php if ($failed): ?>
<div class="block">
  <h2 class="red">Ошибка отправки: <?= count($failed) ?></h2>
  <ul><?php foreach ($failed as $n): ?><li class="red"><?= htmlspecialchars($n) ?></li><?php endforeach; ?></ul>
</div>
<?php endif; ?>

</body>
</html>
