@props(['name', 'label', 'type' => 'text', 'hint' => null, 'required' => false, 'autocomplete' => null, 'inputmode' => null])
@php($error = $errors->first($name))
<div class="flex flex-col gap-1">
    <label for="f-{{ $name }}" class="text-headline text-ink">{{ $label }}@unless ($required) <span class="text-callout font-normal text-ink-muted">({{ __('site.contact.form.optional') }})</span>@endunless</label>
    @if ($type === 'textarea')
    <textarea id="f-{{ $name }}" name="{{ $name }}" rows="4" @if ($required) required @endif @if ($hint || $error) aria-describedby="f-{{ $name }}-hint" @endif @if ($error) aria-invalid="true" @endif
        class="min-h-28 rounded-sm border bg-bg px-4 py-3 text-body text-ink {{ $error ? 'border-danger' : 'border-line' }}">{{ old($name) }}</textarea>
    @elseif ($type === 'file')
    <input id="f-{{ $name }}" name="{{ $name }}" type="file" accept="image/jpeg,image/png,image/webp,application/pdf" @if ($hint || $error) aria-describedby="f-{{ $name }}-hint" @endif
        class="min-h-12 w-full min-w-0 rounded-sm border border-dashed bg-bg px-4 py-3 text-callout text-ink-muted file:mr-3 file:min-h-10 file:rounded-sm file:border-0 file:bg-surface file:px-4 file:text-headline file:text-ink {{ $error ? 'border-danger' : 'border-line' }}">
    @else
    <input id="f-{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name) }}" @if ($required) required @endif @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif @if ($inputmode) inputmode="{{ $inputmode }}" @endif @if ($hint || $error) aria-describedby="f-{{ $name }}-hint" @endif @if ($error) aria-invalid="true" @endif
        class="min-h-12 rounded-sm border bg-bg px-4 text-body text-ink {{ $error ? 'border-danger' : 'border-line' }}">
    @endif
    @if ($error)
    <p id="f-{{ $name }}-hint" class="flex items-center gap-1 text-callout text-danger"><x-icon name="circle-exclamation-point" :size="20" />{{ $error }}</p>
    @elseif ($hint)
    <p id="f-{{ $name }}-hint" class="text-callout text-ink-muted">{{ $hint }}</p>
    @endif
</div>
