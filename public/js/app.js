// Protection contre le double envoi : le bouton est désactivé après le premier clic.
document.addEventListener('submit', function (event) {
    var button = event.target.querySelector('button[type="submit"]');
    if (button) {
        button.disabled = true;
        button.dataset.label = button.textContent;
        button.textContent = 'Envoi en cours...';
    }
});

// Après un retour arrière, le navigateur peut garder le bouton désactivé : on le réactive.
window.addEventListener('pageshow', function () {
    document.querySelectorAll('button[data-label]').forEach(function (button) {
        button.disabled = false;
        button.textContent = button.dataset.label;
    });
});

document.querySelectorAll('form[data-debounce-search] [data-search-input]').forEach(function (input) {
    var timer;
    input.addEventListener('input', function () {
        window.clearTimeout(timer);
        timer = window.setTimeout(function () {
            input.form.requestSubmit();
        }, 350);
    });
});

document.addEventListener('error', function (event) {
    var image = event.target;
    if (image instanceof HTMLImageElement && image.dataset.fallback) {
        var fallback = image.dataset.fallback;
        image.removeAttribute('data-fallback');
        image.src = fallback;
    }
}, true);

document.addEventListener('click', function (event) {
    var addButton = event.target.closest('[data-add-order-line]');
    if (addButton) {
        var template = document.querySelector('#order-line-template');
        var container = document.querySelector('[data-order-lines]');
        if (template && container) {
            container.appendChild(template.content.cloneNode(true));
        }
        return;
    }

    var removeButton = event.target.closest('[data-remove-order-line]');
    if (removeButton) {
        var lines = document.querySelectorAll('[data-order-lines] .order-line');
        var line = removeButton.closest('.order-line');
        if (lines.length > 1) {
            line.remove();
        } else {
            line.querySelectorAll('select').forEach(function (select) {
                select.selectedIndex = 0;
            });
            line.querySelectorAll('input').forEach(function (input) {
                input.value = '1';
            });
        }
    }
});
