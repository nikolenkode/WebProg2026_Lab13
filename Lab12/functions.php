<?php
const LOG_FILE = __DIR__ . '/log.php';
const LOG_PASSWORD = 'admin123';

const DB_DSN = 'mysql:host=localhost;dbname=db23nikolenko;charset=utf8mb4';
const DB_USER = 'nikolenko.de.2023';
const DB_PASSWORD = 'Dd05032007dem';

const UPLOAD_DIR = 'uploads';
const MAX_IMAGE_SIZE = 2 * 1024 * 1024;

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

function questionTitles()
{
    $titles = [];
    foreach (testConfig() as $cfg) {
        foreach ($cfg['checks'] as $code => $item) {
            $titles[$code] = $item[0];
        }
        foreach (['month', 'color', 'text'] as $code) {
            if ($cfg[$code] !== null) {
                $titles[$code] = $cfg[$code];
            }
        }
    }
    return $titles;
}

// ---------- База даних (PDO) ----------
function db()
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(DB_DSN, DB_USER, DB_PASSWORD, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}

function query($sql, $params = [])
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function saveAttempt($ident, $answers)
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        // LAST_INSERT_ID(id) повертає id і для вже існуючого запису
        query('INSERT INTO Lab11_student_groups (name) VALUES (?)
               ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)', [$ident['group']]);
        $groupId = $pdo->lastInsertId();

        query('INSERT INTO Lab11_students (fio, group_id) VALUES (?, ?)
               ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)', [$ident['fio'], $groupId]);
        $studentId = $pdo->lastInsertId();

        query('INSERT INTO Lab11_attempts (student_id) VALUES (?)', [$studentId]);
        $attemptId = (int)$pdo->lastInsertId();

        foreach (questionTitles() as $code => $title) {
            query('INSERT IGNORE INTO Lab11_questions (code, title) VALUES (?, ?)', [$code, $title]);
        }

        foreach ($answers as $stage) {
            foreach ($stage as $code => $value) {
                foreach ((array)$value as $v) {
                    query('INSERT INTO Lab11_answers (attempt_id, question_code, value) VALUES (?, ?, ?)',
                        [$attemptId, $code, $v]);
                }
            }
        }

        $pdo->commit();
        return $attemptId;
    } catch (PDOException $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}

