<?php
session_start();
require_once __DIR__ . '/api/lib/PostRepository.php';

$sessionUser = $_SESSION['user'] ?? null;

function gravatarUrl(string $email, int $size = 32): string {
    $hash = md5(strtolower(trim($email)));
    $default = 'identicon';
    return "https://www.gravatar.com/avatar/$hash?s=$size&d=$default";
}

$postId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($postId <= 0) {
    header('Location: index.php');
    exit;
}

$repo = new PostRepository();

// Handle new comment
$alertMessage = '';
$alertType = 'success';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $commentBody = trim($_POST['comment_body'] ?? '');
    if (!$sessionUser) {
        $alertType = 'error';
        $alertMessage = 'يجب تسجيل الدخول لإضافة تعليق';
    } elseif ($commentBody === '') {
        $alertType = 'error';
        $alertMessage = 'يرجى كتابة تعليق';
    } else {
        try {
            $repo->addComment($postId, (int)$sessionUser['uid'], $commentBody);
            $alertType = 'success';
            $alertMessage = 'تم إضافة التعليق بنجاح';
            header('Location: post.php?id=' . $postId);
            exit;
        } catch (Throwable $e) {
            $alertType = 'error';
            $alertMessage = 'حدث خطأ أثناء إضافة التعليق';
        }
    }
}

$post = $repo->findPostById($postId);
if (!$post) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($post['title']); ?> - مدونتي</title>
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
                    <?php if ($sessionUser): ?>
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
            <?php if ($alertMessage): ?>
            <div class="alert alert-<?php echo htmlspecialchars($alertType); ?>"><?php echo htmlspecialchars($alertMessage); ?></div>
            <?php endif; ?>

            <div class="post-page">
                <div class="post-content">
                    <h1><?php echo htmlspecialchars($post['title']); ?></h1>
                    <div class="post-meta">
                        <span class="post-author">
                            <i class="fas fa-user"></i>
                            <?php echo htmlspecialchars($post['author_name']); ?>
                        </span>
                        <span class="post-date">
                            <i class="fas fa-calendar"></i>
                            <?php echo htmlspecialchars(date('Y-m-d', strtotime($post['created_at']))); ?>
                        </span>
                        <?php if ($sessionUser && (int)$sessionUser['uid'] === (int)$post['author_id']): ?>
                        <span class="post-date">
                            <i class="fas fa-edit"></i>
                            <a href="edit-post.php?id=<?php echo (int)$postId; ?>" class="nav-link" style="display:inline;">تحرير</a>
                        </span>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($post['image_path'])): ?>
                    <div style="margin: .75rem 0;">
                        <img src="<?php echo htmlspecialchars($post['image_path']); ?>" alt="post image" style="width:100%;max-height:420px;object-fit:cover;border-radius:8px;">
                    </div>
                    <?php endif; ?>
                    <div class="post-body">
                        <?php echo nl2br(htmlspecialchars($post['body'])); ?>
                    </div>
                </div>

                <div class="comments-section">
                    <h3 class="comments-title">التعليقات (<?php echo count($post['comments']); ?>)</h3>

                    <div id="commentsList">
                        <?php foreach ($post['comments'] as $comment): ?>
                        <div class="comment">
                            <div class="comment-header">
                                <span class="comment-author"><?php echo htmlspecialchars($comment['author_name']); ?></span>
                                <span class="comment-date"><?php echo htmlspecialchars(date('Y-m-d', strtotime($comment['created_at']))); ?></span>
                            </div>
                            <div class="comment-body"><?php echo nl2br(htmlspecialchars($comment['body'])); ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="new-comment-form">
                        <h3>أضف تعليقاً</h3>
                        <form method="post" action="post.php?id=<?php echo (int)$postId; ?>">
                            <div class="form-group">
                                <textarea 
                                    name="comment_body" 
                                    class="form-textarea" 
                                    placeholder="اكتب تعليقك هنا..."
                                    required
                                ></textarea>
                            </div>
                            <button type="submit" class="btn">إضافة التعليق</button>
                        </form>
                    </div>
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


