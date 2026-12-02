<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SailwaveImportManager\Component\SailwaveImport\Administrator\Service\InboxPath;

final class InboxPathTest extends TestCase
{
    #[DataProvider('cases')]
    public function testProblem(string $path, ?string $expected): void
    {
        $this->assertSame($expected, InboxPath::problem($path, '/var/www/html'));
    }

    public static function cases(): array
    {
        return [
            'empty means not configured' => ['', null],
            'whitespace only' => ['   ', null],
            'outside web root' => ['/var/sailwave-inbox', null],
            'sibling with same prefix' => ['/var/www/html-inbox', null],
            'trailing slash' => ['/srv/inbox/', null],
            'windows drive' => ['C:\\inbox', null],
            'relative' => ['inbox', 'COM_SAILWAVEIMPORT_ERROR_INBOX_NOT_ABSOLUTE'],
            'dot dot' => ['/srv/../var/www/html/x', 'COM_SAILWAVEIMPORT_ERROR_INBOX_DOTS'],
            'web root itself' => ['/var/www/html', 'COM_SAILWAVEIMPORT_ERROR_INBOX_IN_WEB_ROOT'],
            'inside web root' => ['/var/www/html/inbox', 'COM_SAILWAVEIMPORT_ERROR_INBOX_IN_WEB_ROOT'],
            'inside web root with doubled slashes' => ['/var/www//html//inbox/', 'COM_SAILWAVEIMPORT_ERROR_INBOX_IN_WEB_ROOT'],
        ];
    }
}
