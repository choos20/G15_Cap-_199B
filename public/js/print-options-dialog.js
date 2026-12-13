window.ProjectLinkReportColumns = window.ProjectLinkReportColumns || {};
window.ProjectLinkReportColumns.useColumnSelection = function useColumnSelection(reportKey, role, ids, defaultSelected = ids) {
    const key = `report-columns:${role || 'guest'}:${reportKey || 'report'}`;
    const validIds = [...ids];
    let value = new Set((Array.isArray(defaultSelected) && defaultSelected.length ? defaultSelected : validIds)
        .filter(id => validIds.includes(id)));

    try {
        const saved = JSON.parse(window.localStorage.getItem(key) || 'null');
        if (Array.isArray(saved)) {
            const filtered = saved.filter(id => validIds.includes(id));
            if (filtered.length) value = new Set(filtered);
        }
    } catch {
        // Storage can be unavailable in private browsing or restricted contexts.
    }

    return {
        get: () => [...value],
        set: next => { value = new Set(next.filter(id => validIds.includes(id))); },
        save: () => {
            try {
                window.localStorage.setItem(key, JSON.stringify([...value]));
            } catch {
                // A print/export action should still work when storage is unavailable.
            }
        },
    };
};

(() => {
    const dialog = document.querySelector('[data-print-options-dialog]');
    if (!dialog) return;

    let config = {};
    try {
        config = JSON.parse(dialog.dataset.printOptionsConfig || '{}');
    } catch {
        config = {};
    }

    const columns = Array.isArray(config.columns) ? config.columns : [];
    const ids = columns.map(column => column.id);
    const form = dialog.querySelector('[data-print-options-form]');
    const groups = dialog.querySelector('[data-print-options-groups]');
    const count = dialog.querySelector('[data-print-options-count]');
    const error = dialog.querySelector('[data-print-options-error]');
    const primary = dialog.querySelector('[data-print-options-confirm]');
    const csvButton = dialog.querySelector('[data-print-options-csv]');
    const previewButton = dialog.querySelector('[data-print-options-preview]');
    const downloadButton = dialog.querySelector('[data-print-options-download]');
    const sameCsv = dialog.querySelector('[data-print-options-same-csv]');
    const sameCsvChoice = dialog.querySelector('[data-print-options-csv-choice]');
    const previewDialog = document.querySelector('[data-report-preview-dialog]');
    const previewFrame = previewDialog?.querySelector('[data-report-preview-frame]');
    previewFrame?.addEventListener('load', () => {
        const previewDocument = previewFrame.contentDocument;
        if (!previewDocument) return;
        previewFrame.style.height = `${Math.max(previewDocument.documentElement.scrollHeight, window.innerHeight * 0.7)}px`;
    });
    const columnSelection = window.ProjectLinkReportColumns.useColumnSelection(
        config.reportKey,
        config.role,
        ids,
        config.defaultSelected || ids
    );
    let selected = new Set(columnSelection.get());
    let activeTrigger = null;
    let csvUrl = null;
    let activeAction = 'print';
    let activeFormat = 'csv';

    const formatLabels = {
        csv: 'CSV',
        docx: 'Word (.docx)',
        pdf: 'PDF',
        xlsx: 'Excel (.xlsx)',
    };

    const roleLabels = {
        student_org: 'Student Organization',
        college_department: 'College / Department',
        coordinator: 'CELP Coordinator',
        celp_secretary: 'CELP Secretary',
        celp_head: 'CELP Head',
        csa_director: 'CSA Director',
    };

    const saveSelection = () => {
        columnSelection.set([...selected]);
        columnSelection.save();
    };

    const groupedColumns = () => columns.reduce((groupsByName, column) => {
        const groupName = column.group || 'Columns';
        (groupsByName[groupName] ||= []).push(column);
        return groupsByName;
    }, {});

    const render = () => {
        groups.innerHTML = Object.entries(groupedColumns()).map(([groupName, groupColumns]) => `
            <fieldset class="pl-print-options__group">
                <legend class="pl-print-options__group-title">${escapeHtml(groupName)}</legend>
                <div class="pl-print-options__group-list">
                    ${groupColumns.map(column => `
                        <label class="pl-print-options__option">
                            <input type="checkbox" value="${escapeHtml(column.id)}" data-print-options-column ${selected.has(column.id) ? 'checked' : ''}>
                            <span>${escapeHtml(column.label)}</span>
                        </label>
                    `).join('')}
                </div>
            </fieldset>
        `).join('');
        updateCount();
    };

    const updateCount = () => {
        const total = ids.length;
        const chosen = [...selected].filter(id => ids.includes(id)).length;
        count.textContent = `${chosen} of ${total} columns selected`;
        primary.disabled = chosen === 0;
        csvButton.disabled = chosen === 0;
        previewButton.disabled = chosen === 0;
        downloadButton.disabled = chosen === 0;
        error.hidden = chosen !== 0;
    };

    const setSelection = values => {
        selected = new Set(values.filter(id => ids.includes(id)));
        render();
    };

    const open = trigger => {
        activeTrigger = trigger;
        csvUrl = trigger.dataset.printOptionsCsvUrl || document.querySelector('[data-print-options-csv-link]')?.href || null;
        selected = new Set(columnSelection.get());
        render();
        activeAction = trigger.dataset.printOptionsAction || 'print';
        activeFormat = trigger.dataset.printOptionsFormat || 'csv';
        const directDownload = activeAction === 'download';
        const directPrint = activeAction === 'print';
        const label = formatLabels[activeFormat] || 'report';
        dialog.querySelector('[data-print-options-title]').textContent = directDownload ? `Download ${label}` : directPrint ? 'Print options' : 'Export options';
        dialog.querySelector('[data-print-options-subtitle]').textContent = directDownload
            ? `Choose the columns to include in your ${label} download.`
            : directPrint
                ? 'Choose the columns to include in the printed report or CSV export.'
                : 'Choose the columns to include in the CSV export or printed report.';
        downloadButton.hidden = !directDownload;
        downloadButton.textContent = `Download ${label}`;
        primary.hidden = directDownload;
        csvButton.hidden = directDownload;
        previewButton.hidden = directDownload;
        sameCsvChoice.hidden = directDownload;
        trigger.closest('details')?.removeAttribute('open');
        if (typeof dialog.showModal === 'function') dialog.showModal();
        else dialog.setAttribute('open', '');
    };

    const close = () => {
        if (typeof dialog.close === 'function' && dialog.open) dialog.close();
        else dialog.removeAttribute('open');
    };

    const ensureSelection = () => {
        if (selected.size) return true;
        error.hidden = false;
        (activeAction === 'download' ? downloadButton : activeAction === 'csv' ? csvButton : primary).focus();
        return false;
    };

    const downloadReport = () => {
        if (!ensureSelection()) return;
        saveSelection();
        const target = csvUrl || activeTrigger?.href;
        if (!target) return;
        const url = new URL(target, window.location.href);
        url.searchParams.set('format', activeFormat);
        url.searchParams.set('columns', [...selected].join(','));
        close();
        window.location.assign(url.toString());
    };

    const exportCsv = () => {
        if (!ensureSelection()) return;
        saveSelection();
        const target = csvUrl || activeTrigger?.href;
        if (!target) return;
        const url = new URL(target, window.location.href);
        if (sameCsv.checked) url.searchParams.set('columns', [...selected].join(','));
        else url.searchParams.delete('columns');
        close();
        window.location.assign(url.toString());
    };

    const extractPrintRules = () => {
        let printCss = '';
        const flatten = rules => {
            let css = '';
            [...rules].forEach(rule => {
                if (rule.type === window.CSSRule.MEDIA_RULE || rule.type === window.CSSRule.SUPPORTS_RULE) {
                    css += flatten(rule.cssRules);
                } else if (rule.type !== window.CSSRule.PAGE_RULE && rule.cssText) {
                    css += `${rule.cssText}\n`;
                }
            });
            return css;
        };

        [...document.styleSheets].forEach(sheet => {
            try {
                [...sheet.cssRules].forEach(rule => {
                    if (rule.type === window.CSSRule.MEDIA_RULE && /\bprint\b/i.test(rule.conditionText)) {
                        printCss += flatten(rule.cssRules);
                    } else if (rule.type === window.CSSRule.SUPPORTS_RULE) {
                        printCss += extractNestedPrintRules(rule.cssRules, flatten);
                    }
                });
            } catch {
                // Cross-origin stylesheets cannot be inspected; the report's same-origin print styles are still copied.
            }
        });
        return printCss;
    };

    const extractNestedPrintRules = (rules, flatten) => {
        let css = '';
        [...rules].forEach(rule => {
            if (rule.type === window.CSSRule.MEDIA_RULE && /\bprint\b/i.test(rule.conditionText)) {
                css += flatten(rule.cssRules);
            } else if (rule.type === window.CSSRule.SUPPORTS_RULE) {
                css += extractNestedPrintRules(rule.cssRules, flatten);
            }
        });
        return css;
    };

    const buildPreviewDocument = root => {
        const stylesheets = [...document.querySelectorAll('link[rel~="stylesheet"]')].map(link => {
            const media = link.media && link.media !== 'print' ? ` media="${escapeHtml(link.media)}"` : '';
            return `<link rel="stylesheet" href="${escapeHtml(link.href)}"${media}>`;
        }).join('');
        const inlineStyles = [...document.querySelectorAll('style')].map(style =>
            `<style>${style.textContent.replace(/<\/style/gi, '<\\/style')}</style>`
        ).join('');
        const previewStyles = `
            html,body{margin:0!important;padding:0!important;background:#eaf0ec!important;color:#1b2722}
            body{min-width:0!important}
            .main{position:relative!important;width:210mm!important;min-width:210mm!important;max-width:210mm!important;min-height:297mm!important;margin:16px auto!important;padding:38mm 14mm 14mm!important;box-sizing:border-box!important;overflow:visible!important;background:#fff!important;box-shadow:0 8px 30px rgba(15,45,32,.18)}
            .content{width:100%!important;max-width:none!important;margin:0!important}
            .sidebar,.topbar,.rp-bar,.rp-noprint,.pl-report-export-menu,[data-print-options-dialog]{display:none!important}
            .card{box-shadow:none!important;border:1px solid #cbd5e1!important;border-radius:0!important}
            .rp-print-head{display:block!important;margin-bottom:14px!important}
            .rp-sign{display:block!important;margin-top:34px!important;page-break-inside:avoid}
            .rp-table{font-size:.76rem!important}
            .rp-table th{color:#000!important;border-bottom:1px solid #000!important}
            .rp-table td{border-bottom:1px solid #ddd!important}
            .institutional-report-header{position:absolute!important;top:12mm!important;left:14mm!important;right:14mm!important}
            .pl-print-options__generated-header{display:block!important}
            .pl-print-column-hidden{display:none!important}
            tr,.rp-group{break-inside:avoid;page-break-inside:avoid}
            thead{display:table-header-group}
        `;
        return `<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">${stylesheets}${inlineStyles}<style>${extractPrintRules()}${previewStyles}</style></head><body>${root.outerHTML}</body></html>`;
    };

    const previewReport = () => {
        if (!ensureSelection() || !previewDialog || !previewFrame) return;
        saveSelection();
        annotateTables();
        const liveRoot = document.querySelector('.main') || document.querySelector('main') || document.body;
        const previewRoot = liveRoot.cloneNode(true);
        previewRoot.querySelectorAll('script').forEach(script => script.remove());
        previewRoot.querySelectorAll('[data-print-column]').forEach(element => {
            const elementColumns = element.dataset.printColumn.split(/\s+/).filter(Boolean);
            if (!elementColumns.some(id => selected.has(id))) element.classList.add('pl-print-column-hidden');
        });
        previewRoot.querySelectorAll('[data-print-column-always-hidden]').forEach(element => {
            element.classList.add('pl-print-column-hidden');
        });
        previewRoot.prepend(buildPrintHeader());
        previewFrame.srcdoc = buildPreviewDocument(previewRoot);
        close();
        if (typeof previewDialog.showModal === 'function') previewDialog.showModal();
        else previewDialog.setAttribute('open', '');
    };

    const returnToOptions = () => {
        if (!previewDialog) return;
        if (typeof previewDialog.close === 'function' && previewDialog.open) previewDialog.close();
        else previewDialog.removeAttribute('open');
        if (typeof dialog.showModal === 'function') dialog.showModal();
        else dialog.setAttribute('open', '');
    };

    const printReport = () => {
        if (!ensureSelection()) return;
        saveSelection();
        const serverPrintUrl = activeTrigger?.dataset.printOptionsPrintUrl;
        if (serverPrintUrl) {
            const url = new URL(serverPrintUrl, window.location.href);
            url.searchParams.set('columns', [...selected].join(','));
            close();
            window.location.assign(url.toString());
            return;
        }
        annotateTables();
        const hidden = [];
        document.querySelectorAll('[data-print-column]').forEach(element => {
            const elementColumns = element.dataset.printColumn.split(/\s+/).filter(Boolean);
            if (!elementColumns.some(id => selected.has(id))) {
                element.classList.add('pl-print-column-hidden');
                hidden.push(element);
            }
        });
        document.querySelectorAll('[data-print-column-always-hidden]').forEach(element => {
            element.classList.add('pl-print-column-hidden');
            hidden.push(element);
        });

        const header = buildPrintHeader();
        const printRoot = document.querySelector('.main') || document.querySelector('main') || document.body;
        printRoot.prepend(header);
        close();

        const restore = () => {
            hidden.forEach(element => element.classList.remove('pl-print-column-hidden'));
            header.remove();
            window.removeEventListener('afterprint', restore);
        };
        window.addEventListener('afterprint', restore, {once: true});
        window.print();
    };

    const buildPrintHeader = () => {
        const header = document.createElement('div');
        header.className = 'pl-print-options__generated-header';
        const filterText = filterSummary();
        header.innerHTML = `<h1>${escapeHtml(config.title || 'Report')}</h1>
            <p>Role: ${escapeHtml(roleLabels[config.role] || config.role || 'Authorized user')}</p>
            ${filterText ? `<p>Filters: ${escapeHtml(filterText)}</p>` : ''}
            <p>Printed: ${escapeHtml(new Intl.DateTimeFormat('en-US', {dateStyle: 'medium', timeStyle: 'short'}).format(new Date()))}</p>`;
        return header;
    };

    const filterSummary = () => {
        const filterForm = document.querySelector('[data-print-options-filter-form]');
        if (!filterForm) return '';
        return [...filterForm.querySelectorAll('select,input')]
            .filter(input => input.name && !['sort', 'format', 'columns'].includes(input.name) && input.value)
            .map(input => {
                const label = filterForm.querySelector(`label[for="${CSS.escape(input.id)}"]`)?.textContent?.trim() || input.name;
                const value = input.tagName === 'SELECT'
                    ? input.selectedOptions[0]?.textContent?.trim() || input.value
                    : input.value;
                return `${label}: ${value}`;
            })
            .join(' · ');
    };

    const escapeHtml = value => String(value ?? '').replace(/[&<>'"]/g, character => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;',
    }[character]));

    const normalizeLabel = value => String(value ?? '')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, ' ')
        .trim();

    const annotateTables = () => {
        const normalizedColumns = columns.map(column => ({
            ...column,
            normalizedLabel: normalizeLabel(column.label),
        }));

        document.querySelectorAll('table').forEach(table => {
            const headers = [...table.querySelectorAll(':scope > thead > tr:last-child > th')];
            if (!headers.length) return;
            const metadata = headers.map(header => {
                const normalizedHeader = normalizeLabel(header.textContent);
                const matches = normalizedColumns
                    .filter(column => normalizedHeader === column.normalizedLabel
                        || (column.normalizedLabel.length > 3 && normalizedHeader.includes(column.normalizedLabel))
                        || (normalizedHeader.length > 3 && column.normalizedLabel.includes(normalizedHeader)))
                    .map(column => column.id);
                return {
                    matches,
                    alwaysHidden: normalizedHeader === 'action' || normalizedHeader.startsWith('view history'),
                };
            });

            table.querySelectorAll(':scope > thead > tr, :scope > tbody > tr, :scope > tfoot > tr').forEach(row => {
                [...row.children].forEach((cell, index) => {
                    const column = metadata[index];
                    if (!column) return;
                    if (column.matches.length) cell.dataset.printColumn = column.matches.join(' ');
                    if (column.alwaysHidden) cell.dataset.printColumnAlwaysHidden = 'true';
                });
            });
        });
    };

    document.addEventListener('click', event => {
        const trigger = event.target.closest?.('[data-print-options-trigger]');
        if (trigger) {
            event.preventDefault();
            open(trigger);
            return;
        }
        const preset = event.target.closest?.('[data-print-options-preset]');
        if (preset) {
            const type = preset.dataset.printOptionsPreset;
            if (type === 'all') setSelection(ids);
            if (type === 'none') setSelection([]);
            if (type === 'essentials') setSelection(columns.filter(column => column.essential).map(column => column.id));
            return;
        }
        if (event.target.closest?.('[data-print-options-close],[data-print-options-cancel]')) close();
        if (event.target.closest?.('[data-print-options-preview]')) previewReport();
        if (event.target.closest?.('[data-print-options-confirm]')) printReport();
        if (event.target.closest?.('[data-print-options-csv]')) exportCsv();
        if (event.target.closest?.('[data-print-options-download]')) downloadReport();
        if (event.target.closest?.('[data-report-preview-back]')) returnToOptions();
        if (event.target.closest?.('[data-report-preview-print]')) {
            if (typeof previewDialog?.close === 'function' && previewDialog.open) previewDialog.close();
            else previewDialog?.removeAttribute('open');
            printReport();
        }
        if (event.target === dialog) close();
        if (event.target === previewDialog) returnToOptions();
    });

    dialog.addEventListener('change', event => {
        const checkbox = event.target.closest?.('[data-print-options-column]');
        if (!checkbox) return;
        if (checkbox.checked) selected.add(checkbox.value);
        else selected.delete(checkbox.value);
        updateCount();
    });
    dialog.addEventListener('cancel', event => { event.preventDefault(); close(); });
    previewDialog?.addEventListener('cancel', event => { event.preventDefault(); returnToOptions(); });
    annotateTables();
})();
