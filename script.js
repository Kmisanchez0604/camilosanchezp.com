const projects = {
  performance: {
    type: "BUSINESS INTELLIGENCE",
    title: "Dashboard de Operaciones",
    summary:
      "Una vista ejecutiva para entender el desempeño operativo, detectar desviaciones y priorizar acciones.",
    problem:
      "Los indicadores operativos estaban dispersos y la toma de decisiones no contaba con una vista centralizada.",
    solution:
      "Dashboard en Power BI con KPIs de eficiencia, productividad y tiempos de gestión para facilitar el seguimiento diario.",
    result:
      "Mayor visibilidad operativa, decisiones más ágiles y mejores tiempos de respuesta ante desviaciones.",
    tags: ["Power BI", "DAX", "SQL Server"],
  },
  people: {
    type: "BUSINESS INTELLIGENCE",
    title: "People Analytics Dashboard",
    summary:
      "Un tablero orientado a comprender la rotación y convertir los indicadores de talento en acciones concretas.",
    problem:
      "La rotación de equipos alcanzaba niveles cercanos al 50%, afectando continuidad, costos y desempeño operativo.",
    solution:
      "Seguimiento de rotación, ausentismo y desempeño con análisis de causas y visibilidad sobre tendencias.",
    result:
      "Reducción de la rotación del 50% al 5% mediante optimización de procesos y uso estratégico de datos.",
    tags: ["Power BI", "Excel", "DAX", "People Analytics"],
  },
  sigar: {
    type: "APLICACIÓN WEB",
    title: "SIGAR",
    summary:
      "Portal empresarial enfocado en ordenar la operación y facilitar el seguimiento de procesos internos.",
    problem:
      "La información distribuida dificulta el control operativo y hace más lento el acceso a reportes clave.",
    solution:
      "Interfaz web centralizada con foco en consulta, seguimiento y experiencia de usuario.",
    result:
      "Una experiencia más clara para gestionar procesos y acceder a la información necesaria.",
    tags: ["Web App", "UX", "Reporting"],
  },
  swaflow: {
    type: "APLICACIÓN WEB · WHATSAPP + IA",
    title: "SwaFlow",
    summary:
      "Plataforma de ventas conversacionales para gestionar WhatsApp con IA, seguimiento humano y control comercial desde una sola bandeja.",
    problem:
      "Los leads que llegan por WhatsApp pueden perderse entre chats, respuestas repetidas y falta de trazabilidad sobre quién atendió, en qué etapa está el cliente y cuál es el siguiente paso.",
    solution:
      "Inbox multiagente con funnels, estados de conversación, mensajes automatizados por IA y toma humana cuando el caso requiere criterio comercial. Todo queda organizado para priorizar, responder y dar seguimiento.",
    result:
      "Una operación comercial más rápida y controlada: menos conversaciones sin dueño, mejor experiencia para el cliente y una base lista para escalar ventas asistidas por inteligencia artificial.",
    tags: ["WhatsApp", "IA conversacional", "Funnels", "CRM", "Atención humana", "Ventas"],
  },
  iaParents: {
    type: "APLICACIÓN IA · EXPERIENCIA MÓVIL",
    title: "IA Parents",
    summary:
      "Asesor virtual de crianza diseñado para orientar a padres con recomendaciones prácticas según la etapa de crecimiento de sus hijos.",
    problem:
      "Los padres necesitan orientación confiable y disponible en momentos cotidianos, sin depender siempre de una consulta presencial.",
    solution:
      "Experiencia móvil con asistente IA, contenido guiado, consejos útiles y acompañamiento por etapa de desarrollo.",
    result:
      "Un producto digital cercano, fácil de iniciar y enfocado en apoyo emocional, crianza y bienestar infantil.",
    tags: ["IA", "Mobile UX", "Asistente virtual", "Crianza"],
  },
  world: {
    type: "APLICACIÓN WEB · EDUCACIÓN",
    title: "My Little World",
    summary:
      "Sitio web educativo diseñado para transmitir confianza, metodología y cercanía a familias interesadas en un jardín infantil.",
    problem:
      "La institución necesitaba una presencia digital más clara y emocional, capaz de mostrar su propuesta pedagógica, actividades y ambiente familiar de forma ordenada.",
    solution:
      "Interfaz responsive con secciones para admisiones, metodología, beneficios, galería y contacto, usando una identidad visual cálida y orientada a padres.",
    result:
      "Una experiencia web más confiable y memorable, preparada para explicar el valor del jardín y facilitar el contacto de nuevas familias.",
    tags: ["Frontend", "UX", "Responsive", "Educación", "Landing page"],
  },
};

