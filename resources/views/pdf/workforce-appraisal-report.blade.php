{{--
    GASQ Workforce Appraisal Report — DASHBOARD EDITION.

    Replaces the generic key/value dump (pdf.standalone) this calculator used to
    render. Same house format as the Workforce-to-Post™ allocation report and the
    Cost to Protect™ master estimate: fixed A4 pages, repeated report header,
    pinned footer, GASQ Certified™ watermark.

      1. Appraisal Dashboard        — loaded bill rate, cost-stack mix, benchmarks
      2. CFO Bill Rate Build-Up     — every line of the stack, hourly and annual
      3. Scope of Work & Posts      — coverage model and post position summary
      4. Appraisal Comparison       — internal should-cost vs vendor TCO
      5. Price Realism Review       — benchmarks, module feeds, coverage statement
      6. Appraisal Assumptions      — the input snapshot the figures were built on

    Every figure comes from App\Services\V24\Standalone\WorkforceAppraisalReportEngine,
    the same engine behind the calculator screen, so the document and the screen
    can never disagree.
--}}
@php
    use App\Services\V24\Standalone\WorkforceAppraisalReportEngine;
    use App\Support\Currency;
    use App\Support\ReportClock;

    $scenario = (array) ($scenario ?? []);
    $kpis = (array) ($result['kpis'] ?? $result ?? []);
    // A stored result predates any engine change; recompute when it is missing or
    // was captured before the appraisal sections existed.
    if (! isset($kpis['cfoBillRate'])) {
        $kpis = app(WorkforceAppraisalReportEngine::class)->compute($scenario);
    }

    $cfo       = (array) ($kpis['cfoBillRate'] ?? []);
    $scope     = (array) ($kpis['scopeOfWork'] ?? []);
    $postsData = (array) ($kpis['postPositionSummary'] ?? []);
    $appraisal = (array) ($kpis['appraisalComparison'] ?? []);
    $realism   = (array) ($kpis['priceRealism'] ?? []);

    $meta = (array) ($scenario['meta'] ?? []);

    // ── Formatters ─────────────────────────────────────────────────────────
    $money   = fn ($v) => Currency::format($v, 2);
    $moneyK  = fn ($v) => Currency::format($v, 0);
    $num     = fn ($v) => number_format((float) $v);
    $numDec  = fn ($v, $dp = 1) => number_format((float) $v, $dp);
    $pct     = fn ($v, $dp = 1) => number_format((float) $v, $dp) . '%';
    // $113,932 → $113.9K, $1,284,000 → $1.284M. Dashboard tiles only.
    $compact = function ($v) {
        $abs = abs((float) $v);
        if ($abs >= 1000000) return Currency::format((float) $v / 1000000, 3) . 'M';
        if ($abs >= 100000)  return Currency::format((float) $v / 1000, 1) . 'K';
        return Currency::format($v, 0);
    };
    $share = fn (float $part, float $whole) => $whole > 0 ? 100 * $part / $whole : 0.0;

    // ── Headline figures ───────────────────────────────────────────────────
    $billHourly = (float) ($cfo['grandTotal']['hourly'] ?? 0);
    $billAnnual = (float) ($cfo['grandTotal']['annual'] ?? 0);
    $annualBillableHours = (float) ($cfo['annualBillableHours'] ?? 0);
    $billableHoursPhrase = $num($annualBillableHours) . ' billable ' . (abs($annualBillableHours - 1) < 0.001 ? 'hour' : 'hours');

    $sections = (array) ($cfo['sections'] ?? []);
    // Mix colours, in the order the engine builds the stack.
    $sectionColors = ['#1e3558', '#d2a03f', '#9fb4d4', '#64789c'];
    $sectionShorts = [
        'directLabor' => 'Direct Labor',
        'fringe'      => 'Fringe & Burden',
        'operations'  => 'Ops & Support',
        'overhead'    => 'OH, G&A & Profit',
    ];
    $mix = [];
    foreach ($sections as $i => $section) {
        $hourly = (float) ($section['subtotal']['hourly'] ?? 0);
        $mix[] = [
            'key'     => (string) ($section['key'] ?? ''),
            'title'   => (string) ($section['title'] ?? ''),
            'short'   => $sectionShorts[$section['key'] ?? ''] ?? (string) ($section['title'] ?? ''),
            'readout' => mb_strtolower((string) ($section['title'] ?? '')),
            'color'   => $sectionColors[$i % count($sectionColors)],
            'hourly'  => $hourly,
            'annual'  => (float) ($section['subtotal']['annual'] ?? 0),
            'pct'     => $share($hourly, $billHourly),
        ];
    }

    // ── Scope of work ──────────────────────────────────────────────────────
    $scopeIn  = (array) ($scope['inputs'] ?? []);
    $scopeOut = (array) ($scope['derived'] ?? []);
    $ftesRequired = (float) ($scopeOut['ftesRequired'] ?? 0);
    $ftesRounded  = (int) ($scopeOut['ftesRequiredRoundedUp'] ?? 0);
    $hoursPerProfessional = (float) ($scopeOut['hoursPerProfessionalAnnual'] ?? ($appraisal['hoursPerProfessionalAnnual'] ?? 0));
    // A scope with no coverage hours entered carries no modelled shift pattern;
    // the document says so rather than printing a row of zeroes as a finding.
    $scopeModelled = (float) ($scopeOut['annualBillableHours'] ?? 0) > 0;

    // ── Appraisal comparison ───────────────────────────────────────────────
    $appraisalRows = (array) ($appraisal['rows'] ?? []);
    $footerRows = (array) ($appraisal['footerRows'] ?? []);
    $findRow = function (string $description) use ($appraisalRows): array {
        foreach ($appraisalRows as $row) {
            if (($row['description'] ?? '') === $description) {
                return (array) $row;
            }
        }
        return [];
    };
    $findFooter = function (string $description) use ($footerRows): array {
        foreach ($footerRows as $row) {
            if (($row['description'] ?? '') === $description) {
                return (array) $row;
            }
        }
        return [];
    };

    $internalHourly = (float) ($findRow('Workforce Hourly Cost Per Security Professional')['internal'] ?? 0);
    $vendorHourly   = (float) ($findRow('Workforce Hourly Cost Per Security Professional')['vendor'] ?? 0);
    $totalAnnualInternal = (float) ($findRow('Total Annual Cost')['internal'] ?? 0);
    $totalAnnualVendor   = (float) ($findRow('Total Annual Cost')['vendor'] ?? 0);
    $baselineLaborRate   = (float) ($findRow('Workforce Baseline Assumption Labor Rate')['internal'] ?? 0);

    $capitalRecovered    = (float) ($findFooter('Operational Capital Recovered')['vendor'] ?? 0);
    $capitalRecoveredPct = (float) ($findFooter('Operational Capital Recovered (%)')['vendor'] ?? 0);
    $paybackMonths       = (float) ($findFooter('Payback & Recovery Period')['vendor'] ?? 0);

    // ── Price realism ──────────────────────────────────────────────────────
    $moduleFeeds   = (array) ($realism['moduleFeeds'] ?? []);
    $realismLeft   = (array) ($realism['leftSummary'] ?? []);
    $realismBench  = (array) ($realism['benchmark'] ?? []);
    $benchByLabel = function (string $label) use ($realismBench): float {
        foreach ($realismBench as $row) {
            if (($row['label'] ?? '') === $label) {
                return (float) ($row['hourly'] ?? 0);
            }
        }
        return 0.0;
    };
    $govBenchHourly   = $benchByLabel('Government Should-Cost TCO Benchmark');
    $reservedGovHourly = $benchByLabel('Reserved Should-Cost Government Rate');
    $vendorBenchHourly = $benchByLabel('Vendor Total Cost of Ownership Rate');
    $vendorPremiumHourly = (float) ($realismLeft[2]['hourly'] ?? ($vendorBenchHourly - $billHourly));

    // Benchmark bars, tallest first so the chart reads top down.
    $benchmarkBars = [
        ['GASQ Total Loaded Bill Rate', $billHourly, '#1e3558'],
        ['Vendor Total Cost of Ownership', $vendorBenchHourly, '#d2a03f'],
        ['Government Should-Cost TCO', $govBenchHourly, '#9fb4d4'],
        ['Reserved Should-Cost Government', $reservedGovHourly, '#64789c'],
    ];
    $benchmarkMax = max(0.01, max(array_map(fn ($b) => (float) $b[1], $benchmarkBars)));

    // ── Dashboard indicators ───────────────────────────────────────────────
    $indicators = [
        [$ftesRounded > 0 ? $num($ftesRounded) . ' FTE' : '—', 'Workforce required to cover the modelled scope'],
        [$capitalRecoveredPct > 0 ? $pct($capitalRecoveredPct, 0) : '—', 'Operational capital recovered against internal should-cost'],
        [$paybackMonths > 0 ? $num($paybackMonths) . ' mo' : '—', 'Payback and recovery period'],
    ];

    // Plain-language read of the stack, largest driver first.
    $rankedMix = collect($mix)->sortByDesc('pct')->values();
    $executiveReadout = $billHourly <= 0
        ? 'No bill rate was built for this scenario. Enter the direct labor wage and the fringe, operations and overhead drivers, then regenerate the appraisal.'
        : $rankedMix->first()['title'] . ' is the dominant cost driver at ' . $pct($rankedMix->first()['pct'])
            . ' of the loaded bill rate'
            . ($rankedMix->count() > 1
                ? ', followed by ' . $rankedMix->slice(1)->values()
                    ->map(fn ($g, $i) => ($i === $rankedMix->count() - 2 ? 'and ' : '') . $g['title'] . ' at ' . $pct($g['pct']))
                    ->implode(', ')
                : '')
            . '.';

    $realismNote = $vendorPremiumHourly >= 0
        ? 'The vendor total cost of ownership benchmark sits ' . $money(abs($vendorPremiumHourly))
            . ' per hour above the GASQ loaded bill rate, so the build-up prices below the benchmark and passes the realism check.'
        : 'The vendor total cost of ownership benchmark sits ' . $money(abs($vendorPremiumHourly))
            . ' per hour below the GASQ loaded bill rate. Review the stack before the rate is quoted: a build-up above the benchmark needs a documented reason.';

    // ── Post position rows, paginated ──────────────────────────────────────
    $postRows   = (array) ($postsData['rows'] ?? []);
    $postTotals = (array) ($postsData['totals'] ?? []);
    // Page 3 carries the scope-of-work block above the table, so it holds fewer
    // rows than a continuation page.
    $postChunks = $postRows === [] ? [[]] : array_chunk($postRows, 14);
    if (count($postChunks) > 1) {
        $tail = array_slice($postRows, 14);
        $postChunks = array_merge([array_slice($postRows, 0, 14)], array_chunk($tail, 30));
    }

    // ── Assumption snapshot ────────────────────────────────────────────────
    // The calculator's own input tab, formatted: decimals that the engine reads
    // as percentages print as percentages, money prints as money.
    $flatten = function (array $values, string $prefix = '') use (&$flatten): array {
        $out = [];
        foreach ($values as $key => $value) {
            $path = $prefix === '' ? (string) $key : $prefix . '.' . $key;
            if (is_array($value)) {
                $out += $flatten($value, $path);
            } else {
                $out[$path] = $value;
            }
        }
        return $out;
    };
    $labelFor = function (string $key): string {
        $label = \Illuminate\Support\Str::headline(str_replace('.', ' ', $key));
        return preg_replace(
            ['/\bPct\b/', '/\bFte\b/', '/\bOt\b/', '/\bHw\b/', '/\bFica\b/', '/\bFuta\b/', '/\bSuta\b/', '/\bQa\b/', '/\bGa\b/', '/\bTco\b/', '/\bGov\b/', '/\bVs\b/', '/\bHr\b/', '/\bDon Doff\b/'],
            ['%', 'FTE', 'OT', 'H&W', 'FICA', 'FUTA', 'SUTA', 'QA', 'G&A', 'TCO', 'Government', 'vs', 'HR', 'DON/DOFF'],
            $label,
        );
    };
    $assumptionRows = [];
    foreach ($flatten((array) ($meta['inputs'] ?? [])) as $key => $value) {
        if ($value === null || $value === '') {
            continue;
        }
        if (! is_numeric($value)) {
            $assumptionRows[] = [$labelFor($key), (string) $value];
            continue;
        }
        $number = (float) $value;
        if (str_ends_with($key, 'Pct') || str_contains($key, 'Percent')) {
            $assumptionRows[] = [$labelFor($key), rtrim(rtrim(number_format($number * 100, 2), '0'), '.') . '%'];
        } elseif (str_contains($key, 'Wage') || str_contains($key, 'PerHour') || str_contains($key, 'Cost') || str_contains($key, 'Rate')) {
            $assumptionRows[] = [$labelFor($key), $money($number)];
        } else {
            $assumptionRows[] = [$labelFor($key), $num($number)];
        }
    }
    $assumptionPairs = array_chunk($assumptionRows, 2);
    $showAssumptions = $assumptionRows !== [];

    // ── Identity ───────────────────────────────────────────────────────────
    $account = $user ?? null;
    $preparedForName = trim((string) ($appraisal['preparedFor'] ?? '')) ?: trim((string) ($preparedFor ?? ''));
    $contactName    = trim((string) ($account?->name ?? ''));
    $contactCompany = trim((string) ($account?->company ?? ''));
    $contactEmail   = trim((string) ($account?->email ?? ''));
    $contactPhone   = trim((string) ($account?->phone ?? ''));

    $reportNumber = $reportNumber ?? ('GASQ-' . ReportClock::now()->format('Ymd-His') . '-V' . (int) ($vendorId ?? 0));
    $reportType   = 'Vendor — Workforce Appraisal';
    // The calculator's report date is a calendar date, so it is read in the
    // report timezone rather than converted from UTC: parsing "2026-12-02" as an
    // instant and moving it to New York printed December 1.
    $reportDateRaw = trim((string) ($appraisal['reportDate'] ?? ''));
    $reportDate = ReportClock::now()->format('F j, Y');
    if ($reportDateRaw !== '') {
        try {
            $reportDate = preg_match('/^\d{4}-\d{2}-\d{2}$/D', $reportDateRaw)
                ? \Illuminate\Support\Carbon::createFromFormat('!Y-m-d', $reportDateRaw, ReportClock::timezone())->format('F j, Y')
                : (ReportClock::at($reportDateRaw)?->format('F j, Y') ?? $reportDate);
        } catch (\Throwable) {
            // An unparseable date falls back to the generation date above.
        }
    }
    $generatedTime = ReportClock::stamp(null, 'g:i A');
    $orgName = $contactCompany ?: 'GASQ Security';
    $docTitle = 'GASQ Workforce Appraisal Report';

    $pagePosts = 3;
    $pageAppraisal = $pagePosts + count($postChunks);
    $pageRealism = $pageAppraisal + 1;
    $pageAssumptions = $pageRealism + 1;
    $pages = $showAssumptions ? $pageAssumptions : $pageRealism;
