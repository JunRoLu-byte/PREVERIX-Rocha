document.addEventListener('click', function (event) {
    const toggle = event.target.closest('[data-password-toggle]');
    if (!toggle) {
        return;
    }

    const input = document.getElementById(toggle.getAttribute('aria-controls'));
    const icon = toggle.querySelector('.material-symbols-outlined');
    if (!input || !icon) {
        return;
    }

    const visible = input.type === 'password';
    input.type = visible ? 'text' : 'password';
    icon.textContent = visible ? 'visibility_off' : 'visibility';
    toggle.setAttribute('aria-pressed', visible ? 'true' : 'false');
});

document.addEventListener('keydown', function (event) {
    const navigation = document.getElementById('mobile-nav-toggle');
    if (event.key === 'Escape' && navigation) {
        navigation.checked = false;
    }
});

function initializeDirectoryFilters() {
    const form = document.querySelector('[data-directory-filters]');
    if (!form) {
        return;
    }

    const feedback = form.querySelector('[data-directory-filter-feedback]');
    if (feedback) {
        feedback.textContent = 'Los filtros se aplican al cambiar una opción.';
    }
    form.addEventListener('change', function (event) {
        if (event.target.matches('select')) {
            form.requestSubmit();
        }
    });
    form.addEventListener('submit', function () {
        if (feedback) {
            feedback.textContent = 'Actualizando resultados…';
        }
    });
}

function initializeDetailAttributes() {
    const navigation = document.querySelector('[data-detail-attributes]');
    if (!navigation) {
        return;
    }

    const panels = Array.from(document.querySelectorAll('[data-detail-attribute]'));
    const links = Array.from(navigation.querySelectorAll('[data-detail-attribute-link]'));
    const sources = Array.from(document.querySelectorAll('[data-detail-source-attribute]'));
    const sourcePanel = document.querySelector('[data-detail-sources]');
    const sourceCount = document.querySelector('[data-detail-source-count]');
    const emptySources = document.querySelector('[data-detail-empty-sources]');

    function activate(panel) {
        panels.forEach(function (item) {
            item.hidden = item !== panel;
        });
        links.forEach(function (link) {
            link.toggleAttribute('aria-current', link.hash === '#' + panel.id);
            if (link.hash === '#' + panel.id) {
                link.setAttribute('aria-current', 'location');
            }
        });

        let visibleSourceCount = 0;
        sources.forEach(function (item) {
            const visible = item.getAttribute('data-detail-source-attribute') === panel.id;
            item.hidden = !visible;
            if (visible) {
                visibleSourceCount += item.querySelectorAll('.detail-source-card').length;
            }
        });
        if (sourceCount) {
            sourceCount.textContent = String(visibleSourceCount);
        }
        if (emptySources && sourcePanel) {
            emptySources.hidden = visibleSourceCount > 0
                || Number(sourcePanel.getAttribute('data-total-sources')) === 0;
        }
    }

    function activateFromHash() {
        const target = document.getElementById(window.location.hash.slice(1));
        const panel = target && target.closest('[data-detail-attribute]');
        if (panel) {
            activate(panel);
            return;
        }
        const currentLink = navigation.querySelector('[aria-current="location"]');
        const currentPanel = currentLink && document.getElementById(currentLink.hash.slice(1));
        if (currentPanel) {
            activate(currentPanel);
        }
    }

    activateFromHash();
    window.addEventListener('hashchange', activateFromHash);
}

function openTargetedHistory() {
    if (!window.location.hash) {
        return;
    }

    const targetId = window.location.hash.slice(1);
    const target = document.getElementById(targetId);
    if (!target) {
        return;
    }

    let ancestor = target;
    while (ancestor) {
        if (ancestor.tagName === 'DETAILS') {
            ancestor.open = true;
        }
        ancestor = ancestor.parentElement;
    }

    if (targetId === 'historial') {
        const history = target.querySelector('details');
        if (history) {
            history.open = true;
        }
    }
}

