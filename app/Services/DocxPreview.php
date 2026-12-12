<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;
use ZipArchive;

class DocxPreview
{
    private const WORD_NAMESPACE = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    private const MAX_ARCHIVE_ENTRIES = 5000;

    private const MAX_DOCUMENT_XML_SIZE = 16 * 1024 * 1024;

    private const MAX_BLOCKS = 3000;

    private const MAX_RUNS = 10000;

    /**
     * @return array{
     *     html: string,
     *     pageWidth: float,
     *     pageHeight: float,
     *     marginTop: float,
     *     marginRight: float,
     *     marginBottom: float,
     *     marginLeft: float
     * }
     */
    public function preview(string $path): array
    {
        $archive = new ZipArchive;

        if ($archive->open($path) !== true) {
            abort(422, 'File DOCX tidak valid atau tidak dapat dipratinjau.');
        }

        try {
            if ($archive->numFiles > self::MAX_ARCHIVE_ENTRIES) {
                abort(422, 'Dokumen terlalu kompleks untuk dipratinjau.');
            }

            $documentIndex = $archive->locateName('word/document.xml');
            $documentStats = $documentIndex === false ? false : $archive->statIndex($documentIndex);

            if ($documentIndex === false || $documentStats === false) {
                abort(422, 'Dokumen Word tidak dapat dibaca.');
            }

            if ($documentStats['size'] > self::MAX_DOCUMENT_XML_SIZE) {
                abort(422, 'Dokumen Word terlalu besar untuk dipratinjau.');
            }

            $xml = $archive->getFromIndex($documentIndex);

            if ($xml === false) {
                abort(422, 'Dokumen Word tidak dapat dibaca.');
            }

            $document = new DOMDocument;
            $previousUseInternalErrors = libxml_use_internal_errors(true);

            try {
                if (! $document->loadXML($xml, LIBXML_NONET | LIBXML_COMPACT)) {
                    abort(422, 'Format dokumen Word tidak valid.');
                }
            } finally {
                libxml_clear_errors();
                libxml_use_internal_errors($previousUseInternalErrors);
            }

            $body = $this->findChild($document->documentElement, 'body');

            if ($body === null) {
                abort(422, 'Dokumen Word tidak memiliki isi.');
            }

            $pageStyle = $this->pageStyle($body);
            $html = [];
            $blockCount = 0;
            $runCount = 0;

            foreach ($body->childNodes as $node) {
                if (! $node instanceof DOMElement) {
                    continue;
                }

                $html[] = $this->renderBlock($node, $blockCount, $runCount);
            }

            return [
                'html' => implode('', $html),
                ...$pageStyle,
            ];
        } finally {
            $archive->close();
        }
    }

    private function renderBlock(DOMElement $node, int &$blockCount, int &$runCount): string
    {
        $blockCount++;

        if ($blockCount > self::MAX_BLOCKS) {
            abort(422, 'Dokumen Word terlalu kompleks untuk dipratinjau.');
        }

        return match ($node->localName) {
            'p' => $this->renderParagraph($node, $runCount),
            'tbl' => $this->renderTable($node, $blockCount, $runCount),
            default => '',
        };
    }

    private function renderParagraph(DOMElement $paragraph, int &$runCount): string
    {
        $style = $this->paragraphStyle($paragraph);
        $content = '';

        foreach ($paragraph->childNodes as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }

            $content .= match ($node->localName) {
                'r' => $this->renderRun($node, $runCount),
                'hyperlink', 'ins', 'moveFrom', 'moveTo', 'smartTag', 'sdt' => $this->renderInlineContainer($node, $runCount),
                default => '',
            };
        }

        if ($content === '') {
            $content = '<br>';
        }

        $class = $style['class'] === '' ? '' : ' class="'.$style['class'].'"';
        $align = $style['align'] === '' ? '' : ' style="text-align: '.$style['align'].'"';

