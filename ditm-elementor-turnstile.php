<?php
/**
 * Plugin Name: DITM Elementor Turnstile
 * Plugin URI: https://github.com/ciftciyilmaz/elementor-turnstile
 * Description: Cloudflare Turnstile custom field for Elementor Pro Forms. No third-party WordPress plugin required.
 * Version: 1.0.1
 * Requires PHP: 7.4
 * Author: Halil Yılmaz Çiftçi
 * Author URI: https://yilmazciftci.net
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 */
namespace DITM\ElementorTurnstile;

if (!defined('ABSPATH')) { exit; }

const OPTION = 'ditm_elementor_turnstile';
const FIELD = 'ditm_turnstile';
const ACTION = 'elementor_form';
const RESPONSE = 'ditm-turnstile-response';

function settings(): array {
    $stored = get_option(OPTION, []);
    return array_merge(['site_key'=>'', 'secret_key'=>'', 'hosts'=>'', 'theme'=>'auto'], is_array($stored) ? $stored : []);
}
function host(string $value): string {
    return strtolower(rtrim(trim($value), '.'));
}
function allowed_hosts(): array {
    $s = settings();
    $primary = host((string) wp_parse_url(home_url('/'), PHP_URL_HOST));
    $extra = preg_split('/[\s,]+/', (string) $s['hosts'], -1, PREG_SPLIT_NO_EMPTY);
    return array_values(array_unique(array_filter(array_merge([$primary], array_map(__NAMESPACE__ . '\\host', $extra ?: [])))));
}
function configured(): bool {
    $s = settings();
    return is_string($s['site_key']) && $s['site_key'] !== '' && is_string($s['secret_key']) && $s['secret_key'] !== '';
}
function messages(): array {
    $lang = substr(strtolower(get_locale()), 0, 2);
    $all = [
      'de'=>['wait'=>'Bitte schließen Sie die Sicherheitsprüfung ab.', 'error'=>'Die Sicherheitsprüfung ist fehlgeschlagen. Bitte versuchen Sie es erneut.', 'config'=>'Die Sicherheitsprüfung ist derzeit nicht verfügbar.', 'retry'=>'Erneut versuchen', 'loading'=>'Sicherheitsprüfung wird geladen…'],
      'tr'=>['wait'=>'Lütfen güvenlik doğrulamasını tamamlayın.', 'error'=>'Güvenlik doğrulaması başarısız. Lütfen tekrar deneyin.', 'config'=>'Güvenlik doğrulaması şu anda kullanılamıyor.', 'retry'=>'Tekrar dene', 'loading'=>'Güvenlik doğrulaması yükleniyor…'],
      'en'=>['wait'=>'Please complete the security verification.', 'error'=>'Security verification failed. Please try again.', 'config'=>'Security verification is currently unavailable.', 'retry'=>'Try again', 'loading'=>'Loading security verification…'],
      'es'=>['wait'=>'Completa la verificación de seguridad.', 'error'=>'La verificación de seguridad ha fallado. Inténtalo de nuevo.', 'config'=>'La verificación de seguridad no está disponible.', 'retry'=>'Reintentar', 'loading'=>'Cargando verificación de seguridad…'],
    ];
    return $all[$lang] ?? $all['en'];
}

