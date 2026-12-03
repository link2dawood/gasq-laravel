{{-- PAGE 2 — CFO bill rate build-up: every line of the stack, hourly and annual,
     with each section subtotal and the loaded bill rate at the foot. --}}
<div class="page page-break">
  @include('pdf.workforce._header', [
      'pageTitle' => 'CFO Bill Rate Build-Up',
      'pageSubtitle' => 'Line-by-Line Cost Stack · Hourly and Annual',
  ])

  <div class="body-pad">

    <table class="band" cellpadding="0" cellspacing="0">
      <tr><td><p>Consolidated Bill Rate Build-Up</p></td></tr>
    </table>
    <table class="ltable tight" cellpadding="0" cellspacing="0">
      <tr class="head">
        <td style="width:420px;">Description</td>
        <td class="v" style="width:116px;">Hourly</td>
        <td class="v" style="width:116px;">Annual</td>
      </tr>
      @foreach($mix as $index => $group)
        @php $section = $sections[$index]; @endphp
        <tr class="group">
          <td style="width:420px;">{{ $section['title'] }}</td>
          <td class="v" style="width:116px;">{{ $money($group['hourly']) }}</td>
          <td class="v" style="width:116px;">{{ $money($group['annual']) }}</td>
        </tr>
        @foreach((array) ($section['rows'] ?? []) as $r => $line)
          <tr class="{{ ($line['highlight'] ?? false) ? 'key' : ($r % 2 === 1 ? 'alt' : '') }}">
            <td class="lbl" style="width:420px;">{{ $line['label'] }}</td>
            <td class="v" style="width:116px;">{{ $money($line['hourly'] ?? 0) }}</td>
            <td class="v" style="width:116px;">{{ $money($line['annual'] ?? 0) }}</td>
          </tr>
        @endforeach
        <tr class="sub">
          <td style="width:420px;">{{ $section['subtotal']['label'] ?? 'Subtotal' }}</td>
          <td class="v" style="width:116px;">{{ $money($section['subtotal']['hourly'] ?? 0) }}</td>
          <td class="v" style="width:116px;">{{ $money($section['subtotal']['annual'] ?? 0) }}</td>
        </tr>
        @if(! empty($section['laborPlusFringe']))
          <tr class="sub">
            <td style="width:420px;">{{ $section['laborPlusFringe']['label'] }}</td>
            <td class="v" style="width:116px;">{{ $money($section['laborPlusFringe']['hourly']) }}</td>
            <td class="v" style="width:116px;">{{ $money($section['laborPlusFringe']['annual']) }}</td>
          </tr>
        @endif
      @endforeach
      <tr class="grand">
        <td style="width:420px;">{{ $cfo['grandTotal']['label'] ?? 'Total Loaded Bill Rate' }}</td>
        <td class="v" style="width:116px;">{{ $money($billHourly) }}</td>
        <td class="v" style="width:116px;">{{ $money($billAnnual) }}</td>
      </tr>
    </table>

    <table class="grid" cellpadding="0" cellspacing="0" style="margin-top:12px;">
      <tr>
        <td style="width:364px; vertical-align:top;">
          <table class="panel tint" cellpadding="0" cellspacing="0" style="width:362px;">
            <tr><td class="panel-pad" style="height:84px;">
              <p class="panel-k">How the Annual Column Is Built</p>
              <p class="note" style="margin-top:7px;">Each hourly figure is multiplied by the {{ $billableHoursPhrase }} this appraisal carries, the coverage volume carried by the scope of work on the next page. Change the coverage and every annual figure in this document moves with it.</p>
            </td></tr>
          </table>
        </td>
        <td style="width:10px;"></td>
        <td style="width:364px; vertical-align:top;">
          <table class="panel tint" cellpadding="0" cellspacing="0" style="width:362px;">
            <tr><td class="panel-pad" style="height:84px;">
              <p class="panel-k">Workforce Baseline Assumption</p>
              <p class="note" style="margin-top:7px;">The stack is built from a {{ $money($baselineLaborRate > 0 ? $baselineLaborRate : (float) ($sections[0]['rows'][0]['hourly'] ?? 0)) }} baseline labor rate, loaded through fringe and employer burden, operations and support, then overhead, G&amp;A and profit to the bill rate above.</p>
            </td></tr>
          </table>
        </td>
      </tr>
    </table>

  </div>

  @include('pdf.workforce._footer', ['page' => $page])
</div>
