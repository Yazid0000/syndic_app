<?php
/**
 * Réglage du moteur Tailwind, chargé juste après le CDN sur les pages qui
 * l'utilisent.
 *
 * Sans ce flag, un utilitaires hover: est compilé en `&:hover` nu : sur écran
 * tactile, un tap laisse l'état survolé collé après que le doigt est parti
 * (le bouton reste éclairci, la ligne reste grisée). Le moteur du CDN encapsule
 * alors le pseudo-classe dans `@media (hover: hover) and (pointer: fine)`.
 */
?>
<script>
    tailwind.config = { future: { hoverOnlyWhenSupported: true } };
</script>