        return '<p'.$class.$align.'>'.$content.'</p>';
    }

    private function renderInlineContainer(DOMElement $container, int &$runCount): string
    {
        $content = '';

        foreach ($container->childNodes as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }

            $content .= match ($node->localName) {
                'r' => $this->renderRun($node, $runCount),
                'hyperlink', 'ins', 'moveFrom', 'moveTo', 'smartTag', 'sdt' => $this->renderInlineContainer($node, $runCount),
                default => '',
            };
        }

        return $content;
    }

    private function renderRun(DOMElement $run, int &$runCount): string
    {
        $runCount++;

        if ($runCount > self::MAX_RUNS) {
            abort(422, 'Dokumen Word terlalu kompleks untuk dipratinjau.');
        }

        $properties = $this->findChild($run, 'rPr');
        $content = '';

        foreach ($run->childNodes as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }

            $content .= match ($node->localName) {
                't' => e($node->textContent),
                'tab' => '&emsp;',
                'br', 'cr' => $this->renderBreak($node),
                default => '',
            };
        }

        if ($content === '') {
            return '';
        }

        if ($properties !== null) {
            $content = $this->applyRunFormatting($content, $properties);
        }

        return $content;
    }

    private function applyRunFormatting(string $content, DOMElement $properties): string
    {
        if ($this->hasProperty($properties, 'b')) {
            $content = '<strong>'.$content.'</strong>';
        }

        if ($this->hasProperty($properties, 'i')) {
            $content = '<em>'.$content.'</em>';
        }

        if ($this->hasProperty($properties, 'u')) {
            $content = '<u>'.$content.'</u>';
        }

        if ($this->hasProperty($properties, 'strike')) {
            $content = '<s>'.$content.'</s>';
        }

        $verticalAlign = $this->propertyValue($properties, 'vertAlign');

        if ($verticalAlign === 'superscript') {
            $content = '<sup>'.$content.'</sup>';
        } elseif ($verticalAlign === 'subscript') {
            $content = '<sub>'.$content.'</sub>';
        }

        return $content;
    }

    private function renderTable(DOMElement $table, int &$blockCount, int &$runCount): string
    {
        $html = '<table class="docx-table"><tbody>';

        foreach ($table->childNodes as $node) {
            if (! $node instanceof DOMElement || $node->localName !== 'tr') {
                continue;
            }

            $html .= '<tr>';

            foreach ($node->childNodes as $cell) {
                if (! $cell instanceof DOMElement || $cell->localName !== 'tc') {
                    continue;
                }

                $html .= '<td>';

                foreach ($cell->childNodes as $child) {
                    if (! $child instanceof DOMElement) {
                        continue;
                    }

                    $html .= $this->renderBlock($child, $blockCount, $runCount);
                }

                $html .= '</td>';
            }

            $html .= '</tr>';
        }

        return $html.'</tbody></table>';
    }

    /**
     * @return array{class: string, align: string}
     */
    private function paragraphStyle(DOMElement $paragraph): array
    {
        $properties = $this->findChild($paragraph, 'pPr');

        if ($properties === null) {
            return ['class' => '', 'align' => ''];
        }

        $styleName = $this->propertyValue($properties, 'pStyle');
        $class = match ($styleName) {
            'Title' => 'docx-title',
            'Subtitle' => 'docx-subtitle',
            'Heading1' => 'docx-heading docx-heading-1',
            'Heading2' => 'docx-heading docx-heading-2',
            'Heading3' => 'docx-heading docx-heading-3',
            default => '',
        };
        $alignment = $this->propertyValue($properties, 'jc');
        $align = match ($alignment) {
            'center' => 'center',
            'right' => 'right',
            'both' => 'justify',
            default => '',
        };

        return ['class' => $class, 'align' => $align];
    }

    /**
     * @return array{
     *     pageWidth: float,
     *     pageHeight: float,
     *     marginTop: float,
     *     marginRight: float,
     *     marginBottom: float,
     *     marginLeft: float
     * }
     */
    private function pageStyle(DOMElement $body): array
    {
        $sectionProperties = $this->findChild($body, 'sectPr');
        $pageSize = $sectionProperties === null
            ? null
            : $this->findChild($sectionProperties, 'pgSz');
        $pageMargins = $sectionProperties === null
            ? null
            : $this->findChild($sectionProperties, 'pgMar');

        $widthTwips = $pageSize === null
            ? 12240
            : $this->attributeValue($pageSize, 'w', 12240);
        $heightTwips = $pageSize === null
            ? 15840
            : $this->attributeValue($pageSize, 'h', 15840);
        $landscape = $pageSize !== null
            && $this->attributeValue($pageSize, 'orient') === 'landscape';

        if ($landscape) {
            [$widthTwips, $heightTwips] = [$heightTwips, $widthTwips];
        }

        $topTwips = $pageMargins === null
            ? 1440
            : $this->attributeValue($pageMargins, 'top', 1440);
        $rightTwips = $pageMargins === null
            ? 1440
            : $this->attributeValue($pageMargins, 'right', 1440);
        $bottomTwips = $pageMargins === null
            ? 1440
            : $this->attributeValue($pageMargins, 'bottom', 1440);
        $leftTwips = $pageMargins === null
            ? 1440
            : $this->attributeValue($pageMargins, 'left', 1440);

        return [
            'pageWidth' => $this->twipsToMillimeters($widthTwips, 50, 500),
            'pageHeight' => $this->twipsToMillimeters($heightTwips, 50, 500),
            'marginTop' => $this->twipsToMillimeters($topTwips, 0, 100),
            'marginRight' => $this->twipsToMillimeters($rightTwips, 0, 100),
            'marginBottom' => $this->twipsToMillimeters($bottomTwips, 0, 100),
            'marginLeft' => $this->twipsToMillimeters($leftTwips, 0, 100),
        ];
    }

    private function twipsToMillimeters(int $twips, float $minimum, float $maximum): float
    {
        $millimeters = $twips / 1440 * 25.4;

        return round(max($minimum, min($maximum, $millimeters)), 1);
    }

    private function renderBreak(DOMElement $break): string
    {
        return $break->getAttributeNS(self::WORD_NAMESPACE, 'type') === 'page'
            ? '<hr class="docx-page-break">'
            : '<br>';
    }

    private function hasProperty(DOMElement $properties, string $name): bool
    {
        $property = $this->findChild($properties, $name);

        return $property !== null && $property->getAttributeNS(self::WORD_NAMESPACE, 'val') !== '0';
    }

    private function propertyValue(DOMElement $properties, string $name): string
    {
        $property = $this->findChild($properties, $name);

        return $property?->getAttributeNS(self::WORD_NAMESPACE, 'val') ?? '';
    }

    private function attributeValue(DOMElement $element, string $name, int $default = 0): int
    {
        $value = $element->getAttributeNS(self::WORD_NAMESPACE, $name);

        return $value === '' ? $default : (int) $value;
    }

    private function findChild(?DOMNode $parent, string $localName): ?DOMElement
    {
        if (! $parent instanceof DOMElement) {
            return null;
        }

        foreach ($parent->childNodes as $node) {
            if ($node instanceof DOMElement && $node->localName === $localName) {
                return $node;
            }
        }

        return null;
    }
}
