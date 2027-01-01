<?php

namespace App\Http\Controllers;

use App\Support\ResumeExport;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class ResumeExportController extends Controller
{
    public function pdf(string $slug): StreamedResponse
    {
        $export = ResumeExport::forPublicSlug($slug);

        return $this->file($export->pdf(), $export->filename('pdf'), 'application/pdf');
    }

    public function docx(string $slug): StreamedResponse
    {
        $export = ResumeExport::forPublicSlug($slug);

        return $this->file($export->docx(), $export->filename('docx'), 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    }

    public function all(string $slug): BinaryFileResponse
    {
        $export = ResumeExport::forPublicSlug($slug);
        $path = tempnam(sys_get_temp_dir(), 'resume-');
        $zip = new ZipArchive;

        if ($path === false || $zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Unable to create resume export archive.');
        }

        $zip->addFromString('resume.pdf', $export->pdf());
        $zip->addFromString('resume.docx', $export->docx());
        $zip->close();

        return response()->download($path, $export->filename('zip'), ['Content-Type' => 'application/zip'])->deleteFileAfterSend();
    }

    private function file(string $content, string $filename, string $type): StreamedResponse
    {
        return response()->streamDownload(fn () => print ($content), $filename, ['Content-Type' => $type]);
    }
}
