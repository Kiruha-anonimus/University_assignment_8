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

// Получаем список врачей
$doctors = $pdo->query("SELECT * FROM doctors")->fetchAll();

$isLoggedIn = isset($_SESSION['user_id']);
$userData = [];

if ($isLoggedIn) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $userData = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Получаем активную запись пользователя
    $stmt = $pdo->prepare("SELECT a.*, d.name as doctor_name, d.specialty 
        FROM appointments a 
        JOIN doctors d ON a.doctor_id = d.id 
        WHERE a.user_id = ? AND a.status = 'waiting' 
        ORDER BY a.appointment_date, a.appointment_time");
    $stmt->execute([$_SESSION['user_id']]);
    $activeAppointment = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Запись к врачу - Поликлиника</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 40px 20px;
        }
        .container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .content { padding: 30px; }
        .form-group { margin-bottom: 20px; }
        label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: #333;
        }
        input, select, textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
        }
        .radio-group {
            display: flex;
            gap: 20px;
            margin-top: 8px;
        }
        .radio-group label {
            display: flex;
            align-items: center;
            font-weight: normal;
            gap: 8px;
        }
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .error-message, .alert {
            background: #fee;
            color: #c00;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #c00;
        }
        .success-message {
            background: #e8f5e9;
            color: #2e7d32;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #2e7d32;
        }
        .info-box {
            background: #e3f2fd;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #2196f3;
        }
        button {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 14px 30px;
            font-size: 18px;
            border-radius: 8px;
            cursor: pointer;
            width: 100%;
        }
        .auth-bar {
            background: #f0f0f0;
            padding: 10px 20px;
            text-align: right;
            border-bottom: 1px solid #ddd;
        }
        .doctors-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        .doctor-card {
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            padding: 15px;
            cursor: pointer;
            transition: all 0.3s;
        }
        .doctor-card.selected {
            border-color: #667eea;
            background: #f0f0ff;
        }
        .doctor-card h3 { margin-bottom: 5px; }
        .doctor-card p { color: #666; font-size: 14px; }
        .hidden { display: none; }
    </style>
</head>
<body>
<div class="container">
    <div class="auth-bar">
        <?php if ($isLoggedIn): ?>
            Вы вошли как <?= htmlspecialchars($userData['full_name'] ?? '') ?> | 
            <a href="logout.php">Выйти</a>
        <?php else: ?>
            <a href="login.php">Войти</a> (для просмотра записей)
        <?php endif; ?>
    </div>
    <div class="header">
        <h1>🏥 Запись к врачу</h1>
        <p>Поликлиника №1 - Выберите специалиста и запишитесь на приём</p>
    </div>
    <div class="content">
        
        <?php if (isset($_GET['registered']) && isset($_GET['login']) && isset($_GET['pass'])): ?>
            <div class="success-message">
                ✅ Вы успешно зарегистрированы!<br>
                <strong>Логин: <?= htmlspecialchars($_GET['login']) ?></strong><br>
                <strong>Пароль: <?= htmlspecialchars($_GET['pass']) ?></strong><br>
                Сохраните их для входа в личный кабинет.
            </div>
        <?php elseif (isset($_GET['success'])): ?>
            <div class="success-message">✅ Запись успешно создана! Номер в очереди будет присвоен.</div>
        <?php elseif (isset($_GET['error'])): ?>
            <div class="error-message">❌ <?= htmlspecialchars($_GET['error']) ?></div>
        <?php endif; ?>
        
        <?php if (isset($activeAppointment)): ?>
            <div class="info-box">
                <strong>📋 Ваша активная запись:</strong><br>
                👨‍⚕️ Врач: <?= htmlspecialchars($activeAppointment['doctor_name']) ?> (<?= htmlspecialchars($activeAppointment['specialty']) ?>)<br>
                📅 Дата: <?= $activeAppointment['appointment_date'] ?> в <?= $activeAppointment['appointment_time'] ?><br>
                🔢 Номер в очереди: <strong><?= $activeAppointment['queue_number'] ?></strong><br>
                <a href="cancel_appointment.php?id=<?= $activeAppointment['id'] ?>" onclick="return confirm('Отменить запись?')">Отменить запись</a>
            </div>
        <?php endif; ?>
        
        <form action="create_appointment.php" method="POST" id="appointmentForm">
            <!-- Если пользователь не авторизован — показываем поля регистрации -->
            <?php if (!$isLoggedIn): ?>
                <h3>📝 Регистрация нового пациента</h3>
                <div class="form-group">
                    <label>ФИО *</label>
                    <input type="text" name="full_name" required>
                </div>
                <div class="form-group">
                    <label>Телефон *</label>
                    <input type="tel" name="phone" required>
                </div>
                <div class="form-group">
                    <label>E-mail *</label>
                    <input type="email" name="email" required>
                </div>
                <div class="form-group">
                    <label>Дата рождения *</label>
                    <input type="date" name="birth_date" required>
                </div>
                <div class="form-group">
                    <label>Пол *</label>
                    <div class="radio-group">
                        <label><input type="radio" name="gender" value="male"> Мужской</label>
                        <label><input type="radio" name="gender" value="female"> Женский</label>
                        <label><input type="radio" name="gender" value="other"> Другой</label>
                    </div>
                </div>
                <hr style="margin: 20px 0;">
            <?php endif; ?>
            
            <h3>👨‍⚕️ Выберите врача</h3>
            <div class="doctors-grid" id="doctorsGrid">
                <?php foreach ($doctors as $doctor): ?>
                <div class="doctor-card" data-doctor-id="<?= $doctor['id'] ?>">
                    <h3><?= htmlspecialchars($doctor['name']) ?></h3>
                    <p><?= htmlspecialchars($doctor['specialty']) ?></p>
                    <p>Кабинет №<?= $doctor['cabinet'] ?></p>
                </div>
                <?php endforeach; ?>
            </div>
            <input type="hidden" name="doctor_id" id="doctor_id" required>
            
            <div class="form-group">
                <label>Дата приёма *</label>
                <input type="date" name="appointment_date" id="appointment_date" required min="<?= date('Y-m-d') ?>">
            </div>
            
            <div class="form-group">
                <label>Время приёма *</label>
                <select name="appointment_time" required>
                    <option value="">Выберите время</option>
                    <option value="09:00">09:00</option>
                    <option value="10:00">10:00</option>
                    <option value="11:00">11:00</option>
                    <option value="12:00">12:00</option>
                    <option value="14:00">14:00</option>
                    <option value="15:00">15:00</option>
                    <option value="16:00">16:00</option>
                </select>
            </div>
            
            <div class="form-group">
                <label>Жалобы / Симптомы</label>
                <textarea name="complaints" rows="4" placeholder="Опишите, что вас беспокоит..."></textarea>
            </div>
            
            <button type="submit">📅 Записаться на приём</button>
        </form>
    </div>
</div>

<script>
    // Выбор врача
    const cards = document.querySelectorAll('.doctor-card');
    const doctorInput = document.getElementById('doctor_id');
    
    cards.forEach(card => {
        card.addEventListener('click', () => {
            cards.forEach(c => c.classList.remove('selected'));
            card.classList.add('selected');
            doctorInput.value = card.dataset.doctorId;
        });
    });
    
    // Минимальная дата завтра (сегодня уже нельзя записаться)
    const dateInput = document.getElementById('appointment_date');
    const tomorrow = new Date();
    tomorrow.setDate(tomorrow.getDate() + 1);
    dateInput.min = tomorrow.toISOString().split('T')[0];
</script>

<noscript>
    <div class="alert">⚠️ JavaScript отключен, некоторые функции могут не работать.</div>
</noscript>
</body>
</html>
