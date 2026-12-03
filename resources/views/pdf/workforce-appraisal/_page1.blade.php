{{-- PAGE 1 — Appraisal Dashboard: the loaded bill rate, the four cost-stack
     subtotals, the mix, the benchmark comparison and the executive read. --}}
<div class="page page-break">
  @include('pdf.workforce._header', [
      'pageTitle' => 'GASQ Workforce Appraisal Report',
      'pageSubtitle' => 'Appraisal Dashboard · CFO Bill Rate Build-Up · Capital Recovery',
  ])

  <div class="body-pad">

    {{-- ── Contact strip ──────────────────────────────────── --}}
    <table class="contact" cellpadding="0" cellspacing="0">
      <tr>
        <td style="width:240px;">
          <p class="k">Prepared For</p>
          <p class="v">{{ $preparedForName ?: '—' }}</p>
          @if($contactCompany)<p class="s">Prepared by {{ $contactCompany }}</p>@endif
        </td>
        <td style="width:226px;">
          <p class="k">Preparer</p>
          <p class="v">{{ $contactName ?: ($contactEmail ?: '—') }}</p>
          @if($contactEmail && $contactName)<p class="s">{{ $contactEmail }}</p>@endif
          @if($contactPhone)<p class="s">{{ $contactPhone }}</p>@endif
        </td>
        <td class="last" style="width:196px; text-align:right;">
          <p class="k">Report Type</p>
          <p class="v">{{ $reportType }}</p>
          <p class="s">{{ $reportDate }} · Generated {{ $generatedTime }}</p>
        </td>
      </tr>
    </table>

    {{-- ── Section heading ────────────────────────────────── --}}
    <table class="grid" cellpadding="0" cellspacing="0" style="margin-top:18px;">
      <tr>
        <td style="width:608px; vertical-align:middle;"><p class="sec-title">Appraisal Dashboard</p></td>
        <td style="width:130px; vertical-align:middle;">
          <table class="pill" cellpadding="0" cellspacing="0">
            <tr><td><p>GASQ CERTIFIED</p></td></tr>
          </table>
        </td>
      </tr>
    </table>

    {{-- ── Loaded bill rate + the four stack subtotals ────── --}}
    <table class="grid" cellpadding="0" cellspacing="0" style="margin-top:12px;">
      <tr>
        <td style="width:280px; vertical-align:top;">
          <table class="hero" cellpadding="0" cellspacing="0">
            <tr><td class="hero-pad" style="height:162px; vertical-align:middle;">
              <p class="k">Total Loaded Bill Rate</p>
              <p class="num">{{ $money($billHourly) }}<span style="font-size:12px; color:#a9bad4;"> / hr</span></p>
              <p class="s">{{ $compact($billAnnual) }} annual at {{ $billableHoursPhrase }}</p>
            </td></tr>
          </table>
        </td>
        <td style="width:10px;"></td>
        <td style="width:448px; vertical-align:top;">
          <table cellpadding="0" cellspacing="0" style="width:448px;">
            @foreach(array_chunk($mix, 2) as $row)
              <tr>
                @foreach($row as $c => $group)
                  @if($c > 0)<td style="width:10px;"></td>@endif
                  <td style="width:219px; vertical-align:top;">
                    <table class="card" cellpadding="0" cellspacing="0">
                      <tr><td class="card-pad" style="height:74px; vertical-align:top;">
                        <table cellpadding="0" cellspacing="0" style="width:191px;">
                          <tr>
                            <td style="width:145px; vertical-align:top;"><p class="k">{{ $group['title'] }}</p></td>
                            <td style="width:46px; vertical-align:top;"><p class="pct">{{ $pct($group['pct']) }}</p></td>
                          </tr>
                        </table>
                        <p class="num">{{ $money($group['hourly']) }} <span style="font-size:8px; color:#8592a5;">/ hr</span></p>
                      </td></tr>
                    </table>
                  </td>
                @endforeach
                @if(count($row) === 1)<td style="width:10px;"></td><td style="width:219px;"></td>@endif
              </tr>
              @if(! $loop->last)<tr><td colspan="3" style="height:10px;"></td></tr>@endif
            @endforeach
          </table>
        </td>
      </tr>
    </table>

    {{-- ── Cost-stack mix + dashboard indicators ──────────── --}}
    <table class="grid" cellpadding="0" cellspacing="0" style="margin-top:18px;">
      <tr>
        <td style="width:430px; vertical-align:top;">
          <table class="panel" cellpadding="0" cellspacing="0" style="width:428px;">
            <tr><td class="panel-pad" style="height:150px;">
              <p class="panel-k">Bill Rate Composition</p>
              <table cellpadding="0" cellspacing="0" style="width:396px; margin-top:12px;">
                @foreach($mix as $group)
                  @php $fill = max(2, (int) round(200 * min(100, max(0, $group['pct'])) / 100)); @endphp
                  <tr>
                    <td style="width:118px; vertical-align:middle; padding:6px 0;"><p class="mix-label">{{ $group['short'] }}</p></td>
                    <td style="width:224px; vertical-align:middle; padding:6px 0;">
                      <table class="mix-track" cellpadding="0" cellspacing="0">
                        <tr><td><table cellpadding="0" cellspacing="0" style="width:{{ $fill }}px;"><tr><td class="mix-fill" style="background:{{ $group['color'] }};"></td></tr></table></td></tr>
                      </table>
                    </td>
                    <td style="width:54px; vertical-align:middle; padding:6px 0;"><p class="mix-pct">{{ $pct($group['pct']) }}</p></td>
                  </tr>
                @endforeach
              </table>
            </td></tr>
          </table>
        </td>
        <td style="width:10px;"></td>
        <td style="width:298px; vertical-align:top;">
          <table class="panel" cellpadding="0" cellspacing="0" style="width:296px;">
            <tr><td class="panel-pad" style="height:150px;">
              <p class="panel-k">Dashboard Indicators</p>
              <table cellpadding="0" cellspacing="0" style="width:264px; margin-top:6px;">
                @foreach($indicators as $i => [$value, $caption])
                  @if($i > 0)<tr><td colspan="2" class="ind-rule"></td></tr>@endif
                  <tr>
                    <td style="width:104px; vertical-align:middle; padding:9px 0;"><p class="ind-num">{{ $value }}</p></td>
                    <td style="width:152px; vertical-align:middle; padding:9px 0 9px 8px;"><p class="ind-cap">{{ $caption }}</p></td>
                  </tr>
                @endforeach
              </table>
            </td></tr>
          </table>
        </td>
      </tr>
    </table>

    {{-- ── Rate benchmark comparison ──────────────────────── --}}
    <table class="grid" cellpadding="0" cellspacing="0" style="margin-top:14px;">
      <tr>
        <td style="width:738px; vertical-align:top;">
          <table class="panel" cellpadding="0" cellspacing="0" style="width:736px;">
            <tr><td class="panel-pad" style="height:132px;">
              <p class="panel-k">Hourly Rate Benchmarks</p>
              <table cellpadding="0" cellspacing="0" style="width:704px; margin-top:10px;">
                @foreach($benchmarkBars as [$label, $value, $color])
                  @php $fill = max(2, (int) round(188 * min(1, max(0, (float) $value / $benchmarkMax)))); @endphp
                  <tr>
                    <td style="width:228px; vertical-align:middle; padding:5px 0;"><p class="bench-label">{{ $label }}</p></td>
                    <td style="width:200px; vertical-align:middle; padding:5px 0;">
                      <table class="bench-track" cellpadding="0" cellspacing="0">
                        <tr><td><table cellpadding="0" cellspacing="0" style="width:{{ $fill }}px;"><tr><td class="bench-fill" style="background:{{ $color }};"></td></tr></table></td></tr>
                      </table>
                    </td>
                    <td style="width:76px; vertical-align:middle; padding:5px 0;"><p class="bench-value">{{ $money($value) }}</p></td>
                    <td style="width:200px; vertical-align:middle; padding:5px 0 5px 14px;">
                      <p class="ind-cap">{{ $billHourly > 0 ? $pct($share((float) $value, $billHourly), 0) . ' of the GASQ bill rate' : '—' }}</p>
                    </td>
                  </tr>
                @endforeach
              </table>
            </td></tr>
          </table>
        </td>
      </tr>
    </table>

    {{-- ── Price realism check ────────────────────────────── --}}
    <table class="flag {{ $vendorPremiumHourly >= 0 ? 'ok' : '' }}" cellpadding="0" cellspacing="0" style="margin-top:14px;">
      <tr><td>
        <p class="k">Price Realism Check</p>
        <p class="t">{{ $realismNote }}</p>
      </td></tr>
    </table>

    {{-- ── Plain-language read of the stack ───────────────── --}}
    <table class="readout" cellpadding="0" cellspacing="0" style="margin-top:12px;">
      <tr>
        <td style="width:106px;"><p class="k">Executive Readout</p></td>
        <td style="width:576px;"><p class="t">{{ $executiveReadout }}</p></td>
      </tr>
    </table>

  </div>

  @include('pdf.workforce._footer', ['page' => $page])
</div>
