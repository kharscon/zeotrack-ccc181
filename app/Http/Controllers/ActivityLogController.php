<?php
namespace App\Http\Controllers;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
class ActivityLogController extends Controller {
 public function index(Request $request) {
  $data=$request->validate(['action'=>'nullable|string|max:100']);
  $query=DB::table('activity_logs');
  if(!empty($data['action'])) $query->where('action',$data['action']);
  $logs=$query->orderByDesc('id')->paginate(20)->withQueryString();
  $actions=DB::table('activity_logs')->distinct()->orderBy('action')->pluck('action');
  return view('activity.index',compact('logs','actions'));
 }
}
