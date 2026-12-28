<?php
/**
 * FPDI Certificate Generator.
 *
 * @package WPAcademy\Infrastructure\Certificate
 */

declare(strict_types=1);

namespace WPAcademy\Infrastructure\Certificate;

use WPAcademy\Domain\Certificate\Certificate;
use WPAcademy\Domain\Certificate\CertificateTemplate;
use WPAcademy\Domain\Certificate\CertificateGeneratorInterface;
use setasign\Fpdi\Tcpdf\Fpdi;

class FpdiCertificateGenerator implements CertificateGeneratorInterface
{
    private string $uploadDir;

    public function __construct(string $uploadDir)
    {
        $this->uploadDir = rtrim($uploadDir, '/\\');
    }

    public function generate(Certificate $certificate, CertificateTemplate $template, array $dynamicData): string
    {
        $issuedDir = $this->uploadDir . '/issued';
        $fileName = $certificate->getCertificateUuid() . '.pdf';
        $outputPath = $issuedDir . '/' . $fileName;

        // Prevent silent overwrites early
        if (file_exists($outputPath)) {
            return $outputPath;
        }

        if (!class_exists('setasign\Fpdi\Tcpdf\Fpdi')) {
            throw new \RuntimeException("FPDI library is not loaded.");
        }

        $templatePath = $template->getPdfFilePath();
        if (!file_exists($templatePath)) {
            throw new \RuntimeException("Template PDF not found at path: {$templatePath}");
        }

        // Initialize FPDI
        $pdf = new Fpdi();
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetAutoPageBreak(false);

        try {
            $pageCount = $pdf->setSourceFile($templatePath);
            if ($pageCount === 0) {
                throw new \RuntimeException("Empty PDF template.");
            }

            $templateId = $pdf->importPage(1);
            $size = $pdf->getTemplateSize($templateId);
            
            $orientation = $size['width'] > $size['height'] ? 'L' : 'P';
            $pdf->AddPage($orientation, [$size['width'], $size['height']]);
            $pdf->useTemplate($templateId);

            $fields = $template->getFields();

            foreach ($fields as $fieldKey => $config) {
                if (isset($dynamicData[$fieldKey])) {
                    $text = (string) $dynamicData[$fieldKey];
                    
                    $x = isset($config['x']) ? (float) $config['x'] : 0.0;
                    $y = isset($config['y']) ? (float) $config['y'] : 0.0;
                    $font = isset($config['font']) ? $config['font'] : 'helvetica';
                    $fontSize = isset($config['font_size']) ? (float) $config['font_size'] : 12.0;
                    $align = isset($config['align']) ? $config['align'] : 'L';
                    $color = isset($config['color']) ? $config['color'] : '#000000';
                    $width = isset($config['width']) ? (float) $config['width'] : 0.0;
                    
                    list($r, $g, $b) = $this->hex2rgb($color);
                    $pdf->SetTextColor($r, $g, $b);
                    $pdf->SetFont($font, '', $fontSize);
                    
                    $pdf->SetXY($x, $y);
                    $pdf->Cell($width, 0, $text, 0, 0, $align);
                }
            }

            if (!is_dir($issuedDir)) {
                if (!wp_mkdir_p($issuedDir)) {
                    throw new \RuntimeException("Failed to create issued certificates directory: {$issuedDir}");
                }
            }
            
            // Deny direct HTTP access on Apache 2.2 and 2.4; Nginx must block this folder in server config.
            $htaccessPath = $issuedDir . '/.htaccess';
            if (!file_exists($htaccessPath)) {
                $denyRules = "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nOrder deny,allow\nDeny from all\n</IfModule>\n";
                file_put_contents($htaccessPath, $denyRules);
            }
            $indexPath = $issuedDir . '/index.php';
            if (!file_exists($indexPath)) {
                file_put_contents($indexPath, "<?php // Silence is golden.\n");
            }

            // F -> save to a local file
            $pdf->Output($outputPath, 'F');

            return $outputPath;
        } catch (\Throwable $e) {
            throw new \RuntimeException("Failed to generate PDF: " . $e->getMessage(), 0, $e);
        }
    }

    private function hex2rgb(string $hex): array
    {
        $hex = str_replace('#', '', $hex);
        if (strlen($hex) == 3) {
            $r = hexdec(substr($hex, 0, 1) . substr($hex, 0, 1));
            $g = hexdec(substr($hex, 1, 1) . substr($hex, 1, 1));
            $b = hexdec(substr($hex, 2, 1) . substr($hex, 2, 1));
        } else {
            $r = hexdec(substr($hex, 0, 2));
            $g = hexdec(substr($hex, 2, 2));
            $b = hexdec(substr($hex, 4, 2));
        }
        return [$r, $g, $b];
    }
}
