<?php
namespace ProgramadorWeb\Umbral;
defined('ABSPATH') || exit;

const HOST = 'https://umbral.programador-web.com';
const OPTION = 'umbral_anti_spam_forms';
const FORM_MARKUP = [
    'span' => ['class' => true, 'style' => true, 'data-site' => true],
    'input' => ['type' => true, 'id' => true, 'name' => true, 'value' => true],
];
const FORMS = ['comments', 'registration', 'recovery', 'contact'];

require_once __DIR__ . '/messages.php';

function origin(): string {
    // Use the canonical WordPress setting, never an incoming Host or Referer.
    $url = wp_parse_url(get_option('home'));
    if (($url['scheme'] ?? '') !== 'https' || empty($url['host'])) {
        return '';
    }
    $port = $url['port'] ?? 443;
    return 'https://' . strtolower($url['host']) . ($port === 443 ? '' : ':' . $port);
}

function active(string $name): bool {
    return !empty(get_option(OPTION, [])[$name]['enabled']);
}

function widget(string $name): string {
    if (!active($name)) {
        return '';
    }
    wp_enqueue_script('pw-umbral', HOST . '/embed.js', [], '1.0.0', ['in_footer' => true, 'strategy' => 'defer']);
    if ($name === 'contact') {
        wp_enqueue_script('pw-umbral-cf7', plugins_url('reset.js', __FILE__), [], '1.0.0', true);
    }
    $public = get_option(OPTION, [])[$name]['site'];
    $nonce = is_user_logged_in()
        ? '<input type="hidden" name="_umbral_anti_spam_nonce" value="'
            . esc_attr(wp_create_nonce('umbral_anti_spam_' . $name)) . '">' : '';
    return $nonce . '<span class="pw-captcha" style="display:block" data-site="' . esc_attr($public) . '"></span>';
}

