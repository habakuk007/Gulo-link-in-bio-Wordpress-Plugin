# Guía del administrador

[English](../en/README.md) · [Deutsch](../de/README.md) · [Français](../fr/README.md) · [Español](../es/README.md) · [Українська](../uk/README.md) · [简体中文](../zh-cn/README.md) · [繁體中文](../zh-tw/README.md)

Para administradores de sitios que instalan, protegen y amplían Gulo Link-in-Bio. Los ajustes del día a día están en la [guía del usuario](../../user/es/README.md); los cambios de CSS, en la [API de estilos](../../dev/styling.md) (en inglés).

## Contenido

- [Requisitos](#requisitos)
- [Quién puede cambiar los ajustes](#quién-puede-cambiar-los-ajustes)
- [Datos almacenados](#datos-almacenados)
- [Copia de seguridad, migración y restablecimiento](#copia-de-seguridad-migración-y-restablecimiento)
- [Caché](#caché)
- [Plugins SEO y vistas previas de enlaces](#plugins-seo-y-vistas-previas-de-enlaces)
- [Filtros que ofrece el plugin](#filtros-que-ofrece-el-plugin)
- [Hooks de WordPress y de terceros que usa el plugin](#hooks-de-wordpress-y-de-terceros-que-usa-el-plugin)
- [Personalizar el aspecto](#personalizar-el-aspecto)
- [Privacidad y acceso a la red](#privacidad-y-acceso-a-la-red)
- [Solución de problemas](#solución-de-problemas)

## Requisitos

Consulta `readme.txt` para ver las versiones compatibles de WordPress y PHP. El plugin no necesita extensiones de PHP adicionales, ni tareas cron, ni servicios externos.

## Quién puede cambiar los ajustes

La página de ajustes (**Gulo Link-in-Bio** en el menú de administración) y su guardado están protegidos por dos capacidades, no por `manage_options`:

| Capacidad | Se concede a | Qué permite |
|-----------|--------------|-------------|
| `guloli_manage_settings` | Administrador, Editor | Abrir la página de ajustes, guardarla y editar el **contenido**: nombre del perfil, bio, imagen de perfil, la lista de enlaces y la fila de iconos sociales (activada o no) con los enlaces sociales. |
| `guloli_manage_design` | Administrador | Las opciones de **diseño y técnicas**: la página elegida, el tipo de perfil, la apariencia (fondo con degradado, color sólido o imagen, estilo y colores de los botones, color del texto del perfil), «abrir enlaces en una pestaña nueva», la posición, el tamaño, el estilo, el color y la opción de pestaña nueva de los iconos sociales, las URL del aviso legal, `noindex` y el clean mode. |

Un usuario con `guloli_manage_settings` pero sin `guloli_manage_design` (por defecto un editor) ve el formulario de contenido y, debajo, una sección cerrada **Ajustes de diseño y técnicos (gestionados por los administradores)** con los valores actuales como texto de solo lectura. La separación se aplica en el servidor al guardar: los valores de diseño y técnicos se quedan como están guardados aunque una petición contenga otros. La lista de enlaces es contenido y los editores pueden seguir editándola.

Qué ocurre con las capacidades:

| Evento | Qué ocurre con la capacidad |
|--------|-----------------------------|
| Activación | `guloli_manage_settings` se concede a los roles **Administrador** y **Editor**, `guloli_manage_design` solo a **Administrador**. |
| Cualquier carga de página (`init`) | Ambas se conceden de nuevo a los administradores si falta alguna, por ejemplo tras actualizar desde una versión anterior. Los roles añadidos con el filtro `guloli_design_roles` reciben `guloli_manage_design`. |
| Desactivación | Ambas se quitan a todos los roles. Los editores pierden el acceso hasta que se vuelva a activar el plugin. |
| Eliminación (desinstalación) | Ambas se quitan a todos los roles. |

Para dar el acceso a otro rol, añádele la capacidad, por ejemplo en un pequeño plugin o en el `functions.php` de un tema hijo:

```php
add_action(
    'init',
    function () {
        $role = get_role( 'author' );
        if ( $role && ! $role->has_cap( 'guloli_manage_settings' ) ) {
            $role->add_cap( 'guloli_manage_settings' ); // Se guarda en la base de datos.
        }
    }
);
```

Nota: al desactivar o eliminar el plugin ambas capacidades se quitan a todos los roles, también una que hayas añadido tú. Para quitarla a un rol mientras el plugin sigue activo, usa `$role->remove_cap( 'guloli_manage_settings' )`.

Para quitar el acceso a los editores, quita la capacidad al rol `editor`. El plugin la concede de nuevo en la próxima activación, no en cada carga de página (en la carga de página `guloli_manage_settings` solo se vuelve a comprobar para los administradores).

Los editores pueden editar el contenido de la página link in bio (nombre del perfil, bio, imagen, enlaces e iconos sociales), pero no su diseño. La página en sí (estado de publicación, plantilla, eliminación) es una página normal de WordPress y sigue los permisos habituales de las páginas.

### Dar acceso al diseño a un rol

Para que un rol también pueda cambiar los ajustes de diseño y técnicos, dale `guloli_manage_design` además de `guloli_manage_settings`. Con un plugin de edición de roles (por ejemplo Members o User Role Editor), marca ambas capacidades para el rol. En código, por ejemplo en un pequeño plugin o en el `functions.php` de un tema hijo:

```php
add_action(
    'init',
    function () {
        $role = get_role( 'editor' );
        if ( $role && ! $role->has_cap( 'guloli_manage_design' ) ) {
            $role->add_cap( 'guloli_manage_design' ); // Se guarda en la base de datos.
        }
    }
);
```

`guloli_manage_design` por sí sola no abre la página de ajustes; el rol necesita también `guloli_manage_settings`.

En lugar de añadir la capacidad tú mismo, puedes indicar los roles en el filtro `guloli_design_roles` (desde la 1.1.0). El plugin les concede entonces `guloli_manage_design`, también sin volver a activarlo:

```php
add_filter(
    'guloli_design_roles',
    function ( $roles ) {
        $roles[] = 'editor';
        return $roles;
    }
);
```

Añade el filtro en el nivel superior de un plugin o de `functions.php`, no dentro de un hook posterior. Los administradores siempre conservan la capacidad. La concesión se guarda en la base de datos: quitar un rol del filtro no le retira la capacidad; para eso usa `$role->remove_cap( 'guloli_manage_design' )`. Al desactivar o eliminar el plugin ambas capacidades se quitan a todos los roles.

## Datos almacenados

Todos los datos están en dos filas de la tabla `wp_options`. No les cambies el nombre; si lo haces, se pierden los datos guardados.

| Opción | Tipo | Contenido |
|--------|------|-----------|
| `guloli_settings` | array | ID de la página, perfil, colores, fondo, estilo de botón, URL legales, SEO, fila de iconos sociales y los enlaces sociales |
| `guloli_links` | cadena JSON | La lista de enlaces y encabezados: `title`, `url`, `active` (y `type` para los encabezados); los encabezados pueden tener una `description` |

El plugin no crea tablas propias ni metadatos de entradas, y no establece cookies ni transients. Cada valor se sanea al guardarse y se escapa al imprimirse.

## Copia de seguridad, migración y restablecimiento

Con WP-CLI:

```bash
# Exportar
wp option get guloli_settings --format=json > guloli-settings.json
wp option get guloli_links > guloli-links.json

# Importar en otro sitio
wp option update guloli_settings --format=json < guloli-settings.json
wp option update guloli_links "$(cat guloli-links.json)"
```

Tras la importación, abre una vez la página de ajustes y comprueba el campo **Página**: el ID de página del otro sitio suele ser incorrecto. Elige la página de este sitio y guarda. La imagen de perfil es una URL; sube la imagen de nuevo en el sitio nuevo o corrige la URL.

Las opciones forman parte de cualquier copia de seguridad de la base de datos y de cualquier herramienta estándar de migración de sitios. Al eliminar el plugin (no solo desactivarlo) se borran ambas opciones. Eliminarlo no borra tus páginas ni las imágenes de la biblioteca de medios.

Para restablecer los valores por defecto sin eliminar el plugin, borra las opciones y vuelve a activarlo:

```bash
wp option delete guloli_settings guloli_links
wp plugin deactivate gulo-link-in-bio && wp plugin activate gulo-link-in-bio
```

## Caché

Después de cada guardado, el plugin vacía la copia en caché de la página elegida:

- la caché de objetos de WordPress de la entrada,
- WP Super Cache, WP Rocket, W3 Total Cache y WP Fastest Cache (mediante sus funciones PHP),
- LiteSpeed Cache (acción `litespeed_purge_post`) y Cache Enabler (acción `cache_enabler_clear_page_cache_by_post`).

Las cachés a nivel de servidor (caché FastCGI de nginx, Varnish, Cloudflare y otras CDN, cachés de página del hosting) no se vacían. Vacíalas tras un cambio o excluye la página link in bio de la caché. Si has cambiado la selección de **Página**, se vacían tanto la página antigua como la nueva.

Las redes sociales guardan en caché las vistas previas de enlaces. Tras cambiar el nombre, la bio o la imagen, usa el depurador o la herramienta de recompartir de la red para actualizar la vista previa.

## Plugins SEO y vistas previas de enlaces

El plugin imprime un título, una descripción, una etiqueta robots, etiquetas Open Graph y Twitter Card y un bloque JSON-LD (`Person` u `Organization`), solo en la página link in bio. Detecta otros plugins SEO:

| Plugin activo | Comportamiento |
|---------------|----------------|
| ninguno | El plugin imprime todo. |
| Yoast SEO | Yoast imprime las etiquetas; el plugin pasa el nombre del perfil, la bio y la imagen a los filtros de Yoast y añade `og:image:alt` y el JSON-LD. Los valores que definas para la página en Yoast tienen prioridad. |
| Rank Math, All in One SEO, SEOPress, The SEO Framework | El plugin no imprime etiquetas robots, descripción, etiquetas sociales ni JSON-LD, para evitar duplicados. Define «noindex» y las vistas previas en ese plugin. |
| Jetpack, Jetpack Social | Su salida de Open Graph se desactiva en la página link in bio. |

Para un plugin SEO que la detección no conozca (por ejemplo Slim SEO o SmartCrawl), usa el filtro `guloli_social_meta_seo_plugin` descrito abajo.

## Filtros que ofrece el plugin

El plugin no tiene acciones propias. Aquí se describen los filtros que necesitan la mayoría de los sitios.

### `guloli_social_platforms`

Filtra el catálogo de plataformas sociales: la lista que aparece en **Añadir una plataforma** y que se usa para validar y dibujar los iconos. Úsalo para añadir una plataforma, quitar las que no quieras o cambiar un nombre o un color.

```php
apply_filters( 'guloli_social_platforms', array $platforms ): array
```

`$platforms` es un array indexado por un ID de plataforma (letras minúsculas, dígitos, `_` y `-`). Cada entrada:

| Clave | Tipo | Significado |
|-------|------|-------------|
| `name` | string | Etiqueta en la lista de plataformas (obligatoria; las entradas sin ella se descartan) |
| `group` | string | Uno de `mainstream`, `video`, `fediverse`, `messaging`, `creator`, `developer`, `music`, `writing`, `visual`, `shopping`, `universal`, `other`. Los valores desconocidos pasan a `other`. |
| `color` | string | Color de marca como hexadecimal de 6 dígitos, con o sin `#`. Lo usa el modo **Colores de marca**. Los valores no válidos pasan a `6b7280`. |
| `icon` | string | Nombre de archivo sin `.svg` en `assets/images/si/`. Por defecto, el ID de la plataforma. |
| `icon_file` | string | Ruta absoluta a tu propio archivo `.svg`. Solo se usan los elementos `<path>`. |
| `protocols` | string[] | Esquemas de URL permitidos, por defecto `http`, `https` (`mailto` para el correo electrónico). `javascript`, `data` y `vbscript` se eliminan siempre. |
| `placeholder` | string | URL de ejemplo que se muestra en el campo de entrada |
| `rel_me` | bool | Si el enlace es otro perfil del propietario de la página (por defecto `true`). `false` quita `rel="me"` y la entrada `sameAs`; para chats, invitaciones a grupos, canales y feeds. |

Ejemplos:

```php
// Añadir una plataforma con tu propio icono.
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

// Quitar plataformas.
add_filter(
    'guloli_social_platforms',
    function ( $platforms ) {
        unset( $platforms['twitter'], $platforms['facebook'] );
        return $platforms;
    }
);
```

Notas:

- El filtro se ejecuta en cada llamada, así que debe ser rápido y no debe llamar a `__()` antes del hook `init` (WordPress 6.7 y posteriores avisan de las traducciones cargadas demasiado pronto). Añade tu filtro pronto, por ejemplo en `plugins_loaded`, pero construye los nombres traducidos solo dentro de la función de retorno.
- Un enlace guardado cuya plataforma quites después deja de mostrarse y se elimina la próxima vez que se guarden los ajustes.
- Los iconos se incrustan en la página como un sprite SVG a partir de los datos `<path>` permitidos. Los trazos, degradados y otras formas de tu archivo se ignoran, así que conviértelos antes en trazados rellenos. Consulta [Social icons](../../dev/social-icons.md) (en inglés).

### `guloli_social_meta_seo_plugin`

Sustituye el plugin SEO detectado para las etiquetas meta sociales.

```php
apply_filters( 'guloli_social_meta_seo_plugin', string $detected ): string
```

| Valor devuelto | Efecto |
|----------------|--------|
| `''` | Ningún plugin SEO: el plugin imprime sus propias etiquetas |
| `'yoast'` | Tratar como Yoast SEO: solo se imprime `og:image:alt` |
| `'other'` | No imprimir etiquetas sociales ni robots, descripción o JSON-LD |

Cualquier otro valor se ignora y se usa el valor detectado.

```php
// Slim SEO o SmartCrawl imprimen las etiquetas: evita los duplicados.
add_filter( 'guloli_social_meta_seo_plugin', fn() => 'other' );
```

### `guloli_design_roles`

Filtra los roles que reciben `guloli_manage_design` (desde la 1.1.0). `$roles` es una lista de slugs de rol, por defecto `array( 'administrator' )`.

```php
apply_filters( 'guloli_design_roles', array $roles ): array
```

Hay un ejemplo en [Dar acceso al diseño a un rol](#dar-acceso-al-diseño-a-un-rol).

## Hooks de WordPress y de terceros que usa el plugin

Útil para depurar un conflicto o para desenganchar algo.

| Hook | Finalidad |
|------|-----------|
| `template_include` | Carga `templates/page-simple-bio-links.php` para la página elegida. Desengancha la función del plugin o filtra más tarde para usar otra plantilla (no compatible). |
| `wp_enqueue_scripts` | Carga la hoja de estilos y las propiedades de color en línea, solo en la página elegida |
| `wp_head` (prioridad 5) | Imprime robots, descripción, Open Graph, Twitter Card y JSON-LD |
| `wp_footer` | Imprime el sprite SVG de los iconos sociales |
| `document_title_parts` | Define el título de la página a partir del nombre del perfil |
| `admin_bar_menu` | Añade «Editar Gulo Link-in-Bio» para los usuarios con la capacidad, en la página elegida |
| `plugin_action_links_<plugin>` | Añade «Ajustes» en la pantalla de Plugins |
| `option_page_capability_<group>` | Permite a los editores guardar los ajustes (comprueba `guloli_manage_settings`) |
| `update_option_guloli_settings` | Vacía la caché de la página tras guardar |
| `jetpack_enable_open_graph` | Devuelve `false` en la página elegida |
| `wpseo_title`, `wpseo_opengraph_type`, `wpseo_opengraph_title`, `wpseo_robots`, `wpseo_metadesc`, `wpseo_opengraph_desc`, `wpseo_add_opengraph_additional_images`, `wpseo_twitter_card_type`, `wpseo_enhanced_slack_data`, `wpseo_breadcrumb_links` | Pasan el perfil a Yoast SEO, solo cuando Yoast está activo |

Puedes reaccionar a un cambio de ajustes con los hooks estándar de WordPress, por ejemplo `update_option_guloli_settings` (argumentos: valor antiguo, valor nuevo) o `update_option_guloli_links`.

## Personalizar el aspecto

- Usa **CSS adicional** con las propiedades personalizadas y las clases `lib-*` documentadas: [API de estilos](../../dev/styling.md) (en inglés). Las propiedades y los nombres de clase son estables.
- El plugin no tiene un campo de CSS propio ni sustitución de plantilla. Los colores, el fondo y el estilo de botón son ajustes. Los estilos predefinidos (Apariencia) solo rellenan estos ajustes en el formulario; no se guarda nada hasta que guardes, y no se almacena ninguna opción adicional.
- La plantilla de la página ignora el contenido de la página y la cabecera, el pie y las barras laterales del tema. Los constructores de páginas y el contenido de bloques en esa página no se muestran.

## Privacidad y acceso a la red

- El plugin no usa cookies ni hace rastreo ni analítica. (Esto se refiere al plugin en tu sitio, no a este sitio de documentación, que tiene su propio [aviso de privacidad](../../de/datenschutz.md), en alemán.)
- Sin peticiones a servidores externos: ni fuentes, ni scripts, ni iconos, ni imágenes de una CDN. Los iconos sociales vienen incluidos en el plugin.
- Los enlaces apuntan a las URL que introduces. La imagen de perfil viene de tu biblioteca de medios o de la URL que introduces; una imagen de otro servidor la carga el navegador del visitante desde ese servidor.
- Informes de seguridad: [SECURITY.md](../../../SECURITY.md). Las medidas de protección se describen en el [modelo de seguridad](../../dev/security-model.md) (en inglés).

## Solución de problemas

| Problema | Qué comprobar |
|----------|---------------|
| La página sigue mostrando el diseño del tema | En **Página de Gulo Link-in-Bio** elige la página y guarda. La página debe estar publicada. Vacía las cachés del servidor y de la CDN. |
| «No tienes permiso para acceder a esta página» para un editor | Falta la capacidad `guloli_manage_settings`: activa el plugin de nuevo o añade la capacidad al rol (ver arriba). |
| Un editor no puede cambiar la página, los colores, los enlaces legales o el SEO | Son opciones de diseño y técnicas. Requieren `guloli_manage_design`, que por defecto solo tienen los administradores. Da la capacidad al rol (ver [Dar acceso al diseño a un rol](#dar-acceso-al-diseño-a-un-rol)). |
| Los cambios no aparecen para los visitantes | Una caché externa a WordPress sirve la página antigua; consulta [Caché](#caché). |
| Etiquetas duplicadas en el código fuente de la página | Otro plugin imprime etiquetas Open Graph. Usa el filtro `guloli_social_meta_seo_plugin` para devolver `other` o desactiva las etiquetas en el otro plugin. |
| Falta una plataforma social | La plataforma no está en el catálogo. Elige **Sitio web** o añádela con el filtro `guloli_social_platforms`. |
| Un icono falta o está vacío | El SVG no tiene datos `<path>` (por ejemplo usa `<circle>` o trazos). Conviértelo en trazados rellenos. |
| Ajustes perdidos tras reinstalar | Al eliminar el plugin se borran las opciones. Desactívalo en su lugar y conserva una copia de seguridad (ver arriba). |

Más ayuda: [foro de soporte](https://wordpress.org/support/plugin/gulo-link-in-bio/) e [incidencias en GitHub](https://github.com/habakuk007/Gulo-link-in-bio-Wordpress-Plugin/issues).
