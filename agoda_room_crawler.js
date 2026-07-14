const puppeteer = require('puppeteer-extra');
const StealthPlugin = require('puppeteer-extra-plugin-stealth');
const mysql = require('mysql2/promise');

puppeteer.use(StealthPlugin());

const dbConfig = { host: 'localhost', user: 'root', password: '', database: 'stayease_db' };
const MAX_HOTELS = parseInt(process.env.MAX_HOTELS) || 30;
const BATCH_SIZE = 1;

const TODAY = new Date();
const CHECKIN = new Date(TODAY); CHECKIN.setDate(CHECKIN.getDate() + 14);
const CHECKOUT = new Date(CHECKIN); CHECKOUT.setDate(CHECKOUT.getDate() + 2);
const FMT = (d) => d.toISOString().slice(0, 10);
const CHECKIN_STR = FMT(CHECKIN);
const CHECKOUT_STR = FMT(CHECKOUT);

const FALLBACK_ROOMS = [
  { name: 'Ph\u00f2ng Ti\u00eau Chu\u1ea9n (Standard Room)', priceMul: 1.0, capacity: 2, bed: '1 Gi\u01b0\u1eddng \u0111\u00f4i' },
  { name: 'Ph\u00f2ng Superior (Superior Room)', priceMul: 1.35, capacity: 2, bed: '1 Gi\u01b0\u1eddng \u0111\u00f4i l\u1edbn' },
  { name: 'Ph\u00f2ng Deluxe (Deluxe Room)', priceMul: 1.7, capacity: 2, bed: '1 Gi\u01b0\u1eddng \u0111\u00f4i l\u1edbn' },
  { name: 'Ph\u00f2ng Suite (Suite)', priceMul: 2.2, capacity: 3, bed: '1 Gi\u01b0\u1eddng King' },
  { name: 'Ph\u00f2ng Gia \u0110\u00ecnh (Family Room)', priceMul: 2.8, capacity: 4, bed: '2 Gi\u01b0\u1eddng \u0111\u00f4i l\u1edbn' },
];

const FALLBACK_IMAGES = [
  'https://images.unsplash.com/photo-1631049307264-da0ec9d70304?w=800',
  'https://images.unsplash.com/photo-1590490360182-c33d57733427?w=800',
  'https://images.unsplash.com/photo-1566665797739-1674de7a421a?w=800',
  'https://images.unsplash.com/photo-1582719508461-905c673771fd?w=800',
  'https://images.unsplash.com/photo-1595576508898-0ad5c879a061?w=800',
];

function sleep(ms) { return new Promise(r => setTimeout(r, ms)); }
function shuffle(arr) { for (let i = arr.length - 1; i > 0; i--) { const j = Math.floor(Math.random() * (i + 1)); [arr[i], arr[j]] = [arr[j], arr[i]]; } return arr; }

function detectBedType(name) {
  const n = name.toLowerCase();
  if (n.includes('king') || n.includes('gi\u01b0\u1eddng king') || n.includes('c\u1ef1c l\u1edbn')) return '1 Gi\u01b0\u1eddng King';
  if (n.includes('queen')) return '1 Gi\u01b0\u1eddng Queen';
  if (n.includes('twin') || n.includes('gi\u01b0\u1eddng \u0111\u01a1n') || n.includes('2 gi\u01b0\u1eddng')) return '2 Gi\u01b0\u1eddng \u0111\u01a1n';
  if (n.includes('family') || n.includes('gia \u0111\u00ecnh') || n.includes('2 gi\u01b0\u1eddng \u0111\u00f4i')) return '2 Gi\u01b0\u1eddng \u0111\u00f4i l\u1edbn';
  if (n.includes('suite')) return '1 Gi\u01b0\u1eddng King';
  if (n.includes('double') || n.includes('\u0111\u00f4i') || n.includes('gi\u01b0\u1eddng \u0111\u00f4i')) return '1 Gi\u01b0\u1eddng \u0111\u00f4i l\u1edbn';
  return '1 Gi\u01b0\u1eddng \u0111\u00f4i';
}

