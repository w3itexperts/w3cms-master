{{--
	Body of an All Notifications page (admin and module portals): filter, "Mark all as read" and the list.
	Data of App\Models\Notification::inbox(), plus:
	$pageUrl, $readUrl (POST), $removeUrl (DELETE) - "/id" is added for one notification
	$ns      prefix of the texts, default 'common.'
	$groups  modules for the module filter (optional)
--}}
@php
	$ns       = $ns ?? 'common.';
	$filtered = request()->filled('module') || request('read_status') === '1' || request()->filled('date_from') || request()->filled('date_to');
@endphp

@push('inline-css')
<style>
	.notification-body { min-width: 0; overflow-wrap: anywhere; }
	.notification-message.is-cut { max-height: 4.5em; overflow: hidden; }
	.notification-message p { margin-bottom: 0; }
	.notification-message img { max-width: 100%; max-height: 60px; }
	.notification-day { background: rgba(128, 128, 128, .08); }
	.notification-unread { background: color-mix(in srgb, var(--primary) 5%, transparent); }
	@media (max-width: 991px) { .notification-categories { max-height: 220px; overflow-y: auto; flex-wrap: nowrap !important; } }
</style>
@endpush

<div id="NotificationInbox" data-page-url="{{ $pageUrl }}" data-read-url="{{ $readUrl }}" data-remove-url="{{ $removeUrl }}">

	<div class="d-flex flex-column flex-md-row align-items-md-start gap-2 mb-3">
	<div class="card accordion accordion-rounded-stylish accordion-bordered h-auto flex-grow-1 mb-0" id="NotificationSearch">
		<div class="accordion-header card-header justify-content-start rounded-lg {{ $filtered ? '' : 'collapsed' }}" data-bs-toggle="collapse" data-bs-target="#NotificationSearchBody" role="button" aria-expanded="{{ $filtered ? 'true' : 'false' }}">
			<span class="accordion-header-icon"></span>
			<h4 class="accordion-header-text m-0">{{ __($ns.'search_notifications') }}</h4>
			<span class="accordion-header-indicator"></span>
		</div>
		<div class="card-body collapse accordion__body {{ $filtered ? 'show' : '' }}" id="NotificationSearchBody" data-bs-parent="#NotificationSearch">
			<form action="{{ $pageUrl }}" method="get" data-inbox-filter>
				<div class="row gy-3">
					@if(!empty($groups))
						<div class="col-md-3">
							<select name="module" class="form-select" aria-label="{{ __($ns.'notifications_all_modules') }}">
								<option value="">{{ __($ns.'notifications_all_modules') }}</option>
								@foreach($groups as $source => $group)
									<option value="{{ $source }}" @selected(request('module') === $source)>{{ $group['title'] }}</option>
								@endforeach
							</select>
						</div>
					@endif
					<div class="col-md-2">
						<select name="read_status" class="form-select" aria-label="{{ __($ns.'read_status') }}">
							<option value="">{{ __($ns.'notifications_all_status') }}</option>
							<option value="0" @selected(request('read_status') === '0')>{{ __($ns.'unread') }}</option>
							<option value="1" @selected(request('read_status') === '1')>{{ __($ns.'read') }}</option>
						</select>
					</div>
					<div class="col-md-2">
						<input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}" title="{{ __($ns.'notification_date_from') }}" aria-label="{{ __($ns.'notification_date_from') }}">
					</div>
					<div class="col-md-2">
						<input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}" title="{{ __($ns.'notification_date_to') }}" aria-label="{{ __($ns.'notification_date_to') }}">
					</div>
					<div class="col-md-3">
						<button type="submit" class="btn btn-primary me-2">{{ __($ns.'search') }}</button>
						<a href="{{ $pageUrl }}" class="btn btn-danger" data-inbox-link>{{ __($ns.'reset') }}</a>
					</div>
				</div>
			</form>
		</div>
	</div>

	<button type="button" class="btn card h-auto flex-row align-items-center justify-content-center flex-shrink-0 px-4 py-3 mb-0 fw-semibold" data-inbox-read-all @disabled(!$unread)><i class="icon-check-check me-2"></i>{{ __($ns.'mark_all_as_read') }}</button>
	</div>

	<div data-inbox-list aria-live="polite">
		@include('admin.elements.notification_list')
	</div>
</div>

