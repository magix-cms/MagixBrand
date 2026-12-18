# MagixBrand

[![Release](https://img.shields.io/github/release/magix-cms/MagixBrand.svg)](https://github.com/magix-cms/MagixBrand/releases/latest)
[![License](https://img.shields.io/github/license/magix-cms/MagixBrand.svg)](LICENSE)
[![PHP Version](https://img.shields.io/badge/php-%3E%3D%208.2-blue.svg)](https://php.net/)
[![Magix CMS](https://img.shields.io/badge/Magix%20CMS-%3E%3D%204.0.4-success.svg)](https://www.magix-cms.com/)

**MagixBrand** est un plugin hybride et autonome de gestion des marques pour Magix CMS 4.0.4+. Il offre un espace d'administration dédié pour créer et maintenir les marques, les associer aux produits, enrichir le listing catalogue backend via `AdminListExtender`, afficher la marque côté public et filtrer les produits par marque sans modifier les tables du noyau.

## Fonctionnalités principales

* **Espace d'administration indépendant** : Gestion complète des marques (listing paginé avec recherche, ajout, édition avec contrôle d'unicité insensible à la casse, suppression unitaire ou par lot protégée par jeton CSRF `hashtoken`).
* **Base de données isolée du core** : Deux tables dédiées (`mc_plug_brand` et `mc_plug_brand_product`) avec suppression en cascade côté marque ; aucune colonne n'est ajoutée aux tables natives du catalogue.
* **Surcharge du listing produits backend** : Injection non destructive de la colonne **Marque** (`brand_name`) après le nom du produit via `AdminListExtender` (`extendAdminProductList`), avec filtre de recherche intégré et alias SQL préfixés (`plg_bp`, `plg_brand`) pour éviter toute collision multi-plugins.
* **Onglet contextuel dans la fiche produit** : Association ou dissociation rapide d'une marque via un onglet **Marque** (`product_edit_tab` / `product_edit_content`) sauvegardé en AJAX (`action=assignProduct`).
* **Intégration Frontend & SEO** :
  * Chargement automatique de `id_brand` et `brand_name` sur la fiche produit et les listes.
  * Enrichissement dynamique du JSON-LD `Product` (`brand: { "@type": "Brand", "name": "..." }`) via `extendProductSchema`, avec repli natif du core sur le nom de l'entreprise lorsqu'aucune marque n'est renseignée.
  * Affichage dans les vignettes produits et la fiche produit.
  * Barre de filtre par marque (`?brand={id_brand}`) sur la racine du catalogue et dans les catégories, affichant uniquement les marques liées à au moins un produit publié dans la langue active (et la catégorie courante le cas échéant), sans filtrer les produits associés ni les sélections par IDs.
* **Surcharge flexible dans le thème (Skin Override)** : Personnalisation de chaque vue frontend depuis `skin/{theme}/plugins/magixbrand/`.

## Prérequis

* PHP `>= 8.2`
* Magix CMS `>= 4.0.4` (requis pour `App\Backend\Model\AdminListExtender`, le contexte `allow_front_filters` sur `extendProductList`, `extendProductSchema` et les hooks `displayProductCardMeta`, `displayProductMeta` et `displayCatalogFilters`).

## Installation

1. Téléchargez la dernière version du plugin.
2. Placez le dossier `MagixBrand` dans le répertoire `plugins/`.
3. Dans l'administration, rendez-vous dans **Extensions > Plugins** et cliquez sur **Installer**.
4. Le plugin crée automatiquement les tables `mc_plug_brand` et `mc_plug_brand_product` (`core_targets.product` activé à `1`, `home` à `0`).
5. Si vous avez déjà un cache actif, purgez les caches frontend via **MagixClear**.

### Désinstallation

La désinstallation depuis **Extensions > Plugins** exécute `sql/uninstall.sql`, supprime les tables `mc_plug_brand_product` et `mc_plug_brand` et retire proprement les hooks sans laisser de résidu dans le noyau.

## Utilisation

### Côté Administration

* **Gestion des marques** : Ouvrez **Marques** dans la barre latérale (`index.php?controller=MagixBrand`) pour créer, modifier, rechercher ou supprimer des marques.
* **Association à un produit** : Éditez une fiche produit, ouvrez l'onglet **Marque**, sélectionnez la marque souhaitée (ou `-- Aucune marque --`) puis cliquez sur **Enregistrer la marque**.
* **Listing produits** : La colonne **Marque** apparaît automatiquement après le nom du produit et permet de filtrer le tableau par nom de marque.

### Côté Public (Frontend)

Les données et vues sont pilotées par `Boot.php` et `FrontendController::renderWidget()` :

| Contexte | Hook | Template par défaut | Rôle |
| :--- | :--- | :--- | :--- |
| **Listing produits backend** | `extendAdminProductList` (filtre) | — | Ajoute la colonne `brand_name`, les `LEFT JOIN` et la recherche |
| **Édition produit backend** | `product_edit_tab`, `product_edit_content` | `views/admin/hooks/tab_*.tpl` | Onglet de sélection et sauvegarde AJAX |
| **Fiche produit (données)** | `extendProductData` (filtre) | — | Expose `id_brand` et `brand_name` dans `$product` |
| **Listes produits (données)** | `extendProductList` (filtre) | — | Expose `id_brand`/`brand_name` et applique `?brand=ID` si `allow_front_filters` est actif |
| **JSON-LD Produit** | `extendProductSchema` (filtre) | — | Renseigne `brand` dans le schéma `Product` |
| **Vignette produit** | `displayProductCardMeta` | `views/front/card-brand.tpl` | Affiche la marque dans la carte produit |
| **Fiche produit (badge)** | `displayProductMeta` | `views/front/product-brand.tpl` | Affiche le badge de marque dans l'en-tête produit |
| **Catalogue / Catégorie** | `displayCatalogFilters` | `views/front/filters.tpl` | Affiche le sélecteur de filtre par marque et le bouton de réinitialisation |

### Surcharge des templates dans le thème (Skin Override)

Pour personnaliser le rendu HTML sans modifier le plugin, placez vos templates dans `skin/{theme}/plugins/magixbrand/` (en minuscules sur serveur Linux ; `MagixBrand` reste également reconnu). Le contrôleur applique la priorité suivante :

1. `skin/{theme}/plugins/magixbrand/{fichier}.tpl`
2. `skin/{theme}/plugins/MagixBrand/{fichier}.tpl`
3. `plugins/MagixBrand/views/front/{fichier}.tpl` (repli natif)

#### Variables Smarty disponibles

* **`card-brand.tpl`** (`$magix_brand_card`) :
  * `$magix_brand_card.id` : Identifiant de la marque.
  * `$magix_brand_card.name` : Nom de la marque.
* **`product-brand.tpl`** (`$magix_brand_product`) :
  * `$magix_brand_product.id` : Identifiant de la marque.
  * `$magix_brand_product.name` : Nom de la marque.
* **`filters.tpl`** (`$magix_brand_filters`) :
  * `$magix_brand_filters.brands` : Liste des marques disponibles (`id_brand`, `name_brand`, `product_count`, `filter_url`, `is_active`).
  * `$magix_brand_filters.active_brand_id` : Identifiant de la marque actuellement filtrée (`0` si aucun filtre).
  * `$magix_brand_filters.reset_url` : URL permettant de réinitialiser le filtre en conservant les autres paramètres utiles.

## Arborescence

```text
plugins/MagixBrand/
├── Boot.php
├── LICENSE
├── README.md
├── manifest.json
├── sql/
│   ├── install.sql
│   └── uninstall.sql
├── db/
│   ├── BrandAdminDb.php
│   └── BrandFrontDb.php
├── src/
│   ├── BackendController.php
│   └── FrontendController.php
└── views/
    ├── admin/
    │   ├── brand/
    │   │   ├── index.tpl
    │   │   ├── add.tpl
    │   │   └── edit.tpl
    │   └── hooks/
    │       ├── tab_button.tpl
    │       └── tab_content.tpl
    └── front/
        ├── card-brand.tpl
        ├── product-brand.tpl
        └── filters.tpl
```

## Architecture Technique

* **Séparation stricte Admin / Frontend** : `Boot::register()` utilise `class_exists(..., false)` pour n'enregistrer que les hooks du contexte actif (administration ou site public) et vérifie que la cible `product` est active via `PluginDb::getPluginTargets('MagixBrand')`.
* **Cache SQL dédié** : `BrandFrontDb::getAvailableBrands()` met en cache la liste des marques filtrables pendant 1 heure (`3600` s) sous le tag `magixbrand`. Les actions d'administration invalident les caches `product` et `magixbrand` via `CacheManager::clearFrontend()`.
* **Compatibilité Smarty 5** : Les variables des vues frontend sont assignées via `$view->assign()` avant l'appel à `$view->fetch($template)`.
* **Sécurité** : Requêtes préparées PDO via `QueryBuilder`, validation CSRF (`hashtoken`) sur toutes les mutations backend, validation de l'existence de la marque à l'association produit et échappement HTML (`|escape:'html'`) dans les templates.

## Licence

Ce projet est sous licence **GPLv3**. Voir le fichier [LICENSE](LICENSE) pour plus de détails.

Copyright (C) 2008 - 2026 Gerits Aurelien (Magix CMS)