# Rebel Slider

[Plugin page on wordpress.org](https://wordpress.org/plugins/rebel-slider/)

A WordPress plugin for responsive image sliders with text, buttons and transitions. Add images, choose a look, add the block.

![A slider with a title, text and button](.wordpress-org/screenshot-1.jpg)

## Features

- 31 transitions, from a simple fade to a spiral, plus 128 classic ones
- Text designs with a title, description and button
- "Rebel Slider" block with a preview of the real slider
- Live preview of the slide you are editing, in computer and phone size
- Slides can be dragged into order and duplicated
- Autoplay, looping, arrows, dots and thumbnails
- Touch swipe, and larger text on small screens
- No other plugins needed

![The slider editor](.wordpress-org/screenshot-6.jpg)

## Requirements

- WordPress 5.3 or newer (tested with 7.2)
- PHP 7.4 or newer

## Installation

1. Download this repository with **Code > Download ZIP** and unpack it.
2. Rename the folder to `rebel-slider` and copy it to `wp-content/plugins/`.
3. Activate **Rebel Slider** in the Plugins menu.

## Usage

1. Go to **Sliders > Add New Slider** and click **Add images**.
2. Click a slide to edit its text and transition.
3. Publish the slider and add the **Rebel Slider** block to a page, or paste the shortcode:

```
[rebel page_id="123"]
```

Add `transition="mosaic"` to use one transition for all slides in that place.

In a theme file:

```php
<?php echo do_shortcode( '[rebel page_id="123"]' ); ?>
```

## Code

| Path | Contents |
| --- | --- |
| `includes/class-rebel-slider-settings.php` | All settings: defaults, sanitizing, reading and saving |
| `admin/class-rebel-slider-options.php` | Slider editor, live preview and the list of sliders |
| `admin/class-rebel-slider-block.php` | Block for the block editor |
| `admin/slide-effects.php` | Transitions |
| `admin/plugin-welcome/` | Getting Started page |
| `public/class-rebel-slider-function.php` | Slider markup and script |
| `public/js/rebel-slider-public.js` | [Jssor Slider](https://www.npmjs.com/package/jssor-slider/v/26.3.0) 26.3.0 (MIT), which runs the slider |

The changelog is in [README.txt](README.txt).

## License

GPL-2.0 or later. See [LICENSE.txt](LICENSE.txt).
