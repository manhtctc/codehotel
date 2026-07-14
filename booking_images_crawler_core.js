const puppeteer = require('puppeteer');
const mysql = require('mysql2/promise');
const fs = require('fs');
const path = require('path');

const dbConfig = { host: 'localhost', user: 'root', password: '', database: 'stayease_db' };

const DELAY_MS = parseInt(process.env.DELAY_MS || '2000', 10);
const MIN_MATCH_SCORE = 50;

const STOP_WORDS = new Set([
  'hotel', 'resort', 'spa', 'the', 'and', 'ha', 'long', 'ho', 'chi', 'minh',
  'viet', 'nam', 'vn', 'city', 'bay', 'beach', 'view', 'international', 'center', 'central',
  'guest', 'house', 'villas', 'villa', 'hotel', 'resort', 'hôtel', 'luxury', 'boutique',
]);

const LOCATION_ALIASES = {
  'hạ long': 'halong',
  'vịnh hạ long': 'halong',
  'ha long': 'halong',
  'halong': 'halong',
  'phú quốc': 'phuquoc',
  'phu quoc': 'phuquoc',
  'đà nẵng': 'danang',
  'da nang': 'danang',
  'sapa': 'sapa',
  'sa pa': 'sapa',
  'hà nội': 'hanoi',
  'ha noi': 'hanoi',
  'nha trang': 'nhatrang',
  'hội an': 'hoian',
  'hoi an': 'hoian',
  'đà lạt': 'dalat',
  'da lat': 'dalat',
  'quy nhơn': 'quynhon',
  'quy nhon': 'quynhon',
  'huế': 'hue',
  'hồ chí minh': 'hochiminh',
  'hcmc': 'hochiminh',
  'saigon': 'hochiminh',
  'sài gòn': 'hochiminh',
  'vũng tàu': 'vungtau',
  'vung tau': 'vungtau',
  'côn đảo': 'condao',
  'con dao': 'condao',
  'ninh bình': 'ninhbinh',
  'ninh binh': 'ninhbinh',
  'mui ne': 'muine',
  'mũi né': 'muine',
};

function findChrome() {
  const candidates = [
    process.env.CHROME_PATH,
    'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
    'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
    process.env.LOCALAPPDATA && path.join(process.env.LOCALAPPDATA, 'Google', 'Chrome', 'Application', 'chrome.exe'),
    '/usr/bin/google-chrome',
    '/usr/bin/chromium-browser',
  ].filter(Boolean);

  for (const p of candidates) {
    if (fs.existsSync(p)) return p;
  }
  return null;
}

async function launchBrowser() {
  const chromePath = findChrome();
  const options = {
    headless: 'new',
    args: [
      '--no-sandbox', '--disable-setuid-sandbox',
      '--window-size=1920,1080',
      '--disable-blink-features=AutomationControlled',
      '--disable-web-security',
    ],
  };
  if (chromePath) {
    options.executablePath = chromePath;
    console.log(`[+] Dùng Chrome hệ thống: ${chromePath}`);
  }
  return puppeteer.launch(options);
}

function sleep(ms) {
  return new Promise((r) => setTimeout(r, ms));
}

function normalizeName(s) {
  return (s || '')
    .toLowerCase()
    .replace(/[đ]/g, 'd')
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .replace(/[^a-z0-9\s]/g, ' ')
    .replace(/\s+/g, ' ')
    .trim();
}

function significantWords(name) {
  return normalizeName(name)
    .split(' ')
    .filter((w) => w.length > 2 && !STOP_WORDS.has(w));
}

function levenshteinDistance(a, b) {
  const m = a.length, n = b.length;
  const dp = Array.from({ length: m + 1 }, () => Array(n + 1).fill(0));
  for (let i = 0; i <= m; i++) dp[i][0] = i;
  for (let j = 0; j <= n; j++) dp[0][j] = j;
  for (let i = 1; i <= m; i++) {
    for (let j = 1; j <= n; j++) {
      dp[i][j] = a[i - 1] === b[j - 1] ? dp[i - 1][j - 1] : 1 + Math.min(dp[i - 1][j], dp[i][j - 1], dp[i - 1][j - 1]);
    }
  }
  return dp[m][n];
}

