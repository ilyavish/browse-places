<?php
/**
 * Plugin Name: Browse Places
 * Description: SEO-friendly, mobile-friendly place browser for hierarchical WordPress taxonomies.
 * Version: 1.2.0
 * Author: Codex
 * License: GPL-2.0-or-later
 * Text Domain: browse-places
 */

if (!defined('ABSPATH')) {
	exit;
}

final class Browse_Places_Plugin {
	const VERSION = '1.2.0';
	const DEFAULT_FEATURED = 'usa,canada,mexico,uk,italy,france,japan,spain,iceland,greece,portugal,germany';
	const SHORTCODE = 'browse_places';

	public function __construct() {
		add_action('wp_enqueue_scripts', array($this, 'register_assets'));
		add_shortcode(self::SHORTCODE, array($this, 'render_shortcode'));
		add_action('widgets_init', array($this, 'register_widget'));
	}

	public function register_assets() {
		$base_url = plugin_dir_url(__FILE__);

		wp_register_style(
			'browse-places',
			$base_url . 'assets/browse-places.css',
			array(),
			self::VERSION
		);

		wp_register_script(
			'browse-places',
			$base_url . 'assets/browse-places.js',
			array(),
			self::VERSION,
			true
		);
	}

	public function register_widget() {
		register_widget('Browse_Places_Widget');
	}

	public function render_shortcode($atts) {
		$atts = shortcode_atts(
			array(
				'title' => __('Browse Places', 'browse-places'),
				'taxonomy' => 'category',
				'featured' => self::DEFAULT_FEATURED,
				'hide_roots' => '',
				'max_depth' => 2,
				'hide_empty' => true,
				'show_search' => true,
				'show_counts' => true,
				'popular_label' => __('Popular', 'browse-places'),
				'all_label' => __('All Places', 'browse-places'),
				'browse_label' => __('Browse all places', 'browse-places'),
				'view_label' => __('View all', 'browse-places'),
				'quick_count' => 8,
			),
			$atts,
			self::SHORTCODE
		);

		$taxonomy = sanitize_key($atts['taxonomy']);
		if (!taxonomy_exists($taxonomy)) {
			return '';
		}

		$terms = get_terms(
			array(
				'taxonomy' => $taxonomy,
				'hide_empty' => $this->to_bool($atts['hide_empty']),
			)
		);

		if (is_wp_error($terms) || empty($terms)) {
			return '';
		}

		wp_enqueue_style('browse-places');
		wp_enqueue_script('browse-places');

		$terms_by_id = array();
		foreach ($terms as $term) {
			$terms_by_id[(int) $term->term_id] = $term;
		}

		$tree = $this->build_tree($terms);
		$featured_slugs = $this->parse_slug_list($atts['featured']);
		$hidden_root_slugs = $this->parse_slug_list($atts['hide_roots']);
		$top_level_terms = $this->promote_hidden_roots($tree, $hidden_root_slugs);
		$featured_terms = $this->terms_from_slugs($featured_slugs, $terms_by_id);
		$quick_count = max(1, (int) $atts['quick_count']);
		$quick_terms = !empty($featured_terms) ? $featured_terms : array_slice($top_level_terms, 0, $quick_count);
		$max_depth = max(1, (int) $atts['max_depth']);
		$show_counts = $this->to_bool($atts['show_counts']);
		$show_search = $this->to_bool($atts['show_search']);
		$instance_id = 'browse-places-' . wp_generate_uuid4();

		ob_start();
		?>
		<nav id="<?php echo esc_attr($instance_id); ?>" class="browse-places browse-places--compact" aria-label="<?php echo esc_attr($atts['title']); ?>">
			<?php if (!empty($atts['title'])) : ?>
				<h2 class="browse-places__title"><?php echo esc_html($atts['title']); ?></h2>
			<?php endif; ?>

			<?php if (!empty($quick_terms)) : ?>
				<section class="browse-places__section" aria-labelledby="<?php echo esc_attr($instance_id . '-popular'); ?>">
					<h3 id="<?php echo esc_attr($instance_id . '-popular'); ?>" class="browse-places__section-title"><?php echo esc_html($atts['popular_label']); ?></h3>
					<ul class="browse-places__quick-list">
						<?php foreach ($quick_terms as $term) : ?>
							<?php $this->render_quick_item($term, $show_counts); ?>
						<?php endforeach; ?>
					</ul>
				</section>
			<?php endif; ?>

			<details class="browse-places__panel">
				<summary class="browse-places__panel-summary">
					<span><?php echo esc_html($atts['browse_label']); ?></span>
					<span class="browse-places__panel-count"><?php echo esc_html(number_format_i18n(count($top_level_terms))); ?></span>
				</summary>
				<div class="browse-places__panel-body">
					<?php if ($show_search) : ?>
						<label class="browse-places__search">
							<span class="screen-reader-text"><?php esc_html_e('Search places', 'browse-places'); ?></span>
							<input type="search" placeholder="<?php esc_attr_e('Search countries, states, cities', 'browse-places'); ?>" autocomplete="off" data-browse-places-search>
						</label>
					<?php endif; ?>

					<section class="browse-places__section" aria-labelledby="<?php echo esc_attr($instance_id . '-all'); ?>">
						<h3 id="<?php echo esc_attr($instance_id . '-all'); ?>" class="screen-reader-text"><?php echo esc_html($atts['all_label']); ?></h3>
						<ul class="browse-places__list">
							<?php foreach ($top_level_terms as $term) : ?>
								<?php $this->render_term_item($term, $tree, $max_depth, $show_counts, $atts['view_label'], 1); ?>
							<?php endforeach; ?>
						</ul>
					</section>
				</div>
			</details>
		</nav>
		<?php

		return trim(ob_get_clean());
	}

