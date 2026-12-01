@props([
  'items' => [],
  'keywords' => [],
  'header' => null,
  'city' => null,
  'isSlideshow' => false,
])

<div class="text-xxs md:text-xxs lg:text-xs divide-y border-b w-full *:py-3 flex flex-col {{ $isSlideshow ? 'justify-end h-(--slideshow-item-height) md:h-(--slideshow-item-height-md) xl:h-(--slideshow-item-height-xl)' : '' }}">
  @if(!empty($keywords))
    <div>
      @foreach($keywords as $keyword)
        {{ $keyword }}@if(!$loop->last)<br>@endif
      @endforeach
    </div>
  @endif
  @if($header)
    <div>
      <strong>{{ $header }}</strong>
    </div>
  @endif
  @if($city)
    <div>
      <strong>Ort:</strong> {{ $city }}
    </div>
  @endif
  @foreach($items as $item)
    <div>
      <strong>{{ $item['label'] }}:</strong> {{ $item['value'] }}
    </div>
  @endforeach
  </div>
