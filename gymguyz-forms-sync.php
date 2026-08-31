<?php

/**
 * Plugin Name: GymGuyz Global Formidable & Laravel Sync
 * Description: A comprehensive solution for managing forms in a Multisite network. Includes CleanTalk Bot Checker integration.
 * Version:     1.0.8.5
 * Author:      Kostiantyn Liashkovskyi
 * Text Domain: gymguyz-sync
 * License:     GPL2
 * Network:     true
 */

if (!defined('ABSPATH')) exit;

/**
 * 0. CLEANTALK BOT CHECKER INTEGRATION
 */
$cleantalk_dir = plugin_dir_path(__FILE__) . 'inc/cleantalk/';
if (file_exists($cleantalk_dir . 'CheckBotConfig.php')) {
  require_once $cleantalk_dir . 'CheckBotConfig.php';
}
if (file_exists($cleantalk_dir . 'CheckBot.php')) {
  require_once $cleantalk_dir . 'CheckBot.php';
}

/**
 * 1. GLOBAL FORMS: SHORTCODE AND CONTEXT SWITCHING
 */
add_shortcode('global_formidable', function ($atts) {
  $atts = shortcode_atts(['id' => 0], $atts);
  if ((int) $atts['id'] === 5) return '';
  if (!$atts['id'] || !class_exists('FrmFormsController')) return '';

  switch_to_blog(1);
  $form_output = FrmFormsController::get_form_shortcode($atts);
  restore_current_blog();

  $hidden_flag = '<input type="hidden" name="is_global_frm" value="1" />';
  return str_replace('</form>', $hidden_flag . '</form>', $form_output);
});

add_action('wp_loaded', function () {
  if (wp_doing_ajax()) return;
  if (isset($_POST['form_id']) && isset($_POST['is_global_frm'])) switch_to_blog(1);
}, 9);

add_action('wp_loaded', function () {
  if (wp_doing_ajax()) return;
  if (isset($_POST['form_id']) && isset($_POST['is_global_frm'])) restore_current_blog();
}, 11);

if (!function_exists('gymguyz_ajax_switch')) {
  function gymguyz_ajax_switch()
  {
    if (isset($_POST['is_global_frm'])) switch_to_blog(1);
  }
  add_action('wp_ajax_frm_entries_create', 'gymguyz_ajax_switch', 1);
  add_action('wp_ajax_nopriv_frm_entries_create', 'gymguyz_ajax_switch', 1);
}

/**
 * 2. FRONTEND: PARAMETER TRACKER & CLEANTALK SCRIPT
 */
if (!function_exists('gymguyz_multi_form_tracker')) {
  function gymguyz_multi_form_tracker()
  {
?>
    <script src="https://fd.cleantalk.org/ct-bot-detector-wrapper.js" defer></script>

    <script>
      (function() {
        try {
          if (!sessionStorage.getItem('gg_session_id')) {
            sessionStorage.setItem('gg_session_id', 'sess_' + Math.random().toString(36).substr(2, 9));
          }
          if (!sessionStorage.getItem('gg_referrer')) {
            sessionStorage.setItem('gg_referrer', document.referrer);
          }

          const urlParams = new URLSearchParams(window.location.search);
          if (urlParams.has('gclid')) sessionStorage.setItem('gg_gclid', urlParams.get('gclid'));
          if (urlParams.has('utm_content')) sessionStorage.setItem('gg_utm_content', urlParams.get('utm_content'));

          let paramsObj = {};
          for (let [key, value] of urlParams) {
            paramsObj[key] = value;
          }

          paramsObj['gg_referrer'] = sessionStorage.getItem('gg_referrer') || '';

          if (Object.keys(paramsObj).length > 0) {
            sessionStorage.setItem('gg_query_params', JSON.stringify(paramsObj));
          }

          document.addEventListener('DOMContentLoaded', function() {
            setTimeout(function() {
              const formMaps = [{
                  gclid: '13',
                  sess: '14',
                  all: '15',
                  utm: '17'
                },
                {
                  gclid: '26',
                  sess: '27',
                  all: '28',
                  utm: '29'
                },
                {
                  gclid: '35',
                  sess: '36',
                  all: '37',
                  utm: '38'
                },
                {
                  gclid: '50',
                  sess: '51',
                  all: '52',
                  utm: '53'
                },
                {
                  gclid: '82',
                  sess: '83',
                  all: '84',
                  utm: '85'
                },
                {
                  gclid: '92',
                  sess: '93',
                  all: '94',
                  utm: '95'
                },
                {
                  gclid: '120',
                  sess: '121',
                  all: '122',
                  utm: '123'
                }
              ];
              formMaps.forEach(map => {
                const fGclid = document.querySelector('input[name="item_meta[' + map.gclid + ']"]');
                const fSess = document.querySelector('input[name="item_meta[' + map.sess + ']"]');
                const fAll = document.querySelector('input[name="item_meta[' + map.all + ']"]');
                const fUtmC = document.querySelector('input[name="item_meta[' + map.utm + ']"]');
                if (fGclid) fGclid.value = sessionStorage.getItem('gg_gclid') || '';
                if (fSess) fSess.value = sessionStorage.getItem('gg_session_id') || '';
                if (fAll) fAll.value = sessionStorage.getItem('gg_query_params') || '';
                if (fUtmC) fUtmC.value = sessionStorage.getItem('gg_utm_content') || '';
              });
            }, 1500);
          });
        } catch (e) {
          console.error('GymGuyz Tracker Error:', e);
        }
      })();
    </script>
  <?php
  }
  add_action('wp_head', 'gymguyz_multi_form_tracker');
}

