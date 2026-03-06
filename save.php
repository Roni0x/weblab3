<?php
// Отправляем браузеру правильную кодировку
header('Content-Type: text/html; charset=UTF-8');

// Подключение к базе данных через PDO
$host = 'localhost';
$dbname = 'u82465';
$user = 'u82465';
$pass = '3772684';

try {
    $db = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_PERSISTENT => true
    ]);
} catch (PDOException $e) {
    die("Ошибка подключения к БД: " . $e->getMessage());
}

$errors = [];

// 1. Валидация ФИО
$full_name = trim($_POST['fullname'] ?? '');
if (empty($full_name)) {
    $errors[] = "Поле ФИО обязательно";
} elseif (strlen($full_name) > 150) {
    $errors[] = "ФИО не может быть длиннее 150 символов";
} elseif (!preg_match('/^[а-яА-ЯёЁa-zA-Z\s]+$/u', $full_name)) {
    $errors[] = "ФИО может содержать только буквы и пробелы";
}

// 2. Валидация телефона
$phone = trim($_POST['phone'] ?? '');
if (empty($phone)) {
    $errors[] = "Поле Телефон обязательно";
}

// 3. Валидация email
$email = trim($_POST['email'] ?? '');
if (empty($email)) {
    $errors[] = "Поле Email обязательно";
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "Некорректный email";
}

// 4. Валидация даты рождения
$birth_date = $_POST['birthdate'] ?? '';
if (empty($birth_date)) {
    $errors[] = "Поле Дата рождения обязательно";
}

// 5. Валидация пола
$gender = $_POST['gender'] ?? '';
if (!in_array($gender, ['male', 'female'])) {
    $errors[] = "Некорректное значение пола";
}
// 6. Валидация биографии
$bio = trim($_POST['bio'] ?? '');
if (empty($bio)) {
    $errors[] = "Поле Биография обязательно";
}

// 7. Валидация согласия
$agreed = isset($_POST['agreement']) ? 1 : 0;
if (!$agreed) {
    $errors[] = "Необходимо подтвердить ознакомление с контрактом";
}

// 8. Валидация языков программирования
$languages = $_POST['languages'] ?? [];
if (empty($languages)) {
    $errors[] = "Выберите хотя бы один язык программирования";
} else {
    $placeholders = implode(',', array_fill(0, count($languages), '?'));
    $stmt = $db->prepare("SELECT COUNT(*) FROM languages WHERE name IN ($placeholders)");
    $stmt->execute($languages);
    if ($stmt->fetchColumn() != count($languages)) {
        $errors[] = "Выбран недопустимый язык программирования";
    }
}
// Если есть ошибки — показываем их
if (!empty($errors)) {
    echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Ошибки</title>";
    echo "<style>
        body { font-family: Arial; padding: 20px; background: #f5f5f5; }
        .container { max-width: 600px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        h2 { color: #d9534f; }
        li { color: #333; }
        a { display: inline-block; margin-top: 20px; padding: 10px 20px; background: #4682B4; color: white; text-decoration: none; border-radius: 4px; }
        a:hover { background: #5a9acf; }
    </style></head><body>";
    echo "<div class='container'>";
    echo "<h2>Ошибки при заполнении формы:</h2><ul>";
    foreach ($errors as $error) {
        echo "<li>" . htmlspecialchars($error) . "</li>";
    }
    echo "</ul><a href='form.html'>Вернуться к форме</a>";
    echo "</div></body></html>";
    exit;
}

// Если ошибок нет — сохраняем в БД
$db->beginTransaction();

try {
    $stmt = $db->prepare("
        INSERT INTO users (full_name, phone, email, birth_date, gender, bio, agreed_to_terms)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$full_name, $phone, $email, $birth_date, $gender, $bio, $agreed]);
    
    $user_id = $db->lastInsertId();

    $placeholders = implode(',', array_fill(0, count($languages), '?'));
    $stmt = $db->prepare("SELECT id, name FROM languages WHERE name IN ($placeholders)");
    $stmt->execute($languages);
$lang_ids = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'id', 'name');
$stmt = $db->prepare("INSERT INTO user_languages (user_id, language_id) VALUES (?, ?)");

        foreach ($languages as $lang_name) {
        $lang_id = $lang_ids[$lang_name];
        $stmt->execute([$user_id, $lang_id]);
    }

    $db->commit();
    
    echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Успех</title>";
    echo "<style>
        body { font-family: Arial; padding: 20px; background: #f5f5f5; }
        .container { max-width: 600px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        h2 { color: #5cb85c; }
        a { display: inline-block; margin-top: 20px; padding: 10px 20px; background: #4682B4; color: white; text-decoration: none; border-radius: 4px; }
        a:hover { background: #5a9acf; }
    </style></head><body>";
    echo "<div class='container'>";
    echo "<h2>✅ Данные успешно сохранены!</h2>";
    echo "<p>Спасибо за заполнение анкеты.</p>";
    echo "<a href='form.html'>Вернуться к форме</a>";
    echo "</div></body></html>";

} catch (Exception $e) {
    $db->rollBack();
    echo "<h2>Ошибка при сохранении в БД</h2>";
    echo "<p>" . $e->getMessage() . "</p>";
}
?>
