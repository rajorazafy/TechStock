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
