<?php
/**
 * Plugin Name: Swateck Security Guard
 * Description: Proteccion para formularios del portafolio: captcha, rate limiting, sanitizacion, cabeceras basicas y endpoint seguro.
 * Version: 1.1.0
 * Author: Swateck
 * Requires at least: 6.0
 * Requires PHP: 8.0
 * Text Domain: swateck-security-guard
 */

if (!defined('ABSPATH')) {
    exit;
}

final class Swateck_Security_Guard
{
    private const VERSION = '1.1.0';
    private const OPTION_NAME = 'swateck_security_guard_options';
    private const RULES_VERSION_OPTION = 'swateck_security_guard_rules_version';
    private const REST_NAMESPACE = 'swateck/v1';
    private const RATE_LIMIT_PREFIX = 'swateck_contact_rate_';
    private const LOGIN_LIMIT_PREFIX = 'swateck_login_rate_';
    private const CAPTCHA_PREFIX = 'swateck_captcha_';
    private const FORM_TOKEN_PREFIX = 'swateck_form_token_';
    private const DEFAULT_MAX_PER_HOUR = 5;
    private const DEFAULT_LOGIN_MAX_PER_HOUR = 8;
    private const SENSITIVE_QUERY_KEYS = [
        'name',
        'email',
        'message',
        'company',
        'website',
        'captcha_answer',
        'captcha_token',
        'form_token',
        'cf_turnstile_response',
        'replytocom',
    ];

    public static function init(): void
    {
        add_action('init', [self::class, 'apply_runtime_hardening'], 0);
        add_action('rest_api_init', [self::class, 'register_routes']);
        add_action('init', [self::class, 'force_https_redirect'], 1);
        add_action('template_redirect', [self::class, 'start_public_output_sanitizer'], -1);
        add_action('template_redirect', [self::class, 'handle_public_hardening_redirects'], 0);
        add_action('wp_enqueue_scripts', [self::class, 'enqueue_assets']);
        add_action('wp_head', [self::class, 'print_bootstrap'], 5);
        add_action('send_headers', [self::class, 'send_security_headers']);
        add_filter('xmlrpc_enabled', '__return_false');
        add_filter('rest_authentication_errors', [self::class, 'limit_rest_user_enumeration']);
        add_filter('rest_endpoints', [self::class, 'filter_rest_endpoints']);
        add_filter('the_generator', '__return_empty_string');
        remove_action('wp_head', 'wp_generator');
        remove_action('wp_head', 'wp_oembed_add_discovery_links');
        remove_action('wp_head', 'wp_oembed_add_host_js');
        remove_action('wp_head', 'feed_links', 2);
        remove_action('wp_head', 'feed_links_extra', 3);
        remove_action('wp_head', 'rsd_link');
        remove_action('wp_head', 'wlwmanifest_link');
        remove_action('wp_head', 'wp_shortlink_wp_head');
        add_action('do_feed', [self::class, 'disable_feeds'], 1);
        add_action('do_feed_rdf', [self::class, 'disable_feeds'], 1);
        add_action('do_feed_rss', [self::class, 'disable_feeds'], 1);
        add_action('do_feed_rss2', [self::class, 'disable_feeds'], 1);
        add_action('do_feed_atom', [self::class, 'disable_feeds'], 1);
        add_action('do_feed_rss2_comments', [self::class, 'disable_feeds'], 1);
        add_action('do_feed_atom_comments', [self::class, 'disable_feeds'], 1);
        add_filter('comments_open', '__return_false', 20, 2);
        add_filter('pings_open', '__return_false', 20, 2);
        add_filter('comments_array', '__return_empty_array', 10, 2);
        add_filter('pre_option_default_comment_status', [self::class, 'closed_option']);
        add_filter('pre_option_default_ping_status', [self::class, 'closed_option']);
        add_filter('elementor/frontend/print_google_fonts', '__return_false');
        add_action('login_form', [self::class, 'print_login_captcha']);
        add_filter('authenticate', [self::class, 'validate_login_security'], 30, 3);
        add_action('wp_login_failed', [self::class, 'increment_login_failures']);
        add_action('wp_login', [self::class, 'clear_login_failures'], 10, 2);
        add_filter('xmlrpc_methods', [self::class, 'disable_pingback_methods']);
        add_filter('user_contactmethods', [self::class, 'remove_user_contact_noise']);
        add_action('admin_menu', [self::class, 'register_settings_page']);
        add_action('admin_init', [self::class, 'register_settings']);
        add_action('admin_init', [self::class, 'maybe_install_server_rules']);
    }