const modal = document.querySelector(".project-modal");
const modalClose = document.querySelector(".modal-close");
const imageModal = document.querySelector(".image-modal");
const imageModalClose = document.querySelector(".image-modal-close");
const imageModalImage = document.querySelector(".image-modal-img");
const imageModalCaption = document.querySelector(".image-modal-caption");
const header = document.querySelector(".site-header");
const menuToggle = document.querySelector(".menu-toggle");
const siteNav = document.querySelector(".site-nav");
const showcaseCarousel = document.querySelector(".showcase-carousel");
const showcaseTrack = document.querySelector(".showcase-track");
const carouselPrev = document.querySelector(".carousel-prev");
const carouselNext = document.querySelector(".carousel-next");
const carouselProgress = document.querySelector(".carousel-progress span");
const portfolioItems = window.portfolioItems || [];
let showcaseIndex = 0;
let isCarouselDragging = false;
let carouselDragStartX = 0;
let carouselDragStartScroll = 0;
let carouselHasDragged = false;
let suppressCarouselClick = false;
let lastTrackedSection = "";

function matomoPush(command) {
  window._paq = window._paq || [];
  window._paq.push(command);
}

function trackEvent(category, action, name, value) {
  const event = ["trackEvent", category, action];
  if (name) event.push(name);
  if (Number.isFinite(value)) event.push(value);
  matomoPush(event);
}

function trackVirtualPage(title, path) {
  matomoPush(["setCustomUrl", path]);
  matomoPush(["setDocumentTitle", title]);
  matomoPush(["trackPageView"]);
}

function trackCurrentSection() {
  const sections = [...document.querySelectorAll("main section[id]")];
  const currentSection = sections
    .map((section) => ({ section, distance: Math.abs(section.getBoundingClientRect().top - 96) }))
    .sort((a, b) => a.distance - b.distance)[0]?.section;

  if (!currentSection || currentSection.id === lastTrackedSection) return;
  lastTrackedSection = currentSection.id;
  const title = currentSection.querySelector("h1, h2")?.textContent.trim() || currentSection.id;
  trackVirtualPage(`Portafolio · ${title}`, `${window.location.pathname}#${currentSection.id}`);
  trackEvent("Navegacion", "Seccion vista", currentSection.id);
}

function setupMatomoEngagementTracking() {
  matomoPush(["enableHeartBeatTimer", 15]);
  window.setTimeout(trackCurrentSection, 1200);
  window.addEventListener("hashchange", trackCurrentSection);
  window.addEventListener("scroll", () => window.requestAnimationFrame(trackCurrentSection), { passive: true });
  document.addEventListener("visibilitychange", () => {
    if (document.visibilityState === "hidden") trackEvent("Engagement", "Salida o pestaña oculta", lastTrackedSection || "sin-seccion");
  });
}

function openModalElement(element) {
  if (typeof element.showModal === "function") {
    element.showModal();
  } else {
    element.hidden = false;
    element.classList.add("is-open");
    element.setAttribute("open", "");
  }

  document.body.classList.add("modal-open");
}

function closeModalElement(element) {
  if (typeof element.close === "function" && element.open) {
    element.close();
  } else {
    element.classList.remove("is-open");
    element.removeAttribute("open");
    element.hidden = true;
    document.body.classList.remove("modal-open");
  }
}

