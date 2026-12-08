<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VendorBuyerLead;
use App\Services\GrowjoService;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Growjo company data: estimated revenue and headcount for a buyer's company.
 *
 * Two rules carry most of the weight here. The integration must stay completely
 * inert until a licensed API key is configured, because it ships before the key
 * exists. And a lookup must only ever be spent deliberately, because Growjo
 * bills per call, so figures are persisted on the lead and cached rather than
 * refetched whenever a page paints.
 */
class GrowjoCompanyDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Mail::fake();
        $this->withoutMiddleware(ValidateCsrfToken::class);
    }

    private function enableGrowjo(): void
    {
        config([
            'services.growjo.key' => 'test-key',
            'services.growjo.endpoint' => 'https://growjo.com/api',
            'services.growjo.cache_days' => 30,
            'services.growjo.profile_url' => 'https://growjo.com/company/',
        ]);
    }

    private function vendor(): User
    {
        return User::factory()->create(['user_type' => 'vendor', 'company' => 'North Security', 'nda_accepted_at' => now()]);
    }

    private function lead(User $vendor, array $overrides = []): VendorBuyerLead
    {
        return VendorBuyerLead::create(array_merge([
            'vendor_id' => $vendor->id,
            'contact_name' => 'Avery Buyer',
            'company' => 'Acme Logistics',
            'email' => 'avery@acmelogistics.com',
            'phone' => '+14045550123',
            'site_address' => '100 Main Street',
            'service_type' => 'unarmed',
            'scope' => 'Front desk coverage.',
            'status' => 'new',
        ], $overrides));
    }

    /** Growjo's own documented response shape. */
    private function growjoPayload(array $overrides = []): array
    {
        return array_merge([
            'company_name' => 'Acme Logistics',
            'estimated_revenues' => '$14.2M',
            'employees' => 96,
            'employee_growth' => '12%',
        ], $overrides);
    }

    public function test_the_service_is_dormant_until_an_api_key_is_configured(): void
    {
        config(['services.growjo.key' => null]);
        $growjo = app(GrowjoService::class);

        $this->assertFalse($growjo->enabled());

        // preventStrayRequests() in setUp fails the test if a call is attempted.
        $this->assertNull($growjo->lookup('acmelogistics.com'));
    }

    public function test_a_domain_is_taken_from_a_typed_value_a_url_or_a_work_email(): void
    {
        $growjo = app(GrowjoService::class);

        $this->assertSame('acmelogistics.com', $growjo->domainFor('acmelogistics.com'));
        $this->assertSame('acmelogistics.com', $growjo->domainFor('https://www.acmelogistics.com/about'));
        $this->assertSame('acmelogistics.com', $growjo->domainFor('www.acmelogistics.com'));
        $this->assertSame('acmelogistics.com', $growjo->domainFor(null, 'avery@acmelogistics.com'));
        $this->assertSame('acmelogistics.com', $growjo->domainFor('ACMELOGISTICS.COM '));

        // A typed domain wins over the email address.
        $this->assertSame('acme.co.uk', $growjo->domainFor('acme.co.uk', 'avery@acmelogistics.com'));
    }

    public function test_a_personal_mailbox_or_junk_value_yields_no_domain(): void
    {
        $growjo = app(GrowjoService::class);

        $this->assertNull($growjo->domainFor(null, 'avery@gmail.com'));
        $this->assertNull($growjo->domainFor(null, 'avery@outlook.com'));
        $this->assertNull($growjo->domainFor('localhost'));
        $this->assertNull($growjo->domainFor('not a domain'));
        $this->assertNull($growjo->domainFor(''));
        $this->assertNull($growjo->domainFor(null, null));
    }

    public function test_a_lookup_reads_growjos_figures_and_is_cached_against_a_second_call(): void
    {
        $this->enableGrowjo();
        Http::fake(['growjo.com/api*' => Http::response($this->growjoPayload())]);

        $growjo = app(GrowjoService::class);
        $snapshot = $growjo->lookup('acmelogistics.com');

        $this->assertSame('acmelogistics.com', $snapshot['domain']);
        $this->assertSame('Acme Logistics', $snapshot['company']);
        $this->assertSame('$14.2M', $snapshot['revenue']);
        $this->assertSame(96, $snapshot['employees']);
        $this->assertSame('12%', $snapshot['employeeGrowth']);
        $this->assertSame('https://growjo.com/company/Acme%20Logistics', $snapshot['profileUrl']);

        // The domain and key travel as query parameters, as Growjo documents.
        Http::assertSent(fn ($request) => str_contains($request->url(), 'url=acmelogistics.com')
            && str_contains($request->url(), 'api_key=test-key'));

        // A second lookup is served from cache, so only one billed call was spent.
        $this->assertSame(96, $growjo->lookup('acmelogistics.com')['employees']);
        Http::assertSentCount(1);
    }

    public function test_figures_are_read_under_the_alternate_field_names_and_through_a_data_envelope(): void
    {
        $this->enableGrowjo();
        Http::fake(['growjo.com/api*' => Http::response([
            'data' => [[
                'name' => 'Acme Logistics',
                'estimated_revenue' => '$14.2M',
                'employee_count' => '1,200',
                'employee_growth_pct' => '197',
            ]],
        ])]);

        $snapshot = app(GrowjoService::class)->lookup('acmelogistics.com');

        $this->assertSame('$14.2M', $snapshot['revenue']);
        $this->assertSame(1200, $snapshot['employees']);
        $this->assertSame('197%', $snapshot['employeeGrowth']);
    }

    public function test_an_error_or_an_empty_match_returns_nothing_rather_than_a_blank_estimate(): void
    {
        $this->enableGrowjo();

        Http::fake(['growjo.com/api*' => Http::response([], 500)]);
        $this->assertNull(app(GrowjoService::class)->lookup('acmelogistics.com'));

        Http::fake(['growjo.com/api*' => Http::response(['company_name' => 'Acme Logistics'])]);
        $this->assertNull(app(GrowjoService::class)->lookup('nomatch.com'));
    }

    public function test_a_vendor_pulls_the_estimate_onto_a_lead_and_reads_it_on_the_list(): void
    {
        $this->enableGrowjo();
        Http::fake(['growjo.com/api*' => Http::response($this->growjoPayload())]);

        $vendor = $this->vendor();
        $lead = $this->lead($vendor);

        $this->actingAs($vendor)
            ->post(route('vendor-buyer-leads.company-intel', $lead))
            ->assertRedirect();

        $lead->refresh();
        $this->assertSame('acmelogistics.com', $lead->company_intel_domain);
        $this->assertSame('$14.2M', $lead->company_intel['revenue']);
        $this->assertSame(96, $lead->company_intel['employees']);
        $this->assertNotNull($lead->company_intel_at);
        $this->assertTrue($lead->hasCompanyIntel());

        $response = $this->actingAs($vendor)->get(route('vendor-buyer-leads.index'))->assertOk();
        $response->assertSee('Buyer company size');
        $response->assertSee('$14.2M');
        $response->assertSee('96');
        $response->assertSee('Growjo estimate');
    }

    public function test_a_lead_belonging_to_another_vendor_cannot_be_looked_up(): void
    {
        $this->enableGrowjo();
        $lead = $this->lead($this->vendor());

        $this->actingAs($this->vendor())
            ->post(route('vendor-buyer-leads.company-intel', $lead))
            ->assertNotFound();

        $this->assertNull($lead->refresh()->company_intel);
    }

    public function test_without_a_key_the_vendor_is_told_the_lookup_is_not_switched_on(): void
    {
        config(['services.growjo.key' => null]);
        $vendor = $this->vendor();
        $lead = $this->lead($vendor);

        $this->actingAs($vendor)
            ->post(route('vendor-buyer-leads.company-intel', $lead))
            ->assertRedirect()
            ->assertSessionHas('status', fn ($status) => str_contains($status, 'not switched on'));

        $this->assertNull($lead->refresh()->company_intel);

        // The lookup form stays off the screen entirely while the key is absent.
        $this->actingAs($vendor)->get(route('vendor-buyer-leads.index'))
            ->assertOk()
            ->assertDontSee('Look up company size');
    }

    public function test_a_buyer_on_a_personal_mailbox_is_asked_for_the_company_website(): void
    {
        $this->enableGrowjo();
        $vendor = $this->vendor();
        $lead = $this->lead($vendor, ['email' => 'avery@gmail.com']);

        $this->actingAs($vendor)
            ->post(route('vendor-buyer-leads.company-intel', $lead))
            ->assertRedirect()
            ->assertSessionHas('status', fn ($status) => str_contains($status, 'company website'));

        $this->assertNull($lead->refresh()->company_intel);
    }

    public function test_a_typed_domain_overrides_the_email_and_a_rerun_refetches(): void
    {
        $this->enableGrowjo();
        // A sequence, so the second response can only be reached by a second
        // billed call. One stub per URL pattern is all Http::fake() will honour.
        Http::fake(['growjo.com/api*' => Http::sequence()
            ->push($this->growjoPayload(['employees' => 140]))
            ->push($this->growjoPayload(['employees' => 155]))]);

        $vendor = $this->vendor();
        $lead = $this->lead($vendor, ['email' => 'avery@gmail.com']);

        $this->actingAs($vendor)
            ->post(route('vendor-buyer-leads.company-intel', $lead), ['domain' => 'https://acme-group.com/contact'])
            ->assertRedirect();

        $this->assertSame('acme-group.com', $lead->refresh()->company_intel_domain);
        $this->assertSame(140, $lead->company_intel['employees']);

        // Asking again for the same domain spends a fresh call rather than
        // handing back the cached figures already on screen.
        $this->actingAs($vendor)
            ->post(route('vendor-buyer-leads.company-intel', $lead), ['domain' => 'acme-group.com'])
            ->assertRedirect();

        $this->assertSame(155, $lead->refresh()->company_intel['employees']);
        Http::assertSentCount(2);
    }

    public function test_a_company_growjo_does_not_know_is_recorded_as_checked_with_no_figures(): void
    {
        $this->enableGrowjo();
        Http::fake(['growjo.com/api*' => Http::response([], 404)]);

        $vendor = $this->vendor();
        $lead = $this->lead($vendor);

        $this->actingAs($vendor)
            ->post(route('vendor-buyer-leads.company-intel', $lead))
            ->assertRedirect()
            ->assertSessionHas('status', fn ($status) => str_contains($status, 'no revenue or headcount estimate'));

        $lead->refresh();
        $this->assertNull($lead->company_intel);
        $this->assertNotNull($lead->company_intel_at);
        $this->assertFalse($lead->hasCompanyIntel());

        $this->actingAs($vendor)->get(route('vendor-buyer-leads.index'))
            ->assertOk()
            ->assertSee('Growjo returned no estimate');
    }

    public function test_the_footer_links_growjo_beside_the_mit_living_wage_calculator(): void
    {
        $response = $this->get('/')->assertOk();

        $response->assertSee('https://livingwage.mit.edu/', false);
        $response->assertSee('https://growjo.com/', false);
        $response->assertSee('Growjo Company Revenue Data');
    }
}
