<?php
/**
 * Safely renders supported course video sources.
 *
 * @package WPAcademy\Application\Media
 */

declare(strict_types=1);

namespace WPAcademy\Application\Media;

final class VideoMediaRenderer
{
    public static function isSupportedSource(string $provider, string $url, int $attachmentId): bool
    {
        if ($provider === 'self_hosted') {
            $mimeType = $attachmentId > 0 ? get_post_mime_type($attachmentId) : false;
            return is_string($mimeType) && strpos($mimeType, 'video/') === 0;
        }

        if ($provider === 'youtube') {
            return self::youtubeId($url) !== '';
        }

        if ($provider === 'vimeo') {
            return self::vimeoId($url) !== '';
        }

        if ($provider === 'oembed' && function_exists('_wp_oembed_get_object')) {
            $parts = parse_url($url);
            if (!is_array($parts) || strtolower($parts['scheme'] ?? '') !== 'https') {
                return false;
            }

            return (bool) _wp_oembed_get_object()->get_provider(esc_url_raw($url, ['https']), false);
        }

        return false;
    }

    public static function render(string $provider, string $url = '', int $attachmentId = 0): string
    {
        if ($provider === 'self_hosted') {
            return self::renderAttachment($attachmentId);
        }

        if ($provider === 'youtube') {
            $videoId = self::youtubeId($url);
            if ($videoId === '') {
                return '';
            }

            return '<div class="wpa-video-frame"><iframe src="https://www.youtube-nocookie.com/embed/'
                . esc_attr($videoId)
                . '" title="' . esc_attr__('Course video', 'wp-academy-core')
                . '" loading="lazy" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe></div>';
        }

        if ($provider === 'vimeo') {
            $videoId = self::vimeoId($url);
            if ($videoId === '') {
                return '';
            }

            return '<div class="wpa-video-frame"><iframe src="https://player.vimeo.com/video/'
                . esc_attr($videoId)
                . '" title="' . esc_attr__('Course video', 'wp-academy-core')
                . '" loading="lazy" allow="autoplay; fullscreen; picture-in-picture" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe></div>';
        }

        if ($provider === 'oembed') {
            return self::renderOembed($url);
        }

        return '';
    }

    private static function renderAttachment(int $attachmentId): string
    {
        if ($attachmentId < 1) {
            return '';
        }

        $mimeType = get_post_mime_type($attachmentId);
        $url = wp_get_attachment_url($attachmentId);
        if (!$url || !is_string($mimeType) || strpos($mimeType, 'video/') !== 0) {
            return '';
        }

        return '<div class="wpa-video-frame"><video controls playsinline preload="metadata"><source src="'
            . esc_url($url) . '" type="' . esc_attr($mimeType) . '">'
            . esc_html__('Your browser does not support embedded video.', 'wp-academy-core')
            . '</video></div>';
    }

    private static function renderOembed(string $url): string
    {
        if (!function_exists('wp_oembed_get') || !function_exists('_wp_oembed_get_object')) {
            return '';
        }

        $url = esc_url_raw($url, ['https']);
        if ($url === '') {
            return '';
        }

        $provider = _wp_oembed_get_object()->get_provider($url, false);
        if (!$provider) {
            return '<p class="wpa-video-link"><a href="' . esc_url($url) . '" target="_blank" rel="noopener noreferrer">'
                . esc_html__('Open video', 'wp-academy-core') . '</a></p>';
        }

        $embed = wp_oembed_get($url, ['width' => 1280, 'height' => 720]);
        if (!is_string($embed) || $embed === '') {
            return '<p class="wpa-video-link"><a href="' . esc_url($url) . '" target="_blank" rel="noopener noreferrer">'
                . esc_html__('Open video', 'wp-academy-core') . '</a></p>';
        }

        $allowed = wp_kses_allowed_html('post');
        $allowed['iframe'] = [
            'allow' => true,
            'allowfullscreen' => true,
            'class' => true,
            'height' => true,
            'loading' => true,
            'referrerpolicy' => true,
            'src' => true,
            'title' => true,
            'width' => true,
        ];

        return '<div class="wpa-video-frame">' . wp_kses($embed, $allowed) . '</div>';
    }

    private static function youtubeId(string $url): string
    {
        $parts = parse_url($url);
        if (!is_array($parts) || !isset($parts['host']) || strtolower($parts['scheme'] ?? '') !== 'https') {
            return '';
        }

        $host = strtolower($parts['host']);
        $id = '';
        if ($host === 'youtu.be') {
            $id = trim((string) ($parts['path'] ?? ''), '/');
        } elseif (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtube-nocookie.com', 'www.youtube-nocookie.com'], true)) {
            if (isset($parts['query'])) {
                parse_str($parts['query'], $query);
                $id = (string) ($query['v'] ?? '');
            }
            if ($id === '' && preg_match('~^/(?:embed|shorts|live)/([A-Za-z0-9_-]{11})~', (string) ($parts['path'] ?? ''), $matches)) {
                $id = $matches[1];
            }
        }

        return preg_match('/^[A-Za-z0-9_-]{11}$/', $id) ? $id : '';
    }

    private static function vimeoId(string $url): string
    {
        $parts = parse_url($url);
        if (!is_array($parts) || !isset($parts['host']) || strtolower($parts['scheme'] ?? '') !== 'https') {
            return '';
        }

        if (!in_array(strtolower($parts['host']), ['vimeo.com', 'www.vimeo.com', 'player.vimeo.com'], true)) {
            return '';
        }

        return preg_match('~(?:^|/)(?:video/)?([0-9]{5,12})(?:/|$)~', (string) ($parts['path'] ?? ''), $matches)
            ? $matches[1]
            : '';
    }
}
