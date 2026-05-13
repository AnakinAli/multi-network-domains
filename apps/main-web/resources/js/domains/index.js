import Alpine from 'alpinejs';

const TOAST_AUTO_DISMISS_MS = 5500;

const BULK_PREVIEW_LIMIT = 100;

const MAX_FAILED_BODY_SNIPPET = 400;

/**
 * @param {unknown} errors
 * @returns {string}
 */
function flattenLaravelErrors(errors) {
    if (!errors || typeof errors !== 'object' || Array.isArray(errors)) {
        return '';
    }

    /** @type {string[]} */
    const parts = [];

    for (const value of Object.values(errors)) {
        if (Array.isArray(value)) {
            for (const m of value) {
                if (typeof m === 'string') {
                    parts.push(m);
                }
            }
        } else if (typeof value === 'string') {
            parts.push(value);
        }
    }

    return parts.join(' · ');
}

/**
 * @param {string} body
 * @param {number|undefined} responseStatus
 * @returns {string}
 */
function formatNetworkFailureBody(body, responseStatus) {
    const trimmed = typeof body === 'string' ? body.trim() : '';

    if (trimmed !== '' && (trimmed.startsWith('{') || trimmed.startsWith('['))) {
        try {
            const parsed = JSON.parse(trimmed);

            if (parsed && typeof parsed === 'object' && !Array.isArray(parsed)) {
                const errStr = flattenLaravelErrors(parsed.errors);

                if (errStr) {
                    return typeof parsed.message === 'string' && parsed.message.trim()
                        ? `${parsed.message}: ${errStr}`
                        : errStr;
                }

                if (typeof parsed.message === 'string' && parsed.message.trim()) {
                    return parsed.message;
                }
            }
        } catch {
            // fall through to raw snippet
        }
    }

    if (trimmed !== '') {
        const snippet =
            trimmed.length > MAX_FAILED_BODY_SNIPPET ? `${trimmed.slice(0, MAX_FAILED_BODY_SNIPPET)}…` : trimmed;

        return responseStatus !== undefined ? `HTTP ${responseStatus}: ${snippet}` : snippet;
    }

    return responseStatus !== undefined ? `HTTP ${responseStatus}` : '';
}

/**
 * @param {unknown} data
 * @param {number|undefined} httpStatus
 * @param {string} genericFallback
 * @returns {string}
 */
function formatDomainsSaveError(data, httpStatus, genericFallback) {
    const fallback = genericFallback || 'Save failed';

    if (!data || typeof data !== 'object') {
        return fallback;
    }

    /** @type {Record<string, unknown>} */
    const payload = data;

    const errorsStr = flattenLaravelErrors(payload.errors);

    if (errorsStr) {
        const msg =
            typeof payload.message === 'string' && payload.message.trim()
                ? `${payload.message}: ${errorsStr}`
                : errorsStr;

        return msg;
    }

    if (Array.isArray(payload.failed_domains) && payload.failed_domains.length > 0) {
        /** @type {string[]} */
        const lines = [];

        for (const entry of payload.failed_domains) {
            if (!entry || typeof entry !== 'object' || Array.isArray(entry)) {
                continue;
            }

            /** @type {Record<string, unknown>} */
            const row = entry;
            const id = typeof row.id === 'string' ? row.id.trim() : '';
            const msgPart = typeof row.message === 'string' ? row.message.trim() : '';

            if (id && msgPart) {
                lines.push(`${id}: ${msgPart}`);
            } else if (msgPart) {
                lines.push(msgPart);
            } else if (id) {
                lines.push(id);
            }
        }

        if (lines.length > 0) {
            const head =
                typeof payload.message === 'string' && payload.message.trim() ? `${payload.message}\n` : '';

            return `${head}${lines.join('\n')}`.trim();
        }
    }

    if (httpStatus === 502 && payload.failed && typeof payload.failed === 'object' && !Array.isArray(payload.failed)) {
        /** @type {Record<string, unknown>} */
        const failed = payload.failed;
        const labels = { api_1: 'API 1', api_2: 'API 2' };

        /** @type {string[]} */
        const blocks = [];

        for (const [key, info] of Object.entries(failed)) {
            if (!info || typeof info !== 'object' || Array.isArray(info)) {
                continue;
            }

            /** @type {Record<string, unknown>} */
            const detail = info;
            const status = typeof detail.status === 'number' ? detail.status : undefined;
            const body = typeof detail.body === 'string' ? detail.body : '';
            const label = labels[key] ?? key;
            const text = formatNetworkFailureBody(body, status);

            blocks.push(text ? `${label}: ${text}` : `${label}: ${status !== undefined ? `HTTP ${status}` : 'request failed'}`);
        }

        if (blocks.length > 0) {
            const head =
                typeof payload.message === 'string' && payload.message.trim() ? `${payload.message}\n` : '';

            return `${head}${blocks.join('\n')}`.trim();
        }
    }

    if (typeof payload.message === 'string' && payload.message.trim()) {
        return payload.message;
    }

    return fallback;
}

