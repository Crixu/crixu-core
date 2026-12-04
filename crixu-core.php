<?php
/**
 * Plugin Name: Crixu Core
 * Description: Prompt of the Day CPT, AI Co-Writing Block, ActivityPub & Webmention integration, Bulk Prompt Queue, and Gutenberg Highlighter format.
 * Version: 1.0.0
 * Author: Lucas Radke
 * Text Domain: crixu-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CRIXU_CORE_VERSION', '1.0.0' );
define( 'CRIXU_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'CRIXU_CORE_URL', plugin_dir_url( __FILE__ ) );

/**
 * 1. Register Prompt of the Day CPT + ActivityPub support
 */
add_action( 'init', function () {
	register_post_type( 'potd', [
		'labels' => [
			'name'          => __( 'Prompts of the Day', 'crixu-core' ),
			'singular_name' => __( 'Prompt of the Day', 'crixu-core' ),
			'add_new_item'  => __( 'Add New Prompt', 'crixu-core' ),
			'edit_item'     => __( 'Edit Prompt', 'crixu-core' ),
		],
		'public'       => true,
		'has_archive'  => true,
		'rewrite'      => [ 'slug' => 'prompts' ],
		'menu_icon'    => 'dashicons-lightbulb',
		'show_in_rest' => true,
		'supports'     => [ 'title', 'editor', 'excerpt', 'comments', 'custom-fields', 'activitypub' ],
	] );

	register_post_meta( 'potd', '_crixu_prompt_number', [
		'type'         => 'integer',
		'single'       => true,
		'show_in_rest' => true,
	] );

	// Register dynamic Prompt of the Day block
	register_block_type( 'crixu/prompt-of-the-day', [
		'api_version'     => 3,
		'attributes'      => [
			'useCurrentPost' => [
				'type'    => 'boolean',
				'default' => false,
			],
			'postId' => [
				'type'    => 'integer',
				'default' => 0,
			],
		],
		'render_callback' => 'crixu_render_potd_block',
	] );
} );

/**
 * Make sure ActivityPub treats `potd` as federatable post type
 */
add_filter( 'activitypub_post_types', function ( $post_types ) {
	if ( ! in_array( 'potd', $post_types, true ) ) {
		$post_types[] = 'potd';
	}
	return $post_types;
} );

/**
 * Enqueue frontend assets for Prompt of the Day block
 */
add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style(
		'crixu-potd-css',
		CRIXU_CORE_URL . 'assets/css/potd.css',
		[],
		CRIXU_CORE_VERSION
	);
	wp_enqueue_script(
		'crixu-potd-js',
		CRIXU_CORE_URL . 'assets/js/potd.js',
		[],
		CRIXU_CORE_VERSION,
		true
	);
} );

/**
 * Enqueue Gutenberg Highlighter format in Block Editor
 */
add_action( 'enqueue_block_editor_assets', function () {
	wp_enqueue_script(
		'crixu-editor-highlighter',
		CRIXU_CORE_URL . 'assets/js/editor-highlighter.js',
		[ 'wp-rich-text', 'wp-element', 'wp-block-editor', 'wp-components' ],
		CRIXU_CORE_VERSION,
		true
	);
} );

/**
 * Render Prompt of the Day block
 */
