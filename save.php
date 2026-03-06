<?php
// Отправляем браузеру правильную кодировку
header('Content-Type: text/html; charset=UTF-8');
//PDO  — это встроенное расширение PHP для работы с базами данных.PDO даёт единый способ работы с любой базой.
// Подключение к базе данных через PDO
//Данные для подключения к MySQL
$host = 'localhost';
$dbname = 'u82465';
$user = 'u82465';
$pass = '3772684';
/*"Я, PHP, сейчас попробую подключиться к базе данных через PDO. У меня есть адрес (localhost), имя базы (u82465), логин и пароль. Если всё получится — отлично, работаем дальше.
И ещё две просьбы: если вдруг будет ошибка — не молчи, а сразу кричи (выбрасывай исключение). И давай соединение с базой не закрывай после каждого запроса, переиспользуй его (persistent).
Если что-то пошло не так — база недоступна, пароль неверный, базы с таким именем нет — ловлю ошибку и кричу: 'Ошибка подключения к БД: (и тут подробности)'. И всё, дальше работать не могу, умираю (die)."*/
try {
    $db = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, //ERRMODE_EXCEPTION — при ошибке будет выброшено исключение 
        PDO::ATTR_PERSISTENT => true //PERSISTENT — постоянное соединение 
        /* Обычно при каждом запросе PHP
         открывает новое соединение с БД, а потом закрывает.
          С этой настройкой соединение остаётся открытым и переиспользуется для следующих запросов.*/
    ]);
} catch (PDOException $e) {
    die("Ошибка подключения к БД: " . $e->getMessage());
}

$errors = [];// Создаёт пустой массив, куда будем складывать все ошибки валидации.
/*$_POST — это специальный массив в PHP, в который попадают все данные, отправленные из HTML-формы методом POST.
trim()-Удаляет пробелы, табуляции, переносы строк в начале и конце строки.
strlen()-Возвращает количество символов в строке 
preg_match()-Проверяет, соответствует ли строка регулярному выражению (шаблону).*/
// 1. Валидация ФИО
$full_name = trim($_POST['fullname'] ?? '');
if (empty($full_name)) {//Не пустое ли поле
    $errors[] = "Поле ФИО обязательно";
} elseif (strlen($full_name) > 150) {//Не длиннее 150 символов
    $errors[] = "ФИО не может быть длиннее 150 символов";
} elseif (!preg_match('/^[а-яА-ЯёЁa-zA-Z\s]+$/u', $full_name)) {//Только буквы (русские и английские) и пробелы (регулярное выражение)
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
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {//filter_var() — встроенная функция PHP для фильтрации и проверки данных
    $errors[] = "Некорректный email";
}
//FILTER_VALIDATE_EMAIL — специальный фильтр, который знает, как должен выглядеть правильный email
// 4. Валидация даты рождения
$birth_date = $_POST['birthdate'] ?? '';
if (empty($birth_date)) {
    $errors[] = "Поле Дата рождения обязательно";
}

// 5. Валидация пола
$gender = $_POST['gender'] ?? '';
if (!in_array($gender, ['male', 'female'])) {//in_array(что_ищем, где_ищем) — ищет значение в массиве
    $errors[] = "Некорректное значение пола";
}
// 6. Валидация биографии
$bio = trim($_POST['bio'] ?? '');
if (empty($bio)) {
    $errors[] = "Поле Биография обязательно";
}

// 7. Валидация согласия
$agreed = isset($_POST['agreement']) ? 1 : 0;//isset() — проверяет, существует ли переменная/элемент,Проверяет, есть ли в массиве $_POST элемент с ключом agreement.
if (!$agreed) {
    $errors[] = "Необходимо подтвердить ознакомление с контрактом";
}
// Берём массив выбранных языков из формы
// Если ничего не выбрано - подставляем пустой массив []
// 8. Валидация языков программирования
$languages = $_POST['languages'] ?? [];
if (empty($languages)) {
    $errors[] = "Выберите хотя бы один язык программирования";
} else {
    // Создаём строку с плейсхолдерами для SQL-запроса
    // Например для 3 языков: "?, ?, ?"
    $placeholders = implode(',', array_fill(0, count($languages), '?'));
    // Готовим запрос: "Посчитать, сколько языков из списка есть в таблице languages"
    $stmt = $db->prepare("SELECT COUNT(*) FROM languages WHERE name IN ($placeholders)");
     // Выполняем запрос, подставляя названия языков вместо знаков ?
    $stmt->execute($languages);
    // Получаем количество найденных языков
    // Если найденных меньше, чем выбрано - значит какой-то язык не существует
    if ($stmt->fetchColumn() != count($languages)) {
        $errors[] = "Выбран недопустимый язык программирования";
    }
}
// Если есть ошибки — показываем их
if (!empty($errors)) {
    // Начинаем выводить HTML-страницу с ошибками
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
    // Перебираем все ошибки и выводим каждую в отдельном пункте списка
    foreach ($errors as $error) {
        echo "<li>" . htmlspecialchars($error) . "</li>";
    }
    echo "</ul><a href='form.html'>Вернуться к форме</a>";
    echo "</div></body></html>";
    exit;
}

// Если ошибок нет — сохраняем в БД
// Начинаем транзакцию (чтобы либо всё сохранилось, либо ничего)
$db->beginTransaction();

try {
      // 1. СОХРАНЯЕМ ПОЛЬЗОВАТЕЛЯ В ТАБЛИЦУ users
      // Подготавливаем запрос на вставку
    // Знаки ? - это плейсхолдеры, вместо них позже подставятся значения
    $stmt = $db->prepare("
        INSERT INTO users (full_name, phone, email, birth_date, gender, bio, agreed_to_terms)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    // Выполняем запрос с реальными значениями
    $stmt->execute([$full_name, $phone, $email, $birth_date, $gender, $bio, $agreed]);
     // Получаем ID только что созданной записи (AUTO_INCREMENT)
    $user_id = $db->lastInsertId();
// 2. ПОЛУЧАЕМ ID ВЫБРАННЫХ ЯЗЫКОВ
 // Снова создаём плейсхолдеры для SQL-запроса
   placeholders = implode(',', array_fill(0, count($languages), '?'));
   // Запрашиваем ID языков по их названиям
    $stmt = $db->prepare("SELECT id, name FROM languages WHERE name IN ($placeholders)");
    $stmt->execute($languages);
     // Преобразуем результат в удобный формат: ['javascript' => 4, 'python' => 6, ...]
$lang_ids = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'id', 'name');
// 3. СОЗДАЁМ СВЯЗИ В ТАБЛИЦЕ user_languages
// Подготавливаем запрос на вставку связи
$stmt = $db->prepare("INSERT INTO user_languages (user_id, language_id) VALUES (?, ?)");
// Для каждого выбранного языка создаём связь
        foreach ($languages as $lang_name) {
        // Получаем ID языка по его названию
        $lang_id = $lang_ids[$lang_name];
        // Вставляем связь (user_id, language_id)
        $stmt->execute([$user_id, $lang_id]);
    }
// 4. ПОДТВЕРЖДАЕМ ТРАНЗАКЦИЮ
// Если всё прошло успешно - сохраняем изменения
    $db->commit();
    // 5. ПОКАЗЫВАЕМ СООБЩЕНИЕ ОБ УСПЕХЕ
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
     // ЕСЛИ ПРОИЗОШЛА ОШИБКА - ОТКАТЫВАЕМ ТРАНЗАКЦИЮ
    $db->rollBack();
    echo "<h2>Ошибка при сохранении в БД</h2>";
    echo "<p>" . $e->getMessage() . "</p>";
}
?>
