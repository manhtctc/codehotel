/**
 * StayEase - Full Image Crawler
 * Cào ảnh gallery + ảnh phòng từ Booking.com cho TẤT CẢ khách sạn
 */
const { runCrawler } = require('./booking_images_crawler_core');

const maxHotels = process.env.MAX_HOTELS ? parseInt(process.env.MAX_HOTELS, 10) : 0;

runCrawler({
  retryOnly: false,
  maxHotels,
  title: 'FULL IMAGE CRAWLER - Tất cả khách sạn',
}).catch((err) => {
  console.error(err);
  process.exit(1);
});
