# Factur-X & EN 16931 Compliance API

[![RapidAPI Hub](https://img.shields.io/badge/RapidAPI-Live%20on%20Hub-0055DA?logo=rapidapi&logoColor=white)](https://rapidapi.com/yohdigital/api/factur-x-en-16931-compliance-api1)
[![Standard](https://img.shields.io/badge/Standard-Factur--X%201.0%20%7C%20EN%2016931%20%7C%20ZUGFeRD%202.x-0F766E)](https://facturx-api.yoh-digital.workers.dev/)
[![OpenAPI](https://img.shields.io/badge/OpenAPI-3.0.3-6BA539?logo=openapiinitiative&logoColor=white)](./openapi.yaml)
[![Runtime](https://img.shields.io/badge/Edge-Cloudflare%20Workers-F38020?logo=cloudflare&logoColor=white)](https://facturx-api.yoh-digital.workers.dev/health)
[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg)](./LICENSE)

Deterministic, stateless, zero-storage REST API to **validate**, **extract**, and **generate** **Factur-X 1.0**, **ZUGFeRD 2.x**, and **EN 16931 (UN/CEFACT CII D16B)** electronic invoices — plus verify French **SIRET / SIREN**, intra-EU **VAT**, and **IBAN**.

Built for **France's mandatory B2B e-invoicing reform (2026–2027)**, custom SaaS/ERP platforms, accounting pipelines, **n8n / Make** automations, and AI agents.

- **Get an API Key (Free Tier — 50 req/mo):** [RapidAPI Hub — Factur-X & EN 16931 Compliance API](https://rapidapi.com/yohdigital/api/factur-x-en-16931-compliance-api1)
- **Live Edge Endpoint & Docs:** [facturx-api.yoh-digital.workers.dev](https://facturx-api.yoh-digital.workers.dev/)
- **OpenAPI 3.0 Spec:** [`openapi.yaml`](./openapi.yaml)

---

## Why Developers Use This API

Implementing **EN 16931 / UN/CEFACT CII** XML parsing, PDF/A-3 FlateDecode stream extraction, arithmetic checks, and French company registry verification from scratch takes weeks of brittle boilerplate.

This API handles the technical compliance layer in **one HTTP call**, running on **Cloudflare Workers Edge** with **zero invoice storage** (strictly stateless & GDPR-friendly).

---

## Endpoints

| Method | Path | Description |
| :--- | :--- | :--- |
| `GET` | `/health` | API health status, version, supported standards & endpoint list |
| `POST` | `/v1/validate` | Validate Factur-X / ZUGFeRD XML or embedded PDF/A-3 (`pdf_base64`). Returns compliance score (`0–100`), detected profile, structured errors & warnings |
| `POST` | `/v1/extract` | Extract normalized, flat JSON (seller, buyer, SIRET/SIREN, VAT, lines, VAT breakdown, totals, IBAN/BIC) from XML or PDF/A-3 |
| `POST` | `/v1/generate` | Generate compliant **Factur-X EN 16931** (`urn:cen.eu:en16931:2017`) CII XML from JSON with automatic VAT & total calculation + self-validation |
| `GET` | `/v1/verify-company/{siret}` | Verify French SIRET/SIREN (Luhn + official `recherche-entreprises.api.gouv.fr` registry), compute expected FR intra-EU VAT, and optionally validate `vat` & `iban` (ISO 13616 mod-97) |

### Supported Factur-X / ZUGFeRD Profiles

`MINIMUM` · `BASIC WL` · `BASIC` · `EN 16931` · `EXTENDED`

---

## Quickstart

### 1. cURL (Validate a Factur-X XML)

```bash
export RAPIDAPI_KEY="YOUR_RAPIDAPI_KEY"

curl -X POST "https://factur-x-en-16931-compliance-api1.p.rapidapi.com/v1/validate" \
  -H "X-RapidAPI-Key: ${RAPIDAPI_KEY}" \
  -H "X-RapidAPI-Host: factur-x-en-16931-compliance-api1.p.rapidapi.com" \
  -H "Content-Type: application/xml" \
  --data-binary "@examples/sample-facturx.xml"
```

### 2. Node.js (ESM, zero dependencies)

```js
const res = await fetch(
  "https://factur-x-en-16931-compliance-api1.p.rapidapi.com/v1/verify-company/552049447?vat=FR35552049447",
  {
    headers: {
      "X-RapidAPI-Key": process.env.RAPIDAPI_KEY,
      "X-RapidAPI-Host": "factur-x-en-16931-compliance-api1.p.rapidapi.com",
    },
  }
);
console.log(await res.json());
```

### 3. Ready-to-Run Examples in This Repository

| Language / Tool | File | Notes |
| :--- | :--- | :--- |
| Sample EN 16931 XML | [`examples/sample-facturx.xml`](./examples/sample-facturx.xml) | Validated live against `/v1/validate` (score `100/100`) |
| Bash / cURL | [`examples/curl.sh`](./examples/curl.sh) | Uses standard `curl` |
| Node.js 18+ (ESM) | [`examples/node/index.mjs`](./examples/node/index.mjs) | Zero dependencies (native `fetch`) |
| Python 3.9+ | [`examples/python/facturx_client.py`](./examples/python/facturx_client.py) | Zero dependencies (`urllib.request`) |
| PHP 8+ | [`examples/php/facturx_client.php`](./examples/php/facturx_client.php) | Uses `ext-curl` |

---

## Pricing (RapidAPI Hub)

| Plan | Price | Monthly Quota | Ideal For |
| :--- | :--- | :--- | :--- |
| **BASIC** | **$0 / month** | 50 requests / month | Prototyping, integration tests, sandbox |
| **PRO** | **$9 / month** | 2,500 requests / month | Indie SaaS, freelance tools, n8n/Make workflows |
| **ULTRA** | **$29 / month** | 15,000 requests / month | Growing B2B SaaS, custom ERPs, accounting apps |
| **MEGA** | **$79 / month** | 60,000 requests / month | High-volume invoice pipelines & multi-tenant platforms |

[Subscribe on RapidAPI Hub →](https://rapidapi.com/yohdigital/api/factur-x-en-16931-compliance-api1)

---

## FAQ

- **Is this API a PDP / PA (Plateforme de Dématérialisation Partenaire)?**
  No. This is a **technical compliance & conversion API** (validation, XML/PDF-A3 extraction, EN 16931 generation, SIRET/VAT/IBAN checks). It prepares and verifies your invoices *before* transmission to a certified PDP/PA or Chorus Pro.
- **Are invoices stored on your servers?**
  No. Processing is **100% stateless in memory** on Cloudflare Workers Edge. No XML, PDF, or invoice data is ever persisted.
- **Can I send a PDF/A-3 directly instead of XML?**
  Yes. Both `POST /v1/validate` and `POST /v1/extract` accept JSON `{ "pdf_base64": "..." }` and automatically extract embedded Factur-X / ZUGFeRD XML streams (including FlateDecode-compressed attachments).

---

## 🇫🇷 Version Française — Réforme Facturation Électronique 2026–2027

Cette API REST est conçue pour les **développeurs, éditeurs SaaS, ERP internes et intégrateurs (n8n, Make, agents IA)** devant rendre leur outil conforme à la norme européenne **EN 16931** et au format **Factur-X 1.0 / ZUGFeRD 2.x** sans réécrire un moteur XML complet :

- **Validation conforme EN 16931** (`POST /v1/validate`) : détection automatique du profil (`MINIMUM`, `BASIC WL`, `BASIC`, `EN 16931`, `EXTENDED`), contrôle des mentions obligatoires (BT), cohérence arithmétique (`HT + TVA = TTC`), score de conformité sur 100.
- **Extraction JSON normalisée** (`POST /v1/extract`) : transforme un XML Factur-X ou un **PDF/A-3** (en base64) en JSON plat prêt pour votre comptabilité.
- **Génération XML Factur-X EN 16931** (`POST /v1/generate`) : génère un fichier CII conforme depuis un simple JSON avec calcul automatique des totaux, ventilation TVA et auto-validation.
- **Vérification d'entreprise française** (`GET /v1/verify-company/{siret}`) : contrôle Luhn SIRET/SIREN, interrogation du registre officiel `recherche-entreprises.api.gouv.fr`, calcul de la TVA intracommunautaire attendue et vérification d'IBAN (modulo 97).
- **Zéro stockage (RGPD)** : traitement 100 % stateless en mémoire sur Cloudflare Workers Edge.

👉 **Tester gratuitement (50 requêtes/mois) sur [RapidAPI Hub](https://rapidapi.com/yohdigital/api/factur-x-en-16931-compliance-api1)**.

---

## License

MIT — see [`LICENSE`](./LICENSE).
