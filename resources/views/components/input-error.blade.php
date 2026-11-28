@props(['messages' => []])
@foreach ((array) $messages as $message)
    <p {{ $attributes->merge(['class' => 'text-xs text-danger']) }}>{{ $message }}</p>
@endforeach
