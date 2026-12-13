<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SubscriptionPlanRequest;
use App\Models\AdminAuditLog;
use App\Models\SubscriptionPlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Display-only subscription cards on /pricing. No billing is attached to them yet. */
class SubscriptionPlanController extends Controller
{
    public function index(): View
    {
        return view('admin.subscription-plans.index', [
            'plans' => SubscriptionPlan::query()->orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.subscription-plans.form', [
            'plan' => new SubscriptionPlan(['sort_order' => (int) SubscriptionPlan::max('sort_order') + 1, 'is_active' => true, 'features' => []]),
        ]);
    }

    public function store(SubscriptionPlanRequest $request): RedirectResponse
    {
        $data = $request->planData();

        $plan = DB::transaction(function () use ($data) {
            $plan = SubscriptionPlan::create([
                'name' => $data['name'],
                'price_paise' => $data['price_paise'],
                'features' => $data['features'],
                'sort_order' => $data['sort_order'] ?? ((int) SubscriptionPlan::max('sort_order') + 1),
                'is_active' => $data['is_active'],
                'is_recommended' => false,
            ]);
            $this->applyRecommended($plan, $data['is_recommended']);

            return $plan;
        });

        AdminAuditLog::record('subscription_plan.created', "Created subscription plan {$plan->name}", $plan, ['price_paise' => $plan->price_paise]);

        return redirect('/admin/subscription-plans')->with('status', "Subscription plan “{$plan->name}” created.");
    }

    public function edit(SubscriptionPlan $subscriptionPlan): View
    {
        return view('admin.subscription-plans.form', ['plan' => $subscriptionPlan]);
    }

    public function update(SubscriptionPlanRequest $request, SubscriptionPlan $subscriptionPlan): RedirectResponse
    {
        $data = $request->planData();
        $plan = $subscriptionPlan;

        DB::transaction(function () use ($plan, $data) {
            $plan->fill([
                'name' => $data['name'],
                'price_paise' => $data['price_paise'],
                'features' => $data['features'],
                'is_active' => $data['is_active'],
                'sort_order' => $data['sort_order'] ?? $plan->sort_order,
            ]);
            $changes = [];
            foreach ($plan->getDirty() as $field => $new) {
                $changes[$field] = [$plan->getOriginal($field), $new];
            }
            $plan->save();

            if ($data['is_recommended'] !== $plan->is_recommended) {
                $this->applyRecommended($plan, $data['is_recommended']);
                $changes['is_recommended'] = [! $data['is_recommended'], $data['is_recommended']];
            }

            if ($changes) {
                AdminAuditLog::record('subscription_plan.updated', "Updated subscription plan {$plan->name}", $plan, ['changes' => $changes]);
            }
        });

        return redirect('/admin/subscription-plans')->with('status', "Subscription plan “{$plan->name}” saved.");
    }

    public function destroy(SubscriptionPlan $subscriptionPlan): RedirectResponse
    {
        $subscriptionPlan->delete();
        AdminAuditLog::record('subscription_plan.deleted', "Deleted subscription plan {$subscriptionPlan->name}", null, ['name' => $subscriptionPlan->name, 'price_paise' => $subscriptionPlan->price_paise]);

        return redirect('/admin/subscription-plans')->with('status', "Subscription plan “{$subscriptionPlan->name}” deleted.");
    }

    private function applyRecommended(SubscriptionPlan $plan, bool $recommended): void
    {
        if ($recommended) {
            SubscriptionPlan::where('id', '!=', $plan->id)->update(['is_recommended' => false]);
        }
        $plan->update(['is_recommended' => $recommended]);
    }
}
