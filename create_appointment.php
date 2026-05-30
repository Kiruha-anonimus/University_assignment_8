<?php
session_start();
ini_set('display_errors', 0);

$host = 'localhost';
$dbname = 'u82360';
$username = 'u82360';
$password = '8271934';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Ошибка подключения");
}

// Функция генерации логина
function generateLogin($name) {
    $translit = [
        'а'=>'a','б'=>'b','в'=>'v','г'=>'g','д'=>'d','е'=>'e','ё'=>'e',
        'ж'=>'zh','з'=>'z','и'=>'i','й'=>'y','к'=>'k','л'=>'l','м'=>'m',
        'н'=>'n','о'=>'o','п'=>'p','р'=>'r','с'=>'s','т'=>'t','у'=>'u',
        'ф'=>'f','х'=>'h','ц'=>'ts','ч'=>'ch','ш'=>'sh','щ'=>'sch','ъ'=>'',
        'ы'=>'y','ь'=>'','э'=>'e','ю'=>'yu','я'=>'ya'
    ];
    $name = strtr($name, $translit);
    $name = preg_replace('/[^a-zA-Z0-9]/', '', $name);
    $name = strtolower(substr($name, 0, 20));
    return $name . rand(100, 9999);
}

function generatePassword() {
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    return substr(str_shuffle($chars), 0, 8);
}

$doctor_id = $_POST['doctor_id'] ?? '';
$appointment_date = $_POST['appointment_date'] ?? '';
$appointment_time = $_POST['appointment_time'] ?? '';
$complaints = trim($_POST['complaints'] ?? '');

if (!$doctor_id || !$appointment_date || !$appointment_time) {
    header("Location: register.php?error=Заполните все обязательные поля");
    exit;
}

// Проверка, что дата не в прошлом
if ($appointment_date < date('Y-m-d')) {
    header("Location: register.php?error=Нельзя записаться на прошедшую дату");
    exit;
}

try {
    $pdo->beginTransaction();
    
    $isLoggedIn = isset($_SESSION['user_id']);
    $userId = null;
    $generatedLogin = null;
    $generatedPass = null;
    
    if ($isLoggedIn) {
        $userId = $_SESSION['user_id'];
    } else {
        // Регистрация нового пользователя
        $full_name = trim($_POST['full_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $birth_date = $_POST['birth_date'] ?? '';
        $gender = $_POST['gender'] ?? '';
        
        // Простая валидация
        if (!$full_name || !$phone || !$email || !$birth_date || !$gender) {
            throw new Exception("Заполните все поля регистрации");
        }
        
        $generatedLogin = generateLogin($full_name);
        $generatedPass = generatePassword();
        $hashedPassword = password_hash($generatedPass, PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare("INSERT INTO users 
            (login, password_hash, full_name, phone, email, birth_date, gender) 
            VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$generatedLogin, $hashedPassword, $full_name, $phone, $email, $birth_date, $gender]);
        $userId = $pdo->lastInsertId();
        
        // Автоматически авторизуем пользователя
        $_SESSION['user_id'] = $userId;
    }
    
    // Определяем номер в очереди на выбранную дату и время
    $stmt = $pdo->prepare("SELECT COALESCE(MAX(queue_number), 0) + 1 as next_queue 
        FROM appointments 
        WHERE doctor_id = ? AND appointment_date = ? AND appointment_time = ? AND status = 'waiting'");
    $stmt->execute([$doctor_id, $appointment_date, $appointment_time]);
    $queueNumber = $stmt->fetch(PDO::FETCH_ASSOC)['next_queue'];
    
    // Создаём запись
    $stmt = $pdo->prepare("INSERT INTO appointments 
        (user_id, doctor_id, appointment_date, appointment_time, queue_number, complaints) 
        VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$userId, $doctor_id, $appointment_date, $appointment_time, $queueNumber, $complaints]);
    
    $pdo->commit();
    
    if ($generatedLogin && $generatedPass) {
        header("Location: register.php?registered=1&login=" . urlencode($generatedLogin) . "&pass=" . urlencode($generatedPass));
    } else {
        header("Location: register.php?success=1");
    }
    
} catch (Exception $e) {
    $pdo->rollBack();
    header("Location: register.php?error=" . urlencode($e->getMessage()));
}
?>
