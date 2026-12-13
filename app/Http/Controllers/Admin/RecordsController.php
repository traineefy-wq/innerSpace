<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChatSession;
use App\Models\Payment;
use App\Models\SafetyFlag;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Read-only, searchable, paginated lists for the admin console. */
class RecordsController extends Controller
{
    private const PER_PAGE = 25;

    public function safety(Request $request): View
    {
        $risk = $this->choice($request->query('risk'), ['low', 'medium', 'high']);
        $q = $this->term($request);

        $rows = SafetyFlag::query()->with('user:id,email')
            ->when($risk, fn ($query) => $query->where('risk_level', $risk))
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $this->like($w, ['trigger_text', 'risk_type'], $q)))
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(self::PER_PAGE)->withQueryString();

        return view('admin.records.safety', compact('rows', 'risk', 'q'));
    }

    public function users(Request $request): View
    {
        $q = $this->term($request);

        $rows = User::query()->with('role:id,name')
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $this->like($w, ['name', 'email'], $q)))
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(self::PER_PAGE)->withQueryString();

        return view('admin.records.users', compact('rows', 'q'));
    }

    public function sessions(Request $request): View
    {
        $status = $this->choice($request->query('status'), ['created', 'active', 'completed', 'flagged']);
        $q = $this->term($request);

        $rows = ChatSession::query()->with('user:id,email')
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $this->like($w, ['id'], $q)
                ->orWhereHas('user', fn ($u) => $this->like($u, ['email'], $q))))
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(self::PER_PAGE)->withQueryString();

        return view('admin.records.sessions', compact('rows', 'status', 'q'));
    }

    public function payments(Request $request): View
    {
        $status = $this->choice($request->query('status'), ['created', 'pending', 'paid', 'failed', 'refunded']);
        $q = $this->term($request);

        $rows = Payment::query()->with('user:id,email')
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $this->like($w, ['razorpay_order_id', 'razorpay_payment_id'], $q)
                ->orWhereHas('user', fn ($u) => $this->like($u, ['email'], $q))))
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(self::PER_PAGE)->withQueryString();

        return view('admin.records.payments', compact('rows', 'status', 'q'));
    }

    private function term(Request $request): string
    {
        return mb_substr(trim((string) $request->query('q', '')), 0, 100);
    }

    private function choice(mixed $value, array $allowed): ?string
    {
        return is_string($value) && in_array($value, $allowed, true) ? $value : null;
    }

    /** OR-LIKE across columns; %, _ and the escape char are matched literally. */
    private function like($query, array $columns, string $q)
    {
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q).'%';
        foreach ($columns as $i => $column) {
            $method = $i === 0 ? 'whereRaw' : 'orWhereRaw';
            $query->{$method}("{$column} LIKE ? ESCAPE '!'", [$pattern]);
        }

        return $query;
    }
}
