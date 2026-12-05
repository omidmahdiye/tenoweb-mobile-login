(() => {
    "use strict";
    const form = document.getElementById("tenoweb-otp-settings");
    if (form) {
        const passwordLogin = form.querySelector(
            'input[type=checkbox][name="tenoweb_mobile_settings[password_login]"]',
        );
        const passwordSignup = form.querySelector(
            'input[type=checkbox][name="tenoweb_mobile_settings[password_signup]"]',
        );
        const flowInput = key => form.querySelector(`[name="tenoweb_mobile_settings[${key}]"]:not([type=hidden])`);
        function syncPasswordOptions() {
            if (!passwordLogin || !passwordSignup) return;
            // Email signup requires password authentication. Other preferences remain editable.
            passwordSignup.disabled = !passwordLogin.checked;
            const generated=flowInput("generated_email").checked;
            form.querySelector("[data-generated-config]").hidden=!generated;
            const preview=form.querySelector("[data-generated-preview]");
            const pattern=flowInput("generated_email_pattern").value;
            preview.textContent=pattern.replaceAll("{mobile}","09123456789").replaceAll("{domain}",preview.dataset.domain).replaceAll("{random}","a1b2c3d4e5f6");
        }
        form.addEventListener("input",syncPasswordOptions);
        form.addEventListener("change",syncPasswordOptions);
        window.addEventListener("tenoweb:discard", syncPasswordOptions);
        syncPasswordOptions();
        let dirty = false;
        window.addEventListener("tenoweb:discard", () => {
            dirty = false;
        });
        const status = document.getElementById("tenoweb-otp-save-status");
        function changed() {
            dirty = true;
            status.textContent = "تغییرات ذخیره نشده است.";
        }
        form.addEventListener("input", changed);
        form.addEventListener("change", changed);
        form.addEventListener("submit", (event) => {
            const invalid = Array.from(
                form.querySelectorAll("input,select"),
            ).find((input) => !input.checkValidity());
            if (invalid) {
                event.preventDefault();
                window.tenowebAdmin?.openPanel(
                    invalid.closest("[data-panel]").dataset.panel,
                );
                invalid.reportValidity();
                return;
            }
            dirty = false;
        });
        window.addEventListener("beforeunload", (event) => {
            if (dirty) {
                event.preventDefault();
                event.returnValue = "";
            }
        });
        form.querySelector(".tenoweb-otp-reveal")?.addEventListener(
            "click",
            (event) => {
                const input = document.getElementById("tenoweb-api_key");
                const visible = input.type === "password";
                input.type = visible ? "text" : "password";
                event.currentTarget.textContent = visible
                    ? "پنهان کردن"
                    : "نمایش";
                event.currentTarget.setAttribute(
                    "aria-pressed",
                    String(visible),
                );
            },
        );
    }
    const table = document.querySelector(".tenoweb-otp-logs");
    if (!table) return;
    const rows = Array.from(table.querySelectorAll("tbody tr"));
    const search = document.getElementById("tenoweb-otp-search");
    const event = document.getElementById("tenoweb-otp-event");
    const previous = document.getElementById("tenoweb-otp-prev");
    const next = document.getElementById("tenoweb-otp-next");
    const date = document.getElementById("tenoweb-otp-date");
    date?.addEventListener("change", () => {
        page = 0;
        render();
    });
    let page = 0;
    const digits = (text) =>
        text.replace(/[۰-۹٠-٩]/g, (c) =>
            "۰۱۲۳۴۵۶۷۸۹".includes(c)
                ? "۰۱۲۳۴۵۶۷۸۹".indexOf(c)
                : "٠١٢٣٤٥٦٧٨٩".indexOf(c),
        );
    function render() {
        const query = digits(search.value.trim()).toLowerCase();
        const matches = rows.filter(
            (row) =>
                (!event.value || row.dataset.event === event.value) &&
                (!date?.value || row.dataset.date === date.value) &&
                digits(row.textContent).toLowerCase().includes(query),
        );
        const pages = Math.max(1, Math.ceil(matches.length / 20));
        page = Math.max(0, Math.min(page, pages - 1));
        rows.forEach((row) => {
            row.hidden = true;
        });
        matches.slice(page * 20, page * 20 + 20).forEach((row) => {
            row.hidden = false;
        });
        document.getElementById("tenoweb-otp-log-count").textContent =
            matches.length.toLocaleString("en-US") + " رویداد";
        document.getElementById("tenoweb-otp-page").textContent =
            `صفحه ${(page + 1).toLocaleString("en-US")} از ${pages.toLocaleString("en-US")}`;
        document.querySelector(".tenoweb-otp-pagination").hidden =
            matches.length <= 20;
        document.querySelector(".tenoweb-otp-empty").hidden =
            matches.length > 0;
        document.querySelector(".tenoweb-otp-empty").textContent = rows.length
            ? "گزارشی با این جستجو پیدا نشد."
            : "هنوز گزارشی ثبت نشده است.";
        previous.disabled = page === 0;
        next.disabled = page >= pages - 1;
    }
    search.addEventListener("input", () => {
        page = 0;
        render();
    });
    event.addEventListener("change", () => {
        page = 0;
        render();
    });
    previous.addEventListener("click", () => {
        page--;
        render();
    });
    next.addEventListener("click", () => {
        page++;
        render();
    });
    render();
})();
