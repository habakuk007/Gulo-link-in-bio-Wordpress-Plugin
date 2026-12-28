# Guide de l’administrateur

[English](../en/README.md) · [Deutsch](../de/README.md) · [Français](../fr/README.md) · [Español](../es/README.md) · [Українська](../uk/README.md) · [简体中文](../zh-cn/README.md) · [繁體中文](../zh-tw/README.md)

Pour les administrateurs de site qui installent, sécurisent et étendent Gulo Link-in-Bio. Les réglages courants sont décrits dans le [guide de l’utilisateur](../../user/fr/README.md) ; les modifications CSS dans l’[API de style](../../dev/styling.md) (en anglais).

## Sommaire

- [Prérequis](#prérequis)
- [Qui peut modifier les réglages](#qui-peut-modifier-les-réglages)
- [Données stockées](#données-stockées)
- [Sauvegarde, migration et réinitialisation](#sauvegarde-migration-et-réinitialisation)
- [Cache](#cache)
- [Extensions SEO et aperçus de liens](#extensions-seo-et-aperçus-de-liens)
- [Filtres fournis par l’extension](#filtres-fournis-par-lextension)
- [Hooks WordPress et tiers utilisés par l’extension](#hooks-wordpress-et-tiers-utilisés-par-lextension)
- [Personnaliser l’apparence](#personnaliser-lapparence)
- [Confidentialité et accès réseau](#confidentialité-et-accès-réseau)
- [Dépannage](#dépannage)

## Prérequis

Consultez `readme.txt` pour les versions de WordPress et de PHP prises en charge. L’extension n’a besoin d’aucune extension PHP supplémentaire, d’aucune tâche cron ni d’aucun service externe.

## Qui peut modifier les réglages

La page de réglages (**Gulo Link-in-Bio** dans le menu d’administration) et son enregistrement sont protégés par deux capacités, et non par `manage_options` :

| Capacité | Accordée à | Ce qu’elle permet |
|----------|------------|-------------------|
| `guloli_manage_settings` | Administrateur, Éditeur | Ouvrir la page de réglages, l’enregistrer et modifier le **contenu** : nom du profil, bio, image de profil, liste des liens, ainsi que la rangée d’icônes sociales (activée ou non) avec les liens sociaux. |
| `guloli_manage_design` | Administrateur | Les options de **design et techniques** : la page choisie, le type de profil, l’apparence (arrière-plan avec dégradé, couleur unie ou image, style et couleurs des boutons, couleur du texte du profil), « ouvrir les liens dans un nouvel onglet », la position, la taille, le style, la couleur et l’option de nouvel onglet des icônes sociales, les URL des mentions légales, `noindex` et le mode clean. |

Un utilisateur qui a `guloli_manage_settings` sans `guloli_manage_design` (par défaut un éditeur) voit le formulaire de contenu et, en dessous, une section fermée **Réglages de design et techniques (gérés par les administrateurs)** avec les valeurs actuelles en texte, en lecture seule. La séparation est appliquée côté serveur à l’enregistrement : les valeurs de design et techniques restent celles qui sont enregistrées, même si une requête en contient d’autres. La liste des liens fait partie du contenu et reste modifiable par les éditeurs.

Ce qui arrive aux capacités :

| Événement | Ce qui arrive à la capacité |
|-----------|-----------------------------|
| Activation | `guloli_manage_settings` est accordée aux rôles **Administrateur** et **Éditeur**, `guloli_manage_design` uniquement à **Administrateur**. |
| Chaque chargement de page (`init`) | Les deux sont accordées de nouveau aux administrateurs si l’une manque, par exemple après une mise à jour depuis une ancienne version. Les rôles ajoutés avec le filtre `guloli_design_roles` reçoivent `guloli_manage_design`. |
| Désactivation | Les deux sont retirées à tous les rôles. Les éditeurs perdent l’accès jusqu’à la prochaine activation de l’extension. |
| Suppression (désinstallation) | Les deux sont retirées à tous les rôles. |

Pour donner l’accès à un autre rôle, ajoutez-lui la capacité, par exemple dans une petite extension ou dans le `functions.php` d’un thème enfant :

```php
add_action(
    'init',
    function () {
        $role = get_role( 'author' );
        if ( $role && ! $role->has_cap( 'guloli_manage_settings' ) ) {
            $role->add_cap( 'guloli_manage_settings' ); // Enregistrée dans la base de données.
        }
    }
);
```

Remarque : la désactivation ou la suppression de l’extension retire les deux capacités à tous les rôles, y compris une capacité que vous avez ajoutée vous-même. Pour la retirer à un rôle tant que l’extension reste active, utilisez `$role->remove_cap( 'guloli_manage_settings' )`.

Pour retirer l’accès aux éditeurs, supprimez la capacité du rôle `editor`. L’extension la rétablit à la prochaine activation, et non à chaque chargement de page (au chargement d’une page, `guloli_manage_settings` n’est revérifiée que pour les administrateurs).

Les éditeurs peuvent modifier le contenu de la page link in bio (nom du profil, bio, image, liens et icônes sociales), mais pas son design. La page elle-même (état de publication, modèle, suppression) est une page WordPress ordinaire et suit les autorisations habituelles des pages.

### Donner à un rôle l’accès au design

Pour qu’un rôle puisse aussi modifier les réglages de design et techniques, donnez-lui `guloli_manage_design` en plus de `guloli_manage_settings`. Avec une extension d’édition des rôles (par exemple Members ou User Role Editor), cochez les deux capacités pour le rôle. Dans le code, par exemple dans une petite extension ou dans le `functions.php` d’un thème enfant :

```php
add_action(
    'init',
    function () {
        $role = get_role( 'editor' );
        if ( $role && ! $role->has_cap( 'guloli_manage_design' ) ) {
            $role->add_cap( 'guloli_manage_design' ); // Enregistrée dans la base de données.
        }
    }
);
```

`guloli_manage_design` seule n’ouvre pas la page de réglages ; le rôle a aussi besoin de `guloli_manage_settings`.

Au lieu d’ajouter la capacité vous-même, vous pouvez nommer les rôles dans le filtre `guloli_design_roles` (depuis la 1.1.0). L’extension leur accorde alors `guloli_manage_design`, sans nouvelle activation :

```php
add_filter(
    'guloli_design_roles',
    function ( $roles ) {
        $roles[] = 'editor';
        return $roles;
    }
);
```

Ajoutez le filtre au premier niveau d’une extension ou de `functions.php`, pas à l’intérieur d’un hook plus tardif. Les administrateurs gardent toujours la capacité. L’attribution est enregistrée dans la base de données : retirer un rôle du filtre ne lui enlève pas la capacité, utilisez pour cela `$role->remove_cap( 'guloli_manage_design' )`. La désactivation ou la suppression de l’extension retire les deux capacités à tous les rôles.

## Données stockées

Toutes les données se trouvent dans deux lignes de la table `wp_options`. Ne les renommez pas : un renommage fait perdre les données enregistrées.

| Option | Type | Contenu |
|--------|------|---------|
| `guloli_settings` | tableau | ID de la page, profil, couleurs, arrière-plan, style des boutons, URL légales, SEO, rangée d’icônes sociales et liens sociaux |
| `guloli_links` | chaîne JSON | La liste des liens et des titres : `title`, `url`, `active` (et `type` pour les titres); les intertitres peuvent avoir une `description` |

L’extension ne crée ni table personnalisée ni métadonnée d’article, et ne dépose ni cookie ni transient. Chaque valeur est assainie à l’enregistrement et échappée à l’affichage.

## Sauvegarde, migration et réinitialisation

Avec WP-CLI :

```bash
# Export
wp option get guloli_settings --format=json > guloli-settings.json
wp option get guloli_links > guloli-links.json

# Import sur un autre site
wp option update guloli_settings --format=json < guloli-settings.json
wp option update guloli_links "$(cat guloli-links.json)"
```

Après l’import, ouvrez une fois la page de réglages et vérifiez le champ **Page** : l’ID de page de l’autre site est généralement faux. Sélectionnez la page de ce site et enregistrez. L’image de profil est une URL ; téléversez de nouveau l’image sur le nouveau site ou corrigez l’URL.

Les options font partie de chaque sauvegarde de base de données et de chaque outil de migration de site standard. La suppression de l’extension (et pas seulement sa désactivation) efface les deux options. La suppression n’efface ni vos pages ni les images de la médiathèque.

Pour revenir aux valeurs par défaut sans supprimer l’extension, supprimez les options et réactivez-la :

```bash
wp option delete guloli_settings guloli_links
wp plugin deactivate gulo-link-in-bio && wp plugin activate gulo-link-in-bio
```

## Cache

Après chaque enregistrement, l’extension vide la copie en cache de la page choisie :

- le cache d’objets WordPress de l’article,
- WP Super Cache, WP Rocket, W3 Total Cache et WP Fastest Cache (via leurs fonctions PHP),
- LiteSpeed Cache (action `litespeed_purge_post`) et Cache Enabler (action `cache_enabler_clear_page_cache_by_post`).

Les caches au niveau du serveur (cache FastCGI de nginx, Varnish, Cloudflare et autres CDN, caches de pages de l’hébergeur) ne sont pas vidés. Videz-les après une modification, ou excluez la page link in bio du cache. Si le choix de **Page** a changé, l’ancienne et la nouvelle page sont vidées.

Les aperçus de liens des réseaux sociaux sont mis en cache par les réseaux eux-mêmes. Après avoir modifié le nom, la bio ou l’image, utilisez l’outil de débogage ou de nouveau partage du réseau pour actualiser l’aperçu.

## Extensions SEO et aperçus de liens

L’extension affiche un titre, une description, une balise robots, des balises Open Graph et Twitter Card et un bloc JSON-LD (`Person` ou `Organization`) uniquement sur la page link in bio. Elle détecte les autres extensions SEO :

| Extension active | Comportement |
|------------------|--------------|
| aucune | L’extension affiche tout. |
| Yoast SEO | Yoast affiche les balises ; l’extension transmet le nom du profil, la bio et l’image aux filtres de Yoast et ajoute `og:image:alt` et le JSON-LD. Les valeurs que vous définissez pour la page dans Yoast ont la priorité. |
| Rank Math, All in One SEO, SEOPress, The SEO Framework | L’extension n’affiche ni robots, ni description, ni balises sociales, ni JSON-LD, pour éviter les doublons. Définissez « noindex » et les aperçus dans cette extension. |
| Jetpack, Jetpack Social | Leur sortie Open Graph est désactivée sur la page link in bio. |

Pour une extension SEO que la détection ne connaît pas (par exemple Slim SEO ou SmartCrawl), utilisez le filtre `guloli_social_meta_seo_plugin` ci-dessous.

## Filtres fournis par l’extension

L’extension ne fournit aucune action personnalisée. Les filtres dont la plupart des sites ont besoin sont décrits ici.

### `guloli_social_platforms`

Filtre le catalogue des plateformes sociales : la liste affichée sous **Ajouter une plateforme**, utilisée pour valider et dessiner les icônes. Utilisez-le pour ajouter une plateforme, retirer celles dont vous ne voulez pas, ou modifier un nom ou une couleur.

```php
apply_filters( 'guloli_social_platforms', array $platforms ): array
```

`$platforms` est un tableau indexé par un ID de plateforme (lettres minuscules, chiffres, `_` et `-`). Chaque entrée :

| Clé | Type | Signification |
|-----|------|---------------|
| `name` | string | Libellé dans la liste des plateformes (obligatoire ; les entrées sans libellé sont ignorées) |
| `group` | string | Une des valeurs `mainstream`, `video`, `fediverse`, `messaging`, `creator`, `developer`, `music`, `writing`, `visual`, `shopping`, `universal`, `other`. Les valeurs inconnues deviennent `other`. |
| `color` | string | Couleur de marque en hexadécimal à 6 chiffres, avec ou sans `#`. Utilisée par le mode **Couleurs de marque**. Les valeurs invalides deviennent `6b7280`. |
| `icon` | string | Nom de fichier sans `.svg` dans `assets/images/si/`. Par défaut, l’ID de la plateforme. |
| `icon_file` | string | Chemin absolu vers votre propre fichier `.svg`. Seuls les éléments `<path>` sont utilisés. |
| `protocols` | string[] | Schémas d’URL autorisés, par défaut `http`, `https` (`mailto` pour l’e-mail). `javascript`, `data` et `vbscript` sont toujours supprimés. |
| `placeholder` | string | URL d’exemple affichée dans le champ de saisie |
| `rel_me` | bool | Indique si le lien est un autre profil du propriétaire de la page (par défaut `true`). `false` retire `rel="me"` et l’entrée `sameAs` ; pour les discussions, invitations de groupe, chaînes et flux. |

Exemples :

```php
// Ajouter une plateforme avec sa propre icône.
add_filter(
    'guloli_social_platforms',
    function ( $platforms ) {
        $platforms['myforum'] = array(
            'name'        => 'My Forum',
            'group'       => 'messaging',
            'color'       => '0b7285',
            'icon_file'   => plugin_dir_path( __FILE__ ) . 'icons/myforum.svg',
            'placeholder' => 'https://forum.example.com/u/',
        );
        return $platforms;
    }
);

// Retirer des plateformes.
add_filter(
    'guloli_social_platforms',
    function ( $platforms ) {
        unset( $platforms['twitter'], $platforms['facebook'] );
        return $platforms;
    }
);
```

Remarques :

- Le filtre s’exécute à chaque appel ; il doit donc être rapide et ne doit pas appeler `__()` avant le hook `init` (WordPress 6.7 et versions ultérieures signalent les traductions chargées trop tôt). Ajoutez votre filtre tôt, par exemple sur `plugins_loaded`, mais construisez les noms traduits uniquement dans la fonction de rappel.
- Un lien enregistré dont vous retirez ensuite la plateforme n’est plus affiché et est supprimé au prochain enregistrement des réglages.
- Les icônes sont intégrées à la page sous forme de sprite SVG à partir des données `<path>` autorisées. Les contours, dégradés et autres formes de votre fichier sont ignorés ; convertissez-les d’abord en tracés remplis. Voir [Social icons](../../dev/social-icons.md) (en anglais).

### `guloli_social_meta_seo_plugin`

Remplace l’extension SEO détectée pour les balises méta sociales.

```php
apply_filters( 'guloli_social_meta_seo_plugin', string $detected ): string
```

| Valeur renvoyée | Effet |
|-----------------|-------|
| `''` | Aucune extension SEO : l’extension affiche ses propres balises |
| `'yoast'` | Traiter comme Yoast SEO : seul `og:image:alt` est affiché |
| `'other'` | N’affiche ni balises sociales, ni robots, ni description, ni JSON-LD |

Toute autre valeur est ignorée et la valeur détectée est utilisée.

```php
// Slim SEO ou SmartCrawl affiche les balises : évitez les doublons.
add_filter( 'guloli_social_meta_seo_plugin', fn() => 'other' );
```

### `guloli_design_roles`

Filtre les rôles qui reçoivent `guloli_manage_design` (depuis la 1.1.0). `$roles` est une liste d’identifiants de rôles, par défaut `array( 'administrator' )`.

```php
apply_filters( 'guloli_design_roles', array $roles ): array
```

Voir un exemple dans [Donner à un rôle l’accès au design](#donner-à-un-rôle-laccès-au-design).

## Hooks WordPress et tiers utilisés par l’extension

Utile pour déboguer un conflit ou décrocher un hook.

| Hook | Rôle |
|------|------|
| `template_include` | Charge `templates/page-simple-bio-links.php` pour la page choisie. Décrochez la fonction de rappel de l’extension, ou filtrez plus tard, pour utiliser un autre modèle (non pris en charge). |
| `wp_enqueue_scripts` | Charge la feuille de style et les propriétés de couleur en ligne, uniquement sur la page choisie |
| `wp_head` (priorité 5) | Affiche robots, description, Open Graph, Twitter Card et JSON-LD |
| `wp_footer` | Affiche le sprite SVG des icônes sociales |
| `document_title_parts` | Définit le titre de la page à partir du nom du profil |
| `admin_bar_menu` | Ajoute « Modifier Gulo Link-in-Bio » pour les utilisateurs disposant de la capacité, sur la page choisie |
| `plugin_action_links_<plugin>` | Ajoute « Réglages » sur l’écran des extensions |
| `option_page_capability_<group>` | Permet aux éditeurs d’enregistrer les réglages (vérifie `guloli_manage_settings`) |
| `update_option_guloli_settings` | Vide le cache de la page après l’enregistrement |
| `jetpack_enable_open_graph` | Renvoie `false` sur la page choisie |
| `wpseo_title`, `wpseo_opengraph_type`, `wpseo_opengraph_title`, `wpseo_robots`, `wpseo_metadesc`, `wpseo_opengraph_desc`, `wpseo_add_opengraph_additional_images`, `wpseo_twitter_card_type`, `wpseo_enhanced_slack_data`, `wpseo_breadcrumb_links` | Transmettent le profil à Yoast SEO, uniquement lorsque Yoast est actif |

Vous pouvez réagir à une modification des réglages avec les hooks WordPress standard, par exemple `update_option_guloli_settings` (arguments : ancienne valeur, nouvelle valeur) ou `update_option_guloli_links`.

## Personnaliser l’apparence

- Utilisez le **CSS additionnel** avec les propriétés personnalisées et les classes `lib-*` documentées : [API de style](../../dev/styling.md) (en anglais). Les propriétés et les noms de classes sont stables.
- L’extension n’a ni champ de CSS personnalisé ni remplacement de modèle. Les couleurs, l’arrière-plan et le style des boutons sont des réglages. Les styles prédéfinis (Apparence) ne font que remplir ces réglages dans le formulaire ; rien n’est enregistré avant l’enregistrement, et aucune option supplémentaire n’est stockée.
- Le modèle de page ignore le contenu de la page ainsi que l’en-tête, le pied de page et les barres latérales du thème. Les constructeurs de pages et le contenu en blocs de cette page ne sont pas affichés.

## Confidentialité et accès réseau

- Le plugin ne dépose pas de cookies et ne fait ni suivi ni analyse d’audience. (Cela concerne le plugin sur votre site, pas ce site de documentation, qui a sa propre [déclaration de confidentialité](../../de/datenschutz.md), en allemand.)
- Aucune requête vers un hôte externe : ni polices, ni scripts, ni icônes, ni images depuis un CDN. Les icônes sociales sont incluses dans l’extension.
- Les liens pointent vers les URL que vous saisissez. L’image de profil provient de votre médiathèque ou de l’URL que vous saisissez ; une image hébergée ailleurs est chargée par le navigateur du visiteur depuis cet hôte.
- Signalements de sécurité : [SECURITY.md](../../../SECURITY.md). Les mesures de protection sont décrites dans le [modèle de sécurité](../../dev/security-model.md) (en anglais).

## Dépannage

| Problème | Points à vérifier |
|----------|-------------------|
| La page affiche toujours la mise en page du thème | Sous **Page Gulo Link-in-Bio**, sélectionnez la page et enregistrez. La page doit être publiée. Videz les caches du serveur et du CDN. |
| « Vous n’avez pas l’autorisation d’accéder à cette page » pour un éditeur | La capacité `guloli_manage_settings` manque : réactivez l’extension ou ajoutez la capacité au rôle (voir ci-dessus). |
| Un éditeur ne peut pas modifier la page, les couleurs, les mentions légales ou le SEO | Ce sont des options de design et techniques. Elles demandent `guloli_manage_design`, que seuls les administrateurs ont par défaut. Donnez la capacité au rôle (voir [Donner à un rôle l’accès au design](#donner-à-un-rôle-laccès-au-design)). |
| Les modifications n’apparaissent pas pour les visiteurs | Un cache extérieur à WordPress sert l’ancienne page ; voir [Cache](#cache). |
| Balises en double dans le code source de la page | Une autre extension affiche des balises Open Graph. Utilisez le filtre `guloli_social_meta_seo_plugin` pour renvoyer `other`, ou désactivez les balises dans l’autre extension. |
| Une plateforme sociale est absente | La plateforme ne figure pas dans le catalogue. Choisissez **Site web** ou ajoutez-la avec le filtre `guloli_social_platforms`. |
| Une icône est absente ou vide | Le SVG ne contient pas de données `<path>` (par exemple, il utilise `<circle>` ou des contours). Convertissez-le en tracés remplis. |
| Réglages perdus après une réinstallation | La suppression de l’extension efface les options. Désactivez-la plutôt, et conservez une sauvegarde (voir ci-dessus). |

Aide supplémentaire : [forum d’assistance](https://wordpress.org/support/plugin/gulo-link-in-bio/) et [tickets GitHub](https://github.com/habakuk007/Gulo-link-in-bio-Wordpress-Plugin/issues).
