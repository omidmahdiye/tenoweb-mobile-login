(() => {
    "use strict";
    const digits = (value) =>
        String(value).replace(/[۰-۹٠-٩]/g, (c) =>
            "۰۱۲۳۴۵۶۷۸۹".includes(c)
                ? "۰۱۲۳۴۵۶۷۸۹".indexOf(c)
                : "٠١٢٣٤٥٦٧٨٩".indexOf(c),
        );
    const normalizePhone = (value) =>
        digits(value)
            .replace(/[\s\-()]/g, "")
            .replace(/^(?:\+98|0098|98)(9\d{9})$/, "0$1");
    const secondsLeft = (deadline) =>
        Math.max(0, Math.ceil((deadline - Date.now()) / 1000));
    const duration = (seconds) =>
        `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, "0")}`;
    document.querySelectorAll(".tenoweb-mobile").forEach((form) => {
        // Recovery forms use the plugin’s nonce-protected WordPress handler.
        if (form.dataset.mode === "password") return;
        if (!form.elements || !form.elements.phone) return;
        if (form.dataset.ready) return;
        form.dataset.ready = "true";
        const phone = form.elements.phone,
            code = form.elements.code;
        const first = form.querySelector(".tenoweb-phone-step"),
            second = form.querySelector(".tenoweb-code-step");
        const status = form.querySelector(".tenoweb-status"),
            resend = form.querySelector(".tenoweb-resend");
        const edit = form.querySelector(".tenoweb-edit"),
            retry = form.querySelector(".tenoweb-retry");
        const expiry = form.querySelector(".tenoweb-expiry");
        const sendButton = first.querySelector("[type=submit]"),
            verifyButton = second.querySelector("[type=submit]");
        const title = form.querySelector(".tenoweb-login-title"),
            description = form.querySelector(".tenoweb-login-description");
        const details = form.querySelector(".tenoweb-details-step"),
            confirmation = form.querySelector(".tenoweb-confirmation-step"),
            name = form.elements.name, secret = form.elements.password;
        let identifier = "";
        const emailEnabled = form.dataset.email === "1";
        const mobileEnabled = form.dataset.mobile !== "0";
        const nameMode = form.dataset.name || "required";
        const mobilePassword = form.dataset.mobilePassword || "optional";
        const emailValid = value => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value) && value.length <= 254;
        let token = "",
            length = 5,
            busy = "",
            until = 0,
            expiresAt = 0,
            verifyUntil = 0,
            bootUntil = 0,
            step = "phone",
            last = "",
            finished = false;
        function announce(message = "", kind = "info") {
            status.textContent = digits(message);
            status.dataset.kind = kind;
            form.dataset.feedback = message ? kind : "idle";
        }
        function invalid(input, message) {
            input.setAttribute("aria-invalid", "true");
            announce(message, "error");
            input.focus();
        }
        function buttonLabel(button, text, spinning) {
            button.querySelector(".tenoweb-button-label").textContent = text;
            button.querySelector(".tenoweb-spinner").hidden = !spinning;
        }
        function render() {
            const wait = secondsLeft(until),
                verifyWait = secondsLeft(verifyUntil),
                bootWait = secondsLeft(bootUntil),
                remaining = secondsLeft(expiresAt);
            sendButton.disabled =
                !!busy || finished || !token || wait > 0 || bootWait > 0;
            verifyButton.disabled =
                !!busy ||
                finished ||
                !token ||
                remaining === 0 ||
                verifyWait > 0;
            resend.disabled = !!busy || finished || !token || wait > 0;
            edit.disabled = !!busy || finished;
            retry.disabled = !!busy || finished || bootWait > 0;
            retry.textContent = bootWait
                ? `تلاش دوباره (${duration(bootWait)})`
                : "تلاش دوباره";
            phone.readOnly = !!busy || finished;
            code.readOnly = !!busy || finished;
            if(details) {
                const b=details.querySelector("[type=submit]");
                b.disabled=!!busy || finished || !token;
                buttonLabel(b, busy ? "در حال بررسی…" : step === "password" ? "ورود" : "تکمیل ثبت‌نام",!!busy);
                if(name) name.readOnly=!!busy || finished;
                if(secret) secret.readOnly=!!busy || finished;
                form.querySelectorAll(".tenoweb-back").forEach(b=>b.disabled=!!busy || finished);
            }
            form.setAttribute("aria-busy", String(!!busy));
            form.dataset.state = finished ? "success" : busy || (step === "code" && remaining === 0 ? "expired" : step);
            buttonLabel(
                sendButton,
                busy === "send"
                    ? "در حال ارسال کد…"
                    : wait
                      ? `دریافت کد پس از ${duration(wait)}`
                      : "ادامه",
                busy === "send",
            );
            buttonLabel(
                verifyButton,
                finished
                    ? "در حال ورود…"
                    : busy === "verify"
                      ? "در حال بررسی کد…"
                      : verifyWait
                        ? `تلاش دوباره پس از ${duration(verifyWait)}`
                        : "تایید و ادامه",
                busy === "verify" || finished,
            );
            resend.textContent = wait
                ? `ارسال مجدد (${duration(wait)})`
                : "ارسال مجدد کد";
            expiry.textContent = remaining
                ? `اعتبار کد: ${duration(remaining)}`
                : "کد منقضی شد؛ کد جدید بگیرید.";
        }
        function changeStep(next, focus = false) {
            step = next;
            first.hidden = next !== "phone";
            second.hidden = next !== "code";
            if(details) details.hidden = !["password","signup","profile"].includes(next);
            if(confirmation) confirmation.hidden = next !== "confirmation";
            title.textContent = ({phone:"ورود یا ثبت‌نام",code:"کد تایید",password:"رمز عبور",signup:"تکمیل ثبت‌نام",profile:"تکمیل ثبت‌نام",confirmation:"ایمیل را تایید کنید"})[next];
            if(details && !details.hidden) {
                details.querySelector(".tenoweb-identifier").textContent=identifier;
                details.querySelector(".tenoweb-name-field").hidden=next === "password" || nameMode === "hidden";
                details.querySelector(".tenoweb-password-recovery").hidden=next !== "password" || form.dataset.recovery === "0";
                const remember=details.querySelector(".tenoweb-remember");
                if(remember) remember.hidden=next !== "password" || form.dataset.remember === "0";
                if(secret) {
                    details.querySelector(".tenoweb-secret-field").hidden=next === "profile" && mobilePassword === "disabled";
                    secret.value="";secret.type="password";
                    secret.autocomplete=next === "password" ? "current-password" : "new-password";
                    details.querySelector(".tenoweb-secret-field label").textContent=next === "profile" && mobilePassword === "optional" ? "رمز عبور (اختیاری)" : "رمز عبور";
                    details.querySelector(".tenoweb-password-help").hidden=next === "password";
                    const reveal=details.querySelector(".tenoweb-reveal");
                    reveal.textContent="نمایش";reveal.setAttribute("aria-pressed","false");reveal.setAttribute("aria-label","نمایش رمز عبور");
                }
            }
            if(next === "confirmation") confirmation.querySelector(".tenoweb-confirm-email").textContent=identifier;
            description.textContent =
                next === "phone"
                    ? ""
                    : "کد به شماره زیر پیامک شد.";
            description.hidden = next !== "code";
            form.querySelectorAll(".tenoweb-steps li").forEach(
                (item, index) => {
                    if (index === (next === "phone" ? 0 : 1))
                        item.setAttribute("aria-current", "step");
                    else item.removeAttribute("aria-current");
                },
            );
            code.value = "";
            last = "";
            phone.removeAttribute("aria-invalid");
            code.removeAttribute("aria-invalid");
            render();
            if (focus) (next === "phone" ? phone : next === "code" ? code : next === "password" ? secret : next === "confirmation" ? confirmation.querySelector("button") : nameMode !== "hidden" ? name : secret && !details.querySelector(".tenoweb-secret-field").hidden ? secret : details.querySelector("[type=submit]")).focus();
        }
        function show(data, focus) {
            const count = Number(data.digits),
                normalized = normalizePhone(data.phone);
            if (
                !Number.isInteger(count) ||
                count < 4 ||
                count > 8 ||
                !/^09[0-9]{9}$/.test(normalized) ||
                !(Number(data.expires_in) > 0)
            )
                throw new Error(
                    "اطلاعات کد دریافت نشد. دوباره تلاش کنید.",
                );
            length = count;
            code.maxLength = length;
            code.placeholder = "—".repeat(length);
            code.setAttribute("aria-label", `کد تایید ${length} رقمی`);
            phone.value = normalized;
            form.querySelector(".tenoweb-number").textContent = normalized;
            until = Date.now() + Math.max(0, Number(data.retry) || 0) * 1000;
            expiresAt = Date.now() + Number(data.expires_in) * 1000;
            verifyUntil = 0;
            changeStep("code", focus);
        }
        async function request(action) {
            if (busy || finished) return;
            if (action === "send" && step === "phone" && emailEnabled && phone.value.includes("@")) {
                identifier=phone.value.trim().toLowerCase();
                if(!emailValid(identifier)) {invalid(phone,"ایمیل معتبر وارد کنید.");return;}
                action="identify";
            }
            if(["email_login","email_signup","complete"].includes(action)) {
                if(action !== "email_login" && ((nameMode === "required" && !name.value.trim()) || name.value.length>100)) {invalid(name,"نام خود را وارد کنید.");return;}
                if(action === "email_login" && !secret.value) {invalid(secret,"رمز عبور را وارد کنید.");return;}
                if(action !== "email_login" && (action === "email_signup" || (action === "complete" && mobilePassword === "required") || (secret && secret.value)) && Array.from(secret.value).length<12) {invalid(secret,"رمز باید حداقل 12 کاراکتر باشد.");return;}
            }
            if(action === "identify" && (!token || secondsLeft(bootUntil))) return;
            if (action === "send") {
                if(!mobileEnabled) {invalid(phone,"ایمیل معتبر وارد کنید.");return;}
                if (!token || secondsLeft(until) || secondsLeft(bootUntil))
                    return;
                const normalized = normalizePhone(phone.value);
                if (!/^09[0-9]{9}$/.test(normalized)) {
                    invalid(
                        phone,
                        emailEnabled ? "موبایل یا ایمیل معتبر وارد کنید." : "شماره موبایل معتبر مانند 09123456789 وارد کنید.",
                    );
                    return;
                }
                phone.value = normalized;
            }
            if (action === "verify") {
                if (!token || secondsLeft(verifyUntil)) return;
                if (!secondsLeft(expiresAt)) {
                    announce(
                        "کد منقضی شده است. ارسال مجدد کد را بزنید.",
                        "error",
                    );
                    resend.focus();
                    return;
                }
                code.value = digits(code.value)
                    .replace(/\D/g, "")
                    .slice(0, length);
                if (code.value.length !== length) {
                    invalid(
                        code,
                        `کد ${length} رقمی پیامک‌شده را کامل وارد کنید.`,
                    );
                    return;
                }
            }
            if (action === "boot" && secondsLeft(bootUntil)) return;
            busy = action;
            retry.hidden = true;
            phone.removeAttribute("aria-invalid");
            code.removeAttribute("aria-invalid");
            announce(({boot:"در حال آماده‌سازی…",send:"در حال ارسال کد…",verify:"در حال بررسی کد…",identify:"در حال بررسی…",email_login:"در حال ورود…",email_signup:"در حال ثبت‌نام…",complete:"در حال ثبت‌نام…"})[action]);
            render();
            let focusCode = false;
            const controller = new AbortController();
            const timeout = setTimeout(() => controller.abort(), 20000);
            try {
                const body = new URLSearchParams({
                    action: `tenoweb_mobile_${action}`,
                    token,
                    phone: normalizePhone(phone.value),
                    code: digits(code.value),
                    website: form.elements.website.value,
                    email: identifier,
                    name: name ? name.value : "",
                    password: secret && ["email_login","email_signup","complete"].includes(action) ? secret.value : "",
                    rememberme: form.elements.rememberme && form.elements.rememberme.checked ? "1" : "",
                    context:
                        form.dataset.context === "checkout"
                            ? "checkout"
                            : "account",
                });
                const response = await fetch(tenowebMobile.url, {
                    method: "POST",
                    credentials: "same-origin",
                    body,
                    cache: "no-store",
                    signal: controller.signal,
                });
                let result;
                try {
                    result = JSON.parse(await response.text());
                } catch (_) {
                    throw new Error(
                        "پاسخ سرور معتبر نیست. دوباره تلاش کنید.",
                    );
                }
                if (
                    !result ||
                    typeof result.success !== "boolean" ||
                    !result.data ||
                    typeof result.data !== "object"
                )
                    throw new Error(
                        "پاسخ سرور معتبر نیست. دوباره تلاش کنید.",
                    );
                if (!result.success) {
                    const deadline =
                        Date.now() +
                        Math.max(0, Number(result.data.retry) || 0) * 1000;
                    if(action === "email_login" && secret) secret.setAttribute("aria-invalid","true");
                    if (action === "boot") bootUntil = deadline;
                    if (action === "send") until = deadline;
                    if (action === "verify") {
                        verifyUntil = deadline;
                        code.setAttribute("aria-invalid", "true");
                    }
                    throw new Error(
                        result.data.message ||
                            "درخواست انجام نشد. دوباره تلاش کنید.",
                    );
                }
                if (action === "boot") {
                    if (
                        typeof result.data.token !== "string" ||
                        !result.data.token
                    )
                        throw new Error(
                            "اتصال ورود آماده نشد. دوباره تلاش کنید.",
                        );
                    token = result.data.token;
                    bootUntil = Date.now() + 2100;
                    if(result.data.next === "profile" && details) {
                        identifier=result.data.phone;phone.value=identifier;changeStep("profile");
                    } else if (result.data.phone) show(result.data, false);
                    else {
                        until =
                            Date.now() +
                            Math.max(0, Number(result.data.retry) || 0) * 1000;
                        expiresAt = 0;
                        verifyUntil = 0;
                        changeStep("phone");
                    }
                    announce(form.dataset.updated === "1" ? "رمز تغییر کرد. با رمز جدید وارد شوید." : "", "success");
                }
                if (action === "send") {
                    show(result.data, false);
                    focusCode = true;
                    announce("کد تایید ارسال شد.", "announcement");
                }
                if(["identify","email_login","email_signup","complete","verify"].includes(action) && result.data.next) {
                    if(!["password","signup","profile","confirmation"].includes(result.data.next) || !details) throw new Error("پاسخ سرور معتبر نیست. صفحه را تازه‌سازی کنید.");
                    identifier=result.data.identifier || result.data.phone || identifier;
                    changeStep(result.data.next,true);
                    announce();
                } else if (["verify","complete","email_login","email_signup"].includes(action)) {
                    if (
                        typeof result.data.redirect !== "string" ||
                        !result.data.redirect
                    )
                        throw new Error(
                            "آدرس ورود دریافت نشد. صفحه را تازه‌سازی کنید.",
                        );
                    const destination = new URL(
                        result.data.redirect,
                        window.location.href,
                    );
                    if (!["http:", "https:"].includes(destination.protocol))
                        throw new Error(
                            "آدرس ورود معتبر نیست. صفحه را تازه‌سازی کنید.",
                        );
                    finished = true;
                    announce("در حال ورود به حساب…", "success");
                    window.location.assign(destination.href);
                }
            } catch (error) {
                announce(
                    error.name === "AbortError"
                        ? "پاسخی دریافت نشد. دوباره تلاش کنید؛ کد دریافتی را نگه دارید."
                        : error instanceof TypeError
                          ? "اتصال برقرار نشد. اینترنت خود را بررسی و دوباره تلاش کنید."
                          : error.message ||
                            "ارتباط برقرار نشد. دوباره تلاش کنید.",
                    "error",
                );
                // Boot recovers the existing server session without automatically sending another SMS.
                retry.hidden = false;
            } finally {
                clearTimeout(timeout);
                busy = "";
                render();
                if (focusCode) code.focus();
            }
        }
        const ticker = setInterval(() => {
            if (!form.isConnected) {
                clearInterval(ticker);
                return;
            }
            render();
        }, 1000);
        form.addEventListener("submit", (event) => {
            event.preventDefault();
            request(({phone:"send",code:"verify",password:"email_login",signup:"email_signup",profile:"complete"})[step] || "boot");
        });
        resend.addEventListener("click", () => request("send"));
        retry.addEventListener("click", () => request("boot"));
        edit.addEventListener("click", () => {
            if (busy || finished) return;
            changeStep("phone", true);
            announce();
            retry.hidden = true;
        });
        form.querySelectorAll(".tenoweb-back").forEach(button=>button.addEventListener("click",()=>{
            if(busy || finished) return;
            if(secret) secret.value="";
            changeStep("phone",true);announce();retry.hidden=true;
        }));
        if(secret) {
            form.querySelector(".tenoweb-reveal").addEventListener("click",event=>{
                const shown=secret.type === "password";secret.type=shown ? "text" : "password";
                event.currentTarget.textContent=shown ? "پنهان" : "نمایش";
                event.currentTarget.setAttribute("aria-label",shown ? "پنهان کردن رمز عبور" : "نمایش رمز عبور");
                event.currentTarget.setAttribute("aria-pressed",String(shown));
            });
        }
        [name,secret].filter(Boolean).forEach(input=>input.addEventListener("input",()=>{
            input.removeAttribute("aria-invalid");if(status.dataset.kind === "error") announce();
        }));
        phone.addEventListener("input", () => {
            phone.value = digits(phone.value);
            phone.removeAttribute("aria-invalid");
            if (status.dataset.kind === "error") announce();
        });
        code.addEventListener("input", () => {
            code.value = digits(code.value).replace(/\D/g, "").slice(0, length);
            code.removeAttribute("aria-invalid");
            if (status.dataset.kind === "error") announce();
            if (code.value.length < length) last = "";
            if (
                form.dataset.autosubmit !== "0" &&
                step === "code" &&
                code.value.length === length &&
                code.value !== last &&
                !busy &&
                !finished &&
                !secondsLeft(verifyUntil)
            ) {
                last = code.value;
                request("verify");
            }
        });
        document.addEventListener("visibilitychange", render);
        request("boot");
    });
})();
