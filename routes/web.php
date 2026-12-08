<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PrivateEstimateBuyerController;
use App\Http\Controllers\AdminSecureDocumentController;
use App\Http\Controllers\SecureDocumentViewerController;
use App\Http\Controllers\VendorAccessController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\AdminVendorOpportunityController;
use App\Http\Controllers\OpenBidOfferController;
use App\Http\Controllers\StripeCreditsController;
use App\Http\Controllers\VendorEstimateSubmissionController;
use App\Http\Controllers\VendorLeadsController;
use App\Http\Controllers\VendorOpportunityController;
use App\Http\Controllers\VendorQuestionnaireController;

Route::get('/', [PageController::class, 'landing'])->name('landing');
Route::post('/webhooks/calendly/appraisals', \App\Http\Controllers\CalendlyAppraisalWebhookController::class)
    ->middleware('throttle:120,1')->name('appraisals.calendly-webhook');
Route::post('/webhooks/bookafy/appraisals/{token}', \App\Http\Controllers\BookafyAppraisalWebhookController::class)
    ->middleware('throttle:120,1')->name('appraisals.bookafy-webhook');
Route::get('/appraisal-appointments/{appointment}', [\App\Http\Controllers\AppraisalAppointmentController::class, 'show'])
    ->middleware(['signed', 'throttle:60,1'])->name('appraisal-appointments.show');
Route::post('/appraisal-appointments/{appointment}', [\App\Http\Controllers\AppraisalAppointmentController::class, 'confirm'])
    ->middleware(['signed', 'throttle:20,1'])->name('appraisal-appointments.confirm');
Route::get('/marketplace-landing', [PageController::class, 'marketplaceLanding'])->name('marketplace-landing');
Route::get('/pricing', [PageController::class, 'pricing'])->name('pricing');
Route::get('/pricing/buyers', [PageController::class, 'buyerPricing'])->name('pricing.buyers');
Route::get('/pricing/vendors', [PageController::class, 'vendorPricing'])->name('pricing.vendors');
Route::get('/faq', [PageController::class, 'faq'])->name('faq');
// Buyer/Vendor FAQs are dashboard-only (accessed while logged in), not public.
Route::middleware('auth')->group(function () {
    Route::get('/vendor/estimates', [\App\Http\Controllers\VendorLeadEstimateController::class, 'index'])->name('vendor-estimates.index');
    Route::get('/vendor/buyer-leads/{lead}/estimates/create', [\App\Http\Controllers\VendorLeadEstimateController::class, 'create'])->name('vendor-estimates.create');
    Route::post('/vendor/buyer-leads/{lead}/estimates', [\App\Http\Controllers\VendorLeadEstimateController::class, 'store'])->name('vendor-estimates.store');
    Route::get('/vendor/estimates/{estimate}/edit', [\App\Http\Controllers\VendorLeadEstimateController::class, 'edit'])->name('vendor-estimates.edit');
    Route::patch('/vendor/estimates/{estimate}', [\App\Http\Controllers\VendorLeadEstimateController::class, 'update'])->name('vendor-estimates.update');
    Route::post('/vendor/estimates/{estimate}/budget', [\App\Http\Controllers\VendorLeadEstimateController::class, 'attachBudget'])->name('vendor-estimates.budget.attach');
    Route::delete('/vendor/estimates/{estimate}/budget', [\App\Http\Controllers\VendorLeadEstimateController::class, 'detachBudget'])->name('vendor-estimates.budget.detach');
    Route::post('/vendor/estimates/{estimate}/pdf', [\App\Http\Controllers\VendorLeadEstimateController::class, 'download'])->middleware('throttle:10,1')->name('vendor-estimates.download');
    Route::post('/vendor/estimates/{estimate}/email', [\App\Http\Controllers\VendorLeadEstimateController::class, 'send'])->middleware('throttle:5,1')->name('vendor-estimates.send');
    // Supporting files and photos on an estimate. Private disk, vendor-scoped.
    Route::post('/vendor/estimates/{estimate}/attachments', [\App\Http\Controllers\VendorEstimateAttachmentController::class, 'store'])->middleware('throttle:30,1')->name('vendor-estimates.attachments.store');
    Route::get('/vendor/estimates/{estimate}/attachments/{attachment}', [\App\Http\Controllers\VendorEstimateAttachmentController::class, 'download'])->name('vendor-estimates.attachments.download');
    Route::patch('/vendor/estimates/{estimate}/attachments/{attachment}/share', [\App\Http\Controllers\VendorEstimateAttachmentController::class, 'share'])->name('vendor-estimates.attachments.share');
    Route::delete('/vendor/estimates/{estimate}/attachments/{attachment}', [\App\Http\Controllers\VendorEstimateAttachmentController::class, 'destroy'])->name('vendor-estimates.attachments.destroy');
    // Push a delivery the queue never picked up. Same job, run in-request.
    Route::post('/vendor/estimates/{estimate}/deliveries/{delivery}/send-now', [\App\Http\Controllers\VendorLeadEstimateController::class, 'flush'])->middleware('throttle:5,1')->name('vendor-estimates.deliveries.flush');
    Route::post('/vendor/pdf-deliveries/{delivery}/release', [\App\Http\Controllers\VendorPdfPasswordController::class, 'release'])->middleware('throttle:5,1')->name('vendor-pdf.release');
    Route::post('/vendor/pdf-deliveries/{delivery}/revoke', [\App\Http\Controllers\VendorPdfPasswordController::class, 'revoke'])->name('vendor-pdf.revoke');
    Route::get('/vendor/calendar', [\App\Http\Controllers\VendorCalendarController::class, 'index'])->name('vendor-calendar.index');
    Route::post('/vendor/calendar/settings', [\App\Http\Controllers\VendorCalendarController::class, 'settings'])->name('vendor-calendar.settings');
    Route::post('/vendor/calendar/slots', [\App\Http\Controllers\VendorCalendarController::class, 'publish'])->name('vendor-calendar.publish');
    Route::delete('/vendor/calendar/slots/{slot}', [\App\Http\Controllers\VendorCalendarController::class, 'remove'])->name('vendor-calendar.remove');
    Route::post('/vendor/calendar/appointments/{appointment}/cancel', [\App\Http\Controllers\VendorCalendarController::class, 'cancel'])->name('vendor-calendar.cancel');
    Route::get('/buyer-faq', [PageController::class, 'buyerFaq'])->name('buyer-faq');
    Route::get('/vendor-faq', [PageController::class, 'vendorFaq'])->name('vendor-faq');
});
Route::get('/payscale', [PageController::class, 'payScale'])->name('payscale');
// GASQ Impact — public "by the numbers" dashboard (GASQ's own USD figures, live).
Route::get('/impact', [App\Http\Controllers\GasqImpactController::class, 'index'])->name('impact');
Route::get('/payment-model', [PageController::class, 'paymentPolicy'])->name('payment-policy');
Route::get('/terms-and-conditions', [PageController::class, 'terms'])->name('terms');
Route::get('/privacy-policy', [PageController::class, 'privacy'])->name('privacy-policy');
Route::view('/about', 'pages.about')->name('about');
Route::view('/why-gasq-works', 'pages.why-gasq-works')->name('why-gasq-works');
// Trust standards — what the GASQ Certified mark covers, and what "prequalified
// vendor" is actually measured against. Linked from every place those claims appear.
Route::view('/gasq-certified', 'pages.gasq-certified')->name('gasq-certified');
Route::view('/vendor-qualification-standard', 'pages.vendor-qualification-standard')->name('vendor-qualification-standard');
Route::get('/contact', [App\Http\Controllers\ContactController::class, 'index'])->name('contact');
Route::post('/contact', [App\Http\Controllers\ContactController::class, 'submit'])->name('contact.submit');
Route::view('/security-services', 'pages.security-services')->name('security-services');
Route::view('/industries-served', 'pages.industries-served')->name('industries-served');
Route::view('/vendor-membership', 'pages.vendor-membership')->name('vendor-membership');
Route::view('/license/buyer', 'pages.license-buyer')->name('license.buyer');
Route::view('/license/seller', 'pages.license-seller')->name('license.seller');
// Verified Shared Resource Rate(tm) — vendor proves operating scale, then submits a
// line-item bill-rate breakdown. Clearing the hours gate only earns the right to apply.
Route::middleware(['auth', 'phone.verified', 'vendor'])->group(function () {
    Route::get('/vendor/shared-resource', [App\Http\Controllers\SharedResourceController::class, 'index'])->name('shared-resource.index');
    Route::post('/vendor/shared-resource/volume', [App\Http\Controllers\SharedResourceController::class, 'storeVolume'])->name('shared-resource.volume.store');
    Route::get('/vendor/shared-resource/breakdown', [App\Http\Controllers\SharedResourceController::class, 'editBreakdown'])->name('shared-resource.breakdown.edit');
    Route::post('/vendor/shared-resource/breakdown', [App\Http\Controllers\SharedResourceController::class, 'storeBreakdown'])->name('shared-resource.breakdown.store');
});

