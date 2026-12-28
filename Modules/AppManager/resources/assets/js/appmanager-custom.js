/**
 * AppManager admin UI — single bundle (SolarMitra business-custom.js pattern).
 * Page inits use jQuery guards on root elements; convert inner logic to jQuery incrementally.
 */
'use strict';

function w3appsReadPageConfig() {
    var $el = $('#w3app-page-config');
    if (!$el.length) { return {}; }
    try { return JSON.parse($el.text()); } catch (e) { return {}; }
}
window.w3appsReadPageConfig = w3appsReadPageConfig;

function initW3appsDefaultSelects($root) {
    if (!jQuery.fn.selectpicker) { return; }
    var $scope = $root && $root.length ? $root : jQuery(document);
    $scope.find('select.default-select').each(function () {
        var $sel = jQuery(this);
        if ($sel.data('selectpicker')) { $sel.selectpicker('refresh'); }
        else { $sel.selectpicker(); }
    });
}

window.w3appsRefreshSelects = function ($root) { initW3appsDefaultSelects($root); };

jQuery(document).on('shown.bs.modal', '.modal', function () { initW3appsDefaultSelects(jQuery(this)); });
jQuery(document).on('shown.bs.collapse', '.accordion-collapse', function () { initW3appsDefaultSelects(jQuery(this)); });
window.w3appsGoToStep = function (step) {
    if (typeof window.w3appsWizardGoTo === 'function') { window.w3appsWizardGoTo(step); }
};

function appmanagerCkeditorOptions() {
    var token = (typeof csrf_token !== 'undefined') ? csrf_token : '';
    var url = (typeof baseUrl !== 'undefined') ? baseUrl : '';
    return {
        removePlugins: 'cloudservices, easyimage, exportpdf',
        disallowedContent: 'script; *[on*]',
        extraPlugins: 'uploadimage,image',
        autoParagraph: false,
        enterMode: (typeof CKEDITOR !== 'undefined' && CKEDITOR.ENTER_BR) ? CKEDITOR.ENTER_BR : 2,
        fillEmptyBlocks: false,
        clipboard_handleImages: false,
        allowedContent: true,
        extraAllowedContent: '*(*)',
        filebrowserUploadUrl: url + '/ckeditor/uploads?_token=' + token,
        filebrowserUploadMethod: 'form',
        height: 280,
        toolbar: [
            { items: ['Source', '-', 'Image', 'SelectAll', 'TextColor', 'BGColor', 'Bold', 'Italic', 'Underline', 'Strike', 'Subscript', 'Superscript', '-', 'Undo', 'Redo', '-', 'Find', '-', 'NumberedList', 'BulletedList', '-', 'Outdent', 'Indent', '-'] },
            { items: ['BidiLtr', 'BidiRtl', 'Link', 'Unlink', 'Table', 'HorizontalRule', 'SpecialChar'] },
            '/',
            { name: 'styles', items: ['Styles', 'Format', 'Font', 'FontSize', '-', 'JustifyLeft', 'JustifyCenter', 'JustifyRight', 'JustifyBlock', '-', 'Blockquote', 'CreateDiv'] },
            { name: 'colors', items: [] }
        ]
    };
}

function initAppManagerCkeditor(root) {
    if (typeof CKEDITOR === 'undefined') { return; }
    var $scope = root ? jQuery(root) : jQuery(document);
    $scope.find('textarea.appmanager-ckeditor').addBack('textarea.appmanager-ckeditor').each(function () {
        var el = this;
        if (!el || !el.id) { return; }
        if (CKEDITOR.instances[el.id]) { return; }
        CKEDITOR.replace(el.id, appmanagerCkeditorOptions());
        if (jQuery('body[data-theme-version="dark"]').length > 0) {
            CKEDITOR.addCss('.cke_editable { background-color: #000; color: #fff }');
        }
    });
}

function syncAppManagerCkeditor(root) {
    if (typeof CKEDITOR === 'undefined') { return; }
    var $scope = root ? jQuery(root) : jQuery(document);
    $scope.find('textarea.appmanager-ckeditor').addBack('textarea.appmanager-ckeditor').each(function () {
        var inst = this.id ? CKEDITOR.instances[this.id] : null;
        if (inst) { inst.updateElement(); }
    });
}

function appmanagerCkeditorPlainText(html) {
    return String(html || '')
        .replace(/<style[\s\S]*?<\/style>/gi, ' ')
        .replace(/<[^>]+>/g, ' ')
        .replace(/&nbsp;/gi, ' ')
        .replace(/\s+/g, ' ')
        .trim();
}

function appmanagerCkeditorHasText(id) {
    var html = '';
    if (typeof CKEDITOR !== 'undefined' && CKEDITOR.instances[id]) {
        html = CKEDITOR.instances[id].getData() || '';
    } else {
        html = jQuery('#' + id).val() || '';
    }
    return appmanagerCkeditorPlainText(html) !== '';
}

window.initAppManagerCkeditor = initAppManagerCkeditor;
window.syncAppManagerCkeditor = syncAppManagerCkeditor;
window.appmanagerCkeditorHasText = appmanagerCkeditorHasText;

jQuery(document).on('submit', 'form', function () {
    syncAppManagerCkeditor(this);
});

function initW3appsShell() {
    var $page = jQuery('.w3apps-page').first();
    var active = $page.data('w3apps-page') || jQuery('body').attr('data-w3apps-page') || '';
    var title = $page.data('w3apps-title') || 'W3Apps';
    jQuery('#w3apps-header-title, #w3aHeaderTitle').text(title);
    var $menu = jQuery('#menu');
    if ($menu.length) {
        if (active) {
            $menu.find('[data-nav="' + active + '"]').each(function () {
                var $link = jQuery(this);
                $link.closest('li').addClass('mm-active');
                $link.parents('ul').each(function () {
                    var $sub = jQuery(this);
                    if (!$sub.parent('li').length) { return; }
                    var $parent = $sub.parent('li');
                    $parent.addClass('mm-active');
                    $parent.children('a.has-arrow').attr('aria-expanded', 'true');
                    $sub.attr('aria-expanded', 'true');
                });
            });
        }
        if (typeof jQuery.fn.metisMenu === 'function') { $menu.metisMenu(); }
    }
    setTimeout(function () { initW3appsDefaultSelects(); }, 550);
}

function initW3appsCatalogList() {
    var $pageSize = jQuery('#w3appPageSize');
    if (!$pageSize.length && !jQuery('#w3appSearchForm').length) { return; }
    $pageSize.on('change', function () {
        var $sizeForm = jQuery(this).closest('form');
        if ($sizeForm.length) { $sizeForm.trigger('submit'); }
    });
}

function initW3appsAuthors() {
    if (!jQuery('#w3auFilterForm').length) { return; }
        (function () {
            var activeRow = null;
            var viewEl = document.getElementById('w3auViewDrawer');
            var editEl = document.getElementById('w3auEditDrawer');
            var viewDrawer = viewEl ? new bootstrap.Offcanvas(viewEl) : null;
            var editDrawer = editEl ? new bootstrap.Offcanvas(editEl) : null;
            var authorForm = document.getElementById('w3auEditForm');
            var authorSaveBtn = document.getElementById('w3auSave');
            var authorSaveLabel = authorSaveBtn ? authorSaveBtn.textContent : 'Save Author';
            var authorSaving = false;
            var filterForm = document.getElementById('w3auFilterForm');
            var listing = document.getElementById('w3auListing');
            var refreshSeq = 0;
            var searchTimer = null;
            var filterTimer = null;

            function rowData(row) {
                return {
                    name: row.getAttribute('data-name') || '',
                    email: row.getAttribute('data-email') || '',
                    company: row.getAttribute('data-company') || '',
                    type: row.getAttribute('data-type') || 'individual',
                    status: row.getAttribute('data-status') || 'active',
                    apps: row.getAttribute('data-apps') || '0',
                    downloads: row.getAttribute('data-downloads') || '0',
                    rating: row.getAttribute('data-rating') || '0',
                    joined: row.getAttribute('data-joined') || '',
                    initials: row.getAttribute('data-initials') || 'AU',
                    color: row.getAttribute('data-color') || '#3b82f6',
                    website: row.getAttribute('data-website') || '',
                    bio: row.getAttribute('data-bio') || '',
                    verification: row.getAttribute('data-verification') || 'pending',
                    avatarUrl: row.getAttribute('data-avatar-url') || ''
                };
            }

            function setSelect(id, value) {
                var el = document.getElementById(id);
                if (!el) return;
                var wanted = value == null ? '' : String(value);
                Array.prototype.forEach.call(el.options, function (opt) {
                    opt.selected = String(opt.value) === wanted;
                });
                el.value = wanted;
                if (window.jQuery && jQuery.fn.selectpicker && jQuery(el).data('selectpicker')) {
                    jQuery(el).selectpicker('val', wanted);
                }
            }

            function fillView(row) {
                var d = rowData(row);
                var avatar = document.getElementById('w3auViewAvatar');
                avatar.style.background = d.color;
                avatar.textContent = '';
                if (d.avatarUrl) {
                    var avatarImg = document.createElement('img');
                    avatarImg.alt = '';
                    avatarImg.src = d.avatarUrl;
                    avatarImg.addEventListener('error', function () {
                        avatarImg.remove();
                        avatar.textContent = d.initials;
                    });
                    avatar.appendChild(avatarImg);
                } else {
                    avatar.textContent = d.initials;
                }
                document.getElementById('w3auViewTitle').textContent = d.name;
                document.getElementById('w3auViewEmail').textContent = d.email;
                document.getElementById('w3auViewCompany').textContent = d.company || '—';
                var typeLabels = { individual: 'Individual', company: 'Company', w3cms: 'W3CMS' };
                var typeKey = (d.type || 'individual').toLowerCase();
                document.getElementById('w3auViewType').textContent = typeLabels[typeKey] || d.type;
                document.getElementById('w3auViewApps').textContent = d.apps;
                var viewDownloads = document.getElementById('w3auViewDownloads');
                if (viewDownloads) { viewDownloads.textContent = d.downloads; }
                var ratingNum = parseFloat(d.rating) || 0;
                document.getElementById('w3auViewRating').textContent = ratingNum > 0 ? d.rating : '—';
                document.getElementById('w3auViewStatus').textContent = d.status;
                document.getElementById('w3auViewJoined').textContent = d.joined || '—';
                document.getElementById('w3auViewWebsite').textContent = d.website || '—';
                document.getElementById('w3auViewBio').textContent = d.bio || '—';
            }

            function clearAuthorErrors() {
                if (!authorForm) return;
                authorForm.querySelectorAll('.w3au-field-error').forEach(function (el) { el.textContent = ''; });
                authorForm.querySelectorAll('.is-invalid').forEach(function (el) { el.classList.remove('is-invalid'); });
            }

            function showAuthorErrors(errors) {
                if (!authorForm || !errors) return;
                Object.keys(errors).forEach(function (name) {
                    var messages = errors[name];
                    var message = Array.isArray(messages) ? messages[0] : messages;
                    var box = authorForm.querySelector('[data-field="' + name + '"]');
                    if (box) box.textContent = message || '';
                    var input = authorForm.querySelector('[name="' + name + '"]');
                    if (input) input.classList.add('is-invalid');
                });
            }

            function setAuthorSaving(on) {
                authorSaving = on;
                if (!authorSaveBtn) return;
                authorSaveBtn.disabled = on;
                authorSaveBtn.textContent = on ? 'Saving...' : authorSaveLabel;
            }

            function replaceAuthorStats(html) {
                var stats = document.getElementById('w3auStats');
                if (stats && html) stats.innerHTML = html;
            }

            function fillEdit(row) {
                var d = row ? rowData(row) : null;
                var form = document.getElementById('w3auEditForm');
                var storeAction = form.getAttribute('data-store-action') || form.action;
                var updateTpl = form.getAttribute('data-update-action') || '';
                var authorId = row ? row.getAttribute('data-author-id') : '';
                var methodInput = form.querySelector('input[name="_method"]');
                if (methodInput) methodInput.remove();
                form.action = (authorId && updateTpl) ? updateTpl.replace('__ID__', authorId) : storeAction;
                clearAuthorErrors();
                document.getElementById('w3auEditTitle').textContent = d ? 'Edit Author' : 'Add Author';
                document.getElementById('w3auEditSub').textContent = d ? 'Update the author profile and manage account details.' : 'Create a new author profile and manage account details.';
                document.getElementById('w3auName').value = d ? d.name : '';
                document.getElementById('w3auEmail').value = d ? d.email : '';
                document.getElementById('w3auWebsite').value = d ? d.website : '';
                document.getElementById('w3auCompany').value = d ? d.company : '';
                document.getElementById('w3auBio').value = d ? d.bio : '';
                document.getElementById('w3auBioCount').textContent = ((d ? d.bio : '').length) + ' / 500';
                setSelect('w3auType', d ? d.type : 'individual');
                setSelect('w3auVerification', d ? d.verification : 'pending');
                setSelect('w3auAccount', d ? d.status : 'active');
                var preview = document.getElementById('w3auAvatarPreview');
                if (preview) {
                    preview.innerHTML = '';
                    if (d && d.avatarUrl) {
                        var img = document.createElement('img');
                        img.alt = '';
                        img.src = d.avatarUrl;
                        preview.appendChild(img);
                    } else {
                        preview.innerHTML = '<i class="fa-solid fa-user"></i>';
                    }
                }
                var avatarInput = document.getElementById('w3auAvatar');
                if (avatarInput) { avatarInput.value = ''; }
                var password = document.getElementById('w3auPassword');
                var confirmPassword = document.getElementById('w3auPasswordConfirm');
                if (password) { password.value = ''; password.type = 'password'; }
                if (confirmPassword) { confirmPassword.value = ''; confirmPassword.type = 'password'; }
                document.querySelectorAll('#w3auEditForm .w3au-password-required').forEach(function (el) {
                    el.classList.toggle('d-none', !!d);
                });
                var passwordHint = document.getElementById('w3auPasswordHint');
                if (passwordHint) passwordHint.classList.toggle('d-none', !d);
                document.querySelectorAll('#w3auEditForm .w3au-show-pass').forEach(function (el) {
                    el.classList.remove('active');
                });
            }

            function listingUrl(explicit) {
                if (explicit) return explicit;
                var params = new URLSearchParams(new FormData(filterForm));
                var query = params.toString();
                return filterForm.action + (query ? '?' + query : '');
            }

            function refreshAuthors(explicitUrl) {
                if (!listing) return;
                var seq = ++refreshSeq;
                listing.classList.add('opacity-50');
                fetch(listingUrl(explicitUrl), {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' }
                }).then(function (response) {
                    if (!response.ok) throw new Error('Unable to load authors.');
                    return response.text();
                }).then(function (html) {
                    if (seq !== refreshSeq) return;
                    listing.innerHTML = html;
                    listing.classList.remove('opacity-50');
                }).catch(function (err) {
                    if (seq !== refreshSeq) return;
                    listing.classList.remove('opacity-50');
                    if (typeof toastr !== 'undefined') toastr.error(err.message || 'Unable to load authors.');
                });
            }

            document.addEventListener('click', function (event) {
                var addBtn = event.target.closest('#w3auListing .w3au-add');
                if (addBtn) {
                    activeRow = null;
                    fillEdit(null);
                    if (editDrawer) editDrawer.show();
                    return;
                }
                var viewBtn = event.target.closest('#w3auListing .w3au-view');
                var editBtn = event.target.closest('#w3auListing .w3au-edit');
                var row = event.target.closest('#w3auListing tr');
                if (viewBtn && row) {
                    activeRow = row;
                    fillView(row);
                    if (viewDrawer) viewDrawer.show();
                    return;
                }
                if (editBtn && row) {
                    activeRow = row;
                    fillEdit(row);
                    if (editDrawer) editDrawer.show();
                    return;
                }
                var pageLink = event.target.closest('#w3auListing .pagination a');
                if (pageLink) {
                    event.preventDefault();
                    if (pageLink.getAttribute('href')) refreshAuthors(pageLink.getAttribute('href'));
                    return;
                }
                var deleteLink = event.target.closest('#w3auListing .w3au-delete');
                if (!deleteLink) return;
                event.preventDefault();
                if (typeof Swal === 'undefined') {
                    if (typeof toastr !== 'undefined') toastr.error('Unable to confirm deletion.');
                    return;
                }
                Swal.fire({
                    title: 'Are you sure to delete?',
                    text: deleteLink.getAttribute('data-alert_text') || '',
                    type: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Yes, delete it!'
                }).then(function (result) {
                    if (!result.value) return;
                    fetch(deleteLink.getAttribute('href'), {
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                    }).then(function (response) {
                        return response.text().then(function (raw) {
                            var data = {};
                            try { data = raw ? JSON.parse(raw) : {}; } catch (parseErr) { data = {}; }
                            return { ok: response.ok, data: data };
                        });
                    }).then(function (result) {
                        if (!result.ok || !result.data.success) {
                            if (typeof toastr !== 'undefined') toastr.error((result.data && result.data.message) || 'This author cannot be deleted.');
                            return;
                        }
                        if (typeof toastr !== 'undefined') toastr.success(result.data.message || 'Author removed.');
                        replaceAuthorStats(result.data.stats_html);
                        refreshAuthors();
                    }).catch(function () {
                        if (typeof toastr !== 'undefined') toastr.error('This author cannot be deleted.');
                    });
                });
            });

            document.getElementById('w3auViewEdit').addEventListener('click', function () {
                if (viewDrawer) viewDrawer.hide();
                fillEdit(activeRow);
                if (editDrawer) editDrawer.show();
            });

            document.getElementById('w3auBio').addEventListener('input', function () {
                document.getElementById('w3auBioCount').textContent = this.value.length + ' / 500';
            });

            var avatarInput = document.getElementById('w3auAvatar');
            if (avatarInput) {
                avatarInput.addEventListener('change', function () {
                    var file = this.files && this.files[0];
                    var preview = document.getElementById('w3auAvatarPreview');
                    if (!file || !preview) return;
                    var reader = new FileReader();
                    reader.onload = function () { preview.innerHTML = '<img alt="" src="' + reader.result + '">'; };
                    reader.readAsDataURL(file);
                });
            }

            document.addEventListener('change', function (event) {
                if (!event.target || event.target.id !== 'w3auSelectAll') return;
                var checked = event.target.checked;
                document.querySelectorAll('#w3auListing .w3au-row-check').forEach(function (box) { box.checked = checked; });
            });

            if (filterForm) {
                filterForm.addEventListener('submit', function (event) {
                    event.preventDefault();
                    refreshAuthors();
                });
                var searchInput = document.getElementById('w3auSearch');
                if (searchInput) {
                    searchInput.addEventListener('input', function () {
                        clearTimeout(searchTimer);
                        searchTimer = setTimeout(function () { refreshAuthors(); }, 300);
                    });
                }
                jQuery(filterForm).on('change changed.bs.select', 'select', function () {
                    clearTimeout(filterTimer);
                    filterTimer = setTimeout(function () { refreshAuthors(); }, 40);
                });
                var resetBtn = document.getElementById('w3auReset');
                if (resetBtn) {
                    resetBtn.addEventListener('click', function () {
                        if (searchInput) searchInput.value = '';
                        filterForm.querySelectorAll('select').forEach(function (el) {
                            el.value = el.name === 'sort' ? 'newest' : '';
                        });
                        if (jQuery.fn.selectpicker) jQuery(filterForm).find('select').selectpicker('refresh');
                        refreshAuthors(filterForm.action);
                    });
                }
            }

            if (authorForm) {
                authorForm.addEventListener('click', function (event) {
                    var toggle = event.target.closest('.w3au-show-pass');
                    if (!toggle || !authorForm.contains(toggle)) return;
                    var group = toggle.closest('.input-group');
                    var input = group ? group.querySelector('input') : null;
                    if (!input) return;
                    toggle.classList.toggle('active');
                    input.type = input.type === 'password' ? 'text' : 'password';
                });
                authorForm.addEventListener('submit', function (event) {
                    event.preventDefault();
                    if (authorSaving) return;
                    authorForm.querySelectorAll('.w3av-drawer-select').forEach(function (el) {
                        if (window.jQuery && jQuery.fn.selectpicker && jQuery(el).data('selectpicker')) {
                            var val = jQuery(el).selectpicker('val');
                            if (Array.isArray(val)) val = val.length ? val[0] : '';
                            if (val !== null && val !== undefined) el.value = val;
                        }
                    });
                    clearAuthorErrors();
                    setAuthorSaving(true);
                    fetch(authorForm.action, {
                        method: 'POST',
                        body: new FormData(authorForm),
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                    }).then(function (response) {
                        return response.text().then(function (raw) {
                            var data = {};
                            try { data = raw ? JSON.parse(raw) : {}; } catch (parseErr) { data = {}; }
                            return { ok: response.ok, status: response.status, data: data };
                        });
                    }).then(function (result) {
                        setAuthorSaving(false);
                        if (result.status === 422 && result.data && result.data.errors) {
                            showAuthorErrors(result.data.errors);
                            if (result.data.message && typeof toastr !== 'undefined') toastr.error(result.data.message);
                            return;
                        }
                        if (!result.ok || !result.data.success) {
                            if (typeof toastr !== 'undefined') toastr.error((result.data && result.data.message) || 'Unable to save this author.');
                            return;
                        }
                        if (typeof toastr !== 'undefined') toastr.success(result.data.message || 'Author saved successfully.');
                        replaceAuthorStats(result.data.stats_html);
                        if (editDrawer) editDrawer.hide();
                        refreshAuthors();
                    }).catch(function () {
                        setAuthorSaving(false);
                        if (typeof toastr !== 'undefined') toastr.error('Unable to save this author.');
                    });
                });
            }
        })();
    }

