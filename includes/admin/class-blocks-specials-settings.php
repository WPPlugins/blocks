<?php

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

final class Blocks_Specials_Settings {

	private const PAGE_SLUG = 'blocks-specials';

	public function register_hooks(): void {
		add_action( 'admin_menu', [ $this, 'add_settings_page' ], 22 );
		add_action( 'admin_post_blocks_save_specials', [ $this, 'handle_save' ] );
	}

	public function add_settings_page(): void {
		add_submenu_page(
			'block',
			__( 'Specials', 'blocks' ),
			__( 'Specials', 'blocks' ),
			'manage_options',
			self::PAGE_SLUG,
			[ $this, 'render_page' ]
		);
	}

	public function render_page(): void {
		$rules         = Blocks_Specials::get_rules();
		$current       = Blocks_Specials::get_current_discount( 0 );
		$current_label = Blocks_Specials::get_current_label();
		$day_names     = [
			0 => __( 'Sunday', 'blocks' ),
			1 => __( 'Monday', 'blocks' ),
			2 => __( 'Tuesday', 'blocks' ),
			3 => __( 'Wednesday', 'blocks' ),
			4 => __( 'Thursday', 'blocks' ),
			5 => __( 'Friday', 'blocks' ),
			6 => __( 'Saturday', 'blocks' ),
		];
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Specials - Dynamic Pricing', 'blocks' ); ?></h1>

			<?php if ( isset( $_GET['saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success is-dismissible">
					<p><?php esc_html_e( 'Specials saved.', 'blocks' ); ?></p>
				</div>
			<?php endif; ?>

			<div class="blocks-specials-status">
				<strong><?php esc_html_e( 'Active Now:', 'blocks' ); ?></strong>
				<?php if ( $current > 0 ) : ?>
					<span class="blocks-specials-active">
						<?php echo esc_html( $current . '% off' ); ?>
						<?php if ( $current_label ) : ?>
							(<?php echo esc_html( $current_label ); ?>)
						<?php endif; ?>
					</span>
				<?php else : ?>
					<span class="blocks-specials-inactive"><?php esc_html_e( 'Full price', 'blocks' ); ?></span>
				<?php endif; ?>
			</div>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'blocks_save_specials', 'blocks_specials_nonce' ); ?>
				<input type="hidden" name="action" value="blocks_save_specials">

				<!-- Section 1: Recurring Weekly Rules -->
				<h2><?php esc_html_e( 'Weekly Rules', 'blocks' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Set discount percentages for specific days of the week. These repeat every week.', 'blocks' ); ?></p>

				<table class="widefat blocks-specials-table" id="recurring-rules">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Days', 'blocks' ); ?></th>
							<th><?php esc_html_e( 'Discount %', 'blocks' ); ?></th>
							<th><?php esc_html_e( 'Label', 'blocks' ); ?></th>
							<th></th>
						</tr>
					</thead>
					<tbody>
						<?php
						$recurring = $rules['recurring'] ?? [];
						if ( empty( $recurring ) ) {
							$recurring = [
								[
									'days'     => [],
									'discount' => 0,
									'label'    => '',
								],
							];
						}
						foreach ( $recurring as $i => $rule ) :
							?>
						<tr>
							<td>
								<fieldset class="blocks-specials-days">
									<legend class="screen-reader-text"><?php esc_html_e( 'Days of the week', 'blocks' ); ?></legend>
									<?php foreach ( $day_names as $num => $name ) : ?>
										<label>
											<input type="checkbox"
												name="recurring[<?php echo (int) $i; ?>][days][]"
												value="<?php echo (int) $num; ?>"
												<?php checked( in_array( $num, array_map( 'intval', (array) ( $rule['days'] ?? [] ) ), true ) ); ?>>
											<?php echo esc_html( substr( $name, 0, 3 ) ); ?>
										</label>
									<?php endforeach; ?>
								</fieldset>
							</td>
							<td>
								<input type="number" name="recurring[<?php echo (int) $i; ?>][discount]"
									value="<?php echo (int) ( $rule['discount'] ?? 0 ); ?>"
									min="0" max="90" step="1" style="width: 70px;">
							</td>
							<td>
								<input type="text" name="recurring[<?php echo (int) $i; ?>][label]"
									value="<?php echo esc_attr( $rule['label'] ?? '' ); ?>"
									placeholder="e.g., Midweek Full Price" style="width: 200px;">
							</td>
							<td>
								<button type="button" class="button blocks-remove-row" aria-label="<?php esc_attr_e( 'Remove rule', 'blocks' ); ?>">&times;</button>
							</td>
						</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<button type="button" class="button" id="add-recurring"><?php esc_html_e( '+ Add Rule', 'blocks' ); ?></button>

				<!-- Section 2: Time-of-Day Modifiers -->
				<h2><?php esc_html_e( 'Time-of-Day Modifiers', 'blocks' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Extra discount added during specific hours (additive to weekly rules). Server timezone.', 'blocks' ); ?></p>

				<table class="widefat blocks-specials-table" id="time-rules">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Start Hour', 'blocks' ); ?></th>
							<th><?php esc_html_e( 'End Hour', 'blocks' ); ?></th>
							<th><?php esc_html_e( 'Extra %', 'blocks' ); ?></th>
							<th><?php esc_html_e( 'Label', 'blocks' ); ?></th>
							<th></th>
						</tr>
					</thead>
					<tbody>
						<?php
						$time_rules = $rules['time_rules'] ?? [];
						if ( empty( $time_rules ) ) {
							$time_rules = [
								[
									'start_hour'     => 18,
									'end_hour'       => 0,
									'extra_discount' => 0,
									'label'          => '',
								],
							];
						}
						foreach ( $time_rules as $i => $tr ) :
							?>
						<tr>
							<td>
								<select name="time_rules[<?php echo (int) $i; ?>][start_hour]">
									<?php for ( $h = 0; $h < 24; $h++ ) : ?>
										<option value="<?php echo (int) $h; ?>" <?php selected( (int) ( $tr['start_hour'] ?? 0 ), $h ); ?>>
											<?php echo esc_html( sprintf( '%02d:00', $h ) ); ?>
										</option>
									<?php endfor; ?>
								</select>
							</td>
							<td>
								<select name="time_rules[<?php echo (int) $i; ?>][end_hour]">
									<?php for ( $h = 0; $h < 24; $h++ ) : ?>
										<option value="<?php echo (int) $h; ?>" <?php selected( (int) ( $tr['end_hour'] ?? 0 ), $h ); ?>>
											<?php echo esc_html( sprintf( '%02d:00', $h ) ); ?>
										</option>
									<?php endfor; ?>
								</select>
							</td>
							<td>
								<input type="number" name="time_rules[<?php echo (int) $i; ?>][extra_discount]"
									value="<?php echo (int) ( $tr['extra_discount'] ?? 0 ); ?>"
									min="0" max="20" step="1" style="width: 70px;">
							</td>
							<td>
								<input type="text" name="time_rules[<?php echo (int) $i; ?>][label]"
									value="<?php echo esc_attr( $tr['label'] ?? '' ); ?>"
									placeholder="e.g., Night Owl Bonus" style="width: 200px;">
							</td>
							<td>
								<button type="button" class="button blocks-remove-row" aria-label="<?php esc_attr_e( 'Remove rule', 'blocks' ); ?>">&times;</button>
							</td>
						</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<button type="button" class="button" id="add-time-rule"><?php esc_html_e( '+ Add Time Rule', 'blocks' ); ?></button>

				<!-- Section 3: Date Overrides -->
				<h2><?php esc_html_e( 'Date Overrides (Holidays & Events)', 'blocks' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Override weekly rules for specific dates. These take highest priority.', 'blocks' ); ?></p>

				<table class="widefat blocks-specials-table" id="override-rules">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Date', 'blocks' ); ?></th>
							<th><?php esc_html_e( 'Discount %', 'blocks' ); ?></th>
							<th><?php esc_html_e( 'Label', 'blocks' ); ?></th>
							<th></th>
						</tr>
					</thead>
					<tbody>
						<?php
						$overrides = $rules['overrides'] ?? [];
						if ( empty( $overrides ) ) {
							$overrides = [
								[
									'date'     => '',
									'discount' => 0,
									'label'    => '',
								],
							];
						}
						foreach ( $overrides as $i => $ov ) :
							?>
						<tr>
							<td>
								<input type="date" name="overrides[<?php echo (int) $i; ?>][date]"
									value="<?php echo esc_attr( $ov['date'] ?? '' ); ?>">
							</td>
							<td>
								<input type="number" name="overrides[<?php echo (int) $i; ?>][discount]"
									value="<?php echo (int) ( $ov['discount'] ?? 0 ); ?>"
									min="0" max="90" step="1" style="width: 70px;">
							</td>
							<td>
								<input type="text" name="overrides[<?php echo (int) $i; ?>][label]"
									value="<?php echo esc_attr( $ov['label'] ?? '' ); ?>"
									placeholder="e.g., Black Friday" style="width: 200px;">
							</td>
							<td>
								<button type="button" class="button blocks-remove-row" aria-label="<?php esc_attr_e( 'Remove rule', 'blocks' ); ?>">&times;</button>
							</td>
						</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<button type="button" class="button" id="add-override"><?php esc_html_e( '+ Add Date Override', 'blocks' ); ?></button>

				<!-- Section 4: License Campaigns -->
				<h2><?php esc_html_e( 'License Campaigns', 'blocks' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Coupon discounts for ChimpMatic license-banner links (promo=winback / promo=renew). Published to api.chimpmatic.com/promo and used by the store to mint the coupon - one number, both places. Set to 0 to disable a campaign.', 'blocks' ); ?></p>

				<?php $campaigns = Blocks_Specials::get_campaign_discounts(); ?>
				<table class="widefat blocks-specials-table" id="campaign-rules">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Campaign', 'blocks' ); ?></th>
							<th><?php esc_html_e( 'Discount %', 'blocks' ); ?></th>
							<th><?php esc_html_e( 'Shown to', 'blocks' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<tr>
							<td><strong><?php esc_html_e( 'Welcome back', 'blocks' ); ?></strong></td>
							<td>
								<input type="number" name="campaigns[winback]"
									value="<?php echo (int) $campaigns['winback']; ?>"
									min="0" max="90" step="1" style="width: 70px;">
							</td>
							<td><?php esc_html_e( 'Customers whose license has ended (the banner greets them back)', 'blocks' ); ?></td>
						</tr>
						<tr>
							<td><strong><?php esc_html_e( 'Early renewal', 'blocks' ); ?></strong></td>
							<td>
								<input type="number" name="campaigns[renew]"
									value="<?php echo (int) $campaigns['renew']; ?>"
									min="0" max="90" step="1" style="width: 70px;">
							</td>
							<td><?php esc_html_e( 'Customers renewing before their license ends', 'blocks' ); ?></td>
						</tr>
					</tbody>
				</table>

				<p class="submit">
					<?php submit_button( __( 'Save Specials', 'blocks' ), 'primary', 'submit', false ); ?>
				</p>
			</form>
		</div>
		<?php
	}

	public function handle_save(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'blocks' ) );
		}

		check_admin_referer( 'blocks_save_specials', 'blocks_specials_nonce' );

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized in save_rules().
		$post_data = wp_unslash( $_POST );

		$rules = [
			'recurring'  => isset( $post_data['recurring'] ) && is_array( $post_data['recurring'] ) ? $post_data['recurring'] : [],
			'overrides'  => isset( $post_data['overrides'] ) && is_array( $post_data['overrides'] ) ? $post_data['overrides'] : [],
			'time_rules' => isset( $post_data['time_rules'] ) && is_array( $post_data['time_rules'] ) ? $post_data['time_rules'] : [],
			'campaigns'  => isset( $post_data['campaigns'] ) && is_array( $post_data['campaigns'] ) ? $post_data['campaigns'] : [],
		];

		Blocks_Specials::save_rules( $rules );

		wp_safe_redirect( admin_url( 'admin.php?page=blocks-specials&saved=1' ) );
		exit;
	}
}
