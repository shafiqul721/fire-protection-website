// ---------- Hero carousel ----------
document.querySelectorAll('.hero').forEach((hero) => {
  const slides = hero.querySelectorAll('.hero-slide');
  const dotsWrap = hero.querySelector('.hero-dots');
  let index = 0;
  let timer;

  if (dotsWrap) {
    slides.forEach((_, i) => {
      const dot = document.createElement('button');
      if (i === 0) dot.classList.add('active');
      dot.addEventListener('click', () => goTo(i));
      dotsWrap.appendChild(dot);
    });
  }

  function render() {
    slides.forEach((s, i) => s.classList.toggle('active', i === index));
    if (dotsWrap) {
      dotsWrap.querySelectorAll('button').forEach((d, i) => d.classList.toggle('active', i === index));
    }
  }
  function goTo(i) { index = (i + slides.length) % slides.length; render(); resetTimer(); }
  function next() { goTo(index + 1); }
  function prev() { goTo(index - 1); }
  function resetTimer() { clearInterval(timer); timer = setInterval(next, 6000); }

  hero.querySelector('.hero-next')?.addEventListener('click', next);
  hero.querySelector('.hero-prev')?.addEventListener('click', prev);

  if (slides.length > 1) { render(); resetTimer(); }
});

// ---------- Dropdown (click toggle, for touch/mobile support alongside CSS hover) ----------
document.querySelectorAll('.dropdown').forEach((dd) => {
  const trigger = dd.querySelector('.icon-btn, a');
  trigger?.addEventListener('click', (e) => {
    if (window.innerWidth > 860) return; // desktop uses hover
    e.preventDefault();
    document.querySelectorAll('.dropdown.open').forEach((o) => { if (o !== dd) o.classList.remove('open'); });
    dd.classList.toggle('open');
  });
});
document.addEventListener('click', (e) => {
  if (!e.target.closest('.dropdown')) {
    document.querySelectorAll('.dropdown.open').forEach((o) => o.classList.remove('open'));
  }
});

// ---------- Tabs (product.php) ----------
document.querySelectorAll('[data-tabs]').forEach((tabGroup) => {
  const buttons = tabGroup.querySelectorAll('.tab-btn');
  const panels = tabGroup.querySelectorAll('.tab-panel');
  buttons.forEach((btn) => {
    btn.addEventListener('click', () => {
      const target = btn.dataset.tabTarget;
      buttons.forEach((b) => b.classList.toggle('active', b === btn));
      panels.forEach((p) => p.classList.toggle('active', p.id === target));
      history.replaceState(null, '', '?service=' + target);
    });
  });
});

// ---------- Auth split panel (login.php) ----------
const authCard = document.getElementById('authCard');
if (authCard) {
  document.querySelectorAll('[data-auth-toggle="signup"]').forEach((el) => {
    el.addEventListener('click', (e) => {
      e.preventDefault();
      authCard.classList.add('right-panel-active', 'mobile-signup');
    });
  });
  document.querySelectorAll('[data-auth-toggle="signin"]').forEach((el) => {
    el.addEventListener('click', (e) => {
      e.preventDefault();
      authCard.classList.remove('right-panel-active', 'mobile-signup');
    });
  });
}
