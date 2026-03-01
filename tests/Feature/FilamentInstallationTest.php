<?php

test('filament admin login route is not exposed when panel auth is disabled', function () {
    $this->get('/admin/login')->assertNotFound();
});
