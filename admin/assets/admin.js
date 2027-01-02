// Shared admin behaviour. The markup it expects is documented at the top of admin/_layout.php.
(function () {
    'use strict';

    const csrf = document.querySelector('meta[name="csrf"]').content;
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const OFFLINE = 'Could not reach the website. Check your internet connection and try again.';
    const BAD_REPLY = 'The website sent an unexpected reply. Reload the page and try again.';
    const NOT_UPDATED = 'The screen could not update. Reload the page to see the change.';
    const DAMAGED = 'This photo seems to be damaged. Export it again and retry.';

    // Status bar: successes fade after a few seconds, errors stay until dismissed
    const status = document.querySelector('.status');
    let statusTimer;
    function say(message, isError) {
        clearTimeout(statusTimer);
        status.hidden = false;
        status.classList.toggle('is-error', !!isError);
        status.querySelector('button').hidden = !isError;
        status.querySelector('p').textContent = message;
        if (!isError) statusTimer = setTimeout(() => { status.hidden = true; }, 4000);
    }
    status.querySelector('button').addEventListener('click', () => { status.hidden = true; });

    // Talking to action.php
    function form(action, data) {
        const body = new FormData();
        body.append('action', action);
        body.append('csrf', csrf);
        for (const [key, value] of Object.entries(data || {})) body.append(key, value);
        return body;
    }
    let loggedOut = false;
    function readReply(code, text) {
        if (code === 401) {
            loggedOut = true; // also lets the page leave in the middle of an upload
            sessionStorage.setItem('flashError', uploading
                ? 'You were logged out before all the photos were added. Log in and add the missing ones again.'
                : 'You were logged out. Log in and try that again.');
            location.href = '/admin/login';
            throw new Error('You have been logged out. Log in again.');
        }
        let json;
        try { json = JSON.parse(text); } catch (e) { throw new Error(BAD_REPLY); }
        if (!json || !json.ok) throw new Error((json && json.error) || BAD_REPLY);
        return json;
    }
    async function post(action, data) {
        let response, text;
        try {
            response = await fetch('/admin/action.php', { method: 'POST', body: form(action, data), credentials: 'same-origin' });
            text = await response.text();
        } catch (e) {
            throw new Error(OFFLINE);
        }
        return readReply(response.status, text);
    }

    // Re-read the parts of the page marked data-region. False if that failed; it never throws,
    // because the change is already saved and whatever called this still has to finish.
    async function refresh() {
        let html;
        try {
            const response = await fetch(location.href, { credentials: 'same-origin', cache: 'no-store' });
            if (response.redirected) { location.reload(); return true; }
            if (!response.ok) return false;
            html = await response.text();
        } catch (e) {
            return false;
        }
        const fresh = new DOMParser().parseFromString(html, 'text/html');
        document.querySelectorAll('[data-region][id]').forEach((region) => {
            const next = fresh.getElementById(region.id);
            if (next) region.innerHTML = next.innerHTML;
        });
        setUpLists();
        return true;
    }

    // Ordering
    const itemsOf = (list) => Array.from(list.children).filter((el) => el.hasAttribute('data-id'));
    function markEnds(list) {
        const items = itemsOf(list);
        items.forEach((item, i) => {
            const earlier = item.querySelector('[data-move="-1"]');
            const later = item.querySelector('[data-move="1"]');
            if (earlier) earlier.disabled = i === 0;
            if (later) later.disabled = i === items.length - 1;
        });
    }
    let saving = Promise.resolve(); // one save at a time, so quick clicks arrive in order
    function saveOrder(list) {
        markEnds(list);
        const data = { list: list.dataset.sortable, ids: itemsOf(list).map((el) => el.dataset.id).join(',') };
        saving = saving
            .then(() => post('reorder', data))
            .then(() => say('Order saved'))
            .catch((error) => { say('The new order was not saved. ' + error.message, true); return refresh(); });
    }
    function setUpLists() {
        document.querySelectorAll('[data-sortable]').forEach((list) => {
            markEnds(list);
            if (list.dataset.ready || !window.Sortable) return;
            list.dataset.ready = '1';
            window.Sortable.create(list, {
                draggable: '[data-id]',
                handle: '.frame img, .cover-empty, .row-thumb',
                delay: 250,
                delayOnTouchOnly: true, // a swipe still scrolls the page
                touchStartThreshold: 5,
                ghostClass: 'is-ghost',
                animation: reducedMotion ? 0 : 150,
                onEnd: (event) => { if (event.oldIndex !== event.newIndex) saveOrder(list); },
            });
        });
    }
    function move(button) {
        const item = button.closest('[data-id]');
        const list = item.parentElement;
        const items = itemsOf(list);
        const step = Number(button.dataset.move);
        const other = items[items.indexOf(item) + step];
        if (!other) return;
        list.insertBefore(item, step < 0 ? other : other.nextSibling);
        saveOrder(list);
        const still = button.disabled ? item.querySelector('[data-move="' + -step + '"]') : button;
        if (still) still.focus();
    }

    // Confirmation dialog
    const dialog = document.querySelector('.confirm');
    function confirmed(button) {
        dialog.querySelector('h2').textContent = button.dataset.confirm;
        const body = dialog.querySelector('#confirm-body');
        body.textContent = button.dataset.confirmBody || 'This cannot be undone.';
        dialog.querySelector('[value="ok"]').textContent = button.dataset.confirmLabel || 'Delete';
        const item = button.closest('.frame, .row');
        const source = item && item.querySelector('img');
        const photo = dialog.querySelector('.confirm-photo');
        photo.hidden = !source;
        if (source) photo.src = source.currentSrc || source.src;
        dialog.returnValue = '';
        dialog.showModal();
        return new Promise((resolve) => {
            dialog.addEventListener('close', () => resolve(dialog.returnValue === 'ok'), { once: true });
        });
    }

    async function act(button) {
        if (button.dataset.confirm && !(await confirmed(button))) return;
        button.disabled = true;
        try {
            await post(button.dataset.action, JSON.parse(button.dataset.params || '{}'));
        } catch (error) {
            button.disabled = false;
            return say(error.message, true);
        }
        const done = button.dataset.done || (button.dataset.confirm ? 'Deleted' : 'Saved');
        if (button.dataset.redirect) {
            sessionStorage.setItem('flash', done);
            location.href = button.dataset.redirect;
            return;
        }
        if (await refresh()) say(done);
        else say(done + '. ' + NOT_UPDATED, true);
    }

    // A half-finished copy or download still opens, mostly grey, so look for the end of the picture.
    // The same walk as photo_cut_short() in includes/images.php.
    async function cutShort(file) {
        let bytes;
        try { bytes = new Uint8Array(await file.arrayBuffer()); } catch (e) { return false; }
        const view = new DataView(bytes.buffer);
        const length = bytes.length;
        const text = (at) => String.fromCharCode(...bytes.subarray(at, at + 4));
        if (text(0) === 'RIFF' && text(8) === 'WEBP') return view.getUint32(4, true) + 8 > length;
        if (text(1).startsWith('PNG')) {
            for (let at = 8; at + 12 <= length; at += 12 + view.getUint32(at)) {
                if (text(at + 4) === 'IEND') return false;
            }
            return true;
        }
        if (bytes[0] !== 0xff || bytes[1] !== 0xd8) return false; // not a photo: the server says so
        for (let at = 2; (at = bytes.indexOf(0xff, at)) !== -1 && at + 1 < length;) {
            const marker = bytes[at + 1];
            if (marker === 0xd9) return false;
            if (marker === 0xff) at++;
            else if (marker <= 0x01 || (marker >= 0xd0 && marker <= 0xd8)) at += 2;
            else if (at + 4 > length) break;
            else at += 2 + view.getUint16(at + 2);
        }
        return true;
    }

    // Camera photos are shrunk here first, so any size can be added and uploading stays quick.
    // Drawing them also turns them upright and converts their colours to sRGB.
    const UPLOAD_EDGE = 2500; // a little over the largest size the server keeps
    async function shrink(file) {
        if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) return file;
        if (await cutShort(file)) throw new Error(DAMAGED);
        let bitmap;
        try { bitmap = await createImageBitmap(file); } catch (e) { return file; } // the server says what is wrong with it
        const scale = Math.min(1, UPLOAD_EDGE / Math.max(bitmap.width, bitmap.height));
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(bitmap.width * scale) || 1;
        canvas.height = Math.round(bitmap.height * scale) || 1;
        const context = canvas.getContext('2d');
        context.fillStyle = '#fff'; // transparent areas end up white
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.imageSmoothingQuality = 'high';
        context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        bitmap.close();
        const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.92));
        return blob ? new File([blob], file.name.replace(/\.\w+$/, '') + '.jpg', { type: blob.type }) : file;
    }

    // Uploads: one file per request so a big batch never hits the server's size limit
    const MAX_BYTES = 25 * 1024 * 1024;
    let uploading = 0;
    function sendFile(zone, file, progress) {
        return new Promise((resolve, reject) => {
            const body = form(zone.dataset.upload, JSON.parse(zone.dataset.params || '{}'));
            body.append('file', file);
            const request = new XMLHttpRequest();
            request.open('POST', '/admin/action.php');
            request.upload.onprogress = (e) => { if (e.lengthComputable) progress.value = e.loaded / e.total; };
            request.onerror = () => reject(new Error(OFFLINE));
            request.onload = () => {
                try { resolve(readReply(request.status, request.responseText)); } catch (error) { reject(error); }
            };
            request.send(body);
        });
    }
    const queues = new WeakMap();
    function upload(zone, files) {
        let list = zone.querySelector('.uploads');
        if (!list) {
            list = document.createElement('ul');
            list.className = 'uploads';
            list.setAttribute('aria-live', 'polite');
            zone.append(list);
        }
        list.querySelectorAll('.is-error').forEach((row) => row.remove());
        const jobs = Array.from(files, (file) => {
            const row = document.createElement('li');
            row.innerHTML = '<span class="name"></span><span class="result">Waiting</span><progress max="1" value="0"></progress>';
            row.querySelector('.name').textContent = file.name;
            list.append(row);
            return { file, row };
        });
        uploading += jobs.length;
        const run = async () => {
            let added = 0;
            for (const { file, row } of jobs) {
                if (loggedOut) return;
                const result = row.querySelector('.result');
                const progress = row.querySelector('progress');
                result.textContent = 'Preparing';
                try {
                    const small = await shrink(file);
                    if (small.size > MAX_BYTES) throw new Error('This file is over 25 MB. Export a smaller copy and add it again.');
                    result.textContent = 'Uploading';
                    await sendFile(zone, small, progress);
                    result.textContent = 'Added';
                    added++;
                } catch (error) {
                    row.className = 'is-error';
                    result.textContent = error.message;
                }
                progress.remove();
                uploading--;
            }
            const current = added ? await refresh() : true;
            list.querySelectorAll('li:not(.is-error)').forEach((row) => row.remove());
            const failed = jobs.length - added;
            const count = added + (added === 1 ? ' photo added' : ' photos added');
            let message = failed ? count + ', ' + failed + ' not added. The reasons are listed next to the file names.' : count;
            if (!current) message += (failed ? ' ' : '. ') + NOT_UPDATED;
            say(message, failed > 0 || !current);
        };
        queues.set(zone, (queues.get(zone) || Promise.resolve()).then(run));
    }
    window.addEventListener('beforeunload', (e) => { if (uploading && !loggedOut) e.preventDefault(); });

    const hasFiles = (e) => e.dataTransfer && Array.from(e.dataTransfer.types).includes('Files');
    ['dragenter', 'dragover', 'dragleave', 'drop'].forEach((type) => {
        document.addEventListener(type, (e) => {
            if (!hasFiles(e)) return;
            e.preventDefault(); // a file dropped beside the zone must not open in place of the page
            const zone = e.target.closest && e.target.closest('[data-upload]');
            if (!zone) return;
            zone.classList.toggle('is-over', type === 'dragenter' || type === 'dragover' || (type === 'dragleave' && zone.contains(e.relatedTarget)));
            if (type === 'drop') upload(zone, e.dataTransfer.files);
        });
    });

    // The preview shows the chosen file, or goes back to the saved one
    function showChosen(input) {
        const preview = document.getElementById(input.dataset.preview);
        if (preview.dataset.saved === undefined) preview.dataset.saved = preview.getAttribute('src') || '';
        const source = input.files.length ? URL.createObjectURL(input.files[0]) : preview.dataset.saved;
        preview.onerror = () => { preview.hidden = true; };
        preview.hidden = !source;
        if (source) preview.src = source;
    }

    function checkChosen(input) {
        if (input.dataset.maxMb && input.files[0].size > input.dataset.maxMb * 1024 * 1024) {
            input.value = '';
            say(input.dataset.tooLarge, true);
        }
        if (input.dataset.preview) showChosen(input);
    }

    // A photo chosen in a form is swapped for the smaller copy. Saving waits until that is done.
    async function shrinkChosen(input) {
        const button = input.form.querySelector('button.btn-primary');
        const chosen = input.files[0];
        input.form.preparing = (input.form.preparing || 0) + 1;
        button.disabled = true;
        try {
            const small = await shrink(chosen);
            if (input.files[0] !== chosen) return; // another file was picked in the meantime
            if (small !== chosen) {
                const list = new DataTransfer();
                list.items.add(small);
                input.files = list.files;
            }
            checkChosen(input);
        } catch (error) {
            if (input.files[0] !== chosen) return;
            input.value = '';
            if (input.dataset.preview) showChosen(input);
            say(error.message, true);
        } finally {
            if (!--input.form.preparing) button.disabled = false;
        }
    }

    document.addEventListener('change', (e) => {
        const input = e.target;
        if (input.type !== 'file' || !input.files.length) return;
        const zone = input.closest('[data-upload]');
        if (zone) {
            upload(zone, input.files);
            input.value = '';
            return;
        }
        if (input.accept.startsWith('image/')) shrinkChosen(input);
        else checkChosen(input);
    });

    document.addEventListener('click', (e) => {
        const button = e.target.closest('button');
        if (!button) return;
        if (button.dataset.move) move(button);
        else if (button.dataset.action) act(button);
        else if (button.classList.contains('menu-button')) {
            const open = button.getAttribute('aria-expanded') !== 'true';
            button.setAttribute('aria-expanded', open);
            document.getElementById('menu').classList.toggle('is-open', open);
        }
    });

    // Forms with data-busy show that they are working and cannot be sent twice
    document.addEventListener('submit', (e) => {
        const busy = e.target.dataset.busy;
        const button = e.target.querySelector('button.btn-primary');
        if (!busy || !button) return;
        button.dataset.label = button.textContent;
        button.textContent = busy;
        button.disabled = true;
    });
    window.addEventListener('pageshow', (e) => {
        if (!e.persisted) return;
        document.querySelectorAll('button[data-label]').forEach((button) => {
            button.textContent = button.dataset.label;
            button.disabled = false;
        });
    });

    setUpLists();
    const problem = sessionStorage.getItem('flashError');
    const flash = sessionStorage.getItem('flash') || document.body.dataset.flash;
    sessionStorage.removeItem('flash');
    sessionStorage.removeItem('flashError');
    if (problem) say(problem, true);
    else if (flash) say(flash);

    window.admin = { post, say, refresh };
})();
