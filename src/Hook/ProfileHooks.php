<?php

/**
 * @file
 * Hook implementations for the DEIMS Profile module.
 */

declare(strict_types=1);

namespace Drupal\deims_profile\Hook;

use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\File\FileUrlGeneratorInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\user\UserInterface;

/**
 * Hook implementations for the DEIMS Profile module.
 *
 * Provides hooks for altering profile data and injecting default
 * user profile photos when none has been set.
 */
class ProfileHooks {

  use StringTranslationTrait;

  /**
   * Constructs a ProfileHooks instance.
   *
   * @param \Drupal\Core\Session\AccountProxyInterface $currentUser
   *   The current user.
   * @param \Drupal\Core\File\FileUrlGeneratorInterface $fileUrlGenerator
   *   The file URL generator service.
   * @param \Drupal\Core\Extension\ModuleHandlerInterface $moduleHandler
   *   The module handler service.
   */
  public function __construct(
    protected readonly AccountProxyInterface $currentUser,
    protected readonly FileUrlGeneratorInterface $fileUrlGenerator,
    protected readonly ModuleHandlerInterface $moduleHandler,
  ) {}

  /**
   * Implements hook_user_format_name_alter().
   *
   * Alters the formatted display name for a user account.
   *
   * @param string $name
   *   The formatted user name string to alter.
   * @param \Drupal\Core\Session\AccountInterface $account
   *   The user account object.
   */
  #[Hook('user_format_name_alter')]
  public function userFormatNameAlter(string &$name, $account): void {
    // Allow other modules or themes to further alter the display name.
    // DEIMS profile can prefix with a role indicator if desired.
    if ($account instanceof UserInterface && $account->hasRole('deims_researcher')) {
      // Optionally append a role badge – kept subtle for UI cleanliness.
      // Uncomment if role labeling is required by the project:
      // $name = $name . ' [Researcher]';
    }
  }

  /**
   * Implements hook_user_view().
   *
   * Alters the user profile view render array to inject a default profile
   * photo when the user has not uploaded one.
   *
   * @param array $build
   *   The render array being built for this user entity display.
   * @param \Drupal\Core\Entity\EntityInterface $entity
   *   The user entity being rendered.
   * @param \Drupal\Core\Entity\Display\EntityViewDisplayInterface $display
   *   The entity view display holding the display options.
   * @param string $view_mode
   *   The view mode the entity is rendered in.
   */
  #[Hook('user_view')]
  public function userView(array &$build, $entity, $display, string $view_mode): void {
    if (!$entity instanceof UserInterface) {
      return;
    }

    $this->injectDefaultProfilePhoto($build, $entity, $view_mode);
  }

  /**
   * Implements hook_ENTITY_TYPE_view_alter() for user entities.
   *
   * Fine-grained alter hook to modify the fully built render array for
   * a user profile, including ensuring the default profile photo is present
   * and profile data fields are properly structured.
   *
   * @param array $build
   *   The render array to alter.
   * @param \Drupal\Core\Entity\EntityInterface $entity
   *   The user entity.
   * @param \Drupal\Core\Entity\Display\EntityViewDisplayInterface $display
   *   The entity view display.
   */
  #[Hook('user_view_alter')]
  public function userViewAlter(array &$build, $entity, $display): void {
    if (!$entity instanceof UserInterface) {
      return;
    }

    // Ensure the default photo placeholder is attached if no picture exists.
    $this->ensureProfilePhotoPlaceholder($build, $entity);

    // Attach the module's profile CSS/JS library.
    $build['#attached']['library'][] = 'deims_profile/profile';
  }

  /**
   * Implements hook_form_alter().
   *
   * Alters the user profile edit form to add DEIMS-specific elements,
   * such as helper text for the profile photo field.
   *
   * @param array $form
   *   The form array.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state.
   * @param string $form_id
   *   The form ID.
   */
  #[Hook('form_alter')]
  public function formAlter(array &$form, $form_state, string $form_id): void {
    if (!in_array($form_id, ['user_form', 'user_register_form'], TRUE)) {
      return;
    }

    // Add contextual guidance under the user picture field.
    if (isset($form['user_picture'])) {
      $form['user_picture']['#description'] = $this->t(
        'Upload a profile photo. If left empty, a default DEIMS avatar will be shown on your public profile. Supported formats: PNG, JPG, GIF. Maximum size: 2 MB.'
      );

      // Attach the profile form helper library.
      $form['#attached']['library'][] = 'deims_profile/profile_form';
    }
  }