// Vendor-only standalone calculators.
Route::middleware(['auth', 'phone.verified', 'vendor'])->group(function () {
    Route::get('/post-coverage-schedule', function () {
        return view('calculators.post-coverage-schedule');
    })->name('post-coverage-schedule');

    Route::get('/gasq-tco-calculator', function () {
        return view('calculators.gasq-tco-calculator');
    })->name('gasq-tco-calculator.index');

    Route::get('/government-contract-calculator', function () {
        return view('calculators.government-contract-calculator');
    })->name('government-contract-calculator.index');
});

Route::get('/open-bid-offer', OpenBidOfferController::class)
    ->middleware('auth')
    ->name('open-bid-offer.index');
Route::get('/estimate-follow-ups/{token}/open', [App\Http\Controllers\EstimateFollowUpController::class, 'open'])->name('estimate-follow-ups.open');
Route::get('/estimate-follow-ups/{token}/review', [App\Http\Controllers\EstimateFollowUpController::class, 'review'])->name('estimate-follow-ups.review');
Route::get('/estimate-follow-ups/{token}/convert', [App\Http\Controllers\EstimateFollowUpController::class, 'convert'])->name('estimate-follow-ups.convert');

Route::get('/vendor-opportunities/{invitation}', [VendorOpportunityController::class, 'show'])
    ->middleware('signed')
    ->name('vendor-opportunities.show');

Route::get('/post-job', function () {
    return view('calculators.post-job');
})->name('post-job.index');

Route::get('/calculator', function () {
    return view('calculators.index');
})
    ->middleware(['auth', 'calc.credits:calculator_hub_access'])
    ->name('calculator.index');

// Public by design: a guest can run an estimate and see the Cost to Protect result
// (Steps 1-2) without an account. Step 3 — the full analysis, the PDF, posting a job,
// reaching vendors — stays gated in the view, and those POST endpoints still require
// auth. Vendors are still charged their session credits by calc.credits.
Route::match(['get', 'post'], '/instant-estimator', [App\Http\Controllers\InstantEstimatorController::class, 'index'])
    ->middleware(['calc.credits:instant_estimator_access'])
    ->name('instant-estimator.index');

Route::get('/vendor-form', function () {
    return view('pages.vendor-form');
})->name('vendor-form.index');

Route::get('/register/buyer', function () {
    \App\Support\Funnel::record(\App\Support\Funnel::REGISTRATION_STARTED, ['form' => 'buyer']);

    return view('pages.register-buyer');
})->name('register.buyer.index');

Route::get('/register/vendor', function () {
    \App\Support\Funnel::record(\App\Support\Funnel::REGISTRATION_STARTED, ['form' => 'vendor']);

    return view('pages.register-vendor');
})->name('register.vendor.index');

Route::get('/buyer-enquiries/{token}', [\App\Http\Controllers\VendorBuyerLeadController::class, 'show'])
    ->middleware('throttle:60,1')->name('buyer-enquiries.show');
Route::get('/estimate-review/{token}', \App\Http\Controllers\VendorEstimateSchedulingController::class)
    ->middleware('throttle:60,1')->name('vendor-estimate-scheduling');