function crixu_render_potd_block( $attributes ) {
	$post = null;

	if ( ! empty( $attributes['useCurrentPost'] ) && is_singular( 'potd' ) ) {
		$post = get_queried_object();
	} elseif ( ! empty( $attributes['postId'] ) ) {
		$post = get_post( (int) $attributes['postId'] );
	} else {
		$latest = get_posts( [
			'post_type'      => 'potd',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'orderby'        => 'date',
			'order'          => 'DESC',
		] );
		if ( ! empty( $latest ) ) {
			$post = $latest[0];
		}
	}

	if ( ! $post ) {
		return '';
	}

	$question  = get_the_title( $post );
	$permalink = get_permalink( $post );
	$number    = (int) get_post_meta( $post->ID, '_crixu_prompt_number', true );
	$label     = $number > 0 ? sprintf( 'Prompt #%03d', $number ) : get_the_date( 'j M Y', $post );
	$answer    = wp_kses_post( wpautop( $post->post_content ) );
	$comments_count = get_comments_number( $post->ID );

	// Fediverse handle derived dynamically from site host
	$host   = wp_parse_url( home_url(), PHP_URL_HOST ) ?: 'crixu.blog';
	$handle = '@lucas@' . $host;

	$prompt_mastodon = sprintf(
		"I want to answer crixu.blog's Prompt of the Day: \"%s\"\n\nAsk me 3 short questions one by one to help me surface my own real opinion (not generic AI fluff). Then draft a concise 400-character Mastodon/Fediverse reply I can send to %s, and mention %s.",
		wp_strip_all_tags( $question ),
		$handle,
		$permalink
	);

	$prompt_blog = sprintf(
		"I want to write a short blog post answering crixu.blog's Prompt of the Day: \"%s\"\n\nInterview me with 3 focused questions first, one at a time. Then write a 250-word post in my own voice and include a link to %s so Webmention connects my post back to Lucas's thread.",
		wp_strip_all_tags( $question ),
		$permalink
	);

	ob_start();
	?>
	<section class="crixu-row crixu-potd-card" data-crixu-potd>
		<p class="crixu-margin-col"><?php echo esc_html( $label ); ?></p>
		<div class="crixu-content-col crixu-postit">
			<p class="crixu-potd-kicker">Prompt of the Day · AI Co-Write + ActivityPub</p>
			<h2 class="crixu-potd-type" style="margin-bottom:0;">
				<a href="<?php echo esc_url( $permalink ); ?>" style="text-decoration:none;"><?php echo esc_html( $question ); ?></a>
			</h2>
			<div class="crixu-potd-answer">
				<?php echo $answer; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>

			<div class="crixu-ai-panel crixu-no-type"
				data-prompt-mastodon="<?php echo esc_attr( $prompt_mastodon ); ?>"
				data-prompt-blog="<?php echo esc_attr( $prompt_blog ); ?>">
				<div class="crixu-ai-bar">
					<span class="crixu-ai-label">Answer with your AI:</span>
					<div class="crixu-fmt-group">
						<button class="crixu-fmt-btn is-active" type="button" data-fmt="mastodon">Fediverse Reply</button>
						<button class="crixu-fmt-btn" type="button" data-fmt="blog">Own Blog Post</button>
					</div>
				</div>
				<div class="crixu-ai-actions">
					<button class="crixu-act-btn is-primary" type="button" data-action="copy">📋 Copy Interview Prompt</button>
					<a class="crixu-act-btn" data-action="chatgpt" href="https://chatgpt.com/?q=<?php echo rawurlencode( $prompt_mastodon ); ?>" target="_blank" rel="noopener">ChatGPT ↗</a>
					<a class="crixu-act-btn" data-action="claude" href="https://claude.ai/new?q=<?php echo rawurlencode( $prompt_mastodon ); ?>" target="_blank" rel="noopener">Claude ↗</a>
					<a class="crixu-act-btn" href="<?php echo esc_url( $permalink . '#respond' ); ?>">
						🐘 <?php echo esc_html( $comments_count > 0 ? $comments_count . ' Replies' : 'Reply / Link' ); ?>
					</a>
				</div>
				<p class="crixu-ai-status" aria-live="polite"></p>
				<p class="crixu-ap-hint">Fediverse: Mention <code><?php echo esc_html( $handle ); ?></code> or link <a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $permalink ); ?></a> via Webmention.</p>
			</div>
		</div>
	</section>
	<?php
	return ob_get_clean();
}

/**
 * 2. Admin Page: Bulk Prompt Queue & Scheduler (Prompts -> Quick Queue)
 */
add_action( 'admin_menu', function () {
	add_submenu_page(
		'edit.php?post_type=potd',
		__( 'Quick Prompt Queue', 'crixu-core' ),
		__( 'Quick Queue', 'crixu-core' ),
		'edit_posts',
		'crixu-prompt-queue',
		'crixu_render_prompt_queue_page'
	);
} );

