const menuButton = document.querySelector(".site-menu-toggle");
const menu = document.querySelector(".site-nav");
const header = document.querySelector(".site-header");
const dropdownToggles = document.querySelectorAll(".site-nav__dropdown-toggle");

const siteLoader = document.querySelector(".site-loader");
if (siteLoader instanceof HTMLElement) {
  let loaderHidden = false;
  let loaderFallback;

  const hideSiteLoader = () => {
    if (loaderHidden) return;
    loaderHidden = true;
    window.clearTimeout(loaderFallback);
    siteLoader.classList.add("is-hidden");

    const reducedMotion = window.matchMedia(
      "(prefers-reduced-motion: reduce)"
    ).matches;
    window.setTimeout(() => siteLoader.remove(), reducedMotion ? 0 : 480);
  };

  window.addEventListener("load", hideSiteLoader, { once: true });
  loaderFallback = window.setTimeout(hideSiteLoader, 2500);
  if (document.readyState === "complete") hideSiteLoader();
}

if (
  !(menuButton instanceof HTMLButtonElement) ||
  !(menu instanceof HTMLElement) ||
  !(header instanceof HTMLElement)
) {
  throw new Error("Elemen navbar tidak ditemukan.");
}

let scrollUpdatePending = false;
const updateHeaderScrollState = () => {
  if (scrollUpdatePending) return;

  scrollUpdatePending = true;
  window.requestAnimationFrame(() => {
    header.classList.toggle("is-scrolled", window.scrollY > 16);
    scrollUpdatePending = false;
  });
};

updateHeaderScrollState();
window.addEventListener("scroll", updateHeaderScrollState, { passive: true });

const dropdowns = Array.from(dropdownToggles, (toggle) => {
  if (!(toggle instanceof HTMLButtonElement)) {
    throw new Error("Tombol submenu Profil tidak valid.");
  }

  const submenuId = toggle.getAttribute("aria-controls");
  const submenu = submenuId ? document.getElementById(submenuId) : null;
  if (!(submenu instanceof HTMLElement)) {
    throw new Error("Submenu Profil tidak ditemukan.");
  }

  return { toggle, submenu };
});

document.body.classList.add("nav-enhanced");

const closeMenu = () => {
  menuButton.setAttribute("aria-expanded", "false");
  menuButton.setAttribute("aria-label", "Buka menu navigasi");
  menu.classList.remove("is-open");
  header.classList.remove("is-menu-open");
  document.body.classList.remove("nav-menu-open");
  dropdowns.forEach(({ toggle, submenu }) => {
    toggle.setAttribute("aria-expanded", "false");
    toggle.setAttribute("aria-label", "Buka submenu Profil");
    submenu.hidden = true;
  });
};

dropdowns.forEach(({ toggle, submenu }) => {
  toggle.addEventListener("click", () => {
    const isExpanded = toggle.getAttribute("aria-expanded") === "true";
    dropdowns.forEach((dropdown) => {
      dropdown.toggle.setAttribute("aria-expanded", "false");
      dropdown.toggle.setAttribute("aria-label", "Buka submenu Profil");
      dropdown.submenu.hidden = true;
    });

    toggle.setAttribute("aria-expanded", String(!isExpanded));
    toggle.setAttribute(
      "aria-label",
      isExpanded ? "Buka submenu Profil" : "Tutup submenu Profil"
    );
    submenu.hidden = isExpanded;
  });
});

menuButton.addEventListener("click", () => {
  const isExpanded = menuButton.getAttribute("aria-expanded") === "true";
  if (isExpanded) {
    closeMenu();
    return;
  }

  menuButton.setAttribute("aria-expanded", String(!isExpanded));
  menuButton.setAttribute("aria-label", "Tutup menu navigasi");
  menu.classList.add("is-open");
  header.classList.add("is-menu-open");
  document.body.classList.add("nav-menu-open");
});

menu.querySelectorAll("a").forEach((link) => {
  link.addEventListener("click", closeMenu);
});

document.addEventListener("click", (event) => {
  dropdowns.forEach(({ toggle, submenu }) => {
    if (!toggle.parentElement.contains(event.target)) {
      toggle.setAttribute("aria-expanded", "false");
      toggle.setAttribute("aria-label", "Buka submenu Profil");
      submenu.hidden = true;
    }
  });
});