  /**
   * Implements hook_theme().
   *
   * Registers custom theme hooks used by the DEIMS Profile module.
   *
   * @return array
   *   An array of theme hook definitions.
   */
  #[Hook('theme')]
  public function theme(): array {
    return [
      'deims_profile_photo' => [
        'variables' => [
          'uri'         => NULL,
          'alt'         => '',
          'is_default'  => FALSE,
          'account'     => NULL,
        ],
        'template' => 'deims-profile-photo',
      ],
    ];
  }

  /**
   * Implements hook_preprocess_user().
   *
   * Preprocesses the user template to expose profile data variables.
   *
   * @param array $variables
   *   The variables array for the user template.
   */
  #[Hook('preprocess_user')]
  public function preprocessUser(array &$variables): void {
    /** @var \Drupal\user\UserInterface|null $account */
    $account = $variables['user'] ?? NULL;
    if (!$account instanceof UserInterface) {
      return;
    }

    // Expose a convenience flag and the resolved photo URL to templates.
    $variables['deims_profile_has_photo'] = $this->userHasProfilePhoto($account);
    $variables['deims_profile_photo_url'] = $this->resolveProfilePhotoUrl($account);
    $variables['deims_profile_is_default_photo'] = !$this->userHasProfilePhoto($account);
  }

  // ---------------------------------------------------------------------------
  // Private helpers
  // ---------------------------------------------------------------------------

  /**
   * Checks whether a user has uploaded a profile photo.
   *
   * @param \Drupal\user\UserInterface $account
   *   The user account.
   *
   * @return bool
   *   TRUE if the user has a profile picture set, FALSE otherwise.
   */
  private function userHasProfilePhoto(UserInterface $account): bool {
    if (!$account->hasField('user_picture')) {
      return FALSE;
    }

    return !$account->get('user_picture')->isEmpty();
  }

  /**
   * Returns the absolute URL for the user's profile photo.
   *
   * Falls back to the default DEIMS avatar when no picture is set.
   *
   * @param \Drupal\user\UserInterface $account
   *   The user account.
   *
   * @return string
   *   An absolute URL string for the resolved profile photo.
   */
  private function resolveProfilePhotoUrl(UserInterface $account): string {
    if ($this->userHasProfilePhoto($account)) {
      /** @var \Drupal\file\FileInterface $file */
      $file = $account->get('user_picture')->entity;
      if ($file) {
        return $this->fileUrlGenerator->generateAbsoluteString($file->getFileUri());
      }
    }

    // Return the path to the default avatar bundled with this module.
    $module_path = \Drupal::service('extension.list.module')
      ->getPath('deims_profile');

    return $this->fileUrlGenerator->generateAbsoluteString(
      $module_path . '/assets/images/default-avatar.png'
    );
  }

  /**
   * Injects a default profile photo render element when none is present.
   *
   * @param array $build
   *   The render array to alter (passed by reference).
   * @param \Drupal\user\UserInterface $entity
   *   The user entity being rendered.
   * @param string $view_mode
   *   The current view mode.
   */
  private function injectDefaultProfilePhoto(
    array &$build,
    UserInterface $entity,
    string $view_mode,
  ): void {
    // Only inject on relevant view modes.
    if (!in_array($view_mode, ['full', 'compact', 'default'], TRUE)) {
      return;
    }

    if ($this->userHasProfilePhoto($entity)) {
      return;
    }

    // Render a default avatar via our custom theme hook.
    $build['deims_default_profile_photo'] = [
      '#theme'      => 'deims_profile_photo',
      '#uri'        => $this->resolveProfilePhotoUrl($entity),
      '#alt'        => $this->t('Default profile photo for @name', ['@name' => $entity->getDisplayName()]),
      '#is_default' => TRUE,
      '#account'    => $entity,
      '#weight'     => -10,
    ];
  }

  /**
   * Ensures a photo placeholder div is present in the render array.
   *
   * Adds a lightweight CSS class wrapper so themes can style the missing-photo
   * state without coupling to the theme hook.
   *
   * @param array $build
   *   The render array to alter (passed by reference).
   * @param \Drupal\user\UserInterface $entity
   *   The user entity.
   */
  private function ensureProfilePhotoPlaceholder(
    array &$build,
    UserInterface $entity,
  ): void {
    $hasPhoto = $this->userHasProfilePhoto($entity);

    // Add a BEM modifier class to the top-level wrapper.
    $build['#attributes']['class'][] = $hasPhoto
      ? 'deims-profile--has-photo'
      : 'deims-profile--no-photo';

    // Expose the resolved URL as a data attribute for JS progressive enhancement.
    $build['#attributes']['data-deims-profile-photo'] = $this->resolveProfilePhotoUrl($entity);
  }

}
