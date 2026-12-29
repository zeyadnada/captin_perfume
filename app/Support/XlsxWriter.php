<?php

namespace App\Support;

use RuntimeException;
use ZipArchive;

/**
 * Writes a minimal styled .xlsx workbook with PHP's built-in ZipArchive.
 *
 * An .xlsx file is a zip archive of XML files that follow the Office Open XML format.
 *
 * Each sheet has a header, a list of formats ('text', 'int', 'money'),
 * rows of values, and an optional totals row.
 */
class XlsxWriter
{
    // These numbers are positions in the cellXfs list built by styles().
    private const HEADER = 1;

    private const MONEY = 2;

    private const TOTAL_TEXT = 3;

    private const TOTAL_MONEY = 4;

    private const TOTAL_INT = 5;

    private const HIGHLIGHT_HEADER = 6;

    private const HIGHLIGHT_MONEY = 7;

    private const HIGHLIGHT_TOTAL = 8;

    /** @var list<array{name: string, header: list<string>, formats: list<string>, rows: list<list<mixed>>, totals: list<mixed>|null, highlight: list<int>}> */
    private array $sheets = [];

    public function __construct(private readonly bool $rightToLeft = false) {}

    /**
     * @param  list<string>  $header
     * @param  list<string>  $formats
     * @param  list<list<mixed>>  $rows
     * @param  list<mixed>|null  $totals
     * @param  list<int>  $highlight  indexes of money columns to color
     */
    public function addSheet(string $name, array $header, array $formats, array $rows, ?array $totals = null, array $highlight = []): self
    {
        // Excel sheet names are limited to 31 characters and cannot contain these symbols.
        $name = trim(mb_substr(str_replace(['[', ']', ':', '*', '?', '/', '\\'], ' ', $name), 0, 31));

        $this->sheets[] = compact('name', 'header', 'formats', 'rows', 'totals', 'highlight');

        return $this;
    }

    /**
     * Save the workbook to a temporary file and return its path.
     */
    public function save(): string
    {
        $directory = storage_path('framework/cache');
        $path = $directory.DIRECTORY_SEPARATOR.'report-'.bin2hex(random_bytes(8)).'.xlsx';
        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Unable to create the Excel file.');
        }

