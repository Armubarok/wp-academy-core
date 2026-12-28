<?php
/**
 * Configuration Admin Controller.
 *
 * @package WPAcademy\Application\Admin
 */

declare(strict_types=1);

namespace WPAcademy\Application\Admin;

use WPAcademy\Application\Configuration\ConfigurationService;

class ConfigurationAdmin
{
    private const GATEWAY_SECRET_KEYS = [
        'stripe_secret_key',
        'stripe_webhook_secret',
        'airwallex_client_id',
        'airwallex_api_key',
        'airwallex_webhook_secret',
    ];

    private ConfigurationService $configurationService;

    public function __construct(ConfigurationService $configurationService)
    {
        $this->configurationService = $configurationService;
    }

    public function init(): void
    {
        add_action('admin_init', [$this, 'handleSaveOnAdminInit']);
    }

    public function handleSaveOnAdminInit(): void
    {
        if (!isset($_GET['page']) || $_GET['page'] !== 'wp-academy-configuration') {
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['action']) || $_POST['action'] !== 'save_academy_configuration') {
            return;
        }
        if (!current_user_can('manage_academy_options')) {
            wp_die(esc_html__('You are not allowed to access this page.', 'wp-academy-core'));
        }
        $this->handleSave();
    }

    public function renderConfigurationPage(): void
    {
        if (!current_user_can('manage_academy_options')) {
            wp_die(esc_html__('You are not allowed to access this page.', 'wp-academy-core'));
        }

        $configuration = $this->handleSave();

        if ($configuration === null) {
            $configuration = $this->configurationService->getConfiguration();
        }

        if (function_exists('wp_enqueue_style')) {
            wp_enqueue_style(
                'wp-academy-admin-dashboard',
                plugin_dir_url(dirname(__DIR__, 2)) . 'assets/css/admin-dashboard.css',
                [],
                '2.0.0'
            );
        }

        $perPage = (int) $configuration->get('admin_items_per_page', 20);
        $defaultCurrency = strtoupper((string) $configuration->get('default_currency', 'USD'));
        $enablePrereqs = (bool) get_option('wp_academy_enable_prerequisites', false);
        $enableDrip = (bool) get_option('wp_academy_enable_drip_content', false);
        $pathwayPageId = (int) get_option('wp_academy_pathway_page_id', 0);
        $dashboardPageId = (int) get_option('wp_academy_dashboard_page_id', 0);
        $checkoutPageId = (int) get_option('wp_academy_checkout_page_id', 0);
        $thankYouPageId = (int) get_option('wp_academy_thank_you_page_id', 0);
        $removeOnUninstall = (string) get_option('wp_academy_remove_data_on_uninstall', '0') === '1';

        $pages = function_exists('get_pages') ? get_pages(['post_status' => 'publish']) : [];
        if (!is_array($pages)) {
            $pages = [];
        }

        echo '<div class="wrap wpa-admin-wrap">';
        AdminLayout::renderHeader('wp-academy-configuration', __('System Configuration', 'wp-academy-core'), __('Configure learning rules, storefront pages, payment gateways, and uninstall behavior.', 'wp-academy-core'));

        $this->renderNotices();

        echo '<form method="post" action="">';
        wp_nonce_field('save_academy_configuration', 'academy_config_nonce');
        echo '<input type="hidden" name="action" value="save_academy_configuration">';

        echo '<div class="wpa-panel wpa-section-gap">';
        echo '<div class="wpa-panel-header"><h2>' . esc_html__('System Settings', 'wp-academy-core') . '</h2></div>';
        echo '<div class="wpa-panel-content">';
        echo '<table class="form-table" role="presentation"><tbody>';

        echo '<tr>';
        echo '<th scope="row"><label for="admin_items_per_page">' . esc_html__('Admin Items Per Page', 'wp-academy-core') . '</label></th>';
        echo '<td>';
        echo '<input name="admin_items_per_page" type="number" step="1" min="5" max="100" id="admin_items_per_page" value="' . esc_attr((string) $perPage) . '" class="small-text">';
        echo '<p class="description">' . esc_html__('Rows displayed per page in Students and Reports tables (5 to 100).', 'wp-academy-core') . '</p>';
        echo '</td></tr>';

        echo '<tr>';
        echo '<th scope="row"><label for="default_currency">' . esc_html__('Default Currency (ISO 4217)', 'wp-academy-core') . '</label></th>';
        echo '<td>';
        echo '<input name="default_currency" type="text" maxlength="3" id="default_currency" value="' . esc_attr($defaultCurrency) . '" class="small-text" style="text-transform:uppercase;">';
        echo '<p class="description">' . esc_html__('Three-letter currency code used for direct checkout sessions and pricing checks (for example USD, EUR, IDR).', 'wp-academy-core') . '</p>';
        echo '</td></tr>';

        echo '<tr>';
        echo '<th scope="row"><label for="wp_academy_pathway_page_id">' . esc_html__('Learning Pathway Page', 'wp-academy-core') . '</label></th>';
        echo '<td>';
        echo '<select name="wp_academy_pathway_page_id" id="wp_academy_pathway_page_id">';
        echo '<option value="0">' . esc_html__('Default (/learning-pathway/)', 'wp-academy-core') . '</option>';
        foreach ($pages as $page) {
            if (!is_object($page) || !isset($page->ID, $page->post_title)) {
                continue;
            }
            $selected = selected($pathwayPageId, (int) $page->ID, false);
            echo '<option value="' . esc_attr((string) $page->ID) . '" ' . $selected . '>' . esc_html((string) $page->post_title) . '</option>';
        }
        echo '</select>';
        echo '<p class="description">' . esc_html__('Published WordPress page containing the [wp_academy_learning_pathway] shortcode.', 'wp-academy-core') . '</p>';
        echo '</td></tr>';

        foreach ([
            'wp_academy_dashboard_page_id' => ['label' => __('Student Dashboard Page', 'wp-academy-core'), 'val' => $dashboardPageId, 'default' => '/academy-dashboard/', 'sc' => '[wp_academy_student_dashboard]'],
            'wp_academy_checkout_page_id'  => ['label' => __('Checkout Page', 'wp-academy-core'), 'val' => $checkoutPageId, 'default' => '/academy-checkout/', 'sc' => '[wp_academy_checkout]'],
            'wp_academy_thank_you_page_id' => ['label' => __('Thank You Page', 'wp-academy-core'), 'val' => $thankYouPageId, 'default' => '/academy-thank-you/', 'sc' => '[wp_academy_thank_you]'],
        ] as $optKey => $meta) {
            echo '<tr>';
            echo '<th scope="row"><label for="' . esc_attr($optKey) . '">' . esc_html($meta['label']) . '</label></th>';
            echo '<td><select name="' . esc_attr($optKey) . '" id="' . esc_attr($optKey) . '">';
            echo '<option value="0">' . esc_html__('Default (' . $meta['default'] . ')', 'wp-academy-core') . '</option>';
            foreach ($pages as $page) {
                if (!is_object($page) || !isset($page->ID, $page->post_title)) {
                    continue;
                }
                echo '<option value="' . esc_attr((string) $page->ID) . '" ' . selected($meta['val'], (int) $page->ID, false) . '>' . esc_html((string) $page->post_title) . '</option>';
            }
            echo '</select><p class="description">' . esc_html__('Optional page override with shortcode ' . $meta['sc'] . '.', 'wp-academy-core') . '</p></td></tr>';
        }

        echo '<tr>';
        echo '<th scope="row"><label for="enable_prerequisites">' . esc_html__('Enable Course Prerequisites', 'wp-academy-core') . '</label></th>';
        echo '<td>';
        echo '<input name="enable_prerequisites" type="checkbox" id="enable_prerequisites" value="1" ' . checked($enablePrereqs, true, false) . '>';
        echo '<p class="description">' . esc_html__('Allows courses to require completion of another course before students open them.', 'wp-academy-core') . '</p>';
        echo '</td></tr>';

        echo '<tr>';
        echo '<th scope="row"><label for="enable_drip_content">' . esc_html__('Enable Drip Content', 'wp-academy-core') . '</label></th>';
        echo '<td>';
        echo '<input name="enable_drip_content" type="checkbox" id="enable_drip_content" value="1" ' . checked($enableDrip, true, false) . '>';
        echo '<p class="description">' . esc_html__('Allows lessons to unlock a set number of days after student enrollment.', 'wp-academy-core') . '</p>';
        echo '</td></tr>';

        echo '</tbody></table>';
        echo '</div></div>';

        echo '<div class="wpa-panel wpa-section-gap">';
        echo '<div class="wpa-panel-header"><h2>' . esc_html__('Payment Gateways', 'wp-academy-core') . '</h2></div>';
        echo '<div class="wpa-panel-content">';
        echo '<p class="description" style="margin-top:0;">' . esc_html__('Leave a credential field blank to keep the saved value. Check Clear to remove a stored credential.', 'wp-academy-core') . '</p>';
        echo '<table class="form-table" role="presentation"><tbody>';

        $fields = [
            'stripe_secret_key'        => __('Stripe Secret Key', 'wp-academy-core'),
            'stripe_webhook_secret'    => __('Stripe Webhook Secret', 'wp-academy-core'),
            'airwallex_client_id'      => __('Airwallex Client ID', 'wp-academy-core'),
            'airwallex_api_key'        => __('Airwallex API Key', 'wp-academy-core'),
            'airwallex_webhook_secret' => __('Airwallex Webhook Secret', 'wp-academy-core'),
        ];

        foreach ($fields as $key => $label) {
            $hasValue = (string) $configuration->get($key, '') !== '';
            $statusText = $hasValue ? __('Configured', 'wp-academy-core') : __('Not configured', 'wp-academy-core');
            $statusClass = $hasValue ? 'wpa-status-ok' : 'wpa-status-muted';

            echo '<tr>';
            echo '<th scope="row"><label for="' . esc_attr($key) . '">' . esc_html($label) . '</label></th>';
            echo '<td>';
            echo '<input name="' . esc_attr($key) . '" type="password" id="' . esc_attr($key) . '" value="" class="regular-text" autocomplete="new-password" placeholder="' . esc_attr($hasValue ? 'Leave blank to keep saved value' : 'Enter value') . '"> ';
            echo '<span class="wpa-status-label ' . esc_attr($statusClass) . '">' . esc_html($statusText) . '</span>';
            if ($hasValue) {
                echo '<label class="wpa-inline-checkbox"><input type="checkbox" name="clear_' . esc_attr($key) . '" value="1"> ' . esc_html__('Clear saved value', 'wp-academy-core') . '</label>';
            }
            echo '</td></tr>';
        }

        echo '</tbody></table>';
        echo '</div></div>';

        echo '<div class="wpa-panel wpa-section-gap">';
        echo '<div class="wpa-panel-header"><h2>' . esc_html__('Data & Uninstall', 'wp-academy-core') . '</h2></div>';
        echo '<div class="wpa-panel-content">';
        echo '<table class="form-table" role="presentation"><tbody>';
        echo '<tr>';
        echo '<th scope="row"><label for="wp_academy_remove_data_on_uninstall">' . esc_html__('Remove Data on Uninstall', 'wp-academy-core') . '</label></th>';
        echo '<td>';
        echo '<input name="wp_academy_remove_data_on_uninstall" type="checkbox" id="wp_academy_remove_data_on_uninstall" value="1" ' . checked($removeOnUninstall, true, false) . '>';
        echo '<p class="description">' . esc_html__('When checked, deleting the plugin permanently drops all WP Academy tables, options, and custom roles.', 'wp-academy-core') . '</p>';
        echo '</td></tr>';
        echo '</tbody></table>';
        echo '</div></div>';

        echo '<p class="submit">';
        echo '<button type="submit" name="submit" id="submit" class="wpa-btn wpa-btn-primary">' . esc_html__('Save Changes', 'wp-academy-core') . '</button>';
        echo '</p>';
        echo '</form>';

        $this->renderIntegrationReference();

        echo '</div>';
    }

    /**
     * Render read-only integration reference for shortcodes, endpoints, and verification URLs.
     */
    private function renderIntegrationReference(): void
    {
        $stripeWebhook = function_exists('rest_url') ? rest_url('academy/v1/webhooks/stripe') : '/wp-json/academy/v1/webhooks/stripe';
        $airwallexWebhook = function_exists('rest_url') ? rest_url('academy/v1/webhooks/airwallex') : '/wp-json/academy/v1/webhooks/airwallex';
        $checkoutEndpoint = function_exists('rest_url') ? rest_url('academy/v1/checkout') : '/wp-json/academy/v1/checkout';
        $verifyBase = function_exists('home_url') ? home_url('/certificate/verify/{uuid}') : '/certificate/verify/{uuid}';

        echo '<div class="wpa-panel wpa-section-gap">';
        echo '<div class="wpa-panel-header"><h2>' . esc_html__('Integration Reference', 'wp-academy-core') . '</h2></div>';
        echo '<div class="wpa-panel-content wpa-table-scroll">';
        echo '<table class="widefat striped"><tbody>';
        echo '<tr><th scope="row">' . esc_html__('Built-in Checkout URL', 'wp-academy-core') . '</th><td><code>' . esc_html(home_url('/academy-checkout/?product_type=course&product_id={ID}')) . '</code></td></tr>';
        echo '<tr><th scope="row">' . esc_html__('Built-in Thank You URL', 'wp-academy-core') . '</th><td><code>' . esc_html(home_url('/academy-thank-you/')) . '</code></td></tr>';
        echo '<tr><th scope="row">' . esc_html__('Built-in Student Dashboard URL', 'wp-academy-core') . '</th><td><code>' . esc_html(home_url('/academy-dashboard/')) . '</code></td></tr>';
        echo '<tr><th scope="row">' . esc_html__('Built-in Learning Pathway URL', 'wp-academy-core') . '</th><td><code>' . esc_html(home_url('/academy-learn/')) . '</code></td></tr>';
        echo '<tr><th scope="row">' . esc_html__('Checkout Shortcode', 'wp-academy-core') . '</th><td><code>[wp_academy_checkout]</code></td></tr>';
        echo '<tr><th scope="row">' . esc_html__('Thank You Shortcode', 'wp-academy-core') . '</th><td><code>[wp_academy_thank_you]</code></td></tr>';
        echo '<tr><th scope="row">' . esc_html__('Student Dashboard Shortcode', 'wp-academy-core') . '</th><td><code>[wp_academy_student_dashboard]</code></td></tr>';
        echo '<tr><th scope="row">' . esc_html__('Learning Pathway Shortcode', 'wp-academy-core') . '</th><td><code>[wp_academy_learning_pathway]</code></td></tr>';
        echo '<tr><th scope="row">' . esc_html__('Direct Checkout REST Endpoint', 'wp-academy-core') . '</th><td><code>POST ' . esc_html($checkoutEndpoint) . '</code></td></tr>';
        echo '<tr><th scope="row">' . esc_html__('Stripe Webhook URL', 'wp-academy-core') . '</th><td><code>' . esc_html($stripeWebhook) . '</code></td></tr>';
        echo '<tr><th scope="row">' . esc_html__('Airwallex Webhook URL', 'wp-academy-core') . '</th><td><code>' . esc_html($airwallexWebhook) . '</code></td></tr>';
        echo '<tr><th scope="row">' . esc_html__('Public Certificate Verification URL', 'wp-academy-core') . '</th><td><code>' . esc_html($verifyBase) . '</code></td></tr>';
        echo '</tbody></table>';
        echo '</div></div>';
    }

    /**
     * Persist posted settings when valid.
     *
     * @return \WPAcademy\Domain\Configuration\Configuration|null
     */
    private function handleSave(): ?\WPAcademy\Domain\Configuration\Configuration
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['action']) || $_POST['action'] !== 'save_academy_configuration') {
            return null;
        }

        if (!isset($_POST['academy_config_nonce']) || !wp_verify_nonce($_POST['academy_config_nonce'], 'save_academy_configuration')) {
            wp_die(esc_html__('Security check failed. Invalid nonce.', 'wp-academy-core'));
        }

        try {
            $configuration = $this->configurationService->getConfiguration();

            if (isset($_POST['admin_items_per_page'])) {
                $perPage = absint($_POST['admin_items_per_page']);
                $perPage = max(5, min(100, $perPage));
                $configuration = $configuration->with('admin_items_per_page', $perPage);
            }

            if (isset($_POST['default_currency'])) {
                $currency = strtoupper(preg_replace('/[^A-Za-z]/', '', sanitize_text_field(wp_unslash($_POST['default_currency']))) ?? '');
                if (strlen($currency) === 3) {
                    $configuration = $configuration->with('default_currency', $currency);
                }
            }

            foreach (self::GATEWAY_SECRET_KEYS as $secretKey) {
                $clearKey = 'clear_' . $secretKey;
                if (!empty($_POST[$clearKey])) {
                    $configuration = $configuration->with($secretKey, '');
                    continue;
                }

                if (isset($_POST[$secretKey])) {
                    $raw = trim(sanitize_text_field(wp_unslash($_POST[$secretKey])));
                    if ($raw !== '') {
                        $configuration = $configuration->with($secretKey, $raw);
                    }
                }
            }

            $this->configurationService->updateConfiguration($configuration);

            $enablePrereqs = isset($_POST['enable_prerequisites']) ? 1 : 0;
            update_option('wp_academy_enable_prerequisites', $enablePrereqs);

            $enableDrip = isset($_POST['enable_drip_content']) ? 1 : 0;
            update_option('wp_academy_enable_drip_content', $enableDrip);

            foreach (['wp_academy_pathway_page_id', 'wp_academy_dashboard_page_id', 'wp_academy_checkout_page_id', 'wp_academy_thank_you_page_id'] as $pageOpt) {
                if (isset($_POST[$pageOpt])) {
                    update_option($pageOpt, absint($_POST[$pageOpt]));
                }
            }

            $removeOnUninstall = isset($_POST['wp_academy_remove_data_on_uninstall']) ? '1' : '0';
            update_option('wp_academy_remove_data_on_uninstall', $removeOnUninstall);

            $redirectUrl = add_query_arg('settings-updated', 'true', admin_url('admin.php?page=wp-academy-configuration'));
            if (!function_exists('headers_sent') || !headers_sent()) {
                wp_safe_redirect($redirectUrl);
                exit;
            }

            add_settings_error('wp_academy_configuration', 'save_success', esc_html__('Configuration saved.', 'wp-academy-core'), 'success');
            return $configuration;
        } catch (\Exception $e) {
            add_settings_error('wp_academy_configuration', 'save_error', esc_html__('Failed to update configuration.', 'wp-academy-core'), 'error');
            return null;
        }
    }

    private function renderNotices(): void
    {
        if (isset($_GET['settings-updated']) && $_GET['settings-updated'] === 'true') {
            echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Configuration saved.', 'wp-academy-core') . '</p></div>';
        }

        settings_errors('wp_academy_configuration');
    }
}
