<x-layouts.app :title="__('Master Data')">
    @if (auth()->user()->canAccess('master', 'create'))<x-slot:actions><button class="btn btn-main" data-open="create">{{ __('Tambah kategori') }}</button></x-slot:actions>
    @endif
    <x-master-tabs />
    <form class="flex items-end gap-3"><x-search :placeholder="__('Nama atau kode')" /><button class="btn">{{ __('Cari') }}</button></form>
    <section class="panel overflow-x-auto">
        <table class="table">
            <thead><tr><th>{{ __('Kode') }}</th><th>{{ __('Nama') }}</th><th class="num">{{ __('Jumlah barang') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($categories as $category)
                <tr><td>{{ $category->code }}</td><td class="font-semibold">{{ $category->name }}</td><td class="num">{{ $category->products_count }}</td>
                    <td class="num">
                        @if (auth()->user()->canAccess('master', 'update'))<button class="btn btn-small" data-open="edit" data-action="{{ route('master.categories.update', $category) }}" data-values="{{ json_encode($category->only('code', 'name')) }}">{{ __('Edit') }}</button>@endif
                        @if (auth()->user()->canAccess('master', 'delete'))<x-delete :action="route('master.categories.destroy', $category)" :confirm="__('Hapus :name?', ['name' => $category->name])" />@endif
                    </td></tr>
            @empty
                <tr><td colspan="4"><x-empty>{{ __('Belum ada kategori.') }}</x-empty></td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
    {{ $categories->links() }}
    @foreach (['create' => ['post', __('Tambah kategori'), route('master.categories.store')], 'edit' => ['put', __('Edit kategori'), '#']] as $id => [$method, $heading, $url])
        <x-modal :id="$id" :title="$heading" :method="$method" :action="$url">
            <x-field :label="__('Kode')" name="code" required />
            <x-field :label="__('Nama')" name="name" required />
        </x-modal>
    @endforeach
</x-layouts.app>
