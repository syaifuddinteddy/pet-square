<?php

test('the application redirects to the panel', function () {
    $response = $this->get('/');

    $response->assertRedirect('/pet-square');
});
