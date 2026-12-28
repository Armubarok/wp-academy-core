<?php
/**
 * WpdbCertificateRepository Integration Test.
 *
 * @package WPAcademy\Tests\Integration\Repository
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Integration\Repository;

use WP_UnitTestCase;
use WPAcademy\Infrastructure\Certificate\WpdbCertificateRepository;
use WPAcademy\Domain\Certificate\Certificate;

class WpdbCertificateRepositoryIntegrationTest extends WP_UnitTestCase
{
    private WpdbCertificateRepository $repository;

    public function setUp(): void
    {
        parent::setUp();
        global $wpdb;
        $this->repository = new WpdbCertificateRepository($wpdb);
    }

    public function testCreatePersistsToDatabase()
    {
        $certificate = new Certificate(
            null,
            '550e8400-e29b-41d4-a716-446655440000',
            10,
            20,
            30,
            95,
            new \DateTimeImmutable()
        );

        $id = $this->repository->create($certificate);
        
        $this->assertGreaterThan(0, $id);

        global $wpdb;
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}academy_certificates WHERE id = %d", $id));
        
        $this->assertNotNull($row);
        $this->assertSame('550e8400-e29b-41d4-a716-446655440000', $row->certificate_uuid);
        $this->assertEquals(10, $row->user_id);
        $this->assertEquals(20, $row->course_id);
        $this->assertEquals(30, $row->completion_id);
        $this->assertEquals(95, $row->score_percent);
    }

    public function testFindByIdReturnsCertificate()
    {
        global $wpdb;
        $table = "{$wpdb->prefix}academy_certificates";
        
        $wpdb->insert($table, [
            'certificate_uuid' => '650e8400-e29b-41d4-a716-446655440001',
            'user_id' => 1,
            'course_id' => 2,
            'completion_id' => 3,
            'score_percent' => 100,
            'issued_at' => current_time('mysql'),
            'created_at' => current_time('mysql'),
            'updated_at' => current_time('mysql')
        ]);
        
        $id = $wpdb->insert_id;
        
        $certificate = $this->repository->findById($id);
        
        $this->assertNotNull($certificate);
        $this->assertSame($id, $certificate->getId());
        $this->assertSame('650e8400-e29b-41d4-a716-446655440001', $certificate->getCertificateUuid());
        $this->assertSame(1, $certificate->getUserId());
    }

    public function testFindByUuidReturnsCertificate()
    {
        global $wpdb;
        $table = "{$wpdb->prefix}academy_certificates";
        
        $wpdb->insert($table, [
            'certificate_uuid' => '750e8400-e29b-41d4-a716-446655440002',
            'user_id' => 5,
            'course_id' => 6,
            'completion_id' => 7,
            'score_percent' => null,
            'issued_at' => current_time('mysql'),
            'created_at' => current_time('mysql'),
            'updated_at' => current_time('mysql')
        ]);
        
        $certificate = $this->repository->findByUuid('750e8400-e29b-41d4-a716-446655440002');
        
        $this->assertNotNull($certificate);
        $this->assertSame('750e8400-e29b-41d4-a716-446655440002', $certificate->getCertificateUuid());
        $this->assertSame(5, $certificate->getUserId());
        $this->assertNull($certificate->getScorePercent());
    }

    public function testFindByCompletionIdReturnsCertificate()
    {
        global $wpdb;
        $table = "{$wpdb->prefix}academy_certificates";
        
        $wpdb->insert($table, [
            'certificate_uuid' => '850e8400-e29b-41d4-a716-446655440003',
            'user_id' => 10,
            'course_id' => 11,
            'completion_id' => 12,
            'score_percent' => 80,
            'issued_at' => current_time('mysql'),
            'created_at' => current_time('mysql'),
            'updated_at' => current_time('mysql')
        ]);
        
        $certificate = $this->repository->findByCompletionId(12);
        
        $this->assertNotNull($certificate);
        $this->assertSame('850e8400-e29b-41d4-a716-446655440003', $certificate->getCertificateUuid());
        $this->assertSame(12, $certificate->getCompletionId());
    }
}
