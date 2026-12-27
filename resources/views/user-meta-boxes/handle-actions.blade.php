<div class="handle-actions hide-if-no-js">
    <button type="button" class="handle-order-higher" aria-disabled="false" aria-describedby="wpsp_user_meta_box-handle-order-higher-description">
        <span class="screen-reader-text">{{ wpsp_trans('Move up', null, true) }}</span>
        <span class="order-higher-indicator" aria-hidden="true"></span>
    </button>
    <span class="hidden" id="wpsp_user_meta_box-handle-order-higher-description">{{ wpsp_trans('Move :name up', ['name' => $id], true) }}</span>
    <button type="button" class="handle-order-lower" aria-disabled="false" aria-describedby="wpsp_user_meta_box-handle-order-lower-description">
        <span class="screen-reader-text">{{ wpsp_trans('Move down', null, true) }}</span>
        <span class="order-lower-indicator" aria-hidden="true"></span>
    </button>
    <span class="hidden" id="wpsp_user_meta_box-handle-order-lower-description">{{ wpsp_trans('Move :name down', ['name' => $id], true) }}</span>
    <button type="button" class="handlediv" aria-expanded="true">
        <span class="screen-reader-text">{{ wpsp_trans('Toggle panel: :name', ['name' => $id], true) }}</span>
        <span class="toggle-indicator" aria-hidden="true"></span>
    </button>
</div>