function initW3appsAuthorVerification() {
    if (!jQuery('#w3avSelectAll').length) { return; }
        (function () {
            var activeRow = null;
            var viewEl = document.getElementById('w3avViewDrawer');
            var editEl = document.getElementById('w3avEditDrawer');
            var viewDrawer = viewEl ? new bootstrap.Offcanvas(viewEl) : null;
            var editDrawer = editEl ? new bootstrap.Offcanvas(editEl) : null;

            function rowData(row) {
                return {
                    name: row.getAttribute('data-name') || '',
                    email: row.getAttribute('data-email') || '',
                    company: row.getAttribute('data-company') || '',
                    type: row.getAttribute('data-type') || 'Individual',
                    verification: row.getAttribute('data-verification') || 'Pending',
                    status: row.getAttribute('data-status') || 'Active',
                    initials: row.getAttribute('data-initials') || '',
                    color: row.getAttribute('data-color') || '#3b82f6',
                    website: row.getAttribute('data-website') || '',
                    bio: row.getAttribute('data-bio') || ''
                };
            }

            function normEnum(value, fallback) {
                return String(value || fallback).toLowerCase();
            }

            function authorTypeLabel(value) {
                var key = normEnum(value, 'individual');
                var labels = { individual: 'Individual', company: 'Company', w3cms: 'W3CMS' };
                return labels[key] || value;
            }

            function verificationHtml(value) {
                var v = normEnum(value, 'pending');
                if (v === 'verified') return '<span class="w3av-ver w3av-ver--ok"><i class="fa-solid fa-circle-check"></i> Verified</span>';
                if (v === 'rejected') return '<span class="w3av-ver w3av-ver--no"><i class="fa-solid fa-circle-xmark"></i> Rejected</span>';
                return '<span class="w3av-ver w3av-ver--wait"><i class="icon-clock"></i> Pending</span>';
            }

            function statusHtml(value) {
                return normEnum(value, 'active') === 'inactive'
                    ? '<span class="badge bg-danger-subtle text-danger">Inactive</span>'
                    : '<span class="badge bg-success-subtle text-success">Active</span>';
            }

            function typeHtml(value) {
                var kind = normEnum(value, 'individual');
                if (kind !== 'company' && kind !== 'w3cms') kind = 'individual';
                return '<span class="badge w3av-type w3av-type--' + kind + '">' + authorTypeLabel(value) + '</span>';
            }

            function actionsHtml(verification) {
                var view = '<button type="button" class="btn btn-warning shadow btn-xs sharp me-1 w3av-view" title="View"><i class="icon-eye"></i></button>';
                var v = normEnum(verification, 'pending');
                if (v === 'pending') {
                    return view + '<button type="button" class="btn btn-success shadow btn-xs sharp me-1 w3av-approve" title="Approve"><i class="fa-solid fa-check"></i></button><button type="button" class="btn btn-danger shadow btn-xs sharp w3av-reject" title="Reject"><i class="fa-solid fa-xmark"></i></button>';
                }
                if (v === 'rejected') {
                    return view + '<button type="button" class="btn btn-info shadow btn-xs sharp w3av-recheck" title="Request again"><i class="fa-solid fa-rotate-right"></i></button>';
                }
                return view + '<button type="button" class="btn btn-primary shadow btn-xs sharp w3av-edit" title="Edit"><i class="icon-pencil"></i></button>';
            }

            function paint(row) {
                var data = rowData(row);
                var cells = row.children;
                cells[2].innerHTML = '<div class="w3av-person"><span class="w3av-avatar" style="background:' + data.color + '">' + data.initials + '</span><div><div class="fw-semibold">' + data.name + '</div><div class="small text-muted">' + data.email + '</div></div></div>';
                cells[3].textContent = data.company;
                cells[4].innerHTML = typeHtml(data.type);
                cells[5].innerHTML = verificationHtml(data.verification);
                cells[6].innerHTML = statusHtml(data.status);
                cells[7].innerHTML = actionsHtml(data.verification);
            }

            function setSelect(id, value) {
                var el = document.getElementById(id);
                if (!el) return;
                el.value = value;
                if (window.jQuery) jQuery(el).selectpicker('refresh');
            }

            function fillView(row) {
                var data = rowData(row);
                var avatar = document.getElementById('w3avViewAvatar');
                avatar.textContent = data.initials;
                avatar.style.background = data.color;
                document.getElementById('w3avViewTitle').textContent = data.name;
                document.getElementById('w3avViewEmail').textContent = data.email;
                document.getElementById('w3avViewCompany').textContent = data.company || '—';
                document.getElementById('w3avViewType').textContent = authorTypeLabel(data.type);
                var verLabels = { pending: 'Pending', verified: 'Verified', rejected: 'Rejected' };
                document.getElementById('w3avViewVerification').textContent = verLabels[normEnum(data.verification, 'pending')] || data.verification;
                document.getElementById('w3avViewStatus').textContent = normEnum(data.status, 'active') === 'inactive' ? 'Inactive' : 'Active';
                document.getElementById('w3avViewWebsite').textContent = data.website || '—';
                document.getElementById('w3avViewBio').textContent = data.bio || '—';
            }

            function fillEdit(row) {
                var data = rowData(row);
                document.getElementById('w3avName').value = data.name;
                document.getElementById('w3avEmail').value = data.email;
                document.getElementById('w3avWebsite').value = data.website;
                document.getElementById('w3avCompany').value = data.company;
                document.getElementById('w3avBio').value = data.bio;
                document.getElementById('w3avBioCount').textContent = data.bio.length + ' / 500';
                var preview = document.getElementById('w3avAvatarPreview');
                preview.innerHTML = '<i class="fa-solid fa-user"></i>';
                document.getElementById('w3avAvatar').value = '';
                setSelect('w3avType', data.type);
                setSelect('w3avAccount', data.status);
                setSelect('w3avVerification', data.verification);
            }

            function confirmAction(title, text, color, confirmText) {
                if (!window.Swal) return Promise.resolve(true);
                return Swal.fire({
                    title: title,
                    text: text,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: confirmText,
                    cancelButtonText: 'Cancel',
                    confirmButtonColor: color,
                    cancelButtonColor: '#94a3b8',
                    reverseButtons: true
                }).then(function (result) { return !!result.isConfirmed; });
            }

            function applyState(row, verification, status) {
                if (verification) row.setAttribute('data-verification', verification);
                if (status) row.setAttribute('data-status', status);
                paint(row);
            }

            document.addEventListener('click', function (event) {
                var viewBtn = event.target.closest('.w3av-view');
                var editBtn = event.target.closest('.w3av-edit');
                var approveBtn = event.target.closest('.w3av-approve');
                var rejectBtn = event.target.closest('.w3av-reject');
                var recheckBtn = event.target.closest('.w3av-recheck');
                var row = event.target.closest('tr');
                if (!row) return;
                if (viewBtn) {
                    activeRow = row;
                    fillView(row);
                    viewDrawer.show();
                } else if (editBtn) {
                    activeRow = row;
                    fillEdit(row);
                    editDrawer.show();
                } else if (approveBtn) {
                    confirmAction('Approve this author?', 'This will mark ' + (row.getAttribute('data-name') || 'this author') + ' as verified.', '#22c55e', 'Approve').then(function (ok) {
                        if (ok) applyState(row, 'verified', 'active');
                    });
                } else if (rejectBtn) {
                    confirmAction('Reject this author?', 'This will mark ' + (row.getAttribute('data-name') || 'this author') + ' as rejected.', '#ef4444', 'Reject').then(function (ok) {
                        if (ok) applyState(row, 'rejected', 'inactive');
                    });
                } else if (recheckBtn) {
                    applyState(row, 'pending', 'active');
                }
            });

            document.getElementById('w3avViewEdit').addEventListener('click', function () {
                if (!activeRow) return;
                fillEdit(activeRow);
                viewDrawer.hide();
                editDrawer.show();
            });

            document.getElementById('w3avAvatar').addEventListener('change', function () {
                var file = this.files && this.files[0];
                var preview = document.getElementById('w3avAvatarPreview');
                if (!file) {
                    preview.innerHTML = '<i class="fa-solid fa-user"></i>';
                    return;
                }
                var reader = new FileReader();
                reader.onload = function () {
                    preview.innerHTML = '<img alt="" src="' + reader.result + '">';
                };
                reader.readAsDataURL(file);
            });

            document.getElementById('w3avBio').addEventListener('input', function () {
                document.getElementById('w3avBioCount').textContent = this.value.length + ' / 500';
            });

            document.getElementById('w3avSave').addEventListener('click', function () {
                if (!activeRow) return;
                var name = document.getElementById('w3avName').value.trim();
                var email = document.getElementById('w3avEmail').value.trim();
                if (!name || !email) return;
                activeRow.setAttribute('data-name', name);
                activeRow.setAttribute('data-email', email);
                activeRow.setAttribute('data-website', document.getElementById('w3avWebsite').value.trim());
                activeRow.setAttribute('data-company', document.getElementById('w3avCompany').value.trim());
                activeRow.setAttribute('data-bio', document.getElementById('w3avBio').value.trim());
                activeRow.setAttribute('data-type', document.getElementById('w3avType').value);
                activeRow.setAttribute('data-status', document.getElementById('w3avAccount').value);
                activeRow.setAttribute('data-verification', document.getElementById('w3avVerification').value);
                var parts = name.split(/\s+/).filter(Boolean);
                activeRow.setAttribute('data-initials', ((parts[0] || '').charAt(0) + (parts[1] || '').charAt(0)).toUpperCase());
                paint(activeRow);
                editDrawer.hide();
            });

            document.getElementById('w3avSelectAll').addEventListener('change', function () {
                document.querySelectorAll('.w3av-row-check').forEach(function (box) { box.checked = this.checked; }, this);
            });

            document.getElementById('w3avApply').addEventListener('click', function () {
                var action = document.getElementById('w3avBulk').value;
                var rows = Array.prototype.filter.call(document.querySelectorAll('.w3av-row-check'), function (box) { return box.checked; }).map(function (box) { return box.closest('tr'); });
                if (!action || !rows.length) {
                    if (window.Swal) Swal.fire({ icon: 'info', title: 'Select authors', text: 'Choose a bulk action and at least one author.', confirmButtonColor: '#0176D3' });
                    return;
                }
                function run() {
                    rows.forEach(function (row) {
                        if (action === 'approve') applyState(row, 'Verified', 'Active');
                        else if (action === 'reject') applyState(row, 'Rejected', 'Inactive');
                        else if (action === 'pending') applyState(row, 'Pending', row.getAttribute('data-status'));
                        else if (action === 'active') applyState(row, null, 'Active');
                        else if (action === 'inactive') applyState(row, null, 'Inactive');
                    });
                }
                if (action === 'approve' || action === 'reject') {
                    confirmAction(
                        action === 'approve' ? 'Approve selected authors?' : 'Reject selected authors?',
                        rows.length + ' author' + (rows.length === 1 ? '' : 's') + ' will be updated.',
                        action === 'approve' ? '#22c55e' : '#ef4444',
                        action === 'approve' ? 'Approve' : 'Reject'
                    ).then(function (ok) { if (ok) run(); });
                    return;
                }
                run();
            });
        })();
    }