function posted_token(string $name) {
    // Signed-in requests also bind the form to the active WordPress session.
    // Guests have no WordPress session. Umbral verifies their one-time token below.
    if (is_user_logged_in() && (!isset($_POST['_umbral_anti_spam_nonce'])
        || !is_string($_POST['_umbral_anti_spam_nonce'])
        || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_umbral_anti_spam_nonce'])), 'umbral_anti_spam_' . $name))) {
        return null;
    }
    if (!isset($_POST['pw-captcha-response']) || !is_string($_POST['pw-captcha-response'])) {
        return null;
    }
    return sanitize_text_field(wp_unslash($_POST['pw-captcha-response']));
}

function storage_key(string $name, string $site): string {
    $context = 'pw-umbral/' . get_current_blog_id() . '/' . $name . '/' . $site;
    return hash_hkdf('sha256', wp_salt('auth'), SODIUM_CRYPTO_SECRETBOX_KEYBYTES, $context);
}

function open_secret(string $name, array $row): string {
    $bytes = base64_decode($row['sealed'] ?? '', true);
    if (!$bytes || !function_exists('sodium_crypto_secretbox_open')
        || strlen($bytes) !== SODIUM_CRYPTO_SECRETBOX_NONCEBYTES + SODIUM_CRYPTO_SECRETBOX_MACBYTES + 43) {
        return '';
    }
    $nonce = substr($bytes, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    return sodium_crypto_secretbox_open(substr($bytes, strlen($nonce)), $nonce, storage_key($name, $row['site'])) ?: '';
}

function verify(string $name, $token): bool {
    $expected = origin();
    if (!$expected || !is_string($token) || !preg_match('/^[A-Za-z0-9_-]{43}$/D', $token)) {
        return false;
    }
    $keys = get_option(OPTION, [])[$name];
    $secret = open_secret($name, $keys);
    if ($secret === '') {
        return false;
    }
    $response = wp_safe_remote_post(HOST . '/api/siteverify', [
        'headers' => ['Content-Type' => 'application/json'],
        'body' => wp_json_encode(['site' => $keys['site'], 'secret' => $secret, 'token' => $token]),
        'timeout' => 5, 'redirection' => 0, 'sslverify' => true, 'limit_response_size' => 4096,
    ]);
    if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
        return false;
    }
    $result = json_decode(wp_remote_retrieve_body($response), true);
    return ($result['success'] ?? false) === true && ($result['origin'] ?? null) === $expected;
}

// Core uses wp_new_comment for the front-end form and wp_insert_comment for REST.
add_filter('comment_form_submit_button', static function ($button) {
    return is_user_logged_in() ? $button : widget('comments') . $button;
});
add_filter('preprocess_comment', static function ($data) {
    if (active('comments') && !is_user_logged_in()
        && in_array($data['comment_type'] ?? '', ['', 'comment', 'pingback', 'trackback'], true)
        && !verify('comments', posted_token('comments'))) {
        wp_die(esc_html(message('failed')), 'Umbral', ['response' => 403, 'back_link' => true]);
    }
    return $data;
});
add_filter('rest_pre_insert_comment', static function ($data, $request) {
    if (is_wp_error($data) || !active('comments') || is_user_logged_in()) {
        return $data;
    }
    $body = $request->is_json_content_type() ? $request->get_json_params() : $request->get_body_params();
    if (!verify('comments', $body['pw-captcha-response'] ?? null)) {
        return new \WP_Error('pw_umbral', message('failed'), ['status' => 403]);
    }
    return $data;
}, 10, 2);

// Scope account checks to wp-login.php. Other plugins can call retrieve_password
// or register_new_user from unrelated flows that do not display these forms.
add_action('register_form', static function () {
    if (!is_multisite()) {
        echo wp_kses(widget('registration'), FORM_MARKUP);
    }
});
add_filter('registration_errors', static function ($errors) {
    if (!is_multisite() && did_action('login_form_register') && active('registration')
        && !verify('registration', posted_token('registration'))) {
        $errors->add('pw_umbral', message('failed'));
    }
    return $errors;
});
add_action('lostpassword_form', static function () {
    if (!is_multisite()) {
        echo wp_kses(widget('recovery'), FORM_MARKUP);
    }
});
add_action('lostpassword_post', static function ($errors) {
    if (!is_multisite() && (did_action('login_form_lostpassword') || did_action('login_form_retrievepassword'))
        && active('recovery') && !verify('recovery', posted_token('recovery'))) {
        $errors->add('pw_umbral', message('failed'));
    }
});

// Integrate with CF7 validation before mail, spam and storage add-ons run.
add_filter('wpcf7_form_elements', static function ($html) {
    if (!active('contact')) {
        return $html;
    }
    $captcha = '<span class="wpcf7-form-control-wrap" data-name="pw-captcha-response">'
        . widget('contact') . '</span>';
    if (preg_match('/<input\b[^>]*\btype="submit"/i', $html, $match, PREG_OFFSET_CAPTURE)) {
        return substr_replace($html, $captcha, $match[0][1], 0);
    }
    return $html . $captcha;
});
// Keep the one-time token out of CF7's posted data, mail tags and message archives.
final class ContactValidation {
    private ?string $token = null;

    public static function register(): void {
        $contact = new self();
        add_filter('wpcf7_posted_data', [$contact, 'capture'], 1);
        add_filter('wpcf7_validate', [$contact, 'validate'], 20);
    }

    public function capture(array $data): array {
        if (active('contact')) {
            $token = posted_token('contact');
            $this->token = is_string($token) ? $token : null;
            unset($data['pw-captcha-response'], $_POST['pw-captcha-response'], $_REQUEST['pw-captcha-response']);
            unset($data['_umbral_anti_spam_nonce'], $_POST['_umbral_anti_spam_nonce'], $_REQUEST['_umbral_anti_spam_nonce']);
        }
        return $data;
    }

    public function validate($result) {
        $token = $this->token;
        $this->token = null;
        if (active('contact') && $result->is_valid() && !verify('contact', $token)) {
            $result->invalidate(['name' => 'pw-captcha-response', 'type' => 'umbral'], message('failed'));
        }
        return $result;
    }
}
ContactValidation::register();

if (is_admin()) {
    require_once __DIR__ . '/settings.php';
}
