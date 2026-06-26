<?php
define('WEBHOOK_SECRET', 'homeart_mdw_2026');
define('DATA_FILE', __DIR__ . '/data/contacts.json');

if (($_GET['secret'] ?? '') !== WEBHOOK_SECRET) {
    http_response_code(403); exit('Forbidden');
}

$contacts = json_decode(file_get_contents(DATA_FILE), true) ?: [];

// Фильтруем служебные записи (test и т.п.)
$contacts = array_filter($contacts, fn($v) => isset($v['status']));

$stats = ['sent' => 0, 'replied' => 0, 'silent' => 0];
foreach ($contacts as $c) {
    $s = $c['status'] ?? 'sent';
    if (isset($stats[$s])) $stats[$s]++;
}
$total = count($contacts);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>HOMEART — MDW 2026 Воронка</title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: #f5f5f0; color: #1a1a1a; }
  header { background: #1a1a1a; color: #fff; padding: 16px 32px; display: flex; justify-content: space-between; align-items: center; }
  header h1 { font-size: 16px; font-weight: 500; letter-spacing: 0.05em; }
  header span { font-size: 12px; color: #999; }
  .stats { display: flex; gap: 16px; padding: 24px 32px; flex-wrap: wrap; }
  .stat { background: #fff; border-radius: 10px; padding: 20px 28px; border: 1px solid #e5e5e5; min-width: 140px; }
  .stat-value { font-size: 32px; font-weight: 600; }
  .stat-label { font-size: 12px; color: #666; margin-top: 4px; }
  .v-sent .stat-value { color: #6b7280; }
  .v-replied .stat-value { color: #22c55e; }
  .v-silent .stat-value { color: #f59e0b; }
  .v-total .stat-value { color: #1a1a1a; }
  .table-wrap { padding: 0 32px 32px; overflow-x: auto; }
  table { width: 100%; border-collapse: collapse; background: #fff; border-radius: 10px; overflow: hidden; border: 1px solid #e5e5e5; }
  th { background: #f9f9f7; padding: 12px 16px; text-align: left; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: #666; border-bottom: 1px solid #e5e5e5; }
  td { padding: 10px 16px; border-bottom: 1px solid #f0f0f0; font-size: 13px; }
  tr:last-child td { border-bottom: none; }
  tr:hover td { background: #fafaf8; }
  .badge { display: inline-block; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; }
  .badge-sent { background: #f3f4f6; color: #6b7280; }
  .badge-replied { background: #dcfce7; color: #166534; }
  .badge-silent { background: #fef3c7; color: #92400e; }
  .refresh { color: #999; font-size: 12px; padding: 0 32px 16px; }
</style>
</head>
<body>
<header>
  <h1>HOMEART — Milan Design Week 2026 — Воронка</h1>
  <span>Обновлено: <?= date('d.m.Y H:i') ?></span>
</header>

<div class="stats">
  <div class="stat v-total"><div class="stat-value"><?= $total ?></div><div class="stat-label">Всего лидов</div></div>
  <div class="stat v-sent"><div class="stat-value"><?= $stats['sent'] ?></div><div class="stat-label">Получили презентацию</div></div>
  <div class="stat v-replied"><div class="stat-value"><?= $stats['replied'] ?></div><div class="stat-label">Ответили (диалог)</div></div>
  <div class="stat v-silent"><div class="stat-value"><?= $stats['silent'] ?></div><div class="stat-label">Молчат (догоняющее)</div></div>
</div>

<p class="refresh">Обновите страницу для актуальных данных</p>

<div class="table-wrap">
<table>
  <thead>
    <tr>
      <th>#</th>
      <th>Имя / Chat ID</th>
      <th>Статус</th>
      <th>Получил TEXT 1</th>
      <th>Ответил</th>
      <th>Догоняющее отправлено</th>
    </tr>
  </thead>
  <tbody>
  <?php $i = 1; foreach ($contacts as $chatId => $c): ?>
    <tr>
      <td><?= $i++ ?></td>
      <td><?= htmlspecialchars($c['name'] ?: $chatId) ?></td>
      <td>
        <?php $s = $c['status'] ?? 'sent'; ?>
        <span class="badge badge-<?= $s ?>">
          <?= ['sent' => 'Получил', 'replied' => 'Ответил', 'silent' => 'Молчит'][$s] ?? $s ?>
        </span>
      </td>
      <td><?= $c['sentAt'] ? date('d.m H:i', strtotime($c['sentAt'])) : '—' ?></td>
      <td><?= $c['repliedAt'] ? date('d.m H:i', strtotime($c['repliedAt'])) : '—' ?></td>
      <td><?= $c['followUpSent'] ? '✅ ' . date('d.m H:i', strtotime($c['followUpSentAt'] ?? '')) : '—' ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$total): ?>
    <tr><td colspan="6" style="text-align:center;color:#999;padding:32px">Пока нет данных — ждём первых лидов</td></tr>
  <?php endif; ?>
  </tbody>
</table>
</div>
</body>
</html>
