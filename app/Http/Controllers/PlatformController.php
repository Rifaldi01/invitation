<?php

namespace App\Http\Controllers;

use App\Models\InvitationTemplate;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\WeddingInvitation;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PlatformController extends Controller
{
    private function allow(Request $request, array $roles): void
    {
        abort_unless(in_array($request->user()->role, $roles, true), 403);
    }

    public function admin(Request $request)
    {
        $this->allow($request, ['admin', 'admin_master']);
        $users = User::latest()->take(100)->get();
        $plans = SubscriptionPlan::orderBy('price')->get();
        $stats = ['users' => User::count(), 'invitations' => WeddingInvitation::count(), 'published' => WeddingInvitation::where('status', 'published')->count()];

        return view('admin.dashboard', compact('users', 'plans', 'stats'));
    }

    public function updateUser(Request $request, User $user)
    {
        $this->allow($request, ['admin', 'admin_master']);
        abort_if($user->role === 'admin_master' && $request->user()->role !== 'admin_master', 403);
        $data = $request->validate(['status' => ['required', 'in:active,suspended,blocked'], 'role' => ['sometimes', 'in:user,admin,admin_master'], 'plan_id' => ['nullable', 'exists:subscription_plans,id']]);
        if ($request->user()->role !== 'admin_master') {
            unset($data['role']);
        }
        $planId = $data['plan_id'] ?? null;
        unset($data['plan_id']);
        $user->update($data);
        if ($planId) {
            $plan = SubscriptionPlan::findOrFail($planId);
            \DB::table('user_subscriptions')->where('user_id', $user->id)->where('status', 'active')->update(['status' => 'replaced', 'updated_at' => now()]);
            $end = now()->addDays($plan->duration_days);
            if ($plan->duration_months > 0) {
                $end = now()->addMonths($plan->duration_months);
            }
            \DB::table('user_subscriptions')->insert(['user_id' => $user->id, 'plan_id' => $plan->id, 'status' => 'active', 'starts_at' => now(), 'ends_at' => $end, 'created_at' => now(), 'updated_at' => now()]);
        }

        return back()->with('success', 'Akun dan paket pengguna diperbarui.');
    }

    public function updatePlan(Request $request, SubscriptionPlan $plan)
    {
        $this->allow($request, ['admin', 'admin_master']);
        $data = $request->validate(['duration_days' => ['required', 'integer', 'min:1', 'max:3650'], 'duration_months' => ['required', 'integer', 'min:0', 'max:60'], 'template_limit' => ['required', 'integer', 'min:0', 'max:1000'], 'price' => ['required', 'numeric', 'min:0'], 'premium_templates' => ['required', 'boolean'], 'is_active' => ['required', 'boolean']]);
        $plan->update($data);

        return back()->with('success', 'Paket langganan berhasil diperbarui.');
    }

    public function master(Request $request)
    {
        $this->allow($request, ['admin_master']);
        $templates = InvitationTemplate::latest()->get();

        return view('master.dashboard', compact('templates'));
    }

    public function saveTemplate(Request $request, ?InvitationTemplate $template = null)
    {
        $this->allow($request, ['admin_master']);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'], 'category' => ['required', 'string', 'max:50'],
            'is_premium' => ['required', 'boolean'], 'is_published' => ['required', 'boolean'],
            'schema_json' => ['required', 'string'],
        ]);
        $slug = Str::slug($data['name']);
        $query = InvitationTemplate::where('slug', $slug);
        if ($template?->exists) {
            $query->whereKeyNot($template->id);
        }
        if ($query->exists()) {
            $slug .= '-'.Str::lower(Str::random(5));
        }
        InvitationTemplate::updateOrCreate(['id' => $template?->id], [
            'name' => $data['name'], 'slug' => $slug, 'category' => $data['category'],
            'is_premium' => $data['is_premium'], 'is_published' => $data['is_published'],
            'schema' => ['sections' => json_decode($data['schema_json'], true, 512, JSON_THROW_ON_ERROR)], 'created_by' => $request->user()->id,
        ]);

        return redirect()->route('master.dashboard')->with('success', 'Template berhasil disimpan.');
    }

    public function deleteTemplate(Request $request, InvitationTemplate $template)
    {
        $this->allow($request, ['admin_master']);
        abort_if($template->invitations()->exists(), 422, 'Template sedang digunakan oleh undangan.');
        $template->delete();

        return back()->with('success', 'Template dihapus.');
    }
}
