# Lancer MusicStore en local

MusicStore est une boutique d’instruments de musique réalisée en binôme avec Symfony 7.4, Doctrine, Twig et MySQL. Ce guide permet de tester le parcours d’achat et de suivre la même commande dans l’espace d’administration.

## Installation

Installez Git et Docker Desktop, puis démarrez Docker en mode conteneurs Linux. Dans PowerShell ou un terminal, exécutez les commandes suivantes.

```sh
git clone https://github.com/AdamNamir22/musicstore.git
cd musicstore
docker compose up -d --build --wait
```

Si vous avez téléchargé le ZIP, décompressez-le et exécutez uniquement la dernière commande dans le dossier contenant `compose.yaml`.

Ouvrez [la boutique](http://127.0.0.1:8000/) une fois les deux services prêts. Docker installe les dépendances et applique les migrations. Lorsque la base est vide, l’application crée deux comptes et un catalogue de 21 produits répartis en 7 catégories.

## Comptes de démonstration

Utilisez [le formulaire de connexion](http://127.0.0.1:8000/login). Pour tester les deux rôles en parallèle, ouvrez une fenêtre de navigation privée pour le second compte.

| Rôle | Adresse e-mail | Mot de passe | Accès |
| --- | --- | --- | --- |
| Client | `customer@music.test` | `DemoShop!42` | [Catalogue](http://127.0.0.1:8000/products) |
| Administrateur | `admin@music.test` | `DemoAdmin!42` | [Tableau de bord](http://127.0.0.1:8000/admin/) |

Ces identifiants sont publics. Gardez cette installation en local et utilisez des coordonnées fictives. La démonstration ne déclenche aucun paiement, envoi de colis ou e-mail.

## Tester le parcours de commande

1. **Client.** Recherchez « Fender Stratocaster » dans le catalogue. Ajoutez deux guitares au panier. Le sous-total initial est de 1 799,98 MAD.
2. **Livraison.** Ouvrez le panier et cliquez sur **Proceed to Checkout**. Saisissez `Demo Customer`, `0600000000` et `12 Demo Street`. La livraison est gratuite à Fès. Pour Rabat, les frais de 40 MAD portent le total à 1 839,98 MAD.
3. **Paiement à la livraison.** Conservez **Cash on Delivery**, validez la commande et relevez son numéro dans [My Orders](http://127.0.0.1:8000/my-orders).
4. **Administration.** Dans [Orders](http://127.0.0.1:8000/admin/orders/), passez la commande à **Processing**. Vérifiez dans [Products](http://127.0.0.1:8000/admin/products/) que le stock de guitares est passé de 15 à 13 unités.
5. **Annulation.** Depuis le compte client, actualisez **My Orders** et annulez la commande. Le stock revient à 15 unités. Seules les commandes en attente ou en préparation peuvent être annulées.

La carte est facultative. Un clic sur la carte envoie les coordonnées au service Nominatim d’OpenStreetMap. La saisie manuelle suffit pour commander. Les photos de démonstration, les polices, les icônes et certains styles nécessitent une connexion Internet.

## Arrêt et dépannage

- Pour arrêter les services en conservant les commandes et les images, exécutez `docker compose down`.
- Pour redémarrer, exécutez `docker compose up -d --wait`. Ajoutez `--build` si vous avez modifié le code.
- Si le port 8000 est occupé, exécutez `$env:MUSICSTORE_PORT = "8001"` dans PowerShell, puis relancez les services et ouvrez [la boutique sur le port 8001](http://127.0.0.1:8001/).
- En cas d’erreur, consultez `docker compose ps -a` puis `docker compose logs --tail=80 app db`.

Le [guide technique](DEVELOPMENT.md) explique comment exécuter les tests et démarrer une seconde boutique avec des données vierges.
