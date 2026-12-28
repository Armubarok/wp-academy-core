<?php
/**
 * Zoom and Google Calendar meeting integration.
 *
 * @package WPAcademy\Infrastructure\Meeting
 */

declare(strict_types=1);

namespace WPAcademy\Infrastructure\Meeting;

class MeetingProviderService
{
    private const OPTION = 'wp_academy_meeting_integrations';

    /**
     * @return array{connected: bool, account_email: string, client_id: string, has_secret: bool, redirect_uri: string}
     */
    public function getStatus(string $provider): array
    {
        $this->assertProvider($provider);
        $options = $this->getOptions();
        $client = $options['clients'][$provider] ?? [];
        $token = $options['tokens'][$provider] ?? [];

        return [
            'connected' => !empty($token['access_token']) || !empty($token['refresh_token']),
            'account_email' => (string) ($token['account_email'] ?? ''),
            'client_id' => (string) ($client['client_id'] ?? ''),
            'has_secret' => !empty($client['client_secret']),
            'redirect_uri' => admin_url('admin-post.php?action=wpa_meeting_oauth_callback'),
        ];
    }

    public function saveClientCredentials(string $provider, string $clientId, string $clientSecret, bool $clearSecret): void
    {
        $this->assertProvider($provider);
        $clientId = trim($clientId);
        if ($clientId === '') {
            throw new \InvalidArgumentException('Client ID is required.');
        }

        $options = $this->getOptions();
        $client = $options['clients'][$provider] ?? [];
        $credentialsChanged = (string) ($client['client_id'] ?? '') !== $clientId
            || $clearSecret
            || ($clientSecret !== '' && (string) ($client['client_secret'] ?? '') !== $clientSecret);
        $client['client_id'] = $clientId;

        if ($clearSecret) {
            $client['client_secret'] = '';
        } elseif ($clientSecret !== '') {
            $client['client_secret'] = $clientSecret;
        }

        $options['clients'][$provider] = $client;
        if ($credentialsChanged) {
            unset($options['tokens'][$provider]);
        }
        $this->saveOptions($options);
    }

    public function getAuthorizationUrl(string $provider, string $state): string
    {
        $this->assertProvider($provider);
        $client = $this->getOptions()['clients'][$provider] ?? [];
        if (empty($client['client_id']) || empty($client['client_secret'])) {
            throw new \RuntimeException('Save the provider Client ID and Client Secret before connecting.');
        }

        $params = [
            'response_type' => 'code',
            'client_id' => $client['client_id'],
            'redirect_uri' => admin_url('admin-post.php?action=wpa_meeting_oauth_callback'),
            'state' => $state,
        ];

        if ($provider === 'google') {
            $params['scope'] = 'openid email https://www.googleapis.com/auth/calendar.events';
            $params['access_type'] = 'offline';
            $params['prompt'] = 'consent';
            $params['include_granted_scopes'] = 'true';
            $baseUrl = 'https://accounts.google.com/o/oauth2/v2/auth';
        } else {
            $baseUrl = 'https://zoom.us/oauth/authorize';
        }

        return add_query_arg($params, $baseUrl);
    }

    public function completeAuthorization(string $provider, string $code): void
    {
        $this->assertProvider($provider);
        $options = $this->getOptions();
        $client = $options['clients'][$provider] ?? [];
        if (empty($client['client_id']) || empty($client['client_secret'])) {
            throw new \RuntimeException('Provider credentials are incomplete. Save them and reconnect.');
        }

        $form = [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => admin_url('admin-post.php?action=wpa_meeting_oauth_callback'),
        ];
        $headers = [];
        if ($provider === 'google') {
            $form['client_id'] = $client['client_id'];
            $form['client_secret'] = $client['client_secret'];
            $tokenUrl = 'https://oauth2.googleapis.com/token';
        } else {
            $tokenUrl = 'https://zoom.us/oauth/token';
            $headers['Authorization'] = 'Basic ' . base64_encode($client['client_id'] . ':' . $client['client_secret']);
        }

        $token = $this->requestForm($provider, $tokenUrl, $form, $headers);
        if (empty($token['access_token'])) {
            throw new \RuntimeException('The provider did not return an access token. Check the OAuth app settings.');
        }

        $options['tokens'][$provider] = [
            'access_token' => (string) $token['access_token'],
            'refresh_token' => (string) ($token['refresh_token'] ?? ($options['tokens'][$provider]['refresh_token'] ?? '')),
            'expires_at' => time() + max(0, (int) ($token['expires_in'] ?? 3600)),
            'account_email' => '',
        ];
        $this->saveOptions($options);

        $profile = $provider === 'google'
            ? $this->apiRequest($provider, 'GET', 'https://www.googleapis.com/oauth2/v2/userinfo')
            : $this->apiRequest($provider, 'GET', 'https://api.zoom.us/v2/users/me');

        $email = (string) ($profile['email'] ?? '');
        $options['tokens'][$provider]['account_email'] = sanitize_email($email);
        $this->saveOptions($options);
    }

