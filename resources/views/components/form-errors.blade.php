@props(['errorBag' => 'default'])
@php($pesanUnik = array_unique($errors->getBag($errorBag)->all()))
@if ($pesanUnik)
    <div role="alert" {{ $attributes->merge(['class' => 'rounded-xl bg-red-50 p-4 text-sm text-red-700 border border-red-200']) }}>
        <ul class="list-disc pl-5 space-y-1">
            @foreach ($pesanUnik as $pesan)
                <li>{{ $pesan }}</li>
            @endforeach
        </ul>
    </div>
@endif
