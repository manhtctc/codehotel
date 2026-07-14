/**
 * StayEase V4 - Premium JavaScript
 */

document.addEventListener('DOMContentLoaded', () => {

  // ── Navbar scroll effect ──
  const navbar = document.getElementById('mainNav');
  if (navbar && navbar.classList.contains('transparent')) {
    const handleScroll = () => {
      navbar.classList.toggle('scrolled', window.scrollY > 60);
    };
    window.addEventListener('scroll', handleScroll, { passive: true });
    handleScroll();
  }

  // ── Favorite toggle ──
  document.querySelectorAll('.hotel-card-fav').forEach(btn => {
    btn.addEventListener('click', function (e) {
      e.preventDefault();
      e.stopPropagation();
      this.classList.toggle('active');
      const icon = this.querySelector('i');
      if (this.classList.contains('active')) {
        icon.classList.replace('ph', 'ph-fill');
      } else {
        icon.classList.replace('ph-fill', 'ph');
      }
    });
  });

  // ── Flatpickr init ──
  const dateEl = document.getElementById('dateRange');
  if (dateEl && typeof flatpickr !== 'undefined') {
    flatpickr(dateEl, {
      mode: 'range',
      minDate: 'today',
      dateFormat: 'd/m/Y',
      showMonths: window.innerWidth > 768 ? 2 : 1
    });
  }

  // ── Swiper init ──
  if (document.querySelector('.testimonialSwiper') && typeof Swiper !== 'undefined') {
    new Swiper('.testimonialSwiper', {
      slidesPerView: 1,
      spaceBetween: 24,
      grabCursor: true,
      pagination: { el: '.swiper-pagination', clickable: true },
      breakpoints: {
        768: { slidesPerView: 2 },
        1024: { slidesPerView: 3 }
      },
      autoplay: { delay: 5000, disableOnInteraction: false }
    });
  }

  // ── Scroll-reveal (Fade Up) ──
  const fadeEls = document.querySelectorAll('.fade-up');
  if (fadeEls.length) {
    const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add('visible');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.15 });
    fadeEls.forEach(el => observer.observe(el));
  }

  // ── Counter animation ──
  const counters = document.querySelectorAll('.stat-number');
  if (counters.length) {
    const countObserver = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          const el = entry.target;
          const target = parseInt(el.getAttribute('data-target'));
          const suffix = el.getAttribute('data-suffix') || '';
          let current = 0;
          const increment = Math.ceil(target / 60);
          const timer = setInterval(() => {
            current += increment;
            if (current >= target) {
              current = target;
              clearInterval(timer);
            }
            el.textContent = current.toLocaleString() + suffix;
          }, 25);
          countObserver.unobserve(el);
        }
      });
    }, { threshold: 0.5 });
    counters.forEach(el => countObserver.observe(el));
  }

  // ── Global image error fallback ──
  document.addEventListener('error', function(e) {
    const img = e.target;
    if (img.tagName === 'IMG' && !img.dataset.fallbackSet) {
      img.dataset.fallbackSet = 'true';
      img.src = 'https://images.unsplash.com/photo-1566073771259-6a8506099945?q=80&w=800&auto=format&fit=crop';
    }
  }, true);

  // ── Smooth scroll ──
  document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
      const id = this.getAttribute('href');
      if (id === '#') return;
      const target = document.querySelector(id);
      if (target) {
        e.preventDefault();
        window.scrollTo({ top: target.offsetTop - 80, behavior: 'smooth' });
      }
    });
  });
});
