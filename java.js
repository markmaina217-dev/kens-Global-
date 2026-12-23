const filterButtons = document.querySelectorAll(".filter-btn");
const talentCards = document.querySelectorAll(".talent-grid .card[data-category]");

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
  if (window.innerWidth > 640) {
    menuToggle?.setAttribute("aria-expanded", "false");
    menuToggle?.setAttribute("aria-label", "Open navigation menu");
    header?.classList.remove("nav-open");
  }
});

document.querySelector("#recruitmentForm")?.addEventListener("submit", (event) => {
  event.preventDefault();
  const message = document.querySelector("#formMessage");
  if (message) {
    message.textContent = "This website demo does not send or store requests. Connect it to a form service before collecting submissions.";
    message.style.display = "block";
  }
});

const portalModal = document.querySelector("#portalModal");
const portalTitle = document.querySelector("#portalTitle");
const portalSubmit = document.querySelector("#portalSubmit");
const portalMessage = document.querySelector("#portalMessage");
let portalMode = "login";

function setPortalMode(mode) {
  portalMode = mode;
  document.querySelectorAll("[data-portal-tab]").forEach((tab) => {
    tab.classList.toggle("active", tab.dataset.portalTab === mode);
  });
  document.querySelector(".employer-only")?.toggleAttribute("hidden", mode !== "employer");
  const nameField = document.querySelector('.portal-form input[name="name"]');
  if (nameField) nameField.parentElement.hidden = mode === "login";
  if (portalTitle) portalTitle.textContent = mode === "login" ? "Log in to Kenswed Global" : mode === "candidate" ? "Candidate registration" : "Employer registration";
  if (portalSubmit) portalSubmit.innerHTML = mode === "login" ? 'Log in <span aria-hidden="true">→</span>' : 'Create demo account <span aria-hidden="true">→</span>';
  if (portalMessage) portalMessage.textContent = "";
}

function openPortal(mode = "login") {
  if (!portalModal) return;
  setPortalMode(mode);
  portalModal.hidden = false;
  document.body.classList.add("modal-open");
  portalModal.querySelector("input")?.focus();
}

document.querySelectorAll("[data-open-login]").forEach((button) => button.addEventListener("click", () => openPortal("login")));
document.querySelectorAll("[data-open-register]").forEach((button) => button.addEventListener("click", () => openPortal("candidate")));
document.querySelectorAll("[data-portal-tab]").forEach((tab) => tab.addEventListener("click", () => setPortalMode(tab.dataset.portalTab)));
document.querySelectorAll("[data-close-modal]").forEach((button) => button.addEventListener("click", () => {
  if (portalModal) portalModal.hidden = true;
  document.body.classList.remove("modal-open");
}));

document.querySelector("#portalForm")?.addEventListener("submit", (event) => {
  event.preventDefault();
  if (portalMessage) {
    portalMessage.textContent = portalMode === "login"
      ? "Demo login ready. Secure authentication and MFA require backend configuration."
      : "Demo registration captured locally. Connect a secure backend to create accounts.";
  }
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

document.querySelectorAll(".job-card-head button").forEach((button) => {
  button.addEventListener("click", () => {
    const saved = button.classList.toggle("saved");
    button.textContent = saved ? "♥" : "♡";
    button.setAttribute("aria-pressed", String(saved));
  });
});