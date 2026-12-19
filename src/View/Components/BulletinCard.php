<?php
/**
 * Bulletin component.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\View\Components;

use MKDAIQ\Ai\Bulletin;
use MKDAIQ\Data\AirQuality;
use MKDAIQ\Settings\Settings;
use MKDAIQ\Support\Clock;
use MKDAIQ\View\AbstractComponent;
use MKDAIQ\View\Assets;
use MKDAIQ\View\Field;
use MKDAIQ\View\Presenter;
use MKDAIQ\View\Props;
use MKDAIQ\View\Schema;
use MKDAIQ\View\Templates;

/**
 * A short written summary of the latest hour, optionally written by the
 * site's AI provider.
 */
final class BulletinCard extends AbstractComponent {

	/**
	 * Constructor.
	 *
	 * @param AirQuality $data      Read model.
	 * @param Settings   $settings  Settings.
	 * @param Presenter  $presenter Formatting.
	 * @param Templates  $templates Templates.
	 * @param Assets     $assets    Assets.
	 * @param Bulletin   $bulletin  Bulletin writer.
	 */
	public function __construct(
		AirQuality $data,
		Settings $settings,
		Presenter $presenter,
		Templates $templates,
		Assets $assets,
		private readonly Bulletin $bulletin,
	) {
		parent::__construct( $data, $settings, $presenter, $templates, $assets );
	}

	/**
	 * {@inheritDoc}
	 */
	public function name(): string {
		return 'bulletin';
	}

	/**
	 * {@inheritDoc}
	 */
	public function title(): string {
		return __( 'Air quality: bulletin', 'wp-mkd-air-quality' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function description(): string {
		return __( 'A short written summary of the latest hour, optionally written by your AI connector.', 'wp-mkd-air-quality' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function keywords(): array {
		return array( 'air', 'summary', 'ai', 'bulletin', 'билтен', 'воздух' );
	}

	/**
	 * {@inheritDoc}
	 */
	protected function fields(): Schema {
		return new Schema(
			$this->stationsField( 'all', array( 'station' ) ),
			new Field(
				key: 'heading',
				type: Field::BOOLEAN,
				default: true,
				label: __( 'Show the heading', 'wp-mkd-air-quality' ),
				control: 'toggle',
				group: 'display',
			),
			$this->themeField(),
		);
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param Props $props Validated props.
	 */
	protected function view( Props $props ): array {
		$ids      = $this->data->stations()->resolve( $props->string( 'stations' ) ?: 'all' );
		$all      = count( $ids ) >= count( $this->data->stations()->all() );
		$bulletin = $this->bulletin->get( $all ? array() : $ids );
		$time     = Clock::parse( (string) $bulletin['facts']['time'] );

		return array(
			'heading'     => $props->bool( 'heading' ),
			'title'       => __( 'Air quality now', 'wp-mkd-air-quality' ),
			'paragraphs'  => $bulletin['paragraphs'],
			'ai'          => 'ai' === $bulletin['source'],
			/* translators: %s: date and time of the reading. */
			'when'        => $time ? sprintf( __( 'Updated %s', 'wp-mkd-air-quality' ), $this->presenter->when( $time ) ) : '',
			'attribution' => $this->attribution(),
		);
	}
}
