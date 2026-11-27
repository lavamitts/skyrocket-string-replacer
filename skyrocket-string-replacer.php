<?php
/**
 * Plugin Name: Skyrocket String Replacer
 * Description: Replaces visible text strings on published pages using plain text or Regex, safely ignoring HTML markup, CSS classes, and JS. Supports optional CSS class context filtering.
 * Version: 1.0.0
 * Author: Skyrocket Digital Development
 * Text Domain: skyrocket-string-replacer
 * License: GPL-2.0+
 */

if (!defined('ABSPATH')) {
    exit;
}

class Skyrocket_String_Replacer
{

    private $option_name = 'skyrocket_sr_rules';

    public function __construct()
    {
        // Admin UI & Settings
        add_action('admin_menu', array($this, 'add_settings_page'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));

        // Frontend Output Buffering
        if (!is_admin()) {
            add_action('template_redirect', array($this, 'start_buffer'), 999);
        }
    }

    /**
     * Add menu item under Settings -> Skyrocket String Replacer
     */
    public function add_settings_page()
    {
        add_options_page(
            'Skyrocket String Replacer',
            'Skyrocket String Replacer',
            'manage_options',
            'skyrocket-string-replacer',
            array($this, 'render_settings_page')
        );
    }

    /**
     * Register settings and sanitization callback
     */
    public function register_settings()
    {
        register_setting(
            'skyrocket_sr_group',
            $this->option_name,
            array($this, 'sanitize_rules')
        );
    }

    /**
     * Sanitize and validate rules on save
     */
    public function sanitize_rules($input)
    {
        $sanitized = array();

        if (!is_array($input)) {
            return $sanitized;
        }

        foreach ($input as $rule) {
            $find = isset($rule['find']) ? wp_unslash($rule['find']) : '';
            $replace = isset($rule['replace']) ? wp_unslash($rule['replace']) : '';
            $context = isset($rule['context']) ? sanitize_text_field(wp_unslash($rule['context'])) : '';
            $is_regex = !empty($rule['is_regex']) ? 1 : 0;

            // Strip leading dot if user entered ".my-class" instead of "my-class"
            $context = ltrim(trim($context), '.');

            // Skip completely empty search rows
            if ('' === $find) {
                continue;
            }

            // Validate Regex syntax so a bad pattern doesn't break frontend rendering
            if ($is_regex) {
                $pattern = $this->prepare_regex_pattern($find);
                if (@preg_match($pattern, '') === false) {
                    add_settings_error(
                        $this->option_name,
                        'invalid_regex',
                        sprintf('Invalid Regular Expression skipped: <code>%s</code>', esc_html($find)),
                        'error'
                    );
                    continue;
                }
            }

            $sanitized[] = array(
                'find' => $find,
                'replace' => $replace,
                'context' => $context,
                'is_regex' => $is_regex,
            );
        }

        return $sanitized;
    }

    /**
     * Helper to ensure regex has delimiters (defaults to ~ if none provided)
     */
    private function prepare_regex_pattern($find)
    {
        // If user didn't wrap pattern in /.../ or ~...~, wrap it safely with UTF-8 flag
        $first = substr($find, 0, 1);
        $last = substr($find, -1);
        if (strlen($find) < 2 || $first !== $last || ctype_alnum($first) || '\\' === $first) {
            return '~' . str_replace('~', '\~', $find) . '~u';
        }
        return $find;
    }