Route::post('/estimate-review/{token}', [\App\Http\Controllers\VendorEstimateBookingController::class, 'book'])->middleware('throttle:10,1')->name('vendor-review.book');
Route::get('/review-appointments/{token}', [\App\Http\Controllers\VendorEstimateBookingController::class, 'manage'])->middleware('throttle:60,1')->name('vendor-review.manage');
Route::post('/review-appointments/{token}/cancel', [\App\Http\Controllers\VendorEstimateBookingController::class, 'cancel'])->middleware('throttle:10,1')->name('vendor-review.cancel');
Route::get('/estimate-access/{token}', [\App\Http\Controllers\VendorPdfPasswordController::class, 'show'])->middleware('throttle:60,1')->name('vendor-pdf.show');
Route::post('/estimate-access/{token}/code', [\App\Http\Controllers\VendorPdfPasswordController::class, 'code'])->middleware('throttle:5,1')->name('vendor-pdf.code');
Route::post('/estimate-access/{token}/verify', [\App\Http\Controllers\VendorPdfPasswordController::class, 'verify'])->middleware('throttle:10,1')->name('vendor-pdf.verify');
Route::post('/estimate-access/{token}/reveal', [\App\Http\Controllers\VendorPdfPasswordController::class, 'reveal'])->middleware('throttle:20,1')->name('vendor-pdf.reveal');
Route::post('/estimate-access/{token}/download', [\App\Http\Controllers\VendorPdfPasswordController::class, 'download'])->middleware('throttle:20,1')->name('vendor-pdf.download');
// Supporting documents sent with that delivery. Same verification gate as the
// estimate PDF, and withdrawn with it when access is revoked.
Route::post('/estimate-access/{token}/documents/{document}', [\App\Http\Controllers\VendorPdfPasswordController::class, 'document'])->middleware('throttle:20,1')->name('vendor-pdf.document');
Route::post('/buyer-enquiries/{token}', [\App\Http\Controllers\VendorBuyerLeadController::class, 'store'])
    ->middleware('throttle:10,1')->name('buyer-enquiries.store');

// Auth-only routes (phone verification)
Route::middleware('auth')->group(function () {
    Route::get('/vendor/buyer-leads', [\App\Http\Controllers\VendorBuyerLeadController::class, 'index'])->name('vendor-buyer-leads.index');
    Route::post('/vendor/buyer-leads/invitation', [\App\Http\Controllers\VendorBuyerLeadController::class, 'rotate'])->name('vendor-buyer-leads.rotate');
    Route::post('/vendor/buyer-leads/invitation/send', [\App\Http\Controllers\VendorBuyerLeadController::class, 'sendInvitation'])
        ->middleware('throttle:20,1')->name('vendor-buyer-leads.send-invitation');
    Route::patch('/vendor/buyer-leads/{lead}', [\App\Http\Controllers\VendorBuyerLeadController::class, 'update'])->name('vendor-buyer-leads.update');
    Route::post('/vendor/buyer-leads/{lead}/company-intel', [\App\Http\Controllers\VendorBuyerLeadController::class, 'lookupCompany'])
        ->middleware('throttle:20,1')->name('vendor-buyer-leads.company-intel');
    Route::get('/vendor/leads', [VendorLeadsController::class, 'index'])->name('vendor-leads.index');
    Route::get('/vendor-opportunities/manage/{invitation}', [VendorOpportunityController::class, 'manage'])
        ->name('vendor-opportunities.manage');

    // Private estimate → the buyer-facing side-by-side comparison report. The
    // vendor previews exactly what the buyer sees, then sends the PDF.
    Route::get('/vendor/private-estimates/{estimate}/comparison', [\App\Http\Controllers\PrivateEstimateReportController::class, 'show'])
        ->name('private-estimates.report.show');
    Route::post('/vendor/private-estimates/{estimate}/comparison.pdf', [\App\Http\Controllers\PrivateEstimateReportController::class, 'download'])
        ->middleware('throttle:20,1')->name('private-estimates.report.download');

    // Phone verification (signup OTP)
    Route::get('/phone/verify', [App\Http\Controllers\Auth\PhoneVerificationController::class, 'show'])->name('phone.verify.show');
    Route::post('/phone/verify/send', [App\Http\Controllers\Auth\PhoneVerificationController::class, 'send'])->name('phone.verify.send');
    Route::post('/phone/verify', [App\Http\Controllers\Auth\PhoneVerificationController::class, 'check'])->name('phone.verify.check');
});

// Master Inputs should remain editable anytime (no credits needed).
Route::middleware(['auth', 'phone.verified'])->group(function () {
    Route::post('/jobs/{job}/baseline-wage-adjustment', [App\Http\Controllers\BaselineWageResponseController::class, 'requestAdjustment'])->name('jobs.baseline-wage-adjustment.request');
    Route::post('/baseline-wage-adjustments/{response}/resolve', [App\Http\Controllers\BaselineWageResponseController::class, 'resolve'])->name('baseline-wage-adjustments.resolve');
    Route::get('/master-inputs', [App\Http\Controllers\MasterInputsController::class, 'index'])->name('master-inputs.index');
});

