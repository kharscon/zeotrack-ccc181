<?php
namespace App\Providers;
use App\Models\User;
use App\Models\SimulationRun;
use App\Models\ZeoliteModule;
use App\Models\CalibrationOffset;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
class AppServiceProvider extends ServiceProvider {
 public function register(): void {}
 private static function log(string $action, string $description): void {
  if (!auth()->check()) return;
  DB::table('activity_logs')->insert(['user_id'=>auth()->id(),'actor'=>auth()->user()->name,'action'=>$action,'description'=>$description,'created_at'=>now()]);
 }
 public function boot(): void {
  Gate::define('manage-system', fn(User $user): bool => $user->role === 'administrator');
  SimulationRun::created(fn($run)=>self::log('Simulation started', 'Run #'.$run->id.' — '.$run->scenario));
  SimulationRun::updated(function($run){ if($run->wasChanged('status') && $run->status === 'stopped') self::log('Simulation stopped','Run #'.$run->id); });
  ZeoliteModule::created(fn($m)=>self::log('Module created',$m->module_code));
  ZeoliteModule::updated(fn($m)=>self::log('Module updated',$m->module_code));
  ZeoliteModule::deleted(fn($m)=>self::log('Module deleted',$m->module_code));
  $calibration = fn($m)=>self::log('Calibration updated',$m->sensor_name.' '.$m->location.': slope '.$m->slope.', intercept '.$m->intercept);
  CalibrationOffset::created($calibration); CalibrationOffset::updated($calibration);
  User::updated(function($u){ if($u->wasChanged('role')) self::log('User role updated','User #'.$u->id.': '.$u->getOriginal('role').' → '.$u->role); });
 }
}
