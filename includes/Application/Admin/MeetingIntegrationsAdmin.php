<?php
/**
 * Meeting provider connection settings.
 *
 * @package WPAcademy\Application\Admin
 */

declare(strict_types=1);

namespace WPAcademy\Application\Admin;

use WPAcademy\Infrastructure\Meeting\MeetingProviderService;

class MeetingIntegrationsAdmin
{
    private const PAGE = 'wp-academy-meeting-integrations';

    private MeetingProviderService $meetingService;

    public function __construct(MeetingProviderService $meetingService)
    {
        $this->meetingService = $meetingService;
    }

    public function init(): void
    {
        add_action('admin_menu', [$this, 'registerMenu']);
        add_action('admin_post_wpa_meeting_save_credentials', [$this, 'saveCredentials']);
        add_action('admin_post_wpa_meeting_connect', [$this, 'connectProvider']);
        add_action('admin_post_wpa_meeting_disconnect', [$this, 'disconnectProvider']);
        add_action('admin_post_wpa_meeting_oauth_callback', [$this, 'handleOAuthCallback']);
    }

    public function registerMenu(): void
    {
        add_submenu_page(
            'wp-academy-dashboard',
            esc_html__('Meeting Integrations', 'wp-academy-core'),
            esc_html__('Meetings', 'wp-academy-core'),
            'manage_academy_options',
            self::PAGE,
            [$this, 'renderPage']
        );
    }

    public function renderPage(): void
    {
        if (!current_user_can('manage_academy_options')) {
            wp_die(esc_html__('You are not allowed to manage meeting integrations.', 'wp-academy-core'));
        }

        echo '<div class="wrap"><h1>' . esc_html__('Meeting Integrations', 'wp-academy-core') . '</h1>';
        echo '<p>' . esc_html__('Connect the site administrator’s Zoom and Google accounts. These shared connections are used when course topics create live sessions.', 'wp-academy-core') . '</p>';
        $this->renderNotice();

        foreach (['zoom' => 'Zoom', 'google' => 'Google Meet'] as $provider => $label) {
            $status = $this->meetingService->getStatus($provider);
            echo '<section class="card" style="max-width:900px;padding:20px;margin:20px 0">';
            echo '<h2>' . esc_html($label) . '</h2>';
            if ($status['connected']) {
                echo '<p><strong>' . esc_html__('Connected', 'wp-academy-core') . '</strong>';
                if ($status['account_email'] !== '') {
                    echo ' &mdash; ' . esc_html($status['account_email']);
                }
                echo '</p>';
            } else {
                echo '<p>' . esc_html__('Not connected. Configure the OAuth application, then connect the site owner account.', 'wp-academy-core') . '</p>';
            }
            if ($provider === 'zoom') {
                echo '<p class="description">' . esc_html__('Enable the Zoom OAuth scopes user:read:user and meeting:write:meeting in the app.', 'wp-academy-core') . '</p>';
            } else {
                echo '<p class="description">' . esc_html__('Enable Google Calendar API. The connection requests Calendar event and account email access.', 'wp-academy-core') . '</p>';
            }

            echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
            echo '<input type="hidden" name="action" value="wpa_meeting_save_credentials">';
            echo '<input type="hidden" name="provider" value="' . esc_attr($provider) . '">';
            wp_nonce_field('wpa_meeting_save_' . $provider);
            echo '<table class="form-table"><tbody>';
            echo '<tr><th><label for="' . esc_attr($provider) . '-client-id">' . esc_html__('Client ID', 'wp-academy-core') . '</label></th><td><input class="regular-text" type="text" id="' . esc_attr($provider) . '-client-id" name="client_id" value="' . esc_attr($status['client_id']) . '" autocomplete="off" required></td></tr>';
            echo '<tr><th><label for="' . esc_attr($provider) . '-client-secret">' . esc_html__('Client Secret', 'wp-academy-core') . '</label></th><td><input class="regular-text" type="password" id="' . esc_attr($provider) . '-client-secret" name="client_secret" value="" autocomplete="new-password" placeholder="' . esc_attr($status['has_secret'] ? __('Saved. Leave blank to keep it.', 'wp-academy-core') : __('Enter the OAuth client secret', 'wp-academy-core')) . '">';
            if ($status['has_secret']) {
                echo '<p><label><input type="checkbox" name="clear_secret" value="1"> ' . esc_html__('Clear saved secret', 'wp-academy-core') . '</label></p>';
            }
            echo '</td></tr>';
            echo '<tr><th>' . esc_html__('OAuth Redirect URI', 'wp-academy-core') . '</th><td><input class="large-text code" type="text" readonly value="' . esc_attr($status['redirect_uri']) . '"><p class="description">' . esc_html__('Register this exact URI in the provider’s OAuth application.', 'wp-academy-core') . '</p></td></tr>';
            echo '</tbody></table>';
            submit_button(__('Save Credentials', 'wp-academy-core'));
            echo '</form>';

            if ($status['client_id'] !== '' && $status['has_secret']) {
                echo '<div style="display:flex;gap:8px;flex-wrap:wrap">';
                echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="wpa_meeting_connect"><input type="hidden" name="provider" value="' . esc_attr($provider) . '">';
                wp_nonce_field('wpa_meeting_connect_' . $provider);
                submit_button($status['connected'] ? __('Reconnect Account', 'wp-academy-core') : __('Connect Account', 'wp-academy-core'), 'secondary', 'submit', false);
                echo '</form>';
                if ($status['connected']) {
                    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="wpa_meeting_disconnect"><input type="hidden" name="provider" value="' . esc_attr($provider) . '">';
                    wp_nonce_field('wpa_meeting_disconnect_' . $provider);
                    submit_button(__('Disconnect', 'wp-academy-core'), 'delete', 'submit', false);
                    echo '</form>';
                }
                echo '</div>';
            }
            echo '</section>';
        }

        echo '<p class="description">' . esc_html__('Google Meet links are created as Google Calendar events. Tokens are stored on this WordPress site and are never sent to learners. Disconnect removes the saved tokens; revoke the app permission in the provider account if you also want to remove its authorization there.', 'wp-academy-core') . '</p>';
        echo '</div>';
    }

