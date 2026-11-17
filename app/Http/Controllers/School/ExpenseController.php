<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $query = Expense::with('category')->where('school_id', school()->id);

        if ($request->filled('category_id')) {
            $query->where('expense_category_id', $request->category_id);
        }
        if ($request->filled('from')) { $query->where('date', '>=', $request->from); }
        if ($request->filled('to')) { $query->where('date', '<=', $request->to); }

        $expenses = $query->orderByDesc('date')->paginate(20);
        $categories = ExpenseCategory::where('school_id', school()->id)->get();

        return view('school.expenses.index', compact('expenses', 'categories'));
    }

    public function create()
    {
        $categories = ExpenseCategory::where('school_id', school()->id)->get();
        return view('school.expenses.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title'               => ['required', 'string', 'max:255'],
            'amount'              => ['required', 'numeric', 'min:0'],
            'date'                => ['required', 'date'],
            'expense_category_id' => ['required', 'exists:expense_categories,id'],
            'description'         => ['nullable', 'string'],
        ]);

        $category = ExpenseCategory::where('school_id', school()->id)->find($validated['expense_category_id']);
        if (!$category) { return back()->with('error', 'Invalid expense category.'); }

        Expense::create(array_merge($validated, ['school_id' => school()->id]));
        return redirect()->route('school.expenses.index', school()->slug)->with('success', 'Expense created.');
    }

    public function edit(Expense $expense)
    {
        $this->verifySchool($expense);
        $categories = ExpenseCategory::where('school_id', school()->id)->get();
        return view('school.expenses.edit', compact('expense', 'categories'));
    }

    public function update(Request $request, Expense $expense)
    {
        $this->verifySchool($expense);
        $validated = $request->validate([
            'title'               => ['required', 'string', 'max:255'],
            'amount'              => ['required', 'numeric', 'min:0'],
            'date'                => ['required', 'date'],
            'expense_category_id' => ['required', 'exists:expense_categories,id'],
            'description'         => ['nullable', 'string'],
        ]);
        $expense->update($validated);
        return redirect()->route('school.expenses.index', school()->slug)->with('success', 'Expense updated.');
    }

    public function destroy(Expense $expense)
    {
        $this->verifySchool($expense);
        $expense->delete();
        return redirect()->route('school.expenses.index', school()->slug)->with('success', 'Expense deleted.');
    }

    public function storeCategory(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string'],
        ]);
        ExpenseCategory::create(array_merge($validated, ['school_id' => school()->id]));
        return back()->with('success', 'Category created.');
    }

    private function verifySchool(Expense $expense): void
    {
        if ($expense->school_id !== school()->id) { abort(403); }
    }
}
