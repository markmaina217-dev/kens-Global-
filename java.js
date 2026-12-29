document.addEventListener("contextmenu", (event) => event.preventDefault());

const filterButtons = document.querySelectorAll(".filter-btn");
const talentCards = document.querySelectorAll(".talent-grid .card[data-category]");

const heroScenes = [...document.querySelectorAll(".hero-scene")];
const heroCaption = document.querySelector(".caption-text");
const heroIndex = document.querySelector(".caption-index");
const heroCaptions = [
  "Connecting talent to global opportunities.",
  "Skilled Kenyan talent, ready to contribute.",
  "Bringing employers and professionals together.",
  "Your skills can take you further.",
  "Ethical recruitment. Ongoing worker support.",
  "KensGlobal · Recruit. Deploy. Support."
];
const hero = document.querySelector(".hero");
const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)");
let heroSceneIndex = 0;
let heroTimer = null;
let heroInView = true;

function setHeroScene(index) {
  if (!heroScenes.length) return;
  heroScenes.forEach((scene, sceneIndex) => {
    scene.classList.toggle("active", sceneIndex === index);
  });
  heroCaption?.classList.add("is-changing");
  window.setTimeout(() => {
    if (heroCaption) heroCaption.textContent = heroCaptions[index];
    if (heroIndex) heroIndex.textContent = `${String(index + 1).padStart(2, "0")} / ${String(heroScenes.length).padStart(2, "0")}`;
    heroCaption?.classList.remove("is-changing");
  }, 220);
  heroSceneIndex = index;
}

function stopHeroSequence() {
  window.clearInterval(heroTimer);
  heroTimer = null;
}

function startHeroSequence() {
  stopHeroSequence();
  if (!hero || reducedMotion.matches || !heroInView || document.hidden) return;
  heroTimer = window.setInterval(() => setHeroScene((heroSceneIndex + 1) % heroScenes.length), 6200);
}

if (heroScenes.length) {
  if ("IntersectionObserver" in window) {
    const heroObserver = new IntersectionObserver(([entry]) => {
      heroInView = entry.isIntersecting;
      heroInView ? startHeroSequence() : stopHeroSequence();
    }, { threshold: 0.12 });
    heroObserver.observe(hero);
  } else startHeroSequence();
  document.addEventListener("visibilitychange", startHeroSequence);
  reducedMotion.addEventListener?.("change", startHeroSequence);
}

const scrollRevealTargets = document.querySelectorAll(
  "body#top > section, body#top > .impact-strip, main > section, .job-card, .metric, .value-grid > article, .principle, .cohort, .step, .privacy, .hire-aside, .employer-box, .footer-grid > *"
);

if (scrollRevealTargets.length && "IntersectionObserver" in window && !reducedMotion.matches) {
  const scrollRevealObserver = new IntersectionObserver((entries, observer) => {
    entries.forEach((entry) => {
      if (!entry.isIntersecting) return;
      entry.target.classList.add("is-visible");
      observer.unobserve(entry.target);
    });
  }, { threshold: 0.08, rootMargin: "0px 0px -5% 0px" });

  scrollRevealTargets.forEach((element, index) => {
    element.classList.add("scroll-reveal");
    element.style.setProperty("--reveal-delay", `${(index % 4) * 65}ms`);
    scrollRevealObserver.observe(element);
  });
  document.documentElement.classList.add("scroll-reveal-ready");
}

filterButtons.forEach((button) => {
  button.addEventListener("click", () => {
    const selectedCategory = button.dataset.filter;

    filterButtons.forEach((filterButton) => {
      const isActive = filterButton === button;
      filterButton.classList.toggle("active", isActive);
      filterButton.setAttribute("aria-pressed", String(isActive));
    });

    talentCards.forEach((card) => {
      card.hidden = selectedCategory !== "all" && card.dataset.category !== selectedCategory;
    });
  });
});

document.querySelectorAll("[data-trade]").forEach((link) => {
  link.addEventListener("click", () => {
    const positionInput = document.querySelector("#position");
    if (positionInput) {
      positionInput.value = link.dataset.trade;
    }
  });
});

const menuToggle = document.querySelector(".menu-toggle");
const header = document.querySelector("header");

menuToggle?.addEventListener("click", () => {
  const isExpanded = menuToggle.getAttribute("aria-expanded") === "true";
  menuToggle.setAttribute("aria-expanded", String(!isExpanded));
  menuToggle.setAttribute("aria-label", isExpanded ? "Open navigation menu" : "Close navigation menu");
  header?.classList.toggle("nav-open", !isExpanded);
});

document.querySelectorAll("#primaryNav a").forEach((link) => {
  link.addEventListener("click", () => {
    menuToggle?.setAttribute("aria-expanded", "false");
    menuToggle?.setAttribute("aria-label", "Open navigation menu");
    header?.classList.remove("nav-open");
  });
});

document.addEventListener("keydown", (event) => {
  if (event.key === "Escape" && header?.classList.contains("nav-open")) {
    menuToggle?.setAttribute("aria-expanded", "false");
    menuToggle?.setAttribute("aria-label", "Open navigation menu");
    header.classList.remove("nav-open");
    menuToggle?.focus();
  }
});

document.addEventListener("click", (event) => {
  if (header?.classList.contains("nav-open") && event.target instanceof Node && !header.contains(event.target)) {
    menuToggle?.setAttribute("aria-expanded", "false");
    menuToggle?.setAttribute("aria-label", "Open navigation menu");
    header.classList.remove("nav-open");
  }
});

window.addEventListener("resize", () => {
  // The expandable menu works at every viewport width.
});

