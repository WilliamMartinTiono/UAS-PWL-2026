@if (session('success'))
    <p class="no-print text-go flex gap-2.5 rounded-xl bg-green-100/70 px-4 py-3 font-semibold" role="status"><x-icon name="check" class="mt-0.5" />{{ session('success') }}</p>
@endif
@if ($errors->any())
    <div class="no-print text-stop flex gap-2.5 rounded-xl bg-red-100/70 px-4 py-3" role="alert">
        <x-icon name="alert" class="mt-0.5" />
        <ul class="grid gap-1">@foreach (array_unique($errors->all()) as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif
