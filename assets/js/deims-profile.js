/**
 * @file
 * DEIMS Profile — progressive enhancement JS.
 */

(function (Drupal, once) {
  'use strict';

  /**
   * Attaches DEIMS profile photo behaviour.
   *
   * Reads the resolved photo URL from the `data-deims-profile-photo` attribute
   * set by ProfileHooks::ensureProfilePhotoPlaceholder() and can be used for
   * client-side enhancement (e.g. lazy loading, lightbox, etc.).
   *
   * @type {Drupal~behavior}
   */
  Drupal.behaviors.deimsProfile = {
    attach(context) {
      once('deims-profile', '[data-deims-profile-photo]', context).forEach(
        (element) => {
          const photoUrl = element.dataset.deimsProfilePhoto;
          if (!photoUrl) {
            return;
          }
          // Future: attach a lightbox or avatar editor trigger here.
          element.setAttribute('data-deims-profile-photo-loaded', 'true');
        }
      );
    },
  };

}(Drupal, once));
