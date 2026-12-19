<?php
/**
 * Air quality index levels.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\Domain;

/**
 * The six levels of the European Air Quality Index, which the Macedonian
 * monitoring network uses since July 2025.
 */
enum Level: int {

	case Good          = 1;
	case Fair          = 2;
	case Moderate      = 3;
	case Poor          = 4;
	case VeryPoor      = 5;
	case ExtremelyPoor = 6;

	/**
	 * Maps the index code the portal sends ("01" to "06"; "08" means no data).
	 *
	 * @param string|null $code Portal index code.
	 */
	public static function fromPortalCode( ?string $code ): ?self {
		$value = (int) ltrim( (string) $code, '0' );
		return self::tryFrom( $value );
	}

	/**
	 * Machine name used in CSS classes and JSON.
	 */
	public function slug(): string {
		return match ( $this ) {
			self::Good          => 'good',
			self::Fair          => 'fair',
			self::Moderate      => 'moderate',
			self::Poor          => 'poor',
			self::VeryPoor      => 'very-poor',
			self::ExtremelyPoor => 'extremely-poor',
		};
	}

	/**
	 * Human readable name.
	 */
	public function label(): string {
		return match ( $this ) {
			self::Good          => __( 'Good', 'wp-mkd-air-quality' ),
			self::Fair          => __( 'Fair', 'wp-mkd-air-quality' ),
			self::Moderate      => __( 'Moderate', 'wp-mkd-air-quality' ),
			self::Poor          => __( 'Poor', 'wp-mkd-air-quality' ),
			self::VeryPoor      => __( 'Very poor', 'wp-mkd-air-quality' ),
			self::ExtremelyPoor => __( 'Extremely poor', 'wp-mkd-air-quality' ),
		};
	}

	/**
	 * Official European Air Quality Index colour.
	 */
	public function color(): string {
		return match ( $this ) {
			self::Good          => '#50F0E6',
			self::Fair          => '#50CCAA',
			self::Moderate      => '#F0E641',
			self::Poor          => '#FF5050',
			self::VeryPoor      => '#960032',
			self::ExtremelyPoor => '#7D2181',
		};
	}

	/**
	 * Text colour with enough contrast on top of color().
	 */
	public function textColor(): string {
		return $this->value <= 3 ? '#0B2A33' : '#FFFFFF';
	}

	/**
	 * Health advice for the general population.
	 */
	public function adviceGeneral(): string {
		return match ( $this ) {
			self::Good          => __( 'The air quality is good. Enjoy your usual outdoor activities.', 'wp-mkd-air-quality' ),
			self::Fair, self::Moderate => __( 'Enjoy your usual outdoor activities.', 'wp-mkd-air-quality' ),
			self::Poor, self::VeryPoor => __( 'Consider reducing intense activities outdoors if you experience symptoms such as sore eyes, a cough or a sore throat.', 'wp-mkd-air-quality' ),
			self::ExtremelyPoor => __( 'Reduce physical activities outdoors.', 'wp-mkd-air-quality' ),
		};
	}

	/**
	 * Health advice for sensitive groups (people with respiratory or heart conditions, children, older adults).
	 */
	public function adviceSensitive(): string {
		return match ( $this ) {
			self::Good          => __( 'The air quality is good. Enjoy your usual outdoor activities.', 'wp-mkd-air-quality' ),
			self::Fair          => __( 'Enjoy your usual outdoor activities.', 'wp-mkd-air-quality' ),
			self::Moderate      => __( 'Consider reducing intense outdoor activities if you experience symptoms.', 'wp-mkd-air-quality' ),
			self::Poor          => __( 'Consider reducing physical activities, particularly outdoors, especially if you experience symptoms.', 'wp-mkd-air-quality' ),
			self::VeryPoor      => __( 'Reduce physical activities, particularly outdoors, especially if you experience symptoms.', 'wp-mkd-air-quality' ),
			self::ExtremelyPoor => __( 'Avoid physical activities outdoors.', 'wp-mkd-air-quality' ),
		};
	}

	/**
	 * Data for the frontend and the REST API.
	 *
	 * @return array<string, mixed>
	 */
	public function toArray(): array {
		return array(
			'value'     => $this->value,
			'slug'      => $this->slug(),
			'label'     => $this->label(),
			'color'     => $this->color(),
			'text'      => $this->textColor(),
			'general'   => $this->adviceGeneral(),
			'sensitive' => $this->adviceSensitive(),
		);
	}
}