function crixu_render_prompt_queue_page() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return;
	}

	$notice = '';
	$error = '';
	$raw_lines = '';
	if ( isset( $_POST['crixu_queue_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['crixu_queue_nonce'] ) ), 'crixu_save_queue' ) ) {
		$raw_lines  = isset( $_POST['crixu_prompts_bulk'] ) ? wp_unslash( $_POST['crixu_prompts_bulk'] ) : '';
		$start_date = isset( $_POST['crixu_start_date'] ) ? sanitize_text_field( wp_unslash( $_POST['crixu_start_date'] ) ) : gmdate( 'Y-m-d' );
		$status_opt = isset( $_POST['crixu_status_opt'] ) && $_POST['crixu_status_opt'] === 'draft' ? 'draft' : 'schedule';

		$lines   = array_values( array_filter( array_map( 'trim', explode( "\n", $raw_lines ) ) ) );
		$created = 0;

		if ( 'schedule' === $status_opt ) {
			foreach ( $lines as $line ) {
				$parts = explode( '|', $line, 2 );
				if ( empty( trim( $parts[0] ) ) || ! isset( $parts[1] ) || '' === trim( $parts[1] ) ) {
					$error = 'Bitte für jede Frage eine Antwort nach | eintragen oder als Entwurf speichern.';
					break;
				}
			}
		}

		$existing_count = (int) wp_count_posts( 'potd' )->publish + (int) wp_count_posts( 'potd' )->future + (int) wp_count_posts( 'potd' )->draft;

		foreach ( $error ? [] : $lines as $idx => $line ) {
			$parts    = explode( '|', $line, 2 );
			$question = trim( $parts[0] );
			$answer   = isset( $parts[1] ) ? trim( $parts[1] ) : '';

			if ( '' === $question ) {
				continue;
			}

			$ts          = strtotime( $start_date . ' 08:00:00 +' . $idx . ' days' );
			$post_date   = gmdate( 'Y-m-d H:i:s', $ts );
			$post_status = ( 'draft' === $status_opt ) ? 'draft' : ( $ts > time() ? 'future' : 'publish' );

			$id = wp_insert_post( [
				'post_type'    => 'potd',
				'post_title'   => wp_strip_all_tags( $question ),
				'post_content' => wp_kses_post( $answer ),
				'post_status'  => $post_status,
				'post_date'    => $post_date,
			] );

			if ( $id && ! is_wp_error( $id ) ) {
				update_post_meta( $id, '_crixu_prompt_number', $existing_count + $created + 1 );
				$created++;
			}
		}

		if ( ! $error ) {
			$notice = sprintf( '%d Prompt(s) angelegt!', $created );
			$raw_lines = '';
		}
	}
	?>
	<div class="wrap">
		<h1>Quick Prompt Queue</h1>
		<p>Füge mehrere Prompts auf einmal hinzu (eine Zeile pro Tag). Optional kannst du mit <code>|</code> direkt deine Antwort anhängen: <code>Frage? | Meine Antwort</code>.</p>
		<?php if ( $error ) : ?>
			<div class="notice notice-error"><p><?php echo esc_html( $error ); ?></p></div>
		<?php endif; ?>
		<?php if ( $notice ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $notice ); ?></p></div>
		<?php endif; ?>
		<form method="post">
			<?php wp_nonce_field( 'crixu_save_queue', 'crixu_queue_nonce' ); ?>
			<table class="form-table">
				<tr>
					<th scope="row"><label for="crixu_start_date">Startdatum (08:00 Uhr)</label></th>
					<td><input type="date" id="crixu_start_date" name="crixu_start_date" value="<?php echo esc_attr( gmdate( 'Y-m-d', strtotime( '+1 day' ) ) ); ?>" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="crixu_status_opt">Modus</label></th>
					<td>
						<select id="crixu_status_opt" name="crixu_status_opt">
							<option value="schedule">Täglich einplanen (future) — ideal wenn Antworten schon drinstehen</option>
							<option value="draft">Als Entwurf anlegen (draft) — du beantwortest jeden Morgen frisch</option>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="crixu_prompts_bulk">Prompts (1 pro Zeile)</label></th>
					<td>
						<textarea id="crixu_prompts_bulk" name="crixu_prompts_bulk" rows="8" class="large-text" placeholder="What's one product rule you learned the hard way? | Never ship without explicit non-goals.&#10;Which browser tab has been open for 3 weeks?"><?php echo esc_textarea( $raw_lines ); ?></textarea>
					</td>
				</tr>
			</table>
			<?php submit_button( 'Prompts in Queue anlegen' ); ?>
		</form>
	</div>
	<?php
}

/**
 * 3. WP-CLI helper: `wp crixu add-prompt "Question" --answer="..." [--date="2026-12-05 08:00:00"]`
 */
if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command( 'crixu add-prompt', function ( $args, $assoc_args ) {
		$question = isset( $args[0] ) ? trim( $args[0] ) : '';
		if ( '' === $question ) {
			WP_CLI::error( 'Please pass a prompt question as the first argument.' );
		}
		$answer = $assoc_args['answer'] ?? '';
		$date   = $assoc_args['date'] ?? current_time( 'mysql' );
		$status = ( strtotime( $date ) > current_time( 'timestamp' ) ) ? 'future' : 'publish';

		$count = (int) wp_count_posts( 'potd' )->publish + (int) wp_count_posts( 'potd' )->future + (int) wp_count_posts( 'potd' )->draft;

		$id = wp_insert_post( [
			'post_type'    => 'potd',
			'post_title'   => wp_strip_all_tags( $question ),
			'post_content' => wp_kses_post( $answer ),
			'post_status'  => $status,
			'post_date'    => $date,
		] );

		if ( is_wp_error( $id ) ) {
			WP_CLI::error( $id->get_error_message() );
		}

		update_post_meta( $id, '_crixu_prompt_number', $count + 1 );
		WP_CLI::success( sprintf( 'Created Prompt #%03d (ID %d, status: %s)', $count + 1, $id, $status ) );
	} );
}
