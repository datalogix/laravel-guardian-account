<?php

namespace Datalogix\GuardianAccount\Tests\Feature\Framework\Inertia;

test('the lines of the pages are sent in the language of the request', function () {
    app()->setLocale('pt_BR');

    $translations = $this->inertiaGet('/login')->json('props.translations');

    expect($translations['Log in'])->toBe('Entrar');
    expect($translations['Current e-mail: :email'])->toBe('E-mail atual: :email');
    expect($translations['Change e-mail'])->toBe('Alterar e-mail');
});
