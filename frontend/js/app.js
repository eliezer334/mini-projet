const API = "../backend/api/taches.php"; // chemin vers le back-end
const liste = document.getElementById("liste");
const compteur = document.getElementById("compteur");

// Envoie une requête à l'API PHP et renvoie la réponse en JSON
async function appel(methode, donnees) {
  const options = { method: methode, headers: { "Content-Type": "application/json" } };
  if (donnees) options.body = JSON.stringify(donnees);
  const reponse = await fetch(API, options);
  return reponse.json();
}

// Affiche toutes les tâches
async function afficher() {
  const taches = await appel("GET");
  liste.innerHTML = "";
  taches.forEach(t => {
    const li = document.createElement("li");
    if (t.fait) li.classList.add("fait");

    const caseCoche = document.createElement("input");
    caseCoche.type = "checkbox";
    caseCoche.checked = t.fait;
    caseCoche.onchange = async () => { await appel("PATCH", { id: t.id }); afficher(); };

    const texte = document.createElement("span");
    texte.textContent = t.titre; // textContent évite l'injection de code

    const bouton = document.createElement("button");
    bouton.className = "suppr";
    bouton.textContent = "Supprimer";
    bouton.onclick = async () => { await appel("DELETE", { id: t.id }); afficher(); };

    li.append(caseCoche, texte, bouton);
    liste.appendChild(li);
  });
  const restantes = taches.filter(t => !t.fait).length;
  compteur.textContent = taches.length
    ? `${restantes} tâche(s) à faire sur ${taches.length}`
    : "Aucune tâche pour le moment.";
}

document.getElementById("formulaire").addEventListener("submit", async e => {
  e.preventDefault();
  const champ = document.getElementById("titre");
  await appel("POST", { titre: champ.value });
  champ.value = "";
  afficher();
});

afficher();
