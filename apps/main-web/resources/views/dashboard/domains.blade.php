@php
    $perPageQuery = (int) request('per_page', $domains['pagination']['per_page']);
    $perPageInitial = in_array($perPageQuery, [10, 15, 30], true) ? $perPageQuery : 10;
    $pageInitial = (int) request('page', $domains['pagination']['current_page']);
@endphp

<x-app-layout vite-domains>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Domains') }}
        </h2>
    </x-slot>

    <div
        class="py-12"
        x-data="domainsTable(
            @js($domains['data']),
            @js($domains['pagination']),
            @js(request('search', '')),
            @js($perPageInitial),
            @js($pageInitial),
            @js(__('No domains are loaded for this save. Visit pages or adjust your selection.')),
            @js(__('Could not save content.')),
            @js(auth()->id()),
            @js(route('ajax.domains.overview'))
        )"
        @keydown.escape.window="openMenuRowId = null; if (bulkSaving || overviewSaving || overviewContentLoading) { return; } bulkModalOpen ? closeBulkModal() : closeOverview()"
    >
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-4 sm:p-6">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                        <div class="flex flex-1 flex-col gap-4 sm:flex-row sm:flex-wrap sm:items-end">
                            <div class="w-full sm:w-auto sm:min-w-[12rem] sm:flex-1">
                                <label for="domains-search" class="block text-sm font-medium text-gray-700">{{ __('Search') }}</label>
                                <input
                                    id="domains-search"
                                    type="search"
                                    x-model="search"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                    placeholder="{{ __('Domain or DNS…') }}"
                                    autocomplete="off"
                                    @keydown.enter.prevent="document.getElementById('domains-apply-filter')?.click()"
                                />
                            </div>
                            <div class="w-full sm:w-auto">
                                <label for="domains-per-page" class="block text-sm font-medium text-gray-700">{{ __('Per page') }}</label>
                                <select
                                    id="domains-per-page"
                                    x-model.number="perPage"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                    @change="applyFilters()"
                                >
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                    <option value="30">30</option>
                                </select>
                            </div>
                        </div>
                        <div class="flex w-full min-w-0 shrink-0 flex-row flex-wrap items-end justify-between gap-2 sm:w-auto sm:justify-end lg:items-end">
                            <button
                                id="domains-apply-filter"
                                type="button"
                                class="inline-flex h-[38px] shrink-0 items-center rounded-md border border-transparent bg-gray-800 px-4 text-sm font-semibold uppercase tracking-widest text-white transition hover:bg-gray-700 focus:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:opacity-25"
                                @click="applyFilters()"
                                :disabled="loading"
                            >
                                <span x-show="! loading">{{ __('Apply') }}</span>
                                <span x-cloak x-show="loading">{{ __('Loading…') }}</span>
                            </button>
                            <button
                                type="button"
                                x-show="bulkToolbarButtonVisible"
                                x-cloak
                                data-testid="bulk-content-update"
                                class="inline-flex h-[38px] min-w-0 max-w-full flex-1 items-center justify-center rounded-md border border-transparent bg-indigo-600 px-3 text-center text-sm font-semibold uppercase tracking-widest text-white transition hover:bg-indigo-500 focus:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 sm:flex-initial sm:px-4"
                                @click="openBulkModal()"
                            >
                                {{ __('Bulk Content Update') }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="overflow-x-auto rounded-lg border border-gray-200">
                    <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th scope="col" class="w-12 px-3 py-3 sm:px-4">
                                    <span class="sr-only">{{ __('Select all selectable rows') }}</span>
                                    <input
                                        x-ref="selectAllCheckbox"
                                        type="checkbox"
                                        data-testid="domains-select-all"
                                        class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500"
                                        :checked="allSelectableSelected"
                                        x-effect="if ($refs.selectAllCheckbox) { $refs.selectAllCheckbox.indeterminate = someSelectableSelected && ! allSelectableSelected; }"
                                        @change="toggleSelectAll($event)"
                                        :disabled="! canSelectAcrossCurrentFilter || loading"
                                    />
                                </th>
                                <th scope="col" class="px-3 py-3 font-semibold text-gray-700 sm:px-4">{{ __('Domain') }}</th>
                                <th scope="col" class="hidden min-w-[12rem] max-w-md px-3 py-3 font-semibold text-gray-700 md:table-cell md:px-4">{{ __('Overview') }}</th>
                                <th scope="col" class="px-3 py-3 font-semibold text-gray-700 sm:px-4">{{ __('Has Content') }}</th>
                                <th scope="col" class="w-16 px-3 py-3 text-right font-semibold text-gray-700 sm:px-4">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            <template x-if="rows.length === 0 && ! loading">
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-gray-500">
                                        {{ __('No domains match your filters.') }}
                                    </td>
                                </tr>
                            </template>
                            <template x-for="row in rows" :key="row.id">
                                <tr
                                    class="hover:bg-gray-50"
                                    :data-can-select="row.can_select ? 'true' : 'false'"
                                >
                                    <td class="px-3 py-3 align-top sm:px-4">
                                        <input
                                            type="checkbox"
                                            class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500 disabled:cursor-not-allowed disabled:opacity-50"
                                            :checked="rowChecked(row)"
                                            @change="toggleRow(row, $event)"
                                            :disabled="! row.can_select || loading"
                                        />
                                    </td>
                                    <td class="px-3 py-3 align-top font-medium text-gray-900 sm:px-4">
                                        <span class="break-all" x-text="row.domain"></span>
                                        <div class="mt-2 space-y-1 text-xs text-gray-600 md:hidden">
                                            <template x-for="i in [1,2,3,4]" :key="'ns-m-' + row.id + '-' + i">
                                                <div class="break-all">
                                                    <span class="font-medium" x-text="'nameserver_' + i + ':'"></span>
                                                    <span x-text="' ' + (row['nameserver_' + i] || '')"></span>
                                                </div>
                                            </template>
                                            <div class="break-all">
                                                <span class="font-medium">mx_record:</span>
                                                <span x-text="' ' + (row.mx_record || '')"></span>
                                                <span class="font-medium"> | a_record:</span>
                                                <span x-text="' ' + (row.a_record || '')"></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="hidden max-w-md px-3 py-3 align-top text-xs text-gray-700 sm:text-sm md:table-cell md:px-4">
                                        <div class="max-w-md space-y-1 whitespace-normal break-words">
                                            <template x-for="i in [1,2,3,4]" :key="'ns-' + row.id + '-' + i">
                                                <div class="break-all">
                                                    <span class="font-medium" x-text="'nameserver_' + i + ':'"></span>
                                                    <span x-text="' ' + (row['nameserver_' + i] || '')"></span>
                                                </div>
                                            </template>
                                            <div class="break-all">
                                                <span class="font-medium">mx_record:</span>
                                                <span x-text="' ' + (row.mx_record || '')"></span>
                                                <span class="font-medium"> | a_record:</span>
                                                <span x-text="' ' + (row.a_record || '')"></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-3 py-3 align-top text-gray-800 sm:px-4" x-text="formatHasContent(row)"></td>
                                    <td class="relative px-3 py-3 align-top text-right sm:px-4">
                                        <button
                                            type="button"
                                            class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-gray-300 bg-white text-gray-600 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-1"
                                            :data-testid="'domain-actions-' + row.id"
                                            @click.stop="toggleActionsMenu(row.id)"
                                            :aria-expanded="openMenuRowId === row.id"
                                            aria-haspopup="true"
                                        >
                                            <span class="sr-only">{{ __('Open actions') }}</span>
                                            <span class="inline-flex items-center gap-0.5" aria-hidden="true">
                                                <span class="h-1 w-1 shrink-0 rounded-full bg-current"></span>
                                                <span class="h-1 w-1 shrink-0 rounded-full bg-current"></span>
                                                <span class="h-1 w-1 shrink-0 rounded-full bg-current"></span>
                                            </span>
                                        </button>
                                        <div
                                            x-show="openMenuRowId === row.id"
                                            x-cloak
                                            x-transition
                                            @click.outside="openMenuRowId === row.id ? openMenuRowId = null : null"
                                            class="absolute end-0 z-20 mt-1 w-44 rounded-md bg-white py-1 shadow-lg ring-1 ring-black ring-opacity-5"
                                            style="display: none;"
                                        >
                                            <button
                                                type="button"
                                                class="block w-full px-4 py-2 text-left text-sm text-gray-700 hover:bg-gray-100"
                                                :data-testid="'domain-overview-' + row.id"
                                                @click="openOverview(row)"
                                            >
                                                {{ __('Overview') }}
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-col gap-3 border-t border-gray-200 px-4 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-sm text-gray-600">
                        <span x-show="pagination.total > 0">
                            {{ __('Showing') }}
                            <span x-text="pagination.from"></span>
                            {{ __('to') }}
                            <span x-text="pagination.to"></span>
                            {{ __('of') }}
                            <span x-text="pagination.total"></span>
                            {{ __('domains') }}
                        </span>
                        <span x-show="pagination.total === 0" x-cloak>{{ __('No domains to show.') }}</span>
                    </p>
                    <div class="flex items-center justify-end gap-2">
                        <button
                            type="button"
                            class="inline-flex h-9 w-9 items-center justify-center rounded-md border border-gray-300 bg-white text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50"
                            @click="prevPage()"
                            :disabled="loading || pagination.current_page <= 1"
                            aria-label="{{ __('Previous page') }}"
                        >
                            &lt;
                        </button>
                        <button
                            type="button"
                            class="inline-flex h-9 w-9 items-center justify-center rounded-md border border-gray-300 bg-white text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50"
                            @click="nextPage()"
                            :disabled="loading || pagination.current_page >= pagination.last_page"
                            aria-label="{{ __('Next page') }}"
                        >
                            &gt;
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Overview modal --}}
        <div
            x-show="modalOpen"
            x-cloak
            class="fixed inset-0 z-50 overflow-y-auto px-4 py-6 sm:px-0"
            style="display: none;"
            x-transition.opacity
        >
            <div class="fixed inset-0 bg-gray-500 opacity-75 transition-opacity" @click="! overviewSaving && ! overviewContentLoading && closeOverview()"></div>
            <div class="relative mx-auto flex min-h-full items-center justify-center p-4">
                <div
                    class="w-full max-w-2xl overflow-hidden rounded-2xl bg-white shadow-xl"
                    @click.stop
                    x-show="modalOpen"
                    x-transition
                >
                    <div class="border-b border-gray-200 px-6 py-4">
                        <h3 class="text-lg font-semibold text-gray-900">
                            {{ __('Overview for') }}
                            <strong class="break-all" x-text="activeRow ? activeRow.domain : ''"></strong>
                        </h3>
                    </div>
                    <div class="max-h-[70vh] space-y-4 overflow-y-auto px-6 py-4 text-sm text-gray-800" x-show="activeRow">
                        <div class="grid grid-cols-1 gap-3">
                            <div class="break-all">
                                <span class="font-bold">{{ __('Domain Name:') }}</span>
                                <span class="ms-1" x-text="activeRow ? activeRow.domain : ''"></span>
                            </div>
                            <div class="break-all">
                                <span class="font-bold">{{ __('NameServer 1:') }}</span>
                                <span class="ms-1" x-text="activeRow ? (activeRow.nameserver_1 || '') : ''"></span>
                            </div>
                            <div class="break-all">
                                <span class="font-bold">{{ __('NameServer 2:') }}</span>
                                <span class="ms-1" x-text="activeRow ? (activeRow.nameserver_2 || '') : ''"></span>
                            </div>
                            <div class="break-all">
                                <span class="font-bold">{{ __('NameServer 3:') }}</span>
                                <span class="ms-1" x-text="activeRow ? (activeRow.nameserver_3 || '') : ''"></span>
                            </div>
                            <div class="break-all">
                                <span class="font-bold">{{ __('NameServer 4:') }}</span>
                                <span class="ms-1" x-text="activeRow ? (activeRow.nameserver_4 || '') : ''"></span>
                            </div>
                            <div class="break-all">
                                <span class="font-bold">{{ __('MX Record:') }}</span>
                                <span class="ms-1" x-text="activeRow ? (activeRow.mx_record || '') : ''"></span>
                            </div>
                            <div class="break-all">
                                <span class="font-bold">{{ __('A Record:') }}</span>
                                <span class="ms-1" x-text="activeRow ? (activeRow.a_record || '') : ''"></span>
                            </div>
                            {{-- Content is edited via textarea (plain text). Do not use x-html or {!! !!} for this field — <noscript> does not mitigate XSS when JS is enabled. --}}
                            <div class="min-w-0">
                                <label for="domains-modal-content" class="block font-bold text-gray-900">{{ __('Content:') }}</label>
                                <p
                                    x-show="activeRow && ! activeRow.can_select && activeRow.has_content && Number(activeRow.last_written_by) === currentUserId"
                                    x-cloak
                                    class="mt-2 text-xs text-gray-600"
                                >
                                    {{ __('You already created content for this domain. Further changes are not allowed from this account.') }}
                                </p>
                                <p
                                    x-show="activeRow && ! activeRow.can_select && ! (activeRow.has_content && Number(activeRow.last_written_by) === currentUserId)"
                                    x-cloak
                                    class="mt-2 text-xs text-gray-600"
                                >
                                    {{ __("You cannot edit this domain's content.") }}
                                </p>
                                <p x-show="overviewContentLoading" class="mt-2 text-sm text-gray-600" x-cloak>
                                    {{ __('Loading content…') }}
                                </p>
                                <p x-show="overviewSaveError" x-cloak class="mt-2 rounded-md bg-red-50 px-3 py-2 text-xs text-red-800" x-text="overviewSaveError"></p>
                                <textarea
                                    id="domains-modal-content"
                                    rows="14"
                                    autocomplete="off"
                                    x-model="overviewContent"
                                    :readonly="activeRow ? ! activeRow.can_select : true"
                                    :disabled="overviewSaving || overviewContentLoading"
                                    :class="activeRow && activeRow.can_select && ! overviewSaving && ! overviewContentLoading
                                        ? 'mt-2 w-full resize-y rounded-lg border border-gray-300 bg-white px-3 py-2 font-mono text-xs leading-relaxed text-gray-900 whitespace-pre-wrap break-all focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500 disabled:cursor-not-allowed disabled:bg-gray-50 disabled:opacity-75'
                                        : 'mt-2 w-full resize-y rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 font-mono text-xs leading-relaxed text-gray-900 whitespace-pre-wrap break-all focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500'"
                                ></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 border-t border-gray-200 bg-gray-50 px-6 py-4">
                        <button
                            type="button"
                            class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 shadow-sm hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50"
                            :disabled="overviewSaving || overviewContentLoading"
                            @click="closeOverview()"
                        >
                            {{ __('Close') }}
                        </button>
                        <button
                            type="button"
                            x-show="activeRow && activeRow.can_select"
                            x-cloak
                            class="inline-flex items-center justify-center rounded-md border border-transparent bg-indigo-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white shadow-sm transition hover:bg-indigo-500 focus:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                            :disabled="overviewSaving || overviewContentLoading"
                            @click="saveOverviewContent()"
                        >
                            <span x-show="! overviewSaving">{{ __('Save') }}</span>
                            <span x-cloak x-show="overviewSaving">{{ __('Saving…') }}</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Bulk content update modal --}}
        <div
            x-show="bulkModalOpen"
            x-cloak
            class="fixed inset-0 z-50 overflow-y-auto px-4 py-6 sm:px-0"
            style="display: none;"
            x-transition.opacity
            role="dialog"
            aria-modal="true"
            aria-labelledby="domains-bulk-modal-title"
        >
            <div
                class="fixed inset-0 transition-colors duration-200"
                :class="bulkSaving ? 'bg-gray-950/90' : 'bg-gray-500/75'"
                @click="! bulkSaving && closeBulkModal()"
            ></div>
            <div class="pointer-events-none fixed inset-0 z-[51] flex min-h-full items-center justify-center p-4">
                <div
                    x-show="bulkSaving"
                    x-cloak
                    class="pointer-events-none flex flex-col items-center justify-center gap-4"
                    role="status"
                    aria-live="polite"
                >
                    <svg
                        class="h-14 w-14 shrink-0 animate-spin text-white"
                        xmlns="http://www.w3.org/2000/svg"
                        fill="none"
                        viewBox="0 0 24 24"
                        aria-hidden="true"
                    >
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path
                            class="opacity-75"
                            fill="currentColor"
                            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                        ></path>
                    </svg>
                    <span class="text-sm font-medium text-white/90">{{ __('Saving…') }}</span>
                </div>
                <div
                    class="pointer-events-auto relative w-full max-w-2xl overflow-hidden rounded-2xl bg-white shadow-xl"
                    @click.stop
                    x-show="! bulkSaving"
                    x-transition
                >
                    <div class="border-b border-gray-200 px-6 py-4">
                        <h3 id="domains-bulk-modal-title" class="text-lg font-semibold text-gray-900">
                            {{ __('Domains') }}
                            (<span class="tabular-nums" x-text="previewCountLabel()"></span>)
                        </h3>
                        <p x-show="selectAllActive" x-cloak class="mt-1 text-sm text-gray-600">
                            {{ __('All domains matching your current filters (both networks). Rows you cannot edit are excluded from bulk updates.') }}
                        </p>
                        <p x-show="! selectAllActive" class="mt-1 text-sm text-gray-600">{{ __('Domains you can edit (remove with ×).') }}</p>
                    </div>
                    <div class="max-h-[70vh] space-y-4 overflow-y-auto px-6 py-4 text-sm text-gray-800">
                        <p x-show="isPreviewLoading" class="text-sm text-gray-600">
                            {{ __('Loading domain list…') }}
                        </p>
                        <p x-show="previewError" x-cloak class="rounded-md bg-red-50 px-3 py-2 text-sm text-red-800" x-text="previewError"></p>
                        <p
                            x-show="! isPreviewLoading && ! previewError && previewTotal === 0"
                            x-cloak
                            class="text-sm text-gray-600"
                        >
                            {{ __('No editable domains are included in this bulk update.') }}
                        </p>
                        <div
                            x-show="! isPreviewLoading && previewItems.length > 0"
                            x-cloak
                            class="max-h-64 overflow-y-auto rounded-lg border border-gray-200 bg-gray-50 p-3"
                        >
                            <div class="flex flex-wrap gap-2">
                                <template x-for="(row, idx) in previewItems" :key="'bulk-chip-' + row.id">
                                    <span
                                        class="inline-flex max-w-full items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-medium shadow-sm"
                                        :class="idx % 2 === 0 ? 'border-indigo-200 bg-indigo-100 text-indigo-900' : 'border-slate-300 bg-slate-200 text-slate-900'"
                                    >
                                        <span class="min-w-0 truncate" x-text="row.domain"></span>
                                        <button
                                            type="button"
                                            class="shrink-0 rounded-full p-0.5 leading-none text-current hover:bg-black/10 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                            :aria-label="'{{ e(__('Remove')) }} ' + row.domain"
                                            @click="removeBulkPreviewDomain(row)"
                                        >
                                            <span aria-hidden="true">×</span>
                                        </button>
                                    </span>
                                </template>
                            </div>
                        </div>
                        <p
                            x-show="! isPreviewLoading && previewHasMore && previewTotal > 0"
                            x-cloak
                            class="text-sm text-gray-600"
                        >
                            <span>{{ __('Showing the first') }}</span>
                            <span class="tabular-nums" x-text="previewLimit"></span>
                            <span>{{ __('of') }}</span>
                            <span class="tabular-nums" x-text="previewTotal"></span>
                            <span>{{ __('domains.') }}</span>
                        </p>
                        <div class="min-w-0">
                            <label for="domains-bulk-modal-content" class="block font-bold text-gray-900">{{ __('Content:') }}</label>
                            <textarea
                                id="domains-bulk-modal-content"
                                x-model="bulkContent"
                                rows="14"
                                autocomplete="off"
                                :disabled="bulkSaving || isPreviewLoading"
                                class="mt-2 w-full resize-y rounded-lg border border-gray-300 bg-white px-3 py-2 font-mono text-xs leading-relaxed text-gray-900 whitespace-pre-wrap break-all focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500 disabled:cursor-not-allowed disabled:bg-gray-50 disabled:opacity-75"
                            ></textarea>
                        </div>
                        <p x-show="bulkSaveError" x-cloak class="rounded-md bg-red-50 px-3 py-2 text-sm text-red-800" x-text="bulkSaveError"></p>
                    </div>
                    <div class="flex justify-end gap-2 border-t border-gray-200 bg-gray-50 px-6 py-4">
                        <button
                            type="button"
                            class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 shadow-sm hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50"
                            :disabled="bulkSaving"
                            @click="closeBulkModal()"
                        >
                            {{ __('Close') }}
                        </button>
                        <button
                            type="button"
                            class="inline-flex items-center justify-center rounded-md border border-transparent bg-indigo-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white shadow-sm transition hover:bg-indigo-500 focus:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                            :disabled="bulkSaving || isPreviewLoading || previewError || previewTotal === 0"
                            @click="saveBulkContent()"
                        >
                            {{ __('Save') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div
            class="pointer-events-none fixed top-4 right-4 z-[60] flex w-full max-w-sm flex-col gap-2 sm:w-96"
            data-domains-error-toasts
            aria-live="assertive"
            aria-atomic="true"
        >
            <template x-for="toast in toasts" :key="toast.id">
                <div
                    class="pointer-events-auto flex gap-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-900 shadow-lg"
                    data-testid="domains-error-toast"
                    role="alert"
                >
                    <p class="min-w-0 flex-1 whitespace-pre-wrap break-words" x-text="toast.text"></p>
                    <button
                        type="button"
                        class="shrink-0 rounded p-1 text-red-700 hover:bg-red-100 focus:outline-none focus:ring-2 focus:ring-red-500"
                        @click="dismissToast(toast.id)"
                    >
                        <span class="sr-only">{{ __('Dismiss') }}</span>
                        <span aria-hidden="true">×</span>
                    </button>
                </div>
            </template>
        </div>
    </div>
</x-app-layout>
