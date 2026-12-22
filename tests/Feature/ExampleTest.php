<?php

test('a kezdőlap a vezérlőpultra irányít', function () {
    $response = $this->get('/');

    $response->assertRedirect('/dashboard');
});
