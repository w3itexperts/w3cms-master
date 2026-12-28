@extends('admin.layout.default')

@section('content')

<div class="container-fluid installed-modules-page add-modules-page">
	@if(!empty($api_error))
		<div class="alert alert-danger">{{ __('Could not reach the module store:') }} {{ $api_error }}</div>
	@endif
	@if(!empty($installed_module))
		<div class="alert alert-success">{{ __('Module') }} {{ $installed_module }} {{ __('installed successfully.') }}</div>
	@endif
	@if(!empty($install_error))
		<div class="alert alert-danger">{{ $install_error }}</div>
	@endif

	<div class="row page-titles mx-0 mb-3">
		<div class="col-sm-6 p-0">
			<div class="welcome-text">
				<h4>{{ __('Live Modules') }}</h4>
				<p class="mb-0">{{ __('Extend your website with powerful modules. Browse, install and activate modules from W3CMS.in.') }}</p>
			</div>
		</div>
		<div class="col-sm-6 p-0 justify-content-sm-end mt-2 mt-sm-0 d-flex">
			@include('admin.modules.partials.breadcrumbs', ['current' => __('Live Modules')])
		</div>
	</div>

	<div class="am-toolbar mb-3">
		<div class="am-chips" id="amChips" role="tablist" aria-label="{{ __('Module filters') }}">
			<button type="button" class="am-chip is-active" data-chip="featured" role="tab" aria-selected="true"><i class="icon-star" aria-hidden="true"></i> {{ __('Featured') }}</button>
			<button type="button" class="am-chip" data-chip="popular" role="tab" aria-selected="false"><i class="icon-flame" aria-hidden="true"></i> {{ __('Popular') }}</button>
			<button type="button" class="am-chip" data-chip="recommended" role="tab" aria-selected="false"><i class="icon-thumbs-up" aria-hidden="true"></i> {{ __('Recommended') }}</button>
			<button type="button" class="am-chip" data-chip="newest" role="tab" aria-selected="false"><i class="icon-sparkles" aria-hidden="true"></i> {{ __('Newest') }}</button>
			<button type="button" class="am-chip" data-chip="updated" role="tab" aria-selected="false"><i class="icon-refresh-cw" aria-hidden="true"></i> {{ __('Recently Updated') }}</button>
		</div>
		<div class="am-search-wrap">
			<div class="input-group am-search-group">
				<input type="search" class="form-control" id="amSearch" placeholder="{{ __('Search modules... (name, description, author, tag)') }}" aria-label="{{ __('Search modules') }}">
				<select class="form-select am-keyword" id="amKeyword" aria-label="{{ __('Keyword') }}">
					<option value="all">{{ __('Keyword') }}</option>
					<option value="name">{{ __('Name') }}</option>
					<option value="author">{{ __('Author') }}</option>
					<option value="tag">{{ __('Tag') }}</option>
				</select>
				<button type="button" class="btn btn-primary" id="amSearchBtn">{{ __('Search') }}</button>
			</div>
		</div>
		<a class="btn btn-primary am-upload-btn" href="{{ route('modules.admin.upload_module') }}"><i class="icon-upload" aria-hidden="true"></i> {{ __('Upload Module') }}</a>
	</div>
	<div class="row g-3" id="amGrid">
		@foreach(($modules ?? []) as $module)
			@include('admin.modules.module_card')
		@endforeach
	</div>
	<p class="text-secondary mt-3 d-none" id="amEmpty">{{ __('No modules match this search.') }}</p>
</div>

@include('admin.modules.module_dialogs')

@endsection

@push('inline-css')
<link href="{{ theme_asset('css/installed-modules.css') }}" rel="stylesheet" type="text/css"/>
<link href="{{ theme_asset('css/modules.css') }}" rel="stylesheet" type="text/css"/>
<link href="{{ theme_asset('css/add-modules.css') }}" rel="stylesheet" type="text/css"/>
@endpush

