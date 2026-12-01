<?php

namespace Drupal\watch_finder\Form;

use Drupal\Component\Utility\Html;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Watch Finder
 */
class WatchFinderForm extends FormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'watch_finder_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $storage = \Drupal::entityTypeManager()->getStorage('taxonomy_term');

    $sports = [];
    foreach ($storage->loadTree('sporten') as $term) {
      $sports[$term->tid] = $term->name;
    }

    $platforms = [];
    foreach ($storage->loadTree('compatibiliteit') as $term) {
      $platforms[$term->tid] = $term->name;
    }

    $form['sport'] = [
      '#type' => 'select',
      '#title' => $this->t('Which sport do you do most?'),
      '#options' => $sports,
      '#required' => TRUE,
    ];

    $form['budget'] = [
      '#type' => 'select',
      '#title' => $this->t('What is your budget?'),
      '#options' => [
        300 => $this->t('Up to € 300'),
        500 => $this->t('Up to € 500'),
        800 => $this->t('Up to € 800'),
        2000 => $this->t('No limit'),
      ],
      '#required' => TRUE,
    ];

    $form['platform'] = [
      '#type' => 'radios',
      '#title' => $this->t('Which phone do you use?'),
      '#options' => $platforms,
      '#required' => TRUE,
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Find my watch'),
    ];

    // Resultaten tonen.
    $ids = $form_state->get('results');
    if ($ids !== NULL) {
      $form['results'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['wf-results']],
        '#weight' => 100,
        'title' => [
          '#markup' => '<h2 class="wf-results__title">' . $this->t('Watches that fit you') . '</h2>',
        ],
      ];

      if (empty($ids)) {
        $form['results']['empty'] = [
          '#markup' => '<p class="wf-results__empty">' . $this->t('No watch matches your choices. Try a higher budget or another sport.') . '</p>',
        ];
      }
      else {
        $form['results']['grid'] = [
          '#type' => 'container',
          '#attributes' => ['class' => ['wf-grid']],
        ];

        $products = \Drupal::entityTypeManager()->getStorage('commerce_product')->loadMultiple($ids);
        foreach ($products as $id => $product) {
          $price = $product->getDefaultVariation()->getPrice()->getNumber();

          $card = [
            '#type' => 'container',
            '#attributes' => ['class' => ['wf-card']],
          ];

          // opmaak foto van rstulataat.
          if (!$product->get('field_images')->isEmpty()) {
            $card['image'] = [
              '#theme' => 'image',
              '#uri' => $product->get('field_images')->entity->getFileUri(),
              '#alt' => $product->label(),
              '#attributes' => ['class' => ['wf-card__img']],
            ];
          }

          $card['title'] = [
            '#markup' => '<h3 class="wf-card__title">' . Html::escape($product->label()) . '</h3>',
          ];
          $card['price'] = [
            '#markup' => '<p class="wf-card__price">€ ' . number_format((float) $price, 2, ',', '.') . '</p>',
          ];
          $card['link'] = [
            '#type' => 'link',
            '#title' => $this->t('View watch'),
            '#url' => $product->toUrl(),
            '#attributes' => ['class' => ['btn', 'wf-card__btn']],
          ];

          $form['results']['grid'][$id] = $card;
        }
      }
    }

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $sport = (int) $form_state->getValue('sport');
    $budget = (int) $form_state->getValue('budget');
    $platform = (int) $form_state->getValue('platform');

    // 1. Zoekopdracht opslaan in database api.
    \Drupal::database()->insert('watch_finder_search')
      ->fields([
        'sport' => $sport,
        'budget' => $budget,
        'platform' => $platform,
        'created' => \Drupal::time()->getRequestTime(),
      ])
      ->execute();

    // 2. Passende horloges zoeken via entity query.
    $ids = \Drupal::entityQuery('commerce_product')
      ->accessCheck(TRUE)
      ->condition('type', 'smartwatch')
      ->condition('status', 1)
      ->condition('field_sports', $sport)
      ->condition('field_compatibility', $platform)
      ->condition('variations.entity.price.number', $budget, '<=')
      ->range(0, 3)
      ->execute();

    // 3. Resultaat bewaren en het formulier opnieuw maken.
    $form_state->set('results', $ids);
    $form_state->setRebuild();
  }

}