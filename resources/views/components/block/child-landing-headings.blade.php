@php
    $title = request()->query('h1');
    $subtitle = request()->query('h2');
@endphp

<h1 v-pre class="text-3xl lg:text-5xl font-bold leading-tight break-words">{{ is_string($title) && filled($title) ? trim($title) : 'Приём детского офтальмолога в Москве' }}</h1>
@if(is_string($subtitle) && filled($subtitle))
    <h2 v-pre class="text-2xl lg:text-3xl font-semibold leading-tight break-words">{{ trim($subtitle) }}</h2>
@endif
