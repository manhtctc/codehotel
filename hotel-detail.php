<?php
require_once 'config/database.php';
require_once 'includes/hotel_image_helper.php';

// Verified hotel-only photo IDs (không chứa ảnh núi/rừng/biển/phong cảnh)
$HOTEL_PHOTO_IDS = [
'1445019980597-93fa8acb246c','1455587734955-081b22074882','1495365200479-c4ed1d35e1aa',
'1505693416388-ac5ce068fe85','1507652313519-d4e9174996dd','1512918728675-ed5a9ecdebfd',
'1517248135467-4c7edcad34c4','1517840901100-8179e982acb7','1522771739015-7c1b8f2f0e5d',
'1522798514-97ceb8c4f1c8','1529290130-4ca3753253ae','1533104816931-20fa691ff6ca',
'1540518614846-7eded433c457','1545324418-cc1a3fa10c00','1549294413-26f195200c16',
'1549633035-8e32e6b5b6f1','1549638441-b787d2e11f14','1551089263-95c5b3e5e5c5',
'1551882547-ff40c63fe5fa','1551918120-9739cb430c6d','1559336192-5e3b7f3a7b3c',
'1560185893-a55cbc8c57e8','1560200353-ce0a76b1d438','1560448204-603b3fc33ddc',
'1561501900-3701fa6a0864','1562778612-e1e0cda9915c','1563911302283-d2bc129e7570',
'1564013799919-ab600027ffc6','1564501049412-61c2a3083791','1566073771259-6a8506099945',
'1566665797739-1674de7a421a','1567636788276-40a47795ba4d','1568084680786-a84f91d1153c',
'1571896349842-33c89424de2d','1573052905904-34ad8c27f0cc','1578683010236-d716f9a3f461',
'1580584734144-bc6b2c5e5f3e','1582610116397-edb318620f90','1584132915807-fd1f5fbc078f',
'1585016495481-91613a3ab1bc','1585127363-e8e5c7e5c7a5','1585412727339-54e4bae3bbf9',
'1586611292717-f828b167408c','1587213811864-46e59f6873b1','1590073242678-70ee3fc28f8e',
'1590490360182-c33d57733427','1591088398332-8a7791972843','1594741158704-5a784b8e59fb',
'1595576508898-0ad5c879a061','1596178065887-1198b6148b2b','1596394516093-501ba68a0ba6',
'1600585154084-4e5fe7c39198','1600585154340-be6161a56a0c','1600596542815-ffad4c1539a9',
'1602002418082-a4443e081dd1','1606402179428-a57976d71fa4','1611892440504-42a792e24d32',
'1618773928121-c32242e63f39','1621293954908-907159247fc8','1625244724120-1fd1d34d00f6',
'1628870776167-b4b684441e10','1631049307264-da0ec9d70304','1647937627312-e4f6589db6fd',
'1671362962572-50cf4edca731','1671739961758-70194a015aa8','1680639883617-0771b2da1e4f',
'1701421016474-09b19faa9f77','1742844552264-71e01c8dd7c0','1746549855427-57e6da7040db',
'1753535542754-b7a8f847259a','1756115366384-227daa600069','1756392740252-7bbb3ef8d521',
'1757840600384-2a384321fa6d','1758448511533-e1502259fff6','1759178390552-eefb04f5a62c',
'1761838338014-31de4db47450','1769741034817-27405b5ab4c3','1770479025231-f3803b4eedaa',
'1772001422200-623c40b6e26a','1776763018972-588e27bf6511',
];

$hotel_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$hotel = null;

