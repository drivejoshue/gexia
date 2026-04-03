import Swal from 'sweetalert2';

window.Swal = Swal;

window.AppSwal = Swal.mixin({
    buttonsStyling: false,
    reverseButtons: true,
    focusCancel: true,
    allowOutsideClick: true,
    customClass: {
        popup: 'app-swal-popup',
        title: 'app-swal-title',
        htmlContainer: 'app-swal-html',
        confirmButton: 'btn btn-primary',
        cancelButton: 'btn btn-outline-secondary me-2',
    },
});

window.AppToast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 3200,
    timerProgressBar: true,
    customClass: {
        popup: 'app-swal-toast',
        title: 'app-swal-toast-title',
    },
});

function initConfirmSubmit() {
    document.addEventListener('submit', function (e) {
        const form = e.target.closest('.js-confirm-submit');
        if (!form) return;

        if (form.dataset.confirmed === '1') {
            return;
        }

        e.preventDefault();

        const title = form.dataset.confirmTitle || '¿Estás seguro?';
        const text = form.dataset.confirmText || 'Confirma esta acción para continuar.';
        const confirmText = form.dataset.confirmButton || 'Sí, continuar';
        const cancelText = form.dataset.cancelButton || 'Cancelar';
        const icon = form.dataset.confirmIcon || 'warning';

        window.AppSwal.fire({
            title,
            text,
            icon,
            showCancelButton: true,
            confirmButtonText: confirmText,
            cancelButtonText: cancelText,
        }).then((result) => {
            if (result.isConfirmed) {
                form.dataset.confirmed = '1';
                form.submit();
            }
        });
    });
}

function initFlashToasts() {
    const flashEl = document.getElementById('app-flash-data');
    if (!flashEl) return;

    const ok = flashEl.dataset.ok || '';
    const warning = flashEl.dataset.warning || '';
    const error = flashEl.dataset.error || '';
    const info = flashEl.dataset.info || '';

    if (ok) {
        window.AppToast.fire({ icon: 'success', title: ok });
        return;
    }

    if (warning) {
        window.AppToast.fire({ icon: 'warning', title: warning });
        return;
    }

    if (error) {
        window.AppToast.fire({ icon: 'error', title: error });
        return;
    }

    if (info) {
        window.AppToast.fire({ icon: 'info', title: info });
    }
}

document.addEventListener('DOMContentLoaded', function () {
    try {
        initConfirmSubmit();
        initFlashToasts();
    } catch (error) {
        console.error('SweetAlert init error:', error);
    }
});