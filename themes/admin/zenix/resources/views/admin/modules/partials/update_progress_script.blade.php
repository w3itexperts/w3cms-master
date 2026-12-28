<script>
	'use strict';
	(function () {
		var updateRoute = @json(route('modules.admin.update_module'));
		var csrfMeta = document.querySelector('meta[name="csrf-token"]');
		var csrf = csrfMeta ? csrfMeta.getAttribute('content') : '';
		var updating = false;
		var progressDrawer = document.getElementById('modProgress');
		var titleUpdating = @json(__('Updating Module'));
		var titleSuccess = @json(__('Update Successful'));
		var titleFailed = @json(__('Update Failed'));
		var subDefault = @json(__('The published package is being downloaded and installed over the existing module.'));
		var steps = [
			[@json(__('Downloading Package')), @json(__('Downloading the published package from W3CMS.in...'))],
			[@json(__('Validating Package')), @json(__('Checking identity, ZIP structure and versions...'))],
			[@json(__('Checking Compatibility')), @json(__('Verifying PHP and W3CMS version requirements...'))],
			[@json(__('Checking Dependencies')), @json(__('Validating required modules...'))],
			[@json(__('Backing Up Module')), @json(__('Copying the installed module to a safe backup...'))],
			[@json(__('Replacing Files')), @json(__('Replacing module files and preserving uploads...'))],
			[@json(__('Running Migrations')), @json(__('Applying pending migrations and restoring module status...'))],
			[@json(__('Finalizing Update')), @json(__('Clearing caches and verifying the new version...'))]
		];

		function escHtml(value) {
			return String(value == null ? '' : value).replace(/[&<>"']/g, function (c) {
				return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
			});
		}
		function setProgressHeader(title, subtitle) {
			var heading = document.getElementById('modProgressTitle');
			var sub = progressDrawer ? progressDrawer.querySelector('.offcanvas-header p') : null;
			if (heading) heading.textContent = title;
			if (sub) sub.textContent = subtitle || '';
		}
		function restoreProgressHeader() {
			setProgressHeader(titleUpdating, subDefault);
			if (progressDrawer) progressDrawer.classList.remove('is-success', 'is-failed');
		}
		function successMarkup(name, version) {
			var versionLabel = version ? 'v' + version : '';
			return '<div class="mod-psuccess">' +
				'<span class="mod-psuccess-ico" aria-hidden="true"><i class="icon-circle-check"></i></span>' +
				'<h6 class="mod-psuccess-name">' + escHtml(name) + (versionLabel ? ' <span class="mod-pill is-primary">' + escHtml(versionLabel) + '</span>' : '') + '</h6>' +
				'<p class="mod-psuccess-msg">' + @json(__('The module was updated successfully.')) + '</p>' +
				'<div class="mod-psuccess-actions">' +
					'<button type="button" class="btn btn-primary" id="modProgressDone">' + @json(__('Done')) + '</button>' +
				'</div></div>';
		}
		function progressMarkup(info) {
			var meta = [
				[@json(__('Current')), info.current ? 'v' + info.current : '—'],
				[@json(__('New version')), info.version ? 'v' + info.version : '—'],
				[@json(__('Author')), info.author || '—']
			].map(function (pair) {
				return '<span class="k">' + escHtml(pair[0]) + '</span><span class="v">' + escHtml(pair[1]) + '</span>';
			}).join('');
			var iconUrl = String(info.icon || '').trim();
			var iconHtml = (/^https?:\/\//i.test(iconUrl) || iconUrl.charAt(0) === '/')
				? '<span class="im-module-icon"><img src="' + escHtml(iconUrl) + '" alt="' + escHtml(info.name) + '" onerror="this.parentElement.remove()"></span>'
				: '';
			return '<div class="mod-pcard">' +
				iconHtml +
				'<div class="mod-pinfo"><div class="mod-pname"><h6>' + escHtml(info.name) + '</h6><span class="mod-pill is-primary">' + escHtml(info.type || '') + '</span></div>' +
				'<p>' + escHtml(info.desc || '') + '</p></div>' +
				'<div class="mod-pmeta">' + meta + '</div></div>' +
				'<ol class="mod-ptl">' + steps.map(function (step, i) {
					return '<li class="mod-pstep"><span class="mod-pnode">' + (i + 1) + '</span>' +
						'<div class="mod-pbox"><div class="mod-ptext">' +
						'<div class="mod-ptitle">' + escHtml(step[0]) + '</div>' +
						'<div class="mod-pdesc">' + escHtml(step[1]) + '</div></div>' +
						'<div class="mod-pside"></div></div></li>';
				}).join('') + '</ol>' +
				'<div class="mod-pnote"><i class="icon-info"></i><div><strong>' + @json(__('Please do not close this window')) + '</strong>' +
				'<p>' + @json(__('The update process may take a few moments. Keep this window open until the update is complete.')) + '</p></div></div>';
		}
		function animateBar(row) {
			var fill = row.querySelector('.mod-pbar span');
			var pct = row.querySelector('.mod-ppct');
			var start = performance.now();
			function frame(now) {
				var ratio = Math.min(1, (now - start) / 400);
				var value = Math.round(ratio * 100);
				if (fill) fill.style.width = value + '%';
				if (pct) pct.textContent = value + '%';
				if (ratio < 1) requestAnimationFrame(frame);
			}
			requestAnimationFrame(frame);
		}
		function runUpdate(moduleName, info) {
			if (!moduleName || updating) return;
			updating = true;
			info = info || {};
			var body = document.getElementById('modProgressBody');
			if (!body || !progressDrawer) {
				updating = false;
				return;
			}
			body.innerHTML = progressMarkup(info);
			progressDrawer.classList.remove('is-success', 'is-failed');
			setProgressHeader(titleUpdating, (info.name || moduleName) + ' ' + @json(__('is being updated from W3CMS.in.')));
			bootstrap.Offcanvas.getOrCreateInstance(progressDrawer).show();
			var rows = body.querySelectorAll('.mod-pstep');
			var messages = [];
			var stage = 0;
			var token = '';
			var finished = false;
			function setDesc(i, text) {
				var desc = rows[i] ? rows[i].querySelector('.mod-pdesc') : null;
				if (desc && text) desc.textContent = text;
			}
			function markDone(i, dur) {
				rows[i].classList.remove('is-active');
				rows[i].classList.add('is-done');
				var side = rows[i].querySelector('.mod-pside');
				side.innerHTML = '<span class="mod-pdur">' + escHtml(dur) + '</span>' +
					'<span class="mod-pdone"><i class="icon-circle-check"></i>' + @json(__('Completed')) + '</span>';
				if (messages[i]) setDesc(i, messages[i]);
			}
			function finishError(message, failedIndex) {
				finished = true;
				updating = false;
				progressDrawer.classList.remove('is-success');
				progressDrawer.classList.add('is-failed');
				setProgressHeader(titleFailed, message);
				var row = failedIndex != null ? rows[failedIndex] : null;
				if (row) {
					row.classList.remove('is-active');
					row.classList.add('is-error');
					setDesc(failedIndex, message);
					var side = row.querySelector('.mod-pside');
					if (side) {
						side.innerHTML = '<span class="mod-pfail"><i class="icon-x"></i>' + @json(__('Failed')) + '</span>';
					}
				} else {
					var note = document.createElement('div');
					note.className = 'mod-note danger mt-3';
					note.textContent = message;
					body.appendChild(note);
				}
			}
			function nextStage() {
				if (finished || stage >= rows.length) return;
				var i = stage;
				var side = rows[i].querySelector('.mod-pside');
				rows[i].classList.add('is-active');
				side.innerHTML = '<div class="mod-pbar"><span></span></div><span class="mod-ppct">0%</span>';
				animateBar(rows[i]);
				var started = performance.now();
				var req = new URLSearchParams();
				req.set('module', moduleName);
				req.set('stage', String(i + 1));
				if (token) req.set('token', token);
				fetch(updateRoute, {
					method: 'POST',
					headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
					body: req
				})
				.then(function (response) {
					return response.text().then(function (raw) {
						var data;
						try { data = JSON.parse(raw); } catch (e) { throw new Error(@json(__('Update failed.'))); }
						if (!response.ok || !data.success) throw new Error(data.message || @json(__('Update failed.')));
						return data;
					});
				})
				.then(function (data) {
					if (finished) return;
					if (data.token) token = data.token;
					messages[i] = data.message || '';
					markDone(i, ((performance.now() - started) / 1000).toFixed(1) + 's');
					stage += 1;
					if (stage >= rows.length) {
						finished = true;
						updating = false;
						progressDrawer.classList.remove('is-failed');
						progressDrawer.classList.add('is-success');
						var version = data.version || info.version || '';
						setProgressHeader(titleSuccess, (info.name || moduleName) + (version ? ' v' + version : '') + ' ' + @json(__('is now updated.')));
						body.innerHTML = successMarkup(info.name || moduleName, version);
						document.dispatchEvent(new CustomEvent('w3cms-module-updated', {
							detail: { module: moduleName, version: version }
						}));
					} else {
						nextStage();
					}
				})
				.catch(function (err) {
					finishError(err.message || @json(__('Update failed.')), i);
				});
			}
			nextStage();
		}

		if (progressDrawer) {
			progressDrawer.addEventListener('click', function (event) {
				if (!event.target.closest('#modProgressDone')) return;
				var instance = bootstrap.Offcanvas.getInstance(progressDrawer);
				if (instance) instance.hide();
			});
			progressDrawer.addEventListener('hidden.bs.offcanvas', function () {
				if (!updating) restoreProgressHeader();
			});
		}

		document.addEventListener('click', function (event) {
			var btn = event.target.closest('#modUpdateGo');
			if (!btn || updating) return;
			event.preventDefault();
			btn.disabled = true;
			var modalEl = document.getElementById('AjaxModalBoxXl');
			var modal = modalEl ? bootstrap.Modal.getInstance(modalEl) : null;
			if (modal) modal.hide();
			runUpdate(btn.getAttribute('data-module'), {
				name: btn.dataset.name || '',
				desc: btn.dataset.desc || '',
				version: btn.dataset.version || '',
				current: btn.dataset.current || '',
				author: btn.dataset.author || '',
				type: btn.dataset.type || '',
				tone: btn.dataset.tone || '',
				icon: btn.dataset.icon || ''
			});
		});
	})();
</script>