function initW3appsCategories() {
    if (!jQuery('#w3catTreeBody').length) { return; }
        (function ($) {
            'use strict';
            var drawerEl = document.getElementById('w3appsCategoryDrawer');
            var titleText = document.getElementById('w3appsCategoryDrawerTitleText');
            var subText = document.getElementById('w3appsCategoryDrawerSubText');
            var descField = document.getElementById('w3catDescription');
            var descCount = document.getElementById('w3catDescCount');
            if (!drawerEl) return;

            function initCategoryDrawerSelects() {
                $(drawerEl).find('.w3cat-drawer-select').each(function () {
                    var $sel = $(this);
                    if ($sel.data('selectpicker')) {
                        $sel.selectpicker('refresh');
                    } else {
                        $sel.selectpicker();
                    }
                });
            }

            $(drawerEl).on('shown.bs.offcanvas', initCategoryDrawerSelects);

            if (descField && descCount) {
                descField.addEventListener('input', function () {
                    descCount.textContent = descField.value.length + ' / 500';
                });
            }

            var iconBtn = document.getElementById('w3catIconChooseBtn');
            var iconFile = document.getElementById('w3catIconFile');
            if (iconBtn && iconFile) {
                iconBtn.addEventListener('click', function () { iconFile.click(); });
            }

            var form = document.getElementById('w3catDrawerForm');
            var saveBtn = document.getElementById('w3catSaveBtn');
            var saveBtnLabel = saveBtn ? saveBtn.textContent : 'Save Category';
            var categorySaving = false;
            function setCategoryFormMode(categoryId) {
                if (!form) return;
                var storeAction = form.getAttribute('data-store-action') || form.action;
                var updateTpl = form.getAttribute('data-update-action') || '';
                var methodInput = form.querySelector('input[name="_method"]');
                if (methodInput) methodInput.remove();
                form.action = (categoryId && updateTpl) ? updateTpl.replace('__ID__', categoryId) : storeAction;
            }
            function clearCategoryErrors() {
                if (!form) return;
                form.querySelectorAll('.w3cat-field-error').forEach(function (el) { el.textContent = ''; });
                form.querySelectorAll('.is-invalid').forEach(function (el) { el.classList.remove('is-invalid'); });
            }
            function showCategoryErrors(errors) {
                if (!form || !errors) return;
                Object.keys(errors).forEach(function (name) {
                    var messages = errors[name];
                    var message = Array.isArray(messages) ? messages[0] : messages;
                    var box = form.querySelector('[data-field="' + name + '"]');
                    if (box) box.textContent = message || '';
                    var input = form.querySelector('[name="' + name + '"]');
                    if (input) input.classList.add('is-invalid');
                });
            }
            function setCategorySaving(on) {
                categorySaving = on;
                if (!saveBtn) return;
                saveBtn.disabled = on;
                saveBtn.textContent = on ? 'Saving...' : saveBtnLabel;
            }
            function replaceParentOptions(html) {
                var parent = document.getElementById('w3catParentId');
                if (!parent || !html) return;
                parent.innerHTML = html;
                if (window.jQuery && jQuery.fn.selectpicker) {
                    jQuery(parent).selectpicker('refresh');
                }
            }
            window.w3catReplaceParentOptions = replaceParentOptions;

            function setSelectField(id, value) {
                var el = document.getElementById(id);
                if (!el) return;
                var wanted = value == null ? '' : String(value);
                Array.prototype.forEach.call(el.options, function (opt) {
                    opt.selected = String(opt.value) === wanted;
                });
                el.value = wanted;
                if (window.jQuery && jQuery.fn.selectpicker && jQuery(el).data('selectpicker')) {
                    jQuery(el).selectpicker('val', wanted);
                }
            }

            function fillCategoryForm(btn) {
                clearCategoryErrors();
                if (iconFile) iconFile.value = '';
                var isEdit = btn && btn.classList.contains('w3cat-edit');
                setCategoryFormMode(isEdit ? btn.getAttribute('data-category-id') : null);
                if (titleText) {
                    titleText.textContent = isEdit ? 'Edit Category' : 'Add Category';
                }
                if (subText) {
                    subText.textContent = isEdit
                        ? 'Update category details used across the W3Apps marketplace.'
                        : 'Create a new category for organizing W3Apps in the marketplace.';
                }
                var codeWrap = document.getElementById('w3catCodeWrap');
                var codeInput = document.getElementById('w3catCode');
                var sortWrap = document.getElementById('w3catSortWrap');
                if (!isEdit) {
                    setSelectField('w3catParentId', '');
                    if (codeWrap) codeWrap.classList.add('d-none');
                    if (codeInput) codeInput.value = '';
                    if (sortWrap) {
                        sortWrap.classList.remove('col-md-6');
                        sortWrap.classList.add('col-md-12');
                    }
                    document.getElementById('w3catSortOrder').value = '0';
                    document.getElementById('w3catTitle').value = '';
                    document.getElementById('w3catSlug').value = '';
                    setSelectField('w3catScope', 'ALL');
                    if (descField) descField.value = '';
                    setSelectField('w3catStatus', 'active');
                } else {
                    setSelectField('w3catParentId', btn.getAttribute('data-parent-id') || '');
                    if (codeWrap) codeWrap.classList.remove('d-none');
                    if (codeInput) codeInput.value = btn.getAttribute('data-code') || '';
                    if (sortWrap) {
                        sortWrap.classList.remove('col-md-12');
                        sortWrap.classList.add('col-md-6');
                    }
                    document.getElementById('w3catSortOrder').value = btn.getAttribute('data-sort-order') || '0';
                    document.getElementById('w3catTitle').value = btn.getAttribute('data-title') || '';
                    document.getElementById('w3catSlug').value = btn.getAttribute('data-slug') || '';
                    setSelectField('w3catScope', btn.getAttribute('data-scope') || 'ALL');
                    if (descField) descField.value = btn.getAttribute('data-description') || '';
                    setSelectField('w3catStatus', btn.getAttribute('data-status') || 'active');
                }
                if (descField && descCount) {
                    descCount.textContent = (descField.value || '').length + ' / 500';
                }
            }

            document.addEventListener('click', function (event) {
                var addBtn = event.target.closest('.w3cat-add');
                if (addBtn) fillCategoryForm(null);
                var editBtn = event.target.closest('#w3catListing .w3cat-edit');
                if (editBtn) fillCategoryForm(editBtn);
            });

            if (form) {
                form.addEventListener('submit', function (event) {
                    event.preventDefault();
                    if (categorySaving) return;
                    form.querySelectorAll('.w3cat-drawer-select').forEach(function (el) {
                        if (window.jQuery && jQuery.fn.selectpicker && jQuery(el).data('selectpicker')) {
                            var val = jQuery(el).selectpicker('val');
                            if (Array.isArray(val)) val = val.length ? val[0] : '';
                            if (val !== null && val !== undefined) el.value = val;
                        }
                    });
                    clearCategoryErrors();
                    setCategorySaving(true);
                    fetch(form.action, {
                        method: 'POST',
                        body: new FormData(form),
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        }
                    }).then(function (response) {
                        return response.text().then(function (raw) {
                            var data = {};
                            try { data = raw ? JSON.parse(raw) : {}; } catch (parseErr) { data = {}; }
                            return { ok: response.ok, status: response.status, data: data };
                        });
                    }).then(function (result) {
                        setCategorySaving(false);
                        if (result.status === 422 && result.data && result.data.errors) {
                            showCategoryErrors(result.data.errors);
                            if (result.data.message && typeof toastr !== 'undefined') toastr.error(result.data.message);
                            return;
                        }
                        if (!result.ok || !result.data.success) {
                            var failMessage = (result.data && result.data.message) ? result.data.message : 'Unable to save this category.';
                            if (typeof toastr !== 'undefined') toastr.error(failMessage);
                            return;
                        }
                        if (typeof toastr !== 'undefined') toastr.success(result.data.message || 'Category saved.');
                        replaceParentOptions(result.data.parents_html);
                        if (typeof bootstrap !== 'undefined') {
                            var drawer = bootstrap.Offcanvas.getInstance(drawerEl);
                            if (drawer) drawer.hide();
                        }
                        if (typeof window.w3catRefreshListing === 'function') window.w3catRefreshListing();
                    }).catch(function () {
                        setCategorySaving(false);
                        if (typeof toastr !== 'undefined') toastr.error('Unable to save this category.');
                    });
                });
            }
        })(jQuery);

        (function () {
            'use strict';
            var listing = document.getElementById('w3catListing');
            var filterForm = document.getElementById('w3catFilterForm');
            if (!listing || !filterForm) return;
            var refreshSeq = 0;
            var searchTimer = null;
            var filterTimer = null;

            function treeBody() {
                return document.getElementById('w3catTreeBody');
            }

            function rowDepth(tr) {
                return Number(tr.getAttribute('data-depth') || 0);
            }

            function isLastSiblingAtDepth(rows, index, depth) {
                var j;
                for (j = index + 1; j < rows.length; j++) {
                    var d = rowDepth(rows[j]);
                    if (d < depth) {
                        return true;
                    }
                    if (d === depth) {
                        return false;
                    }
                }
                return true;
            }

            function renderTreeGuides() {
                var body = treeBody();
                if (!body) return;
                var rows = Array.prototype.slice.call(body.querySelectorAll('tr.w3cat-tree-row'));
                var ancestorStack = [];

                rows.forEach(function (row, index) {
                    var depth = rowDepth(row);
                    var inner = row.querySelector('.w3cat-tree-title-inner');

                    if (depth === 0) {
                        ancestorStack.length = 0;
                        return;
                    }
                    if (!inner) {
                        return;
                    }

                    while (ancestorStack.length && ancestorStack[ancestorStack.length - 1].depth >= depth) {
                        ancestorStack.pop();
                    }

                    var isLast = isLastSiblingAtDepth(rows, index, depth);

                    var glyphsEl = inner.querySelector('.w3cat-tree-glyphs');
                    if (!glyphsEl) {
                        glyphsEl = document.createElement('span');
                        glyphsEl.className = 'w3cat-tree-glyphs';
                        glyphsEl.setAttribute('aria-hidden', 'true');
                        inner.insertBefore(glyphsEl, inner.firstChild);
                    }
                    glyphsEl.innerHTML = '';

                    ancestorStack.forEach(function (ancestor) {
                        var lane = document.createElement('span');
                        lane.className = 'w3cat-tree-glyph' + (ancestor.isLast ? ' w3cat-tree-glyph--blank' : ' w3cat-tree-glyph--v');
                        glyphsEl.appendChild(lane);
                    });

                    var join = document.createElement('span');
                    join.className = 'w3cat-tree-glyph w3cat-tree-glyph--' + (isLast ? 'corner' : 'tee');
                    glyphsEl.appendChild(join);

                    if (!inner.querySelector('[data-tree-toggle]')) {
                        var folder = inner.querySelector('.icon-folder');
                        var spacer = inner.querySelector('.w3cat-tree-toggle-spacer');
                        if (!spacer && folder) {
                            spacer = document.createElement('span');
                            spacer.className = 'w3cat-tree-toggle-spacer';
                            spacer.setAttribute('aria-hidden', 'true');
                            inner.insertBefore(spacer, folder);
                        }
                    }

                    ancestorStack.push({ depth: depth, isLast: isLast });
                });
            }

            renderTreeGuides();

            function setToggleIcon(btn, open) {
                var icon = btn.querySelector('i');
                if (icon) {
                    icon.className = open ? 'icon-arrow-down' : 'icon-arrow-right';
                }
            }

            function directChildren(parentId) {
                var body = treeBody();
                if (!body) return [];
                return body.querySelectorAll('tr[data-parent-id="' + parentId + '"]');
            }

            function setBranchVisible(parentId, visible) {
                directChildren(parentId).forEach(function (row) {
                    row.classList.toggle('d-none', !visible);
                    var nestedId = row.getAttribute('data-cat-id');
                    if (!visible && nestedId) {
                        var nestedToggle = row.querySelector('[data-tree-toggle]');
                        if (nestedToggle) {
                            nestedToggle.setAttribute('aria-expanded', 'false');
                            setToggleIcon(nestedToggle, false);
                            row.setAttribute('data-tree-expanded', 'false');
                        }
                        setBranchVisible(nestedId, false);
                    }
                });
            }

            document.addEventListener('click', function (event) {
                var btn = event.target.closest('#w3catListing [data-tree-toggle]');
                if (!btn) return;
                var row = btn.closest('tr');
                var parentId = row && row.getAttribute('data-cat-id');
                if (!parentId) return;
                var open = btn.getAttribute('aria-expanded') !== 'true';
                btn.setAttribute('aria-expanded', open ? 'true' : 'false');
                row.setAttribute('data-tree-expanded', open ? 'true' : 'false');
                setToggleIcon(btn, open);
                setBranchVisible(parentId, open);
            });

            function listingUrl(explicit) {
                if (explicit) return explicit;
                var params = new URLSearchParams(new FormData(filterForm));
                var query = params.toString();
                return filterForm.action + (query ? '?' + query : '');
            }

            function runRefresh(explicitUrl) {
                var seq = ++refreshSeq;
                var url = listingUrl(explicitUrl);
                listing.classList.add('opacity-50');
                fetch(url, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'text/html'
                    }
                }).then(function (response) {
                    if (!response.ok) throw new Error('Unable to load categories.');
                    return response.text();
                }).then(function (html) {
                    if (seq !== refreshSeq) return;
                    listing.innerHTML = html;
                    listing.classList.remove('opacity-50');
                    renderTreeGuides();
                }).catch(function (err) {
                    if (seq !== refreshSeq) return;
                    listing.classList.remove('opacity-50');
                    if (typeof toastr !== 'undefined') toastr.error(err.message || 'Unable to load categories.');
                });
            }

            window.w3catRefreshListing = function () { runRefresh(); };

            filterForm.addEventListener('submit', function (event) {
                event.preventDefault();
                runRefresh();
            });

            var searchInput = document.getElementById('w3catSearch');
            if (searchInput) {
                searchInput.addEventListener('input', function () {
                    clearTimeout(searchTimer);
                    searchTimer = setTimeout(function () { runRefresh(); }, 300);
                });
            }

            jQuery(filterForm).on('change changed.bs.select', 'select', function () {
                clearTimeout(filterTimer);
                filterTimer = setTimeout(function () { runRefresh(); }, 40);
            });

            var resetBtn = document.getElementById('w3catReset');
            if (resetBtn) {
                resetBtn.addEventListener('click', function () {
                    filterForm.reset();
                    if (jQuery.fn.selectpicker) {
                        jQuery(filterForm).find('select').selectpicker('refresh');
                    }
                    runRefresh(filterForm.action);
                });
            }

            document.addEventListener('click', function (event) {
                var pageLink = event.target.closest('#w3catListing .pagination a');
                if (pageLink) {
                    event.preventDefault();
                    if (pageLink.getAttribute('href')) runRefresh(pageLink.getAttribute('href'));
                    return;
                }
                var deleteLink = event.target.closest('#w3catListing .w3cat-delete');
                if (!deleteLink) return;
                event.preventDefault();
                if (typeof Swal === 'undefined') {
                    if (typeof toastr !== 'undefined') toastr.error('Unable to confirm deletion.');
                    return;
                }
                Swal.fire({
                    title: 'Are you sure to delete?',
                    text: deleteLink.getAttribute('data-alert_text') || '',
                    type: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Yes, delete it!'
                }).then(function (result) {
                    if (!result.value) return;
                    fetch(deleteLink.getAttribute('href'), {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        }
                    }).then(function (response) {
                        return response.text().then(function (raw) {
                            var data = {};
                            try { data = raw ? JSON.parse(raw) : {}; } catch (parseErr) { data = {}; }
                            return { ok: response.ok, data: data };
                        });
                    }).then(function (result) {
                        if (!result.ok || !result.data.success) {
                            if (typeof toastr !== 'undefined') toastr.error((result.data && result.data.message) || 'This category cannot be deleted.');
                            return;
                        }
                        if (typeof toastr !== 'undefined') toastr.success(result.data.message || 'Category deleted.');
                        if (typeof window.w3catReplaceParentOptions === 'function') window.w3catReplaceParentOptions(result.data.parents_html);
                        runRefresh();
                    }).catch(function () {
                        if (typeof toastr !== 'undefined') toastr.error('This category cannot be deleted.');
                    });
                });
            });
        })();
    }