/**
 * 3. LARAVEL SYNC: DATA TRANSMISSION
 */
if (!function_exists('gymguyz_multi_form_sync')) {
  function gymguyz_multi_form_sync($entry_id, $form_id)
  {
    if (!class_exists('FrmEntry')) return;
    $entry = FrmEntry::getOne($entry_id, true);
    if (!$entry || !isset($entry->metas)) return;

    $configs = [
      1 => ['gclid' => 13, 'sess' => 14, 'all' => 15, 'utm' => 17],
      2 => ['gclid' => 26, 'sess' => 27, 'all' => 28, 'utm' => 29],
      3 => ['gclid' => 35, 'sess' => 36, 'all' => 37, 'utm' => 38],
      4 => ['gclid' => 50, 'sess' => 51, 'all' => 52, 'utm' => 53],
      5 => ['gclid' => 82, 'sess' => 83, 'all' => 84, 'utm' => 85],
      6 => ['gclid' => 92, 'sess' => 93, 'all' => 94, 'utm' => 95],
      8 => ['gclid' => 120, 'sess' => 121, 'all' => 122, 'utm' => 123]
    ];

    if (!isset($configs[$form_id])) return;
    $id_map = $configs[$form_id];
    $fields = FrmField::get_all_for_form($form_id);

    $page_url = isset($_SERVER['HTTP_REFERER']) ? esc_url_raw($_SERVER['HTTP_REFERER']) : home_url(add_query_arg([], $GLOBALS['wp']->request));

    $payload = [
      "wordpress_form_id" => (int)$form_id,
      "first_name" => "",
      "last_name" => "",
      "phone" => "",
      "email" => "",
      "postal_code" => "",
      "additional_fields" => [],
      "field_map" => [],
      "session_parameters" => [
        "gclid" => "",
        "utm_content" => "",
        "session_id" => "",
        "query_parameters" => [
          "page_url" => $page_url
        ]
      ]
    ];

    $user_referrer = null;
    $tell_us_your_story = null;

    foreach ($fields as $field) {
      $val = isset($entry->metas[$field->id]) ? $entry->metas[$field->id] : '';
      $name = strtolower($field->name);

      if (strpos($name, 'first name') !== false) $payload["first_name"] = $val;
      elseif (strpos($name, 'last name') !== false) $payload["last_name"] = $val;
      elseif (strpos($name, 'phone') !== false) $payload["phone"] = $val;
      elseif (strpos($name, 'email') !== false) $payload["email"] = $val;
      elseif (strpos($name, 'zip') !== false || strpos($name, 'postal') !== false) $payload["postal_code"] = $val;
      elseif (strpos($name, 'tell us your story') !== false) {
        $str_val = is_array($val) ? implode(', ', $val) : (string)$val;
        $tell_us_your_story = function_exists('mb_substr') ? mb_substr(trim($str_val), 0, 3000) : substr(trim($str_val), 0, 3000);

        // Pass "Tell Us Your Story" inside additional_fields & field_map as requested
        if (!empty($str_val)) {
          $payload["additional_fields"][$field->id] = $str_val;
          $payload["field_map"][$field->id] = $field->name;
        }
      } elseif ($field->id == $id_map['gclid']) $payload["session_parameters"]["gclid"] = $val;
      elseif ($field->id == $id_map['sess'])  $payload["session_parameters"]["session_id"] = $val;
      elseif ($field->id == $id_map['all']) {
        $decoded = json_decode(stripslashes((string)$val), true);
        if (is_array($decoded)) {
          if (isset($decoded['gg_referrer'])) {
            $user_referrer = $decoded['gg_referrer'];
            unset($decoded['gg_referrer']);
          }
          if (isset($payload["session_parameters"]["query_parameters"]) && is_array($payload["session_parameters"]["query_parameters"])) {
            $payload["session_parameters"]["query_parameters"] = array_merge($payload["session_parameters"]["query_parameters"], $decoded);
          }
        }
      } elseif ($field->id == $id_map['utm'])   $payload["session_parameters"]["utm_content"] = $val;
      else {
        if ($field->type !== 'hidden' && $field->type !== 'captcha' && !empty($val)) {
          $payload["additional_fields"][$field->id] = is_array($val) ? implode(', ', $val) : $val;
          $payload["field_map"][$field->id] = $field->name;
        }
      }
    }

    // --- Initializing CleanTalk Bot Checker (SAFE BLOCK + REFLECTION) ---
    $cleantalk_api_key = get_site_option('gymguyz_cleantalk_api_key', '');
    $event_token = null;

    if (!empty($cleantalk_api_key)) {
      try {
        if (class_exists('\Cleantalk\CheckBot\CheckBot')) {
          if (class_exists('\Cleantalk\CheckBot\CheckBotConfig')) {
            $config = new \Cleantalk\CheckBot\CheckBotConfig(['access_key' => $cleantalk_api_key]);
            $bot_checker = new \Cleantalk\CheckBot\CheckBot($config, $_POST);
          } else {
            $bot_checker = new \Cleantalk\CheckBot\CheckBot($cleantalk_api_key, $_POST);
          }
        } elseif (class_exists('CheckBot')) {
          if (class_exists('CheckBotConfig')) {
            $config = new CheckBotConfig(['access_key' => $cleantalk_api_key]);
            $bot_checker = new CheckBot($config, $_POST);
          } else {
            $bot_checker = new CheckBot($cleantalk_api_key, $_POST);
          }
        }

        if (isset($bot_checker) && method_exists($bot_checker, 'getEventToken')) {
          $reflection = new \ReflectionMethod($bot_checker, 'getEventToken');
          $reflection->setAccessible(true);
          $event_token = $reflection->invoke($bot_checker);
        }
      } catch (\Throwable $e) {
        error_log('CleanTalk Bot Checker Protected Error: ' . $e->getMessage());
      }
    }

    // Capture IP safely using Formidable's built-in helper
    $client_ip = class_exists('FrmAppHelper') ? FrmAppHelper::get_ip_address() : (isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : null);

    // --- Forming the cleantalk block ---
    $payload['cleantalk'] = [
      'ip' => is_string($client_ip) ? $client_ip : null,
      'message' => is_string($tell_us_your_story) && $tell_us_your_story !== '' ? $tell_us_your_story : null,
      'event_token' => is_string($event_token) && $event_token !== '' ? $event_token : null,
      'sender_info' => [
        'referrer' => is_string($user_referrer) && $user_referrer !== '' ? $user_referrer : null,
        'user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? (string)$_SERVER['HTTP_USER_AGENT'] : null,
      ]
    ];

    // Sending data
    $api_token = get_site_option('gymguyz_api_token', '');
    $url = get_site_option('gymguyz_api_leads_url', 'https://gymguyz.highervisibility.com/api/leads/create');

    $response = wp_remote_post($url, [
      'headers' => [
        'Authorization' => 'Bearer ' . $api_token,
        'Accept' => 'application/json',
        'Content-Type' => 'application/json',
      ],
      'body' => json_encode($payload, JSON_UNESCAPED_SLASHES),
      'timeout' => 15,
    ]);

    $code = wp_remote_retrieve_response_code($response);
    $body = wp_remote_retrieve_body($response);
    $site_details = get_blog_details(get_current_blog_id());

    $log = "=== DATE: " . date('Y-m-d H:i:s') . " ===\n";
    $log .= "🌐 SOURCE SITE: " . $site_details->blogname . " (ID: " . get_current_blog_id() . ")\n";
    $log .= "➡️ FORM ID: $form_id\n\n";
    $log .= "➡️ PAYLOAD:\n" . json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n\n";
    $log .= "⬅️ RESPONSE ($code):\n" . (json_decode($body) ? json_encode(json_decode($body), JSON_PRETTY_PRINT) : $body);

    update_site_option('gymguyz_api_monitor_log', $log);
  }
  add_action('frm_after_create_entry', 'gymguyz_multi_form_sync', 30, 2);
}

