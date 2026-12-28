<option value="">Select parent category (optional)</option>
@foreach ($parentOptions as $parent)
    <option value="{{ $parent->id }}">{{ $parent->title }}</option>
@endforeach
