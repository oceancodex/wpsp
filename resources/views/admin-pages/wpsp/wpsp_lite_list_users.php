<?php
/**
 * @var \WPSPCORELITE\App\View\View $this
 * @var \WPSPLITE\App\WordPress\ListTables\Users|null $table
 */
$this->extends('admin-pages.layout');
$this->section('title', wpsp_lite_trans('Users', null, true));
?>

<?php $this->section('content'); ?>
	<form method="GET">
		<input type="hidden" name="page" value="<?php echo esc_attr(wp_unslash($_GET['page'] ?? '')); ?>"/>
		<input type="hidden" name="tab" value="<?php echo esc_attr(wp_unslash($_GET['tab'] ?? '')); ?>"/>
		<?php
		$table?->prepare_items();
		$table?->views();
		$table?->search_box('Search', 'search_id');
		$table?->bulk_edit_form();
		$table?->display();
		?>
	</form>
<?php $this->endSection(); ?>