Alpine.data(
    'domainsTable',
    (
        initialRows,
        initialPagination,
        initialSearch = '',
        initialPerPage = 10,
        initialPage = 1,
        emptyBulkSaveIdsMessage = '',
        bulkSaveFailedMessage = '',
        currentUserId = null,
        overviewEndpoint = '/ajax/domains/overview',
    ) => ({
        currentUserId: currentUserId === null || currentUserId === undefined ? null : Number(currentUserId),
        overviewEndpoint:
            typeof overviewEndpoint === 'string' && overviewEndpoint.trim() !== '' ? overviewEndpoint : '/ajax/domains/overview',
            rows: initialRows,
            pagination: initialPagination,
            search: initialSearch ?? '',
            perPage: [10, 15, 30].includes(Number(initialPerPage)) ? Number(initialPerPage) : 10,
            page: Math.max(1, Number(initialPage) || 1),
            loading: false,
            selectedIds: [],
            selectedDomainById: {},
            selectAllActive: false,
            selectAllExcludedIds: [],
            activeRow: null,
            modalOpen: false,
            overviewContent: '',
            overviewContentLoading: false,
            overviewSaving: false,
            overviewSaveError: '',
            bulkModalOpen: false,
            isPreviewLoading: false,
            previewError: '',
            /** @type {{ id: string, domain: string }[]} */
            previewItems: [],
            previewTotal: 0,
            previewHasMore: false,
            previewLimit: BULK_PREVIEW_LIMIT,
            previewRequestId: 0,
            bulkContent: '',
            bulkSaving: false,
            bulkSaveError: '',
            bulkSaveEmptyIdsMessage: emptyBulkSaveIdsMessage,
            bulkSaveGenericError: bulkSaveFailedMessage || 'Save failed',
            openMenuRowId: null,
            toasts: [],
            toastTimers: {},

            init() {
                this.page = this.pagination.current_page ?? this.page;
                this.perPage = this.pagination.per_page ?? this.perPage;
            },

            toastError(text) {
                const s = typeof text === 'string' ? text.trim() : '';

                if (!s) {
                    return;
                }

                const id = `${Date.now()}-${Math.random().toString(36).slice(2, 9)}`;

                this.toasts.push({ id, text: s });
                this.toastTimers[id] = window.setTimeout(() => {
                    this.dismissToast(id);
                }, TOAST_AUTO_DISMISS_MS);
            },

            dismissToast(id) {
                if (this.toastTimers[id]) {
                    window.clearTimeout(this.toastTimers[id]);
                    delete this.toastTimers[id];
                }

                this.toasts = this.toasts.filter((t) => t.id !== id);
            },

            get selectableRows() {
                return this.rows.filter((row) => row.can_select);
            },

            get canSelectAcrossCurrentFilter() {
                return Number(this.pagination.total ?? 0) > 0;
            },

            get allSelectableSelected() {
                if (this.selectAllActive) {
                    return true;
                }

                const selectable = this.selectableRows;

                return selectable.length > 0 && selectable.every((row) => this.rowChecked(row));
            },

            get someSelectableSelected() {
                if (this.selectAllActive) {
                    return false;
                }

                return this.selectableRows.some((row) => this.rowChecked(row)) && !this.allSelectableSelected;
            },

            get bulkToolbarButtonVisible() {
                if (this.selectAllActive) {
                    return this.pagination.total > this.selectAllExcludedIds.length;
                }

                return this.selectedIds.length > 0;
            },

            selectCurrentPageRows() {
                const selectable = this.selectableRows;
                const selectableIds = selectable.map((row) => row.id);

                this.selectedIds = [...new Set([...this.selectedIds, ...selectableIds])];

                for (const row of selectable) {
                    this.selectedDomainById[row.id] = row.domain;
                }
            },

            syncUrl() {
                const url = new URL(window.location.href);

                url.searchParams.set('per_page', String(this.pagination.per_page));
                url.searchParams.set('page', String(this.pagination.current_page));

                if (this.search.trim()) {
                    url.searchParams.set('search', this.search.trim());
                } else {
                    url.searchParams.delete('search');
                }

                window.history.replaceState({}, '', url);
            },

            async fetchDomains({ resetPage = false, resetSelection = false } = {}) {
                if (resetPage) {
                    this.page = 1;
                }

                this.loading = true;

                try {
                    const { data } = await window.axios.get('/ajax/domains', {
                        params: {
                            search: this.search.trim() || undefined,
                            per_page: this.perPage,
                            page: this.page,
                        },
                    });

                    this.rows = data.data;
                    this.pagination = data.pagination;
                    this.page = this.pagination.current_page;
                    this.syncUrl();
                    if (resetSelection) {
                        this.selectedIds = [];
                        this.selectedDomainById = {};
                        this.selectAllActive = false;
                        this.selectAllExcludedIds = [];
                    } else if (this.selectAllActive) {
                        this.selectCurrentPageRows();
                    }
                    this.openMenuRowId = null;
                } finally {
                    this.loading = false;
                }
            },

            applyFilters() {
                return this.fetchDomains({ resetPage: true, resetSelection: true });
            },

            async prevPage() {
                if (this.pagination.current_page <= 1) {
                    return;
                }

                this.page = this.pagination.current_page - 1;
                await this.fetchDomains();
            },

            async nextPage() {
                if (this.pagination.current_page >= this.pagination.last_page) {
                    return;
                }

                this.page = this.pagination.current_page + 1;
                await this.fetchDomains();
            },

            toggleSelectAll(event) {
                const checked = event.target.checked;
                const selectableIds = this.selectableRows.map((row) => row.id);

                if (checked) {
                    this.selectAllActive = true;
                    this.selectAllExcludedIds = [];
                    this.selectCurrentPageRows();
                } else {
                    this.selectAllActive = false;
                    this.selectAllExcludedIds = [];
                    this.selectedIds = this.selectedIds.filter((id) => !selectableIds.includes(id));

                    for (const id of selectableIds) {
                        delete this.selectedDomainById[id];
                    }
                }
            },

            toggleRow(row, event) {
                if (!row.can_select) {
                    return;
                }

                const checked = event.target.checked;

                if (checked) {
                    if (this.selectAllActive && this.selectAllExcludedIds.includes(row.id)) {
                        this.selectAllExcludedIds = this.selectAllExcludedIds.filter((id) => id !== row.id);
                    }

                    if (!this.selectedIds.includes(row.id)) {
                        this.selectedIds.push(row.id);
                    }

                    this.selectedDomainById[row.id] = row.domain;
                } else if (this.selectAllActive) {
                    if (!this.selectAllExcludedIds.includes(row.id)) {
                        this.selectAllExcludedIds.push(row.id);
                    }

                    this.selectedIds = this.selectedIds.filter((id) => id !== row.id);
                    delete this.selectedDomainById[row.id];
                } else {
                    this.selectedIds = this.selectedIds.filter((id) => id !== row.id);
                    delete this.selectedDomainById[row.id];
                }
            },

            rowChecked(row) {
                if (!row.can_select) {
                    return false;
                }

                if (this.selectAllActive) {
                    return !this.selectAllExcludedIds.includes(row.id);
                }

                return this.selectedIds.includes(row.id);
            },

            toggleActionsMenu(rowId) {
                this.openMenuRowId = this.openMenuRowId === rowId ? null : rowId;
            },

            async overviewFetchContent(compositeId) {
                const { data } = await window.axios.get(this.overviewEndpoint, {
                    params: { id: compositeId },
                });

                const raw = data && typeof data === 'object' && !Array.isArray(data) ? data.content : undefined;

                return typeof raw === 'string' ? raw : '';
            },

            async openOverview(row) {
                this.closeBulkModal();
                this.activeRow = row;
                this.overviewContent = '';
                this.overviewSaveError = '';
                this.modalOpen = true;
                this.openMenuRowId = null;
                this.overviewContentLoading = true;

                const rowId = row?.id;

                if (!rowId) {
                    this.overviewContentLoading = false;

                    return;
                }

                try {
                    this.overviewContent = await this.overviewFetchContent(rowId);
                } catch (error) {
                    const errData = error.response?.data;
                    const status = error.response?.status;
                    const msg = formatDomainsSaveError(errData, status, this.bulkSaveGenericError);

                    this.toastError(msg);
                    this.closeOverview();
                } finally {
                    this.overviewContentLoading = false;
                }
            },

            closeOverview() {
                if (this.overviewSaving) {
                    return;
                }

                this.modalOpen = false;
                this.activeRow = null;
                this.overviewContent = '';
                this.overviewContentLoading = false;
                this.overviewSaveError = '';
            },

            async saveOverviewContent() {
                if (this.overviewSaving || !this.activeRow?.can_select) {
                    return;
                }

                const rowId = this.activeRow.id;
                this.overviewSaving = true;
                this.overviewSaveError = '';

                try {
                    await window.axios.post('/ajax/domains/bulk-content', {
                        content: this.overviewContent,
                        domain_ids: [rowId],
                    });

                    await this.fetchDomains();
                    const refreshed = this.rows.find((r) => r.id === rowId);

                    if (refreshed) {
                        this.activeRow = refreshed;
                        try {
                            this.overviewContent = await this.overviewFetchContent(rowId);
                        } catch {
                            this.closeOverview();
                        }
                    } else {
                        this.closeOverview();
                    }
                } catch (error) {
                    const data = error.response?.data;
                    const status = error.response?.status;
                    const msg = formatDomainsSaveError(data, status, this.bulkSaveGenericError);

                    this.overviewSaveError = msg;
                    this.toastError(msg);
                } finally {
                    this.overviewSaving = false;
                }
            },

            async openBulkModal() {
                if (!this.bulkToolbarButtonVisible) {
                    return;
                }

                this.closeOverview();
                this.bulkContent = '';
                this.bulkSaveError = '';
                this.previewError = '';
                this.previewItems = [];
                this.previewTotal = 0;
                this.previewHasMore = false;
                this.previewLimit = BULK_PREVIEW_LIMIT;
                this.isPreviewLoading = true;
                this.bulkModalOpen = true;
                this.openMenuRowId = null;
                const requestId = this.previewRequestId + 1;

                this.previewRequestId = requestId;

                const payload = this.selectAllActive
                    ? {
                          select_all: true,
                          search: this.search.trim() || undefined,
                          exclude_domain_ids:
                              this.selectAllExcludedIds.length > 0 ? [...this.selectAllExcludedIds] : undefined,
                      }
                    : {
                          domain_ids: [...this.selectedIds],
                      };

                if (this.selectAllActive) {
                    payload.search = this.search.trim();
                }

                try {
                    const { data } = await window.axios.post('/ajax/domains/bulk-content/preview', {
                        ...payload,
                        preview_limit: BULK_PREVIEW_LIMIT,
                    });

                    if (!this.bulkModalOpen || requestId !== this.previewRequestId) {
                        return;
                    }

                    const rows = Array.isArray(data?.items)
                        ? data.items
                        : Array.isArray(data?.data)
                          ? data.data
                          : [];
                    const domains = rows
                        .filter(
                            (r) =>
                                r &&
                                typeof r === 'object' &&
                                typeof r.id === 'string' &&
                                typeof r.domain === 'string',
                        )
                        .map((r) => ({ id: r.id.trim(), domain: r.domain }));

                    this.previewItems = domains;
                    this.previewTotal =
                        typeof data?.total === 'number'
                            ? data.total
                            : typeof data?.count === 'number'
                              ? data.count
                              : domains.length;
                    this.previewHasMore = Boolean(data?.has_more);
                    this.previewLimit =
                        typeof data?.preview_limit === 'number' ? data.preview_limit : BULK_PREVIEW_LIMIT;
                } catch (error) {
                    if (!this.bulkModalOpen || requestId !== this.previewRequestId) {
                        return;
                    }

                    const errData = error.response?.data;
                    const status = error.response?.status;
                    const msg = formatDomainsSaveError(errData, status, this.bulkSaveGenericError);

                    this.previewError = msg;
                    this.toastError(msg);
                } finally {
                    if (requestId === this.previewRequestId) {
                        this.isPreviewLoading = false;
                    }
                }
            },

            closeBulkModal() {
                this.previewRequestId += 1;
                this.bulkModalOpen = false;
                this.bulkContent = '';
                this.bulkSaveError = '';
                this.isPreviewLoading = false;
                this.previewError = '';
                this.previewItems = [];
                this.previewTotal = 0;
                this.previewHasMore = false;
                this.previewLimit = BULK_PREVIEW_LIMIT;
            },

            removeBulkPreviewDomain(row) {
                const id = row?.id;

                if (!id) {
                    return;
                }

                this.previewItems = this.previewItems.filter((r) => r.id !== id);

                if (this.previewTotal > 0) {
                    this.previewTotal -= 1;
                }
                this.previewHasMore = this.previewTotal > this.previewLimit;

                if (this.selectAllActive) {
                    if (!this.selectAllExcludedIds.includes(id)) {
                        this.selectAllExcludedIds = [...this.selectAllExcludedIds, id];
                    }
                } else {
                    this.selectedIds = this.selectedIds.filter((x) => x !== id);
                    delete this.selectedDomainById[id];
                }
            },

            async saveBulkContent() {
                if (this.bulkSaving) {
                    return;
                }

                if (this.isPreviewLoading || this.previewError) {
                    return;
                }

                if (!this.selectAllActive && this.selectedIds.length === 0) {
                    this.bulkSaveError = this.bulkSaveEmptyIdsMessage;

                    return;
                }

                if (this.previewTotal === 0) {
                    this.bulkSaveError = this.bulkSaveEmptyIdsMessage;

                    return;
                }

                this.bulkSaving = true;
                this.bulkSaveError = '';

                const payload = this.selectAllActive
                    ? {
                          content: this.bulkContent,
                          select_all: true,
                          search: this.search.trim() || undefined,
                          exclude_domain_ids:
                              this.selectAllExcludedIds.length > 0 ? this.selectAllExcludedIds : undefined,
                      }
                    : {
                          content: this.bulkContent,
                          domain_ids: this.selectedIds,
                      };

                if (this.selectAllActive) {
                    payload.search = this.search.trim();
                }

                try {
                    await window.axios.post('/ajax/domains/bulk-content', payload);

                    await this.fetchDomains();
                    this.selectedIds = [];
                    this.selectedDomainById = {};
                    this.selectAllActive = false;
                    this.selectAllExcludedIds = [];
                    this.closeBulkModal();
                } catch (error) {
                    const data = error.response?.data;
                    const status = error.response?.status;
                    const msg = formatDomainsSaveError(data, status, this.bulkSaveGenericError);

                    this.bulkSaveError = msg;
                    this.toastError(msg);
                } finally {
                    this.bulkSaving = false;
                }
            },

            formatHasContent(row) {
                return row.has_content ? 'Yes' : 'No';
            },

            previewCountLabel() {
                if (this.isPreviewLoading) {
                    return '…';
                }

                return String(this.previewTotal);
            },
        }),
);
