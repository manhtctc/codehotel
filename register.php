<?php
session_start();

$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';
    $first_name = isset($_POST['first_name']) ? trim($_POST['first_name']) : '';
    
    if (!empty($email) && !empty($password) && !empty($first_name)) {
        $_SESSION['user_email'] = $email;
        header("Location: index.php");
        exit();
    } else {
        $error_msg = 'Vui lòng điền đầy đủ tất cả các thông tin!';
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng ký tài khoản — StayEase</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Phosphor Icons -->
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700&display=swap" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    
    <style>
        body {
            background: var(--color-white);
            color: var(--color-text);
            font-family: 'Inter', sans-serif;
        }
        .split-screen {
            min-height: 100vh;
        }
        .form-side {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            background: var(--color-white);
        }
        .form-wrapper {
            width: 100%;
            max-width: 420px;
        }
        .img-side {
            background: url('https://images.unsplash.com/photo-1566073771259-6a8506099945?q=80&w=2000&auto=format&fit=crop') no-repeat center center;
            background-size: cover;
            position: relative;
        }
        .img-side::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: linear-gradient(135deg, rgba(15, 17, 32, 0.85) 0%, rgba(15, 17, 32, 0.3) 100%);
        }
        .auth-input {
            height: 52px;
            background: var(--color-offwhite);
            border: 1.5px solid var(--color-border);
            color: var(--color-text);
            border-radius: 12px;
            font-size: 0.9rem;
            padding: 0 16px;
        }
        .auth-input:focus {
            background: #fff;
            border-color: var(--color-accent);
            box-shadow: 0 0 0 3px rgba(201, 169, 110, 0.1);
        }
        .auth-input::placeholder {
            color: #bbb;
        }
        .auth-label {
            font-size: 0.82rem;
            font-weight: 500;
            color: var(--color-text);
            margin-bottom: 6px;
        }
        .btn-social {
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            border: 1.5px solid var(--color-border);
            background: var(--color-white);
            color: var(--color-text);
            font-weight: 500;
            font-size: 0.9rem;
            border-radius: 12px;
            transition: all 0.25s ease;
        }
        .btn-social:hover {
            background: var(--color-offwhite);
            border-color: var(--color-accent);
        }
        .divider {
            position: relative;
            text-align: center;
            margin: 24px 0;
        }
        .divider::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: var(--color-border);
        }
        .divider span {
            position: relative;
            background: var(--color-white);
            padding: 0 16px;
            color: var(--color-text-light);
            font-size: 0.82rem;
        }
    </style>
</head>
<body>

    <div class="row g-0 split-screen">
        <!-- Right Side: Image -->
        <div class="col-lg-6 img-side d-none d-lg-flex align-items-center justify-content-center p-5 order-2 order-lg-1">
            <div class="text-center text-white position-relative z-1" style="max-width: 500px;">
                <h1 class="display-4 fw-bold mb-4" style="font-family: 'Playfair Display', serif;">Bắt Đầu Hành Trình Của Bạn</h1>
                <p class="fs-5 fw-light opacity-75">Tạo tài khoản để lưu lại những điểm đến yêu thích, nhận ưu đãi độc quyền và quản lý chuyến đi dễ dàng.</p>
            </div>
        </div>

        <!-- Left Side: Form -->
        <div class="col-lg-6 form-side order-1 order-lg-2">
            <div class="form-wrapper">
                <div class="text-end mb-3">
                    <a class="se-brand d-inline-block" href="index.php" style="color: var(--color-primary); font-size: 1.6rem;">
                        StayEase<span class="se-brand-dot">.</span>
                    </a>
                </div>
                
                <h2 class="fw-bold mb-1" style="color: var(--color-text);">Đăng ký tài khoản</h2>
                <p style="color: var(--color-text-light); margin-bottom: 28px;">Nhập thông tin bên dưới để bắt đầu sử dụng StayEase.</p>
                
                <form action="register.php" method="POST">
                    <?php if (!empty($error_msg)): ?>
                        <div class="alert alert-danger" style="background: #fef2f2; border: 1px solid #fecaca; color: #dc2626; border-radius: 12px; font-size: 0.88rem; padding: 12px 16px;">
                            <?php echo htmlspecialchars($error_msg); ?>
                        </div>
                    <?php endif; ?>
                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label class="auth-label">Tên</label>
                            <input type="text" name="first_name" class="form-control auth-input" placeholder="Tên của bạn" required>
                        </div>
                        <div class="col-sm-6">
                            <label class="auth-label">Họ</label>
                            <input type="text" name="last_name" class="form-control auth-input" placeholder="Họ của bạn">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="auth-label">Địa chỉ Email</label>
                        <input type="email" name="email" class="form-control auth-input" placeholder="name@example.com" required>
                    </div>
                    <div class="mb-4">
                        <label class="auth-label">Mật khẩu</label>
                        <input type="password" name="password" class="form-control auth-input" placeholder="Tối thiểu 8 ký tự" required>
                    </div>
                    
                    <button type="submit" class="btn-gold w-100 py-3 mb-3">Tạo tài khoản</button>
                    
                    <div class="divider"><span>Hoặc đăng ký bằng</span></div>
                    
                    <div class="row g-3 mb-4">
                        <div class="col-sm-6">
                            <button type="button" class="btn-social w-100">
                                <i class="ph-fill ph-google-logo fs-5" style="color: #DB4437;"></i> Google
                            </button>
                        </div>
                        <div class="col-sm-6">
                            <button type="button" class="btn-social w-100">
                                <i class="ph-fill ph-apple-logo fs-5"></i> Apple
                            </button>
                        </div>
                    </div>
                    
                    <p class="text-center" style="color: var(--color-text-light); font-size: 0.9rem;">Đã có tài khoản? <a href="login.php" style="color: var(--color-accent); font-weight: 600; text-decoration: none;">Đăng nhập</a></p>
                </form>
            </div>
        </div>
    </div>

</body>
</html>
