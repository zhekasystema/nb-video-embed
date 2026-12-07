<div align="center">

# NB Video Embed

**Встраивание YouTube по ФЗ-152: до клика на странице нет ни одного запроса к YouTube и Google.**<br>
**Privacy-friendly YouTube embeds: no requests to YouTube or Google until the visitor clicks.**

![WordPress 6.0+](https://img.shields.io/badge/WordPress-6.0%2B-21759b?logo=wordpress)
![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777bb4?logo=php)
![No jQuery](https://img.shields.io/badge/jQuery-none-green)
![License: GPL-2.0-or-later](https://img.shields.io/badge/license-GPL--2.0--or--later-lightgrey)

[Русский](#русский) · [English](#english)

</div>

---

## Русский

Обычный iframe YouTube при открытии страницы передаёт в Google IP-адрес и данные браузера посетителя, даже если тот не собирался смотреть видео. Плагин заменяет такие iframe и ссылки лёгкой плашкой с обложкой с вашего сервера. Плеер `youtube-nocookie.com/embed/ID?autoplay=1&rel=0` появляется только после нажатия.

### Что умеет

- В `the_content` (приоритет 25, после autoembed и wpautop) заменяет:
  - iframe `youtube.com/embed/ID` и `youtube-nocookie.com/embed/ID`, в том числе внутри обёрток `video-container`, `fluid-width-video-wrapper`, `span.embed-youtube` и вложенных;
  - блоки Gutenberg `figure.wp-block-embed` (подпись сохраняется);
  - ссылки `watch?v=`, `youtu.be/`, `/shorts/`, `/live/`, если ссылка стоит в абзаце одна (текстом или в `<a>` с тем же адресом);
  - шорткод `[embed]…[/embed]`;
  - плейлисты `embed/videoseries?list=…` (плашка без обложки).
- Время старта (`t=`, `start=`) переносится в плеер.
- Ссылка внутри текста абзаца, ссылка с другим текстом и Vimeo не трогаются. Один ID может встречаться несколько раз.
- Не работает в фидах, админке и REST. Страницы и другие типы записей включаются в настройках.
- Не обращается к серверу oEmbed за YouTube-ссылками (`pre_oembed_result`).
- **Обложки** сервер скачивает в `wp-content/uploads/nbve/ID.jpg` (`maxresdefault.jpg`, при неудаче `hqdefault.jpg`). Без обложки показывается тёмная плашка.
- Стили (переменные `--nbve-*`) и JS (около 1 КБ) печатаются inline в `wp_footer` и только на страницах с видео. Без jQuery.
- Доступность: `aria-label`, видимый фокус, запуск с клавиатуры.

### Когда скачиваются обложки

1. При сохранении записи: до 10 за раз, остальные в очередь.
2. WP-Cron раз в час: 10 штук с паузой; если очередь не пуста, ещё раз через 5 минут.
3. Кнопки «Просканировать все записи» и «Скачать/обновить обложки» в «Настройки → NB Video».
4. Если на странице показана плашка без обложки, ID сам попадает в очередь. После 5 неудач ID уходит в список ошибок.

### Установка

1. Скачайте zip из [Releases](https://github.com/zhekasystema/nb-video-embed/releases) и установите через «Плагины → Добавить новый → Загрузить», или скопируйте папку `nb-video-embed` в `wp-content/plugins/`.
2. Активируйте и откройте «Настройки → NB Video».
3. Нажмите «Просканировать все записи», затем «Скачать/обновить обложки».
4. Очистите кэш страниц: плагин сам чужие кэши не чистит.

### Настройки

Основное: включение, режим подмены (все формы или только iframe и отдельные ссылки), страницы, другие типы записей. Приписка про IP-адрес: текст, размер, цвет, позиция. Заголовок на плашке. Кнопка play: форма (круг, скруглённый квадрат, таблетка с текстом), размер, цвета, непрозрачность. Плашка: ширина, соотношение сторон, максимальная высота, радиус, тень, затемнение. Обложка: object-fit, alt. Плеер: автозапуск, `rel=0`, домен nocookie, `loading` у iframe. Свой CSS.

**Хуки:** фильтр `nbve_settings` (массив настроек), фильтр `nbve_replace_html` (`$новый_html, $исходный_html, $настройки`), действие `nbve_cover_downloaded` (`$id, $путь, $имя_файла_youtube`).

**Если в теме уже есть свой «фасад» для видео.** Когда плагин включён, он определяет константу `NBVE_ACTIVE`. Тема может проверить её и отключить свою подмену, чтобы не работали обе:

```php
if ( defined( 'NBVE_ACTIVE' ) ) {
	return $html;
}
```

### Чек-лист после установки

1. Откройте статью с видео в приватном окне, DevTools → Network, фильтр `youtube|ytimg|google|gstatic|googlevideo`: до клика должно быть 0 запросов.
2. В исходном коде нет `<iframe` с YouTube и нет `ytimg.com`, обложка берётся из `/wp-content/uploads/nbve/`.
3. После нажатия на плашку появляется iframe `youtube-nocookie.com`, видео играет.
4. Tab доходит до кнопки, Enter и Space запускают видео.
5. В `/feed/` плашек нет.

### Ограничения

- Inline `<style>` и `<script>` не пройдут строгую CSP без `unsafe-inline`.
- Ответы admin-ajax (бесконечная лента) получают плашки, но стили и скрипт печатаются в `wp_footer`, поэтому они уже должны быть на странице.
- Если абзац содержит и текст, и iframe, плашка (`div`) встаёт внутрь абзаца, и браузер сам закроет `<p>`.
- Каналы не подменяются.
- Кэш oEmbed в postmeta (`_oembed_*`) хранит нейтральный iframe nocookie: после отключения плагина такие видео станут обычными iframe.
- Плагин не заменяет юридическую оценку: политику обработки персональных данных оформляет владелец сайта.

### Тесты

`tests/sample-content.html` — примеры всех форм, `tests/expected.txt` — что должно найтись. Сверка регулярных выражений без PHP: `node tests/check.js`.

### Удаление

`uninstall.php` удаляет опции, очередь и кэш размеров обложек. Папка `uploads/nbve` удаляется, если в настройках отмечено «При удалении плагина».

### Лицензия

[GPL-2.0-or-later](LICENSE) © 2026 Evgeny Fed

---

## English

A regular YouTube iframe sends the visitor's IP address and browser data to Google as soon as the page opens, even if they never watch the video. This plugin replaces such iframes and links with a lightweight placeholder whose cover image is served from your own server. The `youtube-nocookie.com` player is inserted only after a click. Useful for Russian Federal Law 152-FZ and GDPR-minded sites.

### Features

- Replaces in `the_content`: YouTube iframes (including common wrappers), Gutenberg embed blocks (caption kept), standalone `watch?v=`, `youtu.be/`, `/shorts/`, `/live/` links, the `[embed]` shortcode and `embed/videoseries` playlists.
- Start time (`t=`, `start=`) is passed to the player.
- Links inside paragraph text and Vimeo are left untouched. Disabled in feeds, admin and REST.
- Blocks oEmbed requests for YouTube URLs (`pre_oembed_result`).
- Covers are downloaded server-side to `wp-content/uploads/nbve/ID.jpg` on post save, by hourly WP-Cron, or via buttons in Settings → NB Video.
- About 1 KB of inline CSS and JS, printed only on pages with videos. No jQuery. Keyboard accessible.
- Hooks: `nbve_settings`, `nbve_replace_html`, `nbve_cover_downloaded`. Themes with their own video facade can check the `NBVE_ACTIVE` constant.

### Installation

1. Download the zip from [Releases](https://github.com/zhekasystema/nb-video-embed/releases) and upload it in Plugins → Add New, or copy the `nb-video-embed` folder to `wp-content/plugins/`.
2. Activate it and open Settings → NB Video.
3. Click "Scan all posts", then "Download covers".
4. Clear your page cache.

The admin interface is in Russian.

### License

[GPL-2.0-or-later](LICENSE) © 2026 Evgeny Fed
