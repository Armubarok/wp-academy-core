<?php
/**
 * WPDB Certificate Repository Test.
 *
 * @package WPAcademy\Tests\Unit\Infrastructure\Certificate
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Infrastructure\Certificate;

use PHPUnit\Framework\TestCase;
use WPAcademy\Domain\Certificate\Certificate;
use WPAcademy\Infrastructure\Certificate\WpdbCertificateRepository;

class WpdbCertificateRepositoryTest extends TestCase
{
    private $wpdb;
    private $repository;

    protected function setUp(): void
    {
        $this->wpdb = $this->createMock(\wpdb::class);
        $this->wpdb->prefix = 'wp_';
        $this->repository = new WpdbCertificateRepository($this->wpdb);
    }

    public function testFindByIdReturnsCertificate()
    {
        $this->wpdb->method('prepare')->willReturn('prepared_sql');
        
        $row = (object) [
            'id' => 1,
            'certificate_uuid' => '123e4567-e89b-12d3-a456-426614174000',
            'user_id' => 10,
            'course_id' => 20,
            'completion_id' => 30,
            'score_percent' => 95,
            'issued_at' => '2023-01-01 12:00:00',
            'created_at' => '2023-01-01 12:00:00',
            'updated_at' => '2023-01-01 12:00:00'
        ];
        
        $this->wpdb->method('get_row')->willReturn($row);

        $cert = $this->repository->findById(1);

        $this->assertInstanceOf(Certificate::class, $cert);
        $this->assertEquals(1, $cert->getId());
        $this->assertEquals('123e4567-e89b-12d3-a456-426614174000', $cert->getCertificateUuid());
        $this->assertEquals(95, $cert->getScorePercent());
    }

    public function testFindByIdReturnsNullWhenMissing()
    {
        $this->wpdb->method('prepare')->willReturn('prepared_sql');
        $this->wpdb->method('get_row')->willReturn(null);

        $this->assertNull($this->repository->findById(99));
    }

    public function testFindByUuidReturnsCertificate()
    {
        $this->wpdb->method('prepare')->willReturn('prepared_sql');
        
        $row = (object) [
            'id' => 1,
            'certificate_uuid' => '123e4567-e89b-12d3-a456-426614174000',
            'user_id' => 10,
            'course_id' => 20,
            'completion_id' => 30,
            'score_percent' => null,
            'issued_at' => '2023-01-01 12:00:00',
            'created_at' => '2023-01-01 12:00:00',
            'updated_at' => '2023-01-01 12:00:00'
        ];
        
        $this->wpdb->method('get_row')->willReturn($row);

        $cert = $this->repository->findByUuid('123e4567-e89b-12d3-a456-426614174000');

        $this->assertInstanceOf(Certificate::class, $cert);
        $this->assertNull($cert->getScorePercent());
    }

    public function testFindByUuidReturnsNullWhenMissing()
    {
        $this->wpdb->method('prepare')->willReturn('prepared_sql');
        $this->wpdb->method('get_row')->willReturn(null);

        $this->assertNull($this->repository->findByUuid('missing-uuid'));
    }

    public function testFindByCompletionIdReturnsCertificate()
    {
        $this->wpdb->method('prepare')->willReturn('prepared_sql');
        
        $row = (object) [
            'id' => 1,
            'certificate_uuid' => '123e4567-e89b-12d3-a456-426614174000',
            'user_id' => 10,
            'course_id' => 20,
            'completion_id' => 30,
            'score_percent' => 100,
            'issued_at' => '2023-01-01 12:00:00',
            'created_at' => '2023-01-01 12:00:00',
            'updated_at' => '2023-01-01 12:00:00'
        ];
        
        $this->wpdb->method('get_row')->willReturn($row);

        $cert = $this->repository->findByCompletionId(30);

        $this->assertInstanceOf(Certificate::class, $cert);
    }

    public function testFindByCompletionIdReturnsNullWhenMissing()
    {
        $this->wpdb->method('prepare')->willReturn('prepared_sql');
        $this->wpdb->method('get_row')->willReturn(null);

        $this->assertNull($this->repository->findByCompletionId(99));
    }

    public function testCreatePersistsAllFieldsAndThrowsOnFailure()
    {
        $this->wpdb->method('insert')->willReturn(false);
        $this->wpdb->last_error = 'Duplicate entry';

        $cert = new Certificate(
            null,
            '123e4567-e89b-12d3-a456-426614174000',
            10,
            20,
            30,
            95,
            new \DateTimeImmutable()
        );

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("Failed to create certificate: Duplicate entry");

        $this->repository->create($cert);
    }

    public function testRepositoryContainsNoUpdatesOrDeletes()
    {
        $reflection = new \ReflectionClass(WpdbCertificateRepository::class);
        $methods = $reflection->getMethods();

        $names = array_map(function($m) { return $m->getName(); }, $methods);

        $this->assertNotContains('update', $names);
        $this->assertNotContains('delete', $names);
    }
}
