<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave\SailwaveParser;

final class OlderSailwaveTest extends TestCase
{
    private const TABLE = '<table><tr><th>Rank</th><th>Helm</th></tr><tr><td>1</td><td>A Sailor</td></tr></table>';

    public function testVersionOneNamesItsTables(): void
    {
        $html = '<html><body><h1>Example Regatta</h1>' . str_replace('<table>', '<table name=sailwave1.93 class=main>', self::TABLE) . '</body></html>';

        $this->assertTrue((new SailwaveParser())->parse($html)->isSailwave);
    }

    public function testVersionTwoSaysSoInTheGeneratorTag(): void
    {
        $html = '<html><head><meta name="generator" content="sailwave version 2.02 build 4" /></head><body>' . self::TABLE . '</body></html>';

        $this->assertTrue((new SailwaveParser())->parse($html)->isSailwave);
    }

    public function testAPastedVersionTwoPageKeepsItsColumns(): void
    {
        $html = '<html><body>' . str_replace('<table>', '<table><colgroup><col class="rank" /><col class="nett" /></colgroup>', self::TABLE) . '</body></html>';

        $this->assertTrue((new SailwaveParser())->parse($html)->isSailwave);
    }

    public function testAnOrdinaryTableIsStillNotSailwave(): void
    {
        $parser = new SailwaveParser();

        $this->assertFalse($parser->parse('<html><body>' . self::TABLE . '</body></html>')->isSailwave);
        $this->assertFalse($parser->parse('<html><head><meta name="generator" content="sailwave version 2.02"></head><body><p>x</p></body></html>')->isSailwave);
    }
}