    public function saveCredentials(): void
    {
        $providerInput = $_POST['provider'] ?? '';
        $provider = is_string($providerInput) ? sanitize_key(wp_unslash($providerInput)) : '';
        if (!current_user_can('manage_academy_options')) {
            wp_die(esc_html__('You are not allowed to manage meeting integrations.', 'wp-academy-core'));
        }
        check_admin_referer('wpa_meeting_save_' . $provider);

        try {
            $this->meetingService->saveClientCredentials(
                $provider,
                isset($_POST['client_id']) && is_string($_POST['client_id']) ? sanitize_text_field(wp_unslash($_POST['client_id'])) : '',
                isset($_POST['client_secret']) && is_string($_POST['client_secret']) ? sanitize_text_field(wp_unslash($_POST['client_secret'])) : '',
                !empty($_POST['clear_secret'])
            );
        } catch (\InvalidArgumentException $e) {
            wp_die(esc_html($e->getMessage()));
        }

        $this->redirect(['meeting_notice' => 'credentials_saved', 'provider' => $provider]);
    }

    public function connectProvider(): void
    {
        $providerInput = $_POST['provider'] ?? '';
        $provider = is_string($providerInput) ? sanitize_key(wp_unslash($providerInput)) : '';
        if (!current_user_can('manage_academy_options')) {
            wp_die(esc_html__('You are not allowed to manage meeting integrations.', 'wp-academy-core'));
        }
        check_admin_referer('wpa_meeting_connect_' . $provider);

        $state = wp_generate_password(48, false, false);
        try {
            $authorizationUrl = $this->meetingService->getAuthorizationUrl($provider, $state);
        } catch (\InvalidArgumentException $e) {
            wp_die(esc_html($e->getMessage()));
        } catch (\RuntimeException $e) {
            wp_die(esc_html($e->getMessage()));
        }

        set_transient(
            'wpa_meeting_oauth_' . hash('sha256', $state),
            ['provider' => $provider, 'user_id' => get_current_user_id()],
            15 * MINUTE_IN_SECONDS
        );
        wp_redirect($authorizationUrl, 302, 'WP Academy');
        exit;
    }

