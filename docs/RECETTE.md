# Rapport de recette — 5 décembre 2026

## Résultat

**85 tests automatisés réussis, 423 assertions, aucun échec** lors de la dernière exécution locale. Les tests sont conservés dans `tests/Feature/LibraryTest.php`, avec une base SQLite en mémoire isolée de la démonstration.

| Contrôle | Résultat |
| --- | --- |
| `php artisan test` | 85 tests réussis, 423 assertions |
| `php vendor/bin/pint --test` | Conforme |
| `composer validate --strict` | Valide |
| `composer audit` | Aucun avis de vulnérabilité connu signalé |
| `php artisan view:cache` | Vues compilées |
| Routes applicatives | Routes publiques, lecteur et administration générées |
| Console navigateur sur les parcours vérifiés | Aucune erreur ni alerte JavaScript relevée |
| CSRF en navigateur | POST sans jeton refusé avec HTTP 419 |

Les tests couvrent les parcours valides et les refus : données manquantes, e-mail en double, mots de passe, jetons expirés/remplacés/réutilisés, rôle non autorisé, compte désactivé, ISBN, stock et historique, disponibilité, retards, renouvellement, réservations FIFO, conflits et capacité des salles, votes, conversion, liste d’attente, notifications et confidentialité des données. La matrice [COUVERTURE.md](COUVERTURE.md) détaille les correspondances.

## Vérification dans le navigateur

Environnement : serveur Laravel sur `http://127.0.0.1:8000`, PHP 8.3.14, Laravel 12.75.0, SQLite. Vérification avec Playwright : aucun plugin Browser avec sa compétence dédiée n’était disponible dans cette session. Une première navigation a échoué avec `ERR_ABORTED` ; la navigation suivante et les interactions ont fonctionné.

| Parcours exercé par l’interface | Observation |
| --- | --- |
| Connexion administrateur → tableau de bord → catalogue | Bonne redirection, compteurs et 12 cartes sur la première page |
| Ajouter un livre → rechercher → modifier → consulter | Données enregistrées et messages de succès |
| Supprimer un livre → annuler → confirmer | Annulation sans modification, bouton encore utilisable, puis suppression effective |
| Connexion lecteur → emprunter → prolonger | Emprunt affiché et prolongation confirmée |
| Administration → enregistrer le retour | Retour enregistré et disponibilité rétablie |
| Lecteur → salle → demande → administrateur valide → lecteur annule | États En attente, Confirmée et Annulée correctement restitués |
| Administrateur crée un événement à une place → lecteur s’inscrit → admin rejoint l’attente | Inscription confirmée puis liste d’attente |
| Lecteur se désiste → participant en attente promu | Place confirmée, liste des participants actualisée et notification visible |
| Supprimer l’événement | Suppression confirmée et notifications aux participants |
| Lecteur propose → admin ouvre le vote → lecteur vote → admin convertit manuellement | Proposition, vote et conversion enregistrés ; accents français vérifiés |
| Calendrier semaine → mois | 7 journées puis 31 journées pour décembre 2026 |
| Menu mobile et changement de thème | Ouverture du menu et bascule clair/sombre fonctionnelles |

Les confirmations ont été exercées en acceptation et en annulation avec les réponses de dialogue simulées dans Playwright. Les deux rôles ont utilisé des contextes de navigateur séparés pour les parcours croisés.

## Vérification visuelle

Les maquettes de la charte ont été comparées aux captures du rendu, inspectées visuellement. Dimensions vérifiées : **1440 × 1000** et **390 × 844**. Aucun débordement horizontal détecté dans le catalogue, le détail mobile ou le calendrier mobile.

| Point comparé aux maquettes | Résultat et adaptation |
| --- | --- |
| Navigation | Barre bleu nuit, catalogue, emprunts, réservations, salles et administration ; accès selon le rôle |
| Palette | Actions bleues, surfaces blanches, fond clair et statuts colorés |
| Typographie | Titres hiérarchisés, labels et contrôles lisibles ; texte et boutons en HTML |
| Catalogue | Grille de livres, filtres, disponibilité et détails ; pagination réelle |
| Connexion | Illustration à gauche et formulaire à droite ; formulaire seul sur mobile |
| Espacement et mobile | Grille de six colonnes sur grand écran, deux sur mobile ; formulaires et cartes réorganisés |
| Médias | Illustration générée propre au projet et couvertures typographiques de démonstration ; téléversement de vraies couvertures possible |
| Calendrier | Cases par jour, dates et réservations ; adaptation en colonne sur mobile |

La vérification suit la structure des maquettes avec les adaptations listées. Ce n’est pas une reproduction pixel à pixel. Les notes/avis, favoris et connexions Google/Apple illustratifs ne sont pas ajoutés au périmètre fonctionnel. Le contrôle des textes visibles a confirmé les actions attendues et les messages français, avec correction d’un défaut d’encodage dans les confirmations d’activités. Le logo est un pictogramme SVG de livre propre au projet.

## Limites de la recette

- Les e-mails de réinitialisation ont été vérifiés avec le système de notification Laravel simulé ; en démonstration, ils sont écrits dans le journal. Une livraison SMTP réelle reste à configurer et à vérifier.
- Les tests de base de données ont été exécutés sur SQLite, pas sur un serveur MySQL distant. Les transactions et verrouillages sont présents ; aucun test de charge ou test de concurrence en production n’a été effectué.
- Les vérifications navigateur concernent les dimensions et parcours décrits ; elles ne constituent pas une validation exhaustive de tous les navigateurs ni un audit formel d’accessibilité.
- Aucun système réel de l’université, annuaire ou SSO n’a été fourni ou connecté.
- L’expiration automatique exige le lancement du planificateur décrit dans le README. Sa commande a été testée, y compris après avance de l’horloge de test.
- Le push GitHub livre le code et sa CI ; il ne constitue pas un hébergement public de l’application.
