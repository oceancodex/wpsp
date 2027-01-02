<?php
/**
 * @var $attributes array
 * @var $content    string
 * @var $block      \WP_Block
 *
 * PHP file to use when rendering the block type on the server to show on the front end.
 *
 * The following variables are exposed to the file:
 *     $attributes (array): The block attributes.
 *     $content (string): The block default content.
 *     $block (WP_Block): The block instance.
 *
 * @see https://github.com/WordPress/gutenberg/blob/trunk/docs/reference-guides/block-api/block-metadata.md#render
 */
?>
<div <?php echo get_block_wrapper_attributes(); ?>>
    <?php echo 'Custom block "' . $block->name . '" - frontend content<br/>'; ?>
    <?php echo 'Title attribute value: <strong>' . esc_html($attributes['title'] ?? '') . '</strong><br/>'; ?>
    <?php echo 'Test attribute value: <strong>' . esc_html($attributes['test'] ?? '') . '</strong>'; ?>
</div>
