<?php

test('the application login returns a successful response', function () {
    $response = $this->get('/connexion');

    $response->assertSuccessful();
});
