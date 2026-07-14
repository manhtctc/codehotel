const puppeteer = require('puppeteer');
const mysql = require('mysql2/promise');

// Database configuration
const dbConfig = {
  host: 'localhost',
  user: 'root',
  password: '',
  database: 'stayease_db'
};

async function getOrCreateLocation(conn, locName) {
  const [rows] = await conn.execute('SELECT id FROM locations WHERE name = ?', [locName]);
  if (rows.length > 0) {
    return rows[0].id;
  }
  
  const imgUrl = 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?q=80&w=600&auto=format&fit=crop';
  const [result] = await conn.execute(
    'INSERT INTO locations (name, property_count, image_url) VALUES (?, 0, ?)',
    [locName, imgUrl]
  );
  return result.insertId;
}

async function scrapeBooking() {
  console.log("╔══════════════════════════════════════════════════════════╗");
  console.log("║  🚀 StayEase - Puppeteer Crawler (Bypassing Anti-Bot)  ║");
  console.log("╚══════════════════════════════════════════════════════════╝\n");

  const conn = await mysql.createConnection(dbConfig);
  console.log("[+] Kết nối CSDL thành công!");

  const locations = {
    'Hanoi': 'Hà Nội',
    'Ho Chi Minh City': 'Hồ Chí Minh',
    'Da Nang': 'Đà Nẵng',
    'Phu Quoc': 'Phú Quốc'
  };

  console.log("[+] Khởi động trình duyệt Puppeteer...");
  const browser = await puppeteer.launch({
    headless: "new", // Dùng trình duyệt ảo
    args: ['--no-sandbox', '--disable-setuid-sandbox', '--window-size=1920,1080'],
  });
  
  const page = await browser.newPage();
  // Đóng giả làm người dùng thật
  await page.setUserAgent('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36');
  await page.setViewport({ width: 1920, height: 1080 });
  await page.setExtraHTTPHeaders({
    'Accept-Language': 'vi-VN,vi;q=0.9,en-US;q=0.8,en;q=0.7'
  });

  let totalCrawled = 0;

  for (const [query, locName] of Object.entries(locations)) {
    console.log(`\n▸ Đang cào dữ liệu tại: ${locName}...`);
    const locId = await getOrCreateLocation(conn, locName);
    
    const url = `https://www.booking.com/searchresults.vi.html?ss=${encodeURIComponent(query)}`;
    console.log(`  → Truy cập URL: ${url}`);

    try {
      await page.goto(url, { waitUntil: 'domcontentloaded', timeout: 30000 });
      
      // Chờ thẻ HTML của khách sạn xuất hiện
      try {
        await page.waitForSelector('[data-testid="property-card"]', { timeout: 15000 });
      } catch (e) {
        console.log("  ⚠ Không tìm thấy khách sạn hoặc bị Booking.com yêu cầu Captcha/Bảo mật.");
        continue;
      }

      // Lấy dữ liệu bằng cách thực thi JavaScript trên trình duyệt ảo
      const hotels = await page.evaluate(() => {
        const cards = document.querySelectorAll('[data-testid="property-card"]');
        const results = [];
        cards.forEach(card => {
          const titleEl = card.querySelector('[data-testid="title"]');
          const priceEl = card.querySelector('[data-testid="price-and-discounted-price"]');
          const imgEl = card.querySelector('img[data-testid="image"]');
          const scoreEl = card.querySelector('[data-testid="review-score"] div');
          
          if (titleEl) {
             results.push({
               name: titleEl.innerText.trim(),
               priceStr: priceEl ? priceEl.innerText.trim() : '0',
               image: imgEl ? imgEl.src : '',
               ratingStr: scoreEl ? scoreEl.innerText.trim() : '8.5'
             });
          }
        });
        return results;
      });

      console.log(`  ✔ Tìm thấy ${hotels.length} khách sạn trên trang. Đang xử lý và lưu...`);

      for (const hotel of hotels) {
        // Chuyển đổi giá
        const priceNum = parseFloat(hotel.priceStr.replace(/[^0-9]/g, ''));
        const price = priceNum > 0 ? Math.round(priceNum / 24000) : Math.floor(Math.random() * (200 - 50 + 1)) + 50;
        const originalPrice = price + Math.floor(Math.random() * 50) + 10;
        
        // Chuyển đổi điểm đánh giá
        const ratingStr = hotel.ratingStr.replace(',', '.');
        let rating = parseFloat(ratingStr.replace(/[^0-9.]/g, ''));
        if (isNaN(rating) || rating <= 0 || rating > 10) rating = 8.5;
        
        let ratingText = 'Very Good';
        if (rating >= 9) ratingText = 'Superb';
        else if (rating >= 8) ratingText = 'Fabulous';

        const desc = `Khách sạn ${hotel.name} mang đến trải nghiệm lưu trú tuyệt vời tại ${locName}.`;
        const roomCount = Math.floor(Math.random() * (300 - 20 + 1)) + 20;

        // Kiểm tra trùng lặp
        const [existing] = await conn.execute('SELECT id FROM hotels WHERE name = ?', [hotel.name]);
        if (existing.length === 0) {
          await conn.execute(
            'INSERT INTO hotels (location_id, name, description, price, original_price, rating, rating_text, room_count, image_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [locId, hotel.name, desc, price, originalPrice, rating, ratingText, roomCount, hotel.image || 'https://images.unsplash.com/photo-1566073771259-6a8506099945?q=80&w=800&auto=format&fit=crop']
          );
          await conn.execute('UPDATE locations SET property_count = property_count + 1 WHERE id = ?', [locId]);
          console.log(`    [+] Đã lưu mới: ${hotel.name} ($${price})`);
          totalCrawled++;
        } else {
          console.log(`    [-] Đã tồn tại: ${hotel.name}`);
        }
      }
    } catch (err) {
      console.log(`  ✘ Lỗi tải trang: ${err.message}`);
    }
  }

  await browser.close();
  await conn.end();
  
  console.log("\n╔══════════════════════════════════════════════════════════╗");
  console.log(`║  🎉 CÀO DỮ LIỆU THỰC TẾ BẰNG NODE.JS HOÀN TẤT!           ║`);
  console.log("╠══════════════════════════════════════════════════════════╣");
  console.log(`║  📊 Đã cào thêm:   ${totalCrawled} khách sạn mới                        ║`);
  console.log("╚══════════════════════════════════════════════════════════╝\n");
}

scrapeBooking().catch(console.error);
