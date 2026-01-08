<?php

namespace Drupal\serial_inah\Plugin\Field\FieldType;

use Drupal\Core\Field\FieldItemBase;
use Drupal\Core\Field\FieldStorageDefinitionInterface;
use Drupal\Core\TypedData\DataDefinition;
use Drupal\Core\Form\FormStateInterface;

/**
 * Define el tipo de campo 'serial_inah'.
 *
 * @FieldType(
 * id = "serial_inah",
 * label = @Translation("Serial INAH (Autoincremento)"),
 * description = @Translation("Genera un número serial incremental automáticamente al guardar."),
 * category = @Translation("INAH"),
 * default_widget = "serial_inah_widget",
 * default_formatter = "serial_inah_formatter"
 * )
 */
class SerialInahItem extends FieldItemBase {

  /**
   * {@inheritdoc}
   * Define la estructura en la base de datos (un entero simple).
   */
  public static function schema(FieldStorageDefinitionInterface $field_definition) {
    return [
      'columns' => [
        'value' => [
          'type' => 'int',
          'unsigned' => TRUE,
          'not null' => FALSE,
        ],
      ],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public static function propertyDefinitions(FieldStorageDefinitionInterface $field_definition) {
    $properties['value'] = DataDefinition::create('integer')
      ->setLabel(t('Valor Serial'));
    return $properties;
  }

  /**
   * {@inheritdoc}
   * Define los valores por defecto para la configuración del almacenamiento.
   */
  public static function defaultStorageSettings() {
    return [
      'starting_value' => 1,
      'backfill' => FALSE,
    ] + parent::defaultStorageSettings();
  }

  /**
   * {@inheritdoc}
   * Crea el formulario de configuración que se ve en la imagen que enviaste.
   */
  public function storageSettingsForm(array &$form, FormStateInterface $form_state, $has_data) {
    $elements = [];

    $elements['starting_value'] = [
      '#type' => 'number',
      '#title' => $this->t('Valor inicial (Starting value)'),
      '#description' => $this->t('El primer número que se asignará'),
      '#default_value' => $this->getSetting('starting_value'),
      '#required' => TRUE,
      '#min' => 1,
    ];

    $elements['backfill'] = [
      '#type' => 'radios',
      '#title' => $this->t('Aplicar a contenido existente'),
      '#description' => $this->t('<strong>No:</strong> El serial solo aplicará a nuevos contenidos.<br><strong>Si:</strong> Se ejecutará un proceso masivo para re-asignar seriales a TODO el contenido existente ordenado por fecha de creación (respetando el Valor Inicial).'),
      '#options' => [
        0 => $this->t('No'),
        1 => $this->t('Si'),
      ],
      '#default_value' => (int) $this->getSetting('backfill'),
    ];

    return $elements + parent::storageSettingsForm($form, $form_state, $has_data);
  }

  /**
   * {@inheritdoc}
   * La lógica mágica justo antes de guardar.
   */
  public function preSave() {
    parent::preSave();

    // Solo actuamos si el campo está vacío (es un nodo nuevo o no tenía serial).
    if ($this->value === NULL) {
      $entity = $this->getEntity();
      $bundle = $entity->bundle();
      $field_name = $this->getFieldDefinition()->getName();

      // 1. Definir la llave única para el State API.
      // Formato: serial_inah.[tipo_contenido].[nombre_campo].last_id
      $state_key = 'serial_inah.' . $bundle . '.' . $field_name . '.last_id';

      // 2. Obtener la configuración del "Valor inicial" del formulario.
      $config_start_value = (int) $this->getSetting('starting_value');

      // 3. Obtener el último valor usado del State global.
      // Si no existe (NULL), significa que es el primer nodo de este tipo.
      $last_used_value = \Drupal::state()->get($state_key);

      $next_value = 0;

      if ($last_used_value === NULL) {
        // CASO 1: Es el primer contenido que se crea.
        // El siguiente valor es el valor inicial configurado.
        $next_value = $config_start_value;
      } else {
        // CASO 2: Ya existen contenidos previos.
        // El siguiente valor es el último usado + 1.
        $next_value = $last_used_value + 1;

        // Seguridad extra: Si por alguna razón reiniciaron la config a un número
        // mayor que el que lleva el contador, saltamos a ese número.
        if ($next_value < $config_start_value) {
           $next_value = $config_start_value;
        }
      }

      // 4. Asignar el valor calculado al campo del nodo actual.
      $this->value = $next_value;

      // 5. Actualizar el State global con el nuevo último número usado.
      \Drupal::state()->set($state_key, $next_value);
    }
  }

}