// Buyer estimator helpers and buyer job flow.
Route::middleware(['auth'])->group(function () {
    Route::post('/instant-estimator/prepare-job', [App\Http\Controllers\JobPostingController::class, 'prepareFromEstimator'])
        ->name('instant-estimator.prepare-job');
    Route::post('/instant-estimator/checkout-fee', [App\Http\Controllers\InstantEstimatorFeeCheckoutController::class, 'store'])
        ->name('instant-estimator.fee-checkout');

    // Vendor → submit estimate to a buyer who posted a job
    Route::get('/vendor-estimate-submissions/open-jobs', [VendorEstimateSubmissionController::class, 'openJobs'])
        ->name('vendor-estimate-submissions.open-jobs');
    Route::post('/vendor-estimate-submissions', [VendorEstimateSubmissionController::class, 'store'])
        ->name('vendor-estimate-submissions.store');

    // Jobs (create, edit, delete) and bids — phone verification is required before
    // a buyer can post a job. Unverified users are redirected to /phone/verify by
    // the phone.verified middleware.
    Route::middleware(['phone.verified'])->group(function () {
        Route::post('/jobs/create/start', [App\Http\Controllers\JobPostingController::class, 'start'])->name('jobs.create.start');
        Route::post('/jobs/preview', [App\Http\Controllers\JobPostingController::class, 'preview'])->name('jobs.preview');
        Route::get('/jobs/review', [App\Http\Controllers\JobPostingController::class, 'review'])->name('jobs.review');
        Route::post('/jobs/review/edit', [App\Http\Controllers\JobPostingController::class, 'editReview'])->name('jobs.review.edit');
        Route::post('/jobs/publish', [App\Http\Controllers\JobPostingController::class, 'publish'])->name('jobs.publish');
        Route::post('/jobs/{job}/hire', [App\Http\Controllers\JobPostingController::class, 'hire'])->name('jobs.hire');
        Route::post('/jobs/{job}/close', [App\Http\Controllers\JobPostingController::class, 'close'])->name('jobs.close');
        Route::post('/jobs/{job}/workflow-status', [App\Http\Controllers\JobPostingController::class, 'updateWorkflowStatus'])->name('jobs.workflow-status');

        // Interview Scheduler — buyer control room (setup, slots, invites, scoring, reveal).
        Route::get('/jobs/{job}/interviews', [App\Http\Controllers\InterviewController::class, 'manage'])->name('interviews.manage');
        Route::post('/jobs/{job}/interviews/config', [App\Http\Controllers\InterviewController::class, 'saveConfig'])->name('interviews.config');
        Route::post('/jobs/{job}/interviews/slots', [App\Http\Controllers\InterviewController::class, 'addSlot'])->name('interviews.slots.add');
        Route::delete('/jobs/{job}/interviews/slots/{slot}', [App\Http\Controllers\InterviewController::class, 'deleteSlot'])->name('interviews.slots.delete');
        Route::post('/jobs/{job}/interviews/invite', [App\Http\Controllers\InterviewController::class, 'invite'])->name('interviews.invite');
        Route::post('/jobs/{job}/interviews/{interview}/score', [App\Http\Controllers\InterviewController::class, 'score'])->name('interviews.score');
        Route::post('/jobs/{job}/interviews/certify', [App\Http\Controllers\InterviewController::class, 'certify'])->name('interviews.certify');
        Route::post('/jobs/{job}/interviews/reveal', [App\Http\Controllers\InterviewController::class, 'reveal'])->name('interviews.reveal');

        Route::resource('jobs', App\Http\Controllers\JobPostingController::class)->except(['index', 'show'])->names('jobs');
    });

    // Interview Scheduler — vendor self-scheduling (auth, no phone-verify needed).
    Route::get('/my-interviews', [App\Http\Controllers\InterviewController::class, 'myInterviews'])->name('interviews.vendor.index');
    Route::get('/my-interviews/{interview}', [App\Http\Controllers\InterviewController::class, 'schedule'])->name('interviews.vendor.schedule');
    Route::post('/my-interviews/{interview}/book', [App\Http\Controllers\InterviewController::class, 'book'])->name('interviews.vendor.book');
    Route::post('/my-interviews/{interview}/prep-ack', [App\Http\Controllers\InterviewController::class, 'acknowledgePrep'])->name('interviews.vendor.prep-ack');
    Route::get('/interviews/{interview}/calendar.ics', [App\Http\Controllers\InterviewController::class, 'ics'])->name('interviews.ics');
    Route::post('/jobs/{job}/bids', [App\Http\Controllers\BidController::class, 'store'])->name('bids.store');
    Route::post('/jobs/{job}/offer-response', [App\Http\Controllers\BidController::class, 'offerResponse'])->name('bids.offer-response');
    Route::put('/bids/{bid}', [App\Http\Controllers\BidController::class, 'update'])->name('bids.update');
    Route::post('/bids/{bid}/respond', [App\Http\Controllers\BidController::class, 'respond'])->name('bids.respond');
    Route::post('/bids/{bid}/counter-offer', [App\Http\Controllers\BidController::class, 'counterOffer'])->name('bids.counter-offer');

    // ── GASQ Vendor Access ──────────────────────────────────────────────
    // One invited vendor, one qualified opportunity, ten stages in order.
    // The invitation is the credential; the signed-in vendor account is the
    // identity. Both are checked on every request in VendorAccessGate.
    Route::prefix('vendor-access')->name('vendor-access.')->group(function () {
        Route::get('/{invitation}', [VendorAccessController::class, 'enter'])->name('enter');
        Route::get('/{invitation}/stage/{stage}', [VendorAccessController::class, 'stage'])->name('stage');
        Route::post('/{invitation}/reviewed', [VendorAccessController::class, 'reviewed'])->name('reviewed');
        Route::post('/{invitation}/accept', [VendorAccessController::class, 'accept'])->name('accept');
        Route::post('/{invitation}/decline', [VendorAccessController::class, 'decline'])->name('decline');
        Route::post('/{invitation}/request-adjustment', [VendorAccessController::class, 'requestAdjustment'])->name('request-adjustment');
        Route::post('/{invitation}/qualify', [VendorAccessController::class, 'qualify'])->name('qualify');
    });

    Route::post('/vendor-opportunities/{invitation}/accept', [VendorOpportunityController::class, 'accept'])
        ->name('vendor-opportunities.accept');
    Route::post('/vendor-opportunities/{invitation}/decline', [VendorOpportunityController::class, 'decline'])
        ->name('vendor-opportunities.decline');
    Route::post('/vendor-opportunities/{invitation}/bid', [VendorOpportunityController::class, 'submitBid'])
        ->name('vendor-opportunities.submit-bid');

    // Vendor qualification questionnaire (post offer-acceptance)
    Route::post('/vendor-questionnaires/start/{bid}', [VendorQuestionnaireController::class, 'start'])
        ->name('vendor-questionnaires.start');
    Route::get('/vendor-questionnaires/{questionnaire}/{step?}', [VendorQuestionnaireController::class, 'show'])
        ->whereNumber('step')
        ->name('vendor-questionnaires.show');
    Route::post('/vendor-questionnaires/{questionnaire}/save/{step}', [VendorQuestionnaireController::class, 'saveStep'])
        ->whereNumber('step')
        ->name('vendor-questionnaires.save-step');
    Route::post('/vendor-questionnaires/{questionnaire}/submit', [VendorQuestionnaireController::class, 'submit'])
        ->name('vendor-questionnaires.submit');
});

