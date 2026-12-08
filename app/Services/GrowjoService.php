<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Growjo Company Data API client: estimated annual revenue and employee counts
 * for a buyer's organization.
 *
 * Every lookup is a no-op until GROWJO_API_KEY is set, so this ships dormant and
 * activates the moment the licensed key lands in .env.
 *
 * Growjo keys its data on a company's root domain, not its name, so a lookup
 * needs a domain. domainFor() derives one from the buyer's work email when the
 * vendor has not typed one, and refuses the free mailbox providers, whose domain
 * describes the mailbox rather than the buyer.
 *
 * The figures are Growjo's estimates, not audited financials. Everything this
 * returns carries that caveat through to the screen so nobody prices from it as
 * though it were filed accounts.
 */
class GrowjoService
{
    /**
     * Mailboxes whose domain says nothing about the buyer's company.
     *
     * @var list<string>
     */
    public const CONSUMER_MAILBOXES = [
        'gmail.com', 'googlemail.com', 'yahoo.com', 'ymail.com', 'hotmail.com',
        'outlook.com', 'live.com', 'msn.com', 'aol.com', 'icloud.com', 'me.com',
        'mac.com', 'protonmail.com', 'proton.me', 'gmx.com', 'mail.com',
        'zoho.com', 'yandex.com', 'comcast.net', 'verizon.net', 'sbcglobal.net',
        'att.net', 'bellsouth.net', 'cox.net', 'charter.net', 'roadrunner.com',
        'btinternet.com', 'rogers.com', 'shaw.ca', 'sympatico.ca',
    ];

    public function enabled(): bool
    {
        return filled(config('services.growjo.key')) && filled(config('services.growjo.endpoint'));
    }

    /**
     * The root domain to look a buyer up by, or null when there is nothing usable.
     *
     * Accepts a typed domain, a pasted URL, or a work email address.
     */
    public function domainFor(?string $candidate, ?string $email = null): ?string
    {
        foreach ([$candidate, $email] as $value) {
            $domain = $this->normalizeDomain($value);
            if ($domain !== null) {
                return $domain;
            }
        }

        return null;
    }

    /**
     * Growjo's snapshot for a root domain, or null when disabled, unknown, or the
     * call fails. Cached for services.growjo.cache_days because every call is billed.
     *
     * @return array{domain: string, company: ?string, revenue: ?string, employees: ?int, employeeGrowth: ?string, profileUrl: ?string, checkedAt: string}|null
     */
    public function lookup(string $domain): ?array
    {
        $domain = $this->normalizeDomain($domain);
        if ($domain === null || ! $this->enabled()) {
            return null;
        }

        $cacheKey = 'growjo.company.'.sha1($domain);
        $days = max(1, (int) config('services.growjo.cache_days', 30));

        $snapshot = Cache::get($cacheKey);
        if (is_array($snapshot)) {
            return $snapshot;
        }

        try {
            $response = Http::connectTimeout(4)->timeout(12)
                ->acceptJson()
                ->get((string) config('services.growjo.endpoint'), [
                    'url' => $domain,
                    'api_key' => (string) config('services.growjo.key'),
                ]);
        } catch (\Throwable $e) {
            Log::warning('Growjo lookup failed to reach the API.', ['domain' => $domain, 'reason' => $e->getMessage()]);

            return null;
        }

        if (! $response->successful()) {
            Log::warning('Growjo lookup returned an error.', ['domain' => $domain, 'status' => $response->status()]);

            return null;
        }

        $snapshot = $this->parse($domain, $response->json());
        if ($snapshot === null) {
            return null;
        }

        Cache::put($cacheKey, $snapshot, now()->addDays($days));

        return $snapshot;
    }

    /** Drop a cached snapshot so the next lookup spends a fresh call. */
    public function forget(string $domain): void
    {
        $domain = $this->normalizeDomain($domain);
        if ($domain !== null) {
            Cache::forget('growjo.company.'.sha1($domain));
        }
    }

