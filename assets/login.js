(() => {
  'use strict';
  const digits = value => value.replace(/[۰-۹٠-٩]/g, c => '۰۱۲۳۴۵۶۷۸۹'.includes(c) ? '۰۱۲۳۴۵۶۷۸۹'.indexOf(c) : '٠١٢٣٤٥٦٧٨٩'.indexOf(c));
  document.querySelectorAll('.tenoweb-mobile').forEach(form => {
    const phone = form.elements.phone, code = form.elements.code;
    const first = form.querySelector('.tenoweb-phone-step'), second = form.querySelector('.tenoweb-code-step');
    const status = form.querySelector('.tenoweb-status'), resend = form.querySelector('.tenoweb-resend');
    const expiry = form.querySelector('.tenoweb-expiry');
    let token = '', length = 5, busy = false, until = 0, expiresAt = 0, step = 'phone', last = '';
    function timer() {
      const seconds = Math.max(0, Math.ceil((until - Date.now()) / 1000));
      resend.disabled = busy || seconds > 0;
      resend.textContent = seconds ? `ارسال مجدد (${seconds})` : 'ارسال مجدد';
      if (expiry) {
        const remaining = Math.max(0, Math.ceil((expiresAt - Date.now()) / 1000));
        expiry.textContent = remaining ? `اعتبار کد: ${remaining} ثانیه` : 'کد منقضی شده است؛ برای دریافت کد جدید، ارسال مجدد را بزنید.';
      }
    }
    setInterval(timer, 1000);
    function show(data) {
      length = Number(data.digits); code.maxLength = length;
      phone.value = data.phone; form.querySelector('.tenoweb-number').textContent = data.phone;
      until = Date.now() + Number(data.retry || 0) * 1000;
      expiresAt = Date.now() + Number(data.expires_in || 0) * 1000;
      step = 'code'; first.hidden = true; second.hidden = false; code.value = ''; last = ''; timer(); code.focus();
    }
    async function request(action) {
      if (busy) return;
      busy = true; form.querySelectorAll('button').forEach(b => b.disabled = true);
      status.textContent = 'لطفاً صبر کنید…';
      try {
        const body = new URLSearchParams({action: `tenoweb_mobile_${action}`, token, phone: digits(phone.value), code: digits(code.value), website: form.elements.website.value});
        const response = await fetch(tenowebMobile.url, {method: 'POST', credentials: 'same-origin', body, cache: 'no-store'});
        let result;
        try { result = JSON.parse(await response.text()); }
        catch (_) { throw new Error('سرور پاسخ نامعتبر داد. لطفاً دوباره تلاش کنید؛ اگر مشکل ادامه داشت با پشتیبانی تماس بگیرید.'); }
        if (!result || typeof result.success !== 'boolean' || !result.data || typeof result.data !== 'object') {
          throw new Error('پاسخ سرور معتبر نیست. صفحه را تازه‌سازی کنید و دوباره تلاش کنید.');
        }
        if (!result.success) {
          if (result.data.retry) until = Date.now() + Number(result.data.retry) * 1000;
          throw new Error(result.data.message || 'درخواست ناموفق بود.');
        }
        status.textContent = '';
        if (action === 'boot') { token = result.data.token; if (result.data.phone) show(result.data); }
        if (action === 'send') show(result.data);
        if (action === 'verify') window.location.assign(result.data.redirect);
      } catch (error) { status.textContent = error instanceof TypeError ? 'ارتباط با سرور برقرار نشد. دوباره تلاش کنید.' : error.message || 'ارتباط برقرار نشد. دوباره تلاش کنید.'; }
      finally { busy = false; form.querySelectorAll('button').forEach(b => b.disabled = !token); timer(); }
    }
    form.addEventListener('submit', event => { event.preventDefault(); if (token) request(step === 'phone' ? 'send' : 'verify'); });
    resend.addEventListener('click', () => request('send'));
    form.querySelector('.tenoweb-edit').addEventListener('click', () => { step = 'phone'; first.hidden = false; second.hidden = true; code.value = ''; last = ''; status.textContent = ''; phone.focus(); });
    code.addEventListener('input', () => {
      code.value = digits(code.value).replace(/\D/g, '').slice(0, length);
      if (code.value.length === length && code.value !== last && !busy) { last = code.value; request('verify'); }
    });
    request('boot');
  });
})();
