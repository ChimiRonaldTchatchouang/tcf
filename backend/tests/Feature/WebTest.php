<?php

use App\Support\Contact;
use Database\Seeders\DatabaseSeeder;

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

it('affiche l’accueil public : offre unique, vrais résultats anonymisés, assistant WhatsApp', function () {
    $this->seed(DatabaseSeeder::class);
    $this->get('/')->assertOk()
        ->assertSee(Contact::price(), false)
        ->assertSee('1 mois')
        ->assertSee('Résultat réel')
        ->assertSee('NCLC 10')
        ->assertSee('action="'.route('site.whatsapp').'"', false)
        ->assertDontSee('KERSTINE');
});

it('affiche les conseils avec le barème NCLC 7 lu en base, et la page contact', function () {
    $this->seed(DatabaseSeeder::class);
    $this->get('/conseils')->assertOk()->assertSee('458 à 502')->assertSee('Connecteurs logiques')->assertSee('Qu’est-ce que le NCLC 7 ?');
    $this->get('/contact')->assertOk()->assertSee('6 95 85 09 56')->assertSee('6 88 86 27 07')->assertSee('name="proof"', false);
    $this->get('/contact?sujet=question')->assertOk()->assertSee('value="question" checked', false);
});
