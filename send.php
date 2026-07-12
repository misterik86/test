<?php
// send.php — обработчик уведомлений для CRM в MAX
// Только POST-запросы
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(403);
    die("Доступ запрещён");
}

// Получаем данные из POST (JSON)
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    http_response_code(400);
    die("Неверный запрос");
}

$action   = $input['action'] ?? '';
$client   = $input['client'] ?? [];
$oldStatus = $input['oldStatus'] ?? '';

if (empty($action) || empty($client)) {
    http_response_code(400);
    die("Недостаточно данных");
}

// ----- НАСТРОЙКИ (ЗАМЕНИТЕ НА СВОИ) -----
$botToken = '';   // Токен от Master Bot
$chatId   = ;        // ID канала (или личного чата)
// -----------------------------------------

// Формируем сообщение в зависимости от действия
if ($action === 'add') {
    $text = "📋 **Новый клиент добавлен в CRM**\n\n";
    $text .= "👤 *ФИО:* " . ($client['name'] ?? '') . "\n";
    $text .= "📞 *Телефон:* " . ($client['phone'] ?? '') . "\n";
    $text .= "📌 *Статус:* " . ($client['status'] ?? '') . "\n";
} elseif ($action === 'status_change') {
    $text = "🔄 **Статус клиента изменён**\n\n";
    $text .= "👤 *ФИО:* " . ($client['name'] ?? '') . "\n";
    $text .= "📞 *Телефон:* " . ($client['phone'] ?? '') . "\n";
    $text .= "📌 *Старый статус:* $oldStatus\n";
    $text .= "📌 *Новый статус:* " . ($client['status'] ?? '') . "\n";
} else {
    http_response_code(400);
    die("Неизвестное действие");
}

// Отправляем через API MAX
$url = "https://platform-api.max.ru/messages?chat_id=" . (int)$chatId;
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Authorization: $botToken",
    "Content-Type: application/json"
]);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
    'text'   => $text,
    'format' => 'markdown'
]));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 5);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// Логируем в файл для отладки (опционально)
$logEntry = date('Y-m-d H:i:s') . " | HTTP $httpCode | Action: $action | Response: $response\n";
file_put_contents(__DIR__ . '/crm-debug.log', $logEntry, FILE_APPEND | LOCK_EX);

// Возвращаем статус
if ($httpCode >= 200 && $httpCode < 300) {
    http_response_code(200);
    echo json_encode(['status' => 'ok']);
} else {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'httpCode' => $httpCode]);
}
?>