function initW3appsThemePresets() {
    if (!jQuery('#w3tpDrawer').length) { return; }
        (function () {
            'use strict';
            var drawerEl = document.getElementById('w3tpDrawer');
            if (!drawerEl || typeof bootstrap === 'undefined') return;

            var titleText = document.getElementById('w3tpDrawerTitleText');
            var subText = document.getElementById('w3tpDrawerSubText');
            var heroIco = drawerEl.querySelector('.w3tp-drawer-hero-ico i');
            var fields = {
                w3app: document.getElementById('w3tpW3app'),
                title: document.getElementById('w3tpTitle'),
                sort: document.getElementById('w3tpSortOrder'),
                status: document.getElementById('w3tpStatus'),
                demo: document.getElementById('w3tpDemo')
            };
            var previewFile = document.getElementById('w3tpPreviewFile');
            var xmlFile = document.getElementById('w3tpXmlFile');
            var previewDrop = document.getElementById('w3tpPreviewDrop');
            var xmlDrop = document.getElementById('w3tpXmlDrop');
          var activeRow = null;

            function setSelectValue(el, value) {
                if (!el) return;
                el.value = value || '';
                if (window.jQuery && jQuery.fn.selectpicker) {
                    jQuery(el).selectpicker('val', value || '');
                    jQuery(el).selectpicker('refresh');
                }
            }

            function refreshDrawerSelects() {
                if (window.jQuery && jQuery.fn.selectpicker) {
                    jQuery(drawerEl).find('.w3tp-drawer-select').selectpicker('refresh');
                }
            }

            function resetFiles() {
                if (previewFile) previewFile.value = '';
                if (xmlFile) xmlFile.value = '';
                var previewName = document.getElementById('w3tpPreviewName');
                var xmlName = document.getElementById('w3tpXmlName');
                if (previewName) previewName.classList.add('d-none');
                if (xmlName) xmlName.classList.add('d-none');
            }

            function configureForm(presetId) {
                var form = document.getElementById('w3tpDrawerForm');
                if (!form) return;
                var storeAction = form.getAttribute('data-store-action') || form.action;
                var updateTpl = form.getAttribute('data-update-action') || '';
                var methodInput = form.querySelector('input[name="_method"]');
                var w3appField = fields.w3app;
                if (presetId && updateTpl) {
                    form.action = updateTpl.replace('__ID__', presetId);
                    if (!methodInput) {
                        methodInput = document.createElement('input');
                        methodInput.type = 'hidden';
                        methodInput.name = '_method';
                        form.appendChild(methodInput);
                    }
                    methodInput.value = 'PUT';
                    if (w3appField) w3appField.disabled = true;
                } else {
                    form.action = storeAction;
                    if (methodInput) methodInput.remove();
                    if (w3appField) w3appField.disabled = false;
                }
            }

            function openAdd() {
                activeRow = null;
                configureForm(null);
                titleText.textContent = 'Add Theme Preset';
                subText.textContent = 'Create a new design preset for an existing Theme.';
                if (heroIco) heroIco.className = 'fa-solid fa-plus';
                fields.w3app.value = '';
                fields.title.value = '';
                fields.sort.value = '1';
                setSelectValue(fields.status, 'active');
                fields.demo.value = '';
                resetFiles();
                refreshDrawerSelects();
            }

            function openEdit(row) {
                activeRow = row;
                configureForm(row.getAttribute('data-preset-id') || '');
                titleText.textContent = 'Edit Theme Preset';
                subText.textContent = 'Update design preset details for this Theme.';
                if (heroIco) heroIco.className = 'icon-pencil';
                setSelectValue(fields.w3app, row.getAttribute('data-w3app-id') || '');
                fields.title.value = row.getAttribute('data-title') || '';
                fields.sort.value = row.getAttribute('data-sort-order') || '1';
                setSelectValue(fields.status, row.getAttribute('data-status') || 'active');
                fields.demo.value = row.getAttribute('data-demo') || '';
                resetFiles();
                refreshDrawerSelects();
            }

            function wireDrop(drop, input, nameEl) {
                if (!drop || !input) return;
                drop.addEventListener('click', function () { input.click(); });
                drop.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); input.click(); }
                });
                input.addEventListener('change', function () {
                    var file = input.files && input.files[0];
                    if (!file || !nameEl) return;
                    nameEl.textContent = file.name;
                    nameEl.classList.remove('d-none');
                });
            }

            wireDrop(previewDrop, previewFile, document.getElementById('w3tpPreviewName'));
            wireDrop(xmlDrop, xmlFile, document.getElementById('w3tpXmlName'));

            document.getElementById('w3tpAdd').addEventListener('click', openAdd);

            document.querySelectorAll('.w3tp-edit').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var row = btn.closest('tr');
                    if (row) openEdit(row);
                });
            });

            drawerEl.addEventListener('shown.bs.offcanvas', function () {
                refreshDrawerSelects();
            });

            var presetForm = document.getElementById('w3tpDrawerForm');
            if (presetForm) {
                presetForm.addEventListener('submit', function () {
                    presetForm.querySelectorAll('.w3tp-drawer-select').forEach(function (el) {
                        if (window.jQuery && jQuery.fn.selectpicker && jQuery(el).data('selectpicker')) {
                            var val = jQuery(el).selectpicker('val');
                            el.value = Array.isArray(val) ? (val[0] || '') : (val || el.value);
                        }
                        if (el.disabled) {
                            el.disabled = false;
                        }
                    });
                });
            }
        })();
    }

function initW3appsAssets() {
    if (!jQuery('#w3appsAssetDrawer').length) { return; }
        (function ($) {
            'use strict';
            $(function () {
                var $drawer = $('#w3appsAssetDrawer');
                function initAssetDrawerSelects() {
                    $drawer.find('.image-select').each(function () {
                        var $sel = $(this);
                        $sel.find('option').each(function () {
                            var $opt = $(this);
                            var thumb = $opt.attr('data-thumbnail');
                            if (thumb) {
                                $opt.attr('data-content', "<span class='w3asset-w3app-opt'><img src='" + thumb + "' alt='' /> " + $opt.text() + "</span>");
                            }
                        });
                        if ($sel.data('selectpicker')) {
                            $sel.selectpicker('refresh');
                        } else {
                            $sel.selectpicker();
                        }
                    });
                    $drawer.find('.w3asset-drawer-select').not('.image-select').each(function () {
                        var $sel = $(this);
                        if ($sel.data('selectpicker')) {
                            $sel.selectpicker('refresh');
                        } else if (!$sel.data('selectpicker')) {
                            $sel.selectpicker();
                        }
                    });
                }
                function initAssetDrawer() {
                    initAssetDrawerSelects();
                }
                $drawer.on('shown.bs.offcanvas', initAssetDrawer);
                if ($drawer.hasClass('show')) {
                    initAssetDrawer();
                }

                var form = document.getElementById('w3assetDrawerForm');
                var titleEl = document.getElementById('w3appsAssetDrawerLabel');

                function setDrawerSelect(name, value) {
                    var el = form ? form.querySelector('[name="' + name + '"]') : null;
                    if (!el) { return; }
                    el.value = value || '';
                    if (window.jQuery && jQuery.fn.selectpicker && jQuery(el).data('selectpicker')) {
                        jQuery(el).selectpicker('val', value || '');
                        jQuery(el).selectpicker('refresh');
                    }
                }

                function resetAssetDrawer() {
                    if (!form) { return; }
                    form.setAttribute('action', form.getAttribute('data-store-action') || form.getAttribute('action'));
                    if (form.querySelector('[name="title"]')) { form.querySelector('[name="title"]').value = ''; }
                    if (form.querySelector('[name="detail"]')) { form.querySelector('[name="detail"]').value = ''; }
                    setDrawerSelect('w3app_id', '');
                    setDrawerSelect('w3app_version_id', '');
                    setDrawerSelect('type', 'other');
                    if (titleEl) { titleEl.textContent = 'Upload Asset'; }
                }

                function openAssetEdit(btn) {
                    if (!form) { return; }
                    var id = btn.getAttribute('data-asset-id') || '';
                    var update = form.getAttribute('data-update-action') || '';
                    form.setAttribute('action', update.replace('__ID__', id));
                    if (form.querySelector('[name="title"]')) { form.querySelector('[name="title"]').value = btn.getAttribute('data-title') || ''; }
                    if (form.querySelector('[name="detail"]')) { form.querySelector('[name="detail"]').value = btn.getAttribute('data-detail') || ''; }
                    setDrawerSelect('w3app_id', btn.getAttribute('data-w3app-id') || '');
                    setDrawerSelect('w3app_version_id', btn.getAttribute('data-w3app-version-id') || '');
                    setDrawerSelect('type', btn.getAttribute('data-type') || 'other');
                    if (titleEl) { titleEl.textContent = 'Edit Asset'; }
                }

                document.querySelectorAll('.w3asset-edit').forEach(function (btn) {
                    btn.addEventListener('click', function () { openAssetEdit(btn); });
                });
                $drawer.on('hidden.bs.offcanvas', resetAssetDrawer);
            });
        })(jQuery);

        (function () {
            'use strict';
            if (typeof Dropzone === 'undefined') {
                return;
            }
            Dropzone.autoDiscover = false;
            var dropEl = document.getElementById('w3assetAssetDrop');
            if (!dropEl || dropEl.dropzone) {
                return;
            }
            var fileInput = document.getElementById('w3assetFileInput');
            new Dropzone(dropEl, {
                url: '#',
                autoProcessQueue: false,
                maxFiles: 1,
                maxFilesize: 500,
                clickable: true,
                acceptedFiles: '.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.png,.jpg,.jpeg,.gif,.webp,.mp4,.zip',
                dictDefaultMessage: '',
                init: function () {
                    var dz = this;
                    dz.on('addedfile', function (file) {
                        if (dz.files.length > 1) {
                            dz.removeFile(dz.files[0]);
                        }
                        if (fileInput && typeof DataTransfer !== 'undefined') {
                            try {
                                var dt = new DataTransfer();
                                dt.items.add(file);
                                fileInput.files = dt.files;
                            } catch (err) { /* ignore */ }
                        }
                    });
                    dz.on('removedfile', function () {
                        if (fileInput) fileInput.value = '';
                    });
                }
            });
        })();
    }

function initW3appsVersionForm() {
    if (!jQuery('#w3verPkgDrop').length) { return; }
        'use strict';
        (function () {
            var notesCount = document.getElementById('w3verNotesCount');
            var form = document.getElementById('w3verForm');
            function refreshNotesCount() {
                if (!notesCount) { return; }
                var html = '';
                if (typeof CKEDITOR !== 'undefined' && CKEDITOR.instances.fReleaseNotes) {
                    html = CKEDITOR.instances.fReleaseNotes.getData() || '';
                } else {
                    html = jQuery('#fReleaseNotes').val() || '';
                }
                notesCount.textContent = String(appmanagerCkeditorPlainText(html).length);
            }
            if (form) {
                jQuery(form).on('submit', function () {
                    syncAppManagerCkeditor(form);
                });
            }
            if (typeof CKEDITOR !== 'undefined') {
                CKEDITOR.on('instanceReady', function (evt) {
                    if (evt.editor && evt.editor.name === 'fReleaseNotes') {
                        evt.editor.on('change', refreshNotesCount);
                        evt.editor.on('mode', refreshNotesCount);
                        refreshNotesCount();
                    }
                });
            }
            refreshNotesCount();
            var draftBtn = document.getElementById('w3verSaveDraft');
            var saveAction = document.getElementById('vfSaveAction');
            if (draftBtn && saveAction && form) {
                draftBtn.addEventListener('click', function () {
                    saveAction.value = 'draft';
                    if (typeof form.requestSubmit === 'function') {
                        form.requestSubmit();
                    } else {
                        form.submit();
                    }
                });
            }
            if (typeof Dropzone !== 'undefined') {
                Dropzone.autoDiscover = false;
                var dropEl = document.getElementById('w3verPkgDrop');
                var fileInput = document.getElementById('vfPkgFile');
                var listEl = document.getElementById('w3verPkgFileList');
                var tplEl = document.getElementById('w3verPkgDzTpl');
                var existingEl = document.getElementById('w3verExistingPkg');
                if (dropEl && !dropEl.dropzone) {
                    var previewTemplate = tplEl ? tplEl.innerHTML : '';
                    var dz = new Dropzone(dropEl, {
                        url: '#',
                        autoProcessQueue: false,
                        acceptedFiles: '.zip,application/zip,application/x-zip-compressed',
                        maxFiles: 1,
                        maxFilesize: 500,
                        clickable: true,
                        dictDefaultMessage: '',
                        previewsContainer: listEl || dropEl,
                        previewTemplate: previewTemplate || undefined
                    });
                    function syncFile() {
                        if (!fileInput || typeof DataTransfer === 'undefined') { return; }
                        try {
                            var dt = new DataTransfer();
                            if (dz.files.length) { dt.items.add(dz.files[0]); }
                            fileInput.files = dt.files;
                        } catch (err) {
                            if (!dz.files.length) { fileInput.value = ''; }
                        }
                    }
                    function setProgress(file, pct) {
                        var el = file && file.previewElement;
                        if (!el) { return; }
                        el.classList.add('dz-processing');
                        pct = Math.max(0, Math.min(100, Math.round(pct)));
                        var bar = el.querySelector('[data-dz-uploadprogress]');
                        var pctEl = el.querySelector('.w3a-dz-pct');
                        if (bar) { bar.style.width = pct + '%'; }
                        if (pctEl) { pctEl.textContent = pct + '%'; }
                        if (pct >= 100) { el.classList.add('dz-success'); }
                    }
                    dz.on('addedfile', function (file) {
                        while (dz.files.length > 1) {
                            dz.removeFile(dz.files[0]);
                        }
                        if (file.size > 500 * 1024 * 1024) {
                            dz.removeFile(file);
                            if (typeof toastr !== 'undefined') {
                                toastr.error(file.name + ' exceeds 500 MB.');
                            }
                            return;
                        }
                        if (existingEl) { existingEl.classList.add('d-none'); }
                        syncFile();
                        setProgress(file, 8);
                        var loaded = 8;
                        var timer = window.setInterval(function () {
                            loaded = Math.min(100, loaded + 18);
                            setProgress(file, loaded);
                            if (loaded >= 100) { window.clearInterval(timer); }
                        }, 80);
                        var errEl = document.querySelector('[data-w3a-error-for="package_file"]');
                        if (errEl) { errEl.textContent = ''; }
                    });
                    dz.on('removedfile', function () {
                        syncFile();
                        if (existingEl && !dz.files.length) { existingEl.classList.remove('d-none'); }
                    });
                    if (form) {
                        form.addEventListener('submit', function () {
                            if (saveAction && saveAction.value !== 'draft') {
                                saveAction.value = 'save';
                            }
                            var file = dz.files[0];
                            if (file) { setProgress(file, 100); }
                        });
                    }
                }
            }
        })();
    }

function initW3appsDateTimePickers() {
    if (typeof tempusDominus === 'undefined') { return; }
    var fallback = (typeof custom_date_format !== 'undefined' && custom_date_format) ? custom_date_format : 'MMMM d, yyyy hh:mm T';
    document.querySelectorAll('.w3apps-page .datetimepicker').forEach(function (el) {
        if (el.dataset.tdInited === '1' || el._tempusDominus) { return; }
        el.dataset.tdInited = '1';
        var initial = (el.value || '').trim();
        var fmt = el.getAttribute('date-format') || fallback;
        var picker = new tempusDominus.TempusDominus(el, {
            localization: { format: fmt },
            useCurrent: false,
            display: {
                components: { clock: false },
                buttons: { today: true, clear: true }
            }
        });
        if (initial && !(el.value || '').trim()) {
            el.value = initial;
            if (picker.dates && typeof picker.dates.setFromInput === 'function') {
                try { picker.dates.setFromInput(initial); } catch (e) { el.value = initial; }
            }
        }
    });
}

