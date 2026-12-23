"""Factur-X & EN 16931 Compliance API — Python 3.9+ Client (zero dependencies).

RapidAPI Hub: https://rapidapi.com/yohdigital/api/factur-x-en-16931-compliance-api1

Usage:
    RAPIDAPI_KEY="your_rapidapi_key" python3 examples/python/facturx_client.py
"""

from __future__ import annotations

import json
import os
import sys
from pathlib import Path
from typing import Any
from urllib.error import HTTPError
from urllib.parse import quote, urlencode
from urllib.request import Request, urlopen

RAPIDAPI_HOST = os.getenv(
    "RAPIDAPI_HOST", "factur-x-en-16931-compliance-api1.p.rapidapi.com"
)
API_BASE_URL = os.getenv("FACTURX_API_BASE_URL", f"https://{RAPIDAPI_HOST}")
RAPIDAPI_KEY = os.getenv("RAPIDAPI_KEY", "")


class FacturXClient:
    """Lightweight client for the Factur-X & EN 16931 Compliance API."""

    def __init__(
        self,
        api_key: str = RAPIDAPI_KEY,
        host: str = RAPIDAPI_HOST,
        base_url: str = API_BASE_URL,
        timeout: int = 15,
    ) -> None:
        if not api_key:
            raise ValueError(
                "Missing RAPIDAPI_KEY. Subscribe (free tier available) at: "
                "https://rapidapi.com/yohdigital/api/factur-x-en-16931-compliance-api1"
            )
        self.base_url = base_url.rstrip("/")
        self.timeout = timeout
        self.headers = {
            "X-RapidAPI-Key": api_key,
            "X-RapidAPI-Host": host,
        }

    def _request(
        self,
        method: str,
        path: str,
        payload: dict[str, Any] | None = None,
    ) -> dict[str, Any]:
        headers = dict(self.headers)
        data = None
        if payload is not None:
            data = json.dumps(payload).encode("utf-8")
            headers["Content-Type"] = "application/json"

        req = Request(
            f"{self.base_url}{path}",
            data=data,
            headers=headers,
            method=method,
        )
        try:
            with urlopen(req, timeout=self.timeout) as resp:
                return json.loads(resp.read().decode("utf-8"))
        except HTTPError as exc:
            body = exc.read().decode("utf-8", errors="replace")
            raise RuntimeError(f"HTTP {exc.code}: {body}") from exc

    def validate_xml(self, xml: str) -> dict[str, Any]:
        return self._request("POST", "/v1/validate", {"xml": xml})

    def validate_pdf_base64(self, pdf_base64: str) -> dict[str, Any]:
        return self._request("POST", "/v1/validate", {"pdf_base64": pdf_base64})

    def extract_xml(self, xml: str) -> dict[str, Any]:
        return self._request("POST", "/v1/extract", {"xml": xml})

    def generate_invoice(self, invoice_data: dict[str, Any]) -> dict[str, Any]:
        return self._request("POST", "/v1/generate", invoice_data)

    def verify_company(
        self,
        siret: str,
        vat: str | None = None,
        iban: str | None = None,
    ) -> dict[str, Any]:
        params = {k: v for k, v in (("vat", vat), ("iban", iban)) if v}
        query = f"?{urlencode(params)}" if params else ""
        return self._request("GET", f"/v1/verify-company/{quote(siret)}{query}")


def main() -> None:
    try:
        client = FacturXClient()
    except ValueError as err:
        print(f"Error: {err}", file=sys.stderr)
        sys.exit(1)

    sample_path = Path(__file__).resolve().parent.parent / "sample-facturx.xml"
    sample_xml = sample_path.read_text(encoding="utf-8")

    print("1. Validating sample-facturx.xml...")
    validation = client.validate_xml(sample_xml)
    print(
        json.dumps(
            {
                "valid": validation["valid"],
                "profile": validation["profile"],
                "score": validation["score"],
                "errors": len(validation["errors"]),
            },
            indent=2,
        )
    )

    print("\n2. Extracting normalized JSON...")
    extracted = client.extract_xml(sample_xml)
    print(
        json.dumps(
            {
                "invoice_number": extracted["invoice_number"],
                "seller": extracted["seller"]["name"],
                "buyer": extracted["buyer"]["name"],
                "total_ttc": extracted["totals"]["total_ttc"],
            },
            indent=2,
        )
    )

    print("\n3. Generating Factur-X EN 16931 XML...")
    generated = client.generate_invoice(
        {
            "invoice_number": "FA-2026-0100",
            "issue_date": "2026-12-23",
            "due_date": "2027-01-22",
            "currency": "EUR",
            "seller": {
                "name": "ACME FRANCE SAS",
                "siret": "73282932000074",
                "vat_number": "FR44732829320",
                "address": {
                    "line1": "10 Rue de la Paix",
                    "postal_code": "75001",
                    "city": "Paris",
                    "country": "FR",
                },
            },
            "buyer": {
                "name": "CLIENT BRETAGNE SARL",
                "siret": "55210055400013",
                "address": {
                    "line1": "5 Avenue de la Gare",
                    "postal_code": "29000",
                    "city": "Quimper",
                    "country": "FR",
                },
            },
            "lines": [
                {
                    "name": "Audit Factur-X EN 16931",
                    "quantity": 2,
                    "unit_code": "DAY",
                    "unit_price": 500,
                    "vat_rate": 20,
                }
            ],
        }
    )
    print(
        json.dumps(
            {
                "profile": generated["profile"],
                "totals": generated["totals"],
                "self_valid": generated["validation"]["valid"],
            },
            indent=2,
        )
    )

    print("\n4. Verifying French company (SIREN 552049447)...")
    company = client.verify_company(
        "552049447",
        vat="FR35552049447",
        iban="FR7630006000011234567890189",
    )
    print(
        json.dumps(
            {
                "legal_name": company["registry"]["legal_name"],
                "is_active": company["registry"]["is_active"],
                "expected_fr_vat": company["vat"]["expected_fr_vat"],
                "compliant": company["compliant"],
            },
            indent=2,
        )
    )


if __name__ == "__main__":
    main()
