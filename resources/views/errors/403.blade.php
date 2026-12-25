<x-layouts.guest :title="__('Akses ditolak')" :intro="__('Kamu belum punya hak akses untuk halaman ini. Minta admin untuk memberikannya.')">
    <a href="{{ url('/') }}" class="btn btn-main">{{ __('Ke beranda') }}</a>
</x-layouts.guest>
