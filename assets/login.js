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
        // Password forms submit through WooCommerce's nonce-protected login handler.
        if (form.dataset.mode === "password") return;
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
                : "تلاش دوباره برای اتصال";
            phone.readOnly = !!busy || finished;
            code.readOnly = !!busy || finished;
            form.setAttribute("aria-busy", String(!!busy));
            buttonLabel(
                sendButton,
                busy === "send"
                    ? "در حال ارسال کد…"
                    : wait
                      ? `دریافت کد پس از ${duration(wait)}`
                      : "دریافت کد تایید",
                busy === "send",
            );
            buttonLabel(
                verifyButton,
                finished
                    ? "در حال ورود به حساب…"
                    : busy === "verify"
                      ? "در حال بررسی کد…"
                      : verifyWait
                        ? `تلاش دوباره پس از ${duration(verifyWait)}`
                        : "تایید و ورود",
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
            title.textContent =
                next === "phone" ? "ورود به حساب" : "کد تایید را وارد کنید";
            description.textContent =
                next === "phone"
                    ? "با شماره موبایل وارد شوید یا حساب جدید بسازید."
                    : "کد ارسال‌شده به شماره زیر را وارد کنید.";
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
            if (focus) (next === "phone" ? phone : code).focus();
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
                    "اطلاعات کد دریافت نشد. دوباره برای اتصال تلاش کنید.",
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
            if (action === "send") {
                if (!token || secondsLeft(until) || secondsLeft(bootUntil))
                    return;
                const normalized = normalizePhone(phone.value);
                if (!/^09[0-9]{9}$/.test(normalized)) {
                    invalid(
                        phone,
                        "شماره موبایل معتبر مانند 09123456789 وارد کنید.",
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
            announce(
                action === "boot"
                    ? "در حال آماده‌سازی ورود…"
                    : action === "send"
                      ? "در حال ارسال کد تایید…"
                      : "در حال بررسی کد…",
            );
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
                        "سرور پاسخ نامعتبر داد. دوباره تلاش کنید یا از ورود با رمز عبور استفاده کنید.",
                    );
                }
                if (
                    !result ||
                    typeof result.success !== "boolean" ||
                    !result.data ||
                    typeof result.data !== "object"
                )
                    throw new Error(
                        "پاسخ سرور معتبر نیست. دوباره برای اتصال تلاش کنید.",
                    );
                if (!result.success) {
                    const deadline =
                        Date.now() +
                        Math.max(0, Number(result.data.retry) || 0) * 1000;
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
                    if (result.data.phone) show(result.data, false);
                    else {
                        until =
                            Date.now() +
                            Math.max(0, Number(result.data.retry) || 0) * 1000;
                        expiresAt = 0;
                        verifyUntil = 0;
                        changeStep("phone");
                    }
                    announce();
                }
                if (action === "send") {
                    show(result.data, false);
                    focusCode = true;
                    announce("کد تایید ارسال شد.", "announcement");
                }
                if (action === "verify") {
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
                    announce("شماره تایید شد. در حال ورود به حساب…", "success");
                    window.location.assign(destination.href);
                }
            } catch (error) {
                announce(
                    error.name === "AbortError"
                        ? "پاسخ سرور طول کشید. دوباره برای اتصال تلاش کنید؛ اگر کد دریافت کرده‌اید آن را نگه دارید."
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
            request(step === "phone" ? "send" : "verify");
        });
        resend.addEventListener("click", () => request("send"));
        retry.addEventListener("click", () => request("boot"));
        edit.addEventListener("click", () => {
            if (busy || finished) return;
            changeStep("phone", true);
            announce();
            retry.hidden = true;
        });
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