    public static function activate(): void
    {
        if (!get_option(self::OPTION_NAME)) {
            add_option(self::OPTION_NAME, [
                'recipient_email' => get_option('admin_email'),
                'max_per_hour' => self::DEFAULT_MAX_PER_HOUR,
                'login_max_per_hour' => self::DEFAULT_LOGIN_MAX_PER_HOUR,
                'turnstile_site_key' => '',
                'turnstile_secret_key' => '',
                'enforce_csp' => 1,
            ]);
        }

        self::install_server_rules();
        update_option(self::RULES_VERSION_OPTION, self::VERSION, false);
    }

    public static function options(): array
    {
        $defaults = [
            'recipient_email' => get_option('admin_email'),
            'max_per_hour' => self::DEFAULT_MAX_PER_HOUR,
            'login_max_per_hour' => self::DEFAULT_LOGIN_MAX_PER_HOUR,
            'turnstile_site_key' => '',
            'turnstile_secret_key' => '',
            'enforce_csp' => 1,
        ];

        return wp_parse_args(get_option(self::OPTION_NAME, []), $defaults);
    }

    public static function register_routes(): void
    {
        register_rest_route(self::REST_NAMESPACE, '/contact-config', [
            'methods' => WP_REST_Server::READABLE,
            'callback' => [self::class, 'contact_config'],
            'permission_callback' => '__return_true',
        ]);

        register_rest_route(self::REST_NAMESPACE, '/contact', [
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => [self::class, 'handle_contact'],
            'permission_callback' => '__return_true',
            'args' => [
                'name' => ['required' => true],
                'email' => ['required' => true],
                'message' => ['required' => true],
            ],
        ]);
    }

    public static function enqueue_assets(): void
    {
        if (!self::is_portfolio_page()) {
            return;
        }

        $asset_url = plugin_dir_url(__FILE__) . 'assets/contact-security.js';
        $style_url = plugin_dir_url(__FILE__) . 'assets/contact-security.css';
        wp_enqueue_style('swateck-contact-security', $style_url, [], self::VERSION);
        wp_enqueue_script('swateck-contact-security', $asset_url, [], self::VERSION, true);
    }

    public static function apply_runtime_hardening(): void
    {
        @ini_set('expose_php', '0');
        @ini_set('session.cookie_httponly', '1');
        @ini_set('session.cookie_samesite', 'Lax');
        if (self::request_is_https()) {
            @ini_set('session.cookie_secure', '1');
        }

        self::block_suspicious_front_request();
    }

