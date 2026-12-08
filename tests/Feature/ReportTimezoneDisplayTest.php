<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VendorLeadInvitation;
use App\Support\ReportClock;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * The application stores UTC. Every timestamp a person reads is shown in the
 * report timezone instead, because a vendor in New York reported invitation
 * opens arriving "5 hours ahead" and had no way to tell which zone a bare time
 * belonged to.
 */
class ReportTimezoneDisplayTest extends TestCase
{
    use RefreshDatabase;

    /** 8:30 PM Eastern the previous evening, so a wrong conversion also shows the wrong date. */
    private const UTC_WINTER = '2026-11-20 01:30:00';

    private const EASTERN_WINTER = 'Nov 19, 2026 8:30 PM EST';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ValidateCsrfToken::class);
    }

    public function test_the_report_clock_labels_the_zone_and_follows_daylight_saving(): void
    {
        $this->assertSame(self::EASTERN_WINTER, ReportClock::recorded(self::UTC_WINTER));
        // The same clock in July. A fixed "EST" would print the wrong offset here,
        // which is why config/reports.php names a zone and not an abbreviation.
        $this->assertSame('Jul 14, 2026 9:30 PM EDT', ReportClock::recorded('2026-07-15 01:30:00'));
    }

    public function test_an_instant_that_never_happened_is_not_printed_as_now(): void
    {
        $this->assertNull(ReportClock::recorded(null));
        // Carbon::parse('') silently returns the current time, which would show a
        // "Not yet" event as having just occurred.
        $this->assertNull(ReportClock::recorded(''));
        $this->assertNull(ReportClock::recorded('   '));
    }

    public function test_an_invitation_open_reads_in_eastern_not_utc(): void
    {
        $vendor = User::factory()->create([
            'user_type' => 'vendor', 'company' => 'North Security', 'nda_accepted_at' => now(),
        ]);
        VendorLeadInvitation::create([
            'vendor_id' => $vendor->id,
            'invite_key' => Str::random(12),
            'buyer_name' => 'Livi Buyer',
            'buyer_email' => 'livi@example.com',
            'link_token' => Str::random(40),
            'sent_at' => Carbon::parse(self::UTC_WINTER)->subHour(),
            'opened_at' => Carbon::parse(self::UTC_WINTER),
            'open_count' => 1,
        ]);

        $response = $this->actingAs($vendor)->get(route('vendor-buyer-leads.index'));

        $response->assertOk()
            ->assertSee(self::EASTERN_WINTER)
            ->assertSee('Nov 19, 2026 7:30 PM EST')
            ->assertDontSee('Nov 20, 2026 1:30 AM');
    }

    /**
     * The guard. Timezone display has now regressed twice, so a blade that
     * prints a clock time must say which clock it is printing.
     *
     * Three things satisfy that: the report clock, an explicit setTimezone()
     * from a stored timezone column, or a datetime-local input, which is a raw
     * wall-clock value the browser round-trips.
     */
    public function test_no_screen_prints_a_bare_clock_time(): void
    {
        $offenders = [];
        foreach ($this->bladesOutsideReports() as $file) {
            foreach (file($file) as $number => $line) {
                if (! preg_match("/format\('[^']*(g:i|H:i)/", $line)) {
                    continue;
                }
                if (str_contains($line, 'ReportClock')
                    || str_contains($line, 'setTimezone(')
                    || str_contains($line, 'datetime-local')
                    || str_contains($line, 'Y-m-d\\TH:i')
                    // A format carrying T, P or e prints its own zone, so the
                    // reader is not left guessing even without the report clock.
                    || preg_match("/format\\('[^']*(g:i|H:i)[^']*[TPe]/", $line)) {
                    continue;
                }
                $offenders[] = str_replace(base_path().'/', '', $file).':'.($number + 1);
            }
        }

        $this->assertSame([], array_values(array_diff($offenders, self::WALL_CLOCK_SCREENS)),
            'These print a clock time with no zone. Route them through App\Support\ReportClock.');
    }

    /**
     * Interview times are the one exception, and not a display bug.
     *
     * A buyer types them into a datetime-local field and they are stored as the
     * naive digits they typed, so the screens, the email and the .ics all read
     * them back as local wall time (see App\Support\InterviewCalendar::inZone).
     * Converting them here would shift every interview by the offset. Fixing it
     * properly means storing true UTC on write, which is a data migration.
     */
    private const WALL_CLOCK_SCREENS = [
        // A coupon expiry is typed into the datetime-local field on
        // admin/coupons/form.blade.php and stored as the digits typed, so this
        // index must read it back the same way. Converting the list alone would
        // put it 5 hours out of step with the form that set it.
        'resources/views/admin/coupons/index.blade.php:53',
        'resources/views/interviews/manage.blade.php:159',
        'resources/views/interviews/manage.blade.php:220',
        'resources/views/interviews/vendor-index.blade.php:20',
        'resources/views/interviews/vendor-schedule.blade.php:38',
        'resources/views/interviews/vendor-schedule.blade.php:90',
    ];

    /** @return array<int, string> */
    private function bladesOutsideReports(): array
    {
        $found = [];
        $directory = new \RecursiveDirectoryIterator(resource_path('views'));
        foreach (new \RecursiveIteratorIterator($directory) as $file) {
            if ($file->isFile() && str_ends_with($file->getFilename(), '.blade.php')
                && ! str_contains($file->getPathname(), '/views/pdf/')) {
                $found[] = $file->getPathname();
            }
        }
        sort($found);
        $this->assertGreaterThan(50, count($found), 'The blade sweep found almost nothing.');

        return $found;
    }
}
