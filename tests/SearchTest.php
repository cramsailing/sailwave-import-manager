<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave\SearchText;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Service\SearchTerms;

final class SearchTest extends TestCase
{
    use FixtureTrait;

    public function testEachTableRowIsOneLine(): void
    {
        $text = SearchText::extract("<html><head><title>Hidden</title><style>.x{}</style></head><body><h1>Spring Cup</h1>"
            . "<table><tr><th>Sail</th><th>Helm</th></tr>\n<tr><td>1234</td>\n<td>Alex&nbsp;Example</td></tr></table><script>var secret;</script></body></html>");

        $this->assertSame("Spring Cup\nSail Helm\n1234 Alex Example", $text);
    }

    public function testAccentedNamesFromADeclaredCharsetAreReadable(): void
    {
        $bytes = '<html><head><meta charset="ISO-8859-1"></head><body><p>' . mb_convert_encoding('Zoë Müller', 'ISO-8859-1', 'UTF-8') . '</p></body></html>';

        $this->assertSame('Zoë Müller', SearchText::extract($bytes));
    }

    public function testEveryTemplateGivesText(): void
    {
        foreach (['results.html', 'results-v2.html', 'blog.html'] as $name) {
            $this->assertNotSame('', SearchText::extract(self::fixture($name)), $name);
        }

        $this->assertSame('', SearchText::extract(''));
    }

    public function testQueryBecomesLowerCaseWords(): void
    {
        $this->assertSame(['alex', 'j'], SearchTerms::words("  Alex\u{00A0} J alex "));
        $this->assertSame([], SearchTerms::words('a'));
        $this->assertSame([], SearchTerms::words('   '));
    }

    public function testWildcardsAreTakenLiterally(): void
    {
        $this->assertSame('%50\\%\\_\\\\%', SearchTerms::like('50%_\\'));
    }

    public function testLinesWithTheMostWordsAreShown(): void
    {
        $text = "Alex Other\n1234 Alex Example\nSam Example\n5678 alex EXAMPLE";

        $this->assertSame(['1234 Alex Example', '5678 alex EXAMPLE'], SearchTerms::matchingLines($text, ['alex', 'example']));
        $this->assertSame([], SearchTerms::matchingLines($text, ['nobody']));
    }
}
