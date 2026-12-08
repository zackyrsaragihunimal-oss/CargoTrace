<?php

namespace App\Services;

/**
 * Pure-PHP PDF 1.4 writer generating A4 landscape operational reports without external dependencies.
 */
class SimplePdfService
{
    private const PAGE_WIDTH = 842;

    private const PAGE_HEIGHT = 595;

    private const MARGIN_X = 36;

    /**
     * Build a multi-page A4 landscape PDF document.
     *
     * @param  array<int, string>  $metaLines
     * @param  array<int, array{label: string, width: int}>  $columns
     * @param  array<int, array<int, string>>  $rows
     */
    public function renderReport(
        string $title,
        string $subtitle,
        array $metaLines,
        array $columns,
        array $rows,
        string $emptyMessage
    ): string {
        $streams = [];
        $rowsPerPage = 24;
        $chunks = empty($rows) ? [[]] : array_chunk($rows, $rowsPerPage);
        $totalPages = count($chunks);

        foreach ($chunks as $pageIndex => $pageRows) {
            $streams[] = $this->buildPageStream(
                $title,
                $subtitle,
                $metaLines,
                $columns,
                $pageRows,
                $emptyMessage,
                $pageIndex + 1,
                $totalPages
            );
        }

        return $this->compilePdf($streams);
    }

    /**
     * @param  array<int, string>  $metaLines
     * @param  array<int, array{label: string, width: int}>  $columns
     * @param  array<int, array<int, string>>  $rows
     */
    private function buildPageStream(
        string $title,
        string $subtitle,
        array $metaLines,
        array $columns,
        array $rows,
        string $emptyMessage,
        int $pageNumber,
        int $totalPages
    ): string {
        $cmds = [];

        // Header banner (Deep Navy #142B45)
        $cmds[] = '0.078 0.169 0.271 rg';
        $cmds[] = sprintf('0 %d %d 72 re f', self::PAGE_HEIGHT - 72, self::PAGE_WIDTH);

        // Emerald accent line (#15966B)
        $cmds[] = '0.082 0.588 0.420 rg';
        $cmds[] = sprintf('0 %d %d 4 re f', self::PAGE_HEIGHT - 76, self::PAGE_WIDTH);

        // Title & Subtitle
        $cmds[] = $this->textCommand('F2', 16, self::MARGIN_X, self::PAGE_HEIGHT - 32, '1 1 1', $title, 90);
        $cmds[] = $this->textCommand('F1', 9.5, self::MARGIN_X, self::PAGE_HEIGHT - 52, '0.78 0.87 0.85', $subtitle, 130);

        // Meta line strip
        $y = self::PAGE_HEIGHT - 96;
        if (! empty($metaLines)) {
            $metaLine = implode('   |   ', $metaLines);
            $cmds[] = $this->textCommand('F1', 8.5, self::MARGIN_X, $y, '0.28 0.33 0.41', $metaLine, 150);
            $y -= 18;
        }

        // Table Header Bar
        $tableWidth = self::PAGE_WIDTH - (self::MARGIN_X * 2);
        $cmds[] = '0.941 0.961 0.976 rg';
        $cmds[] = sprintf('%d %d %d 20 re f', self::MARGIN_X, $y - 6, $tableWidth);
        $cmds[] = '0.820 0.855 0.898 RG 0.6 w';
        $cmds[] = sprintf('%d %d m %d %d l S', self::MARGIN_X, $y - 6, self::MARGIN_X + $tableWidth, $y - 6);

        $cursorX = self::MARGIN_X + 6;
        foreach ($columns as $col) {
            $maxChars = max(6, (int) floor(($col['width'] - 8) / 5.2));
            $cmds[] = $this->textCommand('F2', 8.5, $cursorX, $y, '0.078 0.169 0.271', $col['label'], $maxChars);
            $cursorX += $col['width'];
        }

        $y -= 22;

        if (empty($rows)) {
            $cmds[] = $this->textCommand('F1', 10, self::MARGIN_X + 6, $y - 10, '0.39 0.45 0.55', $emptyMessage, 120);
        } else {
            foreach ($rows as $rowIndex => $row) {
                if ($rowIndex % 2 === 1) {
                    $cmds[] = '0.975 0.982 0.990 rg';
                    $cmds[] = sprintf('%d %d %d 16 re f', self::MARGIN_X, $y - 4, $tableWidth);
                }

                $cursorX = self::MARGIN_X + 6;
                foreach ($columns as $colIndex => $col) {
                    $val = (string) ($row[$colIndex] ?? '-');
                    $maxChars = max(6, (int) floor(($col['width'] - 8) / 4.8));
                    $cmds[] = $this->textCommand('F1', 8, $cursorX, $y, '0.12 0.16 0.23', $val, $maxChars);
                    $cursorX += $col['width'];
                }

                $cmds[] = '0.91 0.93 0.95 RG 0.4 w';
                $cmds[] = sprintf('%d %d m %d %d l S', self::MARGIN_X, $y - 4, self::MARGIN_X + $tableWidth, $y - 4);
                $y -= 17;
            }
        }

        // Footer
        $footerY = 22;
        $cmds[] = '0.85 0.88 0.92 RG 0.5 w';
        $cmds[] = sprintf('%d %d m %d %d l S', self::MARGIN_X, $footerY + 12, self::PAGE_WIDTH - self::MARGIN_X, $footerY + 12);
        $cmds[] = $this->textCommand('F1', 8, self::MARGIN_X, $footerY, '0.39 0.45 0.55', 'CargoTrace Maritime Logistics System', 90);
        $cmds[] = $this->textCommand('F1', 8, self::PAGE_WIDTH - 110, $footerY, '0.39 0.45 0.55', "Page {$pageNumber} / {$totalPages}", 25);

        return implode("\n", $cmds);
    }