        // Every workbook needs these fixed files plus one XML file per sheet.
        $zip->addFromString('[Content_Types].xml', $this->contentTypes());
        $zip->addFromString('_rels/.rels', $this->rootRelationships());
        $zip->addFromString('xl/workbook.xml', $this->workbook());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelationships());
        $zip->addFromString('xl/styles.xml', $this->styles());

        foreach ($this->sheets as $index => $sheet) {
            $zip->addFromString('xl/worksheets/sheet'.($index + 1).'.xml', $this->worksheet($sheet));
        }

        $zip->close();

        return $path;
    }

    /**
     * @param  array{name: string, header: list<string>, formats: list<string>, rows: list<list<mixed>>, totals: list<mixed>|null, highlight: list<int>}  $sheet
     */
    private function worksheet(array $sheet): string
    {
        $formats = $sheet['formats'];
        $highlighted = fn (int $index): bool => in_array($index, $sheet['highlight'], true);

        $xml = $this->row(1, $sheet['header'], array_fill(0, count($formats), 'text'),
            fn (string $format, int $index) => $highlighted($index) ? self::HIGHLIGHT_HEADER : self::HEADER);

        $number = 1;
        foreach ($sheet['rows'] as $row) {
            $xml .= $this->row(++$number, $row, $formats, fn (string $format, int $index) => match (true) {
                $highlighted($index) => self::HIGHLIGHT_MONEY,
                $format === 'money' => self::MONEY,
                default => 0,
            });
        }

        if ($sheet['totals'] !== null) {
            $xml .= $this->row(++$number, $sheet['totals'], $formats, fn (string $format, int $index) => match (true) {
                $highlighted($index) => self::HIGHLIGHT_TOTAL,
                $format === 'money' => self::TOTAL_MONEY,
                $format === 'int' => self::TOTAL_INT,
                default => self::TOTAL_TEXT,
            });
        }

        // Size each column to its longest value, within sensible limits.
        $columns = '';
        foreach ($sheet['header'] as $index => $title) {
            $width = mb_strlen($title);
            foreach ($sheet['rows'] as $row) {
                $width = max($width, mb_strlen((string) ($row[$index] ?? '')));
            }
            $position = $index + 1;
            $columns .= '<col min="'.$position.'" max="'.$position.'" width="'.min(60, max(12, $width + 4)).'" customWidth="1"/>';
        }

        $direction = $this->rightToLeft ? ' rightToLeft="1"' : '';

        // The pane freezes the header row while scrolling in Excel.
        return $this->xml('<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetViews><sheetView workbookViewId="0"'.$direction.'>'
            .'<pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/>'
            .'</sheetView></sheetViews>'
            .'<cols>'.$columns.'</cols>'
            .'<sheetData>'.$xml.'</sheetData>'
            .'</worksheet>');
    }

    /**
     * @param  list<mixed>  $values
     * @param  list<string>  $formats
     */
    private function row(int $number, array $values, array $formats, callable $style): string
    {
        $cells = '';

        foreach ($formats as $index => $format) {
            $value = $values[$index] ?? null;
            $reference = $this->column($index).$number;
            $attributes = 'r="'.$reference.'" s="'.$style($format, $index).'"';

            if ($value === null || $value === '') {
                $cells .= '<c '.$attributes.'/>';
            } elseif ($format !== 'text') {
                // Store numbers as numbers so Excel can calculate with them.
                $cells .= '<c '.$attributes.'><v>'.$value.'</v></c>';
            } else {
                // Inline strings are stored as plain text, so Excel never runs them as formulas.
                $cells .= '<c '.$attributes.' t="inlineStr"><is><t xml:space="preserve">'.$this->escape((string) $value).'</t></is></c>';
            }
        }

        return '<row r="'.$number.'">'.$cells.'</row>';
    }

    /**
     * Convert a zero-based index to Excel column letters (0 => A, 26 => AA).
     */
    private function column(int $index): string
    {
        $letters = '';

        for ($index++; $index > 0; $index = intdiv($index - 1, 26)) {
            $letters = chr(65 + ($index - 1) % 26).$letters;
        }

        return $letters;
    }

    /**
     * Tell Excel what kind of XML each file in the archive contains.
     */
    private function contentTypes(): string
    {
        $sheets = '';
        foreach (array_keys($this->sheets) as $index) {
            $sheets .= '<Override PartName="/xl/worksheets/sheet'.($index + 1).'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return $this->xml('<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .$sheets
            .'</Types>');
    }

    /**
     * Point from the archive root to the workbook.
     */
    private function rootRelationships(): string
    {
        return $this->xml('<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>');
    }

    /**
     * List the sheets in display order.
     */
    private function workbook(): string
    {
        $sheets = '';
        foreach ($this->sheets as $index => $sheet) {
            $id = $index + 1;
            $sheets .= '<sheet name="'.$this->escape($sheet['name']).'" sheetId="'.$id.'" r:id="rId'.$id.'"/>';
        }

        return $this->xml('<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'.$sheets.'</sheets></workbook>');
    }

    /**
     * Link the workbook to its sheets and styles.
     */
    private function workbookRelationships(): string
    {
        $type = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships/';
        $relationships = '';

        foreach (array_keys($this->sheets) as $index) {
            $id = $index + 1;
            $relationships .= '<Relationship Id="rId'.$id.'" Type="'.$type.'worksheet" Target="worksheets/sheet'.$id.'.xml"/>';
        }

        $relationships .= '<Relationship Id="rId'.(count($this->sheets) + 1).'" Type="'.$type.'styles" Target="styles.xml"/>';

        return $this->xml('<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'.$relationships.'</Relationships>');
    }

    /**
     * Fonts, fills, and the cell styles that combine them.
     *
     * numFmtId 4 is Excel's built-in #,##0.00 format.
     */
    private function styles(): string
    {
        $font = '<sz val="11"/><name val="Calibri"/>';

        return $this->xml('<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="5">'
            .'<font>'.$font.'</font>'
            .'<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'<font><b/>'.$font.'</font>'
            .'<font><sz val="11"/><color rgb="FF047857"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><color rgb="FF065F46"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="7">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF4272D7"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFEAF0FC"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF059669"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFECFDF5"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFD1FAE5"/><bgColor indexed="64"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="9">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
            .'<xf numFmtId="4" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            .'<xf numFmtId="0" fontId="2" fillId="3" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
            .'<xf numFmtId="4" fontId="2" fillId="3" borderId="0" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1"/>'
            .'<xf numFmtId="0" fontId="2" fillId="3" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
            .'<xf numFmtId="0" fontId="1" fillId="4" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
            .'<xf numFmtId="4" fontId="3" fillId="5" borderId="0" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1"/>'
            .'<xf numFmtId="4" fontId="4" fillId="6" borderId="0" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1"/>'
            .'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>');
    }

    private function xml(string $body): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'.$body;
    }

    private function escape(string $value): string
    {
        // Remove characters XML cannot store, then escape symbols such as & and <.
        $value = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', mb_scrub($value, 'UTF-8'));

        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
