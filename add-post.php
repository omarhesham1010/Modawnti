<?php
session_start();
require_once __DIR__ . '/api/lib/PostRepository.php';

$alertMessage = '';
$alertType = 'success';

$sessionUser = $_SESSION['user'] ?? null;
function gravatarUrl(string $email, int $size = 32): string {
    $hash = md5(strtolower(trim($email)));
    $default = 'identicon';
    return "https://www.gravatar.com/avatar/$hash?s=$size&d=$default";
}
if (!$sessionUser) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $body = trim($_POST['body'] ?? '');
    $imagePath = null;
    if ($title === '' || $body === '') {
        $alertType = 'error';
        $alertMessage = 'يرجى ملء جميع الحقول';
    } else {
        try {
            // handle image upload
            if (!empty($_FILES['post_image']['name'])) {
                $uploadDir = __DIR__ . '/uploads/posts/';
                if (!is_dir($uploadDir)) { @mkdir($uploadDir, 0777, true); }
                $ext = pathinfo($_FILES['post_image']['name'], PATHINFO_EXTENSION);
                $safeName = 'post_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . strtolower($ext);
                $target = $uploadDir . $safeName;
                if (is_uploaded_file($_FILES['post_image']['tmp_name'])) {
                    move_uploaded_file($_FILES['post_image']['tmp_name'], $target);
                    $imagePath = 'uploads/posts/' . $safeName;
                }
            }

            $repo = new PostRepository();
            $pid = $repo->createPost((int)$sessionUser['uid'], $title, $body, $imagePath);
            $alertType = 'success';
            $alertMessage = 'تم إضافة المنشور بنجاح';
            echo '<meta http-equiv="refresh" content="1;url=index.php">';
        } catch (Throwable $e) {
            $alertType = 'error';
            $alertMessage = 'حدث خطأ أثناء حفظ المنشور';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إضافة منشور جديد - مدونتي</title>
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
                        <a href="add-post.php" class="nav-link active">إضافة منشور</a>
                    </li>
                    <?php if ($sessionUser): ?>
                    <li class="nav-item" style="display:flex;align-items:center;gap:.5rem;">
                        <?php $avatar = !empty($sessionUser['profile_image']) ? $sessionUser['profile_image'] : gravatarUrl($sessionUser['email']); ?>
                        <img src="<?php echo htmlspecialchars($avatar); ?>" alt="avatar" style="width:32px;height:32px;border-radius:50%;object-fit:cover;">
                        <span class="nav-link" style="padding:0;cursor:default;"><?php echo htmlspecialchars($sessionUser['name']); ?></span>
                    </li>
                    <li class="nav-item">
                        <a href="profile.php" class="nav-link">الملف الشخصي</a>
                    </li>
                    <li class="nav-item">
                        <a href="logout.php" class="nav-link">تسجيل الخروج</a>
                    </li>
                    <?php else: ?>
                    <li class="nav-item">
                        <a href="login.php" class="nav-link">تسجيل الدخول</a>
                    </li>
                    <li class="nav-item">
                        <a href="register.php" class="nav-link">التسجيل</a>
                    </li>
                    <?php endif; ?>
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
                    <i class="fas fa-plus-circle"></i>
                    إضافة منشور جديد
                </h2>
                
                <?php if ($alertMessage): ?>
                <div class="alert alert-<?php echo htmlspecialchars($alertType); ?>"><?php echo htmlspecialchars($alertMessage); ?></div>
                <?php endif; ?>

                <form id="addPostForm" method="post" action="add-post.php" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="postTitle" class="form-label">
                            <i class="fas fa-heading"></i>
                            عنوان المنشور
                        </label>
                        <input 
                            type="text" 
                            id="postTitle" 
                            name="title"
                            class="form-input" 
                            placeholder="اكتب عنوان المنشور هنا"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="postBody" class="form-label">
                            <i class="fas fa-align-right"></i>
                            محتوى المنشور
                        </label>
                        <textarea 
                            id="postBody" 
                            name="body"
                            class="form-textarea" 
                            placeholder="اكتب محتوى المنشور هنا..."
                            required
                            rows="10"
                        ></textarea>
                    </div>

                    <div class="form-group">
                        <label for="postImage" class="form-label">
                            <i class="fas fa-image"></i>
                            صورة المنشور (اختياري)
                        </label>
                        <input 
                            type="file" 
                            id="postImage" 
                            name="post_image"
                            class="form-input"
                            accept="image/*"
                        >
                    </div>

                    <button type="submit" class="btn">
                        <i class="fas fa-paper-plane"></i>
                        نشر المنشور
                    </button>
                </form>

                <div style="text-align: center; margin-top: 1.5rem;">
                    <a href="index.php" style="color: var(--secondary-color); text-decoration: none;">
                        <i class="fas fa-arrow-right"></i>
                        العودة للصفحة الرئيسية
                    </a>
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