    public function disconnect(string $provider): void
    {
        $this->assertProvider($provider);
        $options = $this->getOptions();
        unset($options['tokens'][$provider]);
        $this->saveOptions($options);
    }

    /**
     * @return array{external_id: string, join_url: string}
     */
    public function saveMeeting(
        string $provider,
        string $externalId,
        string $title,
        string $description,
        string $startAt,
        int $duration,
        string $timezone
    ): array {
        $this->assertProvider($provider);
        $start = $this->parseStart($startAt, $timezone);
        $end = $start->modify('+' . $duration . ' minutes');

        if ($provider === 'zoom') {
            $payload = [
                'topic' => $title,
                'agenda' => $description,
                'type' => 2,
                'start_time' => $start->format('Y-m-d\TH:i:s'),
                'duration' => $duration,
                'timezone' => $timezone,
            ];

            if ($externalId === '') {
                $meeting = $this->apiRequest($provider, 'POST', 'https://api.zoom.us/v2/users/me/meetings', $payload);
            } else {
                $this->apiRequest($provider, 'PATCH', 'https://api.zoom.us/v2/meetings/' . rawurlencode($externalId), $payload);
                $meeting = $this->apiRequest($provider, 'GET', 'https://api.zoom.us/v2/meetings/' . rawurlencode($externalId));
            }

            return [
                'external_id' => (string) ($meeting['id'] ?? $externalId),
                'join_url' => $this->validateJoinUrl($provider, (string) ($meeting['join_url'] ?? '')),
            ];
        }

        $event = [
            'summary' => $title,
            'description' => $description,
            'start' => [
                'dateTime' => $start->format(\DateTimeInterface::RFC3339),
                'timeZone' => $timezone,
            ],
            'end' => [
                'dateTime' => $end->format(\DateTimeInterface::RFC3339),
                'timeZone' => $timezone,
            ],
        ];

        if ($externalId === '') {
            $event['conferenceData'] = [
                'createRequest' => [
                    'requestId' => $this->generateRequestId(),
                    'conferenceSolutionKey' => ['type' => 'hangoutsMeet'],
                ],
            ];
            $meeting = $this->apiRequest(
                $provider,
                'POST',
                'https://www.googleapis.com/calendar/v3/calendars/primary/events?conferenceDataVersion=1&sendUpdates=all',
                $event
            );
        } else {
            $meeting = $this->apiRequest(
                $provider,
                'PATCH',
                'https://www.googleapis.com/calendar/v3/calendars/primary/events/' . rawurlencode($externalId) . '?conferenceDataVersion=1&sendUpdates=all',
                $event
            );
        }

        return [
            'external_id' => (string) ($meeting['id'] ?? $externalId),
            'join_url' => $this->validateJoinUrl(
                $provider,
                (string) ($meeting['hangoutLink'] ?? $this->findVideoEntryPoint($meeting['conferenceData'] ?? []))
            ),
        ];
    }

    public function deleteMeeting(string $provider, string $externalId): void
    {
        if ($externalId === '') {
            return;
        }

        $this->assertProvider($provider);
        if ($provider === 'zoom') {
            $url = 'https://api.zoom.us/v2/meetings/' . rawurlencode($externalId);
        } else {
            $url = 'https://www.googleapis.com/calendar/v3/calendars/primary/events/' . rawurlencode($externalId) . '?sendUpdates=all';
        }

        try {
            $this->apiRequest($provider, 'DELETE', $url);
        } catch (\RuntimeException $e) {
            if (strpos($e->getMessage(), 'HTTP 404') !== false) {
                return;
            }
            throw $e;
        }
    }

    private function apiRequest(string $provider, string $method, string $url, ?array $payload = null): array
    {
        $token = $this->accessToken($provider);
        $headers = ['Authorization' => 'Bearer ' . $token];
        if ($payload !== null) {
            $headers['Content-Type'] = 'application/json';
        }

        return $this->request($provider, $url, [
            'method' => $method,
            'timeout' => 20,
            'headers' => $headers,
            'body' => $payload === null ? null : wp_json_encode($payload),
        ]);
    }

