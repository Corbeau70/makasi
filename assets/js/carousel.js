/**
 * MAKASI — Carousel de la page d'accueil.
 * Défilement automatique + navigation manuelle (flèches, points, swipe tactile).
 */
(function () {
  const track = document.getElementById('carousel-track');
  const dots = Array.from(document.querySelectorAll('#carousel-dots .carousel-dot'));
  const prevBtn = document.getElementById('carousel-prev');
  const nextBtn = document.getElementById('carousel-next');
  if (!track || dots.length === 0) return;

  let current = 0;
  let timer = null;
  const INTERVAL = 4200;
  const total = dots.length;

  function goTo(index) {
    current = (index + total) % total;
    track.style.transform = 'translateX(-' + (current * 100) + '%)';
    dots.forEach((d, i) => d.classList.toggle('active', i === current));
  }

  function restart() {
    if (timer) clearInterval(timer);
    timer = setInterval(() => goTo(current + 1), INTERVAL);
  }

  prevBtn && prevBtn.addEventListener('click', () => { goTo(current - 1); restart(); });
  nextBtn && nextBtn.addEventListener('click', () => { goTo(current + 1); restart(); });
  dots.forEach(d => d.addEventListener('click', () => { goTo(parseInt(d.dataset.index, 10)); restart(); }));

  // Pause au survol
  const wrap = document.getElementById('carousel');
  if (wrap) {
    wrap.addEventListener('mouseenter', () => timer && clearInterval(timer));
    wrap.addEventListener('mouseleave', restart);
  }

  // Swipe tactile
  let startX = null;
  wrap && wrap.addEventListener('touchstart', e => { startX = e.touches[0].clientX; }, { passive: true });
  wrap && wrap.addEventListener('touchend', e => {
    if (startX === null) return;
    const dx = e.changedTouches[0].clientX - startX;
    if (Math.abs(dx) > 42) goTo(current + (dx < 0 ? 1 : -1));
    startX = null;
    restart();
  }, { passive: true });

  // Largeur dynamique (resize)
  window.addEventListener('resize', () => goTo(current));

  goTo(0);
  restart();
})();