function detectCapacity(name) {
  const n = name.toLowerCase();
  if (n.includes('family') || n.includes('gia \u0111\u00ecnh')) return 4;
  if (n.includes('suite') || n.includes('president') || n.includes('penthouse')) return 3;
  if (n.includes('triple') || n.includes('3')) return 3;
  if (n.includes('single') || n.includes('1')) return 1;
  return 2;
}

// ─── DB ───────────────────────────────────────────────────
async function ensureTables(conn) {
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
}

// ─── Agoda Scraper ────────────────────────────────────────

/**
 * Extract room data from JSON-LD and other structured data in the page
 */
async function extractFromStructuredData(page) {
  return await page.evaluate(() => {
    const rooms = [];

    // Try JSON-LD structured data
    const jsonldScripts = document.querySelectorAll('script[type="application/ld+json"]');
    for (const script of jsonldScripts) {
      try {
        const data = JSON.parse(script.textContent);
        const jsonStr = JSON.stringify(data);

        // Look for room/hotel data in JSON-LD
        if (data['@type'] === 'Hotel' || data['@type'] === 'Product') {
          // Check for containsPlace or similar
          const contains = data['containsPlace'] || data['containedInPlace'] || [];
          if (Array.isArray(contains)) {
            for (const item of contains) {
              if (item.name && item.name.length > 3) rooms.push(item.name);
            }
          }

          // Check offers
          if (data.offers) {
            const offers = Array.isArray(data.offers) ? data.offers : [data.offers];
            for (const offer of offers) {
              if (offer.name && offer.name.length > 3) rooms.push(offer.name);
            }
          }
        }
      } catch (e) { /* skip invalid JSON */ }
    }

    // Try window.__INITIAL_STATE__ or similar global vars (common in SPAs)
    const globalKeys = ['__INITIAL_STATE__', '__NEXT_DATA__', '__NUXT__', 'initialState', 'window.__DATA__'];
    for (const key of globalKeys) {
      try {
        const data = eval(key);
        if (data) {
          const jsonStr = JSON.stringify(data);
          // Extract room names using pattern matching
          const roomPatterns = jsonStr.match(/"roomName"\s*:\s*"([^"]+)"/g);
          if (roomPatterns) {
            for (const p of roomPatterns) {
              try {
                const name = JSON.parse('{' + p + '}').roomName;
                if (name && name.length > 3) rooms.push(name);
              } catch (e) {}
            }
          }
        }
      } catch (e) { /* key not found */ }
    }

    return [...new Set(rooms)];
  });
}

/**
 * Extract room data from API responses intercepted by the browser
 * We search the full page text for room-like patterns after all XHR complete
 */
