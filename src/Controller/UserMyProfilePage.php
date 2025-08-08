<?php

namespace Drupal\account_management\Controller;

use CommerceGuys\Addressing\Country\CountryRepositoryInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Form\FormBuilder;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Controller for members primary menu.
 */
class UserMyProfilePage extends ControllerBase {
  /**
   * The form builder.
   *
   * @var \Drupal\Core\Form\FormBuilder
   */
  protected $formBuilder;

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * The country repository.
   *
   * @var \CommerceGuys\Addressing\Country\CountryRepositoryInterface
   */
  protected $countryRepository;

  /**
   * The constructor.
   *
   * @param \Drupal\Core\Form\FormBuilder $formBuilder
   *   The form builder.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The config factory.
   * @param \CommerceGuys\Addressing\Country\CountryRepositoryInterface $country_repository
   *   The country repository.
   */
  public function __construct(
    FormBuilder $formBuilder,
    ConfigFactoryInterface $config_factory,
    CountryRepositoryInterface $country_repository,
  ) {
    $this->formBuilder = $formBuilder;
    $this->configFactory = $config_factory;
    $this->countryRepository = $country_repository;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('form_builder'),
      $container->get('config.factory'),
      $container->get('address.country_repository')
    );
  }

  /**
   * Fetch & alter User's My Account Menu.
   */
  public function content() {
    $user = $this->entityTypeManager()->getStorage('user')->load($this->currentUser()->id());
    $output['profile_information_details'] = [
      '#type' => 'container',
      '#attributes' => [
        'class' => ['my-profile'],
      ],
    ];
    $output['#attached']['library'][] = 'fujibase/my-profile';
    $output['#attached']['library'][] = 'fujibase/modal-confirmation';
    $output['#attached']['library'][] = 'fujibase/commerce';
    $output['#attached']['library'][] = 'core/drupal.dialog.ajax';
    $output['profile_information_details']['edit_profile_link'] = [
      '#type' => 'markup',
      '#markup' => '<div class="edit-profile"><a href="' . Url::fromRoute('account_management.customer_edit_profile')->toString()
        . '" class="use-ajax button"
        data-dialog-type="modal"
        data-dialog-options=\'{"width":"60%", "maxWidth":"60%", "dialogClass":"update-address-modal update-address-modal--europe"}\'>Edit Profile</a></div>',
    ];
    if (!$user->get('field_first_name')->isEmpty()) {
      $first_name = $user->get('field_first_name')->value;
      $output['profile_information_details']['first_name'] = [
        '#type' => 'markup',
        '#markup' => '<div class="my-profile__first-name"><span>First Name </span><span>' . $first_name . '</span></div>',
        '#prefix' => '<div class="wrapper">',
      ];
    }
    if (!$user->get('field_last_name')->isEmpty()) {
      $last_name = $user->get('field_last_name')->value;
      $output['profile_information_details']['last_name'] = [
        '#type' => 'markup',
        '#markup' => '<div class="my-profile__last-name"><span>Last Name </span><span>' . $last_name . '</span></div>',
        '#suffix' => '</div>',
      ];
    }
    $output['profile_information_details']['communication'] = [
      '#type' => 'markup',
      '#markup' => '<div class="emergency-contact"><div class="h6">Emergency Contact</div><p>In the event of an emergency, the team will contact participants directly</p></div>',
    ];
    $mobile_number = $user->get('field_mobile_number')->value;
    $output['profile_information_details']['field_mobile_number'] = [
      '#type' => 'markup',
      '#markup' => '<div class="my-profile__mobile-number"><span>Mobile number </span><span>' . $mobile_number . '</span></div>',
      '#prefix' => '<div class="wrapper">',
    ];
    $output['profile_information_details']['email'] = [
      '#type' => 'markup',
      '#markup' => '<div class="my-profile__email"><span>Email Address </span><span>' . $user->getEmail() . '</span></div>',
    ];
    if (!$user->get('field_country')->isEmpty()) {
      $country = $user->get('field_country')->value;
      $country_list = $this->countryRepository->getList();
      $country_name = $country_list[$country] ?? $country;
      $output['profile_information_details']['country'] = [
        '#type' => 'markup',
        '#markup' => '<div class="my-profile__country"><span>Country </span><span>' . $country_name . '</span></div>',
        '#suffix' => '</div></div></div>',
      ];
    }
    return $output;
  }

}