function nameScore(a, b) {
  const na = normalizeName(a);
  const nb = normalizeName(b);
  if (!na || !nb) return 0;
  if (na === nb) return 100;

  const levDist = levenshteinDistance(na, nb);
  const maxLen = Math.max(na.length, nb.length);
  const levScore = maxLen > 0 ? Math.round((1 - levDist / maxLen) * 100) : 0;
  if (levScore >= 90) return Math.min(levScore, 98);

  if (na.includes(nb) || nb.includes(na)) return 90;

  const impA = significantWords(a);
  const impB = significantWords(b);
  if (impA.length === 0 || impB.length === 0) return 0;

  const setB = new Set(impB);
  const impOverlap = impA.filter((w) => setB.has(w)).length;
  const ratioA = impOverlap / impA.length;
  const ratioB = impOverlap / impB.length;

  if (impOverlap >= 2 && ratioA >= 0.6 && ratioB >= 0.5) return 70 + Math.min(impOverlap * 5, 25);
  if (impOverlap >= 1 && ratioA === 1 && impA.length <= 2) return 62;

  const overlapScore = Math.round((impOverlap / Math.max(impA.length, impB.length)) * 45);

  return Math.max(levScore, overlapScore);
}

function toHighRes(url) {
  if (!url || typeof url !== 'string') return '';
  return url
    .replace(/\/square\d+/g, '/max1280x900')
    .replace(/\/max\d+x\d+/g, '/max1280x900')
    .replace(/\/250x250/g, '/max1280x900')
    .replace(/w=\d+/g, 'w=1280')
    .replace(/h=\d+/g, 'h=900');
}

function imageKey(url) {
  if (!url) return '';
  const m = url.match(/\/hotel\/(\d+)\/(\d+)/);
  if (m) return `${m[1]}_${m[2]}`;
  return url.split('?')[0].replace(/max\d+x\d+/g, 'IMG');
}

function isPlaceholderImage(url) {
  if (!url) return true;
  return (
    url.includes('unsplash.com') ||
    url.includes('placeholder') ||
    url.includes('via.placeholder')
  );
}

function getCheckinCheckout() {
  const checkin = new Date();
  checkin.setDate(checkin.getDate() + 14);
  const checkout = new Date(checkin);
  checkout.setDate(checkout.getDate() + 1);
  const fmt = (d) => d.toISOString().slice(0, 10);
  return { checkin: fmt(checkin), checkout: fmt(checkout) };
}

async function setupDatabase(conn) {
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

  await conn.execute(`
    CREATE TABLE IF NOT EXISTS hotel_images (
      id INT AUTO_INCREMENT PRIMARY KEY,
      hotel_id INT NOT NULL,
      image_url VARCHAR(500) NOT NULL,
      sort_order INT DEFAULT 0,
      image_type VARCHAR(20) DEFAULT 'gallery',
      UNIQUE KEY uq_hotel_image (hotel_id, image_url(255)),
      FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE CASCADE
    )
  `);

  try {
    await conn.execute('ALTER TABLE hotels ADD COLUMN booking_url VARCHAR(500) NULL');
  } catch (_) {}
}

const FAILED_HOTELS_SQL = `
  SELECT h.id, h.name, h.price, h.booking_url, l.name AS location_name,
         COALESCE(hi.img_count, 0) AS gallery_count,
         COALESCE(rm.room_count, 0) AS room_count,
         COALESCE(rm.bad_room_count, 0) AS bad_room_count
  FROM hotels h
  JOIN locations l ON h.location_id = l.id
  LEFT JOIN (
    SELECT hotel_id, COUNT(*) AS img_count
    FROM hotel_images
    GROUP BY hotel_id
  ) hi ON hi.hotel_id = h.id
  LEFT JOIN (
    SELECT hotel_id,
           COUNT(*) AS room_count,
           SUM(CASE WHEN image_url IS NULL OR image_url = '' OR image_url LIKE '%unsplash.com%' THEN 1 ELSE 0 END) AS bad_room_count
    FROM rooms
    GROUP BY hotel_id
  ) rm ON rm.hotel_id = h.id
  WHERE COALESCE(hi.img_count, 0) = 0
     OR h.image_url IS NULL OR h.image_url = ''
     OR h.image_url LIKE '%unsplash.com%'
     OR COALESCE(rm.bad_room_count, 0) > 0
  ORDER BY h.id
`;

const ALL_HOTELS_SQL = `
  SELECT h.id, h.name, h.price, h.booking_url, l.name AS location_name
  FROM hotels h
  JOIN locations l ON h.location_id = l.id
  ORDER BY h.id
`;

