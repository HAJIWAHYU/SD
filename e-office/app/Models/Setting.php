<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'label',
        'description',
    ];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $setting = static::where('key', $key)->first();

        return $setting ? $setting->value : $default;
    }

    public static function setValue(string $key, mixed $value, ?string $label = null, ?string $description = null): static
    {
        $attributes = ['value' => is_bool($value) ? ($value ? '1' : '0') : $value];

        if ($label !== null) {
            $attributes['label'] = $label;
        }

        if ($description !== null) {
            $attributes['description'] = $description;
        }

        return static::updateOrCreate(['key' => $key], $attributes);
    }

    public static function getBool(string $key, bool $default = false): bool
    {
        $value = static::getValue($key);

        if ($value === null) {
            return $default;
        }

        return in_array(strtolower((string) $value), ['1', 'true', 'yes', 'on'], true);
    }

    public static function formatNomorSuratKeluar(string $kodeArsip, int $noUrut, ?Carbon $tanggal = null, ?string $template = null): string
    {
        $tanggal = $tanggal ?? now();
        $template = $template ?? static::getValue('format_nomor_surat_keluar', '{kode_arsip}/{no_urut}/DKP/{tahun}');

        $romanMonths = [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV',
            5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII',
            9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
        ];

        $replacements = [
            '{kode_arsip}' => $kodeArsip,
            '{no_urut}' => (string) $noUrut,
            '{no_urut_3}' => str_pad((string) $noUrut, 3, '0', STR_PAD_LEFT),
            '{no_urut_4}' => str_pad((string) $noUrut, 4, '0', STR_PAD_LEFT),
            '{bulan}' => $tanggal->format('m'),
            '{bulan_romawi}' => $romanMonths[(int) $tanggal->format('n')],
            '{tahun}' => $tanggal->format('Y'),
        ];

        return strtr($template, $replacements);
    }
}
