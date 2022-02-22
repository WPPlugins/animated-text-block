<?php
/**
 * Plugin Name: Animated Text Block - Gutenberg Block
 * Description: Apply animation on any text.
 * Version: 1.0.1
 * Author: bPlugins LLC
 * Author URI: http://bplugins.com
 * License: GPLv3
 * License URI: https://www.gnu.org/licenses/gpl-3.0.txt
 * Text Domain: animated-text
 */

// ABS PATH
if ( !defined( 'ABSPATH' ) ) { exit; }

// Constant
define( 'ATB_PLUGIN_VERSION', 'localhost' === $_SERVER['HTTP_HOST'] ? time() : '1.0.1' );
define( 'ATB_ASSETS_DIR', plugin_dir_url( __FILE__ ) . 'assets/' );

// Generate Styles
class ATBStyleGenerator {
    public static $styles = [];
    public static function addStyle( $selector, $styles ){
        if( array_key_exists( $selector, self::$styles ) ){
           self::$styles[$selector] = wp_parse_args( self::$styles[$selector], $styles );
        }else { self::$styles[$selector] = $styles; }
    }
    public static function renderStyle(){
        $output = '';
        foreach( self::$styles as $selector => $style ){
            $new = '';
            foreach( $style as $property => $value ){
                if( $value == '' ){ $new .= $property; }else { $new .= " $property: $value;"; }
            }
            $output .= "$selector { $new }";
        }
        return $output;
    }
}

// Animated Text Block
class ATBAnimatedTextBlock{
    protected static $_instance = null;

    function __construct(){
        add_action( 'enqueue_block_assets', [$this, 'enqueueBlockAssets'] );
        add_action( 'init', [$this, 'register'] );
    }

    public static function instance(){
        if( self::$_instance === null ){
            self::$_instance = new self();
        }
        return self::$_instance;
    }

    function enqueueBlockAssets(){
        wp_enqueue_style( 'animate', ATB_ASSETS_DIR . 'css/animate.min.css', [], '4.1.1' );
        wp_enqueue_script( 'textillate', ATB_ASSETS_DIR . 'js/jquery.textillate.min.js', [ 'jquery' ], ATB_PLUGIN_VERSION, true );
    }

    function register() {
        wp_register_style( 'atb-animated-text-editor-style', plugins_url( 'dist/editor.css', __FILE__ ), [ 'wp-edit-blocks' ], ATB_PLUGIN_VERSION ); // Backend Style
        wp_register_style( 'atb-animated-text-style', plugins_url( 'dist/style.css', __FILE__ ), [ 'wp-editor' ], ATB_PLUGIN_VERSION ); // Both Style

        register_block_type( __DIR__, [
            'editor_style'      => 'atb-animated-text-editor-style',
            'style'             => 'atb-animated-text-style',
            'render_callback'   => [$this, 'render']
        ] ); // Register Block

        wp_set_script_translations( 'atb-animated-text-editor-script', 'animated-text', plugin_dir_path( __FILE__ ) . 'languages' ); // Translate
    }

    function render( $attributes ){
        extract( $attributes );

        $animatedTextStyle = new ATBStyleGenerator(); // Generate Styles
        $animatedTextStyle::addStyle( "#atbAnimatedText-$cId .atbAnimatedText", [
            'text-align' => $textAlign,
            $background['styles'] ?? 'background-color: #0000;' => '',
            'padding' => $padding['styles'] ?? '15px 15px',
            $border['styles'] ?? 'border-radius: 5px;' => ''
        ] );
        $animatedTextStyle::addStyle( "#atbAnimatedText-$cId .atbAnimatedText .content", [
            $typography['styles'] ?? 'font-size: 22px;' => '',
            'color' => $color
        ] );

        $jsonData = wp_json_encode( [ 'loop' => $loop ?? true, 'animateIn' => $animateIn ?? 'char', 'inEffect' => $inEffect ?? 'fadeInLeftBig', 'inSequence' => $inSequence ?? 'default', 'outEffect' => $outEffect ?? 'rollOut', 'outSequence' => $outSequence ?? 'shuffle' ] );

        ob_start(); ?>
        <div class='wp-block-atb-animated-text <?php echo 'align' . esc_attr( $align ); ?>' id='atbAnimatedText-<?php echo esc_attr( $cId ) ?>' data-animate='<?php echo esc_attr( $jsonData ); ?>'>
            <style>@import url( <?php echo esc_url( $typography['googleFontLink'] ?? '' ); ?> ); <?php echo wp_kses( $animatedTextStyle::renderStyle(), [] ) ?></style>

            <div class='atbAnimatedText'>
                <p class='content'><?php echo wp_kses_post( $content ); ?></p>
            </div> <!-- Animated Text -->
        </div>

        <?php $animatedTextStyle::$styles = []; // Empty styles
        return ob_get_clean();
    } // Render
}
ATBAnimatedTextBlock::instance();