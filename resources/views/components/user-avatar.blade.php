@props(['user' => null, 'size' => 'h-10 w-10', 'textSize' => 'text-sm'])

@php
    $user = $user ?? auth()->user();
    $initial = $user ? mb_strtoupper(mb_substr(trim($user->name), 0, 1)) : '?';
@endphp

<span {{ $attributes->class([$size, 'inline-flex shrink-0 items-center justify-center overflow-hidden rounded-full bg-[color:var(--color-info-surface)] font-bold text-[color:var(--color-primary)]']) }} role="img" aria-label="Foto profil {{ $user?->name ?? 'pengguna' }}">
    @if ($user?->profile_photo_path)
        <img src="{{ asset('storage/'.$user->profile_photo_path) }}" alt="" class="h-full w-full object-cover">
    @else
        <span class="{{ $textSize }}" aria-hidden="true">{{ $initial }}</span>
    @endif
</span>
