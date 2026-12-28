<?php
/**
 * WpdbCertificateTemplateRepository Integration Test.
 *
 * @package WPAcademy\Tests\Integration\Repository
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Integration\Repository;

use WP_UnitTestCase;
use WPAcademy\Infrastructure\Certificate\WpdbCertificateTemplateRepository;
use WPAcademy\Domain\Certificate\CertificateTemplate;

class WpdbCertificateTemplateRepositoryIntegrationTest extends WP_UnitTestCase
{
    private WpdbCertificateTemplateRepository $repository;

    public function setUp(): void
    {
        parent::setUp();
        global $wpdb;
        $this->repository = new WpdbCertificateTemplateRepository($wpdb);
    }

    public function testCreatePersistsToDatabase()
    {
        $template = new CertificateTemplate(
            null,
            'Template A',
            '/path/to/a.pdf',
            '{}',
            new \DateTimeImmutable(),
            new \DateTimeImmutable()
        );

        $id = $this->repository->create($template);
        
        $this->assertGreaterThan(0, $id);

        global $wpdb;
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}academy_certificate_templates WHERE id = %d", $id));
        
        $this->assertNotNull($row);
        $this->assertSame('Template A', $row->name);
        $this->assertSame('/path/to/a.pdf', $row->pdf_file_path);
        $this->assertSame('{}', $row->fields_json);
    }

    public function testFindByIdReturnsTemplate()
    {
        global $wpdb;
        $table = "{$wpdb->prefix}academy_certificate_templates";
        
        $wpdb->insert($table, [
            'name' => 'Template B',
            'pdf_file_path' => '/path/to/b.pdf',
            'fields_json' => '{"x": 10}',
            'created_at' => current_time('mysql'),
            'updated_at' => current_time('mysql')
        ]);
        
        $id = $wpdb->insert_id;
        
        $template = $this->repository->findById($id);
        
        $this->assertNotNull($template);
        $this->assertSame($id, $template->getId());
        $this->assertSame('Template B', $template->getName());
        $this->assertSame('/path/to/b.pdf', $template->getPdfFilePath());
        $this->assertSame('{"x": 10}', $template->getFieldsJson());
    }

    public function testUpdateModifiesDatabase()
    {
        global $wpdb;
        $table = "{$wpdb->prefix}academy_certificate_templates";
        
        $wpdb->insert($table, [
            'name' => 'Old Template',
            'pdf_file_path' => '/old.pdf',
            'fields_json' => '[]',
            'created_at' => current_time('mysql'),
            'updated_at' => current_time('mysql')
        ]);
        
        $id = $wpdb->insert_id;
        
        $template = new CertificateTemplate(
            $id,
            'New Template',
            '/new.pdf',
            '[1]',
            new \DateTimeImmutable(),
            new \DateTimeImmutable()
        );
        
        $this->repository->update($template);
        
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $id));
        
        $this->assertSame('New Template', $row->name);
        $this->assertSame('/new.pdf', $row->pdf_file_path);
        $this->assertSame('[1]', $row->fields_json);
    }
    
    public function testDeleteRemovesFromDatabase()
    {
        global $wpdb;
        $table = "{$wpdb->prefix}academy_certificate_templates";
        
        $wpdb->insert($table, [
            'name' => 'To Delete',
            'pdf_file_path' => '/del.pdf',
            'fields_json' => '[]',
            'created_at' => current_time('mysql'),
            'updated_at' => current_time('mysql')
        ]);
        
        $id = $wpdb->insert_id;
        
        $this->repository->delete($id);
        
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $id));
        
        $this->assertNull($row);
    }
}
