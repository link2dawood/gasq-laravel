{{-- PAGE 5 — Price realism review: the benchmark rates the build-up is tested
     against, the module feeds behind them, and the GASQ Certified statement. --}}
<div class="page page-break">
  @include('pdf.workforce._header', [
      'pageTitle' => 'Price Realism Review',
      'pageSubtitle' => 'Benchmark Rates · Module Feeds · Certification',
  ])

  <div class="body-pad">

    <table class="band" cellpadding="0" cellspacing="0">
      <tr><td><p>GASQ Price Realism Review</p></td></tr>
    </table>
    <table class="ltable tight" cellpadding="0" cellspacing="0">
      <tr class="head">
        <td style="width:420px;">Benchmark</td>
        <td class="v" style="width:116px;">Hourly</td>
        <td class="v" style="width:116px;">Annual</td>
      </tr>
      @foreach($realismBench as $r => $row)
        <tr class="{{ ! empty($row['strong']) ? 'sub' : ($r % 2 === 1 ? 'alt' : '') }}">
          <td class="lbl" style="width:420px;">{{ $row['label'] }}</td>
          <td class="v" style="width:116px;">{{ $money($row['hourly'] ?? 0) }}</td>
          <td class="v" style="width:116px;">{{ $money($row['annual'] ?? 0) }}</td>
        </tr>
      @endforeach
      <tr class="grand">
        <td style="width:420px;">GASQ Total Loaded Bill Rate</td>
        <td class="v" style="width:116px;">{{ $money($billHourly) }}</td>
        <td class="v" style="width:116px;">{{ $money($billAnnual) }}</td>
      </tr>
    </table>

    <table class="band" cellpadding="0" cellspacing="0" style="margin-top:14px;">
      <tr><td><p>Bill Rate vs Benchmark</p></td></tr>
    </table>
    <table class="ltable tight" cellpadding="0" cellspacing="0">
      <tr class="head">
        <td style="width:420px;">Description</td>
        <td class="v" style="width:116px;">Hourly</td>
        <td class="v" style="width:116px;">Annual</td>
      </tr>
      @foreach($realismLeft as $r => $row)
        <tr class="{{ ! empty($row['strong']) ? 'sub' : ($r % 2 === 1 ? 'alt' : '') }}">
          <td class="lbl" style="width:420px;">{{ $row['label'] }}</td>
          <td class="v" style="width:116px;">{{ $money($row['hourly'] ?? 0) }}</td>
          <td class="v" style="width:116px;">{{ $money($row['annual'] ?? 0) }}</td>
        </tr>
      @endforeach
    </table>

    <table class="band" cellpadding="0" cellspacing="0" style="margin-top:14px;">
      <tr><td><p>Module Feeds (Memo)</p></td></tr>
    </table>
    <table class="ltable tight" cellpadding="0" cellspacing="0">
      <tr class="head">
        <td style="width:420px;">Cost per Labor Hour</td>
        <td class="v" style="width:116px;">Hourly</td>
        <td class="v" style="width:116px;">Annual</td>
      </tr>
      @foreach($moduleFeeds as $r => $row)
        <tr class="{{ $r % 2 === 1 ? 'alt' : '' }}">
          <td class="lbl" style="width:420px;">{{ $row['label'] }}</td>
          <td class="v" style="width:116px;">{{ $money($row['hourly'] ?? 0) }}</td>
          <td class="v" style="width:116px;">{{ $money($row['annual'] ?? 0) }}</td>
        </tr>
      @endforeach
    </table>

    {{-- ── Certification ──────────────────────────────────── --}}
    <table class="grid" cellpadding="0" cellspacing="0" style="margin-top:16px;">
      <tr>
        <td style="width:364px; vertical-align:top;">
          <table class="panel" cellpadding="0" cellspacing="0" style="width:362px;">
            <tr><td class="panel-pad" style="height:132px;">
              <p class="panel-k">Methodology</p>
              <p class="note" style="margin-top:7px;">This appraisal is produced by the GASQ Workforce-to-Post&trade; model. The bill rate is built line by line from the wage at post through fringe and employer burden, operations and support, and overhead, G&amp;A and profit, then tested against government should-cost and vendor total cost of ownership benchmarks. It is an independent calculation of what the coverage should cost, not a quotation and not a vendor price.</p>
            </td></tr>
          </table>
        </td>
        <td style="width:10px;"></td>
        <td style="width:364px; vertical-align:top;">
          <table class="panel" cellpadding="0" cellspacing="0" style="width:362px;">
            <tr><td class="panel-pad" style="height:132px;">
              <p class="panel-k">GASQ Certified&trade;</p>
              <p class="note" style="margin-top:7px;">Figures reflect the scenario captured at {{ $generatedTime }} on {{ $reportDate }}, under report {{ $reportNumber }}. The model, its build-up logic and this report format are proprietary to GASQ. Reproduction or redistribution outside the authorized recipients named on this document is prohibited.</p>
              <p class="note" style="margin-top:8px; font-weight:bold; color:#1e3558;">Built for CFO-Level Cost Analysis</p>
            </td></tr>
          </table>
        </td>
      </tr>
    </table>

    <table class="readout" cellpadding="0" cellspacing="0" style="margin-top:12px;">
      <tr>
        <td style="width:106px;"><p class="k">Realism Verdict</p></td>
        <td style="width:576px;"><p class="t">{{ $realismNote }}</p></td>
      </tr>
    </table>

  </div>

  @include('pdf.workforce._footer', ['page' => $page])
</div>