    /**
     * Enqueue inline JS/CSS for the dynamic repeater UI
     */
    public function enqueue_admin_assets($hook)
    {
        if ('settings_page_skyrocket-string-replacer' !== $hook) {
            return;
        }

        wp_register_script('skyrocket-sr-admin', false, array('jquery'), '1.0.0', true);
        wp_enqueue_script('skyrocket-sr-admin');

        $js = "
		jQuery(document).ready(function($) {
			var tableBody = $('#skyrocket-sr-rules-body');
			var rowIndex = tableBody.find('tr.skyrocket-sr-row').length;

			$('#skyrocket-sr-add-row').on('click', function(e) {
				e.preventDefault();
				var rowHtml = `
					<tr class='skyrocket-sr-row'>
						<td><input type='text' name='{$this->option_name}[\${rowIndex}][find]' class='regular-text code' placeholder='Text or Regex to find' required /></td>
						<td><input type='text' name='{$this->option_name}[\${rowIndex}][replace]' class='regular-text' placeholder='Replacement text' /></td>
						<td><input type='text' name='{$this->option_name}[\${rowIndex}][context]' class='regular-text code' placeholder='e.g. entry-content (optional)' /></td>
						<td style='text-align:center;'><input type='checkbox' name='{$this->option_name}[\${rowIndex}][is_regex]' value='1' /></td>
						<td><button type='button' class='button skyrocket-sr-remove-row'>Remove</button></td>
					</tr>
				`;
				tableBody.append(rowHtml);
				rowIndex++;
			});

			tableBody.on('click', '.skyrocket-sr-remove-row', function() {
				$(this).closest('tr').remove();
			});
		});
		";
        wp_add_inline_script('skyrocket-sr-admin', $js);
    }

    /**
     * Render the Settings Page UI
     */
    public function render_settings_page()
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        $rules = get_option($this->option_name, array());
        ?>
        <div class="wrap">
            <h1>Skyrocket String Replacer</h1>
            <p>
                Replace visible text on published pages. This tool parses the rendered DOM and <strong>only</strong> modifies
                visible text nodes—ignoring HTML tags, attributes, CSS classes, and inline JavaScript.
            </p>

            <form method="post" action="options.php">
                <?php settings_fields('skyrocket_sr_group'); ?>

                <table class="widefat striped" style="max-width: 1100px; margin-top: 15px;">
                    <thead>
                        <tr>
                            <th style="width: 28%;">Find (String or Regex)</th>
                            <th style="width: 28%;">Replace With</th>
                            <th style="width: 24%;">CSS Class Context <span
                                    style="font-weight:normal; color:#666;">(Optional)</span></th>
                            <th style="width: 10%; text-align:center;">Use Regex</th>
                            <th style="width: 10%;">Action</th>
                        </tr>
                    </thead>
                    <tbody id="skyrocket-sr-rules-body">
                        <?php if (!empty($rules)): ?>
                            <?php foreach ($rules as $index => $rule): ?>
                                <tr class="skyrocket-sr-row">
                                    <td>
                                        <input type="text"
                                            name="<?php echo esc_attr($this->option_name); ?>[<?php echo $index; ?>][find]"
                                            value="<?php echo esc_attr($rule['find']); ?>" class="regular-text code" required />
                                    </td>
                                    <td>
                                        <input type="text"
                                            name="<?php echo esc_attr($this->option_name); ?>[<?php echo $index; ?>][replace]"
                                            value="<?php echo esc_attr($rule['replace']); ?>" class="regular-text" />
                                    </td>
                                    <td>
                                        <input type="text"
                                            name="<?php echo esc_attr($this->option_name); ?>[<?php echo $index; ?>][context]"
                                            value="<?php echo esc_attr($rule['context']); ?>" class="regular-text code"
                                            placeholder="e.g. entry-content" />
                                    </td>
                                    <td style="text-align:center;">
                                        <input type="checkbox"
                                            name="<?php echo esc_attr($this->option_name); ?>[<?php echo $index; ?>][is_regex]"
                                            value="1" <?php checked(1, $rule['is_regex']); ?> />
                                    </td>
                                    <td>
                                        <button type="button" class="button skyrocket-sr-remove-row">Remove</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="5">
                                <button type="button" id="skyrocket-sr-add-row" class="button button-secondary">+ Add
                                    Replacement Rule</button>
                            </td>
                        </tr>
                    </tfoot>
                </table>

