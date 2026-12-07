<?php

namespace App\Services;

use RuntimeException;
use ZipArchive;

/**
 * Generates an Excel (.xlsx) user-import template with in-cell dropdowns
 * for roles and departments, and parses both .xlsx and .csv uploads.
 */
class UserSpreadsheetService
{
    public const COLUMNS = [
        'employee_id',
        'first_name',
        'last_name',
        'email',
        'password',
        'role',
        'department',
    ];

    /**
     * Build a temporary .xlsx file containing the Users sheet and a Lists sheet
     * powering Excel Data Validation dropdowns for Role (col F) and Department (col G).
     */
    public function buildTemplateXlsx(array $roles, array $departments): string
    {
        $roles = array_values(array_filter(array_map('strval', $roles)));
        if ($roles === []) {
            $roles = ['learner', 'instructor'];
        }

        $departments = array_values(array_filter(array_map('strval', $departments)));

        $tmpFile = tempnam(sys_get_temp_dir(), 'eec_users_tpl_');
        if ($tmpFile === false) {
            throw new RuntimeException('Unable to allocate temporary file for template.');
        }

        $xlsxPath = $tmpFile . '.xlsx';
        @unlink($tmpFile);

        $zip = new ZipArchive();
        if ($zip->open($xlsxPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Unable to create Excel template archive.');
        }

        $sampleRole1 = in_array('learner', $roles, true) ? 'learner' : $roles[0];
        $sampleRole2 = in_array('instructor', $roles, true) ? 'instructor' : $roles[0];
        $sampleDept1 = $departments[0] ?? 'IT';

        $usersRows = [
            self::COLUMNS,
            ['EMP001', 'John', 'Doe', 'john.doe@example.com', 'ChangeMe123!', $sampleRole1, $sampleDept1],
            ['EMP002', 'Jane', 'Smith', 'jane.smith@example.com', 'ChangeMe123!', $sampleRole2, ''],
        ];

        $roleEndRow = count($roles) + 1;
        $deptEndRow = max(2, count($departments) + 1);

        $validationsXml = '<dataValidations count="' . ($departments !== [] ? 2 : 1) . '">'
            . '<dataValidation type="list" allowBlank="0" showInputMessage="1" showErrorMessage="1" sqref="F2:F500">'
            . '<formula1>=Lists!$A$2:$A$' . $roleEndRow . '</formula1>'
            . '</dataValidation>';

        if ($departments !== []) {
            $validationsXml .= '<dataValidation type="list" allowBlank="1" showInputMessage="1" showErrorMessage="0" sqref="G2:G500">'
                . '<formula1>=Lists!$B$2:$B$' . $deptEndRow . '</formula1>'
                . '</dataValidation>';
        }
        $validationsXml .= '</dataValidations>';

        $sheet1Xml = $this->buildWorksheetXml($usersRows, $validationsXml, [14, 16, 16, 28, 18, 18, 22]);

        $listsRows = [['Roles', 'Departments']];
        $maxListRows = max(count($roles), count($departments));
        for ($i = 0; $i < $maxListRows; $i++) {
            $listsRows[] = [$roles[$i] ?? '', $departments[$i] ?? ''];
        }
        $sheet2Xml = $this->buildWorksheetXml($listsRows, '', [22, 26]);

        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
        $zip->addFromString('_rels/.rels', $this->rootRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->workbookXml());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml());
        $zip->addFromString('xl/styles.xml', $this->stylesXml());
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet1Xml);
        $zip->addFromString('xl/worksheets/sheet2.xml', $sheet2Xml);
        $zip->close();

