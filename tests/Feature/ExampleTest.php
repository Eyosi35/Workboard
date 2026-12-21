<?php

test('unauthenticated users cannot access the user endpoint', function () {
    $this->getJson('/api/user')
        ->assertUnauthorized();
});