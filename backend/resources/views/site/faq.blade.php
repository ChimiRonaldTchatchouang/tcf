<div class="flex flex-col divide-y divide-line rounded-md bg-bg">
    @foreach ($items as $item)
    <details class="group">
        <summary class="flex min-h-14 items-center justify-between gap-4 px-5 py-3 text-headline text-ink">
            <span>{{ $item['q'] }}</span>
            <x-icon name="chevron-down" :size="20" class="text-ink-muted transition-transform duration-[200ms] group-open:rotate-180" />
        </summary>
        <p class="px-5 pb-5 text-body text-ink-muted">{{ $item['a'] }}</p>
    </details>
    @endforeach
</div>
