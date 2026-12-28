# Gulo Link-in-Bio : guide de l’utilisateur

[English](../en/README.md) · [Deutsch](../de/README.md) · [Français](../fr/README.md) · [Español](../es/README.md) · [Українська](../uk/README.md) · [简体中文](../zh-cn/README.md) · [繁體中文](../zh-tw/README.md)

Gulo Link-in-Bio transforme une page WordPress en page « link in bio » : votre photo, un court texte, une liste de boutons et une rangée d’icônes de réseaux sociaux. L’extension est gratuite, sans suivi, et ne charge rien depuis des serveurs externes.

## Sommaire

- [Premiers pas](#premiers-pas)
- [Qui peut modifier quoi](#qui-peut-modifier-quoi)
- [Profil](#profil)
- [Apparence](#apparence)
- [Liens et titres](#liens-et-titres)
- [Articles de blog](#articles-de-blog)
- [Liens de réseaux sociaux](#liens-de-réseaux-sociaux)
- [Mentions légales](#mentions-légales)
- [SEO](#seo)
- [Cache, extensions SEO et traductions](#cache-extensions-seo-et-traductions)
- [Pour les administrateurs](#pour-les-administrateurs)
- [FAQ et assistance](#faq-et-assistance)

## Premiers pas

1. Installez l’extension : dans WordPress, allez dans **Extensions → Ajouter**, recherchez « Gulo Link-in-Bio », puis cliquez sur **Installer** et **Activer**. Pour une installation manuelle, envoyez le ZIP via **Extensions → Ajouter → Téléverser une extension**.
2. Créez une page : **Pages → Ajouter**, donnez-lui un titre (par exemple « Liens ») et publiez-la. Le contenu de la page est ignoré ; l’extension affiche sa propre mise en page.
3. Ouvrez **Gulo Link-in-Bio** dans le menu d’administration. Les administrateurs et les éditeurs peuvent l’ouvrir ; ce que chaque rôle peut modifier est décrit sous [Qui peut modifier quoi](#qui-peut-modifier-quoi). Le lien **Documentation** en haut de la page ouvre ce guide.
4. Dans la section **Page Gulo Link-in-Bio**, choisissez votre page sous **Page**. Seuls les administrateurs peuvent modifier ce champ ; les éditeurs voient la page choisie dans un récapitulatif en lecture seule.
5. Remplissez les autres sections (voir ci-dessous) et cliquez sur **Enregistrer les réglages**.
6. Cliquez sur **Voir la page** pour voir le résultat. La page doit être publiée.

La page choisie remplace la mise en page du thème. Une seule page à la fois peut être une page link in bio.

## Qui peut modifier quoi

La page de réglages a deux niveaux d’accès :

| Rôle | Ce que le rôle peut faire |
|------|---------------------------|
| Administrateur | Tout : toutes les sections de ce guide. |
| Éditeur | Modifier le contenu : **Nom**, **Bio / Slogan**, **URL de l’image du profil**, la liste des **Liens** et les icônes de réseaux sociaux (activer ou désactiver la rangée et gérer la liste de vos liens sociaux). Sous le contenu, les éditeurs voient une section fermée « Design & technical settings (managed by administrators) » (« Réglages de design et techniques (gérés par les administrateurs) »). Son ouverture affiche un petit aperçu de la page et les valeurs actuelles sous forme de texte, regroupées comme les sections de l’administrateur. Seules les valeurs utiles sont listées : avec une image en arrière-plan, par exemple, l’image, sa surcouche et la couleur de secours au lieu des couleurs du dégradé. Il n’y a rien à modifier. Les éditeurs peuvent enregistrer et utiliser **Voir la page** comme d’habitude. |

Seuls les administrateurs peuvent modifier les réglages de design et techniques : le choix de la **Page**, le **Type de profil**, tout ce qui se trouve sous **Apparence**, **Ouvrir les liens dans un nouvel onglet**, la position, la taille, le style, la couleur et l’option de nouvel onglet des icônes sociales, les URL de **Mentions légales**, **noindex** et le **Mode épuré**. Les sections réservées aux administrateurs sont signalées plus bas. Quand un éditeur enregistre, ces valeurs restent exactement telles qu’un administrateur les a définies.

Si un éditeur doit modifier un réglage de design, demandez à un administrateur ou consultez le [guide de l’administrateur](../../admin/fr/README.md#qui-peut-modifier-les-réglages) pour donner à ce rôle l’accès au design.

Voici la page telle que la voit un éditeur : les champs de contenu et, en bas, la section fermée **Réglages de design et techniques (gérés par les administrateurs)** (dans l’interface en anglais : « Design & technical settings »).

![Capture d’écran : vue de l’éditeur sur la page de réglages, avec les sections de contenu, la liste des liens sociaux et la section fermée « Design & technical settings » au-dessus des boutons « Save Settings » et « View page » (interface en anglais)](../images/settings-editor.png)

## Profil

*Les éditeurs peuvent modifier le nom, la bio et l’image. Le **Type de profil** est réservé aux administrateurs.*

| Réglage | Effet |
|---------|-------|
| Type de profil | **Personne** ou **Organisation** (association, église, entreprise, groupe …). Les moteurs de recherche et les réseaux sociaux s’en servent pour décrire la page. |
| Nom | Affiché comme titre principal. |
| Bio / Slogan | Un court texte sous le nom. |
| URL de l’image du profil | **Sélectionner une image** permet de choisir une image de la médiathèque, **Retirer** l’efface. Renseignez le texte alternatif dans la médiathèque ; la page l’utilise comme description de l’image. |

![Capture d’écran : réglages du profil, avec le choix de la page et les champs nom, bio et image (interface en anglais)](../images/settings-profile.png)

## Apparence

*Réservé aux administrateurs.*

| Réglage | Effet |
|---------|-------|
| Arrière-plan | **Dégradé** (deux couleurs : début et fin du dégradé), **Couleur unie** (couleur d’arrière-plan) ou **Image** (une image de la médiathèque, voir ci-dessous). |
| Couleur du texte du profil | Couleur du nom et de la bio. Choisissez une couleur suffisamment contrastée avec l’arrière-plan. |
| Style des boutons | **Plein** ou **Verre (givré)**. |
| Couleurs des boutons | Arrière-plan et texte des boutons. |

![Capture d’écran : réglages d’apparence avec l’arrière-plan Image sélectionné (Select Background Image, aperçu et note sur la surcouche), puis couleur du texte, style et couleurs des boutons (interface en anglais)](../images/settings-appearance.png)

**Styles prédéfinis :** en haut de la section Apparence, cliquez sur **Sombre**, **Clair**, **Minimal**, **Coloré** ou **Verre** pour remplir d’un coup les réglages d’arrière-plan, de texte et de boutons. Un style ne fait que remplir les champs ci-dessous ; il n’enregistre rien. Vérifiez le résultat, modifiez les valeurs de votre choix, puis cliquez sur **Enregistrer les réglages** pour le conserver. Un style définit un arrière-plan en dégradé ou en couleur unie, il remplace donc dans le formulaire la sélection d’un arrière-plan image ; l’image choisie est conservée et revient quand vous sélectionnez de nouveau **Image**. Tous les styles respectent un contraste de texte d’au moins 4,5:1.

![Capture : réglages d’apparence avec les styles prédéfinis Dark, Light, Minimal, Colorful et Glass, le style Colorful appliqué avec son message de confirmation, puis l’arrière-plan, la couleur du texte, le style et les couleurs des boutons remplis (interface en anglais)](../images/settings-presets.png)

**Image** d’arrière-plan : cliquez sur **Sélectionner une image d’arrière-plan** pour choisir une image dans la médiathèque, ou sur **Retirer** pour l’effacer. L’extension ajoute une surcouche sombre ou claire sur l’image pour que le texte du profil reste lisible ; vous ne réglez pas cette surcouche vous-même. Le champ **Couleur d’arrière-plan** reste visible sous l’image : cette couleur s’affiche pendant le chargement de l’image et la remplace si l’image est absente ou n’est plus valide. Si la couleur du texte du profil est une teinte moyenne, aucune surcouche ne peut la garder lisible sur toutes les images et la page de réglages affiche un avertissement ; choisissez alors une couleur de texte plus claire ou plus sombre.

Astuce : gardez un contraste du texte d’au moins 4,5:1 pour que tout le monde puisse lire la page. Pour d’autres personnalisations, voir l’[API de style](../../dev/styling.md) (en anglais).

## Liens et titres

*Pour les éditeurs et les administrateurs. **Ouvrir les liens dans un nouvel onglet** est réservé aux administrateurs.*

La section **Liens** contient les boutons de votre page.

- **Ajouter un lien** ajoute une ligne avec un titre et une URL.
- **Ajouter un titre** ajoute un intertitre qui regroupe des liens. Un titre n’est affiché que si un lien visible le suit.
- Faites glisser une ligne (par la poignée) pour changer l’ordre.
- Utilisez les boutons fléchés vers le haut et vers le bas d’une ligne comme alternative au glisser-déposer, adaptée au clavier et aux lecteurs d’écran.
- Décochez **Actif** pour masquer un lien ou un titre sans le supprimer.
- **Retirer** efface une ligne après confirmation.
- **Ouvrir les liens dans un nouvel onglet** détermine l’ouverture des boutons. Les lecteurs d’écran l’annoncent pour ces liens.

![Capture d’écran : réglages des liens, avec la liste des boutons et « Add Link » et « Add Heading » (interface en anglais)](../images/settings-links.png)

## Articles de blog

*Les éditeurs peuvent activer ou désactiver la section et définir le nombre d’articles et le titre. **Ouvrir les liens des articles de blog dans un nouvel onglet** est réservé aux administrateurs.*

La section **Articles de blog** affiche vos derniers articles de blog sous forme de boutons de lien, sous vos liens. Les nouveaux articles apparaissent automatiquement.

| Réglage | Ce qu’il fait |
|---------|---------------|
| Section blog | Afficher ou masquer les derniers articles de blog. |
| Nombre d’articles | De 1 à 20. Les articles les plus récents viennent en premier. |
| Titre de la section | Le titre au-dessus des articles. Laissez vide pour utiliser « Blog ». |
| Liens des articles | Ouvrir les liens des articles de blog dans un nouvel onglet (administrateurs uniquement). |

![Capture d’écran : réglages des articles de blog, avec l’interrupteur, le nombre d’articles, le titre de section et l’option nouvel onglet (interface en anglais)](../images/settings-blog.png)

## Liens de réseaux sociaux

*Les éditeurs peuvent activer ou désactiver la rangée d’icônes et gérer la liste des liens. La position, la taille, le style et la couleur des icônes ainsi que l’option de nouvel onglet sont réservées aux administrateurs.*

La section des réseaux sociaux affiche vos profils sous forme de rangée d’icônes compacte. Seules les plateformes avec une URL apparaissent.

| Réglage | Effet |
|---------|-------|
| Icônes sociales | Active ou désactive la rangée d’icônes. |
| Position | **Sous la photo de profil** ou **Sous les liens principaux**. |
| Taille des icônes | Petite, moyenne ou grande. |
| Couleur des icônes | **Monochrome (assorti à la couleur du texte)**, **Couleurs de marque** ou **Couleur personnalisée**. |
| Liens | Ouvrir les icônes dans un nouvel onglet ou dans le même. |

![Capture d’écran : réglages des liens sociaux, options de la rangée d’icônes et liste (interface en anglais)](../images/settings-social.png)

Sous **Ajouter une plateforme**, choisissez une plateforme et saisissez l’URL de son profil dans la liste de vos liens sociaux. Faites glisser les lignes ou utilisez les boutons de déplacement pour l’ordre. Décochez **Afficher** pour masquer une icône sans la supprimer. Les lignes sans URL ne sont pas enregistrées. Toutes les icônes sont incluses dans l’extension ; les sources sont indiquées dans [Social icons](../../dev/social-icons.md) (en anglais).

## Mentions légales

*Réservé aux administrateurs.*

Dans la section **Mentions légales**, saisissez l’URL de vos mentions légales (Impressum) et de votre politique de confidentialité. Elles apparaissent dans le pied de page, au-dessus de « Propulsé par ». Laissez un champ vide pour masquer le lien. Certains pays, comme l’Allemagne, imposent des mentions légales ; renseignez-vous auprès d’un professionnel du droit.

## SEO

*Réservé aux administrateurs.*

![Capture d’écran : mentions légales, SEO et boutons « Save Settings » et « View page » (interface en anglais)](../images/settings-legal-seo.png)

Par défaut, la page peut apparaître dans les résultats de recherche, et l’extension ajoute titre, description et balises d’aperçu social (Open Graph et Twitter Card). Pour exclure la page de Google et de Bing, cochez **Exclure cette page des moteurs de recherche (noindex)** sous **SEO**.

Sous **Performances**, **Mode épuré** empêche le chargement des styles et scripts des autres extensions et du thème sur cette page ; seuls les fichiers de cette extension et la barre d’administration restent. Désactivez-le si un outil d’analyse ou de consentement cesse de fonctionner. Il est désactivé par défaut.

## Cache, extensions SEO et traductions

- **Extensions de cache :** à l’enregistrement, l’extension vide la page dans WP Super Cache, WP Rocket, W3 Total Cache, WP Fastest Cache, LiteSpeed Cache et Cache Enabler. Avec une autre extension de cache, videz vous-même le cache de la page après l’enregistrement.
- **Yoast SEO :** l’extension utilise les filtres de Yoast ; il n’y a donc pas de balises en double. Un titre, une description ou une image sociale définis dans Yoast pour la page ont la priorité.
- **Autres extensions SEO** (Rank Math, AIOSEO, SEOPress, The SEO Framework) : l’extension n’affiche alors ni ses balises robots et description, ni ses données structurées. Définissez « noindex » dans cette extension.
- **Traductions :** l’extension existe en anglais, allemand (tutoiement et vouvoiement), français, espagnol, ukrainien et chinois (simplifié et traditionnel). Elle suit la langue du site sous **Réglages → Général**. Aidez à traduire sur [translate.wordpress.org](https://translate.wordpress.org/projects/wp-plugins/gulo-link-in-bio/).

## Pour les administrateurs

Rôles et capacité, données enregistrées, sauvegarde, cache, gestion des extensions SEO et des filtres tels que `guloli_social_platforms`, `guloli_social_meta_seo_plugin` et `guloli_design_roles` sont décrits dans le [guide de l’administrateur](../../admin/fr/README.md).

## FAQ et assistance

**Remplace-t-elle mon thème ?** Seulement sur la page choisie. Les autres pages gardent votre thème.

**Utilise-t-elle des cookies ?** Non. Elle ne dépose aucun cookie et ne charge ni polices, ni scripts, ni images depuis d’autres serveurs.

**Est-elle gratuite ?** Oui, il n’existe pas de version payante. Vous pouvez soutenir le développement via le lien de don dans les réglages.

**Que se passe-t-il à la désinstallation ?** La désactivation conserve vos réglages. La suppression de l’extension efface les réglages enregistrés et les autorisations que l’extension avait accordées aux administrateurs et aux éditeurs. Vos pages et images téléversées restent.

**Où obtenir de l’aide ?** Posez votre question dans le [forum d’assistance](https://wordpress.org/support/plugin/gulo-link-in-bio/). Signalez bogues et souhaits comme [tickets sur GitHub](https://github.com/habakuk007/Gulo-link-in-bio-Wordpress-Plugin/issues). Signalez les failles de sécurité en privé, comme décrit dans [SECURITY.md](../../../SECURITY.md).