async function getCrawlStats(conn) {
  const [[totals]] = await conn.execute(`
    SELECT
      (SELECT COUNT(*) FROM hotels) AS total_hotels,
      (SELECT COUNT(DISTINCT hotel_id) FROM hotel_images) AS hotels_with_gallery,
      (SELECT COUNT(*) FROM hotel_images) AS total_gallery_images,
      (SELECT COUNT(DISTINCT hotel_id) FROM rooms) AS hotels_with_rooms
  `);

  const [failed] = await conn.execute(FAILED_HOTELS_SQL);
  return {
    totalHotels: totals.total_hotels,
    hotelsWithGallery: totals.hotels_with_gallery,
    totalGalleryImages: totals.total_gallery_images,
    hotelsWithRooms: totals.hotels_with_rooms,
    failedCount: failed.length,
    failedHotels: failed,
  };
}

async function dismissPopups(page) {
  const selectors = [
    '#onetrust-accept-btn-handler',
    'button[id*="accept"]',
    '[aria-label*="Chấp nhận"]',
    '[aria-label*="Accept"]',
    '[data-testid="consent-accept"]',
    '.cookie-warning__accept',
    'button:has-text("I Accept")',
    'button:has-text("Accept")',
    'button:has-text("Agree")',
    'button:has-text("Chấp nhận")',
    '[data-modal-close]',
    '.modal-mask-closeBtn',
    'button[class*="close"]',
    'span[class*="close"]',
    '[aria-label="Dismiss sign-in info."]',
    '[aria-label="Close"]',
    'button[aria-label*="close"]',
    'button[aria-label*="dismiss"]',
  ];
  for (const sel of selectors) {
    try {
      const btn = await page.$(sel);
      if (btn) {
        await btn.click();
        await sleep(500);
      }
    } catch (_) {}
  }
}

function extractHotelSlug(url) {
  try {
    const m = new URL(url).pathname.match(/\/hotel\/[^/]+\/([^/.]+)/);
    return m ? m[1] : '';
  } catch (_) {
    return '';
  }
}

function buildSearchQuery(hotelName, locationName) {
  const normName = normalizeName(hotelName);
  const sig = significantWords(hotelName);
  const locAlias = LOCATION_ALIASES[normalizeName(locationName)] || normalizeName(locationName);

  const queries = [];

  queries.push(hotelName);

  if (locationName) {
    queries.push(`${hotelName}, ${locationName}`);
    queries.push(`${hotelName} ${locAlias}`);
  }

  if (sig.length >= 2) {
    queries.push(sig.slice(0, 4).join(' '));
    if (locationName) queries.push(`${sig.slice(0, 3).join(' ')} ${locAlias}`);
  }

  const [first, ...rest] = sig;
  if (first && rest.length > 0) {
    queries.push(`${first} ${rest.slice(0, 2).join(' ')}`);
    if (locationName) queries.push(`${first} ${locAlias}`);
  }

  if (locationName) {
    queries.push(`${locAlias} ${first || ''}`.trim());
    queries.push(`${locationName} ${first || ''}`.trim());
  }

  return queries.filter((q, i, arr) => q && arr.indexOf(q) === i);
}

async function findAndOpenProperty(page, hotelName, locationName) {
  const queries = buildSearchQuery(hotelName, locationName);

  for (const query of queries) {
    const searchUrl = `https://www.booking.com/searchresults.vi.html?ss=${encodeURIComponent(query)}`;
    console.log(`  🔍 Searching: "${query}"`);

    await page.goto(searchUrl, { waitUntil: 'domcontentloaded', timeout: 45000 });
    await dismissPopups(page);
    await page.waitForSelector('[data-testid="property-card"]', { timeout: 12000 }).catch(() => null);

    const cards = await page.evaluate(() => {
      return Array.from(document.querySelectorAll('[data-testid="property-card"]'))
        .slice(0, 25)
        .map((card, index) => {
          const titleEl = card.querySelector('[data-testid="title"]');
          const linkEl = card.querySelector('a[data-testid="title-link"]');
          return {
            index,
            name: titleEl ? titleEl.innerText.trim() : '',
            link: linkEl ? linkEl.href : null,
          };
        });
    });

    if (cards.length === 0) continue;

    let best = { index: -1, matchedName: '', score: 0, link: null, slug: '' };
    for (const item of cards) {
      if (!item.link) continue;
      const score = nameScore(hotelName, item.name);
      if (score > best.score) {
        best = { index: item.index, matchedName: item.name, score, link: item.link, slug: extractHotelSlug(item.link) };
      }
    }

    if (best.score < MIN_MATCH_SCORE) {
      console.log(`    ⚡ Best match: "${best.matchedName}" score=${best.score} (below threshold ${MIN_MATCH_SCORE})`);
      continue;
    }

    console.log(`    ✓ Matched: "${best.matchedName}" (score=${best.score}) → ${best.link}`);

    try {
      await page.goto(best.link, { waitUntil: 'domcontentloaded', timeout: 30000 });
      await dismissPopups(page);
      await sleep(1500);
      return { ...best, opened: true };
    } catch (e) {
      console.log(`    ⚠ Goto warning: ${e.message}`);
      await dismissPopups(page);
      await sleep(1500);
      return { ...best, opened: true };
    }
  }

  return { index: -1, matchedName: '', score: 0, link: null, slug: '', opened: false };
}

