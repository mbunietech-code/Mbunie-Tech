/**
 * The one place the app talks to SweetAlert2, so every dialog and toast looks
 * and behaves the same. The library is loaded on first use to keep the initial
 * bundle small. `title` and `text` are rendered as plain text, never HTML.
 */
import type { SweetAlertIcon, SweetAlertOptions } from 'sweetalert2';

const load = () => import('sweetalert2').then((m) => m.default);

const BASE: SweetAlertOptions = {
  buttonsStyling: false,
  customClass: {
    popup: 'nx-alert',
    confirmButton: 'nx-btn nx-btn--sm nx-btn--primary',
    cancelButton: 'nx-btn nx-btn--sm nx-alert__cancel',
  },
};

async function toast(icon: SweetAlertIcon, title: string): Promise<void> {
  const Swal = await load();
  void Swal.fire({
    toast: true,
    position: 'top-end',
    icon,
    titleText: title,
    showConfirmButton: false,
    showCloseButton: true,
    timer: icon === 'success' ? 3500 : 6000,
    timerProgressBar: true,
    customClass: { popup: 'nx-alert nx-alert--toast' },
    didOpen: (el) => {
      el.addEventListener('mouseenter', Swal.stopTimer);
      el.addEventListener('mouseleave', Swal.resumeTimer);
    },
  });
}

export const notify = {
  success: (message: string) => toast('success', message),
  error: (message: string) => toast('error', message),
  warning: (message: string) => toast('warning', message),
};

/** A blocking message for outcomes the visitor must not miss. */
export async function alertDialog(icon: SweetAlertIcon, title: string, text: string): Promise<void> {
  const Swal = await load();
  await Swal.fire({ ...BASE, icon, titleText: title, text, confirmButtonText: 'OK' });
}

export interface ConfirmOptions {
  title: string;
  text: string;
  confirmText: string;
  danger?: boolean;
}

/** Resolves true only when the person presses the confirm button. */
export async function confirmAction({ title, text, confirmText, danger }: ConfirmOptions): Promise<boolean> {
  const Swal = await load();
  const result = await Swal.fire({
    ...BASE,
    icon: danger ? 'warning' : 'question',
    titleText: title,
    text,
    showCancelButton: true,
    reverseButtons: true,
    focusCancel: !!danger,
    confirmButtonText: confirmText,
    customClass: {
      ...(BASE.customClass as object),
      confirmButton: `nx-btn nx-btn--sm ${danger ? 'nx-alert__danger' : 'nx-btn--primary'}`,
    },
  });
  return result.isConfirmed;
}