                <div
                    style="max-width: 1100px; margin-top: 15px; background: #fff; padding: 12px 15px; border-left: 4px solid #2271b1; box-shadow: 0 1px 1px rgba(0,0,0,.04);">
                    <strong>Tips:</strong>
                    <ul style="margin: 5px 0 0 18px; list-style: disc;">
                        <li><strong>CSS Class Context:</strong> Enter a single class name without the dot (e.g.,
                            <code>product-title</code> or <code>entry-content</code>). The replacement will only occur if the
                            text is inside an element with that class.
                        </li>
                        <li><strong>Regex:</strong> You can enter raw regex patterns (e.g., <code>\bColor\b</code>) or include
                            delimiters and flags (e.g., <code>/\bcolor\b/i</code> for case-insensitive matching). Capture groups
                            like <code>$1</code> are supported in the replacement field.</li>
                    </ul>
                </div>

                <?php submit_button('Save Replacement Rules'); ?>
            </form>
        </div>
        <?php
    }

    /**
     * Start Output Buffering on frontend requests
     */
    public function start_buffer()
    {
        // Do not run on AJAX, REST API, Feeds, or Cron requests
        if (wp_doing_ajax() || wp_doing_cron() || is_feed() || (defined('REST_REQUEST') && REST_REQUEST)) {
            return;
        }

        $rules = get_option($this->option_name, array());
        if (empty($rules)) {
            return;
        }

        ob_start(array($this, 'process_html_output'));
    }

    /**
     * Parse HTML via DOMDocument and replace text nodes safely
     */
    public function process_html_output($html)
    {
        // Bail if output isn't HTML (e.g. JSON or XML)
        if (stripos($html, '<html') === false) {
            return $html;
        }

        $rules = get_option($this->option_name, array());
        if (empty($rules)) {
            return $html;
        }

        // Suppress libxml warnings for modern HTML5 tags (nav, section, svg, etc.)
        $prev_use_errors = libxml_use_internal_errors(true);

        $dom = new DOMDocument('1.0', 'UTF-8');
        // Force UTF-8 interpretation without altering structure
        $loaded = $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);

        if (!$loaded) {
            libxml_clear_errors();
            libxml_use_internal_errors($prev_use_errors);
            return $html;
        }

        // Remove the temporary XML encoding processing instruction
        foreach ($dom->childNodes as $item) {
            if ($item->nodeType === XML_PI_NODE) {
                $dom->removeChild($item);
                break;
            }
        }

        $xpath = new DOMXPath($dom);

        foreach ($rules as $rule) {
            $find = $rule['find'];
            $replace = $rule['replace'];
            $context = $rule['context'];
            $is_regex = !empty($rule['is_regex']);

            // Build XPath query targeting ONLY visible text nodes inside <body>
            // Explicitly ignores <script>, <style>, <noscript>, <textarea>, and HTML attributes
            if (!empty($context)) {
                // Match exact class name inside space-separated class attribute
                $safe_class = esc_attr($context);
                $query = "//body//*[contains(concat(' ', normalize-space(@class), ' '), ' {$safe_class} ')]//text()[not(ancestor::script) and not(ancestor::style) and not(ancestor::noscript) and not(ancestor::textarea)]";
            } else {
                $query = "//body//text()[not(ancestor::script) and not(ancestor::style) and not(ancestor::noscript) and not(ancestor::textarea)]";
            }

            $text_nodes = $xpath->query($query);
            if (!$text_nodes) {
                continue;
            }

            $pattern = $is_regex ? $this->prepare_regex_pattern($find) : null;

            foreach ($text_nodes as $node) {
                if (!($node instanceof DOMText) || XML_TEXT_NODE !== $node->nodeType) {
                    continue;
                }

                $original_text = $node->nodeValue;

                if ('' === trim($original_text)) {
                    continue;
                }

                if ($is_regex) {
                    $updated_text = @preg_replace($pattern, $replace, $original_text);
                    if (null !== $updated_text && $updated_text !== $original_text) {
                        $node->nodeValue = $updated_text;
                    }
                } else {
                    if (strpos($original_text, $find) !== false) {
                        $node->nodeValue = str_replace($find, $replace, $original_text);
                    }
                }
            }
        }

        $output = $dom->saveHTML();

        libxml_clear_errors();
        libxml_use_internal_errors($prev_use_errors);

        return $output ? $output : $html;
    }
}

new Skyrocket_String_Replacer();