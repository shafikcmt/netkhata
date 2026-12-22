<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\CrudController;
use App\Models\Expense;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class ExpenseController extends CrudController
{
    protected string $title = "খরচ";
    protected string $base = "/admin/expenses";

    protected function query(): Builder { return Expense::query(); }

    protected function columns(): array
    {
        return [["key" => "spent_on", "label" => "তারিখ"], ["key" => "category", "label" => "খাত"],
            ["key" => "amount", "label" => "টাকা", "type" => "money"], ["key" => "note", "label" => "নোট"]];
    }

    protected function fields(): array
    {
        return [
            ["name" => "spent_on", "label" => "তারিখ", "type" => "date", "default" => now()->toDateString()],
            ["name" => "category", "label" => "খাত (ব্যান্ডউইথ, বেতন, ভাড়া...)", "type" => "text"],
            ["name" => "amount", "label" => "টাকা", "type" => "money"],
            ["name" => "note", "label" => "নোট", "type" => "text"],
        ];
    }

    protected function rules(Request $request, ?Model $record): array
    {
        return ["spent_on" => ["required", "date"], "category" => ["required", "string", "max:100"],
            "amount" => Money::RULE, "note" => ["nullable", "string", "max:255"]];
    }
}
