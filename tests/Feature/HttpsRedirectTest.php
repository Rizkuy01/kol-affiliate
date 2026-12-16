<?php

it('mengalihkan HTTP ke HTTPS di server ber-HTTPS (NFR-SEC-01)', function () {
    config(['app.url' => 'https://kol.example.com']);
    app()['env'] = 'staging';

    $this->get('http://kol.example.com/login')->assertRedirect('https://kol.example.com/login')->assertStatus(301);
});

it('tidak mengalihkan permintaan yang sudah HTTPS lewat proxy', function () {
    config(['app.url' => 'https://kol.example.com']);
    app()['env'] = 'staging';

    $this->get('http://kol.example.com/login', ['X-Forwarded-Proto' => 'https'])->assertOk();
});

it('tidak mengalihkan di lokal', function () {
    config(['app.url' => 'http://localhost']);

    $this->get('http://localhost/login')->assertOk();
});