// Standard WordPress Settings API: capability and nonce checks are handled by options.php.
add_action('admin_init', function () {
    register_setting(OPTION, OPTION, ['type'=>'array', 'sanitize_callback'=>__NAMESPACE__ . '\\sanitize_settings', 'show_in_rest'=>false]);
});
function sanitize_settings($input): array {
    $old = settings();
    if (!is_array($input) || !current_user_can('manage_options')) { return $old; }
    $out = $old;
    foreach (['site_key','secret_key'] as $key) {
        $v = isset($input[$key]) && is_string($input[$key]) ? trim($input[$key]) : '';
        if ($key === 'secret_key' && $v === '') { continue; } // Never print the saved secret back into HTML.
        if ($v !== '' && !preg_match('/^[A-Za-z0-9_-]{1,256}$/D', $v)) {
            add_settings_error(OPTION, $key, 'Invalid Turnstile key. Previous value retained.');
            continue;
        }
        $out[$key] = $v;
    }
    if (!empty($input['clear_secret'])) { $out['secret_key'] = ''; }
    $raw = isset($input['hosts']) && is_string($input['hosts']) ? $input['hosts'] : '';
    $hosts = [];
    foreach (preg_split('/[\s,]+/', $raw, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $entry) {
        $h = host($entry);
        if (strlen($h) > 253 || !filter_var($h, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
            add_settings_error(OPTION, 'hosts', 'Invalid hostname. Use hostnames only, without URL, port or wildcard.');
            $hosts = null; break;
        }
        $hosts[] = $h;
    }
    if ($hosts !== null) { $out['hosts'] = implode("\n", array_unique($hosts)); }
    $out['theme'] = in_array($input['theme'] ?? '', ['auto','light','dark'], true) ? $input['theme'] : 'auto';
    return $out;
}
add_action('admin_menu', function () {
    add_options_page('DITM Turnstile', 'DITM Turnstile', 'manage_options', OPTION, __NAMESPACE__ . '\\settings_page');
});
function settings_page(): void {
    if (!current_user_can('manage_options')) { return; }
    $s = settings(); $name = OPTION;
    ?>
    <div class="wrap"><h1>DITM Elementor Turnstile</h1>
    <p>Configure the Cloudflare widget, then add a single <strong>Cloudflare Turnstile (DITM)</strong> field to each Elementor Pro form you want to protect.</p>
    <p><strong>Configuration:</strong> <?php echo configured() ? 'Keys configured (not yet verified)' : 'Keys missing'; ?></p>
    <?php if (!defined('ELEMENTOR_PRO_VERSION')) { echo '<div class="notice notice-warning inline"><p>Elementor Pro is not active.</p></div>'; } ?>
    <form action="options.php" method="post">
    <?php settings_fields(OPTION); ?>
    <table class="form-table" role="presentation">
    <tr><th scope="row"><label for="ditm-ts-site">Site Key</label></th><td><input class="regular-text" id="ditm-ts-site" name="<?php echo esc_attr($name); ?>[site_key]" value="<?php echo esc_attr($s['site_key']); ?>" autocomplete="off" spellcheck="false"></td></tr>
    <tr><th scope="row"><label for="ditm-ts-secret">Secret Key</label></th><td><input type="password" class="regular-text" id="ditm-ts-secret" name="<?php echo esc_attr($name); ?>[secret_key]" value="" autocomplete="new-password" spellcheck="false"><p class="description"><?php echo $s['secret_key'] !== '' ? 'Saved. Leave blank to keep the current secret.' : 'Not configured.'; ?></p><label><input type="checkbox" name="<?php echo esc_attr($name); ?>[clear_secret]" value="1"> Clear saved secret</label></td></tr>
    <tr><th scope="row"><label for="ditm-ts-hosts">Additional hostnames</label></th><td><textarea class="large-text" rows="4" id="ditm-ts-hosts" name="<?php echo esc_attr($name); ?>[hosts]"><?php echo esc_textarea($s['hosts']); ?></textarea><p class="description">One hostname per line, without https:// or wildcards. The WordPress home hostname is included automatically. Allowed: <?php echo esc_html(implode(', ', allowed_hosts())); ?>. Also authorize these hostnames in Cloudflare.</p></td></tr>
    <tr><th scope="row"><label for="ditm-ts-theme">Theme</label></th><td><select id="ditm-ts-theme" name="<?php echo esc_attr($name); ?>[theme]"><?php foreach (['auto','light','dark'] as $theme) { echo '<option value="'.esc_attr($theme).'" '.selected($s['theme'], $theme, false).'>'.esc_html(ucfirst($theme)).'</option>'; } ?></select></td></tr>
    </table><?php submit_button(); ?></form>
    <p>Protected forms reject submissions if keys are missing or verification fails. Clear page caches after changes. Never remove the MU plugin while forms still use its field.</p>
    <p><a href="https://dash.cloudflare.com/" target="_blank" rel="noopener noreferrer">Cloudflare Dashboard</a></p></div>
    <?php
}

// Register via the documented Elementor Pro field API; only declare subclass when Pro is loaded.
add_action('elementor_pro/forms/fields/register', function ($registrar) {
    if (!class_exists('\\ElementorPro\\Modules\\Forms\\Fields\\Field_Base')) { return; }
    $registrar->register(new class extends \ElementorPro\Modules\Forms\Fields\Field_Base {
        public function get_type(): string { return FIELD; }
        public function get_name(): string { return 'Cloudflare Turnstile (DITM)'; }
        public function render($item, $item_index, $form): void {
            $s = settings(); $m = messages();
            // A harmless marker ensures the field exists in normal Elementor AJAX submissions.
            $id = (string) ($item['custom_id'] ?? '');
            if ($id !== '') { echo '<input type="hidden" name="form_fields[' . esc_attr($id) . ']" value="turnstile">'; }
            echo '<div class="ditm-ts" data-sitekey="' . esc_attr(configured() ? $s['site_key'] : '') . '" data-theme="' . esc_attr($s['theme']) . '">';
            echo '<div class="ditm-ts-widget"></div><span class="ditm-ts-status" role="status" aria-live="polite">' . esc_html(configured() ? $m['loading'] : $m['config']) . '</span>';
            echo '<button type="button" class="ditm-ts-retry" hidden>' . esc_html($m['retry']) . '</button></div>';
        }
        public function validation($field, $record, $ajax_handler): void {
            // Record-level hook below verifies exactly once per form and removes the field before actions.
        }
    });
});

// Returns a WP_Error on all invalid, malformed, or unavailable responses. No token/secret logging.
function verify_token($token) {
    if (!configured()) { return new \WP_Error('configuration'); }
    if (!is_string($token) || $token === '' || strlen($token) > 2048 || preg_match('/[\x00-\x20\x7f]/', $token)) { return new \WP_Error('token'); }
    $s = settings();
    $response = wp_remote_post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
        'timeout'=>8, 'redirection'=>0, 'sslverify'=>true,
        'body'=>['secret'=>$s['secret_key'], 'response'=>$token],
    ]);
    if (is_wp_error($response) || (int) wp_remote_retrieve_response_code($response) !== 200) { return new \WP_Error('upstream'); }
    $data = json_decode(wp_remote_retrieve_body($response), true);
    if (!is_array($data) || ($data['success'] ?? null) !== true) { return new \WP_Error('rejected'); }
    if (!isset($data['hostname']) || !is_string($data['hostname']) || !in_array(host($data['hostname']), allowed_hosts(), true)) { return new \WP_Error('hostname'); }
    if (($data['action'] ?? null) !== ACTION) { return new \WP_Error('action'); }
    return true;
}
add_action('elementor_pro/forms/validation', function ($record, $ajax_handler) {
    // The record's field definitions come from Elementor, not a client-supplied enable/disable flag.
    $fields = $record->get_field(['type'=>FIELD]);
    if (empty($fields)) { return; }
    $field = current($fields); $m = messages();
    if (count($fields) !== 1) { $ajax_handler->add_error($field['id'], $m['config']); return; }
    $raw = $_POST[RESPONSE] ?? null;
    $token = is_string($raw) ? wp_unslash($raw) : null;
    $result = verify_token($token);
    if (is_wp_error($result)) {
        $ajax_handler->add_error($field['id'], in_array($result->get_error_code(), ['configuration','upstream'], true) ? $m['config'] : $m['error']);
        return;
    }
    $record->remove_field($field['id']);
}, 10, 2);

