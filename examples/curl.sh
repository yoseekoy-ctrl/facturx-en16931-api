#!/usr/bin/env bash
# Factur-X & EN 16931 Compliance API — cURL Examples
# RapidAPI Hub: https://rapidapi.com/yohdigital/api/factur-x-en-16931-compliance-api1
#
# Usage:
#   export RAPIDAPI_KEY="your_rapidapi_key"
#   bash examples/curl.sh

set -euo pipefail

RAPIDAPI_HOST="${RAPIDAPI_HOST:-factur-x-en-16931-compliance-api1.p.rapidapi.com}"
API_BASE_URL="${FACTURX_API_BASE_URL:-https://${RAPIDAPI_HOST}}"
RAPIDAPI_KEY="${RAPIDAPI_KEY:-}"
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
SAMPLE_XML="${SCRIPT_DIR}/sample-facturx.xml"

if [[ -z "${RAPIDAPI_KEY}" ]]; then
  echo "Error: set RAPIDAPI_KEY before running this script." >&2
  echo "Get a free key (50 req/month) at: https://rapidapi.com/yohdigital/api/factur-x-en-16931-compliance-api1" >&2
  exit 1
fi

AUTH_HEADERS=(
  -H "X-RapidAPI-Key: ${RAPIDAPI_KEY}"
  -H "X-RapidAPI-Host: ${RAPIDAPI_HOST}"
)

echo "=== 1. Health Check (GET /health) ==="
curl -sS "${API_BASE_URL}/health" "${AUTH_HEADERS[@]}"
echo -e "
"

echo "=== 2. Validate Factur-X EN 16931 XML (POST /v1/validate) ==="
curl -sS -X POST "${API_BASE_URL}/v1/validate" \
  "${AUTH_HEADERS[@]}" \
  -H "Content-Type: application/xml" \
  --data-binary "@${SAMPLE_XML}"
echo -e "
"

echo "=== 3. Extract Normalized JSON (POST /v1/extract) ==="
curl -sS -X POST "${API_BASE_URL}/v1/extract" \
  "${AUTH_HEADERS[@]}" \
  -H "Content-Type: application/xml" \
  --data-binary "@${SAMPLE_XML}"
echo -e "
"

echo "=== 4. Generate Factur-X EN 16931 XML from JSON (POST /v1/generate) ==="
curl -sS -X POST "${API_BASE_URL}/v1/generate" \
  "${AUTH_HEADERS[@]}" \
  -H "Content-Type: application/json" \
  -d '{
    "invoice_number": "FA-2026-0100",
    "type_code": "380",
    "issue_date": "2026-12-23",
    "due_date": "2027-01-22",
    "currency": "EUR",
    "iban": "FR7630006000011234567890189",
    "bic": "AGRIFRPP",
    "seller": {
      "name": "ACME FRANCE SAS",
      "siret": "73282932000074",
      "vat_number": "FR44732829320",
      "address": {
        "line1": "10 Rue de la Paix",
        "postal_code": "75001",
        "city": "Paris",
        "country": "FR"
      }
    },
    "buyer": {
      "name": "CLIENT BRETAGNE SARL",
      "siret": "55210055400013",
      "address": {
        "line1": "5 Avenue de la Gare",
        "postal_code": "29000",
        "city": "Quimper",
        "country": "FR"
      }
    },
    "lines": [
      {
        "name": "Audit Factur-X EN 16931",
        "quantity": 2,
        "unit_code": "DAY",
        "unit_price": 500,
        "vat_rate": 20
      }
    ]
  }'
echo -e "
"

echo "=== 5. Verify French SIRET, VAT & IBAN (GET /v1/verify-company/:siret) ==="
curl -sS "${API_BASE_URL}/v1/verify-company/552049447?vat=FR35552049447&iban=FR7630006000011234567890189" \
  "${AUTH_HEADERS[@]}"
echo ""
