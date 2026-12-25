<x-layouts.app :title="__('Master Data')">
    @if (auth()->user()->canAccess('master', 'create'))<x-slot:actions><button class="btn btn-main" data-open="create">{{ __('Tambah nama barang') }}</button></x-slot:actions>
    @endif
    <x-master-tabs />
    <p class="text-steel">{{ __('Daftar ini sama dengan barang di Manajemen Gudang. Harga dan stok diatur di sana.') }}</p>
    <form class="flex items-end gap-3"><x-search :placeholder="__('Nama atau kode')" /><button class="btn">{{ __('Cari') }}</button></form>
    <section class="panel overflow-x-auto">
        <table class="table">
            <thead><tr><th>{{ __('Kode') }}</th><th>{{ __('Nama') }}</th><th>{{ __('Kategori') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($products as $product)
                <tr><td>{{ $product->code }}</td><td class="font-semibold">{{ $product->name }}</td><td>{{ $product->category?->name ?? '-' }}</td>
                    <td class="num">
                        @if (auth()->user()->canAccess('master', 'update'))<button class="btn btn-small" data-open="edit" data-action="{{ route('master.product-names.update', $product) }}" data-values="{{ json_encode($product->only('code', 'name', 'category_id')) }}">{{ __('Edit') }}</button>@endif
                        @if (auth()->user()->canAccess('master', 'delete'))<x-delete :action="route('master.product-names.destroy', $product)" :confirm="__('Hapus :name?', ['name' => $product->name])" />@endif
                    </td></tr>
            @empty
                <tr><td colspan="4"><x-empty>{{ __('Belum ada barang.') }}</x-empty></td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
    {{ $products->links() }}
    <x-modal id="create" :title="__('Tambah nama barang')" :action="route('master.product-names.store')">
        <x-field :label="__('Kode')" name="code" :value="$nextCode" required />
        <x-field :label="__('Nama')" name="name" required />
        <x-field :label="__('Kategori')" name="category_id" type="select"><option value="">{{ __('Tanpa kategori') }}</option>@foreach ($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</x-field>
    </x-modal>
    <x-modal id="edit" :title="__('Edit nama barang')" method="put">
        <x-field :label="__('Kode')" name="code" required />
        <x-field :label="__('Nama')" name="name" required />
        <x-field :label="__('Kategori')" name="category_id" type="select"><option value="">{{ __('Tanpa kategori') }}</option>@foreach ($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</x-field>
    </x-modal>
</x-layouts.app>
