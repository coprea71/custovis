import Alpine from 'alpinejs';
import { store } from './field-store';
import { claimDevice } from './field-cleanup';

// Technician PWA (14.md): works offline. Every action is applied locally
// first and queued in IndexedDB; the queue is sent to /field/sync whenever
// the device is online. The server is authoritative — after each sync the
// day data is reloaded, so conflicting local changes are overwritten.

const csrf = () => document.querySelector('meta[name="csrf-token"]').content;
const userId = () => document.querySelector('meta[name="user-id"]').content;
const own = (key) => `${key}:${userId()}`;

Alpine.data('fieldApp', () => ({
    appointments: [],
    queue: [],
    selectedId: null,
    online: navigator.onLine,
    locationConsent: false,
    syncing: false,
    lastSync: null,
    notices: [],
    hint: '',
    cancelling: null,
    // Changes the server has not processed yet (queued job); shown on top of its data.
    unconfirmed: [],
    loads: 0,

    async init() {
        await claimDevice(userId());
        this.queue = (await store.get(own('queue'))) ?? [];
        this.unconfirmed = (await store.get(own('unconfirmed'))) ?? [];
        window.addEventListener('online', () => { this.online = true; this.flush(); });
        window.addEventListener('offline', () => { this.online = false; });
        await this.load();
        await this.adoptLegacyQueue();
        this.flush();
    },

    // Entries of an older version go to the technician whose appointments they name.
    async adoptLegacyQueue() {
        const legacy = (await store.get('queue')) ?? [];
        const mine = legacy.filter((op) => this.appointments.some((a) => a.id === op.appointment_id));
        if (mine.length === 0) return;
        this.queue.push(...mine);
        await store.set(own('queue'), JSON.parse(JSON.stringify(this.queue)));
        await store.set('queue', legacy.filter((op) => !mine.includes(op)));
    },

    get selected() {
        return this.appointments.find((a) => a.id === this.selectedId) ?? null;
    },

    async load() {
        // A slower, older response must not overwrite a newer one.
        const request = ++this.loads;
        try {
            const response = await fetch('/field/today', { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (!response.ok) throw new Error(response.status);
            const data = await response.json();
            if (request !== this.loads) return;
            await store.set(own('today'), data);
            this.apply(data);
        } catch {
            const cached = await store.get(own('today'));
            if (cached && request === this.loads) this.apply(cached);
        }
    },

    partsFor(appointment) {
        const pending = this.unconfirmed.filter((op) => op.type === 'part' && op.appointment_id === appointment.id);
        return [...(appointment.parts ?? []), ...pending.map((op) => op.payload)];
    },

    signedBy(appointment) {
        const pending = this.unconfirmed.filter((op) => op.type === 'signature' && op.appointment_id === appointment.id);
        return pending.at(-1)?.payload.signer_name ?? appointment.signed_by;
    },

    isPending(appointment) {
        return this.unconfirmed.some((op) => op.type === 'signature' && op.appointment_id === appointment.id);
    },

    apply(data) {
        const processed = data.processed_operations ?? [];
        this.unconfirmed = this.unconfirmed.filter((op) => !processed.includes(op.id));
        store.set(own('unconfirmed'), JSON.parse(JSON.stringify(this.unconfirmed)));
        this.appointments = data.appointments;
        this.unconfirmed.forEach((op) => this.overlay(op));
        this.locationConsent = data.location_consent;
        this.lastSync = data.generated_at;
        this.notices = data.recent_results ?? [];
    },

    // Material and signatures are listed by partsFor()/signedBy() instead, so they never double.
    overlay(op) {
        const appointment = this.appointments.find((a) => a.id === op.appointment_id);
        if (!appointment) return;
        if (op.type === 'status') Object.assign(appointment, { state: op.payload.to, state_label: op.payload.label, next_states: [] });
        if (op.type === 'delivery') appointment.delivered = true;
        if (op.type === 'checklist_item') {
            const item = appointment.checklist_items.find((i) => i.id === op.payload.item_id);
            if (item) item.checked = op.payload.checked;
        }
    },

    async enqueue(type, appointmentId, payload, shownPayload = null) {
        const id = crypto.randomUUID();
        this.queue.push({ id, type, appointment_id: appointmentId, payload });
        // Listed before the first await: a reload in between would show the old state.
        if (type !== 'location') {
            // Images and recipient data stay out of this second copy.
            const shown = shownPayload ?? { signature: { signer_name: payload.signer_name }, delivery: {} }[type] ?? payload;
            this.unconfirmed.push({ id, type, appointment_id: appointmentId, payload: shown });
        }
        // Queue first: nothing may be kept as saved that would never be sent.
        await store.set(own('queue'), JSON.parse(JSON.stringify(this.queue)));
        await store.set(own('unconfirmed'), JSON.parse(JSON.stringify(this.unconfirmed)));
        // Alpine proxies cannot be stored in IndexedDB; a throw here would skip the flush below.
        await store.set(own('today'), JSON.parse(JSON.stringify({ appointments: this.appointments, location_consent: this.locationConsent, generated_at: this.lastSync })));
        this.flush();
    },

    async flush() {
        if (!this.online || this.syncing || this.queue.length === 0) return;
        this.syncing = true;
        let sent = false;
        try {
            const response = await fetch('/field/sync', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
                body: JSON.stringify({ operations: this.queue.slice(0, 100) }),
            });
            if (response.status === 202) {
                const { accepted } = await response.json();
                this.queue = this.queue.filter((op) => !accepted.includes(op.id));
                await store.set(own('queue'), JSON.parse(JSON.stringify(this.queue)));
                await this.load();
                sent = accepted.length > 0;
            }
        } catch {
            // still offline or server unreachable: keep the queue for the next attempt
        } finally {
            this.syncing = false;
        }
        if (sent) this.flush();
    },

    requestState(appointment, next) {
        if (next.key === 'cancelled') {
            this.cancelling = { appointment, next };
            return;
        }
        this.changeState(appointment, next);
    },

    confirmCancel() {
        this.changeState(this.cancelling.appointment, this.cancelling.next);
        this.cancelling = null;
    },

    changeState(appointment, next) {
        this.enqueue('status', appointment.id, { from: appointment.state, to: next.key }, { to: next.key, label: next.label });
        appointment.state = next.key;
        appointment.state_label = next.label;
        appointment.next_states = [];
        if (this.locationConsent && ['en_route', 'on_site'].includes(next.key)) this.sendLocation();
    },

    toggleItem(appointment, item) {
        item.checked = !item.checked;
        this.enqueue('checklist_item', appointment.id, { item_id: item.id, checked: item.checked });
    },

    addPart(appointment, form) {
        const data = Object.fromEntries(new FormData(form));
        if (!data.description) return;
        this.enqueue('part', appointment.id, { description: data.description, quantity: Number(data.quantity || 1), unit: data.unit || 'Stk' });
        form.reset();
    },

    sign(appointment, form, canvas) {
        const data = Object.fromEntries(new FormData(form));
        if (!data.signer_name || canvas.dataset.empty !== 'false') {
            this.hint = 'Bitte Name und Unterschrift erfassen.';
            return;
        }
        this.enqueue('signature', appointment.id, { signer_name: data.signer_name, png: canvas.toDataURL('image/png') });
        form.reset();
        clearPad(canvas);
    },

    deliver(appointment, form, canvas) {
        const data = Object.fromEntries(new FormData(form));
        if (!data.delivery_note_number || !data.recipient_name || canvas.dataset.empty !== 'false') {
            this.hint = 'Lieferscheinnummer, Name des Empfängers und Unterschrift sind Pflicht.';
            return;
        }
        this.enqueue('delivery', appointment.id, { ...data, signature: canvas.toDataURL('image/png') });
        appointment.delivered = true;
        form.reset();
        clearPad(canvas);
    },

    sendLocation() {
        navigator.geolocation?.getCurrentPosition(
            (pos) => this.enqueue('location', null, { lat: pos.coords.latitude, lng: pos.coords.longitude }),
            () => {},
            { enableHighAccuracy: false, timeout: 10000 },
        );
    },

    formatTime(iso) {
        return new Date(iso).toLocaleTimeString('de-DE', { hour: '2-digit', minute: '2-digit' });
    },
}));

// Signature pad: plain canvas + pointer events, no dependency.
Alpine.directive('signature-pad', (canvas) => {
    const ctx = canvas.getContext('2d');
    let drawing = false;
    clearPad(canvas);
    const point = (e) => {
        const rect = canvas.getBoundingClientRect();
        return [(e.clientX - rect.left) * (canvas.width / rect.width), (e.clientY - rect.top) * (canvas.height / rect.height)];
    };
    canvas.addEventListener('pointerdown', (e) => { drawing = true; ctx.beginPath(); ctx.moveTo(...point(e)); canvas.setPointerCapture(e.pointerId); });
    canvas.addEventListener('pointermove', (e) => { if (!drawing) return; ctx.lineTo(...point(e)); ctx.stroke(); canvas.dataset.empty = 'false'; });
    canvas.addEventListener('pointerup', () => { drawing = false; });
});

function clearPad(canvas) {
    const ctx = canvas.getContext('2d');
    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    ctx.lineWidth = 2;
    ctx.strokeStyle = '#0f172a';
    canvas.dataset.empty = 'true';
}

window.clearSignaturePad = clearPad;

if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('/field-sw.js', { scope: '/field' });
}

Alpine.start();