	private function render_quick_item($term, $show_counts) {
		$link = get_term_link($term);

		if (is_wp_error($link)) {
			return;
		}
		?>
		<li class="browse-places__quick-item">
			<a class="browse-places__quick-link" href="<?php echo esc_url($link); ?>">
				<span class="browse-places__name"><?php echo esc_html($term->name); ?></span>
				<?php $this->render_count($term, $show_counts); ?>
			</a>
		</li>
		<?php
	}

	private function render_term_item($term, $tree, $max_depth, $show_counts, $view_label, $depth) {
		$term_id = (int) $term->term_id;
		$children = isset($tree[$term_id]) ? $tree[$term_id] : array();
		$has_children = !empty($children) && $depth < $max_depth;
		$link = get_term_link($term);

		if (is_wp_error($link)) {
			return;
		}
		?>
		<li class="browse-places__item" data-browse-places-item data-label="<?php echo esc_attr(strtolower($term->name . ' ' . $term->slug)); ?>">
			<?php if ($has_children) : ?>
				<details class="browse-places__details">
					<summary class="browse-places__summary">
						<span class="browse-places__name"><?php echo esc_html($term->name); ?></span>
						<?php $this->render_count($term, $show_counts); ?>
					</summary>
					<a class="browse-places__view" href="<?php echo esc_url($link); ?>"><?php echo esc_html($view_label); ?> <?php echo esc_html($term->name); ?></a>
					<ul class="browse-places__list browse-places__list--nested">
						<?php foreach ($children as $child) : ?>
							<?php $this->render_term_item($child, $tree, $max_depth, $show_counts, $view_label, $depth + 1); ?>
						<?php endforeach; ?>
					</ul>
				</details>
			<?php else : ?>
				<a class="browse-places__link" href="<?php echo esc_url($link); ?>">
					<span class="browse-places__name"><?php echo esc_html($term->name); ?></span>
					<?php $this->render_count($term, $show_counts); ?>
				</a>
			<?php endif; ?>
		</li>
		<?php
	}

	private function render_count($term, $show_counts) {
		if (!$show_counts) {
			return;
		}
		?>
		<span class="browse-places__count" aria-label="<?php echo esc_attr(sprintf(_n('%s place', '%s places', (int) $term->count, 'browse-places'), number_format_i18n((int) $term->count))); ?>">
			<?php echo esc_html(number_format_i18n((int) $term->count)); ?>
		</span>
		<?php
	}

	private function build_tree($terms) {
		$tree = array();

		foreach ($terms as $term) {
			$parent = (int) $term->parent;
			if (!isset($tree[$parent])) {
				$tree[$parent] = array();
			}
			$tree[$parent][] = $term;
		}

		foreach ($tree as &$siblings) {
			usort(
				$siblings,
				function ($a, $b) {
					return strcasecmp($a->name, $b->name);
				}
			);
		}

		return $tree;
	}

	private function promote_hidden_roots($tree, $hidden_root_slugs) {
		$roots = isset($tree[0]) ? $tree[0] : array();
		if (empty($hidden_root_slugs)) {
			return $roots;
		}

		$hidden_lookup = array_fill_keys($hidden_root_slugs, true);
		$promoted = array();

		foreach ($roots as $root) {
			if (isset($hidden_lookup[$root->slug])) {
				$children = isset($tree[(int) $root->term_id]) ? $tree[(int) $root->term_id] : array();
				$promoted = array_merge($promoted, $children);
				continue;
			}

			$promoted[] = $root;
		}

		usort(
			$promoted,
			function ($a, $b) {
				return strcasecmp($a->name, $b->name);
			}
		);

		return $promoted;
	}

	private function terms_from_slugs($requested_terms, $terms_by_id) {
		if (empty($requested_terms)) {
			return array();
		}

		$terms_by_key = array();
		foreach ($terms_by_id as $term) {
			$aliases = array_merge(
				array($term->slug, $term->name),
				$this->term_aliases($term)
			);

			foreach ($aliases as $alias) {
				$key = sanitize_title($alias);
				if (!empty($key) && !isset($terms_by_key[$key])) {
					$terms_by_key[$key] = $term;
				}
			}
		}

		$terms = array();
		$seen = array();
		foreach ($requested_terms as $requested_term) {
			$key = sanitize_title($requested_term);
			if (isset($terms_by_key[$key])) {
				$term_id = (int) $terms_by_key[$key]->term_id;
				if (!isset($seen[$term_id])) {
					$terms[] = $terms_by_key[$key];
					$seen[$term_id] = true;
				}
			}
		}

		return $terms;
	}

