<?php

namespace App\Support;

use App\Models\Resume;
use Normalizer;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\Shared\Html;
use TCPDF;

/**
 * Turns a public résumé into files. Both formats are written from the same HTML view.
 */
class ResumeExport
{
    private function __construct(private readonly Resume $resume) {}

    public static function forPublicSlug(string $slug): self
    {
        return new self(Resume::query()->where('slug', $slug)->where('is_public', true)->with('user')->firstOrFail());
    }

    public function filename(string $extension): string
    {
        $name = trim((string) preg_replace('/[\/\\\\:*?"<>|\x00-\x1F]+/u', ' ', $this->resume->user->name));

        return "{$name}_履歷_".now()->timezone('Asia/Taipei')->format('Y-m-d').".{$extension}";
    }

    public function pdf(): string
    {
        // Must be set before TCPDF loads, so that it finds the embedded Chinese font.
        defined('K_PATH_FONTS') || define('K_PATH_FONTS', resource_path('fonts').'/');

        // Unpacking the two fonts takes about 140 MB, more than PHP's default limit.
        $limit = ini_parse_quantity((string) ini_get('memory_limit'));

        if ($limit > 0 && $limit < 256 * 1024 * 1024) {
            ini_set('memory_limit', '256M');
        }

        $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetCreator('LaravelCV');
        $pdf->SetAuthor($this->resume->user->name);
        $pdf->SetTitle($this->resume->user->name.' 履歷');
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(18, 14, 18);
        $pdf->SetAutoPageBreak(true, 14);
        $pdf->AddPage();
        $pdf->setFontSubsetting(true);
        $pdf->SetFont('notosanstc', '', 10);
        $pdf->setCellHeightRatio(1.35);
        $pdf->writeHTML($this->html());

        return $pdf->Output('', 'S');
    }

    public function docx(): string
    {
        $previous = Settings::isOutputEscapingEnabled();
        Settings::setOutputEscapingEnabled(true);

        try {
            $word = new PhpWord;
            $word->setDefaultFontName('Microsoft JhengHei');
            $word->setDefaultFontSize(10);
            $word->getDocInfo()->setCreator($this->resume->user->name)->setTitle($this->resume->user->name.' 履歷');
            $section = $word->addSection(['marginTop' => 900, 'marginRight' => 1000, 'marginBottom' => 900, 'marginLeft' => 1000]);
            Html::addHtml($section, $this->html(), false, false);

            ob_start();
            IOFactory::createWriter($word, 'Word2007')->save('php://output');

            return (string) ob_get_clean();
        } finally {
            Settings::setOutputEscapingEnabled($previous);
        }
    }

    private function html(): string
    {
        $html = view('exports.resume', [
            'user' => $this->resume->user,
            'data' => CareerDocument::fromUser($this->resume->user)->toArray(),
            'sections' => ResumeTemplates::resolve($this->resume->template)['sections'],
        ])->render();

        // Pasted text can hold look-alike characters that fonts lack, such as U+F92F for 勞.
        return Normalizer::normalize($html) ?: $html;
    }
}
