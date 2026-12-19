<?php
/**
 * This file is part of Blocks
 *
 * Copyright (C) 2010-2026, Renzo Johnson (email: renzo.johnson at gmail.com)
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code, or visit:
 * https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 */

defined( 'ABSPATH' ) || exit;

$blocks_selected_id = ! empty( $settings->block_id ) ? $settings->block_id : '';
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- blocks_render_for_builder returns pre-escaped shortcode output.
echo blocks_render_for_builder( $blocks_selected_id );