	private function term_aliases($term) {
		$slug = sanitize_title($term->slug);
		$name = sanitize_title($term->name);
		$usa_keys = array(
			'usa',
			'us',
			'u-s',
			'u-s-a',
			'united-states',
			'united-states-of-america',
			'america',
		);

		if (in_array($slug, $usa_keys, true) || in_array($name, $usa_keys, true)) {
			return $usa_keys;
		}

		return array();
	}

	private function parse_slug_list($value) {
		if (empty($value)) {
			return array();
		}

		$slugs = array_map('sanitize_title', array_map('trim', explode(',', $value)));
		return array_values(array_filter($slugs));
	}

	private function to_bool($value) {
		return filter_var($value, FILTER_VALIDATE_BOOLEAN);
	}
}

class Browse_Places_Widget extends WP_Widget {
	public function __construct() {
		parent::__construct(
			'browse_places_widget',
			__('Browse Places', 'browse-places'),
			array('description' => __('SEO-friendly place browser for sidebars.', 'browse-places'))
		);
	}

	public function widget($args, $instance) {
		$title = !empty($instance['title']) ? $instance['title'] : __('Browse Places', 'browse-places');
		$taxonomy = !empty($instance['taxonomy']) ? $instance['taxonomy'] : 'category';
		$featured = isset($instance['featured']) && $instance['featured'] !== '' ? $instance['featured'] : Browse_Places_Plugin::DEFAULT_FEATURED;
		$hide_roots = !empty($instance['hide_roots']) ? $instance['hide_roots'] : '';

		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo do_shortcode(
			sprintf(
				'[%s title="%s" taxonomy="%s" featured="%s" hide_roots="%s"]',
				Browse_Places_Plugin::SHORTCODE,
				esc_attr($title),
				esc_attr($taxonomy),
				esc_attr($featured),
				esc_attr($hide_roots)
			)
		);
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	public function form($instance) {
		$title = isset($instance['title']) ? $instance['title'] : __('Browse Places', 'browse-places');
		$taxonomy = isset($instance['taxonomy']) ? $instance['taxonomy'] : 'category';
		$featured = isset($instance['featured']) ? $instance['featured'] : Browse_Places_Plugin::DEFAULT_FEATURED;
		$hide_roots = isset($instance['hide_roots']) ? $instance['hide_roots'] : '';
		?>
		<p>
			<label for="<?php echo esc_attr($this->get_field_id('title')); ?>"><?php esc_html_e('Title:', 'browse-places'); ?></label>
			<input class="widefat" id="<?php echo esc_attr($this->get_field_id('title')); ?>" name="<?php echo esc_attr($this->get_field_name('title')); ?>" type="text" value="<?php echo esc_attr($title); ?>">
		</p>
		<p>
			<label for="<?php echo esc_attr($this->get_field_id('taxonomy')); ?>"><?php esc_html_e('Taxonomy:', 'browse-places'); ?></label>
			<input class="widefat" id="<?php echo esc_attr($this->get_field_id('taxonomy')); ?>" name="<?php echo esc_attr($this->get_field_name('taxonomy')); ?>" type="text" value="<?php echo esc_attr($taxonomy); ?>">
		</p>
		<p>
			<label for="<?php echo esc_attr($this->get_field_id('featured')); ?>"><?php esc_html_e('Featured term slugs:', 'browse-places'); ?></label>
			<input class="widefat" id="<?php echo esc_attr($this->get_field_id('featured')); ?>" name="<?php echo esc_attr($this->get_field_name('featured')); ?>" type="text" value="<?php echo esc_attr($featured); ?>" placeholder="united-states,italy,france">
		</p>
		<p>
			<label for="<?php echo esc_attr($this->get_field_id('hide_roots')); ?>"><?php esc_html_e('Hide root slugs:', 'browse-places'); ?></label>
			<input class="widefat" id="<?php echo esc_attr($this->get_field_id('hide_roots')); ?>" name="<?php echo esc_attr($this->get_field_name('hide_roots')); ?>" type="text" value="<?php echo esc_attr($hide_roots); ?>" placeholder="africa,asia,europe,north-america">
		</p>
		<?php
	}

	public function update($new_instance, $old_instance) {
		return array(
			'title' => sanitize_text_field($new_instance['title']),
			'taxonomy' => sanitize_key($new_instance['taxonomy']),
			'featured' => sanitize_text_field($new_instance['featured']),
			'hide_roots' => sanitize_text_field($new_instance['hide_roots']),
		);
	}
}

new Browse_Places_Plugin();
