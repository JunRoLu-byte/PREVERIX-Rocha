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

initializeDirectoryFilters();
initializeDetailAttributes();
window.addEventListener('hashchange', openTargetedHistory);
openTargetedHistory();
