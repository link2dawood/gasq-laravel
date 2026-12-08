@extends('layouts.app')
@section('title', $estimate->exists ? 'Manage Estimate' : 'Prepare Estimate')
@section('header_variant', 'dashboard')
@section('content')
<div class="container py-4" style="max-width:1050px;">
    <p><a href="{{ route('vendor-estimates.index') }}">Estimate dashboard</a> · <a href="{{ route('vendor-buyer-leads.index') }}">Buyer enquiries</a></p>
    <h1>{{ $estimate->exists ? 'Manage estimate' : 'Prepare estimate' }}</h1>
    @if($estimate->exists)<p class="text-muted">{{ $estimate->number }}</p>@endif
    @if(session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <section class="border rounded p-3 mb-4">
        <h2 class="h5">Buyer submission</h2>
        <p><strong>{{ $lead->contact_name }}</strong>{{ $lead->company ? ' · '.$lead->company : '' }}<br>{{ $lead->email }} · {{ $lead->phone }}<br>{{ $lead->site_address }}</p>
        <p><strong>Service:</strong> {{ $lead->service_type }}<br><strong>Preferred start:</strong> {{ $lead->start_date?->format('M j, Y') ?? 'Not supplied' }}<br><strong>Requested weekly hours:</strong> {{ $lead->weekly_hours ?? 'Not supplied' }}</p>
        <div style="white-space:pre-wrap;overflow-wrap:anywhere;">{{ $lead->scope }}</div>
    </section>
    <section class="border rounded p-3 mb-4">
        <h2 class="h5">Know Before You Bid Calculator</h2>
        <p class="mb-2">Build the cost to protect in the calculator, then bring the figures straight into this estimate. Your scenario saves to your account as you work, so nothing is copied by hand.</p>
        @if($estimate->exists)
            <p class="mb-3"><a class="btn btn-outline-primary btn-sm" href="{{ route('budget-calculator.index', ['from' => 'estimate', 'estimate' => $estimate->id]) }}">Open Know Before You Bid Calculator</a></p>
            @if($estimate->hasBudgetDashboard())
                <div class="alert alert-success py-2 small">
                    <strong>Dashboard attached.</strong> Saved {{ \App\Support\ReportClock::recorded($estimate->budget_scenario_at) ?? 'earlier' }}. The estimate PDF carries the cost to protect summary, the budget summary and the budget line items.
                    <br>The buyer's emailed copy withholds your vendor cost, the capital recovered and the payback period. Your own download shows them in full.
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('vendor-estimates.budget.attach', $estimate) }}">@csrf
                        <button type="submit" class="btn btn-outline-secondary btn-sm">Refresh from my latest figures</button>
                    </form>
                    <form method="POST" action="{{ route('vendor-estimates.budget.detach', $estimate) }}">@csrf @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger btn-sm">Remove the dashboard</button>
                    </form>
                </div>
            @elseif($budgetAvailable ?? false)
                <form method="POST" action="{{ route('vendor-estimates.budget.attach', $estimate) }}">@csrf
                    <button type="submit" class="btn btn-primary btn-sm">Fill from my Know Before You Bid figures</button>
                    <p class="small text-muted mt-2 mb-0">This fills the hourly bill rate, the weekly service hours, the service weeks and the staff required from your saved scenario, and attaches the dashboard to the estimate PDF. Your current pricing is replaced, so review it before sending.</p>
                </form>
            @else
                <p class="small text-muted mb-0">No saved scenario yet. Open the calculator, set the baseline wage and coverage, then come back and fill the pricing from it.</p>
            @endif
        @else
            @if($budget ?? null)
                <div class="alert alert-success py-2 small mb-0"><strong>Pricing filled from your Know Before You Bid figures.</strong> Review the figures below, then save. The dashboard is attached to the estimate PDF when you save.</div>
            @else
                <p class="mb-0">
                    <a class="btn btn-outline-primary btn-sm" href="{{ route('budget-calculator.index', ['from' => 'estimate']) }}">Open Know Before You Bid Calculator</a>
                    <a class="btn btn-primary btn-sm" href="{{ route('vendor-estimates.create', ['lead' => $lead, 'from_budget' => 1]) }}">Fill from my Know Before You Bid figures</a>
                </p>
            @endif
        @endif
    </section>
    <form method="POST" action="{{ $estimate->exists ? route('vendor-estimates.update', $estimate) : route('vendor-estimates.store', $lead) }}">
        @csrf @if($estimate->exists) @method('PATCH') @endif
        @if(! $estimate->exists && ($budget ?? null))<input type="hidden" name="attach_budget" value="1">@endif
        <h2 class="h4">Estimate details</h2>
        <div class="mb-3"><label class="form-label" for="title">Estimate title *</label><input class="form-control" id="title" name="title" maxlength="255" value="{{ old('title', $estimate->title) }}" required></div>
        <div class="mb-3"><label class="form-label" for="scope">Proposed scope of services *</label><textarea class="form-control" id="scope" name="scope" rows="5" maxlength="10000" required>{{ old('scope', $estimate->scope) }}</textarea></div>
        <p class="text-muted">Enter pricing in {{ $estimate->currency }}. Weekly hours are the total billable service hours across all personnel. Monthly costs are annual recurring costs divided by 12.</p>
        @php($currencySymbol = \App\Support\Currency::profile($estimate->currency)['symbol'])
        <div class="row g-3 mb-3">
            {{-- The fifth element marks a money field, so the input carries the
                 currency symbol and nobody has to guess whether a figure is
                 dollars or hours. --}}
            @foreach(['hourly_rate' => ['Hourly bill rate', '0.01', '100000', '0.01', true], 'weekly_hours' => ['Weekly service hours', '0.01', '100000', '0.01', false], 'weeks_per_year' => ['Service weeks per year', '1', '52', '1', false], 'one_time_cost' => [\App\Models\VendorLeadEstimate::ONE_TIME_COST_LABEL, '0', '100000000', '0.01', true]] as $field => [$label, $min, $max, $step, $money])
            <div class="col-md-6">
                <label class="form-label" for="{{ $field }}">{{ $label }} *</label>
                @if($money)
                <div class="input-group">
                    <span class="input-group-text" aria-hidden="true">{{ $currencySymbol }}</span>
                    <input class="form-control" id="{{ $field }}" name="{{ $field }}" type="number" min="{{ $min }}" max="{{ $max }}" step="{{ $step }}" value="{{ old($field, $estimate->$field) }}" required>
                </div>
                @else
                <input class="form-control" id="{{ $field }}" name="{{ $field }}" type="number" min="{{ $min }}" max="{{ $max }}" step="{{ $step }}" value="{{ old($field, $estimate->$field) }}" required>
                @endif
            </div>
            @endforeach
            <div class="col-md-6">
                <label class="form-label" for="staff_required">Staff required</label>
                <input class="form-control" id="staff_required" name="staff_required" type="number" min="0" max="9999" step="1" inputmode="numeric" value="{{ old('staff_required', $estimate->staff_required) }}">
                <div class="form-text">Number of security personnel assigned to this scope. Filled from your Know Before You Bid figures, which round up to whole people. Leave blank if it is not fixed yet.</div>
            </div>
            <div class="col-md-6"><label class="form-label" for="valid_until">Valid through *</label><input class="form-control" id="valid_until" name="valid_until" type="date" value="{{ old('valid_until', $estimate->valid_until?->toDateString()) }}" required></div>
            <div class="col-md-6"><label class="form-label" for="status">Estimate status *</label><select class="form-select" id="status" name="status">@foreach(\App\Models\VendorLeadEstimate::STATUSES as $value => $label)<option value="{{ $value }}" @selected(old('status', $estimate->status) === $value)>{{ $label }}</option>@endforeach</select></div>
        </div>
        <div class="mb-3"><label class="form-label" for="terms">Terms and assumptions</label><textarea class="form-control" id="terms" name="terms" rows="4" maxlength="10000">{{ old('terms', $estimate->terms) }}</textarea></div>
        <button type="submit" class="btn btn-primary">Save estimate</button>
    </form>

    {{-- Supporting files live outside the estimate form: uploading one must not
         depend on the pricing fields validating, and saving the estimate must
         not re-post files the vendor already attached. --}}
    <section class="border rounded p-3 mt-4">
        <h2 class="h5">Supporting files and photos</h2>
        @if($estimate->exists)
        <p class="small text-muted">Site photographs, post orders, certificates of insurance, a contract, a scope of work, a risk assessment. Up to {{ \App\Models\VendorEstimateAttachment::MAX_PER_ESTIMATE }} files, {{ (int) (\App\Models\VendorEstimateAttachment::MAX_KILOBYTES / 1024) }} MB each.</p>
        <p class="small text-muted">Files are private by default. Mark one <strong>Included</strong> and the next estimate email puts it on the buyer's verified access page, behind the same email check as the estimate PDF. Nothing is attached to the email itself, so access stays revocable and every download is logged. Deliveries already sent keep their own copies and are not changed by what you mark here.</p>

        @if($estimate->attachments->isEmpty())
        <p class="text-muted">No files attached yet.</p>
        @else
        <div class="table-responsive"><table class="table align-middle">
            <thead><tr><th>File</th><th>Size</th><th>Added</th><th>Send to buyer</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            @foreach($estimate->attachments as $attachment)
            <tr>
                <td>
                    <a href="{{ route('vendor-estimates.attachments.download', [$estimate, $attachment]) }}">{{ $attachment->original_name }}</a>
                    @if($attachment->isImage())<span class="badge text-bg-light ms-1">Photo</span>@endif
                </td>
                <td>{{ $attachment->readableSize() }}</td>
                <td>{{ \App\Support\ReportClock::stamp($attachment->created_at) }}</td>
                <td>
                    <form method="POST" action="{{ route('vendor-estimates.attachments.share', [$estimate, $attachment]) }}">@csrf @method('PATCH')
                        <input type="hidden" name="share_with_buyer" value="{{ $attachment->share_with_buyer ? 0 : 1 }}">
                        <button class="btn btn-sm {{ $attachment->share_with_buyer ? 'btn-success' : 'btn-outline-secondary' }}" type="submit">{{ $attachment->share_with_buyer ? 'Included' : 'Not included' }}</button>
                    </form>
                </td>
                <td class="text-end">
                    <form method="POST" action="{{ route('vendor-estimates.attachments.destroy', [$estimate, $attachment]) }}" onsubmit="return confirm('Remove {{ addslashes($attachment->original_name) }} from this estimate?');">@csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger" type="submit">Remove</button>
                    </form>
                </td>
            </tr>
            @endforeach
            </tbody>
        </table></div>
        @endif

        @if($estimate->attachments->count() < \App\Models\VendorEstimateAttachment::MAX_PER_ESTIMATE)
        <form method="POST" action="{{ route('vendor-estimates.attachments.store', $estimate) }}" enctype="multipart/form-data" class="mt-2">@csrf
            <label class="form-label" for="attachments">Add files or photos</label>
            <input class="form-control mb-2" type="file" id="attachments" name="attachments[]" multiple accept="{{ collect(\App\Models\VendorEstimateAttachment::ALLOWED_EXTENSIONS)->map(fn ($extension) => '.'.$extension)->implode(',') }}" required>
            <button class="btn btn-outline-primary btn-sm" type="submit">Upload</button>
        </form>
        @else
        <p class="small text-muted mb-0">This estimate is holding the maximum number of files. Remove one before adding another.</p>
        @endif
        @else
        <p class="text-muted mb-0">Save the estimate first, then attach site photographs and supporting documents to it.</p>
        @endif
    </section>
    @if($estimate->exists)
    <section class="border rounded p-3 mt-4">
        <h2 class="h5">Saved estimate summary · {{ $estimate->currency }}</h2>
        <table class="table"><tbody>
            @foreach(['weekly' => 'Weekly recurring cost', 'monthly' => 'Average monthly recurring cost', 'annual' => 'Annual recurring cost', 'first_year' => 'First-year total including the one-time retainer fee'] as $key => $label)<tr><th>{{ $label }}</th><td class="text-end">{{ $estimate->money($estimate->totals()[$key]) }}</td></tr>@endforeach
        </tbody></table>
        <p class="small text-muted">Save changes to refresh these totals. The PDF uses the saved scope and pricing.</p>
        @if($estimate->status === 'ready' && !$estimate->valid_until->isBefore(today()))
        <h3 class="h5">Download protected PDF</h3>
        <form method="POST" action="{{ route('vendor-estimates.download', $estimate) }}">@csrf
            <label class="form-label" for="pdf_password">PDF password (8–32 characters)</label>
            <input type="password" class="form-control mb-2" id="pdf_password" name="pdf_password" minlength="8" maxlength="32" autocomplete="new-password" required>
            <p class="small text-muted">Choose a password to open this PDF. It is not saved or included in the document. Share it with the recipient separately.</p>
            <button class="btn btn-outline-primary" type="submit">Download password-protected PDF</button>
        </form>
        <hr class="my-4">
        <h3 class="h5">Email estimate to buyer</h3>
        <p>Send to <strong>{{ $estimate->buyer['email'] }}</strong> with a protected PDF and a private scheduling link. Password access remains restricted until you release it after the appointment review.</p>
        @if($canEmailEstimate ?? false)
        <form method="POST" action="{{ route('vendor-estimates.send', $estimate) }}">@csrf
            <input type="hidden" name="request_key" value="{{ old('request_key', (string) \Illuminate\Support\Str::uuid()) }}">
            <label class="form-label" for="email-pdf-password">Password for the attached PDF (8–32 characters)</label>
            <input type="password" class="form-control mb-2" id="email-pdf-password" name="pdf_password" minlength="8" maxlength="32" autocomplete="new-password" required>
            <p class="small text-muted">Remember this password. The buyer can retrieve it only after you confirm the appointment review and manually release access. Sending creates a snapshot of the saved estimate.</p>
            <button type="submit" class="btn btn-primary">Send estimate to buyer</button>
        </form>
        @else
        <p class="text-muted"><a href="{{ route('vendor-calendar.index') }}">Enable your GASQ calendar</a> or configure the Bookafy or Calendly appraisal booking URL to enable email delivery with a scheduling link.</p>
        @endif
        @else
        <p class="mb-0">Mark the estimate Ready and set a current validity date to download its protected PDF.</p>
        @endif
    </section>
    <section class="mt-4">
        <h2 class="h4">Email delivery history</h2>
        <p class="small text-muted">Sent means the mail transport accepted the email; inbox delivery is not confirmed. Check any “Needs delivery review” attempt before sending again. A scheduling link opening may also come from an email scanner.</p>
        @forelse($deliveries as $delivery)
        <article class="border rounded p-3 mb-2">
            <strong>{{ \App\Models\VendorEstimateDelivery::STATUSES[$delivery->status] }}</strong>
            <p class="mb-1">To {{ $delivery->recipient }} · Requested {{ \App\Support\ReportClock::recorded($delivery->created_at) }}</p>
            @if($delivery->sent_at)<p class="mb-1">Transport accepted {{ \App\Support\ReportClock::recorded($delivery->sent_at) }}</p>@endif
            @if($delivery->failure_code)<p class="mb-1">Delivery detail: {{ $delivery->failure_code }}</p>@endif
            @if($delivery->scheduling_opened_at)<p class="mb-1">Scheduling link opened {{ \App\Support\ReportClock::recorded($delivery->scheduling_opened_at) }}</p>@endif
            @if($delivery->accessPageLive())
            <p class="mt-2"><a href="{{ $delivery->accessUrl() }}" target="_blank" rel="noopener noreferrer">Buyer PDF access page</a></p>
            @else
            {{-- The access page only answers for a delivery the mail transport
                 has accepted. Linking to it earlier just hands the vendor a 404. --}}
            <p class="mt-2 small text-muted">The buyer PDF access page opens once this email has been sent. Nothing has reached the buyer yet.</p>
            @endif
            @if($delivery->sendStalled())
            <div class="alert alert-warning mt-2 mb-0">
                <p class="mb-1"><strong>This email is still waiting on the background queue.</strong> No queue worker has picked it up, so the buyer has not received the estimate.</p>
                <form method="POST" action="{{ route('vendor-estimates.deliveries.flush', [$estimate, $delivery]) }}">@csrf<button class="btn btn-sm btn-primary" type="submit">Send this email now</button></form>
            </div>
            @endif
            @if($delivery->access_revoked_at)
                <p>Online access revoked {{ \App\Support\ReportClock::recorded($delivery->access_revoked_at) }}.</p>
            @elseif($delivery->password_released_at)
                <p>Password released {{ \App\Support\ReportClock::recorded($delivery->password_released_at) }} by vendor #{{ $delivery->password_released_by }}. Access expires {{ \App\Support\ReportClock::recorded($delivery->access_expires_at) }}.</p>
            @elseif($delivery->status === 'sent' && $delivery->password_hash)
                @php($eligibleReviews = $reviews->filter(fn ($review) => $review->buyer_email === $delivery->recipient && $review->ends_at->gte($delivery->created_at)))
                @if($eligibleReviews->isNotEmpty())
                <details><summary>Release PDF password after review</summary>
                <form method="POST" action="{{ route('vendor-pdf.release', $delivery) }}" class="mt-3">@csrf
                    <label class="form-label" for="review-{{ $delivery->id }}">Completed appointment</label><select class="form-select mb-2" name="appointment_id" id="review-{{ $delivery->id }}">@foreach($eligibleReviews as $review)<option value="{{ $review->id }}">{{ $review->starts_at->setTimezone($review->timezone)->format('M j, Y g:i A T') }} — {{ $review->buyer_name }}</option>@endforeach</select>
                    <label class="form-label" for="release-password-{{ $delivery->id }}">Original password for this PDF</label><input class="form-control mb-2" type="password" name="pdf_password" id="release-password-{{ $delivery->id }}" autocomplete="off" minlength="8" maxlength="32" required>
                    <label class="mb-2"><input type="checkbox" name="review_completed" value="1" required> I confirm the review took place with the buyer and authorized budget decision-maker.</label><br>
                    <button class="btn btn-primary btn-sm" type="submit">Release password access</button>
                </form></details>
                @elseif(!$delivery->native_scheduling)
                <details><summary>Record completed external review and release access</summary>
                <form class="mt-3" method="POST" action="{{ route('vendor-pdf.release', $delivery) }}">@csrf
                    <p class="small text-muted">Record the actual completed Bookafy/Calendly review. Times below must include a UTC offset, for example 2026-11-08T14:00:00-05:00. This is your attestation, not an automated provider confirmation.</p>
                    <label class="form-label">Appointment reference<input class="form-control mb-2" name="external_review_reference" maxlength="255" required></label>
                    <label class="form-label">Review started (with UTC offset)<input class="form-control mb-2" name="external_review_started_at" placeholder="2026-11-08T14:00:00-05:00" required></label>
                    <label class="form-label">Review ended (with UTC offset)<input class="form-control mb-2" name="external_review_ended_at" placeholder="2026-11-08T14:30:00-05:00" required></label>
                    <label class="form-label">Original PDF password<input class="form-control mb-2" type="password" name="pdf_password" autocomplete="off" minlength="8" maxlength="32" required></label>
                    <label><input type="checkbox" name="review_completed" value="1" required> I confirm this review took place with the buyer and authorized decision-maker.</label><br>
                    <button class="btn btn-primary btn-sm mt-2" type="submit">Record review &amp; release access</button>
                </form></details>
                @else<p class="small text-muted">Password restricted. A completed, uncanceled appointment review is required before release.</p>@endif
            @elseif(!$delivery->password_hash)<p class="small text-muted">This older PDF has no password verifier. Prepare and send a new delivery to use controlled release.</p>
            @endif
            @unless($delivery->access_revoked_at)
            <form class="mt-2" method="POST" action="{{ route('vendor-pdf.revoke', $delivery) }}">@csrf<button class="btn btn-sm btn-outline-danger" type="submit">Revoke online PDF access</button></form>
            @endunless

        </article>
        @empty
        <p class="text-muted">No email delivery attempts yet.</p>
        @endforelse
        {{ $deliveries->links() }}
    </section>
    <section class="mt-4"><h2 class="h4">Protected PDF access history</h2>
    <p class="small text-muted">Times are UTC. Records cover app activity and identify each PDF by its checksum. Opens of emailed or downloaded PDFs outside the website cannot be observed.</p>
    <div class="table-responsive"><table class="table"><thead><tr><th>Time (UTC)</th><th>Event</th><th>Delivery / actor</th><th>PDF checksum</th></tr></thead><tbody>
    @forelse($accessHistory as $event)<tr><td>{{ \App\Support\ReportClock::recorded($event->created_at, 'M j, Y H:i:s') }}</td><td>{{ str_replace('_', ' ', $event->event) }}</td><td>{{ $event->vendor_estimate_delivery_id ?? 'Vendor download' }} / {{ $event->actor_id ?? 'Buyer or system' }}</td><td><small title="{{ $event->pdf_sha256 }}">{{ substr($event->pdf_sha256 ?? '', 0, 12) }}</small></td></tr>@empty<tr><td colspan="4">No protected PDF activity recorded yet.</td></tr>@endforelse
    </tbody></table></div>{{ $accessHistory->links() }}
    </section>
    @endif
</div>
@endsection