if ($hotel_id > 0) {
    try {
        $stmt = $conn->prepare("
            SELECT h.*, l.name as location_name 
            FROM hotels h 
            JOIN locations l ON h.location_id = l.id 
            WHERE h.id = ?
        ");
        $stmt->execute([$hotel_id]);
        $hotel = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        $hotel = null;
    }
}

// Fallback if not found
if (!$hotel) {
    try {
        $stmt = $conn->query("
            SELECT h.*, l.name as location_name 
            FROM hotels h 
            JOIN locations l ON h.location_id = l.id 
            LIMIT 1
        ");
        $hotel = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        $hotel = [
            'id' => 1,
            'name' => 'JW Marriott Phu Quoc Emerald Bay',
            'location_name' => 'Phú Quốc',
            'rating' => 9.8,
            'rating_text' => 'Exceptional',
            'price' => 650,
            'description' => 'Kiệt tác nghỉ dưỡng bên bãi Kem, thiết kế bởi Bill Bensley. Kiến trúc lấy cảm hứng từ trường đại học Lamarck huyền thoại.',
            'image_url' => get_hotel_fallback_image()
        ];
    }
}

// Fetch rooms
$rooms = [];
if ($hotel && isset($hotel['id'])) {
    try {
        $stmtRooms = $conn->prepare("SELECT * FROM rooms WHERE hotel_id = ? ORDER BY price ASC");
        $stmtRooms->execute([$hotel['id']]);
        $rooms = $stmtRooms->fetchAll(PDO::FETCH_ASSOC);
        
        if (count($rooms) > 0) {
            $hotel['price'] = $rooms[0]['price']; // Set hotel base price to cheapest room
        }
    } catch(PDOException $e) {}
}

$gallery = get_hotel_gallery($hotel['image_url'] ?? '', (int)($hotel['id'] ?? 1), 5);

require_once 'includes/header.php';
require_once 'includes/navbar.php';
?>

    <!-- Main Content -->
    <div class="container pt-5 mt-5 pb-5" style="background: #ffffff;">
        
        <!-- Header Info - Booking.com Style -->
        <div class="mb-4 pt-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 mb-4" style="background: #ffffff;">
                <div class="d-flex justify-content-between align-items-start">
                    <div class="w-100">
                        <h1 class="fw-bold mb-2" style="font-family: 'Playfair Display', serif; font-size: 2.2rem; color: #1a1a1a;"><?php echo htmlspecialchars($hotel['name']); ?></h1>
                        <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                            <span style="color: #555;"><i class="ph ph-map-pin" style="color: #c9a96e; margin-right: 4px;"></i><?php echo htmlspecialchars($hotel['location_name']); ?>, Việt Nam</span>
                            <span style="color: #999;">–</span>
                            <span style="color: #c9a96e; font-weight: 500;">
                                <?php $starCount = round($hotel['rating'] / 2); for ($s = 0; $s < 5; $s++) { echo $s < $starCount ? '<i class="ph-fill ph-star" style="color: #f5b342;"></i>' : '<i class="ph ph-star" style="color: #ddd;"></i>'; } ?>
                            </span>
                        </div>
                        <div class="d-flex align-items-center gap-2 mt-2">
                            <i class="ph ph-building" style="color: #c9a96e; font-size: 1.1rem;"></i>
                            <span style="color: #555; font-size: 0.95rem;">Khách sạn & Resort</span>
                        </div>
                        <div class="mt-2">
                            <a href="#" style="color: #c9a96e; text-decoration: none; font-size: 0.9rem; font-weight: 500;"><i class="ph ph-map-pin me-1"></i>Vị trí xuất sắc - hiển thị bản đồ</a>
                        </div>
                    </div>
                    <div class="d-flex gap-2 d-none d-md-flex ms-3 flex-shrink-0">
                        <button class="btn rounded-pill px-4 d-flex align-items-center gap-2" style="border: 1px solid #ddd; background: #fff; color: #333;"><i class="ph ph-share-network"></i> Chia sẻ</button>
                        <button class="btn rounded-pill px-4 d-flex align-items-center gap-2" style="border: 1px solid #ddd; background: #fff; color: #d44638;"><i class="ph ph-heart"></i> Lưu</button>
                    </div>
                </div>
            </div>

        <!-- Image Gallery Grid (Airbnb Style) - 5 ảnh unique -->
        <div class="row g-2 mb-5" style="height: 500px;">
            <div class="col-md-6 h-100">
                <img src="<?php echo htmlspecialchars($gallery[0]); ?>" class="w-100 h-100 object-fit-cover rounded-start-4 cursor-pointer hover-zoom" alt="<?php echo htmlspecialchars($hotel['name']); ?>" style="transition: transform 0.3s;" onerror="this.onerror=null; this.src='<?php echo get_hotel_fallback_image(); ?>'">
            </div>
            <div class="col-md-6 h-100">
                <div class="row g-2 h-100">
                    <div class="col-6 h-50">
                        <img src="<?php echo $gallery[1]; ?>" class="w-100 h-100 object-fit-cover hover-zoom" alt="<?php echo htmlspecialchars($hotel['name']); ?>" onerror="this.onerror=null; this.src='<?php echo get_hotel_fallback_image(); ?>'">
                    </div>
                    <div class="col-6 h-50">
                        <img src="<?php echo $gallery[2]; ?>" class="w-100 h-100 object-fit-cover rounded-top-end-4 hover-zoom" alt="<?php echo htmlspecialchars($hotel['name']); ?>" onerror="this.onerror=null; this.src='<?php echo get_hotel_fallback_image(); ?>'">
                    </div>
                    <div class="col-6 h-50">
                        <img src="<?php echo $gallery[3]; ?>" class="w-100 h-100 object-fit-cover hover-zoom" alt="<?php echo htmlspecialchars($hotel['name']); ?>" onerror="this.onerror=null; this.src='<?php echo get_hotel_fallback_image(); ?>'">
                    </div>
                    <div class="col-6 h-50 position-relative">
                        <img src="<?php echo $gallery[4]; ?>" class="w-100 h-100 object-fit-cover rounded-bottom-end-4 hover-zoom" alt="<?php echo htmlspecialchars($hotel['name']); ?>" onerror="this.onerror=null; this.src='<?php echo get_hotel_fallback_image(); ?>'">
                        <div class="position-absolute top-0 start-0 w-100 h-100 rounded-bottom-end-4 bg-dark bg-opacity-50 d-flex align-items-center justify-content-center cursor-pointer">
                            <span class="text-white fw-medium fs-5"><i class="ph ph-squares-four me-2"></i>Tất cả ảnh</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Left Column: Details -->
            <div class="col-lg-8 pe-lg-5">
                
                <!-- Highlights -->
                <div class="d-flex gap-4 mb-5 border-bottom pb-4 overflow-auto" style="border-color: var(--se-border) !important;">
                    <div class="d-flex align-items-center gap-3 min-w-max">
                        <i class="ph ph-medal fs-1 text-primary"></i>
                        <div>
                            <h6 class="fw-bold mb-0 text-dark">Xếp hạng cao</h6>
                            <span class="text-muted small"><?php echo $hotel['rating']; ?> <?php echo htmlspecialchars($hotel['rating_text']); ?></span>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-3 min-w-max">
                        <i class="ph ph-house-line fs-1 text-primary"></i>
                        <div>
                            <h6 class="fw-bold mb-0 text-dark">Quy mô</h6>
                            <span class="text-muted small"><?php echo $hotel['room_count']; ?> phòng nghỉ</span>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-3 min-w-max">
                        <i class="ph ph-waves fs-1 text-primary"></i>
                        <div>
                            <h6 class="fw-bold mb-0 text-dark">Tầm nhìn đẹp</h6>
                            <span class="text-muted small">Cảnh quan thiên nhiên vĩ đại</span>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-3 min-w-max">
                        <i class="ph ph-fork-knife fs-1 text-primary"></i>
                        <div>
                            <h6 class="fw-bold mb-0 text-dark">Ẩm thực cao cấp</h6>
                            <span class="text-muted small">Nhà hàng chuẩn quốc tế</span>
                        </div>
                    </div>
                </div>

                <!-- Description -->
                <div class="mb-5">
                    <h3 class="fw-bold mb-4 text-dark">Giới thiệu khu nghỉ dưỡng</h3>
                    <p class="text-muted fs-6 lh-lg">
                        <?php echo htmlspecialchars($hotel['description']); ?>
                    </p>
                    <p class="text-muted fs-6 lh-lg mt-3">
                        Tận hưởng những giây phút yên bình tuyệt đối giữa thiên nhiên thơ mộng của Việt Nam. Với dịch vụ đỉnh cao, thiết kế độc bản kết hợp hài hòa nét truyền thống và hiện đại, đây chính là sự lựa chọn hoàn hảo cho kỳ nghỉ xa hoa của gia đình bạn.
                    </p>
                </div>

                <!-- Amenities -->
                <div class="mb-5 border-top pt-5" style="border-color: var(--color-border) !important;">
                    <h3 class="fw-bold mb-4 text-dark">Tiện ích nổi bật</h3>
                    <div class="row g-4">
                        <div class="col-md-4 d-flex align-items-center gap-2 text-muted fw-medium">
                            <i class="ph ph-wifi-high fs-4 text-primary"></i> Free WiFi tốc độ cao
                        </div>
                        <div class="col-md-4 d-flex align-items-center gap-2 text-muted fw-medium">
                            <i class="ph ph-swimming-pool fs-4 text-primary"></i> Bể bơi vô cực ngoài trời
                        </div>
                        <div class="col-md-4 d-flex align-items-center gap-2 text-muted fw-medium">
                            <i class="ph ph-airplane-tilt fs-4 text-primary"></i> Đưa đón sân bay riêng
                        </div>
                        <div class="col-md-4 d-flex align-items-center gap-2 text-muted fw-medium">
                            <i class="ph ph-barbell fs-4 text-primary"></i> Trung tâm Fitness hiện đại
                        </div>
                        <div class="col-md-4 d-flex align-items-center gap-2 text-muted fw-medium">
                            <i class="ph ph-flower-lotus fs-4 text-primary"></i> Dịch vụ Spa & Trị liệu
                        </div>
                        <div class="col-md-4 d-flex align-items-center gap-2 text-muted fw-medium">
                            <i class="ph ph-martini fs-4 text-primary"></i> Quầy Bar sang trọng
                        </div>
                    </div>
                </div>

                <!-- Room Availability -->
                <div class="mb-5 border-top pt-5" id="rooms-section" style="border-color: var(--color-border) !important;">
                    <h3 class="fw-bold mb-4 text-dark">Danh sách phòng trống</h3>
                    
                    <?php if (empty($rooms)): ?>
                        <div class="alert alert-light text-muted border border-secondary text-center p-4 rounded-4">
                            <i class="ph ph-warning-circle fs-1 mb-2 d-block"></i>
                            <p class="mb-0">Khách sạn này hiện chưa cập nhật danh sách phòng chi tiết.</p>
                        </div>
                    <?php else: ?>
                        <div class="d-flex flex-column gap-4">
                            <?php foreach ($rooms as $index => $room): ?>
                            <div class="card bg-white border rounded-4 overflow-hidden room-card" style="border-color: var(--color-border) !important; transition: all 0.3s; box-shadow: var(--shadow-sm);">
                                <div class="row g-0">
                                    <div class="col-md-4">
                                        <img src="<?php echo htmlspecialchars($room['image_url']); ?>" class="w-100 h-100 object-fit-cover" alt="Room" style="min-height: 200px;" onerror="this.onerror=null; this.src='<?php echo get_hotel_fallback_image(); ?>'">
                                    </div>
                                    <div class="col-md-8 p-4 d-flex flex-column justify-content-between">
                                        <div>
                                            <h4 class="fw-bold text-dark mb-2"><?php echo htmlspecialchars($room['name']); ?></h4>
                                            <div class="d-flex gap-4 text-muted small mb-3">
                                                <span class="d-flex align-items-center gap-1"><i class="ph ph-users text-primary fs-5"></i> <?php echo $room['capacity']; ?> Khách</span>
                                                <span class="d-flex align-items-center gap-1"><i class="ph ph-bed text-primary fs-5"></i> <?php echo htmlspecialchars($room['bed_type']); ?></span>
                                            </div>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-end mt-3">
                                            <div>
                                                <div class="text-primary fw-bold fs-3">$<span class="room-price-val"><?php echo number_format($room['price'], 0); ?></span> <span class="fs-6 text-muted fw-normal">/ đêm</span></div>
                                            </div>
                                            <button type="button" class="btn btn-outline-dark rounded-pill px-4 btn-select-room" data-price="<?php echo $room['price']; ?>" data-name="<?php echo htmlspecialchars($room['name']); ?>">Chọn phòng này</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

            </div>

            <!-- Right Column: Sticky Booking Widget -->
            <div class="col-lg-4">
                <div class="card border shadow-lg rounded-4 p-4 sticky-top" style="top: 100px; z-index: 10; background: #ffffff; border-color: var(--color-border) !important;">
                    <div class="d-flex justify-content-between align-items-end mb-4">
                        <div>
                            <span class="text-muted text-decoration-line-through small d-block" id="widget-original-price">$<?php echo number_format($hotel['price'] * 1.25, 0); ?></span>
                            <h2 class="fw-bold m-0 text-dark">$<span id="widget-price"><?php echo number_format($hotel['price'], 0); ?></span> <span class="fs-6 text-muted fw-normal">/đêm</span></h2>
                            <p class="text-primary small m-0 mt-1 d-none" id="widget-selected-room">Phòng đã chọn</p>
                        </div>
                        <div class="text-end">
                            <?php 
                            $discount = 20;
                            if (!empty($hotel['original_price']) && $hotel['original_price'] > 0) {
                                $discount = round((($hotel['original_price'] - $hotel['price']) / $hotel['original_price']) * 100);
                            }
                            ?>
                            <span class="badge bg-gold text-dark rounded-pill px-2 py-1 fs-6 fw-bold mb-1">-<?php echo $discount; ?>% Hôm nay</span>
                        </div>
                    </div>

                    <form id="bookingForm">
                        <div class="border rounded-3 mb-3 p-1" style="border-color: var(--color-border) !important;">
                            <div class="row g-0">
                                <div class="col-6 border-end p-2 px-3" style="border-color: var(--color-border) !important;">
                                    <label class="text-uppercase fw-bold text-dark" style="font-size: 10px;">Check-in</label>
                                    <input type="text" id="checkin" class="form-control border-0 p-0 shadow-none bg-transparent fw-medium text-dark" placeholder="Thêm ngày" readonly>
                                </div>
                                <div class="col-6 p-2 px-3">
                                    <label class="text-uppercase fw-bold text-dark" style="font-size: 10px;">Check-out</label>
                                    <input type="text" id="checkout" class="form-control border-0 p-0 shadow-none bg-transparent fw-medium text-dark" placeholder="Thêm ngày" readonly>
                                </div>
                            </div>
                            <div class="border-top p-2 px-3" style="border-color: var(--color-border) !important;">
                                <label class="text-uppercase fw-bold text-dark" style="font-size: 10px;">Số khách</label>
                                <select class="form-select border-0 p-0 shadow-none bg-transparent fw-medium cursor-pointer text-dark" style="background: transparent;">
                                    <option style="background: #fff; color: #333;">2 khách, 1 phòng</option>
                                    <option style="background: #fff; color: #333;">3 khách, 1 phòng</option>
                                    <option style="background: #fff; color: #333;">4 khách, 2 phòng</option>
                                </select>
                            </div>
                        </div>

                        <button type="button" onclick="alert('Cảm ơn bạn đã lựa chọn StayEase! Yêu cầu đặt phòng của bạn đã được gửi thành công.')" class="btn-gold w-100 py-3 rounded-pill fw-bold fs-5 shadow-sm mb-3">Đặt phòng ngay</button>
                        <p class="text-center text-muted small mb-4">Bạn chưa bị trừ tiền lúc này</p>

                        <div class="d-flex justify-content-between mb-2 text-muted">
                            <span class="text-decoration-underline" id="calc-base-text">$<?php echo number_format($hotel['price'], 0); ?> x 3 đêm</span>
                            <span id="calc-base-total">$<?php echo number_format($hotel['price'] * 3, 0); ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-3 text-muted">
                            <span class="text-decoration-underline">Thuế và phí dịch vụ (10%)</span>
                            <span id="calc-tax">$<?php echo number_format($hotel['price'] * 3 * 0.1, 0); ?></span>
                        </div>
                        <hr class="opacity-25" style="border-color: var(--color-border);">
                        <div class="d-flex justify-content-between fw-bold fs-5 text-dark">
                            <span>Tổng cộng</span>
                            <span class="text-primary" id="calc-final-total">$<?php echo number_format($hotel['price'] * 3 * 1.1, 0); ?></span>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

<?php require_once 'includes/footer.php'; ?>

<script>
    // Init flatpickr just for this page's booking widget
    document.addEventListener('DOMContentLoaded', function() {
        if(typeof flatpickr !== 'undefined') {
            var checkinPicker = flatpickr("#checkin", {
                minDate: "today",
                dateFormat: "d/m/Y",
                onChange: function(selectedDates) {
                    if (selectedDates.length > 0) {
                        checkoutPicker.set("minDate", selectedDates[0].fp_incr(1));
                        checkoutPicker.setDate(selectedDates[0].fp_incr(1));
                    }
                }
            });
            var checkoutPicker = flatpickr("#checkout", {
                minDate: new Date().fp_incr(1),
                dateFormat: "d/m/Y"
            });
        }

        // Handle Room Selection Javascript
        let currentPrice = <?php echo $hotel['price']; ?>;
        const btnSelects = document.querySelectorAll('.btn-select-room');
        
        function updatePricing() {
            // Update widget text
            document.getElementById('widget-price').innerText = currentPrice.toLocaleString('en-US');
            document.getElementById('widget-original-price').innerText = "$" + (currentPrice * 1.25).toLocaleString('en-US');
            
            // Assume 3 nights for demo
            const totalDays = currentPrice * 3;
            const tax = totalDays * 0.1;
            const finalTotal = totalDays + tax;
            
            document.getElementById('calc-base-text').innerText = "$" + currentPrice.toLocaleString('en-US') + " x 3 đêm";
            document.getElementById('calc-base-total').innerText = "$" + totalDays.toLocaleString('en-US');
            document.getElementById('calc-tax').innerText = "$" + tax.toLocaleString('en-US');
            document.getElementById('calc-final-total').innerText = "$" + finalTotal.toLocaleString('en-US');
        }

        btnSelects.forEach(btn => {
            btn.addEventListener('click', function() {
                // Reset all buttons
                btnSelects.forEach(b => {
                    b.innerText = "Chọn phòng này";
                    b.classList.remove('btn-gold');
                    b.classList.add('btn-outline-dark');
                    b.closest('.room-card').style.borderColor = 'var(--color-border)';
                });
                
                // Set active
                this.innerText = "Đang chọn";
                this.classList.remove('btn-outline-dark');
                this.classList.add('btn-gold');
                this.closest('.room-card').style.borderColor = '#c9a96e'; // gold border
                
                // Update pricing
                currentPrice = parseFloat(this.getAttribute('data-price'));
                const roomName = this.getAttribute('data-name');
                
                const roomNameLabel = document.getElementById('widget-selected-room');
                roomNameLabel.innerText = "Phòng đã chọn: " + roomName;
                roomNameLabel.classList.remove('d-none');
                
                updatePricing();
                
                // Scroll up slightly to show widget if on mobile
                if (window.innerWidth < 992) {
                    window.scrollTo({ top: document.querySelector('.card.sticky-top').offsetTop - 20, behavior: 'smooth' });
                }
            });
        });
    });
</script>
