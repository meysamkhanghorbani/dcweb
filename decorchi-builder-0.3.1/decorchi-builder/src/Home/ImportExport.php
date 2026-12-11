<?php
namespace Decorchi\Builder\Home;

defined( 'ABSPATH' ) || exit;

/**
 * Safe JSON import and export for homepage templates.
 *
 * Imported files are validated and every section is passed through the
 * registry sanitizer. No HTML, URL asset or callable survives import.
 */
class ImportExport {

	const MAX_BYTES    = 524288;
	const MAX_SECTIONS = 60;

	/**
	 * Parse and sanitize a raw JSON string into a safe config.
	 *
	 * @param string $json Raw JSON.
	 * @return array|\WP_Error
	 */
	public static function parse( $json ) {
		$json = (string) $json;

		if ( '' === trim( $json ) ) {
			return new \WP_Error(
				'dcb_empty',
				__( 'The import file is empty.', 'decorchi-builder' )
			);
		}

		if ( strlen( $json ) > self::MAX_BYTES ) {
			return new \WP_Error(
				'dcb_too_large',
				__( 'The import file is too large.', 'decorchi-builder' )
			);
		}

		$data = json_decode( $json, true );

		if ( ! is_array( $data ) ) {
			return new \WP_Error(
				'dcb_invalid_json',
				__( 'The file is not valid JSON.', 'decorchi-builder' )
			);
		}

		return self::validate_config( $data );
	}

	/**
	 * Validate and sanitize a decoded configuration array.
	 *
	 * @param array $data Decoded data.
	 * @return array|\WP_Error
	 */
	public static function validate_config( array $data ) {
		$schema = isset( $data['schema'] ) ? (string) $data['schema'] : '';

		if ( Registry::SCHEMA !== $schema ) {
			return new \WP_Error(
				'dcb_bad_schema',
				sprintf(
					/* translators: %s: expected schema */
					__( 'Unsupported file. Expected schema %s.', 'decorchi-builder' ),
					Registry::SCHEMA
				)
			);
		}

		$sections = isset( $data['sections'] ) && is_array( $data['sections'] )
			? $data['sections']
			: array();

		if ( ! $sections ) {
			return new \WP_Error(
				'dcb_no_sections',
				__( 'The file contains no sections.', 'decorchi-builder' )
			);
		}

		if ( count( $sections ) > self::MAX_SECTIONS ) {
			$sections = array_slice( $sections, 0, self::MAX_SECTIONS );
		}

		$clean_sections = array();
		$skipped        = array();

		foreach ( $sections as $index => $section ) {
			if ( ! is_array( $section ) ) {
				continue;
			}

			$result = Registry::sanitize_section( $section );

			if ( is_wp_error( $result ) ) {
				$skipped[] = sprintf(
					/* translators: 1: position, 2: reason */
					__( 'Section %1$d skipped: %2$s', 'decorchi-builder' ),
					(int) $index + 1,
					$result->get_error_message()
				);

				continue;
			}

			$clean_sections[] = $result;
		}

		if ( ! $clean_sections ) {
			return new \WP_Error(
				'dcb_all_skipped',
				__( 'No valid sections could be imported.', 'decorchi-builder' ),
				array( 'skipped' => $skipped )
			);
		}

		$config = array(
			'schema'   => Registry::SCHEMA,
			'name'     => isset( $data['name'] )
				? mb_substr( sanitize_text_field( $data['name'] ), 0, 120 )
				: __( 'Imported homepage', 'decorchi-builder' ),
			'sections' => $clean_sections,
			'meta'     => array(
				'imported_at' => time(),
				'imported_by' => get_current_user_id(),
			),
		);

		/**
		 * Filters a validated homepage config after import.
		 *
		 * @param array $config  Clean config.
		 * @param array $data    Original decoded data.
		 * @param array $skipped Skipped section messages.
		 */
		$config = apply_filters(
			'dcb_home_imported_config',
			$config,
			$data,
			$skipped
		);

		return array(
			'config'  => $config,
			'skipped' => $skipped,
		);
	}

	/**
	 * Import a config and store it as a new template.
	 *
	 * @param string $json Raw JSON.
	 * @param string $name Optional override name.
	 * @return array|\WP_Error
	 */
	public static function import_as_template( $json, $name = '' ) {
		$parsed = self::parse( $json );

		if ( is_wp_error( $parsed ) ) {
			return $parsed;
		}

		$config = $parsed['config'];

		if ( '' !== $name ) {
			$config['name'] = mb_substr( sanitize_text_field( $name ), 0, 120 );
		}

		$template_id = Templates::create( $config['name'], $config );

		if ( is_wp_error( $template_id ) ) {
			return $template_id;
		}

		return array(
			'template_id' => $template_id,
			'skipped'     => $parsed['skipped'],
		);
	}

	/**
	 * Export a template as a downloadable JSON string.
	 *
	 * @param int $template_id Template ID.
	 * @return string|\WP_Error
	 */
	public static function export( $template_id ) {
		$config = Templates::config( $template_id );

		if ( ! is_array( $config ) ) {
			return new \WP_Error(
				'dcb_missing',
				__( 'Template not found.', 'decorchi-builder' )
			);
		}

		unset( $config['meta'] );

		$config['schema']     = Registry::SCHEMA;
		$config['exported_at'] = wp_date( 'c' );

		$json = wp_json_encode(
			$config,
			JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
		);

		return false === $json
			? new \WP_Error(
				'dcb_encode',
				__( 'Could not encode the template.', 'decorchi-builder' )
			)
			: $json;
	}
}