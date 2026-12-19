<?php

declare(strict_types=1);

namespace RenzoJohnson\Blocks\Settings;

\defined( 'ABSPATH' ) || exit;

/**
 * @property-read string $id
 * @property-read string $label
 * @property-read list<string> $description_paragraphs
 * @property-read list<FieldDefinition> $fields
 * @property-read bool $honeypot_description
 */
final class SectionDefinition {
	private string $id;
	private string $label;
	/** @var list<string> */
	private array $description_paragraphs;
	/** @var list<FieldDefinition> */
	private array $fields;
	private bool $honeypot_description;
	private const READABLE_PROPERTIES = array( 'id', 'label', 'description_paragraphs', 'fields', 'honeypot_description' );
	use \RenzoJohnson\Blocks\Compatibility\ReadOnlyProperties;

	/**
	 * @param list<string>          $description_paragraphs
	 * @param list<FieldDefinition> $fields
	 */
	public function __construct( string $id, string $label, array $description_paragraphs, array $fields, bool $honeypot_description = false ) {
		$this->id                     = $id;
		$this->label                  = $label;
		$this->description_paragraphs = $description_paragraphs;
		$this->fields                 = $fields;
		$this->honeypot_description   = $honeypot_description;
	}
}
