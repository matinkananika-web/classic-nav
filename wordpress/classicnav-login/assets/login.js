// ورود و ثبت‌نام با کد یک‌بارمصرف.
(() => {
  const root = document.querySelector('[data-cnl]');
  if (!root || !window.CNL) return;
  const $ = s => root.querySelector(s);
  const send = $('[data-send]'), verify = $('[data-verify]'), message = $('[data-message]'), tabs = $('.cnl-tabs');
  const code = $('.cnl-code');
  const boxes = window.OtpBoxes ? OtpBoxes(code, { card: root.querySelector('.cnl-card') }) : null;
  const fa = n => new Intl.NumberFormat('fa-IR').format(n);
  const latin = v => String(v || '').replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d)).replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d));
  let method = send.dataset.method, target = '', timer = 0;
  const say = (text, ok = false) => { message.textContent = text; message.classList.toggle('is-ok', ok); };

  async function post(action, data) {
    const body = new URLSearchParams({ action, nonce: CNL.nonce, method, id: target, ...data });
    const r = await fetch(CNL.ajax, { method: 'POST', body, credentials: 'same-origin' });
    const json = await r.json().catch(() => null);
    if (!json?.success) throw Object.assign(new Error(json?.data?.message || 'ارتباط برقرار نشد. دوباره امتحان کنید.'), { wait: json?.data?.wait });
    return json.data;
  }

  function pick(next) {
    method = next;
    tabs?.querySelectorAll('[role=tab]').forEach(t => { const on = t.dataset.method === next; t.setAttribute('aria-selected', on); t.tabIndex = on ? 0 : -1; });
    if (tabs) { tabs.dataset.on = next; send.setAttribute('aria-labelledby', `cnl-tab-${next}`); }
    root.querySelectorAll('[data-field]').forEach(f => { f.hidden = f.dataset.field !== next; });
    say('');
  }
  tabs?.querySelectorAll('[role=tab]').forEach(t => t.addEventListener('click', () => pick(t.dataset.method)));
  tabs?.addEventListener('keydown', e => {
    if (!['ArrowLeft', 'ArrowRight'].includes(e.key)) return;
    pick(method === 'phone' ? 'email' : 'phone'); tabs.querySelector(`[data-method=${method}]`).focus();
  });

  function countdown(seconds) {
    const again = $('[data-resend]'), label = $('[data-timer]');
    clearInterval(timer); again.disabled = true;
    const tick = () => { label.textContent = seconds > 0 ? `(${fa(seconds)})` : ''; if (seconds-- <= 0) { clearInterval(timer); again.disabled = false; } };
    tick(); timer = setInterval(tick, 1000);
  }

  async function request(button) {
    button.disabled = true;
    try {
      const data = await post('cnl_send');
      $('[data-sent-to]').textContent = data.to;
      send.hidden = true; if (tabs) tabs.hidden = true; verify.hidden = false;
      say(''); countdown(data.wait || 60); boxes?.reset(); code.value = ''; code.focus();
    } catch (e) { say(e.message); if (e.wait && !verify.hidden) countdown(e.wait); }
    finally { button.disabled = false; }
  }
  send.addEventListener('submit', e => {
    e.preventDefault();
    const input = send.querySelector(`[data-field=${method}] input`);
    target = latin(input.value).trim();
    if (!target) { say(method === 'phone' ? 'شماره‌ی موبایل را وارد کنید.' : 'ایمیل را وارد کنید.'); input.focus(); return; }
    request(send.querySelector('[type=submit]'));
  });
  $('[data-resend]').addEventListener('click', e => request(e.currentTarget));
  $('[data-change]').addEventListener('click', () => {
    clearInterval(timer); verify.hidden = true; send.hidden = false; if (tabs) tabs.hidden = false; say('');
    send.querySelector(`[data-field=${method}] input`).focus();
  });

  code.addEventListener('input', () => {
    code.value = latin(code.value).replace(/\D/g, '').slice(0, 6);
    boxes?.paint();
    if (code.value.length === 6) verify.requestSubmit();
  });
  verify.addEventListener('submit', async e => {
    e.preventDefault();
    if (code.value.length !== 6) { say('کد ۶ رقمی را وارد کنید.'); return; }
    const button = verify.querySelector('[type=submit]');
    const label = button.textContent;
    button.disabled = true; button.classList.add('is-checking'); say('');
    try {
      const data = await post('cnl_verify', { code: code.value, redirect: root.dataset.redirect || '' });
      button.classList.remove('is-checking');
      if (boxes) {
        const shown = boxes.succeed();
        setTimeout(() => { button.classList.add('is-verified'); button.textContent = '✓ تأیید شد'; }, 480);
        await shown;
      }
      location.assign(data.redirect);
    } catch (err) {
      button.classList.remove('is-checking');
      if (boxes) await boxes.fail();
      say(err.message);
      button.textContent = label; button.disabled = false;
    }
  });

  pick(method);
})();
