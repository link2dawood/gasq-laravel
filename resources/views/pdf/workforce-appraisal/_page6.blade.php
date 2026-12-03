{{-- PAGE 6 — Appraisal assumptions: the input snapshot every figure in this
     document was built from, so a reader can audit the result. --}}
<div class="page">
  @include('pdf.workforce._header', [
      'pageTitle' => 'Appraisal Assumptions',
      'pageSubtitle' => 'Input Snapshot · Audit Trail',
  ])

  <div class="body-pad">

    <table class="band" cellpadding="0" cellspacing="0">
      <tr><td><p>Scenario Inputs</p></td></tr>
    </table>
    <table class="ltable dense" cellpadding="0" cellspacing="0">
      <tr class="head">
        <td style="width:220px;">Input</td>
        <td class="v" style="width:120px;">Value</td>
        <td style="width:220px;">Input</td>
        <td class="v" style="width:120px;">Value</td>
      </tr>
      @foreach($assumptionPairs as $p => $pair)
        <tr class="{{ $p % 2 === 1 ? 'alt' : '' }}">
          <td class="lbl" style="width:220px;">{{ $pair[0][0] }}</td>
          <td class="v" style="width:120px;">{{ $pair[0][1] }}</td>
          <td class="lbl" style="width:220px;">{{ $pair[1][0] ?? '' }}</td>
          <td class="v" style="width:120px;">{{ $pair[1][1] ?? '' }}</td>
        </tr>
      @endforeach
    </table>

    <table class="grid" cellpadding="0" cellspacing="0" style="margin-top:14px;">
      <tr>
        <td style="width:364px; vertical-align:top;">
          <table class="panel tint" cellpadding="0" cellspacing="0" style="width:362px;">
            <tr><td class="panel-pad" style="height:92px;">
              <p class="panel-k">Coverage Basis</p>
              <p class="note" style="margin-top:7px;">{{ $numDec($scopeIn['hoursOfCoveragePerDay'] ?? 0, 1) }} hours a day, {{ $numDec($scopeIn['daysOfCoveragePerWeek'] ?? 0, 1) }} days a week, {{ $num($scopeIn['weeksOfCoverage'] ?? 0) }} weeks of coverage, {{ $numDec($scopeIn['staffPerShift'] ?? 0, 1) }} on post per shift, on {{ $num($hoursPerProfessional) }} paid hours per professional a year.</p>
            </td></tr>
          </table>
        </td>
        <td style="width:10px;"></td>
        <td style="width:364px; vertical-align:top;">
          <table class="panel tint" cellpadding="0" cellspacing="0" style="width:362px;">
            <tr><td class="panel-pad" style="height:92px;">
              <p class="panel-k">Source</p>
              <p class="note" style="margin-top:7px;">Percentages are stated as entered on the calculator and applied to the base wage in the order the build-up prints them. Reference: {{ $kpis['reference'] ?? 'GASQ Workforce-to-Post model' }}.</p>
            </td></tr>
          </table>
        </td>
      </tr>
    </table>

    <p class="note" style="margin-top:12px;">Confidential. Prepared for the recipients named on this document under report {{ $reportNumber }}.</p>

  </div>

  @include('pdf.workforce._footer', ['page' => $page])
</div>
