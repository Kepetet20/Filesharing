let uploadChain = Promise.resolve();
let activeUpload = null;
let cancelledBatches = new Set();
let cancelledItems = new Set();

const postUploadStatus = async (message) => {
    const clients = await self.clients.matchAll({
        includeUncontrolled: true,
        type: 'window',
    });

    clients.forEach((client) => client.postMessage(message));
};

const wait = (milliseconds) => new Promise((resolve) => {
    setTimeout(resolve, milliseconds);
});

const uploadBatch = async ({ batchId, endpoint, token, folderId, items }) => {
    let doneCount = 0;
    let errorCount = 0;
    let cancelledCount = 0;

    for (const item of items) {
        if (cancelledBatches.has(batchId) || cancelledItems.has(item.id)) {
            cancelledCount++;
            await postUploadStatus({
                type: 'UPLOAD_CANCELLED',
                batchId,
                itemId: item.id,
            });
            continue;
        }

        await postUploadStatus({
            type: 'UPLOAD_STARTED',
            batchId,
            itemId: item.id,
        });

        const formData = new FormData();
        formData.append('_token', token);
        if (folderId) {
            formData.append('folder_id', folderId);
        }
        formData.append('files[]', item.file, item.file.name);
        formData.append('relative_paths[]', item.path);
        formData.append('upload_id', item.uploadId);

        let response = null;
        let networkError = null;
        let networkErrorName = null;
        let retryAttempt = 0;

        while (true) {
            if (cancelledBatches.has(batchId) || cancelledItems.has(item.id)) {
                break;
            }

            if (retryAttempt >= 2) {
                await postUploadStatus({
                    type: 'UPLOAD_RETRYING',
                    batchId,
                    itemId: item.id,
                    attempt: retryAttempt,
                    errorName: networkErrorName,
                });
                const delay = Math.min(30000, 1000 * 2 ** (retryAttempt - 1));
                await wait(delay);
            } else if (retryAttempt > 0) {
                const delay = Math.min(30000, 1000 * 2 ** (retryAttempt - 1));
                await wait(delay);
            }

            const controller = new AbortController();
            activeUpload = { batchId, itemId: item.id, controller };

            try {
                response = await fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                    cache: 'no-store',
                    body: formData,
                    signal: controller.signal,
                });

                if (response.ok || response.status < 500) {
                    break;
                }

                networkError = null;
            } catch (error) {
                networkError = error;
                networkErrorName = error.name;

                if (
                    error.name === 'AbortError'
                    || cancelledBatches.has(batchId)
                    || cancelledItems.has(item.id)
                ) {
                    break;
                }
            } finally {
                activeUpload = null;
            }

            retryAttempt++;
        }

        if (cancelledBatches.has(batchId) || cancelledItems.has(item.id)) {
            cancelledCount++;
            await postUploadStatus({
                type: 'UPLOAD_CANCELLED',
                batchId,
                itemId: item.id,
            });
        } else if (response?.ok) {
            doneCount++;
            await postUploadStatus({
                type: 'UPLOAD_DONE',
                batchId,
                itemId: item.id,
            });
        } else if (response && response.status < 500) {
            errorCount++;
            let errorMessage = `HTTP ${response.status}`;

            try {
                const payload = await response.json();
                errorMessage = Object.values(payload.errors || {}).flat()[0] || errorMessage;
            } catch {
                // Keep the HTTP status when the server does not return JSON.
            }

            await postUploadStatus({
                type: 'UPLOAD_ERROR',
                batchId,
                itemId: item.id,
                errorMessage,
            });
        } else {
            errorCount++;
            await postUploadStatus({
                type: 'UPLOAD_ERROR',
                batchId,
                itemId: item.id,
                errorMessage: networkError ? 'Koneksi upload tidak dapat diselesaikan' : `HTTP ${response?.status || 0}`,
            });
        }
    }

    cancelledBatches.delete(batchId);
    items.forEach((item) => cancelledItems.delete(item.id));

    await postUploadStatus({
        type: 'UPLOAD_FINISHED',
        batchId,
        doneCount,
        errorCount,
        cancelledCount,
    });
};

self.addEventListener('install', (event) => {
    event.waitUntil(self.skipWaiting());
});

self.addEventListener('activate', (event) => {
    event.waitUntil(self.clients.claim());
});

self.addEventListener('message', (event) => {
    if (event.data?.type === 'UPLOAD_BATCH') {
        uploadChain = uploadChain.then(() => uploadBatch(event.data));
        event.waitUntil(uploadChain);
    }

    if (event.data?.type === 'UPLOAD_CANCEL') {
        cancelledBatches.add(event.data.batchId);
        if (activeUpload?.batchId === event.data.batchId) {
            activeUpload.controller.abort();
        }
    }

    if (event.data?.type === 'UPLOAD_CANCEL_ITEM') {
        cancelledItems.add(event.data.itemId);
        if (
            activeUpload?.batchId === event.data.batchId
            && activeUpload.itemId === event.data.itemId
        ) {
            activeUpload.controller.abort();
        }
    }
});
