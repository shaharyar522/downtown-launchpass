/* Downtown LaunchPass – admin behaviour (vanilla JS + Bootstrap bundle). */
(function () {
    'use strict';

    // Toast notifications from session flash messages.
    document.querySelectorAll('.toast').forEach(function (el) {
        bootstrap.Toast.getOrCreateInstance(el, { delay: el.classList.contains('text-bg-danger') ? 9000 : 4500 }).show();
    });

    // Mobile sidebar.
    var sidebar = document.querySelector('.sidebar');
    var backdrop = document.querySelector('.sidebar-backdrop');
    document.querySelectorAll('[data-toggle-sidebar]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            sidebar.classList.toggle('show');
            backdrop.classList.toggle('show');
        });
    });
    if (backdrop) {
        backdrop.addEventListener('click', function () { sidebar.classList.remove('show'); backdrop.classList.remove('show'); });
    }

    // Confirmation dialog for any form with data-confirm="message".
    var modalEl = document.getElementById('confirmModal');
    var pendingForm = null;
    if (modalEl) {
        var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (!form.matches('form[data-confirm]') || form.dataset.confirmed === '1') { return; }
            e.preventDefault();
            pendingForm = form;
            modalEl.querySelector('.modal-title').textContent = form.dataset.confirmTitle || 'Please confirm';
            modalEl.querySelector('.confirm-message').textContent = form.dataset.confirm;
            var okBtn = modalEl.querySelector('.confirm-ok');
            okBtn.textContent = form.dataset.confirmButton || 'Confirm';
            okBtn.className = 'btn confirm-ok ' + (form.dataset.confirmClass || 'btn-danger');
            modal.show();
        }, true);
        modalEl.querySelector('.confirm-ok').addEventListener('click', function () {
            if (pendingForm) {
                pendingForm.dataset.confirmed = '1';
                modal.hide();
                if (pendingForm.requestSubmit) { pendingForm.requestSubmit(); } else { pendingForm.submit(); }
            }
        });
    }

    // Prevent double submits on any admin form + show a spinner on the clicked button.
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (e.defaultPrevented || form.hasAttribute('data-no-spinner')) { return; }
        if (form.dataset.submitting === '1') { e.preventDefault(); return; }
        form.dataset.submitting = '1';
        var btn = e.submitter || form.querySelector('[type="submit"]');
        if (btn && btn.tagName === 'BUTTON') {
            // Defer disabling so the clicked button's name/value is still included in the POST.
            setTimeout(function () { btn.disabled = true; }, 0);
            btn.insertAdjacentHTML('afterbegin', '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>');
        }
        setTimeout(function () { form.dataset.submitting = '0'; if (btn) { btn.disabled = false; var s = btn.querySelector('.spinner-border'); if (s) { s.remove(); } } }, 15000);
    });

    // Auto-submit filter selects.
    document.querySelectorAll('[data-autosubmit]').forEach(function (el) {
        el.addEventListener('change', function () { el.form.requestSubmit ? el.form.requestSubmit() : el.form.submit(); });
    });

    // Discount type toggles the input prefix/suffix.
    var dt = document.getElementById('discount_type');
    if (dt) {
        var sync = function () {
            var pct = dt.value === 'percentage', free = dt.value === 'free_item';
            document.getElementById('discount-prefix').classList.toggle('d-none', pct);
            document.getElementById('discount-suffix').classList.toggle('d-none', !pct);
            var valueGroup = document.getElementById('discount-value-group'), itemGroup = document.getElementById('free-item-group');
            if (valueGroup) { valueGroup.classList.toggle('d-none', free); document.getElementById('discount_value').required = !free; }
            if (itemGroup) { itemGroup.classList.toggle('d-none', !free); document.getElementById('free_item_name').required = free; }
        };
        dt.addEventListener('change', sync); sync();
        var itemInput = document.getElementById('free_item_name'), itemPreview = document.getElementById('free-item-preview');
        if (itemInput && itemPreview) {
            itemInput.addEventListener('input', function () { itemPreview.textContent = (itemInput.value || 'ITEM').toUpperCase(); });
        }
    }

    // Voucher "Valid until": show the calendar only for "A different date".
    var expiryOpening = document.getElementById('expiry-opening'), expiryCustom = document.getElementById('expiry-custom'),
        expiryWrap = document.getElementById('expiry-date-wrap'), expiryDate = document.getElementById('voucher_expiry_date');
    if (expiryOpening && expiryCustom && expiryWrap) {
        var syncExpiry = function () {
            expiryWrap.classList.toggle('d-none', !expiryCustom.checked);
            if (expiryCustom.checked && expiryDate) { expiryDate.focus(); }
        };
        expiryOpening.addEventListener('change', syncExpiry);
        expiryCustom.addEventListener('change', syncExpiry);
    }

    // Copy buttons.
    document.querySelectorAll('[data-copy]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var text = btn.getAttribute('data-copy');
            var done = function () { var o = btn.innerHTML; btn.innerHTML = '<i class="bi bi-check2"></i> Copied'; setTimeout(function () { btn.innerHTML = o; }, 1500); };
            if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(text).then(done); }
            else { var t = document.createElement('textarea'); t.value = text; document.body.appendChild(t); t.select(); try { document.execCommand('copy'); done(); } catch (e) { } t.remove(); }
        });
    });
})();
