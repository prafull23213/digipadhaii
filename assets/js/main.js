// Simple JS helpers for Digipadhai

document.addEventListener("DOMContentLoaded", function () {
    // Confirm before delete actions
    var deleteLinks = document.querySelectorAll("[data-confirm]");
    deleteLinks.forEach(function (link) {
        link.addEventListener("click", function (e) {
            var message = link.getAttribute("data-confirm") || "Are you sure?";
            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });

    // Basic required field check on forms with class needs-validate
    var forms = document.querySelectorAll("form.needs-validate");
    forms.forEach(function (form) {
        form.addEventListener("submit", function (e) {
            var required = form.querySelectorAll("[required]");
            for (var i = 0; i < required.length; i++) {
                if (!required[i].value.trim()) {
                    alert("Please fill all required fields.");
                    required[i].focus();
                    e.preventDefault();
                    return;
                }
            }
        });
    });
});
