<?php

test('shows the public landing page to unauthenticated visitors', function () {
    $response = $this->get('/');

    $response->assertOk()
        ->assertSee(route('login'));
});
