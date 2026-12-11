<?php
header('Content-Type: text/html; charset=UTF-8');
mb_internal_encoding('UTF-8');

const N = 2;
const LETTER = 'р';
const K = 6;
const FROM = 5;
const TO = 12;
const VOWELS = 'аеєиіїоуюя';

function out($title, $data) {
    echo "<h3>" . htmlspecialchars($title) . "</h3><pre>";
    echo htmlspecialchars(is_string($data) ? $data : print_r($data, true));
    echo "</pre>";
}

function countLetters($word) {
    $word = mb_strtolower($word);
    $letters = preg_match_all('/\p{L}/u', $word);
    $vowels = 0;
    foreach (mb_str_split($word) as $ch) {
        if (mb_strpos(VOWELS, $ch) !== false) $vowels++;
    }
    return [$letters, $vowels, $letters - $vowels];
}

echo '<!DOCTYPE html><html lang="uk"><head><meta charset="UTF-8">
<title>Лабораторна робота 10</title></head><body>';
echo '<h2>Парсінг тексту (варіант 11)</h2>';

$html = file_get_contents(__DIR__ . '/text.html');
if ($html === false) {
    die('Не вдалося прочитати text.html');
}

$html = preg_replace('~<head\b.*?</head>~is', '', $html);
$html = preg_replace('~<(script|style)\b.*?</\1>~is', '', $html);

$text = strip_tags($html);
$text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
$text = trim(preg_replace('/\s+/u', ' ', $text));

out('1. Текст без html-тегів', $text);

preg_match_all("/[\p{L}'’-]+/u", $text, $m);
$words = $m[0];

$found = [];
foreach ($words as $w) {
    if (mb_substr(mb_strtolower($w), N - 1, 1) === LETTER) {
        $found[] = mb_strtolower($w);
    }
}
$found = array_values(array_unique($found));
out('2. Слова з літерою «' . LETTER . '» на позиції ' . N, $found);

usort($found, function ($a, $b) {
    $d = mb_strlen($b) - mb_strlen($a);
    return $d !== 0 ? $d : strcmp($a, $b);
});
echo '<h3>3. Кількість: ' . count($found) . '</h3>';
echo '<div>' . implode('<br>', array_map('htmlspecialchars', $found)) . '</div>';

$phraseWords = [];
foreach ($words as $i => $w) {
    $phraseWords[] = (($i + 1) % K === 0) ? mb_strtoupper($w) : $w;
}
$phrase = implode(', ', $phraseWords);
out('4. Фраза (кожне ' . K . '-те слово великими)', $phrase);

$parts = explode(', ', $phrase);
$slice = array_slice($parts, FROM - 1, TO - FROM + 1);
out('5. Слова з ' . FROM . '-го по ' . TO . '-те', $slice);

$stat = [];
foreach ($slice as $w) {
    $stat[$w] = countLetters($w);
}
echo '<h3>6. Асоціативний масив [літер, голосних, приголосних]</h3><pre>';
foreach ($stat as $w => $v) {
    echo htmlspecialchars($w) . ' => [' . implode(', ', $v) . "]\n";
}
echo '</pre>';

$totalLetters = $totalVowels = $totalCons = 0;
foreach ($words as $w) {
    [$l, $v, $c] = countLetters($w);
    $totalLetters += $l;
    $totalVowels += $v;
    $totalCons += $c;
}
out('7. Загальна статистика',
    "Слів: " . count($words) . "\n" .
    "Літер: $totalLetters\n" .
    "Голосних: $totalVowels\n" .
    "Приголосних: $totalCons");

echo '</body></html>';