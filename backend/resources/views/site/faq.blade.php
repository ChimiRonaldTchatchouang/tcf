{{-- Accordéon de FAQ : <details> natif (clavier, lecteurs d'écran, sans JS). Le premier peut s'ouvrir d'office. --}}
<div class="flex flex-col gap-2">
    @foreach ($items as $item)
    <details class="group rounded-md bg-surface px-5 transition-colors duration-[200ms] hover:bg-accent-soft open:bg-accent-soft" @if (($openFirst ?? false) && $loop->first) open @endif>
        <summary class="flex min-h-16 items-center justify-between gap-4 py-4 text-headline text-ink">
            <span>{{ $item['q'] }}</span>
            <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-bg text-ink transition-colors duration-[200ms] group-open:bg-ink group-open:text-bg" aria-hidden="true">
                <x-icon name="plus" :size="20" class="transition-transform duration-[200ms] group-open:rotate-45" />
            </span>
        </summary>
        <p class="max-w-content pr-14 pb-5 text-body text-ink">{{ $item['a'] }}</p>
    </details>
    @endforeach
</div>