/**
 * 4. DYNAMIC FIELDS
 */
if (!function_exists('gymguyz_dynamic_populate_fields')) {
  function gymguyz_dynamic_populate_fields($values, $field)
  {
    if (!in_array($values['type'], ['select', 'radio', 'checkbox'])) return $values;
    $current_form_id = (int) $field->form_id;
    $cache_key = 'gymguyz_api_fields_form_' . $current_form_id;
    $api_data = get_transient($cache_key);

    if (false === $api_data) {
      $api_token = get_site_option('gymguyz_api_token', '');
      $base_url = get_site_option('gymguyz_api_forms_url', 'https://gymguyz.highervisibility.com/api/forms');
      $url = rtrim($base_url, '/') . "/{$current_form_id}/fields";

      $response = wp_remote_get($url, [
        'headers' => [
          'Authorization' => 'Bearer ' . $api_token,
          'Accept' => 'application/json'
        ],
        'timeout' => 15,
      ]);

      if (is_wp_error($response) || wp_remote_retrieve_response_code($response) != 200) {
        set_transient($cache_key, 'no_data', HOUR_IN_SECONDS);
        return $values;
      }
      $api_data = json_decode(wp_remote_retrieve_body($response), true);
      set_transient($cache_key, $api_data, HOUR_IN_SECONDS);
    }

    if ($api_data !== 'no_data' && !empty($api_data['fields'])) {
      foreach ($api_data['fields'] as $api_field) {
        if ((int)$api_field['id'] === (int)$field->id && !empty($api_field['options'])) {
          $new_options = [];
          foreach ($api_field['options'] as $opt) {
            $name = trim($opt['name']);
            $new_options[$name] = $name;
          }
          $values['options'] = $new_options;
          $values['use_key'] = true;
          break;
        }
      }
    }
    return $values;
  }
  add_filter('frm_setup_new_fields_vars', 'gymguyz_dynamic_populate_fields', 20, 2);
}