function initializeDirectoryTabs() {
    const tablist = document.querySelector('[data-directory-tabs]');
    if (!tablist) {
        return;
    }

    const tabs = Array.from(tablist.querySelectorAll('[data-dir-tab]'));
    const panels = Array.from(document.querySelectorAll('.dir-panel'));

    function activateTab(targetId) {
        tabs.forEach(function (tab) {
            const active = tab.getAttribute('data-dir-tab') === targetId;
            tab.classList.toggle('is-active', active);
            tab.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        panels.forEach(function (panel) {
            panel.hidden = panel.id !== targetId;
        });
    }

    tablist.addEventListener('click', function (event) {
        const button = event.target.closest('[data-dir-tab]');
        if (!button) {
            return;
        }
        activateTab(button.getAttribute('data-dir-tab'));
    });
}

function initializeExtractionChecklist() {
    const form = document.querySelector('[data-extraction-checklist]');
    if (!form) {
        return;
    }

    const toggleAll = form.querySelector('[data-checklist-toggle-all]');
    const subjectGroups = Array.from(form.querySelectorAll('[data-subject-group]'));
    const itemBoxes = Array.from(form.querySelectorAll('input[name="propuesta_ids[]"]'));
    const countLabel = form.querySelector('[data-checklist-count]');
    const actionButtons = Array.from(form.querySelectorAll('[data-checklist-action]'));

    function syncState() {
        const total = itemBoxes.length;
        const checked = itemBoxes.filter(function (cb) { return cb.checked; }).length;
        if (countLabel) {
            countLabel.textContent = checked + ' de ' + total + ' seleccionadas';
        }
        if (toggleAll) {
            toggleAll.checked = total > 0 && checked === total;
            toggleAll.indeterminate = checked > 0 && checked < total;
        }
        subjectGroups.forEach(function (group) {
            const groupToggle = group.querySelector('[data-checklist-subject]');
            if (!groupToggle) {
                return;
            }
            const groupItems = Array.from(group.querySelectorAll('input[name="propuesta_ids[]"]'));
            const groupChecked = groupItems.filter(function (cb) { return cb.checked; }).length;
            groupToggle.checked = groupItems.length > 0 && groupChecked === groupItems.length;
            groupToggle.indeterminate = groupChecked > 0 && groupChecked < groupItems.length;
        });
        itemBoxes.forEach(function (cb) {
            const extra = form.querySelector('[data-proposal-extra="' + cb.value + '"]');
            if (!extra) {
                return;
            }
            extra.hidden = !cb.checked;
            Array.from(extra.querySelectorAll('input, textarea, select')).forEach(function (field) {
                field.disabled = !cb.checked;
            });
        });
        actionButtons.forEach(function (btn) {
            btn.disabled = checked === 0;
        });
    }

    if (toggleAll) {
        toggleAll.addEventListener('change', function () {
            itemBoxes.forEach(function (cb) { cb.checked = toggleAll.checked; });
            syncState();
        });
    }
    subjectGroups.forEach(function (group) {
        const groupToggle = group.querySelector('[data-checklist-subject]');
        if (!groupToggle) {
            return;
        }
        groupToggle.addEventListener('change', function () {
            Array.from(group.querySelectorAll('input[name="propuesta_ids[]"]')).forEach(function (cb) {
                cb.checked = groupToggle.checked;
            });
            syncState();
        });
    });
    itemBoxes.forEach(function (cb) {
        cb.addEventListener('change', syncState);
    });
    syncState();
}

function initializeStrategistPresets() {
    document.addEventListener('click', function (event) {
        const preset = event.target.closest('[data-agent-preset]');
        if (!preset) {
            return;
        }
        const textarea = document.getElementById('agente-pregunta');
        if (!textarea) {
            return;
        }
        textarea.value = preset.getAttribute('data-agent-preset') || '';
        textarea.focus();
    });
}

function initializeReportPrinting() {
    document.addEventListener('click', function (event) {
        const button = event.target.closest('[data-print-report]');
        if (!button) {
            return;
        }
        window.print();
    });
}

initializeDirectoryFilters();
initializeDirectoryTabs();
initializeDetailAttributes();
initializeExtractionChecklist();
initializeStrategistPresets();
initializeReportPrinting();
window.addEventListener('hashchange', openTargetedHistory);
openTargetedHistory();
