@props(['action', 'confirm', 'label' => null, 'method' => 'delete'])
<form method="post" action="{{ $action }}" data-confirm="{{ $confirm }}" class="inline">
    @csrf
    @method($method)
    <button {{ $attributes->merge(['class' => 'btn btn-small text-stop']) }}>{{ $label ?? __('Hapus') }}</button>
</form>
