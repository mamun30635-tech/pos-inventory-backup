/* Customer-list photo save: shrink on the device, POST a small JPEG, show the
   local thumb at once so Complete does not wait on a second download. */
(function () {
    'use strict';

    var busy = false;
    var MAX_EDGE = 900;
    var JPEG_Q = 0.82;

    function resizeFile(file) {
        return new Promise(function (resolve) {
            if (!file || !file.type || file.type.indexOf('image/') !== 0) {
                resolve(file);
                return;
            }
            var img = new Image();
            var url = URL.createObjectURL(file);
            img.onload = function () {
                var w = img.naturalWidth || img.width || 0;
                var h = img.naturalHeight || img.height || 0;
                var scale = (w < 1 || h < 1) ? 1 : Math.min(1, MAX_EDGE / Math.max(w, h));
                var cw = Math.max(1, Math.round(w * scale));
                var ch = Math.max(1, Math.round(h * scale));
                var canvas = document.createElement('canvas');
                canvas.width = cw;
                canvas.height = ch;
                var ctx = canvas.getContext('2d');
                if (!ctx) {
                    URL.revokeObjectURL(url);
                    resolve(file);
                    return;
                }
                ctx.drawImage(img, 0, 0, cw, ch);
                URL.revokeObjectURL(url);
                canvas.toBlob(function (blob) {
                    if (!blob) {
                        resolve(file);
                        return;
                    }
                    try {
                        resolve(new File([blob], 'customer.jpg', { type: 'image/jpeg' }));
                    } catch (e) {
                        resolve(blob);
                    }
                }, 'image/jpeg', JPEG_Q);
            };
            img.onerror = function () {
                URL.revokeObjectURL(url);
                resolve(file);
            };
            img.src = url;
        });
    }

    function csrfToken() {
        var inp = document.querySelector('#actToggleForm input[name="csrf_token"], #actHideForm input[name="csrf_token"], input[name="csrf_token"]');
        if (inp && inp.value) {
            return inp.value;
        }
        try {
            if (typeof window.AME_CSRF === 'string' && window.AME_CSRF) {
                return window.AME_CSRF;
            }
        } catch (e) {}
        return '';
    }

    function stampOverlayId(id) {
        var overlay = document.getElementById('photoEditOverlay');
        if (overlay && id) {
            overlay.setAttribute('data-id', String(id));
        }
    }

    function customerId() {
        var overlay = document.getElementById('photoEditOverlay');
        var fromOverlay = overlay ? parseInt(overlay.getAttribute('data-id') || '0', 10) : 0;
        if (fromOverlay > 0) {
            return fromOverlay;
        }
        var toggle = document.getElementById('actToggleId');
        if (toggle && toggle.value) {
            var fromToggle = parseInt(toggle.value, 10);
            if (fromToggle > 0) {
                return fromToggle;
            }
        }
        var nameEl = document.getElementById('photoEditName');
        var name = nameEl ? String(nameEl.textContent || '').trim() : '';
        if (name) {
            var cells = document.querySelectorAll('.cus-photo-cell');
            var i;
            for (i = 0; i < cells.length; i++) {
                if (String(cells[i].getAttribute('data-name') || '').trim() === name) {
                    var fromName = parseInt(cells[i].getAttribute('data-id') || '0', 10);
                    if (fromName > 0) {
                        return fromName;
                    }
                }
            }
        }
        return 0;
    }

    function applyFast(id, url) {
        if (typeof window.applyPhotoToCell === 'function') {
            window.applyPhotoToCell(id, url);
            return;
        }
        var cell = document.querySelector('.cus-photo-cell[data-id="' + id + '"]');
        if (!cell) {
            return;
        }
        cell.setAttribute('data-photo', url);
        var thumb = cell.querySelector('.cus-photo-thumb');
        if (!thumb) {
            return;
        }
        Array.prototype.slice.call(thumb.querySelectorAll('img')).forEach(function (n) { n.remove(); });
        var img = document.createElement('img');
        img.alt = '';
        img.width = 40;
        img.height = 40;
        img.src = url;
        thumb.insertBefore(img, thumb.firstChild);
        var letter = thumb.querySelector('.cus-photo-letter');
        if (letter) {
            letter.style.display = 'none';
        }
    }

    function returnToCustomerList() {
        if (typeof window.ameCloseCustomerPopups === 'function') {
            window.ameCloseCustomerPopups('');
        }
        ['photoEditOverlay', 'photoViewOverlay', 'actionSheetOverlay', 'reminderOverlay'].forEach(function (id) {
            var el = document.getElementById(id);
            if (!el) {
                return;
            }
            el.style.setProperty('display', 'none', 'important');
            el.classList.remove('open');
            el.classList.remove('ame-centered-overlay');
        });
        if (typeof window.closePhotoEdit === 'function') {
            window.closePhotoEdit();
        }
        if (typeof window.closePhotoView === 'function') {
            window.closePhotoView();
        }
        if (typeof window.closeActionMenu === 'function') {
            window.closeActionMenu();
        }
        var msgBox = document.getElementById('photoEditMsg');
        if (msgBox) {
            msgBox.innerText = '';
        }
        var fileBox = document.getElementById('photoEditFile');
        if (fileBox) {
            fileBox.value = '';
        }
        if (!/\/modules\/customers\/(index|list)\.php/.test(String(window.location.pathname || ''))) {
            window.location.assign('/modules/customers/index.php');
        }
    }

    function wrapReaders() {
        if (typeof window.readPhotoFromEl === 'function' && !window.readPhotoFromEl.__ameFast) {
            var origRead = window.readPhotoFromEl;
            window.readPhotoFromEl = function (el) {
                var cell = el && el.closest ? el.closest('.cus-photo-cell') : el;
                if (cell) {
                    stampOverlayId(cell.getAttribute('data-id'));
                }
                return origRead(el);
            };
            window.readPhotoFromEl.__ameFast = true;
        }
        if (typeof window.showPhotoEdit === 'function' && !window.showPhotoEdit.__ameFast) {
            var origShow = window.showPhotoEdit;
            window.showPhotoEdit = function () {
                var overlay = document.getElementById('photoEditOverlay');
                if (overlay) {
                    overlay.style.removeProperty('display');
                    overlay.classList.remove('ame-centered-overlay');
                }
                origShow();
                var open = document.querySelector('.cus-photo-cell[data-id]');
                if (open && overlay && !overlay.getAttribute('data-id')) {
                    stampOverlayId(open.getAttribute('data-id'));
                }
            };
            window.showPhotoEdit.__ameFast = true;
        }
        ['closePhotoView', 'closePhotoEdit', 'closeActionMenu'].forEach(function (name) {
            var orig = window[name];
            if (typeof orig !== 'function' || orig.__ameFast) {
                return;
            }
            window[name] = function () {
                orig.apply(this, arguments);
                ['photoViewOverlay', 'photoEditOverlay', 'actionSheetOverlay'].forEach(function (id) {
                    var el = document.getElementById(id);
                    if (!el || el.classList.contains('open')) {
                        return;
                    }
                    el.classList.remove('ame-centered-overlay');
                    el.style.setProperty('display', 'none', 'important');
                });
            };
            window[name].__ameFast = true;
        });
        if (typeof window.showPhotoView === 'function' && !window.showPhotoView.__ameFast) {
            var origView = window.showPhotoView;
            window.showPhotoView = function () {
                var overlay = document.getElementById('photoViewOverlay');
                if (overlay) {
                    overlay.style.removeProperty('display');
                    overlay.classList.remove('ame-centered-overlay');
                }
                origView.apply(this, arguments);
            };
            window.showPhotoView.__ameFast = true;
        }
    }

    function saveFast() {
        wrapReaders();
        var fileInput = document.getElementById('photoEditFile');
        var msg = document.getElementById('photoEditMsg');
        var btn = document.querySelector('#photoEditOverlay .reminder-save-btn');
        var id = customerId();
        if (!id) {
            if (msg) {
                msg.style.color = '#C62828';
                msg.innerText = 'কাস্টমার পাওয়া যায়নি।';
            }
            return;
        }
        stampOverlayId(id);
        if (!fileInput || !fileInput.files || !fileInput.files[0]) {
            if (msg) {
                msg.style.color = '#C62828';
                msg.innerText = 'একটা ছবি সিলেক্ট করুন।';
            }
            return;
        }
        if (busy) {
            return;
        }
        busy = true;
        if (btn) {
            btn.disabled = true;
        }
        if (msg) {
            msg.style.color = '#333';
            msg.innerText = 'ছবি ছোট করে সেভ হচ্ছে...';
        }
        var original = fileInput.files[0];
        var previewUrl = '';
        try {
            previewUrl = URL.createObjectURL(original);
        } catch (e) {
            previewUrl = '';
        }
        if (previewUrl) {
            applyFast(id, previewUrl);
        }
        resizeFile(original).then(function (small) {
            var token = csrfToken();
            var formData = new FormData();
            formData.append('customer_id', String(id));
            formData.append('photo', small, 'customer.jpg');
            formData.append('csrf_token', token);
            return fetch('/cus_photo_save.php', {
                method: 'POST',
                body: formData,
                headers: { 'X-CSRF-Token': token }
            }).then(function (res) { return res.json(); }).then(function (data) {
                if (!data || !data.success) {
                    throw new Error((data && data.message) || 'সেভ হয়নি।');
                }
                if (data.photo_url) {
                    applyFast(id, data.photo_url);
                    var warm = new Image();
                    warm.onload = function () { applyFast(id, data.photo_url); };
                    warm.src = data.photo_url;
                }
                returnToCustomerList();
            });
        }).catch(function (err) {
            if (msg) {
                msg.style.color = '#C62828';
                msg.innerText = '❌ ' + (err && err.message ? err.message : 'সার্ভার এরর।');
            }
        }).then(function () {
            busy = false;
            if (btn) {
                btn.disabled = false;
            }
        });
    }

    function boot() {
        if (!document.getElementById('photoEditFile')) {
            return;
        }
        wrapReaders();
        window.saveCustomerPhoto = saveFast;
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
    window.addEventListener('load', boot);
})();
