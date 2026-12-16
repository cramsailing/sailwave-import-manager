<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave;

/**
 * The words of a results file as plain UTF-8, one line per table row or block, for searching.
 *
 * The file itself is never changed or executed.
 */
final class SearchText
{
    private const SKIPPED = ['head', 'script', 'style', 'noscript', 'template'];

    private const BLOCKS = ['address', 'article', 'br', 'caption', 'center', 'div', 'dd', 'dt', 'footer', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'header', 'hr', 'li', 'ol', 'p', 'pre', 'section', 'table', 'tbody', 'tfoot', 'thead', 'tr', 'ul'];

    public static function extract(string $bytes): string
    {
        $utf8 = (new SailwaveParser())->decode($bytes);

        if (trim($utf8) === '') {
            return '';
        }

        $dom      = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">' . $utf8, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $out = '';

        if ($dom->documentElement !== null) {
            self::walk($dom->documentElement, $out);
        }

        $lines = [];

        foreach (explode("\n", $out) as $line) {
            $line = trim((string) preg_replace('/[\s\x{00A0}]+/u', ' ', $line));

            if ($line !== '') {
                $lines[] = $line;
            }
        }

        return implode("\n", $lines);
    }

    private static function walk(\DOMNode $node, string &$out): void
    {
        if ($node instanceof \DOMText) {
            // Line breaks in the source are only spacing; the lines here come from the elements.
            $out .= str_replace(["\r", "\n"], ' ', $node->data);

            return;
        }

        if (!$node instanceof \DOMElement) {
            return;
        }

        $tag = strtolower($node->nodeName);

        if (in_array($tag, self::SKIPPED, true)) {
            return;
        }

        $edge = in_array($tag, self::BLOCKS, true) ? "\n" : ($tag === 'td' || $tag === 'th' ? ' ' : '');
        $out .= $edge;

        foreach ($node->childNodes as $child) {
            self::walk($child, $out);
        }

        $out .= $edge;
    }
}
