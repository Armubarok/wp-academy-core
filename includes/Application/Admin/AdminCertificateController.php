<?php
/**
 * Admin Certificate Controller.
 *
 * @package WPAcademy\Application\Admin
 */

declare(strict_types=1);

namespace WPAcademy\Application\Admin;

use WPAcademy\Application\Certificate\CertificateTemplateService;

class AdminCertificateController
{
    private CertificateTemplateService $templateService;

    public function __construct(CertificateTemplateService $templateService)
    {
        $this->templateService = $templateService;
    }

    public function init(): void
    {
        add_action('admin_enqueue_scripts', [$this, 'enqueueScripts']);
        add_action('wp_ajax_wpa_upload_certificate_template', [$this, 'handleUploadTemplate']);
        add_action('wp_ajax_wpa_save_certificate_fields', [$this, 'handleSaveFields']);
        add_action('wp_ajax_wpa_rename_certificate_template', [$this, 'handleRenameTemplate']);
        add_action('wp_ajax_wpa_delete_certificate_template', [$this, 'handleDeleteTemplate']);
        add_action('wp_ajax_wpa_preview_certificate_template', [$this, 'handlePreviewTemplate']);
    }

    public function enqueueScripts(string $hook): void
    {
        if (!str_ends_with($hook, '_page_wp-academy-certificates')) {
            return;
        }

        wp_enqueue_style(
            'wp-academy-admin-dashboard',
            plugin_dir_url(dirname(__DIR__, 2)) . 'assets/css/admin-dashboard.css',
            [],
            '2.0.0'
        );

        wp_enqueue_media();
        wp_enqueue_script(
            'wpa-admin-certificate',
            plugin_dir_url(dirname(__DIR__, 2)) . 'assets/js/admin-certificate.js',
            ['jquery'],
            '2.0.0',
            true
        );

        wp_localize_script('wpa-admin-certificate', 'wpaCertAdmin', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('wpa_cert_admin_nonce'),
        ]);
    }

    public function renderPage(): void
    {
        if (!current_user_can('manage_academy_options')) {
            wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'wp-academy-core'));
        }

        $templates = $this->templateService->findAll();
        $nonce = wp_create_nonce('wpa_cert_admin_nonce');

        echo '<div class="wrap wpa-admin-wrap">';
        AdminLayout::renderHeader('wp-academy-certificates', __('Certificate Templates', 'wp-academy-core'), __('Upload PDF templates, map dynamic field positions, and assign templates in Course Builder.', 'wp-academy-core'));

        echo '<div id="wpa-cert-notice" class="wpa-inline-notice" role="status" aria-live="polite" hidden></div>';

        echo '<div class="wpa-panel wpa-section-gap">';
        echo '<div class="wpa-panel-header"><h2>' . esc_html__('Existing Templates', 'wp-academy-core') . '</h2></div>';
        echo '<div class="wpa-panel-content wpa-table-scroll">';

        if (empty($templates)) {
            echo '<div class="wpa-empty-state">';
            echo '<p>' . esc_html__('No certificate templates uploaded yet. Upload a PDF template below so courses can issue certificates on completion.', 'wp-academy-core') . '</p>';
            echo '</div>';
        } else {
            echo '<table class="wp-list-table widefat fixed striped">';
            echo '<thead><tr><th style="width:60px;">ID</th><th>' . esc_html__('Template Name', 'wp-academy-core') . '</th><th>' . esc_html__('PDF File', 'wp-academy-core') . '</th><th style="width:320px;">' . esc_html__('Actions', 'wp-academy-core') . '</th></tr></thead>';
            echo '<tbody>';
            foreach ($templates as $t) {
                $id = (int) $t->getId();
                $previewUrl = add_query_arg([
                    'action' => 'wpa_preview_certificate_template',
                    'id'     => $id,
                    'nonce'  => $nonce,
                ], admin_url('admin-ajax.php'));
                $fileName = basename($t->getPdfFilePath());

                echo '<tr>';
                echo '<td>' . esc_html((string) $id) . '</td>';
                echo '<td><span class="wpa-template-name-text">' . esc_html($t->getName()) . '</span></td>';
                echo '<td><code>' . esc_html($fileName) . '</code></td>';
                echo '<td class="wpa-action-row">';
                echo '<button type="button" class="button wpa-edit-template" data-id="' . esc_attr((string) $id) . '" data-name="' . esc_attr($t->getName()) . '" data-fields="' . esc_attr($t->getFieldsJson()) . '">' . esc_html__('Edit Fields', 'wp-academy-core') . '</button> ';
                echo '<button type="button" class="button wpa-rename-template" data-id="' . esc_attr((string) $id) . '" data-name="' . esc_attr($t->getName()) . '">' . esc_html__('Rename', 'wp-academy-core') . '</button> ';
                echo '<a class="button" href="' . esc_url($previewUrl) . '" target="_blank" rel="noopener noreferrer">' . esc_html__('Preview PDF', 'wp-academy-core') . '</a> ';
                echo '<button type="button" class="button button-link-delete wpa-delete-template" data-id="' . esc_attr((string) $id) . '" data-name="' . esc_attr($t->getName()) . '">' . esc_html__('Delete', 'wp-academy-core') . '</button>';
                echo '</td>';
                echo '</tr>';
            }
            echo '</tbody></table>';
        }
        echo '</div></div>';

        echo '<div class="wpa-panel wpa-section-gap">';
        echo '<div class="wpa-panel-header"><h2>' . esc_html__('Upload New Template', 'wp-academy-core') . '</h2></div>';
        echo '<div class="wpa-panel-content">';
        echo '<form id="wpa-upload-template-form" class="wpa-form-row">';
        echo '<div><label for="wpa-template-name"><strong>' . esc_html__('Template Name', 'wp-academy-core') . '</strong></label><br>';
        echo '<input type="text" id="wpa-template-name" class="regular-text" placeholder="' . esc_attr__('e.g. Completion Certificate A4', 'wp-academy-core') . '" required></div>';
        echo '<div><label for="wpa-template-file"><strong>' . esc_html__('PDF File', 'wp-academy-core') . '</strong></label><br>';
        echo '<input type="file" id="wpa-template-file" accept="application/pdf" required></div>';
        echo '<div class="wpa-form-align-end"><button type="submit" class="wpa-btn wpa-btn-primary">' . esc_html__('Upload Template', 'wp-academy-core') . '</button></div>';
        echo '</form>';
        echo '</div></div>';

        echo '<div id="wpa-mapper-container" class="wpa-panel wpa-section-gap" hidden>';
        echo '<div class="wpa-panel-header"><h2>' . esc_html__('Map Dynamic Fields', 'wp-academy-core') . ' <span id="wpa-mapper-template-label"></span></h2></div>';
        echo '<div class="wpa-panel-content">';
        echo '<p class="description">' . esc_html__('Edit the JSON configuration for XY coordinates (in mm), font size, alignment, and color.', 'wp-academy-core') . '</p>';
        echo '<input type="hidden" id="wpa-mapper-template-id">';
        echo '<label for="wpa-mapper-fields" class="screen-reader-text">' . esc_html__('Template fields JSON', 'wp-academy-core') . '</label>';
        echo '<textarea id="wpa-mapper-fields" rows="12" style="width:100%; font-family: monospace;"></textarea>';
        echo '<p class="wpa-action-row" style="margin-top:12px;">';
        echo '<button type="button" id="wpa-save-fields" class="wpa-btn wpa-btn-primary">' . esc_html__('Save Fields', 'wp-academy-core') . '</button> ';
        echo '<button type="button" id="wpa-cancel-mapper" class="button">' . esc_html__('Close', 'wp-academy-core') . '</button>';
        echo '</p>';
        echo '</div></div>';

        echo '</div>';
    }

    public function handleUploadTemplate(): void
    {
        check_ajax_referer('wpa_cert_admin_nonce', 'nonce');

        if (!current_user_can('manage_academy_options')) {
            wp_send_json_error(['message' => 'Unauthorized']);
        }

        if (empty($_FILES['file']) || empty($_POST['name'])) {
            wp_send_json_error(['message' => 'Missing file or name.']);
        }

        $file = $_FILES['file'];
        $name = sanitize_text_field(wp_unslash($_POST['name']));

        if ($file['error'] !== UPLOAD_ERR_OK) {
            wp_send_json_error(['message' => 'File upload error.']);
        }

        // Explicit extension check
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if ($extension !== 'pdf') {
            wp_send_json_error(['message' => 'Only files with .pdf extension are allowed.']);
        }

        // Explicit MIME check
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if ($mime !== 'application/pdf') {
            wp_send_json_error(['message' => 'Only PDF files are allowed.']);
        }

        // PDF signature check
        $header = file_get_contents($file['tmp_name'], false, null, 0, 5);
        if ($header !== '%PDF-') {
            wp_send_json_error(['message' => 'Invalid PDF signature.']);
        }

        $uploadDir = wp_upload_dir();
        $targetDir = $uploadDir['basedir'] . '/wp-academy/templates';
        if (!is_dir($targetDir)) {
            wp_mkdir_p($targetDir);
        }

        // Deny direct HTTP access on Apache 2.2 and 2.4; Nginx must block this folder in server config.
        $htaccessPath = $targetDir . '/.htaccess';
        if (!file_exists($htaccessPath)) {
            $denyRules = "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nOrder deny,allow\nDeny from all\n</IfModule>\n";
            file_put_contents($htaccessPath, $denyRules);
        }
        $indexPath = $targetDir . '/index.php';
        if (!file_exists($indexPath)) {
            file_put_contents($indexPath, "<?php // Silence is golden.\n");
        }

        $filename = wp_unique_filename($targetDir, sanitize_file_name($file['name']));
        $filename = preg_replace('/\.pdf$/i', '', $filename) . '.pdf';

        $targetFile = $targetDir . '/' . $filename;

        if (move_uploaded_file($file['tmp_name'], $targetFile)) {
            $defaultFields = [
                'student_name' => ['x' => 105, 'y' => 100, 'font' => 'helvetica', 'font_size' => 24, 'align' => 'C', 'color' => '#000000', 'width' => 0],
                'course_name' => ['x' => 105, 'y' => 130, 'font' => 'helvetica', 'font_size' => 18, 'align' => 'C', 'color' => '#333333', 'width' => 0],
                'completion_date' => ['x' => 105, 'y' => 160, 'font' => 'helvetica', 'font_size' => 14, 'align' => 'C', 'color' => '#666666', 'width' => 0],
                'certificate_number' => ['x' => 20, 'y' => 190, 'font' => 'helvetica', 'font_size' => 10, 'align' => 'L', 'color' => '#999999', 'width' => 0],
            ];

            try {
                $template = $this->templateService->createTemplate($name, $targetFile, (string) json_encode($defaultFields));
                wp_send_json_success(['message' => 'Template uploaded successfully.', 'id' => $template->getId()]);
            } catch (\Throwable $e) {
                wp_send_json_error(['message' => 'Failed to save template record.']);
            }
        } else {
            wp_send_json_error(['message' => 'Failed to move uploaded file.']);
        }
    }

    public function handleSaveFields(): void
    {
        check_ajax_referer('wpa_cert_admin_nonce', 'nonce');

        if (!current_user_can('manage_academy_options')) {
            wp_send_json_error(['message' => 'Unauthorized']);
        }

        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        $fieldsJson = isset($_POST['fields']) ? wp_unslash($_POST['fields']) : '';

        if ($id <= 0 || empty($fieldsJson)) {
            wp_send_json_error(['message' => 'Invalid data.']);
        }

        $decodedFields = json_decode($fieldsJson, true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decodedFields)) {
            wp_send_json_error(['message' => 'Invalid JSON format.']);
        }

        try {
            $template = $this->templateService->getTemplate($id);
            if (!$template) {
                wp_send_json_error(['message' => 'Template not found.']);
            }

            $this->templateService->updateTemplate($id, $template->getName(), $template->getPdfFilePath(), $fieldsJson);
            wp_send_json_success(['message' => 'Fields updated successfully.']);
        } catch (\Throwable $e) {
            wp_send_json_error(['message' => 'Failed to update template fields.']);
        }
    }

    public function handleRenameTemplate(): void
    {
        check_ajax_referer('wpa_cert_admin_nonce', 'nonce');

        if (!current_user_can('manage_academy_options')) {
            wp_send_json_error(['message' => 'Unauthorized']);
        }

        $id = isset($_POST['id']) ? absint($_POST['id']) : 0;
        $name = isset($_POST['name']) ? trim(sanitize_text_field(wp_unslash($_POST['name']))) : '';

        if ($id <= 0 || $name === '') {
            wp_send_json_error(['message' => 'Template ID and name are required.']);
        }

        try {
            $template = $this->templateService->getTemplate($id);
            if (!$template) {
                wp_send_json_error(['message' => 'Template not found.']);
            }

            $this->templateService->updateTemplate($id, $name, $template->getPdfFilePath(), $template->getFieldsJson());
            wp_send_json_success(['message' => 'Template renamed.', 'name' => $name]);
        } catch (\Throwable $e) {
            wp_send_json_error(['message' => 'Failed to rename template.']);
        }
    }

    public function handleDeleteTemplate(): void
    {
        check_ajax_referer('wpa_cert_admin_nonce', 'nonce');

        if (!current_user_can('manage_academy_options')) {
            wp_send_json_error(['message' => 'Unauthorized']);
        }

        $id = isset($_POST['id']) ? absint($_POST['id']) : 0;
        if ($id <= 0) {
            wp_send_json_error(['message' => 'Invalid template ID.']);
        }

        try {
            $this->templateService->deleteTemplate($id);
            wp_send_json_success(['message' => 'Template deleted.']);
        } catch (\Throwable $e) {
            wp_send_json_error(['message' => 'Failed to delete template.']);
        }
    }

    public function handlePreviewTemplate(): void
    {
        if (!current_user_can('manage_academy_options')) {
            wp_die(esc_html__('Unauthorized', 'wp-academy-core'), '', ['response' => 403]);
        }

        $nonce = isset($_GET['nonce']) ? sanitize_text_field(wp_unslash($_GET['nonce'])) : '';
        if (!wp_verify_nonce($nonce, 'wpa_cert_admin_nonce')) {
            wp_die(esc_html__('Security check failed.', 'wp-academy-core'), '', ['response' => 403]);
        }

        $id = isset($_GET['id']) ? absint($_GET['id']) : 0;
        $template = $id > 0 ? $this->templateService->getTemplate($id) : null;
        if (!$template) {
            wp_die(esc_html__('Template not found.', 'wp-academy-core'), '', ['response' => 404]);
        }

        $uploadDir = wp_upload_dir();
        $allowedBase = realpath($uploadDir['basedir'] . '/wp-academy/templates');
        $resolvedFile = realpath($template->getPdfFilePath());

        if ($allowedBase === false || $resolvedFile === false) {
            wp_die(esc_html__('Template file not found.', 'wp-academy-core'), '', ['response' => 404]);
        }

        $prefix = rtrim($allowedBase, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (!str_starts_with($resolvedFile, $prefix) || !is_file($resolvedFile)) {
            wp_die(esc_html__('Invalid template path.', 'wp-academy-core'), '', ['response' => 403]);
        }

        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . basename($resolvedFile) . '"');
        header('Cache-Control: private, no-store, no-cache, must-revalidate');
        header('Content-Length: ' . filesize($resolvedFile));
        readfile($resolvedFile);
        exit;
    }
}
