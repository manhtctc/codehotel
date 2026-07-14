<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
$is_home = basename($_SERVER['PHP_SELF']) == 'index.php';
$nav_type = $is_home ? 'transparent' : 'solid';
?>
<nav class="navbar navbar-expand-lg se-navbar <?php echo $nav_type; ?>" id="mainNav">
    <div class="container">
        <a class="navbar-brand se-brand" href="index.php">StayEase<span class="se-brand-dot">.</span></a>
        
        <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navCollapse" style="color: inherit;">
            <i class="ph ph-list fs-3"></i>
        </button>
        
        <div class="collapse navbar-collapse" id="navCollapse">
            <ul class="navbar-nav mx-auto gap-lg-4">
                <li class="nav-item"><a class="nav-link <?php echo $is_home ? 'active' : ''; ?>" href="index.php">KHÁM PHÁ</a></li>
                <li class="nav-item"><a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'hotels.php' ? 'active' : ''; ?>" href="hotels.php">KHÁCH SẠN</a></li>
                <li class="nav-item"><a class="nav-link" href="#">DU THUYỀN</a></li>
                <li class="nav-item"><a class="nav-link" href="#">CẨM NANG</a></li>
                <li class="nav-item"><a class="nav-link" href="#">ƯU ĐÃI</a></li>
                <li class="nav-item"><a class="nav-link" href="#">LIÊN HỆ</a></li>
            </ul>
            <div class="d-flex align-items-center gap-3">
                <div class="nav-lang d-none d-lg-flex align-items-center nav-context-text" style="font-size: 0.85rem; cursor: pointer;">
                    <i class="ph ph-globe me-1"></i> VI <i class="ph ph-caret-down ms-1" style="font-size: 0.7rem;"></i>
                </div>
                <?php if (isset($_SESSION['user_email'])): ?>
                    <span class="nav-context-text d-none d-lg-block" style="font-size: 0.85rem; opacity: 0.8;"><i class="ph ph-user me-1"></i><?php echo htmlspecialchars($_SESSION['user_email']); ?></span>
                    <a href="logout.php" class="btn-gold" style="padding: 10px 24px; font-size: 0.85rem;">Đăng xuất</a>
                <?php else: ?>
                    <a href="login.php" class="nav-context-btn d-none d-lg-block" style="padding: 8px 20px; font-size: 0.85rem;">Đăng nhập</a>
                    <a href="register.php" class="btn-gold" style="padding: 9px 24px; font-size: 0.85rem;">Đăng ký</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