// ── GASQ Secure Document Center ─────────────────────────────────────────────
// Customer-facing PDFs delivered by recipient-specific link instead of as an
// attachment. The link identifies a recipient; the emailed code authorises
// them. Nothing here exposes the stored file's location.
Route::prefix('document')->name('secure-documents.')->group(function () {
    Route::get('/{token}', [SecureDocumentViewerController::class, 'open'])->name('open');
    Route::post('/{token}/request-access', [SecureDocumentViewerController::class, 'requestAccess'])
        ->middleware('throttle:10,1')->name('request-access');
    Route::post('/session/code', [SecureDocumentViewerController::class, 'sendCode'])
        ->middleware('throttle:6,1')->name('send-code');
    Route::post('/session/verify', [SecureDocumentViewerController::class, 'verify'])
        ->middleware('throttle:10,1')->name('verify');
    Route::get('/session/view', [SecureDocumentViewerController::class, 'view'])->name('view');
    Route::get('/session/file', [SecureDocumentViewerController::class, 'file'])->name('file');
    Route::post('/session/heartbeat', [SecureDocumentViewerController::class, 'heartbeat'])->name('heartbeat');
});

// ── GASQ Private Estimate by Invitation ─────────────────────────────────────
// Public, account-free buyer flow. The invitation token identifies the estimate;
// a six-digit email code authorises the session (spec 41: credential separation).
// Sending and checking codes is rate limited by IP.
Route::prefix('private')->name('private-estimates.buyer.')->group(function () {
    Route::get('/{token}', [PrivateEstimateBuyerController::class, 'show'])->name('show');
    Route::post('/{token}/code', [PrivateEstimateBuyerController::class, 'sendCode'])
        ->middleware('throttle:6,1')->name('send-code');
    Route::post('/{token}/verify', [PrivateEstimateBuyerController::class, 'verifyCode'])
        ->middleware('throttle:10,1')->name('verify-code');
});

// Public buyer review (tokenized, no auth required)
Route::get('/buyer-review/vendor-questionnaire/{token}', [VendorQuestionnaireController::class, 'buyerReview'])
    ->name('vendor-questionnaires.buyer-review');

// Budget calculator — open to any authenticated user (buyers and vendors).
// Buyers see a simplified view (sensitive allocation breakdowns are hidden in
// the blade via $isBuyerView); vendors still see the full breakdown.
Route::middleware(['auth', 'phone.verified'])->group(function () {
    Route::get('/budget-calculator', function () { return view('calculators.budget'); })->name('budget-calculator.index');
});

Route::middleware(['auth', 'phone.verified', 'vendor', 'has.credits', 'buyer.has_job', 'master.inputs'])->group(function () {
    Route::get('/main-menu-calculator', [App\Http\Controllers\MainMenuCalculatorController::class, 'index'])->name('main-menu-calculator.index');
    Route::post('/main-menu-calculator', [App\Http\Controllers\MainMenuCalculatorController::class, 'index'])->name('main-menu-calculator.post');

    Route::get('/security-billing', [App\Http\Controllers\SecurityBillingController::class, 'index'])->name('security-billing.index');
    Route::post('/security-billing', [App\Http\Controllers\SecurityBillingController::class, 'index'])->name('security-billing.post');

    Route::get('/mobile-patrol-calculator', [App\Http\Controllers\MobilePatrolController::class, 'calculator'])->middleware('calc.credits:mobile_patrol_calculator_access')->name('mobile-patrol-calculator');
    Route::post('/mobile-patrol-calculator', [App\Http\Controllers\MobilePatrolController::class, 'calculator'])->middleware('calc.credits:mobile_patrol_calculator_access')->name('mobile-patrol-calculator.post');
    Route::get('/mobile-patrol-calculator/how-to', function () {
        return view('calculators.how-to.mobile-patrol');
    })->name('mobile-patrol-calculator.how-to');

    Route::get('/mobile-patrol-comparison', [App\Http\Controllers\MobilePatrolController::class, 'comparison'])->name('mobile-patrol-comparison');
    Route::post('/mobile-patrol-comparison', [App\Http\Controllers\MobilePatrolController::class, 'comparison'])->name('mobile-patrol-comparison.post');

    Route::get('/bill-rate-analysis', function () { return view('calculators.bill-rate'); })->name('bill-rate-analysis.index');
    Route::get('/economic-justification', function () { return view('calculators.economic-justification'); })->name('economic-justification.index');

    Route::get('/mobile-patrol-analysis', function () { return view('calculators.mobile-patrol-analysis'); })->name('mobile-patrol-analysis.index');
    Route::get('/mobile-patrol-hit-calculator', function () {
        return view('calculators.mobile-patrol-hit-calculator');
    })->middleware('calc.credits:mobile_patrol_hit_calculator_access')->name('mobile-patrol-hit-calculator.index');
    Route::get('/mobile-patrol-hit-calculator/how-to', function () {
        return view('calculators.how-to.mobile-patrol-hit');
    })->name('mobile-patrol-hit-calculator.how-to');
    Route::get('/buyer-fit-index', function () {
        return view('calculators.buyer-fit-index');
    })->name('buyer-fit-index.index');
    Route::get('/gasq-direct-labor-build-up', function () {
        return view('calculators.gasq-direct-labor-build-up');
    })->name('gasq-direct-labor-build-up.index');
    Route::get('/gasq-additional-cost-stack', function () {
        return view('calculators.gasq-additional-cost-stack');
    })->name('gasq-additional-cost-stack.index');
    Route::get('/workforce-appraisal-report', function () {
        return view('calculators.workforce-appraisal-report', ['pageKey' => 'full-report']);
    })->name('workforce-appraisal-report.index');
    Route::get('/cfo-bill-rate-breakdown', function () {
        return view('calculators.workforce-appraisal-report', ['pageKey' => 'cfo']);
    })->name('cfo-bill-rate-breakdown.index');
    Route::get('/post-position-summary', function () {
        return view('calculators.workforce-appraisal-report', ['pageKey' => 'posts']);
    })->name('post-position-summary.index');
    Route::get('/appraisal-comparison-summary', function () {
        return view('calculators.workforce-appraisal-report', ['pageKey' => 'appraisal']);
    })->name('appraisal-comparison-summary.index');
});

