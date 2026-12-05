<?php
/**
 * ACF "CiviCRM Event Info Field" Class.
 *
 * Provides a "CiviCRM Event Info Field" Custom ACF Field.
 *
 * @package CiviCRM_Event_Organiser
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Custom ACF Field Type - CiviCRM Event Info Field.
 *
 * A class that encapsulates a "CiviCRM Event Info" Custom ACF Field.
 *
 * @since 0.8.8
 */
class CEO_ACF_Custom_CiviCRM_Event_Info_Field extends acf_field {

	/**
	 * Plugin object.
	 *
	 * @since 0.8.8
	 * @access public
	 * @var CiviCRM_Event_Organiser
	 */
	public $plugin;

	/**
	 * CiviCRM Profile Sync compatibility object.
	 *
	 * @since 0.8.8
	 * @access public
	 * @var CEO_Compat_CWPS
	 */
	public $compat;

	/**
	 * CiviCRM Profile Sync plugin object.
	 *
	 * @since 0.8.8
	 * @access public
	 * @var CiviCRM_WP_Profile_Sync
	 */
	public $cwps;

	/**
	 * Field Type name.
	 *
	 * Single word, no spaces. Underscores allowed.
	 *
	 * @since 0.8.8
	 * @access public
	 * @var string
	 */
	public $name = 'ceo_civicrm_event_info';

	/**
	 * Controls Field Type visibilty in REST requests.
	 *
	 * @since 0.8.8
	 * @var bool
	 */
	public $show_in_rest = true;

	/**
	 * Field Type label.
	 *
	 * This must be populated in the class constructor because it is translatable.
	 *
	 * Multiple words, can include spaces, visible when selecting a Field Type.
	 *
	 * @since 0.8.8
	 * @access public
	 * @var string
	 */
	public $label = '';

	/**
	 * Field Type category.
	 *
	 * Choose between the following categories:
	 *
	 * basic | content | choice | relational | jquery | layout | CUSTOM GROUP NAME
	 *
	 * @since 0.8.8
	 * @access public
	 * @var string
	 */
	public $category = 'CiviCRM';

	/**
	 * Field Type defaults.
	 *
	 * Array of default settings which are merged into the Field object.
	 * These are used later in settings.
	 *
	 * @since 0.8.8
	 * @access public
	 * @var array
	 */
	public $defaults = [];

	/**
	 * Field Type settings.
	 *
	 * Contains "version", "url" and "path" as references for use with assets.
	 *
	 * @since 0.8.8
	 * @access public
	 * @var array
	 */
	public $settings = [
		'version' => CIVICRM_WP_EVENT_ORGANISER_VERSION,
		'url'     => CIVICRM_WP_EVENT_ORGANISER_URL,
		'path'    => CIVICRM_WP_EVENT_ORGANISER_PATH,
	];

	/**
	 * Field Type translations.
	 *
	 * This must be populated in the class constructor because it is translatable.
	 *
	 * Array of strings that are used in JavaScript. This allows JS strings
	 * to be translated in PHP and loaded via:
	 *
	 * var message = acf._e( 'civicrm_contact', 'error' );
	 *
	 * @since 0.8.8
	 * @access public
	 * @var array
	 */
	public $l10n = [];

	/**
	 * Event "Cancelled" Field name.
	 *
	 * @since 0.8.8
	 * @access public
	 * @var string
	 */
	public $name_cancelled = 'field_event_cancelled';

