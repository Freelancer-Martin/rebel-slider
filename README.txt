=== Rebel Slider ===
Contributors: freelancermartin
Donate link: https://freelancermartin.com
Tags: slider, slideshow, image slider, responsive slider, carousel
Requires at least: 5.3
Tested up to: 7.2
Stable tag: 1.6.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Responsive image sliders with text, buttons and transitions. Add images, choose a look, add the block.

== Description ==

Rebel Slider makes image sliders without any coding. Add your images, choose a text design and a transition for each slide, and add the slider to a page with the block or the shortcode. A live preview shows every change before you save.

= Features =

* Works on phones, tablets and computers, with touch swipe. Text gets larger on small screens.
* 31 transitions, from a simple fade to a spiral, plus 128 classic ones.
* Text designs with a title, description and button: left, center, bottom, card and four classic designs.
* "Rebel Slider" block with a preview of the real slider. It can use another transition than the slider itself.
* Live preview of the slide you are editing, in computer and phone size.
* Reorder slides by dragging, duplicate them, or use one transition for all slides.
* Autoplay, looping, arrows, dots and thumbnails, each can be switched off.
* Font, text size and colors for each slider.
* Needs no other plugins.

= Block =

Add the "Rebel Slider" block in the block editor and choose a slider. Needs WordPress 5.6 or newer.

= Shortcode =

`[rebel page_id="123"]`

Replace 123 with the ID of your slider. You can copy the finished shortcode from the list of sliders or from the slider editor. Add `transition="mosaic"` to use one transition for all slides in that place. In a theme file use:

`<?php echo do_shortcode( '[rebel page_id="123"]' ); ?>`

= Links =

* [Website of the author](https://freelancermartin.com/)
* [Video](https://www.youtube.com/watch?v=M8x7qGVbodc) (shows an older version)

= Third-party code =

* [Jssor Slider](https://www.npmjs.com/package/jssor-slider/v/26.3.0) runs the slider: `public/js/rebel-slider-public.js`, minified. MIT license, see `public/js/jssor-license.txt`. This is version 26.3.0 as published by its author, who releases only the minified file.
* [wp-color-picker-alpha](https://github.com/kallookoo/wp-color-picker-alpha) adds transparency to the color picker: `admin/js/wp-color-picker-alpha.min.js`, minified. GPLv2 or later. The readable source is in the linked repository.

The plugin does not load anything from other sites and does not send data anywhere.

== Installation ==

1. Upload the `rebel-slider` folder to `/wp-content/plugins/`, or upload the ZIP file under Plugins > Add Plugin.
2. Activate Rebel Slider in the Plugins menu.
3. Go to Sliders > Add New Slider and click "Add images".
4. Click a slide to edit its text and transition.
5. Publish the slider. Add it to a page or post with the "Rebel Slider" block or the shortcode.

== Frequently Asked Questions ==

= Why is my slider not shown? =

Check that the slider is published and has at least one image, and that the number in the shortcode is the ID of the slider.

= Do my old sliders change when I update? =

No. They keep their settings, transitions and text designs. New defaults are only used for new sliders.

= How do I use one transition for the whole slider? =

Choose it on one slide and click "Use for all slides".

= The thumbnails cover the dots. What can I do? =

Switch one of them off or move it to the side, in the "Arrows & dots" tab.

== Screenshots ==

1. Text on the left, with arrows and dots.
2. Text in the center.
3. Text on a card, with thumbnails.
4. Text at the bottom.
5. On phones the text gets larger, so it stays readable.
6. The slider editor: live preview, slides in a row, and the text of the open slide.
7. Transitions, each with a moving picture and a demo.
8. Arrows, dots and thumbnails.
9. The Getting Started page.
10. The "Rebel Slider" block in the block editor.

== Changelog ==

= 1.6.0 =
* New "Rebel Slider" block with a preview of the slider in the block editor.
* One transition for the whole slider in one place: in the block, or `transition="mosaic"` in the shortcode.

= 1.5.0 =
* Twelve more transitions, grouped by type.
* Security: custom transition code can no longer contain JavaScript operators such as "new", and no plugin file runs when opened directly.
* Thumbnails of new sliders are in one row, so that none of them are hidden.
* Links now lead to freelancermartin.com. The old website no longer exists.
* Saving an old slider no longer gives a color to a button that had none.
* Removed unused template files.

= 1.4.0 =
* Seven more transitions: Slide down, Reveal, Curtain, Split, Blinds, Diagonal and Spiral.
* New sliders keep the proportions of the images (image fit "Cover"). Saved sliders are unchanged.

= 1.3.0 =
* Simpler slider screen: slides in a row, one open at a time, transitions as moving cards, switches and sliders instead of lists and milliseconds.
* The preview stays in view, shows the slide you are editing and has a phone size.
* Slides can be duplicated, and leaving with unsaved changes asks first.
* The list of sliders shows an image, the number of slides and the shortcode.
* New sliders start without thumbnails. Saved sliders are unchanged.

= 1.2.0 =
* Twelve new slide transitions with a demo next to the picker. The old ones are listed under "Classic".
* Four new text designs that stay readable on phones. The old ones are under "Classic designs".
* New sliders use the theme font and simpler default texts.
* New "Getting Started" page under the Sliders menu. It replaces the welcome page under Plugins.

= 1.1.1 =
* Redesigned the slider settings screen. Saved settings are unchanged.
* Added the missing styles of the navigation dots.
* New sliders get a semi-transparent black text box, so the white text is readable.

= 1.1.0 =
* Fixed fatal errors on PHP 8.
* Security: the shortcode ID is validated and all slider output is escaped.
* The slider is now returned by the shortcode, so it appears where it is placed.
* Slide idle, duration, orientation and bullet visibility settings now take effect.
* New settings screen with tabs, an effect picker and a live preview. All settings are kept.
* Removed CMB2, TGMPA and their add-ons; no other plugins are needed.

= 1.0 =
* First release.

== Upgrade Notice ==

= 1.6.0 =
New block for the block editor. Works with PHP 8, needs no other plugins and has security fixes. Sliders made with 1.0.0 are kept.
