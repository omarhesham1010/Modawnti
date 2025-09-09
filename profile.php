<?php
session_start();
require_once __DIR__ . '/api/lib/UserRepository.php';

$sessionUser = $_SESSION['user'] ?? null;
if (!$sessionUser) {
    header('Location: login.php');
    exit;
}

function gravatarUrl(string $email, int $size = 64): string {
    $hash = md5(strtolower(trim($email)));
    $default = 'identicon';
    return "https://www.gravatar.com/avatar/$hash?s=$size&d=$default";
}

$alertMessage = '';
$alertType = 'success';

// Load current full user to prefill fields
$repoPrefill = new UserRepository();
$fullUser = $repoPrefill->findByEmail($sessionUser['email']);
$currentAddress = $fullUser['address'] ?? '';
$currentGenderEnum = $fullUser['gender'] ?? null; // male|female|null
$currentGenderLabel = $currentGenderEnum === 'male' ? 'ذكر' : ($currentGenderEnum === 'female' ? 'أنثى' : '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $repo = new UserRepository();
    try {
        if (isset($_POST['action']) && $_POST['action'] === 'profile') {
            $name = trim($_POST['name'] ?? '');
            $genderRaw = trim($_POST['gender'] ?? '');
            $address = trim($_POST['address'] ?? '');
            $gender = null;
            if ($genderRaw === 'ذكر') $gender = 'male';
            elseif ($genderRaw === 'أنثى') $gender = 'female';

            $profileImagePath = null;
            if (!empty($_FILES['profile_image']['name']) && is_uploaded_file($_FILES['profile_image']['tmp_name'])) {
                $uploadDir = __DIR__ . '/uploads/avatars/';
                if (!is_dir($uploadDir)) { @mkdir($uploadDir, 0777, true); }
                $ext = strtolower(pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION));
                $allowed = ['jpg','jpeg','png','gif','webp'];
                if (in_array($ext, $allowed, true)) {
                    $safeName = 'avatar_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                    $target = $uploadDir . $safeName;
                    if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $target)) {
                        $profileImagePath = 'uploads/avatars/' . $safeName;
                    }
                }
            }

            $repo->updateUserProfile((int)$sessionUser['uid'], $name, $gender, $address, $profileImagePath);
            $_SESSION['user']['name'] = $name;
            $_SESSION['user']['profile_image'] = $profileImagePath ?: ($_SESSION['user']['profile_image'] ?? null);
            // update local variables for form refill
            $currentAddress = $address;
            $currentGenderEnum = $gender;
            $currentGenderLabel = $gender === 'male' ? 'ذكر' : ($gender === 'female' ? 'أنثى' : '');
            $alertType = 'success';
            $alertMessage = 'تم تحديث الملف الشخصي بنجاح';
        } elseif (isset($_POST['action']) && $_POST['action'] === 'password') {
            $password = (string)($_POST['password'] ?? '');
            $confirm = (string)($_POST['confirmPassword'] ?? '');
            if ($password === '' || $confirm === '' || $password !== $confirm || strlen($password) < 6) {
                $alertType = 'error';
                $alertMessage = 'تحقق من كلمة المرور (لا تقل عن 6 أحرف ومتطابقة)';
            } else {
                $repo->updatePassword((int)$sessionUser['uid'], $password);
                $alertType = 'success';
                $alertMessage = 'تم تحديث كلمة المرور';
            }
        }
    } catch (Throwable $e) {
        $alertType = 'error';
        $alertMessage = 'حدث خطأ أثناء التحديث';
    }
}

$avatar = !empty($_SESSION['user']['profile_image']) ? $_SESSION['user']['profile_image'] : gravatarUrl($_SESSION['user']['email']);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الملف الشخصي - مدونتي</title>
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
                    <li class="nav-item" style="display:flex;align-items:center;gap:.5rem;">
                        <img src="<?php echo htmlspecialchars($avatar); ?>" alt="avatar" style="width:32px;height:32px;border-radius:50%;object-fit:cover;">
                        <span class="nav-link" style="padding:0;cursor:default;">&nbsp;<?php echo htmlspecialchars($_SESSION['user']['name']); ?></span>
                    </li>
                    <li class="nav-item">
                        <a href="logout.php" class="nav-link">تسجيل الخروج</a>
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
            <?php if ($alertMessage): ?>
            <div class="alert alert-<?php echo htmlspecialchars($alertType); ?>"><?php echo htmlspecialchars($alertMessage); ?></div>
            <?php endif; ?>

            <div class="form-container">
                <h2 class="form-title"><i class="fas fa-user"></i> الملف الشخصي</h2>

                <form method="post" action="profile.php" enctype="multipart/form-data" style="margin-bottom:1.5rem;">
                    <input type="hidden" name="action" value="profile">
                    <div class="form-group">
                        <label class="form-label"><i class="fas fa-user"></i> الاسم</label>
                        <input type="text" class="form-input" name="name" required value="<?php echo htmlspecialchars($_SESSION['user']['name']); ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label"><i class="fas fa-venus-mars"></i> الجنس</label>
                        <select name="gender" class="form-input">
                            <option value="" <?php echo $currentGenderLabel === '' ? 'selected' : ''; ?>>غير محدد</option>
                            <option value="ذكر" <?php echo $currentGenderLabel === 'ذكر' ? 'selected' : ''; ?>>ذكر</option>
                            <option value="أنثى" <?php echo $currentGenderLabel === 'أنثى' ? 'selected' : ''; ?>>أنثى</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label"><i class="fas fa-map-marker-alt"></i> العنوان</label>
                        <input type="text" class="form-input" name="address" value="<?php echo htmlspecialchars($currentAddress); ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label"><i class="fas fa-image"></i> الصورة الشخصية</label>
                        <div style="display:flex;align-items:center;gap:1rem;">
                            <img src="<?php echo htmlspecialchars($avatar); ?>" alt="current avatar" style="width:56px;height:56px;border-radius:50%;object-fit:cover;">
                            <input type="file" class="form-input" name="profile_image" accept="image/*">
                        </div>
                        <small>اترك الحقل فارغاً للاحتفاظ بالصورة الحالية</small>
                    </div>
                    <button type="submit" class="btn"><i class="fas fa-save"></i> حفظ التغييرات</button>
                </form>

                <h2 class="form-title"><i class="fas fa-key"></i> تغيير كلمة المرور</h2>
                <form method="post" action="profile.php">
                    <input type="hidden" name="action" value="password">
                    <div class="form-group">
                        <label class="form-label"><i class="fas fa-lock"></i> كلمة المرور الجديدة</label>
                        <input type="password" class="form-input" name="password" minlength="6" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label"><i class="fas fa-lock"></i> تأكيد كلمة المرور</label>
                        <input type="password" class="form-input" name="confirmPassword" minlength="6" required>
                    </div>
                    <button type="submit" class="btn"><i class="fas fa-save"></i> تحديث كلمة المرور</button>
                </form>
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


