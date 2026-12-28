<?php
/**
 * Video media rendering tests.
 *
 * @package WPAcademy\Tests\Unit\Application\Media
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Application\Media;

use PHPUnit\Framework\TestCase;
use WPAcademy\Application\Media\VideoMediaRenderer;

class VideoMediaRendererTest extends TestCase
{
    public function testRendersYoutubeAndVimeoUsingValidatedEmbedHosts(): void
    {
        $youtube = VideoMediaRenderer::render('youtube', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ');
        $vimeo = VideoMediaRenderer::render('vimeo', 'https://vimeo.com/123456789');

        $this->assertStringContainsString('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', $youtube);
        $this->assertStringContainsString('https://player.vimeo.com/video/123456789', $vimeo);
    }

    public function testRejectsLookalikeHostsAndMalformedVideoIds(): void
    {
        $this->assertSame('', VideoMediaRenderer::render('youtube', 'https://youtube.com.attacker.test/watch?v=dQw4w9WgXcQ'));
        $this->assertSame('', VideoMediaRenderer::render('youtube', 'https://youtube.com/watch?v=bad'));
        $this->assertFalse(VideoMediaRenderer::isSupportedSource('vimeo', 'http://vimeo.com/123456789', 0));
    }
}