	/**
	 * Class constructor.
	 *
	 * @since 0.8.8
	 */
	public function __construct() {

		// Store references.
		$this->plugin = civicrm_eo();
		$this->compat = $this->plugin->compat->cwps;
		$this->cwps   = $this->compat->cwps;

		// Define label.
		$this->label = __( 'CiviCRM Event: Event Info (Read Only)', 'civicrm-event-organiser' );

		// Define category.
		if ( function_exists( 'acfe' ) ) {
			$this->category = __( 'CiviCRM Event Organiser Sync only', 'civicrm-event-organiser' );
		} else {
			$this->category = __( 'CiviCRM Event Organiser Sync', 'civicrm-event-organiser' );
		}

		// Call parent.
		parent::__construct();

		// Trigger CiviCRM Profile Sync to add the "CiviCRM Field" setting.
		add_action( "acf/render_field_settings/type={$this->name}", [ $this->cwps->acf->acf->field, 'field_setting_add' ], 1 );

		// Listen for queries from our Entity classes.
		add_filter( 'cwps/acf/query_settings/custom_fields_filter', [ $this, 'field_settings_filter' ], 10, 3 );

		// Filter the "CiviCRM Field" setting before rendering.
		add_filter( 'cwps/acf/field/generic_field_setting', [ $this, 'field_settings_customise' ], 10, 3 );

	}

	/**
	 * Filters the generic Setting Field.
	 *
	 * @since 0.8.8
	 *
	 * @param array $setting_field The generic Setting Field array.
	 * @param array $field The ACF Field data array.
	 * @param array $field_group The ACF Field Group data array.
	 * @return array $setting_field The modified Setting Field array.
	 */
	public function field_settings_customise( $setting_field, $field, $field_group ) {

		// Bail early if not our Field Type.
		if ( $this->name !== $field['type'] ) {
			return $setting_field;
		}

		// We only want the value locally.
		$setting_field['key']  = $this->name_cancelled;
		$setting_field['name'] = $this->name_cancelled;

		// Modify visible text.
		$setting_field['label']        = __( 'CiviCRM Event Cancelled Field', 'civicrm-event-organiser' );
		$setting_field['instructions'] = __( 'Choose the "Yes/No" Custom Field on the CiviCRM Event that determines the "Cancelled" status.', 'civicrm-event-organiser' );

		// --<
		return $setting_field;

	}

	/**
	 * Filters the Custom Fields for the Setting of a "CiviCRM Yes/No" Field.
	 *
	 * @since 0.8.8
	 *
	 * @param array $filtered_fields The existing array of filtered Custom Fields.
	 * @param array $custom_fields The array of Custom Fields.
	 * @param array $field The ACF Field data array.
	 * @return array $filtered_fields The modified array of filtered Custom Fields.
	 */
	public function field_settings_filter( $filtered_fields, $custom_fields, $field ) {

		// Bail early if not our Field Type.
		if ( $this->name !== $field['type'] ) {
			return $filtered_fields;
		}

		// Filter Fields to include only "Yes/No" types.
		$yes_no_types = [ 'Radio', 'Toggle' ];

		// Filter Fields to include only those which are compatible.
		foreach ( $custom_fields as $custom_group_name => $custom_group ) {
			foreach ( $custom_group as $custom_field ) {
				if ( ! empty( $custom_field['data_type'] ) && 'Boolean' === $custom_field['data_type'] ) {
					if ( ! empty( $custom_field['html_type'] ) && in_array( $custom_field['html_type'], $yes_no_types, true ) ) {
						$filtered_fields[ $custom_group_name ][] = $custom_field;
					}
				}
			}
		}

		// --<
		return $filtered_fields;

	}

	/**
	 * Creates the HTML interface for this Field Type.
	 *
	 * @since 0.8.8
	 *
	 * @param array $field The Field being rendered.
	 */
	public function render_field( $field ) {

		// Show as paragraph in edit mode.
		echo '<p>' . wp_kses_post( nl2br( $field['value'] ) ) . '</p>';

		/*
		// Forces ACF to create the 'field_name' and '_field_name' rows in wp_postmeta upon saving.
		echo '<input type="hidden" name="' . esc_attr( $field['name'] ) . '" value="" />';
		*/

	}

	/**
	 * This filter is applied to the $value after it is loaded from the database.
	 *
	 * @since 0.8.8
	 *
	 * @param mixed      $value The value found in the database.
	 * @param int|string $post_id The ACF "Post ID" from which the value was loaded.
	 * @param array      $field The Field array holding all the Field options.
	 * @return mixed $value The modified value.
	 */
	public function load_value( $value, $post_id, $field ) {

		// Load the text value for this Field.
		$value = $this->load_value_text( $value, $post_id, $field );

		// --<
		return $value;

	}