function openProjectModal(projectId) {
  const project = projects[projectId];
  if (!project) return;

  modal.querySelector(".modal-type").textContent = project.type;
  modal.querySelector(".modal-title").textContent = project.title;
  modal.querySelector(".modal-summary").textContent = project.summary;
  modal.querySelector(".modal-problem").textContent = project.problem;
  modal.querySelector(".modal-solution").textContent = project.solution;
  modal.querySelector(".modal-result").textContent = project.result;
  modal.querySelector(".modal-tags").innerHTML = project.tags.map((tag) => `<span>${tag}</span>`).join("");
  trackEvent("Proyecto", "Abrir detalle", project.title);
  openModalElement(modal);
}

function closeModal() {
  closeModalElement(modal);
}

document.addEventListener("click", (event) => {
  const button = event.target.closest(".open-project");
  if (button) openProjectModal(button.dataset.project);
});

modalClose.addEventListener("click", closeModal);
modal.addEventListener("click", (event) => {
  if (event.target === modal) closeModal();
});
modal.addEventListener("close", () => document.body.classList.remove("modal-open"));

function openImageModal(media) {
  const images = JSON.parse(media.dataset.images || "[]");
  if (!images.length) return;

  const currentIndex = Number(media.dataset.imageIndex || 0);
  const imageSrc = images[currentIndex] || images[0];
  const title = media.dataset.galleryTitle || "Captura Power BI";

  imageModalImage.src = imageSrc;
  imageModalImage.alt = title;
  imageModalCaption.textContent = `${title} · Captura ${currentIndex + 1} de ${images.length}`;
  trackEvent("Proyecto", "Ampliar captura", `${title} · ${currentIndex + 1}/${images.length}`);
  openModalElement(imageModal);
}

function closeImageModal() {
  closeModalElement(imageModal);
  if (!imageModal.open && !imageModal.classList.contains("is-open")) {
    imageModalImage.removeAttribute("src");
  }
}

imageModalClose.addEventListener("click", closeImageModal);
imageModal.addEventListener("click", (event) => {
  if (event.target === imageModal) closeImageModal();
});
imageModal.addEventListener("close", () => {
  imageModalImage.removeAttribute("src");
  document.body.classList.remove("modal-open");
});

function getShowcaseVisual(visual) {
  const visuals = {
    dashboard: `
      <div class="gallery-mock">
        <div class="gallery-bar"><i></i><i></i><i></i></div>
        <div class="gallery-dashboard-grid"><span></span><span></span><span></span></div>
        <div class="gallery-dashboard-chart"><i></i><i></i><i></i><i></i><i></i><i></i></div>
      </div>`,
    app: `
      <div class="gallery-mock gallery-app-screen">
        <div class="gallery-app-nav"><i></i><i></i><i></i><i></i></div>
        <div class="gallery-app-content"><b></b><div><i></i><i></i></div><span></span><span></span><span></span></div>
      </div>`,
    pipeline: `
      <div class="gallery-mock gallery-pipeline">
        <span>API</span><i></i><span>PY</span><i></i><span>DB</span><i></i><span>BI</span>
      </div>`,
    people: `
      <div class="gallery-mock gallery-people">
        <strong>5%</strong><small>ROTACIÓN ACTUAL</small>
        <div><i></i><i></i><i></i><i></i><i></i></div>
      </div>`,
    world: `
      <div class="gallery-mock gallery-world"><span>EXPLORE</span></div>`,
  };
  return visuals[visual] || visuals.dashboard;
}

