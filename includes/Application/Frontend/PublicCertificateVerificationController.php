<?php
/**
 * Public Certificate Verification Controller.
 *
 * @package WPAcademy\Application\Frontend
 */

declare(strict_types=1);

namespace WPAcademy\Application\Frontend;

use WPAcademy\Domain\Certificate\CertificateRepositoryInterface;

class PublicCertificateVerificationController
{
    private CertificateRepositoryInterface $certificateRepository;

    public function __construct(CertificateRepositoryInterface $certificateRepository)
    {
        $this->certificateRepository = $certificateRepository;
    }

    public function init(): void
    {
        add_action('init', [$this, 'addRewriteRules']);
        add_filter('query_vars', [$this, 'addQueryVars']);
        add_action('template_redirect', [$this, 'handleRequest']);
    }

    public function addRewriteRules(): void
    {
        add_rewrite_rule(
            '^certificate/verify/([a-f0-9\-]{36})/?$',
            'index.php?wpa_verify_cert=$matches[1]',
            'top'
        );
    }

    public function addQueryVars(array $vars): array
    {
        $vars[] = 'wpa_verify_cert';
        return $vars;
    }

    public function handleRequest(): void
    {
        $uuid = get_query_var('wpa_verify_cert');
        if (empty($uuid) || !is_string($uuid)) {
            return;
        }
        if (!preg_match('/^[a-f0-9\-]{36}$/', $uuid)) {
            status_header(404);
            $this->renderView(null);
            exit;
        }

        // We assume the repository has findByUuid since we added it there during Domain inspection/design
        // Wait, did WpdbCertificateRepository have findByUuid? Yes, I saw it.
        $certificate = $this->certificateRepository->findByUuid($uuid);

        if (!$certificate) {
            status_header(404);
            $this->renderView(null);
            exit;
        }

        $this->renderView($certificate);
        exit;
    }

    private function renderView(?\WPAcademy\Domain\Certificate\Certificate $certificate): void
    {
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Certificate Verification - WP Academy</title>
            <style>
                body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; background: #f9fafb; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; }
                .card { background: white; padding: 40px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); max-width: 500px; width: 100%; text-align: center; }
                .status-valid { color: #10b981; font-weight: bold; font-size: 24px; margin-bottom: 20px; }
                .status-invalid { color: #ef4444; font-weight: bold; font-size: 24px; margin-bottom: 20px; }
                .detail { margin: 15px 0; text-align: left; border-bottom: 1px solid #eee; padding-bottom: 10px; }
                .label { font-size: 12px; color: #6b7280; text-transform: uppercase; }
                .value { font-size: 16px; color: #111827; font-weight: 500; }
            </style>
        </head>
        <body>
            <div class="card">
                <?php if ($certificate): ?>
                    <?php
                        $userId = $certificate->getUserId();
                        $userData = get_userdata($userId);
                        $studentName = $userData ? trim($userData->first_name . ' ' . $userData->last_name) : 'Student';
                        if (empty(trim($studentName)) && $userData) {
                            $studentName = $userData->display_name;
                        }
                        
                        $coursePost = get_post($certificate->getCourseId());
                        $courseName = $coursePost ? $coursePost->post_title : 'Unknown Course';
                    ?>
                    <div class="status-valid">✓ Certificate Valid</div>
                    <div class="detail">
                        <div class="label">Student Name</div>
                        <div class="value"><?php echo esc_html($studentName); ?></div>
                    </div>
                    <div class="detail">
                        <div class="label">Course Completed</div>
                        <div class="value"><?php echo esc_html($courseName); ?></div>
                    </div>
                    <div class="detail">
                        <div class="label">Issue Date</div>
                        <div class="value"><?php echo esc_html($certificate->getIssuedAt()->format('F j, Y')); ?></div>
                    </div>
                    <div class="detail">
                        <div class="label">Certificate ID</div>
                        <div class="value"><?php echo esc_html($certificate->getCertificateUuid()); ?></div>
                    </div>
                <?php else: ?>
                    <div class="status-invalid">✗ Certificate Not Found</div>
                    <p>The certificate identifier provided does not match any records in our system.</p>
                <?php endif; ?>
            </div>
        </body>
        </html>
        <?php
    }
}
