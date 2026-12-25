@props(['user'])
@if ($user->photo)
    <img src="{{ \App\Services\UploadService::url($user->photo) }}" alt="{{ __('Foto :name', ['name' => $user->name]) }}" {{ $attributes->merge(['class' => 'rounded-lg object-cover']) }}>
@else
    <span {{ $attributes->merge(['class' => 'bg-tag text-rack font-sign grid place-items-center rounded-lg font-semibold']) }} aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
@endif