function renderShowcase(filter = "all") {
  const visibleItems = portfolioItems.filter((item) => filter === "all" || item.kind === filter);

  showcaseTrack.innerHTML = visibleItems
    .map((item) => {
      const images = item.images?.length ? item.images : item.image ? [item.image] : [];
      const hasImages = images.length > 0;
      const imageStyle = hasImages ? ` style="background-image:url('${encodeURI(images[0])}')"` : "";
      const fitClass = item.fit === "contain" ? " image-contain" : "";
      const mediaClass = hasImages ? ` has-image${fitClass}` : "";
      const galleryClass = images.length > 1 ? " showcase-card-gallery" : "";
      const galleryTitle = item.title.replace(/"/g, "&quot;");
      const zoomAttributes = hasImages
        ? ` data-gallery-title="${galleryTitle}" role="button" tabindex="0" aria-label="Ampliar captura de ${galleryTitle}"`
        : "";
      const galleryControls =
        images.length > 1
          ? `<div class="showcase-gallery-controls" aria-label="Cambiar captura">
              <button class="gallery-arrow" type="button" data-gallery-direction="-1" aria-label="Captura anterior">←</button>
              <span class="gallery-count">1 / ${images.length}</span>
              <button class="gallery-arrow" type="button" data-gallery-direction="1" aria-label="Captura siguiente">→</button>
            </div>
            <div class="gallery-dots" aria-label="Capturas de Power BI">
              ${images
                .map(
                  (_, index) =>
                    `<button class="gallery-dot${index === 0 ? " active" : ""}" type="button" data-gallery-index="${index}" aria-label="Ver captura ${index + 1}"></button>`,
                )
                .join("")}
            </div>`
          : "";
      const action = item.url
        ? `<a class="project-link" href="${item.url}" target="_blank" rel="noreferrer">Abrir proyecto <span>↗</span></a>`
        : `<button class="project-link open-project" type="button" data-project="${item.project}">Ver detalle <span>↗</span></button>`;

      return `
        <article class="showcase-card${galleryClass}">
          <div class="showcase-media${mediaClass}" data-images='${JSON.stringify(images)}' data-image-index="0"${zoomAttributes}${imageStyle}>
            <span class="showcase-status">${item.status}</span>
            ${hasImages ? '<span class="showcase-zoom-hint">Ampliar</span>' : ""}
            ${hasImages ? galleryControls : getShowcaseVisual(item.visual)}
          </div>
          <div class="showcase-card-body">
            <p class="showcase-label">${item.label}</p>
            <h3>${item.title}</h3>
            <p>${item.description}</p>
            <div class="tag-row">${item.technologies.map((technology) => `<span>${technology}</span>`).join("")}</div>
            ${action}
          </div>
        </article>`;
    })
    .join("");

  showcaseIndex = 0;
  requestAnimationFrame(updateCarouselState);
}

function updateShowcaseGallery(card, nextIndex) {
  const media = card.querySelector(".showcase-media");
  const images = JSON.parse(media.dataset.images || "[]");
  if (images.length < 2) return;

  const currentIndex = Number(media.dataset.imageIndex || 0);
  const normalizedIndex = ((nextIndex ?? currentIndex) + images.length) % images.length;

  media.dataset.imageIndex = String(normalizedIndex);
  media.style.backgroundImage = `url("${images[normalizedIndex]}")`;
  card.querySelector(".gallery-count").textContent = `${normalizedIndex + 1} / ${images.length}`;
  card.querySelectorAll(".gallery-dot").forEach((dot, index) => dot.classList.toggle("active", index === normalizedIndex));
  const title = card.querySelector("h3")?.textContent.trim() || "Proyecto";
  trackEvent("Proyecto", "Cambiar captura", `${title} · ${normalizedIndex + 1}/${images.length}`);
}

function updateCarouselState() {
  const card = showcaseTrack.querySelector(".showcase-card");
  const trackStyles = getComputedStyle(showcaseTrack);
  const gap = Number.parseFloat(trackStyles.columnGap || trackStyles.gap) || 12;
  const step = card ? card.offsetWidth + gap : showcaseCarousel.clientWidth;
  const maxOffset = Math.max(showcaseCarousel.scrollWidth - showcaseCarousel.clientWidth, 0);
  const maxIndex = Math.ceil(maxOffset / step);
  const scrollLeft = Math.min(showcaseCarousel.scrollLeft, maxOffset);
  const scrollRatio = maxOffset ? scrollLeft / maxOffset : 0;
  const progressWidth = showcaseCarousel.scrollWidth
    ? Math.min((showcaseCarousel.clientWidth / showcaseCarousel.scrollWidth) * 100, 100)
    : 100;

  showcaseIndex = Math.max(0, Math.min(Math.round(scrollLeft / step), maxIndex));
  showcaseTrack.style.transform = "";
  carouselPrev.disabled = scrollLeft <= 1;
  carouselNext.disabled = scrollLeft >= maxOffset - 1;
  carouselProgress.style.width = `${progressWidth}%`;
  carouselProgress.style.left = `${scrollRatio * (100 - progressWidth)}%`;
}

function moveCarousel(direction) {
  const card = showcaseTrack.querySelector(".showcase-card");
  const trackStyles = getComputedStyle(showcaseTrack);
  const gap = Number.parseFloat(trackStyles.columnGap || trackStyles.gap) || 12;
  const step = card ? card.offsetWidth + gap : Math.min(showcaseCarousel.clientWidth * 0.82, 440);
  const maxOffset = Math.max(showcaseCarousel.scrollWidth - showcaseCarousel.clientWidth, 0);
  const target = Math.max(0, Math.min(showcaseCarousel.scrollLeft + direction * step, maxOffset));

  showcaseCarousel.scrollTo({ left: target, behavior: "smooth" });
  trackEvent("Portafolio", "Mover carrusel", direction > 0 ? "Siguiente" : "Anterior");
}

window.movePortfolioCarousel = moveCarousel;

renderShowcase();
window.addEventListener("resize", updateCarouselState);
showcaseCarousel.addEventListener("scroll", updateCarouselState, { passive: true });
carouselPrev.addEventListener("click", () => moveCarousel(-1));
carouselNext.addEventListener("click", () => moveCarousel(1));

function isInteractiveCarouselTarget(target) {
  return target.closest("a, button, input, textarea, select, .showcase-gallery-controls, .gallery-dots");
}

showcaseCarousel.addEventListener("mousedown", (event) => {
  if (event.button !== 0) return;
  if (isInteractiveCarouselTarget(event.target)) return;

  isCarouselDragging = true;
  carouselHasDragged = false;
  carouselDragStartX = event.clientX;
  carouselDragStartScroll = showcaseCarousel.scrollLeft;
  showcaseCarousel.classList.add("is-dragging");
});

window.addEventListener("mousemove", (event) => {
  if (!isCarouselDragging) return;

  const deltaX = event.clientX - carouselDragStartX;
  if (Math.abs(deltaX) > 4) carouselHasDragged = true;
  showcaseCarousel.scrollLeft = carouselDragStartScroll - deltaX;
  if (carouselHasDragged) event.preventDefault();
});

function finishCarouselDrag() {
  if (!isCarouselDragging) return;

  isCarouselDragging = false;
  showcaseCarousel.classList.remove("is-dragging");

  if (carouselHasDragged) {
    suppressCarouselClick = true;
    setTimeout(() => {
      suppressCarouselClick = false;
    }, 0);
  }
}

window.addEventListener("mouseup", finishCarouselDrag);
showcaseCarousel.addEventListener(
  "wheel",
  (event) => {
    if (!event.shiftKey) return;

    const maxOffset = Math.max(showcaseCarousel.scrollWidth - showcaseCarousel.clientWidth, 0);
    if (!maxOffset) return;

    event.preventDefault();
    showcaseCarousel.scrollLeft += event.deltaY;
  },
  { passive: false },
);

showcaseTrack.addEventListener("click", (event) => {
  if (suppressCarouselClick) {
    event.preventDefault();
    event.stopPropagation();
    return;
  }

  const galleryDirectionButton = event.target.closest("[data-gallery-direction]");
  const galleryDotButton = event.target.closest("[data-gallery-index]");
  const galleryButton = galleryDirectionButton || galleryDotButton;

  if (galleryButton) {
    const card = galleryButton.closest(".showcase-card");
    const media = card.querySelector(".showcase-media");
    const currentIndex = Number(media.dataset.imageIndex || 0);
    const nextIndex = galleryDirectionButton
      ? currentIndex + Number(galleryDirectionButton.dataset.galleryDirection)
      : Number(galleryDotButton.dataset.galleryIndex);

    updateShowcaseGallery(card, nextIndex);
    return;
  }

  const media = event.target.closest(".showcase-media.has-image");
  if (!media || event.target.closest(".showcase-status")) return;

  openImageModal(media);
});

showcaseTrack.addEventListener("keydown", (event) => {
  const media = event.target.closest(".showcase-media.has-image");
  if (!media || (event.key !== "Enter" && event.key !== " ")) return;

  event.preventDefault();
  openImageModal(media);
});

document.querySelectorAll(".showcase-filter").forEach((button) => {
  button.addEventListener("click", () => {
    document.querySelector(".showcase-filter.active").classList.remove("active");
    button.classList.add("active");
    renderShowcase(button.dataset.showcaseFilter);
    trackEvent("Portafolio", "Filtrar proyectos", button.textContent.trim());
  });
});

document.querySelectorAll(".filter-button").forEach((button) => {
  button.addEventListener("click", () => {
    document.querySelector(".filter-button.active").classList.remove("active");
    button.classList.add("active");
    document.querySelectorAll(".project-card").forEach((card) => {
      const visible = button.dataset.filter === "all" || card.dataset.category === button.dataset.filter;
      card.classList.toggle("hidden", !visible);
    });
  });
});

const revealObserver = new IntersectionObserver(
  (entries) => {
    entries.forEach((entry) => {
      if (entry.isIntersecting) {
        entry.target.classList.add("visible");
        revealObserver.unobserve(entry.target);
      }
    });
  },
  { threshold: 0.11 },
);

document.querySelectorAll(".reveal").forEach((item) => revealObserver.observe(item));

const counterObserver = new IntersectionObserver(
  (entries) => {
    entries.forEach((entry) => {
      if (!entry.isIntersecting) return;

      const counter = entry.target;
      const target = Number(counter.dataset.count);
      const prefix = counter.dataset.prefix || "";
      const duration = 900;
      const start = performance.now();

      function updateCounter(now) {
        const progress = Math.min((now - start) / duration, 1);
        counter.textContent = `${prefix}${Math.round(target * progress)}`;
        if (progress < 1) requestAnimationFrame(updateCounter);
      }

      requestAnimationFrame(updateCounter);
      counterObserver.unobserve(counter);
    });
  },
  { threshold: 0.7 },
);

document.querySelectorAll("[data-count]").forEach((counter) => counterObserver.observe(counter));

window.addEventListener("scroll", () => {
  header.classList.toggle("scrolled", window.scrollY > 16);
});

menuToggle.addEventListener("click", () => {
  const open = siteNav.classList.toggle("open");
  menuToggle.setAttribute("aria-expanded", String(open));
});

siteNav.querySelectorAll("a").forEach((link) => {
  link.addEventListener("click", () => {
    trackEvent("Navegacion", "Click menu", link.textContent.trim());
    siteNav.classList.remove("open");
    menuToggle.setAttribute("aria-expanded", "false");
  });
});

const contactForm = document.querySelector(".contact-form");

contactForm?.addEventListener("submit", (event) => {
  if (window.swateckSecurity) return;
  event.preventDefault();
  const form = event.currentTarget;
  if (!form.reportValidity()) return;

  const data = new FormData(form);
  trackEvent("Contacto", "Formulario bloqueado sin endpoint seguro", data.get("company") || "Sin empresa");
  const note = form.querySelector(".form-note");
  note.textContent = "El formulario seguro no esta disponible. Escribeme por WhatsApp o LinkedIn mientras se restablece.";
  note.classList.add("form-error");
});

document.querySelectorAll('a[href$=".pdf"], a[download]').forEach((link) => {
  link.addEventListener("click", () => trackEvent("CV", "Descargar o abrir PDF", link.href));
});

document.querySelectorAll('a[href^="mailto:"], a[href^="tel:"], a[href*="wa.me"], a[href*="linkedin.com"], a[href*="github.com"]').forEach((link) => {
  link.addEventListener("click", () => trackEvent("Contacto", "Click enlace", link.textContent.trim() || link.href));
});

setupMatomoEngagementTracking();
