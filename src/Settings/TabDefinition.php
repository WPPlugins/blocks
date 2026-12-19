<?php

declare(strict_types=1);

namespace RenzoJohnson\Blocks\Settings;

\defined( 'ABSPATH' ) || exit;

/**
 * @property-read string $slug
 * @property-read string $label
 * @property-read list<SectionDefinition> $sections
 * @property-read Requirement $requirement
 */
final class TabDefinition {
	private string $slug;
	private string $label;
	/** @var list<SectionDefinition> */
	private array $sections;
	private Requirement $requirement;
	private const READABLE_PROPERTIES = array( 'slug', 'label', 'sections', 'requirement' );
	use \RenzoJohnson\Blocks\Compatibility\ReadOnlyProperties;

	/** @param list<SectionDefinition> $sections */
	public function __construct( string $slug, string $label, array $sections, ?Requirement $requirement = null ) {
		$this->slug        = $slug;
		$this->label       = $label;
		$this->sections    = $sections;
		$requirement       = $requirement ?? Requirement::always();
		$this->requirement = $requirement;
	}
}
