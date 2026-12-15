// Validation du formulaire de profil, en direct pendant la saisie.
// C'est seulement du confort pour l'utilisateur : le serveur revérifie tout.

// Une règle (expression régulière) par champ.
// Le nom de chaque règle doit être le même que le data-validate du champ.
const patterns = {
    prenom: /^[\p{L} '’-]{2,55}$/u, // 2 à 55 : lettres, espace, apostrophe ' ou ’, tiret
    nom: /^[\p{L} '’-]{2,55}$/u,
    adresse: /^.{5,100}$/u, // 5 à 100 caractères, comme côté serveur (pas de règle sur les caractères)
    codePostal: /^\d{5}$/, // exactement 5 chiffres
    ville: /^[\p{L} '’-]{1,55}$/u, // 1 à 55 : une ville peut s'appeler « Y » (Somme)
};

// Message affiché sous un champ invalide
const messages = {
    prenom: 'Le prénom doit contenir 2 à 55 lettres (espace, tiret et apostrophe acceptés).',
    nom: 'Le nom doit contenir 2 à 55 lettres (espace, tiret et apostrophe acceptés).',
    adresse: "L'adresse doit contenir 5 à 100 caractères.",
    codePostal: 'Le code postal doit contenir 5 chiffres.',
    ville: 'La ville doit contenir 1 à 55 lettres (espace, tiret et apostrophe acceptés).',
};

document.querySelectorAll('[data-profile-validation]').forEach(form => {
    const fields = form.querySelectorAll('[data-validate]');
    const submitButton = form.querySelector('[type="submit"]');

    if (!submitButton) return;

    function validateForm() {
        let formIsValid = true;

        fields.forEach(field => {
            const fieldName = field.dataset.validate;
            const pattern = patterns[fieldName];

            const isValid = pattern &&
                field.value.trim() !== '' &&
                pattern.test(field.value.trim());

            field.setAttribute('aria-invalid', String(!isValid));

            // On enlève l'ancien message d'erreur, pour ne pas les empiler
            const ancienMessage = field.parentElement.querySelector('.erreur-js');
            if (ancienMessage) ancienMessage.remove();

            if (!isValid) {
                const errorMessage = document.createElement('span');
                errorMessage.className = 'erreur-js';
                errorMessage.textContent = messages[fieldName] || 'Champ invalide.';
                field.after(errorMessage);

                formIsValid = false;
            }
        });

        submitButton.disabled = !formIsValid;
    }

    fields.forEach(field => {
        field.addEventListener('input', validateForm);
        field.addEventListener('change', validateForm);
    });

    validateForm();
});