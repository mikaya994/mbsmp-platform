<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Services\FormEngine;
use App\Services\SitePresenter;
use Illuminate\Http\Request;

class PublicFormController extends Controller
{
    private function resolveBusiness(string $slug)
    {
        $business = SitePresenter::resolvePublic($slug);
        abort_if(! $business, 404);

        return $business;
    }

    private function resolveForm(string $businessSlug, string $formSlug): array
    {
        $business = $this->resolveBusiness($businessSlug);
        $form = Form::withoutGlobalScopes()
            ->where('business_id', $business->id)
            ->where('slug', $formSlug)
            ->published()
            ->firstOrFail();
        $form->load(['sections.fields.options', 'fields.options', 'conditions', 'category', 'service']);

        return [$business, $form];
    }

    public function show(string $business, string $formSlug)
    {
        [$biz, $form] = $this->resolveForm($business, $formSlug);
        $site = SitePresenter::data($biz);

        if (! SitePresenter::isAvailable($biz) || ! $biz->settings?->submission_enabled) {
            return response()->view('public.unavailable', ['business' => $biz]);
        }

        $state = $form->availabilityState();
        if ($state !== 'open') {
            return response()->view('public.form-closed', ['site' => $site, 'form' => $form, 'state' => $state]);
        }

        $groups = $form->sections->map(fn ($section) => [
            'section' => $section,
            'fields' => $section->fields->values(),
        ]);
        $orphans = $form->fields->whereNull('section_id')->values();
        if ($orphans->isNotEmpty()) {
            if ($groups->isEmpty()) {
                $groups = collect([['section' => null, 'fields' => $orphans]]);
            } else {
                $first = $groups->first();
                $first['fields'] = $first['fields']->concat($orphans)->values();
                $groups->put(0, $first);
            }
        }

        return view('public.form', [
            'site' => $site,
            'form' => $form,
            'groups' => $groups,
            'preview' => false,
        ]);
    }

    public function submit(Request $request, string $business, string $formSlug)
    {
        $biz = $this->resolveBusiness($business);
        if (! SitePresenter::isAvailable($biz) || ! $biz->settings?->submission_enabled) {
            return redirect()->route('site.home', $biz->slug)->withErrors(['form' => 'This business is not accepting submissions right now.']);
        }

        [$biz, $form] = $this->resolveForm($business, $formSlug);
        if ($form->availabilityState() !== 'open') {
            return redirect()->route('site.form.show', [$biz->slug, $form->slug])->withErrors(['form' => 'This form is not currently accepting submissions.']);
        }

        FormEngine::validate($form, $request);
        $submission = FormEngine::submit($form, $biz, $request);

        return redirect()->route('site.form.success', [$biz->slug, $form->slug, $submission->reference_no]);
    }

    public function success(string $business, string $formSlug, string $reference)
    {
        $biz = $this->resolveBusiness($business);
        $form = Form::withoutGlobalScopes()->where('business_id', $biz->id)->where('slug', $formSlug)->firstOrFail();
        $submission = FormSubmission::withoutGlobalScopes()
            ->where('business_id', $biz->id)
            ->where('reference_no', strtoupper($reference))
            ->firstOrFail();
        $site = SitePresenter::data($biz);

        return view('public.success', compact('site', 'form', 'submission'));
    }
}
