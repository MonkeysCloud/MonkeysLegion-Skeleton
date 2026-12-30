<dl>
@foreach($names as $name)
    <dt>{{ $name }}</dt><dd>{{ $$name }}</dd>
@endforeach
</dl>
