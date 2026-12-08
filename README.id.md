<div align="center">

# 🛡️ WMT — Whitelist Management Tools

**Whitelist IP mandiri untuk tim Anda, otomatis tersinkron ke Cloudflare.**
Biarkan setiap orang whitelist IP-nya sendiri yang sering berganti — tanpa memberi akses Cloudflare. 🚀

![PHP](https://img.shields.io/badge/PHP-8.3-777BB4?logo=php&logoColor=white)
![MariaDB](https://img.shields.io/badge/MariaDB-11-003545?logo=mariadb&logoColor=white)
![Nginx](https://img.shields.io/badge/Nginx-alpine-009639?logo=nginx&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white)
![Cloudflare](https://img.shields.io/badge/Cloudflare-Lists-F38020?logo=cloudflare&logoColor=white)
![License](https://img.shields.io/badge/license-MIT-green)

[🇬🇧 English](README.md) · 🇮🇩 Bahasa Indonesia

</div>

---

## ✨ Kenapa WMT?

Tim remote sering berganti IP (ganti provider, hotspot, rumah ↔ kantor). Memberi semua orang akses Cloudflare itu berisiko, sedangkan mengedit daftar izin manual itu lambat. **WMT** menyediakan satu halaman sederhana, *"White My Address"*, dan menjaga IP List Cloudflare Anda tetap sinkron secara otomatis.

## 🎯 Fitur

| | |
|---|---|
| ⚡ **Whitelist satu klik** | Deteksi IP saat ini (IPv4 / IPv6) atau ketik manual |
| ☁️ **Sinkron ke Cloudflare** | Hanya mengirim *delta* ke **IP List** Cloudflare (tambah yang baru, hapus yang tak terpakai) |
| 🧠 **Database sebagai sumber utama** | IP yang dipakai bersama aman, IP dihapus dari Cloudflare hanya jika tidak ada yang memakainya |
| 🏢 **Multi-organisasi** | User, IP, subnet, history, dan akun Cloudflare terpisah per client |
| 🌐 **White Subnet** | Whitelist IP atau blok CIDR (IPv4 `/8–/32`, IPv6 `/12–/128`) |
| 🔁 **Synchronize** | Sinkron penuh DB → Cloudflare dalam satu klik (membersihkan sisa) |
| 👥 **Role** | Admin · Operator · User |
| 🔐 **Kebijakan password** | Min 8 karakter, huruf besar/kecil, angka, karakter spesial, wajib ganti setelah login |
| 📜 **History** | 500 kejadian terakhir per organisasi, filter aksi / user / detail, dengan paging |
| 🌗 **Dark / Light + ramah mobile** | UI responsif, tabel menjadi kartu di ponsel |
| 🐳 **Docker Compose** | `PHP-FPM + Nginx + MariaDB`, siap dalam hitungan menit |

## 🧭 Cara kerja

```mermaid
flowchart LR
  U[👤 User klik<br/>White My Address] --> W[(🗄️ Database WMT<br/>sumber utama)]
  W -->|hanya delta| C[☁️ Cloudflare IP List<br/>comment: WMT]
  C --> R[🛡️ WAF Rule<br/>ip.src in $list → allow]
  A[👑 Admin] -->|Sync Now| W
```

## 🚀 Mulai cepat

```bash
git clone https://github.com/<user-anda>/wmt.git /opt/wmt
cd /opt/wmt
cp .env.example .env && nano .env     # ganti SEMUA password
sudo bash setup.sh                    # buat folder, atur permission, docker compose up
```

Buka **http://IP-SERVER:8080**, login dengan `admin` dan `ADMIN_PASS` dari `.env`. 🎉
> ⚠️ Segera ganti password admin (**System → Change Password**).

**Kebutuhan:** Docker + Docker Compose v2, akses HTTPS keluar ke `api.cloudflare.com`, dan jam server yang benar (NTP).

## ☁️ Setup Cloudflare (3 menit)

1. **Buat IP List**: *Manage Account → Configurations → Lists → Create new list*, tipe **IP**, misalnya `internal_address`.
2. **Buat API token**: *My Profile → API Tokens → Create Custom Token* dengan izin  
   **Account → Account Filter Lists → Edit** (batasi ke account Anda).
3. **Di WMT** (login sebagai admin) → **Configuration**: isi *Account ID*, *Nama List*, *API token* → **Simpan** → **Test Koneksi** → **Test Tulis**.
4. **Pakai list di WAF rule**, misalnya *Security → WAF → Custom rules*:
   ```
   ip.src in $internal_address        → action: Skip / Allow
   ```

> 💡 WMT hanya menghapus item list yang comment-nya diawali `WMT`. Item yang Anda tambahkan manual tidak pernah disentuh.

## 👥 Role & hak akses

| Kemampuan | 👑 Admin | 🛠️ Operator | 👤 User |
|---|:--:|:--:|:--:|
| Whitelist IP sendiri (Insert Current Address / manual) | ✅ | ✅ | ✅ |
| Lihat history sendiri | ✅ (semua di organisasi) | ✅ | ✅ |
| Lihat status & daftar IP di *Synchronize* | ✅ | ✅ | ✅ |
| Ganti password sendiri | ✅ | ✅ | ✅ |
| **White Subnet** (tambah / edit / hapus CIDR) | ✅ | ✅ | ❌ |
| **Sync Now** | ✅ | ❌ | ❌ |
| Manajemen user (buat, edit, enable/disable) | ✅ | ❌ | ❌ |
| Konfigurasi Cloudflare | ✅ | ❌ | ❌ |
| Manajemen & pindah organisasi | ✅ | ❌ | ❌ |

Admin bersifat global (semua organisasi). Operator dan user hanya milik satu organisasi.

## 🏢 Organisasi

Setiap organisasi adalah tenant terpisah dengan user, IP whitelist, subnet, history, dan konfigurasi Cloudflare **sendiri**, cocok untuk agensi atau MSP yang melayani beberapa client dengan tim admin yang sama. Admin berpindah organisasi lewat sidebar. Data dari versi lama otomatis dipindahkan ke organisasi bernama **Default**.

## 🔁 Logika whitelist

| Kejadian | Database | Cloudflare |
|---|---|---|
| IP baru, belum ada di DB | disimpan | ➕ ditambahkan |
| IP sudah ada di DB (user lain) | disimpan | — (sudah ada) |
| User ganti IP, IP lama dipakai orang lain | diperbarui | IP lama **dipertahankan** |
| User ganti IP, IP lama tidak dipakai | diperbarui | IP lama ➖ dihapus |
| User di-disable / dihapus | whitelist dicabut | dihapus hanya jika tidak dipakai |
| **Sync Now** | — | menambah yang kurang, menghapus item `WMT` yang tidak ada di DB |

Satu IP per user (per organisasi): IP baru menggantikan yang sebelumnya.

## ⚙️ Konfigurasi (`.env`)

| Variabel | Fungsi |
|---|---|
| `DB_NAME`, `DB_USER`, `DB_PASS` | Kredensial database aplikasi |
| `DB_ROOT_PASS` | Password root MariaDB |
| `ADMIN_PASS` | Password awal akun `admin` (hanya saat start pertama) |
| `HTTP_PORT` | Port host untuk web UI (default `8080`) |

Pengaturan Cloudflare disimpan di database (per organisasi) dan dikelola dari UI. API token disimpan **terenkripsi** (AES-256-CBC, kunci diturunkan dari `DB_PASS`, jadi jika `DB_PASS` diganti, isi ulang tokennya).

## 📁 Struktur proyek

```
wmt/
├── docker-compose.yml
├── setup.sh                 # installer sekali jalan
├── .env.example
├── php/                     # Dockerfile (php-fpm + pdo_mysql), logs/
├── nginx/
│   ├── default.conf
│   ├── html/                # 👈 source code aplikasi
│   └── logs/
└── mariadb/                 # init.sql, my.cnf, data/, logs/
```

Log: `nginx/logs`, `php/logs`, `mariadb/logs`.

## 🧰 Operasional

```bash
# Update aplikasi (source di-mount, tanpa rebuild)
git pull && docker compose restart php nginx

# Backup
docker compose exec mariadb sh -c 'mariadb-dump -uroot -p"$MARIADB_ROOT_PASSWORD" wmt' > wmt-backup.sql

# Restore
docker compose exec -T mariadb sh -c 'mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" wmt' < wmt-backup.sql
```

Upgrade skema database berjalan otomatis saat halaman pertama dibuka setelah update. **Backup dulu sebelum upgrade.**

## 🛡️ Catatan keamanan

- ✅ Password di-hash dengan `password_hash`, token CSRF di setiap form, prepared statement di semua query.
- ✅ User yang di-disable otomatis keluar pada request berikutnya.
- ⚠️ **Jalankan di belakang HTTPS** (Cloudflare proxy, Caddy, Traefik, Nginx…). WMT tidak menangani TLS sendiri.
- ⚠️ User bisa mengetik IP public *apa saja*, tidak hanya miliknya. WMT mengasumsikan tim yang dipercaya, jadi periksa History secara berkala.
- ⚠️ IP klien dibaca dari `CF-Connecting-IP`, lalu `REMOTE_ADDR`. Di belakang reverse proxy lain, sesuaikan.
- ⚠️ Belum ada pembatasan percobaan login atau 2FA (lihat roadmap). Jika terbuka ke publik, batasi lewat VPN atau pembatasan IP.

## 🩺 Troubleshooting

| Gejala | Solusi |
|---|---|
| `x509: certificate has expired or is not yet valid` saat pull image | Jam server salah. Jalankan `timedatectl set-ntp true` |
| `Authentication error (10000)` / `Unauthorized (9109)` | Token tidak punya izin **Account → Account Filter Lists → Edit**, Account ID salah, atau token tidak mencakup account |
| *List "…" tidak ditemukan* | Nama harus persis sama dan tipe list harus **IP** |
| "IP tidak valid / bukan IP public" | Rentang private/reserved (`10.x`, `192.168.x`, `172.16–31.x`) ditolak |
| IP terdeteksi berupa alamat Docker (`172.x`) | Anda mengetes dari dalam host/LAN, ketik IP public secara manual |
| Halaman kosong / error SQL setelah update | Cek `php/logs/php_error.log`; restore backup jika migrasi gagal |

## 🗺️ Roadmap

- [ ] 🔑 Autentikasi dua faktor
- [ ] 🚦 Pembatasan percobaan login
- [ ] 📤 Export history ke CSV
- [ ] ⏳ IP whitelist otomatis kedaluwarsa (TTL)
- [ ] 🔔 Notifikasi (email / Slack / Telegram)
- [ ] 🌍 i18n (UI Inggris / Indonesia)

## 🤝 Berkontribusi

Issue dan pull request sangat diterima! 💜
1. Fork → buat branch fitur → commit → buka PR.
2. Jaga perubahan tetap fokus; jelaskan *alasannya*.
3. Uji pada `docker compose up` yang bersih dan pada upgrade dari versi sebelumnya.

## 📄 Lisensi

[MIT](LICENSE): bebas dipakai, diubah, dan dibagikan. Kalau WMT membantu Anda, ⭐ di repo sangat berarti!
