<?php
require_once __DIR__ . '/api/lib/UserRepository.php';

$alertMessage = '';
$alertType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = (string)($_POST['password'] ?? '');
    $confirmPassword = (string)($_POST['confirmPassword'] ?? '');
    $genderRaw = trim($_POST['gender'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $profileImagePath = null;

    $gender = null;
    if ($genderRaw === 'ذكر') $gender = 'male';
    elseif ($genderRaw === 'أنثى') $gender = 'female';

    if ($name === '' || $email === '' || $password === '' || $confirmPassword === '' || $address === '') {
        $alertType = 'error';
        $alertMessage = 'يرجى ملء جميع الحقول المطلوبة';
    } elseif ($password !== $confirmPassword) {
        $alertType = 'error';
        $alertMessage = 'كلمة المرور غير متطابقة';
    } elseif (strlen($password) < 6) {
        $alertType = 'error';
        $alertMessage = 'كلمة المرور يجب أن تكون 6 أحرف على الأقل';
    } else {
        try {
            $repo = new UserRepository();
            if ($repo->emailExists($email)) {
                $alertType = 'error';
                $alertMessage = 'البريد الإلكتروني مستخدم بالفعل';
            } else {
                // Handle profile image upload
                if (!empty($_FILES['profile_image']['name'])) {
                    $uploadDir = __DIR__ . '/uploads/avatars/';
                    if (!is_dir($uploadDir)) { @mkdir($uploadDir, 0777, true); }
                    $ext = pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION);
                    $safeName = 'avatar_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . strtolower($ext);
                    $target = $uploadDir . $safeName;
                    if (is_uploaded_file($_FILES['profile_image']['tmp_name'])) {
                        move_uploaded_file($_FILES['profile_image']['tmp_name'], $target);
                        $profileImagePath = 'uploads/avatars/' . $safeName;
                    }
                }

                $uid = $repo->createUser($name, $email, $password, $gender, $address, $profileImagePath);
                $alertType = 'success';
                $alertMessage = 'تم إنشاء الحساب بنجاح';
                echo '<meta http-equiv="refresh" content="1;url=login.php">';
            }
        } catch (Throwable $e) {
            $alertType = 'error';
            $alertMessage = 'حدث خطأ أثناء إنشاء الحساب';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>التسجيل - مدونتي</title>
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
                        <a href="login.php" class="nav-link">تسجيل الدخول</a>
                    </li>
                    <li class="nav-item">
                        <a href="register.php" class="nav-link active">التسجيل</a>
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
                    <i class="fas fa-user-plus"></i>
                    إنشاء حساب جديد
                </h2>
                
                <?php if ($alertMessage): ?>
                <div class="alert alert-<?php echo htmlspecialchars($alertType); ?>"><?php echo htmlspecialchars($alertMessage); ?></div>
                <?php endif; ?>

                <form id="registerForm" method="post" action="register.php" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="name" class="form-label">
                            <i class="fas fa-user"></i>
                            الاسم الكامل
                        </label>
                        <input 
                            type="text" 
                            id="name" 
                            name="name"
                            class="form-input" 
                            placeholder="أدخل اسمك الكامل"
                            required
                        >
                    </div>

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
                            minlength="6"
                        >
                    </div>

                    <div class="form-group">
                        <label for="confirmPassword" class="form-label">
                            <i class="fas fa-lock"></i>
                            تأكيد كلمة المرور
                        </label>
                        <input 
                            type="password" 
                            id="confirmPassword" 
                            name="confirmPassword"
                            class="form-input" 
                            placeholder="أعد إدخال كلمة المرور"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="gender" class="form-label">
                            <i class="fas fa-venus-mars"></i>
                            الجنس
                        </label>
                        <select id="gender" name="gender" class="form-input" required>
                            <option value="">اختر الجنس</option>
                            <option value="ذكر">ذكر</option>
                            <option value="أنثى">أنثى</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="address" class="form-label">
                            <i class="fas fa-map-marker-alt"></i>
                            العنوان
                        </label>
                        <input 
                            type="text" 
                            id="address" 
                            name="address"
                            class="form-input" 
                            placeholder="أدخل عنوانك"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="profile_image" class="form-label">
                            <i class="fas fa-image"></i>
                            الصورة الشخصية (اختياري)
                        </label>
                        <input 
                            type="file" 
                            id="profile_image" 
                            name="profile_image"
                            accept="image/*"
                            class="form-input"
                        >
                    </div>

                    <button type="submit" class="btn">
                        <i class="fas fa-user-plus"></i>
                        إنشاء الحساب
                    </button>
                </form>

                <div style="text-align: center; margin-top: 1.5rem;">
                    <p>لديك حساب بالفعل؟ 
                        <a href="login.php" style="color: var(--secondary-color); text-decoration: none;">
                            سجل دخولك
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


