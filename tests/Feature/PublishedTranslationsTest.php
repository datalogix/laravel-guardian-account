<?php

namespace Datalogix\GuardianAccount\Tests\Feature;

use Datalogix\GuardianAccount\Tests\TestCase;
use Illuminate\Support\Facades\File;

class PublishedTranslationsTest extends TestCase
{
    protected function tearDown(): void
    {
        File::deleteDirectory($this->app->langPath('vendor/guardian-account'));

        parent::tearDown();
    }

    public function test_the_bundled_translations_are_loaded(): void
    {
        $this->assertSame('E-mail atual: ana@example.com', __('Current e-mail: :email', ['email' => 'ana@example.com'], 'pt_BR'));
    }

    public function test_the_published_translations_win_over_the_bundled_ones(): void
    {
        File::ensureDirectoryExists($this->app->langPath('vendor/guardian-account'));
        File::put($this->app->langPath('vendor/guardian-account/pt_BR.json'), json_encode(['Delete account' => 'Apagar conta']));

        $this->assertSame('Apagar conta', __('Delete account', [], 'pt_BR'));
        $this->assertSame('E-mail atual: ana@example.com', __('Current e-mail: :email', ['email' => 'ana@example.com'], 'pt_BR'));
    }
}
