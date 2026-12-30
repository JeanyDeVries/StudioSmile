@php
  $images  = array_values(array_filter((array) ($block['images'] ?? []), fn ($i) => !empty($i['id']) || !empty($i['url'])));
  $columns = max(1, min(4, (int) ($block['columns'] ?? 1)));
  $ratio   = $block['ratio'] ?? 'original';
@endphp

{{-- Every photo grows with its own ratio, so photos on one row share a height without being cropped. --}}
@if($images)
  <div @class(['bp-photos reveal', 'bp-photos--cropped' => $ratio !== 'original']) style="--cols: {{ $columns }};">
    @foreach(array_chunk($images, $columns) as $row)
      <div @class(['bp-photos-row', 'bp-photos-row--short' => count($row) < $columns])>
        @foreach($row as $img)
          <figure class="bp-photo" style="--ratio: {{ \App\sg_photo_ratio($img, $ratio) }};">
            @if(!empty($img['id']))
              {!! wp_get_attachment_image((int) $img['id'], $columns === 1 ? 'full' : 'large', false, ['loading' => 'lazy']) !!}
            @else
              <img src="{{ $img['url'] }}" alt="" loading="lazy" />
            @endif
            @if(!empty($img['caption']))
              <figcaption>{{ $img['caption'] }}</figcaption>
            @endif
          </figure>
        @endforeach
      </div>
    @endforeach
  </div>
@endif
