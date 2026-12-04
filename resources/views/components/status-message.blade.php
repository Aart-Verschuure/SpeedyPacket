@props(['status' => null])
@if ($status)
    <div class="mb-4 text-center text-sm font-medium text-green-600">{{ $status }}</div>
@endif
