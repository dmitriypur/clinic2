@if(($block->payload['is_blog'] ?? null) === true)
    <x-block.blog-slider :block="$block"/>
@else
    <x-block.cards-slider :block="$block"/>
@endif
