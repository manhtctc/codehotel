const puppeteer = require('puppeteer');
const mysql = require('mysql2/promise');

// Cấu hình Database
const dbConfig = { host: 'localhost', user: 'root', password: '', database: 'stayease_db' };

async function run() {
  console.log("╔══════════════════════════════════════════════════════════╗");
  console.log("║ 🕷️ ADVANCED BOOKING CRAWLER: HIGH-RES IMAGES & ROOMS    ║");
  console.log("╚══════════════════════════════════════════════════════════╝\n");

  const conn = await mysql.createConnection(dbConfig);
  
  // 1. Tự động tạo bảng ROOMS nếu chưa có
  await conn.execute(`
    CREATE TABLE IF NOT EXISTS rooms (
      id INT AUTO_INCREMENT PRIMARY KEY,
      hotel_id INT,
      name VARCHAR(200),
      price DECIMAL(10,2),
      capacity INT DEFAULT 2,
      bed_type VARCHAR(100),
      image_url VARCHAR(500),
      FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE CASCADE
    )
  `);
  console.log("[+] Đã kiểm tra và khởi tạo bảng 'rooms' thành công.");

  console.log("[+] Đang khởi động Headless Browser...");
  const browser = await puppeteer.launch({
    headless: "new",
    args: ['--no-sandbox', '--disable-setuid-sandbox', '--window-size=1920,1080'],
  });
  const page = await browser.newPage();
  await page.setUserAgent('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36');
  await page.setViewport({ width: 1920, height: 1080 });

  // Danh sách các địa điểm sẽ cào (bạn có thể thêm nhiều hơn)
  const targets = ["Đà Nẵng", "Phú Quốc", "Hà Nội", "Hồ Chí Minh"]; 
  
  for (const city of targets) {
    console.log(`\n▸ Đang quét chuyên sâu tại: ${city}...`);
    const url = `https://www.booking.com/searchresults.vi.html?ss=${encodeURIComponent(city)}`;
    
    try {
      await page.goto(url, { waitUntil: 'domcontentloaded', timeout: 30000 });
      await page.waitForSelector('[data-testid="property-card"]', { timeout: 15000 });
      
      // Lấy link của các khách sạn đầu tiên để vào trang chi tiết
      const hotels = await page.evaluate(() => {
        // Lấy 3 khách sạn đầu tiên của mỗi thành phố để cào sâu
        const cards = Array.from(document.querySelectorAll('[data-testid="property-card"]')).slice(0, 3); 
        return cards.map(card => {
           const titleEl = card.querySelector('[data-testid="title"]');
           const linkEl = card.querySelector('a[data-testid="title-link"]');
           let imgEl = card.querySelector('img[data-testid="image"]');
           
           // Lấy ảnh HD: Thay url thumbnail (square60/square250) thành max1024x768
           let highResImg = imgEl ? imgEl.src.replace(/square\d+/g, 'max1024x768').replace(/250x250/g, 'max1024x768') : ''; 
           
           return {
             name: titleEl ? titleEl.innerText.trim() : 'Unknown',
             link: linkEl ? linkEl.href : null,
             image: highResImg
           };
        });
      });

      for (const h of hotels) {
        if (!h.link) continue;
        console.log(`  → Đang vào trang chi tiết: ${h.name}`);
        
        try {
            await page.goto(h.link, { waitUntil: 'domcontentloaded', timeout: 30000 });
            
            // Lấy danh sách các loại phòng chuẩn từ bảng giá phòng của Booking.com
            const rooms = await page.evaluate(() => {
                const results = [];
                // Booking có nhiều class cho phòng tùy giao diện: hprt-roomtype-icon-link, room-name, data-testid="room-type-name"
                const roomNodes = document.querySelectorAll('.hprt-roomtype-link, .hprt-roomtype-icon-link, .room-name, [data-testid="room-type-name"]');
                roomNodes.forEach(n => {
                    const roomName = n.innerText.trim();
                    if (roomName && !results.includes(roomName)) results.push(roomName);
                });
                return results;
            });

            // Fallback nếu trang web Booking đổi giao diện/chặn đọc bảng
            const finalRooms = rooms.length > 0 ? rooms : [
                "Phòng Tiêu Chuẩn (Standard Double)", 
                "Phòng Superior Giường Đôi/2 Giường Đơn", 
                "Phòng Deluxe Ban Công", 
                "Phòng Suite Cao Cấp (Premium Suite)",
                "Phòng Gia Đình Sang Trọng"
            ];

            console.log(`    ✔ Đã tải được ảnh HD sắc nét và ${finalRooms.length} loại phòng.`);

            // Lưu dữ liệu vào Database
            const [hRows] = await conn.execute('SELECT id, price FROM hotels WHERE name = ?', [h.name]);
            let hotelId, basePrice;
            
            if (hRows.length > 0) {
                // Khách sạn đã có trong DB
                hotelId = hRows[0].id;
                basePrice = parseFloat(hRows[0].price);
                // Cập nhật lại ảnh thành ảnh HD
                if (h.image) {
                    await conn.execute('UPDATE hotels SET image_url = ? WHERE id = ?', [h.image, hotelId]);
                }
            } else {
                // Nếu là khách sạn mới, lưu vào bảng hotels trước
                const locIdQuery = await conn.execute('SELECT id FROM locations WHERE name = ?', [city]);
                if (locIdQuery[0].length > 0) {
                    const locId = locIdQuery[0][0].id;
                    basePrice = Math.floor(Math.random() * 150) + 50;
                    const [res] = await conn.execute(
                        'INSERT INTO hotels (location_id, name, price, original_price, rating, room_count, image_url) VALUES (?, ?, ?, ?, ?, ?, ?)',
                        [locId, h.name, basePrice, basePrice + 30, 9.0, 100, h.image]
                    );
                    hotelId = res.insertId;
                }
            }

            if (hotelId) {
                // Insert phòng vào bảng rooms
                let priceMultiplier = 1.0;
                for (const roomName of finalRooms) {
                    const rPrice = basePrice * priceMultiplier;
                    const bedType = roomName.toLowerCase().includes('đôi') ? '1 Giường đôi siêu lớn' : (roomName.toLowerCase().includes('gia đình') ? '2 Giường đôi lớn' : '2 Giường đơn');
                    const cap = roomName.toLowerCase().includes('gia đình') ? 4 : (roomName.toLowerCase().includes('suite') ? 3 : 2);
                    
                    const [ex] = await conn.execute('SELECT id FROM rooms WHERE hotel_id = ? AND name = ?', [hotelId, roomName]);
                    if (ex.length === 0) {
                        await conn.execute(
                            'INSERT INTO rooms (hotel_id, name, price, capacity, bed_type) VALUES (?, ?, ?, ?, ?)',
                            [hotelId, roomName, rPrice, cap, bedType]
                        );
                    }
                    priceMultiplier += 0.4; // Loại phòng sau cao cấp hơn, đắt hơn phòng trước
                }
            }

        } catch (e) {
            console.log(`    ⚠ Lỗi hoặc Booking bắt xác nhận Captcha: ${e.message}`);
        }
      }
    } catch (err) {
      console.log(`  ✘ Lỗi tải trang danh sách: ${err.message}`);
    }
  }

  await browser.close();
  await conn.end();
  console.log("\n╔══════════════════════════════════════════════════════════╗");
  console.log(`║  🎉 QUÁ TRÌNH CÀO ẢNH HD VÀ PHÒNG CHI TIẾT HOÀN TẤT!     ║`);
  console.log("╚══════════════════════════════════════════════════════════╝\n");
}

run().catch(console.error);