function initW3appsDashboard() {
    if (!jQuery('#FilterW3appsDashboardForm').length) { return; }
        (function ($) {
            'use strict';

            function toggleW3dashFilterRange(val) {
                var $wrap = $('#W3appsDashboardFilterRange');
                if (!$wrap.length) {
                    return;
                }
                if (val === 'range') {
                    $wrap.show();
                    initW3dashDateRangePicker();
                    if (window.w3appsRefreshSelects) {
                        window.w3appsRefreshSelects($('#FilterW3appsDashboardForm'));
                    }
                } else {
                    $wrap.hide();
                }
            }

            function initW3dashDateRangePicker() {
                var $input = $('#W3appsDashboardDateRange');
                if (!$input.length || $input.data('daterangepicker')) {
                    return;
                }
                var fromVal = $('#W3appsDashboardFrom').val();
                var toVal = $('#W3appsDashboardTo').val();
                var start = fromVal ? moment(fromVal, 'YYYY-MM-DD') : moment().subtract(6, 'days');
                var end = toVal ? moment(toVal, 'YYYY-MM-DD') : moment();
                $input.daterangepicker({
                    startDate: start,
                    endDate: end,
                    opens: 'left',
                    locale: { format: 'MMM D, YYYY', separator: ' - ' }
                }, function (s, e) {
                    $('#W3appsDashboardFrom').val(s.format('YYYY-MM-DD'));
                    $('#W3appsDashboardTo').val(e.format('YYYY-MM-DD'));
                });
                $('#W3appsDashboardFrom').val(start.format('YYYY-MM-DD'));
                $('#W3appsDashboardTo').val(end.format('YYYY-MM-DD'));
                $input.val(start.format('MMM D, YYYY') + ' - ' + end.format('MMM D, YYYY'));
            }

            $(function () {
                var $sel = $('#W3appsDashboardFilterSelect');
                toggleW3dashFilterRange($sel.val());
                initW3dashDateRangePicker();

                $sel.on('changed.bs.select', function () {
                    toggleW3dashFilterRange($(this).val());
                });
                $sel.on('change', function () {
                    toggleW3dashFilterRange($(this).val());
                });

            });
        })(jQuery);

        document.addEventListener('DOMContentLoaded', function () {
            if (typeof ApexCharts === 'undefined') {
                return;
            }
            var cfg = (window.w3appsReadPageConfig() || {}).dashboardChart || {};
            function donutSize(sel) {
                var box = document.querySelector(sel);
                if (!box) return 220;
                var w = box.clientWidth || 220;
                var h = box.clientHeight || 0;
                if (h < 40) h = 200;
                return Math.max(180, Math.round(Math.min(w, h) - 4));
            }
            function donutOpts(size, series, labels, colors, totalText) {
                if (!series.length) {
                    return null;
                }
                return {
                    chart: { type: 'donut', height: size, width: size, parentHeightOffset: 0, fontFamily: 'inherit' },
                    series: series, labels: labels, colors: colors,
                    legend: { show: false },
                    dataLabels: { enabled: false },
                    stroke: { width: 3, colors: ['#fff'] },
                    plotOptions: { pie: { expandOnClick: false, donut: { size: '70%', labels: {
                        show: true,
                        name: { show: true, fontSize: '12px', color: '#94a3b8', offsetY: 16 },
                        value: { show: true, fontSize: '22px', fontWeight: 700, color: '#1e293b', offsetY: -8 },
                        total: { show: true, showAlways: true, label: 'Total', fontSize: '12px', fontWeight: 500, color: '#94a3b8', formatter: function () { return String(totalText); } }
                    } } } }
                };
            }
            var dl = cfg.downloads || {};
            if (document.getElementById('chart-downloads') && (dl.categories || []).length) {
                new ApexCharts(document.getElementById('chart-downloads'), {
                    chart: { type: 'line', height: 300, toolbar: { show: false } },
                    stroke: { width: [3, 3, 3], curve: 'smooth' },
                    colors: ['#316AFF', '#9333EA', '#F59E0B'],
                    series: [
                        { name: 'Modules', data: dl.modules || [] },
                        { name: 'Website Themes', data: dl.websiteThemes || [] },
                        { name: 'Admin Themes', data: dl.adminThemes || [] }
                    ],
                    xaxis: { categories: dl.categories || [] },
                    legend: { position: 'bottom', horizontalAlign: 'center', fontSize: '12px', markers: { width: 8, height: 8, radius: 12 } }
                }).render();
            }
            var gr = cfg.growth || {};
            if (document.getElementById('chart-growth') && (gr.categories || []).length) {
                new ApexCharts(document.getElementById('chart-growth'), {
                    chart: { type: 'bar', height: 280, toolbar: { show: false }, stacked: true },
                    series: [
                        { name: 'Modules', data: gr.modules || [] },
                        { name: 'Website Themes', data: gr.websiteThemes || [] },
                        { name: 'Admin Themes', data: gr.adminThemes || [] }
                    ],
                    xaxis: { categories: gr.categories || [] },
                    colors: ['#316AFF', '#9333EA', '#F59E0B']
                }).render();
            }
            requestAnimationFrame(function () {
                var stat = cfg.status || {};
                var statOpts = donutOpts(donutSize('.w3dash-status-chart'), stat.series || [], stat.labels || [], ['#22c55e', '#316AFF', '#f59e0b', '#94a3b8'], stat.total || 0);
                if (document.getElementById('chart-status') && statOpts) {
                    new ApexCharts(document.getElementById('chart-status'), statOpts).render();
                }
            });
        });
    }

function initW3appsDownloadAnalytics() {
    if (!jQuery('#FilterW3daForm').length) { return; }

    document.addEventListener('DOMContentLoaded', function () {
        if (typeof ApexCharts === 'undefined') {
            return;
        }
        var cfg = (window.w3appsReadPageConfig() || {}).downloadChart || {};
        var trendCats = (cfg.categories || []).map(function (d) {
            if (typeof moment !== 'undefined') {
                return moment(d, 'YYYY-MM-DD').format('MMM D');
            }
            return String(d);
        });
        var trendDownloads = cfg.downloads || [];
        var trendUnique = cfg.uniqueDownloaders || [];
        var trendEl = document.getElementById('chart-dl-trend');
        var trendChart = null;

        function ymax(data) {
            var max = 0;
            (data || []).forEach(function (n) { max = Math.max(max, Number(n) || 0); });
            if (max <= 0) {
                return 5;
            }
            var step = max <= 10 ? 2 : Math.pow(10, Math.floor(Math.log10(max)));
            return Math.ceil((max * 1.15) / step) * step;
        }

        function buildTrendOptions(seriesName, data) {
            return {
                chart: { type: 'area', height: 320, toolbar: { show: false }, fontFamily: 'inherit', zoom: { enabled: false } },
                colors: ['#316AFF'],
                stroke: { curve: 'smooth', width: 3 },
                fill: {
                    type: 'gradient',
                    gradient: { shadeIntensity: 1, opacityFrom: 0.42, opacityTo: 0.03, stops: [0, 85, 100] }
                },
                series: [{ name: seriesName, data: data }],
                dataLabels: { enabled: false },
                markers: {
                    size: trendCats.length <= 1 ? 6 : 4,
                    strokeWidth: 2,
                    strokeColors: '#fff',
                    colors: ['#316AFF'],
                    hover: { size: 5 }
                },
                noData: { text: 'No downloads in this period', align: 'center' },
                xaxis: {
                    categories: trendCats,
                    axisBorder: { show: false },
                    axisTicks: { show: false },
                    tickPlacement: 'on',
                    labels: {
                        style: { colors: '#94a3b8', fontSize: '10px' },
                        hideOverlappingLabels: true,
                        showDuplicates: false
                    }
                },
                yaxis: {
                    min: 0,
                    max: ymax(data),
                    labels: { style: { colors: '#94a3b8', fontSize: '11px' } }
                },
                grid: {
                    borderColor: '#eef2f6',
                    strokeDashArray: 4,
                    padding: { left: 12, right: 12, top: 0, bottom: 0 }
                },
                tooltip: { theme: 'light', x: { show: true } }
            };
        }

        var dlTrend = document.getElementById('w3daTrendDownloads');
        var unTrend = document.getElementById('w3daTrendUnique');
        if (trendEl) {
            trendChart = new ApexCharts(trendEl, buildTrendOptions('Downloads', trendDownloads));
            trendChart.render();
            if (dlTrend) {
                dlTrend.addEventListener('change', function () {
                    if (this.checked && trendChart) {
                        trendChart.updateOptions({ yaxis: { min: 0, max: ymax(trendDownloads) } });
                        trendChart.updateSeries([{ name: 'Downloads', data: trendDownloads }]);
                    }
                });
            }
            if (unTrend) {
                unTrend.addEventListener('change', function () {
                    if (this.checked && trendChart) {
                        trendChart.updateOptions({ yaxis: { min: 0, max: ymax(trendUnique) } });
                        trendChart.updateSeries([{ name: 'Unique Downloaders', data: trendUnique }]);
                    }
                });
            }
        }

        var byType = cfg.byW3appType || {};
        var typeSeries = byType.series || [];
        if (document.getElementById('chart-dl-type') && typeSeries.length) {
            var typeBox = document.querySelector('.w3da-type-chart');
            var typeW = typeBox ? (typeBox.clientWidth || 220) : 220;
            var typeH = typeBox ? (typeBox.clientHeight || typeW) : 220;
            var typeSize = Math.max(180, Math.round(Math.min(typeW, typeH)));
            var typeTotal = String(byType.total != null ? byType.total : typeSeries.reduce(function (a, b) { return a + b; }, 0));
            new ApexCharts(document.getElementById('chart-dl-type'), {
                chart: { type: 'donut', height: typeSize, width: typeSize, fontFamily: 'inherit' },
                series: typeSeries,
                labels: byType.labels || [],
                colors: byType.colors || ['#316AFF', '#F59E0B', '#22c55e'],
                legend: { show: false },
                dataLabels: { enabled: false },
                stroke: { width: 3, colors: ['#fff'] },
                plotOptions: {
                    pie: {
                        expandOnClick: false,
                        donut: {
                            size: '70%',
                            labels: {
                                show: true,
                                name: { show: false },
                                value: { show: false },
                                total: {
                                    show: true,
                                    showAlways: true,
                                    label: 'Downloads',
                                    fontSize: '12px',
                                    fontWeight: 500,
                                    color: '#94a3b8',
                                    formatter: function () { return typeTotal; }
                                }
                            }
                        }
                    }
                },
                states: { hover: { filter: { type: 'none' } }, active: { filter: { type: 'none' } } }
            }).render();
        }
    });
}

function initW3appsSubmissionsDashboard() {
    if (!jQuery('#FilterW3revForm').length) { return; }
        (function ($) {
            'use strict';

            function toggleW3revFilterRange(val) {
                var $wrap = $('#W3revFilterRange');
                if (!$wrap.length) {
                    return;
                }
                if (val === 'range') {
                    $wrap.show();
                    initW3revDateRangePicker();
                    if (window.w3appsRefreshSelects) {
                        window.w3appsRefreshSelects($('#FilterW3revForm'));
                    }
                } else {
                    $wrap.hide();
                }
            }

            function initW3revDateRangePicker() {
                var $input = $('#W3revDateRange');
                if (!$input.length || $input.data('daterangepicker')) {
                    return;
                }
                var fromVal = $('#W3revFrom').val();
                var toVal = $('#W3revTo').val();
                var start = fromVal ? moment(fromVal, 'YYYY-MM-DD') : moment().subtract(6, 'days');
                var end = toVal ? moment(toVal, 'YYYY-MM-DD') : moment();
                $input.daterangepicker({
                    startDate: start,
                    endDate: end,
                    opens: 'left',
                    locale: { format: 'MMM D, YYYY', separator: ' - ' }
                }, function (s, e) {
                    $('#W3revFrom').val(s.format('YYYY-MM-DD'));
                    $('#W3revTo').val(e.format('YYYY-MM-DD'));
                });
                $('#W3revFrom').val(start.format('YYYY-MM-DD'));
                $('#W3revTo').val(end.format('YYYY-MM-DD'));
                $input.val(start.format('MMM D, YYYY') + ' - ' + end.format('MMM D, YYYY'));
            }

            $(function () {
                var $sel = $('#W3revFilterSelect');
                toggleW3revFilterRange($sel.val());
                initW3revDateRangePicker();
                $sel.on('changed.bs.select change', function () {
                    toggleW3revFilterRange($(this).val());
                });
            });
        })(jQuery);

        document.addEventListener('DOMContentLoaded', function () {
            if (typeof ApexCharts === 'undefined') {
                return;
            }

            var subCfg = (window.w3appsReadPageConfig() || {}).submissionChart || {};
            var trendCfg = subCfg.trend || {};
            var trendCats = trendCfg.categories || [];
            var trendSubmitted = trendCfg.submitted || [];
            var trendApproved = trendCfg.approved || [];
            var trendRejected = trendCfg.rejected || [];

            if (document.getElementById('chart-review-trend') && trendCats.length) {
                new ApexCharts(document.getElementById('chart-review-trend'), {
                    chart: { type: 'line', height: 300, toolbar: { show: false }, fontFamily: 'inherit', zoom: { enabled: false } },
                    stroke: { curve: 'smooth', width: 3 },
                    colors: ['#316AFF', '#22c55e', '#ef4444'],
                    series: [
                        { name: 'Submitted', data: trendSubmitted },
                        { name: 'Approved', data: trendApproved },
                        { name: 'Rejected', data: trendRejected }
                    ],
                    markers: { size: 5, strokeWidth: 2, strokeColors: '#fff', hover: { size: 6 } },
                    xaxis: {
                        categories: trendCats,
                        axisBorder: { show: false },
                        axisTicks: { show: false },
                        labels: { style: { colors: '#94a3b8', fontSize: '11px' } }
                    },
                    yaxis: {
                        min: 0,
                        labels: { style: { colors: '#94a3b8', fontSize: '11px' } }
                    },
                    grid: { borderColor: '#eef2f6', strokeDashArray: 4, padding: { left: 8, right: 8 } },
                    dataLabels: { enabled: false },
                    legend: { position: 'top', horizontalAlign: 'right', fontSize: '12px', markers: { width: 8, height: 8, radius: 12 } },
                    tooltip: { theme: 'light' }
                }).render();
            }

            var typeCfg = subCfg.byType || {};
            var typeSeries = typeCfg.series || [];
            var typeLabels = typeCfg.labels || [];
            var typeTotal = typeCfg.total || 0;

            if (document.getElementById('chart-review-types') && typeSeries.length) {
                var typeBox = document.querySelector('.w3rev-type-chart');
                var typeW = typeBox ? (typeBox.clientWidth || 220) : 220;
                var typeH = typeBox ? (typeBox.clientHeight || typeW) : 220;
                var typeSize = Math.max(180, Math.round(Math.min(typeW, typeH)));
                new ApexCharts(document.getElementById('chart-review-types'), {
                    chart: { type: 'donut', height: typeSize, width: typeSize, fontFamily: 'inherit' },
                    series: typeSeries,
                    labels: typeLabels,
                    colors: ['#316AFF', '#22c55e', '#14b8a6', '#94a3b8'],
                    legend: { show: false },
                    dataLabels: { enabled: false },
                    stroke: { width: 3, colors: ['#fff'] },
                    plotOptions: {
                        pie: {
                            expandOnClick: false,
                            donut: {
                                size: '70%',
                                labels: {
                                    show: true,
                                    name: { show: false },
                                    value: { show: false },
                                    total: {
                                        show: true,
                                        showAlways: true,
                                        label: 'Total',
                                        fontSize: '12px',
                                        fontWeight: 500,
                                        color: '#94a3b8',
                                        formatter: function () { return String(typeTotal); }
                                    }
                                }
                            }
                        }
                    },
                    states: { hover: { filter: { type: 'none' } }, active: { filter: { type: 'none' } } }
                }).render();
            }
        });
    }

