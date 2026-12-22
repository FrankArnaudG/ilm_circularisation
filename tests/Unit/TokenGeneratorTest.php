<?php

use App\Services\Campaign\TokenGenerator;

it('génère un token d\'au moins 32 octets (64 caractères hexadécimaux)', function () {
    $token = TokenGenerator::generate();

    expect(mb_strlen($token->plain))->toBeGreaterThanOrEqual(64)
        ->and($token->plain)->toMatch('/^[0-9a-f]+$/');
});

it('le hash correspond au sha256 du token en clair', function () {
    $token = TokenGenerator::generate();

    expect($token->hash)->toBe(hash('sha256', $token->plain));
});

it('génère des tokens différents à chaque appel', function () {
    $first = TokenGenerator::generate();
    $second = TokenGenerator::generate();

    expect($first->plain)->not->toBe($second->plain)
        ->and($first->hash)->not->toBe($second->hash);
});

it('hash() reproduit le même hash que generate() pour un même token', function () {
    $token = TokenGenerator::generate();

    expect(TokenGenerator::hash($token->plain))->toBe($token->hash);
});
