// Abrir modais
//WEP
document.getElementById("wepLink").addEventListener("click", function(e) {
  e.preventDefault();
  document.getElementById("modalWep").style.display = "block";
  document.body.style.overflow = "hidden"; // trava o fundo
});

//WPA
document.getElementById("wpaLink").addEventListener("click", function(e) {
  e.preventDefault();
  document.getElementById("modalWpa").style.display = "block";
  document.body.style.overflow = "hidden"; // trava o fundo
});

//WPA2
document.getElementById("wpa2Link").addEventListener("click", function(e) {
  e.preventDefault();
  document.getElementById("modalWpa2").style.display = "block";
  document.body.style.overflow = "hidden"; // trava o fundo
});

//PMKID
document.getElementById("pmkidLink").addEventListener("click", function(e) {
  e.preventDefault();
  document.getElementById("modalPmkid").style.display = "block";
  document.body.style.overflow = "hidden"; // trava o fundo
});

// Fechar modais ao clicar no X
//WEP
document.getElementById("closeWep").addEventListener("click", function() {
  document.getElementById("modalWep").style.display = "none";
  document.body.style.overflow = ""; // destrava o fundo
});

//WPA
document.getElementById("closeWpa").addEventListener("click", function() {
  document.getElementById("modalWpa").style.display = "none";
  document.body.style.overflow = ""; // destrava o fundo
});

//WPA2
document.getElementById("closeWpa2").addEventListener("click", function() {
  document.getElementById("modalWpa2").style.display = "none";
  document.body.style.overflow = ""; // destrava o fundo
});

//PMKID
document.getElementById("closePmkid").addEventListener("click", function() {
  document.getElementById("modalPmkid").style.display = "none";
  document.body.style.overflow = ""; // destrava o fundo
});
