// Simulation automatique du coût et du délai + page de garde séparée + détection pages PDF

document.addEventListener("DOMContentLoaded", function () {
    const container = document.getElementById("simulateur-app");
    if (!container) {
        return;
    }

    const tarifsBruts = JSON.parse(container.getAttribute("data-tarifs") || "[]");
    const gardes = JSON.parse(container.getAttribute("data-gardes") || "{}");
    const urlComptage = container.getAttribute("data-url-comptage") || "";
    const csrfInput = container.querySelector('input[name="csrf_token"]');

    const selectType = document.getElementById("type_code");
    const selectCouleur = document.getElementById("mode_couleur");
    const checkRectoVerso = document.getElementById("recto_verso");
    const checkPageGarde = document.getElementById("avec_page_garde");
    const blocGarde = document.getElementById("options-page-garde");
    const selectModeGarde = document.getElementById("mode_garde");
    const inputFichierGarde = document.getElementById("fichier_garde");
    const inputPages = document.getElementById("nb_pages");
    const inputExemplaires = document.getElementById("nb_exemplaires");
    const inputFichier = document.getElementById("document");
    const infoPagesAuto = document.getElementById("info-pages-auto");

    const outCout = document.getElementById("simu-cout");
    const outCoutInt = document.getElementById("simu-cout-interieur");
    const outCoutGarde = document.getElementById("simu-cout-garde");
    const outDelai = document.getElementById("simu-delai");
    const outPages = document.getElementById("simu-total-pages");
    const outDetailPages = document.getElementById("simu-detail-pages");

    function trouverTarif(code) {
        return tarifsBruts.find(function (item) {
            return item.code === code;
        }) || null;
    }

    function basculerOptionsGarde() {
        const active = checkPageGarde ? checkPageGarde.checked : false;
        if (blocGarde) {
            blocGarde.style.display = active ? "block" : "none";
        }
        if (inputFichierGarde) {
            inputFichierGarde.required = active;
            if (!active) {
                inputFichierGarde.value = "";
            }
        }
        if (!active && selectModeGarde) {
            selectModeGarde.value = "aucune";
        } else if (active && selectModeGarde && selectModeGarde.value === "aucune") {
            selectModeGarde.value = "laser";
        }
    }

    function mettreAJourSimulation() {
        const tarif = trouverTarif(selectType ? selectType.value : "");
        if (!tarif) {
            return;
        }

        const nbPages = Math.max(1, parseInt(inputPages ? inputPages.value : "1", 10) || 1);
        const nbExemplaires = Math.max(1, parseInt(inputExemplaires ? inputExemplaires.value : "1", 10) || 1);
        const estCouleur = selectCouleur && selectCouleur.value === "couleur";
        const estRectoVerso = checkRectoVerso ? checkRectoVerso.checked : false;
        const avecGarde = checkPageGarde ? checkPageGarde.checked : false;
        const codeGarde = avecGarde && selectModeGarde ? selectModeGarde.value : "aucune";
        const infoGarde = gardes[codeGarde] || { prix: 0, temps_h: 0 };

        // Si la page de garde est un fichier séparé, nbPages représente le document intérieur
        const pagesInterieures = nbPages;
        const pagesGarde = avecGarde ? 1 : 0;

        let prixPage = estCouleur
            ? parseFloat(tarif.prix_couleur_page)
            : parseFloat(tarif.prix_nb_page);

        if (estRectoVerso) {
            prixPage *= 0.9;
        }

        const totalInt = pagesInterieures * nbExemplaires;
        const totalGarde = pagesGarde * nbExemplaires;
        const totalPages = totalInt + totalGarde;

        const coutInterieur = totalInt * prixPage;
        const coutGarde = totalGarde * (parseFloat(infoGarde.prix) || 0);
        const fraisFinition = (parseFloat(tarif.frais_finition) || 0) * nbExemplaires;
        const coutEstime = coutInterieur + coutGarde + fraisFinition;

        const vitesse = Math.max(1, parseInt(tarif.vitesse_par_heure, 10) || 500);
        const delaiBase = parseFloat(tarif.delai_base_heures) || 0;
        const tempsGarde = totalGarde * (parseFloat(infoGarde.temps_h) || 0);
        const delaiEstime = delaiBase + (totalInt / vitesse) + tempsGarde;

        if (outCout) outCout.textContent = coutEstime.toFixed(3);
        if (outCoutInt) outCoutInt.textContent = coutInterieur.toFixed(3);
        if (outCoutGarde) outCoutGarde.textContent = coutGarde.toFixed(3);
        if (outDelai) outDelai.textContent = delaiEstime.toFixed(2);
        if (outPages) outPages.textContent = String(totalPages);
        if (outDetailPages) {
            outDetailPages.textContent = totalInt + " p. intérieures + " + totalGarde + " p. garde";
        }
    }

    if (inputFichier && urlComptage) {
        inputFichier.addEventListener("change", function () {
            const fichier = inputFichier.files && inputFichier.files[0];
            if (!fichier) {
                return;
            }
            if (fichier.type !== "application/pdf" && !fichier.name.toLowerCase().endsWith(".pdf")) {
                if (infoPagesAuto) {
                    infoPagesAuto.textContent = "Fichier non-PDF : saisissez le nombre de pages.";
                }
                mettreAJourSimulation();
                return;
            }

            const formData = new FormData();
            formData.append("document", fichier);
            if (csrfInput) {
                formData.append("csrf_token", csrfInput.value);
            }
            if (infoPagesAuto) {
                infoPagesAuto.textContent = "Calcul automatique du nombre de pages...";
            }

            fetch(urlComptage, {
                method: "POST",
                body: formData
            })
                .then(function (res) {
                    if (!res.ok) {
                        throw new Error("HTTP " + res.status);
                    }
                    return res.json();
                })
                .then(function (data) {
                    if (data && data.ok && data.nb_pages && inputPages) {
                        inputPages.value = String(data.nb_pages);
                        if (infoPagesAuto) {
                            infoPagesAuto.textContent = "Nombre de pages détecté automatiquement : " + data.nb_pages;
                        }
                    } else if (infoPagesAuto) {
                        infoPagesAuto.textContent = (data && data.message) || "Saisissez le nombre de pages.";
                    }
                    mettreAJourSimulation();
                })
                .catch(function () {
                    if (infoPagesAuto) {
                        infoPagesAuto.textContent = "Détection auto indisponible ; saisissez le nombre de pages.";
                    }
                    mettreAJourSimulation();
                });
        });
    }

    [selectType, selectCouleur, selectModeGarde, inputPages, inputExemplaires].forEach(function (el) {
        if (el) {
            el.addEventListener("change", mettreAJourSimulation);
            el.addEventListener("input", mettreAJourSimulation);
        }
    });

    if (checkRectoVerso) {
        checkRectoVerso.addEventListener("change", mettreAJourSimulation);
    }

    if (checkPageGarde) {
        checkPageGarde.addEventListener("change", function () {
            basculerOptionsGarde();
            mettreAJourSimulation();
        });
    }

    basculerOptionsGarde();
    mettreAJourSimulation();
});