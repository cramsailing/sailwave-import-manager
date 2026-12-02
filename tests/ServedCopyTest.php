<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave\ParsedFile;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave\ServedCopy;

final class ServedCopyTest extends TestCase
{
    use FixtureTrait;

    public function testScriptIsInsertedBeforeTheClosingBodyAndNothingElseChanges(): void
    {
        $stored = self::fixture('results-v2.html');
        $served = ServedCopy::build($stored, ParsedFile::KIND_V2, 'ISO-8859-1');

        $at = strripos($stored, '</body>');
        $this->assertSame(substr($stored, 0, $at), substr($served, 0, $at), 'bytes before the insertion point are untouched');
        $this->assertSame(substr($stored, $at), substr($served, strlen($served) - (strlen($stored) - $at)), 'bytes after it are untouched');
        $this->assertStringContainsString('postMessage', $served);
    }

    public function testOnlyAsciiIsAdded(): void
    {
        $stored = self::fixture('results-v2.html');
        $served = ServedCopy::build($stored, ParsedFile::KIND_V2, 'ISO-8859-1');
        $added  = substr($served, strripos($stored, '</body>'), strlen($served) - strlen($stored));

        $this->assertSame(1, preg_match('/^[\x00-\x7F]+$/', $added), 'a non-ASCII byte would be misread in a Latin-1 file');
        $this->assertStringContainsString("\xE9", $served, 'the original accented byte is still there, undecoded');
    }

    public function testScriptKeepsTheTwoMeasurementRules(): void
    {
        $js = ServedCopy::script();

        $this->assertStringContainsString('getBoundingClientRect().height', $js);
        $this->assertStringNotContainsString('scrollHeight', preg_replace(['~/\*.*?\*/~s', '~^\s*//.*$~m'], '', $js));
        $this->assertStringContainsString('table.summarytable, table.racetable', $js);
    }

    public function testFragmentIsWrappedSoItCanBeFramed(): void
    {
        $stored = self::fixture('blog.html');
        $served = ServedCopy::build($stored, ParsedFile::KIND_BLOG, '');

        $this->assertStringStartsWith('<!doctype html>', $served);
        $this->assertStringContainsString($stored, $served, 'the fragment itself is included unchanged');
        $this->assertStringContainsString('viewport', $served);
        $this->assertStringEndsWith("</html>\n", $served);
    }

    public function testFileWithoutBodyTagGetsTheScriptAppended(): void
    {
        $served = ServedCopy::build('<table class="summarytable"></table>', ParsedFile::KIND_RESULTS, 'ISO-8859-1');

        $this->assertStringStartsWith('<table class="summarytable"></table>', $served);
        $this->assertStringContainsString('<script>', $served);
    }

    public function testNonAsciiCompatibleCharsetsAreServedUntouched(): void
    {
        $bytes = "<\0h\0t\0m\0l\0>\0";

        $this->assertSame($bytes, ServedCopy::build($bytes, ParsedFile::KIND_V2, 'UTF-16'));
    }

    public function testContentTypeUsesTheDeclaredCharsetOrAFallback(): void
    {
        $this->assertSame('text/html; charset=ISO-8859-1', ServedCopy::contentType('ISO-8859-1'));
        $this->assertSame('text/html; charset=windows-1252', ServedCopy::contentType(''));
        $this->assertSame('text/html; charset=windows-1252', ServedCopy::contentType("x\r\nSet-Cookie: a=b"), 'no header injection through the charset');
    }
}
