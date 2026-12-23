<?php

/*
| Mengisi token rahasia bersama antara Laravel dan gateway WhatsApp bila masih kosong.
| Dipanggil oleh `composer setup-demo` setelah kedua .env disalin dari .env.example.
| Nilai yang sudah diisi tidak pernah ditimpa, sehingga aman dijalankan berulang.
*/

$berkasApp = __DIR__ . '/../.env';
$berkasGateway = __DIR__ . '/../wa-gateway/.env';

foreach ([$berkasApp, $berkasGateway] as $berkas) {
    if (!is_file($berkas)) {
        fwrite(STDERR, "Lewati: {$berkas} belum ada.\n");
        exit(0);
    }
}

$baca = function (string $berkas, string $kunci): string {
    preg_match('/^' . $kunci . '=(.*)$/m', file_get_contents($berkas), $m);

    return trim($m[1] ?? '', " \t\r\"'");
};

$tulis = function (string $berkas, string $kunci, string $nilai): void {
    $isi = file_get_contents($berkas);
    $isi = preg_match('/^' . $kunci . '=/m', $isi)
        ? preg_replace('/^' . $kunci . '=.*$/m', $kunci . '=' . $nilai, $isi)
        : rtrim($isi, "\r\n") . PHP_EOL . $kunci . '=' . $nilai . PHP_EOL;
    file_put_contents($berkas, $isi);
};

$tokenApp = $baca($berkasApp, 'WHATSAPP_WEBHOOK_TOKEN');
$tokenGateway = $baca($berkasGateway, 'GATEWAY_TOKEN');

if ($tokenApp !== '' && $tokenGateway !== '') {
    echo $tokenApp === $tokenGateway
        ? "Token gateway sudah terisi.\n"
        : "Peringatan: WHATSAPP_WEBHOOK_TOKEN dan GATEWAY_TOKEN berbeda. Samakan secara manual.\n";
    exit(0);
}

$token = $tokenApp ?: ($tokenGateway ?: bin2hex(random_bytes(24)));
$tulis($berkasApp, 'WHATSAPP_WEBHOOK_TOKEN', $token);
$tulis($berkasGateway, 'GATEWAY_TOKEN', $token);
echo "Token gateway dibuat dan disamakan di .env dan wa-gateway/.env.\n";
