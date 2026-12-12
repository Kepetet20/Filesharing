<?php

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use RuntimeException;
use Symfony\Component\Process\Process;

class DocxPdfPreview
{
    public function __construct(private readonly DocxPreview $docxPreview)
    {
    }

    public function preview(string $path): string
    {
        $libreOfficePdf = $this->libreOfficePreview($path);

        if ($libreOfficePdf !== null) {
            return $libreOfficePdf;
        }

        $preview = $this->docxPreview->preview($path);
        $html = $this->htmlDocument($preview);
        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->render();

        return $dompdf->output();
    }

    private function libreOfficePreview(string $path): ?string
    {
        $binary = $this->libreOfficeBinary();

        if ($binary === null) {
            return null;
        }

        $outputDirectory = sys_get_temp_dir().'/docx-pdf-'.bin2hex(random_bytes(8));
        $profileDirectory = sys_get_temp_dir().'/docx-lo-profile-'.bin2hex(random_bytes(8));

        if (! mkdir($outputDirectory, 0700) && ! is_dir($outputDirectory)) {
            return null;
        }

        try {
            $profileUri = 'file:///'.str_replace(
                ' ',
                '%20',
                str_replace('\\', '/', $profileDirectory),
            );
            $process = new Process([
                $binary,
                '-env:UserInstallation='.$profileUri,
                '--headless',
                '--nologo',
                '--nofirststartwizard',
                '--convert-to',
                'pdf',
                '--outdir',
                $outputDirectory,
                $path,
            ], null, null, null, 120);
            $process->run();

            if (! $process->isSuccessful()) {
                return null;
            }

            $pdfPath = $this->convertedPdfPath($outputDirectory);

            if ($pdfPath === null) {
                return null;
            }

            $pdf = file_get_contents($pdfPath);

            if ($pdf === false) {
                return null;
            }

            return $pdf;
        } catch (RuntimeException) {
            return null;
        } finally {
            if (isset($pdfPath) && is_file($pdfPath)) {
                unlink($pdfPath);
            }

            if (is_dir($outputDirectory)) {
                rmdir($outputDirectory);
            }

            if (is_dir($profileDirectory)) {
                $this->deleteDirectory($profileDirectory);
            }
        }
    }

    private function libreOfficeBinary(): ?string
    {
        $configured = getenv('LIBREOFFICE_BINARY');

        if ($configured !== false && is_file($configured)) {
            return $configured;
        }

        $candidates = [
            'soffice',
            'C:\\Program Files\\LibreOffice\\program\\soffice.exe',
            'C:\\Program Files (x86)\\LibreOffice\\program\\soffice.exe',
            getenv('LOCALAPPDATA').'\\Programs\\LibreOffice\\program\\soffice.exe',
            storage_path('app/libreoffice/program/soffice.exe'),
        ];

        foreach ($candidates as $candidate) {
            if ($candidate === '' || (! str_contains($candidate, '\\') && ! $this->executableExists($candidate))) {
                continue;
            }

            if (str_contains($candidate, '\\') && ! is_file($candidate)) {
                continue;
            }

            return $candidate;
        }

        return null;
    }

    private function executableExists(string $binary): bool
    {
        try {
            $process = new Process([$binary, '--version'], null, null, null, 10);
            $process->run();

            return $process->isSuccessful();
        } catch (RuntimeException) {
            return false;
        }
    }

    private function convertedPdfPath(string $outputDirectory): ?string
    {
        foreach (new \DirectoryIterator($outputDirectory) as $entry) {
            if ($entry->isFile() && strtolower($entry->getExtension()) === 'pdf') {
                return $entry->getPathname();
            }
        }

        return null;
    }

    private function deleteDirectory(string $directory): void
    {
        foreach (new \DirectoryIterator($directory) as $entry) {
            if ($entry->isDot()) {
                continue;
            }

            if ($entry->isDir()) {
                $this->deleteDirectory($entry->getPathname());

                continue;
            }

            unlink($entry->getPathname());
        }

        rmdir($directory);
    }

    /**
     * @param  array{
     *     html: string,
     *     pageWidth: float,
     *     pageHeight: float,
     *     marginTop: float,
     *     marginRight: float,
     *     marginBottom: float,
     *     marginLeft: float
     * }  $preview
     */
    private function htmlDocument(array $preview): string
    {
        $css = "
            @page {
                size: {$preview['pageWidth']}mm {$preview['pageHeight']}mm;
                margin: {$preview['marginTop']}mm {$preview['marginRight']}mm {$preview['marginBottom']}mm {$preview['marginLeft']}mm;
            }
            body {
                margin: 0;
                color: #252a2c;
                font: 12pt/1.65 Arial, sans-serif;
                overflow-wrap: anywhere;
            }
            p { margin: 0 0 11px; }
            .docx-title { margin-bottom: 18px; font-size: 25pt; font-weight: bold; line-height: 1.25; }
            .docx-subtitle { margin-bottom: 16px; color: #65727a; font-size: 15pt; }
            .docx-heading { margin: 18px 0 8px; font-weight: bold; line-height: 1.3; }
            .docx-heading-1 { font-size: 20pt; }
            .docx-heading-2 { font-size: 17pt; }
            .docx-heading-3 { font-size: 14pt; }
            .docx-table { width: 100%; margin: 13px 0; border-collapse: collapse; }
            .docx-table td { padding: 7px 9px; border: 1px solid #ccd4d7; vertical-align: top; }
            .docx-page-break { page-break-before: always; margin: 0; border: 0; }
        ";

        return '<!doctype html><html><head><meta charset="UTF-8"><style>'.$css.'</style></head><body>'
            .$preview['html'].'</body></html>';
    }
}
