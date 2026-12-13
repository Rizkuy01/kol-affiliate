<?php

test('registrasi publik tidak tersedia', function () {
    $this->get('/register')->assertNotFound();
    $this->post('/register', ['name' => 'X', 'email' => 'x@kol.test', 'password' => 'Password123'])->assertNotFound();
});

test('verifikasi email tidak tersedia', function () {
    $this->get('/verify-email')->assertNotFound();
});
