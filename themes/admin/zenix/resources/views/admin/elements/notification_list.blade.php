{{--
	Categories, tabs and rows of an All Notifications page. It is loaded alone (AJAX) when the
	user changes category, tab, filter or page. Data: App\Models\Notification::inbox()
--}}
@php
	$ns       = $ns ?? 'common.';
	$category = (string) request('category');
	$category = isset($categories[$category]) ? $category : '';
	$status   = (string) request('read_status');
	$link     = fn (array $change) => request()->fullUrlWithQuery($change + ['page' => null]);
	$day      = null;
@endphp
<div class="row" data-inbox-content data-unread="{{ $unread }}">

	<!-- Start - Categories -->
	<div class="col-xl-3 col-lg-4">
		<div class="card h-auto">
			<div class="card-body p-3">
				<small class="d-block text-uppercase fw-semibold px-2 mb-2">{{ __($ns.'categories') }}</small>
				<div class="nav nav-pills flex-column gap-1 notification-categories">
					<a href="{{ $link(['category' => null]) }}" class="nav-link d-flex align-items-center {{ $category === '' ? 'active' : '' }}" data-inbox-link>
						<i class="icon-inbox me-2"></i>
						<span class="flex-grow-1">{{ __($ns.'all') }}</span>
						@if($unread)<span class="fw-semibold">{{ $unread }}</span>@endif
					</a>
					@foreach($categories as $key => $item)
						<a href="{{ $link(['category' => $key]) }}" class="nav-link d-flex align-items-center {{ $category === $key ? 'active' : '' }}" data-inbox-link>
							<i class="{{ $item['icon'] }} me-2"></i>
							<span class="flex-grow-1">{{ $item['label'] }}</span>
							@if($item['unread'])<span class="badge badge-sm rounded-pill {{ $category === $key ? 'bg-white text-primary' : 'bg-primary-subtle text-primary' }}">{{ $item['unread'] }}</span>@endif
						</a>
					@endforeach
				</div>
			</div>
		</div>
	</div>
	<!-- End - Categories -->

	<!-- Start - Notifications -->
	<div class="col-xl-9 col-lg-8">
		<div class="card h-auto overflow-hidden">
			<div class="card-header py-0">
				<div class="nav nav-underline">
					<a href="{{ $link(['read_status' => null]) }}" class="nav-link py-3 {{ $status === '' ? 'active' : '' }}" data-inbox-link>{{ __($ns.'all') }}</a>
					<a href="{{ $link(['read_status' => '0']) }}" class="nav-link py-3 {{ $status === '0' ? 'active' : '' }}" data-inbox-link>
						{{ __($ns.'unread') }}
						@if($unread)<span class="badge badge-sm rounded-pill bg-primary-subtle text-primary ms-1">{{ $unread }}</span>@endif
					</a>
				</div>
			</div>
			<div class="card-body p-0">
				@forelse($notifications as $notification)
					@php
						$message  = $messages[$notification->id];
						$item     = $categories[$message['category']] ?? ['label' => '', 'icon' => 'icon-bell'];
						$isMine   = (int) $notification->receiver_id === $userId;
						$isRead   = (int) $notification->read === 1;
						// Same rule as the counts: sent to me, web channel on, not read
						$isUnread = $isMine && !$isRead && in_array((string) \App\Models\Notification::WEB, explode(',', (string) $notification->notification_types), true);
						$created  = $notification->created_at;
						$rowDay   = $created ? ($created->isToday() ? __($ns.'today') : ($created->isYesterday() ? __($ns.'yesterday') : $created->format(config('Site.custom_date_format', 'F j, Y')))) : '';
					@endphp
					@if($rowDay !== $day)
						@php $day = $rowDay; @endphp
						<div class="notification-day text-uppercase fw-semibold px-4 py-2"><small>{{ $rowDay }}</small></div>
					@endif
					<div class="d-flex gap-3 px-4 py-3 border-bottom {{ $isUnread ? 'notification-unread' : '' }}">
						<span class="avatar avatar-sm rounded-3 border-0 bg-{{ $message['color'] }}-subtle text-{{ $message['color'] }}-emphasis">
							<i class="{{ $item['icon'] }}"></i>
							@if($isUnread)<span class="position-absolute top-0 start-100 translate-middle p-1 bg-primary border border-2 border-white rounded-circle"><span class="visually-hidden">{{ __($ns.'unread') }}</span></span>@endif
						</span>
						<div class="flex-grow-1 notification-body">
							<div class="d-flex flex-wrap align-items-center gap-2 mb-1">
								<h6 class="mb-0 {{ $isUnread ? 'fw-bold' : 'fw-normal' }}">{{ $message['title'] }}</h6>
								@if($item['label'])<span class="badge badge-sm rounded-pill bg-{{ $message['color'] }}-subtle text-{{ $message['color'] }}-emphasis">{{ $item['label'] }}</span>@endif
							</div>
							<div class="notification-message" data-message>{!! $message['html'] !!}</div>
							<a href="javascript:void(0);" role="button" class="d-none text-primary fw-semibold" data-read-more aria-expanded="false"><small><span>{{ __($ns.'read_more') }}</span> <i class="icon-chevron-down align-middle"></i></small></a>
							<small class="d-block opacity-75 mt-1">
								<span title="{{ optional($created)->format(config('Site.custom_date_format', 'F j, Y').' '.config('Site.custom_time_format', 'g:i A')) }}">{{ optional($created)->diffForHumans() }}</span>
								@if($notification->sender) &middot; {{ __($ns.'notification_done_by') }}: {{ $notification->sender->full_name }}@endif
								@if(!$isMine && $notification->receiver) &middot; {{ __($ns.'notification_to') }}: {{ $notification->receiver->full_name }}@endif
							</small>
						</div>
						@if($isMine)
							<div class="d-flex flex-shrink-0 align-self-start">
								<button type="button" class="btn btn-link btn-sm p-2 text-reset" data-inbox-read="{{ $isRead ? 0 : 1 }}" data-id="{{ $notification->id }}" title="{{ __($ns.($isRead ? 'mark_as_unread' : 'mark_as_read')) }}" aria-label="{{ __($ns.($isRead ? 'mark_as_unread' : 'mark_as_read')) }}"><i class="{{ $isRead ? 'icon-mail' : 'icon-check-check' }}"></i></button>
								<button type="button" class="btn btn-link btn-sm p-2 text-danger" data-inbox-delete data-id="{{ $notification->id }}" title="{{ __($ns.'delete') }}" aria-label="{{ __($ns.'delete') }}"><i class="icon-trash-2"></i></button>
							</div>
						@endif
					</div>
				@empty
					<p class="text-center py-5 mb-0">{{ __($ns.'no_notifications_found') }}</p>
				@endforelse
			</div>
			@if($notifications->hasPages())
				<div class="card-footer">
					{{ $notifications->onEachSide(1)->links('admin.elements.pagination') }}
				</div>
			@endif
		</div>
	</div>
	<!-- End - Notifications -->

</div>
