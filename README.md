<div align="center">

# 🛡️ WMT — Whitelist Management Tools

**Self-service IP whitelisting for your team, synced to Cloudflare.**
Let people whitelist their own changing IPs — without handing out Cloudflare access. 🚀

![PHP](https://img.shields.io/badge/PHP-8.3-777BB4?logo=php&logoColor=white)
![MariaDB](https://img.shields.io/badge/MariaDB-11-003545?logo=mariadb&logoColor=white)
![Nginx](https://img.shields.io/badge/Nginx-alpine-009639?logo=nginx&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white)
![Cloudflare](https://img.shields.io/badge/Cloudflare-Lists-F38020?logo=cloudflare&logoColor=white)
![License](https://img.shields.io/badge/license-MIT-green)

🇬🇧 English · [🇮🇩 Bahasa Indonesia](README.id.md)

</div>

---

## ✨ Why WMT?

Remote teams change IPs all the time (ISP, mobile hotspot, home ↔ office). Giving everyone Cloudflare access is risky; editing the allow-list by hand is slow. **WMT** gives every person a simple page: *"White My Address"* — and keeps your Cloudflare IP List in sync automatically.

## 🎯 Features

| | |
|---|---|
| ⚡ **One-click whitelist** | Auto-detect your current IP (IPv4 / IPv6) or type one manually |
| ☁️ **Cloudflare sync** | Pushes only the *delta* to a Cloudflare **IP List** (add new, remove unused) |
| 🧠 **Database is the source of truth** | Shared IPs are handled safely — an IP is removed from Cloudflare only when nobody uses it |
| 🏢 **Multi-organization** | Separate users, IPs, subnets, history and Cloudflare account per client |
| 🌐 **White Subnet** | Whitelist IPs or CIDR blocks (IPv4 `/8–/32`, IPv6 `/12–/128`) |
| 🔁 **Synchronize** | Full re-sync DB → Cloudflare in one click (cleans orphans) |
| 👥 **Roles** | Admin · Operator · User |
| 🔐 **Password policy** | Min 8 chars, upper/lower/digit/special, force reset after login |
| 📜 **History** | Last 500 events per org, filter by action / user / detail, paginated |
| 🌗 **Dark / Light + Mobile friendly** | Responsive UI, tables become cards on phones |
| 🐳 **Docker Compose** | `PHP-FPM + Nginx + MariaDB`, up in minutes |

## 🧭 How it works

```mermaid
flowchart LR
  U[👤 User clicks<br/>White My Address] --> W[(🗄️ WMT Database<br/>source of truth)]
  W -->|delta only| C[☁️ Cloudflare IP List<br/>comment: WMT]
  C --> R[🛡️ WAF Rule<br/>ip.src in $list → allow]
  A[👑 Admin] -->|Sync Now| W
```

## 🚀 Quick start

```bash
git clone https://github.com/<your-user>/wmt.git /opt/wmt
cd /opt/wmt
cp .env.example .env && nano .env     # change ALL passwords
sudo bash setup.sh                    # creates folders, fixes permissions, docker compose up
```

Open **http://SERVER-IP:8080** and log in with `admin` and the `ADMIN_PASS` from `.env`. 🎉
> ⚠️ Change the admin password right away (**System → Change Password**).

**Requirements:** Docker + Docker Compose v2, outbound HTTPS to `api.cloudflare.com`, and a correct server clock (NTP).

## ☁️ Cloudflare setup (3 minutes)

1. **Create an IP List** — *Manage Account → Configurations → Lists → Create new list* → type **IP**, e.g. `internal_address`.
2. **Create an API token** — *My Profile → API Tokens → Create Custom Token* with permission  
   **Account → Account Filter Lists → Edit** (scope it to your account).
3. **In WMT** (log in as admin) → **Configuration**: paste *Account ID*, *List name*, *API token* → **Save** → **Test Connection** → **Test Write**.
4. **Use the list in a WAF rule**, e.g. *Security → WAF → Custom rules*:
   ```
   ip.src in $internal_address        → action: Skip / Allow
   ```
   (or the inverse for a "block everyone else" rule).

> 💡 WMT only ever deletes list items whose comment starts with `WMT`. Items you added by hand are never touched.

## 👥 Roles & permissions

| Capability | 👑 Admin | 🛠️ Operator | 👤 User |
|---|:--:|:--:|:--:|
| Whitelist own IP (Insert Current Address / manual) | ✅ | ✅ | ✅ |
| View own history | ✅ (all in org) | ✅ | ✅ |
| View *Synchronize* status & IP list | ✅ | ✅ | ✅ |
| Change own password | ✅ | ✅ | ✅ |
| **White Subnet** (add / edit / delete CIDR) | ✅ | ✅ | ❌ |
| **Sync Now** | ✅ | ❌ | ❌ |
| User management (create, edit, enable/disable) | ✅ | ❌ | ❌ |
| Cloudflare configuration | ✅ | ❌ | ❌ |
| Organization management & switching | ✅ | ❌ | ❌ |

Admins are global (all organizations). Operators and users belong to exactly one organization.

## 🏢 Organizations

Each organization is an isolated tenant with its **own** users, whitelisted IPs, subnets, history and Cloudflare configuration — handy for agencies or MSPs serving several clients with the same admin team. Admins switch organizations from the sidebar. Existing data from older versions is migrated automatically into an organization called **Default**.

## 🔁 Whitelist logic

| Event | Database | Cloudflare |
|---|---|---|
| New IP, not yet in DB | saved | ➕ added |
| IP already in DB (another user) | saved | — (already there) |
| User changes IP, old IP used by someone else | updated | old IP **kept** |
| User changes IP, old IP unused | updated | old IP ➖ removed |
| User disabled / deleted | whitelist removed | removed only if unused |
| **Sync Now** | — | adds missing, removes `WMT` items not in DB |

One IP per user (per organization): a new IP replaces the previous one.

## ⚙️ Configuration (`.env`)

| Variable | Purpose |
|---|---|
| `DB_NAME`, `DB_USER`, `DB_PASS` | Application database credentials |
| `DB_ROOT_PASS` | MariaDB root password |
| `ADMIN_PASS` | Initial password of the `admin` account (first start only) |
| `HTTP_PORT` | Host port for the web UI (default `8080`) |

Cloudflare settings live in the database (per organization) and are managed from the UI. The API token is stored **encrypted** (AES-256-CBC, key derived from `DB_PASS` — if you change `DB_PASS`, re-enter the token).

## 📁 Project structure

```
wmt/
├── docker-compose.yml
├── setup.sh                 # one-shot installer
├── .env.example
├── php/                     # Dockerfile (php-fpm + pdo_mysql), logs/
├── nginx/
│   ├── default.conf
│   ├── html/                # 👈 application source code
│   └── logs/
└── mariadb/                 # init.sql, my.cnf, data/, logs/
```

Logs: `nginx/logs`, `php/logs`, `mariadb/logs`.

## 🧰 Operations

```bash
# Update the app (source is bind-mounted, no rebuild needed)
git pull && docker compose restart php nginx

# Backup
docker compose exec mariadb sh -c 'mariadb-dump -uroot -p"$MARIADB_ROOT_PASSWORD" wmt' > wmt-backup.sql

# Restore
docker compose exec -T mariadb sh -c 'mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" wmt' < wmt-backup.sql
```

Database schema upgrades run automatically on the first page load after an update. **Back up before upgrading.**

## 🛡️ Security notes

- ✅ Passwords hashed with `password_hash`, CSRF tokens on every form, prepared statements everywhere.
- ✅ Disabled users are logged out on their next request.
- ⚠️ **Run it behind HTTPS** (Cloudflare proxy, Caddy, Traefik, Nginx…). WMT does not terminate TLS itself.
- ⚠️ Users can type *any* public IP, not only their own — WMT assumes a trusted team. Review the History regularly.
- ⚠️ The detected client IP reads `CF-Connecting-IP`, then `REMOTE_ADDR`. Behind other reverse proxies, adjust accordingly.
- ⚠️ No login rate limiting or 2FA yet (see roadmap) — put it behind a VPN/IP restriction if exposed publicly.

## 🩺 Troubleshooting

| Symptom | Fix |
|---|---|
| `x509: certificate has expired or is not yet valid` while pulling images | Server clock is wrong. `timedatectl set-ntp true` |
| `Authentication error (10000)` / `Unauthorized (9109)` | Token lacks **Account → Account Filter Lists → Edit**, wrong Account ID, or token not scoped to the account |
| *List "…" not found* | Name must match exactly and the list type must be **IP** |
| "IP tidak valid / bukan IP public" | Private/reserved ranges (`10.x`, `192.168.x`, `172.16–31.x`) are rejected |
| Detected IP is a Docker address (`172.x`) | You are testing from inside the host/LAN; type your public IP manually |
| Blank page / SQL error after update | Check `php/logs/php_error.log`; restore backup if a migration failed |

## 🗺️ Roadmap

- [ ] 🔑 Two-factor authentication
- [ ] 🚦 Login rate limiting / lockout
- [ ] 📤 Export history to CSV
- [ ] ⏳ Auto-expire whitelisted IPs (TTL)
- [ ] 🔔 Notifications (email / Slack / Telegram)
- [ ] 🌍 i18n (English / Indonesian UI toggle)

## 🤝 Contributing

Issues and pull requests are welcome! 💜
1. Fork → create a feature branch → commit → open a PR.
2. Keep changes focused; describe the *why*.
3. Test on a clean `docker compose up` and on an upgrade from the previous version.

## 📄 License

[MIT](LICENSE) — free to use, modify and share. If WMT helps you, a ⭐ on the repo is much appreciated!
