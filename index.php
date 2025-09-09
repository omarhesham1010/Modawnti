<?php
session_start();

$currentUser = $_SESSION['user'] ?? null;
require_once __DIR__ . '/api/lib/PostRepository.php';

function gravatarUrl(string $email, int $size = 32): string {
    $hash = md5(strtolower(trim($email)));
    $default = 'identicon';
    return "https://www.gravatar.com/avatar/$hash?s=$size&d=$default";
}

$posts = (new PostRepository())->getLatestPosts(20);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>المدونة - الصفحة الرئيسية</title>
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
                        <a href="index.php" class="nav-link active">الرئيسية</a>
                    </li>
                    <li class="nav-item">
                        <a href="add-post.php" class="nav-link">إضافة منشور</a>
                    </li>
                    <?php if ($currentUser): ?>
                    <li class="nav-item" style="display:flex;align-items:center;gap:.5rem;">
                        <?php $avatar = !empty($currentUser['profile_image']) ? $currentUser['profile_image'] : gravatarUrl($currentUser['email']); ?>
                        <img src="<?php echo htmlspecialchars($avatar); ?>" alt="avatar" style="width:32px;height:32px;border-radius:50%;object-fit:cover;">
                        <span class="nav-link" style="padding:0;cursor:default;"><?php echo htmlspecialchars($currentUser['name']); ?></span>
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
            <section class="hero-section">
                <h1>مرحباً بك في مدونتي</h1>
                <p>اكتشف المقالات الشيقة وشاركنا آراءك</p>
            </section>

            <section class="posts-section">
                <h2>أحدث المنشورات</h2>
                <div class="posts-grid" id="postsGrid" data-server="1">
                    <?php foreach ($posts as $post): ?>
                    <div class="post-card" onclick="window.location.href='post.php?id=<?php echo (int)$post['pid']; ?>'">
                        <div class="post-header">
                            <h3 class="post-title"><?php echo htmlspecialchars($post['title']); ?></h3>
                            <div class="post-meta">
                                <span class="post-author">
                                    <i class="fas fa-user"></i>
                                    <?php echo htmlspecialchars($post['author_name']); ?>
                                </span>
                                <span class="post-date">
                                    <i class="fas fa-calendar"></i>
                                    <?php echo htmlspecialchars(date('Y-m-d', strtotime($post['created_at']))); ?>
                                </span>
                            </div>
                        </div>
                        <?php if (!empty($post['image_path'])): ?>
                        <div style="margin-bottom: .75rem;">
                            <img src="<?php echo htmlspecialchars($post['image_path']); ?>" alt="post image" style="width:100%;max-height:260px;object-fit:cover;border-radius:8px;">
                        </div>
                        <?php endif; ?>
                        <div class="post-body">
                            <p class="post-excerpt"><?php echo htmlspecialchars(mb_substr($post['body'], 0, 150)); ?>...</p>
                            <a href="post.php?id=<?php echo (int)$post['pid']; ?>" class="read-more" onclick="event.stopPropagation();">
                                اقرأ المزيد
                                <i class="fas fa-arrow-left"></i>
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>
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