function initW3appsDetailChart() {
    var $el = jQuery('#w3detail-downloads');
    if (!$el.length || !window.ApexCharts) { return; }
    var series = [];
    var categories = [];
    try { series = JSON.parse($el.attr('data-series') || '[]'); } catch (e) { series = []; }
    try { categories = JSON.parse($el.attr('data-categories') || '[]'); } catch (e) { categories = []; }
    if (!jQuery.isArray(series) || !series.length) {
        series = [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0];
    }
    if (!jQuery.isArray(categories) || !categories.length) {
        categories = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    }
    var maxVal = Math.max.apply(null, series.concat([1]));
    new ApexCharts($el.get(0), {
        chart: { type: 'bar', height: 120, toolbar: { show: false }, parentHeightOffset: 0, sparkline: { enabled: false } },
        series: [{ name: 'Downloads', data: series }],
        plotOptions: { bar: { columnWidth: '42%', borderRadius: 4, borderRadiusApplication: 'end' } },
        dataLabels: { enabled: false },
        stroke: { width: 0 },
        fill: { type: 'gradient', gradient: { shade: 'light', type: 'vertical', shadeIntensity: 0.35, opacityFrom: 0.95, opacityTo: 1, stops: [0, 100], colorStops: [{ offset: 0, color: '#93c5fd' }, { offset: 100, color: '#2563eb' }] } },
        grid: { show: false, padding: { left: 8, right: 8, top: 8, bottom: 0 } },
        legend: { show: false },
        yaxis: { min: 0, max: Math.ceil(maxVal * 1.2) || 1, show: false },
        xaxis: { categories: categories, axisBorder: { show: false }, axisTicks: { show: false }, labels: { style: { fontSize: '11px', colors: '#8b95a7' } } },
        colors: ['var(--bs-primary)'],
        tooltip: { enabled: false }
    }).render();
}

function initW3appsSubmissionDetail() {
    var $notes = jQuery('#w3sdNotes');
    var $count = jQuery('#w3sdNotesCount');
    if (!$notes.length || !$count.length) { return; }
    $notes.on('input', function () {
        $count.text(String($notes.val().length));
    });
}



