/**
 * StayEase - Retry Image Crawler
 * Chỉ chạy lại các khách sạn THIẾU hoặc SAI ảnh:
 * - Chưa có gallery trong hotel_images
 * - Ảnh chính vẫn là Unsplash/placeholder
 * - Phòng chưa có ảnh hoặc ảnh phòng vẫn là Unsplash
 */
const { runCrawler, getCrawlStats } = require('./booking_images_crawler_core');
const mysql = require('mysql2/promise');

const dbConfig = { host: 'localhost', user: 'root', password: '', database: 'stayease_db' };
const maxHotels = process.env.MAX_HOTELS ? parseInt(process.env.MAX_HOTELS, 10) : 0;
const statusOnly = process.env.STATUS_ONLY === '1';

async function printStatus() {
  const conn = await mysql.createConnection(dbConfig);
  const stats = await getCrawlStats(conn);
  await conn.end();

  console.log('╔══════════════════════════════════════════════════════════╗');
  console.log('║ 📊 TRẠNG THÁI ẢNH KHÁCH SẠN                              ║');
  console.log('╚══════════════════════════════════════════════════════════╝\n');
  console.log(`  Tổng khách sạn:        ${stats.totalHotels}`);
  console.log(`  Đã có gallery Booking: ${stats.hotelsWithGallery}`);
  console.log(`  Tổng ảnh gallery:    ${stats.totalGalleryImages}`);
  console.log(`  Có phòng:              ${stats.hotelsWithRooms}`);
  console.log(`  Cần retry:             ${stats.failedCount}\n`);

  if (stats.failedCount > 0) {
    console.log('Một số KS cần retry:');
    stats.failedHotels.slice(0, 10).forEach((h) => {
      console.log(`  - [${h.id}] ${h.name} (gallery: ${h.gallery_count}, phòng lỗi: ${h.bad_room_count})`);
    });
    if (stats.failedCount > 10) console.log(`  ... và ${stats.failedCount - 10} KS khác`);
    console.log('\nChạy retry: npm run crawl:images:retry\n');
  } else {
    console.log('✅ Không còn khách sạn nào thiếu/sai ảnh.\n');
  }
}

if (statusOnly) {
  printStatus().catch((err) => {
    console.error(err);
    process.exit(1);
  });
} else {
  runCrawler({
    retryOnly: true,
    maxHotels,
    title: 'RETRY CRAWLER - Chỉ KS thiếu/sai ảnh',
  }).catch((err) => {
    console.error(err);
    process.exit(1);
  });
}
