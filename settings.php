<?php
namespace ProgramadorWeb\Umbral;
defined('ABSPATH') || exit;

add_action('admin_menu', static function () {
    add_options_page('Umbral Anti-Spam', 'Umbral', 'manage_options', 'pw-umbral', __NAMESPACE__ . '\\settings');
});

function save_options(array $posted): bool {
    $before = get_option(OPTION, []);
    $new = [];
    foreach (FORMS as $name) {
        $row = $posted[$name] ?? null;
        if (!is_array($row) || !is_string($row['site'] ?? null) || !is_string($row['secret'] ?? null)) {
            return false;
        }
        $enabled = isset($row['enabled']);
        $site = trim($row['site']);
        $secret = trim($row['secret']);
        if ($secret === '' && $site === ($before[$name]['site'] ?? '')) {
            $secret = open_secret($name, $before[$name] ?? []);
        }
        if ($enabled && (!origin() || (is_multisite() && in_array($name, ['registration', 'recovery'], true)))) {
            return false;
        }
        if (($site !== '' || $secret !== '' || $enabled)
            && (!preg_match('/^[A-Za-z0-9_-]{22}$/D', $site) || !preg_match('/^[A-Za-z0-9_-]{43}$/D', $secret))) {
            return false;
        }
        $sealed = '';
        if ($site !== '') {
            if (!function_exists('sodium_crypto_secretbox') || in_array($site, array_column($new, 'site'), true)) {
                return false;
            }
            $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
            $sealed = base64_encode($nonce . sodium_crypto_secretbox($secret, $nonce, storage_key($name, $site)));
        }
        $new[$name] = compact('enabled', 'site', 'sealed');
    }
    return $before === $new || update_option(OPTION, $new, false);
}

function settings(): void {
    if (!current_user_can('manage_options')) {
        wp_die('Umbral', '', ['response' => 403]);
    }
    if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
        check_admin_referer('pw_umbral_config');
        $saved = isset($_POST['forms']) && is_array($_POST['forms']) && save_options(map_deep(wp_unslash($_POST['forms']), 'sanitize_text_field'));
        echo '<div class="notice notice-' . ($saved ? 'success' : 'error') . '"><p>'
            . esc_html(message($saved ? 'saved' : 'invalid')) . '</p></div>';
    }
    $settings = get_option(OPTION, []);
    $lang = language();
    $home = HOST . '/' . $lang . '/';
    $account = add_query_arg('lang', $lang, HOST . '/cuenta');
    ?>
    <div class="wrap umbral-admin">
      <h1>Umbral Anti-Spam</h1>
      <section class="umbral-start">
        <div>
          <h2><i aria-hidden="true"></i><?php echo esc_html(message('setup_p')); ?></h2>
          <p><?php echo esc_html(message('setup')); ?></p>
          <code dir="ltr"><?php echo esc_html(origin() ?: message('https')); ?></code>
        </div>
        <div class="umbral-links">
          <a class="button button-primary" href="<?php echo esc_url($account); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html(message('keys')); ?> <span class="dashicons dashicons-external" aria-hidden="true"></span></a>
          <a href="<?php echo esc_url($home . '#prueba'); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html(message('demo')); ?></a>
        </div>
      </section>
      <form method="post">
        <?php wp_nonce_field('pw_umbral_config'); ?>
        <h2><?php echo esc_html(message('forms')); ?></h2>
        <div class="umbral-grid">
        <?php foreach (FORMS as $name) :
            $setting = $settings[$name] ?? [];
            $field = 'forms[' . $name . ']';
            $restricted = is_multisite() && in_array($name, ['registration', 'recovery'], true);
            ?>
            <fieldset aria-labelledby="umbral-<?php echo esc_attr($name); ?>">
              <div class="umbral-row">
                <h3 id="umbral-<?php echo esc_attr($name); ?>"><?php echo esc_html(message($name)); ?></h3>
                <label class="umbral-check"><input type="checkbox" name="<?php echo esc_attr($field); ?>[enabled]" value="1"
                  <?php disabled($restricted); ?> <?php checked(!$restricted && !empty($setting['enabled'])); ?>>
                  <?php echo esc_html(message($restricted ? 'unavailable' : 'protect')); ?></label>
              </div>
              <div class="umbral-fields">
                <label><?php echo esc_html(message('public')); ?>
                  <input type="text" dir="ltr" name="<?php echo esc_attr($field); ?>[site]"
                    value="<?php echo esc_attr($setting['site'] ?? ''); ?>" maxlength="22" spellcheck="false" autocomplete="off"></label>
                <label><?php echo esc_html(message('secret')); ?>
                  <input type="password" dir="ltr" name="<?php echo esc_attr($field); ?>[secret]" autocomplete="new-password"
                    placeholder="<?php echo esc_attr(empty($setting['sealed']) ? '' : message('stored')); ?>" maxlength="43"></label>
              </div>
              <?php if ($name === 'contact') : ?><p class="description"><?php echo esc_html(message('all_cf')); ?></p><?php endif; ?>
            </fieldset>
        <?php endforeach; ?>
        </div>
        <p><?php echo esc_html(message('keep')); ?></p>
        <details>
          <summary><?php echo esc_html(message('help')); ?></summary>
          <p><?php echo esc_html(message('salt')); ?></p>
          <p><?php echo esc_html(message('data')); ?> <a href="<?php echo esc_url($home . 'privacidad.html'); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html(message('privacy')); ?></a></p>
        </details>
        <?php submit_button(); ?>
      </form>
      <section class="umbral-pro">
        <div>
          <h2><?php echo esc_html(message('pro')); ?></h2>
          <p><?php echo esc_html(message('pro_info')); ?></p>
          <p><?php echo esc_html(message('pro_flow')); ?></p>
        </div>
        <div class="umbral-links">
          <a class="button umbral-license" href="<?php echo esc_url(add_query_arg('destino', 'pro', $account)); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html(message('license')); ?> <span class="dashicons dashicons-external" aria-hidden="true"></span></a>
          <a href="<?php echo esc_url($home . '#planes'); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html(message('plans')); ?></a>
        </div>
      </section>
    </div>
    <?php
}

add_action('admin_enqueue_scripts', static function ($hook) {
    if ($hook === 'settings_page_pw-umbral') {
        wp_enqueue_style('umbral-anti-spam-admin', plugins_url('settings.css', __FILE__), [], '1.0.1');
    }
});
