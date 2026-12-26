<?php

namespace WPSP\App\WordPress\Customizers\customize_demo\Controls;

use WPSP\Funcs;

// WordPress chỉ nạp lớp cha này trong màn hình Customizer. Bỏ qua khi chưa có, để những package quét
// mọi lớp trong app/ (vd: spatie/laravel-event-sourcing) không làm sập site.
if (!class_exists('\WP_Customize_Control')) return;

class ExampleControl extends \WP_Customize_Control {

	/*public function render_content() {
		?>
		<label for="_customize-input-<?php echo $this->id; ?>" class="customize-control-title"><?php echo esc_html($this->label); ?> (Legacy)</label>
		<span class="description customize-control-description"><?php echo esc_html($this->description); ?></span>
		<input id="_customize-input-<?php echo $this->id; ?>" type="text" <?php $this->link(); ?> value="<?php echo esc_attr($this->value()); ?>"/>
		<?php
	}*/

	public function render_content() {
		echo Funcs::view('customizers.customize_demo.controls.example-control', ['control' => $this]);
	}

}