<?php

it('redirige un invité vers la connexion', function () {
    $response = $this->get('/');

    $response->assertRedirect(route('login'));
});
