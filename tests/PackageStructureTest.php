<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Guards the package layout that Joomla's installer depends on and that broke once
 * during setup (plugin manifest not named after the plugin element).
 */
final class PackageStructureTest extends TestCase
{
    private const ROOT = __DIR__ . '/..';

    public function testPluginManifestIsNamedAfterItsElement(): void
    {
        $xml = simplexml_load_file(self::ROOT . '/src/plg_task_sailwaveimport/sailwaveimport.xml');
        $this->assertNotFalse($xml);
        $this->assertSame('plugin', (string) $xml['type']);
        $this->assertSame('task', (string) $xml['group']);
        $this->assertSame('sailwaveimport', (string) $xml->files->folder['plugin']);
    }

    public function testComponentManifestIsNamedAfterItsElement(): void
    {
        $xml = simplexml_load_file(self::ROOT . '/src/com_sailwaveimport/sailwaveimport.xml');
        $this->assertNotFalse($xml);
        $this->assertSame('component', (string) $xml['type']);
    }

    public function testPackageListsBothExtensions(): void
    {
        $xml = simplexml_load_file(self::ROOT . '/src/pkg_sailwaveimport.xml');
        $this->assertNotFalse($xml);
        $files = array_map('strval', iterator_to_array($xml->files->file, false));
        $this->assertSame(['com_sailwaveimport.zip', 'plg_task_sailwaveimport.zip'], $files);
    }

    #[DataProvider('manifestFiles')]
    public function testEveryListedFileExists(string $manifest, string $base): void
    {
        $xml = simplexml_load_file(self::ROOT . $manifest);
        foreach ($xml->xpath('//files//filename | //files//folder | //languages/language') as $node) {
            $dir = (string) ($node->xpath('../@folder')[0] ?? '');
            $path = self::ROOT . $base . ($dir !== '' ? '/' . $dir : '') . '/' . trim((string) $node);
            $this->assertFileExists($path);
        }
    }

    public static function manifestFiles(): array
    {
        return [
            'plugin' => ['/src/plg_task_sailwaveimport/sailwaveimport.xml', '/src/plg_task_sailwaveimport'],
            'component' => ['/src/com_sailwaveimport/sailwaveimport.xml', '/src/com_sailwaveimport'],
        ];
    }

    public function testAllThreeManifestsShareOneVersion(): void
    {
        $versions = array_map(
            static fn (string $f) => (string) simplexml_load_file(self::ROOT . '/src/' . $f)->version,
            ['pkg_sailwaveimport.xml', 'com_sailwaveimport/sailwaveimport.xml', 'plg_task_sailwaveimport/sailwaveimport.xml']
        );

        $this->assertCount(1, array_unique($versions), implode(', ', $versions));
        $this->assertMatchesRegularExpression('/^\d+\.\d+\.\d+$/', $versions[0]);
    }

    public function testUpdateServerPointsAtTheFileInThisRepository(): void
    {
        $xml = simplexml_load_file(self::ROOT . '/src/pkg_sailwaveimport.xml');

        // Installed sites keep this address, so it must not change by accident.
        $this->assertSame(
            'https://raw.githubusercontent.com/cramsailing/sailwave-import-manager/main/updates/pkg_sailwaveimport.xml',
            trim((string) $xml->updateservers->server)
        );
        $this->assertFileExists(self::ROOT . '/updates/pkg_sailwaveimport.xml');
    }

    public function testEveryUpdateEntryIsComplete(): void
    {
        $updates = simplexml_load_file(self::ROOT . '/updates/pkg_sailwaveimport.xml');
        $this->assertNotFalse($updates);
        $current  = (string) simplexml_load_file(self::ROOT . '/src/pkg_sailwaveimport.xml')->version;
        $versions = [];

        foreach ($updates->update as $update) {
            $version    = (string) $update->version;
            $versions[] = $version;

            $this->assertSame('pkg_sailwaveimport', (string) $update->element);
            $this->assertSame('package', (string) $update->type);
            $this->assertTrue(version_compare($version, $current, '<='), "$version is newer than the manifests");
            $this->assertStringEndsWith("/v$version/pkg_sailwaveimport-$version.zip", (string) $update->downloads->downloadurl);
            $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', (string) $update->sha256);
            $this->assertSame('stable', (string) $update->tags->tag);
        }

        $this->assertSame($versions, array_unique($versions));
    }

    public function testPackageScriptFileIsDeclaredAndShipped(): void
    {
        $xml = simplexml_load_file(self::ROOT . '/src/pkg_sailwaveimport.xml');

        $this->assertSame('pkg_script.php', (string) $xml->scriptfile);
        $this->assertFileExists(self::ROOT . '/src/pkg_script.php');
        $this->assertStringContainsString('pkg_script.php', (string) file_get_contents(self::ROOT . '/scripts/build.sh'));
    }
}
