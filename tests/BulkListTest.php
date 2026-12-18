<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Service\BulkList;

final class BulkListTest extends TestCase
{
    public function testReadsTheColumnsInAnyOrderAndIgnoresOthers(): void
    {
        $list = BulkList::parse("\xEF\xBB\xBFName,notes,season,file,date\r\n\"Cup, The\",x,2019,a.html,2019-07-12\r\n\r\n");

        $this->assertNull($list['error']);
        $this->assertSame(
            [['line' => 2, 'season' => 2019, 'name' => 'Cup, The', 'date' => '2019-07-12', 'file' => 'a.html', 'kind' => 'regatta', 'error' => null]],
            $list['rows']
        );
    }

    public function testReadsWhatASpreadsheetProgramSaves(): void
    {
        $list = BulkList::parse("season;name;date;file\r2019;Caf\xE9 Cup;7/2/19;a.htm\r");

        $this->assertSame('Café Cup', $list['rows'][0]['name']);
        $this->assertSame('2019-07-02', $list['rows'][0]['date']);
    }

    public function testMissingColumnsAndEmptyListsAreRefused(): void
    {
        $this->assertSame('COM_SAILWAVEIMPORT_IMPORT_ERROR_COLUMNS', BulkList::parse("season,name,file\n")['error']);
        $this->assertSame('COM_SAILWAVEIMPORT_IMPORT_ERROR_EMPTY', BulkList::parse("season,name,date,file\n")['error']);
    }

    public function testBadLinesSayWhy(): void
    {
        $rows = BulkList::parse("season,name,date,file\n19,A,2019-07-12,a.html\n2019,,2019-07-12,a.html\n2019,A,2019-02-30,a.html\n2019,A,2019-07-12,../a.html\n2019,A,2019-07-12,a.php\n")['rows'];

        $this->assertSame(
            ['SEASON', 'NAME', 'DATE', 'FILE_NAME', 'FILE_NAME'],
            array_map(static fn (array $r) => str_replace('COM_SAILWAVEIMPORT_IMPORT_ERROR_', '', (string) $r['error']), $rows)
        );
    }

    public function testRepeatedNamesGetTheirOwnAddress(): void
    {
        $this->assertSame('cup', BulkList::freeAlias('cup', []));
        $this->assertSame('cup-3', BulkList::freeAlias('cup', ['cup', 'cup-2']));
    }
}