@push('inline-scripts')
<script>
	(function () {
		var inbox = document.getElementById('NotificationInbox');
		if (!inbox) return;
		var list = inbox.querySelector('[data-inbox-list]');
		var form = inbox.querySelector('[data-inbox-filter]');
		var readAll = inbox.querySelector('[data-inbox-read-all]');
		var text = {!! json_encode([
			'more'  => __($ns.'read_more'),
			'less'  => __($ns.'read_less'),
			'title' => __($ns.'notification_remove_title'),
			'body'  => __($ns.'notification_remove_text'),
			'yes'   => __($ns.'delete'),
			'error' => __($ns.'something_went_wrong'),
		]) !!};
		var current = null;

		function failed() {
			Swal.fire({ type: 'error', title: text.error });
		}

		// Cut long messages; "Read more" is shown only when something is really hidden
		function prepare() {
			list.querySelectorAll('[data-message]').forEach(function (message) {
				message.classList.add('is-cut');
				if (message.scrollHeight > message.clientHeight + 2) {
					message.nextElementSibling.classList.remove('d-none');
				} else {
					message.classList.remove('is-cut');
				}
			});
			readAll.disabled = list.querySelector('[data-inbox-content]').dataset.unread === '0';
		}

		// Tell the bell and the sidebar
		function announce(unread) {
			document.dispatchEvent(new CustomEvent('notifications:unread', { detail: { unread: Number(unread), from: 'inbox' } }));
		}

		// The filter fields follow the address (tabs, Reset and the Back button change it too)
		function syncForm(url) {
			var params = new URL(url, location.href).searchParams;
			Array.prototype.forEach.call(form.elements, function (field) {
				if (!field.name) return;
				field.value = params.get(field.name) || '';
				if (window.jQuery && jQuery.fn.selectpicker && jQuery(field).data('selectpicker')) jQuery(field).selectpicker('refresh');
			});
		}

		function load(url, remember) {
			if (current) current.abort();
			var request = current = new AbortController();
			list.classList.add('opacity-50');
			list.setAttribute('aria-busy', 'true');
			return fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, cache: 'no-store', signal: request.signal }).then(function (response) {
				if (!response.ok || response.redirected) throw new Error(response.status);
				return response.text();
			}).then(function (html) {
				list.innerHTML = html;
				if (remember) history.pushState({ inbox: true }, '', url);
				syncForm(url);
				prepare();
				announce(list.querySelector('[data-inbox-content]').dataset.unread);
			}).catch(function (error) {
				if (error.name !== 'AbortError') failed();
			}).then(function () {
				if (current !== request) return;
				list.classList.remove('opacity-50');
				list.removeAttribute('aria-busy');
			});
		}

		function change(url, method, body) {
			return fetch(url, {
				method: method,
				headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf_token },
				body: body
			}).then(function (response) {
				if (!response.ok) throw new Error(response.status);
				return load(location.href, false);
			}).catch(failed);
		}

		inbox.addEventListener('click', function (event) {
			var link = event.target.closest('[data-inbox-link], .pagination a');
			if (link) {
				if (event.ctrlKey || event.metaKey || event.shiftKey) return;
				event.preventDefault();
				var fromPagination = !!link.closest('.pagination');
				load(link.href, true).then(function () {
					if (fromPagination) list.scrollIntoView({ behavior: 'smooth', block: 'start' });
				});
				return;
			}

			var more = event.target.closest('[data-read-more]');
			if (more) {
				event.preventDefault();
				var cut = more.previousElementSibling.classList.toggle('is-cut');
				more.querySelector('span').textContent = cut ? text.more : text.less;
				more.querySelector('i').className = 'align-middle ' + (cut ? 'icon-chevron-down' : 'icon-chevron-up');
				more.setAttribute('aria-expanded', cut ? 'false' : 'true');
				return;
			}

			var read = event.target.closest('[data-inbox-read]');
			if (read) {
				read.disabled = true;
				change(inbox.dataset.readUrl + '/' + read.dataset.id, 'POST', new URLSearchParams({ read: read.dataset.inboxRead }));
				return;
			}

			var remove = event.target.closest('[data-inbox-delete]');
			if (remove) {
				Swal.fire({
					title: text.title,
					text: text.body,
					type: 'warning',
					showCancelButton: true,
					confirmButtonColor: '#d33',
					confirmButtonText: text.yes
				}).then(function (result) {
					if (result.value) change(inbox.dataset.removeUrl + '/' + remove.dataset.id, 'DELETE');
				});
				return;
			}

			if (event.target.closest('[data-inbox-read-all]')) {
				readAll.disabled = true;
				change(inbox.dataset.readUrl, 'POST');
			}
		});

		form.addEventListener('submit', function (event) {
			event.preventDefault();
			var url = new URL(inbox.dataset.pageUrl, location.href);
			var category = new URLSearchParams(location.search).get('category');
			if (category) url.searchParams.set('category', category);
			new FormData(form).forEach(function (value, name) {
				if (value !== '') url.searchParams.set(name, value);
			});
			load(url.href, true);
		});

		window.addEventListener('popstate', function () { load(location.href, false); });

		// Something was read in the bell
		document.addEventListener('notifications:unread', function (event) {
			if (event.detail.from !== 'inbox') load(location.href, false);
		});

		prepare();
	})();
</script>
@endpush