function getLocationKeywordsNorm(loc) {
  if (!loc) return [];
  const alias = LOCATION_ALIASES[normalizeName(loc)];
  if (alias) return [alias];
  return normalizeName(loc)
    .split(' ')
    .filter(w => w.length > 1);
}

async function verifyPropertyPage(page, hotelName, searchMatchName, locationName) {
  await page
    .waitForSelector('[data-testid="hp-hotel-name"], h2.pp-header__title, #hp_hotel_name, h1, h2', { timeout: 12000 })
    .catch(() => null);

  const pageData = await page.evaluate(() => {
    const selectors = ['[data-testid="hp-hotel-name"]', 'h2.pp-header__title', '#hp_hotel_name', '.hp__hotel-title', 'h1', 'h2'];
    let pageName = '';
    for (const sel of selectors) {
      const el = document.querySelector(sel);
      if (el && el.innerText.trim()) {
        pageName = el.innerText.trim();
        break;
      }
    }
    if (!pageName) pageName = document.title.replace(/\s*[-|].*$/, '').trim();

    const addressSelectors = [
      'span.hp_address_subtitle', '[data-node-tt-id="location-pin"]',
      '.hp-sidebar-address-line', '.address', '#hp_address_card_wrapper',
      '[data-testid="property-address"]',
    ];
    let address = '';
    for (const sel of addressSelectors) {
      const el = document.querySelector(sel);
      if (el && el.innerText.trim()) {
        address = el.innerText.trim();
        break;
      }
    }

    const districtSelectors = ['.hp_address_neighborhoods', '.hp_address_around', '[data-testid="neighborhood-name"]'];
    let district = '';
    for (const sel of districtSelectors) {
      const el = document.querySelector(sel);
      if (el && el.innerText.trim()) {
        district = el.innerText.trim();
        break;
      }
    }

    return { pageName, address, district };
  });

  const { pageName, address, district } = pageData;
  if (!pageName) return { ok: false, pageName: '', score: 0 };

  const originalScore = nameScore(hotelName, pageName);
  const matchScore = searchMatchName ? nameScore(searchMatchName, pageName) : 0;
  const score = Math.max(originalScore, matchScore);

  if (originalScore < MIN_MATCH_SCORE && matchScore >= MIN_MATCH_SCORE) {
    return { ok: false, pageName, score: originalScore, reason: 'search_matched_wrong_hotel' };
  }
  if (score < MIN_MATCH_SCORE) {
    return { ok: false, pageName, score, reason: `name_score_too_low` };
  }

  if (locationName) {
    const locKeywords = getLocationKeywordsNorm(locationName);
    if (locKeywords.length > 0) {
      const fullText = (pageName + ' ' + address + ' ' + district)
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '');
      const missingKeyword = locKeywords.find(kw => !fullText.includes(kw));
      if (missingKeyword) {
        console.log(`    ⚠ Location hint: "${locationName}" → missing keyword "${missingKeyword}" in address "${address}"`);
      }
    }
  }

  return { ok: true, pageName, score };
}

