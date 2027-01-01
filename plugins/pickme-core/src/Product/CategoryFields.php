<?php
declare(strict_types=1);

namespace PickMe\Core\Product;

defined( 'ABSPATH' ) || exit;

/** Status aktif, urutan, dan gambar pada layar Kategori PickMe. */
final class CategoryFields {
	private const string NONCE = 'pickme_category_nonce';

	public static function register(): void {
		add_action( Types::CATEGORY . '_add_form_fields', static fn () => self::fields( null ) );
		add_action( Types::CATEGORY . '_edit_form', self::fields( ... ) );
		add_action( 'saved_' . Types::CATEGORY, self::save( ... ) );
		add_filter( 'manage_edit-' . Types::CATEGORY . '_columns', static fn ( array $c ): array => $c + array( 'pickme_active' => 'Status', 'pickme_order' => 'Urutan' ) );
		add_filter( 'manage_' . Types::CATEGORY . '_custom_column', self::column( ... ), 10, 3 );
		add_action( 'admin_post_pickme_toggle_category', self::toggle( ... ) );
	}

	public static function fields( ?\WP_Term $term ): void {
		$id     = $term->term_id ?? 0;
		$image  = (int) get_term_meta( $id, 'pickme_image_id', true );
		$source = $image ? (string) wp_get_attachment_image_url( $image, 'thumbnail' ) : '';
		wp_nonce_field( 'pickme_category', self::NONCE );
		?>
		<div class="form-field">
			<input type="hidden" name="pickme_active" value="0">
			<label><input type="checkbox" name="pickme_active" value="1" <?php checked( '0' !== get_term_meta( $id, 'pickme_active', true ) ); ?>> Tampilkan kategori ini di situs</label>
		</div>
		<div class="form-field">
			<label for="pickme_order">Urutan</label>
			<input type="number" min="0" id="pickme_order" name="pickme_order" value="<?php echo esc_attr( (string) get_term_meta( $id, 'pickme_order', true ) ); ?>" style="width:6em">
			<p>Angka kecil tampil lebih dulu.</p>
		</div>
		<div class="form-field" data-pickme-image>
			<label for="pickme_image_id">Gambar kategori</label>
			<input type="hidden" id="pickme_image_id" name="pickme_image_id" value="<?php echo esc_attr( (string) ( $image ?: '' ) ); ?>">
			<p><img src="<?php echo esc_url( $source ); ?>" alt="" width="100" <?php echo $source ? '' : 'hidden'; ?>></p>
			<button type="button" class="button" data-pickme-choose>Pilih gambar</button>
			<button type="button" class="button-link-delete" data-pickme-clear <?php echo $source ? '' : 'hidden'; ?>>Hapus gambar</button>
		</div>
		<?php
	}

	public static function save( int $term_id ): void {
		if ( ! isset( $_POST[ self::NONCE ] ) || ! wp_verify_nonce( sanitize_key( $_POST[ self::NONCE ] ), 'pickme_category' ) || ! current_user_can( 'edit_term', $term_id ) ) {
			return;
		}
		update_term_meta( $term_id, 'pickme_active', empty( $_POST['pickme_active'] ) ? '0' : '1' );
		update_term_meta( $term_id, 'pickme_order', (string) absint( $_POST['pickme_order'] ?? 0 ) );
		$image = absint( $_POST['pickme_image_id'] ?? 0 );
		if ( $image && wp_attachment_is_image( $image ) ) {
			update_term_meta( $term_id, 'pickme_image_id', (string) $image );
		} else {
			delete_term_meta( $term_id, 'pickme_image_id' );
		}
	}

	public static function column( string $html, string $column, int $term_id ): string {
		if ( 'pickme_order' === $column ) {
			return esc_html( (string) get_term_meta( $term_id, 'pickme_order', true ) );
		}
		if ( 'pickme_active' !== $column ) {
			return $html;
		}
		$term = get_term( $term_id, Types::CATEGORY );
		if ( ! $term instanceof \WP_Term ) {
			return $html;
		}
		$own = '0' !== get_term_meta( $term_id, 'pickme_active', true );
		$url = wp_nonce_url( admin_url( 'admin-post.php?action=pickme_toggle_category&term=' . $term_id ), 'pickme_toggle_' . $term_id );
		return ( Types::is_active( $term ) ? 'Aktif' : ( $own ? 'Nonaktif (ikut induk)' : 'Nonaktif' ) )
			. ( current_user_can( 'edit_term', $term_id ) ? '<br><a href="' . esc_url( $url ) . '">' . ( $own ? 'Nonaktifkan' : 'Aktifkan' ) . '</a>' : '' );
	}

	public static function toggle(): void {
		$term_id = absint( $_GET['term'] ?? 0 );
		check_admin_referer( 'pickme_toggle_' . $term_id );
		if ( ! current_user_can( 'edit_term', $term_id ) ) {
			wp_die( 'Kamu tidak punya izin untuk mengubah kategori.', '', array( 'response' => 403 ) );
		}
		update_term_meta( $term_id, 'pickme_active', '0' === get_term_meta( $term_id, 'pickme_active', true ) ? '1' : '0' );
		wp_safe_redirect( wp_get_referer() ?: admin_url( 'edit-tags.php?taxonomy=' . Types::CATEGORY . '&post_type=' . Types::PRODUCT ) );
		exit;
	}
}
