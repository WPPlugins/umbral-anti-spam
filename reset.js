// A completed CF7 request may have consumed the one-time token even on failure.
document.addEventListener('wpcf7submit', event => {
    const form = event.target.closest('form') || event.target.querySelector('form');
    if (form?.querySelector('.pw-captcha')) form.dispatchEvent(new Event('pw-reset'));
});
