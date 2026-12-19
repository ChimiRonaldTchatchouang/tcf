{{-- Assistant WhatsApp : note le contact puis ouvre WhatsApp avec un message prérempli. Sans JavaScript. --}}
@php($waErrors = $errors->hasAny(['need']) || old('need'))
<details class="group fixed right-4 bottom-[max(env(safe-area-inset-bottom),16px)] z-40 flex flex-col items-end" @if ($waErrors) open @endif>
    <summary class="ml-auto flex min-h-14 items-center gap-2 rounded-full bg-ink px-5 text-headline text-bg shadow-float"
             aria-label="{{ __('site.whatsapp.open') }}">
        <x-icon name="message-circle" class="group-open:hidden" />
        <x-icon name="x" class="hidden group-open:block" />
        <span class="group-open:hidden">WhatsApp</span>
    </summary>
    <div role="dialog" aria-labelledby="wa-title"
         class="absolute right-0 bottom-full mb-3 flex w-[calc(100vw-2rem)] max-w-sm flex-col gap-4 rounded-lg bg-bg p-5 shadow-float">
        <div class="flex flex-col gap-1">
            <h2 id="wa-title" class="text-title-2 text-ink">{{ __('site.whatsapp.title') }}</h2>
            <p class="text-callout text-ink-muted">{{ __('site.whatsapp.lead') }}</p>
        </div>
        <form method="post" action="{{ route('site.whatsapp') }}" target="_blank" class="flex flex-col gap-3">
            @csrf
            <div class="hidden" aria-hidden="true"><label>Site <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
            <label class="flex flex-col gap-1">
                <span class="text-headline text-ink">{{ __('site.whatsapp.name') }}</span>
                <input name="name" required maxlength="120" autocomplete="given-name" class="min-h-12 rounded-sm border border-line bg-bg px-4 text-body text-ink">
            </label>
            <label class="flex flex-col gap-1">
                <span class="text-headline text-ink">{{ __('site.whatsapp.phone') }}</span>
                <input name="phone" type="tel" required maxlength="32" inputmode="tel" autocomplete="tel" class="min-h-12 rounded-sm border border-line bg-bg px-4 text-body text-ink tabular">
            </label>
            <fieldset class="flex flex-col gap-2">
                <legend class="mb-1 text-headline text-ink">{{ __('site.whatsapp.need') }}</legend>
                @foreach (__('site.whatsapp.needs') as $value => $label)
                <label class="flex min-h-12 items-center gap-3 rounded-sm border border-line px-4 text-body text-ink has-checked:border-accent has-checked:bg-accent-soft">
                    <input type="radio" name="need" value="{{ $value }}" required @checked($loop->first) class="size-5 accent-accent">
                    {{ $label }}
                </label>
                @endforeach
            </fieldset>
            <button type="submit" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-sm bg-ink px-5 text-headline text-bg active:opacity-70">
                {{ __('site.whatsapp.submit') }}<x-icon name="arrow-right" :size="20" />
            </button>
        </form>
    </div>
</details>
