@props(['for'])
{{-- De foutmelding van de validatie bij één veld. --}}
@error($for)
    <p {{ $attributes->merge(['class' => 'input-error']) }}>{{ $message }}</p>
@enderror
