document.addEventListener('DOMContentLoaded', () => {

    function closeAllModals() {
        (document.querySelectorAll('.notfellchen-modal') || []).forEach(($modal) => {
            $modal.close();
        });
    }

    // Add a click event on buttons to open a specific modal
    (document.querySelectorAll('.js-modal-trigger') || []).forEach(($trigger) => {
        const modal = $trigger.dataset.target;
        const $target = document.getElementById(modal);

        $trigger.addEventListener('click', () => {
            $target.showModal();
        });
    });

    // Add a click event on various child elements to close the parent modal
    (document.querySelectorAll('.notfellchen-mxodal, .notfellchen-delete') || []).forEach(($close) => {
        const $target = $close.closest('.notfellchen-modal');

        $close.addEventListener('click', () => {
            $target.close();
        });
    });

    // Add a keyboard event to close all modals
    document.addEventListener('keydown', (event) => {
        if (event.key === "Escape") {
            closeAllModals();
        }
    });
});