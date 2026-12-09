<?php

namespace App\Shared\Files;

use DOMAttr;
use DOMDocument;
use DOMElement;
use DOMNode;
use InvalidArgumentException;

/**
 * Membersihkan SVG unggahan dari skrip dan rujukan luar (XSS, XXE, SSRF).
 * Elemen dan atribut memakai daftar izin; DOCTYPE dan entitas ditolak; berkas
 * diurai tanpa akses jaringan dan tanpa substitusi entitas.
 */
final class SvgSanitizer
{
    private const ELEMENTS = [
        'svg', 'g', 'defs', 'title', 'desc', 'symbol', 'use',
        'path', 'rect', 'circle', 'ellipse', 'line', 'polyline', 'polygon',
        'text', 'tspan', 'lineargradient', 'radialgradient', 'stop',
        'clippath', 'mask', 'pattern',
    ];

    private const ATTRIBUTES = [
        'id', 'class', 'style', 'version', 'viewbox', 'preserveaspectratio', 'width', 'height',
        'x', 'y', 'x1', 'y1', 'x2', 'y2', 'cx', 'cy', 'r', 'rx', 'ry', 'fx', 'fy', 'd', 'points',
        'transform', 'opacity', 'fill', 'fill-opacity', 'fill-rule', 'clip-rule', 'clip-path', 'mask',
        'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'stroke-opacity',
        'stroke-miterlimit', 'stroke-dasharray', 'stroke-dashoffset',
        'offset', 'stop-color', 'stop-opacity', 'gradientunits', 'gradienttransform', 'spreadmethod',
        'patternunits', 'patterncontentunits', 'patterntransform', 'clippathunits', 'maskunits', 'maskcontentunits',
        'font-family', 'font-size', 'font-weight', 'font-style', 'text-anchor', 'dominant-baseline',
        'letter-spacing', 'dx', 'dy', 'href', 'xlink:href', 'xml:space', 'role', 'aria-label', 'aria-hidden',
    ];

    /** Pola nilai yang dapat menjalankan skrip atau memuat sumber luar. */
    private const UNSAFE_VALUE = '/javascript:|vbscript:|data:(?!image\/(png|jpe?g|webp);base64,)|expression\s*\(|@import|behavior\s*:|url\s*\(\s*[\'"]?\s*(?!#)/i';

    public function sanitize(string $svg): string
    {
        if (preg_match('/<!DOCTYPE|<!ENTITY/i', $svg) === 1) {
            throw new InvalidArgumentException('SVG tidak boleh berisi DOCTYPE atau entitas.');
        }

        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);

        try {
            $loaded = $document->loadXML($svg, LIBXML_NONET | LIBXML_COMPACT);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        $root = $document->documentElement;

        if (! $loaded || ! $root instanceof DOMElement || strtolower($root->localName ?? '') !== 'svg') {
            throw new InvalidArgumentException('Berkas bukan SVG yang sah.');
        }

        $this->clean($root);

        $output = $document->saveXML($root);

        if ($output === false) {
            throw new InvalidArgumentException('SVG gagal dibersihkan.');
        }

        return '<?xml version="1.0" encoding="UTF-8"?>'."\n".$output;
    }

    private function clean(DOMElement $element): void
    {
        foreach (iterator_to_array($element->attributes) as $attribute) {
            if (! $this->isAllowedAttribute($attribute)) {
                $element->removeAttributeNode($attribute);
            }
        }

        foreach (iterator_to_array($element->childNodes) as $child) {
            $this->cleanChild($element, $child);
        }
    }

    private function cleanChild(DOMElement $parent, DOMNode $child): void
    {
        if ($child instanceof DOMElement) {
            if (in_array(strtolower($child->localName ?? ''), self::ELEMENTS, true)) {
                $this->clean($child);
            } else {
                $parent->removeChild($child);
            }

            return;
        }

        // Teks dan CDATA dibiarkan (isi <text>, <title>); komentar dan instruksi pemrosesan dibuang.
        if (! in_array($child->nodeType, [XML_TEXT_NODE, XML_CDATA_SECTION_NODE], true)) {
            $parent->removeChild($child);
        }
    }

    private function isAllowedAttribute(DOMAttr $attribute): bool
    {
        $name = strtolower($attribute->nodeName);
        $value = trim($attribute->value);

        if (str_starts_with($name, 'on') || ! in_array($name, self::ATTRIBUTES, true)) {
            return false;
        }

        if ($name === 'href' || $name === 'xlink:href') {
            return str_starts_with($value, '#');
        }

        return preg_match(self::UNSAFE_VALUE, html_entity_decode($value)) !== 1;
    }
}
