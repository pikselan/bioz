<?php

declare(strict_types=1);

namespace Bioz\Core;

use RuntimeException;
use ZipArchive;

/** CSV and minimal XLSX writers, no libraries. Cells are int, float or string. */
final class Spreadsheet
{
    /** CSV with a UTF-8 BOM so Excel reads accents; formula-like text is neutralised. */
    public static function csv(array $rows): string
    {
        $stream = fopen('php://temp', 'r+');
        foreach ($rows as $row) {
            fputcsv($stream, array_map(static function ($value) {
                // CSV injection: spreadsheets execute cells starting with these.
                if (is_string($value) && $value !== '' && strpos("=+-@\t\r", $value[0]) !== false) {
                    return "'" . $value;
                }
                return $value;
            }, $row), ',', '"', '\\');
        }
        rewind($stream);
        $content = (string) stream_get_contents($stream);
        fclose($stream);
        return "\xEF\xBB\xBF" . $content;
    }

    public static function supportsXlsx(): bool
    {
        return class_exists(ZipArchive::class);
    }

    /** One sheet; strings are stored inline so they are never treated as formulas. */
    public static function xlsx(array $rows, string $sheet = 'Data'): string
    {
        $data = '';
        foreach ($rows as $row) {
            $data .= '<row>';
            foreach ($row as $value) {
                if (is_int($value) || is_float($value)) {
                    $data .= '<c><v>' . $value . '</v></c>';
                } else {
                    $data .= '<c t="inlineStr"><is><t xml:space="preserve">' . self::xml((string) $value) . '</t></is></c>';
                }
            }
            $data .= '</row>';
        }
        $head = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $files = [
            '[Content_Types].xml' => '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                . '<Default Extension="xml" ContentType="application/xml"/>'
                . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                . '</Types>',
            '_rels/.rels' => '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
                . '</Relationships>',
            'xl/workbook.xml' => '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                . '<sheets><sheet name="' . self::xml(mb_substr($sheet, 0, 31)) . '" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
                . '</Relationships>',
            'xl/worksheets/sheet1.xml' => '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>' . $data . '</sheetData></worksheet>',
        ];

        $path = tempnam(sys_get_temp_dir(), 'bioz-xlsx');
        $zip = new ZipArchive();
        if ($path === false || $zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Cannot create the XLSX file');
        }
        foreach ($files as $name => $xml) {
            $zip->addFromString($name, $head . $xml);
        }
        $zip->close();
        $content = (string) file_get_contents($path);
        @unlink($path);
        return $content;
    }

    private static function xml(string $value): string
    {
        // Control characters are not allowed in XML.
        $clean = preg_replace('/[^\x09\x0A\x0D\x20-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $value);
        return htmlspecialchars((string) $clean, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }
}
