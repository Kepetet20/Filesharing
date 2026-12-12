<?php

namespace App\Services;

use SimpleXMLElement;
use ZipArchive;

class XlsxPreview
{
    private const MAX_ARCHIVE_ENTRIES = 5000;

    private const MAX_METADATA_XML_SIZE = 8 * 1024 * 1024;

    private const MAX_WORKSHEET_XML_SIZE = 32 * 1024 * 1024;

    private const MAX_ROW_XML_SIZE = 2 * 1024 * 1024;

    private const MAX_SHARED_STRINGS = 10000;

    private const MAX_SHEETS = 10;

    private const MAX_ROWS = 500;

    private const MAX_COLUMNS = 40;

    private const MAX_CELLS = 20000;

    /**
     * @return array{
     *     sheetNames: list<string>,
     *     sheet: array{name: string, columns: list<string>, rows: list<list<string>>, truncatedRows: bool}
     * }
     */
    public function preview(string $path, int $sheetIndex): array
    {
        $archive = new ZipArchive;

        if ($archive->open($path) !== true) {
            abort(422, 'File XLSX tidak valid atau tidak dapat dipratinjau.');
        }

        try {
            if ($archive->numFiles > self::MAX_ARCHIVE_ENTRIES) {
                abort(422, 'Spreadsheet terlalu kompleks untuk dipratinjau.');
            }

            $workbook = $this->parseXml($this->readEntry($archive, 'xl/workbook.xml'));
            $sheetNodes = $this->nodes($workbook, '//*[local-name()="sheet"]');

            if ($sheetNodes === []) {
                abort(422, 'Spreadsheet ini tidak memiliki lembar kerja.');
            }

            if (count($sheetNodes) > self::MAX_SHEETS) {
                abort(422, 'Spreadsheet memiliki terlalu banyak lembar untuk dipratinjau.');
            }

            $relationships = $this->parseXml($this->readEntry($archive, 'xl/_rels/workbook.xml.rels'));
            $sheetNames = [];
            $worksheetPaths = [];

            foreach ($sheetNodes as $index => $sheet) {
                $relationshipId = (string) $sheet->attributes(
                    'http://schemas.openxmlformats.org/officeDocument/2006/relationships'
                )['id'];
                $sheetNames[] = mb_substr((string) ($sheet['name'] ?? 'Sheet '.($index + 1)), 0, 100);
                $worksheetPaths[] = $this->worksheetPath($relationships, $relationshipId);
            }

            abort_unless(isset($worksheetPaths[$sheetIndex]), 404);

            $sheet = $this->worksheetRows(
                $archive,
                $worksheetPaths[$sheetIndex],
                $this->sharedStrings($archive),
            );

            return [
                'sheetNames' => $sheetNames,
                'sheet' => [
                    'name' => $sheetNames[$sheetIndex],
                    'columns' => $this->columnNames(count($sheet['rows'][0] ?? [0])),
                    ...$sheet,
                ],
            ];
        } finally {
            $archive->close();
        }
    }

    private function worksheetPath(SimpleXMLElement $relationships, string $relationshipId): string
    {
        foreach ($this->nodes($relationships, '//*[local-name()="Relationship"]') as $relationship) {
            if ((string) $relationship['Id'] !== $relationshipId) {
                continue;
            }

            if ((string) $relationship['TargetMode'] === 'External') {
                abort(422, 'Spreadsheet ini tidak dapat dipratinjau.');
            }

            $target = str_replace('\\', '/', (string) $relationship['Target']);
            $path = str_starts_with($target, '/')
                ? ltrim($target, '/')
                : 'xl/'.$target;

            if ($path === '' || preg_match('~(^|/)\.\.?(/|$)~', $path)) {
                abort(422, 'Spreadsheet ini tidak dapat dipratinjau.');
            }

            return $path;
        }

        abort(422, 'Lembar kerja spreadsheet tidak ditemukan.');
    }

