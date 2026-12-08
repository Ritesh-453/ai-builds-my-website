<?php

namespace App\Services\Extraction;

use App\Models\BusinessDocument;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Smalot\PdfParser\Config;
use Smalot\PdfParser\Parser;
use RuntimeException;
use SplFileObject;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

class DocumentExtractionService
{
    private const MAX_EXTRACTED_CHARACTERS = 80000;

    public function extract(BusinessDocument $document): array
    {
        $path = Storage::disk('local')->path($document->stored_path);

        if (! is_file($path)) {
            throw new RuntimeException('Stored file is missing from private storage.');
        }

        $extension = strtolower(pathinfo($document->original_name, PATHINFO_EXTENSION));

        if (in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            return [
                'text' => null,
                'status' => 'asset_ready',
                'metadata' => [
                    'kind' => 'image_asset',
                    'note' => 'Image retained as a private website asset. OCR/visual interpretation is not performed in this extraction step.',
                ],
            ];
        }

        if ($extension === 'pdf') {
            $config = new Config();
            $config->setDecodeMemoryLimit(64 * 1024 * 1024);
            $parser = new Parser([], $config);
            $pdf = $parser->parseFile($path);
            $text = trim($pdf->getText());

            $pageCount = count($pdf->getPages());

            if ($text === '') {
                $ocr = $this->ocrPdf($path, $pageCount);
                $text = $ocr['text'];

                if ($text === '') {
                    throw new RuntimeException('PDF contains no selectable text and OCR found no readable text. The PDF may be blank, encrypted, low quality or use an unsupported language.');
                }

                return [
                    'text' => $this->limit($text),
                    'status' => 'completed',
                    'metadata' => [
                        'kind' => 'pdf',
                        'pages' => $pageCount,
                        'extraction_method' => 'ocr',
                        'ocr_engine' => 'tesseract',
                        'ocr_pages_processed' => $ocr['pages_processed'],
                        'ocr_page_limit' => 10,
                        'ocr_language' => 'eng',
                    ],
                ];
            }

            return [
                'text' => $this->limit($text),
                'status' => 'completed',
                'metadata' => [
                    'kind' => 'pdf',
                    'pages' => $pageCount,
                    'extraction_method' => 'pdf_text_parser',
                ],
            ];
        }

        if ($extension === 'csv') {
            $file = new SplFileObject($path, 'r');
            $file->setFlags(SplFileObject::READ_CSV | SplFileObject::SKIP_EMPTY);
            $file->setCsvControl(',', '"', '');
            $lines = [];

            foreach ($file as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $cells = array_map(static fn ($value) => trim((string) ($value ?? '')), $row);
                if (count(array_filter($cells, static fn ($value) => $value !== '')) > 0) {
                    $lines[] = implode(' | ', $cells);
                }
                if (mb_strlen(implode("\n", $lines)) >= self::MAX_EXTRACTED_CHARACTERS) {
                    break;
                }
            }

            $text = trim(implode("\n", $lines));
            if ($text === '') {
                throw new RuntimeException('CSV file is empty or contains no readable rows.');
            }

            return [
                'text' => $this->limit($text),
                'status' => 'completed',
                'metadata' => ['kind' => 'csv'],
            ];
        }

        if (in_array($extension, ['xls', 'xlsx'], true)) {
            $spreadsheet = IOFactory::load($path);
            $lines = [];
            $sheetNames = $spreadsheet->getSheetNames();

            foreach ($spreadsheet->getWorksheetIterator() as $sheet) {
                $lines[] = 'SHEET: '.$sheet->getTitle();
                foreach ($sheet->toArray(null, true, true, false) as $row) {
                    $cells = array_map(static fn ($value) => trim((string) ($value ?? '')), $row);
                    if (count(array_filter($cells, static fn ($value) => $value !== '')) > 0) {
                        $lines[] = implode(' | ', $cells);
                    }
                    if (mb_strlen(implode("\n", $lines)) >= self::MAX_EXTRACTED_CHARACTERS) {
                        break 2;
                    }
                }
            }

            $text = trim(implode("\n", $lines));
            if ($text === '') {
                throw new RuntimeException('Spreadsheet contains no readable cells.');
            }

            return [
                'text' => $this->limit($text),
                'status' => 'completed',
                'metadata' => ['kind' => 'spreadsheet', 'sheets' => $sheetNames],
            ];
        }

        throw new RuntimeException('Unsupported file type for text extraction: '.($extension ?: 'unknown'));
    }

    /**
     * OCR fallback for scanned/image-only PDFs.
     * Renders at most 10 pages to a bounded image size and OCRs them locally.
     */
    private function ocrPdf(string $path, int $totalPages): array
    {
        $pagesToProcess = max(1, min($totalPages, 10));
        $temporaryDirectory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'aiwb-pdf-'.Str::uuid();

        if (! mkdir($temporaryDirectory, 0700, true) && ! is_dir($temporaryDirectory)) {
            throw new RuntimeException('Could not create a temporary directory for PDF OCR.');
        }

        try {
            $outputPrefix = $temporaryDirectory.DIRECTORY_SEPARATOR.'page';
            $render = new Process([
                'pdftoppm', '-f', '1', '-l', (string) $pagesToProcess,
                '-scale-to', '1800', '-png', $path, $outputPrefix,
            ]);
            $render->setTimeout(90);
            $render->run();

            if (! $render->isSuccessful()) {
                throw new RuntimeException('PDF page rendering failed. Check that Poppler (pdftoppm) is installed and the PDF is readable.');
            }

            $images = glob($outputPrefix.'-*.png') ?: [];
            natsort($images);
            $extractedPages = [];

            foreach ($images as $imagePath) {
                $ocr = new Process(['tesseract', $imagePath, 'stdout', '-l', 'eng', '--psm', '6']);
                $ocr->setTimeout(45);
                $ocr->run();

                if ($ocr->isSuccessful()) {
                    $pageText = trim($ocr->getOutput());
                    if ($pageText !== '') {
                        $extractedPages[] = $pageText;
                    }
                }
            }

            return [
                'text' => trim(implode("\n\n--- PAGE BREAK ---\n\n", $extractedPages)),
                'pages_processed' => count($images),
            ];
        } finally {
            foreach (glob($temporaryDirectory.DIRECTORY_SEPARATOR.'*') ?: [] as $temporaryFile) {
                if (is_file($temporaryFile)) {
                    @unlink($temporaryFile);
                }
            }
            @rmdir($temporaryDirectory);
        }
    }

    private function limit(string $text): string
    {
        return mb_substr($text, 0, self::MAX_EXTRACTED_CHARACTERS);
    }
}
