{{-- PAGE 4 — Appraisal comparison: internal should-cost against vendor total cost
     of ownership, and the operational capital the comparison recovers. --}}
@php

    // Hours and headcount rows are counts, every other row is money.
    $isCount = fn (string $description) => str_contains($description, 'Hours of Coverage')
        || $description === 'Total Workforce Required for Coverage';
    $formatCell = fn (string $description, $value) => $isCount($description) ? $num($value) : $money($value);

    $formatFooter = function (array $row) use ($money, $num) {
        $value = $row['vendor'] ?? 0;
        if (! empty($row['isPercent'])) {
            return number_format((float) $value, 0) . '%';
        }
        if (! empty($row['suffix'])) {
            return $num($value) . $row['suffix'];
        }
        return $money($value);
    };
@endphp
<div class="page page-break">
  @include('pdf.workforce._header', [
      'pageTitle' => 'Appraisal Comparison Summary',
      'pageSubtitle' => 'Internal Should-Cost vs Vendor Total Cost of Ownership',
  ])

  <div class="body-pad">

    {{-- ── Headline comparison tiles ──────────────────────── --}}
    <table class="grid" cellpadding="0" cellspacing="0">
      <tr>
        @foreach([
          ['Internal Should-Cost', $compact($totalAnnualInternal), $money($internalHourly) . ' per hour, in house', false],
          ['Vendor Total Cost of Ownership', $compact($totalAnnualVendor), $money($vendorHourly) . ' per hour, outsourced', false],
          ['Operational Capital Recovered', $compact($capitalRecovered), $capitalRecoveredPct > 0 ? number_format($capitalRecoveredPct, 0) . '% of internal should-cost' : 'No recovery at these rates', true],
          ['Payback Period', $paybackMonths > 0 ? $num($paybackMonths) . ' mo' : '—', 'To recover the capital at risk', false],
        ] as $t => [$label, $value, $caption, $accent])
          @if($t > 0)<td style="width:10px;"></td>@endif
          <td style="width:177px; vertical-align:top;">
            <table class="tile {{ $accent ? 'accent' : '' }}" cellpadding="0" cellspacing="0" style="width:175px;">
              <tr><td class="tile-pad" style="height:66px; vertical-align:top;">
                <p class="k">{{ $label }}</p>
                <p class="num">{{ $value }}</p>
                <p class="s">{{ $caption }}</p>
              </td></tr>
            </table>
          </td>
        @endforeach
      </tr>
    </table>

    <table class="band" cellpadding="0" cellspacing="0" style="margin-top:16px;">
      <tr><td><p>Appraisal Comparison Summary</p></td></tr>
    </table>
    <table class="ltable tight" cellpadding="0" cellspacing="0">
      <tr class="head">
        <td style="width:352px;">Description</td>
        <td class="v" style="width:150px;">Internal Should-Cost</td>
        <td class="v" style="width:150px;">Vendor TCO</td>
      </tr>
      @foreach($appraisalRows as $r => $row)
        <tr class="{{ $r % 2 === 1 ? 'alt' : '' }}">
          <td class="lbl" style="width:352px;">{{ $row['description'] }}</td>
          <td class="v" style="width:150px;">{{ $formatCell($row['description'], $row['internal'] ?? 0) }}</td>
          <td class="v" style="width:150px;">{{ $formatCell($row['description'], $row['vendor'] ?? 0) }}</td>
        </tr>
      @endforeach
      @foreach($footerRows as $row)
        <tr class="tot">
          <td style="width:352px;">{{ $row['description'] }}</td>
          <td class="v" style="width:150px;">&mdash;</td>
          <td class="v" style="width:150px;">{{ $formatFooter($row) }}</td>
        </tr>
      @endforeach
    </table>

    {{-- ── What the comparison means ──────────────────────── --}}
    <table class="flag {{ $capitalRecovered > 0 ? 'ok' : '' }}" cellpadding="0" cellspacing="0" style="margin-top:14px;">
      <tr><td>
        <p class="k">Capital Recovery Finding</p>
        <p class="t">
          @if($capitalRecovered > 0)
            Outsourcing this scope at the vendor total cost of ownership rate recovers {{ $money($capitalRecovered) }} a year against the internal should-cost, {{ number_format($capitalRecoveredPct, 0) }}% of what the same coverage costs in house{{ $paybackMonths > 0 ? ', with a payback and recovery period of ' . $num($paybackMonths) . ' months' : '' }}.
          @else
            At the rates entered, outsourcing this scope recovers no operational capital against the internal should-cost. Review the internal should-cost rate and the vendor total cost of ownership rate before the comparison is presented.
          @endif
        </p>
      </td></tr>
    </table>

    {{-- ── Coverage statement ─────────────────────────────── --}}
    @if(trim((string) ($appraisal['coverageStatement'] ?? '')) !== '')
      <table class="band" cellpadding="0" cellspacing="0" style="margin-top:14px;">
        <tr><td><p>Coverage Statement</p></td></tr>
      </table>
      <table class="ltable" cellpadding="0" cellspacing="0">
        <tr><td style="width:708px;"><p class="note">{{ $appraisal['coverageStatement'] }}</p></td></tr>
      </table>
    @endif

    <p class="note" style="margin-top:12px;">Internal should-cost is what this coverage costs the buyer to deliver with their own workforce, fully loaded. Vendor total cost of ownership is the benchmark rate for the same coverage delivered under contract. Neither figure is a quote.</p>

  </div>

  @include('pdf.workforce._footer', ['page' => $page])
</div>
