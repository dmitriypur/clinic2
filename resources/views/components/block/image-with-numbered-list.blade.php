<div class="container">
@php
    $items = [
        [
            'title' => 'Офисные сотрудники и активные пользователи гаджетов.',
            'text' => 'Постоянная зрительная нагрузка приводит к спазму аккомодации, снижению остроты зрения и синдрому сухого глаза.',
        ],
        [
            'title' => 'Люди старше 40–45 лет.',
            'text' => 'В этом возрасте возрастает риск развития возрастной дальнозоркости (пресбиопии), глаукомы и катаракты.',
        ],
        [
            'title' => 'Люди с хроническими заболеваниями.',
            'text' => 'Сахарный диабет и гипертония напрямую влияют на состояние сосудов, которыми пронизана сетчатка.',
        ],
        [
            'title' => 'Люди с наследственной предрасположенностью.',
            'text' => 'Если у близких родственников были выявлены серьезные патологии зрения, риск их возникновения повышается.',
        ],
        [
            'title' => 'Те, кто носит очки или контактные линзы.',
            'text' => 'Регулярная проверка необходима для контроля динамики и своевременной коррекции рецепта.',
        ],
    ];
@endphp

    <div class="mx-auto grid max-w-[1248px] grid-cols-1 gap-4 text-[#233559] lg:grid-cols-2 lg:gap-5">

        {{-- Левая колонка --}}
        <div class="flex flex-col">

            @if(! $block->title_hidden)
                <h2 class="mb-5 text-center text-2xl font-semibold leading-tight md:text-3xl lg:text-left lg:text-[34px]">
                    {{ $block->title }}
                </h2>
            @endif

            <p class="mb-5 text-center text-base leading-relaxed lg:mb-8 lg:text-left">
                {{ $block->payload['service_hero_text'] }}
            </p>

           
            @if($block->has_image)
                <div class="relative flex-1 overflow-hidden rounded-3xl [&_img]:object-cover [&_img]:h-full">
                    {{ $block->getResponsiveImage('default', $block->title) }}
                </div>
            @endif

        </div>

        {{-- Правая колонка --}}
        <div class="flex flex-col gap-3 lg:gap-4">

            @foreach($block->payload['contacts'] as $item)
                <div class="flex flex-1 items-center gap-4 rounded-2xl bg-white p-4">

                    {{-- Номер --}}
                    <div class="flex h-[60px] w-[48px] shrink-0 items-center justify-center rounded-lg bg-action-primary/10 text-base font-bold text-action-primary lg:w-[50px]">
                        {{ $loop->iteration }}
                    </div>

                    {{-- Текст --}}
                    <div class="flex-1 text-sm leading-5">

                        <h3 class="mb-1 text-base font-semibold leading-tight">
                            {{ $item['title'] }}
                        </h3>
                        {!! str($item['info'])->sanitizeHtml() !!}

                    </div>

                </div>
            @endforeach

        </div>

    </div>

</div>
