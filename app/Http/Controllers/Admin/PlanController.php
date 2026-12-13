<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PlanRequest;
use App\Models\AdminAuditLog;
use App\Models\ChatSession;
use App\Models\Plan;
use App\Services\PlanCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PlanController extends Controller
{
    public function index(): View
    {
        return view('admin.plans.index', [
            'plans' => Plan::query()->orderBy('sort_order')->orderBy('id')->get(),
            'sessionCounts' => ChatSession::query()->selectRaw('session_type, COUNT(*) as c')->groupBy('session_type')->pluck('c', 'session_type'),
        ]);
    }

    public function create(): View
    {
        return view('admin.plans.form', ['plan' => new Plan(['sort_order' => (int) Plan::max('sort_order') + 1, 'message_limit' => 10])]);
    }

    public function store(PlanRequest $request, PlanCatalog $catalog): RedirectResponse
    {
        $data = $request->planData();
        $key = $request->validated()['key'];

        $plan = DB::transaction(function () use ($data, $key) {
            $plan = Plan::create([
                'key' => $key,
                'name' => $data['name'],
                'price_paise' => $data['price_paise'],
                'message_limit' => $data['message_limit'],
                'voice_turn_limit' => $data['voice_turn_limit'],
                'sort_order' => $data['sort_order'] ?? ((int) Plan::max('sort_order') + 1),
                'is_active' => true,
                'is_popular' => false,
            ]);
            if ($data['is_popular']) {
                $this->makePopular($plan);
            }

            return $plan;
        });

        $catalog->flush();
        AdminAuditLog::record('plan.created', "Created plan {$plan->name} ({$plan->key})", $plan, ['price_paise' => $plan->price_paise]);

        return redirect('/admin/plans')->with('status', "Plan “{$plan->name}” created.");
    }

    public function edit(Plan $plan): View
    {
        return view('admin.plans.form', ['plan' => $plan]);
    }

    public function update(PlanRequest $request, Plan $plan, PlanCatalog $catalog): RedirectResponse
    {
        $data = $request->planData();
        $wantsPopular = $data['is_popular'] && $plan->is_active; // archived plans can't be the popular one

        DB::transaction(function () use ($plan, $data, $wantsPopular) {
            $plan->fill([
                'name' => $data['name'],
                'price_paise' => $data['price_paise'],
                'message_limit' => $data['message_limit'],
                'voice_turn_limit' => $data['voice_turn_limit'],
                'sort_order' => $data['sort_order'] ?? $plan->sort_order,
            ]);
            $changes = [];
            foreach ($plan->getDirty() as $field => $new) {
                $changes[$field] = [$plan->getOriginal($field), $new];
            }
            $plan->save();

            if ($wantsPopular && ! $plan->is_popular) {
                $this->makePopular($plan);
                $changes['is_popular'] = [false, true];
            } elseif (! $wantsPopular && $plan->is_popular) {
                $plan->update(['is_popular' => false]);
                $changes['is_popular'] = [true, false];
            }

            if ($changes) {
                AdminAuditLog::record('plan.updated', "Updated plan {$plan->name} ({$plan->key})", $plan, ['changes' => $changes]);
            }
        });

        $catalog->flush();

        return redirect('/admin/plans')->with('status', "Plan “{$plan->name}” saved.");
    }

    public function archive(Plan $plan, PlanCatalog $catalog): RedirectResponse
    {
        if ($plan->is_active && Plan::where('is_active', true)->count() <= 1) {
            return back()->withErrors(['plan' => 'At least one plan must stay active.']);
        }

        $plan->update(['is_active' => false, 'is_popular' => false]);
        $catalog->flush();
        AdminAuditLog::record('plan.archived', "Archived plan {$plan->name} ({$plan->key})", $plan);

        return redirect('/admin/plans')->with('status', "Plan “{$plan->name}” archived. It is hidden from new purchases; past sessions are unchanged.");
    }

    public function restore(Plan $plan, PlanCatalog $catalog): RedirectResponse
    {
        $plan->update(['is_active' => true]);
        $catalog->flush();
        AdminAuditLog::record('plan.restored', "Restored plan {$plan->name} ({$plan->key})", $plan);

        return redirect('/admin/plans')->with('status', "Plan “{$plan->name}” is active again.");
    }

    private function makePopular(Plan $plan): void
    {
        Plan::where('id', '!=', $plan->id)->update(['is_popular' => false]);
        $plan->update(['is_popular' => true]);
    }
}
