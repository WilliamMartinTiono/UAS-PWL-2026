@props(['id', 'title', 'action' => '#', 'method' => 'post', 'submit' => null])
<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-title">
    <form method="post" action="{{ $action }}" enctype="multipart/form-data" class="grid gap-4 p-6">
        @csrf
        @if ($method !== 'post') @method($method) @endif
        <input type="hidden" name="_dialog" value="{{ $id }}">
        <input type="hidden" name="_action" value="{{ $action }}">
        <h2 id="{{ $id }}-title" class="text-xl font-semibold">{{ $title }}</h2>
        {{ $slot }}
        <div class="flex justify-end gap-2">
            <button type="button" class="btn" data-close>{{ __('Batal') }}</button>
            <button class="btn btn-main">{{ $submit ?? __('Simpan') }}</button>
        </div>
    </form>
</dialog>
