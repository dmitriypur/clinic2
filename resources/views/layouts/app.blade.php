<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? config('app.name') }}</title>
    @isset($description)
        <meta name="description" content="{{ $description }}">
    @endisset

    <meta property="og:title" content="{{ $title ?? config('app.name') }}"/>
    @if ($description)
        <meta property="og:description" content="{{ $description }}"/>
    @endif
    <meta property="og:image" content="{{ $image }}"/>
    <meta property="og:type" content="website"/>
    <meta property="og:url" content="{{ url()->current() }}"/>

    @if ($settings->favicon)
        <link rel="icon" type="{{ $settings->faviconMimeType() }}"
              href="/storage/{{ $settings->favicon }}">
    @else
        <link rel="icon" type="image/png" sizes="32x32"
              href="{{ asset('icon/favicon-32x32.png') }}">
        <link rel="icon" type="image/png" sizes="16x16"
              href="{{ asset('icon/favicon-16x16.png') }}">
        <link rel="apple-touch-icon" sizes="180x180"
              href="{{ asset('icon/apple-touch-icon.png') }}">
    @endif
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <link rel="mask-icon" href="{{ asset('icon/safari-pinned-tab.svg') }}"
          color="#f5841f">
    <meta name="msapplication-TileColor" content="#ffffff">
    <meta name="theme-color" content="#f5841f">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @if (isset($seoSettings->header_scripts) && count($seoSettings->header_scripts))
        @foreach ($seoSettings->header_scripts as $script)
            {!! $script['value'] !!}
        @endforeach
    @endif

    @if (isset($currentCity->header_scripts) && count($currentCity->header_scripts))
        @foreach ($currentCity->header_scripts as $script)
            {!! $script['value'] !!}
        @endforeach
    @endif

    <script>
        window.config = @json(Clinic::scriptVariables());
    </script>

    @stack('header-scripts')
</head>

<body
    class="bg-surface-subdued antialiased text-interactive pt-[70px] lg:pt-40 {{ $showHeader ? 'pb-[calc(60px+env(safe-area-inset-bottom))] lg:pb-0' : '' }} [&_*]:[-webkit-tap-highlight-color]:transparent">
<div id="app" class="overflow-x-clip">
    <a href="#main-content"
       class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded focus:bg-white focus:px-4 focus:py-2 focus:text-interactive focus:shadow">
        Перейти к основному содержимому
    </a>

    @if (isset($seoSettings->scripts) && count($seoSettings->scripts))
        @foreach ($seoSettings->scripts as $script)
            {!! $script['value'] !!}
        @endforeach
    @endif

    @if (isset($currentCity->body_scripts) && count($currentCity->body_scripts))
        @foreach ($currentCity->body_scripts as $script)
            {!! $script['value'] !!}
        @endforeach
    @endif

    <button v-cloak
            @click="toTop"
            class="fixed z-40 bottom-28 right-4 md:right-10 bg-surface hover:bg-surface-subdued/50 border rounded-full shadow-md overflow-clip"
            v-show="showToTopButton">
        <x-icon.chevron-up class="h-10 w-10"/>
    </button>

    @php
        $headerView = $headerView ?? 'parts.header-new';
        $usesLegacyBookingForm = ($settings->booking_form_variant ?? 'old') === 'old';
    @endphp

    @if($showHeader)
        @include($headerView)
    @endif

    <main id="main-content" tabindex="-1">
        {!! $slot !!}
    </main>

    @if($showHeader)
        <x-mobile-bottom-navigation :items="$mobileNavigation" />
    @endif

    @if($showFooter)
        @include('parts.footer')
    @endif

    @if($usesLegacyBookingForm)
        <online-appointment-form v-cloak
                                 :open="callbackModalActive"
                                 :phone="callbackModalPhone"
                                 :name="callbackModalName"
                                 :target="callbackModalTarget"
                                 @close="closeCallbackModal"></online-appointment-form>
    @endif

    <callback-modal-new v-cloak
                        :landing="landingCallback"
                        :open="callbackModalNewActive"
                        :phone="callbackModalPhone"
                        :name="callbackModalName"
                        :target="callbackModalTarget"
                        @close="closeCallbackFormNew"></callback-modal-new>

    @unless(request()->routeIs('booking.widget.v3.demo'))
        <booking-widget-v3
            v-cloak
            v-if="bookingWidgetV3Mounted"
            :open="bookingWidgetV3Active"
            :mode="bookingWidgetV3Mode"
            :launch-context="bookingWidgetV3LaunchContext"
            :callback-target="bookingWidgetV3Target"
            @close="closeBookingWidgetV3"
        ></booking-widget-v3>
    @endunless

    @guest
        <login-modal v-cloak
                     :open="loginModalActive"
                     @close="closeLoginModal"></login-modal>
    @endguest

    <city-confirmation-modal v-cloak></city-confirmation-modal>

    <cookie-toast
        v-cloak
        cookie-domain="{{ config('session.domain') ?? request()->getHost() }}"
        cookie-name="{{ $cookieConsentName }}" cookie-lifetime="{{ 365 * 20 }}"
        secure="{{ config('session.secure') }}"
        samesite="{{ config('session.same_site') }}">
        Мы используем файлы cookie, чтобы улучшить сайт для Вас.
        Подробнее:
        <a class="text-interactive underline hover:no-underline" target="_blank" rel="noopener"
           href="/documents">
            политика конфиденциальности
        </a>
    </cookie-toast>
</div>

@stack('scripts')

{!! Clinic::schema()->localBusiness($settings) !!}
{!! Clinic::schema()->medicalOrganization($settings) !!}
</body>

</html>
