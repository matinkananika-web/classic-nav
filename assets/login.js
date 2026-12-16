(() => {
  const form = document.querySelector('[data-phone-form]');
  const phone = document.querySelector('#mobile-number');
  const message = document.querySelector('[data-login-message]');
  const step = document.querySelector('[data-otp-step]');
  const preview = document.querySelector('[data-phone-preview]');
  const digits = value => value
    .replace(/[۰-۹]/g, d => String('۰۱۲۳۴۵۶۷۸۹'.indexOf(d)))
    .replace(/[٠-٩]/g, d => String('٠١٢٣٤٥٦٧٨٩'.indexOf(d)))
    .replace(/[\s()-]/g, '');

  const emailForm = document.querySelector('[data-email-form]');
  const email = document.querySelector('#email-address');
  const emailMessage = document.querySelector('[data-email-message]');
  emailForm?.addEventListener('submit', event => {
    event.preventDefault();
    const value = (email?.value || '').trim();
    if (!/^[^\\s@]+@[^\\s@]+\\.[^\\s@]+$/.test(value)) {
      emailMessage.textContent = 'یک آدرس ایمیل معتبر وارد کن.';
      emailMessage.classList.remove('is-info');
      email?.focus();
      return;
    }
    emailMessage.textContent = 'ایمیل معتبر است؛ ورود ایمیلی هنوز به سرویس احراز هویت وصل نشده.';
    emailMessage.classList.add('is-info');
  });

  form?.addEventListener('submit', event => {
    event.preventDefault();
    let value = digits(phone?.value || '');
    if (value.startsWith('0098')) value = '+' + value.slice(2);
    if (value.startsWith('09')) value = '+98' + value.slice(1);
    else if (value.startsWith('9') && value.length === 10) value = '+98' + value;

    if (!/^\+989\d{9}$/.test(value)) {
      step.hidden = true;
      message.textContent = 'شماره‌ی موبایل معتبر وارد کن؛ مثل ۹۱۲۳۴۵۶۷۸۹.';
      message.classList.remove('is-info');
      phone?.focus();
      return;
    }
    preview.textContent = value;
    step.hidden = false;
    message.textContent = 'طرح ورود آماده است؛ ارسال پیامک هنوز به سرویس ورود وصل نشده.';
    message.classList.add('is-info');
  });
})();