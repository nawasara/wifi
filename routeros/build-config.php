<?php

/**
 * Menyusun perintah RouterOS untuk login WiFi lewat SSO warga (spike "router
 * menarik"). Keluarannya JSON untuk tools/mtapi.php --json.
 *
 *   php build-config.php <router> <berkas-token> <keluaran.json>
 *
 * <berkas-token> berisi token router saja (Vault `wifi-sso.router_token`).
 * Token tidak dicetak; ia hanya tertulis di <keluaran.json>, jadi hapus
 * berkas itu setelah diterapkan.
 */
if ($argc < 4) {
    fwrite(STDERR, "pakai: php build-config.php <router> <berkas-token> <keluaran.json>\n");
    exit(1);
}

[, $router, $tokenFile, $out] = $argv;
$token = trim((string) file_get_contents($tokenFile));

if (! preg_match('/^[a-z0-9-]{1,32}$/', $router) || ! preg_match('/^[A-Za-z0-9]{20,128}$/', $token)) {
    fwrite(STDERR, "router atau token tidak valid\n");
    exit(1);
}

$base = 'https://nawasara.ponorogo.go.id/nawasara-wifi/router';
$auth = "router={$router}&token={$token}";
$hdr = 'content-type: application/x-www-form-urlencoded';

// Tiap 5 detik: ambil izin login yang menunggu, jalankan. Setelah ada izin,
// laporan pemakaian langsung dikirim supaya halaman warga berubah menjadi
// "Tersambung" dalam hitungan detik, bukan menunggu penjadwal 1 menit.
$pull = <<<RSC
:do {
  :local r [/tool fetch url="{$base}/grants" http-method=post http-header-field="{$hdr}" http-data="{$auth}" output=user as-value check-certificate=no]
  :if ((\$r->"status") = "finished") do={
    :local s (\$r->"data")
    :if ([:len \$s] > 0) do={
      :local f [:parse \$s]
      :do { \$f } on-error={}
      :delay 2s
      /system script run nawasara-sso-usage
    }
  }
} on-error={}
RSC;

// Tiap menit: pemakaian per pengguna SSO (nama berawalan W-).
$usage = <<<RSC
:do {
  :local d ""
  :foreach a in=[/ip hotspot active find where user~"^W-"] do={
    :local u [/ip hotspot active get \$a user]
    :local bi [/ip hotspot active get \$a bytes-in]
    :local bo [/ip hotspot active get \$a bytes-out]
    :local up [/ip hotspot active get \$a uptime]
    :local m [/ip hotspot active get \$a mac-address]
    :set d (\$d . \$u . "|" . \$bi . "|" . \$bo . "|" . \$up . "|" . \$m . ";")
  }
  :if ([:len \$d] > 0) do={
    /tool fetch url="{$base}/usage" http-method=post http-header-field="{$hdr}" http-data=("{$auth}&data=" . \$d) output=none check-certificate=no
  }
} on-error={}
RSC;

$cmds = [
    ['/ip/hotspot/user/profile/add', ['name' => 'sso-citizen', 'shared-users' => '1', 'idle-timeout' => 'none',
        'keepalive-timeout' => '2m', 'add-mac-cookie' => 'yes', 'mac-cookie-timeout' => '1d', 'status-autorefresh' => '1m']],
    ['/system/script/add', ['name' => 'nawasara-sso-pull', 'source' => $pull, 'comment' => 'sso-spike']],
    ['/system/script/add', ['name' => 'nawasara-sso-usage', 'source' => $usage, 'comment' => 'sso-spike']],
    ['/system/scheduler/add', ['name' => 'nawasara-sso-pull', 'interval' => '5s', 'on-event' => 'nawasara-sso-pull', 'comment' => 'sso-spike']],
    ['/system/scheduler/add', ['name' => 'nawasara-sso-usage', 'interval' => '1m', 'on-event' => 'nawasara-sso-usage', 'comment' => 'sso-spike']],
];

file_put_contents($out, json_encode($cmds, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
fwrite(STDERR, count($cmds)." perintah ditulis ke {$out}\n");
