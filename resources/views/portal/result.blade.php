{{--
    Halaman hasil login WiFi warga. Berdiri sendiri (bukan layout panel):
    dibuka di HP warga, sering di jendela captive portal yang sempit, jadi
    gaya ditulis langsung tanpa bergantung pada build Tailwind.
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>WiFi Gratis Pemkab Ponorogo</title>
    <style>
        :root { color-scheme: light dark; --bg:#f5f5f4; --card:#fff; --text:#1c1917; --muted:#57534e; --ok:#15803d; --err:#b91c1c; --accent:#b71c1c; }
        @media (prefers-color-scheme: dark) { :root { --bg:#1c1917; --card:#292524; --text:#f5f5f4; --muted:#a8a29e; --ok:#4ade80; --err:#f87171; } }
        body { margin:0; font-family:system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; background:var(--bg); color:var(--text); }
        main { min-height:100dvh; display:flex; align-items:center; justify-content:center; padding:16px; box-sizing:border-box; }
        .card { width:100%; max-width:420px; background:var(--card); border-radius:16px; padding:24px; text-align:center; box-shadow:0 1px 3px rgba(0,0,0,.08); }
        h1 { font-size:18px; margin:0 0 8px; }
        p { margin:8px 0; color:var(--muted); line-height:1.5; }
        .ok { color:var(--ok); } .err { color:var(--err); }
        .spinner { width:28px; height:28px; margin:12px auto; border:3px solid var(--muted); border-top-color:var(--accent); border-radius:50%; animation:spin 1s linear infinite; }
        @keyframes spin { to { transform:rotate(360deg); } }
        @media (prefers-reduced-motion: reduce) { .spinner { animation:none; } }
        a.btn { display:block; margin-top:16px; padding:14px; border-radius:12px; background:var(--accent); color:#fff; font-weight:600; text-decoration:none; }
    </style>
</head>
<body>
<main>
    <div class="card" role="status" aria-live="polite">
        <h1>WiFi Gratis Pemkab Ponorogo</h1>

        @if ($state === 'pending')
            <div class="spinner" id="spinner" aria-hidden="true"></div>
            <p id="msg">{{ $message }}</p>
            <a class="btn" id="go" href="https://ponorogo.go.id" style="display:none">Mulai berselancar</a>
        @else
            <p class="err">{{ $message }}</p>
        @endif
    </div>
</main>

@if ($state === 'pending' && $token)
<script>
(function () {
    var url = @json(route('nawasara-wifi.portal.status', $token));
    var msg = document.getElementById('msg');
    var tries = 0;
    // `delivered` hanya berarti router sudah mengambil izin; login di router
    // bisa saja gagal sesudahnya. "Tersambung" baru ditulis saat router
    // melaporkan sesi aktif (`active`, dari laporan pemakaian).
    var MAX_TRIES = 45;

    function done(text, ok) {
        document.getElementById('spinner').style.display = 'none';
        msg.textContent = text;
        msg.className = ok ? 'ok' : 'err';
        if (ok) document.getElementById('go').style.display = 'block';
    }

    function poll() {
        tries++;
        fetch(url, { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (d.status === 'active') {
                    done('Tersambung. Internet Anda sudah aktif.', true);
                    return;
                }
                if (d.status === 'delivered') {
                    msg.textContent = 'Router sedang mengaktifkan internet Anda...';
                }
                if (tries < MAX_TRIES) {
                    setTimeout(poll, 2000);
                } else {
                    done('Aktivasi belum selesai. Sambungkan ulang ke WiFi lalu coba lagi.', false);
                }
            })
            // Saat router memindahkan sesi dari trial ke akun Anda, koneksi
            // putus sesaat; permintaan yang gagal dicoba lagi.
            .catch(function () { if (tries < MAX_TRIES) setTimeout(poll, 2000); });
    }

    setTimeout(poll, 2000);
})();
</script>
@endif
</body>
</html>
