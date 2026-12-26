<x-v2.confirm-delete
    :id="'delete-confirm-'.$expense->id"
    :url="route('app.expenses.destroy', $expense)"
    :target="'#expense-'.$expense->id"
    :title="__('expenses.delete_modal.title')"
    :message="__('expenses.delete_modal.message', ['date' => $expense->date->translatedFormat('d. M Y.'), 'description' => $expense->description, 'amount' => \App\Support\Money::usd($expense->amount)])"
    :confirm-text="__('expenses.delete_modal.confirm')" />
