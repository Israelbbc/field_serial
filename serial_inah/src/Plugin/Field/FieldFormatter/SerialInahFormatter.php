<?php

namespace Drupal\serial_inah\Plugin\Field\FieldFormatter;

use Drupal\Core\Field\FormatterBase;
use Drupal\Core\Field\FieldItemListInterface;

/**
 * Plugin del formateador para el campo serial_inah.
 *
 * @FieldFormatter(
 * id = "serial_inah_formatter",
 * label = @Translation("Serial Numérico Simple"),
 * field_types = {
 * "serial_inah"
 * }
 * )
 */
class SerialInahFormatter extends FormatterBase {

  /**
   * {@inheritdoc}
   */
  public function viewElements(FieldItemListInterface $items, $langcode) {
    $elements = [];

    foreach ($items as $delta => $item) {
      // Renderizado simple del valor entero.
      $elements[$delta] = [
        '#markup' => $item->value,
      ];
    }

    return $elements;
  }

}
