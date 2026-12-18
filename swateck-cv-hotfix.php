<?php
/**
 * Plugin Name: Swateck CV Hotfix
 * Description: Correcciones de salida para enlaces del CV, recursos HTTPS e iconos de contacto.
 * Version: 1.1.0
 * Author: Swateck
 */

if (!defined('ABSPATH')) {
    exit;
}

function swateck_cv_hotfix_contact_icons(): string
{
    return <<<'HTML'
<div class="hero-contact" aria-label="Canales de contacto">
  <div class="contact-icon-row">
    <a class="contact-icon" href="mailto:jeinnk1@hotmail.com" aria-label="Enviar correo" title="Correo">
      <svg viewBox="0 0 24 24" aria-hidden="true">
        <path d="M4.5 6.5h15v11h-15z" />
        <path d="m5 7 7 5.4 7-5.4" />
      </svg>
    </a>
    <a class="contact-icon" href="https://wa.me/573193187250" target="_blank" rel="noreferrer" aria-label="Abrir WhatsApp" title="WhatsApp">
      <svg viewBox="0 0 24 24" aria-hidden="true">
        <path d="M5.2 19.2 6.4 16a7.2 7.2 0 1 1 2.8 2.6z" />
        <path d="M9.3 8.8c.2-.5.4-.6.7-.6h.5c.2 0 .4.1.5.4l.7 1.6c.1.3.1.5-.1.7l-.4.5c.6 1.1 1.4 2 2.6 2.6l.6-.5c.2-.2.4-.2.7-.1l1.5.7c.3.1.4.3.4.6v.4c0 .5-.3.8-.8 1a4 4 0 0 1-1.6.2c-2.8-.4-5.4-2.9-5.8-5.8a4 4 0 0 1 .2-1.7z" />
      </svg>
    </a>
    <a class="contact-icon" href="https://www.linkedin.com/in/camilo-s%C3%A1nchez-86b271163" target="_blank" rel="noreferrer" aria-label="Abrir LinkedIn" title="LinkedIn">
      <svg viewBox="0 0 24 24" aria-hidden="true">
        <path d="M6.5 10v7.5" />
        <path d="M6.5 6.5v.1" />
        <path d="M11 17.5V10" />
        <path d="M11 13.1c0-1.8 1.2-3.2 3-3.2 2 0 3.2 1.3 3.2 3.7v3.9" />
      </svg>
    </a>
  </div>
  <p>Colombia</p>
</div>
HTML;
}

function swateck_cv_hotfix_contact_link(string $href, string $label, string $icon): string
{
    $target = str_starts_with($href, 'http') ? ' target="_blank" rel="noreferrer"' : '';

    return sprintf(
        '<a href="%s"%s><span aria-hidden="true">%s</span>%s</a>',
        esc_url($href),
        $target,
        $icon,
        esc_html($label)
    );
}

function swateck_cv_hotfix_css(): string
{
    return <<<'HTML'
<style id="swateck-cv-hotfix-css">
  a,
  a:visited,
  a:hover,
  a:focus,
  a:active {
    text-decoration: none !important;
  }

  a:focus-visible {
    outline: 2px solid rgba(79, 163, 255, 0.78);
    outline-offset: 4px;
  }

  .hero-contact {
    display: grid;
    gap: 12px;
    justify-items: end;
    text-align: right;
  }

  .contact-icon-row {
    display: flex;
    flex-wrap: wrap;
    justify-content: flex-end;
    gap: 10px;
  }

  .contact-icon {
    display: grid;
    width: 42px;
    height: 42px;
    place-items: center;
    border: 1px solid rgba(79, 163, 255, 0.34);
    border-radius: 14px;
    background: radial-gradient(circle at 30% 20%, rgba(130, 194, 255, 0.18), transparent 46%), rgba(79, 163, 255, 0.08);
    color: #dfeeff !important;
    transition: transform 0.2s ease, border-color 0.2s ease, background 0.2s ease, color 0.2s ease;
  }

  .contact-icon svg {
    width: 19px;
    height: 19px;
    fill: none;
    stroke: currentColor;
    stroke-linecap: round;
    stroke-linejoin: round;
    stroke-width: 1.8;
  }

  .contact-icon:hover {
    border-color: rgba(79, 163, 255, 0.78);
    background: rgba(79, 163, 255, 0.16);
    color: #4fa3ff !important;
    transform: translateY(-2px);
  }

  .contact-links span {
    display: grid;
    width: 24px;
    height: 24px;
    place-items: center;
    border: 1px solid rgba(79, 163, 255, 0.26);
    border-radius: 8px;
    background: rgba(79, 163, 255, 0.09);
    color: #4fa3ff;
  }

  .contact-links svg {
    width: 14px;
    height: 14px;
    fill: none;
    stroke: currentColor;
    stroke-linecap: round;
    stroke-linejoin: round;
    stroke-width: 1.8;
  }

  @media (max-width: 760px) {
    .hero-contact {
      justify-items: start;
      text-align: left;
    }

    .contact-icon-row {
      justify-content: flex-start;
    }
  }
</style>
HTML;
}

