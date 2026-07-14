<?php
require_once 'config/database.php';
require_once 'includes/hotel_image_helper.php';

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$location_id = isset($_GET['location']) ? intval($_GET['location']) : 0;
$max_price = isset($_GET['price']) ? floatval($_GET['price']) : 1000;
$min_rating = isset($_GET['rating']) ? floatval($_GET['rating']) : 0;

$queryStr = "
    SELECT h.*, l.name as location_name 
    FROM hotels h 
    JOIN locations l ON h.location_id = l.id
    WHERE 1=1
";
$params = [];

if (!empty($search)) {
    $queryStr .= " AND (h.name LIKE ? OR l.name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($location_id > 0) {
    $queryStr .= " AND h.location_id = ?";
    $params[] = $location_id;
}

if ($max_price > 0 && $max_price < 1000) {
    $queryStr .= " AND h.price <= ?";
    $params[] = $max_price;
}

if ($min_rating > 0) {
    $queryStr .= " AND h.rating >= ?";
    $params[] = $min_rating;
}

$queryStr .= " ORDER BY h.rating DESC";

try {
    $stmtLocs = $conn->query("SELECT * FROM locations ORDER BY name ASC");
    $all_locations = $stmtLocs->fetchAll(PDO::FETCH_ASSOC);

    $stmtHotels = $conn->prepare($queryStr);
    $stmtHotels->execute($params);
    $hotels = $stmtHotels->fetchAll(PDO::FETCH_ASSOC);

    // Per-page dedup: đảm bảo không ảnh trùng trên cùng 1 trang
    $used_on_page = [];
    foreach ($hotels as &$h) {
        if (strpos($h['image_url'], 'bstatic.com') !== false) {
            continue;
        }
        $h['image_url'] = get_hotel_image_by_name($h['name'], $used_on_page);
    }
    unset($h);
} catch (PDOException $e) {
    $all_locations = [];
    $hotels = [];
}

require_once 'includes/header.php';
require_once 'includes/navbar.php';
?>

