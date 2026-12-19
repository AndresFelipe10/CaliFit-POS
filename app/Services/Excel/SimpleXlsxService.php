<?php

namespace App\Services\Excel;

use RuntimeException;
use ZipArchive;

/**
 * Generador y lector nativo de libros Excel (.xlsx) usando ZipArchive y SimpleXML
 * sin dependencias externas, con soporte para múltiples hojas, estilos, anchos,
 * formatos numéricos y fórmulas.
 */
class SimpleXlsxService
{
    public const STYLE_DEFAULT = 0;
    public const STYLE_HEADER_GREEN = 1;
    public const STYLE_TITLE_DARK = 2;
    public const STYLE_SUBTITLE = 3;
    public const STYLE_NUMBER_INT = 4;
    public const STYLE_NUMBER_DEC = 5;
    public const STYLE_CURRENCY = 6;
    public const STYLE_BOLD = 7;
    public const STYLE_TOTAL_ROW = 8;
    public const STYLE_GUIDE_HEADER = 9;
    public const STYLE_ZEBRA = 10;
    public const STYLE_BADGE_OK = 11;
    public const STYLE_BADGE_WARN = 12;

    public const MAX_ZIP_ENTRIES = 64;
    public const MAX_UNCOMPRESSED_BYTES = 10485760; // 10 MB
    public const MAX_ROWS = 5000;
    public const MAX_COLS = 64;

    /**
     * Genera el binario .xlsx para una lista de hojas.
     * Cada hoja: [
     *   'name' => string,
     *   'colWidths' => array<int, float>,
     *   'freezeRow' => int|null,
     *   'rows' => array<int, array<int, mixed|array{v: mixed, t?: string, s?: int, f?: string}>>,
     * ]
     */
    public function buildWorkbook(array $sheets): string
    {
        if (empty($sheets)) {
            throw new RuntimeException('El libro Excel debe contener al menos una hoja.');
        }

        $tmpPath = tempnam(sys_get_temp_dir(), 'califit_xlsx_');
        if ($tmpPath === false) {
            throw new RuntimeException('No se pudo crear archivo temporal para Excel.');
        }

        $zip = new ZipArchive();
        if ($zip->open($tmpPath, ZipArchive::OVERWRITE | ZipArchive::CREATE) !== true) {
            @unlink($tmpPath);
            throw new RuntimeException('No se pudo inicializar el paquete ZIP de Excel.');
        }

        $normalizedSheets = [];
        $usedNames = [];
        foreach ($sheets as $idx => $sheet) {
            $rawName = (string) ($sheet['name'] ?? ('Hoja' . ($idx + 1)));
            $cleanName = preg_replace('/[\\\\\/\?\*\[\]\:]/u', ' ', trim($rawName)) ?: ('Hoja' . ($idx + 1));
            $cleanName = mb_substr($cleanName, 0, 31);
            $baseName = $cleanName;
            $suffix = 2;
            while (in_array(mb_strtolower($cleanName), $usedNames, true)) {
                $tag = '_' . $suffix++;
                $cleanName = mb_substr($baseName, 0, 31 - mb_strlen($tag)) . $tag;
            }
            $usedNames[] = mb_strtolower($cleanName);

            $normalizedSheets[] = [
                'name' => $cleanName,
                'colWidths' => $sheet['colWidths'] ?? [],
                'freezeRow' => $sheet['freezeRow'] ?? null,
                'rows' => $sheet['rows'] ?? [],
            ];
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml(count($normalizedSheets)));
        $zip->addFromString('_rels/.rels', $this->rootRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->workbookXml($normalizedSheets));
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml(count($normalizedSheets)));
        $zip->addFromString('xl/styles.xml', $this->stylesXml());

        foreach ($normalizedSheets as $idx => $sheet) {
            $sheetXml = $this->worksheetXml($sheet);
            $zip->addFromString('xl/worksheets/sheet' . ($idx + 1) . '.xml', $sheetXml);
        }

        $zip->close();

        $binary = file_get_contents($tmpPath);
        @unlink($tmpPath);

        if ($binary === false) {
            throw new RuntimeException('No se pudo leer el archivo Excel generado.');
        }

