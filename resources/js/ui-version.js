// Pages are kept in several browser caches. When the interface switches between
// v1 and v2, empty them so a slow or offline visit can't bring back the old look.
const STORAGE_KEY = 'chickencare:ui';

function switched(storage, version) {
    try {
        const previous = storage.getItem(STORAGE_KEY) || 'v1';
        storage.setItem(STORAGE_KEY, version);

        return previous !== version;
    } catch {
        return false;
    }
}

function forgetPagesInTab() {
    Object.keys(sessionStorage)
        .filter((key) => key.startsWith('chickencare:skel:'))
        .forEach((key) => sessionStorage.removeItem(key));
}

export async function forgetWorkerPages() {
    if (!('caches' in window)) {
        return;
    }

    const names = await caches.keys();

    await Promise.all(names
        .filter((name) => name.startsWith('chickencare-sw-html-'))
        .map((name) => caches.delete(name)));
}

async function forgetSavedPages() {
    if (!('caches' in window)) {
        return;
    }

    await forgetWorkerPages();

    const names = await caches.keys();

    await Promise.all(names
        .filter((name) => name.startsWith('chickencare-sw-precache-'))
        .map(async (name) => (await caches.open(name)).add(new Request('/offline', { cache: 'reload' }))));
}

export async function syncUiVersion() {
    const layout = document.querySelector('.app-layout');

    if (!layout) {
        return;
    }

    const version = layout.dataset.ui || 'v1';

    // Tab storage and saved pages are tracked apart: other tabs share only the latter.
    if (switched(sessionStorage, version)) {
        forgetPagesInTab();
    }

    if (switched(localStorage, version)) {
        await forgetSavedPages().catch(() => null);
    }
}
