<?php

declare(strict_types=1);

trait FixtureTrait
{
    protected static function fixture(string $name): string
    {
        $bytes = file_get_contents(__DIR__ . '/fixtures/' . $name);
        self::assertNotFalse($bytes, "fixture $name missing");

        return $bytes;
    }
}
