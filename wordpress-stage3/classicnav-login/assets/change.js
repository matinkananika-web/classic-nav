// عوض کردن شماره یا ایمیل ورود: اول کد راه فعلی، بعد کد راه تازه. مرحله را سرور نگه می‌دارد.
(() => {
  const root = document.querySelector('[data-cnl-change]');
  if (!root || !window.CNL) return;
  const $ = s => root.querySelector(s);
  const send = $('[data-send]'), verify = $('[data-verify]'), message = $('[data-message]'), tabs = $('.cnl-tabs');
  const code = $('.cnl-code'), check = $('[data-check]'), again = $('[data-resend]');
  const boxes = window.OtpBoxes ? OtpBoxes(code, { card: $('.cnl-card') }) : null;
  const fa = n => new Intl.NumberFormat('fa-IR').format(n);
  const latin = v => String(v || '').replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d)).replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d));
  let method = root.dataset.method, timer = 0;
  const say = text => { message.textContent = text; };

  async function post(op, data) {
    const body = new URLSearchParams({ action: 'cnl_change', op, nonce: CNL.nonce, method, ...data });
    const r = await fetch(CNL.ajax, { method: 'POST', body, credentials: 'same-origin' });
    const json = await r.json().catch(() => null);
    if (!json?.success) throw Object.assign(new Error(json?.data?.message || 'ارتباط برقرار نشد. دوباره امتحان کنید.'), { wait: json?.data?.wait });
    return json.data;
  }

  tabs?.querySelectorAll('button').forEach(t => t.addEventListener('click', () => {
    method = tabs.dataset.on = t.dataset.method;
    tabs.querySelectorAll('button').forEach(b => { b.setAttribute('aria-selected', b === t); b.setAttribute('aria-pressed', b === t); });
    root.querySelectorAll('[data-field]').forEach(f => { f.hidden = f.dataset.field !== method; });
    say('');
  }));

  function countdown(seconds) {
    const label = $('[data-timer]');
    clearInterval(timer); again.hidden = false; again.disabled = true;
    const tick = () => { label.textContent = seconds > 0 ? `(${fa(seconds)})` : ''; if (seconds-- <= 0) { clearInterval(timer); again.disabled = false; } };
    tick(); timer = setInterval(tick, 1000);
  }

  function show(data) {
    send.hidden = true; if (tabs) tabs.hidden = true; verify.hidden = false;
    if (data.step === 'new') {
      $('[data-title]').textContent = `تأیید ${data.label} تازه`;
      $('[data-intro]').textContent = 'کد دوم را وارد کنید. تا آن لحظه، اطلاعات قبلی معتبر می‌ماند.';
    }
    $('[data-sent]').hidden = !data.to;
    $('[data-sent-to]').textContent = data.to;
    say(data.problem || ''); countdown(data.wait || 0);
    boxes?.reset(); code.value = ''; code.focus();
  }

  async function request(button) {
    button.disabled = true;
    try { show(await post('send')); }
    catch (e) { say(e.message); if (button !== again) button.disabled = false; else countdown(e.wait || 5); }
  }
  $('[data-go]').addEventListener('click', e => request(e.currentTarget));
  again.addEventListener('click', () => request(again));
  $('[data-cancel]').addEventListener('click', async () => {
    try { location.assign((await post('cancel')).redirect); } catch (e) { say(e.message); }
  });

  let busy = false;
  async function submit() {
    if (busy) return;
    if (code.value.length !== 6) { say('کد ۶ رقمی را وارد کنید.'); return; }
    busy = check.disabled = true; check.classList.add('is-checking'); say('');
    try {
      const data = await post('verify', { code: code.value });
      check.classList.remove('is-checking');
      if (data.redirect) {
        const shown = boxes?.succeed();
        setTimeout(() => { check.classList.add('is-verified'); check.textContent = '✓ تأیید شد'; }, 360);
        await shown;
        location.assign(data.redirect);
        return;
      }
      show(data);
    } catch (err) {
      check.classList.remove('is-checking');
      if (boxes) await boxes.fail();
      say(err.message);
    }
    busy = check.disabled = false;
  }
  code.addEventListener('input', () => {
    code.value = latin(code.value).replace(/\D/g, '').slice(0, 6);
    boxes?.paint();
    if (code.value.length === 6) submit();
  });
  verify.addEventListener('submit', e => { e.preventDefault(); submit(); });
  check.addEventListener('click', submit);
})();
