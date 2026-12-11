<?php

it('affiche la page d’accueil publique', function () {
    $this->get('/')->assertOk()->assertSee('NCLC 7');
});

it('sert l’application compilée sous /app', function () {
    $dir = public_path('app');
    $created = ! is_dir($dir);
    if ($created) {
        mkdir($dir);
    }
    $index = $dir.'/index.html';
    $existing = is_file($index) ? file_get_contents($index) : null;
    file_put_contents($index, '<!doctype html><div id="root"></div>');

    try {
        $this->get('/app/diagnostic/resultat')
            ->assertOk()
            ->assertHeader('Cache-Control', 'must-revalidate, no-cache, private')
            ->assertSee('id="root"', false);
    } finally {
        $existing === null ? unlink($index) : file_put_contents($index, $existing);
        if ($created) {
            rmdir($dir);
        }
    }
});