<div class="hero-search">
  <div class="hero-search__bg"></div>
  <div class="container position-relative">
    <div class="hero-search__content">
      <div class="hero-search__ornament">
        <span class="hero-search__ornament-line"></span>
        <span class="hero-search__ornament-icon">◆</span>
        <span class="hero-search__ornament-line"></span>
      </div>
      <h2 class="hero-search__title">
        Tìm Kiếm <span class="hero-search__title--gold">Chỗ Nghỉ</span>
      </h2>
      <p class="hero-search__subtitle">
        Khám phá những khách sạn và khu nghỉ dưỡng sang trọng nhất<br class="d-none d-md-inline">
        dành cho kỳ nghỉ của bạn
      </p>
      <div class="hero-search__benefits">
        <div class="benefit-item">
          <i class="ph ph-check-circle"></i>
          <span>Giá tốt nhất</span>
        </div>
        <div class="benefit-divider"></div>
        <div class="benefit-item">
          <i class="ph ph-clock"></i>
          <span>Xác nhận nhanh</span>
        </div>
        <div class="benefit-divider"></div>
        <div class="benefit-item">
          <i class="ph ph-headset"></i>
          <span>Hỗ trợ 24/7</span>
        </div>
      </div>
    </div>

    <!-- Search Box -->
    <div class="search-box">
      <div class="search-box__tabs">
        <button class="search-box__tab search-box__tab--active" type="button">
          <i class="ph ph-building"></i>
          Tìm kiếm chỗ nghỉ
        </button>
        <button class="search-box__tab" type="button">
          <i class="ph ph-tag"></i>
          Ưu đãi đặc biệt
        </button>
      </div>
      <form action="hotels.php" method="GET" class="search-box__form">
        <div class="search-box__row">
          <div class="search-box__field search-box__field--destination">
            <label class="search-box__label">Điểm đến</label>
            <div class="search-box__input-wrap">
              <i class="ph ph-map-pin search-box__icon"></i>
              <select name="location" class="search-box__input search-box__select">
                <option value="0">Tất cả địa điểm</option>
                <?php foreach ($all_locations as $loc): ?>
                <option value="<?php echo $loc['id']; ?>" <?php echo $location_id == $loc['id'] ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($loc['name']); ?>
                </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="search-box__field">
            <label class="search-box__label">Tìm kiếm</label>
            <div class="search-box__input-wrap">
              <i class="ph ph-magnifying-glass search-box__icon"></i>
              <input type="text" name="search" class="search-box__input" placeholder="Tên khách sạn, địa điểm..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
          </div>
          <div class="search-box__field search-box__field--action">
            <button type="submit" class="search-box__submit">
              <i class="ph ph-magnifying-glass"></i>
              Tìm kiếm
            </button>
          </div>
        </div>
      </form>
      <div class="search-box__filters">
        <span class="search-box__filters-label">BỘ LỌC NHANH:</span>
        <div class="search-box__filters-list">
          <button type="button" class="filter-chip"><i class="ph ph-wifi-high"></i> Wi-Fi miễn phí</button>
          <button type="button" class="filter-chip"><i class="ph ph-coffee"></i> Bữa sáng</button>
          <button type="button" class="filter-chip"><i class="ph ph-swimming-pool"></i> Hồ bơi</button>
          <button type="button" class="filter-chip"><i class="ph ph-sparkle"></i> Spa</button>
          <button type="button" class="filter-chip"><i class="ph ph-bus"></i> Đưa đón sân bay</button>
          <button type="button" class="filter-chip"><i class="ph ph-car"></i> Chỗ đỗ xe</button>
          <button type="button" class="filter-chip filter-chip--more">Xem thêm <i class="ph ph-caret-down"></i></button>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="bg-light pt-4 pb-5">
  <div class="container">
    <div class="row">
      <!-- Filter Sidebar -->
      <div class="col-lg-3 mb-4">
        <div class="rounded-4 border p-4 sticky-top bg-white" style="top: 100px;">
          <h6 class="fw-bold mb-3 d-flex align-items-center gap-2">
            <i class="ph ph-funnel"></i> Bộ lọc
          </h6>
          <form action="hotels.php" method="GET">
            <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">

            <div class="mb-4">
              <label class="form-label fw-semibold small">Ngân sách / đêm</label>
              <span class="d-block fw-bold text-gold fs-4 mb-2" id="priceDisplay">$<?php echo $max_price; ?></span>
              <input type="range" name="price" class="form-range" min="50" max="1000" step="50" value="<?php echo $max_price; ?>" oninput="document.getElementById('priceDisplay').innerText='$'+this.value">
              <div class="d-flex justify-content-between small text-muted">
                <span>$50</span>
                <span>$1,000+</span>
              </div>
            </div>

            <div class="mb-4">
              <label class="form-label fw-semibold small">Đánh giá</label>
              <div class="form-check">
                <input class="form-check-input" type="radio" name="rating" value="0" id="r0" <?php echo $min_rating == 0 ? 'checked' : ''; ?>>
                <label class="form-check-label" for="r0">Tất cả</label>
              </div>
              <div class="form-check">
                <input class="form-check-input" type="radio" name="rating" value="9.5" id="r1" <?php echo $min_rating == 9.5 ? 'checked' : ''; ?>>
                <label class="form-check-label" for="r1">9.5+ Tuyệt vời</label>
              </div>
              <div class="form-check">
                <input class="form-check-input" type="radio" name="rating" value="9.0" id="r2" <?php echo $min_rating == 9.0 ? 'checked' : ''; ?>>
                <label class="form-check-label" for="r2">9.0+ Xuất sắc</label>
              </div>
            </div>

            <button type="submit" class="btn btn-gold w-100">Áp dụng</button>
            <a href="hotels.php" class="btn btn-outline-secondary w-100 mt-2">Xóa bộ lọc</a>
          </form>
        </div>
      </div>

      <!-- Hotel List -->
      <div class="col-lg-9">
        <div class="d-flex justify-content-between align-items-center mb-4">
          <h4 class="fw-bold m-0"><?php echo count($hotels); ?> chỗ nghỉ</h4>
          <select class="form-select w-auto">
            <option>Phổ biến nhất</option>
            <option>Giá: Thấp → Cao</option>
            <option>Giá: Cao → Thấp</option>
            <option>Đánh giá cao nhất</option>
          </select>
        </div>

        <?php if (empty($hotels)): ?>
        <div class="text-center py-5">
          <i class="ph ph-smiley-sad display-4 text-muted mb-3 d-block"></i>
          <h5>Không tìm thấy chỗ nghỉ</h5>
          <p class="text-muted">Thử điều chỉnh bộ lọc hoặc từ khóa tìm kiếm của bạn.</p>
          <a href="hotels.php" class="btn btn-gold">Xóa bộ lọc</a>
        </div>
        <?php endif; ?>

        <?php foreach ($hotels as $hotel): ?>
        <div class="hotel-list-card">
          <div class="hotel-list-card-img">
            <img src="<?php echo htmlspecialchars($hotel['image_url']); ?>" alt="<?php echo htmlspecialchars($hotel['name']); ?>" onerror="this.onerror=null; this.src='<?php echo get_hotel_fallback_image(); ?>'">
            <span class="hotel-list-card-badge"><i class="ph-fill ph-star"></i> <?php echo $hotel['rating']; ?></span>
          </div>
          <div class="hotel-list-card-content">
            <div class="hotel-list-card-body">
              <h5 class="hotel-list-card-title"><?php echo htmlspecialchars($hotel['name']); ?></h5>
              <p class="hotel-list-card-location"><i class="ph ph-map-pin"></i> <?php echo htmlspecialchars($hotel['location_name']); ?></p>
              <p class="hotel-list-card-desc"><?php echo htmlspecialchars($hotel['description']); ?></p>
            </div>
            <div class="hotel-list-card-footer">
              <div class="hotel-list-card-price">
                <?php if (!empty($hotel['original_price'])): ?>
                <span class="original">$<?php echo number_format($hotel['original_price'], 0); ?></span>
                <?php endif; ?>
                $<?php echo number_format($hotel['price'], 0); ?> <span class="unit">/đêm</span>
              </div>
              <a href="hotel-detail.php?id=<?php echo $hotel['id']; ?>" class="btn btn-gold hotel-list-card-btn">
                Chi tiết <i class="ph ph-arrow-right ms-1"></i>
              </a>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