@push('inline-scripts')
<script>
	'use strict';
	(function () {
		var chip = "featured";
		var items = Array.prototype.slice.call(document.querySelectorAll(".am-item"));
		var addModuleRoute = '{{ route('modules.admin.add_module') }}';
		var installRoute = '{{ route('modules.admin.install_module') }}';
		var installedModulesUrl = '{{ route('modules.admin.index') }}';
		var csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
		var ajaxLoader = '<div class="d-flex p-3 flex-column align-items-center"><img src="{{ asset('images/ajax-loader.gif') }}" alt="loading" width="50px" class="loading"><span>&nbsp;&nbsp;Loading...</span></div>';
		var trouble = "Sorry! There is some problem. please check function calling.";
		var installing = false;
		var progressDrawer = document.getElementById("modProgress");
		var progressTitleInstalling = "{{ __('Installing Module') }}";
		var progressTitleSuccess = "{{ __('Installation Successful') }}";
		var progressTitleFailed = "{{ __('Installation Failed') }}";
		var progressSubDefault = "{{ __('The module is being downloaded and installed into your W3CMS installation.') }}";
		var modalXl = document.getElementById("AjaxModalBoxXl");
		if (modalXl) {
			modalXl.addEventListener("hidden.bs.modal", function () {
				modalXl.classList.remove("mod-install");
			});
		}

		function setGridLoading(on) {
			var grid = document.getElementById("amGrid");
			var btn = document.getElementById("amSearchBtn");
			if (grid) {
				grid.classList.toggle("opacity-50", on);
				grid.classList.toggle("pe-none", on);
			}
			if (btn) btn.disabled = on;
		}
		function updateEmpty() {
			var empty = document.getElementById("amEmpty");
			if (empty) empty.classList.toggle("d-none", items.length > 0);
		}
		function loadHtml(url) {
			return fetch(url, { headers: { "Accept": "text/html", "X-Requested-With": "XMLHttpRequest" } })
				.then(function (response) {
					if (!response.ok) throw new Error("Request failed.");
					return response.text();
				});
		}
		function confirmErrorHtml(message) {
			var safe = String(message == null ? "" : message).replace(/[&<>"']/g, function (c) {
				return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c];
			});
			return '<div class="modal-header"><div class="mod-kicker">' +
				'<span class="mod-kicker-icon"><i class="icon-triangle-alert"></i></span><div>' +
				'<h5>{{ __('Unable to load confirmation') }}</h5>' +
				'<p>{{ __('The update confirmation could not be opened. Close this dialog and try again.') }}</p>' +
				'</div></div>' +
				'<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>' +
				'<div class="modal-body"><div class="mod-note danger">' + safe + '</div></div>' +
				'<div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Close') }}</button></div>';
		}
		function fetchModules() {
			var body = new URLSearchParams();
			body.set("search_apps", document.getElementById("amSearch").value.trim());
			body.set("keyword", document.getElementById("amKeyword").value);
			body.set("filter", chip);
			setGridLoading(true);
			fetch(addModuleRoute, {
				method: "POST",
				headers: { "X-CSRF-TOKEN": csrf, "Accept": "text/html", "X-Requested-With": "XMLHttpRequest" },
				body: body
			})
			.then(function (response) {
				if (!response.ok) throw new Error("Request failed.");
				return response.text();
			})
			.then(function (html) {
				document.getElementById("amGrid").innerHTML = html;
				items = Array.prototype.slice.call(document.querySelectorAll("#amGrid .am-item"));
				updateEmpty();
			})
			.catch(function () {
				alert(trouble);
			})
			.then(function () {
				setGridLoading(false);
			});
		}
		document.addEventListener("click", function (event) {
			var link = event.target.closest('a[data-bs-toggle="modal"][data-bs-target="#AjaxModalBoxXl"]');
			if (!link) return;
			event.preventDefault();
			var url = link.getAttribute("href");
			if (!url || url === "#") return;
			var modalEl = document.getElementById("AjaxModalBoxXl");
			var container = document.getElementById("AjaxResultContainerXl");
			if (container) container.innerHTML = ajaxLoader;
			document.querySelectorAll(".offcanvas.show").forEach(function (el) {
				var offcanvas = bootstrap.Offcanvas.getInstance(el);
				if (offcanvas) offcanvas.hide();
			});
			loadHtml(url)
				.then(function (html) {
					if (container) container.innerHTML = html;
					if (modalEl) modalEl.classList.add("mod-dialog", "mod-install");
					bootstrap.Modal.getOrCreateInstance(modalEl).show();
				})
				.catch(function (err) {
					if (container) container.innerHTML = confirmErrorHtml(err && err.message ? err.message : trouble);
					if (modalEl) {
						modalEl.classList.add("mod-dialog");
						bootstrap.Modal.getOrCreateInstance(modalEl).show();
					}
				});
		});
		document.addEventListener("click", function (event) {
			var link = event.target.closest("[data-details]");
			if (!link) return;
			event.preventDefault();
			var url = link.getAttribute("href");
			if (!url || url === "#") return;
			var body = document.getElementById("modDetailsBody");
			if (body) body.innerHTML = ajaxLoader;
			bootstrap.Offcanvas.getOrCreateInstance(document.getElementById("modDetails")).show();
			loadHtml(url)
				.then(function (html) {
					if (body) body.innerHTML = html;
				})
				.catch(function () {
					if (body) body.innerHTML = '<div class="mod-note danger">' + trouble + '</div>';
				});
		});
		function setProgressHeader(title, subtitle) {
			var heading = document.getElementById("modProgressTitle");
			var sub = progressDrawer ? progressDrawer.querySelector(".offcanvas-header p") : null;
			if (heading) heading.textContent = title;
			if (sub) sub.textContent = subtitle || "";
		}
		function restoreProgressHeader() {
			setProgressHeader(progressTitleInstalling, progressSubDefault);
			if (progressDrawer) progressDrawer.classList.remove("is-success", "is-failed");
		}
		function successMarkup(name, version) {
			var versionLabel = version ? "v" + version : "";
			return '<div class="mod-psuccess">' +
				'<span class="mod-psuccess-ico" aria-hidden="true"><i class="icon-circle-check"></i></span>' +
				'<h6 class="mod-psuccess-name">' + escHtml(name) + (versionLabel ? ' <span class="mod-pill is-primary">' + escHtml(versionLabel) + "</span>" : "") + "</h6>" +
				'<p class="mod-psuccess-msg">{{ __('The module was installed successfully and is ready to use.') }}</p>' +
				'<div class="mod-psuccess-actions">' +
					'<button type="button" class="btn btn-primary" id="modProgressDone">{{ __('Done') }}</button>' +
					'<a class="btn btn-light" href="' + escHtml(installedModulesUrl) + '">{{ __('View Installed Modules') }}</a>' +
				"</div></div>";
		}
		if (progressDrawer) {
			progressDrawer.addEventListener("click", function (event) {
				if (!event.target.closest("#modProgressDone")) return;
				var instance = bootstrap.Offcanvas.getInstance(progressDrawer);
				if (instance) instance.hide();
			});
			progressDrawer.addEventListener("hidden.bs.offcanvas", function () {
				restoreProgressHeader();
			});
		}
		document.addEventListener("click", function (event) {
			var btn = event.target.closest("#modInstallGo");
			if (!btn || installing) return;
			var modal = bootstrap.Modal.getInstance(document.getElementById("AjaxModalBoxXl"));
			if (modal) modal.hide();
			runProgress(btn.getAttribute("data-package"), btn.getAttribute("data-slug"), {
				name: btn.dataset.name || "",
				desc: btn.dataset.desc || "",
				version: btn.dataset.version || "",
				author: btn.dataset.author || "",
				size: btn.dataset.size || "",
				type: btn.dataset.type || "",
				tone: btn.dataset.tone || "",
				icon: btn.dataset.icon || "",
				requires: "{{ __('Checked during installation') }}",
				verb: "{{ __('installation') }}"
			});
		});
		var modSteps = [
			["{{ __('Downloading Package') }}", "{{ __('Downloading from W3CMS.in...') }}"],
			["{{ __('Validating Package') }}", "{{ __('Checking ZIP file structure and module.json...') }}"],
			["{{ __('Checking Compatibility') }}", "{{ __('Verifying PHP and W3CMS version requirements...') }}"],
			["{{ __('Checking Dependencies') }}", "{{ __('Validating required modules...') }}"],
			["{{ __('Extracting Files') }}", "{{ __('Extracting module files to /Modules/{slug}...') }}"],
			["{{ __('Registering Module') }}", "{{ __('Enabling the module and running migrations...') }}"],
			["{{ __('Refreshing Cache') }}", "{{ __('Clearing configuration, route and application caches...') }}"],
			["{{ __('Finalizing Installation') }}", "{{ __('Seeding data and verifying the installation...') }}"]
		];
		function moduleIdentityHtml(url, name) {
			url = String(url || "").trim();
			if (!/^https?:\/\//i.test(url) && url.charAt(0) !== "/") return "";
			return '<span class="im-module-icon"><img src="' + escHtml(url) + '" alt="' + escHtml(name || "") + '" onerror="this.parentElement.remove()"></span>';
		}
		function escHtml(value) {
			return String(value == null ? "" : value).replace(/[&<>"']/g, function (c) {
				return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c];
			});
		}
		function progressMarkup(info, slug) {
			var meta = [
				["{{ __('Version') }}", info.version ? "v" + info.version : "—"],
				["{{ __('Author') }}", info.author],
				["{{ __('Technology') }}", "Laravel"],
				["{{ __('Package Size') }}", info.size || "—"],
				["{{ __('Requires') }}", info.requires]
			].map(function (pair) {
				return '<span class="k">' + escHtml(pair[0]) + '</span><span class="v">' + escHtml(pair[1]) + '</span>';
			}).join("");
			var iconHtml = moduleIdentityHtml(info.icon, info.name);
			return '<div class="mod-pcard">' +
				iconHtml +
				'<div class="mod-pinfo"><div class="mod-pname"><h6>' + escHtml(info.name) + '</h6><span class="mod-pill is-primary">' + escHtml(info.type) + '</span></div>' +
				'<p>' + escHtml(info.desc) + '</p></div>' +
				'<div class="mod-pmeta">' + meta + '</div></div>' +
				'<ol class="mod-ptl">' + modSteps.map(function (step, i) {
					return '<li class="mod-pstep"><span class="mod-pnode">' + (i + 1) + '</span>' +
						'<div class="mod-pbox"><div class="mod-ptext">' +
						'<div class="mod-ptitle">' + escHtml(step[0]) + '</div>' +
						'<div class="mod-pdesc">' + escHtml(step[1]).replace("{slug}", escHtml(slug)) + '</div></div>' +
						'<div class="mod-pside"></div></div></li>';
				}).join("") + '</ol>' +
				'<div class="mod-pnote"><i class="icon-info"></i><div><strong>{{ __('Please do not close this window') }}</strong>' +
				'<p>{{ __('The :verb process may take a few moments. Keep this window open until the :verb is complete.', ['verb' => 'installation']) }}</p></div></div>';
		}
		function animateBar(row) {
			var fill = row.querySelector(".mod-pbar span");
			var pct = row.querySelector(".mod-ppct");
			var start = performance.now();
			function frame(now) {
				var ratio = Math.min(1, (now - start) / 400);
				var value = Math.round(ratio * 100);
				if (fill) fill.style.width = value + "%";
				if (pct) pct.textContent = value + "%";
				if (ratio < 1) requestAnimationFrame(frame);
			}
			requestAnimationFrame(frame);
		}
		function runProgress(packageUrl, slug, info) {
			if (!packageUrl || !slug || installing) return;
			installing = true;
			info = info || {};
			var body = document.getElementById("modProgressBody");
			body.innerHTML = progressMarkup(info, slug);
			if (progressDrawer) progressDrawer.classList.remove("is-success", "is-failed");
			setProgressHeader(progressTitleInstalling, (info.name || slug) + " {{ __('is being installed from W3CMS.in.') }}");
			bootstrap.Offcanvas.getOrCreateInstance(document.getElementById("modProgress")).show();
			var rows = body.querySelectorAll(".mod-pstep");
			var durations = [];
			var messages = [];
			var stage = 0;
			var token = "";
			var finished = false;
			function setDesc(i, text) {
				var desc = rows[i].querySelector(".mod-pdesc");
				if (desc && text) desc.textContent = text;
			}
			function markDone(i, dur) {
				rows[i].classList.remove("is-active");
				rows[i].classList.add("is-done");
				var side = rows[i].querySelector(".mod-pside");
				side.innerHTML = '<span class="mod-pdur">' + escHtml(dur) + '</span>' +
					'<span class="mod-pdone"><i class="icon-circle-check"></i>{{ __('Completed') }}</span>';
				if (messages[i]) setDesc(i, messages[i]);
			}
			function finishError(message, failedIndex) {
				finished = true;
				installing = false;
				if (progressDrawer) {
					progressDrawer.classList.remove("is-success");
					progressDrawer.classList.add("is-failed");
				}
				setProgressHeader(progressTitleFailed, message);
				var row = failedIndex != null ? rows[failedIndex] : null;
				if (row) {
					row.classList.remove("is-active");
					row.classList.add("is-error");
					setDesc(failedIndex, message);
					var side = row.querySelector(".mod-pside");
					if (side) {
						side.innerHTML = '<span class="mod-pfail"><i class="icon-x"></i>{{ __('Failed') }}</span>';
					}
				} else {
					var note = document.createElement("div");
					note.className = "mod-note danger mt-3 dynamic-install-error";
					note.textContent = message;
					body.appendChild(note);
				}
			}
			function nextStage() {
				if (finished || stage >= rows.length) {
					return;
				}
				var i = stage;
				var side = rows[i].querySelector(".mod-pside");
				rows[i].classList.add("is-active");
				side.innerHTML = '<div class="mod-pbar"><span></span></div><span class="mod-ppct">0%</span>';
				animateBar(rows[i]);
				var started = performance.now();
				var req = new URLSearchParams();
				req.set("package", packageUrl);
				req.set("module_name", slug);
				req.set("stage", String(i + 1));
				if (token) req.set("token", token);
				fetch(installRoute, {
					method: "POST",
					headers: { "X-CSRF-TOKEN": csrf, "Accept": "application/json", "X-Requested-With": "XMLHttpRequest" },
					body: req
				})
				.then(function (response) {
					return response.text().then(function (raw) {
						var data;
						try { data = JSON.parse(raw); } catch (e) { throw new Error("Installation failed."); }
						if (!response.ok || !data.success) throw new Error(data.message || "Installation failed.");
						return data;
					});
				})
				.then(function (data) {
					if (finished) return;
					if (data.token) token = data.token;
					durations[i] = ((performance.now() - started) / 1000).toFixed(1) + "s";
					messages[i] = data.message || "";
					markDone(i, durations[i]);
					stage += 1;
					if (stage >= rows.length) {
						finished = true;
						installing = false;
						if (progressDrawer) {
							progressDrawer.classList.remove("is-failed");
							progressDrawer.classList.add("is-success");
						}
						setProgressHeader(
							progressTitleSuccess,
							(info.name || slug) + (info.version ? " v" + info.version : "") + " {{ __('is now installed.') }}"
						);
						body.innerHTML = successMarkup(info.name || slug, info.version || "");
						fetchModules();
					} else {
						nextStage();
					}
				})
				.catch(function (err) {
					finishError(err.message || "Installation failed.", i);
				});
			}
			nextStage();
		}
		document.addEventListener("click", function (event) {
			var btn = event.target.closest("#modDetailTabs [data-panel]");
			if (!btn) return;
			document.querySelectorAll("#modDetailTabs [data-panel]").forEach(function (el) {
				el.classList.toggle("is-active", el === btn);
			});
			document.querySelectorAll("[data-panel-body]").forEach(function (el) {
				el.hidden = el.dataset.panelBody !== btn.dataset.panel;
			});
		});
		document.getElementById("amChips").addEventListener("click", function (event) {
			var btn = event.target.closest("[data-chip]");
			if (!btn) return;
			chip = btn.dataset.chip;
			document.querySelectorAll("#amChips .am-chip").forEach(function (el) {
				var active = el === btn;
				el.classList.toggle("is-active", active);
				el.setAttribute("aria-selected", active ? "true" : "false");
			});
			fetchModules();
		});
		document.getElementById("amSearchBtn").addEventListener("click", function () {
			fetchModules();
		});
		document.getElementById("amSearch").addEventListener("keydown", function (event) {
			if (event.key === "Enter") document.getElementById("amSearchBtn").click();
		});
		updateEmpty();
		document.addEventListener('w3cms-module-updated', function () {
			fetchModules();
			var details = document.getElementById('modDetails');
			var instance = details ? bootstrap.Offcanvas.getInstance(details) : null;
			if (instance) instance.hide();
		});
	})();
</script>
@include('admin.modules.partials.update_progress_script')
@endpush