@endphp

@extends('pdf.workforce.layout')

@section('extra_styles')
    /* Numeric report tables: three and four column variants of .ltable. */
    .ltable tr.sub td { background:#eef2f8; font-weight:bold; color:#1e3558; }
    .ltable tr.sub td.v { color:#1e3558; }
    .ltable tr.grand td { background:#1e3558; color:#ffffff; font-weight:bold; font-size:10.5px; }
    .ltable tr.grand td.v { color:#ffffff; }
    .ltable tr.tot td { background:#e9f1ec; color:#1b5e3f; font-weight:bold; border-top:2px solid #1e3558; }
    .ltable tr.tot td.v { color:#1b5e3f; }
    .ltable.tight td { padding:3px 14px; font-size:9px; }
    .ltable.dense td { padding:4px 7px; font-size:8.5px; }
    .ltable.dense tr.head td { padding:5px 7px; }
    .ltable tr.key td { background:#f1f5fb; font-weight:bold; color:#1e3558; }
    .ltable td.lbl { color:#3c4a5e; }
    .ltable td.pos { color:#6b7280; }

    /* Benchmark bars (page 1) */
    .bench-label { font-size:8.5px; font-weight:bold; color:#3c4a5e; }
    .bench-value { font-size:9px; font-weight:bold; color:#1e3558; text-align:right; }
    .bench-track { width:188px; background:#e7ecf5; font-size:0; line-height:0; }
    .bench-fill { height:11px; font-size:0; line-height:0; }

    /* Scope tiles (page 3) */
    .tile { border:1px solid #dbe3f0; border-radius:5px; }
    .tile-pad { padding:11px 12px; }
    .tile .k { font-size:7.5px; font-weight:bold; color:#6b7280; letter-spacing:.1em; text-transform:uppercase; }
    .tile .num { font-size:17px; font-weight:bold; color:#1e3558; margin-top:6px; }
    .tile .s { font-size:7.5px; color:#8592a5; margin-top:3px; }
    .tile.accent { background:#f4f7fc; border-color:#c9d6ea; }

    .note { font-size:8.5px; color:#5b6779; line-height:1.55; }
@endsection

@section('pages')
    @include('pdf.workforce-appraisal._page1', ['page' => 1])
    @include('pdf.workforce-appraisal._page2', ['page' => 2])
    @include('pdf.workforce-appraisal._page3', ['pageStart' => $pagePosts])
    @include('pdf.workforce-appraisal._page4', ['page' => $pageAppraisal])
    @include('pdf.workforce-appraisal._page5', ['page' => $pageRealism])
    @if($showAssumptions)
        @include('pdf.workforce-appraisal._page6', ['page' => $pageAssumptions])
    @endif
@endsection
