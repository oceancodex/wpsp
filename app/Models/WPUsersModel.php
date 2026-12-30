<?php

namespace WPSP\App\Models;

//use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
//use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User as Authenticatable;
//use Illuminate\Auth\Authenticatable as AuthenticatableTrait;
use WPSP\App\Widen\Traits\ModelsTrait;
use WPSP\Funcs;

//class WPUsersModel extends Model implements Authenticatable {
#[Hidden(['user_pass', 'user_activation_key'])] // Không đưa mật khẩu đã băm và khoá đặt lại mật khẩu ra JSON.
class WPUsersModel extends Authenticatable {

//	use ModelsTrait, AuthenticatableTrait;
	use ModelsTrait;

	protected $connection                   = 'wp';
	protected $table                        = 'users';
	protected $primaryKey                   = 'ID';

//	protected $appends;
//	protected $attributeCastCache;
//	protected $attributes;
//	protected $casts;
//	protected $changes;
//	protected $classCastCache;
//	protected $dateFormat;
//	protected $dispatchesEvents;
//	protected $escapeWhenCastingToString;
//	protected $fillable                     = [];
//	protected $forceDeleting;
	protected $guarded                      = [];
//	protected $hidden                       = ['user_pass', 'user_activation_key'];
//	protected $keyType;
//	protected $observables;
//	protected $original;
//	protected $perPage;
//	protected $relations;
//	protected $touches;
//	protected $visible;
//	protected $with;
//	protected $withCount;

//	public    $exists;
//	public    $incrementing;
//	public    $preventsLazyLoading;
//	public    $timestamps;
//	public    $usesUniqueIds;
//	public    $wasRecentlyCreated;

//	public function getConnection() {
//		$connection = parent::getConnection();
//		$connection->setTablePrefix('wp_');
//		return $connection;
//	}

}