const publicBackendBase = document.querySelector('meta[name="auth-base-url"]')?.content?.trim() || window.location.origin;
const PUBLIC_API_BASE_URL = `${publicBackendBase.replace(/\/+$/, '')}/api`;
document.querySelectorAll("#recruitmentForm").forEach((form) => {
  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    const message = form.querySelector("#formMessage") || form.querySelector('[role="status"]');
    const values = Object.fromEntries(new FormData(form).entries());
    const sizeMatch = String(values.cohortSize || "").match(/^(\d+)/);
    if (message) { message.textContent = "Sending your request…"; message.style.display = "block"; }
    try {
      const response = await fetch(`${PUBLIC_API_BASE_URL}/employer-inquiries`, {
        method: "POST",
        headers: { Accept: "application/json", "Content-Type": "application/json" },
        body: JSON.stringify({ company_name: values.company, email: values.email, phone: values.phone,
          destination_country: values.destination, position: values.position,
          workers_needed: sizeMatch ? Number(sizeMatch[1]) : null,
          target_start_date: values.startDate || null, description: values.description })
      });
      const data = await response.json().catch(() => ({}));
      if (!response.ok) throw new Error(Object.values(data.errors || {}).flat().join(" ") || data.message || "Could not send your request.");
      if (message) message.textContent = data.message;
      form.reset();
    } catch (error) {
      if (message) message.textContent = error.message || "The request could not reach KensGlobal. Please try again.";
    }
  });
});

const authBaseUrl = document.querySelector('meta[name="auth-base-url"]')?.content?.trim() || window.location.origin;
const authUrl = (path) => new URL(path, `${authBaseUrl.replace(/\/+$/, "")}/`).toString();

function showGoogleAuthError(message) {
  const notice = document.createElement('p');
  notice.setAttribute('role', 'alert');
  notice.setAttribute('aria-live', 'polite');
  notice.textContent = message;
  notice.style.cssText = 'margin:1rem auto;max-width:48rem;padding:1rem 1.25rem;border:1px solid #fecaca;border-radius:.75rem;background:#fff1f2;color:#9f1239;font-weight:600';
  (document.querySelector('main') || document.body).prepend(notice);
}

const googleCallbackParams = new URLSearchParams(window.location.search);
const googleCallbackToken = googleCallbackParams.get('token');
if (googleCallbackParams.has('error')) {
  window.history.replaceState({}, document.title, window.location.pathname);
  showGoogleAuthError('Google sign-in could not be completed. Please try again or use email and password.');
} else if (googleCallbackToken) {
  localStorage.setItem('auth_token', googleCallbackToken);
  window.history.replaceState({}, document.title, window.location.pathname);
  fetch(authUrl('/api/user'), {
    headers: { Accept: 'application/json', Authorization: `Bearer ${googleCallbackToken}` },
  }).then(async (response) => {
    const data = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(data.message || 'Google sign-in could not be completed.');
    const user = data.user || data;
    localStorage.setItem('user', JSON.stringify(user));
    if (!user.role) {
      window.location.assign(new URL('/select-role.html', window.location.origin).toString());
      return;
    }
    const destination = user.role === 'admin' || user.role === 'super_admin' ? '/admin/dashboard'
      : user.role === 'employer' || user.role === 'employer_admin' ? '/employer/dashboard'
        : '/candidate/dashboard';
    window.location.assign(authUrl(destination));
  }).catch(() => {
    localStorage.removeItem('auth_token');
    localStorage.removeItem('user');
    showGoogleAuthError('Google sign-in could not be completed. Please try again or use email and password.');
  });
}

document.querySelectorAll("[data-auth-path]").forEach((link) => {
  link.href = authUrl(link.dataset.authPath);
});
document.querySelectorAll("[data-open-register]").forEach((button) => {
  button.addEventListener("click", () => window.location.assign(authUrl("/register?role=candidate")));
});
document.querySelectorAll("[data-open-employer-register]").forEach((button) => {
  button.addEventListener("click", () => window.location.assign(authUrl("/register?role=employer")));
});
document.querySelector("#jobSearch")?.addEventListener("submit", (event) => {
  event.preventDefault();
  const query = document.querySelector("#jobQuery")?.value.trim().toLowerCase() || "";
  const country = document.querySelector("#countryFilter")?.value || "all";
  document.querySelectorAll(".job-card").forEach((card) => {
    const matchesQuery = !query || card.textContent.toLowerCase().includes(query);
    const matchesCountry = country === "all" || card.dataset.country === country;
    card.hidden = !(matchesQuery && matchesCountry);
  });
});

document.querySelector("#headerSearch")?.addEventListener("submit", (event) => {
  event.preventDefault();
  const headerQuery = document.querySelector("#headerSearchQuery")?.value.trim() || "";
  const jobQuery = document.querySelector("#jobQuery");
  const jobSearch = document.querySelector("#jobSearch");
  if (!jobQuery || !jobSearch) {
    window.location.href = `jobs.html?q=${encodeURIComponent(headerQuery)}`;
    return;
  }
  jobQuery.value = headerQuery;
  jobSearch.requestSubmit();
  document.querySelector("#jobs")?.scrollIntoView({ behavior: "smooth", block: "start" });
});

const initialJobQuery = new URLSearchParams(window.location.search).get("q");
if (initialJobQuery && document.querySelector("#jobQuery") && document.querySelector("#jobSearch")) {
  document.querySelector("#jobQuery").value = initialJobQuery;
  document.querySelector("#jobSearch").requestSubmit();
  document.querySelector("#jobs")?.scrollIntoView({ block: "start" });
}

document.querySelectorAll(".job-card-head button").forEach((button) => {
  button.addEventListener("click", () => {
    const saved = button.classList.toggle("saved");
    button.textContent = saved ? "♥" : "♡";
    button.setAttribute("aria-pressed", String(saved));
  });
});
