<?php

namespace App\Http\Controllers;

use App\Models\ExpenseClaim;
use App\Models\Setting;
use App\Services\ApprovalEngine;
use App\Support\Access;
use App\Support\Audit;
use App\Support\Csv;
use App\Support\Money;
use App\Support\Notify;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExpenseController extends Controller
{
    public function __construct(private Access $access, private ApprovalEngine $engine) {}

    private function filtered(Request $request, string $ability)
    {
        return $this->access->constrain(ExpenseClaim::query(), $request->user(), $ability)->with('user', 'approval')
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))->latest('id');
    }

    public function index(Request $request)
    {
        return view('expenses.index', [
            'claims' => $this->filtered($request, 'expenses.view')->paginate(20)->withQueryString(),
            'currency' => Setting::value_('currency'),
            'canCreate' => $this->access->can($request->user(), 'expenses.create'),
            'canExport' => $this->access->can($request->user(), 'expenses.export'),
        ]);
    }

    public function export(Request $request)
    {
        $claims = $this->filtered($request, 'expenses.export')->get();
        Audit::log('expenses.exported', null, ['rows' => $claims->count()]);

        return Csv::download('expense-claims.csv', ['ID', 'Person', 'Title', 'Currency', 'Amount', 'Status', 'Spent on', 'Payment reference'], $claims->map(fn ($c) => [
            $c->id, $c->user->name, $c->title, $c->currency, Money::toDecimal($c->amount_minor), $c->status, $c->spent_on->toDateString(), $c->payment_reference,
        ]));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($request, $data) {
            $claim = ExpenseClaim::create($data + ['user_id' => $request->user()->id, 'currency' => Setting::value_('currency'), 'status' => 'pending']);
            $this->engine->submit('expense', "Expense: {$claim->title}", $request->user(), $claim, $claim->amount_minor, $claim->description);
        });

        return back()->with('status', 'Claim submitted for approval.');
    }

    public function show(Request $request, ExpenseClaim $expense)
    {
        $user = $request->user();
        $canPay = $this->access->allows($user, 'expenses.pay', $expense);
        abort_unless($canPay || $this->access->allows($user, 'expenses.view', $expense)
            || ($expense->approval && $this->engine->pendingFor($expense->approval, $user)), 403);

        return view('expenses.show', [
            'claim' => $expense->load('user', 'approval'),
            'isOwner' => $expense->user_id === $user->id,
            'canPay' => $canPay && $expense->user_id !== $user->id && $expense->status === 'approved',
        ]);
    }

    /** Any edit before payment sends the claim through approval again. */
    public function update(Request $request, ExpenseClaim $expense)
    {
        abort_unless($expense->user_id === $request->user()->id, 403);
        $data = $this->validated($request);

        DB::transaction(function () use ($expense, $data) {
            $claim = ExpenseClaim::lockForUpdate()->findOrFail($expense->id);
            abort_if(in_array($claim->status, ['paid', 'rejected', 'cancelled'], true), 422, 'This claim can no longer be edited.');

            $before = $claim->amount_minor;
            $claim->update($data);
            Audit::log('expense.updated', $claim, ['amount_before' => $before, 'amount_after' => $claim->amount_minor]);

            $this->engine->resubmit($claim->approval, $claim->amount_minor, "Expense: {$claim->title}");
        });

        return back()->with('status', 'Claim updated and sent for approval again.');
    }

    /** Records that money was paid elsewhere. This does not transfer anything. */
    public function pay(Request $request, ExpenseClaim $expense)
    {
        $this->access->authorize($request->user(), 'expenses.pay', $expense);
        abort_if($expense->user_id === $request->user()->id, 403, 'You cannot record payment of your own claim.');
        $data = $request->validate(['payment_reference' => ['required', 'string', 'max:120', 'unique:expense_claims,payment_reference']]);

        DB::transaction(function () use ($expense, $data, $request) {
            $claim = ExpenseClaim::lockForUpdate()->findOrFail($expense->id);

            if ($claim->status !== 'approved') {
                throw ValidationException::withMessages(['payment_reference' => 'Only an approved, unpaid claim can be marked paid.']);
            }

            $claim->update($data + ['status' => 'paid', 'paid_at' => now(), 'paid_recorded_by' => $request->user()->id]);
            Audit::log('expense.payment_recorded', $claim, $data + ['amount_minor' => $claim->amount_minor]);
        });

        Notify::send([$expense->user], "Payment was recorded for \"{$expense->title}\".", route('expenses.show', $expense, false));

        return back()->with('status', 'Payment recorded.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'amount' => ['required', 'regex:'.Money::PATTERN],
            'spent_on' => ['required', 'date', 'before_or_equal:today'],
        ]);
        $data['amount_minor'] = Money::toMinor($data['amount']);
        unset($data['amount']);

        if ($data['amount_minor'] === 0) {
            throw ValidationException::withMessages(['amount' => 'Enter an amount above zero.']);
        }

        return $data;
    }
}
