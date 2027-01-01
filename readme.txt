=== Starship Console ===
Contributors: threadi
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 8.2
Stable tag: @@VersionNumber@@
License: GPL-3.0-or-later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Block theme that shows every page as a spaceship console, with a look known from popular science fiction series.

== Description ==

Starship Console shows every page as the screen of a spaceship console: a header frame with an elbow, a number block and pill-shaped navigation, and below it a main frame with a sidebar, bars at the top and bottom and the content.

The frame is built entirely from core blocks and can be edited in the Site Editor. The sizes of the frame are defined centrally in theme.json under settings.custom.starship. Additional CSS is only used for what blocks cannot do.

= Navigation =

Instead of dropdowns, the row of buttons rearranges itself: clicking a menu item with sub-items shows "Back", the parent item (as a link) and the sub-items. Escape goes back one level. Without JavaScript, regular submenus are shown. Dropdowns can be chosen in the settings.

= Building blocks =

* Template parts: Header, Sidebar, Frame top, Frame bottom.
* Block styles: Console Bracket and Console Panel (Group), Console Label (Heading/Paragraph), Console Block (Button), Mission date (Post Date).
* Style variations: Default, Blue, Red Alert.
* Patterns: status panel, status panel (live), buttons, info panel, red alert button, read aloud button.

= Extras =

Every extra can be switched off under Appearance → Starship Console. Animations respect "reduced motion".

* Sounds: clicks on controls play short signal tones, generated in the browser with the Web Audio API. There are no audio files. Visitors can switch them off with the toggle in the header.
* Random numbers: paragraphs with the CSS class starship-random get new digits on every page view.
* Ship identity: every website is its own ship, with name and registry number in the header.
* Mission date: a running clock in the frame and dates as mission date. Every year has 1000 units, counted from 1970.
* Alerts: a button switches the console to red alert for eight seconds; the 404 page is shown as yellow alert. Optionally, administrators see an alert if Site Health found issues.
* Page transitions, a quiet background hum (off by default), changing status messages and easter eggs.
* Read aloud: a button above posts reads the post with the speech output of the browser.

= Live status values =

The pattern "Console status panel (live)" shows current values of the website. They come from the block bindings source "starship-console/site-status" and can be connected to any paragraph, heading or button. Versions and updates are only shown to users who can manage the options of the website. A page cache must not store pages for logged-in users (the default of common caching plugins).

= Privacy =

The theme does not collect any data and does not connect to external servers. Fonts are loaded from your own website. The choice of a visitor for the sound is stored only in their browser (local storage, key "starshipConsoleSound"). Read aloud uses only voices installed on the device of the visitor, so the text does not leave it.

This theme is an independent work. It contains no graphics, logos, fonts or sound recordings of films or series.

== Installation ==

1. Go to Appearance → Themes → Add New and search for "Starship Console", or upload the ZIP file there.
2. Activate the theme.
3. Change the settings under Appearance → Starship Console, if you like.

== Frequently Asked Questions ==

= How do I switch off the sounds? =

Under Appearance → Starship Console → Sound, for the whole website or only as default for new visitors.

= Is there a translation? =

All texts are translatable. Translations are managed on translate.wordpress.org, WordPress installs the available ones automatically.

== Changelog ==

= @@VersionNumber@@ =
See changelog.md in the repository: https://github.com/threadi/starship-console/blob/master/changelog.md

== Resources ==

Starship Console, Copyright 2027 Thomas Zwirner
License: GPL-3.0-or-later, https://www.gnu.org/licenses/gpl-3.0.html

Antonio (font), Copyright 2013 The Antonio Project Authors
License: SIL Open Font License 1.1, see assets/fonts/OFL.txt
Source: https://github.com/googlefonts/antonioFont

Easy Settings for WordPress, Copyright Thomas Zwirner
License: GPL-3.0-or-later
Source: https://github.com/threadi/easy-settings-for-wordpress

Easy Dialog for WordPress, Copyright Thomas Zwirner
License: GPL-3.0-or-later
Source: https://github.com/threadi/easy-dialog-for-wordpress

Composer autoloader, Copyright Nils Adermann, Jordi Boggiano
License: MIT, see vendor/composer/LICENSE
Source: https://github.com/composer/composer

screenshot.png shows the theme itself with its own demo texts, Copyright 2027 Thomas Zwirner
License: GPL-3.0-or-later