// Public marketplace (view only)
Route::get('/job-board', function () {
    // Preserve any search/category/location filters when redirecting to the board.
    return redirect()->route('jobs.index', request()->query());
})->name('job-board');
Route::get('/jobs', [App\Http\Controllers\JobPostingController::class, 'index'])->name('jobs.index');
Route::get('/jobs/{job}/bids-fragment', [App\Http\Controllers\JobPostingController::class, 'bidsFragment'])->name('jobs.bids-fragment');

// Buyer / token-bearing customer can view a submitted vendor estimate
Route::get('/vendor-estimate-submissions/{submission}', [VendorEstimateSubmissionController::class, 'show'])
    ->name('vendor-estimate-submissions.show');
Route::get('/vendor-profile/{user}', [App\Http\Controllers\VendorProfileController::class, 'show'])->name('vendor-profile.show');

Auth::routes(['verify' => true]);

// Beta NDA acknowledgment (one-time, per user). The EnsureNdaAccepted global
// middleware redirects authenticated users here until they accept.
Route::middleware('auth')->group(function () {
    Route::get('/nda', [App\Http\Controllers\Auth\NdaController::class, 'show'])->name('nda.show');
    Route::post('/nda', [App\Http\Controllers\Auth\NdaController::class, 'accept'])->name('nda.accept');
});

Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');

// Embedded SPA: session, CSRF, wallet balance, feature rules (same-origin Laravel session)
Route::get('/api/spa/session', [App\Http\Controllers\Api\SpaSessionController::class, 'show'])->name('api.spa.session');

