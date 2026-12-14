# Gulo Link-in-Bio : guide de l’utilisateur

[English](../en/README.md) · [Deutsch](../de/README.md) · [Français](../fr/README.md) · [Español](../es/README.md) · [Українська](../uk/README.md)

Gulo Link-in-Bio transforme une page WordPress en page « link in bio » : votre photo, un court texte, une liste de boutons et une rangée d’icônes de réseaux sociaux. L’extension est gratuite, sans suivi, et ne charge rien depuis des serveurs externes.

## Sommaire

- [Premiers pas](#premiers-pas)
- [Profil](#profil)
- [Apparence](#apparence)
- [Liens et titres](#liens-et-titres)
- [Liens de réseaux sociaux](#liens-de-réseaux-sociaux)
- [Mentions légales](#mentions-légales)
- [SEO](#seo)
- [Cache, extensions SEO et traductions](#cache-extensions-seo-et-traductions)
- [Pour les administrateurs](#pour-les-administrateurs)
- [FAQ et assistance](#faq-et-assistance)

## Premiers pas

1. Installez l’extension : dans WordPress, allez dans **Extensions → Ajouter**, recherchez « Gulo Link-in-Bio », puis cliquez sur **Installer** et **Activer**. Pour une installation manuelle, envoyez le ZIP via **Extensions → Ajouter → Téléverser une extension**.
2. Créez une page : **Pages → Ajouter**, donnez-lui un titre (par exemple « Liens ») et publiez-la. Le contenu de la page est ignoré ; l’extension affiche sa propre mise en page.
3. Ouvrez **Gulo Link-in-Bio** dans le menu d’administration. Les administrateurs et les éditeurs y ont accès.
4. Dans la section **Page Gulo Link-in-Bio**, choisissez votre page sous **Page**.
5. Remplissez les autres sections (voir ci-dessous) et cliquez sur **Enregistrer les réglages**.
6. Cliquez sur **Voir la page** pour voir le résultat. La page doit être publiée.

La page choisie remplace la mise en page du thème. Une seule page à la fois peut être une page link in bio.

## Profil

| Réglage | Effet |
|---------|-------|
| Type de profil | **Personne** ou **Organisation** (association, église, entreprise, groupe …). Les moteurs de recherche et les réseaux sociaux s’en servent pour décrire la page. |
| Nom | Affiché comme titre principal. |
| Bio / Slogan | Un court texte sous le nom. |
| URL de l’image de profil | **Sélectionner une image** permet de choisir une image de la médiathèque, **Supprimer** l’efface. Renseignez le texte alternatif dans la médiathèque ; la page l’utilise comme description de l’image. |

## Apparence

| Réglage | Effet |
|---------|-------|
| Arrière-plan | **Dégradé** (deux couleurs : début et fin du dégradé) ou **Couleur unie** (couleur d’arrière-plan). |
| Couleur du texte du profil | Couleur du nom et de la bio. Choisissez une couleur suffisamment contrastée avec l’arrière-plan. |
| Style des boutons | **Plein** ou **Verre (givré)**. |
| Couleurs des boutons | Arrière-plan et texte des boutons. |

Astuce : gardez un contraste du texte d’au moins 4,5:1 pour que tout le monde puisse lire la page. Pour d’autres personnalisations, voir l’[API de style](../../dev/styling.md) (en anglais).

## Liens et titres

La section **Liens** contient les boutons de votre page.

- **Ajouter un lien** ajoute une ligne avec un titre et une URL.
- **Ajouter un titre** ajoute un intertitre qui regroupe des liens. Un titre n’est affiché que si un lien visible le suit.
- Faites glisser une ligne (par la poignée) pour changer l’ordre.
- Décochez **Actif** pour masquer un lien ou un titre sans le supprimer.
- **Supprimer** efface une ligne après confirmation.
- **Ouvrir les liens dans un nouvel onglet** détermine l’ouverture des boutons. Les lecteurs d’écran l’annoncent pour ces liens.

## Liens de réseaux sociaux

La section des réseaux sociaux affiche vos profils sous forme de rangée d’icônes compacte. Seules les plateformes avec une URL apparaissent.

| Réglage | Effet |
|---------|-------|
| Icônes sociales | Active ou désactive la rangée d’icônes. |
| Position | **Sous la photo de profil** ou **Sous les liens principaux**. |
| Taille des icônes | Petite, moyenne ou grande. |
| Couleur des icônes | **Monochrome** (comme les boutons), **Couleurs de marque** ou **Couleur personnalisée**. |
| Liens | Ouvrir les icônes dans un nouvel onglet ou dans le même. |

![Capture d’écran : réglages des liens sociaux, options de la rangée d’icônes et liste (interface en anglais)](../images/settings-social.png)

Sous **Ajouter une plateforme**, choisissez une plateforme et saisissez l’URL de son profil dans la liste de vos liens sociaux. Faites glisser les lignes ou utilisez les boutons de déplacement pour l’ordre. Décochez **Afficher** pour masquer une icône sans la supprimer. Les lignes sans URL ne sont pas enregistrées. Toutes les icônes sont incluses dans l’extension ; les sources sont indiquées dans [Social icons](../../dev/social-icons.md) (en anglais).

## Mentions légales

Dans la section **Mentions légales**, saisissez l’URL de vos mentions légales (Impressum) et de votre politique de confidentialité. Elles apparaissent dans le pied de page, au-dessus de « Powered by ». Laissez un champ vide pour masquer le lien. Certains pays, comme l’Allemagne, imposent des mentions légales ; renseignez-vous auprès d’un professionnel du droit.

## SEO

![Capture d’écran : mentions légales, SEO et boutons « Save Settings » et « View page » (interface en anglais)](../images/settings-legal-seo.png)

Par défaut, la page peut apparaître dans les résultats de recherche, et l’extension ajoute titre, description et balises d’aperçu social (Open Graph et Twitter Card). Pour exclure la page de Google et de Bing, cochez **Exclure cette page des moteurs de recherche (noindex)** sous **SEO**.

## Cache, extensions SEO et traductions

- **Extensions de cache :** à l’enregistrement, l’extension vide la page dans WP Super Cache, WP Rocket, W3 Total Cache, WP Fastest Cache, LiteSpeed Cache et Cache Enabler. Avec une autre extension de cache, videz vous-même le cache de la page après l’enregistrement.
- **Yoast SEO :** l’extension utilise les filtres de Yoast ; il n’y a donc pas de balises en double. Un titre, une description ou une image sociale définis dans Yoast pour la page ont la priorité.
- **Autres extensions SEO** (Rank Math, AIOSEO, SEOPress, The SEO Framework) : l’extension n’affiche alors ni ses balises robots et description, ni ses données structurées. Définissez « noindex » dans cette extension.
- **Traductions :** l’extension existe en anglais, allemand (tutoiement et vouvoiement), français, espagnol et ukrainien. Elle suit la langue du site sous **Réglages → Général**. Aidez à traduire sur [translate.wordpress.org](https://translate.wordpress.org/projects/wp-plugins/gulo-link-in-bio/).

## Pour les administrateurs

Rôles et capacité, données enregistrées, sauvegarde, cache, gestion des extensions SEO et les deux filtres (`guloli_social_platforms`, `guloli_social_meta_seo_plugin`) sont décrits dans le [guide de l’administrateur](../../admin/fr/README.md).

## FAQ et assistance

**Remplace-t-elle mon thème ?** Seulement sur la page choisie. Les autres pages gardent votre thème.

**Utilise-t-elle des cookies ?** Non. Elle ne dépose aucun cookie et ne charge ni polices, ni scripts, ni images depuis d’autres serveurs.

**Est-elle gratuite ?** Oui, il n’existe pas de version payante. Vous pouvez soutenir le développement via le lien de don dans les réglages.

**Que se passe-t-il à la désinstallation ?** La désactivation conserve vos réglages. La suppression de l’extension efface les réglages enregistrés et l’autorisation des éditeurs. Vos pages et images téléversées restent.

**Où obtenir de l’aide ?** Posez votre question dans le [forum d’assistance](https://wordpress.org/support/plugin/gulo-link-in-bio/). Signalez bogues et souhaits comme [tickets sur GitHub](https://github.com/habakuk007/Gulo-link-in-bio-Wordpress-Plugin/issues). Signalez les failles de sécurité en privé, comme décrit dans [SECURITY.md](../../../SECURITY.md).
