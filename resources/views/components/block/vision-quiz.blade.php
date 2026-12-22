<div class="container py-6 md:py-10">
    <div class="rounded-20 bg-surface-subdued p-4 md:p-8 lg:p-10 text-heading">
        <div class="flex flex-col lg:flex-row gap-5 lg:gap-10">
            <aside class="flex items-center gap-4 lg:flex-col lg:w-52 lg:pt-12 lg:text-center shrink-0">
                <div class="rounded-full bg-action-primary-light overflow-hidden shrink-0 w-16 h-16 lg:w-44 lg:h-44">
                    @if ($doctor?->avatar_image)
                        {{ $doctor->avatar_image->attributes(['class' => 'w-full h-full object-cover object-top']) }}
                    @else
                        <img src="{{ asset('images/blocks/doctor.webp') }}" class="w-full h-full object-contain object-bottom" alt="" loading="lazy">
                    @endif
                </div>
                <div>
                    <p class="font-semibold lg:text-xl">{{ $doctor?->full_name ?: 'Детский офтальмолог' }}</p>
                    @if(($landingDoctorCard ?? false) && $doctor)
                        <p class="text-sm mt-1 font-semibold">
                            {{ explode(',', $doctor->speciality)[0] }}@if(filled($doctor->extra['seniority'] ?? null)), стаж {{ $doctor->extra['seniority'] }}@endif
                        </p>
                        <p class="mt-3 text-sm">Вопросы составлены врачами клиники.</p>
                    @else
                        <p class="text-sm mt-1">{{ $doctor?->job_title ?: 'Поможем подготовиться к приёму' }}</p>
                        @if (filled($doctor?->extra['seniority'] ?? null))
                            <p class="text-sm">{{ $doctor->extra['seniority'] }}</p>
                        @endif
                    @endif
                </div>
            </aside>
            <div class="flex-1 min-w-0">
                <div class="inline-flex items-center gap-2 text-sm font-semibold mb-3">
                    <svg class="w-5 h-5 text-action-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"/><path d="M12 6v6l4 2"/>
                    </svg>
                    5 вопросов · около минуты
                </div>
                @unless ($block->title_hidden)
                    <h2 class="text-2xl md:text-4xl leading-tight font-semibold mb-6">{{ $block->title }}</h2>
                @endunless
                <vision-quiz @if($trackLandingQuiz ?? false) track-landing @endif :quiz="{{ Illuminate\Support\Js::from($quiz) }}">
                    <template v-slot:primary="action">
                        <x-button-primary type="submit" class="disabled:opacity-50 disabled:cursor-not-allowed" v-bind:disabled="action.disabled">
                            @{{ action.label }}
                        </x-button-primary>
                    </template>
                </vision-quiz>
                <p class="mt-4 text-sm">Ваши ответы отправятся в клинику вместе с заявкой.</p>
            </div>
        </div>
    </div>
</div>