document.addEventListener("keydown", (event) => {
  if (event.key === "Escape") {
    const openDropdown = dropdowns.find(
      ({ toggle }) => toggle.getAttribute("aria-expanded") === "true"
    );
    if (openDropdown) {
      openDropdown.toggle.setAttribute("aria-expanded", "false");
      openDropdown.toggle.setAttribute("aria-label", "Buka submenu Profil");
      openDropdown.submenu.hidden = true;
      openDropdown.toggle.focus();
    } else if (menu.classList.contains("is-open")) {
      closeMenu();
      menuButton.focus();
    }
  }
});

window.addEventListener("resize", () => {
  if (window.innerWidth > 860) {
    closeMenu();
  }
});

document.querySelectorAll("[data-current-year]").forEach((year) => {
  year.textContent = String(new Date().getFullYear());
});

const lightbox = document.querySelector(".lightbox");
if (lightbox instanceof HTMLDialogElement) {
  const lightboxImage = lightbox.querySelector(".lightbox-image");
  const lightboxCaption = lightbox.querySelector(".lightbox-caption");
  const lightboxClose = lightbox.querySelector(".lightbox-close");

  if (
    !(lightboxImage instanceof HTMLImageElement) ||
    !(lightboxCaption instanceof HTMLElement) ||
    !(lightboxClose instanceof HTMLButtonElement)
  ) {
    throw new Error("Elemen pratinjau galeri tidak lengkap.");
  }

  document.querySelectorAll("[data-lightbox-src]").forEach((item) => {
    if (!(item instanceof HTMLButtonElement)) {
      throw new Error("Tombol foto galeri tidak valid.");
    }

    item.addEventListener("click", () => {
      const source = item.dataset.lightboxSrc;
      if (!source) {
        throw new Error("Sumber foto galeri tidak tersedia.");
      }

      const thumbnail = item.querySelector("img");
      lightboxImage.src = source;
      lightboxImage.alt = thumbnail?.alt ?? "";
      lightboxCaption.textContent = item.dataset.lightboxCaption ?? "";
      lightbox.showModal();
      lightboxClose.focus();
    });
  });

  lightboxClose.addEventListener("click", () => lightbox.close());
  lightbox.addEventListener("click", (event) => {
    if (event.target === lightbox) {
      lightbox.close();
    }
  });
  lightbox.addEventListener("close", () => {
    lightboxImage.removeAttribute("src");
    lightboxImage.alt = "";
    lightboxCaption.textContent = "";
  });
}

const contactForm = document.querySelector("[data-contact-form]");
if (contactForm instanceof HTMLFormElement) {
  const formStatus = contactForm.querySelector("[data-form-status]");
  if (!(formStatus instanceof HTMLElement)) {
    throw new Error("Status formulir kontak tidak ditemukan.");
  }

  contactForm.addEventListener("submit", (event) => {
    event.preventDefault();
    formStatus.textContent =
      "Data hanya diperiksa di halaman ini dan tidak dikirim. Hubungkan formulir ke layanan resmi sebelum digunakan.";
  });
}

const revealTargets = document.querySelectorAll(
  [
    ".hero > :not(.hero-caption)",
    ".page-hero > *",
    ".home-section > .section-heading",
    ".home-section > .section-heading-row",
    ".vision-card",
    ".value-card",
    ".stat-card",
    ".info-card",
    ".program-field",
    ".empty-state",
    ".timeline-item",
    ".person-card",
    ".org-departments",
    ".gallery-item",
    ".gallery-preview",
    ".contact-layout > *",
    ".contact-card",
    ".contact-form",
    ".article-placeholder",
    ".page-cta",
    ".home-cta",
    ".site-footer .footer-inner > *",
    ".site-footer .footer-bottom",
  ].join(",")
);

if (
  revealTargets.length > 0 &&
  "IntersectionObserver" in window &&
  !window.matchMedia("(prefers-reduced-motion: reduce)").matches
) {
  const revealObserver = new IntersectionObserver(
    (entries, observer) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        entry.target.classList.add("is-visible");
        observer.unobserve(entry.target);
      });
    },
    { threshold: 0.12, rootMargin: "0px 0px -24px 0px" }
  );

  revealTargets.forEach((target) => {
    const siblingIndex = Array.prototype.indexOf.call(
      target.parentElement.children,
      target
    );
    target.style.setProperty(
      "--reveal-delay",
      `${Math.min(siblingIndex, 5) * 65}ms`
    );
    target.classList.add("scroll-reveal");
    revealObserver.observe(target);
  });
}
