<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class AFGP_Image_Formats {
	const MIMES = array(
		'jpg|jpeg|jpe' => 'image/jpeg',
		'png'          => 'image/png',
		'webp'         => 'image/webp',
		'gif'          => 'image/gif',
	);

	public static function supports( $extension ) {
		static $extensions = null;
		if ( null === $extensions ) {
			$extensions = explode( '|', implode( '|', array_keys( self::MIMES ) ) );
		}
		return in_array( strtolower( $extension ), $extensions, true );
	}
}