    /**
     * @return list<string>
     */
    private function sharedStrings(ZipArchive $archive): array
    {
        $index = $archive->locateName('xl/sharedStrings.xml');

        if ($index === false) {
            return [];
        }

        $xml = $this->parseXml($this->readEntryAt($archive, $index));
        $nodes = $this->nodes($xml, '//*[local-name()="si"]');

        if (count($nodes) > self::MAX_SHARED_STRINGS) {
            abort(422, 'Spreadsheet terlalu kompleks untuk dipratinjau.');
        }

        $strings = [];

        foreach ($nodes as $node) {
            $parts = $this->nodes($node, './/*[local-name()="t"]');
            $strings[] = implode('', array_map(static fn (SimpleXMLElement $part): string => (string) $part, $parts));
        }

        return $strings;
    }

    /**
     * @param  list<string>  $sharedStrings
     * @return array{rows: list<list<string>>, truncatedRows: bool}
     */
    private function worksheetRows(ZipArchive $archive, string $worksheetPath, array $sharedStrings): array
    {
        $index = $archive->locateName($worksheetPath);
        $stats = $index === false ? false : $archive->statIndex($index);

        if ($index === false || $stats === false) {
            abort(422, 'Lembar kerja spreadsheet tidak ditemukan.');
        }

        if ($stats['size'] > self::MAX_WORKSHEET_XML_SIZE) {
            abort(422, 'Lembar kerja terlalu besar untuk dipratinjau.');
        }

        $source = $archive->getStream($worksheetPath);
        $temporaryPath = tempnam(sys_get_temp_dir(), 'xlsx-preview-');

        if ($source === false || $temporaryPath === false) {
            if (is_resource($source)) {
                fclose($source);
            }

            abort(500, 'Lembar kerja tidak dapat dibuka untuk pratinjau.');
        }

        $temporaryFile = fopen($temporaryPath, 'wb');

        if ($temporaryFile === false) {
            fclose($source);
            unlink($temporaryPath);
            abort(500, 'Lembar kerja tidak dapat dibuka untuk pratinjau.');
        }

        $copiedBytes = stream_copy_to_stream($source, $temporaryFile, self::MAX_WORKSHEET_XML_SIZE + 1);
        fclose($source);
        fclose($temporaryFile);

        if ($copiedBytes === false || $copiedBytes > self::MAX_WORKSHEET_XML_SIZE) {
            unlink($temporaryPath);
            abort(422, 'Lembar kerja terlalu besar untuk dipratinjau.');
        }

        $rows = [];
        $columnCount = 0;
        $cellCount = 0;
        $truncatedRows = false;
        $reader = new \XMLReader;

        try {
            if (! $reader->open($temporaryPath, null, LIBXML_NONET | LIBXML_COMPACT)) {
                abort(422, 'Format lembar kerja tidak valid.');
            }

            $sheetDataDepth = null;

            while ($reader->read()) {
                if ($reader->nodeType === \XMLReader::ELEMENT && $reader->localName === 'sheetData') {
                    $sheetDataDepth = $reader->depth;

                    continue;
                }

                if ($reader->nodeType === \XMLReader::END_ELEMENT && $reader->localName === 'sheetData') {
                    $sheetDataDepth = null;

                    continue;
                }

                if (
                    $reader->nodeType !== \XMLReader::ELEMENT
                    || $reader->localName !== 'row'
                    || $sheetDataDepth === null
                    || $reader->depth !== $sheetDataDepth + 1
                ) {
                    continue;
                }

                if (count($rows) >= self::MAX_ROWS) {
                    $truncatedRows = true;

                    break;
                }

                $rowXml = $reader->readOuterXml();

                if ($rowXml === false || strlen($rowXml) > self::MAX_ROW_XML_SIZE) {
                    abort(422, 'Salah satu baris terlalu besar untuk dipratinjau.');
                }

                $rowNode = $this->parseXml($rowXml);
                $values = [];

                foreach ($this->nodes($rowNode, './*[local-name()="c"]') as $cell) {
                    $reference = (string) $cell['r'];

                    if (! preg_match('/^([A-Z]+)\d+$/i', $reference, $matches)) {
                        continue;
                    }

                    $column = $this->columnIndex(strtoupper($matches[1]));

                    if ($column >= self::MAX_COLUMNS) {
                        continue;
                    }

                    if (! array_key_exists($column, $values)) {
                        $cellCount++;
                    }

                    if ($cellCount > self::MAX_CELLS) {
                        abort(422, 'Spreadsheet memiliki terlalu banyak sel untuk dipratinjau.');
                    }

                    $columnCount = max($columnCount, $column + 1);
                    $values[$column] = $this->cellValue($cell, $sharedStrings);
                }

                $rows[] = $values;
            }
        } finally {
            $reader->close();
            unlink($temporaryPath);
        }

        $columnCount = max(1, $columnCount);

        return [
            'rows' => array_map(
                static fn (array $row): array => array_map(
                    static fn (int $column): string => $row[$column] ?? '',
                    range(0, $columnCount - 1),
                ),
                $rows,
            ),
            'truncatedRows' => $truncatedRows,
        ];
    }

