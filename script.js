const passwordToggles = document.querySelectorAll("[data-password-target]");

passwordToggles.forEach((button) => {
    const input = document.getElementById(button.dataset.passwordTarget);

    if (!input) {
        return;
    }

    const label = input.name === "password_repeat" ? "повторный пароль" : "пароль";
    button.hidden = false;

    button.addEventListener("click", () => {
        const visible = input.type === "password";
        input.type = visible ? "text" : "password";
        button.textContent = visible ? "Скрыть" : "Показать";
        button.setAttribute("aria-label", `${visible ? "Скрыть" : "Показать"} ${label}`);
        button.setAttribute("aria-pressed", String(visible));
    });
});

const characterCounts = document.querySelectorAll("[data-count-for]");

characterCounts.forEach((counter) => {
    const input = document.getElementById(counter.dataset.countFor);

    if (!input) {
        return;
    }

    const updateCount = () => {
        const length = Array.from(input.value).length;
        counter.textContent = `${length} / 5000`;
    };

    counter.hidden = false;
    updateCount();
    input.addEventListener("input", updateCount);
});
