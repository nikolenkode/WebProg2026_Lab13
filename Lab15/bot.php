<?php
require_once "vendor/autoload.php";

use TelegramBot\Api\BotApi;
use TelegramBot\Api\Types\ReplyKeyboardMarkup;
use TelegramBot\Api\Types\ReplyKeyboardRemove;

$token = "9067877557:AAENRN1Prafl5PuLNAo-DIJHvSfC6oflQp8";

if (!extension_loaded('pdo_sqlite')) {
    die("Не увімкнено pdo_sqlite у php.ini (extension=pdo_sqlite, extension=sqlite3)\n");
}

$buttons = [
    "Про мене" => "/me",
    "Час"      => "/time",
    "Привіт"   => "/hello",
    "Стоп"     => "/stop",
];

$bot = new BotApi($token);
$bot->setCurlOption(CURLOPT_SSL_VERIFYPEER, false);
$bot->setCurlOption(CURLOPT_SSL_VERIFYHOST, 0);

// ===== БД (SQLite) =====
$db = new PDO("sqlite:" . __DIR__ . "/log.db");
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec("CREATE TABLE IF NOT EXISTS messages (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER,
    username TEXT,
    msg_date TEXT,
    text TEXT
)");
$insert = $db->prepare(
    "INSERT INTO messages (user_id, username, msg_date, text) VALUES (?, ?, ?, ?)"
);

// ===== Клавіатура, варіант 11 =====
// звичайна, вертикальна (кожна кнопка в окремому рядку),
// розмір не змінювати (resize = false), залишати активною (oneTime = false)
$rows = [];
foreach (array_keys($buttons) as $label) {
    $rows[] = [$label];
}
$keyboard = new ReplyKeyboardMarkup($rows, false, false);

// Пропускаємо старі оновлення, що накопичились до запуску
$offset = 0;
$old = $bot->getUpdates(-1, 1, 0);
if (!empty($old)) {
    $offset = $old[0]->getUpdateId() + 1;
}

echo "Бот запущено. Щоб зупинити, надішліть боту /stop\n";

$running = true;
while ($running) {
    $updates = $bot->getUpdates($offset, 100, 30);

    foreach ($updates as $update) {
        $offset = $update->getUpdateId() + 1;

        $msg = $update->getMessage();
        if (!$msg || $msg->getText() === null) {
            continue;
        }

        $from   = $msg->getFrom();
        $chatId = $msg->getChat()->getId();
        $text   = $msg->getText();

        // Запис у БД
        $insert->execute([
            $from->getId(),
            trim($from->getFirstName() . " " . $from->getLastName()),
            date("Y-m-d H:i:s", $msg->getDate()),
            $text,
        ]);

        // Кнопка надсилає свій підпис, переводимо в команду
        $cmd = $buttons[$text] ?? $text;

        switch ($cmd) {
            case "/start":
                $bot->sendMessage($chatId, "Оберіть команду:", null, false, null, $keyboard);
                break;

            case "/me":
                $answer = "ID: " . $from->getId() . "\n"
                        . "Ім'я: " . $from->getFirstName() . "\n"
                        . "Прізвище: " . $from->getLastName() . "\n"
                        . "Username: @" . $from->getUsername() . "\n"
                        . "Мова: " . $from->getLanguageCode();
                $bot->sendMessage($chatId, $answer, null, false, null, $keyboard);
                break;

            case "/time":
                $bot->sendMessage($chatId, "Зараз: " . date("d.m.Y H:i:s"), null, false, null, $keyboard);
                break;

            case "/hello":
                $bot->sendMessage($chatId, "Привіт, " . $from->getFirstName() . "!", null, false, null, $keyboard);
                break;

            case "/stop":
                $bot->sendMessage($chatId, "Бота зупинено.", null, false, null, new ReplyKeyboardRemove());
                $running = false;
                break 2; // вихід з switch і з foreach

            default:
                $bot->sendMessage($chatId, "Невідома команда. Надішліть /start", null, false, null, $keyboard);
        }
    }
}

// Підтверджуємо оновлення, щоб /stop не прийшов знову
$bot->getUpdates($offset, 1, 0);
echo "Бот зупинено.\n";