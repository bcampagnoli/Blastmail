<div align="center">

# 📧 Blastmail

**Email marketing campaigns built with Laravel.**<br>
Import subscriber lists, design reusable templates, schedule campaigns through queues, and track every open and click.

[![Tests](https://github.com/bcampagnoli/Blastmail/actions/workflows/tests.yml/badge.svg)](https://github.com/bcampagnoli/Blastmail/actions/workflows/tests.yml)
![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white)
![Pest](https://img.shields.io/badge/tested_with-Pest-F472B6)
![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-38BDF8?logo=tailwindcss&logoColor=white)
![Alpine.js](https://img.shields.io/badge/Alpine.js-8BC0D0?logo=alpinedotjs&logoColor=white)
![License](https://img.shields.io/badge/license-MIT-green)

<br>

<img src="docs/screenshots/campaign-dashboard.png" alt="Campaign dashboard with opens, unique opens, open rate, clicks, unique clicks and click rate" width="900">

</div>

---

## 📚 Table of contents

- [About](#-about)
- [Features](#-features)
- [Screenshots](#-screenshots)
- [How it works](#-how-it-works)
- [Technical highlights](#-technical-highlights)
- [Tech stack](#️-tech-stack)
- [Getting started](#-getting-started)
- [Running with Docker](#-running-with-docker)
- [Tests](#-tests)
- [Project structure](#-project-structure)
- [Roadmap](#️-roadmap)
- [License](#-license)

---

## 💡 About

Blastmail is a small email marketing platform, in the spirit of tools like Mailchimp, built to practice how a **real Laravel application** handles:

- **background work at scale**: one campaign fans out into one queued job per subscriber;
- **public endpoints that must not be abused**: tracking pixels and click redirects;
- **multi-step forms** that keep their state between requests;
- an application covered by **automated tests** and checked on every push.

> This is a study and portfolio project. See the [roadmap](#️-roadmap) for what is intentionally left out.

## ✨ Features

| | |
|---|---|
| 📋 **Email lists** | Import subscribers from a `Name;Email` CSV file, or add them one by one. Malformed lines, invalid e-mails and duplicates are skipped. |
| 🎨 **Templates** | Create reusable HTML templates with a rich text editor (Quill). |
| 🧙 **Campaign wizard** | Three steps: **Setup → Email body → Schedule**. The body can be edited per campaign before sending. |
| ⏰ **Send now or schedule** | Sending runs on queues. Scheduled campaigns are delayed until the chosen date. |
| 👀 **Open tracking** | A 1×1 tracking pixel with a **signed URL** counts every open. |
| 🔗 **Click tracking** | Links in the e-mail are rewritten to **signed** redirect URLs that count the click and send the reader to the original link. |
| 📊 **Campaign dashboard** | Opens, unique opens, open rate, clicks, unique clicks and click rate, plus a searchable per-subscriber breakdown. |
| 🗂️ **Everyday CRUD done right** | Search, pagination, soft deletes with restore, flash messages and authentication (Laravel Breeze). |

## 📸 Screenshots

<table>
  <tr>
    <td width="50%"><img src="docs/screenshots/campaigns.png" alt="Campaign list"><p align="center"><sub><b>Campaigns</b>: search, pagination and soft deletes</sub></p></td>
    <td width="50%"><img src="docs/screenshots/campaign-clicks.png" alt="Clicks per subscriber"><p align="center"><sub><b>Clicks per subscriber</b>, searchable by name, e-mail or count</sub></p></td>
  </tr>
  <tr>
    <td><img src="docs/screenshots/email-lists.png" alt="Email lists"><p align="center"><sub><b>Email lists</b> imported from CSV</sub></p></td>
    <td><img src="docs/screenshots/templates.png" alt="Templates"><p align="center"><sub><b>Reusable templates</b></sub></p></td>
  </tr>
</table>

<details>
<summary><b>🧙 Campaign wizard, step by step</b> (click to expand)</summary>
<br>

**1. Setup**: name, subject, list, template and tracking options

<img src="docs/screenshots/wizard-1-setup.png" alt="Wizard step 1: setup" width="800">

**2. Email body**: starts from the template and can be edited for this campaign

<img src="docs/screenshots/wizard-2-template.png" alt="Wizard step 2: email body" width="800">

**3. Schedule**: review, then send now or pick a date

<img src="docs/screenshots/wizard-3-schedule.png" alt="Wizard step 3: schedule" width="800">

**The e-mail the subscriber receives**: links point to signed tracking URLs, and an invisible pixel records the open

<img src="docs/screenshots/email.png" alt="Rendered campaign e-mail" width="700">

</details>

## 🔄 How it works

```mermaid
sequenceDiagram
    autonumber
    actor U as User
    participant App as Blastmail
    participant Q as Queue worker
    actor S as Subscriber

    U->>App: Creates a campaign (wizard)
    App->>Q: SendEmailsCampaignJob
    loop one job per subscriber
        Q->>Q: SendEmailCampaignJob<br/>creates a CampaignMail record
        Q-->>S: EmailCampaign mailable<br/>(delayed until sent_at)
    end
    S->>App: Opens the e-mail → GET /t/{mail}/o?signature=…
    App-->>S: 1×1 GIF (openings++)
    S->>App: Clicks a link → GET /t/{mail}/c?f=…&signature=…
    App-->>S: Redirect to the original link (clicks++)
    U->>App: Opens the campaign dashboard
```

**Data model**

```mermaid
erDiagram
    EMAIL_LIST ||--o{ SUBSCRIBER : has
    EMAIL_LIST ||--o{ CAMPAIGN : "is sent by"
    TEMPLATE   ||--o{ CAMPAIGN : "is the base of"
    CAMPAIGN   ||--o{ CAMPAIGN_MAIL : delivers
    SUBSCRIBER ||--o{ CAMPAIGN_MAIL : receives

    CAMPAIGN {
        string name
        string subject
        text body
        bool track_open
        bool track_click
        datetime sent_at
    }
    CAMPAIGN_MAIL {
        int openings
        int clicks
        datetime sent_at
    }
```

## 🧠 Technical highlights

Some decisions worth looking at in the code:

- **Fan-out with queues.** `SendEmailsCampaignJob` dispatches one `SendEmailCampaignJob` per subscriber, and each one queues the mailable with `->delay($campaign->sent_at)`. One slow or failing recipient doesn't block the others, and scheduling comes from the queue itself, with no cron job to maintain. → [`app/Jobs`](app/Jobs)
- **Tamper-proof tracking.** Tracking endpoints are public by nature, so they use **signed URLs** (`URL::signedRoute` + the `signed` middleware). Nobody can inflate the counters by guessing IDs, and since the destination `f` is part of the signature, the click endpoint can't be used as an **open redirect**. → [`EmailCampaign`](app/Mail/EmailCampaign.php), [`TrackingController`](app/Http/Controllers/TrackingController.php)
- **Statistics in a single query.** The dashboard numbers come from one aggregate SQL query (`count(case when …)`, `sum`, `round`) in a model scope. No PHP-side loops over thousands of rows. → [`CampaignMail::scopeStatistics`](app/Models/CampaignMail.php)
- **Stateful wizard.** The three steps share state through the session. A form request validates each step, and a middleware sends the user back if they skip a step. → [`CampaignStoreRequest`](app/Http/Requests/CampaignStoreRequest.php), [`CampaignCreateSessionControl`](app/Http/Middleware/CampaignCreateSessionControl.php)
- **Safe queries.** Searches group their `OR` conditions so they never escape the parent constraint, nested routes use **scoped bindings**, models declare `$fillable`, and lazy loading is disabled outside production to catch N+1 queries early.

## 🛠️ Tech stack

| Layer | Tools |
|---|---|
| **Backend** | PHP 8.3+, Laravel 12, Eloquent, Queues (database driver), Mailables (Markdown) |
| **Frontend** | Blade components, Tailwind CSS, Alpine.js, Quill, Vite |
| **Database** | SQLite by default (MySQL and PostgreSQL also work) |
| **Quality** | Pest 4 (100+ feature tests), Laravel Pint, GitHub Actions (PHP 8.3 and 8.4) |
| **Dev environment** | Docker Compose, Mailpit |

## 🚀 Getting started

**Requirements:** PHP 8.3+ (with `pdo_sqlite`), Composer, Node.js 20+.

```bash
git clone https://github.com/bcampagnoli/Blastmail.git
cd Blastmail

composer install
npm install

cp .env.example .env
php artisan key:generate

touch database/database.sqlite
php artisan migrate --seed

composer run dev
```

`composer run dev` starts the **web server, the queue worker, the log viewer and Vite** together. Open **http://localhost:8000** and sign in with the demo account:

| E-mail | Password |
|---|---|
| `test@example.com` | `password` |

The seeders create realistic demo data: 6 lists with 600+ subscribers, 6 templates, and 10 campaigns (sent, scheduled and deleted) with open and click statistics.

> [!IMPORTANT]
> Campaigns are only sent while a queue worker is running. `composer run dev` starts one for you. Otherwise, run `php artisan queue:work`.

### 📬 Seeing the e-mails

By default (`MAIL_MAILER=log`) e-mails are written to `storage/logs/laravel.log`. To see them in an inbox, run [Mailpit](https://mailpit.axllent.org/) and set in `.env`:

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=127.0.0.1   # use "mailpit" when running with Docker
MAIL_PORT=1025
```

Then open **http://localhost:8025**.

## 🐳 Running with Docker

```bash
cp .env.example .env
docker compose up -d --build
docker compose exec app php artisan key:generate
docker compose exec app touch database/database.sqlite
docker compose exec app php artisan migrate --seed
```

| Service | What it does | URL |
|---|---|---|
| `app` | Laravel application | http://localhost:8010 |
| `node` | Vite dev server | http://localhost:5173 |
| `queue` | `php artisan queue:work` | n/a |
| `mailpit` | Catches every e-mail sent | http://localhost:8025 |

## ✅ Tests

```bash
php artisan test         # or: composer test
vendor/bin/pint --test   # code style
```

The suite has **100+ Pest feature tests**. They cover the CRUDs, the campaign wizard, job dispatching and scheduling, the e-mail content, the statistics, and the security rules (signed URLs, open redirect protection, scoped bindings, search isolation, CSV validation). It runs on **PHP 8.3 and 8.4** on every push and pull request.

## 📁 Project structure

```
app/
├── Http/
│   ├── Controllers/      # Campaign, EmailList, Subscribers, Template, Tracking
│   ├── Middleware/       # CampaignCreateSessionControl (wizard step guard)
│   └── Requests/         # CampaignStoreRequest (wizard validation + state)
├── Jobs/                 # SendEmailsCampaignJob → SendEmailCampaignJob
├── Mail/                 # EmailCampaign (link rewriting + tracking pixel)
└── Models/               # Campaign, CampaignMail, EmailList, Subscriber, Template
resources/views/          # Blade pages and reusable components
tests/Feature/            # Pest tests grouped by feature
docker/                   # PHP and Node images
```

## 🗺️ Roadmap

- [ ] **Multi-tenancy**: scope lists, templates and campaigns per user or team, with policies. Today every authenticated user shares the same data.
- [ ] Unsubscribe link and suppression list
- [ ] Bounce and complaint handling through provider webhooks (SES, Postmark…)
- [ ] Charts for opens and clicks over time
- [ ] A/B testing of subjects

## 🙏 Credits

UI components adapted from [Penguin UI](https://www.penguinui.com/).

## 📄 License

Released under the [MIT License](LICENSE).

<div align="center">
<sub>Made by <a href="https://github.com/bcampagnoli">@bcampagnoli</a></sub>
</div>
