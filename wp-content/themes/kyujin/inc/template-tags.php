<?php
/**
 * テンプレートで使う表示用の関数。
 */

defined( 'ABSPATH' ) || exit;

/** 金額を「25万円」「1,200円」の形にする */
function kyujin_format_yen( int $yen ): string {
	if ( $yen >= 10000 && 0 === $yen % 1000 ) {
		$man = $yen / 10000;
		return ( floor( $man ) == $man ? number_format( $man ) : number_format( $man, 1 ) ) . '万円';
	}
	return number_format( $yen ) . '円';
}

/** 給与の表示（例：月給 25万円〜30万円） */
function kyujin_salary_text( int $post_id ): string {
	$types = kyujin_salary_types();
	$type  = kyujin_get_field( $post_id, 'salary_type' );
	$min   = kyujin_get_field( $post_id, 'salary_min' );
	$max   = kyujin_get_field( $post_id, 'salary_max' );
	if ( '' === $min || ! isset( $types[ $type ] ) ) {
		return '';
	}
	$text = $types[ $type ] . ' ' . kyujin_format_yen( (int) $min ) . '〜';
	if ( '' !== $max && (int) $max > (int) $min ) {
		$text .= kyujin_format_yen( (int) $max );
	}
	return $text;
}

/** 分類の名前を「、」でつないで返す */
function kyujin_terms_text( int $post_id, string $taxonomy ): string {
	$terms = get_the_terms( $post_id, $taxonomy );
	return ( $terms && ! is_wp_error( $terms ) ) ? implode( '、', wp_list_pluck( $terms, 'name' ) ) : '';
}

/** 公開から7日以内なら NEW を付ける */
function kyujin_is_new( ?WP_Post $post = null ): bool {
	$post = get_post( $post );
	return $post && ( time() - get_post_time( 'U', true, $post ) ) < 7 * DAY_IN_SECONDS;
}

/** 検索フォームのセレクトボックス（分類） */
function kyujin_taxonomy_select( string $taxonomy, string $label, string $selected ): void {
	$terms = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false ) );
	echo '<label class="field"><span>' . esc_html( $label ) . '</span><select name="' . esc_attr( $taxonomy ) . '">';
	echo '<option value="">すべて</option>';
	foreach ( is_array( $terms ) ? $terms : array() as $term ) {
		echo '<option value="' . esc_attr( $term->slug ) . '"' . selected( $selected, $term->slug, false ) . '>' . esc_html( $term->name ) . '</option>';
	}
	echo '</select></label>';
}