    public static function force_https_redirect(): void
    {
        if (self::request_is_https() || wp_doing_cron() || wp_doing_ajax()) {
            return;
        }

        $method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper(sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD']))) : 'GET';
        if (!in_array($method, ['GET', 'HEAD'], true)) {
            return;
        }

        $host = isset($_SERVER['HTTP_HOST']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_HOST'])) : '';
        $uri = isset($_SERVER['REQUEST_URI']) ? esc_url_raw(wp_unslash($_SERVER['REQUEST_URI'])) : '/';
        if ($host === '') {
            return;
        }

        wp_safe_redirect('https://' . $host . $uri, 301);
        exit;
    }

    public static function handle_public_hardening_redirects(): void
    {
        if (is_author() || self::is_sample_post()) {
            wp_safe_redirect(home_url('/'), 301);
            exit;
        }

        $query_keys = array_keys(wp_unslash($_GET));
        $blocked_keys = array_intersect($query_keys, self::SENSITIVE_QUERY_KEYS);
        if ($blocked_keys !== []) {
            wp_safe_redirect(remove_query_arg(array_values($blocked_keys)), 301);
            exit;
        }
    }

    public static function start_public_output_sanitizer(): void
    {
        if (is_admin() || wp_doing_ajax() || is_feed() || is_robots()) {
            return;
        }

        ob_start([self::class, 'sanitize_public_output']);
    }

    public static function sanitize_public_output(string $html): string
    {
        if (stripos($html, 'fonts.googleapis.com') === false && stripos($html, 'fonts.gstatic.com') === false) {
            return $html;
        }

        $patterns = [
            '#<link[^>]+href=[\'"]https://fonts\.googleapis\.com/[^\'"]+[\'"][^>]*>\s*#i',
            '#<link[^>]+href=[\'"]https://fonts\.gstatic\.com/?[\'"][^>]*>\s*#i',
            '#<link[^>]+rel=[\'"]preconnect[\'"][^>]+href=[\'"]https://fonts\.googleapis\.com/?[\'"][^>]*>\s*#i',
            '#<link[^>]+rel=[\'"]preconnect[\'"][^>]+href=[\'"]https://fonts\.gstatic\.com/?[\'"][^>]*>\s*#i',
            '#@import\s+url\([\'"]https://fonts\.googleapis\.com/[^)]+\);\s*#i',
        ];

        foreach ($patterns as $pattern) {
            $html = preg_replace($pattern, '', $html) ?? $html;
        }

        return $html;
    }

    public static function print_bootstrap(): void
    {
        if (!self::is_portfolio_page()) {
            return;
        }

        $config = [
            'endpoint' => esc_url_raw(rest_url(self::REST_NAMESPACE . '/contact')),
            'configEndpoint' => esc_url_raw(rest_url(self::REST_NAMESPACE . '/contact-config')),
        ];

        echo '<script>window.swateckSecurity=' . wp_json_encode($config) . ';</script>' . PHP_EOL;
    }

    public static function contact_config(): WP_REST_Response
    {
        $challenge = self::create_math_challenge();
        $options = self::options();

        $response = new WP_REST_Response([
            'endpoint' => esc_url_raw(rest_url(self::REST_NAMESPACE . '/contact')),
            'formToken' => self::create_form_token(),
            'challenge' => $challenge['question'],
            'challengeToken' => $challenge['token'],
            'turnstileSiteKey' => sanitize_text_field((string) $options['turnstile_site_key']),
        ], 200);
        $response->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');

        return $response;
    }

    public static function handle_contact(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $form_token = sanitize_text_field((string) $request->get_param('form_token'));
        if (!self::verify_form_token($form_token)) {
            return new WP_Error('swateck_invalid_nonce', 'La sesion del formulario expiro. Recarga la pagina e intenta de nuevo.', ['status' => 403]);
        }

        if (!self::passes_rate_limit()) {
            return new WP_Error('swateck_rate_limited', 'Se detectaron demasiados intentos. Intenta de nuevo mas tarde.', ['status' => 429]);
        }
        self::increment_rate_limit();

        $honeypot = sanitize_text_field((string) $request->get_param('website'));
        if ($honeypot !== '') {
            return new WP_REST_Response(['ok' => true], 202);
        }

        $name = self::clean_text((string) $request->get_param('name'), 80);
        $company = self::clean_text((string) $request->get_param('company'), 120);
        $email = sanitize_email((string) $request->get_param('email'));
        $message = self::clean_textarea((string) $request->get_param('message'), 1600);

        if ($name === '' || $email === '' || $message === '') {
            return new WP_Error('swateck_missing_fields', 'Completa nombre, email y mensaje.', ['status' => 400]);
        }

        if (!is_email($email)) {
            return new WP_Error('swateck_invalid_email', 'El correo no parece valido.', ['status' => 400]);
        }

        if (self::looks_malicious($name . ' ' . $company . ' ' . $message)) {
            return new WP_Error('swateck_rejected_payload', 'El mensaje contiene patrones no permitidos.', ['status' => 400]);
        }

        $turnstile_token = sanitize_text_field((string) $request->get_param('cf_turnstile_response'));
        $captcha_answer = sanitize_text_field((string) $request->get_param('captcha_answer'));
        $captcha_token = sanitize_text_field((string) $request->get_param('captcha_token'));

        $options = self::options();
        if (!empty($options['turnstile_secret_key'])) {
            $turnstile = self::verify_turnstile($turnstile_token);
            if (is_wp_error($turnstile)) {
                return $turnstile;
            }
        } elseif (!self::verify_math_challenge($captcha_token, $captcha_answer)) {
            return new WP_Error('swateck_invalid_captcha', 'La validacion anti-spam no coincide.', ['status' => 400]);
        }

        $recipient = sanitize_email((string) $options['recipient_email']);
        if (!$recipient || !is_email($recipient)) {
            $recipient = get_option('admin_email');
        }

        $subject = sprintf('Contacto portafolio - %s', $name);
        $body = implode("\n", [
            'Nuevo mensaje desde camilosanchezp.com',
            '',
            'Nombre: ' . $name,
            'Empresa: ' . ($company ?: 'No indicada'),
            'Email: ' . $email,
            'IP: ' . self::client_ip(),
            'Fecha: ' . current_time('mysql'),
            '',
            'Mensaje:',
            $message,
        ]);
        $headers = [
            'Content-Type: text/plain; charset=UTF-8',
            'Reply-To: ' . $name . ' <' . $email . '>',
        ];

        $sent = wp_mail($recipient, $subject, $body, $headers);
        if (!$sent) {
            return new WP_Error('swateck_mail_failed', 'No fue posible enviar el mensaje en este momento.', ['status' => 500]);
        }

        return new WP_REST_Response([
            'ok' => true,
            'message' => 'Mensaje enviado correctamente.',
        ], 200);
    }

    public static function send_security_headers(): void
    {
        if (headers_sent()) {
            return;
        }

        header_remove('X-Powered-By');
        header_remove('X-Pingback');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        header('X-Permitted-Cross-Domain-Policies: none');
        header('Cross-Origin-Resource-Policy: same-origin');
        self::send_csp_header();
        if (self::request_is_https()) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }

    public static function limit_rest_user_enumeration($result)
    {
        if (!empty($result)) {
            return $result;
        }

        $route = isset($_SERVER['REQUEST_URI']) ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'])) : '';
        if (str_contains($route, '/wp-json/wp/v2/users') && !current_user_can('list_users')) {
            return new WP_Error('rest_forbidden_user_list', 'No autorizado.', ['status' => 401]);
        }

        return $result;
    }

    public static function filter_rest_endpoints(array $endpoints): array
    {
        if (!current_user_can('edit_posts')) {
            unset($endpoints['/oembed/1.0/embed'], $endpoints['/oembed/1.0/proxy']);
        }

        if (!current_user_can('list_users')) {
            foreach (array_keys($endpoints) as $route) {
                if (str_starts_with($route, '/wp/v2/users')) {
                    unset($endpoints[$route]);
                }
            }
        }

        return $endpoints;
    }

    public static function disable_feeds(): void
    {
        status_header(410);
        nocache_headers();
        wp_die('Los feeds publicos estan deshabilitados en este sitio.', 'Feed deshabilitado', ['response' => 410]);
    }

    public static function closed_option(): string
    {
        return 'closed';
    }

    public static function print_login_captcha(): void
    {
        if (self::login_is_blocked()) {
            echo '<p class="message"><strong>Seguridad:</strong> demasiados intentos recientes desde esta IP. Intenta de nuevo mas tarde.</p>';
        }

        $challenge = self::create_math_challenge();
        ?>
        <p>
            <label for="swateck_login_captcha">Validacion de seguridad<br>
                <input type="text" name="swateck_login_captcha" id="swateck_login_captcha" class="input" value="" size="20" autocomplete="off" inputmode="numeric" placeholder="<?php echo esc_attr($challenge['question']); ?>" required>
            </label>
            <input type="hidden" name="swateck_login_captcha_token" value="<?php echo esc_attr($challenge['token']); ?>">
        </p>
        <?php
    }

    public static function validate_login_security($user, string $username, string $password)
    {
        if (self::login_is_blocked()) {
            return new WP_Error('swateck_login_blocked', '<strong>ERROR</strong>: Demasiados intentos. Intenta de nuevo mas tarde.');
        }

        if ($username === '' && $password === '') {
            return $user;
        }

        $answer = isset($_POST['swateck_login_captcha']) ? sanitize_text_field(wp_unslash($_POST['swateck_login_captcha'])) : '';
        $token = isset($_POST['swateck_login_captcha_token']) ? sanitize_text_field(wp_unslash($_POST['swateck_login_captcha_token'])) : '';

        if (!self::verify_math_challenge($token, $answer)) {
            self::increment_login_failures();
            return new WP_Error('swateck_login_captcha_failed', '<strong>ERROR</strong>: La validacion de seguridad no coincide.');
        }

        return $user;
    }

    public static function increment_login_failures(): void
    {
        $key = self::login_limit_key();
        $attempts = (int) get_transient($key);
        set_transient($key, $attempts + 1, HOUR_IN_SECONDS);
    }

    public static function clear_login_failures(string $user_login = '', ?WP_User $user = null): void
    {
        delete_transient(self::login_limit_key());
    }

    public static function disable_pingback_methods(array $methods): array
    {
        unset($methods['pingback.ping'], $methods['pingback.extensions.getPingbacks']);
        return $methods;
    }

    public static function remove_user_contact_noise(array $methods): array
    {
        unset($methods['aim'], $methods['yim'], $methods['jabber']);
        return $methods;
    }

    public static function register_settings_page(): void
    {
        add_options_page(
            'Swateck Security Guard',
            'Swateck Security',
            'manage_options',
            'swateck-security-guard',
            [self::class, 'render_settings_page']
        );
    }

    public static function register_settings(): void
    {
        register_setting('swateck_security_guard', self::OPTION_NAME, [
            'type' => 'array',
            'sanitize_callback' => [self::class, 'sanitize_options'],
        ]);
    }

    public static function sanitize_options(array $input): array
    {
        return [
            'recipient_email' => sanitize_email((string) ($input['recipient_email'] ?? get_option('admin_email'))),
            'max_per_hour' => max(1, min(60, absint($input['max_per_hour'] ?? self::DEFAULT_MAX_PER_HOUR))),
            'login_max_per_hour' => max(1, min(60, absint($input['login_max_per_hour'] ?? self::DEFAULT_LOGIN_MAX_PER_HOUR))),
            'turnstile_site_key' => sanitize_text_field((string) ($input['turnstile_site_key'] ?? '')),
            'turnstile_secret_key' => sanitize_text_field((string) ($input['turnstile_secret_key'] ?? '')),
            'enforce_csp' => empty($input['enforce_csp']) ? 0 : 1,
        ];
    }

    public static function maybe_install_server_rules(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        if (get_option(self::RULES_VERSION_OPTION) === self::VERSION) {
            return;
        }

        self::install_server_rules();
        update_option(self::RULES_VERSION_OPTION, self::VERSION, false);
    }

    public static function render_settings_page(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        $options = self::options();
        ?>
        <div class="wrap">
            <h1>Swateck Security Guard</h1>
            <p>Proteccion del formulario del portafolio con validacion, rate limiting y CAPTCHA.</p>
            <form method="post" action="options.php">
                <?php settings_fields('swateck_security_guard'); ?>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="recipient_email">Correo receptor</label></th>
                        <td><input name="<?php echo esc_attr(self::OPTION_NAME); ?>[recipient_email]" id="recipient_email" type="email" class="regular-text" value="<?php echo esc_attr($options['recipient_email']); ?>"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="max_per_hour">Intentos por IP por hora</label></th>
                        <td><input name="<?php echo esc_attr(self::OPTION_NAME); ?>[max_per_hour]" id="max_per_hour" type="number" min="1" max="60" value="<?php echo esc_attr((string) $options['max_per_hour']); ?>"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="login_max_per_hour">Intentos de login por IP por hora</label></th>
                        <td><input name="<?php echo esc_attr(self::OPTION_NAME); ?>[login_max_per_hour]" id="login_max_per_hour" type="number" min="1" max="60" value="<?php echo esc_attr((string) $options['login_max_per_hour']); ?>"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="turnstile_site_key">Cloudflare Turnstile site key</label></th>
                        <td><input name="<?php echo esc_attr(self::OPTION_NAME); ?>[turnstile_site_key]" id="turnstile_site_key" type="text" class="regular-text" value="<?php echo esc_attr($options['turnstile_site_key']); ?>"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="turnstile_secret_key">Cloudflare Turnstile secret key</label></th>
                        <td><input name="<?php echo esc_attr(self::OPTION_NAME); ?>[turnstile_secret_key]" id="turnstile_secret_key" type="password" class="regular-text" value="<?php echo esc_attr($options['turnstile_secret_key']); ?>"></td>
                    </tr>
                    <tr>
                        <th scope="row">Content Security Policy</th>
                        <td>
                            <label>
                                <input name="<?php echo esc_attr(self::OPTION_NAME); ?>[enforce_csp]" type="checkbox" value="1" <?php checked((int) $options['enforce_csp'], 1); ?>>
                                Aplicar CSP en modo obligatorio. Desmarcar solo si un constructor visual rompe recursos del sitio.
                            </label>
                        </td>
                    </tr>
                </table>
                <?php submit_button('Guardar seguridad'); ?>
            </form>
        </div>
        <?php
    }

    private static function is_portfolio_page(): bool
    {
        return is_front_page() || is_page('cv') || is_page(2);
    }

    private static function clean_text(string $value, int $max_length): string
    {
        $value = sanitize_text_field(wp_unslash($value));
        $value = preg_replace('/\s+/', ' ', $value) ?? '';
        return self::limit_string(trim($value), $max_length);
    }

    private static function clean_textarea(string $value, int $max_length): string
    {
        $value = sanitize_textarea_field(wp_unslash($value));
        return self::limit_string(trim($value), $max_length);
    }

    private static function limit_string(string $value, int $max_length): string
    {
        if (function_exists('mb_substr')) {
            return mb_substr($value, 0, $max_length);
        }

        return substr($value, 0, $max_length);
    }

    private static function looks_malicious(string $value): bool
    {
        $patterns = [
            '/<\s*script/i',
            '/javascript\s*:/i',
            '/on\w+\s*=/i',
            '/union\s+select/i',
            '/\bor\b\s+[\'"]?1[\'"]?\s*=\s*[\'"]?1/i',
            '/\band\b\s+[\'"]?1[\'"]?\s*=\s*[\'"]?1/i',
            '/--\s*$/',
            '/sleep\s*\(/i',
            '/benchmark\s*\(/i',
            '/\.\.\//',
            '/%2e%2e/i',
            '/etc\/passwd/i',
            '/wp-config\.php/i',
            '/base64_decode\s*\(/i',
            '/<\?php/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $value)) {
                return true;
            }
        }

        return false;
    }

    private static function block_suspicious_front_request(): void
    {
        if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
            return;
        }

        $method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper(sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD']))) : 'GET';
        if (!in_array($method, ['GET', 'HEAD'], true)) {
            return;
        }

        $uri = isset($_SERVER['REQUEST_URI']) ? (string) wp_unslash($_SERVER['REQUEST_URI']) : '';
        $query = isset($_SERVER['QUERY_STRING']) ? (string) wp_unslash($_SERVER['QUERY_STRING']) : '';
        if ($uri === '' && $query === '') {
            return;
        }

        $decoded = rawurldecode(rawurldecode($uri . ' ' . $query));
        if (!self::looks_malicious($decoded)) {
            return;
        }

        status_header(403);
        nocache_headers();
        exit('Solicitud bloqueada por seguridad.');
    }

    private static function is_sample_post(): bool
    {
        if (!is_singular('post')) {
            return false;
        }

        $slug = (string) get_post_field('post_name', get_queried_object_id());
        return $slug === 'hola-mundo' || $slug === 'hello-world';
    }

    private static function send_csp_header(): void
    {
        $options = self::options();
        $header = empty($options['enforce_csp']) ? 'Content-Security-Policy-Report-Only' : 'Content-Security-Policy';
        header($header . ': ' . self::content_security_policy());
    }

    private static function content_security_policy(): string
    {
        return implode('; ', [
            "default-src 'self' https: data: blob:",
            "script-src 'self' 'unsafe-inline' 'unsafe-eval' https: data: blob:",
            "style-src 'self' 'unsafe-inline' https:",
            "img-src 'self' data: blob: https:",
            "font-src 'self' data: https:",
            "connect-src 'self' https: data: blob:",
            "frame-src 'self' https:",
            "child-src 'self' https: blob:",
            "worker-src 'self' blob:",
            "media-src 'self' https: data:",
            "manifest-src 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self' https: mailto:",
            "frame-ancestors 'self'",
            'upgrade-insecure-requests',
        ]);
    }

    private static function install_server_rules(): void
    {
        if (!defined('ABSPATH')) {
            return;
        }

        $htaccess = ABSPATH . '.htaccess';
        if (file_exists($htaccess) && !is_writable($htaccess)) {
            return;
        }

        if (!file_exists($htaccess) && !is_writable(ABSPATH)) {
            return;
        }

        if (!function_exists('insert_with_markers')) {
            require_once ABSPATH . 'wp-admin/includes/misc.php';
        }

        if (!function_exists('insert_with_markers')) {
            return;
        }

        insert_with_markers($htaccess, 'Swateck Security Guard', self::server_rules());
    }

    private static function server_rules(): array
    {
        return [
            '<IfModule mod_rewrite.c>',
            'RewriteEngine On',
            'RewriteCond %{HTTPS} !=on',
            'RewriteCond %{HTTP:X-Forwarded-Proto} !https',
            'RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]',
            '</IfModule>',
            '',
            '<IfModule mod_headers.c>',
            'Header always unset X-Powered-By',
            'Header always unset X-Pingback',
            'Header always set X-Content-Type-Options "nosniff"',
            'Header always set X-Frame-Options "SAMEORIGIN"',
            'Header always set Referrer-Policy "strict-origin-when-cross-origin"',
            'Header always set Permissions-Policy "camera=(), microphone=(), geolocation=()"',
            'Header always set X-Permitted-Cross-Domain-Policies "none"',
            'Header always set Cross-Origin-Resource-Policy "same-origin"',
            'Header always set Strict-Transport-Security "max-age=31536000; includeSubDomains"',
            'Header always set Content-Security-Policy "' . self::content_security_policy() . '"',
            '</IfModule>',
            '',
            '<IfModule mod_php.c>',
            'php_flag expose_php Off',
            'php_value session.cookie_httponly 1',
            'php_value session.cookie_samesite Lax',
            '</IfModule>',
            '',
            '<Files "xmlrpc.php">',
            'Require all denied',
            '</Files>',
        ];
    }

    private static function create_math_challenge(): array
    {
        $a = random_int(2, 9);
        $b = random_int(2, 9);
        $answer = (string) ($a + $b);
        $token = wp_generate_password(32, false, false);
        set_transient(self::CAPTCHA_PREFIX . hash('sha256', $token), [
            'answer' => $answer,
            'ip' => self::client_ip(),
        ], 20 * MINUTE_IN_SECONDS);

        return [
            'question' => sprintf('%d + %d', $a, $b),
            'token' => $token,
        ];
    }

    private static function create_form_token(): string
    {
        $token = wp_generate_password(32, false, false);
        set_transient(self::FORM_TOKEN_PREFIX . hash('sha256', $token), self::client_ip(), 20 * MINUTE_IN_SECONDS);

        return $token;
    }

    private static function verify_form_token(string $token): bool
    {
        if ($token === '') {
            return false;
        }

        $key = self::FORM_TOKEN_PREFIX . hash('sha256', $token);
        $ip = get_transient($key);
        delete_transient($key);

        return is_string($ip) && $ip === self::client_ip();
    }

    private static function verify_math_challenge(string $token, string $answer): bool
    {
        if ($token === '') {
            return false;
        }

        $key = self::CAPTCHA_PREFIX . hash('sha256', $token);
        $challenge = get_transient($key);
        delete_transient($key);

        if (!is_array($challenge) || empty($challenge['answer'])) {
            return false;
        }

        if (!empty($challenge['ip']) && $challenge['ip'] !== self::client_ip()) {
            return false;
        }

        return hash_equals((string) $challenge['answer'], trim($answer));
    }

    private static function verify_turnstile(string $token): bool|WP_Error
    {
        if ($token === '') {
            return new WP_Error('swateck_missing_turnstile', 'Completa la verificacion de seguridad.', ['status' => 400]);
        }

        $options = self::options();
        $response = wp_remote_post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
            'timeout' => 10,
            'body' => [
                'secret' => $options['turnstile_secret_key'],
                'response' => $token,
                'remoteip' => self::client_ip(),
            ],
        ]);

