// البيانات المحاكية
let users = JSON.parse(localStorage.getItem('users')) || [
    {
        id: 1,
        name: 'أحمد محمد',
        email: 'ahmed@example.com',
        password: '123456',
        gender: 'ذكر',
        address: 'القاهرة، مصر'
    },
    {
        id: 2,
        name: 'فاطمة علي',
        email: 'fatima@example.com',
        password: '123456',
        gender: 'أنثى',
        address: 'الإسكندرية، مصر'
    }
];

let posts = JSON.parse(localStorage.getItem('posts')) || [
    {
        id: 1,
        title: 'مرحباً بك في عالم البرمجة',
        body: 'البرمجة هي فن حل المشاكل باستخدام الكمبيوتر. إنها مهارة مهمة في عصرنا الحالي حيث أصبحت التكنولوجيا جزءاً لا يتجزأ من حياتنا اليومية. من خلال تعلم البرمجة، يمكنك إنشاء تطبيقات مفيدة، مواقع ويب تفاعلية، وحتى ألعاب ممتعة.',
        authorId: 1,
        authorName: 'أحمد محمد',
        date: '2024-01-15',
        comments: [
            {
                id: 1,
                postId: 1,
                authorId: 2,
                authorName: 'فاطمة علي',
                body: 'مقال رائع! شكراً لك على هذه المعلومات المفيدة.',
                date: '2024-01-16'
            }
        ]
    },
    {
        id: 2,
        title: 'نصائح لتعلم البرمجة بشكل فعال',
        body: 'تعلم البرمجة يتطلب الصبر والمثابرة. إليك بعض النصائح التي ستساعدك في رحلتك التعليمية: 1. ابدأ بلغة بسيطة مثل Python أو JavaScript. 2. تدرب يومياً حتى لو لمدة 30 دقيقة. 3. اقرأ الكود المكتوب من قبل الآخرين. 4. لا تخف من ارتكاب الأخطاء، فهي جزء من عملية التعلم.',
        authorId: 2,
        authorName: 'فاطمة علي',
        date: '2024-01-20',
        comments: []
    },
    {
        id: 3,
        title: 'مستقبل الذكاء الاصطناعي',
        body: 'الذكاء الاصطناعي يغير العالم من حولنا بسرعة كبيرة. من السيارات ذاتية القيادة إلى المساعدات الذكية، نحن نشهد ثورة تكنولوجية حقيقية. لكن مع هذه التطورات تأتي تحديات جديدة مثل الخصوصية والأمان والوظائف. يجب علينا أن نكون مستعدين لهذا المستقبل.',
        authorId: 1,
        authorName: 'أحمد محمد',
        date: '2024-01-25',
        comments: []
    }
];

let currentUser = JSON.parse(localStorage.getItem('currentUser')) || null;

// حفظ البيانات في localStorage
function saveData() {
    localStorage.setItem('users', JSON.stringify(users));
    localStorage.setItem('posts', JSON.stringify(posts));
    localStorage.setItem('currentUser', JSON.stringify(currentUser));
}

// تحميل المنشورات في الصفحة الرئيسية
function loadPosts() {
    const postsGrid = document.getElementById('postsGrid');
    if (!postsGrid) return;
    // إذا كانت الصفحة قد رُسمت من الخادم فلا نعيد البناء من الـ JS
    if (postsGrid.getAttribute('data-server') === '1') return;

    if (posts.length === 0) {
        postsGrid.innerHTML = '<div class="loading"><i class="fas fa-spinner"></i><p>لا توجد منشورات متاحة</p></div>';
        return;
    }

    postsGrid.innerHTML = posts.map(post => `
        <div class="post-card" onclick="viewPost(${post.id})">
            <div class="post-header">
                <h3 class="post-title">${post.title}</h3>
                <div class="post-meta">
                    <span class="post-author">
                        <i class="fas fa-user"></i>
                        ${post.authorName}
                    </span>
                    <span class="post-date">
                        <i class="fas fa-calendar"></i>
                        ${formatDate(post.date)}
                    </span>
                </div>
            </div>
            <div class="post-body">
                <p class="post-excerpt">${post.body.substring(0, 150)}...</p>
                <a href="#" class="read-more" onclick="event.stopPropagation(); viewPost(${post.id})">
                    اقرأ المزيد
                    <i class="fas fa-arrow-left"></i>
                </a>
            </div>
        </div>
    `).join('');
}

// عرض منشور محدد
function viewPost(postId) {
    // الانتقال إلى صفحة المنشور
    window.location.href = `post.php?id=${postId}`;
}

