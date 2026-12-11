<?php
const LOG_FILE = __DIR__ . '/log.txt';
const LOG_PASSWORD = 'admin123';

function e($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function pageStart($title)
{
    echo '<!DOCTYPE html><html lang="uk"><head><meta charset="UTF-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1.0">';
    echo '<title>' . e($title) . '</title>';
    echo '<link rel="stylesheet" href="style.css"></head><body><main class="card">';
    echo '<h1>' . e($title) . '</h1>';
}

function pageEnd()
{
    echo '</main></body></html>';
}

function showErrors($errors)
{
    foreach ($errors as $err) {
        echo '<p class="error">' . e($err) . '</p>';
    }
}

// ---------- Конфігурація тестів ----------
function testConfig()
{
    return [
        2 => [
            'stage' => 'test1',
            'title' => 'Тест, частина 1',
            'checks' => [
                'q1' => ['Які теги належать до HTML-форми?', ['form', 'input', 'textarea', 'table']],
                'q2' => ['Які значення має атрибут type тега input?', ['checkbox', 'month', 'color', 'paragraph']],
            ],
            'month' => 'Оберіть місяць і рік початку вашого навчання',
            'color' => null,
            'text' => null,
        ],
        3 => [
            'stage' => 'test2',
            'title' => 'Тест, частина 2',
            'checks' => [
                'q3' => ['Які методи відправки форми існують у HTML?', ['get', 'post', 'fetch', 'push']],
            ],
            'month' => null,
            'color' => 'Оберіть колір, яким за замовчуванням позначаються посилання',
            'text' => 'Своїми словами поясніть, чим відрізняється метод GET від POST',
        ],
    ];
}

// ---------- Капча (множення) ----------
function newCaptcha()
{
    $a = random_int(2, 9);
    $b = random_int(2, 9);
    $_SESSION['captcha'] = $a * $b;
    return [$a, $b];
}

function checkCaptcha()
{
    $answer = $_GET['captcha'] ?? '';
    $expected = $_SESSION['captcha'] ?? null;
    unset($_SESSION['captcha']);   // одноразова
    return $expected !== null && is_numeric($answer) && (int)$answer === (int)$expected;
}

// ---------- Обробка відправленої форми ----------
function processStage($step)
{
    $errors = [];

    if ($step === 1) {
        $fio = trim($_GET['fio'] ?? '');
        $group = trim($_GET['group'] ?? '');

        if (!preg_match("/^[\p{L}'’\- ]{5,60}$/u", $fio)) {
            $errors[] = 'Введіть ПІБ студента (лише літери, мінімум 5 символів).';
        }
        if (!preg_match('/^[\p{L}\p{N}\-]{2,12}$/u', $group)) {
            $errors[] = 'Введіть назву групи (наприклад, КН-21).';
        }
        if (!$errors) {
            $_SESSION['ident'] = ['fio' => $fio, 'group' => $group];
        }
        return $errors;
    }

    // Сторінки з тестами: спочатку капча
    if (!checkCaptcha()) {
        $errors[] = 'Невірна відповідь на капчу.';
    }

    $cfg = testConfig()[$step];
    $ans = [];

    foreach ($cfg['checks'] as $q => $item) {
        [$label, $options] = $item;
        $value = $_GET[$q] ?? [];
        if (!is_array($value)) {
            $value = [];
        }
        $value = array_values(array_intersect($value, $options));
        if (!$value) {
            $errors[] = 'Оберіть хоча б одну відповідь: «' . $label . '».';
        }
        $ans[$q] = $value;
    }

    if ($cfg['month'] !== null) {
        $month = $_GET['month'] ?? '';
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            $errors[] = 'Оберіть місяць і рік.';
        }
        $ans['month'] = $month;
    }

    if ($cfg['color'] !== null) {
        $color = $_GET['color'] ?? '';
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
            $errors[] = 'Оберіть колір.';
        }
        $ans['color'] = $color;
    }

    if ($cfg['text'] !== null) {
        $text = trim($_GET['text'] ?? '');
        if (mb_strlen($text) < 5 || mb_strlen($text) > 500) {
            $errors[] = 'Текстова відповідь має містити від 5 до 500 символів.';
        }
        $ans['text'] = $text;
    }

    if (!$errors) {
        $_SESSION['answers'][$cfg['stage']] = $ans;
        if ($step === 3) {
            writeLog();
        }
    }
    return $errors;
}

