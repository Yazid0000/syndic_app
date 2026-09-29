-- ============================================================
-- Migration : rattachement d'un compte utilisateur à sa fiche copropriétaire
-- ------------------------------------------------------------
-- Contexte : l'espace propriétaire identifiait la fiche copropriétaire
-- d'un compte en comparant les adresses email des deux tables. Cette
-- méthode est fragile (deux comptes d'une même famille partageant une
-- adresse se retrouvent sur les mêmes données) et impossible à écrire en
-- JOIN : `utilisateurs` est en utf8mb4_unicode_ci et `coproprietaires`
-- en utf8mb4_general_ci.
--
-- Cette migration ajoute la liaison réelle (clé étrangère) puis
-- rattrape l'existant en rattachant les comptes dont l'email correspond
-- déjà à une fiche.
--
-- À exécuter UNE FOIS (phpMyAdmin : base syndic_db, ou en ligne de commande) :
--   mysql -u root syndic_db < migration-utilisateurs-copro.sql
-- ============================================================

-- 1. La liaison, nullable : un admin ou un syndic n'a pas de fiche copropriétaire.
ALTER TABLE `utilisateurs`
    ADD COLUMN `coproprietaire_id` INT UNSIGNED NULL DEFAULT NULL AFTER `role`;

-- 2. Clé étrangère : la fiche reste en base si le compte est supprimé,
--    et suit son identifiant en cas de refonte de la table des copropriétaires.
ALTER TABLE `utilisateurs`
    ADD CONSTRAINT `fk_utilisateurs_coproprietaire`
        FOREIGN KEY (`coproprietaire_id`)
        REFERENCES `coproprietaires` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE;

-- 3. Rattachement des comptes existants. Le COLLATE est obligatoire :
--    les deux colonnes email n'ont pas la même collation (voir remarque ci-dessus).
UPDATE `utilisateurs` u
JOIN `coproprietaires` c
    ON c.`email` = u.`email` COLLATE utf8mb4_general_ci
SET u.`coproprietaire_id` = c.`id`
WHERE u.`role` = 'PROPRIETAIRE'
  AND u.`coproprietaire_id` IS NULL;
