<?php
/**
 * Fonts tab: the font library (installed fonts, sizes, use; install and delete).
 *
 * @package Optikit
 */

namespace Optikit\Admin\Tabs;

use Optikit\Fonts\Catalogue;
use Optikit\Fonts\Files;
use Optikit\Fonts\Installer;
use Optikit\Fonts\Library;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Data for assets/admin/js/tabs/fonts.js (ADR-0034).
 */
final class Fonts_Tab extends Tab {

	/**
	 * Tab id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'fonts';
	}

	/**
	 * Tab label.
	 *
	 * @return string
	 */
	public function label(): string {
		return __( 'Fonts', 'optikit' );
	}

	/**
	 * Tab data.
	 *
	 * @return array<string, mixed>
	 */
	public function data(): array {
		$this->registry->load_catalogue();
		$base   = Files::location()['path'];
		$folder = '' === $base ? '' : ltrim( str_replace( wp_normalize_path( untrailingslashit( ABSPATH ) ), '', $base ), '/' );
		return array(
			'fonts'    => Library::status(),
			'problem'  => Installer::problem(),
			'folder'   => $folder,
			'release'  => Catalogue::DOWNLOAD_BASE,
			'rest'     => 'optikit/v1/fonts',
			'settings' => \Optikit\Admin\Tab_Registry::url( 'modules' ) . '#optikit-cat-appearance',
			'scripts'  => array(
				'latin'  => __( 'Latin, Greek and Cyrillic', 'optikit' ),
				'arabic' => __( 'Arabic script (Persian, Arabic, Urdu …)', 'optikit' ),
				'hebrew' => __( 'Hebrew', 'optikit' ),
				'other'  => __( 'No longer offered', 'optikit' ),
			),
			'samples'  => array(
				'latin'  => 'The quick brown fox jumps over the lazy dog 0123',
				'arabic' => 'زیبایی نوشتار فارسی در هر واژه پیداست — ۱۲۳۴',
				'hebrew' => 'שלום עולם, זהו טקסט לדוגמה',
			),
			'i18n'     => array(
				'intro'         => __( 'Fonts used by the font modules. Only the default Arabic-script font comes with OptiKit; every other font is downloaded once, when you choose it (or install it here), checked against its published SHA-256 checksum and stored on your site, so visitors always load it from your own server. All fonts are open-source (SIL Open Font License); the license is saved next to each font.', 'optikit' ),
				/* translators: %s: folder, e.g. wp-content/uploads/optikit-fonts. */
				'folder'        => __( 'Folder: %s', 'optikit' ),
				/* translators: %s: total size, e.g. 312 KB. */
				'total'         => __( 'Installed fonts use %s.', 'optikit' ),
				'source'        => __( 'Downloaded from the OptiKit releases on GitHub (DediData/OptiKit).', 'optikit' ),
				'font'          => __( 'Font', 'optikit' ),
				'status'        => __( 'Status', 'optikit' ),
				'usedBy'        => __( 'Used by', 'optikit' ),
				'size'          => __( 'Size', 'optikit' ),
				'actions'       => __( 'Actions', 'optikit' ),
				'bundled'       => __( 'Included', 'optikit' ),
				'installed'     => __( 'Installed', 'optikit' ),
				'available'     => __( 'Not installed', 'optikit' ),
				'damaged'       => __( 'Damaged', 'optikit' ),
				'orphan'        => __( 'Not in the catalogue', 'optikit' ),
				'notUsed'       => __( 'Not used', 'optikit' ),
				/* translators: %s: module name. */
				'selectedOff'   => __( 'Selected in %s (module off)', 'optikit' ),
				'install'       => __( 'Install', 'optikit' ),
				'repair'        => __( 'Repair', 'optikit' ),
				'delete'        => __( 'Delete', 'optikit' ),
				'installing'    => __( 'Downloading and checking…', 'optikit' ),
				'deleting'      => __( 'Deleting…', 'optikit' ),
				/* translators: %s: font name. */
				'installedNow'  => __( '%s is installed.', 'optikit' ),
				/* translators: %s: font name. */
				'deletedNow'    => __( '%s was deleted.', 'optikit' ),
				/* translators: %s: font name. */
				'confirmDelete' => __( 'Delete %s from this site? You can install it again later.', 'optikit' ),
				'inUse'         => __( 'In use: choose another font in its module before deleting it.', 'optikit' ),
				'includedNote'  => __( 'Comes with OptiKit and cannot be deleted.', 'optikit' ),
				/* translators: %s: download size, e.g. 54 KB. */
				'download'      => __( 'Download: %s', 'optikit' ),
				'license'       => __( 'License', 'optikit' ),
				'project'       => __( 'Font project', 'optikit' ),
				'styles'        => array(
					'sans'    => __( 'Sans-serif', 'optikit' ),
					'serif'   => __( 'Serif', 'optikit' ),
					'rounded' => __( 'Rounded', 'optikit' ),
				),
				'chooseHint'    => __( 'Choose the font of each script in the settings of its module on the Modules tab (Fonts & Appearance).', 'optikit' ),
				'empty'         => __( 'No font module is available for the languages of this site.', 'optikit' ),
			),
		);
	}
}