async function extractFromPageText(page) {
  return await page.evaluate(() => {
    const bodyText = document.body.innerText;
    const lines = bodyText.split('\n').map(l => l.trim()).filter(l => l.length > 3);
    const rooms = [];
    const seen = new Set();

    // Room name pattern: a line that contains room type keywords but is not too long
    const roomKeywords = [
      'king', 'queen', 'twin', 'double', 'single', 'suite', 'villa', 'deluxe',
      'superior', 'standard', 'executive', 'junior', 'penthouse', 'studio',
      'family', 'grand', 'president', 'presidential', 'bungalow', 'chalet',
      'ph\u00f2ng', 'c\u0103n h\u1ed9', 'bi\u1ec7t th\u1ef1',
    ];

    // Room names typically have a specific structure.
    // Build a regex for room name pattern matching
    const roomPatternStr = '(deluxe|superior|standard|executive|junior|president|presidential|penthouse|family|grand|studio|villa|suite|bungalow|chalet|king|queen|twin|double|single|triple|ph\u00f2ng|c\u0103n h\u1ed9|bi\u1ec7t th\u1ef1)[\\s\\w,\\/&-]{0,60}$';
    const roomNamePattern = new RegExp(roomPatternStr, 'i');

    // Blacklist: skip these generic UI phrases
    const blacklist = [
      'select your room', 'lowest price', 'our last room', 'show more',
      'view more', 'click here', 'book now', 'best price', 'guaranteed',
      'limited', 'almost gone', 'sold out', 'sign in', 'register',
      'search', 'filter', 'sort by', 'back to top', 'overview',
      'trip recommendations', 'facilities', 'reviews', 'location',
      'policies', 'check-in', 'check-out', 'adults', 'children',
      'update', 'submit', 'cancel', 'close', 'save', 'continue',
      'highly rated', 'exceptional', 'walking', 'details',
    ];

    for (const line of lines) {
      const lower = line.toLowerCase();

      // Room names should be relatively short
      if (line.length > 80) continue;

      // Skip lines that are just numbers, prices, or dates
      if (/^[\d\s,.$₫VND%\-\/]+$/.test(line)) continue;
      if (/\d{4}[-/]\d{2}[-/]\d{2}/.test(line)) continue;

      // Skip lines that look like reviews or descriptions
      if (lower.includes('great for') || lower.includes('was great') || lower.includes('loved') ||
          lower.includes('amazing') || lower.includes('wonderful') || lower.includes('fantastic') ||
          lower.includes('excellent') || lower.includes('perfect for') || lower.includes('would')) continue;

      // Skip blacklisted phrases
      let isBlacklisted = false;
      for (const b of blacklist) {
        if (lower.includes(b)) {
          isBlacklisted = true; break;
        }
      }
      if (isBlacklisted) continue;

      // Check if line matches a room name pattern
      if (!roomNamePattern.test(line)) continue;

      // Also check line contains a room keyword
      let hasKeyword = false;
      for (const kw of roomKeywords) {
        if (lower.includes(kw)) { hasKeyword = true; break; }
      }
      if (!hasKeyword) continue;

      // Skip non-room content (tours, policies, dining, etc.)
      const badPhrases = ['ticket', 'bus', 'dining', 'drinking', 'snacking', 'smoking', 'unavailable',
        'restaurant', 'bar', 'breakfast', 'lunch', 'dinner', 'spa', 'gym', 'pool',
        'check-in', 'check-out', 'parking', 'wifi', 'airport', 'shuttle',
        'tour', 'excursion', 'activity', 'booking', 'cancellation'];
      let hasBadPhrase = false;
      for (const bp of badPhrases) {
        if (lower.includes(bp)) { hasBadPhrase = true; break; }
      }
      if (hasBadPhrase) continue;

      // Room names should end with a room type indicator or start with a category
      const endsWithRoomType = /(room|suite|villa|phòng|nhà|biệt thự|căn hộ)$/i.test(line.trim());
      const startsWithCategory = /^(deluxe|superior|standard|executive|junior|president|presidential|penthouse|family|grand|studio)\s/i.test(line.trim());
      if (!endsWithRoomType && !startsWithCategory) continue;

      // Deduplicate (case-insensitive)
      const key = lower.replace(/\s+/g, ' ').trim();
      if (seen.has(key)) continue;
      seen.add(key);

      // Find nearby price (look at next lines for a price)
      let price = null;
      const priceRegex = /\$?\s*([0-9,]+(?:\.[0-9]{2})?)\s*(USD|VND|₫)?/;
      const nextLines = lines.slice(lines.indexOf(line), lines.indexOf(line) + 10);
      for (const nl of nextLines) {
        const m = nl.match(priceRegex);
        if (m) {
          const val = parseFloat(m[1].replace(/,/g, ''));
          if (!isNaN(val) && val > 10 && val < 100000) { price = val; break; }
        }
      }

      rooms.push({ roomName: line, price, context: nextLines.slice(0, 5).join('\n') });
    }

    return rooms;
  });
}

/**
 * Extract rooms from rendered DOM using specific text patterns
 */