    /**
     * Read the figures out of a Growjo payload.
     *
     * Growjo's published example returns estimated_revenues and employees, but the
     * field names have moved between their own example and their company pages, so
     * each value is read from any of the names it has appeared under. A payload
     * carrying neither revenue nor headcount is treated as "no match".
     *
     * @return array{domain: string, company: ?string, revenue: ?string, employees: ?int, employeeGrowth: ?string, profileUrl: ?string, checkedAt: string}|null
     */
    private function parse(string $domain, mixed $payload): ?array
    {
        if (! is_array($payload)) {
            return null;
        }

        // Some responses wrap the record in a single-item list or a data envelope.
        foreach (['data', 'company', 'result'] as $envelope) {
            if (isset($payload[$envelope]) && is_array($payload[$envelope])) {
                $payload = $payload[$envelope];
            }
        }
        if (array_is_list($payload)) {
            $payload = is_array($payload[0] ?? null) ? $payload[0] : [];
        }

        $revenue = $this->firstValue($payload, ['estimated_revenues', 'estimated_revenue', 'revenue', 'Estimated Revenues', 'Revenue']);
        $employees = $this->firstValue($payload, ['employees', 'employee_count', 'current_employees', 'Employees']);
        $growth = $this->firstValue($payload, ['employee_growth', 'employee_growth_pct', 'Employee Growth', 'employee_growth_percent']);
        $name = $this->firstValue($payload, ['company_name', 'name', 'company', 'Company Name']);

        $employees = $this->toHeadcount($employees);
        $revenue = $this->toText($revenue);

        if ($revenue === null && $employees === null) {
            return null;
        }

        return [
            'domain' => $domain,
            'company' => $this->toText($name),
            'revenue' => $revenue,
            'employees' => $employees,
            'employeeGrowth' => $this->toGrowth($growth),
            'profileUrl' => $this->profileUrl($this->toText($name)),
            'checkedAt' => now('UTC')->toIso8601String(),
        ];
    }

    /** @param  array<string, mixed>  $payload */
    private function firstValue(array $payload, array $keys): mixed
    {
        foreach ($keys as $key) {
            if (isset($payload[$key]) && $payload[$key] !== '' && $payload[$key] !== []) {
                return $payload[$key];
            }
        }

        return null;
    }

    /** A short scalar, trimmed, or null. Rejects arrays and over-long junk. */
    private function toText(mixed $value): ?string
    {
        if (is_int($value) || is_float($value)) {
            $value = (string) $value;
        }
        if (! is_string($value)) {
            return null;
        }
        $value = trim($value);

        return ($value === '' || mb_strlen($value) > 120) ? null : $value;
    }

    /** Headcount as a positive integer, from "1,200", "1200" or 1200. */
    private function toHeadcount(mixed $value): ?int
    {
        if (is_string($value)) {
            $value = str_replace([',', ' '], '', $value);
        }
        if (! is_numeric($value)) {
            return null;
        }
        $count = (int) $value;

        return ($count > 0 && $count < 100_000_000) ? $count : null;
    }

    /** Growth as Growjo prints it, normalized to a trailing percent sign. */
    private function toGrowth(mixed $value): ?string
    {
        $growth = $this->toText($value);
        if ($growth === null) {
            return null;
        }

        return str_contains($growth, '%') ? $growth : (is_numeric($growth) ? $growth.'%' : $growth);
    }

    /** Growjo's public profile page for a company name, when one can be built. */
    private function profileUrl(?string $name): ?string
    {
        $base = (string) config('services.growjo.profile_url');
        if ($name === null || $base === '') {
            return null;
        }

        return $base.rawurlencode($name);
    }

    /**
     * A bare registrable domain from a domain, URL or email address.
     *
     * Returns null for consumer mailboxes, bare hostnames with no dot, and
     * anything that is not a plausible domain.
     */
    private function normalizeDomain(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        if (str_contains($value, '@')) {
            $value = (string) substr($value, strrpos($value, '@') + 1);
        } elseif (str_contains($value, '//')) {
            $value = (string) parse_url($value, PHP_URL_HOST);
        } elseif (str_contains($value, '/')) {
            $value = (string) strstr($value, '/', true);
        }

        $value = strtolower(trim($value, ". \t\n\r\0\x0B"));
        $value = preg_replace('/^www\./', '', $value) ?? '';

        if (! preg_match('/^(?=.{4,253}$)[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)*\.[a-z]{2,24}$/', $value)) {
            return null;
        }

        return in_array($value, self::CONSUMER_MAILBOXES, true) ? null : $value;
    }
}