        return $xlsxPath;
    }

    /**
     * Parse an uploaded .xlsx or .csv/.txt file into ['headers' => [...], 'rows' => [...]].
     */
    public function parseUploadedFile(string $path, string $extension): array
    {
        $ext = strtolower($extension);
        if ($ext === 'xlsx') {
            return $this->parseXlsx($path);
        }

        return $this->parseCsv($path);
    }

    private function parseCsv(string $path): array
    {
        $handle = fopen($path, 'r');
        if ($handle === false) {
            throw new RuntimeException('Unable to read uploaded file.');
        }

        $header = fgetcsv($handle);
        if (! $header) {
            fclose($handle);
            throw new RuntimeException('Uploaded file appears empty or malformed.');
        }

        // Strip UTF-8 BOM from first header cell if present
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
        $cols = array_map(fn ($c) => trim(strtolower((string) $c)), $header);

        $rows = [];
        while (($row = fgetcsv($handle)) !== false) {
            $rows[] = $row;
        }
        fclose($handle);

        return ['headers' => $cols, 'rows' => $rows];
    }

    private function parseXlsx(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Unable to open uploaded Excel (.xlsx) file.');
        }

        $sharedStrings = [];
        if (($ssXml = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            $ss = @simplexml_load_string($ssXml);
            if ($ss !== false) {
                foreach ($ss->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } else {
                        $text = '';
                        foreach ($si->r as $run) {
                            $text .= (string) $run->t;
                        }
                        $sharedStrings[] = $text;
                    }
                }
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if ($sheetXml === false) {
            throw new RuntimeException('Worksheet not found inside Excel (.xlsx) file.');
        }

        $xml = @simplexml_load_string($sheetXml);
        if ($xml === false || ! isset($xml->sheetData->row)) {
            throw new RuntimeException('Uploaded Excel file appears empty or malformed.');
        }

        $parsedRows = [];
        foreach ($xml->sheetData->row as $rowNode) {
            $rowValues = [];
            foreach ($rowNode->c as $cell) {
                $ref = (string) $cell['r'];
                $colLetters = preg_replace('/\d+/', '', $ref);
                $colIndex = $this->colLettersToIndex($colLetters);
                $type = (string) $cell['t'];

                if ($type === 's') {
                    $value = $sharedStrings[(int) $cell->v] ?? '';
                } elseif ($type === 'inlineStr') {
                    $value = (string) $cell->is->t;
                } else {
                    $value = (string) $cell->v;
                }

                $rowValues[$colIndex] = $value;
            }

            if ($rowValues !== []) {
                $maxCol = max(array_keys($rowValues));
                $normalized = [];
                for ($i = 0; $i <= $maxCol; $i++) {
                    $normalized[] = $rowValues[$i] ?? '';
                }
                $parsedRows[] = $normalized;
            }
        }

        if ($parsedRows === []) {
            throw new RuntimeException('Uploaded Excel file contains no rows.');
        }

        $header = array_shift($parsedRows);
        $cols = array_map(fn ($c) => trim(strtolower((string) $c)), $header);

        return ['headers' => $cols, 'rows' => $parsedRows];
    }

    private function colLettersToIndex(string $letters): int
    {
        $letters = strtoupper($letters);
        $index = 0;
        for ($i = 0, $len = strlen($letters); $i < $len; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
        }

        return max(0, $index - 1);
    }

    private function indexToColLetters(int $index): string
    {
        $letters = '';
        $num = $index + 1;
        while ($num > 0) {
            $mod = ($num - 1) % 26;
            $letters = chr(65 + $mod) . $letters;
            $num = intdiv($num - 1, 26);
        }

        return $letters;
    }

    private function buildWorksheetXml(array $rows, string $extraXml, array $colWidths): string
    {
        $colsXml = '<cols>';
        foreach ($colWidths as $i => $width) {
            $colNum = $i + 1;
            $colsXml .= '<col min="' . $colNum . '" max="' . $colNum . '" width="' . $width . '" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $sheetData = '<sheetData>';
        foreach ($rows as $rIdx => $row) {
            $rowNum = $rIdx + 1;
            $sheetData .= '<row r="' . $rowNum . '">';
            foreach ($row as $cIdx => $val) {
                $ref = $this->indexToColLetters($cIdx) . $rowNum;
                $styleAttr = $rowNum === 1 ? ' s="1"' : '';
                $escaped = htmlspecialchars((string) $val, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $sheetData .= '<c r="' . $ref . '" t="inlineStr"' . $styleAttr . '><is><t>' . $escaped . '</t></is></c>';
            }
            $sheetData .= '</row>';
        }
        $sheetData .= '</sheetData>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . $colsXml
            . $sheetData
            . $extraXml
            . '</worksheet>';
    }

    private function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
    }

    private function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private function workbookXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>'
            . '<sheet name="Users" sheetId="1" r:id="rId1"/>'
            . '<sheet name="Lists" sheetId="2" r:id="rId2"/>'
            . '</sheets>'
            . '</workbook>';
    }

    private function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/>'
            . '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    private function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="2">'
            . '<font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="3">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF0D97A1"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="2">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
            . '</cellXfs>'
            . '</styleSheet>';
    }
}