        return $binary;
    }

    /**
     * Lee todas las filas de la primera hoja de un archivo .xlsx como arreglo indexado.
     *
     * @return array<int, array<int, string>>
     */
    public function parseFirstSheet(string $filePath): array
    {
        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new RuntimeException('El archivo .xlsx no es un paquete Excel válido.');
        }

        try {
            if ($zip->numFiles > self::MAX_ZIP_ENTRIES) {
                throw new RuntimeException('El archivo .xlsx excede el número máximo permitido de entradas internas.');
            }

            $totalBytesRead = 0;
            $sharedStrings = [];
            $ssXml = $this->readZipXmlEntry($zip, 'xl/sharedStrings.xml', $totalBytesRead, false);
            if ($ssXml !== null) {
                foreach ($ssXml->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } else {
                        $buf = '';
                        foreach ($si->r as $r) {
                            $buf .= (string) ($r->t ?? '');
                        }
                        $sharedStrings[] = $buf;
                    }
                }
            }

            $sheetPath = 'xl/worksheets/sheet1.xml';
            if ($zip->locateName($sheetPath) === false) {
                $wbXml = $this->readZipXmlEntry($zip, 'xl/workbook.xml', $totalBytesRead, false);
                $relsXml = $this->readZipXmlEntry($zip, 'xl/_rels/workbook.xml.rels', $totalBytesRead, false);
                if ($wbXml !== null && $relsXml !== null && isset($wbXml->sheets->sheet[0])) {
                    $attrs = $wbXml->sheets->sheet[0]->attributes('r', true);
                    $rId = (string) ($attrs['id'] ?? '');
                    foreach ($relsXml->Relationship as $rel) {
                        if ((string) $rel['Id'] === $rId) {
                            $target = ltrim((string) $rel['Target'], '/');
                            if (str_contains($target, '..') || str_contains($target, '://')) {
                                throw new RuntimeException('Ruta de hoja inválida dentro del archivo .xlsx.');
                            }
                            $sheetPath = str_starts_with($target, 'xl/') ? $target : ('xl/' . $target);
                            break;
                        }
                    }
                }
            }

            $sheetXml = $this->readZipXmlEntry($zip, $sheetPath, $totalBytesRead, true);
            if ($sheetXml === null) {
                throw new RuntimeException('No se pudo leer el contenido XML de la hoja Excel.');
            }

            $rows = [];
            if (! isset($sheetXml->sheetData->row)) {
                return [];
            }

            $rowCount = 0;
            foreach ($sheetXml->sheetData->row as $rowEl) {
                $rowCount++;
                if ($rowCount > self::MAX_ROWS) {
                    throw new RuntimeException('El archivo .xlsx excede el máximo permitido de ' . self::MAX_ROWS . ' filas.');
                }

                $rowArr = [];
                $maxCol = -1;
                foreach ($rowEl->c as $cell) {
                    $ref = (string) ($cell['r'] ?? '');
                    $colIdx = $this->colRefToIndex($ref);
                    if ($colIdx < 0) {
                        $colIdx = $maxCol + 1;
                    }
                    if ($colIdx >= self::MAX_COLS) {
                        continue;
                    }
                    while (count($rowArr) <= $colIdx) {
                        $rowArr[] = '';
                    }
                    $maxCol = max($maxCol, $colIdx);

                    $type = (string) ($cell['t'] ?? '');
                    $value = '';
                    if ($type === 's') {
                        $idx = (int) ($cell->v ?? -1);
                        $value = $sharedStrings[$idx] ?? '';
                    } elseif ($type === 'inlineStr') {
                        if (isset($cell->is->t)) {
                            $value = (string) $cell->is->t;
                        } else {
                            $buf = '';
                            foreach ($cell->is->r as $r) {
                                $buf .= (string) ($r->t ?? '');
                            }
                            $value = $buf;
                        }
                    } elseif ($type === 'b') {
                        $value = ((string) ($cell->v ?? '0')) === '1' ? '1' : '0';
                    } else {
                        $value = (string) ($cell->v ?? '');
                    }

                    $rowArr[$colIdx] = trim($value);
                }

                $hasAnyData = false;
                foreach ($rowArr as $cellVal) {
                    if ($cellVal !== '') {
                        $hasAnyData = true;
                        break;
                    }
                }
                if ($hasAnyData) {
                    $rows[] = $rowArr;
                }
            }

            return $rows;
        } finally {
            $zip->close();
        }
    }

    protected function readZipXmlEntry(ZipArchive $zip, string $entryPath, int &$totalBytesRead, bool $required): ?\SimpleXMLElement
    {
        if (str_contains($entryPath, '..') || str_contains($entryPath, '://') || str_starts_with($entryPath, '/')) {
            throw new RuntimeException('Ruta XML no permitida dentro del paquete .xlsx.');
        }

        $stat = $zip->statName($entryPath);
        if ($stat === false) {
            if ($required) {
                throw new RuntimeException('No se encontró la hoja principal en el archivo .xlsx.');
            }

            return null;
        }

        $uncompressedSize = (int) ($stat['size'] ?? 0);
        if ($uncompressedSize < 0 || $uncompressedSize > self::MAX_UNCOMPRESSED_BYTES || ($totalBytesRead + $uncompressedSize) > self::MAX_UNCOMPRESSED_BYTES) {
            throw new RuntimeException('El contenido descomprimido del archivo .xlsx excede el tamaño máximo de seguridad.');
        }

        $xmlContent = $zip->getFromName($entryPath);
        if ($xmlContent === false) {
            if ($required) {
                throw new RuntimeException('No se pudo extraer el contenido XML del archivo .xlsx.');
            }

            return null;
        }

        $totalBytesRead += strlen($xmlContent);
        if ($totalBytesRead > self::MAX_UNCOMPRESSED_BYTES) {
            throw new RuntimeException('El contenido descomprimido del archivo .xlsx excede el tamaño máximo de seguridad.');
        }

        if (preg_match('/<!\s*(DOCTYPE|ENTITY)\b/i', $xmlContent)) {
            throw new RuntimeException('El archivo .xlsx contiene declaraciones XML externas o entidades no permitidas por seguridad.');
        }

        $prevInternalErrors = libxml_use_internal_errors(true);
        try {
            $xml = simplexml_load_string($xmlContent, \SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($prevInternalErrors);
        }

        if ($xml === false) {
            if ($required) {
                throw new RuntimeException('No se pudo leer el contenido XML de la hoja Excel.');
            }

            return null;
        }

        return $xml;
    }

    protected function colRefToIndex(string $ref): int
    {
        if (! preg_match('/^([A-Z]+)\d+$/i', $ref, $m)) {
            return -1;
        }
        $letters = strtoupper($m[1]);
        $index = 0;
        for ($i = 0; $i < strlen($letters); $i++) {
            $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
        }

        return $index - 1;
    }

    public static function colIndexToLetter(int $index): string
    {
        $letter = '';
        $num = $index + 1;
        while ($num > 0) {
            $mod = ($num - 1) % 26;
            $letter = chr(65 + $mod) . $letter;
            $num = intdiv($num - 1, 26);
        }

        return $letter;
    }

    protected function contentTypesXml(int $sheetCount): string
    {
        $overrides = [
            '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>',
            '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>',
        ];
        for ($i = 1; $i <= $sheetCount; $i++) {
            $overrides[] = '<Override PartName="/xl/worksheets/sheet' . $i . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . implode('', $overrides)
            . '</Types>';
    }

    protected function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    protected function workbookXml(array $sheets): string
    {
        $sheetTags = [];
        foreach ($sheets as $idx => $sheet) {
            $id = $idx + 1;
            $name = $this->xmlEsc($sheet['name']);
            $sheetTags[] = '<sheet name="' . $name . '" sheetId="' . $id . '" r:id="rId' . $id . '"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>' . implode('', $sheetTags) . '</sheets>'
            . '</workbook>';
    }

    protected function workbookRelsXml(int $sheetCount): string
    {
        $rels = [];
        for ($i = 1; $i <= $sheetCount; $i++) {
            $rels[] = '<Relationship Id="rId' . $i . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $i . '.xml"/>';
        }
        $styleRid = $sheetCount + 1;
        $rels[] = '<Relationship Id="rId' . $styleRid . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . implode('', $rels)
            . '</Relationships>';
    }

    protected function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="3">'
            . '<numFmt numFmtId="164" formatCode="#,##0"/>'
            . '<numFmt numFmtId="165" formatCode="#,##0.00"/>'
            . '<numFmt numFmtId="166" formatCode="$#,##0"/>'
            . '</numFmts>'
            . '<fonts count="6">'
            . '<font><sz val="10"/><color rgb="FF0F172A"/><name val="Calibri"/></font>' // 0: default
            . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>' // 1: white bold
            . '<font><b/><sz val="13"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>' // 2: title bold white
            . '<font><b/><sz val="10"/><color rgb="FF0F172A"/><name val="Calibri"/></font>' // 3: dark bold
            . '<font><b/><sz val="10"/><color rgb="FF065F46"/><name val="Calibri"/></font>' // 4: emerald bold
            . '<font><b/><sz val="10"/><color rgb="FF92400E"/><name val="Calibri"/></font>' // 5: amber bold
            . '</fonts>'
            . '<fills count="8">'
            . '<fill><patternFill patternType="none"/></fill>' // 0
            . '<fill><patternFill patternType="gray125"/></fill>' // 1
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF059669"/></patternFill></fill>' // 2: emerald header
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF0F172A"/></patternFill></fill>' // 3: dark slate title
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFECFDF5"/></patternFill></fill>' // 4: light emerald
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF1F5F9"/></patternFill></fill>' // 5: light slate
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/></patternFill></fill>' // 6: zebra
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFFEF3C7"/></patternFill></fill>' // 7: warn amber
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FFCBD5E1"/></left><right style="thin"><color rgb="FFCBD5E1"/></right><top style="thin"><color rgb="FFCBD5E1"/></top><bottom style="thin"><color rgb="FFCBD5E1"/></bottom><diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="13">'
            // 0: DEFAULT
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
            // 1: HEADER_GREEN
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            // 2: TITLE_DARK
            . '<xf numFmtId="0" fontId="2" fillId="3" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            // 3: SUBTITLE
            . '<xf numFmtId="0" fontId="4" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
            // 4: NUMBER_INT
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            // 5: NUMBER_DEC
            . '<xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            // 6: CURRENCY
            . '<xf numFmtId="166" fontId="3" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            // 7: BOLD
            . '<xf numFmtId="0" fontId="3" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
            // 8: TOTAL_ROW
            . '<xf numFmtId="165" fontId="4" fillId="4" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            // 9: GUIDE_HEADER
            . '<xf numFmtId="0" fontId="3" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
            // 10: ZEBRA
            . '<xf numFmtId="0" fontId="0" fillId="6" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
            // 11: BADGE_OK
            . '<xf numFmtId="0" fontId="4" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            // 12: BADGE_WARN
            . '<xf numFmtId="0" fontId="5" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>';
    }

    protected function worksheetXml(array $sheet): string
    {
        $viewsXml = '';
        if (! empty($sheet['freezeRow']) && (int) $sheet['freezeRow'] > 0) {
            $ySplit = (int) $sheet['freezeRow'];
            $topLeft = 'A' . ($ySplit + 1);
            $viewsXml = '<sheetViews><sheetView tabSelected="1" workbookViewId="0">'
                . '<pane ySplit="' . $ySplit . '" topLeftCell="' . $topLeft . '" activePane="bottomLeft" state="frozen"/>'
                . '</sheetView></sheetViews>';
        }

        $colsXml = '';
        if (! empty($sheet['colWidths'])) {
            $colTags = [];
            foreach ($sheet['colWidths'] as $colIdx => $width) {
                $colNum = $colIdx + 1;
                $w = number_format((float) $width, 2, '.', '');
                $colTags[] = '<col min="' . $colNum . '" max="' . $colNum . '" width="' . $w . '" customWidth="1"/>';
            }
            $colsXml = '<cols>' . implode('', $colTags) . '</cols>';
        }

        $rowTags = [];
        foreach ($sheet['rows'] as $rowIndex => $row) {
            $rNum = $rowIndex + 1;
            $cellTags = [];
            foreach ($row as $colIndex => $cellSpec) {
                $coord = self::colIndexToLetter($colIndex) . $rNum;
                $val = is_array($cellSpec) ? ($cellSpec['v'] ?? '') : $cellSpec;
                $style = is_array($cellSpec) ? (int) ($cellSpec['s'] ?? self::STYLE_DEFAULT) : self::STYLE_DEFAULT;
                $formula = is_array($cellSpec) ? ($cellSpec['f'] ?? null) : null;
                $forcedType = is_array($cellSpec) ? ($cellSpec['t'] ?? null) : null;

                if ($formula !== null && $formula !== '') {
                    $fClean = ltrim((string) $formula, '=');
                    $numVal = is_numeric($val) ? (string) $val : '0';
                    $cellTags[] = '<c r="' . $coord . '" s="' . $style . '"><f>' . $this->xmlEsc($fClean) . '</f><v>' . $numVal . '</v></c>';
                } elseif ($forcedType === 'n' || ($forcedType === null && (is_int($val) || is_float($val)))) {
                    $num = is_numeric($val) ? (string) $val : '0';
                    $cellTags[] = '<c r="' . $coord . '" s="' . $style . '"><v>' . $num . '</v></c>';
                } else {
                    $str = (string) ($val ?? '');
                    $cellTags[] = '<c r="' . $coord . '" t="inlineStr" s="' . $style . '"><is><t xml:space="preserve">' . $this->xmlEsc($str) . '</t></is></c>';
                }
            }
            $ht = ($rNum <= 2) ? ' ht="24" customHeight="1"' : '';
            $rowTags[] = '<row r="' . $rNum . '"' . $ht . '>' . implode('', $cellTags) . '</row>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . $viewsXml
            . $colsXml
            . '<sheetData>' . implode('', $rowTags) . '</sheetData>'
            . '</worksheet>';
    }

    protected function xmlEsc(string $text): string
    {
        $sanitized = preg_replace('/[^\x09\x0A\x0D\x20-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', $text) ?? $text;

        return htmlspecialchars($sanitized, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }
}
