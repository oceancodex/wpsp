<?php

namespace WPSP\Tests\Support;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RecordSiteJob implements ShouldQueue {

	use Queueable;

	/** Site và URL mà mỗi job nhìn thấy khi chạy. */
	public static array $ran = [];

	public function __construct(public bool $fail = false) {}

	public function handle(): void {
		static::$ran[] = [get_current_blog_id(), url('/x'), config('app.url')];

		if ($this->fail) {
			throw new \RuntimeException('Job failed on purpose.');
		}
	}

}
