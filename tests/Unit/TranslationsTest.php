<?php

namespace Datalogix\GuardianAccount\Tests\Unit;

use Datalogix\Guardian\Testing\Concerns\ChecksPageTranslations;
use PHPUnit\Framework\TestCase;

class TranslationsTest extends TestCase
{
    use ChecksPageTranslations;

    protected static function packagePath(): string
    {
        return dirname(__DIR__, 2);
    }

    protected static function knownPageLines(): array
    {
        return ['Update password'];
    }

    protected static function knownViewLines(): array
    {
        return ['Update password'];
    }

    protected static function knownPhpLines(): array
    {
        return ['Your password has been changed.'];
    }
}
