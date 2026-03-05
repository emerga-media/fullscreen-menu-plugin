<?php
use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Background;
use Elementor\Repeater;

if ( ! defined( 'ABSPATH' ) ) exit;

class FEM_Menu_Widget extends Widget_Base {

	public function get_name()       { return 'fullscreen_menu'; }
	public function get_title()      { return esc_html__( 'Fullscreen Menu Emerga', 'fullscreen-menu' ); }
	public function get_icon()       { return 'fem-widget-icon'; }
	public function get_categories() { return array( 'general' ); }
	public function get_keywords()   { return array( 'menu', 'fullscreen', 'navigation', 'hamburger', 'overlay', 'emerga media' ); }

	protected function register_controls() {

		/* ────────────────────────────────────────────────────────
		 * CONTENT TAB
		 * ──────────────────────────────────────────────────────── */

		// ── Section: Menu ──────────────────────────────────────
		$this->start_controls_section( 'section_menu', array(
			'label' => esc_html__( 'Menu', 'fullscreen-menu' ),
		) );

		$menus   = wp_get_nav_menus();
		$options = array( '' => esc_html__( '— Select a menu —', 'fullscreen-menu' ) );
		foreach ( $menus as $menu ) {
			$options[ $menu->slug ] = esc_html( $menu->name );
		}

		$this->add_control( 'menu_select', array(
			'label'   => esc_html__( 'Navigation Menu', 'fullscreen-menu' ),
			'type'    => Controls_Manager::SELECT,
			'options' => $options,
		) );

		// ── Overlay open/close animation ──
		$this->add_control( 'overlay_animation', array(
			'label'     => esc_html__( 'Overlay Animation', 'fullscreen-menu' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'fade',
			'options'   => array(
				'fade'  => esc_html__( 'Fade', 'fullscreen-menu' ),
				'waves' => esc_html__( 'Waves', 'fullscreen-menu' ),
			),
			'separator' => 'before',
		) );

		// Wave accent colours (picked randomly on each open/close)
		$this->add_control( 'wave_color_1', array(
			'label'     => esc_html__( 'Wave Color 1', 'fullscreen-menu' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#de0d92',
			'condition' => array( 'overlay_animation' => 'waves' ),
		) );

		$this->add_control( 'wave_color_2', array(
			'label'     => esc_html__( 'Wave Color 2', 'fullscreen-menu' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#4d6dfa',
			'condition' => array( 'overlay_animation' => 'waves' ),
		) );

		$this->add_control( 'wave_color_3', array(
			'label'     => esc_html__( 'Wave Color 3', 'fullscreen-menu' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#99edcc',
			'condition' => array( 'overlay_animation' => 'waves' ),
		) );

		// ── Item entrance animation ──
		$this->add_control( 'text_animation', array(
			'label'     => esc_html__( 'Item Entrance', 'fullscreen-menu' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'slide',
			'options'   => array(
				'none'    => esc_html__( 'None',     'fullscreen-menu' ),
				'fade'    => esc_html__( 'Fade',     'fullscreen-menu' ),
				'slide'   => esc_html__( 'Slide Up', 'fullscreen-menu' ),
				'letters' => esc_html__( 'Letters',  'fullscreen-menu' ),
			),
			'separator' => 'before',
		) );

		$this->add_control( 'animation_duration', array(
			'label'     => esc_html__( 'Duration (s)', 'fullscreen-menu' ),
			'type'      => Controls_Manager::SLIDER,
			'default'   => array( 'size' => 0.6 ),
			'range'     => array( 'px' => array( 'min' => 0.1, 'max' => 2.0, 'step' => 0.05 ) ),
			'condition' => array( 'text_animation!' => 'none' ),
		) );

		$this->add_control( 'animation_stagger', array(
			'label'     => esc_html__( 'Stagger (s)', 'fullscreen-menu' ),
			'type'      => Controls_Manager::SLIDER,
			'default'   => array( 'size' => 0.08 ),
			'range'     => array( 'px' => array( 'min' => 0, 'max' => 0.5, 'step' => 0.01 ) ),
			'condition' => array( 'text_animation!' => 'none' ),
		) );

		$this->add_control( 'show_social', array(
			'label'     => esc_html__( 'Show Social Icons', 'fullscreen-menu' ),
			'type'      => Controls_Manager::SWITCHER,
			'separator' => 'before',
		) );

		$this->end_controls_section();

		// ── Section: Hamburger Button ───────────────────────────
		$this->start_controls_section( 'section_burger', array(
			'label' => esc_html__( 'Hamburger Button', 'fullscreen-menu' ),
		) );

		$this->add_control( 'burger_position', array(
			'label'   => esc_html__( 'Screen Position', 'fullscreen-menu' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'top-right',
			'options' => array(
				'top-right'    => esc_html__( 'Top Right',    'fullscreen-menu' ),
				'top-left'     => esc_html__( 'Top Left',     'fullscreen-menu' ),
				'bottom-right' => esc_html__( 'Bottom Right', 'fullscreen-menu' ),
				'bottom-left'  => esc_html__( 'Bottom Left',  'fullscreen-menu' ),
			),
		) );

		$this->add_control( 'burger_offset_v', array(
			'label'   => esc_html__( 'Vertical Offset (px)', 'fullscreen-menu' ),
			'type'    => Controls_Manager::SLIDER,
			'default' => array( 'size' => 30 ),
			'range'   => array( 'px' => array( 'min' => 0, 'max' => 200 ) ),
		) );

		$this->add_control( 'burger_offset_h', array(
			'label'   => esc_html__( 'Horizontal Offset (px)', 'fullscreen-menu' ),
			'type'    => Controls_Manager::SLIDER,
			'default' => array( 'size' => 30 ),
			'range'   => array( 'px' => array( 'min' => 0, 'max' => 200 ) ),
		) );

		$this->end_controls_section();

		// ── Section: Social Icons (conditional) ────────────────
		$this->start_controls_section( 'section_social', array(
			'label'     => esc_html__( 'Social Icons', 'fullscreen-menu' ),
			'condition' => array( 'show_social' => 'yes' ),
		) );

		$repeater = new Repeater();

		$repeater->add_control( 'social_icon', array(
			'label' => esc_html__( 'Icon', 'fullscreen-menu' ),
			'type'  => Controls_Manager::ICONS,
		) );

		$repeater->add_control( 'social_text', array(
			'label' => esc_html__( 'Label', 'fullscreen-menu' ),
			'type'  => Controls_Manager::TEXT,
		) );

		$repeater->add_control( 'social_link', array(
			'label'         => esc_html__( 'Link', 'fullscreen-menu' ),
			'type'          => Controls_Manager::URL,
			'show_external' => true,
			'default'       => array( 'url' => '' ),
		) );

		$this->add_control( 'social_list', array(
			'type'   => Controls_Manager::REPEATER,
			'fields' => $repeater->get_controls(),
		) );

		$this->end_controls_section();

		/* ────────────────────────────────────────────────────────
		 * STYLE TAB
		 * ──────────────────────────────────────────────────────── */

		// ── Style: Overlay ─────────────────────────────────────
		$this->start_controls_section( 'style_overlay', array(
			'label' => esc_html__( 'Overlay', 'fullscreen-menu' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		) );

		$this->add_group_control( Group_Control_Background::get_type(), array(
			'name'     => 'overlay_bg',
			'types'    => array( 'classic', 'gradient' ),
			'selector' => '{{WRAPPER}} .fem-overlay',
			'fields_options' => array(
				'background' => array( 'default' => 'classic' ),
				'color'      => array( 'default' => 'rgba(255,255,255,0.96)' ),
			),
		) );

		$this->add_control( 'overlay_blur', array(
			'label'     => esc_html__( 'Backdrop Blur (px)', 'fullscreen-menu' ),
			'type'      => Controls_Manager::SLIDER,
			'default'   => array( 'size' => 20 ),
			'range'     => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
			'selectors' => array( '{{WRAPPER}} .fem-overlay' => 'backdrop-filter: blur({{SIZE}}px); -webkit-backdrop-filter: blur({{SIZE}}px);' ),
		) );

		$this->add_control( 'overlay_transition', array(
			'label'     => esc_html__( 'Fade Transition (s)', 'fullscreen-menu' ),
			'type'      => Controls_Manager::SLIDER,
			'default'   => array( 'size' => 0.4 ),
			'range'     => array( 'px' => array( 'min' => 0.1, 'max' => 1.5, 'step' => 0.05 ) ),
			'selectors' => array( '{{WRAPPER}} .fem-overlay' => 'transition: opacity {{SIZE}}s, backdrop-filter {{SIZE}}s;' ),
			'condition' => array( 'overlay_animation' => 'fade' ),
		) );

		$this->end_controls_section();

		// ── Style: Hamburger ───────────────────────────────────
		$this->start_controls_section( 'style_burger', array(
			'label' => esc_html__( 'Hamburger', 'fullscreen-menu' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		) );

		$this->add_control( 'burger_size', array(
			'label'     => esc_html__( 'Button Size (px)', 'fullscreen-menu' ),
			'type'      => Controls_Manager::SLIDER,
			'default'   => array( 'size' => 44 ),
			'range'     => array( 'px' => array( 'min' => 24, 'max' => 100 ) ),
			'selectors' => array(
				'{{WRAPPER}} .fem-burger' => 'width: {{SIZE}}px; height: {{SIZE}}px;',
			),
		) );

		$this->add_control( 'burger_bar_thickness', array(
			'label'     => esc_html__( 'Bar Thickness (px)', 'fullscreen-menu' ),
			'type'      => Controls_Manager::SLIDER,
			'default'   => array( 'size' => 2 ),
			'range'     => array( 'px' => array( 'min' => 1, 'max' => 6 ) ),
			'selectors' => array(
				'{{WRAPPER}} .fem-burger span, {{WRAPPER}} .fem-burger span::before, {{WRAPPER}} .fem-burger span::after'
					=> 'height: {{SIZE}}px;',
			),
		) );

		$this->add_control( 'burger_color', array(
			'label'     => esc_html__( 'Bar Color', 'fullscreen-menu' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#000000',
			'selectors' => array(
				'{{WRAPPER}} .fem-burger span, {{WRAPPER}} .fem-burger span::before, {{WRAPPER}} .fem-burger span::after'
					=> 'background: {{VALUE}};',
			),
		) );

		$this->add_control( 'burger_color_active', array(
			'label'     => esc_html__( 'Bar Color (Active)', 'fullscreen-menu' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => array(
				'{{WRAPPER}} .fem-wrapper.active .fem-burger span::before, {{WRAPPER}} .fem-wrapper.active .fem-burger span::after'
					=> 'background: {{VALUE}};',
			),
		) );

		$this->end_controls_section();

		// ── Style: Menu Links ──────────────────────────────────
		$this->start_controls_section( 'style_links', array(
			'label' => esc_html__( 'Menu Links', 'fullscreen-menu' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		) );

		$this->add_group_control( Group_Control_Typography::get_type(), array(
			'name'     => 'menu_typography',
			'selector' => '{{WRAPPER}} .fem-overlay a',
		) );

		$this->add_control( 'menu_color', array(
			'label'     => esc_html__( 'Color', 'fullscreen-menu' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .fem-overlay a' => 'color: {{VALUE}};' ),
		) );

		$this->add_control( 'menu_color_hover', array(
			'label'     => esc_html__( 'Hover Color', 'fullscreen-menu' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .fem-overlay a:hover' => 'color: {{VALUE}};' ),
		) );

		$this->add_control( 'link_hover_underline', array(
			'label'        => esc_html__( 'Hover Underline Sweep', 'fullscreen-menu' ),
			'type'         => Controls_Manager::SWITCHER,
			'default'      => 'yes',
			'return_value' => 'yes',
			'separator'    => 'before',
			'selectors'    => array( '{{WRAPPER}} .fem-overlay a::after' => 'display: block;' ),
		) );

		$this->add_control( 'link_underline_color', array(
			'label'     => esc_html__( 'Underline Color', 'fullscreen-menu' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .fem-overlay a::after' => 'background: {{VALUE}};' ),
			'condition' => array( 'link_hover_underline' => 'yes' ),
		) );

		$this->add_responsive_control( 'menu_item_spacing', array(
			'label'     => esc_html__( 'Spacing Between Items', 'fullscreen-menu' ),
			'type'      => Controls_Manager::SLIDER,
			'default'   => array( 'size' => 8 ),
			'range'     => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
			'selectors' => array( '{{WRAPPER}} .fem-overlay li' => 'margin-bottom: {{SIZE}}px;' ),
			'separator' => 'before',
		) );

		$this->add_responsive_control( 'menu_link_padding', array(
			'label'      => esc_html__( 'Link Padding', 'fullscreen-menu' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => array( 'px', 'em' ),
			'selectors'  => array(
				'{{WRAPPER}} .fem-overlay a' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		) );

		$this->add_control( 'menu_align', array(
			'label'     => esc_html__( 'Alignment', 'fullscreen-menu' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => array(
				'left'   => array( 'title' => esc_html__( 'Left', 'fullscreen-menu' ),   'icon' => 'eicon-text-align-left' ),
				'center' => array( 'title' => esc_html__( 'Center', 'fullscreen-menu' ), 'icon' => 'eicon-text-align-center' ),
				'right'  => array( 'title' => esc_html__( 'Right', 'fullscreen-menu' ),  'icon' => 'eicon-text-align-right' ),
			),
			'default'   => 'center',
			'selectors' => array( '{{WRAPPER}} .fem-overlay ul' => 'text-align: {{VALUE}};' ),
		) );

		$this->end_controls_section();

		// ── Style: Social Icons ────────────────────────────────
		$this->start_controls_section( 'style_social', array(
			'label'     => esc_html__( 'Social Icons', 'fullscreen-menu' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => array( 'show_social' => 'yes' ),
		) );

		$this->add_control( 'social_icon_size', array(
			'label'     => esc_html__( 'Icon Size (px)', 'fullscreen-menu' ),
			'type'      => Controls_Manager::SLIDER,
			'default'   => array( 'size' => 18 ),
			'range'     => array( 'px' => array( 'min' => 10, 'max' => 60 ) ),
			'selectors' => array(
				'{{WRAPPER}} .fem-social i'   => 'font-size: {{SIZE}}px;',
				'{{WRAPPER}} .fem-social svg' => 'width: {{SIZE}}px; height: {{SIZE}}px;',
			),
		) );

		$this->add_control( 'social_color', array(
			'label'     => esc_html__( 'Color', 'fullscreen-menu' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .fem-social a' => 'color: {{VALUE}};' ),
		) );

		$this->add_control( 'social_color_hover', array(
			'label'     => esc_html__( 'Hover Color', 'fullscreen-menu' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .fem-social a:hover' => 'color: {{VALUE}};' ),
		) );

		$this->add_group_control( Group_Control_Typography::get_type(), array(
			'name'     => 'social_typography',
			'label'    => esc_html__( 'Label Typography', 'fullscreen-menu' ),
			'selector' => '{{WRAPPER}} .fem-social span',
		) );

		$this->add_control( 'social_gap', array(
			'label'     => esc_html__( 'Gap Between Items (px)', 'fullscreen-menu' ),
			'type'      => Controls_Manager::SLIDER,
			'default'   => array( 'size' => 40 ),
			'range'     => array( 'px' => array( 'min' => 0, 'max' => 120 ) ),
			'selectors' => array( '{{WRAPPER}} .fem-social' => 'gap: {{SIZE}}px;' ),
		) );

		$this->add_control( 'social_bottom_offset', array(
			'label'     => esc_html__( 'Distance From Bottom (px)', 'fullscreen-menu' ),
			'type'      => Controls_Manager::SLIDER,
			'default'   => array( 'size' => 60 ),
			'range'     => array( 'px' => array( 'min' => 0, 'max' => 200 ) ),
			'selectors' => array( '{{WRAPPER}} .fem-social' => 'bottom: {{SIZE}}px;' ),
		) );

		$this->end_controls_section();
	}

	protected function render() {
		if ( ! FEM_License::is_active() ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				$this->render_unlicensed_placeholder();
			}
			return;
		}

		$s = $this->get_settings_for_display();

		wp_enqueue_style( 'fem-css' );
		wp_enqueue_script( 'fem-js' );

		$uid          = wp_unique_id();
		$wrapper_id   = 'fem-' . esc_attr( $uid );
		$nav_id       = 'fem-nav-' . esc_attr( $uid );
		$animation    = esc_attr( $s['text_animation'] );
		$overlay_anim = esc_attr( isset( $s['overlay_animation'] ) ? $s['overlay_animation'] : 'fade' );
		$duration     = isset( $s['animation_duration']['size'] ) ? (float) $s['animation_duration']['size'] : 0.6;
		$stagger      = isset( $s['animation_stagger']['size'] ) ? (float) $s['animation_stagger']['size'] : 0.08;
		$position     = esc_attr( isset( $s['burger_position'] ) ? $s['burger_position'] : 'top-right' );
		$v_offset     = isset( $s['burger_offset_v']['size'] ) ? (int) $s['burger_offset_v']['size'] : 30;
		$h_offset     = isset( $s['burger_offset_h']['size'] ) ? (int) $s['burger_offset_h']['size'] : 30;

		// Explicit fallbacks ensure colors are always present even before settings are saved
		$c1 = ! empty( $s['wave_color_1'] ) ? $s['wave_color_1'] : '#de0d92';
		$c2 = ! empty( $s['wave_color_2'] ) ? $s['wave_color_2'] : '#4d6dfa';
		$c3 = ! empty( $s['wave_color_3'] ) ? $s['wave_color_3'] : '#99edcc';

		$wrapper_class = 'fem-wrapper';
		if ( 'waves' === $overlay_anim ) {
			$wrapper_class .= ' fem-mode-waves';
		}

		printf(
			'<div class="%s" id="%s" data-animation="%s" data-overlay-animation="%s" data-duration="%s" data-stagger="%s" data-position="%s" data-accent-colors="%s">',
			esc_attr( $wrapper_class ),
			esc_attr( $wrapper_id ),
			$animation,
			$overlay_anim,
			esc_attr( $duration ),
			esc_attr( $stagger ),
			$position,
			esc_attr( implode( ',', array( $c1, $c2, $c3 ) ) )
		);

		// Wave layer: SVG crest protrudes above the solid fill, creating the wave-shaped leading edge
		echo '<div class="fem-wave" aria-hidden="true">';
		echo '<svg class="fem-wave-crest" viewBox="0 0 1440 80" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">';
		echo '<path class="fem-wave-path" d="M0,80 C240,30 480,75 720,40 C960,5 1200,60 1440,20 L1440,80 Z"/>';
		echo '</svg>';
		echo '</div>';

		printf(
			'<button class="fem-burger" aria-expanded="false" aria-controls="%s" aria-label="%s" style="%s"><span></span></button>',
			esc_attr( $nav_id ),
			esc_attr__( 'Toggle navigation', 'fullscreen-menu' ),
			esc_attr( $this->burger_position_style( $position, $v_offset, $h_offset ) )
		);

		printf( '<nav class="fem-overlay" id="%s" aria-hidden="true">', esc_attr( $nav_id ) );

		if ( ! empty( $s['menu_select'] ) ) {
			wp_nav_menu( array(
				'menu'      => $s['menu_select'],
				'container' => false,
			) );
		}

		if ( 'yes' === $s['show_social'] && ! empty( $s['social_list'] ) ) {
			echo '<div class="fem-social">';
			foreach ( $s['social_list'] as $item ) {
				$url      = ! empty( $item['social_link']['url'] ) ? $item['social_link']['url'] : '#';
				$external = ! empty( $item['social_link']['is_external'] );
				$nofollow = ! empty( $item['social_link']['nofollow'] );
				$rel      = trim( 'noopener noreferrer' . ( $nofollow ? ' nofollow' : '' ) );
				$target   = $external ? ' target="_blank"' : '';

				printf( '<a href="%s" rel="%s"%s>', esc_url( $url ), esc_attr( $rel ), $target );
				\Elementor\Icons_Manager::render_icon( $item['social_icon'], array( 'aria-hidden' => 'true' ) );
				echo '<span>' . esc_html( $item['social_text'] ) . '</span>';
				echo '</a>';
			}
			echo '</div>';
		}

		echo '</nav>';
		echo '</div>';
	}

	private function render_unlicensed_placeholder() {
		printf(
			'<div class="fem-unlicensed">
				<img src="%s" width="40" height="40" alt="">
				<p><strong>%s</strong></p>
				<p>%s</p>
				<a href="%s" class="button button-primary">%s</a>
			</div>',
			esc_url( FEM_URL . 'assets/icon.svg' ),
			esc_html__( 'Fullscreen Menu', 'fullscreen-menu' ),
			esc_html__( 'A valid license key is required to render this widget.', 'fullscreen-menu' ),
			esc_url( admin_url( 'options-general.php?page=fem-license' ) ),
			esc_html__( 'Activate License →', 'fullscreen-menu' )
		);
	}

	private function burger_position_style( $position, $v, $h ) {
		switch ( $position ) {
			case 'top-left':
				return "top:{$v}px; left:{$h}px; right:auto; bottom:auto;";
			case 'bottom-right':
				return "bottom:{$v}px; right:{$h}px; top:auto; left:auto;";
			case 'bottom-left':
				return "bottom:{$v}px; left:{$h}px; top:auto; right:auto;";
			default: // top-right
				return "top:{$v}px; right:{$h}px; left:auto; bottom:auto;";
		}
	}
}