async function extractRoomsFromDOM(page) {
  return await page.evaluate(() => {
    const results = [];

    // Common Agoda room card patterns (class names that contain room info)
    const cardSelectors = [
      '[class*="RoomType"]', '[class*="roomtype"]', '[class*="room-type"]',
      '[class*="roomCard"]', '[class*="room-card"]', '[class*="RoomCard"]',
      '[class*="rateplan"]', '[class*="RatePlan"]', '[class*="rate-plan"]',
      '[data-testid*="room"]', '[data-testid*="Room"]',
      '[class*="priceRow"]', '[class*="price-row"]',
    ];

    for (const sel of cardSelectors) {
      const cards = document.querySelectorAll(sel);
      if (cards.length > 0) {
        for (const card of cards) {
          const text = card.innerText?.trim();
          if (text && text.length > 5) {
            results.push(text);
          }
        }
        if (results.length > 0) break;
      }
    }

    return results;
  });
}

/**
 * Search Agoda and find hotel URL
 */
async function findHotelOnAgoda(page, hotelName, locationName) {
  const queries = [];
  if (locationName && locationName !== 'Unknown') {
    queries.push(`${hotelName} ${locationName}`);
  }
  queries.push(hotelName);

  for (const query of queries) {
    try {
      const url = `https://www.agoda.com/search?searchText=${encodeURIComponent(query)}&checkIn=${CHECKIN_STR}&checkOut=${CHECKOUT_STR}&adults=2&children=0&rooms=1`;
      console.log(`    \u{d83d}\u{dd0d} "${query}"`);
      await page.goto(url, { waitUntil: 'networkidle2', timeout: 30000 });
      await sleep(4000);

      const foundUrl = await page.evaluate(() => {
        const links = document.querySelectorAll('a[href*="/hotel/"], a[href*="/accommodation/"]');
        for (const link of links) {
          const href = link.href || '';
          if (href.length > 40 && !href.includes('search') && !href.includes('booking')) {
            return href;
          }
        }
        const allLinks = document.querySelectorAll('a');
        for (const link of allLinks) {
          const href = link.href || '';
          if ((href.includes('/hotel/') || href.includes('/accommodation/')) && href.length > 40 && !href.includes('search')) {
            return href;
          }
        }
        return null;
      });

      if (foundUrl) return foundUrl;
    } catch (e) {
      console.log(`    \u26a0 Lỗi: ${e.message}`);
    }
    await sleep(2000);
  }
  return null;
}

/**
 * Full scrape pipeline for one hotel
 */
async function scrapeAgodaHotel(page, hotelName, locationName) {
  const agodaUrl = await findHotelOnAgoda(page, hotelName, locationName);
  if (!agodaUrl) return null;

  console.log(`    \u{d83d}\u{dcc4} Đang vào trang chi tiết...`);

  // Open hotel detail page with params
  const detailUrl = new URL(agodaUrl);
  detailUrl.searchParams.set('checkIn', CHECKIN_STR);
  detailUrl.searchParams.set('checkOut', CHECKOUT_STR);
  detailUrl.searchParams.set('adults', '2');
  detailUrl.searchParams.set('children', '0');
  detailUrl.searchParams.set('rooms', '1');

  await page.goto(detailUrl.toString(), { waitUntil: 'networkidle2', timeout: 40000 });
  await sleep(5000);

  // Get hotel name from page
  const pageHotelName = await page.evaluate(() => {
    const h1 = document.querySelector('h1');
    return h1 ? h1.innerText.trim() : '';
  });

  // Strategy 1: Extract from structured data (JSON-LD, global vars)
  let rooms = await extractFromStructuredData(page);
  if (rooms.length > 0) {
    console.log(`    \u2714 Tìm thấy ${rooms.length} phòng từ dữ liệu có cấu trúc`);
    return { hotel_name: pageHotelName, rooms, source: 'structured' };
  }

  // Strategy 2: Extract from DOM with specific selectors
  const cardTexts = await extractRoomsFromDOM(page);
  if (cardTexts.length > 0) {
    const parsed = [];
    const seen = new Set();
    const roomKeywords = ['king', 'queen', 'twin', 'double', 'single', 'suite', 'villa', 'deluxe', 'superior', 'standard', 'executive', 'junior', 'penthouse', 'studio', 'family', 'president', 'bungalow', 'chalet', 'phòng', 'căn hộ'];

    for (const text of cardTexts) {
      const lines = text.split('\n').map(l => l.trim()).filter(l => l.length > 3);
      for (const line of lines) {
        const lower = line.toLowerCase();
        let matched = false;
        for (const kw of roomKeywords) {
          if (lower.includes(kw)) { matched = true; break; }
        }
        if (matched && !seen.has(lower)) {
          seen.add(lower);
          parsed.push(line);
        }
      }
    }

    if (parsed.length > 0) {
      console.log(`    \u2714 Tìm thấy ${parsed.length} phòng từ DOM`);
      return { hotel_name: pageHotelName, rooms: parsed, source: 'dom' };
    }
  }

  // Strategy 3: Full text extraction with pattern matching
  const textRooms = await extractFromPageText(page);
  if (textRooms.length > 0) {
    const roomNames = textRooms.map(r => r.roomName);
    console.log(`    \u2714 Tìm thấy ${roomNames.length} phòng từ text`);
    return { hotel_name: pageHotelName, rooms: roomNames, source: 'text' };
  }

  return null;
}