function initW3appsWizardForm() {
    var $form = jQuery('#w3aForm');
    if (!$form.length) { return; }

    var TOTAL = 5;
    var cfg = window.w3appsReadPageConfig() || {};
    var stepFields = cfg.stepFields || {};
    var completedStep = parseInt(cfg.completedStep || '0', 10);
    var ajaxBusy = false;
    var step = parseInt(cfg.validationResumeStep || '0', 10);
    if (!step) {
        try {
            step = parseInt(new URLSearchParams(window.location.search).get('step') || '1', 10);
        } catch (e) { step = 1; }
    }
    if (isNaN(step) || step < 1) { step = 1; }
    if (step > TOTAL) { step = TOTAL; }
    if (!cfg.w3appId && step > 1) { step = 1; }

    var $panes = $form.find('.w3a-pane');
    var $steps = jQuery('.w3a-step');
    var $btnNext = jQuery('#w3aNext');
    var $btnSubmit = jQuery('#w3aSubmit');
    var $btnBack = jQuery('#w3aBack');
    var $stepperCard = jQuery('.w3a-stepper-card');
    var $fDescription = jQuery('#fDescription');
    var $fType = jQuery('#fType');
    var $selList = jQuery('#w3aSelList');

    function scrollTop() {
        var el = $stepperCard.get(0);
        if (el && typeof el.scrollIntoView === 'function') {
            el.scrollIntoView({ behavior: 'smooth', block: 'start' });
        } else {
            window.scrollTo(0, 0);
        }
    }

    function pane(n) {
        return $form.find('.w3a-pane[data-pane="' + n + '"]');
    }

    function clearClientErrors($scope) {
        var $root = ($scope && $scope.length ? $scope : $form);
        $root.find('.w3a-client-error').remove();
        $root.find('[data-w3a-error-for]').text('');
        if (!$scope || !$scope.length || String($scope.attr('data-pane') || '') === '2') {
            $form.find('.w3a-pane[data-pane="2"] [data-w3a-error-for]').text('');
        }
    }

    function w3aResolveErrorKey($anchor) {
        if (!$anchor || !$anchor.length) { return ''; }
        var id = $anchor.attr('id') || '';
        if (id === 'w3aInitialPackagePanel' || id === 'w3aZipDropMessage') { return 'package_file'; }
        if (id === 'w3aIconField') { return 'icon'; }
        if (id === 'w3aCoverField') { return 'preview_image'; }
        if (id === 'w3aShotsField') { return 'screenshots'; }
        var $in = $anchor.is('input, select, textarea') ? $anchor : $anchor.find('input[name], select[name], textarea[name]').first();
        var name = $in.length ? String($in.attr('name') || '') : '';
        if (name) {
            return name.replace(/\[\]$/, '').split('.')[0];
        }
        if ($in.length) {
            id = $in.attr('id') || id;
        }
        var map = {
            fMinW3cms: 'minimum_w3cms_version',
            fMinPhp: 'minimum_php_version',
            fReleaseNotes: 'release_notes',
            iconFile: 'icon',
            coverFile: 'preview_image',
            zipFile: 'package_file',
            shotsFile: 'screenshots'
        };
        if (map[id]) { return map[id]; }
        return String(id || '').replace(/\[\]$/, '').split('.')[0];
    }

    function showFieldError($anchor, message) {
        if (!$anchor || !$anchor.length) { return; }
        var key = w3aResolveErrorKey($anchor);
        if (key) {
            var $local = $anchor.closest('.col-md-6, .col-12, .mb-3, .w3a-upload-field, .w3a-link-bd, .w3a-pkg-meta').find('[data-w3a-error-for="' + key + '"]');
            var $slot = $local.length ? $local.first() : $form.find('[data-w3a-error-for="' + key + '"]').first();
            if ($slot.length) {
                $slot.text(message);
                return;
            }
        }
        var $upload = $anchor.closest('.w3a-upload-field');
        if ($upload.length) {
            var $slotUpload = $upload.find('[data-w3a-error-for]').first();
            if ($slotUpload.length) {
                $slotUpload.text(message);
                return;
            }
        }
        var $wrap = $anchor.closest('.mb-3, .col-md-6, .col-12, .w3a-link-bd, .w3a-upload-field');
        if (!$wrap.length) { $wrap = $anchor.parent(); }
        jQuery('<p class="text-danger w3a-client-error mb-0 mt-1"></p>').text(message).appendTo($wrap);
    }

    function trimVal(sel) {
        return String(jQuery(sel).val() || '').trim();
    }

    function syncCategoryPrimaryInput() {
        var $primary = jQuery('#categoryPrimaryId');
        if (!$primary.length) { return; }
        var $box = jQuery('#w3aCatTree .w3a-cat[data-primary="1"]:checked').first();
        if (!$box.length) {
            $box = jQuery('#w3aCatTree .w3a-cat:checked').first();
        }
        $primary.val($box.length ? $box.val() : '');
    }

    function beforeW3aFormSave() {
        syncAppManagerCkeditor($form);
        syncCategoryPrimaryInput();
    }

    function lightValidate(n) {
        var $pane = pane(n);
        clearClientErrors($pane);
        var ok = true;
        var $focus = null;

        function fail($el, msg) {
            showFieldError($el, msg);
            if (!$focus && $el && $el.length) { $focus = $el; }
            ok = false;
        }

        if (n === 1) {
            beforeW3aFormSave();
            if (!trimVal('#fType')) {
                fail(jQuery('.w3a-type.is-active').first().length ? jQuery('.w3a-type.is-active').first() : jQuery('#fTitle'), 'The type field is required.');
            }
            if (!trimVal('#fTitle')) { fail(jQuery('#fTitle'), 'The title field is required.'); }
            if (!trimVal('#fSlug')) { fail(jQuery('#fSlug'), 'The slug field is required.'); }
            if (!trimVal('#shortDesc')) { fail(jQuery('#shortDesc'), 'The short description field is required.'); }
            if ($fDescription.length && !appmanagerCkeditorHasText('fDescription')) { fail($fDescription, 'The description field is required.'); }
            if (!trimVal('#fAuthor')) { fail(jQuery('#fAuthor'), 'The author field is required.'); }
            if (!trimVal('#fCode')) { fail(jQuery('#fCode'), 'The code field is required.'); }
            if (!trimVal('#fStatus')) { fail(jQuery('#fStatus'), 'The status field is required.'); }
        }

        if (n === 2) {
            function w3aDzFiles(dropId) {
                var el = document.getElementById(dropId);
                return el && el.dropzone ? el.dropzone.files.length : 0;
            }
            function w3aHasExisting(kind) {
                return jQuery('[data-w3a-existing="' + kind + '"]').length > 0;
            }
            var $icon = jQuery('#iconFile');
            var $cover = jQuery('#coverFile');
            var $zip = jQuery('#zipFile');
            var hasIcon = w3aHasExisting('icon') || w3aDzFiles('w3aIconDrop') || ($icon.length && $icon.get(0).files && $icon.get(0).files.length);
            var hasCover = w3aHasExisting('cover') || w3aDzFiles('w3aCoverDrop') || ($cover.length && $cover.get(0).files && $cover.get(0).files.length);
            var hasZip = w3aDzFiles('w3aPkgDrop') || ($zip.length && $zip.get(0).files && $zip.get(0).files.length);
            if ($icon.length && !hasIcon) {
                fail(jQuery('#w3aIconField').length ? jQuery('#w3aIconField') : $icon, 'The app icon is required.');
            }
            if ($cover.length && !hasCover) {
                fail(jQuery('#w3aCoverField').length ? jQuery('#w3aCoverField') : $cover, 'The preview image is required.');
            }
            if (cfg.requiresInitialPackage && $zip.length && !hasZip) {
                fail(jQuery('#w3aInitialPackagePanel').length ? jQuery('#w3aInitialPackagePanel') : $zip, 'The package file is required.');
            }
            if (cfg.requiresInitialPackage && jQuery('#fMinW3cms').length && !trimVal('#fMinW3cms')) {
                fail(jQuery('#fMinW3cms'), 'The minimum W3CMS version is required.');
            }
            if (cfg.requiresInitialPackage && jQuery('#fMinPhp').length && !trimVal('#fMinPhp')) {
                fail(jQuery('#fMinPhp'), 'The minimum PHP version is required.');
            }
        }

        if (n === 3) {
            beforeW3aFormSave();
            if (!jQuery('#w3aCatTree .w3a-cat:checked').length) {
                var $catAnchor = $pane.find('.w3a-cat-lb').first();
                fail($catAnchor.length ? $catAnchor : jQuery('#w3aCatTree'), 'Please select at least one category.');
            }
        }

        if ($focus) {
            try { $focus.trigger('focus'); } catch (e) { /* noop */ }
        }
        return ok;
    }

    function goTo(n, doScroll) {
        if (n < 1) { n = 1; }
        if (n > TOTAL) { n = TOTAL; }
        step = n;
        $panes.removeClass('is-active').filter('[data-pane="' + n + '"]').addClass('is-active');
        $steps.each(function () {
            var $li = jQuery(this);
            var s = parseInt($li.attr('data-step'), 10);
            $li.toggleClass('is-active', s === n).toggleClass('is-done', s < n);
            $li.find('.w3a-dot').html(s < n ? '<i class="icon-check"></i>' : String(s));
        });
        $btnNext.toggleClass('d-none', n === TOTAL);
        $btnSubmit.toggleClass('d-none', n !== TOTAL);
        $btnBack.toggleClass('d-none', n === 1);
        try {
            var u = new URL(window.location.href);
            u.searchParams.set('step', String(n));
            window.history.replaceState(null, '', u.toString());
        } catch (e) { /* noop */ }
        if (doScroll) { scrollTop(); }
        if (window.w3appsRefreshSelects) {
            window.w3appsRefreshSelects($form.find('.w3a-pane.is-active'));
        }
        if (n === 1 && typeof CKEDITOR !== 'undefined') {
            window.setTimeout(function () {
                var inst = CKEDITOR.instances.fDescription;
                if (!inst) { return; }
                try {
                    inst.resize('100%', inst.config.height || 280, true, true);
                } catch (err) { /* ignore */ }
            }, 50);
        }
    }

    window.w3appsWizardGoTo = function (n, scroll) {
        goTo(n, scroll !== false);
    };

    $steps.on('click', function () {
        var target = parseInt(jQuery(this).attr('data-step'), 10);
        if (target > 1 && !cfg.w3appId) {
            if (!lightValidate(1)) {
                goTo(1, true);
                return;
            }
            postWizard(cfg.wizardStepUrl, { step: 1 }, function (response) {
                if (response.edit_url) {
                    try {
                        var nextUrl = new URL(response.edit_url, window.location.origin);
                        nextUrl.searchParams.set('step', String(target));
                        window.location.href = nextUrl.toString();
                    } catch (err) {
                        window.location.href = response.edit_url;
                    }
                    return;
                }
                goTo(target, true);
            });
            return;
        }
        if (target > step) {
            for (var s = step; s < target; s++) {
                if (!lightValidate(s)) {
                    goTo(s, true);
                    return;
                }
            }
        }
        goTo(target, true);
    });

    function clearServerFieldErrors() {
        $form.find('[data-w3a-error-for]').text('');
    }

    function applyServerErrors(errors, errStep) {
        clearClientErrors($form);
        clearServerFieldErrors();
        if (errors) {
            jQuery.each(errors, function (key, msgs) {
                var base = String(key).split('.')[0];
                var msg = msgs && msgs.length ? msgs[0] : '';
                if (!msg) { return; }
                var $holder = $form.find('[data-w3a-error-for="' + base + '"]');
                if ($holder.length) {
                    $holder.text(msg);
                } else {
                    showFieldError($form.find('[name="' + base + '"]').first(), msg);
                }
            });
        }
        if (errStep) { goTo(parseInt(errStep, 10) || step, true); }
    }

    function mergeWizardResponse(response) {
        if (!response) { return; }
        if (response.wizard_step_url) { cfg.wizardStepUrl = response.wizard_step_url; }
        if (response.wizard_draft_url) { cfg.wizardDraftUrl = response.wizard_draft_url; }
        if (response.wizard_complete_url) { cfg.wizardCompleteUrl = response.wizard_complete_url; }
        if (response.completed_step !== undefined) {
            completedStep = parseInt(response.completed_step, 10) || completedStep;
            cfg.completedStep = completedStep;
        }
        if (response.w3app_id) { cfg.w3appId = response.w3app_id; cfg.isEdit = true; }
    }

    function buildWizardFormData(extra) {
        beforeW3aFormSave();
        var fd = new FormData($form.get(0));
        fd.delete('step');
        if (extra) {
            jQuery.each(extra, function (k, v) {
                if (v !== undefined && v !== null) { fd.set(k, v); }
            });
        }
        return fd;
    }

    var activePkgXhr = null;

    function w3aWizardDzFor(dropId) {
        var el = document.getElementById(dropId);
        return el && el.dropzone ? el.dropzone : null;
    }

    function w3aWizardErrKeyForInput(inputId) {
        if (inputId === 'iconFile') { return 'icon'; }
        if (inputId === 'coverFile') { return 'preview_image'; }
        if (inputId === 'zipFile') { return 'package_file'; }
        return 'screenshots';
    }

    function w3aSyncDropzoneToInput(dz, inputEl, multiple) {
        if (!dz || !inputEl) { return; }
        function sync() {
            if (typeof DataTransfer === 'undefined') {
                if (!dz.files.length) { inputEl.value = ''; }
                return;
            }
            try {
                var dt = new DataTransfer();
                jQuery.each(dz.files, function (_, f) { dt.items.add(f); });
                inputEl.files = dt.files;
            } catch (err) {
                if (!dz.files.length) { inputEl.value = ''; }
            }
        }
        dz.on('addedfile', function (file) {
            if (!multiple) {
                while (dz.files.length > 1) {
                    dz.removeFile(dz.files[0]);
                }
            }
            var maxMb = inputEl.id === 'zipFile' ? 100 : 5;
            if (file.size > maxMb * 1024 * 1024) {
                dz.removeFile(file);
                if (typeof toastr !== 'undefined') {
                    toastr.error(file.name + ' exceeds ' + maxMb + ' MB.');
                }
                return;
            }
            sync();
            $form.find('[data-w3a-error-for="' + w3aWizardErrKeyForInput(inputEl.id) + '"]').text('');
        });
        dz.on('removedfile', sync);
    }

    function w3aPkgDzPreviewEl() {
        var dz = w3aWizardDzFor('w3aPkgDrop');
        if (!dz || !dz.files.length) { return null; }
        return dz.files[0].previewElement || null;
    }

    function w3aSetPkgDzProgress(pct) {
        var el = w3aPkgDzPreviewEl();
        if (!el) { return; }
        el.classList.add('dz-processing');
        pct = Math.max(0, Math.min(100, Math.round(pct)));
        var bar = el.querySelector('[data-dz-uploadprogress]');
        var pctEl = el.querySelector('.w3a-dz-pct');
        if (bar) { bar.style.width = pct + '%'; }
        if (pctEl) { pctEl.textContent = pct + '%'; }
    }

    function w3aFinishPkgDzUpload(ok) {
        var el = w3aPkgDzPreviewEl();
        if (!el) { return; }
        el.classList.remove('dz-processing');
        if (ok) {
            el.classList.add('dz-success');
            w3aSetPkgDzProgress(100);
        } else {
            el.classList.remove('dz-success');
        }
    }

    function initW3aWizardStep2Dropzones() {
        if (typeof Dropzone === 'undefined' || !jQuery('#w3aIconDrop').length) {
            return;
        }
        Dropzone.autoDiscover = false;
        var imgAccept = '.jpg,.jpeg,.png,.svg,.gif,.webp,.avif,image/*';
        var pkgTplEl = document.getElementById('w3aPkgDzTpl');

        function dzPreviewHtml(tplElId, fallbackSelector) {
            var wrap = document.getElementById(tplElId);
            if (!wrap) { return ''; }
            var node = wrap.querySelector(fallbackSelector || '.dz-preview');
            return node ? node.outerHTML : '';
        }

        function w3aDzFileSize(size) {
            var n = Number(size) || 0;
            if (n < 1024) { return '(' + n + ' B)'; }
            if (n < 1048576) {
                var kb = n / 1024;
                return '(' + (kb >= 10 ? kb.toFixed(1) : kb.toFixed(1)) + ' KB)';
            }
            return '(' + (n / 1048576).toFixed(1) + ' MB)';
        }

        function makeDz(dropId, options) {
            var el = document.getElementById(dropId);
            if (!el || el.dropzone) {
                return el && el.dropzone;
            }
            var dz = new Dropzone(el, options);
            return dz;
        }

        var iconInput = document.getElementById('iconFile');
        var iconDz = makeDz('w3aIconDrop', {
            url: '#',
            autoProcessQueue: false,
            maxFiles: 1,
            maxFilesize: 5,
            acceptedFiles: imgAccept,
            dictDefaultMessage: '',
            addRemoveLinks: false,
            thumbnailWidth: 220,
            thumbnailHeight: 220,
            previewTemplate: dzPreviewHtml('w3aMediaDzTpl')
        });
        w3aSyncDropzoneToInput(iconDz, iconInput, false);

        var coverInput = document.getElementById('coverFile');
        var coverDz = makeDz('w3aCoverDrop', {
            url: '#',
            autoProcessQueue: false,
            maxFiles: 1,
            maxFilesize: 5,
            acceptedFiles: imgAccept,
            dictDefaultMessage: '',
            addRemoveLinks: false,
            thumbnailWidth: 320,
            thumbnailHeight: 180,
            previewTemplate: dzPreviewHtml('w3aMediaDzTpl')
        });
        w3aSyncDropzoneToInput(coverDz, coverInput, false);

        var shotsInput = document.getElementById('shotsFile');
        if (jQuery('#w3aShotsDrop').length && shotsInput) {
            var shotsOpts = {
                url: '#',
                autoProcessQueue: false,
                maxFilesize: 5,
                acceptedFiles: imgAccept,
                dictDefaultMessage: '',
                addRemoveLinks: false,
                uploadMultiple: true,
                parallelUploads: 24,
                thumbnailWidth: 160,
                thumbnailHeight: 110,
                clickable: ['#w3aShotsDrop', '#w3aShotsChooseBtn']
            };
            var shotPreview = dzPreviewHtml('w3aShotDzTpl');
            if (shotPreview) { shotsOpts.previewTemplate = shotPreview; }
            if (document.getElementById('w3aShotPending')) {
                shotsOpts.previewsContainer = document.getElementById('w3aShotPending');
            }
            var shotsDz = makeDz('w3aShotsDrop', shotsOpts);
            w3aSyncDropzoneToInput(shotsDz, shotsInput, true);
            function refreshShotDzCount() {
                var existing = parseInt(jQuery('#shotsCount').attr('data-existing') || '0', 10) || 0;
                jQuery('#shotsCount').text(String(existing + (shotsDz ? shotsDz.files.length : 0)));
            }
            shotsDz.on('addedfile removedfile', refreshShotDzCount);
        }

        var zipInput = document.getElementById('zipFile');
        if (jQuery('#w3aPkgDrop').length && zipInput) {
            var pkgOpts = {
                url: '#',
                autoProcessQueue: false,
                maxFiles: 1,
                maxFilesize: 100,
                acceptedFiles: '.zip,application/zip,application/x-zip-compressed',
                dictDefaultMessage: '',
                addRemoveLinks: false,
                clickable: ['#w3aPkgDrop', '#w3aZipChooseBtn'],
                previewsContainer: document.getElementById('w3aPkgFileList'),
                filesize: w3aDzFileSize
            };
            if (pkgTplEl) {
                var tplPreview = pkgTplEl.querySelector('.dz-preview');
                if (tplPreview) {
                    pkgOpts.previewTemplate = tplPreview.outerHTML;
                }
            }
            var pkgDz = makeDz('w3aPkgDrop', pkgOpts);
            w3aSyncDropzoneToInput(pkgDz, zipInput, false);
            pkgDz.on('addedfile', function (file) {
                var sizeEl = file.previewElement && file.previewElement.querySelector('[data-dz-size]');
                if (sizeEl) { sizeEl.textContent = w3aDzFileSize(file.size); }
            });
            pkgDz.on('removedfile', function () {
                if (activePkgXhr) {
                    try { activePkgXhr.abort(); } catch (abortErr) { /* noop */ }
                    activePkgXhr = null;
                }
            });
        }
    }

    initW3aWizardStep2Dropzones();

    function postWizard(url, extra, onSuccess, onFail) {
        if (!url || ajaxBusy) { return; }
        ajaxBusy = true;
        var $busy = $btnNext.add($btnSubmit).add('#w3aDraft');
        $busy.prop('disabled', true);
        var fd = buildWizardFormData(extra);
        var packageFile = fd.get('package_file');
        var uploadingPackage = packageFile && typeof packageFile === 'object' && packageFile.size;
        if (uploadingPackage) {
            w3aSetPkgDzProgress(0);
        }
        var xhr = new XMLHttpRequest();
        activePkgXhr = xhr;
        xhr.open('POST', url);
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        xhr.upload.onprogress = function (ev) {
            if (!uploadingPackage || !ev.lengthComputable) { return; }
            w3aSetPkgDzProgress((ev.loaded / ev.total) * 100);
        };
        xhr.onload = function () {
            ajaxBusy = false;
            $busy.prop('disabled', false);
            var response = {};
            try { response = JSON.parse(xhr.responseText || '{}'); } catch (err) { response = {}; }
            activePkgXhr = null;
            if (xhr.status >= 200 && xhr.status < 300 && response.success) {
                if (uploadingPackage) {
                    w3aFinishPkgDzUpload(true);
                    cfg.requiresInitialPackage = false;
                }
                var wasNew = !cfg.w3appId;
                mergeWizardResponse(response);
                if (response.edit_url && wasNew && step === 1) {
                    try {
                        var dest = new URL(response.edit_url, window.location.origin);
                        dest.searchParams.set('step', String(response.next_step || 2));
                        window.location.href = dest.toString();
                    } catch (navErr) {
                        window.location.href = response.edit_url;
                    }
                    return;
                }
                if (typeof toastr !== 'undefined' && response.message) {
                    toastr.success(response.message);
                }
                if (onSuccess) { onSuccess(response); }
            } else {
                if (uploadingPackage) {
                    w3aFinishPkgDzUpload(false);
                }
                if (onFail) { onFail(response); }
                var errors = response.errors || {};
                applyServerErrors(errors, response.step || response.max_step || step);
                if (response.message && typeof toastr !== 'undefined') {
                    toastr.error(response.message);
                } else if (xhr.status === 422 && typeof toastr !== 'undefined') {
                    toastr.error('Validation failed.');
                }
            }
        };
        xhr.onerror = function () {
            ajaxBusy = false;
            activePkgXhr = null;
            $busy.prop('disabled', false);
            if (uploadingPackage) {
                w3aFinishPkgDzUpload(false);
            }
            if (typeof toastr !== 'undefined') { toastr.error('Upload failed.'); }
        };
        xhr.onabort = function () {
            ajaxBusy = false;
            activePkgXhr = null;
            $busy.prop('disabled', false);
            if (uploadingPackage) {
                w3aFinishPkgDzUpload(false);
            }
        };
        xhr.send(fd);
    }

    $form.on('click', '.w3a-ext-link', function (e) {
        e.preventDefault();
        var field = jQuery(this).attr('data-w3a-ext');
        var url = String($form.find('[name="' + field + '"]').val() || '').trim();
        if (url && /^https?:\/\//i.test(url)) {
            window.open(url, '_blank', 'noopener');
        }
    });

    $btnNext.on('click', function () {
        if (step > 1 && !cfg.w3appId) {
            if (typeof toastr !== 'undefined') {
                toastr.error('Save the basic details first to create this W3App.');
            }
            goTo(1, true);
            lightValidate(1);
            return;
        }
        if (!lightValidate(step)) { return; }
        if (!cfg.wizardStepUrl) {
            goTo(step + 1, true);
            return;
        }
        postWizard(cfg.wizardStepUrl, { step: step }, function (response) {
            var next = response.next_step ? parseInt(response.next_step, 10) : step + 1;
            goTo(Math.min(next, TOTAL), true);
        });
    });
    $btnBack.on('click', function () { goTo(step - 1, true); });
    jQuery('#w3aCancel').on('click', function () {
        window.location.href = cfg.cancelUrl || '/';
    });

    jQuery('#w3aDraft').on('click', function () {
        if (!lightValidate(1)) {
            goTo(1, true);
            return;
        }
        var draftUrl = cfg.wizardDraftUrl || cfg.wizardStepUrl;
        if (!draftUrl) { return; }
        postWizard(draftUrl, { resume_step: step }, function (response) {
            if (response.edit_url) { window.location.href = response.edit_url; }
        });
    });

    $form.on('submit', function (e) {
        e.preventDefault();
        beforeW3aFormSave();
        for (var s = 1; s <= TOTAL; s++) {
            if (!lightValidate(s)) {
                goTo(s, true);
                return;
            }
        }
        if (!cfg.wizardCompleteUrl) { return; }
        postWizard(cfg.wizardCompleteUrl, { is_edit: cfg.isEdit ? '1' : '0' }, function (response) {
            if (response.redirect_url) { window.location.href = response.redirect_url; }
        });
    });

    $btnSubmit.on('click', function (e) {
        e.preventDefault();
        $form.trigger('submit');
    });

    jQuery('.w3a-type').each(function () {
        var $card = jQuery(this);
        if ($fType.length && $card.attr('data-type') === $fType.val()) {
            $card.addClass('is-active');
        } else {
            $card.removeClass('is-active');
        }
    }).on('click', function () {
        var $card = jQuery(this);
        jQuery('.w3a-type').removeClass('is-active');
        $card.addClass('is-active');
        if ($fType.length && $card.attr('data-type')) {
            $fType.val($card.attr('data-type'));
        }
    });

    jQuery('#w3aDepType .w3a-segbtn').on('click', function () {
        jQuery('#w3aDepType .w3a-segbtn').removeClass('is-active');
        jQuery(this).addClass('is-active');
    });

    var depTypes = cfg.dependencyTypes || { R: 'Required', O: 'Optional', C: 'Conflict' };
    var depBadges = cfg.dependencyTypeBadges || { R: 'bg-danger-subtle text-danger', O: 'bg-primary-subtle text-primary', C: 'bg-warning-subtle text-warning' };
    var $depBody = jQuery('#w3aDepBody');

    var depEditing = null;

    function depBoundCell(value, emptyLabel) {
        var text = String(value == null ? '' : value).trim();
        return text ? escapeHtml(text) : escapeHtml(emptyLabel);
    }

    function versionAbove(minV, maxV) {
        if (!minV || !maxV) { return false; }
        var a = String(minV).split(/[.-]/);
        var b = String(maxV).split(/[.-]/);
        var n = Math.max(a.length, b.length);
        var i;
        for (i = 0; i < n; i++) {
            var av = parseInt(a[i], 10);
            var bv = parseInt(b[i], 10);
            if (isNaN(av)) { av = 0; }
            if (isNaN(bv)) { bv = 0; }
            if (av > bv) { return true; }
            if (av < bv) { return false; }
        }
        return false;
    }

    function depRowHtml(row, idx) {
        var depId = parseInt(row.dependency_w3app_id, 10) || 0;
        var depType = row.dependency_type || 'R';
        var depLabel = row.type_label || (depTypes[depType] || depType);
        var badgeClass = row.badge || (depBadges[depType] || 'bg-secondary-subtle text-secondary');
        var title = row.title || '';
        var code = row.code || '';
        var minV = row.minimum_version == null ? '' : String(row.minimum_version);
        var maxV = row.maximum_version == null ? '' : String(row.maximum_version);
        var notes = row.notes == null ? '' : String(row.notes);
        var codeLine = code ? '<small class="text-muted">Code: ' + escapeHtml(code) + '</small>' : '';
        return '<tr data-dep-row data-index="' + idx + '"' +
            ' data-dep-id="' + depId + '"' +
            ' data-dep-type="' + escapeHtml(depType) + '"' +
            ' data-title="' + escapeHtml(title) + '"' +
            ' data-code="' + escapeHtml(code) + '"' +
            ' data-min="' + escapeHtml(minV) + '"' +
            ' data-max="' + escapeHtml(maxV) + '"' +
            ' data-notes="' + escapeHtml(notes) + '">' +
            '<td class="w3a-dep-no">' + (idx + 1) + '</td>' +
            '<td><div class="d-flex align-items-center gap-2"><i class="fa-solid fa-cube text-info"></i>' +
            '<div><div class="fw-semibold">' + escapeHtml(title) + '</div>' + codeLine + '</div></div>' +
            '<input type="hidden" name="dependencies[' + idx + '][dependency_w3app_id]" value="' + depId + '">' +
            '<input type="hidden" name="dependencies[' + idx + '][dependency_type]" value="' + escapeHtml(depType) + '">' +
            '<input type="hidden" name="dependencies[' + idx + '][minimum_version]" value="' + escapeHtml(minV) + '">' +
            '<input type="hidden" name="dependencies[' + idx + '][maximum_version]" value="' + escapeHtml(maxV) + '">' +
            '<input type="hidden" name="dependencies[' + idx + '][notes]" value="' + escapeHtml(notes) + '">' +
            '</td>' +
            '<td><span class="badge ' + badgeClass + '">' + escapeHtml(depLabel) + '</span></td>' +
            '<td>' + depBoundCell(minV, 'No minimum') + '</td>' +
            '<td>' + depBoundCell(maxV, 'No maximum') + '</td>' +
            '<td>' + (String(notes).trim() ? escapeHtml(notes) : '?') + '</td>' +
            '<td class="text-center text-nowrap">' +
            '<button type="button" class="btn btn-primary shadow btn-xs sharp me-1 w3a-dep-edit" title="Edit"><i class="icon-pencil"></i></button>' +
            '<button type="button" class="btn btn-danger shadow btn-xs sharp w3a-dep-remove" title="Remove"><i class="icon-trash-2"></i></button>' +
            '</td></tr>';
    }

    function renderDepRows(rows) {
        if (!$depBody.length) { return; }
        if (!rows || !rows.length) {
            $depBody.html('<tr id="w3aDepEmpty"><td colspan="7" class="text-muted text-center py-3">No dependencies added.</td></tr>');
            return;
        }
        var html = '';
        rows.forEach(function (row, idx) { html += depRowHtml(row, idx); });
        $depBody.html(html);
    }

    function reindexDepRows() {
        if (!$depBody.length) { return; }
        var $rows = $depBody.find('tr[data-dep-row]');
        $rows.each(function (idx) {
            var $tr = jQuery(this);
            $tr.attr('data-index', String(idx));
            $tr.find('.w3a-dep-no').text(String(idx + 1));
            $tr.find('input[type="hidden"]').each(function () {
                var $inp = jQuery(this);
                var name = $inp.attr('name') || '';
                var next = name.replace(/dependencies\[\d+\]/, 'dependencies[' + idx + ']');
                if (next !== name) { $inp.attr('name', next); }
            });
        });
        if (!$rows.length && !jQuery('#w3aDepEmpty').length) {
            $depBody.html('<tr id="w3aDepEmpty"><td colspan="7" class="text-muted text-center py-3">No dependencies added.</td></tr>');
        }
        jQuery('#w3aDepEmpty').toggle(!$rows.length);
    }

    function existingDepIds(exceptIndex) {
        var ids = {};
        $depBody.find('tr[data-dep-row]').each(function () {
            var $tr = jQuery(this);
            if (exceptIndex !== null && exceptIndex !== undefined && String($tr.attr('data-index')) === String(exceptIndex)) {
                return;
            }
            var v = parseInt($tr.find('input[name$="[dependency_w3app_id]"]').val(), 10);
            if (v) { ids[v] = true; }
        });
        return ids;
    }

    function setDepSelect(value) {
        var $sel = jQuery('#w3aDepSelect');
        var wanted = value ? String(value) : '';
        $sel.val(wanted);
        if (window.jQuery && jQuery.fn.selectpicker && $sel.data('selectpicker')) {
            $sel.selectpicker('val', wanted);
        } else if (window.w3appsRefreshSelects) {
            window.w3appsRefreshSelects($sel.closest('.card-body'));
        }
    }

    function setDepType(depType) {
        var $buttons = jQuery('#w3aDepType .w3a-segbtn');
        $buttons.removeClass('is-active');
        var $match = $buttons.filter('[data-dep-type="' + depType + '"]');
        ($match.length ? $match : $buttons.first()).addClass('is-active');
    }

    function resetDepForm() {
        depEditing = null;
        setDepSelect('');
        setDepType('R');
        jQuery('#w3aDepMin, #w3aDepMax, #depNote').val('');
        jQuery('#depCount').text('0');
        jQuery('#w3aDepFormTitle').text('Add Dependency');
        jQuery('#w3aDepAddLabel').text('Add Dependency');
        jQuery('#w3aDepCancel').addClass('d-none');
        clearClientErrors(jQuery('#w3aDepSelect').closest('.card-body'));
    }

    function persistDepRows(snapshot) {
        if (!cfg.w3appId || !cfg.wizardStepUrl) { return; }
        postWizard(cfg.wizardStepUrl, { step: 5 }, function (response) {
            resetDepForm();
            if (Array.isArray(response.dependencies)) {
                renderDepRows(response.dependencies);
            }
        }, function () {
            if (snapshot !== undefined) { $depBody.html(snapshot); }
        });
    }

    $depBody.on('click', '.w3a-dep-remove', function () {
        var $tr = jQuery(this).closest('tr[data-dep-row]');
        if (depEditing !== null && String($tr.attr('data-index')) === String(depEditing)) {
            resetDepForm();
        }
        var snapshot = $depBody.html();
        $tr.remove();
        reindexDepRows();
        persistDepRows(snapshot);
    });

    $depBody.on('click', '.w3a-dep-edit', function () {
        var $tr = jQuery(this).closest('tr[data-dep-row]');
        depEditing = $tr.attr('data-index');
        setDepType($tr.attr('data-dep-type') || 'R');
        setDepSelect($tr.attr('data-dep-id') || '');
        jQuery('#w3aDepMin').val($tr.attr('data-min') || '');
        jQuery('#w3aDepMax').val($tr.attr('data-max') || '');
        jQuery('#depNote').val($tr.attr('data-notes') || '');
        jQuery('#depCount').text(String(jQuery('#depNote').val() || '').length);
        jQuery('#w3aDepFormTitle').text('Edit Dependency');
        jQuery('#w3aDepAddLabel').text('Update Dependency');
        jQuery('#w3aDepCancel').removeClass('d-none');
        clearClientErrors(jQuery('#w3aDepSelect').closest('.card-body'));
    });

    jQuery('#w3aDepCancel').on('click', function () {
        resetDepForm();
    });

    jQuery('#w3aDepAdd').on('click', function () {
        var $typeBtn = jQuery('#w3aDepType .w3a-segbtn.is-active').first();
        var depType = $typeBtn.attr('data-dep-type') || 'R';
        var depLabel = $typeBtn.attr('data-dep-label') || depTypes[depType] || depType;
        var badgeClass = $typeBtn.attr('data-dep-class') || depBadges[depType] || 'bg-secondary-subtle text-secondary';
        var $opt = jQuery('#w3aDepSelect option:selected');
        var depId = parseInt($opt.val(), 10);
        if (!depId) {
            showFieldError(jQuery('#w3aDepSelect'), 'Select a dependency W3App.');
            return;
        }
        clearClientErrors(jQuery('#w3aDepSelect').closest('.card-body'));
        if (cfg.w3appId && depId === parseInt(cfg.w3appId, 10)) {
            showFieldError(jQuery('#w3aDepSelect'), 'A W3App cannot depend on itself.');
            return;
        }
        if (existingDepIds(depEditing)[depId]) {
            showFieldError(jQuery('#w3aDepSelect'), 'This dependency is already in the list.');
            return;
        }
        var minV = trimVal('#w3aDepMin');
        var maxV = trimVal('#w3aDepMax');
        if (versionAbove(minV, maxV)) {
            showFieldError(jQuery('#w3aDepMin'), 'The minimum version cannot be higher than the maximum version.');
            return;
        }
        var row = {
            dependency_w3app_id: depId,
            dependency_type: depType,
            type_label: depLabel,
            badge: badgeClass,
            title: $opt.attr('data-title') || $opt.text(),
            code: $opt.attr('data-code') || '',
            minimum_version: minV,
            maximum_version: maxV,
            notes: trimVal('#depNote')
        };
        var snapshot = $depBody.html();
        if (depEditing !== null) {
            var $existing = $depBody.find('tr[data-dep-row]').filter(function () {
                return String(jQuery(this).attr('data-index')) === String(depEditing);
            });
            $existing.replaceWith(depRowHtml(row, parseInt(depEditing, 10) || 0));
        } else {
            var idx = $depBody.find('tr[data-dep-row]').length;
            jQuery('#w3aDepEmpty').remove();
            $depBody.append(depRowHtml(row, idx));
        }
        reindexDepRows();
        if (cfg.w3appId && cfg.wizardStepUrl) {
            persistDepRows(snapshot);
        } else {
            resetDepForm();
        }
    });

    function bindSwitch($sw, $hidden) {
        if (!$sw.length || !$hidden.length) { return; }
        $sw.on('click', function () {
            var on = !$sw.hasClass('is-on');
            $sw.toggleClass('is-on', on).attr('aria-checked', on ? 'true' : 'false');
            $hidden.val(on ? '1' : '0');
        });
    }
    bindSwitch(jQuery('#swIsCore'), jQuery('#fIsCore'));
    bindSwitch(jQuery('#swIsFeatured'), jQuery('#fIsFeatured'));

    function bindCount(inputSel, outSel) {
        var $el = jQuery(inputSel);
        var $out = jQuery(outSel);
        if (!$el.length || !$out.length) { return; }
        var sync = function () { $out.text(String($el.val() || '').length); };
        $el.on('input', sync);
        sync();
    }
    bindCount('#shortDesc', '#shortCount');
    bindCount('#depNote', '#depCount');

    function escapeHtml(s) {
        return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/"/g, '&quot;');
    }

    function updateGroupCounts() {
        jQuery('.w3a-tr--grp .w3a-gcount').each(function () {
            var $gc = jQuery(this);
            var $grpInput = $gc.closest('.w3a-tr').find('.w3a-cat-grp');
            var target = $grpInput.attr('data-target');
            if (!target) { return; }
            $gc.text(String(jQuery('#' + target + ' .w3a-cat:checked').length));
        });
    }

    function syncGroup(groupId) {
        if (!groupId) { return; }
        var $group = jQuery('#' + groupId);
        if (!$group.length) { return; }
        var $all = $group.find('.w3a-cat');
        var checked = $group.find('.w3a-cat:checked').length;
        var $grp = jQuery('.w3a-cat-grp[data-target="' + groupId + '"]');
        if ($grp.length) {
            $grp.prop('checked', checked > 0 && checked === $all.length);
            $grp.prop('indeterminate', checked > 0 && checked < $all.length);
        }
        updateGroupCounts();
    }

    function syncCatSortOrders() {
        $selList.find('.w3a-sel-row').each(function (idx) {
            jQuery(this).find('.w3a-cat-sort').val(String(idx));
        });
    }

    function applyPrimaryFromFirstSorted() {
        var $first = $selList.find('.w3a-sel-row').first();
        if (!$first.length) { return; }
        var name = $first.attr('data-cat');
        jQuery('.w3a-cat').removeAttr('data-primary');
        jQuery('.w3a-cat').filter(function () {
            return jQuery(this).attr('data-name') === name;
        }).attr('data-primary', '1');
        $selList.find('.w3a-pill--primary').remove();
        jQuery('<span class="w3a-pill w3a-pill--primary">Primary</span>').insertBefore($first.find('.w3a-del'));
    }

    function initCatSelSortable() {
        if (!$selList.length || !jQuery.fn.sortable) { return; }
        if ($selList.hasClass('ui-sortable')) {
            $selList.sortable('destroy');
        }
        if (!$selList.find('.w3a-sel-row').length) { return; }
        $selList.sortable({
            handle: '.w3a-handle',
            axis: 'y',
            cursor: 'grabbing',
            opacity: 0.9,
            placeholder: 'w3a-sel-placeholder',
            forcePlaceholderSize: true,
            tolerance: 'pointer',
            update: function () {
                applyPrimaryFromFirstSorted();
                syncCatSortOrders();
            }
        }).disableSelection();
    }

    function buildSelectedList() {
        if (!$selList.length) { return; }
        $selList.empty();
        var $checked = jQuery('#w3aCatTree .w3a-cat:checked');
        jQuery('#w3aCatCount').text(String($checked.length));
        $checked.each(function () {
            var $box = jQuery(this);
            var name = $box.attr('data-name') || '';
            var path = $box.attr('data-path') || '';
            var pathLine = path
                ? '<small>' + escapeHtml(path) + ' &rarr; ' + escapeHtml(name) + '</small>'
                : '<small>' + escapeHtml(name) + '</small>';
            var primary = $box.attr('data-primary') === '1'
                ? '<span class="w3a-pill w3a-pill--primary">Primary</span>'
                : '';
            $selList.append(
                jQuery('<div class="w3a-sel-row"></div>').attr('data-cat', name).html(
                    '<i class="fa-solid fa-grip-vertical w3a-handle" aria-hidden="true"></i>' +
                    '<span class="w3a-sel-tx"><b>' + escapeHtml(name) + '</b>' + pathLine + '</span>' +
                    primary +
                    '<input type="number" class="form-control form-control-sm w3a-cat-sort" name="category_map_sort_order[' + escapeHtml($box.val()) + ']" min="0" value="0" aria-label="Category map sort order" style="width:4rem" title="Sort order">' +
                    '<button class="w3a-del" type="button" title="Remove" data-uncheck="' + escapeHtml(name) + '"><i class="icon-trash"></i></button>'
                )
            );
        });
        syncCatSortOrders();
        updateGroupCounts();
        initCatSelSortable();
    }

    $selList.on('click', '.w3a-del[data-uncheck]', function () {
        var n = jQuery(this).attr('data-uncheck');
        jQuery('.w3a-cat').filter(function () {
            return jQuery(this).attr('data-name') === n;
        }).each(function () {
            var $c = jQuery(this);
            $c.prop('checked', false);
            syncGroup($c.attr('data-group'));
        });
        buildSelectedList();
    });

    jQuery('#w3aCatTree').on('change', '.w3a-cat', function () {
        var $box = jQuery(this);
        syncGroup($box.attr('data-group'));
        buildSelectedList();
    });

    jQuery('#w3aCatTree').on('change', '.w3a-cat-grp', function () {
        var $grp = jQuery(this);
        var target = $grp.attr('data-target');
        jQuery('#' + target + ' .w3a-cat').prop('checked', $grp.prop('checked'));
        syncGroup(target);
        buildSelectedList();
    });

    jQuery('#w3aCatTree').on('click', '.w3a-chevbtn[data-target]', function () {
        var $btn = jQuery(this);
        var $block = jQuery('#' + $btn.attr('data-target'));
        if (!$block.length) { return; }
        var collapsed = $block.toggleClass('d-none').hasClass('d-none');
        $btn.find('.chev').toggleClass('icon-chevron-down', !collapsed).toggleClass('icon-chevron-right', collapsed);
        $btn.attr('aria-expanded', collapsed ? 'false' : 'true');
        $btn.closest('.w3a-tr--grp').attr('data-expanded', collapsed ? 'false' : 'true');
    });

    jQuery('#w3aCatTree').on('click', '.w3a-tr--child .w3a-tr-lbl, .w3a-tr--grp .w3a-tr-lbl', function () {
        var $box = jQuery(this).closest('.w3a-tr').find('.w3a-cat');
        if (!$box.length) { return; }
        $box.prop('checked', !$box.prop('checked')).trigger('change');
    });

    function expandCatGroup($block) {
        if (!$block || !$block.length) { return; }
        $block.find('.w3a-tree-children').removeClass('d-none');
        var $btn = $block.find('.w3a-chevbtn[data-target]');
        $btn.attr('aria-expanded', 'true');
        $btn.find('.chev').addClass('icon-chevron-down').removeClass('icon-chevron-right');
        $block.find('.w3a-tr--grp').attr('data-expanded', 'true');
    }

    jQuery('#w3aCatSearch').on('input', function () {
        var q = String(jQuery(this).val() || '').trim().toLowerCase();
        jQuery('#w3aCatTree .w3a-cat-block').each(function () {
            var $block = jQuery(this);
            var anyVisible = false;
            $block.find('.w3a-tr--child').each(function () {
                var $row = jQuery(this);
                var match = q.length === 0 || ($row.text() || '').toLowerCase().indexOf(q) !== -1;
                $row.toggleClass('is-hidden', !match);
                if (match) { anyVisible = true; }
            });
            var $grpRow = $block.find('.w3a-tr--grp');
            if (q.length === 0) {
                $grpRow.removeClass('is-hidden');
                return;
            }
            if (anyVisible) {
                expandCatGroup($block);
                $grpRow.removeClass('is-hidden');
                return;
            }
            var parentMatch = (($block.attr('data-parent') || '').toLowerCase().indexOf(q) !== -1);
            $grpRow.toggleClass('is-hidden', !parentMatch);
            $block.find('.w3a-tr--child').toggleClass('is-hidden', !parentMatch);
            if (parentMatch) { expandCatGroup($block); }
        });
    });

    jQuery('.w3a-tree-children').each(function () {
        syncGroup(this.id);
    });
    buildSelectedList();

    jQuery('#w3aHrTree').on('click', '.w3a-hr-chev[data-target]', function () {
        var $btn = jQuery(this);
        var $block = jQuery('#' + $btn.attr('data-target'));
        if (!$block.length) { return; }
        var collapsed = $block.toggleClass('d-none').hasClass('d-none');
        $btn.find('.chev').toggleClass('icon-chevron-down', !collapsed).toggleClass('icon-chevron-right', collapsed);
        $btn.attr('aria-expanded', collapsed ? 'false' : 'true');
    });

    if (typeof Tagify !== 'undefined') {
        jQuery('#kwTags, #ftTags').each(function () {
            if (this.__tagify) { return; }
            new Tagify(this, {
                dropdown: { enabled: 0 },
                delimiters: ',',
                originalInputValueFormat: function (valuesArr) {
                    return valuesArr.map(function (item) { return item.value; }).join(',');
                }
            });
        });
    }

    goTo(step, false);
}

function AppManager() {
    return {
        init: function () {
            initAppManagerCkeditor();
            initW3appsShell();
            initW3appsCatalogList();
            initW3appsAuthors();
            initW3appsAuthorVerification();
            initW3appsCategories();
            initW3appsThemePresets();
            initW3appsAssets();
            initW3appsVersionForm();
            initW3appsDateTimePickers();
            initW3appsDashboard();
            initW3appsDownloadAnalytics();
            initW3appsSubmissionsDashboard();
            initW3appsDetailChart();
            initW3appsSubmissionDetail();
            initW3appsWizardForm();

            var hash = window.location.hash.replace(/^#/, '');
            if (hash.indexOf('step') === 0 && typeof window.w3appsWizardGoTo === 'function') {
                var n = parseInt(hash.replace('step', ''), 10);
                if (!isNaN(n)) { window.w3appsWizardGoTo(n, false); }
            }
        },
        ajaxLoad: function () {
            initW3appsDefaultSelects(jQuery(document));
            initAppManagerCkeditor();
        }
    };
}

jQuery(document).ready(function () {
    AppManager().init();
});

jQuery(document).ajaxComplete(function () {
    AppManager().ajaxLoad();
});



