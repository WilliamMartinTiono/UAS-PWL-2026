@props(['index', 'item'])
<tr data-row>
    <td><input class="input" name="items[{{ $index }}][name]" value="{{ $item['name'] ?? '' }}" list="products" aria-label="{{ __('Nama barang') }}" data-name required></td>
    <td><input class="input w-24" type="number" min="1" name="items[{{ $index }}][quantity]" value="{{ $item['quantity'] ?? 1 }}" aria-label="{{ __('Qty') }}" data-quantity required></td>
    <td><input class="input w-24" name="items[{{ $index }}][unit]" value="{{ $item['unit'] ?? 'pcs' }}" aria-label="{{ __('Satuan') }}" data-unit required></td>
    <td><input class="input w-40" type="number" min="0" name="items[{{ $index }}][price]" value="{{ $item['price'] ?? '' }}" aria-label="{{ __('Harga beli satuan') }}" data-price required></td>
    <td class="num" data-line-total></td>
    <td class="num"><button type="button" class="btn btn-small text-stop" data-remove-row>{{ __('Hapus') }}</button></td>
</tr>