// ─── Database Save ────────────────────────────────────────

async function saveRoomsToDb(conn, hotelId, basePrice, scraped) {
  let finalRooms = [];

  if (scraped && scraped.rooms && scraped.rooms.length > 0) {
    // Clean room names
    const cleaned = [];
    const seen = new Set();
    for (const r of scraped.rooms) {
      let name = typeof r === 'string' ? r : (r.roomName || '');
      name = name.replace(/^[\d\s.]+/, '').trim();
      if (!name || name.length < 4) continue;
      const lower = name.toLowerCase();
      if (seen.has(lower)) continue;
      seen.add(lower);
      cleaned.push(name);
    }

    finalRooms = cleaned.slice(0, 6);
    const shuffledImages = shuffle([...FALLBACK_IMAGES]);
    let imgIdx = 0;

    for (let i = 0; i < finalRooms.length; i++) {
      const rPrice = Math.round(basePrice * (1.0 + i * 0.35));
      const bedType = detectBedType(finalRooms[i]);
      const capacity = detectCapacity(finalRooms[i]);
      const imageUrl = `${shuffledImages[imgIdx % shuffledImages.length]}&seed=room_${hotelId}_${i}`;
      imgIdx++;

      const [ex] = await conn.execute(
        'SELECT id FROM rooms WHERE hotel_id = ? AND name = ?', [hotelId, finalRooms[i]]
      );
      if (ex.length === 0) {
        await conn.execute(
          'INSERT INTO rooms (hotel_id, name, price, capacity, bed_type, image_url) VALUES (?, ?, ?, ?, ?, ?)',
          [hotelId, finalRooms[i], rPrice, capacity, bedType, imageUrl]
        );
      }
      console.log(`    \u2705 ${finalRooms[i]} - $${rPrice} (${bedType}, ${capacity} kh\u00e1ch)`);
    }
    console.log(`  \u{d83d}\u{dcca} Đã thêm ${finalRooms.length} phòng từ Agoda`);
  }

  if (finalRooms.length === 0) {
    // Use fallback rooms
    const shuffledImages = shuffle([...FALLBACK_IMAGES]);
    let imgIdx = 0;
    for (let i = 0; i < FALLBACK_ROOMS.length; i++) {
      const fb = FALLBACK_ROOMS[i];
      const rPrice = Math.round(basePrice * fb.priceMul);
      const imageUrl = `${shuffledImages[imgIdx % shuffledImages.length]}&seed=room_${hotelId}_${i}`;
      imgIdx++;
      finalRooms.push(fb.name);

      const [ex] = await conn.execute(
        'SELECT id FROM rooms WHERE hotel_id = ? AND name = ?', [hotelId, fb.name]
      );
      if (ex.length === 0) {
        await conn.execute(
          'INSERT INTO rooms (hotel_id, name, price, capacity, bed_type, image_url) VALUES (?, ?, ?, ?, ?, ?)',
          [hotelId, fb.name, rPrice, fb.capacity, fb.bed, imageUrl]
        );
      }
      console.log(`    \u2705 (fallback) ${fb.name} - $${rPrice}`);
    }
    console.log(`  \u26a0 Dùng fallback do không scrape được từ Agoda`);
  }

  await conn.execute('UPDATE hotels SET room_count = ? WHERE id = ?', [finalRooms.length, hotelId]);
  console.log(`  \u{d83d}\u{dcca} Tổng: ${finalRooms.length} phòng`);
}

// ─── Main ─────────────────────────────────────────────────

async function processHotel(conn, page, hotel) {
  console.log(`\n${'='.repeat(46)}`);
  console.log(`  \u{d83c}\u{dfe8} ${hotel.name}`);
  console.log(`  \u{d83d}\u{dccd} ${hotel.location_name || 'N/A'} | Gi\u00e1: $${hotel.price}`);

  const [existing] = await conn.execute(
    'SELECT COUNT(*) as cnt FROM rooms WHERE hotel_id = ?', [hotel.id]
  );
  if (existing[0].cnt > 0) {
    console.log(`  \u23ed Đã có ${existing[0].cnt} phòng, bỏ qua`);
    return;
  }

  const scraped = await scrapeAgodaHotel(page, hotel.name, hotel.location_name);
  const basePrice = parseFloat(hotel.price) || 80;
  await saveRoomsToDb(conn, hotel.id, basePrice, scraped);
}

async function run() {
  console.log('╔══════════════════════════════════════════════════════════════╗');
  console.log('║   AGODA ROOM CRAWLER                                       ║');
  console.log(`║   ${CHECKIN_STR} \u2192 ${CHECKOUT_STR}                                        ║`);
  console.log('╚══════════════════════════════════════════════════════════════╝\n');

  const conn = await mysql.createConnection(dbConfig);
  await ensureTables(conn);

  const [hotels] = await conn.execute(`
    SELECT h.*, l.name as location_name
    FROM hotels h
    LEFT JOIN locations l ON h.location_id = l.id
    LEFT JOIN rooms r ON h.id = r.hotel_id
    WHERE r.id IS NULL
    GROUP BY h.id
    ORDER BY h.rating DESC, h.id ASC
    LIMIT ?
  `, [MAX_HOTELS]);

  console.log(`[+] ${hotels.length} kh\u00e1ch s\u1ea1n ch\u01b0a c\u00f3 ph\u00f2ng\n`);
  if (hotels.length === 0) { await conn.end(); return; }

  console.log('[+] Kh\u1edfi \u0111\u1ed9ng tr\u00ecnh duy\u1ec7t...');
  const browser = await puppeteer.launch({
    headless: 'new',
    args: ['--no-sandbox', '--disable-setuid-sandbox', '--disable-dev-shm-usage', '--window-size=1400,900'],
  });

  const page = await browser.newPage();
  await page.setUserAgent('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.0.0 Safari/537.36');
  await page.setViewport({ width: 1400, height: 900 });
  await page.setDefaultNavigationTimeout(35000);

  let processed = 0;
  for (let i = 0; i < hotels.length; i += BATCH_SIZE) {
    const batch = hotels.slice(i, i + BATCH_SIZE);
    console.log(`\u25b8 Batch ${Math.floor(i / BATCH_SIZE) + 1}/${Math.ceil(hotels.length / BATCH_SIZE)}`);

    for (const hotel of batch) {
      try {
        await processHotel(conn, page, hotel);
        processed++;
        console.log(`  [${processed}/${hotels.length}] OK`);
      } catch (e) {
        console.log(`  \u2718 L\u1ed7i: ${e.message}`);
        console.error(e);
      }
      await sleep(2000 + Math.random() * 3000);
    }
  }

  await browser.close();
  await conn.end();
  console.log(`\nHo\u00e0n t\u1ea5t! ${processed}/${hotels.length} kh\u00e1ch s\u1ea1n`);
}

run().catch(err => { console.error('FATAL:', err); process.exit(1); });
