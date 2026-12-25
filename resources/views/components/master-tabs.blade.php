<nav class="tabs" aria-label="{{ __('Master Data') }}">
    @foreach (['suppliers' => __('Supplier'), 'employees' => __('Karyawan'), 'product-names' => __('Nama Barang'), 'categories' => __('Kategori Barang')] as $path => $label)
        <a href="{{ route("master.{$path}.index") }}" @if(request()->is("master/{$path}")) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
