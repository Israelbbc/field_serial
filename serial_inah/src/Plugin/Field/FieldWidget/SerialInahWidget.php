<?php

namespace Drupal\serial_inah\Plugin\Field\FieldWidget;

use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\WidgetBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Plugin del widget para el campo serial_inah.
 *
 * @FieldWidget(
 * id = "serial_inah_widget",
 * label = @Translation("Serial INAH (Solo lectura)"),
 * field_types = {
 * "serial_inah"
 * }
 * )
 */
class SerialInahWidget extends WidgetBase {

  /**
   * {@inheritdoc}
   */
  public function formElement(FieldItemListInterface $items, $delta, array $element, array &$form, FormStateInterface $form_state) {
    // 1. Obtener la entidad y configuración
    $entity = $items->getEntity();
    $field_def = $this->fieldDefinition;
    $storage_settings = $field_def->getFieldStorageDefinition()->getSettings();
    $start_value = isset($storage_settings['starting_value']) ? (int) $storage_settings['starting_value'] : 1;
    
    // 2. Determinar el valor a mostrar
    $default_value = NULL;

    if ($entity->isNew()) {
      // SI ES NUEVO: Calculamos la "Predicción" del siguiente número.
      $bundle = $entity->bundle();
      $field_name = $field_def->getName();
      $state_key = 'serial_inah.' . $bundle . '.' . $field_name . '.last_id';
      
      $last_value = \Drupal::state()->get($state_key);
      
      if ($last_value === NULL) {
        $default_value = $start_value;
      } else {
        $default_value = $last_value + 1;
        // Respetar configuración si se aumentó el valor inicial recientemente
        if ($default_value < $start_value) {
          $default_value = $start_value;
        }
      }
    } else {
      // SI ES EDICIÓN: Mostramos el valor que ya tiene guardado.
      $default_value = isset($items[$delta]->value) ? $items[$delta]->value : NULL;
    }

    $element['value'] = [
      '#type' => 'number',
      '#title' => $this->fieldDefinition->getLabel(),
      '#default_value' => $default_value,
      '#description' => $this->t('Este número es automático (Pre-visualización).'),
      '#disabled' => TRUE, // El usuario no puede cambiarlo
      '#attributes' => ['class' => ['serial-inah-field-disabled']],
    ];

    return $element;
  }

  /**
   * {@inheritdoc}
   */
  public function massageFormValues(array $values, array $form, FormStateInterface $form_state) {
    $form_object = $form_state->getFormObject();
    
    if (method_exists($form_object, 'getEntity')) {
      $entity = $form_object->getEntity();

      // TRUCO DE SEGURIDAD MEJORADO:
      // Si la entidad es NUEVA, enviamos un '0' en lugar de NULL.
      // Esto permite que el campo pase la validación de "Required" de Drupal,
      // pero nuestro .module sabrá que '0' significa "Generar nuevo".
      if ($entity->isNew()) {
        foreach ($values as &$value) {
          $value['value'] = 0; 
        }
      }
    }

    // Limpieza estándar (esta parte se queda igual para casos de edición)
    foreach ($values as &$value) {
      if (isset($value['value']) && $value['value'] === '') {
        $value['value'] = NULL;
      }
    }
    
    return $values;
  }
}
