@extends('admin.layout')

@section('title', 'Рецепты')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">Рецепты</h1>
        <a href="{{ route('admin.recipes.create') }}" class="btn btn-primary">Создать рецепт</a>
    </div>

    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <form method="get" class="row g-2 align-items-end">
                <div class="col-md-2">
                    <label class="form-label">Сложность</label>
                    <select class="form-select" name="difficulty">
                        <option value="">Все</option>
                        <option value="easy" @selected($currentFilters['difficulty'] === 'easy')>Легко</option>
                        <option value="medium" @selected($currentFilters['difficulty'] === 'medium')>Средне</option>
                        <option value="hard" @selected($currentFilters['difficulty'] === 'hard')>Сложно</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Время</label>
                    <select class="form-select" name="time_range">
                        <option value="">Любое</option>
                        <option value="lt_15" @selected($currentFilters['time_range'] === 'lt_15')>до 15 мин</option>
                        <option value="60_120" @selected($currentFilters['time_range'] === '60_120')>60-120 мин</option>
                        <option value="gt_120" @selected($currentFilters['time_range'] === 'gt_120')>свыше 120 мин</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Категория</label>
                    <select class="form-select" name="category_id">
                        <option value="">Все</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected((string)$currentFilters['category_id'] === (string)$category->id)>
                                {{ $category->title }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Стоимость</label>
                    <select class="form-select" name="price_range">
                        <option value="">Все</option>
                        <option value="free" @selected($currentFilters['price_range'] === 'free')>0 (без ограничений)</option>
                        <option value="paid" @selected($currentFilters['price_range'] === 'paid')>Платные</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Сортировка</label>
                    <select class="form-select" name="sort">
                        <option value="new_desc" @selected($currentFilters['sort'] === 'new_desc')>Новизна ↓</option>
                        <option value="new_asc" @selected($currentFilters['sort'] === 'new_asc')>Новизна ↑</option>
                        <option value="time_asc" @selected($currentFilters['sort'] === 'time_asc')>Время ↑</option>
                        <option value="time_desc" @selected($currentFilters['sort'] === 'time_desc')>Время ↓</option>
                    </select>
                </div>
                <div class="col-md-1 d-grid">
                    <button class="btn btn-outline-primary">OK</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-striped mb-0">
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Название</th>
                    <th>Категория</th>
                    <th>Сложность</th>
                    <th>Время</th>
                    <th>Шагов</th>
                    <th>Ингредиентов</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                @forelse($recipes as $recipe)
                    <tr>
                        <td>{{ $recipe->id }}</td>
                        <td>
                            {{ $recipe->title }}
                            @if($recipe->trashed())
                                <span class="badge text-bg-danger">Удален</span>
                            @endif
                        </td>
                        <td>{{ $recipe->category?->title }}</td>
                        <td>{{ $recipe->difficulty }}</td>
                        <td>{{ $recipe->cooking_time }} мин</td>
                        <td>{{ $recipe->steps->count() }}</td>
                        <td>{{ $recipe->ingredients->count() }}</td>
                        <td class="text-end">
                            <a href="{{ route('admin.recipes.edit', $recipe) }}" class="btn btn-sm btn-outline-secondary">Редактировать</a>
                            <form action="{{ route('admin.recipes.destroy', $recipe) }}" method="post" class="d-inline">
                                @csrf
                                @method('delete')
                                <button class="btn btn-sm btn-outline-danger" onclick="return confirm('Удалить рецепт?')">Удалить</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-4">Рецептов пока нет</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        {{ $recipes->links() }}
    </div>
@endsection
