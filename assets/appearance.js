(() => {
    const form = document.getElementById("tenoweb-otp-settings");
    const preview = document.querySelector("[data-login-preview]");
    if (!form || !preview) return;
    const field = (key) =>
        form.elements.namedItem(`tenoweb_mobile_settings[${key}]`);
    function luminance(hex) {
        const rgb = hex
            .slice(1)
            .match(/../g)
            .map((x) => parseInt(x, 16) / 255)
            .map((v) =>
                v <= 0.04045 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4,
            );
        return rgb[0] * 0.2126 + rgb[1] * 0.7152 + rgb[2] * 0.0722;
    }
    function contrast(a, b) {
        const x = luminance(a),
            y = luminance(b);
        return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05);
    }
    function update() {
        for (const key of ["accent", "ink", "muted", "surface", "border"])
            preview.style.setProperty(
                "--preview-" + key,
                field("color_" + key).value,
            );
        preview.style.borderRadius = field("form_radius").value + "px";
        preview.style.maxWidth = field("form_width").value + "px";
        preview.style.fontFamily =
            field("form_font").value === "system"
                ? "Tahoma,Arial,sans-serif"
                : "TenowebVazirmatn,Tahoma,sans-serif";
        preview.style.boxShadow =
            field("form_shadow").value === "1"
                ? "0 12px 40px rgb(21 44 75 / 5%)"
                : "none";
        document
            .querySelectorAll("[data-theme]")
            .forEach((button) =>
                button.setAttribute(
                    "aria-pressed",
                    String(
                        button.dataset.theme ===
                            field("appearance_theme").value,
                    ),
                ),
            );
        const ok =
            contrast(field("color_accent").value, "#ffffff") >= 4.5 &&
            contrast(field("color_ink").value, field("color_surface").value) >=
                4.5 &&
            contrast(
                field("color_muted").value,
                field("color_surface").value,
            ) >= 4.5;
        document.querySelector("[data-contrast]").textContent = ok
            ? "کنتراست متن‌ها مناسب است."
            : "کنتراست برخی رنگ‌ها کم است. تفاوت رنگ متن و پس‌زمینه را بیشتر کنید.";
    }
    form.querySelectorAll("[data-appearance]").forEach((input) =>
        input.addEventListener("input", () => {
            field("appearance_theme").value = "custom";
            update();
        }),
    );
    document.querySelectorAll("[data-theme]").forEach((button) =>
        button.addEventListener("click", () => {
            const theme = tenoAppearance.presets[button.dataset.theme];
            for (const key of ["accent", "ink", "muted", "surface", "border"])
                field("color_" + key).value = theme[key];
            if (theme.radius) field("form_radius").value = theme.radius;
            field("appearance_theme").value = button.dataset.theme;
            update();
            field("appearance_theme").dispatchEvent(
                new Event("input", { bubbles: true }),
            );
        }),
    );
    form.querySelector("[data-select-logo]").addEventListener("click", () => {
        if (!window.wp?.media) return;
        const frame = wp.media({
            title: "انتخاب نشان سایت",
            library: { type: "image" },
            multiple: false,
            button: { text: "استفاده از تصویر" },
        });
        frame.on("select", () => {
            const item = frame.state().get("selection").first().toJSON();
            field("logo_id").value = item.id;
            const img = document.createElement("img");
            img.src = item.sizes?.medium?.url || item.url;
            img.alt = "نشان سایت";
            preview.querySelector("[data-preview-logo]").replaceChildren(img);
            field("logo_id").dispatchEvent(
                new Event("input", { bubbles: true }),
            );
        });
        frame.open();
    });
    form.querySelector("[data-remove-logo]").addEventListener("click", () => {
        field("logo_id").value = "0";
        preview.querySelector("[data-preview-logo]").replaceChildren();
        field("logo_id").dispatchEvent(new Event("input", { bubbles: true }));
    });
    update();
})();
