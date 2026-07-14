<?php
require_once 'config/database.php';
require_once 'includes/hotel_image_helper.php';

// Fetch data from DB
try {
    $stmtLoc = $conn->query("SELECT * FROM locations ORDER BY id ASC LIMIT 8");
    $locations = $stmtLoc->fetchAll(PDO::FETCH_ASSOC);

    $stmtHotels = $conn->query("
        SELECT h.*, l.name as location_name 
        FROM hotels h 
        JOIN locations l ON h.location_id = l.id 
        ORDER BY h.rating DESC
        LIMIT 4
    ");
    $hotels = $stmtHotels->fetchAll(PDO::FETCH_ASSOC);

    // Per-page dedup
    $used_on_page = [];
    foreach ($hotels as &$h) {
        if (strpos($h['image_url'], 'bstatic.com') !== false) {
            continue;
        }
        $h['image_url'] = get_hotel_image_by_name($h['name'], $used_on_page);
    }
    unset($h);

    $stmtAllLocs = $conn->query("SELECT * FROM locations ORDER BY name ASC");
    $all_locations = $stmtAllLocs->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $locations = [];
    $hotels = [];
    $all_locations = [];
}

require_once 'includes/header.php';
require_once 'includes/navbar.php';
?>

    <!-- ═══════════════════════════════════════
         HERO
         ═══════════════════════════════════════ -->
    <section class="hero-v3">
        <div class="hero-v3-bg">
            <img src="https://images.unsplash.com/photo-1540541338287-41700207dee6?q=80&w=2000&auto=format&fit=crop" alt="Resort Background">
        </div>
        <div class="hero-v3-overlay"></div>
        
        <div class="hero-v3-content">
            <span class="hero-v3-label fade-up">PREMIUM TRAVEL EXPERIENCE</span>
            <h1 class="hero-v3-title fade-up">Định hình <span class="gold-script">đẳng cấp</span><br>nghỉ dưỡng Việt Nam</h1>
            <p class="hero-v3-subtitle fade-up">Khám phá những khu nghỉ dưỡng & du thuyền sang trọng bậc nhất,<br class="d-none d-md-inline"> nơi mỗi khoảnh khắc đều là một trải nghiệm khó quên.</p>
            <div class="hero-v3-actions fade-up">
                <a href="#destinations" class="btn-gold-pill">Khám phá ngay</a>
                <a href="#" class="btn-outline-pill"><i class="ph-fill ph-play-circle me-2"></i> Xem video giới thiệu</a>
            </div>
            
            <div class="hero-v3-benefits fade-up">
                <div class="hero-v3-benefit-item">
                    <div class="benefit-icon"><i class="ph ph-buildings"></i></div>
                    <div class="benefit-text">
                        <strong>500+</strong>
                        Khách sạn & resort<br>cao cấp
                    </div>
                </div>
                <div class="hero-v3-benefit-item">
                    <div class="benefit-icon"><i class="ph ph-seal-check"></i></div>
                    <div class="benefit-text">
                        <strong>Giá tốt nhất</strong>
                        & ưu đãi độc quyền
                    </div>
                </div>
                <div class="hero-v3-benefit-item">
                    <div class="benefit-icon"><i class="ph ph-lightning"></i></div>
                    <div class="benefit-text">
                        <strong>Xác nhận nhanh</strong>
                        Trong 30 giây
                    </div>
                </div>
                <div class="hero-v3-benefit-item">
                    <div class="benefit-icon"><i class="ph ph-headset"></i></div>
                    <div class="benefit-text">
                        <strong>Hỗ trợ 24/7</strong>
                        Tận tâm & chuyên nghiệp
                    </div>
                </div>
            </div>
        </div>

        <!-- Search Box Overlapping -->
        <div class="hero-v3-search-wrapper">
            <div class="container">
                <div class="search-box-v3">
                    <div class="search-box-v3-tabs-container">
                        <div class="search-box-v3-tabs">
                            <button class="s-tab active"><i class="ph-fill ph-buildings"></i> Khách sạn</button>
                            <button class="s-tab"><i class="ph ph-boat"></i> Du thuyền</button>
                            <button class="s-tab"><i class="ph ph-ticket"></i> Combo nghỉ dưỡng</button>
                        </div>
                    </div>
                    <div class="search-box-v3-form-container">
                        <form action="hotels.php" method="GET" class="search-box-v3-form">
                            <div class="s-field">
                                <label>ĐIỂM ĐẾN</label>
                                <div class="s-input-wrapper">
                                    <i class="ph ph-map-pin"></i>
                                    <select name="location" class="s-input">
                                        <option value="0">Tất cả địa điểm</option>
                                        <?php foreach ($all_locations as $loc): ?>
                                        <option value="<?php echo $loc['id']; ?>"><?php echo htmlspecialchars($loc['name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="s-field">
                                <label>NGÀY ĐI</label>
                                <div class="s-input-wrapper">
                                    <i class="ph ph-calendar-blank"></i>
                                    <input type="text" placeholder="Ngày nhận phòng" class="s-input">
                                </div>
                            </div>
                            <div class="s-field">
                                <label>NGÀY VỀ</label>
                                <div class="s-input-wrapper">
                                    <i class="ph ph-calendar-blank"></i>
                                    <input type="text" placeholder="Ngày trả phòng" class="s-input">
                                </div>
                            </div>
                            <div class="s-field border-0">
                                <label>SỐ KHÁCH</label>
                                <div class="s-input-wrapper">
                                    <i class="ph ph-users"></i>
                                    <select class="s-input">
                                        <option>2 khách, 1 phòng</option>
                                        <option>1 người lớn</option>
                                        <option>Gia đình (2+2)</option>
                                    </select>
                                </div>
                            </div>
                            <div class="s-btn-wrapper">
                                <button type="submit" class="s-submit-btn"><i class="ph ph-magnifying-glass me-2"></i> Tìm kiếm</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Spacer -->
    <div class="hero-v3-spacer"></div>

    <!-- ═══════════════════════════════════════
         ĐIỂM ĐẾN NỔI BẬT (Horizontal Scroll/Grid)
         ═══════════════════════════════════════ -->
    <section class="section-v3 bg-white">
        <div class="container">
            <div class="section-header-v3 fade-up">
                <h2 class="section-title-v3">ĐIỂM ĐẾN NỔI BẬT</h2>
                <a href="hotels.php" class="view-all-link">Xem tất cả <i class="ph ph-arrow-right"></i></a>
            </div>
            
            <div class="destinations-v3-grid fade-up">
                <?php 
                // Sử dụng mảng cố định để đảm bảo ảnh, tên và giá không bao giờ bị trùng lặp hoặc lỗi
                $perfectDestinations = [
                    ['name' => 'Vịnh Hạ Long', 'count' => 498, 'price' => 962000, 'image' => 'https://images.unsplash.com/photo-1528127269322-539801943592?q=80&w=400'], // Ha Long Bay
                    ['name' => 'Phú Quốc', 'count' => 458, 'price' => 1777000, 'image' => 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?q=80&w=400'], // Beautiful Beach
                    ['name' => 'Đà Nẵng', 'count' => 426, 'price' => 965000, 'image' => 'https://images.unsplash.com/photo-1559592413-7cec4d0cae2b?q=80&w=400'], // Golden Bridge
                    ['name' => 'Sapa', 'count' => 342, 'price' => 1383000, 'image' => 'https://www.holidify.com/images/bgImages/SAPA.jpg'], // Sapa
                    ['name' => 'Hà Nội', 'count' => 472, 'price' => 1110000, 'image' => 'https://7daysabroad.com/wp-content/uploads/2020/04/Hoan-Kiem-Lake-or-Sword-Lake.jpg'], // Hanoi Hoan Kiem
                    ['name' => 'Nha Trang', 'count' => 361, 'price' => 1776000, 'image' => 'https://tse3.mm.bing.net/th/id/OIP.Px1X0sb11NT1QtTXJu88pgHaE8?r=0&rs=1&pid=ImgDetMain&o=7&rm=3'], // Nha Trang Beach
                    ['name' => 'Hội An', 'count' => 312, 'price' => 1354000, 'image' => 'https://vietnamtour.in/wp-content/uploads/Hoi-An-Lantern-Festival-1.jpg'], // Hoi An Lanterns
                    ['name' => 'Đà Lạt', 'count' => 380, 'price' => 1186000, 'image' => 'https://bloganchoi.com/wp-content/uploads/2021/11/review-da-lat-toan-canh-dat-lat-trong-suong-mu-som-mai-1.jpg'] // Da Lat forest mist
                ];

                foreach($perfectDestinations as $dest): 
                ?>
                <a href="hotels.php?location=<?php echo urlencode($dest['name']); ?>" class="dest-card-v3">
                    <img src="<?php echo htmlspecialchars($dest['image']); ?>" alt="<?php echo htmlspecialchars($dest['name']); ?>">
                    <div class="dest-card-v3-overlay"></div>
                    <div class="dest-card-v3-content">
                        <h4><?php echo htmlspecialchars($dest['name']); ?></h4>
                        <p><?php echo $dest['count']; ?> khách sạn</p>
                        <span class="price">Từ <?php echo number_format($dest['price'], 0, ',', '.'); ?>đ</span>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ═══════════════════════════════════════
         KHÁCH SẠN & RESORT NỔI BẬT
         ═══════════════════════════════════════ -->
    <section class="section-v3 bg-light-gray">
        <div class="container">
            <div class="section-header-v3 text-center fade-up">
                <h2 class="section-title-v3 w-100 mb-4">KHÁCH SẠN & RESORT NỔI BẬT</h2>
                <a href="hotels.php" class="view-all-link position-absolute end-0 top-0 d-none d-md-flex">Xem tất cả <i class="ph ph-arrow-right"></i></a>
            </div>
            
            <div class="hotel-tabs-v3 fade-up">
                <button class="h-tab active">Tất cả</button>
                <button class="h-tab">Resort biển</button>
                <button class="h-tab">Khách sạn thành phố</button>
                <button class="h-tab">Villa riêng tư</button>
                <button class="h-tab">Du thuyền</button>
                <button class="h-tab">Spa Retreat</button>
            </div>

            <div class="row g-4 mt-2">
                <?php if(!empty($hotels)): ?>
                    <?php 
                    $badges = [
                        ['text' => 'Best Seller', 'class' => 'badge-gold'],
                        ['text' => 'Luxury Pick', 'class' => 'badge-dark'],
                        ['text' => 'Newly Added', 'class' => 'badge-gold'],
                        ['text' => 'Best Value', 'class' => 'badge-dark']
                    ];
                    foreach($hotels as $i => $hotel): 
                        $badge = $badges[$i % count($badges)];
                    ?>
                    <div class="col-md-6 col-lg-3 fade-up" style="transition-delay: <?php echo $i * 0.1; ?>s">
                        <div class="hotel-card-v3">
                            <div class="hotel-img-v3">
                                <span class="hotel-badge-v3 <?php echo $badge['class']; ?>"><?php echo $badge['text']; ?></span>
                                <button class="heart-btn-v3"><i class="ph ph-heart"></i></button>
                                <img src="<?php echo htmlspecialchars($hotel['image_url']); ?>" alt="<?php echo htmlspecialchars($hotel['name']); ?>">
                            </div>
                            <div class="hotel-info-v3">
                                <h5><?php echo htmlspecialchars($hotel['name']); ?></h5>
                                <div class="rating-v3">
                                    <i class="ph-fill ph-star"></i> <?php echo $hotel['rating']; ?> <span>(<?php echo rand(60, 200); ?> đánh giá)</span>
                                </div>
                                <div class="location-v3"><i class="ph ph-map-pin"></i> <?php echo htmlspecialchars($hotel['location_name']); ?></div>
                                <div class="amenities-v3">
                                    <i class="ph ph-bed"></i>
                                    <i class="ph ph-bathtub"></i>
                                    <i class="ph ph-wifi-high"></i>
                                </div>
                                <div class="price-row-v3">
                                    <div class="price-info-v3">
                                        <div class="price-main-v3">Từ <strong><?php echo number_format($hotel['price'] * 25000, 0, ',', '.'); ?>đ</strong> <small>/ đêm</small></div>
                                    </div>
                                    <a href="hotel-detail.php?id=<?php echo $hotel['id']; ?>" class="btn-outline-v3">Xem chi tiết</a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- ═══════════════════════════════════════
         ƯU ĐÃI ĐẶC BIỆT
         ═══════════════════════════════════════ -->
    <section class="section-v3 bg-white pb-5">
        <div class="container">
            <div class="section-header-v3 mb-4 fade-up">
                <div class="d-flex align-items-center gap-2">
                    <i class="ph-fill ph-sparkle text-gold fs-4"></i>
                    <h2 class="section-title-v3 m-0">ƯU ĐÃI ĐẶC BIỆT</h2>
                </div>
                <a href="#" class="view-all-link">Xem tất cả <i class="ph ph-arrow-right"></i></a>
            </div>
            
            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-4 fade-up">
                <!-- Card 1: Giảm 25% -->
                <div class="col">
                    <div class="offer-card-v3 offer-image" style="background-image: linear-gradient(to top, rgba(0,0,0,0.8) 0%, rgba(0,0,0,0.2) 60%), url('https://images.unsplash.com/photo-1499793983690-e29da59ef1c2?q=80&w=600'); background-size: cover; background-position: center;">
                        <div style="position: relative; z-index: 2; height: 100%; display: flex; flex-direction: column; justify-content: flex-end;">
                            <span class="o-label mb-1 text-white-50">Giảm đến</span>
                            <div class="o-percent text-white mb-2" style="font-size: 2.8rem; font-family: 'Playfair Display', serif; line-height: 1;">25%</div>
                            <h4 class="mb-2 fs-6">CHO KỲ NGHỈ HÈ</h4>
                            <p class="mb-3 text-white-50" style="font-size: 0.8rem;">Áp dụng tại các resort biển trên toàn quốc</p>
                            <a href="#" class="btn-offer btn-offer-light mt-auto align-self-start">Xem ưu đãi</a>
                        </div>
                    </div>
                </div>
                <!-- Card 2: Combo -->
                <div class="col">
                    <div class="offer-card-v3 offer-image" style="background-image: linear-gradient(to top, rgba(0,0,0,0.8) 0%, rgba(0,0,0,0.2) 60%), url('https://images.unsplash.com/photo-1540541338287-41700207dee6?q=80&w=600'); background-size: cover; background-position: center;">
                        <div style="position: relative; z-index: 2; height: 100%; display: flex; flex-direction: column; justify-content: flex-end;">
                            <span class="o-label mb-1 text-white-50">Gói Tiết Kiệm</span>
                            <h4 class="mb-2 fs-5">Combo 3N2Đ<br>Resort & Buffet</h4>
                            <p class="mb-3 text-white-50" style="font-size: 0.8rem;">Tiết kiệm đến 30% cho cả gia đình</p>
                            <a href="#" class="btn-offer btn-offer-light mt-auto align-self-start">Xem ưu đãi</a>
                        </div>
                    </div>
                </div>
                <!-- Card 3: Honeymoon -->
                <div class="col">
                    <div class="offer-card-v3 offer-image" style="background-image: linear-gradient(to top, rgba(0,0,0,0.8) 0%, rgba(0,0,0,0.2) 60%), url('https://images.unsplash.com/photo-1532453288672-3a27e9be9efd?q=80&w=600'); background-size: cover; background-position: center;">
                        <div style="position: relative; z-index: 2; height: 100%; display: flex; flex-direction: column; justify-content: flex-end;">
                            <span class="o-label mb-1 text-white-50">Dành Cho Cặp Đôi</span>
                            <h4 class="mb-2 fs-5">Ưu đãi<br>Honeymoon</h4>
                            <p class="mb-3 text-white-50" style="font-size: 0.8rem;">Tặng set trang trí & bữa tối lãng mạn</p>
                            <a href="#" class="btn-offer btn-offer-light mt-auto align-self-start">Xem ưu đãi</a>
                        </div>
                    </div>
                </div>
                <!-- Card 4: Flash sale -->
                <div class="col">
                    <div class="offer-card-v3 offer-image" style="background-image: linear-gradient(to top, rgba(0,0,0,0.9) 0%, rgba(0,0,0,0.3) 60%), url('https://images.unsplash.com/photo-1566073771259-6a8506099945?q=80&w=600'); background-size: cover; background-position: center;">
                        <div style="position: relative; z-index: 2; height: 100%; display: flex; flex-direction: column; justify-content: flex-end;">
                            <span class="o-label mb-1 text-white-50 text-warning"><i class="ph-fill ph-lightning"></i> Khuyến Mãi Nóng</span>
                            <h4 class="mb-2 fs-5">Flash Sale<br>Cuối tuần</h4>
                            <div class="countdown-timer mb-3" style="font-size: 1rem;">
                                <span>02</span> : <span>18</span> : <span>45</span>
                            </div>
                            <p class="mb-3 text-white-50" style="font-size: 0.8rem;">Giảm thêm 20% hôm nay</p>
                            <a href="#" class="btn-offer btn-offer-light mt-auto align-self-start">Xem ưu đãi</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ═══════════════════════════════════════
         VÌ SAO CHỌN STAYEASE
         ═══════════════════════════════════════ -->
    <section class="section-v3 bg-light-gray pb-5 pt-0">
        <div class="container pt-5">
            <div class="section-header-v3 mb-4 fade-up">
                <div class="d-flex align-items-center gap-2">
                    <i class="ph-fill ph-star text-gold fs-4"></i>
                    <h2 class="section-title-v3 m-0">VÌ SAO CHỌN STAYEASE?</h2>
                </div>
                <a href="#" class="view-all-link">Xem tất cả <i class="ph ph-arrow-right"></i></a>
            </div>
            
            <div class="why-grid-v3-full fade-up">
                <div class="why-item">
                    <div class="why-icon"><i class="ph ph-diamond"></i></div>
                    <div class="why-text">
                        <h6>Tuyển chọn cao cấp</h6>
                        <p>Chỉ những nơi tốt nhất</p>
                    </div>
                </div>
                <div class="why-item">
                    <div class="why-icon"><i class="ph ph-tag"></i></div>
                    <div class="why-text">
                        <h6>Giá tốt & minh bạch</h6>
                        <p>Không phí ẩn</p>
                    </div>
                </div>
                <div class="why-item">
                    <div class="why-icon"><i class="ph ph-lightning"></i></div>
                    <div class="why-text">
                        <h6>Xác nhận nhanh trong 30 giây</h6>
                        <p>Đặt phòng dễ dàng</p>
                    </div>
                </div>
                <div class="why-item">
                    <div class="why-icon"><i class="ph ph-headset"></i></div>
                    <div class="why-text">
                        <h6>Hỗ trợ 24/7</h6>
                        <p>Tận tâm mọi lúc</p>
                    </div>
                </div>
                <div class="why-item">
                    <div class="why-icon"><i class="ph ph-shield-check"></i></div>
                    <div class="why-text">
                        <h6>Chính sách linh hoạt</h6>
                        <p>Hủy đổi dễ dàng</p>
                    </div>
                </div>
                <div class="why-item">
                    <div class="why-icon"><i class="ph ph-magic-wand"></i></div>
                    <div class="why-text">
                        <h6>Gợi ý cá nhân hóa</h6>
                        <p>Theo sở thích của bạn</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ═══════════════════════════════════════
         4 COLUMNS: CRUISES / EXPERIENCE / TESTIMONIALS / GUIDE
         ═══════════════════════════════════════ -->
    <section class="section-v3 bg-white pt-2">
        <div class="container">
            <div class="row g-4">
                
                <!-- Du thuyền -->
                <div class="col-lg-3 col-md-6 fade-up">
                    <div class="section-header-v3 mb-4">
                        <h6 class="section-title-sm m-0">DU THUYỀN CAO CẤP</h6>
                        <a href="#" class="view-all-link-sm">Xem tất cả <i class="ph ph-arrow-right"></i></a>
                    </div>
                    <div class="v3-list">
                        <div class="v3-list-item">
                            <img src="https://images.unsplash.com/photo-1544551763-46a013bb70d5?q=80&w=150" alt="Du thuyền 1">
                            <div class="v3-list-text">
                                <strong>Du thuyền Hạ Long 5★</strong>
                                <span>Trải nghiệm đẳng cấp giữa kỳ quan</span>
                                <span class="v3-price">TỪ <strong>2.950.000đ</strong></span>
                            </div>
                        </div>
                        <div class="v3-list-item">
                            <img src="https://images.unsplash.com/photo-1559599238-308793637427?q=80&w=150" alt="Du thuyền 2">
                            <div class="v3-list-text">
                                <strong>Du thuyền Mekong Prestige</strong>
                                <span>Hành trình khám phá Mekong</span>
                                <span class="v3-price">TỪ <strong>3.450.000đ</strong></span>
                            </div>
                        </div>
                        <div class="v3-list-item">
                            <img src="https://images.unsplash.com/photo-1548574505-5e239809ee19?q=80&w=150" alt="Du thuyền 3">
                            <div class="v3-list-text">
                                <strong>Sunset Dinner Cruise</strong>
                                <span>Ngắm hoàng hôn & thưởng thức ẩm thực</span>
                                <span class="v3-price">TỪ <strong>990.000đ</strong></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Trải nghiệm -->
                <div class="col-lg-3 col-md-6 fade-up" style="transition-delay: 0.1s;">
                    <div class="section-header-v3 mb-4">
                        <h6 class="section-title-sm m-0">TRẢI NGHIỆM TRUYỀN CẢM HỨNG</h6>
                    </div>
                    <div class="v3-insta-grid">
                        <img src="https://images.unsplash.com/photo-1571896349842-33c89424de2d?q=80&w=200" alt="Insta">
                        <img src="https://images.unsplash.com/photo-1499793983690-e29da59ef1c2?q=80&w=200" alt="Insta">
                        <img src="https://images.unsplash.com/photo-1520250497591-112f2f40a3f4?q=80&w=200" alt="Insta">
                        <img src="https://images.unsplash.com/photo-1566073771259-6a8506099945?q=80&w=200" alt="Insta">
                    </div>
                    <div class="text-center mt-3">
                        <a href="#" class="btn-outline-v3 rounded-pill w-100 d-block py-2">Xem thêm khoảnh khắc</a>
                    </div>
                </div>

                <!-- Khách hàng -->
                <div class="col-lg-3 col-md-6 fade-up" style="transition-delay: 0.2s;">
                    <div class="section-header-v3 mb-4">
                        <h6 class="section-title-sm m-0">KHÁCH HÀNG NÓI GÌ VỀ CHÚNG TÔI</h6>
                    </div>
                    <div class="v3-testimonial-box">
                        <p class="v3-quote">"Kỳ nghỉ tuyệt vời! Dịch vụ chuyên nghiệp, resort đẹp ngoài mong đợi. Chắc chắn sẽ quay lại cùng gia đình!"</p>
                        <div class="v3-author">
                            <img src="https://ui-avatars.com/api/?name=Nguyen+Chau&background=c9a96e&color=fff" alt="Avatar">
                            <div>
                                <strong>Nguyễn Minh Châu</strong>
                                <span>Hà Nội</span>
                            </div>
                        </div>
                        <div class="v3-stars">
                            <i class="ph-fill ph-star"></i><i class="ph-fill ph-star"></i><i class="ph-fill ph-star"></i><i class="ph-fill ph-star"></i><i class="ph-fill ph-star"></i>
                            <span class="ms-2 fw-bold text-dark">5.0</span>
                        </div>
                        <div class="v3-dots">
                            <span class="active"></span><span></span><span></span><span></span>
                        </div>
                    </div>
                </div>

                <!-- Cẩm nang -->
                <div class="col-lg-3 col-md-6 fade-up" style="transition-delay: 0.3s;">
                    <div class="section-header-v3 mb-4">
                        <h6 class="section-title-sm m-0">CẨM NANG DU LỊCH</h6>
                        <a href="#" class="view-all-link-sm">Xem tất cả <i class="ph ph-arrow-right"></i></a>
                    </div>
                    <div class="v3-list">
                        <div class="v3-list-item">
                            <img src="https://images.unsplash.com/photo-1559592413-7cec4d0cae2b?q=80&w=150" alt="Guide 1">
                            <div class="v3-list-text">
                                <strong>Top 10 resort đẹp nhất Phú Quốc cho kỳ nghỉ 2024</strong>
                                <span class="v3-date">12 Tháng 5, 2024</span>
                            </div>
                        </div>
                        <div class="v3-list-item">
                            <img src="https://images.unsplash.com/photo-1540541338287-41700207dee6?q=80&w=150" alt="Guide 2">
                            <div class="v3-list-text">
                                <strong>Kinh nghiệm đặt villa biển tiết kiệm mà vẫn sang trọng</strong>
                                <span class="v3-date">10 Tháng 5, 2024</span>
                            </div>
                        </div>
                        <div class="v3-list-item">
                            <img src="https://images.unsplash.com/photo-1544551763-46a013bb70d5?q=80&w=150" alt="Guide 3">
                            <div class="v3-list-text">
                                <strong>Gợi ý du thuyền Hạ Long sang trọng đẳng cấp trải nghiệm</strong>
                                <span class="v3-date">02 Tháng 5, 2024</span>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- ═══════════════════════════════════════
         NEWSLETTER
         ═══════════════════════════════════════ -->
    <section class="v3-newsletter">
        <div class="v3-newsletter-bg" style="background-image: url('https://images.unsplash.com/photo-1520250497591-112f2f40a3f4?q=80&w=2000');"></div>
        <div class="v3-newsletter-overlay"></div>
        <div class="container position-relative z-2">
            <div class="row align-items-center">
                <div class="col-lg-6 mb-3 mb-lg-0 text-center text-lg-start">
                    <h3 class="v3-nl-title">Nhận cảm hứng du lịch & ưu đãi độc quyền</h3>
                    <p class="v3-nl-desc">Đăng ký ngay để không bỏ lỡ những ưu đãi hấp dẫn từ StayEase.</p>
                </div>
                <div class="col-lg-6">
                    <form class="v3-nl-form">
                        <input type="email" placeholder="Nhập email của bạn" required>
                        <button type="submit">Đăng ký ngay</button>
                    </form>
                </div>
            </div>
        </div>
    </section>

<?php require_once 'includes/footer.php'; ?>