    /**
     * @param  list<string>  $sharedStrings
     */
    private function cellValue(SimpleXMLElement $cell, array $sharedStrings): string
    {
        $type = (string) $cell['t'];

        if ($type === 'inlineStr') {
            $parts = $this->nodes($cell, './*[local-name()="is"]//*[local-name()="t"]');

            return implode('', array_map(static fn (SimpleXMLElement $part): string => (string) $part, $parts));
        }

        $value = $this->nodes($cell, './*[local-name()="v"]')[0] ?? null;

        if ($value === null) {
            return '';
        }

        $result = (string) $value;

        if ($type === 's') {
            $index = filter_var($result, FILTER_VALIDATE_INT);

            if ($index === false || ! array_key_exists($index, $sharedStrings)) {
                abort(422, 'Spreadsheet berisi data yang tidak dapat dipratinjau.');
            }

            return $sharedStrings[$index];
        }

        return $result;
    }

    private function columnIndex(string $letters): int
    {
        $index = 0;

        foreach (str_split($letters) as $letter) {
            $index = $index * 26 + ord($letter) - 64;
        }

        return $index - 1;
    }

    /**
     * @return list<string>
     */
    private function columnNames(int $count): array
    {
        $names = [];

        for ($index = 0; $index < $count; $index++) {
            $number = $index + 1;
            $name = '';

            while ($number > 0) {
                $remainder = ($number - 1) % 26;
                $name = chr(65 + $remainder).$name;
                $number = intdiv($number - 1, 26);
            }

            $names[] = $name;
        }

        return $names;
    }

    private function readEntry(ZipArchive $archive, string $name): string
    {
        $index = $archive->locateName($name);

        if ($index === false) {
            abort(422, 'Spreadsheet ini tidak memiliki format pratinjau yang didukung.');
        }

        return $this->readEntryAt($archive, $index);
    }

    private function readEntryAt(ZipArchive $archive, int $index): string
    {
        $stats = $archive->statIndex($index);

        if ($stats === false || $stats['size'] > self::MAX_METADATA_XML_SIZE) {
            abort(422, 'Spreadsheet terlalu besar untuk dipratinjau.');
        }

        $contents = $archive->getFromIndex($index);

        if ($contents === false) {
            abort(422, 'Data spreadsheet tidak dapat dibaca.');
        }

        return $contents;
    }

    private function parseXml(string $contents): SimpleXMLElement
    {
        $xml = simplexml_load_string($contents, SimpleXMLElement::class, LIBXML_NONET | LIBXML_COMPACT);

        if ($xml === false) {
            abort(422, 'Format spreadsheet tidak valid.');
        }

        return $xml;
    }

    /**
     * @return list<SimpleXMLElement>
     */
    private function nodes(SimpleXMLElement $xml, string $expression): array
    {
        $nodes = $xml->xpath($expression);

        return is_array($nodes) ? $nodes : [];
    }
}
