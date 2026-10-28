<?php
/**
 * @package unitone-bbpress-integrator
 */

class BuiltBlocksTest extends WP_UnitTestCase {

	/**
	 * Render blocks in the front-end context.
	 */
	public function set_up() {
		parent::set_up();
		set_current_screen( 'front' );
		wp_set_current_user( 0 );
	}

	/**
	 * Built metadata registers dynamic blocks and their editor dependencies.
	 */
	public function test_built_blocks_register_editor_scripts() {
		foreach ( array( 'login', 'search', 'stats', 'topics' ) as $name ) {
			$block = WP_Block_Type_Registry::get_instance()->get_registered( 'unitone-bbpress-integrator/' . $name );
			$this->assertInstanceOf( WP_Block_Type::class, $block );
			$this->assertTrue( $block->is_dynamic() );
			$this->assertCount( 1, $block->editor_script_handles );
			$script = wp_scripts()->registered[ $block->editor_script_handles[0] ];
			$this->assertStringContainsString( '/dist/blocks/' . $name . '/index.js', $script->src );
			$this->assertContains( 'wp-blocks', $script->deps );
			$this->assertContains( 'react-jsx-runtime', $script->deps );
		}
	}

	/**
	 * The copied login template renders the form and escapes its title.
	 */
	public function test_login_block_renders_logged_out_form() {
		$html = render_block(
			array(
				'blockName' => 'unitone-bbpress-integrator/login',
				'attrs'     => array( 'title' => '<strong>Sign in</strong>' ),
			)
		);
		$this->assertStringContainsString( 'class="bbp-login-form"', $html );
		$this->assertStringContainsString( 'name="log"', $html );
		$this->assertStringContainsString( 'name="pwd"', $html );
		$this->assertStringContainsString( '&lt;strong&gt;Sign in&lt;/strong&gt;', $html );
	}

	/**
	 * The copied search template integrates with bbPress templates.
	 */
	public function test_search_block_renders_forum_search() {
		$html = render_block( array( 'blockName' => 'unitone-bbpress-integrator/search', 'attrs' => array() ) );
		$this->assertStringContainsString( 'unitone-bbpress-integrator-search', $html );
		$this->assertStringContainsString( 'name="bbp_search"', $html );
	}

	/**
	 * The copied topics template displays a public topic and its permalink.
	 */
	public function test_topics_block_renders_public_topic() {
		$forum_id = bbp_insert_forum( array( 'post_title' => 'Build compatibility forum' ) );
		$topic_id = bbp_insert_topic(
			array( 'post_title' => 'Build compatibility topic', 'post_parent' => $forum_id ),
			array( 'forum_id' => $forum_id )
		);
		$html = render_block( array( 'blockName' => 'unitone-bbpress-integrator/topics', 'attrs' => array() ) );
		$this->assertStringContainsString( 'Build compatibility topic', $html );
		$this->assertStringContainsString( esc_url( bbp_get_topic_permalink( $topic_id ) ), $html );
	}
}
