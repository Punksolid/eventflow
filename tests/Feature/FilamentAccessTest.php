<?php

test('filament admin panel is accessible without authentication', function () {
    $this->get('/admin')->assertSuccessful();
});
