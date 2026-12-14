# Sisi router: login WiFi lewat SSO warga (spike)

Bahan untuk memasang spike "router menarik" di MikroTik RouterOS 6. Alur
lengkapnya ada di README paket, bagian *Citizen SSO login*. Terbukti jalan
di router uji Kominfo (RB951, RouterOS 6.49.23) pada 14 Des 2026: HP masuk
sebagai `W-<MAC>` berprofil `sso-citizen` setelah login Google.

Ini spike. Versi produksi direncanakan memakai RADIUS (lihat Roadmap paket).

## Isi

| Berkas | Isi |
|---|---|
| `build-config.php` | Menyusun perintah: profil `sso-citizen`, skrip tarik izin (5 detik) dan laporan pemakaian (1 menit), beserta penjadwalnya |
| `tools/mtapi.php` | Klien API RouterOS (port 8728). Kredensial lewat env `MT_HOST`, `MT_USER`, `MT_PASS` |
| `hotspot/login.html` | Halaman login hotspot: satu tombol "Masuk dengan Google" yang memakai trial sebagai jembatan |
| `hotspot/alogin.html` | Setelah trial: langsung pindah ke portal Nawasara |
| `hotspot/status.html` | Bagi pengguna trial: tombol "Lanjutkan login Google" |

Halaman lain (gambar, `css/`, `md5.js`, dst.) diambil dari direktori hotspot
yang sudah ada di router; hanya tiga berkas di atas yang diubah.

## Memasang

```bash
export MSYS_NO_PATHCONV=1 MT_HOST=<ip router> MT_USER=<user> MT_PASS=<sandi>
php build-config.php ujicoba token.txt cfg.json      # token = Vault wifi-sso.router_token
MT_WRITE=1 php tools/mtapi.php --json cfg.json
rm cfg.json token.txt                                # berisi token
```

Unggah `hotspot/*` lewat FTP ke direktori hotspot baru (mis. `kominfo-sso`),
lalu arahkan profil server hotspot ke direktori itu (`html-directory`).
Nama router (`ujicoba`) harus terdaftar di `config('nawasara-wifi.sso.routers')`.

## Pengaturan router yang wajib, dan kenapa

Semuanya ditemukan saat uji. Masing-masing gagal **tanpa pesan yang jelas**.

| Pengaturan | Nilai | Bila salah |
|---|---|---|
| Walled garden | **Jangan** buka Google, `gstatic.com`, atau Cloudflare | Walled garden RouterOS 6 bekerja per IP; IP Google dan Cloudflare dipakai bersama sebagian besar internet. Android memeriksa `connectivitycheck.gstatic.com`, mengira internet sudah ada, dan **halaman login tidak pernah muncul** |
| DHCP server hotspot | `use-radius=no` | Bila RADIUS menyala tanpa server terdaftar, DHCP menunggu jawaban yang tak datang: **tidak ada perangkat yang dapat IP** |
| Jaringan DHCP | `dns-server=<ip hotspot>` | Kosong = klien memakai DNS luar, sehingga nama hotspot (`kominfo.freewifi`) dan tombol Log out tidak bisa dibuka |
| Server hotspot | `address-pool=none` | Dengan pool, `$(ip)` di halaman login adalah alamat terjemahan dan `active login` gagal `unknown host IP`. Sejak v0.1.10 skrip mencari alamat lewat MAC, jadi ini tidak lagi wajib, tetapi tetap disarankan |
| Trial | batas `5m`, reset `5m` | Trial hanya jembatan menuju Google. Trial panjang (sebelumnya 8 jam 30 menit) membuat orang tak punya alasan login |

## Batasan yang diketahui

- **Jendela login WiFi Android menutup sendiri** begitu trial membuka
  internet, sering sebelum halaman Google sempat terbuka. Pengguna lalu
  harus membuka `http://<ip hotspot>/status` di Chrome dan menekan "Lanjutkan
  login Google". Untuk produksi, ini alasan utama pindah ke RADIUS dengan
  walled garden yang sempit, bukan trial.
- **Galat `active login` lolos dari `on-error`** dan menghentikan skrip.
  Bila satu tarikan memuat beberapa izin dan satu gagal, sisanya baru
  dijalankan pada tarikan berikutnya.
