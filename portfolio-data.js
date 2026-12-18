/*
 * Vitrina editable del portafolio.
 *
 * Para cargar un nuevo proyecto, duplica uno de los objetos y cambia sus datos.
 * - kind: "bi", "app" o "data"
 * - image: agrega la ruta de una captura, por ejemplo "assets/proyectos/mi-dashboard.jpg"
 * - images: agrega varias capturas si el proyecto debe mostrarse como galería interna
 * - url: agrega el enlace público de Power BI, demo o repositorio cuando esté disponible
 * - project: conecta la tarjeta con un caso detallado del modal en script.js
 */
window.portfolioItems = [
  {
    kind: "bi",
    label: "BUSINESS INTELLIGENCE · POWER BI",
    title: "Suite de dashboards ejecutivos",
    description:
      "Soluciones de Business Intelligence para convertir datos operativos, comerciales y de eficiencia en indicadores accionables, con modelos Power BI orientados al seguimiento, control y toma de decisiones.",
    technologies: ["Power BI", "DAX", "Modelado", "KPIs"],
    status: "Caso destacado",
    images: [
      "assets/PBI0-atlantic-ventas.webp",
      "assets/PBI2.webp",
      "assets/PBI1.webp",
      "assets/PBI3.webp",
      "assets/PBI4.webp",
      "assets/PBI5.webp",
    ],
    url: "",
    project: "performance",
    visual: "dashboard",
  },
  {
    kind: "app",
    label: "APP · VENTAS POR WHATSAPP + IA",
    title: "SwaFlow",
    description:
      "Plataforma para centralizar conversaciones de WhatsApp, automatizar la bienvenida, alternar entre IA y atención humana, y convertir el inbox en una operación comercial trazable.",
    technologies: ["WhatsApp", "IA", "CRM", "Ventas"],
    status: "Ventas conversacionales",
    images: [
      "assets/swaflow-inbox.webp",
      "assets/swaflow-ia-config.webp",
      "assets/swaflow-funnels.webp",
      "assets/swaflow-integrations.webp",
      "assets/swaflow-settings.webp",
    ],
    url: "",
    project: "swaflow",
    visual: "app",
  },
  {
    kind: "app",
    label: "APP · ASISTENTE IA",
    title: "IA Parents",
    description:
      "Asesor virtual de crianza con orientación por etapa, recomendaciones prácticas y experiencia móvil enfocada en acompañamiento 24/7.",
    technologies: ["IA", "UX", "Mobile", "Asistente"],
    status: "Aplicación IA",
    image: "assets/ia-parents.webp",
    fit: "contain",
    url: "",
    project: "iaParents",
    visual: "app",
  },
  {
    kind: "app",
    label: "APP · GESTIÓN INTERNA",
    title: "SIGAR",
    description: "Portal empresarial para centralizar procesos, seguimiento y reportes operativos.",
    technologies: ["Web App", "UX", "Reporting"],
    status: "Aplicación web",
    image: "",
    url: "",
    project: "sigar",
    visual: "app",
  },
  {
    kind: "app",
    label: "APP · EXPERIENCIA WEB",
    title: "My Little World",
    description:
      "Sitio web educativo con experiencia visual cálida, navegación clara y secciones orientadas a comunicar metodología, admisiones, propuesta pedagógica y confianza para familias.",
    technologies: ["Frontend", "UX", "Responsive", "Educación"],
    status: "Sitio educativo",
    images: [
      "assets/my-little-world-1.webp",
      "assets/my-little-world-2.webp",
      "assets/my-little-world-3.webp",
      "assets/my-little-world-4.webp",
    ],
    url: "",
    project: "world",
    visual: "world",
  },
];
