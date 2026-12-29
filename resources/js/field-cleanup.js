import { store } from './field-store';

// Shared devices: nothing of one user may be shown to or sent as the next one.
// Unsent entries (and the note that shows them) are kept under their owner's key,
// so no work gets lost or entered twice. A queue of an older version has no owner
// yet: the field app hands it out by appointment.
export async function clearFieldData() {
    const keys = await store.keys();

    await Promise.all(keys.filter((key) => key !== 'queue' && !/^(queue|unconfirmed):/.test(key)).map((key) => store.delete(key)));
    await globalThis.caches?.delete('custovis-field-v1');
}

// Session expired without sign-out: clean up on the first page the next user sees,
// otherwise the offline copy of the field app would still show the previous one.
export async function claimDevice(userId) {
    if ((await store.get('owner')) === userId) return;
    await clearFieldData();
    await store.set('owner', userId);
}

async function sendPending(userId, token) {
    const queue = (await store.get(`queue:${userId}`)) ?? [];
    if (!navigator.onLine || queue.length === 0) return;

    const response = await fetch('/field/sync', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token },
        body: JSON.stringify({ operations: queue.slice(0, 100) }),
    });
    if (response.status !== 202) return;

    const { accepted } = await response.json();
    await store.set(`queue:${userId}`, queue.filter((op) => !accepted.includes(op.id)));
}

const signedIn = document.querySelector('form[data-field-logout]')?.dataset.fieldLogout;
if (signedIn) claimDevice(signedIn).catch(() => {});

document.addEventListener('submit', async (event) => {
    const form = event.target;
    const userId = form.dataset?.fieldLogout;
    // Offline the sign-out fails: the app has to keep working then.
    if (!userId || !navigator.onLine) return;

    event.preventDefault();
    const cleanup = async () => {
        await clearFieldData();
        await sendPending(userId, form.querySelector('[name="_token"]').value);
    };
    // Signing out must work even if storage or network hang.
    await Promise.race([cleanup().catch(() => {}), new Promise((resolve) => setTimeout(resolve, 4000))]);
    form.submit();
});
