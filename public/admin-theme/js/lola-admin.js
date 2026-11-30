/* Lola admin helpers: toasts, confirm-delete, AJAX forms, theme toggle. */
(function () {
    'use strict';
    var L = window.Lola || {};

    L.toast = function (icon, title) {
        if (!window.Swal) { return alert(title); }
        Swal.fire({ toast: true, position: 'top-end', icon: icon, title: title, showConfirmButton: false, timer: 3500, timerProgressBar: true });
    };

    L.confirm = function (opts) {
        if (!window.Swal) { return Promise.resolve(confirm(opts.text || opts.title)); }
        return Swal.fire(Object.assign({
            icon: 'warning', showCancelButton: true, confirmButtonText: 'Yes, continue',
            confirmButtonColor: '#e11d48', cancelButtonText: 'Cancel', reverseButtons: true
        }, opts)).then(function (r) { return r.isConfirmed; });
    };

    L.request = function (url, method, body) {
        var headers = { 'X-CSRF-TOKEN': L.csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
        var init = { method: method || 'GET', headers: headers, credentials: 'same-origin' };
        if (body instanceof FormData) { init.body = body; }
        else if (body) { headers['Content-Type'] = 'application/json'; init.body = JSON.stringify(body); }
        return fetch(url, init).then(function (res) {
            return res.json().catch(function () { return {}; }).then(function (data) {
                if (!res.ok) {
                    var msg = data.message || 'Something went wrong (' + res.status + ').';
                    if (data.errors) { msg = Object.values(data.errors).flat().join('\n'); }
                    throw new Error(msg);
                }
                return data;
            });
        });
    };

    // Flash messages from the server
    document.addEventListener('DOMContentLoaded', function () {
        var f = L.flash || {};
        if (f.success) L.toast('success', f.success);
        if (f.error) L.toast('error', f.error);
        if (f.warning) L.toast('warning', f.warning);
        if (f.info) L.toast('info', f.info);
        if (L.reopen && window.bootstrap) {
            var m = document.getElementById(L.reopen);
            if (m) bootstrap.Modal.getOrCreateInstance(m).show();
        }
    });

    // <button data-delete-url="/tag/5" data-name="Summer"> — deletes via AJAX and removes the row
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-delete-url]');
        if (!btn) return;
        e.preventDefault();
        var name = btn.getAttribute('data-name') || 'this item';
        L.confirm({ title: 'Delete ' + name + '?', text: btn.getAttribute('data-confirm-text') || 'This cannot be undone.', confirmButtonText: 'Delete' }).then(function (ok) {
            if (!ok) return;
            btn.disabled = true;
            L.request(btn.getAttribute('data-delete-url'), 'DELETE').then(function (data) {
                if (data && data.success === false) throw new Error(data.message || 'Could not delete.');
                var row = btn.closest('[data-row]') || btn.closest('tr');
                if (row) { row.style.transition = 'opacity .3s'; row.style.opacity = 0; setTimeout(function () { row.remove(); }, 300); }
                if (window.Swal && data && data.archived) { Swal.fire({ icon: 'info', title: 'Archived', text: data.message }); } else { L.toast('success', (data && data.message) || 'Deleted.'); }
                if (btn.hasAttribute('data-reload')) setTimeout(function () { location.reload(); }, 600);
            }).catch(function (err) { btn.disabled = false; L.toast('error', err.message); });
        });
    });

    // <form data-confirm="Are you sure?"> — asks before submitting normally
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form.hasAttribute('data-confirm') || form.dataset.confirmed) return;
        e.preventDefault();
        L.confirm({ title: form.getAttribute('data-confirm'), icon: 'question', confirmButtonColor: '#0d9488' }).then(function (ok) {
            if (ok) { form.dataset.confirmed = '1'; form.submit(); }
        });
    });

    // One modal for add + edit.
    //   Add:  <button data-create data-action="/tag" data-title="New tag" data-bs-toggle="modal" data-bs-target="#m">
    //   Edit: <button data-edit='{"name":"x"}' data-action="/tag/1" data-title="Edit tag" data-bs-toggle="modal" data-bs-target="#m">
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-edit],[data-create]');
        if (!btn) return;
        var modal = document.querySelector(btn.getAttribute('data-bs-target'));
        if (!modal) return;
        var isEdit = btn.hasAttribute('data-edit');
        var data = {};
        try { data = JSON.parse(btn.getAttribute('data-edit') || '{}'); } catch (err) {}
        var form = modal.querySelector('form');
        if (form) {
            if (!isEdit) form.reset();
            if (btn.getAttribute('data-action')) form.action = btn.getAttribute('data-action');
            var m = form.querySelector('input[name="_method"]');
            if (m) m.value = isEdit ? 'PUT' : 'POST';
            form.querySelectorAll('[data-preview]').forEach(function (img) { img.src = data._image || img.getAttribute('data-default') || ''; });
        }
        var t = modal.querySelector('.modal-title');
        if (t && btn.getAttribute('data-title')) t.textContent = btn.getAttribute('data-title');
        Object.keys(data).forEach(function (k) {
            var field = modal.querySelector('[name="' + k + '"]');
            if (!field) return;
            if (field.type === 'checkbox') field.checked = !!data[k];
            else field.value = data[k] == null ? '' : data[k];
        });
    });

    // Client-side table filter: <input data-table-filter="#tableId">
    document.addEventListener('input', function (e) {
        var input = e.target.closest('[data-table-filter]');
        if (!input) return;
        var q = input.value.toLowerCase().trim();
        document.querySelectorAll(input.getAttribute('data-table-filter') + ' tbody tr').forEach(function (tr) {
            if (tr.hasAttribute('data-empty')) return;
            tr.style.display = !q || tr.textContent.toLowerCase().indexOf(q) > -1 ? '' : 'none';
        });
    });

    // Light / dark toggle (uses the portal theme engine when present)
    document.addEventListener('DOMContentLoaded', function () {
        var btn = document.getElementById('theme-toggle-btn');
        var icon = document.getElementById('theme-icon');
        function sync() {
            var dark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
            if (icon) icon.className = (dark ? 'ri-sun-line' : 'ri-moon-line') + ' fs-3xl';
        }
        if (btn) btn.addEventListener('click', function () {
            var dark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
            if (window.PortalTheme) window.PortalTheme.setMode(dark ? 'light' : 'dark');
            else { document.documentElement.setAttribute('data-bs-theme', dark ? 'light' : 'dark'); try { localStorage.setItem('app-theme', dark ? 'light' : 'dark'); } catch (e) {} }
            sync();
        });
        document.addEventListener('portal-theme-change', sync);
        sync();

        var topBtn = document.getElementById('back-to-top');
        if (topBtn) {
            window.addEventListener('scroll', function () { topBtn.classList.toggle('show', window.scrollY > 200); });
            topBtn.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: 'smooth' }); });
        }
    });

    window.Lola = L;
})();
