// Règles des champs : la clé correspond à l'attribut data-validate du formulaire.
// Ces contrôles aident l'utilisateur ; la vraie vérification reste côté serveur.
const patterns = {
    // mêmes extensions que FichierStorage::TYPES
    fichier: /\.(pdf|txt|csv|jpe?g|png|gif|webp|zip|docx|xlsx|pptx|odt|ods|odp)$/i,
    email: /^[A-Za-z0-9_%+'-]+(?:\.[A-Za-z0-9_%+'-]+)*@(?:[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?\.)+[A-Za-z]{2,63}$/u,
};

// Message affiché sous un champ invalide
const messages = {
    fichier: 'Ce type de fichier n\'est pas autorisé.',
    email: 'L\'adresse e-mail n\'est pas valide.',
};

const TAILLE_MAX = 2 * 1000 * 1000; // 2 Mo, comme maxSize: '2M' dans FichierFormType

// Retourne le message d'erreur du champ, ou null s'il est valide
function getErreur(field) {
    const fieldName = field.dataset.validate;
    const pattern = patterns[fieldName];

    if (!pattern || !pattern.test(field.value.trim())) {
        return messages[fieldName] || 'Champ invalide.';
    }

    // Champ de type fichier : on contrôle aussi la taille
    if (field.files && field.files.length > 0) {
        if (field.files[0].size === 0) return 'Le fichier est vide.';
        if (field.files[0].size > TAILLE_MAX) return 'Le fichier ne doit pas dépasser 2 Mo.';
    }

    return null;
}

document.querySelectorAll('[data-fichier-validation]').forEach(form => {
    const fields = form.querySelectorAll('[data-validate]');
    const submitButton = form.querySelector('[type="submit"]');

    if (!submitButton) return;

    function validateForm() {
        let formIsValid = true;

        fields.forEach(field => {
            const estVide = field.value.trim() === '';
            const erreur = estVide ? null : getErreur(field);

            // On enlève l'ancien message d'erreur, pour ne pas les empiler
            const ancienMessage = field.parentElement.querySelector('.erreur-js');
            if (ancienMessage) ancienMessage.remove();

            field.setAttribute('aria-invalid', String(erreur !== null));

            if (erreur) {
                const errorMessage = document.createElement('span');
                errorMessage.className = 'form-error erreur-js';
                errorMessage.textContent = erreur;
                field.after(errorMessage);
            }

            // Champ vide : pas de message, mais le bouton reste bloqué
            if (estVide || erreur) formIsValid = false;
        });

        submitButton.disabled = !formIsValid;
    }

    fields.forEach(field => {
        field.addEventListener('input', validateForm);
        field.addEventListener('change', validateForm);
    });

    validateForm();
});
