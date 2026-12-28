@php
	$average = isset($average) ? max(0, min(5, (float) $average)) : 0;
	$count = (int) ($count ?? 0);
	$full = (int) floor($average);
	$half = ($average - $full) >= 0.5;
	$stars = str_repeat('★', $full).($half ? '½' : '').str_repeat('☆', max(0, 5 - $full - ($half ? 1 : 0)));
@endphp
<span class="am-star" aria-hidden="true">{{ $stars }}</span>
<span class="am-rating-score">({{ number_format($average, 1) }})</span>
@if($count > 0)
	<span class="am-sep">|</span>
	<span class="am-rating-count">{{ number_format($count) }} {{ $count === 1 ? __('review') : __('reviews') }}</span>
@endif