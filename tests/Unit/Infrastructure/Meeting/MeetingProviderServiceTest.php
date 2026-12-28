<?php
/**
 * Meeting provider API tests.
 *
 * @package WPAcademy\Tests\Unit\Infrastructure\Meeting
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Infrastructure\Meeting;

use PHPUnit\Framework\TestCase;
use WPAcademy\Infrastructure\Meeting\MeetingProviderService;

class MeetingProviderServiceTest extends TestCase
{
    private MeetingProviderService $service;

    protected function setUp(): void
    {
        $this->service = new MeetingProviderService();
        $GLOBALS['mock_wp_options'] = [
            'wp_academy_meeting_integrations' => [
                'clients' => [
                    'google' => ['client_id' => 'google-client', 'client_secret' => 'google-secret'],
                    'zoom' => ['client_id' => 'zoom-client', 'client_secret' => 'zoom-secret'],
                ],
                'tokens' => [
                    'google' => ['access_token' => 'google-access', 'refresh_token' => 'google-refresh', 'expires_at' => time() + 3600],
                    'zoom' => ['access_token' => 'zoom-access', 'refresh_token' => 'zoom-refresh', 'expires_at' => time() + 3600],
                ],
            ],
        ];
        unset($GLOBALS['mock_wp_remote_request_callback']);
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['mock_wp_options'], $GLOBALS['mock_wp_remote_request_callback']);
        parent::tearDown();
    }

    public function testCreatesGoogleCalendarEventAndReturnsOnlyTheMeetJoinLink(): void
    {
        $GLOBALS['mock_wp_remote_request_callback'] = static function (string $url, array $args): array {
            TestCase::assertStringContainsString('/calendar/v3/calendars/primary/events?conferenceDataVersion=1', $url);
            TestCase::assertSame('POST', $args['method']);
            TestCase::assertSame('Bearer google-access', $args['headers']['Authorization']);
            $event = json_decode((string) $args['body'], true);
            TestCase::assertSame('Course session', $event['summary']);
            TestCase::assertSame('America/New_York', $event['start']['timeZone']);
            TestCase::assertSame('hangoutsMeet', $event['conferenceData']['createRequest']['conferenceSolutionKey']['type']);

            return [
                'response' => ['code' => 200],
                'body' => json_encode([
                    'id' => 'event-42',
                    'hangoutLink' => 'https://meet.google.com/abc-defg-hij',
                    'conferenceData' => ['entryPoints' => [['entryPointType' => 'video', 'uri' => 'https://meet.google.com/abc-defg-hij']]],
                ]),
            ];
        };

        $meeting = $this->service->saveMeeting(
            'google',
            '',
            'Course session',
            'Topic description',
            '2026-06-01T10:30',
            45,
            'America/New_York'
        );

        $this->assertSame(['external_id' => 'event-42', 'join_url' => 'https://meet.google.com/abc-defg-hij'], $meeting);
    }

    public function testCreatesZoomMeetingWithoutReturningHostStartUrl(): void
    {
        $GLOBALS['mock_wp_remote_request_callback'] = static function (string $url, array $args): array {
            TestCase::assertSame('https://api.zoom.us/v2/users/me/meetings', $url);
            TestCase::assertSame('POST', $args['method']);
            TestCase::assertSame('Bearer zoom-access', $args['headers']['Authorization']);
            $meeting = json_decode((string) $args['body'], true);
            TestCase::assertSame('2026-06-01T10:30:00', $meeting['start_time']);
            TestCase::assertSame('UTC', $meeting['timezone']);

            return [
                'response' => ['code' => 201],
                'body' => json_encode([
                    'id' => 12345,
                    'join_url' => 'https://zoom.us/j/12345',
                    'start_url' => 'https://zoom.us/s/host-only-secret',
                ]),
            ];
        };

        $meeting = $this->service->saveMeeting('zoom', '', 'Course session', '', '2026-06-01T10:30', 60, 'UTC');

        $this->assertSame(['external_id' => '12345', 'join_url' => 'https://zoom.us/j/12345'], $meeting);
        $this->assertArrayNotHasKey('start_url', $meeting);
    }

    public function testChangingClientCredentialsInvalidatesStoredTokens(): void
    {
        $this->service->saveClientCredentials('google', 'new-client', 'new-secret', false);

        $this->assertFalse($this->service->getStatus('google')['connected']);
        $this->assertArrayNotHasKey('google', $GLOBALS['mock_wp_options']['wp_academy_meeting_integrations']['tokens']);
    }
}
