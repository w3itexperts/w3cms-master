@php
    $errorKey = $field ?? ($fields[0] ?? '');
@endphp
@if ($errorKey !== '')
<div class="w3a-field-error text-danger small" data-w3a-error-for="{{ $errorKey }}"></div>
@endif