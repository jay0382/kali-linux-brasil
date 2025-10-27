function abrirModal() {
    document.getElementById('modal').style.display = 'block';
}

function fecharModal() {
    document.getElementById('modal').style.display = 'none';
}

// Opcional: Carregar códigos via AJAX futuramente para manter modularidade
// Exemplo:
// fetch('background.js')
//     .then(response => response.text())
//     .then(code => document.getElementById('backgroundCode').textContent = code);
