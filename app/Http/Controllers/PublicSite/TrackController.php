<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\Attachment;
use App\Models\FormSubmission;
use App\Services\FileService;
use App\Services\SitePresenter;
use Illuminate\Http\Request;

class TrackController extends Controller
{
    private function resolveBusiness(string $slug)
    {
        $business = SitePresenter::resolvePublic($slug);
        abort_if(! $business, 404);

        return $business;
    }

    public static function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);

        return $digits;
    }

    public function showForm(string $business)
    {
        $biz = $this->resolveBusiness($business);
        $site = SitePresenter::data($biz);

        return view('public.track', compact('site'));
    }

    public function track(Request $request, string $business)
    {
        $biz = $this->resolveBusiness($business);
        $data = $request->validate([
            'reference' => ['required', 'string', 'max:40'],
            'phone' => ['required', 'string', 'max:40'],
        ]);

        $reference = strtoupper(trim($data['reference']));
        $submission = FormSubmission::withoutGlobalScopes()
            ->where('business_id', $biz->id)
            ->where('reference_no', $reference)
            ->first();

        $given = self::normalizePhone($data['phone']);
        $stored = $submission ? self::normalizePhone($submission->customer_phone) : '';
        $matches = $submission && $given !== '' && ($stored === $given || (strlen($given) >= 9 && substr($stored, -9) === substr($given, -9)));

        if (! $matches) {
            return back()->withInput()->withErrors(['reference' => 'We could not find a request matching that reference number and phone number.']);
        }

        $request->session()->put('track.' . $submission->id, true);

        return redirect()->route('site.track.result', [$biz->slug, $submission->reference_no]);
    }

    public function result(Request $request, string $business, string $reference)
    {
        $biz = $this->resolveBusiness($business);
        $site = SitePresenter::data($biz);
        $submission = FormSubmission::withoutGlobalScopes()
            ->where('business_id', $biz->id)
            ->where('reference_no', strtoupper($reference))
            ->with(['answers', 'job.assignee', 'job.statusHistories', 'attachments'])
            ->firstOrFail();

        if (! $request->session()->get('track.' . $submission->id)) {
            return redirect()->route('site.track', $biz->slug)->withErrors(['reference' => 'Please verify your reference number and phone number to view this request.']);
        }

        $job = $submission->job;
        $canDownload = $job && ($job->delivery_authorized || $job->payment_status === 'paid');
        $completedFiles = Attachment::withoutGlobalScopes()
            ->where('business_id', $biz->id)
            ->where('submission_id', $submission->id)
            ->where('type', 'completed_work')
            ->where('customer_visible', true)
            ->get();

        return view('public.track-result', [
            'site' => $site,
            'submission' => $submission,
            'job' => $job,
            'canDownload' => $canDownload,
            'completedFiles' => $completedFiles,
        ]);
    }

    public function download(Request $request, string $business, string $reference, int $attachmentId)
    {
        $biz = $this->resolveBusiness($business);
        $submission = FormSubmission::withoutGlobalScopes()
            ->where('business_id', $biz->id)
            ->where('reference_no', strtoupper($reference))
            ->firstOrFail();

        if (! $request->session()->get('track.' . $submission->id)) {
            abort(403, 'Verify your reference and phone number before downloading files.');
        }

        $attachment = Attachment::withoutGlobalScopes()
            ->where('business_id', $biz->id)
            ->where('submission_id', $submission->id)
            ->where('id', $attachmentId)
            ->firstOrFail();

        $job = $submission->job;
        $authorized = $attachment->customer_visible && $job && ($job->delivery_authorized || $job->payment_status === 'paid');
        abort_unless($authorized, 403, 'This file is not yet available for download.');

        return FileService::download($attachment);
    }
}
