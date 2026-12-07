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

window.addEventListener('hashchange', openTargetedHistory);
openTargetedHistory();
