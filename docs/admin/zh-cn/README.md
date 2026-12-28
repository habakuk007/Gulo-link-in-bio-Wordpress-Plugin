# Gulo Link-in-Bio：管理员指南

[English](../en/README.md) · [Deutsch](../de/README.md) · [Français](../fr/README.md) · [Español](../es/README.md) · [Українська](../uk/README.md) · [简体中文](../zh-cn/README.md) · [繁體中文](../zh-tw/README.md)

供安装、加固和扩展 Gulo Link-in-Bio 的网站管理员阅读。日常设置在[用户手册](../../user/zh-cn/README.md)中；CSS 更改见[样式 API](../../dev/styling.md)。

## 目录

- [要求](#要求)
- [谁能修改设置](#谁能修改设置)
- [存储的数据](#存储的数据)
- [备份、迁移与重置](#备份迁移与重置)
- [缓存](#缓存)
- [SEO 插件与链接预览](#seo-插件与链接预览)
- [插件提供的过滤器](#插件提供的过滤器)
- [插件使用的 WordPress 与第三方钩子](#插件使用的-wordpress-与第三方钩子)
- [定制外观](#定制外观)
- [隐私与网络访问](#隐私与网络访问)
- [疑难排解](#疑难排解)

## 要求

支持的 WordPress 和 PHP 版本见 `readme.txt`。该插件不需要额外的 PHP 扩展、cron 任务或外部服务。

## 谁能修改设置

设置页面（管理菜单中的 **Gulo Link-in-Bio**）及其保存操作由两项权限保护，而不是 `manage_options`：

| 权限 | 授予对象 | 允许什么 |
|------|----------|----------|
| `guloli_manage_settings` | 管理员、编辑 | 打开设置页面、保存它，并编辑**内容**：个人资料名称、简介、个人资料图片、链接列表，以及社交图标行的开关和社交链接。 |
| `guloli_manage_design` | 管理员 | **设计和技术**选项：所选页面、个人资料类型、外观（渐变、纯色或图片背景，按钮样式和颜色，个人资料文字颜色）、“在新标签页中打开链接”、社交图标的位置、大小、样式、颜色和新标签页选项、法律信息和隐私政策 URL、`noindex` 和清洁模式。 |

拥有 `guloli_manage_settings` 但没有 `guloli_manage_design` 的用户（默认是编辑）会看到内容表单，以及下方的收起区域“设计和技术设置（由管理员管理）”，其中以只读文本显示当前值。这种分离在服务器端保存设置时强制执行：即使请求中包含不同的值，设计和技术的值也会保持为已存储的值。链接列表属于内容，编辑仍可编辑。

这两项权限的变化：

| 事件 | 权限会发生什么 |
|------|----------------|
| 启用（激活） | `guloli_manage_settings` 授予**管理员**和**编辑**角色，`guloli_manage_design` 仅授予**管理员**。 |
| 任何页面加载（`init`） | 如果其中一项缺失，会再次授予管理员，例如从旧版本升级之后。通过 `guloli_design_roles` 过滤器添加的角色会获得 `guloli_manage_design`。 |
| 停用 | 两者都会从所有角色中移除。编辑会失去访问权限，直到插件再次启用。 |
| 删除（卸载） | 两者都会从所有角色中移除。 |

要将访问权限授予另一个角色，请把该权限添加到它，例如在一个小插件或子主题的 `functions.php` 中：

```php
add_action(
    'init',
    function () {
        $role = get_role( 'author' );
        if ( $role && ! $role->has_cap( 'guloli_manage_settings' ) ) {
            $role->add_cap( 'guloli_manage_settings' ); // Stored in the database.
        }
    }
);
```

注意：停用或删除插件会从所有角色中移除这两项权限，包括你自己添加的权限。要在插件保持启用的情况下从某个角色收回它，使用 `$role->remove_cap( 'guloli_manage_settings' )`。

要从编辑收回访问权限，请从 `editor` 角色移除该权限。插件会在下次启用时重新授予它，而不是每次页面加载时（页面加载时只对管理员重新检查 `guloli_manage_settings`）。

编辑可以编辑 Link-in-Bio 页面的内容（个人资料名称、简介、图片、链接和社交图标），但不能更改其设计。页面本身（发布状态、模板、删除）是普通的 WordPress 页面，遵循常规的页面权限。

### 授予某个角色设计访问权限

要让某个角色也能更改设计和技术设置，请在 `guloli_manage_settings` 之外再授予它 `guloli_manage_design`。使用角色编辑插件（例如 Members 或 User Role Editor）时，为该角色勾选这两项权限。在代码中，例如在一个小插件或子主题的 `functions.php` 中：

```php
add_action(
    'init',
    function () {
        $role = get_role( 'editor' );
        if ( $role && ! $role->has_cap( 'guloli_manage_design' ) ) {
            $role->add_cap( 'guloli_manage_design' ); // Stored in the database.
        }
    }
);
```

仅有 `guloli_manage_design` 并不能打开设置页面；该角色还需要 `guloli_manage_settings`。

除了自己添加权限，你还可以在 `guloli_design_roles` 过滤器（自 1.1.0 起）中指定角色。插件随后会把 `guloli_manage_design` 授予它们，也无需重新启用：

```php
add_filter(
    'guloli_design_roles',
    function ( $roles ) {
        $roles[] = 'editor';
        return $roles;
    }
);
```

请在插件或 `functions.php` 的顶层添加过滤器，不要在较晚的钩子内添加。管理员始终保留该权限。授予结果会存储在数据库中：从过滤器中移除一个角色并不会收回该权限，为此请使用 `$role->remove_cap( 'guloli_manage_design' )`。停用或删除插件会从所有角色中移除这两项权限。

## 存储的数据

所有数据都在 `wp_options` 表的两行中。不要重命名它们；重命名会丢失已保存的数据。

| 选项 | 类型 | 内容 |
|------|------|------|
| `guloli_settings` | array | 页面 ID、个人资料、颜色、背景、按钮样式、法律 URL、SEO、社交图标行和社交链接 |
| `guloli_links` | JSON string | 链接和标题的列表：`title`、`url`、`active`（标题还有 `type`）；标题可以有 `description` |

插件不创建自定义数据表，也不使用文章元数据，并且不设置 Cookie 或 transient。每个值在保存时都会经过净化，在输出时都会经过转义。

## 备份、迁移与重置

使用 WP-CLI：

```bash
# Export
wp option get guloli_settings --format=json > guloli-settings.json
wp option get guloli_links > guloli-links.json

# Import on another site
wp option update guloli_settings --format=json < guloli-settings.json
wp option update guloli_links "$(cat guloli-links.json)"
```

导入后，请打开设置页面一次并检查“页面”字段：另一个站点的页面 ID 通常是错误的。选择本站的页面并保存。个人资料图片是一个 URL；请在新站点上重新上传图片，或修正 URL。

这两项选项包含在每次数据库备份和每个标准站点迁移工具中。删除插件（而不仅仅是停用）会移除这两项选项。删除不会移除你的页面或媒体库中的图片。

要在不删除插件的情况下重置为默认值，请删除这两项选项并重新启用：

```bash
wp option delete guloli_settings guloli_links
wp plugin deactivate gulo-link-in-bio && wp plugin activate gulo-link-in-bio
```

## 缓存

每次保存后，插件会清除所选页面的缓存副本：

- 该文章的 WordPress 对象缓存，
- WP Super Cache、WP Rocket、W3 Total Cache 和 WP Fastest Cache（通过它们的 PHP 函数），
- LiteSpeed Cache（action `litespeed_purge_post`）和 Cache Enabler（action `cache_enabler_clear_page_cache_by_post`）。

服务器级缓存（nginx FastCGI cache、Varnish、Cloudflare 及其他 CDN、主机商的页面缓存）不会被清除。请在更改后手动清除它们，或将 Link-in-Bio 页面排除在缓存之外。如果页面更改了“页面”选择，旧页面和新页面都会被清除。

社交网络上的链接预览由网络自身缓存。更改名称、简介或图片后，请使用该网络的调试器或重新分享工具来刷新预览。

## SEO 插件与链接预览

插件只在 Link-in-Bio 页面上输出标题、描述、robots 标签、Open Graph 和 Twitter Card 标签以及一个 JSON-LD 块（`Person` 或 `Organization`）。它会检测其他 SEO 插件：

| 已启用的插件 | 行为 |
|--------------|------|
| 无 | 插件输出全部内容。 |
| Yoast SEO | Yoast 输出标签；插件把个人资料名称、简介和图片注入 Yoast 的过滤器，并添加 `og:image:alt` 和 JSON-LD。你在 Yoast 中为该页面设置的值优先生效。 |
| Rank Math、All in One SEO、SEOPress、The SEO Framework | 插件不输出 robots、描述、社交标签或 JSON-LD，以避免重复。请改为在该插件中设置 "noindex" 和预览。 |
| Jetpack、Jetpack Social | 它们的 Open Graph 输出在 Link-in-Bio 页面上被关闭。 |

对于插件无法检测到的 SEO 插件（例如 Slim SEO 或 SmartCrawl），请使用下面的 `guloli_social_meta_seo_plugin` 过滤器。

## 插件提供的过滤器

插件没有自定义 action。这里介绍大多数站点会用到的过滤器。

### `guloli_social_platforms`

过滤社交平台目录：在“添加平台”下显示的列表，用于验证和绘制图标。你可以用它添加平台、移除不想要的平台，或更改名称或颜色。

```php
apply_filters( 'guloli_social_platforms', array $platforms ): array
```

`$platforms` 是一个以平台 ID（小写字母、数字、`_` 和 `-`）为键的数组。每个条目：

| 键 | 类型 | 含义 |
|----|------|------|
| `name` | string | 平台列表中的标签（必需；缺少它的条目会被丢弃） |
| `group` | string | `mainstream`、`video`、`fediverse`、`messaging`、`creator`、`developer`、`music`、`writing`、`visual`、`shopping`、`universal`、`other` 之一。未知的值会变成 `other`。 |
| `color` | string | 品牌颜色，6 位十六进制，可带或不带 `#`。“品牌颜色”模式使用它。无效的值会变成 `6b7280`。 |
| `icon` | string | `assets/images/si/` 中不含 `.svg` 的文件名。默认为平台 ID。 |
| `icon_file` | string | 你自己的 `.svg` 文件的绝对路径。只使用 `<path>` 元素。 |
| `protocols` | string[] | 允许的 URL 协议，默认 `http`、`https`（电子邮件为 `mailto`）。`javascript`、`data` 和 `vbscript` 始终会被移除。 |
| `placeholder` | string | 输入框中显示的示例 URL |
| `rel_me` | bool | 该链接是否是页面所有者的另一个个人资料（默认 `true`）。`false` 会去掉 `rel="me"` 和 `sameAs` 条目；用于聊天、群组邀请、频道和 Feed 时使用。 |

示例：

```php
// Add a platform with your own icon.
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

// Remove platforms.
add_filter(
    'guloli_social_platforms',
    function ( $platforms ) {
        unset( $platforms['twitter'], $platforms['facebook'] );
        return $platforms;
    }
);
```

说明：

- 过滤器会在每次调用时运行，因此它必须很快，并且不能在 `init` 钩子之前调用 `__()`（WordPress 6.7 及更高版本会对过早加载的翻译发出警告）。请尽早添加过滤器，例如在 `plugins_loaded` 上，但只在回调内构建已翻译的名称。
- 如果你之后移除了某个已保存链接所属的平台，它将不再显示，并会在下次保存设置时被丢弃。
- 图标会从允许的 `<path>` 数据内联到页面中，形成 SVG sprite。你文件中的描边、渐变和其他形状会被忽略，请先将它们转换为填充路径。请参阅[社交图标](../../dev/social-icons.md)。

### `guloli_social_meta_seo_plugin`

覆盖社交元标签检测到的 SEO 插件。

```php
apply_filters( 'guloli_social_meta_seo_plugin', string $detected ): string
```

| 返回值 | 效果 |
|--------|------|
| `''` | 没有 SEO 插件：插件输出自己的标签 |
| `'yoast'` | 按 Yoast SEO 处理：只输出 `og:image:alt` |
| `'other'` | 不输出社交标签，也不输出 robots、描述或 JSON-LD |

其他任何值都会被忽略，并使用检测到的值。

```php
// Slim SEO or SmartCrawl prints the tags: stop the duplicates.
add_filter( 'guloli_social_meta_seo_plugin', fn() => 'other' );
```

### `guloli_design_roles`

过滤获得 `guloli_manage_design` 的角色（自 1.1.0 起）。`$roles` 是角色 slug 的列表，默认为 `array( 'administrator' )`。

```php
apply_filters( 'guloli_design_roles', array $roles ): array
```

示例请参阅[授予某个角色设计访问权限](#授予某个角色设计访问权限)。

## 插件使用的 WordPress 与第三方钩子

在排查冲突或想要移除某个钩子时会很有用。

| 钩子 | 用途 |
|------|------|
| `template_include` | 为所选页面加载 `templates/page-simple-bio-links.php`。移除插件的回调，或稍后进行过滤，以使用其他模板（不受支持）。 |
| `wp_enqueue_scripts` | 仅在所选页面上加载样式表和内联颜色属性 |
| `wp_head`（优先级 5） | 输出 robots、描述、Open Graph、Twitter Card 和 JSON-LD |
| `wp_footer` | 输出社交图标的 SVG sprite |
| `document_title_parts` | 用个人资料名称设置页面标题 |
| `admin_bar_menu` | 在所选页面上为拥有该权限的用户添加“编辑 Gulo Link-in-Bio” |
| `plugin_action_links_<plugin>` | 在插件页面添加“设置” |
| `option_page_capability_<group>` | 让编辑能够保存设置（检查 `guloli_manage_settings`） |
| `update_option_guloli_settings` | 保存后清除页面缓存 |
| `jetpack_enable_open_graph` | 在所选页面返回 `false` |
| `wpseo_title`、`wpseo_opengraph_type`、`wpseo_opengraph_title`、`wpseo_robots`、`wpseo_metadesc`、`wpseo_opengraph_desc`、`wpseo_add_opengraph_additional_images`、`wpseo_twitter_card_type`、`wpseo_enhanced_slack_data`、`wpseo_breadcrumb_links` | 把个人资料注入 Yoast SEO，仅在 Yoast 启用时 |

你可以用标准的 WordPress 钩子来响应设置变更，例如 `update_option_guloli_settings`（参数：旧值、新值）或 `update_option_guloli_links`。

## 定制外观

- 使用“附加 CSS”，配合文档中记录的自定义属性和 `lib-*` 类：[样式 API](../../dev/styling.md)。这些属性和类名是稳定的。
- 插件没有自定义 CSS 字段，也没有模板覆盖。颜色、背景和按钮样式都是设置。样式预设（外观）只是在表单中填充这些设置；在你保存之前不会存储任何内容，也不会保存额外的选项。
- 页面模板会忽略页面内容和主题的页眉、页脚和侧边栏。该页面上的页面构建器和区块内容不会显示。

## 隐私与网络访问

- 插件不设置 Cookie，也不做任何跟踪或分析。（这适用于你站点上的插件，不适用于本文档站点，后者有自己的[隐私声明](../../de/datenschutz.md)。）
- 不向外部服务器发送请求：没有来自 CDN 的字体、脚本、图标或图片。社交图标都与插件捆绑在一起。
- 链接指向你输入的 URL。个人资料图片来自你的媒体库或你输入的 URL；托管在其他服务器上的图片会由访问者的浏览器从该服务器加载。
- 安全报告：[SECURITY.md](../../../SECURITY.md)。保护措施在[安全模型](../../dev/security-model.md)中描述。

## 疑难排解

| 问题 | 要检查什么 |
|------|------------|
| 页面仍显示主题布局 | 在“Gulo Link-in-Bio 页面”下选择页面并保存。页面必须已发布。清除服务器和 CDN 缓存。 |
| 编辑看到“你没有权限访问这个页面。” | 缺少权限 `guloli_manage_settings`：重新启用插件，或把该权限添加到角色（见上文）。 |
| 编辑无法更改页面、颜色、法律链接或 SEO 设置 | 这些是设计和技术选项。它们需要 `guloli_manage_design`，默认只有管理员拥有。请把该权限授予该角色（见[授予某个角色设计访问权限](#授予某个角色设计访问权限)）。 |
| 更改对访问者不生效 | WordPress 之外的缓存仍在提供旧页面；见[缓存](#缓存)。 |
| 页面源代码中出现重复标签 | 另一个插件输出了 Open Graph 标签。使用过滤器 `guloli_social_meta_seo_plugin` 返回 `other`，或在另一个插件中关闭这些标签。 |
| 缺少某个社交平台 | 该平台不在目录中。选择“网站”，或用过滤器 `guloli_social_platforms` 添加它。 |
| 某个图标缺失或为空 | 该 SVG 没有 `<path>` 数据（例如它使用了 `<circle>` 或描边）。请将其转换为填充路径。 |
| 重新安装后设置丢失 | 删除插件会移除这些选项。请改为停用，并保留备份（见上文）。 |

更多帮助：[支持论坛](https://wordpress.org/support/plugin/gulo-link-in-bio/)和 [GitHub issues](https://github.com/habakuk007/Gulo-link-in-bio-Wordpress-Plugin/issues)。
