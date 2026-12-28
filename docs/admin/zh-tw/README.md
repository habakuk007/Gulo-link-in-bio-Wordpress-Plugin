# Gulo Link-in-Bio：管理員指南

[English](../en/README.md) · [Deutsch](../de/README.md) · [Français](../fr/README.md) · [Español](../es/README.md) · [Українська](../uk/README.md) · [简体中文](../zh-cn/README.md) · [繁體中文](../zh-tw/README.md)

供安裝、保護與擴充 Gulo Link-in-Bio 的網站管理員使用。日常設定請參閱[使用者手冊](../../user/zh-tw/README.md)；CSS 調整請參閱[樣式 API](../../dev/styling.md)。

## 目錄

- [需求](#需求)
- [誰能變更設定](#誰能變更設定)
- [儲存的資料](#儲存的資料)
- [備份、移轉與重設](#備份移轉與重設)
- [快取](#快取)
- [SEO 外掛與連結預覽](#seo-外掛與連結預覽)
- [外掛提供的篩選器](#外掛提供的篩選器)
- [外掛使用的 WordPress 與第三方 hook](#外掛使用的-wordpress-與第三方-hook)
- [自訂外觀](#自訂外觀)
- [隱私與網路存取](#隱私與網路存取)
- [疑難排解](#疑難排解)

## 需求

支援的 WordPress 與 PHP 版本請參見 `readme.txt`。此外掛不需要額外的 PHP 延伸模組、cron 工作或外部服務。

## 誰能變更設定

設定頁面（管理選單中的 **Gulo Link-in-Bio**）及其儲存動作由兩個權限保護，而非 `manage_options`：

| 權限 | 授予對象 | 允許的操作 |
|------|----------|------------|
| `guloli_manage_settings` | 管理員、編輯 | 開啟設定頁面、儲存設定，並編輯**內容**：個人資料名稱、簡介、個人資料圖片、連結清單，以及社交圖示列的開啟或關閉與社交連結。 |
| `guloli_manage_design` | 管理員 | 「**設計與技術**」選項：所選頁面、個人資料類型、外觀（漸層、實色或圖片背景，按鈕樣式與色彩，個人資料文字色彩）、「在新視窗開啟連結」、社交圖示的位置、大小、樣式、色彩與新視窗選項、法律資訊與隱私權政策網址、`noindex` 與清潔模式。 |

擁有 `guloli_manage_settings` 但沒有 `guloli_manage_design` 的使用者（預設為編輯）會看到內容表單，以及下方的收合區段「**設計和技術設定（由管理員管理）**」，其中以唯讀文字顯示目前值。此區分是在伺服器端儲存設定時強制執行的：即使要求中包含不同的值，設計與技術值仍會維持儲存的內容。連結清單屬於內容，編輯仍舊可以編輯。

權限的變化：

| 事件 | 權限的變化 |
|------|------------|
| 啟用 | `guloli_manage_settings` 會授予**管理員**與**編輯**角色，`guloli_manage_design` 僅授予**管理員**。 |
| 任何頁面載入（`init`） | 若缺少其中一個，會重新授予管理員，例如從舊版本升級之後。透過 `guloli_design_roles` 篩選器新增的角色會取得 `guloli_manage_design`。 |
| 停用 | 兩者都會從所有角色移除。編輯在外掛重新啟用之前都無法存取。 |
| 刪除（解除安裝） | 兩者都會從所有角色移除。 |

若要將存取權授予其他角色，請將該權限新增給它，例如在小型外掛或子佈景主題的 `functions.php` 中：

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

注意：停用或刪除外掛會從所有角色移除這兩個權限，包括您自己新增的權限。若要在外掛保持啟用期間收回某個角色的權限，請使用 `$role->remove_cap( 'guloli_manage_settings' )`。

若要收回編輯的存取權，請從 `editor` 角色移除該權限。外掛會在下一次啟用時重新授予，而不是每次頁面載入時（頁面載入時只會為管理員重新檢查 `guloli_manage_settings`）。

編輯可以編輯 link-in-bio 頁面的內容（個人資料名稱、簡介、圖片、連結與社交圖示），但不能變更其設計。頁面本身（發佈狀態、範本、刪除）是普通的 WordPress 頁面，遵循一般的頁面權限。

### 授予角色設計存取權

若要讓某個角色也能變更設計與技術設定，請在 `guloli_manage_settings` 之外再授予它 `guloli_manage_design`。使用角色編輯外掛（例如 Members 或 User Role Editor）時，請為該角色勾選兩個權限。以程式碼為例，例如在小型外掛或子佈景主題的 `functions.php` 中：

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

`guloli_manage_design` 本身並不會開啟設定頁面；該角色還需要 `guloli_manage_settings`。

除了自行新增權限之外，您也可以在 `guloli_design_roles` 篩選器中指定角色（自 1.1.0 起）。此外掛接著會將 `guloli_manage_design` 授予這些角色，且無須重新啟用：

```php
add_filter(
    'guloli_design_roles',
    function ( $roles ) {
        $roles[] = 'editor';
        return $roles;
    }
);
```

請在外掛或 `functions.php` 的頂層新增篩選器，而不是在較晚的 hook 中。管理員永遠都會保留該權限。授予結果會儲存在資料庫中：從篩選器中移除角色並不會收回權限，若要收回，請使用 `$role->remove_cap( 'guloli_manage_design' )`。停用或刪除外掛會從所有角色移除這兩個權限。

## 儲存的資料

所有資料都存放在 `wp_options` 資料表的兩個列中。請勿重新命名；重新命名會導致儲存的資料遺失。

| 選項 | 類型 | 內容 |
|------|------|------|
| `guloli_settings` | array | 頁面 ID、個人資料、色彩、背景、按鈕樣式、法律資訊網址、SEO、社交圖示列與社交連結 |
| `guloli_links` | JSON string | 連結與標題的清單：`title`、`url`、`active`（標題另有 `type`）；標題可以有 `description` |

此外掛不會建立自訂資料表或文章後設資料，也不會設定 Cookie 或 transient。每個值在儲存時都會經過清理，在輸出時都會經過跳脫。

## 備份、移轉與重設

使用 WP-CLI：

```bash
# Export
wp option get guloli_settings --format=json > guloli-settings.json
wp option get guloli_links > guloli-links.json

# Import on another site
wp option update guloli_settings --format=json < guloli-settings.json
wp option update guloli_links "$(cat guloli-links.json)"
```

匯入後，請開啟設定頁面一次並檢查「**頁面**」欄位：來自其他網站的頁面 ID 通常是錯的。請選取本站的頁面並儲存。個人資料圖片是網址；請在新網站上重新上傳圖片，或修正網址。

這些選項是每個資料庫備份與所有標準網站移轉工具的一部分。刪除外掛（而不只是停用）會移除這兩個選項。刪除並不會移除您的頁面或媒體庫圖片。

若要在不刪除外掛的情況下重設為預設值，請刪除選項並重新啟用：

```bash
wp option delete guloli_settings guloli_links
wp plugin deactivate gulo-link-in-bio && wp plugin activate gulo-link-in-bio
```

## 快取

每次儲存後，外掛都會清除所選頁面的快取副本：

- 該文章的 WordPress 物件快取，
- WP Super Cache、WP Rocket、W3 Total Cache 與 WP Fastest Cache（透過其 PHP 函式），
- LiteSpeed Cache（action `litespeed_purge_post`）與 Cache Enabler（action `cache_enabler_clear_page_cache_by_post`）。

伺服器層級的快取（nginx FastCGI cache、Varnish、Cloudflare 與其他 CDN、主機商的頁面快取）不會被清除。變更後請自行清除，或將 link-in-bio 頁面排除在快取之外。如果頁面變更了「**頁面**」選取，舊頁面與新頁面都會被清除。

社交網路上的連結預覽由各網路本身快取。變更名稱、簡介或圖片後，請使用該網路的除錯工具或重新分享工具來更新預覽。

## SEO 外掛與連結預覽

此外掛只會在 link-in-bio 頁面上輸出標題、描述、robots 標籤、Open Graph 與 Twitter Card 標籤，以及 JSON-LD 區塊（`Person` 或 `Organization`）。它會偵測其他 SEO 外掛：

| 已啟用的外掛 | 行為 |
|--------------|------|
| 無 | 外掛會輸出所有內容。 |
| Yoast SEO | 標籤由 Yoast 輸出；外掛會將個人資料名稱、簡介與圖片提供給 Yoast 的篩選器，並加上 `og:image:alt` 與 JSON-LD。您在 Yoast 中為頁面設定的值會優先生效。 |
| Rank Math、All in One SEO、SEOPress、The SEO Framework | 為了避免重複，外掛不會輸出 robots、描述、社交標籤或 JSON-LD。請在該外掛中設定「noindex」與預覽。 |
| Jetpack、Jetpack Social | 它們的 Open Graph 輸出在 link-in-bio 頁面上會被關閉。 |

對於偵測不到的 SEO 外掛（例如 Slim SEO 或 SmartCrawl），請使用下方的篩選器 `guloli_social_meta_seo_plugin`。

## 外掛提供的篩選器

此外掛沒有自訂 action。多數網站需要的篩選器說明如下。

### `guloli_social_platforms`

篩選社交平台的目錄：「**新增平台**」下方顯示的清單，用於驗證與繪製圖示。可用來新增平台、移除不想要的平台，或變更名稱或色彩。

```php
apply_filters( 'guloli_social_platforms', array $platforms ): array
```

`$platforms` 是以平台 ID（小寫字母、數字、`_` 與 `-`）為鍵的陣列。每個項目：

| 鍵 | 類型 | 意義 |
|----|------|------|
| `name` | string | 平台清單中的標籤（必填；缺少它的項目會被丟棄） |
| `group` | string | `mainstream`、`video`、`fediverse`、`messaging`、`creator`、`developer`、`music`、`writing`、`visual`、`shopping`、`universal`、`other` 之一。未知的值會變成 `other`。 |
| `color` | string | 品牌色彩，6 位十六進位，可含或不含 `#`。「**品牌色彩**」模式會使用。無效的值會變成 `6b7280`。 |
| `icon` | string | `assets/images/si/` 中不含 `.svg` 的檔案名稱。預設為平台 ID。 |
| `icon_file` | string | 您自己的 `.svg` 檔案的絕對路徑。只會使用 `<path>` 項目。 |
| `protocols` | string[] | 允許的網址通訊協定，預設為 `http`、`https`（電子郵件為 `mailto`）。`javascript`、`data` 與 `vbscript` 一律會被移除。 |
| `placeholder` | string | 輸入欄位中顯示的範例網址 |
| `rel_me` | bool | 該連結是否為頁面擁有者的其他個人資料（預設 `true`）。`false` 會移除 `rel="me"` 與 `sameAs` 項目；適用於聊天室、群組邀請、頻道與資訊提供。 |

範例：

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

注意事項：

- 此篩選器每次呼叫都會執行，因此必須快速，且不得在 `init` hook 之前呼叫 `__()`（WordPress 6.7 起會警告過早載入的翻譯）。請盡早新增篩選器，例如掛在 `plugins_loaded` 上，但只在回呼函式中組出已翻譯的名稱。
- 已儲存的連結若其平台之後遭您移除，將不再顯示，並會在下次儲存設定時被丟棄。
- 圖示會從允許的 `<path>` 資料以內嵌 SVG sprite 的形式嵌入頁面。您檔案中的筆觸、漸層與其他圖形會被忽略，因此請先將它們轉換為填滿的路徑。圖示來源請參見[社交圖示](../../dev/social-icons.md)。

### `guloli_social_meta_seo_plugin`

覆寫社交 meta 標籤偵測到的 SEO 外掛。

```php
apply_filters( 'guloli_social_meta_seo_plugin', string $detected ): string
```

| 傳回值 | 效果 |
|--------|------|
| `''` | 沒有 SEO 外掛：外掛會輸出自己的標籤 |
| `'yoast'` | 視為 Yoast SEO：只會輸出 `og:image:alt` |
| `'other'` | 不輸出社交標籤，也不輸出 robots、描述或 JSON-LD |

任何其他值都會被忽略，並使用偵測到的值。

```php
// Slim SEO or SmartCrawl prints the tags: stop the duplicates.
add_filter( 'guloli_social_meta_seo_plugin', fn() => 'other' );
```

### `guloli_design_roles`

篩選取得 `guloli_manage_design` 的角色（自 1.1.0 起）。`$roles` 是角色 slug 的清單，預設為 `array( 'administrator' )`。

```php
apply_filters( 'guloli_design_roles', array $roles ): array
```

範例請參見[授予角色設計存取權](#授予角色設計存取權)。

## 外掛使用的 WordPress 與第三方 hook

在除錯衝突或想要解除某個 hook 時相當有用。

| hook | 用途 |
|------|------|
| `template_include` | 為所選頁面載入 `templates/page-simple-bio-links.php`。解除此外掛的回呼函式，或稍後再進行篩選，以使用其他範本（不受支援）。 |
| `wp_enqueue_scripts` | 只在所選頁面上載入樣式表與內嵌色彩屬性 |
| `wp_head`（優先順序 5） | 輸出 robots、描述、Open Graph、Twitter Card 與 JSON-LD |
| `wp_footer` | 輸出社交圖示的 SVG sprite |
| `document_title_parts` | 以個人資料名稱設定頁面標題 |
| `admin_bar_menu` | 在所選頁面上，為擁有該權限的使用者新增「編輯 Gulo Link-in-Bio」 |
| `plugin_action_links_<plugin>` | 在外掛畫面新增「設定」 |
| `option_page_capability_<group>` | 讓編輯能儲存設定（檢查 `guloli_manage_settings`） |
| `update_option_guloli_settings` | 儲存後清除頁面快取 |
| `jetpack_enable_open_graph` | 在所選頁面上傳回 `false` |
| `wpseo_title`, `wpseo_opengraph_type`, `wpseo_opengraph_title`, `wpseo_robots`, `wpseo_metadesc`, `wpseo_opengraph_desc`, `wpseo_add_opengraph_additional_images`, `wpseo_twitter_card_type`, `wpseo_enhanced_slack_data`, `wpseo_breadcrumb_links` | 將個人資料提供給 Yoast SEO，僅在 Yoast 啟用時 |

您可以使用標準的 WordPress hook 回應設定變更，例如 `update_option_guloli_settings`（引數：舊值、新值）或 `update_option_guloli_links`。

## 自訂外觀

- 使用「**附加 CSS**」搭配文件中記錄的自訂屬性與 `lib-*` 類別：[樣式 API](../../dev/styling.md)。這些屬性與類別名稱是穩定的。
- 此外掛沒有自訂 CSS 欄位，也沒有範本覆寫。色彩、背景與按鈕樣式都是設定。「樣式預設」（外觀）只會在表單中填入這些設定；在您儲存之前不會儲存任何內容，也不會儲存額外的選項。
- 頁面範本會忽略頁面內容以及佈景主題的頁首、頁尾與側邊欄。該頁面上的頁面編輯器與區塊內容不會顯示。

## 隱私與網路存取

- 此外掛不設定任何 Cookie，也不進行追蹤或分析。（這適用於您網站上的外掛，而非本文件網站；本文件網站有其自己的[隱私聲明](../../de/datenschutz.md)。）
- 不會向外部主機發出任何要求：沒有來自 CDN 的字型、指令碼、圖示或圖片。社交圖示都隨外掛一併提供。
- 連結會指向您輸入的網址。個人資料圖片來自您的媒體庫或您輸入的網址；放在其他主機上的圖片，會由訪客的瀏覽器從該主機載入。
- 安全性報告：[SECURITY.md](../../../SECURITY.md)。防護措施說明在[安全模型](../../dev/security-model.md)中。

## 疑難排解

| 問題 | 檢查項目 |
|------|----------|
| 頁面仍顯示佈景主題的版面配置 | 在「**Gulo Link-in-Bio 頁面**」下選取頁面並儲存。頁面必須已發佈。清除伺服器與 CDN 快取。 |
| 編輯看到「您沒有權限存取這個頁面。」 | 缺少權限 `guloli_manage_settings`：重新啟用外掛，或將該權限新增給角色（見上文）。 |
| 編輯無法變更頁面、色彩、法律連結或 SEO 設定 | 這些是設計與技術選項。它們需要 `guloli_manage_design`，預設只有管理員擁有。請將該權限授予角色（參見[授予角色設計存取權](#授予角色設計存取權)）。 |
| 訪客看不到變更 | WordPress 外部的快取提供了舊頁面；請參見[快取](#快取)。 |
| 頁面原始碼中有重複的標籤 | 其他外掛輸出了 Open Graph 標籤。使用篩選器 `guloli_social_meta_seo_plugin` 傳回 `other`，或在其他外掛中關閉這些標籤。 |
| 缺少某個社交平台 | 該平台不在目錄中。請選取「**網站**」，或以篩選器 `guloli_social_platforms` 新增它。 |
| 圖示缺失或空白 | SVG 沒有 `<path>` 資料（例如它使用 `<circle>` 或筆觸）。請將其轉換為填滿的路徑。 |
| 重新安裝後設定遺失 | 刪除外掛會移除這些選項。請改為停用，並保留備份（見上文）。 |

更多支援：[支援論壇](https://wordpress.org/support/plugin/gulo-link-in-bio/)與 [GitHub issues](https://github.com/habakuk007/Gulo-link-in-bio-Wordpress-Plugin/issues)。
