@props(['event', 'review' => null, 'feedbackFlow' => false])
<form method="POST" action="{{ route('events.reviews.store', $event->slug) }}" class="space-y-5">
    @csrf
    @if($feedbackFlow)
        <input type="hidden" name="feedback_flow" value="1">
    @endif
    <div class="grid gap-4 sm:grid-cols-2">
        @foreach(['rating' => __('How was the event overall?'), 'organisation_rating' => __('How well was the event organised and run?')] as $field => $question)
            <label class="block space-y-2 text-sm font-semibold text-slate-900">
                <span>{{ $question }}</span>
                <select name="{{ $field }}" required class="input-field w-full">
                    <option value="">{{ __('Choose a rating') }}</option>
                    @foreach([5 => __('Excellent'), 4 => __('Good'), 3 => __('Fair'), 2 => __('Poor'), 1 => __('Very poor')] as $rating => $description)
                        <option value="{{ $rating }}" @selected((string) old($field, $review?->{$field}) === (string) $rating)>{{ $rating }} / 5 · {{ $description }}</option>
                    @endforeach
                </select>
                @error($field)<span class="block text-red-700">{{ $message }}</span>@enderror
            </label>
        @endforeach
    </div>
    <label class="block space-y-2 text-sm font-semibold text-slate-900">
        <span>{{ __('Comments (optional)') }}</span>
        <textarea name="review" rows="3" maxlength="1500" class="input-field w-full">{{ old('review', $review?->review) }}</textarea>
        @error('review')<span class="block text-red-700">{{ $message }}</span>@enderror
    </label>
    <button type="submit" class="btn-emerald">{{ $feedbackFlow ? __('Submit and continue') : ($review ? __('Update feedback') : __('Submit feedback')) }}</button>
</form>
