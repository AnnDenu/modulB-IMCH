@extends('admin.layout')

@section('title', 'Заказы')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">Просмотр заказов</h1>
    </div>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-striped mb-0">
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Клиент (email)</th>
                    <th>Позиция</th>
                    <th>Стоимость</th>
                    <th>Общая сумма</th>
                    <th>Статус</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                @forelse($orders as $order)
                    <tr>
                        <td>{{ $order->id }}</td>
                        <td>{{ $order->user?->email }}</td>
                        <td>{{ $order->recipe?->title ?? 'Рецепт удален' }}</td>
                        <td>{{ number_format((float)($order->recipe?->price ?? 0), 2, '.', ' ') }}</td>
                        <td>{{ number_format((float)($order->recipe?->price ?? 0), 2, '.', ' ') }}</td>
                        <td>
                            @php
                                $map = [
                                    'pending' => 'Не оплачено',
                                    'paid' => 'Оплачено',
                                    'payment_error' => 'Ошибка оплаты',
                                    'expired' => 'Истекло время на оплату',
                                ];
                            @endphp
                            {{ $map[$order->status] ?? $order->status }}
                        </td>
                        <td class="text-end">
                            @if(in_array($order->status, ['payment_error', 'expired'], true))
                                <form method="post" action="{{ route('admin.orders.destroy', $order) }}" class="d-inline">
                                    @csrf
                                    @method('delete')
                                    <button class="btn btn-sm btn-outline-danger" onclick="return confirm('Удалить заказ?')">Удалить</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-4">Заказов пока нет</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        {{ $orders->links() }}
    </div>
@endsection
