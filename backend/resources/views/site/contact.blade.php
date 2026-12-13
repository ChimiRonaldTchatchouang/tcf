@extends('site.layout', ['page' => 'contact'])
@section('title', __('site.meta.contact_title'))
@section('description', __('site.meta.contact_description'))
@php
    use App\Support\Contact;
    $c = 'site.contact.';
    $vars = ['price' => Contact::price(), 'period' => $period, 'om' => Contact::orangeMoney()];
    $kind = old('kind', $kind);
    $omName = config('cap7.offer.orange_money_name');
@endphp

@section('content')
<div class="mx-auto flex w-full max-w-admin flex-col gap-12 px-5 pt-6 md:px-8 lg:pt-10">
    {{-- Bandeau de titre avec photo --}}
    <header class="grid overflow-hidden rounded-lg bg-surface md:grid-cols-2">
        <div class="flex flex-col justify-center gap-3 p-6 md:p-10">
            <p class="inline-flex w-fit items-center gap-2 rounded-full bg-bg px-4 py-2 text-callout text-ink"><x-icon name="message-circle" :size="20" class="text-accent" />{{ __($c.'eyebrow') }}</p>
            <h1 class="text-display text-ink">{{ __($c.'title') }}</h1>
            <p class="text-body text-ink-muted">{{ __($c.'lead') }}</p>
        </div>
        <figure class="hidden aspect-4/3 md:block">
            <x-site.photo name="conseil" :alt="__($c.'photo')" sizes="(min-width: 768px) 50vw, 1px" eager />
        </figure>
    </header>

    @if ($sent)
    <div role="status" class="flex items-start gap-3 rounded-md bg-success-soft p-5">
        <x-icon name="circle-check" class="text-success" />
        <div class="flex flex-col gap-1">
            <p class="text-headline text-ink">{{ __($c.'sent.'.$sent.'_title') }}</p>
            <p class="text-body text-ink">{{ __($c.'sent.'.$sent) }}</p>
        </div>
    </div>
    @endif

    {{-- Canaux : trois cartes --}}
    <ul class="grid gap-4 md:grid-cols-3">
        <li><a href="{{ Contact::whatsappUrl() }}" rel="noopener" class="flex h-full flex-col gap-4 rounded-lg bg-surface p-5 hover:bg-line md:p-6">
            <span class="flex size-12 items-center justify-center rounded-full bg-success-soft text-success"><x-icon name="message-circle" /></span>
            <span class="flex flex-col gap-1"><span class="text-callout text-ink-muted">{{ __($c.'channels.whatsapp') }}</span><span class="text-title-2 text-ink tabular">{{ Contact::whatsapp() }}</span><span class="text-callout text-ink-muted">{{ __($c.'channels.whatsapp_text') }}</span></span>
        </a></li>
        <li><a href="{{ Contact::phoneHref() }}" class="flex h-full flex-col gap-4 rounded-lg bg-surface p-5 hover:bg-line md:p-6">
            <span class="flex size-12 items-center justify-center rounded-full bg-accent-soft text-accent"><x-icon name="phone" /></span>
            <span class="flex flex-col gap-1"><span class="text-callout text-ink-muted">{{ __($c.'channels.phone') }}</span><span class="text-title-2 text-ink tabular">{{ Contact::phone() }}</span><span class="text-callout text-ink-muted">{{ __($c.'channels.phone_text') }}</span></span>
        </a></li>
        <li><a href="mailto:{{ Contact::email() }}" class="flex h-full flex-col gap-4 rounded-lg bg-surface p-5 hover:bg-line md:p-6">
            <span class="flex size-12 items-center justify-center rounded-full bg-accent-soft text-accent"><x-icon name="mail" /></span>
            <span class="flex min-w-0 flex-col gap-1"><span class="text-callout text-ink-muted">{{ __($c.'channels.email') }}</span><span class="text-title-2 break-all text-ink">{{ Contact::email() }}</span><span class="text-callout text-ink-muted">{{ __($c.'channels.email_text') }}</span></span>
        </a></li>
    </ul>

    <div class="grid grid-cols-1 gap-10 lg:grid-cols-12 [&>*]:min-w-0">
        {{-- Paiement Orange Money --}}
        <section id="paiement" class="flex flex-col gap-5 self-start rounded-lg bg-surface p-5 md:p-8 lg:sticky lg:top-24 lg:col-span-5 lg:order-2" aria-labelledby="pay-title">
            <div class="flex flex-col gap-2">
                <p class="text-caption text-ink-muted">{{ __($c.'pay_aside') }}</p>
                <h2 id="pay-title" class="text-title-1 text-ink">{{ __($c.'pay_title') }}</h2>
                <p class="text-body text-ink-muted">{{ strtr(__($c.'pay_lead'), [':price' => $vars['price'], ':period' => $vars['period']]) }}</p>
            </div>
            <div class="flex flex-col gap-3 rounded-md bg-bg p-5">
                <div class="flex items-center justify-between gap-4">
                    <span class="text-callout text-ink-muted">{{ __($c.'om_label') }}</span>
                    <span class="text-title-2 text-ink tabular">{{ Contact::orangeMoney() }}</span>
                </div>
                @if ($omName)
                <p class="text-callout text-ink-muted">{{ __($c.'om_name', ['name' => $omName]) }}</p>
                @endif
                <div class="flex items-center justify-between gap-4 border-t border-line pt-3">
                    <span class="text-callout text-ink-muted">{{ __($c.'amount_label') }}</span>
                    <span class="text-title-2 text-ink tabular">{{ Contact::price() }}</span>
                </div>
            </div>
            <ol class="flex flex-col gap-4">
                @foreach (__($c.'pay_steps') as $i => $step)
                <li class="flex gap-4">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-bg text-headline text-ink tabular" aria-hidden="true">{{ $i + 1 }}</span>
                    <div class="flex flex-col gap-1">
                        <h3 class="text-headline text-ink">{{ $step['title'] }}</h3>
                        <p class="text-callout text-ink-muted">{{ strtr($step['text'], [':price' => $vars['price'], ':om' => $vars['om']]) }}</p>
                    </div>
                </li>
                @endforeach
            </ol>
            <x-site.button :href="Contact::whatsappUrl(__($c.'whatsapp_proof_text'))" variant="on-surface" icon="message-circle" rel="noopener">{{ __($c.'whatsapp_proof') }}</x-site.button>
        </section>

        {{-- Formulaire --}}
        <section class="flex flex-col gap-5 rounded-lg border border-line p-5 md:p-8 lg:col-span-7 lg:order-1" aria-labelledby="form-title">
            <h2 id="form-title" class="text-title-1 text-ink">{{ __($c.'form.title') }}</h2>

            @if ($errors->any() && ! $errors->has('need'))
            <div role="alert" class="flex items-start gap-3 rounded-md bg-danger-soft p-4 text-callout text-ink">
                <x-icon name="circle-exclamation-point" :size="20" class="text-danger" />
                <p>{{ __($c.'errors_title') }} {{ collect($errors->keys())->map(fn ($k) => __('site.contact.form.attributes.'.$k))->join(', ') }}.</p>
            </div>
            @endif

            <form method="post" action="{{ route('site.contact.send') }}" enctype="multipart/form-data" class="group/form flex flex-col gap-5" novalidate>
                @csrf
                <div class="hidden" aria-hidden="true"><label>Site <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

                <fieldset class="flex flex-col gap-2">
                    <legend class="mb-2 text-headline text-ink">{{ __($c.'form.kind_label') }}</legend>
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach (__($c.'form.kinds') as $value => $label)
                        <label class="flex min-h-12 items-center gap-3 rounded-sm border border-line px-4 py-2 text-body text-ink has-checked:border-accent has-checked:bg-accent-soft">
                            <input type="radio" name="kind" value="{{ $value }}" @checked($kind === $value) class="size-5 accent-accent" data-kind="{{ $value }}">
                            {{ $label }}
                        </label>
                        @endforeach
                    </div>
                </fieldset>

                <x-site.field name="name" :label="__($c.'form.name')" required autocomplete="name" />
                <div class="grid grid-cols-1 gap-5 md:grid-cols-2 [&>*]:min-w-0">
                    <x-site.field name="email" type="email" :label="__($c.'form.email')" :hint="__($c.'form.email_hint')" :required="$kind === 'payment'" autocomplete="email" inputmode="email" />
                    <x-site.field name="phone" type="tel" :label="__($c.'form.phone')" :hint="__($c.'form.phone_hint')" autocomplete="tel" inputmode="tel" />
                </div>

                {{-- Champs du paiement : masqués quand « Poser une question » est coché (CSS :has, sans JS). --}}
                <div class="flex flex-col gap-5 group-has-[[data-kind=question]:checked]/form:hidden">
                    <div class="grid grid-cols-1 gap-5 md:grid-cols-2 [&>*]:min-w-0">
                        <x-site.field name="payer_phone" type="tel" :label="__($c.'form.payer_phone')" required inputmode="tel" />
                        <x-site.field name="transaction_ref" :label="__($c.'form.transaction_ref')" :hint="__($c.'form.transaction_ref_hint')" />
                    </div>
                    <x-site.field name="proof" type="file" :label="__($c.'form.proof')" :hint="__($c.'form.proof_hint')" />
                </div>

                <x-site.field name="message" type="textarea" :label="__($c.'form.message')" :required="$kind === 'question'" />

                <p class="text-caption text-ink-muted">{{ __($c.'form.privacy') }}</p>
                <x-site.button type="submit" icon="send" class="sm:w-full">{{ __($c.'form.submit') }}</x-site.button>
            </form>
        </section>
    </div>

    {{-- FAQ du paiement : titre à gauche, accordéon à droite --}}
    <section class="grid gap-8 rounded-lg bg-surface p-5 md:p-10 lg:grid-cols-12" aria-labelledby="contact-faq-title">
        <div class="flex flex-col items-start gap-3 lg:col-span-4">
            <h2 id="contact-faq-title" class="text-title-1 text-ink">{{ __($c.'faq_title') }}</h2>
            <p class="text-body text-ink-muted">{{ __($c.'faq_lead') }}</p>
            <x-site.button :href="route('site.tips').'#faq'" variant="ghost" icon="arrow-right">{{ __('site.cta.tips') }}</x-site.button>
        </div>
        <div class="rounded-lg bg-bg px-5 md:px-8 lg:col-span-8">
            @include('site.faq', ['items' => $faq, 'openFirst' => true])
        </div>
    </section>
</div>
@endsection