add_action('template_redirect', static function (): void {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron() || is_feed()) {
        return;
    }

    ob_start(static function (string $html): string {
        $replacements = [
            'class="button button-ghost" https://camilosanchez.swateck.com/cv/' => 'class="button button-ghost" href="https://camilosanchezp.com/cv/"',
            'class="button button-outline" https://camilosanchez.swateck.com/cv/' => 'class="button button-outline" href="https://camilosanchezp.com/cv/"',
            'href="http://www.linkedin.com/in/camilo-s%C3%A1nchez-86b271163"' => 'href="https://www.linkedin.com/in/camilo-s%C3%A1nchez-86b271163"',
            "href='http://camilosanchez.swateck.com/" => "href='https://camilosanchezp.com/",
            'href="http://camilosanchez.swateck.com/' => 'href="https://camilosanchezp.com/',
            "src='http://camilosanchez.swateck.com/" => "src='https://camilosanchezp.com/",
            'src="http://camilosanchez.swateck.com/' => 'src="https://camilosanchezp.com/',
            '<a href="mailto:jeinnk1@hotmail.com"><span>✉</span> jeinnk1@hotmail.com</a>' => swateck_cv_hotfix_contact_link('mailto:jeinnk1@hotmail.com', 'Correo', '<svg viewBox="0 0 24 24"><path d="M4.5 6.5h15v11h-15z" /><path d="m5 7 7 5.4 7-5.4" /></svg>'),
            '<a href="https://www.linkedin.com/in/camilo-sanchez" target="_blank" rel="noreferrer"><span>in</span> LinkedIn</a>' => swateck_cv_hotfix_contact_link('https://www.linkedin.com/in/camilo-s%C3%A1nchez-86b271163', 'LinkedIn', '<svg viewBox="0 0 24 24"><path d="M6.5 10v7.5" /><path d="M6.5 6.5v.1" /><path d="M11 17.5V10" /><path d="M11 13.1c0-1.8 1.2-3.2 3-3.2 2 0 3.2 1.3 3.2 3.7v3.9" /></svg>'),
            '<a href="https://wa.me/573193187250" target="_blank" rel="noreferrer"><span>wa</span> WhatsApp</a>' => swateck_cv_hotfix_contact_link('https://wa.me/573193187250', 'WhatsApp', '<svg viewBox="0 0 24 24"><path d="M5.2 19.2 6.4 16a7.2 7.2 0 1 1 2.8 2.6z" /><path d="M9.3 8.8c.2-.5.4-.6.7-.6h.5c.2 0 .4.1.5.4l.7 1.6c.1.3.1.5-.1.7l-.4.5c.6 1.1 1.4 2 2.6 2.6l.6-.5c.2-.2.4-.2.7-.1l1.5.7c.3.1.4.3.4.6v.4c0 .5-.3.8-.8 1a4 4 0 0 1-1.6.2c-2.8-.4-5.4-2.9-5.8-5.8a4 4 0 0 1 .2-1.7z" /></svg>'),
        ];

        $html = strtr($html, $replacements);

        if (str_contains($html, 'class="hero-contact"') && !str_contains($html, 'contact-icon-row')) {
            $html = preg_replace(
                '/<div class="hero-contact"[^>]*>.*?<p>Colombia<\/p>\s*<\/div>/s',
                swateck_cv_hotfix_contact_icons(),
                $html,
                1
            ) ?? $html;
        }

        if (!str_contains($html, 'swateck-cv-hotfix-css') && str_contains($html, '</head>')) {
            $html = str_replace('</head>', swateck_cv_hotfix_css() . "\n</head>", $html);
        }

        return $html;
    });
}, -1);
