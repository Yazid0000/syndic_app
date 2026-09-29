<?php
/**
 * Confirmation destructive partagée.
 *
 * Le confirm() natif affiche le nom de domaine sur mobile, ne peut pas dire
 * quelle est la conséquence d'une action irréversible et fige le thread. Ce
 * <dialog> porte le titre, la cible et le libellé exact de l'action, et place
 * « Annuler » en focus par défaut : la sortie sûre reste sous le pouce comme
 * sous le doigt.
 *
 * Utilisation sur un formulaire :
 *   <form method="POST" data-confirm="…conséquence…" data-confirm-titre="…" data-confirm-action="Supprimer">
 * Le formulaire ne part que si la réponse est positive. Sans JavaScript il part
 * quand même : renoncement assumé, une dégradation et non une rupture.
 */
?>
<style>
    .dialogue-confirmation {
        padding: 0;
        border: 0;
        background: transparent;
        width: min(26rem, calc(100vw - 2rem));
        max-width: none;
        max-height: none;
        overflow: visible;
        transition: opacity 200ms cubic-bezier(0.16, 1, 0.3, 1),
            transform 200ms cubic-bezier(0.16, 1, 0.3, 1);
    }

    .dialogue-confirmation::backdrop {
        background: rgb(15 23 42 / 0.55);
        transition: opacity 200ms cubic-bezier(0.16, 1, 0.3, 1);
    }

    /* Entrée déclarative : aucune étape JavaScript entre le clic et le rendu,
       donc aucun clignotement. Les navigateurs qui ignorent @starting-style
       ouvrent instantanément — dégradation propre. */
    @starting-style {
        .dialogue-confirmation[open] {
            opacity: 0;
            transform: translateY(0.5rem) scale(0.98);
        }

        .dialogue-confirmation[open]::backdrop {
            opacity: 0;
        }
    }

    /* Sortie plus vive que l'entrée : la décision est prise, le système répond. */
    .dialogue-confirmation.est-fermee {
        opacity: 0;
        transform: translateY(0.25rem) scale(0.98);
        transition: opacity 160ms cubic-bezier(0.4, 0, 1, 1),
            transform 160ms cubic-bezier(0.4, 0, 1, 1);
    }

    .dialogue-confirmation.est-fermee::backdrop {
        opacity: 0;
        transition: opacity 160ms cubic-bezier(0.4, 0, 1, 1);
    }
</style>

<dialog class="dialogue-confirmation" data-confirmations aria-labelledby="dialogue-confirmation-titre">
    <div class="rounded-2xl bg-white border border-slate-200 p-6 shadow-xl">
        <div class="flex items-start gap-3.5">
            <span class="p-2.5 rounded-lg bg-rose-50 text-rose-600 border border-rose-100 flex-shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
            </span>
            <div>
                <h2 id="dialogue-confirmation-titre" data-role="titre" class="text-base font-bold text-slate-900">Confirmer cette action</h2>
                <p data-role="message" class="mt-1.5 text-sm text-slate-600 leading-relaxed"></p>
            </div>
        </div>

        <div class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
            <button type="button" data-role="annuler" autofocus
                class="px-4 py-2.5 rounded-lg border border-slate-300 bg-white text-slate-700 text-sm font-semibold transition duration-150 ease-out hover:bg-slate-50 active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500/40 focus-visible:ring-offset-2">
                Annuler
            </button>
            <button type="button" data-role="valider"
                class="px-4 py-2.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold shadow-sm transition duration-150 ease-out active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500/40 focus-visible:ring-offset-2">
                Confirmer
            </button>
        </div>
    </div>
</dialog>

<script>
    (() => {
        const dialogue = document.querySelector('dialog[data-confirmations]');
        if (!dialogue || typeof dialogue.showModal !== 'function') {
            return;
        }

        const elTitre = dialogue.querySelector('[data-role="titre"]');
        const elMessage = dialogue.querySelector('[data-role="message"]');
        const elValider = dialogue.querySelector('[data-role="valider"]');
        const elAnnuler = dialogue.querySelector('[data-role="annuler"]');
        let rendreResultat = null;

        /* Sortie animée : on referme, on attend l'arrivée de la transition
           (délai de secours si l'événement est perdu), puis seulement on rend
           la main au formulaire. */
        const fermer = (confirmation) => {
            if (rendreResultat === null) {
                return;
            }

            const rendre = rendreResultat;
            rendreResultat = null;
            dialogue.classList.add('est-fermee');

            let traite = false;
            const finaliser = () => {
                if (traite) {
                    return;
                }
                traite = true;
                dialogue.close();
                dialogue.classList.remove('est-fermee');
                rendre(confirmation);
            };

            dialogue.addEventListener('transitionend', finaliser, { once: true });
            setTimeout(finaliser, 220);
        };

        const demanderConfirmation = (message, options = {}) => {
            elTitre.textContent = options.titre || 'Confirmer cette action';
            elMessage.textContent = message;
            elValider.textContent = options.action || 'Confirmer';
            dialogue.classList.remove('est-fermee');
            dialogue.showModal();

            return new Promise(rendre => { rendreResultat = rendre; });
        };

        elAnnuler.addEventListener('click', () => fermer(false));
        elValider.addEventListener('click', () => fermer(true));

        /* Échap ferme la boîte par le navigateur : on reprend la main pour
           garder la sortie animée et renvoyer le bon résultat. */
        dialogue.addEventListener('cancel', evenement => {
            evenement.preventDefault();
            fermer(false);
        });

        /* Clic hors carte, dans le voile. */
        dialogue.addEventListener('click', evenement => {
            if (evenement.target === dialogue) {
                fermer(false);
            }
        });

        document.querySelectorAll('form[data-confirm]').forEach(form => {
            form.addEventListener('submit', evenement => {
                evenement.preventDefault();

                demanderConfirmation(form.dataset.confirm, {
                    titre: form.dataset.confirmTitre,
                    action: form.dataset.confirmAction
                }).then(confirmation => {
                    if (confirmation) {
                        form.submit();
                    }
                });
            });
        });
    })();
</script>
