<?php

namespace App\Services\Pengiriman;

use Carbon\CarbonInterface;

/** Hasil pemeriksaan anti-ban untuk satu pesan keluar. */
final class KeputusanKirim
{
    public const KIRIM = 'Kirim';
    public const TUNDA = 'Ditunda';
    public const TAHAN = 'Ditahan';

    public function __construct(
        public readonly string $keputusan,
        public readonly ?string $alasan = null,
        public readonly ?CarbonInterface $tundaHingga = null,
        public readonly int $skorRisiko = 0,
    ) {
    }

    public static function kirim(int $skorRisiko = 0): self
    {
        return new self(self::KIRIM, null, null, $skorRisiko);
    }

    public function boleh(): bool
    {
        return $this->keputusan === self::KIRIM;
    }
}
