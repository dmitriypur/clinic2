<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#628c7b">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Новогодняя акция 2027 — Ангелы зрения, Киров</title>
    @include('parts.favicon', ['settings' => app(\App\Settings\GeneralSettings::class)])
    <link rel="stylesheet" href="{{ asset('landings/2027/css/styles.css') }}">
    <script defer src="{{ asset('landings/2027/js/app.js') }}"></script>
</head>
<body>
<div class="landing">
    <header>
        <span class="logo"><img src="{{ asset('images/logo-mobile.svg') }}" height="30" alt=""></span>
        Ангелы зрения
    </header>
    <main>
        <h1>Проверьте зрение ребёнка в новогодние каникулы и получите подарки!</h1>
        <p class="lead">Получить промокод <strong>на подарки и&nbsp;сертификат на 2027 ₽</strong></p>

        <div id="promo-form-card" class="card">
            <form method="post" action="{{ route('landings.2027') }}" id="promo-form" novalidate>
                <div class="field">
                    <label for="phone">Номер телефона</label>
                    <div class="phone">
                        <span>+7</span>
                        <input id="phone" name="phone" type="tel" inputmode="tel" autocomplete="tel"
                               placeholder="(999) 999 99 99" required aria-describedby="phone-error">
                    </div>
                    <p id="phone-error" role="alert" hidden></p>
                </div>
                <div class="consent">
                    <label class="consent__label">
                        <input id="consent" type="checkbox" name="consent" required aria-describedby="consent-error">
                        <span>Оставляя заявку, я соглашаюсь на&nbsp;<a href="{{ $consentUrl }}" target="_blank" rel="noopener">использование персональных данных</a></span>
                    </label>
                    <p id="consent-error" role="alert" hidden></p>
                </div>
                <p id="form-status" role="alert"></p>
                <x-button-primary id="promo-submit" type="submit">
                    <span id="promo-submit-label">Получить промокод</span>
                </x-button-primary>
            </form>
        </div>

        <section id="promo-success" class="card" tabindex="-1" aria-live="polite" hidden>
            <div class="confetti" id="confetti" aria-hidden="true"></div>
            <strong id="success-kicker">Ваш промокод</strong>
            <p id="success-title">Покажите его в клинике</p>
            <output id="promo-code"></output>
            <p id="success-hint">Сохраните код или сделайте скриншот.</p>
            <x-button-primary type="button" id="copy-code">
                <span id="copy-code-label">Скопировать промокод</span>
            </x-button-primary>
            <p id="copy-status" role="status"></p>
        </section>

        <div class="gifts" aria-hidden="true">
            <div class="certificate">
                <small>Ангелы зрения · Киров</small>
                Подарочный сертификат
                <b>2027 ₽</b>
                <small>Новый год / 2027</small>
            </div>
        </div>
    </main>
    <footer>
        <a href="{{ $privacyUrl }}">Политика конфиденциальности</a>
        <a href="{{ $consentUrl }}">Согласие на обработку персональных данных</a>
        <a href="{{ $termsUrl }}">Условия проведения акции</a>
        <p>2027 «Ангелы зрения» Киров</p>
    </footer>
</div>
</body>
</html>
