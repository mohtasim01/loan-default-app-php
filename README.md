# Loan Default Risk: End-to-End DevOps & Reproducible Research Capstone (PHP backend edition)

**Author:** Muhammad Mohtasim Abbasi, BSSE-7-A, roll no. 232043, Air University Islamabad
**Repository:** `<ADD YOUR GITHUB URL>` (suggested name `loan-default-app-php`)
**Live URL (AWS EC2):** `<ADD http://EC2-PUBLIC-IP>`

## 1. Research contribution & dataset
| Item | Details |
|---|---|
| Title | Leakage-aware, cost-sensitive and explainable loan default prediction |
| Problem | Public loan-default models report ~90% accuracy, but the dataset has a label-leakage artefact |
| Baseline paper | Khoong et al. (2025), *Financial Institutions Loan Default Prediction Using ML Models*, JWMFP 12. Reproduced within ±0.03 (`docs/paper_vs_ours.csv`) |
| Novel contribution | Leakage audit (bureau `EQUI`/missing LTV rows are 99.98% default; a one-line rule gets 87% accuracy), honest benchmark (XGBoost AUC 0.898 → 0.810), cost-sensitive threshold (recall 0.365 → 0.656, cost −18.9%), TreeSHAP explanations, leakage guard-rail tests |
| Dataset | [Kaggle Loan Default (yasserh)](https://www.kaggle.com/datasets/yasserh/loan-default-dataset), 148,670 × 34, in `dataset/` with a data dictionary |
| Deployed model | Leakage-aware XGBoost v2, threshold 0.17. Test: recall 0.644, precision 0.417, F1 0.506, AUC 0.818 |

Details: `docs/NOVELTY.md`, `docs/LAB2_RESULTS.md`.

## 2. Multi-technology architecture
```
Browser → Frontend (Angular 22 + nginx :80) --/api--> Backend (PHP 8.3 + Apache) --HTTP--> ML service (Flask + XGBoost + TreeSHAP)
                                                       └─ SQLite (users, tokens, prediction records)
```
- **frontend/**: login/register, prediction form, SHAP explanation bars, "My records" list + details. nginx proxies `/api/*` to the PHP container.
- **backend-php/**: PHP REST API (Composer, PHPUnit, PHPStan). Auth with bearer tokens (SHA-256 hashed in DB), 25-field validation, CORS, records. Calls the ML service over the Docker network.
- **ml-service/**: the original Flask/XGBoost model service, now internal only (no host port).

| Endpoint | Auth | Purpose |
|---|---|---|
| `GET /health` | no | PHP + DB + ML status |
| `GET /schema`, `GET /model-info` | no | form schema; model card (proxied from ML) |
| `POST /auth/register`, `/auth/login`, `/auth/logout`; `GET /auth/me` | – / token | user session |
| `POST /predict` | token | validate → ML inference → save record |
| `GET /predictions`, `GET /predictions/{id}` | token | the user's record list / details |

## 3. Local & Docker Compose guide
**Docker Compose (everything, one command):**
```bash
cp .env.example .env                 # runtime config (no secrets are committed)
docker compose up -d --build         # builds and starts ml-service, backend, frontend
docker compose ps
# UI:  http://localhost:8080      API: http://localhost:8000/health
./e2e/run_e2e.sh                     # optional: end-to-end checks (needs curl + python3)
docker compose down                  # stop (add -v to also delete the SQLite volume)
```
Images are tagged `loan-default-{ml,backend,frontend}:${APP_VERSION}` (default `1.0.0`) and `:latest`.

**Without Docker (3 terminals):**
```bash
cd ml-service && pip install -r requirements.txt && python app.py                       # :5000
cd backend-php && composer install && ML_SERVICE_URL=http://127.0.0.1:5000 php -S 127.0.0.1:8000 -t public public/index.php
cd frontend && npm ci && npx ng serve --proxy-config proxy.conf.json                    # :4200 (proxy → :8000)
```
**Tests:** `cd backend-php && composer install && composer lint && composer stan && composer test` · `cd frontend && npm ci && npm run lint && npm run test:ci` · `cd ml-service && python -m pytest -q tests`

## 4. Decoupled & combined CI/CD evidence
| Workflow | Triggers only on | Does |
|---|---|---|
| `.github/workflows/backend-ci.yml` | `backend-php/**`, `ml-service/**` | composer install, `php -l`, PHPStan, PHPUnit, build artifact, pytest |
| `.github/workflows/frontend-ci.yml` | `frontend/**` | npm ci, TypeScript check, unit tests, production build |
| `.github/workflows/integration-e2e.yml` | every push/PR to main/develop | `docker compose up -d --build`, 15 E2E assertions; **deploy job `needs: e2e`** |

Green-check screenshots: _add the three screenshots here_ (`docs/screenshots/ci-backend.png`, `ci-frontend.png`, `ci-e2e.png`).

## 5. AWS EC2 & Ansible proof-of-work
_Fill in with your own evidence:_ instance type/AMI/region, Security Group inbound rules (22, 80, 8000 only), live URL screenshot, `ansible-playbook` output (first run `changed>0`, second run `changed=0`).

EC2 setup (Ubuntu 24.04):
```bash
sudo apt-get update && sudo apt-get install -y docker.io docker-compose-v2 git && sudo usermod -aG docker $USER   # re-login
git clone <your repo> loan-default-app-php && cd loan-default-app-php
cp .env.example .env && sed -i 's/^FRONTEND_PORT=.*/FRONTEND_PORT=80/' .env
docker compose up -d --build
```
Ansible (run on the EC2 host, which has the Docker socket the containers live on):
```bash
sudo apt-get install -y ansible && cd ansible
ansible-galaxy collection install -r requirements.yml
ansible-playbook install_monitoring.yml     # run twice: 2nd run must show changed=0
```
Optional auto-deploy: add repo secrets `EC2_HOST`, `EC2_USER`, `EC2_SSH_KEY`; the deploy job runs only after E2E passes on `main`.

## 6. Research manuscript & citation
[`paper/Journal_Manuscript.pdf`](paper/Journal_Manuscript.pdf) (LaTeX: `paper/main.tex`, `body.tex`). Target journal: _IEEE (IEEEtran template), confirm yours_.

## Repository layout
```
backend-php/  ml-service/  frontend/  dataset/  ansible/  e2e/  paper/  notebooks/  docs/
.github/workflows/{backend-ci,frontend-ci,integration-e2e}.yml   compose.yaml   .env.example
```
Disclaimer: research/teaching prototype, not a real credit decision tool.
