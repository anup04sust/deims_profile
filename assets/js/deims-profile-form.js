/**
 * @file
 * DEIMS Profile — user form enhancement JS.
 *
 * Shows a live preview of the selected profile photo before submission.
 */

(function (Drupal, once) {
  'use strict';

  /**
   * @type {Drupal~behavior}
   */
  Drupal.behaviors.deimsProfileForm = {
    attach(context) {
      once(
        'deims-profile-form',
        'input[name="files[user_picture_0]"]',
        context
      ).forEach((input) => {
        input.addEventListener('change', () => {
          const file = input.files && input.files[0];
          if (!file) {
            return;
          }

          // Show an inline preview via an object URL.
          const preview = input
            .closest('.form-item')
            ?.querySelector('.image-preview img');

          if (preview) {
            const objectUrl = URL.createObjectURL(file);
            preview.src = objectUrl;

            // Clean up the object URL once the image has loaded.
            preview.addEventListener('load', () => URL.revokeObjectURL(objectUrl), {
              once: true,
            });
          }
        });
      });
    },
  };

}(Drupal, once));
