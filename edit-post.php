<?php
session_start();
require_once __DIR__ . '/api/lib/PostRepository.php';

$sessionUser = $_SESSION['user'] ?? null;
if (!$sessionUser) {
    header('Location: login.php');
    exit;
}

function gravatarUrl(string $email, int $size = 32): string {
    $hash = md5(strtolower(trim($email)));
    $default = 'identicon';
    return "https://www.gravatar.com/avatar/$hash?s=$size&d=$default";
}

$pid = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($pid <= 0) { header('Location: index.php'); exit; }

$repo = new PostRepository();
$post = $repo->findPostById($pid);
if (!$post) { header('Location: index.php'); exit; }
if ((int)$post['author_id'] !== (int)$sessionUser['uid']) { header('Location: post.php?id=' . $pid); exit; }

$alertMessage = '';
$alertType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'delete') {
        // delete post (owner only)
        if (!empty($post['image_path'])) {
            $old = __DIR__ . '/' . $post['image_path'];
            if (is_file($old)) { @unlink($old); }
        }
        $repo->deletePost($pid, (int)$sessionUser['uid']);
        header('Location: index.php');
        exit;
    }
    $title = trim($_POST['title'] ?? '');
    $body = trim($_POST['body'] ?? '');
    $imagePath = null;
    $removeImage = isset($_POST['remove_image']) && $_POST['remove_image'] === '1';
    if ($title === '' || $body === '') {
        $alertType = 'error';
        $alertMessage = 'يرجى ملء جميع الحقول';
    } else {
        // optional new image
        if (!empty($_FILES['post_image']['name']) && is_uploaded_file($_FILES['post_image']['tmp_name'])) {
            $uploadDir = __DIR__ . '/uploads/posts/';
            if (!is_dir($uploadDir)) { @mkdir($uploadDir, 0777, true); }
            $ext = strtolower(pathinfo($_FILES['post_image']['name'], PATHINFO_EXTENSION));
            $safeName = 'post_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $target = $uploadDir . $safeName;
            if (move_uploaded_file($_FILES['post_image']['tmp_name'], $target)) {
                $imagePath = 'uploads/posts/' . $safeName;
            }
        }
        // delete old file if removal requested
        if ($removeImage && !empty($post['image_path'])) {
            $old = __DIR__ . '/' . $post['image_path'];
            if (is_file($old)) { @unlink($old); }
        }
        try {
            $repo->updatePost($pid, (int)$sessionUser['uid'], $title, $body, $imagePath, $removeImage);
            header('Location: post.php?id=' . $pid);
            exit;
        } catch (Throwable $e) {
            $alertType = 'error';
            $alertMessage = 'حدث خطأ أثناء التحديث';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تعديل المنشور - مدونتي</title>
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
                        <?php $avatar = !empty($sessionUser['profile_image']) ? $sessionUser['profile_image'] : gravatarUrl($sessionUser['email']); ?>
                        <img src="<?php echo htmlspecialchars($avatar); ?>" alt="avatar" style="width:32px;height:32px;border-radius:50%;object-fit:cover;">
                        <span class="nav-link" style="padding:0;cursor:default;">&nbsp;<?php echo htmlspecialchars($sessionUser['name']); ?></span>
                    </li>
                    <li class="nav-item">
                        <a href="profile.php" class="nav-link">الملف الشخصي</a>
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
                <h2 class="form-title"><i class="fas fa-edit"></i> تعديل المنشور</h2>

                <form method="post" action="edit-post.php?id=<?php echo (int)$pid; ?>" enctype="multipart/form-data">
                    <div class="form-group">
                        <label class="form-label"><i class="fas fa-heading"></i> العنوان</label>
                        <input type="text" class="form-input" name="title" required value="<?php echo htmlspecialchars($post['title']); ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label"><i class="fas fa-align-right"></i> المحتوى</label>
                        <textarea name="body" class="form-textarea" rows="10" required><?php echo htmlspecialchars($post['body']); ?></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label"><i class="fas fa-image"></i> صورة المنشور</label>
                        <?php if (!empty($post['image_path'])): ?>
                        <div style="margin-bottom:.75rem;">
                            <img src="<?php echo htmlspecialchars($post['image_path']); ?>" alt="post image" style="width:100%;max-height:260px;object-fit:cover;border-radius:8px;">
                        </div>
                        <label style="display:flex;align-items:center;gap:.5rem;margin-bottom:.5rem;">
                            <input type="checkbox" name="remove_image" value="1"> إزالة الصورة الحالية
                        </label>
                        <?php endif; ?>
                        <input type="file" name="post_image" class="form-input" accept="image/*">
                        <small>اترك الحقل فارغاً للاحتفاظ بالصورة الحالية</small>
                    </div>
                    <button type="submit" class="btn"><i class="fas fa-save"></i> حفظ</button>
                    <a href="post.php?id=<?php echo (int)$pid; ?>" class="btn" style="background:var(--secondary-color);">إلغاء</a>
                </form>

                <form method="post" action="edit-post.php?id=<?php echo (int)$pid; ?>" onsubmit="return confirm('هل أنت متأكد من حذف هذا المنشور؟ لا يمكن التراجع.');" style="margin-top:1rem;">
                    <input type="hidden" name="action" value="delete">
                    <button type="submit" class="btn" style="background:#c0392b;"><i class="fas fa-trash"></i> حذف المنشور</button>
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