        if (is_wp_error($response)) {
            return new WP_Error('swateck_turnstile_unavailable', 'No fue posible validar el CAPTCHA.', ['status' => 503]);
        }

        $body = json_decode((string) wp_remote_retrieve_body($response), true);
        if (!is_array($body) || empty($body['success'])) {
            return new WP_Error('swateck_turnstile_failed', 'La verificacion de seguridad no fue aprobada.', ['status' => 400]);
        }

        return true;
    }

    private static function passes_rate_limit(): bool
    {
        $key = self::rate_limit_key();
        $attempts = (int) get_transient($key);
        $options = self::options();
        return $attempts < (int) $options['max_per_hour'];
    }

    private static function increment_rate_limit(): void
    {
        $key = self::rate_limit_key();
        $attempts = (int) get_transient($key);
        set_transient($key, $attempts + 1, HOUR_IN_SECONDS);
    }

    private static function login_is_blocked(): bool
    {
        $options = self::options();
        return (int) get_transient(self::login_limit_key()) >= (int) $options['login_max_per_hour'];
    }

    private static function rate_limit_key(): string
    {
        return self::RATE_LIMIT_PREFIX . md5(self::client_ip());
    }

    private static function login_limit_key(): string
    {
        return self::LOGIN_LIMIT_PREFIX . md5(self::client_ip());
    }

    private static function client_ip(): string
    {
        $candidates = [
            'HTTP_CF_CONNECTING_IP',
            'HTTP_X_FORWARDED_FOR',
            'REMOTE_ADDR',
        ];

        foreach ($candidates as $header) {
            if (empty($_SERVER[$header])) {
                continue;
            }

            $value = sanitize_text_field(wp_unslash($_SERVER[$header]));
            $ip = trim(explode(',', $value)[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP)) {
                return $ip;
            }
        }

        return '0.0.0.0';
    }

    private static function request_is_https(): bool
    {
        if (is_ssl()) {
            return true;
        }

        $forwarded_proto = isset($_SERVER['HTTP_X_FORWARDED_PROTO']) ? strtolower(sanitize_text_field(wp_unslash($_SERVER['HTTP_X_FORWARDED_PROTO']))) : '';
        $forwarded_ssl = isset($_SERVER['HTTP_X_FORWARDED_SSL']) ? strtolower(sanitize_text_field(wp_unslash($_SERVER['HTTP_X_FORWARDED_SSL']))) : '';

        return $forwarded_proto === 'https' || $forwarded_ssl === 'on';
    }
}

register_activation_hook(__FILE__, ['Swateck_Security_Guard', 'activate']);
Swateck_Security_Guard::init();
