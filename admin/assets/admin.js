(() => {
	const csrf = document.body.dataset.csrf;
	const toastBox = document.querySelector('.toast');
	let toastTimer;

	function toast(message, isError = false) {
		clearTimeout(toastTimer);
		toastBox.textContent = message;
		toastBox.classList.toggle('is-error', isError);
		toastBox.classList.add('is-on');
		toastTimer = setTimeout(() => toastBox.classList.remove('is-on'), isError ? 8000 : 3000);
	}
	if (toastBox.dataset.message) toast(toastBox.dataset.message);

	async function send(fields) {
		const body = new FormData();
		body.append('csrf', csrf);
		for (const [name, value] of Object.entries(fields)) body.append(name, value);
		let response, data;
		try {
			response = await fetch(location.href, { method: 'POST', body, headers: { 'X-Requested-With': 'fetch' } });
		} catch {
			throw new Error('No connection. Check your internet and try again.');
		}
		try {
			data = await response.json();
		} catch {
			throw new Error('The server could not finish this. Try again.');
		}
		if (!response.ok) throw new Error(data.error);
		return data;
	}

	/* Ordering: saves by itself, one request at a time so the last order wins. */
	document.querySelectorAll('[data-sort]').forEach((list) => {
		let saving = false;
		let again = false;

		async function save() {
			if (saving) { again = true; return; }
			saving = true;
			try {
				do {
					again = false;
					const items = [...list.children].map((el) => el.dataset.item);
					await send({ action: 'reorder', list: list.dataset.sort, items: JSON.stringify(items) });
				} while (again);
				toast('Order saved.');
			} catch (error) {
				toast('Order not saved. ' + error.message, true);
			}
			saving = false;
		}

		Sortable.create(list, {
			animation: matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 150,
			delay: 200,
			delayOnTouchOnly: true, // so a swipe still scrolls the page
			filter: 'button, form',
			preventOnFilter: false,
			ghostClass: 'is-ghost',
			chosenClass: 'is-lifted',
			onUpdate: save,
		});

		list.addEventListener('click', (event) => {
			const button = event.target.closest('[data-move]');
			if (!button) return;
			const item = button.closest('[data-item]');
			const earlier = button.dataset.move === '-1';
			const other = earlier ? item.previousElementSibling : item.nextElementSibling;
			if (!other) return;
			if (earlier) other.before(item); else other.after(item);
			button.focus();
			save();
		});
	});

	/* Photo uploads, one after another. */
	document.querySelectorAll('[data-upload]').forEach((drop) => {
		const input = drop.querySelector('input');
		const log = document.querySelector('.uploads');
		const sheet = document.querySelector('[data-sort="photos"]');
		const queue = [];
		let running = false;
		let done = 0;

		async function run() {
			running = true;
			done = 0;
			const status = document.createElement('li');
			log.prepend(status);
			while (queue.length) {
				const file = queue.shift();
				status.textContent = `Uploading ${file.name}. ${queue.length} left after this.`;
				try {
					const data = await send({ action: 'photo-upload', id: drop.dataset.upload, photo: file });
					sheet.insertAdjacentHTML('beforeend', data.html);
					done++;
				} catch (error) {
					const failed = document.createElement('li');
					failed.className = 'failed';
					failed.textContent = `${file.name}: ${error.message}`;
					log.append(failed);
				}
			}
			status.remove();
			if (done) toast(done === 1 ? '1 photo added.' : `${done} photos added.`);
			running = false;
		}
		function add(files) {
			if (!files.length) return;
			if (!running) log.replaceChildren();
			queue.push(...files);
			if (!running) run();
		}
		input.addEventListener('change', () => { add([...input.files]); input.value = ''; });
		drop.addEventListener('dragover', (e) => { e.preventDefault(); drop.classList.add('is-over'); });
		drop.addEventListener('dragleave', () => drop.classList.remove('is-over'));
		drop.addEventListener('drop', (e) => {
			e.preventDefault();
			drop.classList.remove('is-over');
			add([...e.dataTransfer.files]);
		});
		addEventListener('beforeunload', (e) => { if (running) e.preventDefault(); });
	});

	document.addEventListener('submit', (event) => {
		const question = event.target.dataset.confirm;
		if (question && !confirm(question)) event.preventDefault();
	});
	document.addEventListener('click', (event) => {
		const opener = event.target.closest('[data-open]');
		if (opener) document.getElementById(opener.dataset.open).showModal();
		if (event.target.closest('[data-close]')) event.target.closest('dialog').close();
	});
})();
