(() => {
    const setVisibilityIcon = (button, hidden) => {
        button.querySelector("[data-eye]")?.toggleAttribute("hidden", hidden);
        button
            .querySelector("[data-eye-off]")
            ?.toggleAttribute("hidden", !hidden);
    };

    const balanceButton = document.querySelector("[data-toggle-balance]");
    let privateAmounts = false;
    try {
        privateAmounts =
            sessionStorage.getItem("danaceria-hide-amounts") === "true";
    } catch (_) {}
    const renderAmounts = () => {
        document.querySelectorAll("[data-private]").forEach((element) => {
            element.dataset.amount ??= element.textContent;
            element.textContent = privateAmounts
                ? "Rp ••••••"
                : element.dataset.amount;
        });
        // Chart bar titles also contain transaction amounts.
        document
            .querySelectorAll(".bar[title], .bar[data-amount-title]")
            .forEach((element) => {
                element.dataset.amountTitle ??= element.title;
                element.title = privateAmounts
                    ? "Nominal disembunyikan"
                    : element.dataset.amountTitle;
            });
        if (balanceButton) {
            balanceButton.setAttribute("aria-pressed", String(privateAmounts));
            balanceButton.setAttribute(
                "aria-label",
                privateAmounts ? "Tampilkan nominal" : "Sembunyikan nominal",
            );
            setVisibilityIcon(balanceButton, privateAmounts);
        }
    };
    renderAmounts();
    balanceButton?.addEventListener("click", () => {
        privateAmounts = !privateAmounts;
        try {
            sessionStorage.setItem(
                "danaceria-hide-amounts",
                String(privateAmounts),
            );
        } catch (_) {}
        renderAmounts();
    });

    document
        .querySelector("[data-toggle-password]")
        ?.addEventListener("click", (event) => {
            const button = event.currentTarget;
            const input = document.getElementById("password");
            const visible = input.type === "password";
            input.type = visible ? "text" : "password";
            button.setAttribute("aria-pressed", String(visible));
            button.setAttribute(
                "aria-label",
                visible ? "Sembunyikan kata sandi" : "Tampilkan kata sandi",
            );
            setVisibilityIcon(button, visible);
        });

    document.querySelectorAll("[data-dialog]").forEach((button) => {
        button.addEventListener("click", () => {
            const dialog = document.getElementById(
                `dialog-${button.dataset.dialog}`,
            );
            if (!dialog) return;
            dialog.showModal();
            document.body.classList.add("dialog-open");
        });
    });
    document.querySelectorAll("dialog").forEach((dialog) => {
        dialog.querySelectorAll("[data-close-dialog]").forEach((button) => {
            button.addEventListener("click", () => dialog.close());
        });
        dialog.addEventListener("click", (event) => {
            const rect = dialog.getBoundingClientRect();
            if (
                event.target === dialog &&
                (event.clientX < rect.left ||
                    event.clientX > rect.right ||
                    event.clientY < rect.top ||
                    event.clientY > rect.bottom)
            )
                dialog.close();
        });
        dialog.addEventListener("close", () =>
            document.body.classList.remove("dialog-open"),
        );
    });

    if ("serviceWorker" in navigator) {
        window.addEventListener("load", () => {
            navigator.serviceWorker.register("/sw.js").catch(() => {});
        });
    }
})();
