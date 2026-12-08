# Growjo company data

Estimated annual revenue and employee counts for a buyer's organization, shown on
the vendor's **Buyer enquiries** screen so the vendor can size a prospect before
the qualification meeting.

Growjo appears in two places on the platform:

1. A reference link in the site footer, beside the MIT Living Wage Calculator.
2. An on-demand lookup on each buyer lead, backed by the Growjo Company Data API.

The link is live now. The lookup ships dormant and switches itself on as soon as a
licensed API key is in `.env`.

---

## 1. Switching the lookup on

Growjo licenses the Company Data API; it is not a self-service signup. Request a
key from Growjo, then set it:

```
GROWJO_API_KEY=your-licensed-key
GROWJO_API_ENDPOINT=https://growjo.com/api
GROWJO_CACHE_DAYS=30
```

Run `php artisan migrate --force` and `php artisan config:clear` on deploy.

Until `GROWJO_API_KEY` is set:

- `GrowjoService::enabled()` returns false.
- No HTTP call is ever made.
- The lookup form stays off the buyer-lead screen.
- A posted lookup returns the message "Company lookups are not switched on yet."

Nothing else in the platform changes while the key is absent.

---

## 2. How a lookup works

Growjo keys its data on a company's **root domain**, not its name. For each lead:

1. The vendor may type the buyer's website. Domains, full URLs, and email
   addresses are all accepted and reduced to a bare registrable domain.
2. If nothing is typed, the buyer's work email supplies the domain.
3. Personal mailboxes (Gmail, Outlook, Yahoo and the rest of
   `GrowjoService::CONSUMER_MAILBOXES`) are refused, because the mailbox domain
   describes the mailbox and not the buyer. The vendor is asked for the company
   website instead.

The request is `GET {GROWJO_API_ENDPOINT}?url={domain}&api_key={key}`.

Results are written to the lead (`company_intel_domain`, `company_intel`,
`company_intel_at`) and cached for `GROWJO_CACHE_DAYS`.

### Why the lookup is a button and not automatic

Two reasons, both deliberate:

1. **Every Growjo call is billed.** The vendor decides which leads are worth one,
   rather than the platform spending a call on every enquiry that arrives.
2. **A lead list must not wait on a third party to paint.** Figures are persisted
   on the lead, so rendering the list makes no outbound calls.

Re-running a lookup on the domain already recorded clears the cached snapshot
first, so **Refresh company estimate** really does fetch again.

The route is rate limited to 20 requests per minute per vendor, and a lead
belonging to another vendor returns 404.

---

## 3. Field names

Growjo's published example returns `estimated_revenues` and `employees`, plus an
employee-growth figure. Their own company pages and third-party mirrors have used
`estimated_revenue`, `employee_count`, and `employee_growth_pct` for the same
values, and there is no published schema to settle it.

`GrowjoService::parse()` therefore reads each value from any of the names it has
appeared under, unwraps a `data` / `company` / `result` envelope, and takes the
first record when the payload is a list. A response carrying neither revenue nor
headcount is treated as "no match" rather than stored as a blank estimate.

**Verify the field names against a live response once the key is in place.** If
Growjo returns a name not in the list, add it to the relevant array in
`parse()`; no other code needs to change.

---

## 4. Reading the figures

Growjo's revenue, headcount and growth numbers are **modelled estimates, not
filed accounts**. The same company can show different figures across Growjo's own
pages and dates, and smaller or privately held buyers are often absent from the
index altogether.

The screen says so next to every figure. Use them as a qualification sizing
signal. Never price from them, and never let them reach a buyer-facing report as
though they were verified financials. GASQ's own cost methodology is unaffected
by this integration: nothing here feeds Cost to Protect™, bill rates, or any
estimate total.

---

## 5. Files

| Concern | File |
|---|---|
| API client, domain handling, caching | `app/Services/GrowjoService.php` |
| Credentials and cache window | `config/services.php` (`services.growjo`) |
| Lookup action | `app/Http/Controllers/VendorBuyerLeadController@lookupCompany` |
| Route | `vendor-buyer-leads.company-intel` in `routes/web.php` |
| Stored figures | `2026_12_08_120000_add_company_intel_to_vendor_buyer_leads.php` |
| Screen | `resources/views/vendor-buyer-leads/index.blade.php` |
| Footer link | `resources/views/partials/site-footer.blade.php` |

Validation: `vendor/bin/phpunit tests/Feature/GrowjoCompanyDataTest.php`.