    public function disconnectProvider(): void
    {
        $providerInput = $_POST['provider'] ?? '';
        $provider = is_string($providerInput) ? sanitize_key(wp_unslash($providerInput)) : '';
        if (!current_user_can('manage_academy_options')) {
            wp_die(esc_html__('You are not allowed to manage meeting integrations.', 'wp-academy-core'));
        }
        check_admin_referer('wpa_meeting_disconnect_' . $provider);

        try {
            $this->meetingService->disconnect($provider);
        } catch (\InvalidArgumentException $e) {
            wp_die(esc_html($e->getMessage()));
        }

        $this->redirect(['meeting_notice' => 'disconnected', 'provider' => $provider]);
    }

    public function handleOAuthCallback(): void
    {
        if (!current_user_can('manage_academy_options')) {
            wp_die(esc_html__('You are not allowed to connect meeting providers.', 'wp-academy-core'));
        }

        $stateInput = $_GET['state'] ?? '';
        $state = is_string($stateInput) ? sanitize_text_field(wp_unslash($stateInput)) : '';
        $stateKey = 'wpa_meeting_oauth_' . hash('sha256', $state);
        $stateData = $state !== '' ? get_transient($stateKey) : false;
        if (!is_array($stateData) || (int) ($stateData['user_id'] ?? 0) !== get_current_user_id()) {
            wp_die(esc_html__('Meeting provider authorization expired or could not be verified. Start the connection again.', 'wp-academy-core'));
        }
        delete_transient($stateKey);

        $provider = (string) ($stateData['provider'] ?? '');
        if (isset($_GET['error']) || !isset($_GET['code']) || !is_string($_GET['code']) || $_GET['code'] === '') {
            $this->redirect(['meeting_notice' => 'authorization_failed', 'provider' => $provider]);
        }

        $code = sanitize_text_field(wp_unslash($_GET['code']));
        try {
            $this->meetingService->completeAuthorization($provider, $code);
        } catch (\InvalidArgumentException $e) {
            wp_die(esc_html($e->getMessage()));
        } catch (\RuntimeException $e) {
            wp_die(esc_html($e->getMessage()));
        }

        $this->redirect(['meeting_notice' => 'connected', 'provider' => $provider]);
    }

    private function renderNotice(): void
    {
        $noticeInput = $_GET['meeting_notice'] ?? '';
        $providerInput = $_GET['provider'] ?? '';
        $notice = is_string($noticeInput) ? sanitize_key(wp_unslash($noticeInput)) : '';
        $provider = is_string($providerInput) ? sanitize_key(wp_unslash($providerInput)) : '';
        $messages = [
            'credentials_saved' => __('Credentials saved.', 'wp-academy-core'),
            'connected' => __('The provider account is connected.', 'wp-academy-core'),
            'disconnected' => __('The provider account is disconnected.', 'wp-academy-core'),
            'authorization_failed' => __('Authorization was declined or failed. Check the provider app and try again.', 'wp-academy-core'),
        ];
        if (!isset($messages[$notice])) {
            return;
        }

        $class = $notice === 'authorization_failed' ? 'notice notice-error' : 'notice notice-success';
        echo '<div class="' . esc_attr($class) . ' is-dismissible"><p>' . esc_html($messages[$notice]);
        if (in_array($provider, ['zoom', 'google'], true)) {
            echo ' <strong>' . esc_html($provider === 'google' ? 'Google Meet' : 'Zoom') . '</strong>';
        }
        echo '</p></div>';
    }

    private function redirect(array $args): void
    {
        wp_safe_redirect(add_query_arg($args, admin_url('admin.php?page=' . self::PAGE)));
        exit;
    }
}
