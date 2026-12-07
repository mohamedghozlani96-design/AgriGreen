# Module A · Parcelles et cultures

Connectez-vous avec un compte agriculteur. La session fournit l’utilisateur courant et le serveur vérifie son rôle et la propriété des données. Le [README du dépôt](../../README.md) décrit le lancement local et la configuration de MySQL.

Pour la démonstration, ajoutez une parcelle de 3 ha et une culture de 1 ha. Modifiez la culture et rechargez la page. Essayez une surface supérieure à 3 ha et vérifiez le message. Archivez la culture avant d’archiver la parcelle. Vérifiez que le total actif baisse, puis restaurez d’abord la parcelle et ensuite la culture. Avec un second compte, vérifiez que sa liste contient seulement ses propres données. La suppression définitive se fait depuis les archives.

Les superficies sont contrôlées par culture. Le cumul selon le calendrier des rotations reste une règle métier à convenir avec le groupe. La suppression d’un compte propriétaire de parcelles est bloquée par la clé étrangère. L’administrateur voit un message lorsqu’une suppression est bloquée.

Ajoutez sur votre carte GitHub Project le lien vers la PR et les résultats des essais réalisés sur la machine commune.
