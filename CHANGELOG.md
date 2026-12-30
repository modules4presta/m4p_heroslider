# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses
[semantic versioning](https://semver.org/).

## [1.4.1] - 2026-12-30

### Security

- The slide title is printed as plain text in the labels of the slider controls.

## [1.4.0] - 2026-12-14

### Changed

- New settings page: module header with state tiles, Content and Behaviour tabs, a slide list with photos, a window
  for editing a slide and a save bar that counts changed fields.
- Slides are reordered by dragging a handle or with the arrow keys on it; showing, hiding and deleting a slide
  apply at once.
- The slide window shows the first frame of the current video.

## [1.3.0] - 2026-12-10

### Added

- A fresh install adds two starting slides with photos shipped with the module, linking to the new products and to
  the first top-level category; a shop that already has slides keeps them.
- A button address can be a path from the shop address, e.g. `/new-products`; the slider adds the current address
  of the shop, so the button keeps working after a move to another domain. The starting slides use such paths.

## [1.2.2] - 2026-11-30

### Changed
- The slider script starts after the page load, when the browser is idle; the first slide comes active from the
  template, and a touch on the slider before that starts the script at once.

## [1.2.1] - 2026-11-27

### Changed
- The slide media box clips its photo and video, so a video starting over the first photo never becomes a larger
  Largest Contentful Paint than the photo itself.

## [1.2.0] - 2026-11-26

### Added
- "Shop view" per slide: both views, the company view (B2B) or the consumer view (B2C), read from m4p_core; it works
  together with "Shown to". Without m4p_core every slide is shown in both views. The preloaded first photo follows the
  same choice.
- Upgrade from 1.1.x adds the `view` column; existing slides stay shown in both views.

## [1.1.0] - 2026-11-26

### Added
- "Shown to" per slide: everyone, visitors not logged in or logged-in customers, e.g. a slide inviting to open an
  account only for visitors. The preloaded first photo follows the same choice.
- Upgrade from 1.0.x adds the `audience` column; existing slides stay shown to everyone.

## [1.0.1] - 2026-11-19

### Changed
- The slider buttons are square with the radius of the optional custom property `--r-sm` (4 px when the theme does not set it).
- The slide steps are as tall as `--control-h-sm` (40 px when the theme does not set it).
- The slide progress bar is as thick as `--bar-h` (6 px when the theme does not set it), with the `--r-xs` radius (2 px).

## [1.0.0] - 2026-11-19

### Added
- Full-width slider on `displayHome` with photo and video slides, a label, title, text and up to two
  buttons per slide, texts per language.
- A video slide moves on when its video ends or after an optional limit in seconds; a photo slide
  after a set time (7 s by default). The progress bar of the current slide fills as it plays.
- Motion stops off-screen, on a hidden tab, with the pause button and with reduced motion; a single
  video slide still gets the pause button. A video loads only when its slide comes up, the next one
  is preloaded; videos and the photos of later slides wait 1.5 s after the page load, so only the
  first photo competes for the Largest Contentful Paint.
- The first frame of a video is captured in the browser when the video is chosen in the back office
  and stored as the slide photo, shown until the video plays; a photo chosen by hand wins.
- Photos stored in two widths and every format of `PS_IMAGE_FORMAT` under `img/m4p_heroslider/`;
  file types checked by content.
- The photo of the first slide is preloaded right after the page title (`displayAfterTitleTag`, phone
  and desktop widths, in the format of the first `<source>`), ahead of fonts and stylesheets.
- Slides per shop in a multistore; English and Polish catalogues.
