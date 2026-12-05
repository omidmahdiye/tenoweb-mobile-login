import { readFileSync } from "node:fs";
import vm from "node:vm";
import assert from "node:assert/strict";
const source = readFileSync(
    new URL("../assets/login.js", import.meta.url),
    "utf8",
);
const settle = () => new Promise((resolve) => setTimeout(resolve, 5));
function node() {
    return {
        value: "",
        textContent: "",
        hidden: false,
        disabled: false,
        readOnly: false,
        dataset: {},
        attrs: {},
        handlers: {},
        focusCount: 0,
        addEventListener(n, f) {
            this.handlers[n] = f;
        },
        focus() {
            this.focusCount++;
        },
        setAttribute(n, v) {
            this.attrs[n] = v;
        },
        removeAttribute(n) {
            delete this.attrs[n];
        },
        querySelector() {},
    };
}
function setup(responder) {
    const phone = node(),
        code = node(),
        website = node(),
        status = node(),
        resend = node(),
        edit = node(),
        retry = node(),
        first = node(),
        second = node(),
        number = node(),
        expiry = node(),
        send = node(),
        verify = node(),
        title = node(),
        description = node(),
        steps = [node(), node()];
    for (const button of [send, verify]) {
        const label = node(),
            spinner = node();
        button.querySelector = (s) =>
            s === ".tenoweb-button-label" ? label : spinner;
    }
    first.querySelector = () => send;
    second.querySelector = () => verify;
    const selectors = {
        ".tenoweb-phone-step": first,
        ".tenoweb-code-step": second,
        ".tenoweb-status": status,
        ".tenoweb-resend": resend,
        ".tenoweb-edit": edit,
        ".tenoweb-retry": retry,
        ".tenoweb-number": number,
        ".tenoweb-expiry": expiry,
        ".tenoweb-login-title": title,
        ".tenoweb-login-description": description,
    };
    const form = Object.assign(node(), {
        isConnected: true,
        elements: { phone, code, website },
        querySelector: (s) => selectors[s],
        querySelectorAll: () => steps,
    });
    let now = 100000,
        tick;
    const calls = [];
    let redirected = "";
    const context = {
        document: { querySelectorAll: () => [form], addEventListener() {} },
        Date: { now: () => now },
        setInterval(f) {
            tick = f;
            return 1;
        },
        clearInterval() {},
        setTimeout() {
            return 1;
        },
        clearTimeout() {},
        AbortController,
        URL,
        URLSearchParams,
        TypeError,
        window: {
            location: {
                href: "https://shop.example/my-account/",
                assign(url) {
                    redirected = url;
                },
            },
        },
        tenowebMobile: { url: "/ajax" },
        fetch: async (url, args) => {
            const body = Object.fromEntries(args.body);
            calls.push(body);
            const data = await responder(body, calls.length);
            return {
                text: async () =>
                    typeof data === "string" ? data : JSON.stringify(data),
            };
        },
    };
    vm.runInNewContext(source, context);
    return {
        phone,
        code,
        status,
        resend,
        edit,
        retry,
        first,
        second,
        expiry,
        send,
        verify,
        form,
        calls,
        advance(ms) {
            now += ms;
            tick();
        },
        submit() {
            form.handlers.submit({ preventDefault() {} });
        },
        redirected: () => redirected,
    };
}
const boot = {
    success: true,
    data: { token: "token", digits: 6, phone: "", retry: 0, expires_in: 0 },
};
const sent = {
    success: true,
    data: { digits: 6, phone: "09123456789", retry: 60, expires_in: 600 },
};
const ui = setup((body) =>
    body.action.endsWith("boot")
        ? boot
        : body.action.endsWith("send")
          ? sent
          : "<p>خطای مهم</p>",
);
await settle();
assert.equal(ui.send.disabled, true, "Fresh-session anti-bot delay");
ui.advance(2200);
assert.equal(ui.send.disabled, false);
ui.phone.value = "123";
ui.submit();
await settle();
assert.equal(ui.calls.length, 1, "Invalid phone rejected before sending");
assert.equal(ui.phone.attrs["aria-invalid"], "true");
ui.phone.value = "+۹۸۹۱۲۳۴۵۶۷۸۹";
ui.submit();
await settle();
assert.equal(ui.calls[1].phone, "09123456789");
assert.equal(ui.second.hidden, false);
assert.equal(ui.code.readOnly, false);
assert.equal(ui.code.focusCount, 1);
assert.equal(ui.expiry.textContent, "اعتبار کد: 10:00");
ui.code.value = "۱۲۳۴۵۶";
ui.code.handlers.input();
ui.code.handlers.input();
await settle();
assert.equal(ui.calls.length, 3, "Only one automatic verification");
assert.equal(ui.code.value, "123456");
assert.match(ui.status.textContent, /پاسخ سرور معتبر نیست/);
assert.doesNotMatch(ui.status.textContent, /<p>|JSON|Unexpected/);
assert.equal(ui.retry.hidden, false, "Recovery available");
ui.submit();
await settle();
assert.equal(
    ui.calls.length,
    4,
    "Same code can be retried explicitly after network failure",
);
ui.edit.handlers.click();
assert.equal(ui.first.hidden, false);
assert.equal(
    ui.send.disabled,
    true,
    "Changing phone does not bypass server resend cooldown",
);
ui.advance(61000);
assert.equal(ui.send.disabled, false);
const broken = setup((body, n) => (n === 1 ? "<html>error</html>" : boot));
await settle();
assert.equal(broken.retry.hidden, false);
broken.retry.handlers.click();
await settle();
broken.advance(2200);
assert.equal(broken.send.disabled, false, "Boot retry restores usable form");
const restored = setup((body) =>
    body.action.endsWith("boot")
        ? {
              success: true,
              data: { ...sent.data, token: "token", expires_in: 1 },
          }
        : { success: true, data: { redirect: "/my-account/" } },
);
await settle();
restored.advance(2000);
restored.code.value = "123456";
restored.submit();
assert.equal(
    restored.calls.length,
    1,
    "Expired code not sent for verification",
);
assert.equal(restored.verify.disabled, true);
const success = setup((body) =>
    body.action.endsWith("boot")
        ? { success: true, data: { ...sent.data, token: "token" } }
        : { success: true, data: { redirect: "/my-account/" } },
);
await settle();
success.code.value = "١٢٣٤٥٦";
success.code.handlers.input();
await settle();
assert.equal(success.redirected(), "https://shop.example/my-account/");
assert.equal(
    success.verify.disabled,
    true,
    "Successful login stays locked during redirect",
);
assert.equal(success.code.value, "123456");
const expiredSession = setup((body, call) =>
    call === 1
        ? { success: true, data: { ...sent.data, token: "old-token" } }
        : body.action.endsWith("verify")
          ? { success: false, data: { message: "Session expired" } }
          : {
                success: true,
                data: { ...boot.data, token: "new-token", retry: 30 },
            },
);
await settle();
expiredSession.advance(2200);
expiredSession.code.value = "123456";
expiredSession.code.handlers.input();
await settle();
expiredSession.retry.handlers.click();
await settle();
assert.equal(
    expiredSession.first.hidden,
    false,
    "Expired-session recovery returns to phone entry",
);
assert.equal(
    expiredSession.send.disabled,
    true,
    "Recovered session preserves server resend delay",
);
expiredSession.advance(31000);
assert.equal(expiredSession.send.disabled, false);
console.log(
    "Phone validation, English digits, autofill submission, cooldowns, expiry, recovery, duplicate protection and success redirect passed.",
);

vm.runInNewContext(source, {
    document: { querySelectorAll: () => [{ dataset: { mode: "password" } }] },
});
console.log("Native password form is ignored by OTP initialization.");