    private function textCommand(
        string $font,
        float $size,
        float $x,
        float $y,
        string $rgb,
        string $text,
        int $maxChars
    ): string {
        $escaped = $this->escapePdfText($this->truncate($this->toAscii($text), $maxChars));

        return sprintf(
            "BT /%s %.1F Tf %s rg %.1F %.1F Td (%s) Tj ET",
            $font,
            $size,
            $rgb,
            $x,
            $y,
            $escaped
        );
    }

    /**
     * @param  array<int, string>  $streams
     */
    private function compilePdf(array $streams): string
    {
        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>';

        $pageRefs = [];
        $nextId = 5;

        foreach ($streams as $streamContent) {
            $contentId = $nextId++;
            $pageId = $nextId++;

            $len = strlen($streamContent);
            $objects[$contentId] = "<< /Length {$len} >>\nstream\n{$streamContent}\nendstream";
            $objects[$pageId] = sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %d %d] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>',
                self::PAGE_WIDTH,
                self::PAGE_HEIGHT,
                $contentId
            );
            $pageRefs[] = "{$pageId} 0 R";
        }

        $objects[2] = sprintf('<< /Type /Pages /Kids [%s] /Count %d >>', implode(' ', $pageRefs), count($pageRefs));
        ksort($objects);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0 => 0];

        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n0000000000 65535 f \n";

        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";

        return $pdf;
    }

    private function toAscii(string $value): string
    {
        $clean = preg_replace('/[\r\n\t]+/', ' ', trim($value)) ?? '';
        if (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $clean);
            if ($converted !== false && $converted !== '') {
                $clean = $converted;
            }
        }

        return preg_replace('/[^\x20-\x7E]/', ' ', $clean) ?? '';
    }

    private function truncate(string $value, int $max): string
    {
        if (strlen($value) <= $max) {
            return $value;
        }

        return substr($value, 0, max(1, $max - 3)) . '...';
    }

    private function escapePdfText(string $value): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $value);
    }
}
