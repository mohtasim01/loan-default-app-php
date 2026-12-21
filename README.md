# Loan Default Risk: End-to-End DevOps & Reproducible Research Capstone (PHP backend edition)

**Author:** Muhammad Mohtasim Abbasi, BSSE-7-A, roll no. 232043, Air University Islamabad
**Repository:** https://github.com/mohtasim01/loan-default-app-php
**Live URL (AWS EC2):** http://13.210.201.185 (AWS EC2, region ap-southeast-2 Sydney)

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

Green-check screenshots:

![Integration E2E green runs](docs/screenshots/ci-integration-e2e.png)

_Backend CI and Frontend CI screenshots: to be added (`docs/screenshots/ci-backend.png`, `ci-frontend.png`)._

![Repository on main](docs/screenshots/github-repo-main.png)

## 5. AWS EC2 & Ansible proof-of-work
- **Instance:** Ubuntu 26.04 LTS, region `ap-southeast-2` (Sydney), 20 GiB gp3. Public IPv4 **13.210.201.185**.
- **Security Group (least privilege):** 22 (SSH, my IP only), 80 (HTTP), 8000 (PHP API).
- **Measured on the instance:** `/health` 5.3 ms; `/predict` median 16.8 ms (5 requests: 14.3 to 17.2 ms).

| Evidence | Screenshot |
|---|---|
| Security Group inbound rules | ![sg](docs/screenshots/aws-01-security-group-inbound-rules.png) |
| SSH into the EC2 instance | ![ssh](docs/screenshots/aws-02-ssh-login-ec2.png) |
| `docker compose ps` on EC2 (3 services up) | ![ps](docs/screenshots/aws-03-docker-compose-ps.png) |
| Live site on the public IP | ![live](docs/screenshots/aws-04-live-site-public-ip.png) |
| Live research result: low risk | ![low](docs/screenshots/aws-05-prediction-low-risk.png) |
| Live research result: high risk | ![high](docs/screenshots/aws-06-prediction-high-risk.png) |
| Latency measurements | ![lat](docs/screenshots/aws-07-latency-metrics.png) |
| Ansible run 1 (packages installed, `changed>0`) | ![a1](docs/screenshots/ansible-01-run-changed.png) |
| Ansible run 2 (idempotent, `changed=0` on all 3 containers) | ![a2](docs/screenshots/ansible-02-run-idempotent.png) |

EC2 setup (Ubuntu 24.04 / 26.04):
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
