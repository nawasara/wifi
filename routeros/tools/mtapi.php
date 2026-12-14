<?php
// Klien API RouterOS minimal (v6.43+, login polos, port 8728).
//
// Kredensial dari env: MT_HOST, MT_USER, MT_PASS. Tidak ada kredensial di
// berkas ini; jangan menambahkannya.
//
//   php mtapi.php /ip/hotspot/print /system/scheduler/print      (hanya baca)
//   MT_WRITE=1 php mtapi.php "/ip/hotspot/set =.id=*1 =address-pool=none"
//   MT_WRITE=1 php mtapi.php --json perintah.json                (dari build-config.php)
//
// Di Git Bash, set MSYS_NO_PATHCONV=1 supaya "/ip/..." tidak diubah jadi path Windows.
$cfg = ['host' => getenv('MT_HOST'), 'user' => getenv('MT_USER'), 'pass' => getenv('MT_PASS')];
if (! $cfg['host'] || ! $cfg['user'] || $cfg['pass'] === false) {
    die("set MT_HOST, MT_USER, MT_PASS\n");
}
$s = @fsockopen($cfg['host'], 8728, $en, $es, 8) or die("connect gagal: $es\n");
stream_set_timeout($s, 15);

function wlen($n) {
    if ($n < 0x80) return chr($n);
    if ($n < 0x4000) return pack('n', $n | 0x8000);
    if ($n < 0x200000) return substr(pack('N', $n | 0xC00000), 1);
    return pack('N', $n | 0xE0000000);
}
function rlen($s) {
    $c = ord(fread($s, 1));
    if (($c & 0x80) == 0) return $c;
    if (($c & 0xC0) == 0x80) return (($c & 0x3F) << 8) + ord(fread($s, 1));
    if (($c & 0xE0) == 0xC0) return (($c & 0x1F) << 16) + (ord(fread($s, 1)) << 8) + ord(fread($s, 1));
    $b = fread($s, 3);
    return (($c & 0x0F) << 24) + (ord($b[0]) << 16) + (ord($b[1]) << 8) + ord($b[2]);
}
function send($s, array $words) {
    foreach ($words as $w) fwrite($s, wlen(strlen($w)) . $w);
    fwrite($s, chr(0));
}
function recv($s) {
    $out = []; $cur = null;
    while (true) {
        $len = rlen($s);
        if ($len === 0) {
            if ($cur !== null) { $out[] = $cur; if ($cur['_'] === '!done' || $cur['_'] === '!fatal') return $out; }
            $cur = null; continue;
        }
        $w = '';
        while (strlen($w) < $len) { $chunk = fread($s, $len - strlen($w)); if ($chunk === '' || $chunk === false) return $out; $w .= $chunk; }
        if ($cur === null) { $cur = ['_' => $w]; continue; }
        if (preg_match('/^=([^=]+)=(.*)$/s', $w, $m)) $cur[$m[1]] = $m[2];
        else $cur[] = $w;
    }
}

send($s, ['/login', '=name=' . $cfg['user'], '=password=' . $cfg['pass']]);
$r = recv($s);
if (($r[0]['_'] ?? '') !== '!done') die("login gagal: " . json_encode($r) . "\n");

$hide = '/(secret|password|passphrase|key|psk)/i';

// Mode JSON: php mtapi.php --json file.json, isi [["/path/cmd", {"key": "nilai"}], ...]
// untuk nilai yang memuat spasi/kutip (sumber skrip). Butuh MT_WRITE=1.
if (($argv[1] ?? '') === '--json') {
    if (getenv('MT_WRITE') !== '1') die("mode json butuh MT_WRITE=1\n");
    foreach (json_decode(file_get_contents($argv[2]), true) as [$cmd, $attrs]) {
        echo "### $cmd\n";
        $words = [$cmd];
        foreach ($attrs as $k => $v) $words[] = "={$k}={$v}";
        send($s, $words);
        foreach (recv($s) as $row) if ($row['_'] !== '!done') echo json_encode($row, JSON_UNESCAPED_SLASHES), "\n";
    }
    exit;
}

foreach (array_slice($argv, 1) as $cmd) {
    // Argumen: "/path/cmd =key=val =key2=val2" dalam satu string; nilai tanpa spasi.
    $words = explode(' ', $cmd);
    $cmd = array_shift($words);
    if (!str_ends_with($cmd, '/print') && getenv('MT_WRITE') !== '1') die("hanya print (set MT_WRITE=1 untuk ubah)\n");
    echo "### $cmd\n";
    send($s, array_merge([$cmd], $words));
    foreach (recv($s) as $row) {
        if ($row['_'] !== '!re') { if ($row['_'] !== '!done') echo json_encode($row), "\n"; continue; }
        unset($row['_']);
        foreach ($row as $k => $v) if (preg_match($hide, $k) && $v !== '') $row[$k] = '<disembunyikan>';
        echo json_encode($row, JSON_UNESCAPED_SLASHES), "\n";
    }
}
