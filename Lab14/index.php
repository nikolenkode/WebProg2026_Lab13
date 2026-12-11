<?php
require_once "vendor/autoload.php";

use TelegramBot\Api\BotApi;

$token  = "9067877557:AAENRN1Prafl5PuLNAo-DIJHvSfC6oflQp8";
$chatId = "8775789568";

$bot = new BotApi($token);
$bot->setCurlOption(CURLOPT_SSL_VERIFYPEER, false);
$bot->setCurlOption(CURLOPT_SSL_VERIFYHOST, 0);
$bot->sendMessage($chatId, "Привіт! Це лабораторна робота №14. Студент: Прізвище Ім'я, група.");