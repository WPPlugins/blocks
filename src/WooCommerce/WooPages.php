<?php

declare(strict_types=1);

namespace RenzoJohnson\Blocks\WooCommerce;

\defined( 'ABSPATH' ) || exit;

/** Resolves the WooCommerce pages shared by sitemap and robots guards. */
final class WooPages {

	/**
	 * @param array<int, string> $slugs WooCommerce page slugs.
	 * @return array<int, int>
	 */
	public static function guarded_ids( array $slugs ): array {
		$ids = array();

		foreach ( $slugs as $slug ) {
			// wc_get_page_id() returns -1 when the page is not configured.
			$id = (int) \wc_get_page_id( $slug );

			if ( $id > 0 ) {
				$ids[] = $id;
			}
		}

		/**
		 * Filter the WooCommerce page IDs treated as non-indexable.
		 *
		 * @param array<int, int> $ids Page IDs.
		 */
		$filtered = \apply_filters( 'blocks_woo_guarded_page_ids', $ids );

		if ( ! \is_array( $filtered ) ) {
			return $ids;
		}

		return \array_values( \array_unique( \array_filter( \array_map( '\intval', $filtered ), static fn ( int $id ): bool => $id > 0 ) ) );
	}
}
