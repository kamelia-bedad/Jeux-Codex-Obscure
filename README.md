# Codex Obscura — Escape Room médiévale collaborative

## Membres du groupe

- **BEDAD KAMELIA** 
- **BENAAJEM DOUNIA** 

---

## Description

**Codex Obscura** est une sorte d escape room en ligne coopérative sur le thème du Moyen-Âge.  
Deux joueurs incarnent des moines dans une abbaye du XIIe siècle. Un manuscrit interdit a été dérobe. Ils doivent résoudre ensemble 4 énigmes pour retrouver le coupable :  chaque action de l'un est visible par l'autre en temps réel.

### Fonctionnalités

| Fonctionnalité | Technologies utilisee |
|
| Inscription / Connexion | PHP sessions + formulaires |
| Création / Rejoindre une partie | PHP + fichiers JSON |
| Salle 1 : Remettre des événements dans l'ordre | Drag & drop JS + DOM |
| Salle 2 : Déchiffrer un code César | JS + validation AJAX |
| Salle 3 : Combinaison d'ingrédients | JS objets + état partagé AJAX |
| Salle 4 : Activation simultanée | AJAX polling + synchronisation |
| Actions visibles en temps réel | AJAX polling toutes les 2s |
| Notifications live entre joueurs | AJAX + manipulation DOM |

### Multi-joueur temps réel

- Les deux joueurs voient les actions de l'autre sans recharger la page
- La progression est partagée (si joueur 1 résout la salle 1, joueur 2 passe aussi)
- La salle 4 nécessite que les **deux joueurs appuient simultanément**
- Un journal d'événements live affiche ce que fait l'autre joueur

---

## Stack technique

- **Frontend** : HTML5, CSS , JavaScript
- **Backend** : PHP 
- **Persistance** : Fichiers JSON 
- **Temps réel** : AJAX polling

---
**Lien GitHub**
https://github.com/kamelia-bedad/Jeux-Codex-Obscure






