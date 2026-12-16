<?php

namespace App\Support;

use RuntimeException;
use ZipArchive;

/**
 * Penulis file .xlsx minimal (beberapa sheet, baris judul tebal) tanpa dependensi tambahan.
 */
class XlsxWriter
{
    /**
     * @var list<array{name: string, rows: list<array<string, scalar|null>>}>
     */
    private array $sheets = [];

    /**
     * Tambahkan sheet dari daftar baris asosiatif; kunci baris pertama menjadi judul kolom.
     *
     * @param  list<array<string, scalar|null>>  $rows
     */
    public function addSheet(string $name, array $rows): static
    {
        $this->sheets[] = ['name' => $this->sheetName($name), 'rows' => $rows];

        return $this;
    }

    /**
     * Simpan workbook ke path sementara dan kembalikan path-nya.
     */
    public function store(): string
    {
        if ($this->sheets === []) {
            $this->addSheet('Sheet1', []);
        }

        $path = tempnam(sys_get_temp_dir(), 'xlsx');

        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('File Excel tidak dapat dibuat.');
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypes());
        $zip->addFromString('_rels/.rels', $this->rootRelationships());
        $zip->addFromString('xl/workbook.xml', $this->workbook());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelationships());
        $zip->addFromString('xl/styles.xml', $this->styles());

        foreach ($this->sheets as $index => $sheet) {
            $zip->addFromString('xl/worksheets/sheet'.($index + 1).'.xml', $this->worksheet($sheet['rows']));
        }

        $zip->close();

        return $path;
    }

    private function contentTypes(): string
    {
        $overrides = '';
        foreach (array_keys($this->sheets) as $index) {
            $overrides .= '<Override PartName="/xl/worksheets/sheet'.($index + 1).'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .$overrides
            .'</Types>';
    }

    private function rootRelationships(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private function workbook(): string
    {
        $sheets = '';
        foreach ($this->sheets as $index => $sheet) {
            $number = $index + 1;
            $sheets .= '<sheet name="'.$this->escape($sheet['name']).'" sheetId="'.$number.'" r:id="rId'.$number.'"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'.$sheets.'</sheets>'
            .'</workbook>';
    }

    private function workbookRelationships(): string
    {
        $relationships = '';
        foreach (array_keys($this->sheets) as $index) {
            $number = $index + 1;
            $relationships .= '<Relationship Id="rId'.$number.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$number.'.xml"/>';
        }

        $stylesId = count($this->sheets) + 1;
        $relationships .= '<Relationship Id="rId'.$stylesId.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .$relationships
            .'</Relationships>';
    }

    private function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
            .'<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
            .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/></cellXfs>'
            .'</styleSheet>';
    }

    /**
     * @param  list<array<string, scalar|null>>  $rows
     */
    private function worksheet(array $rows): string
    {
        $xml = '';

        if ($rows !== []) {
            $headers = array_keys($rows[0]);
            $xml .= $this->row(1, $headers, true);

            foreach ($rows as $index => $row) {
                $xml .= $this->row($index + 2, array_map(fn (string $header) => $row[$header] ?? null, $headers));
            }
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetData>'.$xml.'</sheetData>'
            .'</worksheet>';
    }

    /**
     * @param  list<scalar|null>  $values
     */
    private function row(int $rowNumber, array $values, bool $isHeader = false): string
    {
        $cells = '';

        foreach (array_values($values) as $columnIndex => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $reference = $this->columnLetter($columnIndex).$rowNumber;
            $style = $isHeader ? ' s="1"' : '';

            if ((is_int($value) || is_float($value)) && ! $isHeader) {
                $cells .= '<c r="'.$reference.'"'.$style.'><v>'.$value.'</v></c>';
            } else {
                $text = is_bool($value) ? ($value ? 'TRUE' : 'FALSE') : (string) $value;
                $cells .= '<c r="'.$reference.'" t="inlineStr"'.$style.'><is><t xml:space="preserve">'.$this->escape($text).'</t></is></c>';
            }
        }

        return '<row r="'.$rowNumber.'">'.$cells.'</row>';
    }

    private function columnLetter(int $index): string
    {
        $letter = '';
        $index++;

        while ($index > 0) {
            $remainder = ($index - 1) % 26;
            $letter = chr(65 + $remainder).$letter;
            $index = intdiv($index - 1, 26);
        }

        return $letter;
    }

    private function sheetName(string $name): string
    {
        $clean = str_replace(['\\', '/', '?', '*', '[', ']', ':'], ' ', $name);

        return mb_substr(trim($clean) !== '' ? $clean : 'Sheet', 0, 31);
    }

    private function escape(string $value): string
    {
        $value = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $value) ?? '';

        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
