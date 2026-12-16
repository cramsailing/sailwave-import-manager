<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

namespace SailwaveImportManager\Component\SailwaveImport\Administrator\Service;

\defined('_JEXEC') or die;

/**
 * The uploaded zip: one list (.csv) and the results files it names, beside it.
 * Nothing is unpacked to disk; each file is read into memory, and only up to the size limit.
 */
final class BulkArchive
{
    private function __construct(private readonly \ZipArchive $zip, private readonly string $folder, private readonly string $listName)
    {
    }

    /** @throws \DomainException with a language key. */
    public static function open(string $path): self
    {
        if (!class_exists(\ZipArchive::class)) {
            throw new \DomainException('COM_SAILWAVEIMPORT_IMPORT_ERROR_NO_ZIP_SUPPORT');
        }

        $zip = new \ZipArchive();

        if ($zip->open($path, \ZipArchive::RDONLY) !== true) {
            throw new \DomainException('COM_SAILWAVEIMPORT_IMPORT_ERROR_NOT_ZIP');
        }

        $lists = [];

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string) $zip->getNameIndex($i);

            // Zips made on a Mac carry a second, hidden copy of every name.
            if (str_ends_with(strtolower($name), '.csv') && !str_starts_with($name, '__MACOSX/') && !str_starts_with(basename($name), '.')) {
                $lists[] = $name;
            }
        }

        if (count($lists) !== 1) {
            throw new \DomainException('COM_SAILWAVEIMPORT_IMPORT_ERROR_ONE_LIST');
        }

        $folder = str_contains($lists[0], '/') ? substr($lists[0], 0, strrpos($lists[0], '/') + 1) : '';

        return new self($zip, $folder, $lists[0]);
    }

    public function list(): string
    {
        $text = $this->entry($this->listName, 1024 * 1024);

        if ($text === null) {
            throw new \DomainException('COM_SAILWAVEIMPORT_IMPORT_ERROR_ONE_LIST');
        }

        return $text;
    }

    /** A named results file, or null when it is missing. Longer than the limit comes back one byte over it. */
    public function file(string $name, int $maxBytes): ?string
    {
        return $this->entry($this->folder . $name, $maxBytes);
    }

    private function entry(string $name, int $maxBytes): ?string
    {
        if ($this->zip->locateName($name) === false) {
            return null;
        }

        // The limit is applied while reading, so the size the zip claims for itself is never trusted.
        $bytes = $this->zip->getFromName($name, $maxBytes + 1);

        return $bytes === false ? null : $bytes;
    }
}