// Profile & Account
Route::middleware(['auth', 'phone.verified'])->group(function () {
    Route::post('/api/spa/wallet/spend', [App\Http\Controllers\Api\SpaWalletController::class, 'spend'])->name('api.spa.wallet.spend');
    Route::post('/api/spa/mail/economic-justification', [App\Http\Controllers\Api\SpaCalculatorMailController::class, 'economicJustification'])->name('api.spa.mail.economic-justification');
    Route::post('/api/spa/mail/calculator-pdf', [App\Http\Controllers\Api\SpaCalculatorMailController::class, 'calculatorPdf'])->name('api.spa.mail.calculator-pdf');

    Route::get('/api/master-inputs', [App\Http\Controllers\Api\MasterInputsApiController::class, 'show'])->name('api.master-inputs.show');
    Route::put('/api/master-inputs', [App\Http\Controllers\Api\MasterInputsApiController::class, 'update'])->name('api.master-inputs.update');

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::post('/profile/phone/send', [ProfileController::class, 'sendPhoneVerification'])->name('profile.phone.send');
    Route::post('/profile/phone/verify', [ProfileController::class, 'verifyPhoneCode'])->name('profile.phone.verify');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar.update');
    Route::delete('/profile/avatar', [ProfileController::class, 'removeAvatar'])->name('profile.avatar.remove');
    Route::post('/preferences/currency', [ProfileController::class, 'updateCurrency'])->name('preferences.currency');
    Route::get('/account-balance', [App\Http\Controllers\AccountBalanceController::class, 'index'])->name('account-balance');
    Route::get('/credits', [App\Http\Controllers\CreditsController::class, 'index'])->name('credits');
    Route::get('/credits/success', [App\Http\Controllers\CreditsController::class, 'success'])->name('credits.success');
    Route::post('/credits/redeem', [App\Http\Controllers\CreditsController::class, 'redeem'])->name('credits.redeem');
    // Pay As You Go: any quantity of credits, no pack or subscription.
    Route::post('/credits/pay-as-you-go', [StripeCreditsController::class, 'payAsYouGo'])->name('credits.payg');
    Route::post('/credits/checkout/{plan}', [StripeCreditsController::class, 'checkout'])->name('credits.checkout');
    Route::post('/credits/subscribe/{plan}', [StripeCreditsController::class, 'subscribe'])->name('credits.subscribe');

    // Discovery call
    Route::get('/discovery-call', [App\Http\Controllers\DiscoveryCallController::class, 'index'])->name('discovery-call.index');
    Route::post('/discovery-call', [App\Http\Controllers\DiscoveryCallController::class, 'store'])->name('discovery-call.store');

    // Calculator backend endpoints (non-conflicting; used later for functionality)
    Route::post('/_backend/security-billing/compute', \App\Http\Controllers\Backend\SecurityBillingComputeController::class)
        ->name('backend.security-billing.compute');
    Route::post('/_backend/security-billing/v24/compute', \App\Http\Controllers\Backend\SecurityBillingV24ComputeController::class)
        ->name('backend.security-billing.v24.compute');

    Route::get('/_backend/instant-estimator', [App\Http\Controllers\InstantEstimatorController::class, 'index'])->name('backend.instant-estimator.index');
    Route::post('/_backend/instant-estimator', [App\Http\Controllers\InstantEstimatorController::class, 'index'])->name('backend.instant-estimator.post');
    Route::post('/_backend/instant-estimator/compute', \App\Http\Controllers\Backend\InstantEstimatorComputeController::class)
        ->name('backend.instant-estimator.compute');

    Route::get('/_backend/main-menu-calculator', [App\Http\Controllers\MainMenuCalculatorController::class, 'index'])->name('backend.main-menu-calculator.index');
    Route::post('/_backend/main-menu-calculator', [App\Http\Controllers\MainMenuCalculatorController::class, 'index'])->name('backend.main-menu-calculator.post');
    Route::post('/_backend/main-menu/compute', \App\Http\Controllers\Backend\MainMenuComputeController::class)
        ->name('backend.main-menu.compute');
    Route::post('/_backend/vendor-weighted-rates/compute', [\App\Http\Controllers\Backend\VendorWeightedRateController::class, 'compute'])
        ->name('backend.vendor-weighted-rates.compute');
    Route::post('/_backend/vendor-weighted-rates/apply', [\App\Http\Controllers\Backend\VendorWeightedRateController::class, 'apply'])
        ->name('backend.vendor-weighted-rates.apply');
    Route::post('/_backend/vendor-weighted-rates/sign', [\App\Http\Controllers\Backend\VendorWeightedRateController::class, 'sign'])
        ->name('backend.vendor-weighted-rates.sign');

    Route::get('/_backend/contract-analysis', [App\Http\Controllers\ContractAnalysisController::class, 'index'])->name('backend.contract-analysis.index');
    Route::post('/_backend/contract-analysis', [App\Http\Controllers\ContractAnalysisController::class, 'index'])->name('backend.contract-analysis.post');
    Route::post('/_backend/contract-analysis/v24/compute', \App\Http\Controllers\Backend\ContractAnalysisV24ComputeController::class)
        ->name('backend.contract-analysis.v24.compute');

    Route::get('/_backend/security-billing', [App\Http\Controllers\SecurityBillingController::class, 'index'])->name('backend.security-billing.index');
    Route::post('/_backend/security-billing', [App\Http\Controllers\SecurityBillingController::class, 'index'])->name('backend.security-billing.post');

    Route::get('/_backend/mobile-patrol-calculator', [App\Http\Controllers\MobilePatrolController::class, 'calculator'])->name('backend.mobile-patrol.calculator');
    Route::post('/_backend/mobile-patrol-calculator', [App\Http\Controllers\MobilePatrolController::class, 'calculator'])->name('backend.mobile-patrol.calculator.post');
    Route::post('/_backend/mobile-patrol/v24/compute', \App\Http\Controllers\Backend\MobilePatrolV24ComputeController::class)
        ->name('backend.mobile-patrol.v24.compute');

    Route::post('/_backend/report-payload', \App\Http\Controllers\Backend\ReportPayloadController::class)
        ->name('backend.report-payload.store');

    Route::post('/_backend/mobile-patrol-comparison/compute', \App\Http\Controllers\Backend\MobilePatrolComparisonComputeController::class)
        ->name('backend.mobile-patrol-comparison.compute');

    Route::post('/_backend/budget-tco/compute', \App\Http\Controllers\Backend\BudgetTcoComputeController::class)
        ->name('backend.budget-tco.compute');
    Route::post('/_backend/standalone/{type}/v24/compute', \App\Http\Controllers\Backend\StandaloneV24ComputeController::class)
        ->whereIn('type', [
            'bill-rate-analysis',
            'economic-justification',
            'budget-calculator',
            'mobile-patrol-analysis',
            'workforce-appraisal-report',
            'mobile-patrol-hit-calculator',
            'gasq-tco-calculator',
            'government-contract-calculator',
            'buyer-fit-index',
            'gasq-direct-labor-build-up',
            'gasq-additional-cost-stack',
        ])
        ->name('backend.standalone.v24.compute');

    Route::get('/_backend/mobile-patrol-comparison', [App\Http\Controllers\MobilePatrolController::class, 'comparison'])->name('backend.mobile-patrol.comparison');
    Route::post('/_backend/mobile-patrol-comparison', [App\Http\Controllers\MobilePatrolController::class, 'comparison'])->name('backend.mobile-patrol.comparison.post');

    // TCO scenario / Inputs graph (V24-aligned payload for calculators & parity)
    Route::get('/_backend/scenarios', [App\Http\Controllers\Backend\ScenarioController::class, 'index'])->name('backend.scenarios.index');
    Route::post('/_backend/scenarios', [App\Http\Controllers\Backend\ScenarioController::class, 'store'])->name('backend.scenarios.store');
    Route::get('/_backend/scenarios/{scenario}', [App\Http\Controllers\Backend\ScenarioController::class, 'show'])->name('backend.scenarios.show');
    Route::put('/_backend/scenarios/{scenario}', [App\Http\Controllers\Backend\ScenarioController::class, 'update'])->name('backend.scenarios.update');
    Route::get('/_backend/scenarios/{scenario}/payload', [App\Http\Controllers\Backend\ScenarioController::class, 'payload'])->name('backend.scenarios.payload');

    // PDF reports: download receipt, download/email calculator report
    Route::get('/reports/receipt/{transaction}', [App\Http\Controllers\ReportController::class, 'downloadReceipt'])->name('reports.receipt');
    // GET keeps every existing download link working; POST exists so a report
    // carrying an open-password submits it in the body rather than the URL.
    Route::match(['get', 'post'], '/reports/download', [App\Http\Controllers\ReportController::class, 'downloadReport'])->name('reports.download');
    Route::post('/reports/email', [App\Http\Controllers\ReportController::class, 'emailReport'])->name('reports.email');
});

// Keep the public show route after auth-only job routes so /jobs/create is not
// captured as a {job} parameter and turned into a 404.
Route::get('/jobs/{job}', [App\Http\Controllers\JobPostingController::class, 'show'])->name('jobs.show');

// Stripe webhook (no auth)
Route::post('/stripe/webhook', [StripeCreditsController::class, 'webhook'])->name('stripe.webhook');

// HubSpot inbound webhook (no auth; verified by v3 signature in the controller)
Route::post('/webhooks/hubspot', [App\Http\Controllers\HubSpotWebhookController::class, 'handle'])->name('webhooks.hubspot');