// ---------- Завантаження зображення ----------
function uploadImage()
{
    $file = $_FILES['image'] ?? null;
    if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
        return ['Файл не завантажено. Оберіть зображення до 2 МБ.'];
    }
    if ($file['size'] > MAX_IMAGE_SIZE) {
        return ['Файл більший за 2 МБ.'];
    }

    // Тип визначаємо за вмістом файлу, а не за його назвою
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
    $info = @getimagesize($file['tmp_name']);
    $mime = $info['mime'] ?? '';
    if (!isset($types[$mime])) {
        return ['Дозволені лише зображення JPG, PNG, GIF або WEBP.'];
    }

    $path = UPLOAD_DIR . '/' . bin2hex(random_bytes(16)) . '.' . $types[$mime];
    if (!is_writable(__DIR__ . '/' . UPLOAD_DIR) || !move_uploaded_file($file['tmp_name'], __DIR__ . '/' . $path)) {
        return ['Не вдалося зберегти файл на сервері. Зверніться до викладача.'];
    }

    try {
        query('UPDATE Lab11_attempts SET image_path = ? WHERE id = ?', [$path, $_SESSION['attempt_id']]);
    } catch (PDOException $ex) {
        error_log($ex->getMessage());
        unlink(__DIR__ . '/' . $path);
        return ['Помилка бази даних.'];
    }
    return [];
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

    if ($step === 4) {
        return uploadImage();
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
        $value = array_values(array_intersect($options, $value));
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
            if (!is_writable(LOG_FILE)) {
                $errors[] = 'Лог-файл недоступний для запису. Зверніться до викладача.';
            } else {
                try {
                    $_SESSION['attempt_id'] = saveAttempt($_SESSION['ident'], $_SESSION['answers']);
                    writeLog();
                } catch (PDOException $ex) {
                    error_log($ex->getMessage());
                    $errors[] = 'Не вдалося зберегти відповіді в базу даних. Код: ' . $ex->getCode();
                }
            }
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
    // Перший рядок не дає відкрити лог напряму через браузер
    $guard = filesize(LOG_FILE) ? '' : "<?php exit; __halt_compiler();\n";
    file_put_contents(LOG_FILE, $guard . json_encode($record, JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX);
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
    $rows = '';
    foreach ($lines as $line) {
        $r = json_decode($line, true);
        if (!is_array($r)) {
            continue;
        }
        $parts = [];
        foreach ($r['answers'] ?? [] as $answers) {
            foreach ($answers as $key => $val) {
                $parts[] = e($key) . ': ' . e(is_array($val) ? implode(', ', $val) : $val);
            }
        }
        $rows .= '<tr><td>' . e($r['date'] ?? '') . '</td><td>' . e($r['ident']['fio'] ?? '') .
                 '</td><td>' . e($r['ident']['group'] ?? '') . '</td><td>' . implode('<br>', $parts) . '</td></tr>';
    }
    echo $rows === ''
        ? '<p>Лог-файл порожній.</p>'
        : '<table><tr><th>Дата</th><th>ПІБ</th><th>Група</th><th>Відповіді</th></tr>' . $rows . '</table>';
    echo '<p><a href="index.php">На головну</a></p>';
    pageEnd();
}

// ---------- Перегляд своїх даних ----------
function showMy()
{
    pageStart('Мої відповіді');
    $id = $_SESSION['attempt_id'] ?? null;

    if ($id === null) {
        echo '<p>Спочатку пройдіть тестування.</p>';
    } else {
        try {
            $info = query('SELECT s.fio, g.name AS group_name, a.image_path, a.created_at
                           FROM Lab11_attempts a
                           JOIN Lab11_students s ON s.id = a.student_id
                           JOIN Lab11_student_groups g ON g.id = s.group_id
                           WHERE a.id = ?', [$id])->fetch();
            $rows = query('SELECT q.title, GROUP_CONCAT(an.value SEPARATOR ", ") AS value
                           FROM Lab11_answers an
                           JOIN Lab11_questions q ON q.code = an.question_code
                           WHERE an.attempt_id = ?
                           GROUP BY q.code, q.title
                           ORDER BY q.code', [$id])->fetchAll();

            echo '<p><b>' . e($info['fio']) . '</b>, ' . e($info['group_name']) . ' (' . e($info['created_at']) . ')</p>';
            echo '<table><tr><th>Запитання</th><th>Відповідь</th></tr>';
            foreach ($rows as $row) {
                echo '<tr><td>' . e($row['title']) . '</td><td>' . e($row['value']) . '</td></tr>';
            }
            echo '</table>';
            echo $info['image_path']
                ? '<p><img src="' . e($info['image_path']) . '" alt="Ваше зображення" style="max-width:100%"></p>'
                : '<p>Зображення не завантажено.</p>';
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            echo '<p class="error">Помилка бази даних.</p>';
        }
    }
    echo '<p><a href="index.php">Повернутися</a></p>';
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

function showUpload($errors)
{
    pageStart('Завантаження зображення');
    showErrors($errors);

    // Файл можна передати лише методом POST
    echo '<form method="post" action="index.php?page=next" enctype="multipart/form-data">';
    echo '<input type="hidden" name="stage" value="upload">';
    echo '<label>Оберіть зображення (до 2 МБ):';
    echo '<input type="file" name="image" accept="image/jpeg,image/png,image/gif,image/webp" required></label>';
    echo '<p><button type="submit">Завантажити</button></p>';
    echo '</form>';
    pageEnd();
}

function showThanks()
{
    $fio = $_SESSION['ident']['fio'] ?? '';
    pageStart('Дякуємо!');
    echo '<p>Дякуємо, <b>' . e($fio) . '</b>! Ваші відповіді збережено.</p>';
    echo '<p><a class="btn" href="index.php?page=my">Переглянути мої відповіді та картинку</a></p>';
    echo '<p><a href="index.php?page=restart">Пройти ще раз</a></p>';
    pageEnd();
}

// ---------- Головна функція ----------
function main()
{
    session_name('LAB12');
    session_start();

    $page = $_GET['page'] ?? '';
    if ($page === 'log') {
        showLog();
        return;
    }
    if ($page === 'my') {
        showMy();
        return;
    }

    if ($page === 'restart') {
        $_SESSION = [];
        $step = 0;
    } else {
        $step = $_SESSION['step'] ?? 0;
    }

    $stageNames = [1 => 'ident', 2 => 'test1', 3 => 'test2', 4 => 'upload'];
    $stage = $_POST['stage'] ?? $_GET['stage'] ?? null;
    $errors = [];

    if ($stage !== null && ($stageNames[$step] ?? null) === $stage) {
        // Відправлена форма поточного кроку
        $errors = processStage($step);
        if (!$errors) {
            $step++;
        }
    } elseif ($step === 4 && $_SERVER['REQUEST_METHOD'] === 'POST' && !$_POST) {
        // PHP відкидає весь запит, якщо він більший за post_max_size
        $errors[] = 'Файл занадто великий.';
    } elseif ($page === 'next' && $step === 0) {
        $step = 1;
    } elseif ($page === 'previous' && ($step === 2 || $step === 3)) {
        $step--;
    }
// Без збереженої спроби завантажувати картинку нікуди
if ($step >= 4 && empty($_SESSION['attempt_id'])) {
    $step = 2;
}
    // Не пускаємо до тестів без ідентифікації
    if ($step >= 2 && empty($_SESSION['ident'])) {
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
            showUpload($errors);
            break;
        case 5:
            showThanks();
            break;
        default:
            showStart();
    }
}