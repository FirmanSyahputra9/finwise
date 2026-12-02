const states = new WeakMap();
let observer;

function showError(root, state, error) {
    if (state.disposed) return;
    root.querySelector('[data-pdf-crop-loading]').hidden = true;
    root.querySelector('[data-pdf-crop-error]').hidden = false;
    console.error('Could not prepare selected-page PDF preview.', error);
}

async function updatePreview(root, state) {
    if (!state.sourcePdf || state.disposed) return;

    const revision = ++state.revision;
    const pageNumbers = state.selectedPages;
    if (pageNumbers.length < 1 || pageNumbers.length > 50 || pageNumbers.some((page) => page > state.sourcePdf.getPageCount())) {
        showError(root, state, new Error('Selected pages are outside the PDF page count.'));

        return;
    }

    root.querySelector('[data-pdf-crop-loading]').hidden = false;
    root.querySelector('[data-pdf-crop-error]').hidden = true;

    try {
        const { PDFDocument } = await import('pdf-lib');
        const output = await PDFDocument.create();
        const pages = await output.copyPages(state.sourcePdf, pageNumbers.map((page) => page - 1));
        pages.forEach((page) => output.addPage(page));
        const bytes = await output.save();
        if (state.disposed || revision !== state.revision) return;

        const nextUrl = URL.createObjectURL(new Blob([bytes], { type: 'application/pdf' }));
        const previousUrl = state.objectUrl;
        const frame = root.querySelector('[data-pdf-crop-frame]');
        frame.addEventListener('load', () => {
            if (previousUrl) URL.revokeObjectURL(previousUrl);
            root.querySelector('[data-pdf-crop-loading]').hidden = true;
            frame.hidden = false;
        }, { once: true });
        state.objectUrl = nextUrl;
        frame.src = nextUrl;
    } catch (error) {
        showError(root, state, error);
    }
}

function dispose(state) {
    state.disposed = true;
    state.abortController?.abort();
    state.revision++;
    if (state.objectUrl) URL.revokeObjectURL(state.objectUrl);
}

function unmount(root) {
    const state = states.get(root);
    if (!state) return;
    dispose(state);
    states.delete(root);
}

function parsePages(value) {
    return value.split(',').map(Number).filter((page) => Number.isInteger(page) && page > 0);
}

function mount(root) {
    const url = root.dataset.pdfUrl;
    const pagesKey = root.dataset.sourcePages;
    const selectedPages = parsePages(pagesKey);
    const existing = states.get(root);
    if (!url) return;

    if (existing?.url === url) {
        if (existing.pagesKey !== pagesKey) {
            existing.pagesKey = pagesKey;
            existing.selectedPages = selectedPages;
            updatePreview(root, existing);
        } else if (existing.objectUrl && root.querySelector('[data-pdf-crop-frame]').getAttribute('src') !== existing.objectUrl) {
            root.querySelector('[data-pdf-crop-frame]').src = existing.objectUrl;
        }

        return;
    }

    if (existing) dispose(existing);
    const state = {
        url,
        pagesKey,
        selectedPages,
        revision: 0,
        objectUrl: null,
        sourcePdf: null,
        disposed: false,
        abortController: new AbortController(),
    };
    states.set(root, state);
    root.querySelector('[data-pdf-crop-frame]').hidden = true;
    root.querySelector('[data-pdf-crop-loading]').hidden = false;
    root.querySelector('[data-pdf-crop-error]').hidden = true;

    import('pdf-lib').then(async ({ PDFDocument }) => {
        const response = await fetch(url, {
            credentials: 'same-origin',
            signal: state.abortController.signal,
        });
        if (!response.ok) throw new Error(`PDF request failed with HTTP ${response.status}.`);

        const sourceBytes = new Uint8Array(await response.arrayBuffer());
        if (state.disposed) return;
        state.sourcePdf = await PDFDocument.load(sourceBytes);
        await updatePreview(root, state);
    }).catch((error) => {
        if (error?.name !== 'AbortError') showError(root, state, error);
    });
}

export function bindQuizPdfCropPreview() {
    document.querySelectorAll('[data-pdf-crop-preview]').forEach(mount);
    if (observer) return;

    observer = new MutationObserver((mutations) => {
        mutations.forEach((mutation) => {
            if (mutation.type === 'attributes' && mutation.target.matches('[data-pdf-crop-preview]')) {
                mount(mutation.target);
            }
            mutation.addedNodes.forEach((node) => {
                if (node.nodeType !== Node.ELEMENT_NODE) return;
                if (node.matches('[data-pdf-crop-preview]')) mount(node);
                node.querySelectorAll('[data-pdf-crop-preview]').forEach(mount);
            });
            mutation.removedNodes.forEach((node) => {
                if (node.nodeType !== Node.ELEMENT_NODE) return;
                if (node.matches('[data-pdf-crop-preview]')) unmount(node);
                node.querySelectorAll('[data-pdf-crop-preview]').forEach(unmount);
            });
        });
    });
    observer.observe(document.body, {
        childList: true,
        subtree: true,
        attributes: true,
        attributeFilter: ['data-pdf-url', 'data-source-pages'],
    });
}
