@props(['vendor' => null])

@if($vendor?->organisation_feedback_count)
    <p class="mt-1 text-sm font-semibold text-emerald-800">
        {{ __('Event organisation') }} · {{ number_format($vendor->organisation_feedback_avg_organisation_rating, 1) }} / 5
        <span class="font-normal text-slate-600">
            ({{ $vendor->organisation_feedback_count }} {{ (int) $vendor->organisation_feedback_count === 1 ? __('response') : __('responses') }})
        </span>
    </p>
@endif
