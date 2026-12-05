<x-app-layout>
    <div class="app-content py-8 sm:py-14">
        <section class="surface mx-auto max-w-2xl p-5 sm:p-8">
            <h1 class="text-2xl font-bold tracking-tight text-slate-950">{{ __('How was :event?', ['event' => $event->title]) }}</h1>
            <p class="mb-6 mt-2 text-sm leading-relaxed text-slate-600">{{ __('Rate the event and how it was organised to continue browsing events. Your ratings and any comments you leave will be published.') }}</p>
            @if(session('error'))
                <p role="alert" class="mb-4 text-sm text-red-700">{{ session('error') }}</p>
            @endif
            <x-event-feedback-form :event="$event" feedback-flow />
        </section>
    </div>
</x-app-layout>
