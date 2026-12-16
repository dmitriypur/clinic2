<div class="text-heading">
    <div class="relative overflow-hidden bg-surface-subdued">
        @if($hero?->getFirstMediaUrl('bg'))
            <picture>
                <source media="(max-width: 767px)" srcset="{{ $hero->getFirstMediaUrl('pic') ?: $hero->getFirstMediaUrl('bg') }}">
                <img class="w-full h-56 object-cover object-bottom md:absolute md:inset-0 md:h-full md:object-center"
                     src="{{ $hero->getFirstMediaUrl('bg') }}" fetchpriority="high" alt="">
            </picture>
        @endif
        <div class="container relative py-6 lg:py-16">
            <div class="md:w-3/5 lg:w-1/2 space-y-5 md:bg-white/90 rounded-2xl md:p-5">
                @unless($block->show_page_title)
                    <h1 class="text-3xl lg:text-5xl font-bold leading-tight">Приём детского офтальмолога в Москве</h1>
                @endunless
                <p>Полная проверка зрения за один визит. Врач осмотрит глаза с расширением зрачка, понятно объяснит результат и даст план, что делать дальше.</p>
                <div class="flex flex-wrap gap-2 text-sm font-semibold">
                    <span class="rounded-full bg-white px-3 py-2">4 000 ₽, полный детский приём</span>
                    <span class="rounded-full bg-white px-3 py-2">От 60 минут, без спешки</span>
                    <span class="rounded-full bg-white px-3 py-2">С 0 лет, врачи со стажем до 24 лет</span>
                </div>
                <div class="flex flex-col lg:flex-row gap-3">
                    <x-button-primary @click="openBookingWidgetV3('otpravka-formy')">Записаться на приём</x-button-primary>
                    <a class="border border-current rounded-xl p-3 text-center font-semibold" href="#child-quiz">Подобрать план диагностики</a>
                </div>
            </div>
        </div>
    </div>
    <div class="container grid grid-cols-2 md:grid-cols-4 gap-3 py-6 [&>*]:rounded-2xl [&>*]:bg-surface-subdued [&>*]:p-3 text-sm font-semibold">
        <p>Партнёр Национального фонда защиты детского зрения</p>
        <a href="#child-REVIEWS_ALT">Отзывы на Яндекс Картах, ПроДокторов и СберЗдоровье</a>
        <a href="{{ city_url('/licenzii-i-iuridiceskaia-informaciia') }}">Лицензия Минздрава</a>
        <a href="#child-doctors">8 врачей принимают детей</a>
    </div>
    <div class="bg-surface-subdued pt-10">
        <div class="container">
            <h2 class="text-center text-2xl md:text-4xl font-semibold mb-6">Что вас беспокоит?</h2>
            <p class="mb-6 text-center">Выберите, что ближе всего, и мы подскажем, на что обратить внимание.</p>
            <div class="grid sm:grid-cols-2 lg:grid-cols-5 gap-4">
                @foreach([
                    'Ребёнок щурится' => 'Подносит книги и игрушки близко к лицу.',
                    'Устают глаза' => 'После занятий болит голова.',
                    'Косит глаз' => 'Глаза смотрят в разные стороны.',
                    'Зрение меняется' => 'В очках стало хуже видно.',
                    'Нужен осмотр' => 'Перед школой или спортивной секцией.',
                ] as $title => $detail)
                    <a href="#child-quiz" class="rounded-2xl bg-white p-5 hover:shadow-md">
                        <strong class="block mb-2">{{ $title }}</strong>{{ $detail }}
                    </a>
                @endforeach
            </div>
        </div>
        <div id="child-quiz" class="scroll-mt-28 [&>div>div]:bg-blue-100">
            @include('components.block.vision-quiz', ['block' => $quizBlock, 'landingDoctorCard' => true] + $quizData)
        </div>
    </div>
    <div class="container py-10">
        <h2 class="text-center text-2xl md:text-4xl font-semibold mb-6 md:mb-10">Что входит в стоимость приёма и что может<br>понадобиться дополнительно</h2>
        <div class="grid md:grid-cols-2 gap-4">
            <div class="rounded-2xl bg-surface-subdued p-6">
                <h3 class="text-xl font-semibold mb-3">Входит в приём</h3>
                <ul class="list-disc pl-5 space-y-2">
                    <li>Определение остроты зрения и авторефрактометрия</li>
                    <li>Осмотр глазного дна и структур глаза с расширением зрачка</li>
                    <li>Объяснение результатов, заключение и рекомендации</li>
                    <li>Подбор коррекции при необходимости</li>
                </ul>
            </div>
            <div class="rounded-2xl bg-action-primary-light p-6">
                <h3 class="text-xl font-semibold mb-3">Оплачивается отдельно по назначению врача</h3>
                <ul class="list-disc pl-5 space-y-2">
                    <li>Оптическая биометрия</li><li>ОКТ сетчатки и зрительного нерва</li>
                    <li>Кератотопография</li><li>Аккомодография</li><li>Компьютерная периметрия</li>
                </ul>
            </div>
        </div>
    </div>
    <div class="bg-surface-subdued">
        <div class="container pt-10">
            <h2 class="text-center text-2xl md:text-4xl font-semibold mb-6">Как проходит приём</h2>
            <div class="grid md:grid-cols-3 gap-4">
                @foreach([
                    'Знакомство, 5–10 минут' => 'Врач поговорит с вами и ребёнком о том, что беспокоит, как проходили роды и развитие, как видят родители.',
                    'Обследование, около 40 минут' => 'Острота зрения, работа глазных мышц и фокусировка вблизи. Затем капли, расширяющие зрачок, и осмотр глазного дна.',
                    'Разговор и план' => 'Врач объясняет результат, отвечает на вопросы, выдаёт заключение, рецепт и паспорт зрения.',
                ] as $step => $detail)
                    <div class="rounded-2xl bg-white p-6">
                        <span class="rounded-xl bg-action-primary-light p-2">0{{ $loop->iteration }}</span>
                        <h3 class="font-semibold mt-5 mb-2">{{ $step }}</h3>{{ $detail }}
                    </div>
                @endforeach
            </div>
            <p class="mt-5 text-center">Весь визит занимает от 60 минут. Приходите с запасом, после капель нужно немного подождать.</p>
        </div>
        <div class="container py-10">
            <div class="rounded-2xl bg-action-primary-light p-5 md:p-8">
                <h2 class="text-center text-2xl md:text-4xl font-semibold mb-6">Как мы работаем с детьми, которые боятся врача</h2>
                <div class="grid md:grid-cols-2 gap-4">
                    <p class="bg-white rounded-2xl p-5">Для многих детей поход к врачу страшнее самих проверок. Поэтому врач сначала знакомится с ребёнком, показывает приборы и только потом начинает осмотр. Проверки проходят без боли. [детская зона, игровые тесты, присутствие мамы — подтвердить]</p>
                    <p class="bg-white rounded-2xl p-5"><b class="block mb-4">Капли для расширения зрачка</b> Нужны, чтобы увидеть глазное дно и точно измерить зрение. Сначала немного пощипывает, потом вблизи всё расплывается, а яркий свет раздражает. Эффект проходит через несколько часов, врач уточнит по препарату. Возьмите солнцезащитные очки.</p>
                </div>
            </div>
        </div>
    </div>
    <div class="container py-8 md:py-14">
        <h2 class="text-center text-2xl md:text-4xl font-semibold mb-6">Когда идти к офтальмологу: график по возрасту</h2>
        <div class="grid sm:grid-cols-2 lg:grid-cols-5 gap-4">
            @foreach(['1 месяц' => 'Первый осмотр, если его не было в роддоме', '6 и 12 месяцев' => 'Рефракция и положение глаз', '3 года' => 'Перед садиком', '6–7 лет' => 'Перед школой', 'Каждый год' => 'До окончания школы'] as $age => $note)
                <p class="bg-surface-subdued rounded-2xl p-5"><strong class="block mb-2">{{ $age }}</strong>{{ $note }}</p>
            @endforeach
        </div>
    </div>
    <div class="bg-surface-subdued">
        <div id="child-doctors" class="container pt-10 pb-14 scroll-mt-28">
            <h2 class="text-center text-2xl md:text-4xl font-semibold mb-6">Врачи, которые принимают детей</h2>
            <div class="flex flex-wrap justify-center gap-2 mb-6">
                @foreach(['all' => 'Все', 'baby' => '0–3 года', 'preschool' => '3–7 лет', 'school' => '7+ лет'] as $filter => $label)
                    <label class="cursor-pointer">
                        <input type="radio" name="child-age" value="{{ $filter }}" class="peer sr-only" @checked($loop->first)>
                        <span class="inline-block px-4 py-2 rounded-full bg-white peer-checked:bg-interactive peer-checked:text-white peer-focus-visible:ring">{{ $label }}</span>
                    </label>
                @endforeach
            </div>
            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-5">
                @foreach($doctors as [$name, $experience, $age])
                    @php($uuid = $doctorIds->get($name))
                    <div class="rounded-2xl bg-white p-5" data-min-age="{{ $age }}">
                        <span class="text-sm rounded-full bg-blue-100 px-3 py-1">Принимает с {{ $age }} лет</span>
                        <h3 class="font-semibold text-xl mt-3">{{ $name }}</h3>
                        <p class="mb-4">Офтальмолог, стаж {{ $experience }}</p>
                        <button class="border border-current rounded-xl p-3 w-full hover:border-transparent hover:bg-gradient-to-r hover:from-[#FF7D00] hover:to-[#FF9A00] hover:text-white"
                                type="button" data-appointment-entry="doctor" data-doctor-id="{{ $uuid }}"
                                data-doctor-callback-target="otpravka-formy">Записаться</button>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
    @if($reviews = $sections->get('REVIEWS_ALT'))
        <div id="child-REVIEWS_ALT" class="scroll-mt-28">
            <x-block :block="$reviews" :breadcrumbs-title="$breadcrumbsTitle" :page-title="$pageTitle" :page-description="$pageDescription"/>
        </div>
    @endif
    <div class="bg-surface-subdued py-10">
        <div class="container">
            <h2 class="text-center text-2xl md:text-4xl font-semibold mb-8">Цены на приём</h2>
            <dl class="rounded-2xl bg-white p-5 md:p-10 space-y-4 font-semibold">
                @foreach(['Полный приём детского офтальмолога' => '4 000', 'Повторный приём в течение 3 месяцев' => '3 000', 'Осмотр глазного дна (мидриаз), 1 час' => '3 000', 'Неотложный приём' => '2 500'] as $service => $cost)
                    <div class="flex items-center gap-3">
                        <dt class="flex flex-1 items-center gap-3">
                            {{ $service }}
                            <span aria-hidden="true" class="min-w-4 flex-1 border-t border-dotted border-interactive/30"></span>
                        </dt>
                        <dd class="whitespace-nowrap">{{ $cost }} ₽</dd>
                    </div>
                @endforeach
            </dl>
            <div class="text-center mt-6"><a class="inline-block rounded-xl border border-current px-8 py-3" href="{{ city_url('/uslugi-i-ceny') }}">Все цены клиники</a></div>
        </div>
    </div>
    <x-block :block="$bookingSteps" :breadcrumbs-title="$breadcrumbsTitle" :page-title="$pageTitle" :page-description="$pageDescription"/>
    @if($faq)
        <x-block class="py-10" :block="$faq" :breadcrumbs-title="$breadcrumbsTitle" :page-title="$pageTitle" :page-description="$pageDescription"/>
    @endif
    <div class="container py-10">
        <h2 class="text-center text-2xl md:text-4xl font-semibold mb-4">Если нужна коррекция или лечение</h2>
        <p class="text-center mb-6">Приём — первый шаг. Врач расскажет о вариантах, а решение остаётся за вами.</p>
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach([
                'Близорукость' => 'myopia', 'Ночные линзы' => 'podbor-nochnyh-linz-rebenku',
                'Очки Stellest' => 'ochki-s-linzami-stellest', 'Мягкие линзы' => 'podbor-kontaktnyh-linz',
                'Косоглазие' => 'lecenie-kosoglaziia', 'Амблиопия' => 'lechenie-ambliopii-u-detei',
                'Визуальная терапия' => 'vizualnaja-terapija-dlja-glaz', 'Аппаратное лечение' => 'apparatnoe-lechenie-zrenija-u-detej',
            ] as $label => $handle)
                <a class="flex justify-between rounded-xl bg-surface-subdued p-4 hover:underline" href="{{ city_url('/'.$handle) }}">{{ $label }} <span>›</span></a>
            @endforeach
        </div>
    </div>
    @include('components.banner.specialist-callback')
</div>
