@php
    $errorFields = array_values(array_filter($fields ?? (isset($field) ? [$field] : [])));
    $errorPrefix = $prefix ?? null;
@endphp

@foreach ($errorFields as $errorField)
    @error($errorField)
        <p class="text-danger">{{ $message }}</p>
    @enderror
@endforeach

@if ($errorPrefix)
    @foreach ($errors->getMessages() as $messageKey => $messages)
        @if (str_starts_with($messageKey, $errorPrefix.'.'))
            @foreach ($messages as $message)
                <p class="text-danger">{{ $message }}</p>
            @endforeach
            @break
        @endif
    @endforeach
@endif