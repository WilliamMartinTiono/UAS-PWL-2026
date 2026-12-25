<?php

namespace App\Support;

use App\Models\Sale;

/**
 * Plain-text receipt for sharing and for 58 mm (32 columns) or 80 mm (48 columns) thermal printers.
 */
class ReceiptText
{
    /**
     * @param  array<string, string|null>  $settings
     */
    public static function make(Sale $sale, array $settings): string
    {
        $width = (int) $settings['printer_width'];
        $rule = str_repeat('-', $width);
        $row = function (string $label, string $value) use ($width): string {
            $space = max(1, $width - mb_strlen($label) - mb_strlen($value));

            return $label.str_repeat(' ', $space).$value;
        };
        $lines = [];

        foreach (['company_name', 'company_address', 'company_phone'] as $key) {
            foreach (explode("\n", wordwrap((string) $settings[$key], $width, "\n", true)) as $line) {
                if (trim($line) !== '') {
                    $lines[] = str_repeat(' ', max(0, intdiv($width - mb_strlen(trim($line)), 2))).trim($line);
                }
            }
        }

        array_push($lines, $rule, $sale->number, $sale->created_at->format('d/m/Y H:i'), __('Kasir').': '.$sale->cashier_name, $rule);

        foreach ($sale->items as $item) {
            $lines[] = mb_strimwidth($item->name, 0, $width);
            $lines[] = $row('  '.$item->quantity.' x '.Rupiah::format($item->price), Rupiah::format($item->total));
        }

        $lines[] = $rule;
        $lines[] = $row(__('Subtotal'), Rupiah::format($sale->subtotal));

        if ($sale->discount > 0) {
            $lines[] = $row(__('Diskon'), '-'.Rupiah::format($sale->discount));
        }

        $lines[] = $row(__('Pajak').' '.(float) $sale->tax_rate.'%', Rupiah::format($sale->tax));
        $lines[] = $row(__('Total'), Rupiah::format($sale->total));
        $lines[] = $row(__(Sale::METHODS[$sale->payment_method]), Rupiah::format($sale->paid));
        $lines[] = $row(__('Kembali'), Rupiah::format($sale->change));

        return implode("\n", $lines);
    }
}
