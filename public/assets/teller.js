(() => {
    const form = document.querySelector("[data-transaction-form]");
    if (!form) return;
    const money = (value) =>
        new Intl.NumberFormat("id-ID", {
            style: "currency",
            currency: "IDR",
            maximumFractionDigits: 0,
        }).format(value);
    const source = form.querySelector("[data-source-customer]");
    const target = form.querySelector("[data-target-customer]");
    const amount = form.elements.amount;
    const balanceLabel = form.querySelector("[data-source-balance]");
    const amountHelp = form.querySelector("[data-amount-help]");
    const dialog = document.getElementById("transaction-review");
    const confirmButton = dialog.querySelector("[data-confirm-transaction]");
    const reviewButton = form.querySelector("[data-review-button]");
    let confirmed = false;
    let submitting = false;

    const update = () => {
        const balance = Number(source.selectedOptions[0]?.dataset.balance ?? 0);
        balanceLabel.textContent = source.value
            ? `Saldo tersedia: ${money(balance)}`
            : "Pilih customer untuk melihat saldo tersedia.";
        amount.setCustomValidity("");
        if (
            source.value &&
            (target || form.elements.type.value === "out") &&
            Number(amount.value) > balance
        ) {
            amount.setCustomValidity("Nominal melebihi saldo tersedia.");
        }
        amountHelp.textContent =
            amount.value && Number.isFinite(Number(amount.value))
                ? money(Number(amount.value))
                : "Masukkan nominal dalam rupiah, tanpa titik atau koma.";
        if (target) {
            target.setCustomValidity(
                source.value && source.value === target.value
                    ? "Pengirim dan penerima harus berbeda."
                    : "",
            );
        }
        confirmed = false;
    };
    source.addEventListener("change", update);
    target?.addEventListener("change", update);
    amount.addEventListener("input", update);
    update();

    const write = (selector, value) => {
        const element = dialog.querySelector(selector);
        if (element) element.textContent = value;
    };
    form.addEventListener("submit", (event) => {
        if (submitting) {
            event.preventDefault();
            return;
        }
        if (confirmed) {
            submitting = true;
            reviewButton.disabled = true;
            reviewButton.textContent = "Menyimpan transaksi…";
            return;
        }
        if (typeof dialog.showModal !== "function") return;
        event.preventDefault();
        write("[data-review-operation]", form.dataset.operation);
        write(
            "[data-review-source]",
            source.selectedOptions[0].textContent.trim(),
        );
        write(
            "[data-review-target]",
            target?.selectedOptions[0]?.textContent.trim(),
        );
        write("[data-review-amount]", money(Number(amount.value)));
        const date = form.elements.transacted_at.value;
        write(
            "[data-review-date]",
            date
                ? new Date(date).toLocaleString("id-ID", {
                      dateStyle: "long",
                      timeStyle: "short",
                      timeZone: form.elements.timezone.value || undefined,
                  })
                : "Saat transaksi diproses",
        );
        write(
            "[data-review-title]",
            form.elements.title.value.trim() || form.dataset.operation,
        );
        write(
            "[data-review-description]",
            form.elements.description.value.trim() ||
                "Tidak ada keterangan tambahan.",
        );
        dialog.showModal();
        document.body.classList.add("dialog-open");
    });
    dialog
        .querySelectorAll("[data-cancel-review]")
        .forEach((button) =>
            button.addEventListener("click", () => dialog.close()),
        );
    confirmButton.addEventListener("click", () => {
        confirmed = true;
        dialog.close();
        form.requestSubmit();
    });
    window.addEventListener("pageshow", (event) => {
        if (!event.persisted) return;
        confirmed = false;
        submitting = false;
        reviewButton.disabled = false;
        reviewButton.textContent = "Tinjau transaksi";
    });
})();
