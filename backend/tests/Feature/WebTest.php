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

it('illustre le site avec les photos optimisées et des accordéons, crédit compris', function () {
    $this->seed(DatabaseSeeder::class);
    $home = $this->get('/')->assertOk()
        ->assertSee('/images/site/etudiants-640.webp', false)
        ->assertSee('fetchpriority="high"', false)
        ->assertSee('<details', false)
        ->assertSee('Photos d’illustration : les personnes photographiées');
    // Les photos de banque d'images ne doivent jamais illustrer les vrais résultats.
    $results = str($home->getContent())->between('id="results-title"', 'id="offre"');
    expect((string) $results)->not->toContain('/images/site/');

    $this->get('/conseils')->assertOk()->assertSee('<details id="format"', false)->assertSee('<details id="connectors"', false);
    $this->get('/contact')->assertOk()->assertSee('Questions fréquentes')->assertSee('Comment payer ?');

    foreach (['etudiants-640', 'conseil-640', 'sourire-640', 'candidate-480', 'ensemble-480'] as $file) {
        expect(public_path("images/site/{$file}.webp"))->toBeFile();
        expect(public_path("images/site/{$file}.jpg"))->toBeFile();
    }
});

it('affiche la navigation flottante, le grand bloc du pied de page et des effets qui respectent prefers-reduced-motion', function () {
    $this->seed(DatabaseSeeder::class);
    $page = $this->get('/contact')->assertOk()
        ->assertSee('rounded-full bg-ink', false)
        ->assertSee('Une question avant de commencer ?')
        ->assertSee('<input type="hidden" name="need" value="question">', false)
        ->assertSee("matchMedia('(prefers-reduced-motion: reduce)')", false)
        ->assertSee('data-parallax', false);
    // Deux formulaires vers l'assistant WhatsApp : la bulle flottante et le bloc du pied de page.
    expect(substr_count($page->getContent(), 'action="'.route('site.whatsapp').'"'))->toBe(2);

    $this->post(route('site.whatsapp'), ['name' => 'Awa', 'phone' => '690000000', 'need' => 'question'])
        ->assertRedirectContains('wa.me/237688862707');
});

it('colore les cartes avec les tons de la charte et propose un thème nuit manuel, clair par défaut', function () {
    $this->seed(DatabaseSeeder::class);
    $this->get('/')->assertOk()
        ->assertSee('bg-skill-co-soft', false)
        ->assertSee('hover:bg-skill-co-deep', false)
        ->assertSee('780')
        ->assertSee('data-theme-toggle', false)
        ->assertSee("localStorage.getItem('cap7.theme') === 'dark'", false)
        ->assertDontSee('prefers-color-scheme', false);
    $this->get('/contact')->assertOk()->assertSee('bg-skill-eo-soft', false);
    $this->get('/conseils')->assertOk()->assertSee('bg-sun-soft', false);
});
