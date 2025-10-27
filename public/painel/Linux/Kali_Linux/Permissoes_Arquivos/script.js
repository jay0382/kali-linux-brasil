// Abrir Modal
document.getElementById("chownLink").addEventListener("click", function(event){
    event.preventDefault();
    document.getElementById("modalChown").style.display = "block";
    document.body.style.overflow = "hidden"; // trava o fundo
});

// Fechar Modal
document.getElementById("closeChown").addEventListener("click", function(){
  document.getElementById("modalChown").style.display = "none";
  document.body.style.overflow = ""; // destrava o fundo
});
