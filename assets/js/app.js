// Scripts communs (confirmation / petites interactions)

document.addEventListener("DOMContentLoaded", function () {
    const formsConfirmation = document.querySelectorAll("form[data-confirm]");
    formsConfirmation.forEach(function (form) {
        form.addEventListener("submit", function (event) {
            const message = form.getAttribute("data-confirm") || "Confirmer cette action ?";
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });
});