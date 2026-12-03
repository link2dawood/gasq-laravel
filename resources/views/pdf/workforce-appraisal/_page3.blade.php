{{-- PAGE 3 — Scope of work and post position summary. The post rows are chunked
     so a long roster continues onto further pages instead of being clipped. --}}
@foreach($postChunks as $chunkIndex => $chunk)
@php
    $page = $pageStart + $chunkIndex;
    $isFirstChunk = $chunkIndex === 0;
    $isLastChunk = $chunkIndex === count($postChunks) - 1;
@endphp
<div class="page page-break">
  @include('pdf.workforce._header', [
      'pageTitle' => 'Scope of Work & Post Positions' . (count($postChunks) > 1 ? ' (' . ($chunkIndex + 1) . ' of ' . count($postChunks) . ')' : ''),
      'pageSubtitle' => 'Coverage Model · Billable Hours · Post Position Summary',
  ])

  <div class="body-pad">

    @if($isFirstChunk)
      <table class="band" cellpadding="0" cellspacing="0">
        <tr><td><p>Scope of Work</p></td></tr>
      </table>
      <table class="ltable dense" cellpadding="0" cellspacing="0">
        <tr class="head">
          <td class="v" style="width:170px;">Hours of Coverage per Day</td>
          <td class="v" style="width:170px;">Days of Coverage per Week</td>
          <td class="v" style="width:170px;">Weeks of Coverage</td>
          <td class="v" style="width:170px;">Staff per Shift</td>
        </tr>
        <tr>
          <td class="v" style="width:170px;">{{ $numDec($scopeIn['hoursOfCoveragePerDay'] ?? 0, 2) }}</td>
          <td class="v" style="width:170px;">{{ $numDec($scopeIn['daysOfCoveragePerWeek'] ?? 0, 2) }}</td>
          <td class="v" style="width:170px;">{{ $numDec($scopeIn['weeksOfCoverage'] ?? 0, 2) }}</td>
          <td class="v" style="width:170px;">{{ $numDec($scopeIn['staffPerShift'] ?? 0, 2) }}</td>
        </tr>
      </table>

      {{-- ── Derived coverage tiles ───────────────────────── --}}
      <table class="grid" cellpadding="0" cellspacing="0" style="margin-top:12px;">
        <tr>
          @foreach([
            ['Weekly Coverage Hours', $num($scopeOut['weeklyCoverageHours'] ?? 0), 'Hours the post is covered each week', false],
            ['Total Annual Hours', $num($scopeOut['totalAnnualHours'] ?? 0), 'Coverage hours across the contract year', false],
            ['Annual Billable Hours', $num($scopeOut['annualBillableHours'] ?? 0), 'Coverage hours × staff on post', true],
            ['Workforce Required', $ftesRounded > 0 ? $num($ftesRounded) . ' FTE' : '—', $ftesRequired > 0 ? $numDec($ftesRequired, 2) . ' FTE before rounding up' : 'No coverage modelled', false],
          ] as $t => [$label, $value, $caption, $accent])
            @if($t > 0)<td style="width:10px;"></td>@endif
            <td style="width:177px; vertical-align:top;">
              <table class="tile {{ $accent ? 'accent' : '' }}" cellpadding="0" cellspacing="0" style="width:175px;">
                <tr><td class="tile-pad" style="height:62px; vertical-align:top;">
                  <p class="k">{{ $label }}</p>
                  <p class="num">{{ $value }}</p>
                  <p class="s">{{ $caption }}</p>
                </td></tr>
              </table>
            </td>
          @endforeach
        </tr>
      </table>

      <table class="ltable dense" cellpadding="0" cellspacing="0" style="margin-top:12px;">
        <tr class="head">
          <td style="width:220px;">Derived Coverage Volume</td>
          <td class="v" style="width:120px;">Value</td>
          <td style="width:220px;">Workforce Basis</td>
          <td class="v" style="width:120px;">Value</td>
        </tr>
        <tr>
          <td class="lbl" style="width:220px;">Weekly billable hours</td>
          <td class="v" style="width:120px;">{{ $num($scopeOut['weeklyBillableHours'] ?? 0) }}</td>
          <td class="lbl" style="width:220px;">Hours per professional, annual</td>
          <td class="v" style="width:120px;">{{ $num($hoursPerProfessional) }}</td>
        </tr>
        <tr class="alt">
          <td class="lbl" style="width:220px;">Monthly billable hours</td>
          <td class="v" style="width:120px;">{{ $num($scopeOut['monthlyBillableHours'] ?? 0) }}</td>
          <td class="lbl" style="width:220px;">Workforce required, before rounding</td>
          <td class="v" style="width:120px;">{{ $numDec($ftesRequired, 2) }}</td>
        </tr>
        <tr>
          <td class="lbl" style="width:220px;">Annual billable hours</td>
          <td class="v" style="width:120px;">{{ $num($scopeOut['annualBillableHours'] ?? 0) }}</td>
          <td class="lbl" style="width:220px;">Workforce required for coverage</td>
          <td class="v" style="width:120px;">{{ $ftesRounded > 0 ? $num($ftesRounded) . ' FTE' : '—' }}</td>
        </tr>
      </table>

      @unless($scopeModelled)
        <table class="flag" cellpadding="0" cellspacing="0" style="margin-top:12px;">
          <tr><td>
            <p class="k">Coverage Not Modelled</p>
            <p class="t">No coverage hours were entered for this appraisal, so the annual volumes read zero and the annual column of the bill rate carries {{ $billableHoursPhrase }}. Enter hours per day, days per week, weeks of coverage and staff per shift to size the workforce and the annual cost.</p>
          </td></tr>
        </table>
      @endunless
    @endif

    <table class="band" cellpadding="0" cellspacing="0" style="margin-top:{{ $isFirstChunk ? 14 : 0 }}px;">
      <tr><td><p>Post Position Summary{{ count($postChunks) > 1 ? ' (continued)' : '' }}</p></td></tr>
    </table>
    <table class="ltable dense" cellpadding="0" cellspacing="0">
      <tr class="head">
        <td style="width:170px;">Post Position</td>
        <td class="v" style="width:44px;">Qty</td>
        <td class="v" style="width:78px;">Pay Rate</td>
        <td class="v" style="width:84px;">Annual Hours</td>
        <td class="v" style="width:84px;">Weekly Cost</td>
        <td class="v" style="width:84px;">Monthly Cost</td>
        <td class="v" style="width:94px;">Annual Cost</td>
      </tr>
      @forelse($chunk as $r => $post)
        <tr class="{{ $r % 2 === 1 ? 'alt' : '' }}">
          <td class="lbl" style="width:170px;">{{ $post['positionTitle'] ?? '—' }}</td>
          <td class="v" style="width:44px;">{{ $num($post['qty'] ?? 0) }}</td>
          <td class="v" style="width:78px;">{{ $money($post['blendedPayRate'] ?? 0) }}</td>
          <td class="v" style="width:84px;">{{ $num($post['annualHours'] ?? 0) }}</td>
          <td class="v" style="width:84px;">{{ $money($post['weeklyCost'] ?? 0) }}</td>
          <td class="v" style="width:84px;">{{ $money($post['monthlyCost'] ?? 0) }}</td>
          <td class="v" style="width:94px;">{{ $money($post['annualDirectLaborCost'] ?? 0) }}</td>
        </tr>
      @empty
        <tr>
          <td class="pos" colspan="7" style="width:638px;">No post positions were entered. The totals below are taken from the scope of work above.</td>
        </tr>
      @endforelse
      @if($isLastChunk)
        <tr class="tot">
          <td style="width:170px;">TOTAL</td>
          <td class="v" style="width:44px;">{{ $num($postTotals['qty'] ?? 0) }}</td>
          <td class="v" style="width:78px;">{{ $money($postTotals['blendedPayRateAvg'] ?? 0) }}</td>
          <td class="v" style="width:84px;">{{ $num($postTotals['annualHours'] ?? 0) }}</td>
          <td class="v" style="width:84px;">{{ $money($postTotals['weeklyCost'] ?? 0) }}</td>
          <td class="v" style="width:84px;">{{ $money($postTotals['monthlyCost'] ?? 0) }}</td>
          <td class="v" style="width:94px;">{{ $money($postTotals['annualDirectLaborCost'] ?? 0) }}</td>
        </tr>
      @endif
    </table>

    @if($isLastChunk)
      <table class="grid" cellpadding="0" cellspacing="0" style="margin-top:14px;">
        <tr>
          <td style="width:364px; vertical-align:top;">
            <table class="panel tint" cellpadding="0" cellspacing="0" style="width:362px;">
              <tr><td class="panel-pad" style="height:86px;">
                <p class="panel-k">Direct Labor at Post</p>
                <p class="note" style="margin-top:7px;">{{ $money($postTotals['annualDirectLaborCost'] ?? 0) }} of annual direct labor across {{ $num($postTotals['qty'] ?? 0) }} post positions and {{ $num($postTotals['annualHours'] ?? 0) }} annual hours. Pay rates are the wage at post, before fringe, operations and overhead.</p>
              </td></tr>
            </table>
          </td>
          <td style="width:10px;"></td>
          <td style="width:364px; vertical-align:top;">
            <table class="panel tint" cellpadding="0" cellspacing="0" style="width:362px;">
              <tr><td class="panel-pad" style="height:86px;">
                <p class="panel-k">Hours Reconciliation</p>
                <p class="note" style="margin-top:7px;">Post positions carry {{ $num($postsData['derivedAnnualHoursFromPosts'] ?? 0) }} annual hours against {{ $num($scopeOut['annualBillableHours'] ?? 0) }} annual billable hours in the scope of work. A gap between the two means the roster does not yet cover the scope.</p>
              </td></tr>
            </table>
          </td>
        </tr>
      </table>
    @endif

  </div>

  @include('pdf.workforce._footer', ['page' => $page])
</div>
@endforeach
