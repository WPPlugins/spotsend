<?php
/**
 * Removes what a visitor's photo says about them before it is stored: GPS position, camera,
 * time taken, editing history and comments, from JPEG, PNG and WebP files.
 *
 * The file is rewritten without re-encoding, so the picture is unchanged and no image library is
 * needed. A JPEG keeps its colour profile and its orientation (as a one-tag EXIF block), so a
 * phone photo is not shown on its side.
 */

namespace CommerceConsulting\SpotSend;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Strips metadata from the image at $path in place. False when the file is not a JPEG, PNG or
 * WebP it could read, in which case it is left as it was.
 */
function strip_photo_meta( string $path ): bool {
	// phpcs:disable WordPress.WP.AlternativeFunctions -- a local temporary or uploaded file, read and written whole.
	$data = (string) file_get_contents( $path );
	if ( str_starts_with( $data, "\xFF\xD8" ) ) {
		$clean = strip_jpeg_meta( $data );
	} elseif ( str_starts_with( $data, "\x89PNG\r\n\x1A\n" ) ) {
		$clean = strip_png_meta( $data );
	} elseif ( str_starts_with( $data, 'RIFF' ) && 'WEBP' === substr( $data, 8, 4 ) ) {
		$clean = strip_webp_meta( $data );
	} else {
		return false;
	}
	if ( null === $clean ) {
		return false;
	}
	return $clean === $data || false !== file_put_contents( $path, $clean );
	// phpcs:enable
}

/**
 * JPEG segments up to the image data. Kept: the JFIF header (APP0), the colour profile (APP2
 * ICC_PROFILE), Adobe's colour transform (APP14) and everything that is not an APPn or comment.
 * Dropped: EXIF and XMP (APP1), other APPn blocks such as IPTC (APP13), and comments.
 */
function strip_jpeg_meta( string $data ): ?string {
	$kept        = array();
	$pos         = 2;
	$orientation = 1;
	$len         = strlen( $data );
	while ( $pos + 4 <= $len ) {
		if ( "\xFF" !== $data[ $pos ] ) {
			return null;
		}
		$marker = ord( $data[ $pos + 1 ] );
		if ( 0xFF === $marker ) { // Fill byte.
			++$pos;
			continue;
		}
		if ( 0xDA === $marker || 0xD9 === $marker ) { // Image data follows: copied as it is.
			// The orientation goes right after the JFIF header, or first when there is none.
			if ( $orientation > 1 ) {
				$at = $kept && str_starts_with( $kept[0], "\xFF\xE0" ) ? 1 : 0;
				array_splice( $kept, $at, 0, array( orientation_segment( $orientation ) ) );
			}
			// The picture ends at its end marker (FF D9 cannot occur inside the compressed data).
			// Anything after it, such as a phone's second image with its own metadata, is dropped.
			$rest = substr( $data, $pos );
			$end  = strpos( $rest, "\xFF\xD9" );
			return "\xFF\xD8" . implode( '', $kept ) . ( false !== $end ? substr( $rest, 0, $end + 2 ) : $rest );
		}
		if ( 0x01 === $marker || ( $marker >= 0xD0 && $marker <= 0xD7 ) ) { // No length.
			$kept[] = substr( $data, $pos, 2 );
			$pos   += 2;
			continue;
		}
		$size    = unpack( 'n', substr( $data, $pos + 2, 2 ) )[1];
		$segment = substr( $data, $pos, 2 + $size );
		$body    = substr( $segment, 4 );
		if ( $size < 2 || strlen( $segment ) !== 2 + $size ) {
			return null;
		}
		$pos += 2 + $size;

		if ( 0xE1 === $marker && str_starts_with( $body, "Exif\0\0" ) ) {
			$orientation = exif_orientation( substr( $body, 6 ) );
		}
		$is_meta = 0xFE === $marker || ( $marker >= 0xE0 && $marker <= 0xEF );
		$keep    = ! $is_meta
			|| 0xE0 === $marker
			|| 0xEE === $marker
			|| ( 0xE2 === $marker && str_starts_with( $body, "ICC_PROFILE\0" ) );
		if ( $keep ) {
			$kept[] = $segment;
		}
	}
	return null;
}

/**
 * The Orientation tag (1 to 8) from a TIFF block, or 1 when it has none.
 */
