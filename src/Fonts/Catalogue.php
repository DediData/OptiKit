<?php
/**
 * Font catalogue: the OFL fonts bundled in assets/fonts/ (ADR-0026). Generated
 * by tools/build-font-catalogue.php from pinned Fontsource packages; do not edit.
 *
 * @package Optikit
 */

namespace Optikit\Fonts;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Bundled font files (assets/fonts/<slug>/) with their SHA-256 hashes.
 */
final class Catalogue {

	/**
	 * Fonts by slug.
	 */
	const FONTS = array(
		'inter'             => array(
			'name'    => 'Inter',
			'family'  => 'OptiKit Inter',
			'source'  => '@fontsource-variable/inter 6.0.0',
			'license' => 'OFL-1.1',
			'faces'   => array(
				array(
					'subset' => 'cyrillic',
					'file'   => 'inter-cyrillic-wght-normal.woff2',
					'sha256' => '0d5174e53fd0f68a521bda9803aaf8a0ad223f3093c2c7a7fc3c9e261b2f47e9',
					'size'   => 18084,
					'weight' => '100 900',
					'range'  => 'U+0, U+20, U+A0, U+301, U+400-45F, U+490-491, U+4B0-4B1, U+2116',
				),
				array(
					'subset' => 'cyrillic-ext',
					'file'   => 'inter-cyrillic-ext-wght-normal.woff2',
					'sha256' => '72df9828b1f4f9188360171a63a4d799c4bbb90c9bb4aa0783ec0f639f48a578',
					'size'   => 25008,
					'weight' => '100 900',
					'range'  => 'U+0, U+20, U+A0, U+460-479, U+480-48F, U+492-49D, U+4A0-4AF, U+4B2-4FF, U+52F, U+20B4, U+2DFF, U+A69F',
				),
				array(
					'subset' => 'greek',
					'file'   => 'inter-greek-wght-normal.woff2',
					'sha256' => '82e58a8dd5ed367f44a68d569ca5b1dbf8829881a6f2caf945961eedd59213c1',
					'size'   => 18308,
					'weight' => '100 900',
					'range'  => 'U+0, U+20, U+A0, U+374-376, U+37A-37F, U+384-38A, U+38C, U+38E-3A1, U+3A3-3D7, U+3DC-3DD, U+3F0-3F6, U+3F9-3FA, U+3FC-3FF',
				),
				array(
					'subset' => 'greek-ext',
					'file'   => 'inter-greek-ext-wght-normal.woff2',
					'sha256' => 'c6fe6df2ee08bcd8c79e2c50db965f03dcf12a63a49233402a2a8a6bdfce4f57',
					'size'   => 10532,
					'weight' => '100 900',
					'range'  => 'U+0, U+20, U+A0, U+1F00-1F15, U+1F18-1F1D, U+1F20-1F45, U+1F48-1F4D, U+1F50-1F57, U+1F59, U+1F5B, U+1F5D, U+1F5F-1F7D, U+1F80-1FB4, U+1FB6-1FC4, U+1FC6-1FD3, U+1FD6-1FDB, U+1FDD-1FEF, U+1FF2-1FF4, U+1FF6-1FFE',
				),
				array(
					'subset' => 'latin-ext',
					'file'   => 'inter-latin-ext-wght-normal.woff2',
					'sha256' => '94a98d06adb9dec204fdd3e93b5f4358959297d6757c6643a48b780ee71ffe4b',
					'size'   => 81768,
					'weight' => '100 900',
					'range'  => 'U+0, U+20, U+A0, U+100-130, U+132-148, U+14A-151, U+154-1C3, U+1C5-254, U+256-27B, U+27E-284, U+286-290, U+292-2A4, U+2A6-2BA, U+2BC-2C5, U+2C7-2CC, U+2CE-2D7, U+2DD-301, U+303-304, U+308-309, U+323, U+1D00, U+1D0D, U+1D1B, U+1D43, U+1D47-1D49, U+1D4D, U+1D4F-1D50, U+1D52, U+1D56-1D58, U+1D5B, U+1D62-1D65, U+1D9C, U+1DA0, U+1DBB, U+1DBF, U+1E00-1E9B, U+1E9D-1E9F, U+1EF2-1EFF, U+2020, U+20A0-20AB, U+20AD-20AF, U+20B1-20B5, U+20B8-20BA, U+20BC-20BF, U+2113, U+2C7C, U+2C7F, U+A7FF',
				),
				array(
					'subset' => 'vietnamese',
					'file'   => 'inter-vietnamese-wght-normal.woff2',
					'sha256' => 'eee01ddd86492d5b424c871c66fd08971ac511ab9db412c1b8a87a9d266dd180',
					'size'   => 9332,
					'weight' => '100 900',
					'range'  => 'U+0, U+20, U+A0, U+102-103, U+110-111, U+128-129, U+168-169, U+1A0-1A1, U+1AF-1B0, U+300-301, U+303-304, U+308-309, U+323, U+1EA0-1EF9, U+20AB',
				),
				array(
					'subset' => 'latin',
					'file'   => 'inter-latin-wght-normal.woff2',
					'sha256' => 'a2e46a1e7f9840d0f73f82010cb9acc0dd4e625de19e29b5b0ecf7ad14d27750',
					'size'   => 46628,
					'weight' => '100 900',
					'range'  => 'U+0, U+20-7E, U+A0-AC, U+AE-FF, U+131, U+152-153, U+2BB-2BC, U+2C6, U+2DA, U+2DC, U+300-301, U+303-304, U+308-309, U+323, U+2002, U+2009, U+200B, U+2013-2014, U+2018-201A, U+201C-201E, U+2022, U+2026, U+2032-2033, U+2039-203A, U+2044, U+20AC, U+2122, U+2191, U+2193, U+2212, U+FEFF',
				),
			),
		),
		'noto-sans'         => array(
			'name'    => 'Noto Sans',
			'family'  => 'OptiKit Noto Sans',
			'source'  => '@fontsource-variable/noto-sans 6.0.0',
			'license' => 'OFL-1.1',
			'faces'   => array(
				array(
					'subset' => 'cyrillic',
					'file'   => 'noto-sans-cyrillic-wght-normal.woff2',
					'sha256' => '8d17679b1d908f639c2a061ecd4cb0271bf9f6c518b444a31fc34b6e60200a4e',
					'size'   => 19804,
					'weight' => '100 900',
					'range'  => 'U+0, U+D, U+20, U+A0, U+301, U+400-45F, U+490-491, U+4B0-4B1, U+2116',
				),
				array(
					'subset' => 'cyrillic-ext',
					'file'   => 'noto-sans-cyrillic-ext-wght-normal.woff2',
					'sha256' => '0c2da86f44e620ab292b0811763b471fbcaf9808aee2b7dc686cd449d54f4a25',
					'size'   => 69624,
					'weight' => '100 900',
					'range'  => 'U+0, U+D, U+20, U+A0, U+460-48F, U+492-4AF, U+4B2-52F, U+1C80-1C88, U+20B4, U+2DE0-2DFF, U+A640-A69F, U+FE2E-FE2F',
				),
				array(
					'subset' => 'greek',
					'file'   => 'noto-sans-greek-wght-normal.woff2',
					'sha256' => 'e4ac49abf3e894652a4b5dfed51d50db9b976ce161c392d8f1bd79d81a9e5b6d',
					'size'   => 21340,
					'weight' => '100 900',
					'range'  => 'U+0, U+D, U+20, U+A0, U+370-377, U+37A-37F, U+384-38A, U+38C, U+38E-3A1, U+3A3-3E1, U+3F0-3FF',
				),
				array(
					'subset' => 'greek-ext',
					'file'   => 'noto-sans-greek-ext-wght-normal.woff2',
					'sha256' => '98dba5d50707827e7d466161786f4daa1f530432ba64fba2f8b5483c62349a36',
					'size'   => 10220,
					'weight' => '100 900',
					'range'  => 'U+0, U+D, U+20, U+A0, U+1F00-1F15, U+1F18-1F1D, U+1F20-1F45, U+1F48-1F4D, U+1F50-1F57, U+1F59, U+1F5B, U+1F5D, U+1F5F-1F7D, U+1F80-1FB4, U+1FB6-1FC4, U+1FC6-1FD3, U+1FD6-1FDB, U+1FDD-1FEF, U+1FF2-1FF4, U+1FF6-1FFE',
				),
				array(
					'subset' => 'latin-ext',
					'file'   => 'noto-sans-latin-ext-wght-normal.woff2',
					'sha256' => '919666f35680b6c5ee1fe7313746b5ccd84ee9f2a70d0391bea5b93fddb90da4',
					'size'   => 164224,
					'weight' => '100 900',
					'range'  => 'U+0, U+D, U+20, U+A0, U+100-130, U+132-151, U+154-2BA, U+2BC-2C5, U+2C7-2CC, U+2CE-2D7, U+2DD-301, U+303-304, U+308-309, U+323, U+329, U+1D00-1DBF, U+1E00-1E9F, U+1EF2-1EFF, U+2020, U+20A0-20AB, U+20AD-20C0, U+2113, U+2C60-2C7F, U+A720-A7CA, U+A7D0-A7D1, U+A7D3, U+A7D5-A7D9, U+A7F2-A7FF',
				),
				array(
					'subset' => 'vietnamese',
					'file'   => 'noto-sans-vietnamese-wght-normal.woff2',
					'sha256' => '4e6b17374cf71a29dcf3e4e21bbbbcdf8af3ae4351f59fc6222b7b5b8c06bd02',
					'size'   => 13924,
					'weight' => '100 900',
					'range'  => 'U+0, U+D, U+20, U+A0, U+102-103, U+110-111, U+128-129, U+168-169, U+1A0-1A1, U+1AF-1B0, U+300-301, U+303-304, U+308-309, U+323, U+329, U+1EA0-1EF9, U+20AB',
				),
				array(
					'subset' => 'latin',
					'file'   => 'noto-sans-latin-wght-normal.woff2',
					'sha256' => '7bbe93b2eed72893c381cdde56b14e99bb22e746897fb322062ad0410243003c',
					'size'   => 37656,
					'weight' => '100 900',
					'range'  => 'U+0, U+D, U+20-7E, U+A0-FF, U+131, U+152-153, U+2BB-2BC, U+2C6, U+2DA, U+2DC, U+300-301, U+303-304, U+308-309, U+323, U+329, U+2002, U+2009, U+200B, U+2013-2014, U+2018-201A, U+201C-201E, U+2022, U+2026, U+2032-2033, U+2039-203A, U+2044, U+20AC, U+2122, U+2212, U+FEFF, U+FFFD',
				),
			),
		),
		'open-sans'         => array(
			'name'    => 'Open Sans',
			'family'  => 'OptiKit Open Sans',
			'source'  => '@fontsource-variable/open-sans 6.0.0',
			'license' => 'OFL-1.1',
			'faces'   => array(
				array(
					'subset' => 'cyrillic',
					'file'   => 'open-sans-cyrillic-wght-normal.woff2',
					'sha256' => '9be261d0e70ea13a7019ec360da0e537d936354504280cbe84bb9648ea0fdfff',
					'size'   => 26540,
					'weight' => '300 800',
					'range'  => 'U+0, U+D, U+20, U+A0, U+301, U+400-45F, U+490-491, U+4B0-4B1, U+2116',
				),
				array(
					'subset' => 'cyrillic-ext',
					'file'   => 'open-sans-cyrillic-ext-wght-normal.woff2',
					'sha256' => '4d01dea7e7b3acf6b3b7c66005c0a82e1d66f674511de6182a67006c28aef382',
					'size'   => 49028,
					'weight' => '300 800',
					'range'  => 'U+0, U+D, U+20, U+A0, U+460-486, U+488-48F, U+492-4AF, U+4B2-513',
				),
				array(
					'subset' => 'greek',
					'file'   => 'open-sans-greek-wght-normal.woff2',
					'sha256' => '2906768471934bb4650f5a5949652968bfcb34a39b57521dfb32f6fe1bcef777',
					'size'   => 20876,
					'weight' => '300 800',
					'range'  => 'U+0, U+D, U+20, U+A0, U+384-38A, U+38C, U+38E-3A1, U+3A3-3CE, U+3D1-3D2, U+3D6',
				),
				array(
					'subset' => 'greek-ext',
					'file'   => 'open-sans-greek-ext-wght-normal.woff2',
					'sha256' => 'e8a5c11ac4edb860c4994dff89e24947bf28ae0e438452169614cd18002956db',
					'size'   => 4520,
					'weight' => '300 800',
					'range'  => 'U+0, U+D, U+20, U+A0, U+1F4D, U+1FDE',
				),
				array(
					'subset' => 'latin-ext',
					'file'   => 'open-sans-latin-ext-wght-normal.woff2',
					'sha256' => '08a454cf7f7c174882caadf6a1f2870df83ea4817f5bcb0ee478c1a926fe3b8b',
					'size'   => 34300,
					'weight' => '300 800',
					'range'  => 'U+0, U+D, U+20, U+A0, U+100-130, U+132-151, U+154-17F, U+192, U+1A0-1A1, U+1AF-1B0, U+1EA-1ED, U+1F0, U+1FA-1FF, U+218-21B, U+237, U+259, U+2BC, U+2C7, U+2C9, U+2DD, U+2F3, U+300-301, U+303-304, U+308-309, U+323, U+1E00-1E01, U+1E3E-1E3F, U+1E80-1E85, U+1E9E, U+1EF2-1EF9, U+2020, U+20A3-20A4, U+20A7, U+20AA-20AB, U+2113, U+A7B3-A7B5',
				),
				array(
					'subset' => 'vietnamese',
					'file'   => 'open-sans-vietnamese-wght-normal.woff2',
					'sha256' => 'b6eda271c53deb67b9772f2c5eac68063e205541e49506b96870e4cecf7986a2',
					'size'   => 16008,
					'weight' => '300 800',
					'range'  => 'U+0, U+D, U+20, U+A0, U+102-103, U+110-111, U+128-129, U+168-169, U+1A0-1A1, U+1AF-1B0, U+300-301, U+303-304, U+308-309, U+323, U+1EA0-1EF9, U+20AB',
				),
				array(
					'subset' => 'latin',
					'file'   => 'open-sans-latin-wght-normal.woff2',
					'sha256' => '2f1177e60743f90e780bbba4cfa3697dc36af84efe45f81757631c7da98b87ae',
					'size'   => 50668,
					'weight' => '300 800',
					'range'  => 'U+0, U+D, U+20-7E, U+A0-FF, U+131, U+152-153, U+2BC, U+2C6, U+2DA, U+2DC, U+300-301, U+303-304, U+308-309, U+323, U+2002, U+2009, U+200B, U+2013-2014, U+2018-201A, U+201C-201E, U+2022, U+2026, U+2032-2033, U+2039-203A, U+2044, U+20AC, U+2122, U+2212, U+2215, U+FEFF, U+FFFD',
				),
			),
		),
		'source-sans-3'     => array(
			'name'    => 'Source Sans 3',
			'family'  => 'OptiKit Source Sans 3',
			'source'  => '@fontsource-variable/source-sans-3 6.0.0',
			'license' => 'OFL-1.1',
			'faces'   => array(
				array(
					'subset' => 'cyrillic',
					'file'   => 'source-sans-3-cyrillic-wght-normal.woff2',
					'sha256' => '32b21060539ad5f48d92ee0f905192d36ab51317c9191b1d6df5ca4db00f7579',
					'size'   => 17784,
					'weight' => '200 900',
					'range'  => 'U+20, U+A0, U+301, U+400-45F, U+490-491, U+4B0-4B1, U+2116',
				),
				array(
					'subset' => 'cyrillic-ext',
					'file'   => 'source-sans-3-cyrillic-ext-wght-normal.woff2',
					'sha256' => '44ec6bb069eb82b448e88d24e44801c282d94ce8f986b0e6c879f5058cbf6649',
					'size'   => 10004,
					'weight' => '200 900',
					'range'  => 'U+20, U+A0, U+462-463, U+472-475, U+492-493, U+496-49B, U+4A0-4A3, U+4AA-4AB, U+4AE-4AF, U+4B2-4B3, U+4B6-4B7, U+4BA-4BB, U+4C0-4C4, U+4C7-4C8, U+4CF-4D1, U+4D4-4D9, U+4E2-4E3, U+4E6-4E9, U+4EE-4EF, U+4F2-4F3, U+4F6-4F7, U+20B4',
				),
				array(
					'subset' => 'greek',
					'file'   => 'source-sans-3-greek-wght-normal.woff2',
					'sha256' => 'e605eeedb124e995836566ab4f30db714f188267f199f99baa3bf7502ba99309',
					'size'   => 13804,
					'weight' => '200 900',
					'range'  => 'U+20, U+A0, U+374-375, U+37A, U+37E, U+384-38A, U+38C, U+38E-3A1, U+3A3-3D1, U+3D5, U+3D7, U+3D9, U+3DB, U+3DD, U+3E1, U+3F4, U+3F7-3F8',
				),
				array(
					'subset' => 'greek-ext',
					'file'   => 'source-sans-3-greek-ext-wght-normal.woff2',
					'sha256' => '7c05f06a317ee012e2f8c8306ecd57a52451e5bda0bbf0c98e96671c3a758f4e',
					'size'   => 8588,
					'weight' => '200 900',
					'range'  => 'U+20, U+A0, U+1F00-1F15, U+1F18-1F1D, U+1F20-1F45, U+1F48-1F4D, U+1F50-1F57, U+1F59, U+1F5B, U+1F5D, U+1F5F-1F7D, U+1F80-1FB4, U+1FB6-1FC4, U+1FC6-1FD3, U+1FD6-1FDB, U+1FDD-1FEF, U+1FF2-1FF4, U+1FF6-1FFE',
				),
				array(
					'subset' => 'latin-ext',
					'file'   => 'source-sans-3-latin-ext-wght-normal.woff2',
					'sha256' => '35969afcce12c0697726a2d798fa3a1c55ba60204d9fb83e52b4ddadf29fd3d2',
					'size'   => 57628,
					'weight' => '200 900',
					'range'  => 'U+20, U+A0, U+100-130, U+132-151, U+154-181, U+186, U+18A, U+18D-190, U+192-194, U+196-197, U+19A-19B, U+19E, U+1A0-1A1, U+1AF-1B1, U+1B7, U+1BF-1C3, U+1CD-1DD, U+1E2-1E7, U+1EA-1EB, U+1EE-1F0, U+1F4-1F5, U+1F7-201, U+204-205, U+208-209, U+20C-20D, U+218-220, U+222-223, U+226-227, U+237, U+23A-23E, U+241-245, U+248-249, U+250-27B, U+27D-285, U+287-292, U+294-295, U+298-299, U+29B-29F, U+2A1-2A8, U+2B0-2B4, U+2B7-2B9, U+2BC-2C1, U+2C7-2CC, U+2D0-2D7, U+2DD-2DE, U+2E0-2E4, U+2ED, U+300-301, U+303-304, U+308-309, U+323, U+329, U+1D25, U+1D2C, U+1D2E, U+1D30-1D31, U+1D33-1D3A, U+1D3C, U+1D3E-1D43, U+1D47-1D4B, U+1D4D, U+1D4F-1D52, U+1D56-1D58, U+1D5B, U+1D6F-1D70, U+1D79, U+1D7B, U+1D7F, U+1D9C, U+1DA0, U+1DAC, U+1DAE, U+1DB0, U+1DBB, U+1DBF, U+1E02-1E03, U+1E06-1E07, U+1E0A-1E11, U+1E16-1E17, U+1E1E-1E2B, U+1E32-1E3B, U+1E3E-1E49, U+1E52-1E53, U+1E56-1E63, U+1E66-1E67, U+1E6A-1E6F, U+1E72-1E73, U+1E7E-1E85, U+1E8E-1E97, U+1E9E-1E9F, U+1EF2-1EF9, U+2020, U+20A1, U+20A3-20A4, U+20A6-20A7, U+20A9, U+20AB, U+20AE, U+20B1-20B2, U+20B4-20B5, U+20B8-20BA, U+20BD, U+2113, U+2C60-2C62, U+2C65-2C66, U+2C71, U+2C7D, U+A722-A725, U+A74E-A74F, U+A75A-A75B, U+A764-A765, U+A779-A787, U+A789, U+A7AD-A7AE, U+A7B3, U+A7B5, U+A7F2-A7F4',
				),
				array(
					'subset' => 'vietnamese',
					'file'   => 'source-sans-3-vietnamese-wght-normal.woff2',
					'sha256' => 'fd6e5b94c2f0dd7ba3ade39a5c4521c3bb49778b85508b1c278d53a26c322d6f',
					'size'   => 9556,
					'weight' => '200 900',
					'range'  => 'U+20, U+A0, U+102-103, U+110-111, U+128-129, U+168-169, U+1A0-1A1, U+1AF-1B0, U+300-301, U+303-304, U+308-309, U+323, U+329, U+1EA0-1EF9, U+20AB',
				),
				array(
					'subset' => 'latin',
					'file'   => 'source-sans-3-latin-wght-normal.woff2',
					'sha256' => '841377d394fe8c0f266dd2d9e2b14d7a646f933b41dacc46aedf087f620d390b',
					'size'   => 28980,
					'weight' => '200 900',
					'range'  => 'U+20-7E, U+A0-FF, U+131, U+152-153, U+2BB-2BC, U+2C6, U+2DA, U+2DC, U+300-301, U+303-304, U+308-309, U+323, U+329, U+2009, U+200B, U+2013-2014, U+2018-201A, U+201C-201E, U+2022, U+2026, U+2032-2033, U+2039-203A, U+2044, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF',
				),
			),
		),
		'vazirmatn'         => array(
			'name'    => 'Vazirmatn',
			'family'  => 'OptiKit Vazirmatn',
			'source'  => '@fontsource-variable/vazirmatn 6.0.0',
			'license' => 'OFL-1.1',
			'faces'   => array(
				array(
					'subset' => 'arabic',
					'file'   => 'vazirmatn-arabic-wght-normal.woff2',
					'sha256' => '821f838a75ed3d645e1d0021794dcf0a0628d502bf21acbf5cc0b573eb3d9f1c',
					'size'   => 44380,
					'weight' => '100 900',
					'range'  => 'U+0, U+D, U+20, U+A0, U+60C-60D, U+610-612, U+615, U+61B, U+61F, U+621-63A, U+63D, U+640-658, U+65A-65B, U+660-671, U+674, U+679, U+67C, U+67E, U+681, U+685-686, U+688-689, U+691, U+693, U+695-696, U+698, U+69A, U+6A0-6A1, U+6A4, U+6A9-6AD, U+6AF, U+6B5, U+6BA, U+6BC-6BE, U+6C0-6C3, U+6C6-6D0, U+6D2-6D5, U+6DC-6DE, U+6E9, U+6F0-6F9, U+762-763, U+200C-200E, U+2010-2011, U+FB50-FB51, U+FB56-FB59, U+FB66-FB6D, U+FB7A-FB7D, U+FB88-FB95, U+FB9E-FB9F, U+FBA5, U+FBA7-FBB1, U+FBBF-FBC0, U+FBD3-FBDC, U+FBDE-FBDF, U+FBE2-FBE3, U+FBE8-FBE9, U+FBFC-FBFF, U+FD3E-FD3F, U+FDF2, U+FDFC, U+FE70-FE74, U+FE76-FEFC',
				),
			),
		),
		'noto-sans-arabic'  => array(
			'name'    => 'Noto Sans Arabic',
			'family'  => 'OptiKit Noto Sans Arabic',
			'source'  => '@fontsource-variable/noto-sans-arabic 6.0.0',
			'license' => 'OFL-1.1',
			'faces'   => array(
				array(
					'subset' => 'arabic',
					'file'   => 'noto-sans-arabic-arabic-wght-normal.woff2',
					'sha256' => '899a613561d969e720ee279c74fdc881bacad016e494ea350b5b3544c7d8abf1',
					'size'   => 162140,
					'weight' => '100 900',
					'range'  => 'U+0, U+D, U+20, U+A0, U+600-6FF, U+750-77F, U+870-88E, U+890-891, U+898-8E1, U+8E3-8FF, U+200C-200E, U+2010-2011, U+204F, U+2E41, U+FB50-FBC2, U+FBD3-FD8F, U+FD92-FDC7, U+FDCF, U+FDF0-FDFF, U+FE70-FE74, U+FE76-FEFC, U+10EFD-10EFF',
				),
			),
		),
		'noto-naskh-arabic' => array(
			'name'    => 'Noto Naskh Arabic',
			'family'  => 'OptiKit Noto Naskh Arabic',
			'source'  => '@fontsource-variable/noto-naskh-arabic 6.0.0',
			'license' => 'OFL-1.1',
			'faces'   => array(
				array(
					'subset' => 'arabic',
					'file'   => 'noto-naskh-arabic-arabic-wght-normal.woff2',
					'sha256' => 'ad5fae35ef0cb3566b14ead27db9d35711dd7952debf8cf73b09df488394626f',
					'size'   => 90528,
					'weight' => '400 700',
					'range'  => 'U+0, U+D, U+20, U+A0, U+600-6FF, U+750-77F, U+870-88E, U+890-891, U+898-8E1, U+8E3-8FF, U+200C-200E, U+2010, U+204F, U+2E41, U+FB50-FBC2, U+FBD3-FD8F, U+FD92-FDC7, U+FDCF, U+FDF0-FDFF, U+FE70-FE74, U+FE76-FEFC, U+10EFD-10EFF',
				),
			),
		),
		'noto-kufi-arabic'  => array(
			'name'    => 'Noto Kufi Arabic',
			'family'  => 'OptiKit Noto Kufi Arabic',
			'source'  => '@fontsource-variable/noto-kufi-arabic 6.0.0',
			'license' => 'OFL-1.1',
			'faces'   => array(
				array(
					'subset' => 'arabic',
					'file'   => 'noto-kufi-arabic-arabic-wght-normal.woff2',
					'sha256' => 'c47924f643f833f98f437597532f01a60bfd266430af4395308e25902e1b5193',
					'size'   => 119996,
					'weight' => '100 900',
					'range'  => 'U+0, U+D, U+20, U+A0, U+600-6FF, U+750-77F, U+870-88E, U+890-891, U+898-8E1, U+8E3-8FF, U+200C-200E, U+204F, U+2E41, U+FB50-FBC2, U+FBD3-FD8F, U+FD92-FDC7, U+FDCF, U+FDF0-FDFF, U+FE70-FE74, U+FE76-FEFC, U+10EFD-10EFF',
				),
			),
		),
		'heebo'             => array(
			'name'    => 'Heebo',
			'family'  => 'OptiKit Heebo',
			'source'  => '@fontsource-variable/heebo 6.0.0',
			'license' => 'OFL-1.1',
			'faces'   => array(
				array(
					'subset' => 'hebrew',
					'file'   => 'heebo-hebrew-wght-normal.woff2',
					'sha256' => 'b9ede1d1afa4b7e38b89405d3ecbdbc233db2ce4d09ab24aae2913693f1eb4ff',
					'size'   => 11088,
					'weight' => '100 900',
					'range'  => 'U+20, U+2D, U+A0, U+307-308, U+5B0-5BC, U+5BE-5BF, U+5C1-5C2, U+5C7, U+5D0-5EA, U+5F0-5F4, U+200C-200F, U+20AA, U+FB1D, U+FB1F-FB36, U+FB38-FB3C, U+FB3E, U+FB40-FB41, U+FB43-FB44, U+FB46-FB4F',
				),
			),
		),
		'rubik'             => array(
			'name'    => 'Rubik',
			'family'  => 'OptiKit Rubik',
			'source'  => '@fontsource-variable/rubik 6.0.0',
			'license' => 'OFL-1.1',
			'faces'   => array(
				array(
					'subset' => 'hebrew',
					'file'   => 'rubik-hebrew-wght-normal.woff2',
					'sha256' => '58b3df2caa42a7622e7319206af0bf228b25b0112177c6d8480eedbefadbec31',
					'size'   => 8548,
					'weight' => '300 900',
					'range'  => 'U+20, U+2D, U+A0, U+307-308, U+5B0-5BC, U+5BE, U+5C1-5C2, U+5C7, U+5D0-5EA, U+5F2-5F4, U+20AA, U+FB2A-FB36, U+FB38-FB3C, U+FB3E, U+FB40-FB41, U+FB43-FB44, U+FB46-FB4B',
				),
			),
		),
		'assistant'         => array(
			'name'    => 'Assistant',
			'family'  => 'OptiKit Assistant',
			'source'  => '@fontsource-variable/assistant 6.0.0',
			'license' => 'OFL-1.1',
			'faces'   => array(
				array(
					'subset' => 'hebrew',
					'file'   => 'assistant-hebrew-wght-normal.woff2',
					'sha256' => '3c2b1f9f037992da29a4d38c923e5016eac0e42f03ba50c8c09aa460e0291dce',
					'size'   => 6472,
					'weight' => '200 800',
					'range'  => 'U+D, U+20, U+2D, U+A0, U+307-308, U+5B0-5BC, U+5BE-5C3, U+5C7, U+5D0-5EA, U+5F3-5F4, U+200E-2010, U+20AA, U+25CC, U+FB2A-FB36, U+FB38-FB3C, U+FB3E, U+FB40-FB41, U+FB43-FB44, U+FB46-FB4B',
				),
			),
		),
		'noto-sans-hebrew'  => array(
			'name'    => 'Noto Sans Hebrew',
			'family'  => 'OptiKit Noto Sans Hebrew',
			'source'  => '@fontsource-variable/noto-sans-hebrew 6.0.0',
			'license' => 'OFL-1.1',
			'faces'   => array(
				array(
					'subset' => 'hebrew',
					'file'   => 'noto-sans-hebrew-hebrew-wght-normal.woff2',
					'sha256' => '808923d2d65f8a553ab19241bece7c903d6751534064f3c8d52126b6c3e97feb',
					'size'   => 11756,
					'weight' => '100 900',
					'range'  => 'U+0, U+D, U+20, U+2D, U+A0, U+307-308, U+591-5C7, U+5D0-5EA, U+5EF-5F4, U+200C-2010, U+20AA, U+25CC, U+FB1D-FB36, U+FB38-FB3C, U+FB3E, U+FB40-FB41, U+FB43-FB44, U+FB46-FB4F',
				),
			),
		),
	);
}