// Small local bootstrap is present on frontend pages; Cloudflare is loaded only when a visible protected form exists.
add_action('wp_enqueue_scripts', function () {
    if (!defined('ELEMENTOR_PRO_VERSION')) { return; }
    wp_register_script('ditm-ts-bootstrap', false, ['jquery'], '1.0.1', true);
    wp_enqueue_script('ditm-ts-bootstrap');
    wp_register_style('ditm-ts-style', false, [], '1.0.1');
    wp_enqueue_style('ditm-ts-style');
    wp_add_inline_style('ditm-ts-style', '.elementor-form .ditm-ts{width:100%;min-width:0}.elementor-form .ditm-ts .ditm-ts-status{display:block;font-size:13px;line-height:1.4}.elementor-form .ditm-ts .ditm-ts-status:empty,.elementor-form .ditm-ts .ditm-ts-retry[hidden]{display:none!important}.elementor-form .ditm-ts button.ditm-ts-retry{display:inline-block;width:auto;min-width:0;min-height:0;margin:6px 0 0;padding:4px 0;border:0;border-radius:0;background:transparent;color:inherit;box-shadow:none;font:inherit;font-size:13px;line-height:1.4;letter-spacing:normal;text-transform:none;text-decoration:underline;cursor:pointer}.elementor-form .ditm-ts button.ditm-ts-retry:hover,.elementor-form .ditm-ts button.ditm-ts-retry:focus{background:transparent;color:inherit;text-decoration:underline;box-shadow:none}');
    $config = wp_json_encode(['action'=>ACTION,'response'=>RESPONSE,'messages'=>messages()], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    wp_add_inline_script('ditm-ts-bootstrap', 'window.DITMTurnstileConfig = ' . $config . ';', 'before');
    wp_add_inline_script('ditm-ts-bootstrap', <<<'JS'
(function () {
  'use strict';
  const cfg = window.DITMTurnstileConfig;
  if (!cfg || window.DITMTurnstileStarted) return;
  window.DITMTurnstileStarted = true;
  const states = new Map();
  const selector = '.ditm-ts';
  let loading = null, scheduled = false, apiAttempt = 0;
  const apiUrl = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
  function api() {
    if (loading) return loading;
    if (window.turnstile && typeof window.turnstile.render === 'function') return Promise.resolve(window.turnstile);
    loading = new Promise((resolve, reject) => {
      const script = document.createElement('script');
      // Cloudflare's documented explicit onload callback works with async loading.
      // Do not call turnstile.ready() on an async/defer script.
      const callbackName = 'DITMTurnstileApiLoaded' + (++apiAttempt);
      script.src = apiUrl + '&onload=' + callbackName;
      script.async = true;
      let ended = false;
      const finish = (ok) => {
        if (ended) return;
        ended = true; clearTimeout(timer);
        delete window[callbackName];
        script.onerror = null;
        if (ok) resolve(window.turnstile);
        else { script.remove(); reject(new Error('Turnstile unavailable')); }
      };
      const timer = setTimeout(() => finish(false), 15000);
      window[callbackName] = () => finish(!!window.turnstile && typeof window.turnstile.render === 'function');
      script.onerror = () => finish(false);
      document.head.appendChild(script);
    }).catch(err => { loading = null; throw err; });
    return loading;
  }
  function status(s, text, retry) {
    s.status.textContent = text;
    s.retry.hidden = !retry;
  }
  function clearToken(s) { s.input.value = ''; }
  function failed(s) { clearToken(s); status(s, cfg.messages.error, true); }
  function reset(s) {
    clearTimeout(s.timer); s.timer = null; s.pending = false; clearToken(s);
    if (s.id !== null && window.turnstile) {
      status(s, cfg.messages.wait, false);
      try { window.turnstile.reset(s.id); } catch (_) { failed(s); }
    }
  }
  function visible(el) { return el.getClientRects().length > 0 && getComputedStyle(el).visibility !== 'hidden'; }
  function render(s) {
    if (s.rendering || s.id !== null || !s.el.isConnected || !visible(s.el) || !s.el.dataset.sitekey) return;
    s.rendering = true;
    status(s, cfg.messages.loading, false);
    api().then(ts => {
      if (!s.el.isConnected || !visible(s.el)) return;
      s.id = ts.render(s.target, {
        sitekey: s.el.dataset.sitekey, action: cfg.action,
        theme: s.el.dataset.theme || 'auto', size: 'flexible',
        'response-field': false, 'refresh-expired': 'auto', retry: 'auto',
        callback(token) { if (!s.el.isConnected) return; s.input.value = token; status(s, '', false); },
        'expired-callback'() { clearToken(s); status(s, cfg.messages.wait, false); },
        'timeout-callback'() { failed(s); },
        'error-callback'(code) { failed(s); if (window.console) console.warn('[DITM Turnstile] Challenge error:', code); },
        'unsupported-callback'() { failed(s); }
      });
      if (s.id === undefined || s.id === null) { s.id = null; failed(s); }
    }).catch(err => { failed(s); if (window.console) console.warn('[DITM Turnstile] Initialization failed:', err); }).finally(() => { s.rendering = false; });
  }
  const observer = typeof IntersectionObserver !== 'undefined' ? new IntersectionObserver(entries => {
    entries.forEach(entry => { const s = states.get(entry.target); if (s && visible(s.el)) render(s); });
  }) : null;
  function init(el) {
    if (states.has(el)) return;
    const form = el.closest('form.elementor-form');
    if (!form) return;
    const target = el.querySelector('.ditm-ts-widget'), label = el.querySelector('.ditm-ts-status'), retry = el.querySelector('.ditm-ts-retry');
    if (!target || !label || !retry) return;
    const input = document.createElement('input');
    input.type = 'hidden'; input.name = cfg.response;
    el.appendChild(input);
    const s = {el, form, target, status:label, retry, input, id:null, rendering:false, pending:false, timer:null};
    states.set(el, s);
    retry.addEventListener('click', () => { if (s.id !== null) reset(s); else render(s); });
    if (observer) observer.observe(el);
    render(s);
  }
  function scan() {
    scheduled = false;
    for (const [el,s] of states) {
      if (el.isConnected) continue;
      clearTimeout(s.timer);
      if (observer) observer.unobserve(el);
      if (s.id !== null && window.turnstile) { try { window.turnstile.remove(s.id); } catch (_) {} }
      states.delete(el);
    }
    document.querySelectorAll(selector).forEach(el => { if (!states.has(el)) init(el); });
  }
  function queueScan() { if (!scheduled) { scheduled = true; requestAnimationFrame(scan); } }
  function formStates(form) { return Array.from(states.values()).filter(s => s.form === form && s.el.isConnected); }
  // Capture before Elementor's AJAX submit handler. Server validation remains authoritative.
  document.addEventListener('submit', event => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.matches('.elementor-form')) return;
    const widgets = form.querySelectorAll(selector);
    if (!widgets.length) return;
    widgets.forEach(init);
    const list = formStates(form);
    const s = list[0];
    if (list.length !== 1 || !s || !s.input.value || s.pending) {
      event.preventDefault(); event.stopImmediatePropagation();
      if (s && !s.pending) {
        if (!s.el.dataset.sitekey || list.length !== 1) status(s, cfg.messages.config, false);
        else { status(s, cfg.messages.wait, s.id === null && !s.rendering); render(s); }
      }
      return;
    }
    s.pending = true;
    // Recovery if an AJAX lifecycle event is not emitted (e.g. another script cancels submission).
    s.timer = setTimeout(() => reset(s), 45000);
  }, true);
  if (window.jQuery) {
    const $ = window.jQuery;
    $(document).on('submit_success.ditmTs submit_error.ditmTs error.ditmTs reset.ditmTs', 'form.elementor-form', function () {
      formStates(this).forEach(s => { if (s.pending) reset(s); });
    });
    // jQuery AJAX fallback, matched by the actual submitted token (not all forms on the page).
    $(document).on('ajaxComplete.ditmTs', function (_event, _xhr, request) {
      if (!request || !request.data || typeof request.data.get !== 'function') return;
      const submitted = request.data.get(cfg.response);
      if (!submitted) return;
      states.forEach(s => { if (s.pending && s.input.value === submitted) reset(s); });
    });
    $(document).on('elementor/popup/show.ditmTs', function () {
      queueScan(); requestAnimationFrame(() => states.forEach(render));
    });
  }
  const start = () => {
    scan();
    new MutationObserver(records => {
      if (records.some(r => Array.from(r.addedNodes).concat(Array.from(r.removedNodes)).some(n => n.nodeType === 1 && (n.matches(selector) || n.querySelector(selector))))) queueScan();
    }).observe(document.body, {childList:true, subtree:true});
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, {once:true}); else start();
})();
JS
    , 'after');
});
