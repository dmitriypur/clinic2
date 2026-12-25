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
