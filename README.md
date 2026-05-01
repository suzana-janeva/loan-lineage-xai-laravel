# Loan Lineage XAI

A web application that demonstrates how databases support transparency and traceability in AI decision-making by recording a complete data lineage trail — input transformations, model version, prediction result, and SHAP-based explanation — for every automated loan approval decision made by a machine learning model, stored permanently in a relational database.

---

## Technology Stack

| Layer | Technology |
|---|---|
| Web framework | Laravel 13.4 (PHP 8.4) |
| Database | MySQL (via Laravel Eloquent ORM) |
| ML microservice | Python 3 + Flask |
| ML algorithm | Random Forest Classifier (scikit-learn) |
| XAI / Explainability | SHAP (TreeExplainer) |
| Frontend | Blade templates + Bootstrap 5 |

> The Flask microservice lives in a separate repository: [suzana-janeva/loan-lineage-python](https://github.com/suzana-janeva/loan-lineage-python)

---

## Architecture

The system is split into two services:

### Laravel Application (PHP)

Handles the web interface, REST API, database access, and orchestration of the full pipeline.

| Controller | Responsibility |
|---|---|
| `ApplicationWebController` | Renders Blade views; proxies calls to the internal API |
| `LoanApplicationController` | REST API — creates applications, runs the full pipeline |
| `LineageController` | REST API — returns the full audit trail for one application |
| `ModelVersionController` | REST API — registers and trains new model versions |

### Flask Microservice (Python)

A lightweight HTTP API that wraps the machine learning model. Maintained in a separate repository: [suzana-janeva/loan-lineage-python](https://github.com/suzana-janeva/loan-lineage-python).

| Method | URL | Purpose |
|---|---|---|
| POST | `/train` | Train a new model version and save it as a `.pkl` file |
| POST | `/predict` | Run the model and return APPROVED / REJECTED with confidence |
| POST | `/explain` | Run SHAP and return per-feature importance scores |

---

## Database Schema

The database contains six application tables that together form the lineage chain.

### `loan_applications`

Stores the raw loan application as submitted by the applicant.

| Column | Type | Description |
|---|---|---|
| `id` | bigint (PK) | Auto-increment primary key |
| `applicant_name` | varchar | Full name of the applicant |
| `age` | tinyint unsigned | Age in years (18–100) |
| `income` | decimal(12,2) | Annual income in EUR |
| `loan_amount` | decimal(12,2) | Requested loan amount in EUR |
| `credit_score` | smallint unsigned | Credit score (300–850) |
| `employment_status` | tinyint unsigned | Integer code: 0=employed, 1=self-employed, 2=unemployed, 3=retired |
| `status` | varchar | Decision outcome: `pending`, `approved`, or `rejected` |
| `created_at` | timestamp | Submission timestamp |

### `transformations`

Records every data transformation applied to the raw input before it was sent to the model.

| Column | Type | Description |
|---|---|---|
| `id` | bigint (PK) | |
| `loan_application_id` | bigint (FK) | References `loan_applications.id` |
| `field_name` | varchar | The field that was transformed |
| `old_value` | varchar | Value before transformation |
| `new_value` | varchar | Value after transformation |
| `transformation_type` | varchar | Type: `type_conversion` or `normalization` |
| `created_at` | timestamp | When the transformation was recorded |

### `model_versions`

Stores metadata about each trained model version.

| Column | Type | Description |
|---|---|---|
| `id` | bigint (PK) | |
| `version_name` | varchar (unique) | e.g. `rf-v1`, `rf-v2` |
| `algorithm` | varchar | e.g. `RandomForest` |
| `accuracy` | decimal | Training accuracy (0–1) |
| `description` | text | JSON with hyperparameters (`n_estimators`, `max_depth`, `samples`) |
| `status` | varchar | `active`, `inactive`, or `deprecated` |

### `predictions`

Stores the outcome of a model inference for one application.

| Column | Type | Description |
|---|---|---|
| `id` | bigint (PK) | |
| `loan_application_id` | bigint (FK) | References `loan_applications.id` |
| `model_version_id` | bigint (FK) | References `model_versions.id` |
| `result` | varchar | `APPROVED` or `REJECTED` |
| `confidence` | decimal | Probability score (0–1) from the model |
| `created_at` | timestamp | When the prediction was made |

### `feature_importance`

Stores SHAP values for each input feature, explaining the contribution to the prediction.

| Column | Type | Description |
|---|---|---|
| `id` | bigint (PK) | |
| `prediction_id` | bigint (FK) | References `predictions.id` |
| `feature_name` | varchar | One of: `age`, `income`, `loan_amount`, `credit_score`, `employment_status` |
| `importance_score` | decimal(8,6) | SHAP value — positive pushes toward APPROVED, negative toward REJECTED |
| `explanation_text` | text | Human-readable note (contains SHAP base value) |

### `performance_logs`

Stores results from the automated performance benchmark command.

| Column | Type | Description |
|---|---|---|
| `id` | bigint (PK) | |
| `test_type` | varchar | `full_lineage_100`, `no_lineage_100`, `full_lineage_500` |
| `total_requests` | integer | Number of requests in the test run |
| `total_time_ms` | decimal | Total elapsed time in milliseconds |
| `average_time_ms` | decimal | Average time per request in milliseconds |
| `storage_bytes` | bigint | Bytes written to the database during the test |

---

## The Lineage Pipeline

When an applicant submits a form, the system executes these steps in sequence and records each one in the database:

```
Step 1 — Capture raw input
         The original submitted values are saved before any processing.

Step 2 — Data transformations
         Four transformations are applied and stored:
         - income            → cast to float         (type_conversion)
         - age               → cast to integer        (type_conversion)
         - credit_score      → cast to integer        (type_conversion)
         - employment_status → encoded to integer     (normalization)
           "employed" → 0, "self-employed" → 1,
           "unemployed" → 2, "retired" → 3

Step 3 — Resolve model version
         The latest active model version is selected from model_versions.

Step 4 — Prediction
         The transformed data is sent to Flask POST /predict.
         Flask loads the correct .pkl file and runs the Random Forest.
         Result (APPROVED / REJECTED) and confidence are stored in predictions.
         The loan_applications.status is updated to match.

Step 5 — SHAP explanation
         The same data is sent to Flask POST /explain.
         Flask runs SHAP TreeExplainer and returns a score for each feature.
         Scores are stored in feature_importance.
```

---

## Machine Learning Model

### Algorithm

The model is a **Random Forest Classifier** from scikit-learn. Two versions were trained:

| Version | n_estimators | max_depth | Training accuracy |
|---|---|---|---|
| rf-v1 | 100 | 5 | 96.6% |
| rf-v2 | 200 | 10 | 100.0% |

### Features

The model uses five input features:

| Feature | Type | Description |
|---|---|---|
| `age` | float | Applicant age |
| `income` | float | Annual income in EUR |
| `loan_amount` | float | Requested loan amount |
| `credit_score` | float | Credit score (300–850) |
| `employment_status` | float | Integer-encoded employment category (0–3) |

### Training Data

When no custom training data is provided, the model is trained on 500 synthetically generated samples. The approval score formula used to label the samples is:

```
score = (credit_score - 300) / 550 * 40   ← 40% weight
      + (income / 150,000)          * 30   ← 30% weight
      + (1 - loan_amount / 100,000) * 20   ← 20% weight
      + (age / 65)                  * 10   ← 10% weight
      - 15 (if unemployed)                 ← penalty
```

An application is labeled APPROVED if `score >= 45`.

### Model Versioning

Each trained model is saved as a separate file (`loan_model_rf-v1.pkl`, `loan_model_rf-v2.pkl`). The Flask service loads the appropriate file based on the `version_name` field in the request.

---

## Explainability (SHAP)

After each prediction the system calls Flask `POST /explain`, which uses the **SHAP TreeExplainer** to compute Shapley values.

A SHAP value represents the marginal contribution of each feature to the final prediction:

- **Positive score** — the feature pushed the decision toward APPROVED
- **Negative score** — the feature pushed the decision toward REJECTED

SHAP values are stored in the `feature_importance` table and displayed as a horizontal bar chart on the Lineage page, ranked by absolute influence.

---

## Employment Status Encoding

The `employment_status` field is stored as an integer in the database to be compatible with the machine learning model, which requires numeric input.

| Label | Integer | Description |
|---|---|---|
| `employed` | 0 | Full-time or part-time employment |
| `self-employed` | 1 | Freelance / own business |
| `unemployed` | 2 | Currently without employment |
| `retired` | 3 | Retired |

The encoding is applied by the `HasEmploymentStatus` trait on the `LoanApplication` model. The reverse label is exposed via the `employment_label` attribute appended to all JSON responses.

---

## Getting Started

### Requirements

- PHP 8.4 with Composer
- MySQL
- Python microservice running separately (see [suzana-janeva/loan-lineage-python](https://github.com/suzana-janeva/loan-lineage-python))

### 1. Laravel setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
```

### 2. Python microservice setup

Clone and start the Flask service from its own repository before starting Laravel:

```bash
git clone https://github.com/suzana-janeva/loan-lineage-python
cd loan-lineage-python
pip install flask scikit-learn shap numpy pandas
python app.py
```

### 3. Start Laravel

```bash
PHP_CLI_SERVER_WORKERS=4 php artisan serve --no-reload
```

> **Note:** `PHP_CLI_SERVER_WORKERS=4` is required because the web controller calls the internal API on the same server. Without multiple workers, the server deadlocks waiting for itself.

### 4. Train the initial models

```bash
# Train rf-v1
curl -X POST http://127.0.0.1:8000/api/model-versions \
  -H "Content-Type: application/json" \
  -d '{"version_name":"rf-v1","n_estimators":100,"max_depth":5}'

# Train rf-v2
curl -X POST http://127.0.0.1:8000/api/model-versions \
  -H "Content-Type: application/json" \
  -d '{"version_name":"rf-v2","n_estimators":200,"max_depth":10}'
```

---

## Web Interface

| Page | URL | Description |
|---|---|---|
| New Application | `/` | Form to submit a loan application |
| All Applications | `/applications` | Sortable, paginated table of all applications |
| Result | `/applications/{id}/result` | Decision banner with application details |
| Lineage | `/applications/{id}/lineage` | Full audit trail timeline |

The All Applications table can be sorted ascending/descending by clicking any column header: `#`, `Applicant`, `Age`, `Income`, `Loan Amount`, `Credit Score`, `Employment`, `Submitted`, `Status`.

---

## REST API

### Loan Applications

| Method | Endpoint | Description |
|---|---|---|
| GET | `/api/loans` | List all applications (paginated, sortable) |
| POST | `/api/loans` | Submit a new application (full pipeline) |
| POST | `/api/loans/simple` | Submit without lineage (performance test only) |
| GET | `/api/loans/{id}` | Get one application with predictions |
| GET | `/api/loans/{id}/transformations` | List transformations for an application |
| GET | `/api/loans/{id}/prediction` | Get the prediction for an application |

### Lineage

| Method | Endpoint | Description |
|---|---|---|
| GET | `/api/lineage/{id}` | Full audit trail for one application |

### Model Versions

| Method | Endpoint | Description |
|---|---|---|
| GET | `/api/model-versions` | List all model versions |
| POST | `/api/model-versions` | Train and register a new model version |

### Predictions & Explanations

| Method | Endpoint | Description |
|---|---|---|
| GET | `/api/predictions` | List all predictions |
| GET | `/api/predictions/{id}/feature-importance` | SHAP scores for one prediction |

---

## Performance Benchmark

```bash
php artisan test:performance
```

Measures the cost of full lineage recording vs. a simple insert across three scenarios:

| Test | Requests | What it measures |
|---|---|---|
| Full lineage | 100 | Complete pipeline including Flask calls and all DB writes |
| No lineage | 100 | Simple insert only — no transformations, no Flask |
| High load | 500 | Full pipeline under sustained load |

Example results:

| Test | Avg/request |
|---|---|
| Full lineage | ~201 ms |
| No lineage | ~121 ms |
| Overhead | +79 ms (+65.4%) |

The overhead represents the cost of transparency: recording 4 transformations, calling Flask for prediction and explanation, and storing SHAP values adds approximately 65% extra time per request compared to a plain database write.

---

## License

MIT
