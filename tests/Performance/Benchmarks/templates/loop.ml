<ul>
@foreach($items as $item)
    <li data-id="{{ $item['id'] }}">{{ $item['name'] }}</li>
@endforeach
</ul>
