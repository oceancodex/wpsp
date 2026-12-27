<div id="{{ $id }}"
     class="postbox
     {{ $isClosed ? 'closed' : '' }}
     {{ $isHidden ? 'hidden' : '' }}
     ">
    <div class="postbox-header">
        <h2 class="hndle ui-sortable-handle">
            {{ $title ?? 'Meta box title' }}
        </h2>
        <div class="handle-actions">
            <button type="button" class="handle-order-higher" aria-disabled="true" aria-describedby="{{ $id }}-handle-order-higher-description">
                <span class="screen-reader-text">{{ wpsp_trans('Move up', null, true) }}</span>
                <span class="order-higher-indicator" aria-hidden="true"></span>
            </button>
            <span class="hidden" id="{{ $id }}-handle-order-higher-description">{{ wpsp_trans('Move :name up', ['name' => $title ?? 'Meta box title'], true) }}</span>

            <button type="button" class="handle-order-lower" aria-disabled="false" aria-describedby="{{ $id }}-handle-order-lower-description">
                <span class="screen-reader-text">{{ wpsp_trans('Move down', null, true) }}</span>
                <span class="order-lower-indicator" aria-hidden="true"></span>
            </button>
            <span class="hidden" id="{{ $id }}-handle-order-lower-description">{{ wpsp_trans('Move :name down', ['name' => $title ?? 'Meta box title'], true) }}</span>

            <button type="button" class="handlediv" aria-expanded="true">
                <span class="screen-reader-text">{{ wpsp_trans('Toggle panel: :name', ['name' => $title ?? 'Meta box title'], true) }}</span>
                <span class="toggle-indicator" aria-hidden="true"></span>
            </button>
        </div>
    </div>
    <div class="inside w-auto mt-0 pt-0" style="padding: 12px;">
        {!! $content !!}
    </div>

	@if(isset($footer))
	<div class="postbox-footer">
		<div class="bg-light border-top" style="padding: 12px;">
			{!! $footer !!}
		</div>
	</div>
	@endif
</div>