/**
 * 5. NETWORK ADMIN MONITOR & SETTINGS
 */
add_action('network_admin_menu', function () {
  add_menu_page('GG Sync Forms', 'GG Sync Forms', 'manage_network', 'gg-forms-settings', 'gymguyz_render_settings_page', 'dashicons-rss', 30);
});

function gymguyz_render_settings_page()
{
  if (isset($_POST['gg_sync_fields'])) {
    global $wpdb;
    $wpdb->query("DELETE FROM $wpdb->options WHERE option_name LIKE '_transient_gymguyz_api_fields_form_%'");
    echo '<div class="updated"><p>The field cache has been cleared.</p></div>';
  }

  if (isset($_POST['gg_save_settings'])) {
    check_admin_referer('gg_save_settings_nonce', 'gg_settings_nonce');
    update_site_option('gymguyz_api_token', sanitize_text_field($_POST['gg_api_token']));
    update_site_option('gymguyz_cleantalk_api_key', sanitize_text_field($_POST['gg_cleantalk_api_key']));
    update_site_option('gymguyz_api_leads_url', esc_url_raw($_POST['gg_api_leads_url']));
    update_site_option('gymguyz_api_forms_url', esc_url_raw($_POST['gg_api_forms_url']));

    global $wpdb;
    $wpdb->query("DELETE FROM $wpdb->options WHERE option_name LIKE '_transient_gymguyz_api_fields_form_%'");
    echo '<div class="updated"><p>Settings saved successfully.</p></div>';
  }

  if (isset($_POST['clear_gg_log'])) {
    delete_site_option('gymguyz_api_monitor_log');
    echo '<div class="updated"><p>Log cleared successfully.</p></div>';
  }

  $token             = get_site_option('gymguyz_api_token', '');
  $cleantalk_api_key = get_site_option('gymguyz_cleantalk_api_key', '');
  $leads_url         = get_site_option('gymguyz_api_leads_url', 'https://gymguyz.highervisibility.com/api/leads/create');
  $forms_url         = get_site_option('gymguyz_api_forms_url', 'https://gymguyz.highervisibility.com/api/forms');
  $log               = get_site_option('gymguyz_api_monitor_log');
  ?>
  <div class="wrap">
    <h1>GG Forms Settings</h1>

    <div style="background: #fff; border: 1px solid #ccd0d4; padding: 20px; margin-top: 20px; max-width: 800px;">
      <h2>⚙️ API Configuration</h2>
      <form method="post" action="">
        <?php wp_nonce_field('gg_save_settings_nonce', 'gg_settings_nonce'); ?>
        <table class="form-table">
          <tr>
            <th scope="row"><label>Laravel API Bearer Token</label></th>
            <td><input type="password" name="gg_api_token" value="<?php echo esc_attr($token); ?>" class="regular-text" style="width: 100%;"></td>
          </tr>
          <tr>
            <th scope="row"><label>CleanTalk API Key</label></th>
            <td>
              <input type="password" name="gg_cleantalk_api_key" value="<?php echo esc_attr($cleantalk_api_key); ?>" class="regular-text" style="width: 100%;">
              <p class="description">Required for Bot Checker wrapper Event Token extraction.</p>
            </td>
          </tr>
          <tr>
            <th scope="row"><label>Leads API URL</label></th>
            <td>
              <input type="url" name="gg_api_leads_url" value="<?php echo esc_url($leads_url); ?>" class="regular-text" style="width: 100%;">
            </td>
          </tr>
          <tr>
            <th scope="row"><label>Forms API URL</label></th>
            <td>
              <input type="url" name="gg_api_forms_url" value="<?php echo esc_url($forms_url); ?>" class="regular-text" style="width: 100%;">
            </td>
          </tr>
        </table>
        <p class="submit">
          <input type="submit" name="gg_save_settings" class="button button-primary" value="Save Settings">
        </p>
      </form>
      <hr>
      <form method="post" action="">
        <input type="submit" name="gg_sync_fields" class="button button-secondary" value="🔄 Sync Dynamic Fields Now">
      </form>
    </div>

    <div style="margin-top: 40px; max-width: 800px;">
      <h2>🚀 GymGuyz API Monitor</h2>
      <?php if ($log): ?>
        <pre style="background:#1d2327; color:#aadb31; padding:20px; border-radius:8px; overflow:auto; max-height:600px;"><?php echo esc_html($log); ?></pre>
        <form method="post">
          <input type="submit" name="clear_gg_log" class="button button-secondary" value="Clear Log">
        </form>
      <?php else: ?>
        <p>No logs available.</p>
      <?php endif; ?>
    </div>
  </div>
<?php
}

/**
 * 6. BYPASS DUPLICATES
 */
add_filter('frm_user_can_submit', function ($can_submit, $form_id) {
  if (isset($_POST['is_global_frm']) && $_POST['is_global_frm'] == '1') return true;
  return $can_submit;
}, 10, 2);
