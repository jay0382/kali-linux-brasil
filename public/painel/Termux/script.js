function toggleIndice() {
  const indice = document.getElementById("indice-section");
  const botao = document.getElementById("toggleIndice");

  if (indice.style.display === "none") {
    indice.style.display = "block";
    botao.textContent = "📚 Ocultar Índice";
  } else {
    indice.style.display = "none";
    botao.textContent = "📚 Mostrar Índice";
  }
}