// Admin
Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/admin/appraisal-reviews', [\App\Http\Controllers\AdminAppraisalReviewController::class, 'index'])->name('admin.appraisal-reviews.index');
    Route::post('/admin/appraisal-reviews', [\App\Http\Controllers\AdminAppraisalReviewController::class, 'store'])->name('admin.appraisal-reviews.store');
    Route::post('/admin/appraisal-reviews/{review}/finalize', [\App\Http\Controllers\AdminAppraisalReviewController::class, 'finalize'])->name('admin.appraisal-reviews.finalize');
    Route::post('/admin/appraisal-reviews/{review}/appointment', [\App\Http\Controllers\AdminAppraisalReviewController::class, 'linkAppointment'])->name('admin.appraisal-reviews.appointment');
    Route::get('/admin/dashboard', [App\Http\Controllers\AdminDashboardController::class, 'index'])->name('admin.dashboard');
    Route::get('/admin/analytics', [App\Http\Controllers\AnalyticsController::class, 'index'])->name('admin.analytics');
    Route::get('/admin/activity', [App\Http\Controllers\AdminActivityController::class, 'index'])->name('admin.activity');
    // ── Secure Document Center ──────────────────────────────────────────
    Route::get('/admin/secure-documents', [AdminSecureDocumentController::class, 'index'])->name('admin.secure-documents.index');
    Route::get('/admin/secure-documents/create', [AdminSecureDocumentController::class, 'create'])->name('admin.secure-documents.create');
    Route::post('/admin/secure-documents', [AdminSecureDocumentController::class, 'store'])->name('admin.secure-documents.store');
    Route::get('/admin/secure-documents/{document}', [AdminSecureDocumentController::class, 'show'])->name('admin.secure-documents.show');
    Route::post('/admin/secure-documents/{document}/send', [AdminSecureDocumentController::class, 'send'])->name('admin.secure-documents.send');
    Route::post('/admin/secure-documents/{document}/recipients', [AdminSecureDocumentController::class, 'addRecipient'])->name('admin.secure-documents.recipients.add');
    Route::post('/admin/secure-documents/{document}/recipients/{recipient}/revoke', [AdminSecureDocumentController::class, 'revokeRecipient'])->name('admin.secure-documents.recipients.revoke');
    Route::post('/admin/secure-documents/{document}/revoke', [AdminSecureDocumentController::class, 'revoke'])->name('admin.secure-documents.revoke');
    Route::post('/admin/secure-documents/{document}/restore', [AdminSecureDocumentController::class, 'restore'])->name('admin.secure-documents.restore');
    Route::post('/admin/secure-document-requests/{accessRequest}', [AdminSecureDocumentController::class, 'decideRequest'])->name('admin.secure-documents.requests.decide');

    Route::get('/admin/vendor-opportunities', [AdminVendorOpportunityController::class, 'index'])->name('admin.vendor-opportunities.index');
    Route::get('/admin/vendor-opportunities/{opportunity}', [AdminVendorOpportunityController::class, 'show'])->name('admin.vendor-opportunities.show');
    Route::post('/admin/vendor-opportunities/{opportunity}/approve', [AdminVendorOpportunityController::class, 'approve'])->name('admin.vendor-opportunities.approve');
    Route::post('/admin/vendor-opportunities/{opportunity}/close', [AdminVendorOpportunityController::class, 'close'])->name('admin.vendor-opportunities.close');
    Route::post('/admin/vendor-opportunity-invitations/{invitation}/award', [AdminVendorOpportunityController::class, 'award'])->name('admin.vendor-opportunities.award');
    Route::get('/admin/settings', [App\Http\Controllers\AdminSettingsController::class, 'index'])->name('admin.settings');
    Route::post('/admin/settings', [App\Http\Controllers\AdminSettingsController::class, 'update'])->name('admin.settings.update');
    Route::post('/admin/settings/email-copies', [App\Http\Controllers\AdminSettingsController::class, 'updateEmailCopies'])->name('admin.settings.email-copies');
    Route::post('/admin/settings/exchange-rates', [App\Http\Controllers\AdminSettingsController::class, 'refreshExchangeRates'])->name('admin.settings.exchange-rates');
    Route::post('/admin/settings/logo', [App\Http\Controllers\AdminSettingsController::class, 'uploadLogo'])->name('admin.settings.logo');
    Route::post('/admin/settings/logo/remove', [App\Http\Controllers\AdminSettingsController::class, 'removeLogo'])->name('admin.settings.logo.remove');
    Route::get('/admin/twilio', [App\Http\Controllers\AdminTwilioController::class, 'show'])->name('admin.twilio.show');
    Route::post('/admin/twilio/send-test', [App\Http\Controllers\AdminTwilioController::class, 'sendTest'])->name('admin.twilio.send-test');
    Route::get('/admin/tokens', [App\Http\Controllers\AdminTokensController::class, 'index'])->name('admin.tokens');
    Route::post('/admin/tokens/adjust', [App\Http\Controllers\AdminTokensController::class, 'adjust'])->name('admin.tokens.adjust');
    Route::post('/admin/tokens/features/{rule}', [App\Http\Controllers\AdminTokensController::class, 'updateFeature'])->name('admin.tokens.features.update');
    Route::resource('admin/coupons', App\Http\Controllers\AdminCouponController::class)->except(['show'])->names([
        'index' => 'admin.coupons.index',
        'create' => 'admin.coupons.create',
        'store' => 'admin.coupons.store',
        'edit' => 'admin.coupons.edit',
        'update' => 'admin.coupons.update',
        'destroy' => 'admin.coupons.destroy',
    ]);
    Route::resource('admin/faqs', App\Http\Controllers\AdminFaqController::class)->except(['show'])->names([
        'index' => 'admin.faqs.index',
        'create' => 'admin.faqs.create',
        'store' => 'admin.faqs.store',
        'edit' => 'admin.faqs.edit',
        'update' => 'admin.faqs.update',
        'destroy' => 'admin.faqs.destroy',
    ]);
    Route::get('/admin/vendor-questionnaires/{questionnaire}', [VendorQuestionnaireController::class, 'adminShow'])
        ->name('admin.vendor-questionnaires.show');

    Route::resource('admin/content-sections', App\Http\Controllers\AdminContentSectionController::class)->parameters(['content-section' => 'content_section'])->except(['show'])->names([
        'index' => 'admin.content-sections.index',
        'create' => 'admin.content-sections.create',
        'store' => 'admin.content-sections.store',
        'edit' => 'admin.content-sections.edit',
        'update' => 'admin.content-sections.update',
        'destroy' => 'admin.content-sections.destroy',
    ]);
});
