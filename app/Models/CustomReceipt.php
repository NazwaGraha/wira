<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomReceipt extends Model
{
    use HasFactory;

    public const STATUS_VERIFIED = 'verified';

    public const STATUS_PENDING = 'pending';

    protected $fillable = [
        'receipt_number',
        'header_title',
        'document_title',
        'received_from',
        'institution_address',
        'receipt_date',
        'payment_method',
        'status',
        'items',
        'total_amount',
        'notes',
        'signer_label',
        'signer_name',
        'signer_subtitle',
        'created_by',
    ];

    protected $casts = [
        'receipt_date' => 'date',
        'items' => 'array',
        'total_amount' => 'decimal:2',
    ];

    /**
     * Generate nomor kwitansi otomatis berikutnya, misal: KWT-PMR-2026-001.
     */
    public static function generateNextReceiptNumber(): string
    {
        $year = date('Y');
        $prefix = "KWT-PMR-{$year}-";

        $latest = static::where('receipt_number', 'like', "{$prefix}%")
            ->orderByDesc('id')
            ->value('receipt_number');

        $nextSeq = 1;
        if ($latest && preg_match('/(\d+)$/', $latest, $m)) {
            $nextSeq = ((int) $m[1]) + 1;
        }

        $candidate = $prefix.str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT);
        while (static::where('receipt_number', $candidate)->exists()) {
            $nextSeq++;
            $candidate = $prefix.str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT);
        }

        return $candidate;
    }

    /**
     * Konversi angka ke teks terbilang bahasa Indonesia.
     */
    public static function toTerbilang(float|int $number): string
    {
        $val = (int) round(abs($number));
        if ($val === 0) {
            return 'Nol Rupiah';
        }

        return trim(self::terbilangWords($val)).' Rupiah';
    }

    private static function terbilangWords(int $n): string
    {
        $words = [
            '', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima',
            'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas',
        ];

        if ($n < 12) {
            return $words[$n];
        }
        if ($n < 20) {
            return self::terbilangWords($n - 10).' Belas';
        }
        if ($n < 100) {
            return trim(self::terbilangWords(intdiv($n, 10)).' Puluh '.self::terbilangWords($n % 10));
        }
        if ($n < 200) {
            return trim('Seratus '.self::terbilangWords($n - 100));
        }
        if ($n < 1000) {
            return trim(self::terbilangWords(intdiv($n, 100)).' Ratus '.self::terbilangWords($n % 100));
        }
        if ($n < 2000) {
            return trim('Seribu '.self::terbilangWords($n - 1000));
        }
        if ($n < 1000000) {
            return trim(self::terbilangWords(intdiv($n, 1000)).' Ribu '.self::terbilangWords($n % 1000));
        }
        if ($n < 1000000000) {
            return trim(self::terbilangWords(intdiv($n, 1000000)).' Juta '.self::terbilangWords($n % 1000000));
        }
        if ($n < 1000000000000) {
            return trim(self::terbilangWords(intdiv($n, 1000000000)).' Miliar '.self::terbilangWords($n % 1000000000));
        }

        return trim(self::terbilangWords(intdiv($n, 1000000000000)).' Triliun '.self::terbilangWords($n % 1000000000000));
    }

    public function getTerbilangAttribute(): string
    {
        return self::toTerbilang((float) $this->total_amount);
    }
}
