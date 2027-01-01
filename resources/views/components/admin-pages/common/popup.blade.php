<div class="popup-overlay" id="{{ $id ?? '' }}" style="display:none;">
	<div class="popup-outer">
		<div>
			<div class="meta-box-sortables ui-sortable">
				<div class="postbox mb-0">
					<div class="postbox-header">
						<h2 class="ui-sortable-handle" style="font-size: 14px; padding: 8px 12px; margin: 0; line-height: 1.4;">
							{!! $title !!}
						</h2>
						<div class="handle-actions">
							<button type="button" class="button-close-popup bg-transparent border-0 fw-bold fs-6 me-1" style="cursor:pointer;">
								✕
							</button>
						</div>
					</div>
					<div class="inside w-auto pt-1" style="max-height: 950px; margin: 6px 0 0; overflow: auto;">
						{!! $content !!}
					</div>
					<div class="postbox-footer bg-light border-top text-end" style="padding: 12px;">
						{!! $footer !!}
					</div>
				</div>
			</div>
		</div>
	</div>
</div>