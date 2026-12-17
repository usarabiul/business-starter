<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

// Admin route permission (config/permissions.php)
//   permission:posts          => action from the {action} route param (create, update, delete ...)
//   permission:posts,list     => fixed action; on a list route a bulk "action"/"actionType" is checked too
//   permission:appsSetting,@type => action from the {type} route param
//   permission:@type         => module from the {type} route param (package content)
class PermissionMiddleware
{
    public function handle(Request $request, Closure $next, $module, $ability = null)
    {
        $user = $request->user();

        // permission:@type => module name from the {type} route param (package content types / terms)
        if(str_starts_with($module, '@')){
            $module = (string)$request->route(substr($module, 1));
        }

        if($ability === null){
            $ability = self::actionToAbility($module, $request->route('action'));
        }elseif(str_starts_with($ability, '@')){
            $ability = self::actionToAbility($module, $request->route(substr($ability, 1)));
        }elseif($ability === 'list' && ($bulk = $request->input('action') ?: $request->input('actionType'))){
            // bulk action submitted to a list page (1-4 = status/featured, 5 / delete = delete)
            $ability = self::actionToAbility($module, $bulk);
        }

        if(!$user || !$user->can($module.'.'.$ability)){
            $message = 'You do not have permission for this action.';
            if($request->expectsJson() || $request->ajax()){
                return response()->json(['success'=>false, 'message'=>$message], 403);
            }
            abort(403, $message);
        }

        return $next($request);
    }

    public static function actionToAbility($module, $action)
    {
        $action = (string)$action;
        $map = config('permissions.map.'.$module, []);

        if(isset($map[$action])) return $map[$action];
        if($action === '' || $action === 'view') return 'list';
        if($action === '5' || stripos($action, 'delete') !== false) return 'delete';
        if(isset($map['*'])) return $map['*'];

        // module whose actions are named after the param (appsSetting: general, mail ...)
        $actions = self::moduleActions($module);
        if(isset($actions[$action]) && !isset($actions['add'])) return $action;

        return 'add';
    }

    public static function moduleActions($module)
    {
        foreach(config('permissions.groups', []) as $modules){
            if(isset($modules[$module])) return $modules[$module][2];
        }
        return [];
    }
}