    private function accessToken(string $provider): string
    {
        $options = $this->getOptions();
        $token = $options['tokens'][$provider] ?? [];
        if (!empty($token['access_token']) && (int) ($token['expires_at'] ?? 0) > time() + 60) {
            return (string) $token['access_token'];
        }
        if (empty($token['refresh_token'])) {
            throw new \RuntimeException('The meeting provider is not connected or its session expired. Reconnect it in WP Academy settings.');
        }

        $client = $options['clients'][$provider] ?? [];
        $form = [
            'grant_type' => 'refresh_token',
            'refresh_token' => $token['refresh_token'],
        ];
        $headers = [];
        if ($provider === 'google') {
            $form['client_id'] = $client['client_id'] ?? '';
            $form['client_secret'] = $client['client_secret'] ?? '';
            $tokenUrl = 'https://oauth2.googleapis.com/token';
        } else {
            $tokenUrl = 'https://zoom.us/oauth/token';
            $headers['Authorization'] = 'Basic ' . base64_encode(
                (string) ($client['client_id'] ?? '') . ':' . (string) ($client['client_secret'] ?? '')
            );
        }

        $refreshed = $this->requestForm($provider, $tokenUrl, $form, $headers);
        if (empty($refreshed['access_token'])) {
            throw new \RuntimeException('The meeting provider could not refresh its session. Reconnect it in WP Academy settings.');
        }

        $options['tokens'][$provider]['access_token'] = (string) $refreshed['access_token'];
        $options['tokens'][$provider]['refresh_token'] = (string) ($refreshed['refresh_token'] ?? $token['refresh_token']);
        $options['tokens'][$provider]['expires_at'] = time() + max(0, (int) ($refreshed['expires_in'] ?? 3600));
        $this->saveOptions($options);

        return (string) $refreshed['access_token'];
    }

    private function requestForm(string $provider, string $url, array $form, array $headers): array
    {
        $headers['Content-Type'] = 'application/x-www-form-urlencoded';
        return $this->request($provider, $url, [
            'method' => 'POST',
            'timeout' => 20,
            'headers' => $headers,
            'body' => $form,
        ]);
    }

    private function request(string $provider, string $url, array $args): array
    {
        $response = wp_remote_request($url, $args);
        if (is_wp_error($response)) {
            throw new \RuntimeException(sprintf('%s request failed: %s', $this->providerLabel($provider), $response->get_error_message()));
        }

        $status = (int) wp_remote_retrieve_response_code($response);
        $body = (string) wp_remote_retrieve_body($response);
        $decoded = $body === '' ? [] : json_decode($body, true);
        if ($status < 200 || $status >= 300) {
            $message = is_array($decoded)
                ? (string) ($decoded['message'] ?? $decoded['error_description'] ?? $decoded['error'] ?? '')
                : '';
            throw new \RuntimeException(sprintf(
                '%s API request failed (HTTP %d)%s',
                $this->providerLabel($provider),
                $status,
                $message !== '' ? ': ' . sanitize_text_field($message) : '.'
            ));
        }

        if (!is_array($decoded)) {
            throw new \RuntimeException(sprintf('%s returned an invalid response.', $this->providerLabel($provider)));
        }

        return $decoded;
    }

    private function parseStart(string $startAt, string $timezone): \DateTimeImmutable
    {
        try {
            $zone = new \DateTimeZone($timezone);
            $start = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $startAt, $zone);
        } catch (\Throwable $e) {
            throw new \InvalidArgumentException('Choose a valid meeting date, time, and timezone.');
        }

        $errors = \DateTimeImmutable::getLastErrors();
        if (!$start || (is_array($errors) && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            throw new \InvalidArgumentException('Choose a valid meeting date and time.');
        }

        return $start;
    }

    private function validateJoinUrl(string $provider, string $url): string
    {
        $url = esc_url_raw($url, ['https']);
        $parts = parse_url($url);
        $host = is_array($parts) ? strtolower((string) ($parts['host'] ?? '')) : '';
        $validHost = $provider === 'zoom'
            ? ($host === 'zoom.us' || substr($host, -8) === '.zoom.us')
            : $host === 'meet.google.com';

        if (!$url || !$validHost) {
            return '';
        }

        return $url;
    }

    private function findVideoEntryPoint(array $conferenceData): string
    {
        foreach (($conferenceData['entryPoints'] ?? []) as $entryPoint) {
            if (($entryPoint['entryPointType'] ?? '') === 'video') {
                return (string) ($entryPoint['uri'] ?? '');
            }
        }

        return '';
    }

    private function generateRequestId(): string
    {
        if (function_exists('wp_generate_uuid4')) {
            return wp_generate_uuid4();
        }

        return bin2hex(random_bytes(16));
    }

    private function getOptions(): array
    {
        $options = get_option(self::OPTION, []);
        return is_array($options) ? $options : [];
    }

    private function saveOptions(array $options): void
    {
        if (get_option(self::OPTION, null) === null) {
            add_option(self::OPTION, $options, '', 'no');
            return;
        }

        update_option(self::OPTION, $options, false);
    }

    private function assertProvider(string $provider): void
    {
        if (!in_array($provider, ['zoom', 'google'], true)) {
            throw new \InvalidArgumentException('Unknown meeting provider.');
        }
    }

    private function providerLabel(string $provider): string
    {
        return $provider === 'google' ? 'Google Calendar' : 'Zoom';
    }
}
