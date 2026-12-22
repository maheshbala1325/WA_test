<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class WorkspaceRoutes
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('admin.dashboard.index')) {
            if (! auth()->guard('user')->check()) {
                return redirect()->route('admin.session.create');
            }

            $first = menu()->getItems('admin')->first();
            abort_unless($first, 403);

            return redirect()->to($first->getUrl());
        }

        if ($request->is(config('app.admin_path', 'admin'))) {
            return redirect()->route('admin.session.create');
        }

        abort_unless($request->routeIs(
            'krayin.home', 'privacy_policy', 'data_deletion',
            'super_admin.*',
            'admin.session.*', 'admin.auth.socialite.*', 'admin.forgot_password.*', 'admin.reset_password.*',
            'admin.user.account.*', 'admin.datagrid.*', 'admin.crm_notifications.*',
            'admin.whatsapp_dashboard.*', 'admin.whatsapp.*', 'admin.whatsapp_broadcast.*', 'admin.whatsapp_templates.*', 'admin.customer_database.*', 'whatsapp.webhook.*',
            'admin.settings.index', 'admin.settings.search', 'admin.settings.users.*',
            'admin.settings.groups.*', 'admin.settings.roles.*', 'admin.configuration.*'
        ), 404);

        return $next($request);
    }
}
