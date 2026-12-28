<?php
/**
 * Student Certificate Controller.
 *
 * @package WPAcademy\Application\Frontend
 */

declare(strict_types=1);

namespace WPAcademy\Application\Frontend;

use WPAcademy\Application\Certificate\CertificateService;

class StudentCertificateController
{
    private CertificateService $certificateService;

    public function __construct(CertificateService $certificateService)
    {
        $this->certificateService = $certificateService;
    }

    public function init(): void
    {
        add_action('wp_ajax_wpa_download_certificate', [$this, 'handleDownload']);
    }

    public function handleDownload(): void
    {
        if (!is_user_logged_in()) {
            wp_die('Unauthorized', 'Unauthorized', ['response' => 401]);
        }

        $userId = get_current_user_id();
        $uuid = isset($_GET['uuid']) ? sanitize_text_field($_GET['uuid']) : '';

        if (!preg_match('/^[a-f0-9\-]{36}$/', $uuid)) {
            wp_die('Invalid Certificate ID', 'Bad Request', ['response' => 400]);
        }

        // We can use wpdb or a specific findByUuid method in repository if it exists.
        // Let's assume the repository has findByUuid since it's common.
        // Actually, we should get the certificates for the user and find the matching one to enforce ownership.
        $certificates = $this->certificateService->findByUserId($userId);
        $foundCertificate = null;
        foreach ($certificates as $cert) {
            if ($cert->getCertificateUuid() === $uuid) {
                $foundCertificate = $cert;
                break;
            }
        }

        if (!$foundCertificate) {
            wp_die('Certificate not found or unauthorized', 'Not Found', ['response' => 404]);
        }

        $uploadDir = wp_upload_dir();
        $issuedDir = realpath($uploadDir['basedir'] . '/wp-academy/issued');
        $filepath = $issuedDir !== false ? realpath($issuedDir . '/' . $uuid . '.pdf') : false;

        if ($filepath === false || strpos($filepath, $issuedDir . DIRECTORY_SEPARATOR) !== 0 || !is_file($filepath)) {
            wp_die('Certificate PDF is not available yet. Please try again later.', 'Not Found', ['response' => 404]);
        }

        header('Cache-Control: private, no-store, no-cache, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="Certificate-' . $uuid . '.pdf"');
        header('Content-Length: ' . filesize($filepath));
        readfile($filepath);
        exit;
    }
}
