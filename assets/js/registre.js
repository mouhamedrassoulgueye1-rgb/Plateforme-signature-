/* Équipe 3 : page Registre (dut1/registre.php).
   Les lignes sont déjà dans la page (rendu serveur, utilisable sans JavaScript).
   Ce script ajoute : la recherche par nom, la pagination, et l'envoi des filtres de lieu dès qu'on change une liste. */
(function () {
  "use strict";

  const tableau = document.getElementById("registre");
  if (!tableau) { return; }
  const PAR_PAGE = Number(tableau.dataset.parPage) || 12;
  const lignes = Array.from(document.querySelectorAll("#registre-lignes .registre-ligne"));
  const recherche = document.getElementById("registre-recherche");
  const pagesEl = document.getElementById("registre-pages");
  const totalEl = document.getElementById("registre-total");
  const videEl = document.getElementById("registre-vide");
  let page = 1;

  /* Sans accents ni majuscules : « Ndèye » se trouve en tapant « ndeye ». */
  const simplifier = (t) => t.normalize("NFD").replace(/[̀-ͯ]/g, "").toLowerCase().trim();
  lignes.forEach((li) => { li.dataset.cle = simplifier(li.dataset.recherche || ""); });

  function afficher() {
    const q = simplifier(recherche ? recherche.value : "");
    const visibles = lignes.filter((li) => q === "" || li.dataset.cle.includes(q));
    const nbPages = Math.max(1, Math.ceil(visibles.length / PAR_PAGE));
    page = Math.min(page, nbPages);
    const debut = (page - 1) * PAR_PAGE;

    lignes.forEach((li) => { li.hidden = true; });
    visibles.slice(debut, debut + PAR_PAGE).forEach((li) => { li.hidden = false; });

    videEl.hidden = visibles.length > 0;
    if (lignes.length > 0 && visibles.length === 0) { videEl.textContent = "Personne ne correspond à cette recherche."; }
    totalEl.textContent = visibles.length + (visibles.length > 1 ? " personnes" : " personne");
    dessinerPages(nbPages);
  }

  function bouton(texte, cible, options) {
    const b = document.createElement("button");
    b.type = "button";
    b.textContent = texte;
    if (options && options.label) { b.setAttribute("aria-label", options.label); }
    if (cible === page && !(options && options.fleche)) {
      b.className = "classement-pager-active";
      b.setAttribute("aria-current", "page");
    }
    b.disabled = cible < 1 || (options && options.max && cible > options.max);
    b.addEventListener("click", () => { page = cible; afficher(); tableau.scrollIntoView({ block: "start", behavior: "smooth" }); });
    return b;
  }

  function dessinerPages(nbPages) {
    pagesEl.replaceChildren();
    if (nbPages <= 1) { return; }
    pagesEl.append(bouton("‹", page - 1, { fleche: true, label: "Page précédente" }));
    for (let p = 1; p <= nbPages; p++) {
      // Pages lointaines remplacées par « … » pour rester lisible sur téléphone
      if (p === 1 || p === nbPages || Math.abs(p - page) <= 1) {
        pagesEl.append(bouton(String(p), p, { label: "Page " + p }));
      } else if (Math.abs(p - page) === 2) {
        const s = document.createElement("span");
        s.textContent = "…";
        s.className = "registre-ellipse";
        pagesEl.append(s);
      }
    }
    pagesEl.append(bouton("›", page + 1, { fleche: true, max: nbPages, label: "Page suivante" }));
  }

  if (recherche) {
    recherche.addEventListener("input", () => { page = 1; afficher(); });
  }

  /* Lieu : changer le pavillon vide l'étage et la chambre, puis on envoie le formulaire. */
  const lieu = document.getElementById("registre-lieu");
  if (lieu) {
    lieu.querySelectorAll("select").forEach((sel) => {
      sel.addEventListener("change", () => {
        (sel.dataset.reinitialise || "").split(" ").filter(Boolean).forEach((nom) => {
          const autre = lieu.elements[nom];
          if (autre) { autre.value = ""; autre.disabled = true; }
        });
        lieu.querySelectorAll("select").forEach((s) => { if (s.value === "") { s.disabled = true; } });
        lieu.submit();
      });
    });
  }

  afficher();
}());