async function scrapePageImages(page) {
  return page.evaluate(() => {
    const urls = new Set();
    const add = (raw) => {
      if (!raw || typeof raw !== 'string') return;
      if (!raw.includes('bstatic.com') && !raw.includes('booking.com')) return;
      urls.add(raw.split('?')[0]);
    };

    document.querySelectorAll('img').forEach((img) => {
      add(img.src);
      add(img.getAttribute('data-src'));
      add(img.getAttribute('data-lazy'));
      add(img.getAttribute('data-srcset') || img.getAttribute('srcset'));
      const srcset = img.getAttribute('srcset');
      if (srcset) srcset.split(',').forEach((p) => add(p.trim().split(' ')[0]));
    });

    document.querySelectorAll('source[srcset]').forEach((s) => {
      s.getAttribute('srcset').split(',').forEach((p) => add(p.trim().split(' ')[0]));
    });

    document.querySelectorAll('[style*="background-image"]').forEach((el) => {
      const m = el.getAttribute('style').match(/url\(['"]?(https?:\/\/[^'")\s]+)['"]?\)/);
      if (m) add(m[1]);
    });

    document.querySelectorAll('script[type="application/ld+json"]').forEach((script) => {
      try {
        const data = JSON.parse(script.textContent);
        const extractImages = (obj) => {
          if (!obj || typeof obj !== 'object') return;
          if (Array.isArray(obj)) { obj.forEach(extractImages); return; }
          if (obj.image) {
            if (typeof obj.image === 'string') add(obj.image);
            else if (Array.isArray(obj.image)) obj.image.forEach(i => typeof i === 'string' && add(i));
          }
          if (obj.photo) {
            if (typeof obj.photo === 'string') add(obj.photo);
            else if (Array.isArray(obj.photo)) obj.photo.forEach(p => typeof p === 'string' && add(p));
          }
          if (obj.url && typeof obj.url === 'string' && obj.url.includes('bstatic.com')) add(obj.url);
          Object.values(obj).forEach(extractImages);
        };
        extractImages(data);
      } catch (_) {}
    });

    document.querySelectorAll('script').forEach((script) => {
      const re = /https?:\/\/cf\.bstatic\.com\/xdata\/images\/hotel\/[^"'\s\\]+/g;
      let m;
      while ((m = re.exec(script.textContent || '')) !== null) add(m[0]);
    });

    return [...urls];
  });
}

async function openGallery(page) {
  const gallerySelectors = [
    '[data-testid="gallery-modal-link"]',
    'a[href*="hotel-photos"]',
    'button[data-testid="property-photos"]',
    '[data-testid="photo-viewer"]',
    'button[class*="photo"]',
    'a[class*="photo"]',
    '[data-testid="image-gallery"]',
    '.bh-photo-grid',
    '[data-bui-component="PhotoGallery"]',
    'a[href*="photos"]',
  ];

  for (const sel of gallerySelectors) {
    try {
      const el = await page.$(sel);
      if (el) {
        await el.click();
        await sleep(2000);
        return true;
      }
    } catch (_) {}
  }

  return false;
}

async function scrapeRooms(page) {
  return page.evaluate(() => {
    const results = [];
    const seen = new Set();
    const rows = document.querySelectorAll('#hprt-table tbody tr, .hprt-table tbody tr, tr[data-block-id], [data-testid="room-card"]');

    rows.forEach((row) => {
      const nameEl = row.querySelector('.hprt-roomtype-link, .hprt-roomtype-icon-link, [data-testid="room-type-name"], .room-name');
      if (!nameEl) return;
      const name = nameEl.innerText.trim().replace(/\s+/g, ' ');
      if (!name || seen.has(name)) return;
      seen.add(name);

      const imgEl = row.querySelector('.hprt-roomtype-icon-link img, .hprt-roomtype-photo img, .room-image-container img, img[src*="bstatic"]');
      const priceEl = row.querySelector('.bui-price-display__value, .prco-valign-middle-helper-box, [data-testid="price-and-discounted-price"]');
      const bedEl = row.querySelector('.hprt-roomtype-bed');
      results.push({
        name,
        imgStr: imgEl ? (imgEl.src || imgEl.getAttribute('data-src')) : null,
        priceStr: priceEl ? priceEl.innerText.trim() : null,
        bedText: bedEl ? bedEl.innerText.trim() : null,
      });
    });

    if (results.length === 0) {
      document.querySelectorAll('.hprt-roomtype-link, [data-testid="room-type-name"]').forEach((n) => {
        const name = n.innerText.trim();
        if (name && !seen.has(name)) {
          seen.add(name);
          results.push({ name, imgStr: null, priceStr: null, bedText: null });
        }
      });
    }

    return results;
  });
}

async function saveHotelImages(conn, hotelId, imageUrls) {
  await conn.execute('DELETE FROM hotel_images WHERE hotel_id = ?', [hotelId]);
  let order = 0;
  const used = new Set();

  const sorted = [...imageUrls].sort((a, b) => {
    const aIsGallery = a.includes('/xdata/images/hotel/') ? 0 : 1;
    const bIsGallery = b.includes('/xdata/images/hotel/') ? 0 : 1;
    return aIsGallery - bIsGallery;
  });

  for (const raw of sorted) {
    const url = toHighRes(raw);
    const key = imageKey(url);
    if (!url || used.has(key)) continue;
    used.add(key);
    await conn.execute(
      'INSERT INTO hotel_images (hotel_id, image_url, sort_order, image_type) VALUES (?, ?, ?, ?)',
      [hotelId, url, order++, 'gallery']
    );
  }

  return order;
}

async function upsertRooms(conn, hotelId, roomsData, galleryUrls, basePrice) {
  const usedImageKeys = new Set();
  let galleryIndex = 0;
  let priceMultiplier = 1.0;
  let roomCount = 0;

  const pickGalleryImage = () => {
    while (galleryIndex < galleryUrls.length) {
      const url = toHighRes(galleryUrls[galleryIndex++]);
      const key = imageKey(url);
      if (!usedImageKeys.has(key)) {
        usedImageKeys.add(key);
        return url;
      }
    }
    return null;
  };

  for (const rData of roomsData) {
    let rImg = rData.imgStr ? toHighRes(rData.imgStr) : null;
    if (rImg) {
      const key = imageKey(rImg);
      if (usedImageKeys.has(key)) rImg = pickGalleryImage();
      else usedImageKeys.add(key);
    } else {
      rImg = pickGalleryImage();
    }

    let rPrice = basePrice * priceMultiplier;
    if (rData.priceStr) {
      const priceNum = parseFloat(rData.priceStr.replace(/[^0-9]/g, ''));
      if (priceNum > 0) rPrice = Math.round(priceNum / 24000);
    }

    const rNameLower = rData.name.toLowerCase();
    let bedType = '2 Giường đơn';

    if (rData.bedText) {
      const bt = rData.bedText.toLowerCase();
      if (bt.includes('king') || bt.includes('queen')) bedType = '1 Giường đôi cực lớn';
      else if (bt.includes('double')) bedType = '1 Giường đôi';
      else if (bt.includes('single') || bt.includes('twin')) bedType = '2 Giường đơn';
      else if (bt.includes('bunk')) bedType = 'Giường tầng';
    }

    if (rNameLower.includes('đôi') || rNameLower.includes('double') || rNameLower.includes('king')) bedType = '1 Giường đôi cực lớn';
    if (rNameLower.includes('suite')) bedType = '1 Giường đôi cực lớn';

    let cap = 2;
    if (rNameLower.includes('gia đình') || rNameLower.includes('family')) {
      cap = 4;
      if (!bedType.includes('đôi')) bedType = '2 Giường đôi';
    } else if (rNameLower.includes('suite')) cap = 3;
    else if (rNameLower.includes('dorm') || rNameLower.includes('ký túc')) cap = 6;

    const [existing] = await conn.execute('SELECT id FROM rooms WHERE hotel_id = ? AND name = ?', [hotelId, rData.name]);
    if (existing.length > 0) {
      await conn.execute('UPDATE rooms SET price = ?, capacity = ?, bed_type = ?, image_url = ? WHERE id = ?', [
        rPrice, cap, bedType, rImg, existing[0].id,
      ]);
    } else {
      await conn.execute(
        'INSERT INTO rooms (hotel_id, name, price, capacity, bed_type, image_url) VALUES (?, ?, ?, ?, ?, ?)',
        [hotelId, rData.name, rPrice, cap, bedType, rImg]
      );
    }

    roomCount++;
    priceMultiplier += 0.3;
  }

  return roomCount;
}

async function crawlOneHotel(conn, page, hotel) {
  let match;

  if (hotel.booking_url && hotel.booking_url.includes('booking.com')) {
    console.log(`  🔗 Dùng booking_url có sẵn: ${hotel.booking_url}`);
    try {
      await page.goto(hotel.booking_url, { waitUntil: 'domcontentloaded', timeout: 30000 });
      await dismissPopups(page);
      await sleep(1500);

      const pageName = await page.evaluate(() => {
        const sel = ['[data-testid="hp-hotel-name"]', 'h2.pp-header__title', '#hp_hotel_name', '.hp__hotel-title', 'h1', 'h2'];
        for (const s of sel) { const el = document.querySelector(s); if (el && el.innerText.trim()) return el.innerText.trim(); }
        return document.title.replace(/\s*[-|].*$/, '').trim();
      });

      const score = nameScore(hotel.name, pageName);
      console.log(`    Page: "${pageName}" → score=${score}`);
      if (score >= MIN_MATCH_SCORE) {
        match = { opened: true, matchedName: pageName, score, link: hotel.booking_url, slug: extractHotelSlug(hotel.booking_url) };
      } else {
        console.log(`    ⚠ booking_url page name mismatch (score=${score}), sẽ search lại...`);
        await conn.execute('UPDATE hotels SET booking_url = NULL WHERE id = ?', [hotel.id]);
      }
    } catch (e) {
      console.log(`    ⚠ booking_url failed: ${e.message}, sẽ search lại...`);
      await conn.execute('UPDATE hotels SET booking_url = NULL WHERE id = ?', [hotel.id]);
    }
  }

  if (!match) {
    match = await findAndOpenProperty(page, hotel.name, hotel.location_name);
    if (!match.opened || !match.link) {
      return { ok: false, reason: 'not_found' };
    }

    const currentSlug = extractHotelSlug(page.url());
    if (match.slug && currentSlug && match.slug !== currentSlug) {
      await conn.execute('UPDATE hotels SET booking_url = NULL WHERE id = ?', [hotel.id]);
      return { ok: false, reason: 'redirect_mismatch', detail: currentSlug };
    }
  }

  const verified = await verifyPropertyPage(page, hotel.name, match.matchedName, hotel.location_name);
  if (!verified.ok) {
    await conn.execute('UPDATE hotels SET booking_url = NULL WHERE id = ?', [hotel.id]);
    return { ok: false, reason: verified.reason || 'name_mismatch', detail: verified.detail || verified.pageName, score: verified.score };
  }

  console.log('  🔄 Đang tải trang với ngày checkin/checkout...');
  const { checkin, checkout } = getCheckinCheckout();
  const detailUrl = new URL(page.url());
  detailUrl.searchParams.set('checkin', checkin);
  detailUrl.searchParams.set('checkout', checkout);
  detailUrl.searchParams.set('group_adults', '2');
  detailUrl.searchParams.set('no_rooms', '1');
  if (detailUrl.toString() !== page.url()) {
    try {
      await page.goto(detailUrl.toString(), { waitUntil: 'domcontentloaded', timeout: 30000 });
      await dismissPopups(page);
      await sleep(1500);
    } catch (e) {
      console.log(`  ⚠ Navigation warning: ${e.message}`);
    }
  }

  console.log('  🔍 Đang mở gallery ảnh...');
  const galleryOpened = await openGallery(page);
  if (galleryOpened) console.log('  ✓ Gallery đã mở');
  else console.log('  ℹ Không mở được gallery, scrape từ trang hiện tại');

  let rawImages = await scrapePageImages(page);

  rawImages = rawImages
    .map(toHighRes)
    .filter((u) => u.includes('/xdata/images/hotel/'))
    .filter((u, idx, arr) => arr.findIndex((x) => imageKey(x) === imageKey(u)) === idx);

  if (rawImages.length === 0) {
    return { ok: false, reason: 'no_images' };
  }

  const roomsData = await scrapeRooms(page);
  const finalRooms =
    roomsData.length > 0
      ? roomsData
      : [
          { name: 'Phòng Tiêu Chuẩn', imgStr: null, priceStr: null, bedText: null },
          { name: 'Phòng Superior', imgStr: null, priceStr: null, bedText: null },
          { name: 'Phòng Deluxe', imgStr: null, priceStr: null, bedText: null },
        ];

  const basePrice = parseFloat(hotel.price) || 80;
  const savedImages = await saveHotelImages(conn, hotel.id, rawImages);

  await conn.execute('UPDATE hotels SET image_url = ?, booking_url = ? WHERE id = ?', [
    toHighRes(rawImages[0]),
    match.link.split('?')[0],
    hotel.id,
  ]);

  const roomCount = await upsertRooms(conn, hotel.id, finalRooms, rawImages, basePrice);

  return {
    ok: true,
    matchedName: match.matchedName,
    verifiedName: verified.pageName,
    savedImages,
    roomCount,
    galleryOpened,
  };
}

async function runCrawler({ retryOnly = false, maxHotels = 0, title = 'FULL IMAGE CRAWLER' } = {}) {
  console.log('╔══════════════════════════════════════════════════════════╗');
  console.log(`║ 📸 ${title.padEnd(52)}║`);
  console.log('╚══════════════════════════════════════════════════════════╝\n');

  const conn = await mysql.createConnection(dbConfig);
  await setupDatabase(conn);

  const stats = await getCrawlStats(conn);
  console.log(`[i] Tổng KS: ${stats.totalHotels} | Đã có gallery: ${stats.hotelsWithGallery} | Cần retry: ${stats.failedCount}\n`);

  if (retryOnly && stats.failedCount === 0) {
    console.log('✅ Tất cả khách sạn đã có ảnh Booking — không cần retry.\n');
    await conn.end();
    return { successCount: 0, totalImages: 0, totalRooms: 0, stillFailed: 0 };
  }

  const [hotels] = await conn.execute(retryOnly ? FAILED_HOTELS_SQL : ALL_HOTELS_SQL);
  const targetHotels = maxHotels > 0 ? hotels.slice(0, maxHotels) : hotels;

  console.log(`[+] Sẽ xử lý ${targetHotels.length} khách sạn${retryOnly ? ' (chỉ KS thiếu/sai ảnh)' : ''}\n`);

  const browser = await launchBrowser();
  const page = await browser.newPage();
  await page.setUserAgent('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36');
  await page.setViewport({ width: 1920, height: 1080 });
  await page.setExtraHTTPHeaders({ 'Accept-Language': 'vi-VN,vi;q=0.9,en-US;q=0.8,en;q=0.7' });

  let successCount = 0;
  let totalImages = 0;
  let totalRooms = 0;
  const failures = [];

  for (let i = 0; i < targetHotels.length; i++) {
    const hotel = targetHotels[i];
    const reasonTag = retryOnly && hotel.gallery_count !== undefined
      ? ` | gallery:${hotel.gallery_count} | phòng lỗi:${hotel.bad_room_count || 0}`
      : '';

    console.log(`\n[${i + 1}/${targetHotels.length}] 🏨 ${hotel.name} (${hotel.location_name})${reasonTag}`);

    try {
      const result = await crawlOneHotel(conn, page, hotel);

      if (!result.ok) {
        const msg = {
          not_found: 'Không tìm thấy trên Booking.com',
          redirect_mismatch: `URL redirect sai (${result.detail})`,
          name_mismatch: `Tên không khớp: "${result.detail}" (score: ${result.score})`,
          search_matched_wrong_hotel: `Search match sai KS: "${result.detail}" (score: ${result.score})`,
          no_images: 'Không trích xuất được ảnh gallery',
        }[result.reason] || result.reason;

        console.log(`  ⚠ ${msg}`);
        failures.push({ id: hotel.id, name: hotel.name, reason: result.reason });
        await sleep(DELAY_MS);
        continue;
      }

      console.log(`  → "${result.matchedName}"`);
      console.log(`  ✓ Xác nhận: "${result.verifiedName}"`);
      console.log(`  ✔ ${result.savedImages} ảnh gallery | ${result.roomCount} phòng`);

      successCount++;
      totalImages += result.savedImages;
      totalRooms += result.roomCount;
    } catch (err) {
      console.log(`  ✘ Lỗi: ${err.message}`);
      failures.push({ id: hotel.id, name: hotel.name, reason: 'error', detail: err.message });
    }

    await sleep(DELAY_MS);
  }

  await browser.close();

  const afterStats = await getCrawlStats(conn);
  await conn.end();

  console.log('\n╔══════════════════════════════════════════════════════════╗');
  console.log(`║ ✅ Thành công: ${successCount} KS | ${totalImages} ảnh | ${totalRooms} phòng`.padEnd(59) + '║');
  console.log(`║ ⚠ Còn thiếu/sai ảnh: ${afterStats.failedCount} khách sạn`.padEnd(59) + '║');
  console.log('╚══════════════════════════════════════════════════════════╝\n');

  if (failures.length > 0) {
    console.log('Danh sách lỗi lần này:');
    failures.slice(0, 15).forEach((f) => console.log(`  - [${f.id}] ${f.name}: ${f.reason}`));
    if (failures.length > 15) console.log(`  ... và ${failures.length - 15} KS khác`);
    console.log('\nChạy lại: npm run crawl:images:retry\n');
  }

  return { successCount, totalImages, totalRooms, stillFailed: afterStats.failedCount, failures };
}

module.exports = {
  runCrawler,
  getCrawlStats,
  setupDatabase,
  crawlOneHotel,
  isPlaceholderImage,
};
