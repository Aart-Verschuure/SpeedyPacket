@props(['title', 'description' => null, 'small' => false])
<header class="{{ $small ? '' : 'mb-8 space-y-0.5' }}">
    <h2 class="{{ $small ? 'mb-0.5 text-base font-medium' : 'text-xl font-semibold tracking-tight' }}">{{ $title }}</h2>
    @if ($description)
        <p class="text-sm text-muted-foreground">{{ $description }}</p>
    @endif
</header>
