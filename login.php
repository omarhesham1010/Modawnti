<?php
session_start();
require_once __DIR__ . '/api/lib/UserRepository.php';

$alertMessage = '';
$alertType = 'error';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = (string)($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $alertMessage = 'يرجى إدخال البريد الإلكتروني وكلمة المرور';
    } else {
        try {
            $repo = new UserRepository();
            $user = $repo->verifyCredentials($email, $password);
            if ($user) {
                $_SESSION['user'] = [
                    'uid' => $user['uid'],
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'profile_image' => $user['profile_image'] ?? null
                ];
                echo '<meta http-equiv="refresh" content="0;url=index.php">';
                exit;
            } else {
                $alertMessage = 'البريد الإلكتروني أو كلمة المرور غير صحيحة';
            }
        } catch (Throwable $e) {
            $alertMessage = 'حدث خطأ أثناء تسجيل الدخول';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول - مدونتي</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <header class="header">
        <nav class="navbar">
            <div class="nav-container">
                <div class="nav-logo">
                    <h2><i class="fas fa-blog"></i> مدونتي</h2>
                </div>
                <ul class="nav-menu">
                    <li class="nav-item">
                        <a href="index.php" class="nav-link">الرئيسية</a>
                    </li>
                    <li class="nav-item">
                        <a href="add-post.php" class="nav-link">إضافة منشور</a>
                    </li>
                    <li class="nav-item">
                        <a href="login.php" class="nav-link active">تسجيل الدخول</a>
                    </li>
                    <li class="nav-item">
                        <a href="register.php" class="nav-link">التسجيل</a>
                    </li>
                </ul>
                <div class="hamburger">
                    <span class="bar"></span>
                    <span class="bar"></span>
                    <span class="bar"></span>
                </div>
            </div>
        </nav>
    </header>

    <main class="main-content">
        <div class="container">
            <div class="form-container">
                <h2 class="form-title">
                    <i class="fas fa-sign-in-alt"></i>
                    تسجيل الدخول
                </h2>
                
                <?php if ($alertMessage): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($alertMessage); ?></div>
                <?php endif; ?>

                <form id="loginForm" method="post" action="login.php">
                    <div class="form-group">
                        <label for="email" class="form-label">
                            <i class="fas fa-envelope"></i>
                            البريد الإلكتروني
                        </label>
                        <input 
                            type="email" 
                            id="email" 
                            name="email"
                            class="form-input" 
                            placeholder="أدخل بريدك الإلكتروني"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="password" class="form-label">
                            <i class="fas fa-lock"></i>
                            كلمة المرور
                        </label>
                        <input 
                            type="password" 
                            id="password" 
                            name="password"
                            class="form-input" 
                            placeholder="أدخل كلمة المرور"
                            required
                        >
                    </div>

                    <button type="submit" class="btn">
                        <i class="fas fa-sign-in-alt"></i>
                        تسجيل الدخول
                    </button>
                </form>

                <div style="text-align: center; margin-top: 1.5rem;">
                    <p>ليس لديك حساب؟ 
                        <a href="register.php" style="color: var(--secondary-color); text-decoration: none;">
                            سجل الآن
                        </a>
                    </p>
                </div>
             </div>
        </div>
    </main>

    <footer class="footer">
        <div class="container">
            <p>&copy; 2024 مدونتي. جميع الحقوق محفوظة.</p>
        </div>
    </footer>

    <script src="js/main.js"></script>
</body>
</html>