// ---------- Лог-файл ----------
function writeLog()
{
    $record = [
        'date' => date('Y-m-d H:i:s'),
        'ident' => $_SESSION['ident'] ?? [],
        'answers' => $_SESSION['answers'] ?? [],
    ];
    file_put_contents(LOG_FILE, json_encode($record, JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX);
}

function showLog()
{
    pageStart('Лог-файл з відповідями');

    $password = $_POST['password'] ?? null;
    if ($password === null || !hash_equals(LOG_PASSWORD, (string)$password)) {
        if ($password !== null) {
            echo '<p class="error">Невірний пароль.</p>';
        }
        echo '<form method="post" action="index.php?page=log">';
        echo '<label>Пароль: <input type="password" name="password" required></label> ';
        echo '<button type="submit">Показати</button></form>';
        echo '<p><a href="index.php">На головну</a></p>';
        pageEnd();
        return;
    }

    $lines = is_file(LOG_FILE) ? file(LOG_FILE, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];
    if (!$lines) {
        echo '<p>Лог-файл порожній.</p>';
    } else {
        echo '<table><tr><th>Дата</th><th>ПІБ</th><th>Група</th><th>Відповіді</th></tr>';
        foreach ($lines as $line) {
            $r = json_decode($line, true);
            if (!is_array($r)) {
                continue;
            }
            $parts = [];
            foreach ($r['answers'] ?? [] as $stage => $answers) {
                foreach ($answers as $key => $val) {
                    $parts[] = e($key) . ': ' . e(is_array($val) ? implode(', ', $val) : $val);
                }
            }
            echo '<tr><td>' . e($r['date'] ?? '') . '</td><td>' . e($r['ident']['fio'] ?? '') .
                 '</td><td>' . e($r['ident']['group'] ?? '') . '</td><td>' . implode('<br>', $parts) . '</td></tr>';
        }
        echo '</table>';
    }
    echo '<p><a href="index.php">На головну</a></p>';
    pageEnd();
}

// ---------- Відображення сторінок ----------
function showStart()
{
    pageStart('Тестування з HTML-форм');
    echo '<p>Цей сайт перевіряє знання з тем «Елементи форм: checkbox, month, color, textarea». ';
    echo 'Тест складається з двох сторінок. Спочатку потрібно ідентифікувати себе.</p>';
    echo '<p><a class="btn" href="index.php?page=next">Почати тестування</a></p>';
    echo '<p><a href="index.php?page=log">Переглянути лог-файл</a></p>';
    pageEnd();
}

function showIdent($errors)
{
    pageStart('Ідентифікація користувача');
    showErrors($errors);

    $fio = $_GET['fio'] ?? ($_SESSION['ident']['fio'] ?? '');
    $group = $_GET['group'] ?? ($_SESSION['ident']['group'] ?? '');

    echo '<form method="get" action="index.php">';
    echo '<input type="hidden" name="page" value="next">';
    echo '<input type="hidden" name="stage" value="ident">';
    echo '<label>ПІБ студента:<input type="text" name="fio" value="' . e($fio) . '"></label>';
    echo '<label>Група:<input type="text" name="group" value="' . e($group) . '"></label>';
    echo '<p><a href="index.php?page=restart">На початок</a> ';
    echo '<button type="submit">Далі</button></p>';
    echo '</form>';
    pageEnd();
}

function showTest($step, $errors)
{
    $cfg = testConfig()[$step];
    $saved = $_SESSION['answers'][$cfg['stage']] ?? [];
    [$a, $b] = newCaptcha();

    pageStart($cfg['title']);
    showErrors($errors);

    echo '<form method="get" action="index.php">';
    echo '<input type="hidden" name="page" value="next">';
    echo '<input type="hidden" name="stage" value="' . e($cfg['stage']) . '">';

    foreach ($cfg['checks'] as $q => $item) {
        [$label, $options] = $item;
        $selected = $_GET[$q] ?? ($saved[$q] ?? []);
        if (!is_array($selected)) {
            $selected = [];
        }
        echo '<fieldset><legend>' . e($label) . '</legend>';
        foreach ($options as $opt) {
            $checked = in_array($opt, $selected, true) ? ' checked' : '';
            echo '<label class="inline"><input type="checkbox" name="' . e($q) . '[]" value="' .
                 e($opt) . '"' . $checked . '> ' . e($opt) . '</label>';
        }
        echo '</fieldset>';
    }

    if ($cfg['month'] !== null) {
        $month = $_GET['month'] ?? ($saved['month'] ?? '');
        echo '<label>' . e($cfg['month']) . ':<input type="month" name="month" value="' . e($month) . '"></label>';
    }

    if ($cfg['color'] !== null) {
        $color = $_GET['color'] ?? ($saved['color'] ?? '#000000');
        echo '<label>' . e($cfg['color']) . ':<input type="color" name="color" value="' . e($color) . '"></label>';
    }

    if ($cfg['text'] !== null) {
        $text = $_GET['text'] ?? ($saved['text'] ?? '');
        echo '<label>' . e($cfg['text']) . ':<textarea name="text" rows="4">' . e($text) . '</textarea></label>';
    }

    echo '<label>Капча: скільки буде ' . $a . ' × ' . $b . '?';
    echo '<input type="text" name="captcha" autocomplete="off" inputmode="numeric"></label>';

    echo '<p><a href="index.php?page=previous">Назад</a> ';
    echo '<button type="submit">' . ($step === 3 ? 'Відправити' : 'Далі') . '</button></p>';
    echo '</form>';
    pageEnd();
}

function showThanks()
{
    $fio = $_SESSION['ident']['fio'] ?? '';
    pageStart('Дякуємо!');
    echo '<p>Дякуємо, <b>' . e($fio) . '</b>! Ваші відповіді збережено.</p>';
    echo '<p><a href="index.php?page=restart">Пройти ще раз</a></p>';
    pageEnd();
}

// ---------- Головна функція ----------
function main()
{
    session_start();

    $page = $_GET['page'] ?? '';
    if ($page === 'log') {
        showLog();
        return;
    }

    if ($page === 'restart') {
        $_SESSION = [];
        $step = 0;
    } else {
        $step = $_SESSION['step'] ?? 0;
    }

    $stageNames = [1 => 'ident', 2 => 'test1', 3 => 'test2'];
    $errors = [];

    if (isset($_GET['stage']) && ($stageNames[$step] ?? null) === $_GET['stage']) {
        // Відправлена форма поточного кроку
        $errors = processStage($step);
        if (!$errors) {
            $step++;
        }
    } elseif ($page === 'next' && $step === 0) {
        $step = 1;
    } elseif ($page === 'previous' && $step > 1 && $step < 4) {
        $step--;
    }

    // Не пускаємо до тестів без ідентифікації
    if ($step >= 2 && $step < 4 && empty($_SESSION['ident'])) {
        $step = 1;
    }

    $_SESSION['step'] = $step;

    switch ($step) {
        case 1:
            showIdent($errors);
            break;
        case 2:
        case 3:
            showTest($step, $errors);
            break;
        case 4:
            showThanks();
            break;
        default:
            showStart();
    }
}