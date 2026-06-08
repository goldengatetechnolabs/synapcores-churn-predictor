# Loyalty Churn Predictor — Laravel × SynapCores

A Laravel full-stack application that predicts loyalty member churn using SynapCores AIDB's AutoML engine. Built as part of the AllCalls.io take-home assessment (Topic A — Loyalty Churn Predictor).

---

## What I Built

A Laravel application that seeds a fictional retail loyalty program with 5,000–10,000 members, trains a binary classification model on SynapCores AIDB to predict churn probability, and surfaces the top-50 at-risk Gold/Platinum members on an admin dashboard. The app exposes a `/dashboard` Blade UI and a `/api/members/at-risk` JSON endpoint. A "Send Retention Offer" button logs the action per member. Optionally, a daily scheduled job refreshes predictions and writes them to a `churn_predictions` table.

---

## Requirements

- PHP ≥ 8.2
- Composer
- Laravel ≥ 10
- SynapCores Community Edition (see below)
- MySQL / SQLite (configurable via `.env`)

---

## Local Setup

### 1. Clone the repository

```bash
git clone https://github.com/your-username/synapcores-churn-predictor.git
cd synapcores-churn-predictor
```

### 2. Install PHP dependencies

```bash
composer install
```

### 3. Configure environment

```bash
cp .env.example .env
php artisan key:generate
```

Edit `.env` and fill in the required values:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=churn_db
DB_USERNAME=root
DB_PASSWORD=

# SynapCores AIDB
SYNAPCORES_BASE_URL=http://127.0.0.1:8080
SYNAPCORES_API_KEY=your_api_key_here
```

### 4. Run migrations

```bash
php artisan migrate

php artisan tinker
    use App\Models\LoyaltyMember;
    LoyaltyMember::truncate();
    LoyaltyMember::factory()->count(5000)->create();
```

### 5. Start SynapCores

Run followinf commands in WSL.

```bash
curl -fsSL https://get.synapcores.com/install.sh | sh
sudo apt update
export AIDB_JWT_SECRET="JWT-secret-must-be-at-least-32-characters-long"
synapcores --accept-license
```

Sign in at `http://127.0.0.1:8080`, copy the one-time admin password, then go to **Settings → API Keys** and generate a key. Paste it into `SYNAPCORES_API_KEY` in your `.env`.

### 6. Seed loyalty members

```bash
php artisan synapcores:seed
```

Generates 5,000–10,000 members with a realistic churn signal (members with low `visits_30d` and low `spend_30d` are more likely to be labelled `churned = 1`).

### 7. Train the churn model

```bash
php artisan synapcores:train
```

This runs `CREATE EXPERIMENT churn_v1 …` and `TRAIN churn_v1` against SynapCores via the SDK layer in `app/Services/SynapCores/`.

### 8. Serve the application

```bash
php artisan serve
```

Visit:

- **Dashboard** → `http://localhost:8000/dashboard`
- **API endpoint** → `http://localhost:8000/api/members/at-risk`

---

## Artisan Commands

| Command | Description |
|---|---|
| `php artisan synapcores:seed` | Generates 5,000–10,000 loyalty members with churn labels |
| `php artisan synapcores:train` | Creates and trains the `churn_v1` experiment on SynapCores |

---

## Design Decisions

- **SynapCores SDK wraps JWT auth with caching** — the token is stored in Laravel's cache with a TTL just under the expiry window. On expiry, it silently re-mints. No JWT is ever requested per-API-call.
- **Thin controllers, fat service layer** — all SynapCores interactions go through `app/Services/SynapCores/SynapCoresClient.php`. Controllers only handle HTTP concerns (validation, responses).
- **Seeder uses a deterministic churn signal** — members with `visits_30d < 2` AND `spend_30d < 20` get `churned = 1` with 80% probability, giving the model a learnable signal without being perfectly separable.
- **Predictions are scored on-the-fly for the dashboard** — the `/dashboard` route calls `AUTOML.PREDICT` via SynapCores at request time for freshness. The scheduled job handles bulk caching to `churn_predictions` separately.
- **Blade over Inertia** — kept the frontend simple to stay inside the time budget. A working Blade table is better than a half-finished React SPA.

---

## What I'd Do Next (Given Another Week)

- Store model metrics (accuracy, AUC) from training runs in a `model_runs` table and chart them over time
- Implement the `GENERATE(...)` stretch feature for personalised retention offer copy
- Add a model version selector so operators can compare `churn_v1` vs `churn_v2` predictions
- Write feature tests for the SynapCores SDK layer using a mock HTTP client

---

## Where I Cut Corners

- **No token refresh on 401** — the SDK caches the JWT and re-mints on expiry by TTL, but doesn't yet intercept a live 401 response and retry. Works fine for short sessions; would need middleware for long-running queue workers.
- **Seeder is single-threaded** — inserting 10k rows via Eloquent is slow (~30s). A `DB::insert` bulk approach or chunked factory would be faster.
- **No authentication on the admin dashboard** — the `/dashboard` route is open. Adding `auth` middleware was out of scope for this exercise.
- **Minimal error UI** — if SynapCores is unreachable, the dashboard shows a generic 500. Proper error states were deprioritised.

## Issue: AUTOML.PREDICT Operation Timeout

I am unable to build the API and fetch results in the dashboard because `AUTOML.PREDICT` returns an **"operation timeout"** error even though the model has already been seeded and trained.

## Screenshots

### Dashboard

This is the actual output which is ganerated when i test with 10 data.

<img src="screenshots/output.png" width="50%" alt="Dashboard">

This is the error which is ganerated.

<img src="screenshots/error.png" width="50%" alt="Dashboard">
