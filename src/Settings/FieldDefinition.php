<?php

declare(strict_types=1);

namespace RenzoJohnson\Blocks\Settings;

\defined( 'ABSPATH' ) || exit;

/**
 * @property-read string $id
 * @property-read string $label
 * @property-read string $description
 * @property-read FieldType $type
 * @property-read non-empty-list<SettingDefinition> $settings
 * @property-read array<string, mixed> $render_args
 * @property-read Requirement $requirement
 * @property-read string $doc_url
 * @property-read string $doc_label
 */
final class FieldDefinition {
	private string $id;
	private string $label;
	private string $description;
	private FieldType $type;
	/** @var non-empty-list<SettingDefinition> */
	private array $settings;
	/** @var array<string, mixed> */
	private array $render_args;
	private Requirement $requirement;
	private string $doc_url;
	private string $doc_label;
	private const READABLE_PROPERTIES = array( 'id', 'label', 'description', 'type', 'settings', 'render_args', 'requirement', 'doc_url', 'doc_label' );
	use \RenzoJohnson\Blocks\Compatibility\ReadOnlyProperties;

	/**
	 * @param non-empty-list<SettingDefinition> $settings
	 * @param array<string, mixed>               $render_args
	 * @throws \InvalidArgumentException When no setting is supplied.
	 */
	public function __construct(
		string $id,
		string $label,
		string $description,
		FieldType $type,
		array $settings,
		array $render_args = array(),
		?Requirement $requirement = null,
		// Descriptions are hard-escaped, so a documentation link is carried as
		// data and rendered as its own anchor rather than as inline markup.
		string $doc_url = '',
		string $doc_label = ''
	) {
		$this->id          = $id;
		$this->label       = $label;
		$this->description = $description;
		$this->type        = $type;
		$this->settings    = $settings;
		$this->render_args = $render_args;
		$requirement       = $requirement ?? Requirement::always();
		$this->requirement = $requirement;
		$this->doc_url     = $doc_url;
		$this->doc_label   = $doc_label;
		if ( array() === $settings ) {
			throw new \InvalidArgumentException( 'A field must own at least one setting.' );
		}
	}

	public function primary(): SettingDefinition {
		return $this->settings[0];
	}
}
