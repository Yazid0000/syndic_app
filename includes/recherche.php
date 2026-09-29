<?php
/**
 * Recherche instantanée (includes/recherche.php).
 *
 * Les pages de liste partagent la même mécanique : un <form> en GET avec un champ
 * texte `q` et des <select> à onchange. Taper dans `q` impose aujourd'hui de
 * cliquer « Filtrer » et recharge toute la page — le défilement, la position dans
 * la liste et le focus sont perdus à chaque essai.
 *
 * Ce composant upgrade n'importe quel formulaire filtrant sans dupliquer de
 * script dans les neuf pages : il suffit de poser la classe
 * .recherche-instantanee sur le <form>. Le premier rendu et la soumission
 * classique (Entrée, bouton Filtrer, sans JavaScript) restent le chemin canonique
 * — cette couche n'ajoute qu'un raccourci, elle ne devient jamais la seule façon
 * d'obtenir le résultat.
 *
 * La réponse n'est pas injectée telle quelle : la page renvoie son <tbody> déjà
 * rendu, ce qui garantit que l'état vide et les totaux restent cohérents entre le
 * serveur et l'écran. Les zones à remplacer sont marquées par data-contenu-filtre.
 */
?>

<style>
    /* Pendant la requête, la liste s'atténue : plus lisible qu'un texte
       « chargement » qui clignoterait, et l'input reste utilisable. */
    [data-en-cours] [data-contenu-filtre] {
        opacity: 0.55;
        transition: opacity 150ms cubic-bezier(0.16, 1, 0.3, 1);
    }
</style>

<script>
    /* L'include est posé dans le <head> (avec motion.php et responsive.php) :
       le branchement attend donc la fin du parsing, sinon les formulaires
       n'existent pas encore et la recherche silencieusement ne fait rien. */
    document.addEventListener('DOMContentLoaded', () => {
        const DELAI = 300;
        const formes = document.querySelectorAll('form.recherche-instantanee');

        if (formes.length === 0) {
            return;
        }

        formes.forEach(forme => {
            const champ = forme.querySelector('input[name="q"]');
            const zone = document.querySelector('[data-contenu-filtre]');

            if (!champ || !zone) {
                return;
            }

            let minuteur = null;
            let requeteEnCours = null;
            let dernierUrl = null;

            /* Une réponse arrivée après une requête plus récente est ignorée :
               sans cette garde, taper vite peut afficher un résultat périmé. */
            const appliquer = terme => {
                if (terme !== champ.value.trim()) {
                    return;
                }
                delete forme.dataset.enCours;
            };

            const rechercher = () => {
                const url = forme.action + '?' + new URLSearchParams(new FormData(forme)).toString();

                if (url === dernierUrl) {
                    return;
                }

                if (requeteEnCours) {
                    requeteEnCours.abort();
                }
                dernierUrl = url;
                forme.dataset.enCours = '1';
                requeteEnCours = new AbortController();

                fetch(url, { signal: requeteEnCours.signal })
                    .then(reponse => reponse.text())
                    .then(html => {
                        const doc = new DOMParser().parseFromString(html, 'text/html');
                        const remplacement = doc.querySelector('[data-contenu-filtre]');
                        if (remplacement) {
                            zone.innerHTML = remplacement.innerHTML;
                        }
                        dernierUrl = null;
                        appliquer(champ.value.trim());
                    })
                    .catch(erreur => {
                        /* Abort n'est pas une panne : c'est la requête précédente
                           qu'on annule, la suivante va prendre le relais. */
                        if (erreur.name !== 'AbortError') {
                            delete forme.dataset.enCours;
                            dernierUrl = null;
                        }
                    });
            };

            /* Debounce : 300 ms après le dernier frappe. Sans lui, chaque lettre
               déclencherait une requête, sur une page qui recalcule des totaux. */
            champ.addEventListener('input', () => {
                clearTimeout(minuteur);
                minuteur = setTimeout(rechercher, DELAI);
            });

            /* Le debounce ne doit pas voler la touche Entrée : elle soumet le
               formulaire comme avant, le navigateur gère la navigation. */
            champ.addEventListener('keydown', evenement => {
                if (evenement.key === 'Enter') {
                    clearTimeout(minuteur);
                }
            });

            /* Le tri des select est déjà fait par le serveur : on retire leur
               rechargement de page pour qu'ils passent par la même voie fetch,
               sinon changer de filtre perdrait le défilement et le focus. */
            forme.querySelectorAll('select').forEach(selection => {
                selection.removeAttribute('onchange');
                selection.addEventListener('change', () => {
                    clearTimeout(minuteur);
                    dernierUrl = null;
                    rechercher();
                });
            });
        });
    });
</script>
