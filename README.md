# Blastmail 📧

[![Tests](https://github.com/bcampagnoli/Blastmail/actions/workflows/tests.yml/badge.svg)](https://github.com/bcampagnoli/Blastmail/actions/workflows/tests.yml)
![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white)
![License](https://img.shields.io/badge/license-MIT-green)

Blastmail is an email marketing application built with **Laravel 12**. You import subscriber lists, write reusable templates, and create campaigns that are sent right away or on a set date through **queued jobs**. You can then see each campaign's **opens and clicks**.

<!-- Tip: add a screenshot or GIF of the app here, e.g. ![Campaign dashboard](docs/dashboard.png) -->

## ✨ Features

- **Email lists**: import subscribers from a `Name;Email` CSV file (invalid lines and duplicates are skipped) or add them one by one.
- **Templates**: create and edit HTML templates with a rich text editor.
- **Campaign wizard**: a three-step flow (setup → template → schedule). It keeps its state in the session, and you can edit the body before sending.
- **Scheduled sending**: one queued job fans out into one job per subscriber, and each e-mail is delayed until the chosen date.
- **Open & click tracking**: a 1×1 tracking pixel counts opens, and links are rewritten to count clicks. Both use **signed URLs**, so the counters can't be faked and the click redirect can't be abused as an open redirect.
- **Campaign dashboard**: totals, unique opens and clicks, and open and click rates, plus a searchable, paginated list per subscriber.
- **Soft deletes** with restore for campaigns, search and pagination on every list, and authentication with Laravel Breeze.

## 🛠️ Tech stack

| Layer    | Tools |
|----------|-------|
| Backend  | PHP 8.3+, Laravel 12, Eloquent, Queues (database driver), Mailables |
| Frontend | Blade components, Tailwind CSS, Alpine.js, Vite |
| Tests    | Pest 4 (feature tests), Laravel Pint |
| Infra    | SQLite by default (MySQL/PostgreSQL supported), Docker Compose, Mailpit, GitHub Actions |

## 🧭 How it works

```
Campaign created ──► SendEmailsCampaignJob ──► SendEmailCampaignJob (one per subscriber)
                                                   │
                                                   ├─ creates a CampaignMail record
                                                   └─ queues the EmailCampaign mailable (delayed until sent_at)

Recipient opens the e-mail ──► GET /t/{mail}/o?signature=…  ──► openings++
Recipient clicks a link    ──► GET /t/{mail}/c?f=…&signature=… ──► clicks++ ──► redirect to the original link
```

## 🚀 Running locally

### Requirements

- PHP 8.3+ with the `sqlite` extension, Composer
- Node.js 20+ and npm

### Setup

```bash
git clone https://github.com/bcampagnoli/Blastmail.git
cd Blastmail

composer install
npm install

cp .env.example .env
php artisan key:generate

touch database/database.sqlite
php artisan migrate --seed
```

### Start

```bash
composer run dev
```

This starts the web server, the **queue worker**, the log viewer and Vite together. Open http://localhost:8000.

> The queue worker is required: campaigns are only sent while `php artisan queue:work` (or `queue:listen`) is running.

### Demo account

`php artisan migrate --seed` creates demo data (templates, lists, subscribers, campaigns and tracking stats) and this user:

| E-mail             | Password   |
|--------------------|------------|
| `test@example.com` | `password` |

### Seeing the e-mails

By default `MAIL_MAILER=log` writes every e-mail to `storage/logs/laravel.log`. To see them in a mail inbox UI, run [Mailpit](https://mailpit.axllent.org/) and set in `.env`:

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=127.0.0.1   # "mailpit" when running with Docker
MAIL_PORT=1025
```

Then open http://localhost:8025.

## 🐳 Running with Docker

```bash
cp .env.example .env
docker compose up -d --build
docker compose exec app php artisan key:generate
docker compose exec app touch database/database.sqlite
docker compose exec app php artisan migrate --seed
```

| Service  | URL / purpose |
|----------|---------------|
| app      | http://localhost:8010 |
| node     | Vite dev server (http://localhost:5173) |
| queue    | `php artisan queue:work` |
| mailpit  | http://localhost:8025 |

## ✅ Tests

```bash
php artisan test        # or: composer test
vendor/bin/pint --test  # code style
```

The test suite runs on every push and pull request through GitHub Actions.

## 📌 Scope & next steps

This is a study and portfolio project. Some things are intentionally left out:

- **Single tenant**: every authenticated user sees the same lists, templates and campaigns. Next step: scope the data by user or team with policies.
- Unsubscribe links, bounce handling and a WYSIWYG drag-and-drop editor.

## 🙏 Credits

UI components adapted from [Penguin UI](https://www.penguinui.com/).

## 📄 License

Released under the [MIT License](LICENSE).
