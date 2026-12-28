{{--
	Bell in the header (admin and module portals).
	$userId, $listUrl (JSON list), $readUrl (POST, "/id" is added for one notification), $allUrl (null = no link)
	$ns  prefix of the texts, default 'common.'
	The page loads only the unread count; the list is loaded when the bell is opened.

	Every element with data-notification-count shows the unread count (also the sidebar).
--}}
@php
	$ns     = $ns ?? 'common.';
	$unread = \App\Models\Notification::unreadCount($userId);
@endphp
<li class="nav-item dropdown notification_dropdown" id="NotificationBell" data-list-url="{{ $listUrl }}" data-read-url="{{ $readUrl }}">
	<a class="nav-link bell" href="javascript:void(0);" role="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" title="{{ __($ns.'notifications') }}" aria-label="{{ __($ns.'notifications') }}">
		<i class="icon-bell"></i>
		<span class="pulse-css {{ $unread ? '' : 'd-none' }}" style="--primary:var(--bs-danger)" data-notification-dot></span>
	</a>
	<div class="dropdown-menu dropdown-menu-end pb-0 overflow-hidden" style="width:400px;max-width:100vw;max-height:none">
		<div class="d-flex align-items-center gap-2 px-3 pt-3 pb-2">
			<h5 class="mb-0">{{ __($ns.'notifications') }}</h5>
			<span class="badge badge-sm rounded-pill bg-primary-subtle text-primary {{ $unread ? '' : 'd-none' }}" data-bell-new>{{ __($ns.'notifications_new', ['count' => $unread]) }}</span>
			<a href="javascript:void(0);" role="button" class="ms-auto text-primary {{ $unread ? '' : 'd-none' }}" data-bell-read-all><small class="fw-semibold"><i class="icon-check-check align-middle me-1"></i>{{ __($ns.'mark_all_as_read') }}</small></a>
		</div>
		<div class="overflow-auto" style="max-height:min(460px, 60vh)" data-bell-list></div>
		@if($allUrl)
			<a class="d-block text-center text-primary fw-semibold border-top py-3" href="{{ $allUrl }}">{{ __($ns.'view_all_notifications') }}</a>
		@endif
	</div>
</li>

@push('inline-scripts')
<script>
	(function () {
		var bell = document.getElementById('NotificationBell');
		if (!bell || !window.fetch) return;
		var list = bell.querySelector('[data-bell-list]');
		var badge = bell.querySelector('[data-bell-new]');
		var readAll = bell.querySelector('[data-bell-read-all]');
		var newText = {!! json_encode(__($ns.'notifications_new', ['count' => '{n}'])) !!};
		var emptyText = {!! json_encode(__($ns.'no_notifications_found')) !!};
		var errorText = {!! json_encode(__($ns.'something_went_wrong')) !!};
		var headers = { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf_token };

		function message(text) {
			list.innerHTML = '';
			list.appendChild(element('p', 'text-center py-4 mb-0', text));
		}

		// Texts are set with textContent, so nothing in a notification can run as HTML.
		function element(tag, className, text) {
			var node = document.createElement(tag);
			node.className = className;
			if (text) node.textContent = text;
			return node;
		}

		function getJson(url, method) {
			return fetch(url, { method: method, headers: headers }).then(function (response) {
				if (!response.ok) throw new Error(response.status);
				return response.json();
			});
		}

		function showCount(unread) {
			badge.textContent = newText.replace('{n}', unread);
			[badge, readAll, bell.querySelector('[data-notification-dot]')].forEach(function (node) {
				node.classList.toggle('d-none', !unread);
			});
			document.querySelectorAll('[data-notification-count]').forEach(function (node) {
				node.textContent = unread > 99 ? '99+' : unread;
				node.classList.toggle('d-none', !unread);
			});
		}

		function markRead(id) {
			return getJson(bell.dataset.readUrl + (id ? '/' + id : ''), 'POST').then(function (data) {
				showCount(data.unread);
				document.dispatchEvent(new CustomEvent('notifications:unread', { detail: { unread: data.unread, from: 'bell' } }));
			});
		}

		function addItem(item) {
			var row = element('a', 'd-flex align-items-start gap-2 px-3 py-2 my-1 text-reset');
			row.href = 'javascript:void(0);';
			var body = element('span', 'flex-grow-1 overflow-hidden');
			var title = element('h6', 'mb-0 fw-semibold text-truncate', item.title);
			body.appendChild(title);
			body.appendChild(element('small', 'd-block opacity-75 text-truncate', item.text));
			body.appendChild(element('small', 'd-block opacity-75', item.time));
			var dot = element('span', 'flex-shrink-0 mt-2 p-1 bg-primary rounded-circle');
			var type = element('span', 'flex-shrink-0 mt-2 p-1 rounded-circle bg-' + item.color);
			type.style.transform = 'scale(.7)';
			row.appendChild(type);
			row.appendChild(body);
			row.appendChild(dot);
			row.addEventListener('click', function () {
				if (item.read) return;
				item.read = true;
				markRead(item.id).then(function () {
					dot.remove();
					title.classList.replace('fw-semibold', 'fw-normal');
				}).catch(function () { item.read = false; });
			});
			list.appendChild(row);
		}

		bell.addEventListener('show.bs.dropdown', function () {
			getJson(bell.dataset.listUrl, 'GET').then(function (data) {
				showCount(data.unread);
				if (!data.items.length) return message(emptyText);
				list.innerHTML = '';
				data.items.forEach(addItem);
			}).catch(function () { message(errorText); });
		});

		readAll.addEventListener('click', function () {
			markRead().then(function () { message(emptyText); }).catch(function () { message(errorText); });
		});

		// Something was read or deleted on the All Notifications page
		document.addEventListener('notifications:unread', function (event) {
			if (event.detail.from !== 'bell') showCount(event.detail.unread);
		});
	})();
</script>
@endpush
