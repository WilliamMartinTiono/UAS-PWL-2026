<x-layouts.app :title="__('Master Data')">
    @if (auth()->user()->canAccess('master', 'create'))<x-slot:actions><button class="btn btn-main" data-open="create">{{ __('Tambah supplier') }}</button></x-slot:actions>
    @endif
    <x-master-tabs />
    <form class="flex items-end gap-3"><x-search :placeholder="__('Nama atau kode')" /><button class="btn">{{ __('Cari') }}</button></form>
    <section class="panel overflow-x-auto">
        <table class="table">
            <thead><tr><th>{{ __('Kode') }}</th><th>{{ __('Nama') }}</th><th>{{ __('Tanggal') }}</th><th>{{ __('Alamat') }}</th><th>{{ __('No. HP') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($suppliers as $supplier)
                <tr><td>{{ $supplier->code }}</td><td class="font-semibold">{{ $supplier->name }}</td><td class="whitespace-nowrap">{{ $supplier->registered_at->translatedFormat('j M Y') }}</td><td>{{ $supplier->address }}</td><td class="whitespace-nowrap">{{ $supplier->phone }}</td>
                    <td class="num">
                        @if (auth()->user()->canAccess('master', 'update'))<button class="btn btn-small" data-open="edit" data-action="{{ route('master.suppliers.update', $supplier) }}" data-values="{{ json_encode([...$supplier->only('code', 'name', 'address', 'phone'), 'registered_at' => $supplier->registered_at->format('Y-m-d')]) }}">{{ __('Edit') }}</button>@endif
                        @if (auth()->user()->canAccess('master', 'delete'))<x-delete :action="route('master.suppliers.destroy', $supplier)" :confirm="__('Hapus :name?', ['name' => $supplier->name])" />@endif
                    </td></tr>
            @empty
                <tr><td colspan="6"><x-empty>{{ __('Belum ada supplier.') }}</x-empty></td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
    {{ $suppliers->links() }}
    @foreach (['create' => ['post', __('Tambah supplier'), route('master.suppliers.store')], 'edit' => ['put', __('Edit supplier'), '#']] as $id => [$method, $heading, $url])
        <x-modal :id="$id" :title="$heading" :method="$method" :action="$url">
            <x-field :label="__('Kode')" name="code" required />
            <x-field :label="__('Nama')" name="name" required />
            <x-field :label="__('Tanggal')" name="registered_at" type="date" :value="today()->format('Y-m-d')" required />
            <x-field :label="__('Alamat')" name="address" type="textarea" />
            <x-field :label="__('No. HP')" name="phone" type="tel" />
        </x-modal>
    @endforeach
</x-layouts.app>
