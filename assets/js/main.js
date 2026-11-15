// ---------- Hero carousel ----------
document.querySelectorAll(".hero").forEach((hero) => {
  const slides = hero.querySelectorAll(".hero-slide");
  const dotsWrap = hero.querySelector(".hero-dots");
  let index = 0;
  let timer;

  if (dotsWrap) {
    slides.forEach((_, i) => {
      const dot = document.createElement("button");
      if (i === 0) dot.classList.add("active");
      dot.addEventListener("click", () => goTo(i));
      dotsWrap.appendChild(dot);
    });
  }

  function render() {
    slides.forEach((s, i) => s.classList.toggle("active", i === index));
    if (dotsWrap) {
      dotsWrap
        .querySelectorAll("button")
        .forEach((d, i) => d.classList.toggle("active", i === index));
    }
  }
  function goTo(i) {
    index = (i + slides.length) % slides.length;
    render();
    resetTimer();
  }
  function next() {
    goTo(index + 1);
  }
  function prev() {
    goTo(index - 1);
  }
  function resetTimer() {
    clearInterval(timer);
    timer = setInterval(next, 6000);
  }

  hero.querySelector(".hero-next")?.addEventListener("click", next);
  hero.querySelector(".hero-prev")?.addEventListener("click", prev);

  if (slides.length > 1) {
    render();
    resetTimer();
  }
});

// ---------- Dropdown (click toggle, for touch/mobile support alongside CSS hover) ----------
document.querySelectorAll(".dropdown").forEach((dd) => {
  const trigger = dd.querySelector(".icon-btn, a");
  trigger?.addEventListener("click", (e) => {
    if (window.innerWidth > 860) return; // desktop uses hover
    e.preventDefault();
    document.querySelectorAll(".dropdown.open").forEach((o) => {
      if (o !== dd) o.classList.remove("open");
    });
    dd.classList.toggle("open");
  });
});
document.addEventListener("click", (e) => {
  if (!e.target.closest(".dropdown")) {
    document
      .querySelectorAll(".dropdown.open")
      .forEach((o) => o.classList.remove("open"));
  }
});

// ---------- Tabs (product.php) ----------
document.querySelectorAll("[data-tabs]").forEach((tabGroup) => {
  const buttons = tabGroup.querySelectorAll(".tab-btn");
  const panels = tabGroup.querySelectorAll(".tab-panel");
  buttons.forEach((btn) => {
    btn.addEventListener("click", () => {
      const target = btn.dataset.tabTarget;
      buttons.forEach((b) => b.classList.toggle("active", b === btn));
      panels.forEach((p) => p.classList.toggle("active", p.id === target));
      history.replaceState(null, "", "?service=" + target);
    });
  });
});

// ---------- Auth split panel (login.php) ----------
const authCard = document.getElementById("authCard");
if (authCard) {
  document.querySelectorAll('[data-auth-toggle="signup"]').forEach((el) => {
    el.addEventListener("click", (e) => {
      e.preventDefault();
      authCard.classList.add("right-panel-active", "mobile-signup");
    });
  });
  document.querySelectorAll('[data-auth-toggle="signin"]').forEach((el) => {
    el.addEventListener("click", (e) => {
      e.preventDefault();
      authCard.classList.remove("right-panel-active", "mobile-signup");
    });
  });
}

// ---------- Scroll-spy for the one-page public nav (index.php) ----------
// Moves the red "active" underline to whichever section (#home, #about,
// #services, #footer) is currently in view, instead of it staying stuck
// on "Home" forever.
(() => {
  const navLinks = document.querySelectorAll('.nav-links a[href*="#"]');
  if (!navLinks.length) return;

  const tracked = [];
  navLinks.forEach((link) => {
    const id = link.getAttribute("href").split("#")[1];
    const section = id && document.getElementById(id);
    if (section) tracked.push({ id, section, link });
  });
  if (!tracked.length) return;

  const setActive = (id) => {
    navLinks.forEach((link) => {
      link.classList.toggle(
        "active",
        link.getAttribute("href").split("#")[1] === id,
      );
    });
  };

  const observer = new IntersectionObserver(
    (entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          const match = tracked.find((t) => t.section === entry.target);
          if (match) setActive(match.id);
        }
      });
    },
    { rootMargin: "-45% 0px -45% 0px", threshold: 0 },
  );

  tracked.forEach(({ section }) => observer.observe(section));
})();

/* Name fields: block digits and special characters as the user types. */
document.addEventListener("input", function (e) {
  var el = e.target;
  if (!el || !el.matches || !el.matches("input[data-name-field]")) return;
  var cleaned = el.value
    .replace(/[^\p{L}\p{M} .'\u2019\-]/gu, "")
    .replace(/^[^\p{L}]+/u, "");
  if (cleaned !== el.value) el.value = cleaned;
});