// إضافة تعليق جديد
function addComment(postId) {
    const commentBody = document.getElementById('commentBody').value.trim();
    if (!commentBody) {
        showAlert('يرجى كتابة تعليق', 'error');
        return;
    }

    if (!currentUser) {
        showAlert('يجب تسجيل الدخول لإضافة تعليق', 'error');
        return;
    }

    const post = posts.find(p => p.id === postId);
    if (!post) return;

    const newComment = {
        id: Date.now(),
        postId: postId,
        authorId: currentUser.id,
        authorName: currentUser.name,
        body: commentBody,
        date: new Date().toISOString().split('T')[0]
    };

    post.comments.push(newComment);
    saveData();

    // إعادة تحميل التعليقات
    const commentsList = document.getElementById('commentsList');
    const newCommentElement = document.createElement('div');
    newCommentElement.className = 'comment';
    newCommentElement.innerHTML = `
        <div class="comment-header">
            <span class="comment-author">${newComment.authorName}</span>
            <span class="comment-date">${formatDate(newComment.date)}</span>
        </div>
        <div class="comment-body">${newComment.body}</div>
    `;
    commentsList.appendChild(newCommentElement);

    // مسح النموذج
    document.getElementById('commentBody').value = '';
    showAlert('تم إضافة التعليق بنجاح', 'success');
}

// تنسيق التاريخ
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('ar-SA', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
}

// عرض رسالة تنبيه
function showAlert(message, type = 'success') {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type}`;
    alertDiv.textContent = message;
    
    const container = document.querySelector('.container') || document.querySelector('.form-container');
    if (container) {
        container.insertBefore(alertDiv, container.firstChild);
        
        setTimeout(() => {
            alertDiv.remove();
        }, 3000);
    }
}

// تسجيل الدخول
function login(email, password) {
    const user = users.find(u => u.email === email && u.password === password);
    if (user) {
        currentUser = user;
        saveData();
        showAlert('تم تسجيل الدخول بنجاح', 'success');
        setTimeout(() => {
            window.location.href = 'index.php';
        }, 1000);
        return true;
    } else {
        showAlert('البريد الإلكتروني أو كلمة المرور غير صحيحة', 'error');
        return false;
    }
}

// تسجيل الخروج
function logout() {
    currentUser = null;
    saveData();
    showAlert('تم تسجيل الخروج بنجاح', 'success');
    setTimeout(() => {
        window.location.href = 'index.php';
    }, 1000);
}

// التسجيل
function register(name, email, password, gender, address) {
    // التحقق من وجود المستخدم
    if (users.find(u => u.email === email)) {
        showAlert('البريد الإلكتروني مستخدم بالفعل', 'error');
        return false;
    }

    const newUser = {
        id: Date.now(),
        name: name,
        email: email,
        password: password,
        gender: gender,
        address: address
    };

    users.push(newUser);
    saveData();
    showAlert('تم إنشاء الحساب بنجاح', 'success');
    setTimeout(() => {
        window.location.href = 'login.php';
    }, 1000);
    return true;
}

// إضافة منشور جديد
function addPost(title, body) {
    if (!currentUser) {
        showAlert('يجب تسجيل الدخول لإضافة منشور', 'error');
        return false;
    }

    // حاول الإرسال إلى الخادم أولاً
    fetch('api/add_post.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            title: title,
            body: body,
            authorId: currentUser.id
        })
    })
    .then(async (res) => {
        const data = await res.json().catch(() => ({}));
        if (!res.ok || !data.success) {
            throw new Error(data.error || 'Request failed');
        }
        return data;
    })
    .then((data) => {
        // نجاح من الخادم
        showAlert('تم إضافة المنشور بنجاح', 'success');
        setTimeout(() => {
            window.location.href = 'index.php';
        }, 800);
    })
    .catch(() => {
        // في حالة فشل الاتصال بالخادم، نحفظ محلياً كحل مؤقت
        const fallbackPost = {
            id: Date.now(),
            title: title,
            body: body,
            authorId: currentUser.id,
            authorName: currentUser.name,
            date: new Date().toISOString().split('T')[0],
            comments: []
        };
        posts.push(fallbackPost);
        saveData();
        showAlert('تم الحفظ محلياً لعدم توفر الاتصال بالخادم', 'error');
        setTimeout(() => {
            window.location.href = 'index.php';
        }, 800);
    });
    return true;
}

// تهيئة الصفحة
document.addEventListener('DOMContentLoaded', function() {
    // تحميل المنشورات في الصفحة الرئيسية
    if (document.getElementById('postsGrid')) {
        loadPosts();
    }

    // إعداد قائمة الهاتف المحمول
    const hamburger = document.querySelector('.hamburger');
    const navMenu = document.querySelector('.nav-menu');

    if (hamburger && navMenu) {
        hamburger.addEventListener('click', function() {
            hamburger.classList.toggle('active');
            navMenu.classList.toggle('active');
        });

        // إغلاق القائمة عند النقر على رابط
        document.querySelectorAll('.nav-link').forEach(link => {
            link.addEventListener('click', () => {
                hamburger.classList.remove('active');
                navMenu.classList.remove('active');
            });
        });
    }
});