function exif_orientation( string $tiff ): int {
	$order = substr( $tiff, 0, 2 );
	if ( ( 'II' !== $order && 'MM' !== $order ) || strlen( $tiff ) < 8 ) {
		return 1;
	}
	$u16 = static fn( int $at ) => unpack( 'II' === $order ? 'v' : 'n', substr( $tiff, $at, 2 ) )[1];
	$ifd = unpack( 'II' === $order ? 'V' : 'N', substr( $tiff, 4, 4 ) )[1];
	if ( $ifd + 2 > strlen( $tiff ) ) {
		return 1;
	}
	$count = $u16( $ifd );
	for ( $i = 0; $i < $count; $i++ ) {
		$entry = $ifd + 2 + $i * 12;
		if ( $entry + 12 > strlen( $tiff ) ) {
			break;
		}
		if ( 0x0112 === $u16( $entry ) ) {
			$value = $u16( $entry + 8 );
			return $value >= 1 && $value <= 8 ? $value : 1;
		}
	}
	return 1;
}

/**
 * An APP1 EXIF segment holding only the Orientation tag.
 */
function orientation_segment( int $orientation ): string {
	$tiff = "MM\x00\x2A" . pack( 'N', 8 ) . pack( 'n', 1 ) . pack( 'nnNn', 0x0112, 3, 1, $orientation ) . "\0\0" . pack( 'N', 0 );
	$body = "Exif\0\0" . $tiff;
	return "\xFF\xE1" . pack( 'n', strlen( $body ) + 2 ) . $body;
}

/**
 * PNG chunks without EXIF (eXIf), text (tEXt, zTXt, iTXt) and the modification time (tIME).
 */
function strip_png_meta( string $data ): ?string {
	$out = substr( $data, 0, 8 );
	$pos = 8;
	$len = strlen( $data );
	while ( $pos + 12 <= $len ) {
		$size  = unpack( 'N', substr( $data, $pos, 4 ) )[1];
		$type  = substr( $data, $pos + 4, 4 );
		$chunk = substr( $data, $pos, 12 + $size );
		if ( strlen( $chunk ) !== 12 + $size ) {
			return null;
		}
		$pos += 12 + $size;
		if ( ! in_array( $type, array( 'eXIf', 'tEXt', 'zTXt', 'iTXt', 'tIME' ), true ) ) {
			$out .= $chunk;
		}
		if ( 'IEND' === $type ) {
			return $out;
		}
	}
	return null;
}

/**
 * WebP chunks without EXIF and XMP, with the extended header's flags for them cleared.
 */
function strip_webp_meta( string $data ): ?string {
	$chunks = '';
	$pos    = 12;
	$len    = strlen( $data );
	while ( $pos + 8 <= $len ) {
		$type  = substr( $data, $pos, 4 );
		$size  = unpack( 'V', substr( $data, $pos + 4, 4 ) )[1];
		$chunk = substr( $data, $pos, 8 + $size + ( $size % 2 ) );
		if ( strlen( $chunk ) < 8 + $size ) {
			return null;
		}
		$pos += strlen( $chunk );
		if ( 'EXIF' === $type || 'XMP ' === $type ) {
			continue;
		}
		if ( 'VP8X' === $type ) {
			$chunk[8] = chr( ord( $chunk[8] ) & ~0x0C ); // EXIF (0x08) and XMP (0x04) present flags.
		}
		$chunks .= $chunk;
	}
	return 'RIFF' . pack( 'V', 4 + strlen( $chunks ) ) . 'WEBP' . $chunks;
}

/**
 * Photos uploaded before this was in place still carry their metadata: clean them once, the
 * original file and what WordPress read from it.
 */
add_action(
	'admin_init',
	static function () {
		if ( get_option( 'raplace_photos_cleaned' ) ) {
			return;
		}
		$reports = get_posts(
			array(
				'post_type'      => POST_TYPE,
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_key'       => 'raplace_photo', // phpcs:ignore WordPress.DB.SlowDBQuery -- runs once.
			)
		);
		foreach ( $reports as $report_id ) {
			foreach ( get_post_meta( $report_id, 'raplace_photo', false ) as $attachment_id ) {
				clean_photo( (int) $attachment_id );
			}
		}
		update_option( 'raplace_photos_cleaned', 1, false );
	}
);

/**
 * Strips an attachment's original and its main file, and empties the camera details WordPress
 * stored from them, keeping the orientation.
 */
function clean_photo( int $attachment_id ): void {
	if ( ! $attachment_id ) {
		return;
	}
	$files = array_unique( array_filter( array( wp_get_original_image_path( $attachment_id ), get_attached_file( $attachment_id ) ) ) );
	foreach ( $files as $file ) {
		if ( is_readable( $file ) ) {
			strip_photo_meta( $file );
		}
	}
	$meta = wp_get_attachment_metadata( $attachment_id );
	if ( is_array( $meta ) && ! empty( $meta['image_meta'] ) ) {
		foreach ( $meta['image_meta'] as $key => $value ) {
			if ( 'orientation' !== $key ) {
				$meta['image_meta'][ $key ] = is_array( $value ) ? array() : ( is_numeric( $value ) ? 0 : '' );
			}
		}
		wp_update_attachment_metadata( $attachment_id, $meta );
	}
}
