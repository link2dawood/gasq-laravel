<?php

namespace Tests\Feature;

use App\Services\V24\Standalone\WorkforceAppraisalReportEngine;
use Tests\TestCase;

/**
 * The Workforce Appraisal Report used to render through pdf.standalone, which
 * flattened the engine's output into rows like "Cfo Bill Rate / Sections / Item 1
 * / Rows / Item 1 / Highlight". It now renders in the house dashboard format.
 */
class WorkforceAppraisalReportFormatTest extends TestCase
{
    /** @return array<string, mixed> */
    private function scenario(array $scopeOverrides = []): array
    {
        return ['meta' => [
            'annualBillableHours' => 21322,
            'inputs' => [
                'directLaborWage' => 21.48,
                'ficaMedicarePct' => 0.0765,
                'profitFeePct' => 0.21,
                'annualPaidHoursPerFte' => 1456,
            ],
            'scope' => array_merge([
                'hoursOfCoveragePerDay' => 24,
                'daysOfCoveragePerWeek' => 7,
                'weeksOfCoverage' => 52,
                'staffPerShift' => 2.93,
            ], $scopeOverrides),
            'appraisal' => [
                'preparedFor' => 'Peachtree Logistics Center',
                'reportDate' => '2026-12-02',
                'governmentShouldCostHourly' => 78.25,
                'vendorTcoHourly' => 54.78,
                'totalAnnualHours' => 21322,
                'hoursPerProfessionalAnnual' => 1456,
            ],
            'posts' => [
                ['positionTitle' => 'Lobby Post, Armed', 'qty' => 2, 'blendedPayRate' => 24.10, 'annualHours' => 2080],
            ],
        ]];
    }

    private function render(array $scenario): string
    {
        return view('pdf.workforce-appraisal-report', [
            'user' => null,
            'scenario' => $scenario,
            'result' => ['kpis' => app(WorkforceAppraisalReportEngine::class)->compute($scenario)],
            'reportNumber' => 'GASQ-20261202-080417-V9',
            'vendorId' => 9,
        ])->render();
    }

    public function test_the_report_type_renders_the_dashboard_document(): void
    {
        $html = $this->render($this->scenario());

        // House dashboard blocks, not a key/value dump.
        foreach ([
            'Appraisal Dashboard',
            'Total Loaded Bill Rate',
            'Bill Rate Composition',
            'CFO Bill Rate Build-Up',
            'Scope of Work',
            'Post Position Summary',
            'Appraisal Comparison Summary',
            'Price Realism Review',
            'Peachtree Logistics Center',
        ] as $block) {
            $this->assertStringContainsString($block, $html);
        }

        // The flattened paths the old document printed are gone.
        foreach (['Cfo Bill Rate /', 'Sections / Item', 'Rows / Item', 'Title Class', 'text-primary fw-semibold'] as $leak) {
            $this->assertStringNotContainsString($leak, $html);
        }
    }

    public function test_pages_are_numbered_once_each_and_in_order(): void
    {
        $html = $this->render($this->scenario());

        preg_match_all('/Page (\d+) of (\d+)/', $html, $matches);
        $numbers = array_map('intval', $matches[1]);
        $totals = array_unique(array_map('intval', $matches[2]));

        $this->assertCount(1, $totals, 'Every page must report the same page count.');
        $this->assertSame(range(1, $totals[0]), $numbers, 'Pages must be numbered 1..n, each exactly once.');
    }

    public function test_the_report_date_is_not_shifted_by_a_day(): void
    {
        $html = $this->render($this->scenario());

        $this->assertStringContainsString('December 2, 2026', $html);
        $this->assertStringNotContainsString('December 1, 2026', $html);
    }

    public function test_the_report_service_builds_this_type_through_the_dashboard_document(): void
    {
        $scenario = $this->scenario();
        $pdf = app(\App\Services\ReportService::class)->calculatorPdf('workforce-appraisal-report', [
            'type' => 'workforce-appraisal-report',
            'scenario' => $scenario,
            'result' => ['kpis' => app(WorkforceAppraisalReportEngine::class)->compute($scenario)],
            'user' => null,
            'vendorId' => 9,
        ]);

        $this->assertStringStartsWith('%PDF', $pdf->output());
        // Six fixed pages: dashboard, build-up, scope and posts, comparison,
        // realism, assumptions. The flattened dump had no page structure at all.
        $this->assertSame(6, $pdf->getDomPDF()->getCanvas()->get_page_count());
    }

    public function test_a_scenario_without_coverage_says_so_instead_of_printing_zeros_as_a_finding(): void
    {
        $scenario = $this->scenario([
            'hoursOfCoveragePerDay' => 0,
            'daysOfCoveragePerWeek' => 0,
            'weeksOfCoverage' => 0,
            'staffPerShift' => 0,
        ]);

        $html = $this->render($scenario);

        $this->assertStringContainsString('Coverage Not Modelled', $html);
    }
}
