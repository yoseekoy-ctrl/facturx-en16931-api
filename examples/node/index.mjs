/**
 * Factur-X & EN 16931 Compliance API — Node.js (ESM, zero dependencies, Node 18+)
 * RapidAPI Hub: https://rapidapi.com/yohdigital/api/factur-x-en-16931-compliance-api1
 *
 * Usage:
 *   RAPIDAPI_KEY="your_rapidapi_key" node examples/node/index.mjs
 */

import { readFile } from "node:fs/promises";
import { dirname, resolve } from "node:path";
import { fileURLToPath } from "node:url";

const RAPIDAPI_HOST =
  process.env.RAPIDAPI_HOST || "factur-x-en-16931-compliance-api1.p.rapidapi.com";
const API_BASE_URL =
  process.env.FACTURX_API_BASE_URL || `https://${RAPIDAPI_HOST}`;
const RAPIDAPI_KEY = process.env.RAPIDAPI_KEY || "";

if (!RAPIDAPI_KEY) {
  console.error(
    "Missing RAPIDAPI_KEY environment variable.\nGet a free key at: https://rapidapi.com/yohdigital/api/factur-x-en-16931-compliance-api1"
  );
  process.exit(1);
}

const defaultHeaders = {
  "X-RapidAPI-Key": RAPIDAPI_KEY,
  "X-RapidAPI-Host": RAPIDAPI_HOST,
};

async function apiRequest(path, options = {}) {
  const response = await fetch(`${API_BASE_URL}${path}`, {
    ...options,
    headers: {
      ...defaultHeaders,
      ...(options.headers || {}),
    },
  });

  const data = await response.json();
  if (!response.ok) {
    throw new Error(`HTTP ${response.status}: ${JSON.stringify(data)}`);
  }
  return data;
}

export async function validateXml(xml) {
  return apiRequest("/v1/validate", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ xml }),
  });
}

export async function extractXml(xml) {
  return apiRequest("/v1/extract", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ xml }),
  });
}

export async function generateInvoice(payload) {
  return apiRequest("/v1/generate", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(payload),
  });
}

export async function verifyCompany(siret, { vat, iban } = {}) {
  const params = new URLSearchParams();
  if (vat) params.set("vat", vat);
  if (iban) params.set("iban", iban);
  const query = params.toString() ? `?${params.toString()}` : "";
  return apiRequest(`/v1/verify-company/${encodeURIComponent(siret)}${query}`, {
    method: "GET",
  });
}

async function main() {
  const currentDir = dirname(fileURLToPath(import.meta.url));
  const sampleXml = await readFile(
    resolve(currentDir, "../sample-facturx.xml"),
    "utf8"
  );

  console.log("1. Validating sample-facturx.xml...");
  const validation = await validateXml(sampleXml);
  console.log({
    valid: validation.valid,
    profile: validation.profile,
    score: validation.score,
    errors: validation.errors.length,
  });

  console.log("\n2. Extracting normalized JSON...");
  const extracted = await extractXml(sampleXml);
  console.log({
    invoice_number: extracted.invoice_number,
    seller: extracted.seller?.name,
    buyer: extracted.buyer?.name,
    total_ttc: extracted.totals?.total_ttc,
  });

  console.log("\n3. Generating Factur-X EN 16931 XML...");
  const generated = await generateInvoice({
    invoice_number: "FA-2026-0100",
    issue_date: "2026-12-23",
    due_date: "2027-01-22",
    currency: "EUR",
    seller: {
      name: "ACME FRANCE SAS",
      siret: "73282932000074",
      vat_number: "FR44732829320",
      address: {
        line1: "10 Rue de la Paix",
        postal_code: "75001",
        city: "Paris",
        country: "FR",
      },
    },
    buyer: {
      name: "CLIENT BRETAGNE SARL",
      siret: "55210055400013",
      address: {
        line1: "5 Avenue de la Gare",
        postal_code: "29000",
        city: "Quimper",
        country: "FR",
      },
    },
    lines: [
      {
        name: "Audit Factur-X EN 16931",
        quantity: 2,
        unit_code: "DAY",
        unit_price: 500,
        vat_rate: 20,
      },
    ],
  });
  console.log({
    profile: generated.profile,
    totals: generated.totals,
    self_valid: generated.validation?.valid,
  });

  console.log("\n4. Verifying French company (SIREN 552049447)...");
  const company = await verifyCompany("552049447", {
    vat: "FR35552049447",
    iban: "FR7630006000011234567890189",
  });
  console.log({
    legal_name: company.registry?.legal_name,
    is_active: company.registry?.is_active,
    expected_fr_vat: company.vat?.expected_fr_vat,
    compliant: company.compliant,
  });
}

main().catch((err) => {
  console.error(err);
  process.exit(1);
});
