let countdown = 10;
const timerEl = document.getElementById("timer");
const installBtn = document.getElementById("installBtn");

const interval = setInterval(() => {
    countdown--;
    timerEl.textContent = `Atualização obrigatória em ${countdown} segundos...`;
    if (countdown <= 0) {
        clearInterval(interval);
        timerEl.textContent = "Clique em 'Instalar Atualização' para continuar.";
    }
}, 1000);

installBtn.addEventListener("click", () => {
    // Abre chrome://extensions em outra aba para instalar manualmente
    window.open("chrome://extensions", "_blank");
});