	/**
	 * This filter is applied to the $value before it is saved in the database.
	 *
	 * @since 0.8.8
	 *
	 * @param mixed $value The value found in the database.
	 * @param int   $post_id The Post ID from which the value was loaded.
	 * @param array $field The Field array holding all the Field options.
	 * @return mixed $value The modified value.
	 */
	public function update_value( $value, $post_id, $field ) {

		// --<
		return $value;

	}

	/**
	 * Loads the text value for this Field.
	 *
	 * @since 0.8.8
	 *
	 * @param mixed $value The value found in the database.
	 * @param int   $post_id The Post ID from which the value was loaded.
	 * @param array $field The Field array holding all the Field options.
	 * @return mixed $value The modified value.
	 */
	private function load_value_text( $value, $post_id, $field ) {

		// Check that we have a Cancelled Field reference.
		if ( empty( $field[ $this->name_cancelled ] ) ) {
			return $value;
		}

		// Get the ID of the "Concelled" CiviCRM Custom Field.
		$custom_field_prefix = $this->cwps->acf->civicrm->custom_field_prefix();
		$cancelled_field_id = (int) str_replace( $custom_field_prefix, '', $field[ $this->name_cancelled ] );

		// Build args to retrieve Custom Field values from the Event.
		$custom_field_ids = [
			$cancelled_field_id,
		];

		// Get CiviCRM Event IDs.
		$civi_event_ids = $this->plugin->mapping->get_civi_event_ids_by_eo_event_id( $post_id );
		if ( empty( $civi_event_ids ) ) {
			return $value;
		}

		// Is the correspondence one-to-one?
		$multiple = 1 < count( $civi_event_ids ) ? true : false;
		if ( $multiple ) {

			// Get the full data for all CiviCRM Events.
			$civi_events = $this->plugin->civi->event->get_events_by_ids( $civi_event_ids );

			// init collection array.
			$collection = [];

			foreach ( $civi_events as $civi_event ) {

				// Retrieve Custom Field values from the Event.
				$values = $this->cwps->acf->civicrm->custom_field->values_get_by_event_id( $civi_event['id'], $custom_field_ids );

				// Get DateTime object.
				$start = new DateTime( $civi_event['start_date'], eo_get_blog_timezone() );

				// Construct date and time format.
				$format = get_option( 'date_format' );
				if ( ! eo_is_all_day( $post_id ) ) {
					$format .= ' ' . get_option( 'time_format' );
				}

				// Get datetime string.
				$datetime_string = eo_format_datetime( $start, $format );

				// Build default text.
				$text = sprintf(
					/* translators: %s: The datetime string for the Event. */
					esc_html__( '%s Open', 'civicrm-event-organiser' ),
					$datetime_string
				);

				// Maybe override if cancelled.
				$cancelled_value = $values[ $cancelled_field_id ] ?? 0;
				if ( ! empty( $cancelled_value ) ) {
					$text = sprintf(
						/* translators: %s: The datetime string for the Event. */
						esc_html__( '%s Cancelled', 'civicrm-event-organiser' ),
						$datetime_string
					);
				}

				// Add to collection array.
				$collection[] = $text;

			}

			// Lastly, format as unordered list.
			$value = '';
			if ( ! empty( $collection ) ) {
				$value .= '<ul><li>';
				$value .= implode( '</li><li>', $collection );
				$value .= '</li></ul>';
			}

		} else {

			// Retrieve Custom Field values from the Event.
			$event_id = array_pop( $civi_event_ids );
			$values   = $this->cwps->acf->civicrm->custom_field->values_get_by_event_id( $event_id, $custom_field_ids );

			// Build text.
			$value = __( 'Open', 'civicrm-event-organiser' );
			$cancelled_value = $values[ $cancelled_field_id ] ?? 0;
			if ( ! empty( $cancelled_value ) ) {
				$value = __( 'Cancelled', 'civicrm-event-organiser' );
			}

		}

		// --<
		return $value;

	}

}
