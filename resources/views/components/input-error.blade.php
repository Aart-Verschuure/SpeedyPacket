@props(['for', 'bag' => 'default'])
{{-- De foutmelding van de validatie bij één veld. --}}
@error($for, $bag)
    <p {{ $attributes->merge(['class' => 'input-error']) }}>{{ $message }}</p>
@enderror
