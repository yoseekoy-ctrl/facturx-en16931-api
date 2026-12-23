<?php
/**
 * Factur-X & EN 16931 Compliance API — PHP 8+ Client (cURL)
 * RapidAPI Hub: https://rapidapi.com/yohdigital/api/factur-x-en-16931-compliance-api1
 *
 * Usage:
 *   RAPIDAPI_KEY="your_rapidapi_key" php examples/php/facturx_client.php
 */

declare(strict_types=1);

final class FacturXClient
{
    private string $baseUrl;
    private string $apiKey;
    private string $host;

    public function __construct(
        string $apiKey,
        string $host = 'factur-x-en-16931-compliance-api1.p.rapidapi.com',
        ?string $baseUrl = null
    ) {
        if ($apiKey === '') {
            throw new InvalidArgumentException(
                'Missing RAPIDAPI_KEY. Subscribe at https://rapidapi.com/yohdigital/api/factur-x-en-16931-compliance-api1'
            );
        }
        $this->apiKey = $apiKey;
        $this->host = $host;
        $this->baseUrl = rtrim($baseUrl ?? "https://{$host}", '/');
    }

    /**
     * @param array<string, mixed>|null $payload
     * @return array<string, mixed>
     */
    private function request(string $method, string $path, ?array $payload = null): array
    {
        $ch = curl_init($this->baseUrl . $path);
        if ($ch === false) {
            throw new RuntimeException('Failed to initialize cURL.');
        }

        $headers = [
            "X-RapidAPI-Key: {$this->apiKey}",
            "X-RapidAPI-Host: {$this->host}",
        ];

        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
        ]);

        if ($payload !== null) {
            $json = json_encode($payload, JSON_THROW_ON_ERROR);
            $headers[] = 'Content-Type: application/json';
            curl_setopt($ch, CURLOPT_POSTFIELDS, $json);
        }

        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($body === false) {
            throw new RuntimeException("cURL error: {$error}");
        }

        /** @var array<string, mixed> $decoded */
        $decoded = json_decode((string) $body, true, 512, JSON_THROW_ON_ERROR);
        if ($status >= 400) {
            throw new RuntimeException("HTTP {$status}: {$body}");
        }

        return $decoded;
    }

    /** @return array<string, mixed> */
    public function validateXml(string $xml): array
    {
        return $this->request('POST', '/v1/validate', ['xml' => $xml]);
    }

    /** @return array<string, mixed> */
    public function extractXml(string $xml): array
    {
        return $this->request('POST', '/v1/extract', ['xml' => $xml]);
    }

    /**
     * @param array<string, mixed> $invoice
     * @return array<string, mixed>
     */
    public function generateInvoice(array $invoice): array
    {
        return $this->request('POST', '/v1/generate', $invoice);
    }

    /** @return array<string, mixed> */
    public function verifyCompany(string $siret, ?string $vat = null, ?string $iban = null): array
    {
        $query = http_build_query(array_filter([
            'vat' => $vat,
            'iban' => $iban,
        ], static fn ($v) => $v !== null && $v !== ''));

        $suffix = $query !== '' ? "?{$query}" : '';
        return $this->request('GET', '/v1/verify-company/' . rawurlencode($siret) . $suffix);
    }
}

if (PHP_SAPI === 'cli' && realpath($argv[0] ?? '') === __FILE__) {
    $apiKey = (string) (getenv('RAPIDAPI_KEY') ?: '');
    $host = (string) (getenv('RAPIDAPI_HOST') ?: 'factur-x-en-16931-compliance-api1.p.rapidapi.com');
    $baseUrl = getenv('FACTURX_API_BASE_URL') ?: null;

    if ($apiKey === '') {
        fwrite(STDERR, "Error: set RAPIDAPI_KEY before running this script.\n");
        exit(1);
    }

    $client = new FacturXClient($apiKey, $host, $baseUrl);
    $sampleXml = file_get_contents(__DIR__ . '/../sample-facturx.xml');
    if ($sampleXml === false) {
        fwrite(STDERR, "Error: unable to read sample-facturx.xml\n");
        exit(1);
    }

    echo "1. Validating sample-facturx.xml...\n";
    $validation = $client->validateXml($sampleXml);
    echo json_encode([
        'valid' => $validation['valid'] ?? null,
        'profile' => $validation['profile'] ?? null,
        'score' => $validation['score'] ?? null,
    ], JSON_PRETTY_PRINT) . "\n\n";

    echo "2. Extracting normalized JSON...\n";
    $extracted = $client->extractXml($sampleXml);
    echo json_encode([
        'invoice_number' => $extracted['invoice_number'] ?? null,
        'seller' => $extracted['seller']['name'] ?? null,
        'buyer' => $extracted['buyer']['name'] ?? null,
        'total_ttc' => $extracted['totals']['total_ttc'] ?? null,
    ], JSON_PRETTY_PRINT) . "\n\n";

    echo "3. Generating Factur-X EN 16931 XML...\n";
    $generated = $client->generateInvoice([
        'invoice_number' => 'FA-2026-0100',
        'issue_date' => '2026-12-23',
        'due_date' => '2027-01-22',
        'currency' => 'EUR',
        'seller' => [
            'name' => 'ACME FRANCE SAS',
            'siret' => '73282932000074',
            'vat_number' => 'FR44732829320',
            'address' => [
                'line1' => '10 Rue de la Paix',
                'postal_code' => '75001',
                'city' => 'Paris',
                'country' => 'FR',
            ],
        ],
        'buyer' => [
            'name' => 'CLIENT BRETAGNE SARL',
            'siret' => '55210055400013',
            'address' => [
                'line1' => '5 Avenue de la Gare',
                'postal_code' => '29000',
                'city' => 'Quimper',
                'country' => 'FR',
            ],
        ],
        'lines' => [
            [
                'name' => 'Audit Factur-X EN 16931',
                'quantity' => 2,
                'unit_code' => 'DAY',
                'unit_price' => 500,
                'vat_rate' => 20,
            ],
        ],
    ]);
    echo json_encode([
        'profile' => $generated['profile'] ?? null,
        'totals' => $generated['totals'] ?? null,
        'self_valid' => $generated['validation']['valid'] ?? null,
    ], JSON_PRETTY_PRINT) . "\n\n";

    echo "4. Verifying French company (SIREN 552049447)...\n";
    $company = $client->verifyCompany('552049447', 'FR35552049447', 'FR7630006000011234567890189');
    echo json_encode([
        'legal_name' => $company['registry']['legal_name'] ?? null,
        'is_active' => $company['registry']['is_active'] ?? null,
        'expected_fr_vat' => $company['vat']['expected_fr_vat'] ?? null,
        'compliant' => $company['compliant'] ?? null,
    ], JSON_PRETTY_PRINT) . "\n";
}
